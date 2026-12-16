<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Helpers;

use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Entity\ExtraFieldValues;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\UserAnonymizationHelper;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

/**
 * The anonymization removes the GDPR consent records and the "auto remove" extra field values of the user.
 * The ExtraField entity has no "extraFieldType" property (it is "itemType"): looking the fields up by that name
 * made the whole anonymization fail with an "Unrecognized field" exception.
 */
class UserAnonymizationExtraFieldsTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testConsentAndAutoRemoveValuesAreDeletedAndOthersKept(): void
    {
        $em = $this->getEntityManager();
        $user = $this->createUser('anonextra1');

        $consent = $this->field('request_for_delete_account', ExtraField::USER_FIELD_TYPE, false);
        $auto = $this->field('anon_auto_remove_x', ExtraField::USER_FIELD_TYPE, true);
        $kept = $this->field('anon_kept_x', ExtraField::USER_FIELD_TYPE, false);
        // Same flag on a field of another item type: it must not be touched.
        $otherType = $this->field('anon_auto_other_type', ExtraField::COURSE_FIELD_TYPE, true);

        $this->value($consent, $user, 'c');
        $this->value($auto, $user, 'a');
        $this->value($kept, $user, 'k');
        $this->value($otherType, $user, 'o');
        $em->flush();

        self::getContainer()->get(UserAnonymizationHelper::class)->anonymize($user, false);
        $em->clear();

        $left = static fn (ExtraField $f): int => \count($em->getRepository(ExtraFieldValues::class)->findBy([
            'field' => $f->getId(),
            'itemId' => $user->getId(),
        ]));
        $this->assertSame(0, $left($consent), 'consent record removed');
        $this->assertSame(0, $left($auto), 'auto-remove value removed');
        $this->assertSame(1, $left($kept), 'ordinary value kept');
        $this->assertSame(1, $left($otherType), 'auto-remove field of another item type untouched');
    }

    private function field(string $variable, int $type, bool $autoRemove): ExtraField
    {
        $em = $this->getEntityManager();
        $existing = $em->getRepository(ExtraField::class)->findOneBy(['variable' => $variable, 'itemType' => $type]);
        if (null !== $existing) {
            $existing->setAutoRemove($autoRemove);

            return $existing;
        }
        $field = (new ExtraField())
            ->setItemType($type)
            ->setVariable($variable)
            ->setDisplayText($variable)
            ->setValueType(1)
            ->setAutoRemove($autoRemove)
        ;
        $em->persist($field);
        $em->flush();

        return $field;
    }

    private function value(ExtraField $field, User $user, string $text): void
    {
        $this->getEntityManager()->persist(
            (new ExtraFieldValues())->setField($field)->setItemId((int) $user->getId())->setFieldValue($text)
        );
    }
}
