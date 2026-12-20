<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\ConferenceActivity;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AccessUrlScopeHelper;
use LiveLMS\CoreBundle\Helpers\StudentViewHelper;
use LiveLMS\CoreBundle\Repository\ConferenceMeetingRepository;
use LiveLMS\CoreBundle\Security\Authorization\Voter\SessionVoter;
use LiveLMS\CoreBundle\Security\CourseAccessResolver;
use LiveLMS\CoreBundle\Security\SessionCourseRole;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetAttendance;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class PlugNmeetController extends BaseController
{
    #[Route('/conference/plugnmeet/join/{id}', name: 'plugnmeet_join', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function join(AccessUrlScopeHelper $scope, int $id, Request $request, ConferenceMeetingRepository $meetings, AccessUrlHelper $urls, CourseAccessResolver $access, StudentViewHelper $studentView, PlugNmeetClient $provider): Response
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

        $moderator = ($this->canManageCourse($scope, $user, $portal, $course, $meeting->getSession())
            || $this->moderator($user, $portal, $course, $meeting->getSession(), $access)) && !$studentView->isActive();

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
            if (str_starts_with($meeting->getRemoteId(), self::PREFIX)) {
                $active = $provider->active($meeting->getRemoteId());
                if (null === $active) {
                    throw new ServiceUnavailableHttpException();
                }
                if (!$active && !$moderator) {
                    return $this->render('@LiveLMSCore/Conference/join.html.twig', [
                        'title' => $meeting->getTitle(),
                        'intent' => $intent,
                        'waiting' => true,
                    ], new Response('', 409, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']));
                }
                $seconds = $meeting->getEndAt()->getTimestamp() - time();
                if ($seconds <= 0) {
                    throw $this->createNotFoundException();
                }
                if (!$active && !$provider->start($meeting->getRemoteId(), $meeting->getTitle(), (int) ceil($seconds / 60), $portal->getUrl())) {
                    throw new ServiceUnavailableHttpException();
                }
            }
            if (time() >= $meeting->getEndAt()->getTimestamp()) {
                throw $this->createNotFoundException();
            }
            $url = $provider->joinUrl($meeting->getRemoteId(), $user->getId(), $user->getFullName(), $moderator);
            if (null === $url) {
                throw new ServiceUnavailableHttpException();
            }
            $response = $this->redirect($url, Response::HTTP_SEE_OTHER);
        }
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private const PREFIX = 'lms-scheduled-';

    private function canManageCourse(AccessUrlScopeHelper $scope, User $user, AccessUrl $portal, Course $course, ?Session $session): bool
    {
        return $scope->canGrantGlobalAdminRole($user) && !$this->isGranted('IS_IMPERSONATOR')
            && $course->getUrls()->exists(static fn ($k, $rel) => $rel->getUrl()?->getId() === $portal->getId())
            && (!$session || ($session->hasCourse($course)
                && $session->getUrls()->exists(static fn ($k, $rel) => $rel->getUrl()?->getId() === $portal->getId())));
    }

    private function moderator(User $user, AccessUrl $portal, Course $course, ?Session $session, CourseAccessResolver $access): bool
    {
        $onPortal = static fn ($key, $link): bool => $link->getUrl()?->getId() === $portal->getId();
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

        return $moderator;
    }

    #[Route('/conference/plugnmeet/course/{meetingCourseId}/{meetingSessionId}', name: 'plugnmeet_schedule', requirements: ['meetingCourseId' => '\d+', 'meetingSessionId' => '\d+'], methods: ['GET', 'POST'])]
    public function schedule(AccessUrlScopeHelper $scope, int $meetingCourseId, int $meetingSessionId, Request $request, EntityManagerInterface $em, AccessUrlHelper $urls, CourseAccessResolver $access, StudentViewHelper $studentView, PlugNmeetClient $provider, CsrfTokenManagerInterface $csrf): Response
    {
        $user = $this->getUser();
        $portal = $urls->getCurrent();
        if (!$user instanceof User || !$user->isActive() || !$portal || 1 !== $portal->getActive()) {
            throw $this->createNotFoundException();
        }
        $course = $em->find(Course::class, $meetingCourseId);
        $session = $meetingSessionId ? $em->find(Session::class, $meetingSessionId) : null;
        if (!$course || ($meetingSessionId && !$session)) {
            throw $this->createNotFoundException();
        }
        $administrator = $this->canManageCourse($scope, $user, $portal, $course, $session);
        $operator = $session && $user->hasRole('ROLE_SESSION_MANAGER')
            && $session->hasUserAsSessionAdmin($user) && $session->hasCourse($course)
            && !$course->isHidden()
            && $session->getUrls()->exists(static fn ($k, $rel) => $rel->getUrl()?->getId() === $portal->getId())
            && $course->getUrls()->exists(static fn ($k, $rel) => $rel->getUrl()?->getId() === $portal->getId())
            && $user->getPortals()->exists(static fn ($k, $rel) => $rel->getUrl()?->getId() === $portal->getId());
        $canSchedule = ($administrator || $operator || $this->moderator($user, $portal, $course, $session, $access)) && !$studentView->isActive();
        if (!$provider->configured()) {
            if (!$request->isMethod('GET') || $request->query->getBoolean('attendance')) {
                throw new ServiceUnavailableHttpException();
            }

            return $this->json([
                'items' => [],
                'token' => null,
                'configured' => false,
                'settings' => $administrator && $canSchedule ? $this->generateUrl('plugnmeet_settings') : null,
            ], 200, ['Cache-Control' => 'private, no-store']);
        }
        if ($request->isMethod('GET') && $request->query->getBoolean('attendance')) {
            if (!$canSchedule) {
                throw $this->createAccessDeniedException();
            }
            $query = $em->createQueryBuilder()
                ->select('a,m,u')->from(ConferenceActivity::class, 'a')->join('a.meeting', 'm')->join('a.participant', 'u')
                ->where('m.course = :course AND m.accessUrl = :portal AND m.serviceProvider = :provider AND a.type = :provider')
                ->andWhere('m.group IS NULL AND m.startAt >= :since AND a.inAt IS NOT NULL AND a.outAt IS NOT NULL')
                ->setParameter('course', $course)->setParameter('portal', $portal)->setParameter('provider', 'plugnmeet')
                ->setParameter('since', new DateTimeImmutable('-30 days'))->orderBy('m.startAt', 'DESC')
            ;
            if ($session) {
                $query->andWhere('m.session = :session')->setParameter('session', $session);
            } else {
                $query->andWhere('m.session IS NULL');
            }

            return $this->json((new PlugNmeetAttendance())->summarize($query->getQuery()->getResult()), 200, ['Cache-Control' => 'private, no-store']);
        }
        $intent = 'schedule_'.$portal->getId().'_'.$meetingCourseId.'_'.$meetingSessionId;
        if ($request->isMethod('POST')) {
            if (!$canSchedule || !$this->isCsrfTokenValid($intent, $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $title = trim($request->request->getString('title'));
            $start = $request->request->getInt('start');
            $duration = $request->request->getInt('minutes');
            if ('' === $title || mb_strlen($title) > 150 || $start < time() - 60 || $start > 253402214400 || $duration < 1 || $duration > 1440) {
                throw new BadRequestHttpException();
            }
            $meeting = (new ConferenceMeeting())
                ->setCourse($course)->setSession($session)->setAccessUrl($portal)->setUser($user)
                ->setServiceProvider('plugnmeet')->setTitle($title)->setVisibility(1)->setStatus(1)
                ->setRemoteId(self::PREFIX.bin2hex(random_bytes(16)))
                ->setStartAt((new DateTime())->setTimestamp($start))
                ->setEndAt((new DateTime())->setTimestamp($start + 60 * $duration))
            ;
            $em->persist($meeting);
            $em->flush();
        }
        $rows = $em->getRepository(ConferenceMeeting::class)->createQueryBuilder('m')
            ->where('m.course = :course AND m.accessUrl = :portal AND m.serviceProvider = :provider')
            ->andWhere('m.visibility = 1 AND m.status = 1 AND m.closedAt IS NULL AND m.endAt > :now AND m.startAt IS NOT NULL AND m.group IS NULL')
            ->setParameter('course', $course)->setParameter('portal', $portal)->setParameter('provider', 'plugnmeet')->setParameter('now', new DateTimeImmutable())
            ->orderBy('m.startAt', 'ASC')
        ;
        if ($session) {
            $rows->andWhere('m.session = :session')->setParameter('session', $session);
        } else {
            $rows->andWhere('m.session IS NULL');
        }
        $items = [];
        foreach ($rows->getQuery()->getResult() as $row) {
            $items[] = ['title' => $row->getTitle(), 'start' => $row->getStartAt()->getTimestamp(), 'end' => $row->getEndAt()->getTimestamp(), 'join' => $this->generateUrl('plugnmeet_join', ['id' => $row->getId()])];
        }

        return $this->json(['items' => $items, 'token' => $canSchedule ? $csrf->getToken($intent)->getValue() : null], 200, ['Cache-Control' => 'private, no-store']);
    }
}
