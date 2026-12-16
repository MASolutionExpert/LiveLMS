<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\State\Document;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use LiveLMS\CoreBundle\ApiResource\Document\DocumentTemplateStatus;
use LiveLMS\CoreBundle\Service\Document\DocumentTemplateManager;

/** @implements ProviderInterface<DocumentTemplateStatus> */
final readonly class DocumentTemplateStatusProvider implements ProviderInterface
{
    public function __construct(
        private DocumentTemplateManager $manager
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): DocumentTemplateStatus
    {
        $result = new DocumentTemplateStatus();
        $result->documentId = (int) ($uriVariables['documentId'] ?? 0);
        $result->isTemplate = $this->manager->isTemplate($result->documentId);

        return $result;
    }
}
