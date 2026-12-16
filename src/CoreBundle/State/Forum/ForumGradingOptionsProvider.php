<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Forum;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use LiveLMS\CoreBundle\ApiResource\Forum\ForumGradingOptions;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CoreBundle\Helpers\IsAllowedToEditHelper;
use LiveLMS\CoreBundle\Service\Gradebook\GradebookLinkManager;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @implements ProviderInterface<ForumGradingOptions>
 */
final class ForumGradingOptionsProvider implements ProviderInterface
{
    use ForumStateHelperTrait;

    public function __construct(
        private readonly GradebookLinkManager $gradebookLinkManager,
        private readonly CidReqHelper $cidReqHelper,
        private readonly IsAllowedToEditHelper $isAllowedToEditHelper,
    ) {}

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ForumGradingOptions
    {
        if (!$this->isAllowedToEditHelper->check(coach: true)) {
            throw new AccessDeniedHttpException('You are not allowed to manage forum grading.');
        }

        $course = $this->getCourse($this->cidReqHelper);
        $session = $this->cidReqHelper->getDoctrineSessionEntity();

        $categories = array_map(
            static fn (array $option): array => [
                'id' => $option['value'],
                'title' => $option['label'],
            ],
            $this->gradebookLinkManager->getCategoryOptions($course, $session),
        );

        return ForumGradingOptions::fromCategories($categories);
    }
}
