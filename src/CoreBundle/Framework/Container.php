<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Framework;

use Database;
use Doctrine\ORM\EntityManager;
use League\Flysystem\FilesystemOperator;
use LiveLMS\CoreBundle\Component\Editor\Editor;
use LiveLMS\CoreBundle\Component\Editor\Tiny\TinyEditor;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AccessUrlScopeHelper;
use LiveLMS\CoreBundle\Helpers\ContainerHelper;
use LiveLMS\CoreBundle\Helpers\PluginHelper;
use LiveLMS\CoreBundle\Helpers\PortfolioCategoryHelper;
use LiveLMS\CoreBundle\Helpers\ResourceHelper;
use LiveLMS\CoreBundle\Helpers\ThemeHelper;
use LiveLMS\CoreBundle\Helpers\UserAnonymizationHelper;
use LiveLMS\CoreBundle\Repository\AccessUrlRelPluginRepository;
use LiveLMS\CoreBundle\Repository\AssetRepository;
use LiveLMS\CoreBundle\Repository\CareerRepository;
use LiveLMS\CoreBundle\Repository\CourseCategoryRepository;
use LiveLMS\CoreBundle\Repository\ExtraFieldOptionsRepository;
use LiveLMS\CoreBundle\Repository\ExtraFieldRepository;
use LiveLMS\CoreBundle\Repository\GradeBookCategoryRepository;
use LiveLMS\CoreBundle\Repository\GradebookCertificateRepository;
use LiveLMS\CoreBundle\Repository\GradebookResultRepository;
use LiveLMS\CoreBundle\Repository\LanguageRepository;
use LiveLMS\CoreBundle\Repository\LegalRepository;
use LiveLMS\CoreBundle\Repository\MessageRepository;
use LiveLMS\CoreBundle\Repository\Node\AccessUrlRepository;
use LiveLMS\CoreBundle\Repository\Node\CourseRepository;
use LiveLMS\CoreBundle\Repository\Node\IllustrationRepository;
use LiveLMS\CoreBundle\Repository\Node\MessageAttachmentRepository;
use LiveLMS\CoreBundle\Repository\Node\PersonalFileRepository;
use LiveLMS\CoreBundle\Repository\Node\PortfolioCommentRepository;
use LiveLMS\CoreBundle\Repository\Node\PortfolioRepository;
use LiveLMS\CoreBundle\Repository\Node\SocialPostAttachmentRepository;
use LiveLMS\CoreBundle\Repository\Node\TicketMessageAttachmentRepository;
use LiveLMS\CoreBundle\Repository\Node\UsergroupRepository;
use LiveLMS\CoreBundle\Repository\Node\UserRepository;
use LiveLMS\CoreBundle\Repository\PluginRepository;
use LiveLMS\CoreBundle\Repository\PromotionRepository;
use LiveLMS\CoreBundle\Repository\ResourceFileRepository;
use LiveLMS\CoreBundle\Repository\ResourceNodeRepository;
use LiveLMS\CoreBundle\Repository\SequenceRepository;
use LiveLMS\CoreBundle\Repository\SequenceResourceRepository;
use LiveLMS\CoreBundle\Repository\SessionRepository;
use LiveLMS\CoreBundle\Repository\SkillRepository;
use LiveLMS\CoreBundle\Repository\SocialPostRepository;
use LiveLMS\CoreBundle\Repository\SysAnnouncementRepository;
use LiveLMS\CoreBundle\Repository\TagRepository;
use LiveLMS\CoreBundle\Repository\TrackEDownloadsRepository;
use LiveLMS\CoreBundle\Repository\TrackEExerciseRepository;
use LiveLMS\CoreBundle\Repository\TrackELoginRecordRepository;
use LiveLMS\CoreBundle\Repository\TrackELoginRepository;
use LiveLMS\CoreBundle\Search\Xapian\SearchIndexPathResolver;
use LiveLMS\CoreBundle\Security\Authorization\LoginAsAuthorizationChecker;
use LiveLMS\CoreBundle\Serializer\UserToJsonNormalizer;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use LiveLMS\CoreBundle\Tool\ToolChain;
use LiveLMS\CourseBundle\Repository\CAnnouncementAttachmentRepository;
use LiveLMS\CourseBundle\Repository\CAnnouncementRepository;
use LiveLMS\CourseBundle\Repository\CAttendanceRepository;
use LiveLMS\CourseBundle\Repository\CCalendarEventAttachmentRepository;
use LiveLMS\CourseBundle\Repository\CCalendarEventRepository;
use LiveLMS\CourseBundle\Repository\CCourseDescriptionRepository;
use LiveLMS\CourseBundle\Repository\CDocumentRepository;
use LiveLMS\CourseBundle\Repository\CDropboxFileRepository;
use LiveLMS\CourseBundle\Repository\CForumAttachmentRepository;
use LiveLMS\CourseBundle\Repository\CForumCategoryRepository;
use LiveLMS\CourseBundle\Repository\CForumPostRepository;
use LiveLMS\CourseBundle\Repository\CForumRepository;
use LiveLMS\CourseBundle\Repository\CForumThreadRepository;
use LiveLMS\CourseBundle\Repository\CGlossaryRepository;
use LiveLMS\CourseBundle\Repository\CGroupCategoryRepository;
use LiveLMS\CourseBundle\Repository\CGroupRelUsergroupRepository;
use LiveLMS\CourseBundle\Repository\CGroupRepository;
use LiveLMS\CourseBundle\Repository\CLinkCategoryRepository;
use LiveLMS\CourseBundle\Repository\CLinkRepository;
use LiveLMS\CourseBundle\Repository\CLpCategoryRepository;
use LiveLMS\CourseBundle\Repository\CLpItemRepository;
use LiveLMS\CourseBundle\Repository\CLpRepository;
use LiveLMS\CourseBundle\Repository\CNotebookRepository;
use LiveLMS\CourseBundle\Repository\CQuizCategoryRepository;
use LiveLMS\CourseBundle\Repository\CQuizQuestionCategoryRepository;
use LiveLMS\CourseBundle\Repository\CQuizQuestionRepository;
use LiveLMS\CourseBundle\Repository\CQuizRepository;
use LiveLMS\CourseBundle\Repository\CShortcutRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationAssignmentRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationCommentRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationCorrectionRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationRepository;
use LiveLMS\CourseBundle\Repository\CSurveyInvitationRepository;
use LiveLMS\CourseBundle\Repository\CSurveyQuestionRepository;
use LiveLMS\CourseBundle\Repository\CSurveyRepository;
use LiveLMS\CourseBundle\Repository\CThematicAdvanceRepository;
use LiveLMS\CourseBundle\Repository\CThematicPlanRepository;
use LiveLMS\CourseBundle\Repository\CThematicRepository;
use LiveLMS\CourseBundle\Repository\CToolIntroRepository;
use LiveLMS\CourseBundle\Repository\CWikiRepository;
use LiveLMS\CourseBundle\Settings\SettingsCourseManager;
use LiveLMS\LtiBundle\Repository\ExternalToolRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface as HttpSessionInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Router;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use UnitEnum;

/**
 * Symfony services for the legacy LiveLMS code.
 */
class Container
{
    public static ?ContainerInterface $container = null;
    public static ?Request $request = null;
    // For legacy, to get the translator service is necessary get it by Container::$container->get('translator')
    public static ?Translator $translator = null;
    public static Environment $twig;
    public static ?Session $session = null;
    public static string $legacyTemplate = '@LiveLMSCore/Layout/layout_one_col.html.twig';

    public static function setContainer(ContainerInterface $container): void
    {
        self::$container = $container;
    }

    public static function getParameter(string $parameter): array|bool|float|int|string|UnitEnum|null
    {
        if (self::$container->hasParameter($parameter)) {
            return self::$container->getParameter($parameter);
        }

        return false;
    }

    public static function getLegacyHelper(): ContainerHelper
    {
        return self::$container->get(ContainerHelper::class);
    }

    public static function getEnvironment(): string
    {
        return self::getLegacyHelper()->getKernel()->getEnvironment();
    }

    public static function getLogDir(): string
    {
        return self::getLegacyHelper()->getKernel()->getLogDir();
    }

    public static function getCacheDir(): string
    {
        return self::getLegacyHelper()->getKernel()->getCacheDir().'/';
    }

    public static function getProjectDir(): string
    {
        if (null !== self::$container) {
            return self::getLegacyHelper()->getKernel()->getProjectDir().'/';
        }

        return str_replace('\\', '/', realpath(__DIR__.'/../../../')).'/';
    }

    public static function getVarDir(): string
    {
        return self::getProjectDir().'var/';
    }

    public static function isInstalled(): bool
    {
        return self::getLegacyHelper()->getKernel()->isInstalled();
    }

    public static function getMessengerBus(): MessageBusInterface
    {
        return self::getLegacyHelper()->getMessengerBus();
    }

    public static function getTwig(): Environment
    {
        return self::$twig;
    }

    /**
     * @return Editor
     */
    public static function getHtmlEditor()
    {
        return self::$container->get(TinyEditor::class);
    }

    /**
     * @return null|Request
     */
    public static function getRequest()
    {
        if (null === self::$container) {
            return null;
        }

        if (!empty(self::$request)) {
            return self::$request;
        }

        return self::$container->get('request_stack')->getCurrentRequest();
    }

    public static function setRequest(Request $request): void
    {
        self::$request = $request;
    }

    public static function getSession(): bool|HttpSessionInterface|Session|null
    {
        if (null !== self::$session) {
            return self::$session;
        }

        if (null !== self::$container) {
            return self::$container->get('request_stack')->getSession();
        }

        return false;
    }

    public static function setSession(Session $session): void
    {
        self::$session = $session;
    }

    public static function getAuthorizationChecker(): AuthorizationCheckerInterface
    {
        return self::getLegacyHelper()->getAuthorizationChecker();
    }

    public static function getTokenStorage(): TokenStorage|TokenStorageInterface
    {
        return self::getLegacyHelper()->getTokenStorage();
    }

    public static function getMailer(): Mailer
    {
        return self::$container->get(Mailer::class);
    }

    public static function getSettingsManager(): SettingsManager
    {
        return self::$container->get(SettingsManager::class);
    }

    public static function getLoginAsAuthorizationChecker(): LoginAsAuthorizationChecker
    {
        return self::$container->get(LoginAsAuthorizationChecker::class);
    }

    public static function getCourseSettingsManager(): SettingsCourseManager
    {
        return self::$container->get(SettingsCourseManager::class);
    }

    /**
     * @return EntityManager
     */
    public static function getEntityManager()
    {
        return Database::getManager();
    }

    public static function getAssetRepository(): AssetRepository
    {
        return self::$container->get(AssetRepository::class);
    }

    public static function getResourceNodeRepository(): ResourceNodeRepository
    {
        return self::$container->get(ResourceNodeRepository::class);
    }

    public static function getAttendanceRepository(): CAttendanceRepository
    {
        return self::$container->get(CAttendanceRepository::class);
    }

    public static function getAnnouncementRepository(): CAnnouncementRepository
    {
        return self::$container->get(CAnnouncementRepository::class);
    }

    public static function getAccessUrlRepository(): AccessUrlRepository
    {
        return self::$container->get(AccessUrlRepository::class);
    }

    public static function getAccessUrlRelPluginRepository(): AccessUrlRelPluginRepository
    {
        return self::$container->get(AccessUrlRelPluginRepository::class);
    }

    public static function getAnnouncementAttachmentRepository(): CAnnouncementAttachmentRepository
    {
        return self::$container->get(CAnnouncementAttachmentRepository::class);
    }

    public static function getTicketMessageAttachmentRepository(): TicketMessageAttachmentRepository
    {
        return self::$container->get(TicketMessageAttachmentRepository::class);
    }

    public static function getSocialPostAttachmentRepository(): SocialPostAttachmentRepository
    {
        return self::$container->get(SocialPostAttachmentRepository::class);
    }

    public static function getCourseRepository(): CourseRepository
    {
        return self::$container->get(CourseRepository::class);
    }

    public static function getCareerRepository(): CareerRepository
    {
        return self::$container->get(CareerRepository::class);
    }

    public static function getCourseCategoryRepository(): CourseCategoryRepository
    {
        return self::$container->get(CourseCategoryRepository::class);
    }

    public static function getCourseDescriptionRepository(): CCourseDescriptionRepository
    {
        return self::$container->get(CCourseDescriptionRepository::class);
    }

    public static function getCalendarEventRepository(): CCalendarEventRepository
    {
        return self::$container->get(CCalendarEventRepository::class);
    }

    public static function getCalendarEventAttachmentRepository(): CCalendarEventAttachmentRepository
    {
        return self::$container->get(CCalendarEventAttachmentRepository::class);
    }

    public static function getDocumentRepository(): CDocumentRepository
    {
        return self::$container->get(CDocumentRepository::class);
    }

    public static function getQuizCategoryRepository(): CQuizCategoryRepository
    {
        return self::$container->get(CQuizCategoryRepository::class);
    }

    public static function getExternalToolRepository(): ExternalToolRepository
    {
        return self::$container->get(ExternalToolRepository::class);
    }

    public static function getExtraFieldRepository(): ExtraFieldRepository
    {
        return self::$container->get(ExtraFieldRepository::class);
    }

    public static function getExtraFieldOptionsRepository(): ExtraFieldOptionsRepository
    {
        return self::$container->get(ExtraFieldOptionsRepository::class);
    }

    public static function getGlossaryRepository(): CGlossaryRepository
    {
        return self::$container->get(CGlossaryRepository::class);
    }

    public static function getGradeBookCategoryRepository(): GradeBookCategoryRepository
    {
        return self::$container->get(GradeBookCategoryRepository::class);
    }

    public static function getGradeBookCertificateRepository(): GradebookCertificateRepository
    {
        return self::$container->get(GradebookCertificateRepository::class);
    }

    public static function getGradebookResultRepository(): GradebookResultRepository
    {
        return self::$container->get(GradebookResultRepository::class);
    }

    public static function getGroupRepository(): CGroupRepository
    {
        return self::$container->get(CGroupRepository::class);
    }

    public static function getGroupCategoryRepository(): CGroupCategoryRepository
    {
        return self::$container->get(CGroupCategoryRepository::class);
    }

    public static function getForumRepository(): CForumRepository
    {
        return self::$container->get(CForumRepository::class);
    }

    public static function getForumCategoryRepository(): CForumCategoryRepository
    {
        return self::$container->get(CForumCategoryRepository::class);
    }

    public static function getForumPostRepository(): CForumPostRepository
    {
        return self::$container->get(CForumPostRepository::class);
    }

    public static function getForumAttachmentRepository(): CForumAttachmentRepository
    {
        return self::$container->get(CForumAttachmentRepository::class);
    }

    public static function getForumThreadRepository(): CForumThreadRepository
    {
        return self::$container->get(CForumThreadRepository::class);
    }

    public static function getIllustrationRepository(): IllustrationRepository
    {
        return self::$container->get(IllustrationRepository::class);
    }

    public static function getQuizRepository(): CQuizRepository
    {
        return self::$container->get(CQuizRepository::class);
    }

    public static function getQuestionRepository(): CQuizQuestionRepository
    {
        return self::$container->get(CQuizQuestionRepository::class);
    }

    public static function getQuestionCategoryRepository(): CQuizQuestionCategoryRepository
    {
        return self::$container->get(CQuizQuestionCategoryRepository::class);
    }

    public static function getLanguageRepository(): LanguageRepository
    {
        return self::$container->get(LanguageRepository::class);
    }

    public static function getLinkRepository(): CLinkRepository
    {
        return self::$container->get(CLinkRepository::class);
    }

    public static function getLinkCategoryRepository(): CLinkCategoryRepository
    {
        return self::$container->get(CLinkCategoryRepository::class);
    }

    public static function getLpRepository(): CLpRepository
    {
        return self::$container->get(CLpRepository::class);
    }

    public static function getLpItemRepository(): CLpItemRepository
    {
        return self::$container->get(CLpItemRepository::class);
    }

    public static function getLpCategoryRepository(): CLpCategoryRepository
    {
        return self::$container->get(CLpCategoryRepository::class);
    }

    public static function getMessageRepository(): MessageRepository
    {
        return self::$container->get(MessageRepository::class);
    }

    public static function getMessageAttachmentRepository(): MessageAttachmentRepository
    {
        return self::$container->get(MessageAttachmentRepository::class);
    }

    public static function getNotebookRepository(): CNotebookRepository
    {
        return self::$container->get(CNotebookRepository::class);
    }

    public static function getDropboxFileRepository(): CDropboxFileRepository
    {
        return self::$container->get(CDropboxFileRepository::class);
    }

    public static function getPersonalFileRepository(): PersonalFileRepository
    {
        return self::$container->get(PersonalFileRepository::class);
    }

    public static function getPromotionRepository(): PromotionRepository
    {
        return self::$container->get(PromotionRepository::class);
    }

    public static function getUserRepository(): UserRepository
    {
        return self::$container->get(UserRepository::class);
    }

    public static function getUsergroupRepository(): UsergroupRepository
    {
        return self::$container->get(UsergroupRepository::class);
    }

    public static function getPluginRepository(): PluginRepository
    {
        /** @var PluginRepository $pluginRepo */
        return self::$container->get(PluginRepository::class);
    }

    public static function getUserToJsonNormalizer(): UserToJsonNormalizer
    {
        return self::$container->get(UserToJsonNormalizer::class);
    }

    public static function getShortcutRepository(): CShortcutRepository
    {
        return self::$container->get(CShortcutRepository::class);
    }

    public static function getStudentPublicationRepository(): CStudentPublicationRepository
    {
        return self::$container->get(CStudentPublicationRepository::class);
    }

    public static function getStudentPublicationAssignmentRepository(): CStudentPublicationAssignmentRepository
    {
        return self::$container->get(CStudentPublicationAssignmentRepository::class);
    }

    public static function getStudentPublicationCommentRepository(): CStudentPublicationCommentRepository
    {
        return self::$container->get(CStudentPublicationCommentRepository::class);
    }

    public static function getStudentPublicationCorrectionRepository(): CStudentPublicationCorrectionRepository
    {
        return self::$container->get(CStudentPublicationCorrectionRepository::class);
    }

    public static function getSequenceResourceRepository(): SequenceResourceRepository
    {
        return self::$container->get(SequenceResourceRepository::class);
    }

    public static function getSequenceRepository(): SequenceRepository
    {
        return self::$container->get(SequenceRepository::class);
    }

    public static function getSessionRepository(): SessionRepository
    {
        return self::$container->get(SessionRepository::class);
    }

    public static function getSkillRepository(): SkillRepository
    {
        return self::$container->get(SkillRepository::class);
    }

    public static function getSurveyRepository(): CSurveyRepository
    {
        return self::$container->get(CSurveyRepository::class);
    }

    public static function getSurveyInvitationRepository(): CSurveyInvitationRepository
    {
        return self::$container->get(CSurveyInvitationRepository::class);
    }

    public static function getSurveyQuestionRepository(): CSurveyQuestionRepository
    {
        return self::$container->get(CSurveyQuestionRepository::class);
    }

    public static function getSysAnnouncementRepository(): SysAnnouncementRepository
    {
        return self::$container->get(SysAnnouncementRepository::class);
    }

    public static function getTagRepository(): TagRepository
    {
        return self::$container->get(TagRepository::class);
    }

    public static function getThematicRepository(): CThematicRepository
    {
        return self::$container->get(CThematicRepository::class);
    }

    public static function getThematicPlanRepository(): CThematicPlanRepository
    {
        return self::$container->get(CThematicPlanRepository::class);
    }

    public static function getThematicAdvanceRepository(): CThematicAdvanceRepository
    {
        return self::$container->get(CThematicAdvanceRepository::class);
    }

    public static function getTrackEExerciseRepository(): TrackEExerciseRepository
    {
        return self::$container->get(TrackEExerciseRepository::class);
    }

    public static function getTrackEDownloadsRepository(): TrackEDownloadsRepository
    {
        return self::$container->get(TrackEDownloadsRepository::class);
    }

    public static function getWikiRepository(): CWikiRepository
    {
        return self::$container->get(CWikiRepository::class);
    }

    public static function getToolIntroRepository(): CToolIntroRepository
    {
        return self::$container->get(CToolIntroRepository::class);
    }

    public static function getLegalRepository(): LegalRepository
    {
        return self::$container->get(LegalRepository::class);
    }

    public static function addFlash(string $message, string $type = 'success'): void
    {
        // Map legacy Display::return_message() type names onto Symfony flash
        // bag keys the Vue toast consumer understands. Previous default=>'info'
        // silently rewrote an explicit 'success' into 'info'.
        $type = match ($type) {
            'confirmation', 'confirm', 'success' => 'success',
            'error', 'danger' => 'error',
            'warning' => 'warning',
            default => $type,
        };

        $session = self::getSession();

        if ($session instanceof Session) {
            $session->getFlashBag()->add($type, $message);
        } elseif ($session) {
            // request_stack->getSession() is typed SessionInterface; still has a flash bag.
            $session->getFlashBag()->add($type, $message);
        }
    }

    public static function getRouter(): Router
    {
        return self::$container->get('router');
    }

    public static function getToolChain(): ToolChain
    {
        return self::$container->get(ToolChain::class);
    }

    public static function setLegacyServices(ContainerInterface $container): void
    {
        $doctrine = $container->get('doctrine');
        Database::setConnection($doctrine->getConnection());

        /** @var EntityManager $em */
        $em = $doctrine->getManager();
        Database::setManager($em);
    }

    public static function getSocialPostRepository(): SocialPostRepository
    {
        return self::$container->get(SocialPostRepository::class);
    }

    public static function getTrackELoginRepository(): TrackELoginRepository
    {
        return self::$container->get(TrackELoginRepository::class);
    }

    public static function getTrackELoginRecordRepository(): TrackELoginRecordRepository
    {
        return self::$container->get(TrackELoginRecordRepository::class);
    }

    public static function getThemeHelper(): ThemeHelper
    {
        return self::$container->get(ThemeHelper::class);
    }

    public static function getGroupRelUsergroupRepository(): CGroupRelUsergroupRepository
    {
        return self::$container->get(CGroupRelUsergroupRepository::class);
    }

    public static function getPluginHelper(): PluginHelper
    {
        return self::$container->get(PluginHelper::class);
    }

    public static function getAccessUrlUtil(): AccessUrlHelper
    {
        return self::$container->get(AccessUrlHelper::class);
    }

    public static function getAccessUrlScopeHelper(): AccessUrlScopeHelper
    {
        return self::$container->get(AccessUrlScopeHelper::class);
    }

    public static function getEventDispatcher(): EventDispatcherInterface
    {
        /** @var EventDispatcherInterface $dispatcher */
        return self::$container->get('event_dispatcher');
    }

    public static function getPortfolioRepository(): PortfolioRepository
    {
        /** @var PortfolioRepository $repo */
        return self::$container->get(PortfolioRepository::class);
    }

    public static function getPortfolioCommentRepository(): PortfolioCommentRepository
    {
        /** @var PortfolioRepository $repo */
        return self::$container->get(PortfolioCommentRepository::class);
    }

    public static function getPortfolioCategoryHelper(): PortfolioCategoryHelper
    {
        /** @var PortfolioCategoryHelper $helper */
        return self::$container->get(PortfolioCategoryHelper::class);
    }

    public static function getSearchIndexPathResolver(): SearchIndexPathResolver
    {
        return self::$container->get(SearchIndexPathResolver::class);
    }

    public static function getResourceFileRepository(): ResourceFileRepository
    {
        return self::$container->get(ResourceFileRepository::class);
    }

    public static function getUserAnonymizationHelper(): UserAnonymizationHelper
    {
        return self::$container->get(UserAnonymizationHelper::class);
    }

    public static function getResourceHelper(): ResourceHelper
    {
        return self::$container->get(ResourceHelper::class);
    }

    public static function getPluginsFileSystem(): FilesystemOperator
    {
        return self::$container->get('oneup_flysystem.plugins_filesystem');
    }
}
