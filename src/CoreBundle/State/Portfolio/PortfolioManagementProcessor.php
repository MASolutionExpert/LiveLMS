<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Portfolio;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\ApiResource\Portfolio\PortfolioManagement;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Entity\PortfolioCategory;
use LiveLMS\CoreBundle\Entity\PortfolioRelTag;
use LiveLMS\CoreBundle\Entity\Tag;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CoreBundle\Helpers\UserHelper;
use LiveLMS\CoreBundle\Repository\ExtraFieldRepository;
use LiveLMS\CoreBundle\Service\CourseSettingReader;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<PortfolioManagement, PortfolioManagement>
 */
final readonly class PortfolioManagementProcessor implements ProcessorInterface
{
    use PortfolioWriteHelperTrait;

    public function __construct(
        private CourseSettingReader $courseSettings,
        private EntityManagerInterface $entityManager,
        private Security $security,
        private UserHelper $userHelper,
        private ExtraFieldRepository $extraFieldRepository,
        private SettingsManager $settingsManager,
        private CidReqHelper $cidReqHelper,
    ) {}

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): PortfolioManagement {
        if (!$data instanceof PortfolioManagement) {
            throw new BadRequestHttpException('Portfolio management data is required.');
        }
        $currentUser = $this->getPortfolioCurrentUser($this->userHelper);
        $course = $this->cidReqHelper->getDoctrineCourseEntity();
        $session = $this->cidReqHelper->getDoctrineSessionEntity();
        $canManageTags = $course instanceof Course
            && $this->canManagePortfolioCourse($this->security, $currentUser, $course, $session);
        $result = new PortfolioManagement();

        switch ($data->action) {
            case 'save_category':
                if (!$this->security->isGranted('ROLE_ADMIN')) {
                    throw new AccessDeniedHttpException('Only an administrator can manage Portfolio categories.');
                }
                $title = trim(strip_tags($data->title));
                if ('' === $title) {
                    throw new BadRequestHttpException('A Portfolio category title is required.');
                }
                $category = $data->entityId
                    ? $this->entityManager->getRepository(PortfolioCategory::class)->find($data->entityId)
                    : new PortfolioCategory();
                if (!$category instanceof PortfolioCategory) {
                    throw new NotFoundHttpException('The Portfolio category was not found.');
                }
                $parent = null;
                if (($data->parentId ?? 0) > 0) {
                    $parent = $this->entityManager->getRepository(PortfolioCategory::class)->find($data->parentId);
                    if (!$parent instanceof PortfolioCategory || $parent === $category || null !== $parent->getParent()) {
                        throw new BadRequestHttpException('The selected Portfolio parent category is invalid.');
                    }
                }
                $category
                    ->setTitle($title)
                    ->setDescription($this->sanitizePortfolioHtml($data->description, $this->isPortfolioTeacherAuthor($currentUser, $course, $session)))
                    ->setIsVisible($data->visible)
                    ->setParent($parent)
                    ->setUser($currentUser)
                ;
                $this->entityManager->persist($category);
                $this->entityManager->flush();
                $result->affectedId = (int) $category->getId();

                return $result;

            case 'toggle_category':
                if (!$this->security->isGranted('ROLE_ADMIN')) {
                    throw new AccessDeniedHttpException('Only an administrator can manage Portfolio categories.');
                }
                $category = $this->getCategory((int) $data->entityId);
                $category->setIsVisible(!$category->isVisible());
                $this->entityManager->flush();
                $result->affectedId = (int) $category->getId();

                return $result;

            case 'delete_category':
                if (!$this->security->isGranted('ROLE_ADMIN')) {
                    throw new AccessDeniedHttpException('Only an administrator can manage Portfolio categories.');
                }
                $category = $this->getCategory((int) $data->entityId);
                $result->affectedId = (int) $category->getId();
                $this->entityManager->remove($category);
                $this->entityManager->flush();

                return $result;

            case 'save_tag':
                if (!$canManageTags || !$course instanceof Course) {
                    throw new AccessDeniedHttpException('Only a course teacher can manage Portfolio tags.');
                }
                $title = trim(strip_tags($data->title));
                if ('' === $title) {
                    throw new BadRequestHttpException('A Portfolio tag name is required.');
                }
                $field = $this->getOrCreatePortfolioTagsField();
                if (($data->entityId ?? 0) > 0) {
                    $tag = $this->entityManager->getRepository(Tag::class)->find($data->entityId);
                    if (!$tag instanceof Tag) {
                        throw new NotFoundHttpException('The Portfolio tag was not found.');
                    }
                    $relation = $this->entityManager->getRepository(PortfolioRelTag::class)->findOneBy([
                        'tag' => $tag,
                        'course' => $course,
                        'session' => $session,
                    ]);
                    if (!$relation instanceof PortfolioRelTag) {
                        throw new AccessDeniedHttpException('The Portfolio tag is outside the current context.');
                    }
                } else {
                    $tag = (new Tag())->setCount(0)->setField($field);
                    $relation = (new PortfolioRelTag())
                        ->setTag($tag)
                        ->setCourse($course)
                        ->setSession($session)
                    ;
                    $this->entityManager->persist($tag);
                    $this->entityManager->persist($relation);
                }
                $tag->setTag($title)->setField($field);
                $this->entityManager->flush();
                $result->affectedId = (int) $tag->getId();

                return $result;

            case 'delete_tag':
                if (!$canManageTags || !$course instanceof Course) {
                    throw new AccessDeniedHttpException('Only a course teacher can manage Portfolio tags.');
                }
                $tag = $this->entityManager->getRepository(Tag::class)->find((int) $data->entityId);
                if (!$tag instanceof Tag) {
                    throw new NotFoundHttpException('The Portfolio tag was not found.');
                }
                $relation = $this->entityManager->getRepository(PortfolioRelTag::class)->findOneBy([
                    'tag' => $tag,
                    'course' => $course,
                    'session' => $session,
                ]);
                if (!$relation instanceof PortfolioRelTag) {
                    throw new AccessDeniedHttpException('The Portfolio tag is outside the current context.');
                }
                $this->entityManager->remove($relation);
                $this->entityManager->flush();
                $result->affectedId = (int) $tag->getId();

                return $result;
        }

        throw new BadRequestHttpException('The requested Portfolio management action is not supported.');
    }

    private function getOrCreatePortfolioTagsField(): ExtraField
    {
        $field = $this->extraFieldRepository->findByVariable(ExtraField::PORTFOLIO_TYPE, 'tags');
        if ($field instanceof ExtraField) {
            return $field;
        }

        $field = (new ExtraField())
            ->setItemType(ExtraField::PORTFOLIO_TYPE)
            ->setValueType(ExtraField::FIELD_TYPE_TAG)
            ->setVariable('tags')
            ->setDescription('')
            ->setDisplayText('Tags')
            ->setHelperText(null)
            ->setDefaultValue('')
            ->setFieldOrder(0)
            ->setVisibleToSelf(true)
            ->setVisibleToOthers(true)
            ->setChangeable(true)
            ->setFilter(true)
            ->setAutoRemove(false)
        ;

        $this->entityManager->persist($field);
        $this->entityManager->flush();

        return $field;
    }

    private function getCategory(int $id): PortfolioCategory
    {
        $category = $this->entityManager->getRepository(PortfolioCategory::class)->find($id);
        if (!$category instanceof PortfolioCategory) {
            throw new NotFoundHttpException('The Portfolio category was not found.');
        }

        return $category;
    }
}
