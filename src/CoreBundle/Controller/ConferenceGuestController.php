<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Service\Academy\AcademyRooms;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ConferenceGuestController extends BaseController
{
    #[Route('/invite/{id}/{token}', name: 'academy_guest', requirements: ['id' => '\d+', 'token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function guest(int $id, string $token, Request $request, EntityManagerInterface $em, AccessUrlHelper $urls, AcademyRooms $rooms, PlugNmeetClient $provider): Response
    {
        $lock = $request->isMethod('POST') ? $provider->roomLock($id) : null;
        $m = $em->find(ConferenceMeeting::class, $id);
        $course = $m?->getCourse();
        $portal = $urls->getCurrent();
        if (!$portal || 1 !== $portal->getActive() || !$course || !$course->isActive() || $course->isDeleted() || Course::REGISTERED !== $course->getVisibility() || !preg_match('/^ROOM[0-9A-F]{16}$/D', $course->getCode())
            || !$course->getUrls()->exists(static fn ($k, $link) => $link->getUrl()?->getId() === $portal->getId())
            || $m->getAccessUrl()?->getId() !== $portal->getId() || !$m->isOpen() || !$m->isVisible() || $m->getClosedAt() || !$m->getStartAt() || $m->getEndAt()?->getTimestamp() <= time() || $m->getSession() || $m->getGroup() || !\in_array($m->getServiceProvider(), ['bbb', 'plugnmeet'], true) || !str_starts_with((string) $m->getRemoteId(), 'lms-scheduled-') || !hash_equals($rooms->invitation($m), $token)) {
            throw $this->createNotFoundException();
        }
        $headers = ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow'];
        $intent = 'guest_'.$id;
        $notice = $rooms->live($m) ? '' : 'زمان شروع کنفرانس هنوز نرسیده است.';
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid($intent, $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $name = trim($request->request->getString('name'));
            if (!$name || mb_strlen($name) > 60 || preg_match('/[<>\x00-\x1f]/', $name)) {
                $notice = 'نام معتبر وارد کنید.';
            } elseif (!$notice) {
                try {
                    $url = $rooms->enter($m, null, 'مهمان · '.$name, false);
                    if ($url) {
                        return new RedirectResponse($url, 303, $headers);
                    }
                    $notice = 'میزبان هنوز وارد نشده است. کمی بعد دوباره تلاش کنید.';
                } catch (Exception) {
                    $notice = 'اتصال به سرویس کنفرانس برقرار نشد.';
                }
            }
        }

        return $this->render('@LiveLMSCore/Academy/guest.html.twig', compact('m', 'intent', 'notice'), new Response('', 200, $headers));
    }
}
