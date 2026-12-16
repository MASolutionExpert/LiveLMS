<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\HotPotatoes;

use Doctrine\Common\Collections\ArrayCollection;
use LiveLMS\CoreBundle\Entity\ResourceFile;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Service\HotPotatoes\HotPotatoesArchiveService;
use LiveLMS\CourseBundle\Entity\CDocument;
use PHPUnit\Framework\TestCase;

final class HotPotatoesArchiveServiceTest extends TestCase
{
    public function testAnOrdinaryZipDocumentIsNotMisidentifiedAsAnActivity(): void
    {
        $file = $this->createStub(ResourceFile::class);
        $file->method('getMetadata')->willReturn([]);
        $node = $this->createStub(ResourceNode::class);
        $node->method('getResourceFiles')->willReturn(new ArrayCollection([$file]));
        $document = $this->createStub(CDocument::class);
        $document->method('getResourceNode')->willReturn($node);

        self::assertFalse(HotPotatoesArchiveService::isHotPotatoesDocument($document));
    }

    public function testDocumentWithoutAResourceNodeIsNotAnActivity(): void
    {
        $document = $this->createStub(CDocument::class);
        $document->method('getResourceNode')->willReturn(null);

        self::assertFalse(HotPotatoesArchiveService::isHotPotatoesDocument($document));
    }

    public function testAnImportedArchiveIsRecognizedWithoutCreatingAQuiz(): void
    {
        $file = $this->createStub(ResourceFile::class);
        $file->method('getMetadata')->willReturn([
            'livelms_hotpotatoes' => [
                'version' => 1,
                'entrypoints' => ['index.htm', 'jquiz.htm'],
            ],
        ]);
        $node = $this->createStub(ResourceNode::class);
        $node->method('getResourceFiles')->willReturn(new ArrayCollection([$file]));
        $document = $this->createStub(CDocument::class);
        $document->method('getResourceNode')->willReturn($node);

        self::assertTrue(HotPotatoesArchiveService::isHotPotatoesDocument($document));
    }
}
