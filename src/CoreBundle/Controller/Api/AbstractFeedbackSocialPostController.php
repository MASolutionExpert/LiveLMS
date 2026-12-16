<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use Doctrine\ORM\EntityManager;
use LiveLMS\CoreBundle\Entity\SocialPost;
use LiveLMS\CoreBundle\Entity\SocialPostFeedback;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[AsController]
abstract class AbstractFeedbackSocialPostController extends AbstractController
{
    public function __construct(
        protected Security $security,
        protected EntityManager $entityManager,
        protected SettingsManager $settingsManager
    ) {
        if ('true' !== $this->settingsManager->getSetting('social.allow_social_tool')) {
            throw new AccessDeniedException();
        }
    }

    protected function getFeedbackForCurrentUser(SocialPost $socialPost): SocialPostFeedback
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $feedback = $this->entityManager
            ->getRepository(SocialPostFeedback::class)
            ->findOneBy(
                [
                    'user' => $user,
                    'socialPost' => $socialPost,
                ]
            )
        ;

        if (null === $feedback) {
            $feedback = (new SocialPostFeedback())->setUser($user);

            $socialPost->addFeedback($feedback);
        }

        return $feedback;
    }
}
