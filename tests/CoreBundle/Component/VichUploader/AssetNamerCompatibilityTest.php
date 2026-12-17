<?php

// SPDX-FileCopyrightText: 2026 LiveLMS
// SPDX-License-Identifier: Apache-2.0

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Component\VichUploader;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Component\VichUploader\AssetDirectoryNamer;
use LiveLMS\CoreBundle\Component\VichUploader\AssetFileNameNamer;
use LiveLMS\CoreBundle\Entity\Asset;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Vich\UploaderBundle\Mapping\PropertyMappingInterface;

final class AssetNamerCompatibilityTest extends TestCase
{
    public function testDirectoryNamerUsesTheDedicatedSystemTemplateDirectory(): void
    {
        $asset = (new Asset())->setCategory(Asset::SYSTEM_TEMPLATE);
        $mapping = $this->createMock(PropertyMappingInterface::class);
        $mapping->expects(self::once())
            ->method('getFileName')
            ->with($asset)
            ->willReturn('template.png')
        ;

        $namer = new AssetDirectoryNamer(null);
        $namer->configure(['property' => 'category']);

        self::assertSame('system_templates', $namer->directoryName($asset, $mapping));
    }

    public function testDirectoryNamerRejectsNonAssetValues(): void
    {
        $namer = new AssetDirectoryNamer(null);

        $this->expectException(InvalidArgumentException::class);
        $namer->directoryName([], $this->createStub(PropertyMappingInterface::class));
    }

    public function testFileNamerKeepsAnExistingAssetFilename(): void
    {
        $asset = (new Asset())->setCategory(Asset::SCORM);
        $mapping = $this->createMock(PropertyMappingInterface::class);
        $mapping->expects(self::once())
            ->method('getFileName')
            ->with($asset)
            ->willReturn('existing-file.zip')
        ;

        $namer = new AssetFileNameNamer(new RequestStack(), $this->createStub(TranslatorInterface::class));

        self::assertSame('existing-file.zip', $namer->name($asset, $mapping));
    }

    public function testFileNamerRejectsNonAssetValues(): void
    {
        $namer = new AssetFileNameNamer(new RequestStack(), $this->createStub(TranslatorInterface::class));

        $this->expectException(InvalidArgumentException::class);
        $namer->name([], $this->createStub(PropertyMappingInterface::class));
    }
}
