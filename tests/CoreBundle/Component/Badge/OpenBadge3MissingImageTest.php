<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Component\Badge;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\Asset;
use LiveLMS\CoreBundle\Entity\Skill;
use LiveLMS\CoreBundle\Entity\SkillRelUser;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\AssetRepository;
use LiveLMS\CoreBundle\Service\Badge\OpenBadge3IssuerService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OpenBadge3MissingImageTest extends TestCase
{
    public function testMissingCustomImageIsNotSilentlyReplaced(): void
    {
        $asset = new Asset();
        $skill = $this->createStub(Skill::class);
        $skill->method('hasAsset')->willReturn(true);
        $skill->method('getAsset')->willReturn($asset);
        $user = $this->createStub(User::class);
        $user->method('getEmail')->willReturn('learner@example.org');
        $assignment = $this->createStub(SkillRelUser::class);
        $assignment->method('getSkill')->willReturn($skill);
        $assignment->method('getUser')->willReturn($user);
        $assets = $this->createMock(AssetRepository::class);
        $assets->expects(self::once())->method('getAssetContent')->with($asset)->willReturn('');
        $service = new OpenBadge3IssuerService($this->createStub(EntityManagerInterface::class), $assets, '/tmp/project');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The badge image is unavailable. Restore the skill image before issuing a credential.');
        $service->approval($assignment);
    }
}
