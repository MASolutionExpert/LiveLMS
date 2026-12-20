<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller;

use DateTime;
use ExtraFieldValue;
use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Entity\ExtraFieldOptions;
use LiveLMS\CoreBundle\Entity\Legal;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\DateTimeHelper;
use LiveLMS\CoreBundle\Helpers\UserHelper;
use LiveLMS\CoreBundle\Repository\ExtraFieldOptionsRepository;
use LiveLMS\CoreBundle\Repository\ExtraFieldRepository;
use LiveLMS\CoreBundle\Repository\LanguageRepository;
use LiveLMS\CoreBundle\Repository\LegalRepository;
use LiveLMS\CoreBundle\Repository\Node\UserRepository;
use LiveLMS\CoreBundle\Repository\TrackEOnlineRepository;
use LiveLMS\CoreBundle\Serializer\UserToJsonNormalizer;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use MessageManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use UserManager;

#[IsGranted('ROLE_USER')]
#[Route('/account')]
class AccountPrivacyController extends AbstractController
{
    private const array TERMS_SECTIONS = [
        0 => ['title' => 'Terms and Conditions', 'subtitle' => null],
        1 => ['title' => 'Personal data collection', 'subtitle' => 'Why do we collect this data?'],
        2 => ['title' => 'Personal data recording', 'subtitle' => 'Where do we record the data?'],
        3 => ['title' => 'Personal data organization', 'subtitle' => 'How is the data structured?'],
        4 => ['title' => 'Personal data structure', 'subtitle' => 'How is the data structured in this software?'],
        5 => ['title' => 'Personal data conservation', 'subtitle' => 'How long do we save the data?'],
        6 => ['title' => 'Personal data adaptation or modification', 'subtitle' => 'What changes can we make to the data?'],
        7 => ['title' => 'Personal data extraction', 'subtitle' => 'What do we extract data for and which data is it?'],
        8 => ['title' => 'Personal data queries', 'subtitle' => 'Who can consult the personal data? For what purpose?'],
        9 => ['title' => 'Personal data use', 'subtitle' => 'How and for what can we use the personal data?'],
        10 => ['title' => 'Personal data communication and sharing', 'subtitle' => 'With whom can we share them?'],
        11 => ['title' => 'Personal data interconnection', 'subtitle' => 'Do we have another system with which LiveLMS interacts?'],
        12 => ['title' => 'Personal data limitation', 'subtitle' => 'What are the limits that we will always respect?'],
        13 => ['title' => 'Personal data deletion', 'subtitle' => 'After how long do we erase the data?'],
        14 => ['title' => 'Personal data destruction', 'subtitle' => 'What happens if the data is destroyed?'],
        15 => ['title' => 'Personal data profiling', 'subtitle' => 'For what purpose do we process personal data?'],
    ];

    public function __construct(
        private readonly UserHelper $userHelper,
        private readonly DateTimeHelper $dateTimeHelper,
    ) {}

    #[Route('/personal-data/{userId}', name: 'livelms_core_account_personal_data', requirements: ['userId' => '\d+'])]
    public function getPersonalData(
        int $userId,
        #[CurrentUser]
        User $currentUser,
        SettingsManager $settingsManager,
        UserToJsonNormalizer $userToJsonNormalizer
    ): JsonResponse {
        if ($userId !== $currentUser->getId() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        $propertiesToJson = $userToJsonNormalizer->serializeUserData($userId);
        $properties = $propertiesToJson ? json_decode($propertiesToJson, true) : [];

        $officerData = [
            ['name' => $settingsManager->getSetting('privacy.data_protection_officer_name')],
            ['role' => $settingsManager->getSetting('privacy.data_protection_officer_role')],
            ['email' => $settingsManager->getSetting('privacy.data_protection_officer_email')],
        ];
        $properties['officer_data'] = $officerData;

        $dataForVue = [
            'personalData' => $properties,
        ];

        return $this->json($dataForVue);
    }

    #[Route('/terms-and-conditions/{userId}', name: 'livelms_core_account_terms')]
    public function getLegalTerms(
        int $userId,
        Request $request,
        SettingsManager $settingsManager,
        TranslatorInterface $translator,
        LegalRepository $legalTermsRepo,
        UserRepository $userRepo,
        LanguageRepository $languageRepo
    ): JsonResponse {
        if (!$this->isTermsConditionsEnabled($settingsManager)) {
            return $this->json($this->getEmptyTermsResponse('1' === (string) $request->query->get('accepted', '0')));
        }

        $user = $userRepo->find($userId);
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $isoCode = $user->getLocale();
        $showAccepted = '1' === (string) $request->query->get('accepted', '0');

        $languageId = 0;
        $version = 0;

        if ($showAccepted) {
            $extraFieldValue = new ExtraFieldValue('user');
            $value = $extraFieldValue->get_values_by_handler_and_field_variable($userId, 'legal_accept');

            if (empty($value['value'])) {
                return $this->json($this->getEmptyTermsResponse(true));
            }

            $parts = explode(':', (string) $value['value']);
            $languageId = (int) ($parts[1] ?? 0);
            $version = (int) ($parts[0] ?? 0);

            if ($languageId <= 0 || $version <= 0) {
                return $this->json($this->getEmptyTermsResponse(true));
            }
        } else {
            $resolved = $this->resolveLatestTermsVersion($isoCode, $languageRepo, $legalTermsRepo, $settingsManager);
            if (!$resolved) {
                return $this->json($this->getEmptyTermsResponse(false));
            }

            $languageId = (int) $resolved['languageId'];
            $version = (int) $resolved['version'];
        }

        $rows = $legalTermsRepo->findByLanguageAndVersion($languageId, $version);
        if (empty($rows)) {
            return $this->json($this->getEmptyTermsResponse($showAccepted));
        }

        $terms = [];
        foreach ($rows as $row) {
            $type = $row->getType();
            $section = self::TERMS_SECTIONS[$type] ?? self::TERMS_SECTIONS[0];

            $content = trim((string) ($row->getContent() ?? ''));
            if ('' === $content) {
                continue;
            }

            $terms[] = [
                'title' => $translator->trans($section['title'], [], 'messages', $isoCode),
                'subtitle' => $section['subtitle']
                    ? $translator->trans($section['subtitle'], [], 'messages', $isoCode)
                    : null,
                'content' => $content,
            ];
        }

        if (empty($terms)) {
            return $this->json($this->getEmptyTermsResponse($showAccepted));
        }

        $pubDate = $this->dateTimeHelper->localTimeYmdHis($rows[0]->getDate(), null, 'UTC');

        return $this->json([
            'terms' => $terms,
            'date_text' => $translator->trans('Publication date', [], 'messages', $isoCode).': '.$pubDate,
            'version' => $version,
            'language_id' => $languageId,
            'showing_accepted' => $showAccepted,
            'available' => true,
        ]);
    }

    #[Route('/legal-status/{userId}', name: 'livelms_core_account_legal_status')]
    public function getLegalStatus(
        int $userId,
        #[CurrentUser]
        User $currentUser,
        SettingsManager $settingsManager,
        TranslatorInterface $translator,
        UserRepository $userRepo,
        LanguageRepository $languageRepo,
        LegalRepository $legalTermsRepo
    ): JsonResponse {
        if ($userId !== $currentUser->getId()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isTermsConditionsEnabled($settingsManager)) {
            return $this->json($this->getUnavailableLegalStatusResponse());
        }

        $isoCode = $currentUser->getLocale();

        $resolved = $this->resolveLatestTermsVersion($isoCode, $languageRepo, $legalTermsRepo, $settingsManager);
        if (!$resolved) {
            return $this->json($this->getUnavailableLegalStatusResponse());
        }

        $latestLanguageId = (int) $resolved['languageId'];
        $latestVersion = (int) $resolved['version'];

        $extraFieldValue = new ExtraFieldValue('user');
        $value = $extraFieldValue->get_values_by_handler_and_field_variable($userId, 'legal_accept');

        if (empty($value['value'])) {
            return $this->json([
                'available' => true,
                'isAccepted' => false,
                'acceptDate' => null,
                'message' => $translator->trans('Send legal agreement', [], 'messages'),
            ]);
        }

        $parts = explode(':', (string) $value['value']);
        $acceptedVersion = (int) ($parts[0] ?? 0);
        $acceptedLanguageId = (int) ($parts[1] ?? 0);
        $acceptedTime = (int) ($parts[2] ?? 0);

        $dateTime = new DateTime('@'.$acceptedTime);

        $isLatestAccepted =
            $acceptedLanguageId === $latestLanguageId
            && $acceptedVersion === $latestVersion;

        if (!$isLatestAccepted) {
            return $this->json([
                'available' => true,
                'isAccepted' => false,
                'acceptDate' => $dateTime->format('Y-m-d H:i:s'),
                'message' => $translator->trans('Please accept the latest version of the terms and conditions.', [], 'messages'),
            ]);
        }

        return $this->json([
            'available' => true,
            'isAccepted' => true,
            'acceptDate' => $dateTime->format('Y-m-d H:i:s'),
            'message' => '',
        ]);
    }
    #[Route('/send-legal-term', name: 'livelms_core_account_send_legal_term', methods: ['POST'])]
    public function sendLegalTerm(
        Request $request,
        #[CurrentUser]
        User $currentUser,
        SettingsManager $settingsManager,
        TranslatorInterface $translator,
        LegalRepository $legalTermsRepo,
        UserRepository $userRepo,
        LanguageRepository $languageRepo
    ): JsonResponse {
        if (!$this->isTermsConditionsEnabled($settingsManager)) {
            return $this->json([
                'success' => false,
                'message' => $translator->trans('No terms and conditions available', [], 'messages'),
            ], Response::HTTP_BAD_REQUEST);
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $requestedUserId = isset($data['userId']) ? (int) $data['userId'] : 0;

        // Non-admin users can only accept terms for themselves.
        if (!$this->isGranted('ROLE_ADMIN')) {
            $targetUserId = $currentUser->getId();
            $user = $currentUser;
        } else {
            $targetUserId = $requestedUserId > 0 ? $requestedUserId : 0;
            if (0 === $targetUserId) {
                return $this->json(['error' => 'Missing or invalid userId'], Response::HTTP_BAD_REQUEST);
            }

            $user = $userRepo->find($targetUserId);
            if (!$user) {
                return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
            }
        }

        $isoCode = $user->getLocale();
        $resolved = $this->resolveLatestTermsVersion($isoCode, $languageRepo, $legalTermsRepo, $settingsManager);

        if (!$resolved) {
            return $this->json([
                'success' => false,
                'message' => $translator->trans('No terms and conditions available', [], 'messages'),
            ], Response::HTTP_BAD_REQUEST);
        }

        $languageId = (int) $resolved['languageId'];
        $version = (int) $resolved['version'];

        $legalAcceptType = $version.':'.$languageId.':'.time();
        UserManager::update_extra_field_value($targetUserId, 'legal_accept', $legalAcceptType);

        $bossList = UserManager::getStudentBossList($targetUserId);
        if (!empty($bossList)) {
            $bossList = array_column($bossList, 'boss_id');

            foreach ($bossList as $bossId) {
                $subjectEmail = \sprintf(
                    $translator->trans('User %s signed the agreement.', [], 'messages'),
                    $user->getFullName()
                );
                $contentEmail = \sprintf(
                    $translator->trans('User %s signed the agreement the %s.', [], 'messages'),
                    $user->getFullName(),
                    $this->dateTimeHelper->localTimeYmdHis(null, null, 'UTC')
                );

                MessageManager::send_message_simple(
                    (int) $bossId,
                    $subjectEmail,
                    $contentEmail,
                    $targetUserId
                );
            }
        }

        return $this->json([
            'success' => true,
            'message' => $translator->trans('Terms accepted successfully.', [], 'messages'),
        ]);
    }

    #[Route('/delete-legal', name: 'livelms_core_account_delete_legal', methods: ['POST'])]
    public function deleteLegal(
        #[CurrentUser]
        User $currentUser,
        Request $request,
        TranslatorInterface $translator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        // Backward compatible: if userId is not provided, default to current user.
        $requestedUserId = isset($data['userId']) ? (int) $data['userId'] : 0;

        // Non-admin users can only revoke their own consent (ignore provided userId if different).
        if (!$this->isGranted('ROLE_ADMIN')) {
            $targetUserId = $currentUser->getId();
        } else {
            // Admin must explicitly provide a valid userId.
            $targetUserId = $requestedUserId > 0 ? $requestedUserId : 0;
            if (0 === $targetUserId) {
                return $this->json(['error' => 'Missing or invalid userId'], Response::HTTP_BAD_REQUEST);
            }
        }

        $extraFieldValue = new ExtraFieldValue('user');

        $value = $extraFieldValue->get_values_by_handler_and_field_variable($targetUserId, 'legal_accept');
        if (!empty($value['id'])) {
            $extraFieldValue->delete($value['id']);
        }

        $value = $extraFieldValue->get_values_by_handler_and_field_variable($targetUserId, 'termactivated');
        if (!empty($value['id'])) {
            $extraFieldValue->delete($value['id']);
        }

        return $this->json([
            'success' => true,
            'message' => $translator->trans('Legal consent revoked successfully.'),
        ]);
    }

    #[Route('/handle-privacy-request', name: 'livelms_core_account_handle_privacy_request', methods: ['POST'])]
    public function handlePrivacyRequest(
        Request $request,
        #[CurrentUser]
        User $currentUser,
        SettingsManager $settingsManager,
        UserRepository $userRepo,
        TranslatorInterface $translator,
        MailerInterface $mailer
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json(['success' => false, 'message' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $requestedUserId = isset($data['userId']) ? (int) $data['userId'] : 0;
        $explanation = (string) ($data['explanation'] ?? '');
        $requestType = (string) ($data['requestType'] ?? '');

        // Non-admin users can only create requests for themselves
        if (!$this->isGranted('ROLE_ADMIN')) {
            $targetUserId = $currentUser->getId();
            $user = $currentUser;
        } else {
            // Admin can create requests for another user if explicitly provided
            $targetUserId = $requestedUserId > 0 ? $requestedUserId : 0;
            if (0 === $targetUserId) {
                return $this->json(['success' => false, 'message' => 'Missing or invalid userId'], Response::HTTP_BAD_REQUEST);
            }
            $user = $userRepo->find($targetUserId);
            if (!$user) {
                return $this->json(['success' => false, 'message' => 'User not found'], Response::HTTP_NOT_FOUND);
            }
        }

        $baseUrl = $request->getSchemeAndHttpHost().$request->getBasePath();
        $link = $baseUrl.'/main/admin/user_list_consent.php';

        if ('delete_account' === $requestType) {
            $fieldToUpdate = 'request_for_delete_account';
            $justificationFieldToUpdate = 'request_for_delete_account_justification';
            $emailSubject = $translator->trans('Request for account removal');
            $emailContent = \sprintf(
                $translator->trans('User %s asked for the deletion of his/her account, explaining that "%s". You can process the request here: %s'),
                $user->getFullName(),
                $explanation,
                '<a href="'.$link.'">'.$link.'</a>'
            );
        } elseif ('delete_legal' === $requestType) {
            $fieldToUpdate = 'request_for_legal_agreement_consent_removal';
            $justificationFieldToUpdate = 'request_for_legal_agreement_consent_removal_justification';
            $emailSubject = $translator->trans('Request for consent withdrawal on legal terms');
            $emailContent = \sprintf(
                $translator->trans('User %s asked for the removal of his/her consent to our legal terms, explaining that "%s". You can process the request here: %s'),
                $user->getFullName(),
                $explanation,
                '<a href="'.$link.'">'.$link.'</a>'
            );
        } else {
            return $this->json(['success' => false, 'message' => 'Invalid action type'], Response::HTTP_BAD_REQUEST);
        }

        UserManager::createDataPrivacyExtraFields();
        UserManager::update_extra_field_value($targetUserId, $fieldToUpdate, '1');
        UserManager::update_extra_field_value($targetUserId, $justificationFieldToUpdate, $explanation);

        $emailOfficer = (string) $settingsManager->getSetting('profile.data_protection_officer_email');

        if ('' !== trim($emailOfficer)) {
            $email = (new Email())
                ->from($user->getEmail())
                ->to($emailOfficer)
                ->subject($emailSubject)
                ->html($emailContent)
            ;

            $mailer->send($email);
        } else {
            MessageManager::sendMessageToAllAdminUsers($user->getId(), $emailSubject, $emailContent);
        }

        return $this->json([
            'success' => true,
            'message' => $translator->trans('Your request has been received.'),
        ]);
    }

    #[Route('/user-profile/{userId}', name: 'livelms_core_account_user_profile')]
    public function getUserProfile(
        int $userId,
        SettingsManager $settingsManager,
        LanguageRepository $languageRepository,
        UserRepository $userRepository,
        RequestStack $requestStack,
        TrackEOnlineRepository $trackOnlineRepository,
        ExtraFieldRepository $extraFieldRepository,
        ExtraFieldOptionsRepository $extraFieldOptionsRepository
    ): JsonResponse {
        $user = $userRepository->find($userId);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        $baseUrl = $requestStack->getCurrentRequest()->getBaseUrl();
        $profileFieldsVisibilityJson = $settingsManager->getSetting('profile.profile_fields_visibility');
        $decoded = json_decode($profileFieldsVisibilityJson, true);
        $profileFieldsVisibility = (\is_array($decoded) && isset($decoded['options']))
            ? $decoded['options']
            : [];

        $vCardUserLink = $profileFieldsVisibility['vcard'] ?? true ? $baseUrl.'/main/account/vcard_export.php?userId='.(int) $userId : '';

        $languageInfo = null;
        if ($profileFieldsVisibility['language'] ?? true) {
            $language = $languageRepository->findByIsoCode($user->getLocale());
            if ($language) {
                $languageInfo = [
                    'label' => $language->getOriginalName(),
                    'value' => $language->getEnglishName(),
                    'code' => $language->getIsocode(),
                ];
            }
        }

        $isUserOnline = $trackOnlineRepository->isUserOnline($userId);
        $userOnlyInChat = $this->checkUserStatus($userId, $userRepository);
        $extraFields = $this->getExtraFieldBlock($userId, $userRepository, $settingsManager, $extraFieldRepository, $extraFieldOptionsRepository);

        $response = [
            'vCardUserLink' => $vCardUserLink,
            'language' => $languageInfo,
            'visibility' => $profileFieldsVisibility,
            'isUserOnline' => $isUserOnline,
            'userOnlyInChat' => $userOnlyInChat,
            'extraFields' => $extraFields,
        ];

        return $this->json($response);
    }

    private function getExtraFieldBlock(
        int $userId,
        UserRepository $userRepository,
        SettingsManager $settingsManager,
        ExtraFieldRepository $extraFieldRepository,
        ExtraFieldOptionsRepository $extraFieldOptionsRepository
    ): array {
        $user = $userRepository->find($userId);
        if (!$user) {
            return [];
        }

        $fieldVisibilityConfig = $settingsManager->getSetting('profile.profile_fields_visibility');
        $decoded = json_decode($fieldVisibilityConfig, true);
        $fieldVisibility = (\is_array($decoded) && isset($decoded['options']))
            ? $decoded['options']
            : [];

        $extraUserData = $userRepository->getExtraUserData($userId);
        $extraFieldsFormatted = [];
        foreach ($extraUserData as $key => $value) {
            $fieldVariable = str_replace('extra_', '', $key);

            $extraField = $extraFieldRepository->getHandlerFieldInfoByFieldVariable($fieldVariable, ExtraField::USER_FIELD_TYPE);
            if (!$extraField || !isset($fieldVisibility[$fieldVariable]) || !$fieldVisibility[$fieldVariable]) {
                continue;
            }

            $fieldValue = \is_array($value) ? implode(', ', $value) : $value;

            switch ($extraField['type']) {
                case ExtraField::FIELD_TYPE_RADIO:
                case ExtraField::FIELD_TYPE_SELECT:
                    $extraFieldOptions = $extraFieldOptionsRepository->getFieldOptionByFieldAndOption(
                        $extraField['id'],
                        $fieldValue,
                        ExtraField::USER_FIELD_TYPE
                    );
                    if (!empty($extraFieldOptions)) {
                        $fieldValue = implode(
                            ', ',
                            array_map(
                                fn (ExtraFieldOptions $opt) => $opt->getDisplayText(),
                                $extraFieldOptions
                            )
                        );
                    }

                    break;

                case ExtraField::FIELD_TYPE_GEOLOCALIZATION_COORDINATES:
                case ExtraField::FIELD_TYPE_GEOLOCALIZATION:
                    $geoData = explode('::', $fieldValue ?: '');
                    $locationName = $geoData[0];
                    $coordinates = $geoData[1] ?? '';
                    $fieldValue = $locationName;

                    break;
            }

            $extraFieldsFormatted[] = [
                'variable' => $fieldVariable,
                'label' => $extraField['display_text'],
                'value' => $fieldValue,
            ];
        }

        return $extraFieldsFormatted;
    }

    #[Route('/terms-restrictions/{userId}', name: 'livelms_core_account_terms_restrictions')]
    public function checkTermsRestrictions(
        int $userId,
        UserRepository $userRepo,
        ExtraFieldRepository $extraFieldRepository,
        TranslatorInterface $translator,
        SettingsManager $settingsManager
    ): JsonResponse {
        /** @var User $user */
        $user = $userRepo->find($userId);

        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $isAdmin = $user->isAdmin() || $user->isSuperAdmin();

        $termActivated = false;
        $blockButton = false;
        $infoMessage = '';

        if (!$isAdmin) {
            if ('true' === $settingsManager->getSetting('profile.show_terms_if_profile_completed')) {
                $extraFieldValue = new ExtraFieldValue('user');
                $value = $extraFieldValue->get_values_by_handler_and_field_variable($userId, 'termactivated');
                if (isset($value['value'])) {
                    $termActivated = !empty($value['value']) && 1 === (int) $value['value'];
                }

                if (false === $termActivated) {
                    $blockButton = true;
                    $infoMessage .= $translator->trans('The terms and conditions have not yet been validated by your tutor.').'&nbsp;';
                }

                if (!$user->isProfileCompleted()) {
                    $blockButton = true;
                    $infoMessage .= $translator->trans('You must first fill your profile to enable the terms and conditions validation.');
                }
            }
        }

        return $this->json([
            'blockButton' => $blockButton,
            'infoMessage' => $infoMessage,
        ]);
    }

    private function checkUserStatus(int $userId, UserRepository $userRepository): bool
    {
        $userStatus = $userRepository->getExtraUserDataByField($userId, 'user_chat_status');

        return !empty($userStatus) && isset($userStatus['user_chat_status']) && 1 === (int) $userStatus['user_chat_status'];
    }

    /**
     * Retrieves the most recent legal terms for a specified language. If no terms are found for the given language,
     * the function attempts to retrieve terms for the platform's default language. If terms are still not found,
     * it defaults to English ('en_US').
     */
    private function getLastConditionByLanguage(LanguageRepository $languageRepo, string $isoCode, LegalRepository $legalTermsRepo, SettingsManager $settingsManager): ?Legal
    {
        $language = $languageRepo->findByIsoCode($isoCode);
        $languageId = (int) $language->getId();
        $term = $legalTermsRepo->getLastConditionByLanguage($languageId);
        if (!$term) {
            $defaultLanguage = $settingsManager->getSetting('language.platform_language');
            $language = $languageRepo->findByIsoCode($defaultLanguage);
            $languageId = (int) $language->getId();
            $term = $legalTermsRepo->getLastConditionByLanguage((int) $languageId);
            if (!$term) {
                $language = $languageRepo->findByIsoCode('en_US');
                $languageId = (int) $language->getId();
                $term = $legalTermsRepo->getLastConditionByLanguage((int) $languageId);
            }
        }

        return $term;
    }

    private function resolveLegalLanguageId(
        LanguageRepository $languageRepo,
        string $isoCode,
        SettingsManager $settingsManager
    ): int {
        $candidates = [
            $isoCode,
            (string) $settingsManager->getSetting('language.platform_language'),
            'en_US',
        ];

        foreach ($candidates as $code) {
            if ('' === trim((string) $code)) {
                continue;
            }

            $language = $languageRepo->findByIsoCode($code);
            if ($language) {
                return (int) $language->getId();
            }
        }

        return 0;
    }

    private function resolveLatestTermsVersion(
        string $isoCode,
        LanguageRepository $languageRepo,
        LegalRepository $legalRepo,
        SettingsManager $settingsManager
    ): ?array {
        $candidates = [];

        $lang = $languageRepo->findByIsoCode($isoCode);
        if ($lang) {
            $candidates[] = (int) $lang->getId();
        }

        $platformIso = (string) $settingsManager->getSetting('language.platform_language');
        if ('' === $platformIso || 'false' === $platformIso) {
            $platformIso = (string) $settingsManager->getSetting('platformLanguage');
        }

        if ('' !== $platformIso && 'false' !== $platformIso) {
            $platformLang = $languageRepo->findByIsoCode($platformIso);
            if ($platformLang) {
                $candidates[] = (int) $platformLang->getId();
            }
        }

        $candidates = array_values(array_unique(array_filter($candidates)));

        foreach ($candidates as $languageId) {
            $version = $legalRepo->findLatestVersionByLanguage($languageId);
            if ($version > 0) {
                return [
                    'languageId' => $languageId,
                    'version' => $version,
                ];
            }
        }

        return null;
    }

    private function isTermsConditionsEnabled(SettingsManager $settingsManager): bool
    {
        return 'true' === (string) $settingsManager->getSetting('registration.allow_terms_conditions')
            || 'true' === (string) $settingsManager->getSetting('allow_terms_conditions');
    }

    private function getEmptyTermsResponse(bool $showingAccepted = false): array
    {
        return [
            'terms' => [],
            'date_text' => '',
            'version' => null,
            'language_id' => null,
            'showing_accepted' => $showingAccepted,
            'available' => false,
        ];
    }

    private function getUnavailableLegalStatusResponse(): array
    {
        return [
            'available' => false,
            'isAccepted' => false,
            'acceptDate' => null,
            'message' => '',
        ];
    }
}
