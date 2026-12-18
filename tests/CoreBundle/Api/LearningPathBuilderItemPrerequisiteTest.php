<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Api;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\ResourceLink;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\Node\CourseRepository;
use LiveLMS\CoreBundle\Service\LearningPath\ExercisePathProgress;
use LiveLMS\CourseBundle\Entity\CLp;
use LiveLMS\CourseBundle\Entity\CLpItem;
use LiveLMS\CourseBundle\Entity\CLpItemView;
use LiveLMS\CourseBundle\Entity\CLpView;
use LiveLMS\CourseBundle\Repository\CLpItemRepository;
use LiveLMS\CourseBundle\Repository\CLpRepository;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

/**
 * The learning path builder and the MCP tool share LearningPathItemPrerequisiteService: the endpoint
 * must keep answering 204 / 400 / 404 exactly as it did before the rules moved there.
 */
final class LearningPathBuilderItemPrerequisiteTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testPendingExerciseResultCountsBeforeFlushAndOnlyInItsOwnView(): void
    {
        [$course, $teacher, $path, $quiz, $document] = $this->bootstrap(bin2hex(random_bytes(4)));
        $em = $this->getEntityManager();
        $quiz->setItemType('quiz');
        $view = (new CLpView())->setLp($path)->setCourse($course)->setUser($teacher)
            ->setViewCount(1)->setLastItem((int) $quiz->getIid())->setProgress(0)
        ;
        $em->persist($view);
        $pending = (new CLpItemView())->setItem($quiz)->setView($view)->setViewCount(1)
            ->setStartTime(time())->setTotalTime(0)->setScore(0.0)->setStatus('incomplete')
        ;
        $em->persist($pending);
        $other = (new CLpView())->setLp($path)->setCourse($course)->setUser($teacher)
            ->setViewCount(2)->setLastItem((int) $document->getIid())->setProgress(50)
        ;
        $em->persist($other);
        $em->persist((new CLpItemView())->setItem($document)->setView($other)->setViewCount(1)
            ->setStartTime(time())->setTotalTime(0)->setScore(0.0)->setStatus('completed'));
        $em->flush();

        $service = new ExercisePathProgress($em);
        self::assertSame(0, $service->update($pending)['progress']);
        $pending->setStatus('failed');
        self::assertSame(50, $service->update($pending)['progress']);
        $em->flush();
        $pending->setStatus('passed');
        self::assertSame(1, $service->update($pending)['completedItems']);
        $pending->setStatus('incomplete');
        self::assertSame(0, $service->update($pending)['progress']);
        self::assertSame(0, $view->getProgress());
        $pending->setStatus('passed');
        $em->persist((new CLpItemView())->setItem($document)->setView($view)->setViewCount(1)
            ->setStartTime(time())->setTotalTime(0)->setScore(0.0)->setStatus('completed'));
        $em->flush();
        self::assertSame(100, $service->update($pending)['progress']);
        $em->flush();
        $em->refresh($view);
        self::assertSame(100, $view->getProgress());
    }

    public function testBuilderDeleteRouteAcceptsNumericItemId(): void
    {
        $router = self::getContainer()->get('router');
        $context = $router->getContext();
        $method = $context->getMethod();

        try {
            $context->setMethod('POST');
            $route = $router->match('/api/learning_path_builder_items/123/delete');
        } finally {
            $context->setMethod($method);
        }
        self::assertSame('123', $route['itemId']);
    }

    public function testTeacherSetsThePrerequisiteOfALaterItem(): void
    {
        [$course, $teacher, $lp, $first, $second] = $this->bootstrap('ok');

        $this->patch($teacher, $course, $second, ['lpId' => $lp->getIid(), 'prerequisiteId' => $first->getIid()]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame((string) $first->getIid(), $this->freshItem($second)->getPrerequisite());
    }

    public function testAnItemCannotRequireALaterItem(): void
    {
        [$course, $teacher, $lp, $first, $second] = $this->bootstrap('order');

        $this->patch($teacher, $course, $first, ['lpId' => $lp->getIid(), 'prerequisiteId' => $second->getIid()]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertNotSame((string) $second->getIid(), (string) $this->freshItem($first)->getPrerequisite());
    }

    public function testAPrerequisiteOfAnotherLearningPathIsNotFound(): void
    {
        [$course, $teacher, $lp, , $second] = $this->bootstrap('foreign');
        [, , , $foreign] = $this->bootstrap('foreign_lp', $course, $teacher);

        $this->patch($teacher, $course, $second, ['lpId' => $lp->getIid(), 'prerequisiteId' => $foreign->getIid()]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testZeroClearsThePrerequisite(): void
    {
        [$course, $teacher, $lp, $first, $second] = $this->bootstrap('clear');
        $this->patch($teacher, $course, $second, ['lpId' => $lp->getIid(), 'prerequisiteId' => $first->getIid()]);

        $this->patch($teacher, $course, $second, ['lpId' => $lp->getIid(), 'prerequisiteId' => 0]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame('', (string) $this->freshItem($second)->getPrerequisite());
    }

    /**
     * @return array{0: Course, 1: User, 2: CLp, 3: CLpItem, 4: CLpItem}
     */
    private function bootstrap(string $suffix, ?Course $course = null, ?User $teacher = null): array
    {
        if (null === $course) {
            /** @var CourseRepository $courseRepo */
            $courseRepo = self::getContainer()->get(CourseRepository::class);
            $course = $this->createCourse('LPB Prereq '.$suffix);
            $teacher = $this->createUser('lpb_prereq_teacher_'.$suffix);
            $course->addUserAsTeacher($teacher);
            $courseRepo->update($course);
        }

        /** @var CLpRepository $lpRepo */
        $lpRepo = self::getContainer()->get(CLpRepository::class);

        /** @var CLpItemRepository $itemRepo */
        $itemRepo = self::getContainer()->get(CLpItemRepository::class);

        $lp = (new CLp())
            ->setTitle('LP '.$suffix)
            ->setParent($course)
            ->setCreator($teacher)
            ->setLpType(CLp::LP_TYPE)
            ->addCourseLink($course, null, null, ResourceLink::VISIBILITY_PUBLISHED)
        ;
        $lpRepo->createLp($lp);
        $root = $itemRepo->getRootItem((int) $lp->getIid());

        $items = [];
        foreach ([1, 2] as $order) {
            $item = (new CLpItem())
                ->setLp($lp)
                ->setParent($root)
                ->setItemType('document')
                ->setTitle('Item '.$order)
                ->setPath('0')
                ->setRef('0')
                ->setDisplayOrder($order)
                ->setPrerequisite('')
            ;
            $itemRepo->create($item);
            $items[] = $item;
        }

        return [$course, $teacher, $lp, $items[0], $items[1]];
    }

    /**
     * @param array<string, mixed> $json
     */
    private function patch(User $user, Course $course, CLpItem $item, array $json): void
    {
        $this->createClientWithCredentials($this->getUserTokenFromUser($user))->request(
            'PATCH',
            '/api/learning_path_builder_items/'.$item->getIid().'/prerequisite?cid='.$course->getId(),
            [
                'json' => $json,
                'headers' => ['Content-Type' => 'application/merge-patch+json'],
            ]
        );
    }

    private function freshItem(CLpItem $item): CLpItem
    {
        $em = $this->getEntityManager();
        $em->clear();

        return $em->getRepository(CLpItem::class)->find($item->getIid());
    }
}
