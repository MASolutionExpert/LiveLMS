<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\EventSubscriber;

use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Security\AcademyProfile;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final readonly class AcademyAccessSubscriber implements EventSubscriberInterface
{
    public const BLOCKED_HEADER = 'X-LiveLMS-Academy-Blocked';
    public function __construct(
        private TokenStorageInterface $tokens
    ) {}
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['restrict', 4]];
    }
    public function restrict(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $user = $this->tokens->getToken()?->getUser();
        if (!$user instanceof User || !AcademyProfile::forUser($user)) {
            return;
        }
        $request = $event->getRequest();
        $route = $request->attributes->get('_route');
        if (!$request->request->getBoolean('load_legacy') && \in_array($route, [
            'academy_home', 'academy_users', 'academy_courses', 'academy_new_course', 'academy_rooms', 'academy_new_room', 'academy_join', 'academy_guest', 'academy_course', 'academy_account', 'academy_create', 'academy_add', 'academy_video', 'academy_end',
            'plugnmeet_join', 'logout', 'login_json', 'login_2fa', 'account_two_factor_setup', 'account_two_factor_verify',
            'livelms_core_account_change_password', 'theme_asset', 'theme_logo', 'platform_config_list',
        ], true)) {
            return;
        }
        $response = $request->isMethod('GET') && 'html' === $request->getPreferredFormat() && !str_starts_with($request->getPathInfo(), '/api/')
            ? new RedirectResponse('/academy', 303) : new Response('', 403);
        $response->headers->set(self::BLOCKED_HEADER, '1');
        $event->setResponse($response);
    }
}
