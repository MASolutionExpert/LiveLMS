<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\HotPotatoes;

use Doctrine\Common\Collections\ArrayCollection;
use LiveLMS\CoreBundle\Entity\ResourceFile;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Service\HotPotatoes\HotPotatoesEntrypoints;
use LiveLMS\CourseBundle\Entity\CDocument;
use PHPUnit\Framework\TestCase;

final class HotPotatoesEntrypointsTest extends TestCase
{
    public function testSeparatesValidHtmlEntriesWithoutDuplicatingTheArchive(): void
    {
        $document = $this->documentWithEntries(['index.htm', 'jquiz.htm', 'jcloze.html', 'jquiz.htm']);

        self::assertSame(
            ['index.htm', 'jquiz.htm', 'jcloze.html'],
            HotPotatoesEntrypoints::forDocument($document),
        );
    }

    public function testRejectsInvalidPathsEvenIfMetadataHasBeenAltered(): void
    {
        $document = $this->documentWithEntries([
            '../secret.htm', '/root.htm', 'folder/../bad.html', 'nested/valid.htm',
            'scripts/evil.js', 'bad\name.html', "bad\0name.htm", 'bad%2ehtm',
        ]);

        self::assertSame(['nested/valid.htm'], HotPotatoesEntrypoints::forDocument($document));
    }

    public function testOrdinaryDocumentHasNoHotPotatoesEntrypoints(): void
    {
        $document = $this->createStub(CDocument::class);
        $document->method('getResourceNode')->willReturn(null);

        self::assertSame([], HotPotatoesEntrypoints::forDocument($document));
    }

    /**
     * @param array<int, string> $entrypoints
     */
    private function documentWithEntries(array $entrypoints): CDocument
    {
        $file = $this->createStub(ResourceFile::class);
        $file->method('getMetadata')->willReturn([
            'livelms_hotpotatoes' => ['version' => 1, 'entrypoints' => $entrypoints],
        ]);
        $node = $this->createStub(ResourceNode::class);
        $node->method('getResourceFiles')->willReturn(new ArrayCollection([$file]));
        $document = $this->createStub(CDocument::class);
        $document->method('getResourceNode')->willReturn($node);

        return $document;
    }
}
