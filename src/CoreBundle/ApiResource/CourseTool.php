<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\ApiResource;

use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Tool\AbstractTool;
use Symfony\Component\Serializer\Attribute\Groups;

class CourseTool extends AbstractResource
{
    #[Groups(['ctool:read'])]
    public ?int $iid = null;

    #[Groups(['ctool:read'])]
    public string $title;

    #[Groups(['ctool:read'])]
    public ?string $customTitle = null;

    #[Groups(['ctool:read'])]
    public ?string $customIconUrl = null;

    #[Groups(['ctool:read'])]
    public ?bool $visibility = null;

    #[Groups(['ctool:read'])]
    public bool $allowChangeVisibility = true;

    #[Groups(['ctool:read'])]
    public AbstractTool $tool;

    #[Groups(['ctool:read'])]
    public ?ResourceNode $resourceNode = null;

    #[Groups(['ctool:read'])]
    public string $url;
}
