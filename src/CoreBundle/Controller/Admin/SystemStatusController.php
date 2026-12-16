<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Admin;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Diagnoser;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\ResourceFile;
use LiveLMS\CoreBundle\Entity\ResourceLink;
use LiveLMS\CoreBundle\Installer\MigrationHistoryAlreadyRecordedException;
use LiveLMS\CoreBundle\Installer\MigrationHistoryRecorder;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use Psr\Cache\CacheItemPoolInterface;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

use function opcache_get_status;

use const DATE_ATOM;
use const INF;
use const NAN;
use const PHP_SESSION_ACTIVE;
use const PREG_SET_ORDER;

#[IsGranted('ROLE_ADMIN')]
final class SystemStatusController extends AbstractController
{
    /**
     * Section keys the page accepts. Their labels, descriptions and icons live in
     * SystemStatus.vue, so the tabs render before this endpoint answers.
     *
     * @var list<string>
     */
    private const array SECTIONS = ['livelms', 'php', 'database', 'webserver', 'paths', 'courses_space'];

    /**
     * PostgreSQL statistics exposed to the admin UI (hardcoded allowlist).
     * Counters are read from pg_stat_database and pg_stat_activity.
     *
     * @var list<string>
     */
    private const array DB_STATUS_KEYS = [
        'blks_hit',
        'blks_read',
        'tup_returned',
        'tup_fetched',
        'tup_inserted',
        'tup_updated',
        'tup_deleted',
        'xact_commit',
        'xact_rollback',
        'deadlocks',
        'temp_files',
        'temp_bytes',
        'numbackends',
        'active_backends',
        'lock_waiters',
        'uptime_seconds',
    ];

    /**
     * @var list<string>
     */
    private const array DB_VARIABLE_KEYS = [
        'server_version',
        'max_connections',
        'shared_buffers',
        'work_mem',
        'maintenance_work_mem',
        'effective_cache_size',
        'log_min_duration_statement',
        'track_io_timing',
    ];

    /**
     * Localhost-only Apache mod_status paths (tried in order).
     *
     * @var list<string>
     */
    private const array WEBSERVER_APACHE_STATUS_PATHS = [
        '/server-status?auto',
    ];

    /**
     * Localhost-only Nginx stub_status paths (tried in order).
     *
     * @var list<string>
     */
    private const array WEBSERVER_NGINX_STATUS_PATHS = [
        '/nginx_status',
        '/stub_status',
    ];

    /**
     * Localhost-only FrankenPHP/Caddy Prometheus metrics path (tried in order).
     *
     * @var list<string>
     */
    private const array WEBSERVER_FRANKENPHP_STATUS_PATHS = [
        '/metrics',
    ];

    /**
     * FrankenPHP metrics are served by Caddy's admin API, not the site's own
     * port — this is fixed and unrelated to SERVER_PORT.
     *
     * @var list<int>
     */
    private const array WEBSERVER_FRANKENPHP_ADMIN_PORTS = [
        2019,
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SettingsManager $settingsManager,
        private readonly TranslatorInterface $translator,
        private readonly MigrationHistoryRecorder $migrationHistoryRecorder,
        #[Autowire(service: 'livelms.admin_index_blocks')]
        private readonly CacheItemPoolInterface $adminIndexBlocksCache,
    ) {}

    /**
     * Records the migrations this database proves it already carries, for an administrator
     * with no shell access. Refuses a history that already holds rows.
     */
    #[Route('/admin/system-status-migration-history', name: 'admin_system_status_record_migration_history', methods: ['POST'])]
    public function recordMigrationHistory(): JsonResponse
    {
        try {
            $pending = $this->migrationHistoryRecorder->countPendingAfterRecording();
            $recorded = $this->migrationHistoryRecorder->record();
        } catch (MigrationHistoryAlreadyRecordedException $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }

        // The health check item is cached; without this it keeps offering the action.
        $this->adminIndexBlocksCache->clear();

        // The code on disk is often newer than the database, so a recording that leaves
        // migrations pending is the normal outcome of an upgrade in progress. Say so:
        // the administrator has to run those, and the count is what tells them.
        $message = 0 === $pending
            ? \sprintf(
                $this->translator->trans('%s migrations recorded. Your platform can now be updated normally.'),
                $recorded
            )
            : \sprintf(
                $this->translator->trans('%s migrations recorded, and %s are still pending. Run the update to execute them.'),
                $recorded,
                $pending
            );

        return new JsonResponse([
            'success' => true,
            'recorded' => $recorded,
            'pending' => $pending,
            'message' => $message,
        ]);
    }

    #[Route('/admin/system-status-data', name: 'admin_system_status_data', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        // Diagnostics are read-only; release the session lock early for concurrent admin tabs.
        if (PHP_SESSION_ACTIVE === session_status()) {
            session_write_close();
        }

        $section = trim((string) $request->query->get('section', 'livelms'));
        if (!\in_array($section, self::SECTIONS, true)) {
            $section = 'livelms';
        }

        if ('courses_space' === $section) {
            $rowType = 'coursesSpace';
            $rows = $this->getCoursesSpaceRows();
        } elseif ('paths' === $section) {
            $rowType = 'paths';
            $rows = $this->getPathsRows();
        } else {
            $rowType = 'generic';
            $rows = $this->getGenericRows($section);
        }

        return $this->json([
            'currentSection' => $section,
            'rowType' => $rowType,
            'rows' => $rows,
        ]);
    }

    /**
     * Lightweight, read-only OPcache + APCu diagnostics for the PHP section.
     *
     * Intentionally exposes only aggregate counters/memory figures — no script
     * lists, no cache keys, no reset/invalidate actions (no attack surface).
     */
    #[Route('/admin/system-status-cache-data', name: 'admin_system_status_cache_data', methods: ['GET'])]
    public function cacheData(): JsonResponse
    {
        if (PHP_SESSION_ACTIVE === session_status()) {
            session_write_close();
        }

        return $this->json([
            'fetchedAt' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            'opcache' => $this->getOpcacheStats(),
            'apcu' => $this->getApcuStats(),
        ]);
    }

    /**
     * Lightweight, read-only PostgreSQL load metrics for the Database section.
     * Counters are read from pg_stat_database / pg_stat_activity; rates are computed
     * client-side from consecutive polls. Privilege details are derived from pg_roles
     * and PostgreSQL role membership without exposing raw grants.
     */
    #[Route('/admin/system-status-database-data', name: 'admin_system_status_database_data', methods: ['GET'])]
    public function databaseData(): JsonResponse
    {
        if (PHP_SESSION_ACTIVE === session_status()) {
            session_write_close();
        }

        try {
            $server = $this->getDatabaseServerStats();
        } catch (Throwable) {
            $server = $this->emptyDatabaseServerStats('status_unavailable');
        }

        $privileges = $this->getDatabasePrivilegeScope();

        return $this->json([
            'fetchedAt' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            'server' => $server,
            'privileges' => $privileges,
        ]);
    }

    /**
     * Lightweight Apache/Nginx/FrankenPHP load metrics for the Web server section.
     *
     * Requires the engine status module to answer on localhost (no configurable URL —
     * fixed paths only). Detects Apache/Nginx from SERVER_SOFTWARE, FrankenPHP via
     * the frankenphp_log() capability check (see detectWebserverEngine()); FrankenPHP's
     * metrics are read from Caddy's admin API (127.0.0.1:2019/metrics), which requires
     * `{ metrics }` to be enabled in the Caddyfile's global options block.
     * Cumulative counters are returned so the UI can compute live rates between polls.
     */
    #[Route('/admin/system-status-webserver-data', name: 'admin_system_status_webserver_data', methods: ['GET'])]
    public function webserverData(Request $request): JsonResponse
    {
        if (PHP_SESSION_ACTIVE === session_status()) {
            session_write_close();
        }

        try {
            $payload = $this->getWebserverLoadStats($request);
        } catch (Throwable) {
            $payload = $this->emptyWebserverLoadStats(
                detected: null,
                software: $this->readServerSoftware($request),
                scannedPaths: [],
                reason: 'status_unavailable',
            );
        }

        return $this->json([
            'fetchedAt' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            ...$payload,
        ]);
    }

    /**
     * @return array{
     *     available: bool,
     *     reason: string|null,
     *     version: string|null,
     *     counters: array<string, int|null>,
     *     variables: array<string, string|null>,
     *     derived: array{cacheHitPercent: float|null, connectionsPercent: float|null, lockWaitPercent: float|null},
     *     queryCache: array{available: bool},
     *     slowQueries: array{
     *         count: int|null,
     *         longQueryTime: string|null,
     *         slowQueryLog: string|null
     *     }
     * }
     */
    private function emptyDatabaseServerStats(?string $reason = null): array
    {
        $emptyCounters = [];
        foreach (self::DB_STATUS_KEYS as $key) {
            $emptyCounters[$key] = null;
        }

        $emptyVariables = [];
        foreach (self::DB_VARIABLE_KEYS as $key) {
            $emptyVariables[$key] = null;
        }

        return [
            'available' => false,
            'reason' => $reason,
            'version' => null,
            'counters' => $emptyCounters,
            'variables' => $emptyVariables,
            'derived' => [
                'cacheHitPercent' => null,
                'connectionsPercent' => null,
                'lockWaitPercent' => null,
            ],
            'queryCache' => ['available' => false],
            'slowQueries' => [
                'count' => null,
                'longQueryTime' => null,
                'slowQueryLog' => null,
            ],
        ];
    }

    /**
     * Read PostgreSQL-native server counters and configuration without requiring extensions.
     * pg_stat_statements is optional; when it is unavailable, slow-query counts remain null.
     *
     * @return array{
     *     available: bool,
     *     reason: string|null,
     *     version: string|null,
     *     counters: array<string, int|null>,
     *     variables: array<string, string|null>,
     *     derived: array{cacheHitPercent: float|null, connectionsPercent: float|null, lockWaitPercent: float|null},
     *     queryCache: array{available: bool},
     *     slowQueries: array{count: int|null, longQueryTime: string|null, slowQueryLog: string|null}
     * }
     */
    private function getDatabaseServerStats(): array
    {
        try {
            $connection = $this->em->getConnection();
            if (!$connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
                return $this->emptyDatabaseServerStats('unsupported_platform');
            }

            $row = $connection->fetchAssociative(<<<'SQL'
SELECT
    COALESCE((SELECT blks_hit FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS blks_hit,
    COALESCE((SELECT blks_read FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS blks_read,
    COALESCE((SELECT tup_returned FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS tup_returned,
    COALESCE((SELECT tup_fetched FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS tup_fetched,
    COALESCE((SELECT tup_inserted FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS tup_inserted,
    COALESCE((SELECT tup_updated FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS tup_updated,
    COALESCE((SELECT tup_deleted FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS tup_deleted,
    COALESCE((SELECT xact_commit FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS xact_commit,
    COALESCE((SELECT xact_rollback FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS xact_rollback,
    COALESCE((SELECT deadlocks FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS deadlocks,
    COALESCE((SELECT temp_files FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS temp_files,
    COALESCE((SELECT temp_bytes FROM pg_stat_database WHERE datname = current_database()), 0)::bigint AS temp_bytes,
    (SELECT COUNT(*) FROM pg_stat_activity WHERE datname = current_database())::bigint AS numbackends,
    (SELECT COUNT(*) FROM pg_stat_activity WHERE datname = current_database() AND state = 'active')::bigint AS active_backends,
    (SELECT COUNT(*) FROM pg_stat_activity WHERE datname = current_database() AND wait_event_type = 'Lock')::bigint AS lock_waiters,
    EXTRACT(EPOCH FROM (clock_timestamp() - pg_postmaster_start_time()))::bigint AS uptime_seconds
SQL);
            if (false === $row) {
                return $this->emptyDatabaseServerStats('status_unavailable');
            }

            $settings = $connection->fetchAssociative(<<<'SQL'
SELECT
    current_setting('server_version') AS server_version,
    current_setting('max_connections') AS max_connections,
    current_setting('shared_buffers') AS shared_buffers,
    current_setting('work_mem') AS work_mem,
    current_setting('maintenance_work_mem') AS maintenance_work_mem,
    current_setting('effective_cache_size') AS effective_cache_size,
    current_setting('log_min_duration_statement') AS log_min_duration_statement,
    current_setting('track_io_timing') AS track_io_timing
SQL);
            if (false === $settings) {
                return $this->emptyDatabaseServerStats('settings_unavailable');
            }
        } catch (Throwable) {
            return $this->emptyDatabaseServerStats('status_unavailable');
        }

        $counters = [];
        foreach (self::DB_STATUS_KEYS as $key) {
            $counters[$key] = isset($row[$key]) && is_numeric($row[$key]) ? (int) $row[$key] : null;
        }

        $variables = [];
        foreach (self::DB_VARIABLE_KEYS as $key) {
            $variables[$key] = isset($settings[$key]) ? (string) $settings[$key] : null;
        }

        $blocksHit = $counters['blks_hit'];
        $blocksRead = $counters['blks_read'];
        $cacheHitPercent = null;
        if (null !== $blocksHit && null !== $blocksRead && ($blocksHit + $blocksRead) > 0) {
            $cacheHitPercent = round(100 * $blocksHit / ($blocksHit + $blocksRead), 2);
        }

        $connectionsPercent = null;
        $connections = $counters['numbackends'];
        $maxConnections = is_numeric($variables['max_connections']) ? (int) $variables['max_connections'] : null;
        if (null !== $connections && null !== $maxConnections && $maxConnections > 0) {
            $connectionsPercent = round(100 * $connections / $maxConnections, 2);
        }

        $lockWaitPercent = null;
        $lockWaiters = $counters['lock_waiters'];
        if (null !== $lockWaiters && null !== $connections && $connections > 0) {
            $lockWaitPercent = round(100 * $lockWaiters / $connections, 2);
        }

        $slowQueryCount = null;

        try {
            $slowQueryCount = (int) $connection->fetchOne('SELECT COUNT(*) FROM pg_stat_statements WHERE mean_exec_time >= 1000');
        } catch (Throwable) {
            // pg_stat_statements is optional and may not be preloaded by the PostgreSQL administrator.
        }

        $threshold = $variables['log_min_duration_statement'];
        $slowLogging = null === $threshold ? null : ((int) $threshold >= 0 ? 'on' : 'off');

        return [
            'available' => true,
            'reason' => null,
            'version' => $variables['server_version'],
            'counters' => $counters,
            'variables' => $variables,
            'derived' => [
                'cacheHitPercent' => $cacheHitPercent,
                'connectionsPercent' => $connectionsPercent,
                'lockWaitPercent' => $lockWaitPercent,
            ],
            'queryCache' => ['available' => false],
            'slowQueries' => [
                'count' => $slowQueryCount,
                'longQueryTime' => $threshold,
                'slowQueryLog' => $slowLogging,
            ],
        ];
    }

    /**
     * @return array{scope: string, hasGlobalPrivileges: bool, resolved: bool, unavailable: list<array{capability: string, reason: string}>}
     */
    private function getDatabasePrivilegeScope(): array
    {
        $unavailable = [
            [
                'capability' => 'Host load metrics',
                'reason' => 'PostgreSQL SQL views do not expose host CPU or disk load',
            ],
            [
                'capability' => 'Full activity details',
                'reason' => 'Requires pg_read_all_stats or pg_monitor membership',
            ],
            [
                'capability' => 'Slow query history',
                'reason' => 'Requires pg_stat_statements to be installed and preloaded',
            ],
        ];

        try {
            $connection = $this->em->getConnection();
            if (!$connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
                return [
                    'scope' => 'unknown',
                    'hasGlobalPrivileges' => false,
                    'resolved' => false,
                    'unavailable' => $unavailable,
                ];
            }

            $row = $connection->fetchAssociative(<<<'SQL'
SELECT
    r.rolsuper,
    r.rolcreatedb,
    r.rolcreaterole,
    pg_has_role(current_user, 'pg_read_all_stats', 'MEMBER') AS can_read_all_stats,
    pg_has_role(current_user, 'pg_monitor', 'MEMBER') AS can_monitor,
    has_database_privilege(current_user, current_database(), 'CREATE') AS can_create_in_database,
    EXISTS (SELECT 1 FROM pg_extension WHERE extname = 'pg_stat_statements') AS has_pg_stat_statements
FROM pg_roles AS r
WHERE r.rolname = current_user
SQL);
            if (false === $row) {
                throw new RuntimeException('Could not resolve PostgreSQL role privileges.');
            }

            if ($this->isPgBoolean($row['can_read_all_stats'] ?? false) || $this->isPgBoolean($row['can_monitor'] ?? false)) {
                unset($unavailable[1]);
            }
            if ($this->isPgBoolean($row['has_pg_stat_statements'] ?? false)) {
                unset($unavailable[2]);
            }

            $isSuperuser = $this->isPgBoolean($row['rolsuper'] ?? false);
            $canCreateDatabase = $this->isPgBoolean($row['rolcreatedb'] ?? false);

            return [
                'scope' => $isSuperuser ? 'cluster' : 'database',
                'hasGlobalPrivileges' => $isSuperuser || $canCreateDatabase,
                'resolved' => true,
                'unavailable' => array_values($unavailable),
            ];
        } catch (Throwable) {
            return [
                'scope' => 'unknown',
                'hasGlobalPrivileges' => false,
                'resolved' => false,
                'unavailable' => $unavailable,
            ];
        }
    }

    private function isPgBoolean(mixed $value): bool
    {
        return true === $value || 1 === $value || '1' === $value || 't' === $value || 'true' === $value;
    }

    /**
     * @return array{
     *     detected: string|null,
     *     software: string|null,
     *     scannedPaths: list<string>,
     *     status: array{
     *         available: bool,
     *         reason: string|null,
     *         path: string|null,
     *         engine: string|null,
     *         apache: array<string, mixed>|null,
     *         nginx: array<string, mixed>|null,
     *         frankenphp: array<string, mixed>|null
     *     }
     * }
     */
    private function getWebserverLoadStats(Request $request): array
    {
        $software = $this->readServerSoftware($request);
        $detected = $this->detectWebserverEngine($software);

        if (null === $detected) {
            return $this->emptyWebserverLoadStats(
                detected: null,
                software: $software,
                scannedPaths: [],
                reason: 'unsupported_server',
            );
        }

        $scannedPaths = match ($detected) {
            'apache' => self::WEBSERVER_APACHE_STATUS_PATHS,
            'frankenphp' => self::WEBSERVER_FRANKENPHP_STATUS_PATHS,
            default => self::WEBSERVER_NGINX_STATUS_PATHS,
        };

        // FrankenPHP's metrics live on Caddy's admin API port, not the site's own port.
        $ports = 'frankenphp' === $detected
            ? self::WEBSERVER_FRANKENPHP_ADMIN_PORTS
            : $this->webserverProbePorts($request);
        $hosts = ['127.0.0.1', '[::1]'];

        foreach ($scannedPaths as $path) {
            $body = $this->fetchLocalhostStatusBody($path, $hosts, $ports);
            if (null === $body) {
                continue;
            }

            if ('apache' === $detected) {
                $apache = $this->parseApacheStatusAuto($body);
                if (null === $apache) {
                    continue;
                }

                return [
                    'detected' => 'apache',
                    'software' => $software,
                    'scannedPaths' => $scannedPaths,
                    'status' => [
                        'available' => true,
                        'reason' => null,
                        'path' => $path,
                        'engine' => 'apache',
                        'apache' => $apache,
                        'nginx' => null,
                        'frankenphp' => null,
                    ],
                ];
            }

            if ('frankenphp' === $detected) {
                $frankenphp = $this->parseFrankenphpMetrics($body);
                if (null === $frankenphp) {
                    continue;
                }

                return [
                    'detected' => 'frankenphp',
                    'software' => $software,
                    'scannedPaths' => $scannedPaths,
                    'status' => [
                        'available' => true,
                        'reason' => null,
                        'path' => $path,
                        'engine' => 'frankenphp',
                        'apache' => null,
                        'nginx' => null,
                        'frankenphp' => $frankenphp,
                    ],
                ];
            }

            $nginx = $this->parseNginxStubStatus($body);
            if (null === $nginx) {
                continue;
            }

            return [
                'detected' => 'nginx',
                'software' => $software,
                'scannedPaths' => $scannedPaths,
                'status' => [
                    'available' => true,
                    'reason' => null,
                    'path' => $path,
                    'engine' => 'nginx',
                    'apache' => null,
                    'nginx' => $nginx,
                    'frankenphp' => null,
                ],
            ];
        }

        return $this->emptyWebserverLoadStats(
            detected: $detected,
            software: $software,
            scannedPaths: $scannedPaths,
            reason: 'status_unavailable',
        );
    }

    /**
     * @param list<string> $scannedPaths
     *
     * @return array{
     *     detected: string|null,
     *     software: string|null,
     *     scannedPaths: list<string>,
     *     status: array{
     *         available: bool,
     *         reason: string|null,
     *         path: string|null,
     *         engine: string|null,
     *         apache: null,
     *         nginx: null,
     *         frankenphp: null
     *     }
     * }
     */
    private function emptyWebserverLoadStats(
        ?string $detected,
        ?string $software,
        array $scannedPaths,
        string $reason,
    ): array {
        return [
            'detected' => $detected,
            'software' => $software,
            'scannedPaths' => $scannedPaths,
            'status' => [
                'available' => false,
                'reason' => $reason,
                'path' => null,
                'engine' => $detected,
                'apache' => null,
                'nginx' => null,
                'frankenphp' => null,
            ],
        ];
    }

    private function readServerSoftware(Request $request): ?string
    {
        $raw = trim((string) $request->server->get('SERVER_SOFTWARE', ''));

        return '' !== $raw ? $raw : null;
    }

    /**
     * @return 'apache'|'nginx'|'frankenphp'|null
     */
    private function detectWebserverEngine(?string $software): ?string
    {
        // frankenphp_log() only exists inside the FrankenPHP SAPI, so this is a
        // reliable capability check regardless of what SERVER_SOFTWARE reports.
        if (\function_exists('frankenphp_log')) {
            return 'frankenphp';
        }

        if (null === $software || '' === $software) {
            return null;
        }

        $lower = strtolower($software);
        if (str_contains($lower, 'frankenphp')) {
            return 'frankenphp';
        }
        if (str_contains($lower, 'apache') || str_contains($lower, 'httpd')) {
            return 'apache';
        }
        if (str_contains($lower, 'nginx')) {
            return 'nginx';
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private function webserverProbePorts(Request $request): array
    {
        $ports = [];
        $requestPort = (int) $request->server->get('SERVER_PORT', 0);
        if ($requestPort > 0 && $requestPort < 65536) {
            $ports[] = $requestPort;
        }
        // Prefer plain HTTP status listeners (typical localhost allowlists).
        foreach ([80, 8080] as $fallback) {
            if (!\in_array($fallback, $ports, true)) {
                $ports[] = $fallback;
            }
        }

        return $ports;
    }

    /**
     * Fetch a status body from hardcoded localhost hosts/ports only (no user URL).
     *
     * @param list<string> $hosts
     * @param list<int>    $ports
     */
    private function fetchLocalhostStatusBody(string $path, array $hosts, array $ports): ?string
    {
        if (!str_starts_with($path, '/')) {
            return null;
        }

        $client = HttpClient::create([
            'timeout' => 1.5,
            'max_redirects' => 0,
            'headers' => [
                'User-Agent' => 'LiveLMS-SystemStatus/1.0',
                'Accept' => 'text/plain,text/*;q=0.9,*/*;q=0.1',
            ],
        ]);

        foreach ($hosts as $host) {
            if ('127.0.0.1' !== $host && '[::1]' !== $host) {
                continue;
            }

            foreach ($ports as $port) {
                if ($port <= 0 || $port > 65535) {
                    continue;
                }

                $url = \sprintf('http://%s:%d%s', $host, $port, $path);

                try {
                    $response = $client->request('GET', $url);
                    if (200 !== $response->getStatusCode()) {
                        continue;
                    }

                    $body = $response->getContent(false);
                    if (\is_string($body) && '' !== trim($body)) {
                        return $body;
                    }
                } catch (Throwable) {
                    continue;
                }
            }
        }

        return null;
    }

    /**
     * Parse Apache mod_status machine-readable output (?auto).
     *
     * @return array{
     *     serverVersion: string|null,
     *     serverMpm: string|null,
     *     uptimeSeconds: int|null,
     *     totalAccesses: int|null,
     *     totalKBytes: int|null,
     *     reqPerSec: float|null,
     *     bytesPerSec: float|null,
     *     bytesPerReq: float|null,
     *     busyWorkers: int|null,
     *     idleWorkers: int|null,
     *     gracefulWorkers: int|null,
     *     cpuLoad: float|null,
     *     load1: float|null,
     *     load5: float|null,
     *     load15: float|null,
     *     workersBusyPercent: float|null,
     *     scoreboard: array{
     *         waiting: int,
     *         starting: int,
     *         reading: int,
     *         sending: int,
     *         keepalive: int,
     *         dns: int,
     *         closing: int,
     *         logging: int,
     *         graceful: int,
     *         idleCleanup: int,
     *         open: int,
     *         other: int,
     *         totalSlots: int
     *     }|null
     * }|null
     */
    private function parseApacheStatusAuto(string $body): ?array
    {
        // Reject HTML error pages and unrelated content.
        if (!preg_match('/^\s*(?:ServerVersion|BusyWorkers|Scoreboard|Total Accesses)\s*:/mi', $body)) {
            return null;
        }

        $fields = [];
        foreach (preg_split("/\r\n|\n|\r/", $body) ?: [] as $line) {
            $line = trim($line);
            if ('' === $line || !str_contains($line, ':')) {
                continue;
            }
            [$key, $value] = explode(':', $line, 2);
            $fields[trim($key)] = trim($value);
        }

        if ([] === $fields) {
            return null;
        }

        $int = static function (array $fields, string $key): ?int {
            if (!isset($fields[$key]) || !is_numeric($fields[$key])) {
                return null;
            }

            return (int) $fields[$key];
        };
        $float = static function (array $fields, string $key): ?float {
            if (!isset($fields[$key]) || !is_numeric($fields[$key])) {
                return null;
            }

            return (float) $fields[$key];
        };

        $busy = $int($fields, 'BusyWorkers');
        $idle = $int($fields, 'IdleWorkers');
        $workersBusyPercent = null;
        if (null !== $busy && null !== $idle) {
            $workerTotal = $busy + $idle;
            if ($workerTotal > 0) {
                $workersBusyPercent = round(100 * $busy / $workerTotal, 2);
            }
        }

        $scoreboard = null;
        if (isset($fields['Scoreboard']) && '' !== $fields['Scoreboard']) {
            $scoreboard = $this->summarizeApacheScoreboard($fields['Scoreboard']);
        }

        // Require at least one load-related signal so random text cannot pass.
        if (null === $busy && null === $int($fields, 'Total Accesses') && null === $scoreboard) {
            return null;
        }

        return [
            'serverVersion' => $fields['ServerVersion'] ?? null,
            'serverMpm' => $fields['ServerMPM'] ?? null,
            'uptimeSeconds' => $int($fields, 'ServerUptimeSeconds') ?? $int($fields, 'Uptime'),
            'totalAccesses' => $int($fields, 'Total Accesses'),
            'totalKBytes' => $int($fields, 'Total kBytes'),
            'reqPerSec' => $float($fields, 'ReqPerSec'),
            'bytesPerSec' => $float($fields, 'BytesPerSec'),
            'bytesPerReq' => $float($fields, 'BytesPerReq'),
            'busyWorkers' => $busy,
            'idleWorkers' => $idle,
            'gracefulWorkers' => $int($fields, 'GracefulWorkers'),
            'cpuLoad' => $float($fields, 'CPULoad'),
            'load1' => $float($fields, 'Load1'),
            'load5' => $float($fields, 'Load5'),
            'load15' => $float($fields, 'Load15'),
            'workersBusyPercent' => $workersBusyPercent,
            'scoreboard' => $scoreboard,
        ];
    }

    /**
     * @return array{
     *     waiting: int,
     *     starting: int,
     *     reading: int,
     *     sending: int,
     *     keepalive: int,
     *     dns: int,
     *     closing: int,
     *     logging: int,
     *     graceful: int,
     *     idleCleanup: int,
     *     open: int,
     *     other: int,
     *     totalSlots: int
     * }
     */
    private function summarizeApacheScoreboard(string $scoreboard): array
    {
        $counts = [
            'waiting' => 0,
            'starting' => 0,
            'reading' => 0,
            'sending' => 0,
            'keepalive' => 0,
            'dns' => 0,
            'closing' => 0,
            'logging' => 0,
            'graceful' => 0,
            'idleCleanup' => 0,
            'open' => 0,
            'other' => 0,
            'totalSlots' => 0,
        ];

        $map = [
            '_' => 'waiting',
            'S' => 'starting',
            'R' => 'reading',
            'W' => 'sending',
            'K' => 'keepalive',
            'D' => 'dns',
            'C' => 'closing',
            'L' => 'logging',
            'G' => 'graceful',
            'I' => 'idleCleanup',
            '.' => 'open',
        ];

        $length = \strlen($scoreboard);
        $counts['totalSlots'] = $length;
        for ($i = 0; $i < $length; ++$i) {
            $ch = $scoreboard[$i];
            if (isset($map[$ch])) {
                ++$counts[$map[$ch]];
            } else {
                ++$counts['other'];
            }
        }

        return $counts;
    }

    /**
     * Parse Nginx stub_status plain-text body.
     *
     * @return array{
     *     activeConnections: int|null,
     *     accepts: int|null,
     *     handled: int|null,
     *     requests: int|null,
     *     reading: int|null,
     *     writing: int|null,
     *     waiting: int|null
     * }|null
     */
    private function parseNginxStubStatus(string $body): ?array
    {
        if (!preg_match('/Active connections:\s*(\d+)/i', $body, $activeMatch)) {
            return null;
        }

        $accepts = null;
        $handled = null;
        $requests = null;
        if (preg_match('/server\s+accepts\s+handled\s+requests\s+(\d+)\s+(\d+)\s+(\d+)/is', $body, $counters)) {
            $accepts = (int) $counters[1];
            $handled = (int) $counters[2];
            $requests = (int) $counters[3];
        }

        $reading = null;
        $writing = null;
        $waiting = null;
        if (preg_match('/Reading:\s*(\d+)\s+Writing:\s*(\d+)\s+Waiting:\s*(\d+)/i', $body, $states)) {
            $reading = (int) $states[1];
            $writing = (int) $states[2];
            $waiting = (int) $states[3];
        }

        return [
            'activeConnections' => (int) $activeMatch[1],
            'accepts' => $accepts,
            'handled' => $handled,
            'requests' => $requests,
            'reading' => $reading,
            'writing' => $writing,
            'waiting' => $waiting,
        ];
    }

    /**
     * Parse FrankenPHP's Prometheus-format metrics body (Caddy admin API /metrics).
     *
     * @return array{
     *     totalThreads: int|null,
     *     busyThreads: int|null,
     *     queueDepth: int|null,
     *     busyThreadsPercent: float|null,
     *     workers: list<array{
     *         name: string,
     *         totalWorkers: int|null,
     *         busyWorkers: int|null,
     *         avgRequestTimeSeconds: float|null
     *     }>
     * }|null
     */
    private function parseFrankenphpMetrics(string $body): ?array
    {
        // Reject non-Prometheus/unrelated content (e.g. an HTML error page).
        if (!preg_match('/^frankenphp_\w+/m', $body)) {
            return null;
        }

        $samples = $this->parsePrometheusTextMetrics($body);
        if ([] === $samples) {
            return null;
        }

        $scalar = static function (array $samples, string $name): ?float {
            foreach ($samples as $sample) {
                if ($sample['name'] === $name) {
                    return $sample['value'];
                }
            }

            return null;
        };

        $totalThreads = $scalar($samples, 'frankenphp_total_threads');
        $busyThreads = $scalar($samples, 'frankenphp_busy_threads');
        $queueDepth = $scalar($samples, 'frankenphp_queue_depth');

        $busyThreadsPercent = null;
        if (null !== $totalThreads && null !== $busyThreads && $totalThreads > 0) {
            $busyThreadsPercent = round(100 * $busyThreads / $totalThreads, 2);
        }

        // Per-worker breakdown, keyed by the "worker" label. frankenphp_worker_request_time
        // may be exposed either as a plain gauge (seconds) or, if it's ever turned into a
        // Summary/Histogram upstream, as separate _sum/_count series — track both shapes
        // without conflating their units.
        $workers = [];
        $requestTimeSum = [];
        $requestTimeCount = [];
        foreach ($samples as $sample) {
            if (!str_starts_with($sample['name'], 'frankenphp_total_workers')
                && !str_starts_with($sample['name'], 'frankenphp_busy_workers')
                && !str_starts_with($sample['name'], 'frankenphp_worker_request_time')
            ) {
                continue;
            }

            $worker = $sample['labels']['worker'] ?? null;
            if (null === $worker || '' === $worker) {
                continue;
            }

            $workers[$worker] ??= [
                'name' => $worker,
                'totalWorkers' => null,
                'busyWorkers' => null,
                'avgRequestTimeSeconds' => null,
            ];

            if (str_starts_with($sample['name'], 'frankenphp_total_workers')) {
                $workers[$worker]['totalWorkers'] = (int) $sample['value'];
            } elseif (str_starts_with($sample['name'], 'frankenphp_busy_workers')) {
                $workers[$worker]['busyWorkers'] = (int) $sample['value'];
            } elseif ('frankenphp_worker_request_time_sum' === $sample['name']) {
                $requestTimeSum[$worker] = $sample['value'];
            } elseif ('frankenphp_worker_request_time_count' === $sample['name']) {
                $requestTimeCount[$worker] = $sample['value'];
            } elseif ('frankenphp_worker_request_time' === $sample['name']) {
                // Plain gauge shape: use as-is, no averaging needed.
                $workers[$worker]['avgRequestTimeSeconds'] = $sample['value'];
            }
        }

        foreach ($requestTimeSum as $worker => $sum) {
            $count = $requestTimeCount[$worker] ?? null;
            if (null !== $count && $count > 0) {
                $workers[$worker]['avgRequestTimeSeconds'] = round($sum / $count, 4);
            }
        }

        if (null === $totalThreads && null === $busyThreads && [] === $workers) {
            return null;
        }

        return [
            'totalThreads' => null !== $totalThreads ? (int) $totalThreads : null,
            'busyThreads' => null !== $busyThreads ? (int) $busyThreads : null,
            'queueDepth' => null !== $queueDepth ? (int) $queueDepth : null,
            'busyThreadsPercent' => $busyThreadsPercent,
            'workers' => array_values($workers),
        ];
    }

    /**
     * Minimal Prometheus text-exposition-format parser (comment/HELP/TYPE lines ignored).
     *
     * @return list<array{name: string, labels: array<string, string>, value: float}>
     */
    private function parsePrometheusTextMetrics(string $body): array
    {
        $samples = [];

        foreach (preg_split("/\r\n|\n|\r/", $body) ?: [] as $line) {
            $line = trim($line);
            if ('' === $line || str_starts_with($line, '#')) {
                continue;
            }

            if (!preg_match(
                '/^([a-zA-Z_:][a-zA-Z0-9_:]*)(\{(?P<labels>[^}]*)\})?\s+(?P<value>[+\-0-9.eE]+|NaN|\+Inf|-Inf)\s*$/',
                $line,
                $matches
            )) {
                continue;
            }

            $value = match ($matches['value']) {
                'NaN' => NAN,
                '+Inf' => INF,
                '-Inf' => -INF,
                default => (float) $matches['value'],
            };

            $labels = [];
            if (!empty($matches['labels'])) {
                preg_match_all('/([a-zA-Z_][a-zA-Z0-9_]*)="((?:[^"\\\]|\\\.)*)"/', $matches['labels'], $labelMatches, PREG_SET_ORDER);
                foreach ($labelMatches as $labelMatch) {
                    $labels[$labelMatch[1]] = stripcslashes($labelMatch[2]);
                }
            }

            $samples[] = [
                'name' => $matches[1],
                'labels' => $labels,
                'value' => $value,
            ];
        }

        return $samples;
    }

    /**
     * Aggregate OPcache stats only (opcache_get_status(false) — never dumps scripts).
     *
     * @return array{
     *     available: bool,
     *     enabled: bool,
     *     full: bool|null,
     *     memoryUsedBytes: int|null,
     *     memoryFreeBytes: int|null,
     *     memoryWastedBytes: int|null,
     *     memoryUsedPercent: float|null,
     *     cachedScripts: int|null,
     *     cachedKeys: int|null,
     *     maxCachedKeys: int|null,
     *     hits: int|null,
     *     misses: int|null,
     *     hitRatePercent: float|null,
     *     oomRestarts: int|null,
     *     hashRestarts: int|null,
     *     manualRestarts: int|null,
     *     internedStringsUsedBytes: int|null,
     *     internedStringsFreeBytes: int|null,
     *     internedStringsNumber: int|null,
     *     internedStringsBufferSize: int|null
     * }
     */
    private function getOpcacheStats(): array
    {
        $empty = [
            'available' => false,
            'enabled' => false,
            'full' => null,
            'memoryUsedBytes' => null,
            'memoryFreeBytes' => null,
            'memoryWastedBytes' => null,
            'memoryUsedPercent' => null,
            'cachedScripts' => null,
            'cachedKeys' => null,
            'maxCachedKeys' => null,
            'hits' => null,
            'misses' => null,
            'hitRatePercent' => null,
            'oomRestarts' => null,
            'hashRestarts' => null,
            'manualRestarts' => null,
            'internedStringsUsedBytes' => null,
            'internedStringsFreeBytes' => null,
            'internedStringsNumber' => null,
            'internedStringsBufferSize' => null,
        ];

        $extensionLoaded = \extension_loaded('Zend OPcache') || \extension_loaded('opcache');
        $functionExists = \function_exists('opcache_get_status');
        if (!$extensionLoaded || !$functionExists) {
            return $empty;
        }

        // false = do NOT return the per-script list (large + info-leaky).
        $status = @\opcache_get_status(false);
        if (false === $status || !\is_array($status)) {
            $iniEnabled = (bool) (int) \ini_get('opcache.enable');

            return array_merge($empty, [
                'available' => true,
                'enabled' => $iniEnabled,
            ]);
        }

        $enabled = !empty($status['opcache_enabled']);
        $memory = \is_array($status['memory_usage'] ?? null) ? $status['memory_usage'] : [];
        $stats = \is_array($status['opcache_statistics'] ?? null) ? $status['opcache_statistics'] : [];
        $interned = \is_array($status['interned_strings_usage'] ?? null) ? $status['interned_strings_usage'] : [];

        $used = isset($memory['used_memory']) ? (int) $memory['used_memory'] : null;
        $free = isset($memory['free_memory']) ? (int) $memory['free_memory'] : null;
        $wasted = isset($memory['wasted_memory']) ? (int) $memory['wasted_memory'] : null;
        $total = null;
        $usedPercent = null;
        if (null !== $used && null !== $free && null !== $wasted) {
            $total = $used + $free + $wasted;
            if ($total > 0) {
                $usedPercent = round(100 * ($used + $wasted) / $total, 2);
            }
        }

        $hits = isset($stats['hits']) ? (int) $stats['hits'] : null;
        $misses = isset($stats['misses']) ? (int) $stats['misses'] : null;
        $hitRate = null;
        if (null !== $hits && null !== $misses) {
            $denom = $hits + $misses;
            $hitRate = $denom > 0 ? round(100 * $hits / $denom, 2) : 100.0;
        } elseif (isset($stats['opcache_hit_rate'])) {
            $hitRate = round((float) $stats['opcache_hit_rate'], 2);
        }

        return [
            'available' => true,
            'enabled' => $enabled,
            'full' => isset($status['cache_full']) ? (bool) $status['cache_full'] : null,
            'memoryUsedBytes' => $used,
            'memoryFreeBytes' => $free,
            'memoryWastedBytes' => $wasted,
            'memoryUsedPercent' => $usedPercent,
            'cachedScripts' => isset($stats['num_cached_scripts']) ? (int) $stats['num_cached_scripts'] : null,
            'cachedKeys' => isset($stats['num_cached_keys']) ? (int) $stats['num_cached_keys'] : null,
            'maxCachedKeys' => isset($stats['max_cached_keys']) ? (int) $stats['max_cached_keys'] : null,
            'hits' => $hits,
            'misses' => $misses,
            'hitRatePercent' => $hitRate,
            'oomRestarts' => isset($stats['oom_restarts']) ? (int) $stats['oom_restarts'] : null,
            'hashRestarts' => isset($stats['hash_restarts']) ? (int) $stats['hash_restarts'] : null,
            'manualRestarts' => isset($stats['manual_restarts']) ? (int) $stats['manual_restarts'] : null,
            'internedStringsUsedBytes' => isset($interned['used_memory']) ? (int) $interned['used_memory'] : null,
            'internedStringsFreeBytes' => isset($interned['free_memory']) ? (int) $interned['free_memory'] : null,
            'internedStringsNumber' => isset($interned['number_of_strings']) ? (int) $interned['number_of_strings'] : null,
            'internedStringsBufferSize' => isset($interned['buffer_size']) ? (int) $interned['buffer_size'] : null,
        ];
    }

    /**
     * Aggregate APCu stats only (limited mode — never dumps cache keys/values).
     *
     * @return array{
     *     available: bool,
     *     enabled: bool,
     *     memorySizeBytes: int|null,
     *     memoryAvailableBytes: int|null,
     *     memoryUsedBytes: int|null,
     *     memoryUsedPercent: float|null,
     *     numSlots: int|null,
     *     numHits: int|null,
     *     numMisses: int|null,
     *     hitRatePercent: float|null,
     *     numInserts: int|null,
     *     numEntries: int|null,
     *     numExpunges: int|null,
     *     startTime: string|null
     * }
     */
    private function getApcuStats(): array
    {
        $empty = [
            'available' => false,
            'enabled' => false,
            'memorySizeBytes' => null,
            'memoryAvailableBytes' => null,
            'memoryUsedBytes' => null,
            'memoryUsedPercent' => null,
            'numSlots' => null,
            'numHits' => null,
            'numMisses' => null,
            'hitRatePercent' => null,
            'numInserts' => null,
            'numEntries' => null,
            'numExpunges' => null,
            'startTime' => null,
        ];

        if (!\extension_loaded('apcu') || !\function_exists('apcu_cache_info')) {
            return $empty;
        }

        $enabled = \function_exists('apcu_enabled') ? (bool) apcu_enabled() : (bool) (int) \ini_get('apc.enabled');
        if (!$enabled) {
            return array_merge($empty, [
                'available' => true,
                'enabled' => false,
            ]);
        }

        // limited=true: no entry dump (keys/values would be an attack surface).
        $info = @apcu_cache_info(true);
        if (false === $info || !\is_array($info)) {
            return array_merge($empty, [
                'available' => true,
                'enabled' => true,
            ]);
        }

        $sma = null;
        if (\function_exists('apcu_sma_info')) {
            $smaRaw = @apcu_sma_info(true);
            if (false !== $smaRaw && \is_array($smaRaw)) {
                $sma = $smaRaw;
            }
        }

        $memSize = isset($sma['seg_size'], $sma['num_seg'])
            ? (int) $sma['seg_size'] * (int) $sma['num_seg']
            : (isset($sma['seg_size']) ? (int) $sma['seg_size'] : null);
        $memAvail = isset($sma['avail_mem']) ? (int) $sma['avail_mem'] : null;
        $memUsed = null;
        $memUsedPercent = null;
        if (null !== $memSize && null !== $memAvail) {
            $memUsed = max(0, $memSize - $memAvail);
            if ($memSize > 0) {
                $memUsedPercent = round(100 * $memUsed / $memSize, 2);
            }
        }

        $hits = isset($info['num_hits']) ? (int) $info['num_hits'] : null;
        $misses = isset($info['num_misses']) ? (int) $info['num_misses'] : null;
        $hitRate = null;
        if (null !== $hits && null !== $misses) {
            $denom = $hits + $misses;
            $hitRate = $denom > 0 ? round(100 * $hits / $denom, 2) : 100.0;
        }

        $startTime = null;
        if (isset($info['start_time']) && is_numeric($info['start_time'])) {
            $startTime = (new DateTimeImmutable('@'.(int) $info['start_time']))
                ->setTimezone(new DateTimeZone(date_default_timezone_get()))
                ->format(DATE_ATOM)
            ;
        }

        return [
            'available' => true,
            'enabled' => true,
            'memorySizeBytes' => $memSize,
            'memoryAvailableBytes' => $memAvail,
            'memoryUsedBytes' => $memUsed,
            'memoryUsedPercent' => $memUsedPercent,
            'numSlots' => isset($info['num_slots']) ? (int) $info['num_slots'] : null,
            'numHits' => $hits,
            'numMisses' => $misses,
            'hitRatePercent' => $hitRate,
            'numInserts' => isset($info['num_inserts']) ? (int) $info['num_inserts'] : null,
            'numEntries' => isset($info['num_entries']) ? (int) $info['num_entries'] : null,
            'numExpunges' => isset($info['expunges']) ? (int) $info['expunges'] : null,
            'startTime' => $startTime,
        ];
    }

    /**
     * @return list<array{status: string, section: string, title: string, url: string|null, current: string, expected: string, comment: string}>
     */
    private function getGenericRows(string $section): array
    {
        $diagnoser = (new Diagnoser())->withStructuredOutput();
        $method = 'get_'.$section.'_data';

        /** @var list<array{status: string, section: string, title: string, url: string|null, current: string, expected: string, comment: string}> $rows */
        return $diagnoser->{$method}();
    }

    /**
     * @return list<array{path: string, constant: string}>
     */
    private function getPathsRows(): array
    {
        $data = (new Diagnoser())->get_paths_data();
        $rows = [];

        foreach (($data['data'] ?? []) as $constant => $path) {
            $rows[] = [
                'path' => (string) $path,
                'constant' => (string) $constant,
            ];
        }

        return $rows;
    }

    /**
     * Courses space via DQL (no raw SQL), matching legacy semantics:
     * - cap 1000 courses ordered by lastVisit DESC, code ASC
     * - used size from ResourceFile, de-duplicated per (course, file)
     * - used MB ceil, min 1 when any bytes present
     * - quota: course.diskQuota (MB) if > 0 else platform default.
     *
     * @return list<array{id: int, code: string, usedMb: int, quotaMb: int, lastVisit: string|null}>
     */
    private function getCoursesSpaceRows(): array
    {
        $courses = $this->em->createQueryBuilder()
            ->select('c.id', 'c.code', 'c.diskQuota', 'c.lastVisit')
            ->from(Course::class, 'c')
            ->orderBy('c.lastVisit', 'DESC')
            ->addOrderBy('c.code', 'ASC')
            ->setMaxResults(1000)
            ->getQuery()
            ->getArrayResult()
        ;

        $usageRows = $this->em->createQueryBuilder()
            ->select('IDENTITY(rl.course) AS courseId', 'rf.id AS fileId', 'rf.size AS size')
            ->from(ResourceLink::class, 'rl')
            ->innerJoin('rl.resourceNode', 'rn')
            ->innerJoin(ResourceFile::class, 'rf', Join::ON, 'rf.resourceNode = rn')
            ->where('rl.course IS NOT NULL')
            ->groupBy('rl.course')
            ->addGroupBy('rf.id')
            ->addGroupBy('rf.size')
            ->getQuery()
            ->getArrayResult()
        ;

        $usedBytesByCourse = [];
        foreach ($usageRows as $usageRow) {
            $courseId = (int) $usageRow['courseId'];
            $usedBytesByCourse[$courseId] = ($usedBytesByCourse[$courseId] ?? 0) + (int) ($usageRow['size'] ?? 0);
        }

        $defaultQuotaMb = $this->resolveDefaultCourseQuotaMb();
        $rows = [];

        foreach ($courses as $course) {
            $id = (int) $course['id'];
            $bytes = $usedBytesByCourse[$id] ?? 0;
            $usedMb = $bytes > 0 ? max(1, (int) ceil($bytes / (1024 * 1024))) : 0;

            $diskQuota = (int) ($course['diskQuota'] ?? 0);
            $quotaMb = $diskQuota > 0 ? $diskQuota : $defaultQuotaMb;

            $lastVisit = $course['lastVisit'] ?? null;
            if ($lastVisit instanceof DateTimeInterface) {
                $lastVisitIso = $lastVisit->format(DATE_ATOM);
            } elseif (null !== $lastVisit && '' !== $lastVisit) {
                $lastVisitIso = (string) $lastVisit;
            } else {
                $lastVisitIso = null;
            }

            $rows[] = [
                'id' => $id,
                'code' => (string) $course['code'],
                'usedMb' => $usedMb,
                'quotaMb' => $quotaMb,
                'lastVisit' => $lastVisitIso,
            ];
        }

        return $rows;
    }

    /**
     * Platform default course quota in MB from SettingsManager.
     */
    private function resolveDefaultCourseQuotaMb(): int
    {
        $candidates = [
            'course.course_quota',
            'document.default_document_quotum',
            'document.default_document_quota',
            'document.default_course_quota',
        ];

        foreach ($candidates as $key) {
            try {
                $raw = (string) $this->settingsManager->getSetting($key);
            } catch (Throwable) {
                continue;
            }

            if ('' === $raw || '0' === $raw) {
                continue;
            }

            $mb = $this->parseQuotaRawToMb($raw);
            if ($mb > 0) {
                return $mb;
            }
        }

        return 0;
    }

    private function parseQuotaRawToMb(string $raw): int
    {
        $s = strtolower(trim($raw));

        if (preg_match('/^\d+$/', $s)) {
            $num = (int) $s;

            // Large integers look like bytes.
            return ($num >= 1048576) ? (int) ceil($num / 1048576) : $num;
        }

        if (preg_match('/^\s*(\d+)\s*([mg])(?:b)?\s*$/i', $s, $m)) {
            $num = (int) $m[1];
            $unit = strtolower($m[2]);

            return 'g' === $unit ? $num * 1024 : $num;
        }

        if (preg_match('/(\d+)/', $s, $m)) {
            $num = (int) $m[1];

            return ($num >= 1048576) ? (int) ceil($num / 1048576) : $num;
        }

        return 0;
    }
}
