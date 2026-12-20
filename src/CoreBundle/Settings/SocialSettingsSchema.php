<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Settings;

use Sylius\Bundle\SettingsBundle\Schema\AbstractSettingsBuilder;
use Symfony\Component\Form\FormBuilderInterface;

class SocialSettingsSchema extends AbstractSettingsSchema
{
    public function buildSettings(AbstractSettingsBuilder $builder): void
    {
        $builder
            ->setDefaults(
                [
                    'allow_social_tool' => 'false',
                    'allow_students_to_create_groups_in_social' => 'false',
                    'social_enable_messages_feedback' => 'false',
                    'disable_dislike_option' => 'false',
                    'social_show_language_flag_in_profile' => 'false',
                    'social_make_teachers_friend_all' => 'false',
                    'hide_social_groups_block' => 'true',
                ]
            )
        ;
        $allowedTypes = [
            'allow_social_tool' => ['string'],
            'allow_students_to_create_groups_in_social' => ['string'],
            'social_enable_messages_feedback' => ['string'],
            'disable_dislike_option' => ['string'],
        ];
        $this->setMultipleAllowedTypes($allowedTypes, $builder);
    }

    public function buildForm(FormBuilderInterface $builder): void {}
}
