<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use LiveLMS\CoreBundle\Entity\Listener\UserRelUserListener;
use LiveLMS\CoreBundle\Traits\TimestampableTypedEntity;
use LiveLMS\CoreBundle\Traits\UserTrait;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Associations between users.
 */
#[UniqueEntity(
    fields: ['user', 'friend', 'relationType'],
    message: 'User-friend relation already exists',
    errorPath: 'User'
)]
#[ORM\Table(name: 'user_rel_user')]
#[ORM\Index(columns: ['user_id'], name: 'idx_user_rel_user__user')]
#[ORM\Index(columns: ['friend_user_id'], name: 'idx_user_rel_user__friend_user')]
#[ORM\Index(columns: ['user_id', 'friend_user_id'], name: 'idx_user_rel_user__user_friend_user')]
#[ORM\UniqueConstraint(name: 'user_friend_relation', columns: ['user_id', 'friend_user_id', 'relation_type'])]
#[ORM\Entity]
#[ORM\EntityListeners([UserRelUserListener::class])]
class UserRelUser
{
    use TimestampableTypedEntity;
    use UserTrait;

    public const int USER_UNKNOWN = 0;
    // public const USER_RELATION_TYPE_UNKNOWN = 1;
    // public const USER_RELATION_TYPE_PARENT = 2;
    public const int USER_RELATION_TYPE_FRIEND = 3;
    public const int USER_RELATION_TYPE_GOODFRIEND = 4;
    // should be deprecated is useless
    // public const USER_RELATION_TYPE_ENEMY = 5; // should be deprecated is useless
    public const int USER_RELATION_TYPE_DELETED = 6;
    public const int USER_RELATION_TYPE_HRM = 7;
    public const int USER_RELATION_TYPE_RRHH = self::USER_RELATION_TYPE_HRM;
    public const int USER_RELATION_TYPE_BOSS = 8;
    public const int USER_RELATION_TYPE_HRM_REQUEST = 9;
    public const int USER_RELATION_TYPE_FRIEND_REQUEST = 10;

    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    protected ?int $id = null;

    #[Assert\NotNull]
    #[Groups(['user_rel_user:read', 'user_rel_user:write'])]
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'friends')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    protected User $user;

    #[Assert\NotNull]
    #[Groups(['user_rel_user:read', 'user_rel_user:write'])]
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'friendsWithMe')]
    #[ORM\JoinColumn(name: 'friend_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    protected User $friend;

    #[Assert\NotBlank]
    #[Groups(['user_rel_user:read', 'user_rel_user:write'])]
    #[ORM\Column(name: 'relation_type', type: 'integer', nullable: false)]
    protected int $relationType;

    public function __construct()
    {
        $this->relationType = self::USER_RELATION_TYPE_FRIEND;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getFriend(): User
    {
        return $this->friend;
    }

    public function setFriend(User $friend): self
    {
        $this->friend = $friend;

        return $this;
    }

    public function getRelationType(): ?int
    {
        return $this->relationType;
    }

    public function setRelationType(int $relationType): self
    {
        $this->relationType = $relationType;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
