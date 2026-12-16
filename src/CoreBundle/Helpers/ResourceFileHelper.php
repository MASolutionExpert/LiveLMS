<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Helpers;

use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\ResourceFile;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Service\Document\DocumentFormatPolicy;
use LiveLMS\CoreBundle\Settings\SettingsManager;

class ResourceFileHelper
{
    private bool $accessUrlSpecificFiles;
    private ?AccessUrl $currentAccessUrl;

    public function __construct(
        SettingsManager $settingsManager,
        AccessUrlHelper $accessUrlHelper,
    ) {
        $this->accessUrlSpecificFiles = $accessUrlHelper->isMultiple()
            && 'true' === $settingsManager->getSetting('document.access_url_specific_files');

        $this->currentAccessUrl = $accessUrlHelper->getCurrent();
    }

    public function resolveResourceFileByAccessUrl(ResourceNode $resourceNode): ?ResourceFile
    {
        if (!$resourceNode->hasResourceFile()) {
            return null;
        }

        $resourceFile = null;
        $resourceFiles = $resourceNode->getResourceFiles()->filter(
            static fn (ResourceFile $file): bool => !$file->isDocumentAlternativeFormat()
        );

        if ($this->accessUrlSpecificFiles) {
            $currentUrl = $this->currentAccessUrl?->getUrl();

            foreach ($resourceFiles as $file) {
                if ($file->getAccessUrl() && $file->getAccessUrl()->getUrl() === $currentUrl) {
                    $resourceFile = $file;

                    break;
                }
            }
        }

        $resourceFile ??= $resourceFiles->filter(fn ($file) => null === $file->getAccessUrl())->first();

        return $resourceFile instanceof ResourceFile ? $resourceFile : null;
    }

    public function isDocumentFormatAvailable(ResourceNode $node, ResourceFile $file): bool
    {
        if (!$file->isDocumentAlternativeFormat()
            || null !== $file->getAccessUrl()
            || null === $node->getId()
            || $file->getResourceNode()?->getId() !== $node->getId()
        ) {
            return false;
        }

        $source = $this->resolveResourceFileByAccessUrl($node);

        return null !== $source
            && $file->getDocumentFormatSourceId() === $source->getId()
            && DocumentFormatPolicy::accepts($source->getMimeType(), $file->getMimeType(), (string) $file->getOriginalName());
    }
}
