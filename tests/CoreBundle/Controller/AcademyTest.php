<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Controller;

use DateTime;
use DateTimeZone;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use const JSON_THROW_ON_ERROR;

final class AcademyTest extends WebTestCase
{
    use LiveLMSTestTrait;
    public function testRolesAndClasses(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = $this->getEntityManager();
        $suffix = bin2hex(random_bytes(5));
        $calls = [];
        $http = new MockHttpClient(static function ($method, $url, $options) use (&$calls) {
            $calls[] = basename($url);
            if ('getJoinToken' === basename($url)) {
                self::assertSame(\count($calls) > 2, json_decode($options['body'], true, 512, JSON_THROW_ON_ERROR)['user_info']['is_admin']);
            }

            return new MockResponse('{"status":true,"is_active":true,"token":"fixture"}');
        });
        self::getContainer()->set(PlugNmeetClient::class, new PlugNmeetClient($http, 'https://room.example.test', 'key', 'secret'));
        $home = static function ($user) use ($client) {
            $client->loginUser($user);
            $html = $client->request('GET', '/academy');
            self::assertResponseIsSuccessful();

            return $html;
        };
        $token = static fn ($html) => $html->filter('input[name="_token"]')->first()->attr('value');
        $initial = bin2hex(random_bytes(12)).'Aa1!';
        $create = static function ($html, $name, $role) use ($client, $token, $initial) {
            $client->request('POST', '/academy/accounts', ['_token' => $token($html), 'role' => 'ROLE_LMS_'.$role, 'login' => $name, 'first' => 'نام', 'last' => 'نمونه', 'email' => $name.'@example.org', 'password' => $initial]);
        };
        $admin = $this->createUser('adm'.$suffix, role: 'ROLE_GLOBAL_ADMIN');
        $create($home($admin), 'op'.$suffix, 'OPERATOR');
        self::assertResponseIsSuccessful();
        $em->clear();
        $op = $this->getUser('op'.$suffix);
        self::assertTrue($op->mustChangePassword());
        $client->loginUser($op);
        $client->request('GET', '/academy');
        self::assertResponseStatusCodeSame(303);
        $change = $client->followRedirect();
        self::assertResponseIsSuccessful();
        $form = $change->filter('input[name$="[currentPassword]"]')->ancestors()->filter('form')->form();
        $next = bin2hex(random_bytes(12)).'Aa1!';
        foreach (array_keys($form->getValues()) as $key) {
            if (str_ends_with($key, '[currentPassword]')) {
                $form[$key] = $initial;
            } elseif (str_ends_with($key, '[newPassword]') || str_ends_with($key, '[confirmPassword]')) {
                $form[$key] = $next;
            }
        }
        $client->submit($form);
        self::assertResponseRedirects();
        $op = $this->getUser('op'.$suffix);
        self::assertFalse($op->mustChangePassword());
        $html = $home($op);
        $client->request('GET', '/admin', [], [], ['HTTP_ACCEPT' => 'text/html']);
        self::assertResponseRedirects('/academy', 303);
        self::assertCount(0, $html->filter('option[value="ROLE_LMS_OPERATOR"]'));
        $create($html, 'evil'.$suffix, 'OPERATOR');
        self::assertResponseStatusCodeSame(403);
        $create($html, 'teacher'.$suffix, 'INSTRUCTOR');
        self::assertResponseIsSuccessful();
        $base = ['_token' => $token($html), 'title' => 'مبانی', 'instructor' => 'teacher'.$suffix, 'topic' => 'درس اول', 'minutes' => 60, 'start' => (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d\TH:i')];
        $client->request('POST', '/academy/create', ['_token' => 'bad'] + $base);
        self::assertResponseStatusCodeSame(403);
        $file = tempnam(sys_get_temp_dir(), 'csv');

        try {
            file_put_contents($file, "username,first,last,email,phone\ndup$suffix,یک,نمونه,dup$suffix@example.org,\nmissing$suffix,,,,\n");
            $base['start'] = (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d\TH:i');
            $client->request('POST', '/academy/create', $base, ['csv' => new UploadedFile($file, 'list.csv', null, null, true)]);
            self::assertResponseStatusCodeSame(422);
            $em->clear();
            self::assertNull($em->getRepository(User::class)->findOneBy(['username' => 'dup'.$suffix]));
            file_put_contents($file, "username,first,last,email,phone\np$suffix,یک,نمونه,p$suffix@example.org,\nq$suffix,دو,نمونه,q$suffix@example.org,\n");
            $base['start'] = (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d\TH:i');
            $client->request('POST', '/academy/create', $base, ['csv' => new UploadedFile($file, 'list.csv', null, null, true)]);
            self::assertResponseIsSuccessful();
        } finally {
            unlink($file);
        }
        $em->clear();
        $meeting = $em->getRepository(ConferenceMeeting::class)->findOneBy(['user' => $op->getId(), 'title' => 'درس اول']);
        self::assertNotNull($meeting);
        $path = '/academy/course/'.$meeting->getCourse()->getId();
        $end = '/academy/end/'.$meeting->getId();
        $detail = $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        $clip = tempnam(sys_get_temp_dir(), 'clip');
        file_put_contents($clip, pack('N', 24).'ftypisom'.pack('N', 512).'isomiso2');
        $client->request('POST', $path.'/add', ['_token' => $token($detail), 'login' => 'single'.$suffix, 'first' => 'سوم', 'last' => 'نمونه', 'email' => 'single'.$suffix.'@example.org'], ['videos' => [new UploadedFile($clip, 'demo.mp4', null, null, true)]]);
        self::assertResponseIsSuccessful();
        $detail = $client->request('GET', $path);
        self::assertStringContainsString('سوم', $detail->text());
        $video = $detail->filter('video')->attr('src');
        self::assertNotNull($video);
        $base['start'] = (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d\TH:i');
        $client->request('POST', '/academy/create', ['standalone' => '1', 'title' => 'همایش', 'members' => 'q'.$suffix] + $base);
        self::assertResponseStatusCodeSame(303);
        $room = $client->getResponse()->headers->get('Location');
        $student = $this->getUser('p'.$suffix);
        $student->clearTemporaryPassword();
        $em->flush();
        $html = $home($student);
        self::assertStringContainsString('مبانی', $html->text());
        self::assertStringNotContainsString('همایش', $html->text());
        $client->request('GET', $room);
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', $video, [], [], ['HTTP_RANGE' => 'bytes=0-7']);
        self::assertResponseStatusCodeSame(206);
        self::assertResponseHeaderSame('Content-Type', 'video/mp4');
        $filePath = $client->getResponse()->getFile()->getPathname();
        unlink($filePath);
        unlink(substr($filePath, 0, -6).'.json');
        rmdir(\dirname($filePath));
        $html = $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('شرکت‌کنندگان', $html->text());
        $join = '/conference/plugnmeet/join/'.$meeting->getId();
        $client->request('POST', $join, ['_token' => $token($html)]);
        self::assertResponseStatusCodeSame(303);
        $client->request('POST', $end, ['_token' => $token($html)]);
        self::assertResponseStatusCodeSame(403);
        $teacher = $this->getUser('teacher'.$suffix);
        $teacher->clearTemporaryPassword();
        $em->flush();
        self::assertStringContainsString('همایش', $home($teacher)->text());
        $html = $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('یک', $html->text());
        $client->request('POST', $join, ['_token' => $token($html)]);
        self::assertResponseStatusCodeSame(303);
        $csrf = $html->filter('form[action="'.$end.'"] input')->attr('value');
        $client->request('POST', $path.'/add', ['_token' => $csrf, 'members' => 'p'.$suffix]);
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', '/conference/plugnmeet/course/'.$meeting->getCourse()->getId().'/0');
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', $end, ['_token' => $csrf]);
        self::assertResponseStatusCodeSame(303);
        self::assertSame(['isRoomActive', 'getJoinToken', 'isRoomActive', 'getJoinToken', 'endRoom'], $calls);
        $client->request('GET', '/conference/plugnmeet/join/'.$meeting->getId());
        self::assertResponseStatusCodeSame(404);
    }
}
