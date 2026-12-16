<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Api;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\ResourceLink;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CourseBundle\Entity\CBlog;
use LiveLMS\CourseBundle\Repository\CBlogRepository;
use LiveLMS\CourseBundle\Repository\CShortcutRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UpdateVisibilityBlog extends AbstractController
{
    public function __construct(
        private readonly CidReqHelper $cidReqHelper,
        private readonly Security $security,
        private readonly EntityManagerInterface $em,
        private readonly CShortcutRepository $shortcutRepository,
    ) {}

    public function __invoke(CBlog $blog, CBlogRepository $repo): CBlog
    {
        /** @var Course|null $course */
        $course = $this->cidReqHelper->getDoctrineCourseEntity();

        /** @var Session|null $session */
        $session = $this->cidReqHelper->getDoctrineSessionEntity();

        /** @var User|null $currentUser */
        $currentUser = $this->security->getUser();

        if (!$course || !$currentUser) {
            return $blog;
        }

        if (!$blog->hasResourceNode()) {
            $repo->addResourceNode($blog, $currentUser, $course);
        }
        if (null === $blog->getResourceNode()->getParent()) {
            $blog->getResourceNode()->setParent($course->getResourceNode());
            $this->em->persist($blog->getResourceNode());
        }
        if (!$blog->getFirstResourceLinkFromCourseSession($course, $session)) {
            $blog->addCourseLink($course, $session);
            $this->em->persist($blog);
        }

        $link = $blog->getFirstResourceLinkFromCourseSession($course, $session);
        $wasVisible = $link && ResourceLink::VISIBILITY_PUBLISHED === $link->getVisibility();

        if ($wasVisible) {
            $this->shortcutRepository->hardDeleteShortcutsForCourse($blog, $course);
            $this->em->flush();

            $repo->setVisibilityDraft($blog, $course, $session);
        } else {
            $repo->setVisibilityPublished($blog, $course, $session);
            $this->shortcutRepository->addShortCut($blog, $currentUser, $course, $session);
        }

        $this->em->flush();

        return $blog;
    }
}
