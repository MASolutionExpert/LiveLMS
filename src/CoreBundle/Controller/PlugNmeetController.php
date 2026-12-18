<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use DateTimeImmutable;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\StudentViewHelper;
use LiveLMS\CoreBundle\Repository\ConferenceMeetingRepository;
use LiveLMS\CoreBundle\Security\Authorization\Voter\SessionVoter;
use LiveLMS\CoreBundle\Security\CourseAccessResolver;
use LiveLMS\CoreBundle\Security\SessionCourseRole;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class PlugNmeetController extends BaseController
{
    #[Route('/conference/plugnmeet/join/{id}', name: 'plugnmeet_join', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function join(int $id, Request $request, ConferenceMeetingRepository $meetings, AccessUrlHelper $urls, CourseAccessResolver $access, StudentViewHelper $studentView, PlugNmeetClient $provider): Response
    {
        $user = $this->getUser();
        $portal = $urls->getCurrent();
        $meeting = $meetings->find($id);
        $course = $meeting?->getCourse();
        $now = new DateTimeImmutable();
        if (!$provider->configured() || !$user instanceof User || !$user->isActive()
            || !$portal || 1 !== $portal->getActive() || !$meeting || !$course
            || 'plugnmeet' !== $meeting->getServiceProvider() || !$meeting->getRemoteId()
            || $meeting->getAccessUrl()?->getId() !== $portal->getId()
            || !$meeting->isVisible() || !$meeting->isOpen() || $meeting->getClosedAt()
            || 1 !== $meetings->count(['serviceProvider' => 'plugnmeet', 'remoteId' => $meeting->getRemoteId()])
            || !$meeting->getStartAt() || !$meeting->getEndAt()
            || $now < $meeting->getStartAt() || $now >= $meeting->getEndAt()
        ) {
            throw $this->createNotFoundException();
        }

        $onPortal = static fn ($key, $link): bool => $link->getUrl()?->getId() === $portal->getId();
        $session = $meeting->getSession();
        if (!$user->getPortals()->exists($onPortal) || !$course->getUrls()->exists($onPortal)
            || [] === $access->resolveCourseRoles($user, $course, $session)
        ) {
            throw $this->createAccessDeniedException();
        }

        if ($session) {
            $role = SessionCourseRole::resolve($user, $course, $session);
            if (!$role || !$session->getUrls()->exists($onPortal)) {
                throw $this->createAccessDeniedException();
            }
            $session->setCurrentCourse($course);
            $this->denyAccessUnlessGranted(SessionVoter::VIEW, $session);
            $moderator = SessionCourseRole::Instructor === $role;
        } else {
            $moderator = $course->hasUserAsTeacher($user);
            if (!$moderator && !$course->hasUserAsStudent($user)) {
                throw $this->createAccessDeniedException();
            }
        }

        // Group-scoped rooms require a separate membership policy.
        if ($meeting->getGroup()) {
            throw $this->createAccessDeniedException();
        }
        $intent = 'plugnmeet_join_'.$id;
        if ($request->isMethod('GET')) {
            $response = $this->render('@LiveLMSCore/Conference/join.html.twig', ['title' => $meeting->getTitle(), 'intent' => $intent]);
        } else {
            if (!$this->isCsrfTokenValid($intent, $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $url = $provider->joinUrl($meeting->getRemoteId(), $user->getId(), $user->getFullName(), $moderator && !$studentView->isActive());
            if (null === $url) {
                throw new ServiceUnavailableHttpException();
            }
            $response = $this->redirect($url, Response::HTTP_SEE_OTHER);
        }
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
