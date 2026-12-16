<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Entity;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\SupportBotConversation;
use LiveLMS\CoreBundle\Entity\SupportBotNode;
use LiveLMS\CoreBundle\Entity\SupportBotOption;
use LiveLMS\CoreBundle\Entity\SupportBotStep;
use LiveLMS\CoreBundle\Entity\SupportBotTree;
use PHPUnit\Framework\TestCase;

final class SupportBotEntityTest extends TestCase
{
    public function testStepKeepsTextSnapshotsWhenAnOptionIsSelected(): void
    {
        $tree = (new SupportBotTree())->setTitle('Support');
        $node = (new SupportBotNode())
            ->setContent('How can I help you?')
        ;
        $tree->addNode($node);

        $option = (new SupportBotOption())
            ->setLabel('I cannot log in')
            ->setActionType(SupportBotOption::ACTION_END_CONVERSATION)
        ;
        $node->addOption($option);

        $step = (new SupportBotStep())
            ->setNode($node)
            ->setNodeContent($node->getContent())
            ->setSelectedOption($option)
        ;

        self::assertSame('How can I help you?', $step->getNodeContent());
        self::assertSame('I cannot log in', $step->getSelectedOptionLabel());
        self::assertSame($node, $option->getNode());
    }

    public function testOptionRejectsUnknownActionType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SupportBotOption())->setActionType('unknown');
    }

    public function testConversationRejectsUnknownOutcome(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SupportBotConversation())->setOutcome('unknown');
    }
}
