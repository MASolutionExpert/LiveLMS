# Phase 4 plugin compatibility

The catalog covers shipped source, independent of activation. The 55 factory entries use Composer autoloading. CStudio, Pens and Test2Pdf require explicit historical class names. ShowRegions and CheckExtraFieldAuthorCompany use metadata only. The CI suite checks every entry without invoking remote providers. Factory discovery never enables a plugin. Preserve course and access URL checks at the call site.

## Integration decisions

| Integration | Retained dependency or service | Local evidence | Production prerequisite |
|---|---|---|---|
| Bbb | bigbluebutton-api-php 2.3.1 | install, reinstall, uninstall, course defaults and analytics | authorized BBB endpoint, shared secret and join test |
| Teams | Microsoft Graph | simulated Graph responses, calendar sync, authenticated meeting access | tenant consent and test accounts |
| Zoom | Zoom service | course and global join context | account OAuth and live meeting |
| Onlyoffice | docs-integration-sdk 1.4.0 | document extension policy | document server, token and callback test |
| H5pImport | h5p-core 1.28.0 | asset access, result validation, PostgreSQL duration isolation and storage cleanup | approved content libraries |
| ImsLti | lti-1p3-tool 6.4.4 | tool removal and responsive Twig launch frame | registered platform, signed launch and score return |
| LtiProvider | provider keys | request subscriber and course line items | trusted external tool, keys and grade exchange |
| XApi | statement repository | scoped statement voiding and persistence | authorized LRS credentials for external exchange |

Keep other integrations opt-in. Before activation review network origins, credentials, data recipients and least privilege. Keep examples and migration tools out of the learner workflow. Do not remove plugin storage or run uninstallers as part of this source update.

## Source inventory

Flags identify files to inspect before activation. Installer means install.php or an install method in PHP source. Assets count tracked JS and CSS files. Neither flag proves a migration ran or a browser loaded a file.

| Directory | Entry class | Installer | Assets | Review group |
|---|---|---|---:|---|
| Bbb | BbbPlugin | yes | 1 | Integration table above |
| BeforeLogin | BeforeLoginPlugin | yes | 0 | Course and administration |
| BuyCourses | BuyCoursesPlugin | yes | 4 | External service or identity |
| CStudio | teachdoc_hub | yes | 249 | Course and administration |
| CampusConnect | CampusConnectPlugin | yes | 0 | External service or identity |
| CardGame | CardGame | yes | 2 | Course and administration |
| CheckExtraFieldAuthorCompany | Metadata | yes | 0 | Course and administration |
| CleanDeletedFiles | CleanDeletedFilesPlugin | yes | 0 | Operator review only |
| CourseBlock | CourseBlockPlugin | yes | 0 | Course and administration |
| CourseHomeNotify | CourseHomeNotifyPlugin | yes | 0 | Course and administration |
| CourseLegal | CourseLegalPlugin | yes | 0 | Course and administration |
| CustomCertificate | CustomCertificatePlugin | yes | 3 | Course and administration |
| CustomFooter | CustomFooterPlugin | yes | 0 | Course and administration |
| Dashboard | DashboardPlugin | yes | 1 | Course and administration |
| Dictionary | DictionaryPlugin | yes | 0 | Course and administration |
| EmbedRegistry | EmbedRegistryPlugin | yes | 0 | Course and administration |
| ExerciseFocused | ExerciseFocusedPlugin | yes | 0 | Course and administration |
| ExerciseMonitoring | ExerciseMonitoringPlugin | yes | 5 | Course and administration |
| ExerciseSignature | ExerciseSignaturePlugin | yes | 0 | Course and administration |
| ExtAuthLiveLMSLogoutButtonBehaviour | ExtAuthLiveLMSLogoutButtonBehaviourPlugin | yes | 0 | External service or identity |
| ExternalNotificationConnect | ExternalNotificationConnectPlugin | yes | 0 | External service or identity |
| ExtraMenuFromWebservice | ExtraMenuFromWebservicePlugin | yes | 2 | External service or identity |
| GoogleMaps | GoogleMapsPlugin | yes | 0 | External service or identity |
| GradingElectronic | GradingElectronicPlugin | yes | 0 | Course and administration |
| H5pImport | H5pImportPlugin | yes | 0 | Integration table above |
| HelloWorld | HelloWorldPlugin | yes | 0 | Operator review only |
| ImsLti | ImsLtiPlugin | yes | 1 | Integration table above |
| Justification | Justification | yes | 0 | Course and administration |
| LearningCalendar | LearningCalendarPlugin | yes | 0 | Course and administration |
| LtiProvider | LtiProviderPlugin | yes | 1 | Integration table above |
| MaintenanceMode | MaintenanceModePlugin | yes | 0 | Operator review only |
| MigrationMoodle | MigrationMoodlePlugin | yes | 0 | Operator review only |
| Mobidico | Mobidico | yes | 0 | External service or identity |
| NoSearchIndex | NoSearchIndex | yes | 0 | Course and administration |
| NotebookTeacher | NotebookTeacherPlugin | yes | 0 | Course and administration |
| Onlyoffice | OnlyofficePlugin | yes | 1 | Integration table above |
| PauseTraining | PauseTraining | yes | 0 | Course and administration |
| Pens | PENSPlugin | yes | 0 | External service or identity |
| Positioning | Positioning | yes | 0 | Course and administration |
| QuestionOptionsEvaluation | QuestionOptionsEvaluationPlugin | yes | 0 | Course and administration |
| Redirection | RedirectionPlugin | yes | 0 | Course and administration |
| Resubscription | Resubscription | yes | 0 | Course and administration |
| Rss | RssPlugin | no | 0 | External service or identity |
| SearchCourse | SearchCoursePlugin | no | 0 | Course and administration |
| ShowRegions | Metadata | no | 0 | Operator review only |
| ShowUserInfo | ShowUserInfoPlugin | no | 0 | Course and administration |
| Static | StaticPlugin | no | 1 | Course and administration |
| StudentFollowUp | StudentFollowUpPlugin | yes | 0 | Course and administration |
| SurveyExportCsv | SurveyExportCsvPlugin | yes | 0 | Course and administration |
| SurveyExportTxt | SurveyExportTxtPlugin | yes | 0 | Course and administration |
| Teams | TeamsPlugin | yes | 0 | Integration table above |
| Test2Pdf | Test2pdfPlugin | yes | 1 | Course and administration |
| TopLinks | TopLinksPlugin | yes | 0 | Course and administration |
| Tour | Tour | yes | 6 | Course and administration |
| UserRemoteService | UserRemoteServicePlugin | yes | 0 | External service or identity |
| XApi | XApiPlugin | yes | 2 | Integration table above |
| Zoom | ZoomPlugin | yes | 0 | Integration table above |
