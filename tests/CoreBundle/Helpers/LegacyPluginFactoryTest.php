<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Helpers;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Helpers\LegacyPluginFactory;
use LiveLMS\PluginBundle\Zoom\Meeting;
use OnlyofficePlugin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Plugin;
use ReflectionClass;
use ZoomPlugin;

final class LegacyPluginFactoryTest extends TestCase
{
    #[DataProvider('entries')]
    public function testBundledEntryPoint(string $name, string $path): void
    {
        $source = file_get_contents($path);
        $class = LegacyPluginFactory::resolve($name);
        if (\in_array($name, ['ShowRegions', 'CheckExtraFieldAuthorCompany'], true)) {
            self::assertStringContainsString('$plugin_info', $source);
            self::assertNull($class);

            return;
        }

        self::assertSame(1, preg_match('/(\w+)::create\(\)/', $source, $matches));
        self::assertSame($matches[1], $class);
        self::assertTrue(is_subclass_of($class, Plugin::class));
        self::assertTrue((new ReflectionClass($class))->getMethod('get_info')->isPublic());
    }

    public static function entries(): iterable
    {
        foreach (glob(\dirname(__DIR__, 3).'/public/plugin/*/plugin.php') as $path) {
            yield basename(\dirname($path)) => [basename(\dirname($path)), $path];
        }
    }

    public function testIncompatibleFactoriesAreIgnored(): void
    {
        self::assertNull(LegacyPluginFactory::resolve(InstanceFactoryFixture::class));
        self::assertNull(LegacyPluginFactory::resolve(RequiredArgumentFixture::class));
        self::assertNull(LegacyPluginFactory::resolve(PrivateFactoryFixture::class));
    }

    public function testOfficeDocumentFormats(): void
    {
        self::assertTrue(OnlyofficePlugin::isExtensionAllowed('docx'));
        self::assertFalse(OnlyofficePlugin::isExtensionAllowed('php'));
    }

    public function testZoomJoinContextDoesNotLeakAcrossMeetings(): void
    {
        $zoom = (new ReflectionClass(ZoomPlugin::class))->newInstanceWithoutConstructor();
        $course = $this->createStub(Course::class);
        $course->method('getId')->willReturn(42);
        $meeting = $this->createStub(Meeting::class);
        $meeting->method('getCourse')->willReturn($course);
        self::assertSame('cid=42&sid=0&gid=0', $zoom->getMeetingContextQuery($meeting));
        $global = $this->createStub(Meeting::class);
        $global->method('getCourse')->willReturn(null);
        self::assertSame('', $zoom->getMeetingContextQuery($global));
    }
}

final class InstanceFactoryFixture
{
    public function create(): void {}
}

final class RequiredArgumentFixture
{
    public static function create(string $name): void {}
}

final class PrivateFactoryFixture
{
    private static function create(): void {}
}
