<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Controller;

use LiveLMS\CourseBundle\Entity\CDocument;
use LiveLMS\CourseBundle\Repository\CDocumentRepository;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CoursesControllerTest extends WebTestCase
{
    use LiveLMSTestTrait;

    public function testHomeRedirectAction(): void
    {
        $client = static::createClient();
        $course = $this->createCourse('new');
        $admin = $this->getUser('admin');

        // simulate $testUser being logged in
        $client->loginUser($admin);

        $client->request('GET', '/courses/'.$course->getCode().'/index.php');
        $this->assertResponseRedirects('/course/'.$course->getId().'/home');
    }

    public function testDocumentRedirect(): void
    {
        $client = static::createClient();
        $admin = $this->getUser('admin');

        // simulate $testUser being logged in
        $client->loginUser($admin);

        $documentRepo = self::getContainer()->get(CDocumentRepository::class);
        $documentCountBefore = $documentRepo->count([]);

        $course = $this->createCourse('Test');
        $admin = $this->getUser('admin');

        $document = (new CDocument())
            ->setFiletype('file')
            ->setTitle('title123')
            ->setParent($course)
            ->setCreator($admin)
            ->addCourseLink($course)
        ;

        $documentRepo->create($document);

        $this->assertSame($documentCountBefore + 1, $documentRepo->count([]));

        $path = $this->getUploadedFile()->getRealPath();
        $resourceFile = $documentRepo->addFileFromPath($document, 'logo.png', $path, true);

        $this->assertNotNull($resourceFile);

        /** @var CDocument $document */
        $document = $documentRepo->find($document->getIid());
        $node = $document->getResourceNode();
        $this->assertTrue($node->hasResourceFile());

        $client->request('GET', '/courses/'.$course->getCode().'/document/title123');
        $id = $node->getUuid()->toRfc4122();
        $this->assertResponseRedirects('/r/document/file/'.$id.'/view');
    }
}
