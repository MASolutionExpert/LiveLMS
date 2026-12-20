<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\State;

use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

use const JSON_THROW_ON_ERROR;

final class NativeCourseToolsTest extends WebTestCase
{
    use LiveLMSTestTrait;

    public function testAdminCreatesPersianCourseWithoutExplicitCode(): void
    {
        $client = self::createClient();
        $client->loginUser($this->getAdmin());
        $client->request('POST', '/course/create', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
        ], json_encode(['name' => 'آموزش زبان فارسی', 'language' => 'fa_IR'], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        $result = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertTrue($result['success']);
        $db = self::getContainer()->get('doctrine')->getConnection();
        $row = $db->fetchAssociative('SELECT title, code FROM course WHERE id = ?', [$result['courseId']]);
        self::assertSame('آموزش زبان فارسی', $row['title']);
        self::assertNotEmpty($row['code']);
    }

    public function testNativeAdminAndCourseDataExcludeRetiredTools(): void
    {
        $client = self::createClient();
        $client->loginUser($this->getAdmin());
        foreach (['/admin/index', '/api/c_tools?cid=1&sid=0', '/course/1/home.json?sid=0', '/conference/plugnmeet/course/1/0'] as $url) {
            $client->request('GET', $url, [], [], ['HTTP_ACCEPT' => str_starts_with($url, '/api/') ? 'application/ld+json' : 'application/json']);
            self::assertSame(200, $client->getResponse()->getStatusCode(), $url);
            $body = (string) $client->getResponse()->getContent();
            self::assertNotEmpty(json_decode($body, true, flags: JSON_THROW_ON_ERROR));
            self::assertDoesNotMatchRegularExpression('~/(?:academy|social|main/social|resources/forum)(?:/|")~i', str_replace('\/', '/', $body));
            if (str_starts_with($url, '/api/')) {
                self::assertStringContainsString('document', $body);
                self::assertDoesNotMatchRegularExpression('~"title"\s*:\s*"(?:forum|social|community)"~i', $body);
            }
        }
    }

    public function testOriginalCourseSettingsAndReportsNoLongerOfferForumFeatures(): void
    {
        foreach ([
            'admin/user_information.php',
            'course_info/infocours.php',
            'my_space/course.php',
            'my_space/current_courses.php',
            'my_space/index.php',
            'my_space/myStudents.php',
            'lp/lp_controller.php',
        ] as $file) {
            $source = file_get_contents(\dirname(__DIR__, 3).'/public/main/'.$file);
            self::assertIsString($source);
            self::assertDoesNotMatchRegularExpression('~forum~i', $source, $file);
        }
    }

    public function testRetiredRoutesAreAbsentAndAccountServicesRemain(): void
    {
        self::bootKernel();
        $routes = self::getContainer()->get('router')->getRouteCollection();
        $paths = [];
        foreach ($routes as $route) {
            $paths[] = $route->getPath();
        }
        self::assertDoesNotMatchRegularExpression('~^/(?:academy|social(?:-network)?|resources/forum|api/(?:c_)?forum[^/]*)(?:/|$)~mi', implode("\n", $paths));
        self::assertNotContains('/api/usergroups/{usergroupId}/messages', $paths);
        self::assertContains('/account/personal-data/export-options', $paths);
        self::assertContains('/account/terms-and-conditions/{userId}', $paths);
    }
}
