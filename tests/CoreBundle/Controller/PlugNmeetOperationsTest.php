<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Controller;

use DateTime;
use Firebase\JWT\JWT;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetSettings;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use const JSON_THROW_ON_ERROR;

final class PlugNmeetOperationsTest extends WebTestCase
{
    use LiveLMSTestTrait;

    public function testSettingsAreRestrictedEncryptedAndNeverReflected(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $path = sys_get_temp_dir().'/pnm-'.bin2hex(random_bytes(12)).'.enc';
        $settings = new PlugNmeetSettings($path, base64_encode(random_bytes(32)), 'https://room.example.test,https://second.example.test');
        self::getContainer()->set(PlugNmeetSettings::class, $settings);
        $http = new MockHttpClient(new MockResponse('{"status":true,"is_active":false}'));
        self::getContainer()->set(PlugNmeetClient::class, new PlugNmeetClient($http, 'https://room.example.test', 'fixture-key', bin2hex(random_bytes(32))));
        $client->loginUser($this->createUser('pnm_admin', role: 'ROLE_ADMIN'));
        $client->request('GET', '/conference/plugnmeet/settings');
        self::assertResponseStatusCodeSame(403);
        $client->loginUser($this->createUser('pnm_global', role: 'ROLE_GLOBAL_ADMIN'));
        $page = $client->request('GET', '/conference/plugnmeet/settings');
        self::assertResponseIsSuccessful();
        $secret = bin2hex(random_bytes(32));
        $payload = ['origin' => 'https://room.example.test', 'key' => 'fixture-key', 'secret' => $secret, 'enabled' => 1];

        try {
            $client->request('POST', '/conference/plugnmeet/settings', $payload);
            self::assertResponseStatusCodeSame(403);
            $payload['_token'] = $page->filter('input[name="_token"]')->attr('value');
            $client->request('POST', '/conference/plugnmeet/settings', ['action' => 'test', '_token' => $payload['_token']]);
            self::assertResponseIsSuccessful();
            self::assertSame(1, $http->getRequestsCount());
            self::assertNull($settings->read());
            $client->request('POST', '/conference/plugnmeet/settings', $payload);
            self::assertResponseStatusCodeSame(303);
            self::assertSame($secret, $settings->read()['secret']);
            self::assertStringNotContainsString($secret, file_get_contents($path));
            $client->request('GET', '/conference/plugnmeet/settings');
            self::assertStringNotContainsString($secret, $client->getResponse()->getContent());
            self::assertStringNotContainsString('fixture-key', $client->getResponse()->getContent());
            $client->request('POST', '/conference/plugnmeet/settings', ['origin' => 'https://second.example.test', '_token' => $payload['_token']]);
            self::assertResponseStatusCodeSame(400);
            self::assertSame('https://room.example.test', $settings->read()['origin']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testOnlyAssignedSessionOperatorMaySchedule(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::getContainer()->set(PlugNmeetClient::class, new PlugNmeetClient(new MockHttpClient(), 'https://room.example.test', 'key', 'secret'));
        $operator = $this->createUser('pnm_operator', role: 'ROLE_SESSION_MANAGER');
        $course = $this->createCourse('pnm_operator');
        $session = $this->createSession('pnm_assigned');
        $session->addCourse($course);
        $session->addSessionAdmin($operator);
        $this->getEntityManager()->flush();
        $client->loginUser($operator);
        $path = '/conference/plugnmeet/course/'.$course->getId().'/';
        $client->request('GET', $path.'0');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', $path.$session->getId());
        self::assertResponseIsSuccessful();
        $token = json_decode($client->getResponse()->getContent(), true)['token'];
        $client->request('POST', $path.$session->getId(), ['_token' => $token, 'start' => time() + 600, 'minutes' => 20, 'title' => 'Test']);
        self::assertResponseIsSuccessful();
        self::assertCount(1, json_decode($client->getResponse()->getContent(), true)['items']);
        $client->loginUser($this->createUser('pnm_unassigned', role: 'ROLE_SESSION_MANAGER'));
        $client->request('GET', $path.$session->getId());
        self::assertResponseStatusCodeSame(403);
    }

    public function testSignedAttendanceHandlesRetriesReorderingAndOverlaps(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $secret = bin2hex(random_bytes(32));
        self::getContainer()->set(PlugNmeetClient::class, new PlugNmeetClient(new MockHttpClient(), 'https://room.example.test', 'key', $secret));
        $user = $this->createUser('pnm_guest');
        $teacher = $this->createUser('pnm_reporter');
        $course = $this->createCourse('pnm_report');
        $course->addUserAsTeacher($teacher)->addUserAsStudent($user);
        $em = $this->getEntityManager();
        $em->persist($course);
        $room = (new ConferenceMeeting())->setAccessUrl($this->getAccessUrl())->setCourse($course)->setUser($teacher)->setTitle('Lesson')->setServiceProvider('plugnmeet')->setRemoteId('pnm-test-room')->setVisibility(1)->setStatus(1)->setStartAt(new DateTime('-1 hour'))->setEndAt(new DateTime('+1 hour'));
        $em->persist($room);
        $em->flush();
        $start = time() - 500;
        $send = static function (string $kind, int $offset, string $sid, bool $valid = true) use ($client, $secret, $user, $start): void {
            $body = json_encode(['event' => $kind, 'room' => ['room_id' => 'pnm-test-room', 'sid' => 'room-sid'], 'createdAt' => $start + $offset, 'id' => $sid.$kind, 'participant' => ['identity' => 'lms-'.$user->getId(), 'sid' => $sid]], JSON_THROW_ON_ERROR);
            $token = JWT::encode(['exp' => time() + 120, 'iss' => 'key', 'sha256' => base64_encode(hash('sha256', $body, true))], $secret, 'HS256');
            $client->request('POST', '/conference/plugnmeet/events', [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_HASH_TOKEN' => $token], $valid ? $body : $body.' ');
            self::assertResponseStatusCodeSame($valid ? 204 : 401);
        };
        $send('participant_joined', 0, 'bad', false);
        $send('participant_left', 100, 'a');
        $send('participant_joined', 0, 'a');
        $send('participant_joined', 0, 'a');
        $send('participant_joined', 50, 'b');
        $send('session_ended', 170, 'end');
        $send('session_ended', 170, 'end');
        $path = '/conference/plugnmeet/course/'.$course->getId().'/0?attendance=1';
        $client->loginUser($user);
        $client->request('GET', $path);
        self::assertResponseStatusCodeSame(403);
        $client->loginUser($teacher);
        $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $data);
        self::assertSame(170, $data[0]['seconds']);
    }
}
