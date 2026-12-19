<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Academy;

use Bbb;
use BigBlueButtonBN;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Helpers\PluginHelper;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

use const CURLOPT_FOLLOWLOCATION;
use const CURLOPT_TIMEOUT;

final readonly class AcademyRooms
{
    public function __construct(
        private PlugNmeetClient $plug,
        private PluginHelper $plugins,
        #[Autowire('%kernel.secret%')]
        private string $secret
    ) {}
    public function invitation(ConferenceMeeting $meeting): string
    {
        return hash_hmac('sha256', 'invite:'.$meeting->getAccessUrl()->getId().':'.$meeting->getId().':'.$meeting->getRemoteId(), $this->secret);
    }
    private function bbb(): ?BigBlueButtonBN
    {
        if (!$this->plugins->isPluginEnabled('Bbb')) {
            return null;
        }
        $plugin = $this->plugins->loadLegacyPlugin('Bbb');
        if (!$plugin || 'true' !== $plugin->get('tool_enable')) {
            return null;
        }
        $host = rtrim((string) $plugin->get('host'), '/');
        $salt = (string) $plugin->get('salt');
        if (!preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?(?:/bigbluebutton)?$~iD', $host) || '' === $salt) {
            return null;
        }

        require_once \dirname(__DIR__, 4).'/public/plugin/Bbb/lib/bbb_api.php';

        return new BigBlueButtonBN($host.(str_ends_with($host, '/bigbluebutton') ? '/' : '/bigbluebutton/'), $salt, [CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false]);
    }
    public function ready(string $engine): bool
    {
        return 'bbb' === $engine ? null !== $this->bbb() : ('plugnmeet' === $engine && $this->plug->configured());
    }
    public function live(ConferenceMeeting $m): bool
    {
        return $m->isOpen() && !$m->getClosedAt() && $m->getStartAt() && $m->getEndAt() && $m->getStartAt()->getTimestamp() <= time() && time() < $m->getEndAt()->getTimestamp();
    }
    public function enter(ConferenceMeeting $m, ?int $id, string $name, bool $moderator): ?string
    {
        if (!$this->live($m) || (!$id && $moderator)) {
            throw new ServiceUnavailableHttpException();
        }
        $room = $m->getRemoteId();
        $minutes = (int) ceil(($m->getEndAt()->getTimestamp() - time()) / 60);
        if ('plugnmeet' === $m->getServiceProvider()) {
            $active = $this->plug->active($room);
            if (false === $active && !$moderator) {
                return null;
            }
            if (null === $active || (!$active && !$this->plug->start($room, $m->getTitle(), $minutes, $m->getAccessUrl()->getUrl()))) {
                throw new ServiceUnavailableHttpException();
            }
            if (!$this->live($m)) {
                throw new ServiceUnavailableHttpException();
            }

            return ($id ? $this->plug->joinUrl($room, $id, $name, $moderator) : $this->plug->guestUrl($room, $name)) ?? throw new ServiceUnavailableHttpException();
        }
        $bbb = $this->bbb() ?? throw new ServiceUnavailableHttpException();
        $state = $bbb->isMeetingRunningWithXmlResponseArray($room);
        if ('SUCCESS' !== $state['returncode']) {
            throw new ServiceUnavailableHttpException();
        }
        $params = ['meetingId' => $room, 'meetingName' => $m->getTitle(), 'duration' => $minutes, 'attendeePw' => hash_hmac('sha256', 'attend:'.$room, $this->secret), 'moderatorPw' => hash_hmac('sha256', 'host:'.$room, $this->secret)];
        if (!$state['running']) {
            if (!$moderator) {
                return null;
            }
            if ('SUCCESS' !== $bbb->createMeetingWithXmlResponseArray($params)['returncode']) {
                throw new ServiceUnavailableHttpException();
            }
            if ($this->plugins->loadLegacyPlugin('Bbb')->webhooksEnabled()) {
                require_once \dirname(__DIR__, 4).'/public/plugin/Bbb/lib/bbb.lib.php';
                (new Bbb())->ensureWebhooksOnJoin($room);
            }
        }
        if (!$this->live($m)) {
            throw new ServiceUnavailableHttpException();
        }

        return $bbb->getJoinMeetingURL($params + ['username' => $name, 'userID' => $id ?: 'guest-'.bin2hex(random_bytes(12)), 'password' => $params[$moderator ? 'moderatorPw' : 'attendeePw']]);
    }
    public function end(ConferenceMeeting $m): bool
    {
        $room = $m->getRemoteId();
        if ('plugnmeet' === $m->getServiceProvider()) {
            return $this->plug->end($room);
        }
        $bbb = $this->bbb();

        return $bbb && 'SUCCESS' === $bbb->endMeetingWithXmlResponseArray(['meetingId' => $room, 'password' => hash_hmac('sha256', 'host:'.$room, $this->secret)])['returncode'];
    }
}
