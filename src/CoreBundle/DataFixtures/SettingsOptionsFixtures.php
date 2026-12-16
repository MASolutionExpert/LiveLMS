<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use LiveLMS\CoreBundle\Entity\SettingsOptions;

/** Current option lists for settings whose values are not represented by a settings schema enum. */
final class SettingsOptionsFixtures extends Fixture implements FixtureGroupInterface
{
    /**
     * @var list<array{value: string, label: string}>
     */
    private const array GLOSSARY_DISPLAY_OPTIONS = [
        ['value' => 'none', 'label' => 'None'],
        ['value' => 'exercise', 'label' => 'Exercise'],
        ['value' => 'lp', 'label' => 'LearningPath'],
        ['value' => 'exercise_and_lp', 'label' => 'ExerciseAndLearningPath'],
        ['value' => 'document', 'label' => 'Documents'],
        ['value' => 'document_and_exercise', 'label' => 'Documents and exercise'],
        ['value' => 'document_and_lp', 'label' => 'Documents and learning path'],
        ['value' => 'document_and_exercise_and_lp', 'label' => 'Documents, exercise and learning path'],
    ];

    public static function getGroups(): array
    {
        return ['settings-update'];
    }

    public function load(ObjectManager $manager): void
    {
        $repository = $manager->getRepository(SettingsOptions::class);

        foreach (self::GLOSSARY_DISPLAY_OPTIONS as $option) {
            $criteria = [
                'variable' => 'show_glossary_in_extra_tools',
                'value' => $option['value'],
            ];
            if (null !== $repository->findOneBy($criteria)) {
                continue;
            }

            $manager->persist(
                (new SettingsOptions())
                    ->setVariable('show_glossary_in_extra_tools')
                    ->setValue($option['value'])
                    ->setDisplayText($option['label'])
            );
        }

        $manager->flush();
    }
}
