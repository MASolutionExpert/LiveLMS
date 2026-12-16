<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\OAuth2;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use LiveLMS\CoreBundle\Helpers\AuthenticationConfigHelper;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AzureProviderController extends AbstractOAuth2ProviderController
{
    #[Route('/connect/azure', name: 'livelms.oauth2_azure_start')]
    public function connect(
        ClientRegistry $clientRegistry,
        AuthenticationConfigHelper $authenticationConfigHelper,
    ): Response {
        return $this->getStartResponse('azure', $clientRegistry, $authenticationConfigHelper);
    }

    #[Route('/connect/azure/check', name: 'livelms.oauth2_azure_check')]
    public function connectCheck(): void {}
}
