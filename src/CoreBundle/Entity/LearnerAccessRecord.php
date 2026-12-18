<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'learner_access_record')]
#[ORM\Index(name: 'learner_expiry_idx', columns: ['expiry'])]
class LearnerAccessRecord
{
    #[ORM\Id]
    #[ORM\Column(length: 160)]
    private string $reference;
    #[ORM\Column(type: 'text')]
    private string $payload;
    #[ORM\Column(nullable: true)]
    private ?int $expiry = null;
}
