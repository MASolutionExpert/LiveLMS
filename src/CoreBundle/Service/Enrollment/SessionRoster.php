<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Enrollment;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use LiveLMS\CoreBundle\Entity\Session;

/** Read the persisted roster, including writes made outside Doctrine ORM by SessionManager. */
final readonly class SessionRoster
{
    public function __construct(
        private Connection $db
    ) {}

    /**
     * @param list<int> $users
     */
    public function hasConflictingRole(int $sessionId, array $users): bool
    {
        return [] !== $users && false !== $this->db->fetchOne(
            'SELECT 1 FROM session_rel_course_rel_user r
             INNER JOIN session_rel_course sc ON sc.session_id = r.session_id AND sc.c_id = r.c_id
             WHERE r.session_id = :session AND r.user_id IN (:users) AND r.status <> :student LIMIT 1',
            ['session' => $sessionId, 'users' => $users, 'student' => Session::STUDENT],
            ['users' => ArrayParameterType::INTEGER],
        );
    }

    /**
     * A session without courses still requires an explicit learner relation.
     *
     * @param list<int> $users
     */
    public function includesAllLearners(int $sessionId, array $users): bool
    {
        if ([] === $users) {
            return true;
        }

        $confirmed = $this->db->fetchOne(
            'SELECT COUNT(DISTINCT sr.user_id) FROM session_rel_user sr
             WHERE sr.session_id = :session AND sr.user_id IN (:users) AND sr.relation_type = :student
             AND NOT EXISTS (
                 SELECT 1 FROM session_rel_course sc
                 WHERE sc.session_id = sr.session_id AND NOT EXISTS (
                     SELECT 1 FROM session_rel_course_rel_user r
                     WHERE r.session_id = sc.session_id AND r.c_id = sc.c_id
                     AND r.user_id = sr.user_id AND r.status = :student
                 )
             )',
            ['session' => $sessionId, 'users' => $users, 'student' => Session::STUDENT],
            ['users' => ArrayParameterType::INTEGER],
        );

        return (int) $confirmed === \count(array_unique($users));
    }
}
