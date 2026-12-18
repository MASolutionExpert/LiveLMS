<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security\Authenticator;

use LiveLMS\CoreBundle\Security\Learner\LearnerAccess;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class LearnerCodeAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private LearnerAccess $access,
        private CsrfTokenManagerInterface $csrf,
        private TokenStorageInterface $tokens
    ) {}
    public function supports(Request $request): ?bool
    {
        return 'learner_verify' === $request->attributes->get('_route') && $request->isMethod('POST') && !$this->tokens->getToken()?->getUser();
    }
    public function authenticate(Request $request): Passport
    {
        $form = $request->request;
        $session = $request->getSession()->get('learner_ticket');
        if (!$session || !$this->csrf->isTokenValid(new CsrfToken('learner', $form->getString('_token')))) {
            throw new AuthenticationException();
        }
        $user = $this->access->verify($form->getString('phone'), $form->getString('code'), (string) $request->getClientIp(), $session);
        if (!$user) {
            throw new AuthenticationException();
        }

        return new SelfValidatingPassport(new UserBadge($user->getUserIdentifier(), static fn () => $user));
    }
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $request->getSession()->remove('learner_ticket');

        return new RedirectResponse('/', 303);
    }
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new RedirectResponse('/learner/sign-in?retry=1', 303);
    }
}
