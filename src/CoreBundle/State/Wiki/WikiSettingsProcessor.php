<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Wiki;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use LiveLMS\CoreBundle\ApiResource\Wiki\WikiSettings;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CoreBundle\Helpers\StudentViewHelper;
use LiveLMS\CoreBundle\Helpers\WikiHelper;
use LiveLMS\CourseBundle\Settings\SettingsCourseManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** @implements ProcessorInterface<WikiSettings, void> */
final readonly class WikiSettingsProcessor implements ProcessorInterface
{
    public function __construct(
        private CidReqHelper $cidReqHelper,
        private StudentViewHelper $studentViewHelper,
        private RequestStack $requestStack,
        private SettingsCourseManager $settingsCourseManager,
        private WikiHelper $wikiHelper,
    ) {}

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        if (!$data instanceof WikiSettings) {
            throw new BadRequestHttpException('The Wiki settings payload is invalid.');
        }

        $request = $this->requestStack->getCurrentRequest();
        if (!$request instanceof Request) {
            throw new BadRequestHttpException('The current request is required.');
        }

        $course = $this->cidReqHelper->requireDoctrineCourseEntity();
        $this->wikiHelper->assertRouteNode($course, $request);
        $session = $this->cidReqHelper->getDoctrineSessionEntity();
        $this->wikiHelper->assertSessionBelongsToCourse($session, $course);
        $group = $this->cidReqHelper->getDoctrineGroupEntity();
        $this->wikiHelper->assertGroupBelongsToContext($group, $course, $session);

        if ($this->studentViewHelper->isActive() || !$this->wikiHelper->canManageCourseSettings($course)) {
            throw new AccessDeniedHttpException('You are not allowed to manage Wiki settings.');
        }

        $this->settingsCourseManager->setCourse($course);
        $settings = $this->settingsCourseManager->load('wiki');
        $settings->setParameters([
            'enabled' => $data->enabled ? '1' : '0',
            'wiki_categories_enabled' => $data->categoriesEnabled ? 'true' : 'false',
            'wiki_html_strict_filtering' => $data->htmlStrictFiltering ? 'true' : 'false',
        ]);
        $this->settingsCourseManager->save($settings);
    }
}
