<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\AccessUrlRelCourse;
use LiveLMS\CoreBundle\Entity\AccessUrlRelUser;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\SessionRelCourse;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AdminPageQueryHelper;
use LiveLMS\CoreBundle\Repository\Node\IllustrationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class CourseInformationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AccessUrlHelper $accessUrls,
        private readonly IllustrationRepository $illustrations,
    ) {}

    #[Route('/admin/course-information-data/{id}', name: 'admin_course_information_data', requirements: ['id' => '\d+'], methods: ['GET'], priority: 10)]
    public function data(int $id): JsonResponse
    {
        $actor = $this->getUser();
        $url = $this->accessUrls->getCurrent();
        if (!$actor instanceof User || 1 !== $actor->getActive() || !$url instanceof AccessUrl || null === $url->getId() || 1 !== $url->getActive()) {
            throw $this->createAccessDeniedException();
        }
        if (!$actor->getPortals()->exists(static fn (int $key, AccessUrlRelUser $portal): bool => $url->getId() === $portal->getUrl()?->getId())) {
            throw $this->createAccessDeniedException();
        }
        $course = $this->em->find(Course::class, $id);
        if (!$course instanceof Course || $course->isDeleted()) {
            throw $this->createNotFoundException();
        }
        if (!$course->getUrls()->exists(static fn (int $key, AccessUrlRelCourse $portal): bool => $url->getId() === $portal->getUrl()?->getId())) {
            throw $this->createAccessDeniedException();
        }

        $users = AdminPageQueryHelper::getUsersForCourseInformation($this->em, $id, $this->accessUrls->isMultiple() ? $url->getId() : null);
        $sessions = $this->em->createQueryBuilder()
            ->select('DISTINCT s.id AS id, s.title AS title')
            ->from(SessionRelCourse::class, 'sc')
            ->innerJoin('sc.session', 's')
            ->innerJoin('s.urls', 'portal')
            ->where('IDENTITY(sc.course) = :courseId')
            ->andWhere('IDENTITY(portal.url) = :urlId')
            ->setParameter('courseId', $id)
            ->setParameter('urlId', $url->getId())
            ->orderBy('s.title', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getArrayResult()
        ;

        return $this->json([
            'id' => $id,
            'title' => $course->getTitle(),
            'code' => $course->getCode(),
            'pictureUrl' => $this->illustrations->getIllustrationUrl($course, 'course_picture_medium'),
            'westernNameOrder' => (bool) api_is_western_name_order(),
            'users' => $users,
            'sessions' => $sessions,
        ], 200, ['Cache-Control' => 'private, no-store']);
    }
}
