<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Migrations\Schema\V320;

use Doctrine\DBAL\Schema\Schema;
use LiveLMS\CoreBundle\Migrations\AbstractMigrationLiveLMS;

final class Version20261218000000 extends AbstractMigrationLiveLMS
{
    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('learner_access_record')) {
            $this->addSql('CREATE TABLE learner_access_record (reference VARCHAR(160) PRIMARY KEY, payload TEXT NOT NULL, expiry INT DEFAULT NULL)');
            $this->addSql('CREATE INDEX idx_learner_access_record_learner_expiry_idx ON learner_access_record (expiry)');
        }
    }
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Preserve learner approvals and audit history.');
    }
}
