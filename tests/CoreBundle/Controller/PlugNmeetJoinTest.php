<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Controller;

use DateTime;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use LiveLMS\Tests\LiveLMSTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use const JSON_THROW_ON_ERROR;

final class PlugNmeetJoinTest extends WebTestCase
{
    use LiveLMSTestTrait;
    public function testTeacherSchedulesAndStartsRoomWhileStudentCanOnlyJoin(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = $this->getEntityManager();
        $teacher = $this->createUser('pnm_scheduler');
        $learner = $this->createUser('pnm_attendee');
        $course = $this->createCourse('pnm_schedule');
        $course->addUserAsTeacher($teacher)->addUserAsStudent($learner);
        $em->persist($course);
        $em->flush();
        $calls = [];
        $http = new MockHttpClient(static function ($method, $url, $options) use (&$calls) {
            $action = basename($url);
            $calls[] = $action;
            $data = json_decode($options['body'], true, 512, JSON_THROW_ON_ERROR);
            self::assertStringStartsWith('lms-scheduled-', $data['room_id']);
            if ('create' === $action) {
                self::assertSame('آموزش', $data['metadata']['room_title']);
                self::assertGreaterThan(0, $data['metadata']['room_features']['room_duration']);
            }

            return new MockResponse(json_encode(['status' => true, 'is_active' => \in_array('create', $calls, true), 'token' => 'join-test'], JSON_THROW_ON_ERROR));
        });
        self::getContainer()->set(PlugNmeetClient::class, new PlugNmeetClient($http, 'https://room.example.test', 'key', 'secret'));
        $path = '/conference/plugnmeet/course/'.$course->getId().'/0';
        $client->loginUser($teacher);
        $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        $token = json_decode($client->getResponse()->getContent(), true)['token'];
        $payload = ['_token' => $token, 'start' => time() - 1, 'minutes' => 45, 'title' => 'آموزش'];
        $client->request('POST', $path, ['minutes' => -1] + $payload);
        self::assertResponseStatusCodeSame(400);
        $client->request('POST', $path, $payload);
        self::assertResponseIsSuccessful();
        $items = json_decode($client->getResponse()->getContent(), true)['items'];
        self::assertCount(1, $items);
        self::assertSame([], $calls);
        $join = $items[0]['join'];
        $client->loginUser($learner);
        $client->request('GET', $path);
        self::assertNull(json_decode($client->getResponse()->getContent(), true)['token']);
        $client->request('POST', $path, $payload);
        self::assertResponseStatusCodeSame(403);
        foreach ([[$learner, 409], [$teacher, 303], [$learner, 303]] as [$actor,$status]) {
            $client->loginUser($actor);
            $page = $client->request('GET', $join);
            self::assertResponseIsSuccessful();
            $client->request('POST', $join, ['_token' => $page->filter('input[name="_token"]')->attr('value')]);
            self::assertResponseStatusCodeSame($status);
            if (409 === $status) {
                self::assertSelectorExists('p[role="status"]');
                self::assertSelectorExists('form input[name="_token"]');
            }
        }
        self::assertSame(['isRoomActive', 'isRoomActive', 'create', 'getJoinToken', 'isRoomActive', 'getJoinToken'], $calls);
    }

    #[DataProvider('scenarios')]
    public function testJoin(string $case, int $code): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = $this->getEntityManager();
        $user = $this->createUser('pnm_'.$case);
        $course = $this->createCourse('pnm_'.$case);
        $course->setVisibility(Course::OPEN_WORLD);
        if ('teacher' === $case) {
            $course->addUserAsTeacher($user);
        } elseif ('visitor' !== $case) {
            $course->addUserAsStudent($user);
        }
        $em->persist($course);
        $meeting = (new ConferenceMeeting())
            ->setAccessUrl($this->getAccessUrl())
            ->setServiceProvider('other' === $case ? 'teams' : 'plugnmeet')
            ->setUser($this->getAdmin())
            ->setTitle('کلاس آنلاین')
            ->setCourse($course)
            ->setRemoteId('scheduled-room')
            ->setStatus('closed' === $case ? 0 : 1)
            ->setVisibility('hidden' === $case ? 0 : 1)
            ->setStartAt(new DateTime('future' === $case ? '+10 minutes' : '-1 hour'))
            ->setEndAt(new DateTime('ended' === $case ? '-1 minute' : '+1 hour'))
        ;
        if ('session' === $case) {
            $session = $this->createSession('pnm_session');
            $session->addCourse($course);
            $meeting->setSession($session);
        }
        if ('duplicate' === $case) {
            $duplicate = clone $meeting;
            $em->persist($duplicate);
        }
        $em->persist($meeting);
        $em->flush();
        $http = new MockHttpClient(static function ($method, $url, $options) use ($case, $user) {
            self::assertSame('POST', $method);
            self::assertSame('https://room.example.test/auth/room/getJoinToken', $url);
            self::assertSame(0, $options['max_redirects']);
            self::assertContains('HASH-SIGNATURE: '.hash_hmac('sha256', $options['body'], 'test-secret'), $options['headers']);
            self::assertContains('API-KEY: test-key', $options['headers']);
            $body = json_decode($options['body'], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame('scheduled-room', $body['room_id']);
            self::assertSame('lms-'.$user->getId(), $body['user_info']['user_id']);
            self::assertSame('teacher' === $case, $body['user_info']['is_admin']);

            return 'offline' === $case ? new MockResponse('private error', ['http_code' => 502]) : new MockResponse('{"status":true,"token":"one+time"}');
        });
        self::getContainer()->set(PlugNmeetClient::class, new PlugNmeetClient($http, 'https://room.example.test', 'test-key', 'disabled' === $case ? null : 'test-secret'));
        $client->loginUser($user);
        $path = '/conference/plugnmeet/join/'.$meeting->getId();
        $page = $client->request('GET', $path);
        self::assertSame(0, $http->getRequestsCount());
        if (\in_array($case, ['student', 'teacher', 'csrf', 'offline'], true)) {
            self::assertResponseIsSuccessful();
            $token = $page->filter('input[name="_token"]')->attr('value');
            $client->request('POST', $path, ['_token' => 'csrf' === $case ? 'bad' : $token, 'is_admin' => true, 'room_id' => 'other']);
        }
        self::assertResponseStatusCodeSame($code);
        self::assertSame(\in_array($code, [303, 503], true) ? 1 : 0, $http->getRequestsCount());
        if (303 === $code) {
            self::assertResponseRedirects('https://room.example.test/?access_token=one%2Btime', 303);
            self::assertTrue($client->getResponse()->headers->hasCacheControlDirective('no-store'));
        }
        self::assertNull($meeting->getJoinUrl());
    }

    public static function scenarios(): iterable
    {
        foreach (['student' => 303, 'teacher' => 303, 'visitor' => 403, 'session' => 403, 'future' => 404, 'ended' => 404, 'hidden' => 404, 'closed' => 404, 'other' => 404, 'duplicate' => 404, 'disabled' => 404, 'csrf' => 403, 'offline' => 503] as $case => $code) {
            yield $case => [$case, $code];
        }
    }
}
