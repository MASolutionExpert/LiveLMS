<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\OAuth2;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use LiveLMS\CoreBundle\Helpers\AuthenticationConfigHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractOAuth2ProviderController extends AbstractController
{
    protected function getStartResponse(
        string $providerName,
        ClientRegistry $clientRegistry,
        AuthenticationConfigHelper $authenticationConfigHelper,
    ): Response {
        $configParams = $authenticationConfigHelper->getOAuthProviderConfig($providerName);

        $isEnabled = $configParams['enabled'] ?? false;

        if (!$isEnabled) {
            throw $this->createAccessDeniedException();
        }

        return $clientRegistry->getClient($providerName)->redirect([], []);
    }
}
