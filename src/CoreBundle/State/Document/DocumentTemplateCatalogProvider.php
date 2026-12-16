<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\State\Document;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use LiveLMS\CoreBundle\ApiResource\Document\DocumentTemplateCatalog;
use LiveLMS\CoreBundle\Service\Document\DocumentTemplateManager;

/** @implements ProviderInterface<DocumentTemplateCatalog> */
final readonly class DocumentTemplateCatalogProvider implements ProviderInterface
{
    public function __construct(
        private DocumentTemplateManager $manager
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): DocumentTemplateCatalog
    {
        $result = new DocumentTemplateCatalog();
        $result->templates = $this->manager->getTemplates();

        return $result;
    }
}
