<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\OAuth2;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use LiveLMS\CoreBundle\Helpers\AuthenticationConfigHelper;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GenericProviderController extends AbstractOAuth2ProviderController
{
    #[Route('/connect/generic', name: 'livelms.oauth2_generic_start')]
    public function connect(
        ClientRegistry $clientRegistry,
        AuthenticationConfigHelper $authenticationConfigHelper,
    ): Response {
        return $this->getStartResponse('generic', $clientRegistry, $authenticationConfigHelper);
    }

    #[Route('/connect/generic/check', name: 'livelms.oauth2_generic_check')]
    public function connectCheck(): void {}
}
