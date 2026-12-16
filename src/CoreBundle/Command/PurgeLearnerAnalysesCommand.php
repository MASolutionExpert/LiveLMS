<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Command;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Repository\StudentSuccessLearnerAnalysisRepository as History;
use LiveLMS\CoreBundle\Service\StudentSuccess\LearnerQuotaWindow;
use LiveLMS\CoreBundle\Service\StudentSuccess\LearnerSelfServiceSettings;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'livelms:student-success:purge-learner-analyses', description: 'Preview or purge expired learner analysis content and quota records.')]
final class PurgeLearnerAnalysesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Connection $db,
        private readonly SettingsManager $platformSettings,
        private readonly LearnerSelfServiceSettings $settings,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report matching rows without changing them.');
        $this->addOption('execute', null, InputOption::VALUE_NONE, 'Explicitly permit permanent deletion.');
        $this->addOption('access-url', null, InputOption::VALUE_REQUIRED, 'Limit cleanup to this portal ID.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $execute = $input->getOption('execute') && !$input->getOption('dry-run');
        $id = $input->getOption('access-url');
        if (null !== $id && (!ctype_digit((string) $id) || (int) $id <= 0)) {
            return Command::INVALID;
        }
        $urls = $this->em->getRepository(AccessUrl::class)->findBy(null === $id ? [] : ['id' => (int) $id]);
        if ([] === $urls) {
            $output->writeln('No matching portal.');

            return Command::INVALID;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $originalUrl = $this->platformSettings->getUrl();

        try {
            foreach ($urls as $url) {
                $this->platformSettings->setUrl($url);
                $s = $this->settings->resolve();
                $portalId = (int) $url->getId();
                // Keep completed/deleted quota counters until every supported quota window and cooldown has expired.
                // Also preserve the current monthly provider budget. Never purge in-flight reservations automatically.
                $monthStart = LearnerQuotaWindow::bounds($now, $s['zone'], 'month')['start'];
                $cooldownStart = $now->modify('-'.$s['cooldown'].' minutes');
                $weekStart = LearnerQuotaWindow::bounds($now, $s['zone'], 'week')['start'];
                $quotaCutoff = History::date(min($monthStart, $weekStart, $cooldownStart));
                $params = ['url' => $portalId, 'quotaCutoff' => $quotaCutoff];
                $expiredContent = 0;
                if ($s['retention'] > 0) {
                    $contentCutoff = History::date($now->modify('-'.$s['retention'].' days'));
                    $contentParams = ['url' => $portalId, 'cutoff' => $contentCutoff];
                    $expiredContent = (int) $this->db->fetchOne('SELECT COUNT(*) FROM '.History::TABLE." WHERE access_url_id = :url AND status = 'completed' AND completed_at < :cutoff", $contentParams);
                    if ($execute) {
                        $this->db->executeStatement('UPDATE '.History::TABLE." SET status = 'deleted_by_user', result = NULL, payload_stats = NULL, payload_sha256 = NULL, deleted_at = timezone('UTC', CURRENT_TIMESTAMP) WHERE access_url_id = :url AND status = 'completed' AND completed_at < :cutoff", $contentParams);
                    }
                }
                $where = "access_url_id = :url AND status = 'deleted_by_user' AND completed_at < :quotaCutoff AND created_at < :quotaCutoff";
                $count = (int) $this->db->fetchOne('SELECT COUNT(*) FROM '.History::TABLE.' WHERE '.$where, $params);
                if ($execute) {
                    $this->db->executeStatement('DELETE FROM '.History::TABLE.' WHERE '.$where, $params);
                }
                $expiredAudit = 0;
                if ($s['retention'] > 0) {
                    $auditCutoff = History::date(min($monthStart, $now->modify('-'.$s['retention'].' days')));
                    $auditParams = ['url' => $portalId, 'cutoff' => $auditCutoff];
                    $auditWhere = "access_url_id = :url AND status IN ('failed', 'rejected') AND created_at < :cutoff";
                    $expiredAudit = (int) $this->db->fetchOne('SELECT COUNT(*) FROM '.History::TABLE.' WHERE '.$auditWhere, $auditParams);
                    if ($execute) {
                        $this->db->executeStatement('DELETE FROM '.History::TABLE.' WHERE '.$auditWhere, $auditParams);
                    }
                }
                $output->writeln(\sprintf('Portal %d: %s; expired content=%d, deleted quota rows=%d, expired failure/rejection logs=%d.', $portalId, $execute ? 'executed' : 'preview', $expiredContent, $count, $expiredAudit));
            }
        } finally {
            if ($originalUrl instanceof AccessUrl) {
                $this->platformSettings->setUrl($originalUrl);
            }
        }

        return Command::SUCCESS;
    }
}
