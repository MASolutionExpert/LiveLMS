<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use DateTime;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CSurvey;
use LiveLMS\CourseBundle\Entity\CSurveyInvitation;

/**
 * @extends ResourceRepository<CSurveyInvitation>
 */
final class CSurveyInvitationRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CSurveyInvitation::class);
    }

    /**
     * @return CSurveyInvitation[]
     */
    public function getUserPendingInvitations(User $user)
    {
        $qb = $this->createQueryBuilder('i');
        $qb
            ->select('i')
            ->innerJoin('i.user', 'u')
            ->innerJoin('i.survey', 's')
            ->andWhere('i.user = :u')
            ->andWhere('s.availFrom <= :now AND s.availTill >= :now')
            ->andWhere('s.answered = 0')
            ->setParameter('now', new DateTime(), Types::DATETIME_MUTABLE)
            ->setParameter('u', (int) $user->getId())
            ->orderBy('s.availTill', 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function getAnsweredInvitations(CSurvey $survey, Course $course, ?Session $session = null): array
    {
        $qb = $this->createQueryBuilder('i')
            ->select('i')
            ->innerJoin('i.user', 'u')
            ->innerJoin('i.survey', 's')
            ->where('s = :survey')
            ->andWhere('i.course = :course')
            ->andWhere('i.answered = 1')
            ->setParameter('survey', (int) $survey->getIid())
            ->setParameter('course', (int) $course->getId())
        ;

        if ($session) {
            $qb->andWhere('i.session = :session')
                ->setParameter('session', (int) $session->getId())
            ;
        } else {
            $qb->andWhere('i.session IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function hasUserAnswered(
        CSurvey $survey,
        Course $course,
        User $user,
        ?Session $session = null
    ): bool {
        $qb = $this->createQueryBuilder('i')
            ->select('i')
            ->innerJoin('i.survey', 's')
            ->where('s = :survey')
            ->andWhere('i.user = :user')
            ->andWhere('i.course = :course')
            ->andWhere('i.answered = 1')
            ->setParameter('survey', (int) $survey->getIid())
            ->setParameter('user', (int) $user->getId())
            ->setParameter('course', (int) $course->getId())
        ;

        if ($session) {
            $qb->andWhere('i.session = :session')
                ->setParameter('session', (int) $session->getId())
            ;
        } else {
            $qb->andWhere('i.session IS NULL');
        }

        return (bool) $qb->getQuery()->getOneOrNullResult();
    }
}
