<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CourseBundle\Repository;

use LiveLMS\CourseBundle\Entity\CForum;
use LiveLMS\CourseBundle\Entity\CLp;
use LiveLMS\CourseBundle\Entity\CLpCategory;
use LiveLMS\CourseBundle\Repository\CForumRepository;
use LiveLMS\CourseBundle\Repository\CLpCategoryRepository;
use LiveLMS\CourseBundle\Repository\CLpRepository;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class CLpRepositoryTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testCreateWithCategory(): void
    {
        $lpRepo = self::getContainer()->get(CLpRepository::class);
        $categoryRepo = self::getContainer()->get(CLpCategoryRepository::class);

        $lpCountBefore = $lpRepo->count([]);

        $course = $this->createCourse('new');
        $teacher = $this->createUser('teacher');

        $category = (new CLpCategory())
            ->setTitle('cat')
            ->setParent($course)
            ->setCreator($teacher)
        ;
        $categoryRepo->create($category);

        $lp = (new CLp())
            ->setTitle('lp')
            ->setTheme('livelms')
            ->setAuthor('author')
            ->setParent($course)
            ->setCreator($teacher)
            ->setLpType(CLp::LP_TYPE)
            ->setCategory($category)
        ;
        $this->assertHasNoEntityViolations($lp);
        $lpRepo->createLp($lp);

        $this->assertSame($lpCountBefore + 1, $lpRepo->count([]));
        $this->assertSame(1, $categoryRepo->count([]));
        $this->assertInstanceOf(CLpCategory::class, $lp->getCategory());

        $lpRepo->delete($lp);

        $this->assertSame($lpCountBefore, $lpRepo->count([]));
        $this->assertSame(1, $categoryRepo->count([]));
    }

    public function testCreateWithForum(): void
    {
        $lpRepo = self::getContainer()->get(CLpRepository::class);
        $forumRepo = self::getContainer()->get(CForumRepository::class);

        $course = $this->createCourse('new');
        $course2 = $this->createCourse('new2');
        $teacher = $this->createUser('teacher');

        $forum = (new CForum())
            ->setTitle('forum')
            ->setParent($course)
            ->setCreator($teacher)
            ->addCourseLink($course)
        ;
        $forumRepo->create($forum);

        $forum2 = (new CForum())
            ->setTitle('forum2')
            ->setParent($course2)
            ->setCreator($teacher)
            ->addCourseLink($course)
        ;
        $forumRepo->create($forum2);

        $lp = (new CLp())
            ->setTitle('lp')
            ->setParent($course)
            ->setCreator($teacher)
            ->setLpType(CLp::LP_TYPE)
            ->addCourseLink($course)
        ;
        $lp->getForums()->add($forum);
        $lp->getForums()->add($forum2);

        $lpRepo->createLp($lp);

        $this->assertSame(2, $lp->getForums()->count());

        $forum = $lpRepo->findForumByCourse($lp, $course);
        $this->assertNotNull($forum);
    }

    public function testFindAllByCourse(): void
    {
        $repo = self::getContainer()->get(CLpRepository::class);
        $request_stack = $this->getMockedRequestStack([
            'session' => ['studentview' => 1],
        ]);
        $repo->setRequestStack($request_stack);

        $course = $this->createCourse('new');
        $teacher = $this->createUser('teacher');

        $lp = (new CLp())
            ->setTitle('lp')
            ->setParent($course)
            ->setCreator($teacher)
            ->setLpType(CLp::LP_TYPE)
            ->addCourseLink($course)
        ;
        $repo->createLp($lp);

        $qb = $repo->findAllByCourse($course);
        $this->assertCount(1, $qb->getQuery()->getResult());
    }
}
