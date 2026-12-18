<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AccessUrlScopeHelper;
use LiveLMS\CoreBundle\Security\Learner\LearnerAccess;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\Routing\Attribute\Route;

final class LearnerAccessController extends BaseController
{
    private const HEADERS = ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];
    #[Route('/learner/verify', name: 'learner_verify', methods: ['POST'])]
    public function verify(): Response
    {
        throw $this->createAccessDeniedException();
    }

    #[Route('/learner/sign-in', name: 'learner_sign_in', methods: ['GET', 'POST'])]
    public function login(Request $request, LearnerAccess $access): Response
    {
        if ($this->getUser() || !$access->available()) {
            throw $this->createNotFoundException();
        }
        $sent = $request->isMethod('POST');
        if ($sent) {
            if (!$this->isCsrfTokenValid('learner', $request->request->getString('_token'))) {
                return new Response('', 403, self::HEADERS);
            }
            $ticket = bin2hex(random_bytes(32));
            $request->getSession()->set('learner_ticket', $ticket);
            $request->attributes->set('_learner_dispatch', $ticket);
        }

        return $this->render('@LiveLMSCore/Learner/login.html.twig', ['sent' => $sent, 'retry' => $request->query->getBoolean('retry')], new Response('', 200, self::HEADERS));
    }

    #[AsEventListener]
    public function deliver(TerminateEvent $event): void
    {
        $request = $event->getRequest();
        if ('learner_sign_in' === $request->attributes->get('_route') && $event->getResponse()->isSuccessful() && ($ticket = $request->attributes->get('_learner_dispatch'))) {
            $this->delivery->issue($request->request->getString('phone'), (string) $request->getClientIp(), $ticket);
        }
    }
    public function __construct(
        private LearnerAccess $delivery
    ) {}

    #[Route('/learner/approvals', name: 'learner_approvals', methods: ['GET', 'POST'])]
    public function manage(Request $request, LearnerAccess $access, AccessUrlScopeHelper $scope, AccessUrlHelper $urls): Response
    {
        $actor = $this->getUser();
        $portal = $urls->getCurrent();
        if (!$actor instanceof User || !$actor->isActive() || !$portal || 1 !== $portal->getActive() || $this->isGranted('IS_IMPERSONATOR')) {
            throw $this->createAccessDeniedException();
        }
        $admin = $scope->canGrantGlobalAdminRole($actor);
        $config = $access->settings();
        if (!$admin && (!$actor->hasRole('ROLE_SESSION_MANAGER') || $config['operator'] !== $actor->getId()
            || !$actor->getPortals()->exists(static fn ($k, $link) => $link->getUrl()?->getId() === $portal->getId()))) {
            throw $this->createAccessDeniedException();
        }
        $error = false;
        $page = max(0, $request->query->getInt('page'));
        if ($request->isMethod('POST')) {
            $input = $request->request;
            if (!$this->isCsrfTokenValid('approvals_'.$portal->getId(), $input->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }

            try {
                switch ($input->getString('action')) {
                    case 'settings':
                        if (!$admin) {
                            throw $this->createAccessDeniedException();
                        }
                        $access->configure($actor->getId(), $input->getString('url'), $input->getString('secret'), $input->getBoolean('enabled'), $input->getInt('operator'));

                        break;

                    case 'approve':
                        $access->approve($actor->getId(), $input->getString('rows'));

                        break;

                    case 'revoke':
                        $access->revoke($actor->getId(), $input->getInt('id'));

                        break;

                    default:
                        throw new InvalidArgumentException();
                }

                return $this->redirectToRoute('learner_approvals', ['page' => $page, 'saved' => 1], 303);
            } catch (InvalidArgumentException) {
                $error = true;
            }
        }

        return $this->render('@LiveLMSCore/Learner/manage.html.twig', ['admin' => $admin, 'config' => $config, 'urls' => $access->endpoints(), 'error' => $error, 'page' => $page, 'ids' => $access->approved($page), 'portal' => $portal->getId()], new Response('', $error ? 400 : 200, self::HEADERS));
    }
}
