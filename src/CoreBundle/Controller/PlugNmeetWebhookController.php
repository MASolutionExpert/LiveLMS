<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use DateTime;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ConferenceActivity;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Security\SessionCourseRole;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use const FILTER_VALIDATE_INT;

final class PlugNmeetWebhookController
{
    #[Route('/conference/plugnmeet/events', name: 'plugnmeet_events', methods: ['POST'])]
    public function __invoke(Request $request, PlugNmeetClient $client, EntityManagerInterface $em): Response
    {
        $body = $request->getContent();
        $token = $request->headers->get('Hash-Token') ?? $request->headers->get('Authorization', '');
        if (\strlen($body) > 1048576 || !$client->authentic($body, preg_replace('/^Bearer /i', '', $token))) {
            return new Response('', 401);
        }
        $event = json_decode($body, true);
        $kind = $event['event'] ?? null;
        if (!\in_array($kind, ['participant_joined', 'participant_left', 'session_ended'], true)) {
            return new Response('', 204);
        }
        $room = $event['room']['room_id'] ?? null;
        $sid = $event['room']['sid'] ?? null;
        $time = filter_var($event['createdAt'] ?? null, FILTER_VALIDATE_INT);
        if (!\is_string($room) || '' === $room || !\is_string($sid) || '' === $sid || !$time || $time > time() + 60 || !\is_string($event['id'] ?? null) || '' === $event['id']) {
            return new Response('', 400);
        }

        $em->wrapInTransaction(function () use ($em, $room, $sid, $event, $kind, $time): void {
            $matches = $em->getRepository(ConferenceMeeting::class)->findBy(['serviceProvider' => 'plugnmeet', 'remoteId' => $room], null, 2);
            if (1 !== \count($matches)) {
                return;
            }
            $meeting = $matches[0];
            $em->lock($meeting, LockMode::PESSIMISTIC_WRITE);
            $start = $meeting->getStartAt()?->getTimestamp();
            $end = $meeting->getEndAt()?->getTimestamp();
            if (!$start || !$end || $time < $start || ('participant_joined' === $kind && $time >= $end)) {
                return;
            }
            $at = (new DateTime())->setTimestamp(min($time, $end));
            $key = hash('sha256', $sid);
            $repo = $em->getRepository(ConferenceActivity::class);
            $criteria = ['meeting' => $meeting, 'type' => 'plugnmeet', 'event' => $key];
            $ended = $repo->findOneBy($criteria + ['participant' => null]);
            if ('session_ended' === $kind) {
                if ($ended) {
                    return;
                }
                $marker = (new ConferenceActivity())->setMeeting($meeting)->setType('plugnmeet')->setEvent($key)->setInAt(null)->setOutAt($at)->setClose(true);
                $em->persist($marker);
                foreach ($repo->findBy($criteria + ['outAt' => null]) as $open) {
                    $open->setOutAt($at)->setClose(true);
                }

                return;
            }
            $part = $event['participant'] ?? [];
            if (!\is_string($part['identity'] ?? null) || !preg_match('/^lms-([1-9]\d{0,8})$/D', $part['identity'], $m) || !\is_string($part['sid'] ?? null) || '' === $part['sid']) {
                return;
            }
            $user = $em->find(User::class, (int) $m[1]);
            if (!$user) {
                return;
            }
            $connection = hash('sha256', $part['sid']);
            $row = $repo->findOneBy($criteria + ['participant' => $user, 'activityData' => $connection]);
            if (!$row) {
                $course = $meeting->getCourse();
                $session = $meeting->getSession();
                $portal = $meeting->getAccessUrl();
                $linked = static fn ($k, $rel) => $rel->getUrl()?->getId() === $portal->getId();
                if (!$portal || !$course || !$course->getUrls()->exists($linked) || !$user->getPortals()->exists($linked)
                    || ($session ? (!$session->getUrls()->exists($linked) || !SessionCourseRole::resolve($user, $course, $session))
                        : (!$course->hasUserAsStudent($user) && !$course->hasUserAsTeacher($user)))) {
                    return;
                }
                $row = (new ConferenceActivity())->setMeeting($meeting)->setParticipant($user)->setType('plugnmeet')->setEvent($key)->setActivityData($connection)->setInAt(null);
                $em->persist($row);
            }
            // One interval per connection. Duplicate notifications cannot extend attendance.
            if ('participant_joined' === $kind && !$row->getInAt()) {
                $row->setInAt($at);
                if ($ended && !$row->getOutAt()) {
                    $row->setOutAt($ended->getOutAt())->setClose(true);
                }
            } elseif ('participant_left' === $kind && (!$row->getOutAt() || $at < $row->getOutAt())) {
                $row->setOutAt($at)->setClose(true);
            }
        });

        return new Response('', 204);
    }
}
