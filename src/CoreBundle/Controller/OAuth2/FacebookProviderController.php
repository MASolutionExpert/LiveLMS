<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\OAuth2;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use LiveLMS\CoreBundle\Helpers\AuthenticationConfigHelper;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FacebookProviderController extends AbstractOAuth2ProviderController
{
    #[Route('/connect/facebook', name: 'livelms.oauth2_facebook_start')]
    public function connect(
        ClientRegistry $clientRegistry,
        AuthenticationConfigHelper $authenticationConfigHelper,
    ): Response {
        return $this->getStartResponse('facebook', $clientRegistry, $authenticationConfigHelper);
    }

    #[Route('/connect/facebook/check', name: 'livelms.oauth2_facebook_check')]
    public function connectCheck(): void {}
}
