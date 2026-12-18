<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\AccessUrlScopeHelper;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetSettings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class PlugNmeetSettingsController extends BaseController
{
    #[Route('/conference/plugnmeet/settings', name: 'plugnmeet_settings', methods: ['GET', 'POST'])]
    public function settings(Request $request, AccessUrlScopeHelper $scope, PlugNmeetSettings $store, PlugNmeetClient $client): Response
    {
        $actor = $this->getUser();
        if (!$actor instanceof User || !$scope->canGrantGlobalAdminRole($actor) || $this->isGranted('IS_IMPERSONATOR')) {
            throw $this->createAccessDeniedException();
        }
        $config = $store->read();
        $tested = null;
        if ($request->isMethod('POST')) {
            $input = $request->request;
            if (!$this->isCsrfTokenValid('plugnmeet_settings', $input->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            if ('test' === $input->getString('action')) {
                $tested = null !== $client->active('lms-probe-'.bin2hex(random_bytes(12)));
            } else {
                $origin = $input->getString('origin');
                $same = $origin === ($config['origin'] ?? null);
                $key = $input->getString('key');
                $secret = $input->getString('secret');

                try {
                    $store->save($origin, '' === $key && $same ? $config['key'] : $key, '' === $secret && $same ? $config['secret'] : $secret, $input->getBoolean('enabled'), $input->getBoolean('whiteboard'), $input->getBoolean('screen'));
                } catch (InvalidArgumentException) {
                    throw new BadRequestHttpException('Check the approved origin and both credentials.');
                }

                return $this->redirectToRoute('plugnmeet_settings', [], 303);
            }
        }

        return $this->render('@LiveLMSCore/Conference/settings.html.twig', [
            'tested' => $tested,
            'origins' => $store->origins(), 'writable' => $store->writable(), 'origin' => $config['origin'] ?? '',
            'enabled' => $client->configured(), 'whiteboard' => $config['whiteboard'] ?? true, 'screen' => $config['screen'] ?? true,
        ], new Response('', 200, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']));
    }
}
