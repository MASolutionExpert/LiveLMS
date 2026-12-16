<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Forum;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Entity\ExtraFieldValues;
use LiveLMS\CoreBundle\Repository\ExtraFieldRepository;
use LiveLMS\CoreBundle\Repository\ExtraFieldValuesRepository;

trait ForumExtraFieldHelperTrait
{
    private function getForumExtraFieldValue(
        ExtraFieldValuesRepository $extraFieldValuesRepository,
        string $itemType,
        int $itemId,
        string $variable,
    ): mixed {
        $itemTypeId = $this->getForumExtraFieldItemTypeId($itemType);
        if (null === $itemTypeId || $itemId <= 0) {
            return null;
        }

        $extraFieldValue = $extraFieldValuesRepository->getValueByVariableAndItem($variable, $itemId, $itemTypeId);

        return $extraFieldValue instanceof ExtraFieldValues ? $extraFieldValue->getFieldValue() : null;
    }

    private function saveForumExtraFieldValue(
        EntityManagerInterface $entityManager,
        ExtraFieldRepository $extraFieldRepository,
        ExtraFieldValuesRepository $extraFieldValuesRepository,
        string $itemType,
        int $itemId,
        string $variable,
        mixed $value,
    ): void {
        $itemTypeId = $this->getForumExtraFieldItemTypeId($itemType);
        if (null === $itemTypeId || $itemId <= 0) {
            return;
        }

        $extraField = $extraFieldRepository->findByVariable($itemTypeId, $variable);
        if (!$extraField instanceof ExtraField) {
            return;
        }

        $extraFieldValue = $extraFieldValuesRepository->getValueByVariableAndItem($variable, $itemId, $itemTypeId);
        $normalizedValue = null === $value ? '' : trim((string) $value);

        if ('' === $normalizedValue) {
            if ($extraFieldValue instanceof ExtraFieldValues) {
                $entityManager->remove($extraFieldValue);
                $entityManager->flush();
            }

            return;
        }

        if (!$extraFieldValue instanceof ExtraFieldValues) {
            $extraFieldValue = (new ExtraFieldValues())
                ->setField($extraField)
                ->setItemId($itemId)
            ;
        }

        $extraFieldValue->setFieldValue($normalizedValue);
        $entityManager->persist($extraFieldValue);
        $entityManager->flush();
    }

    private function getForumExtraFieldItemTypeId(string $itemType): ?int
    {
        return match ($itemType) {
            'course' => ExtraField::COURSE_FIELD_TYPE,
            'forum_category' => ExtraField::FORUM_CATEGORY_TYPE,
            'forum_post' => ExtraField::FORUM_POST_TYPE,
            default => null,
        };
    }
}
