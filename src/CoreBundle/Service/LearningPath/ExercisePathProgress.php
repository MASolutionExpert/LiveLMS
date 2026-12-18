<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\LearningPath;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CourseBundle\Entity\CLpItem;
use LiveLMS\CourseBundle\Entity\CLpItemView;

final readonly class ExercisePathProgress
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * @return array{completedItems: int, totalItems: int, progress: int, progressMode: string}
     */
    public function record(CLpItemView $pending): array
    {
        // Refresh under a row lock before computing the aggregate in a new READ COMMITTED snapshot.
        $view = $pending->getView();
        $this->entityManager->refresh($view, LockMode::PESSIMISTIC_WRITE);
        $view->setLastItem((int) $pending->getItem()->getIid());

        return $this->update($pending);
    }

    /**
     * @return array{completedItems: int, totalItems: int, progress: int, progressMode: string}
     */
    public function update(CLpItemView $pending): array
    {
        $view = $pending->getView();
        // Substitute the in-memory status for this row without flushing the caller's transaction.
        $finished = 'v.status IN (:statuses) AND v.iid <> :pending';
        if (\in_array($pending->getStatus(), PathProgress::FINISHED, true)) {
            $finished = '('.$finished.') OR v.iid = :pending';
        }

        $counts = $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT i.iid) AS total', 'COUNT(DISTINCT IDENTITY(v.item)) AS done')
            ->from(CLpItem::class, 'i')
            ->leftJoin(CLpItemView::class, 'v', 'WITH', 'v.item = i AND v.view = :view AND ('.$finished.')')
            ->where('i.lp = :path AND i.itemType NOT IN (:containers)')
            ->setParameter('path', $view->getLp())
            ->setParameter('view', $view)
            ->setParameter('containers', PathProgress::CONTAINERS, ArrayParameterType::STRING)
            ->setParameter('statuses', PathProgress::FINISHED, ArrayParameterType::STRING)
            ->setParameter('pending', $pending->getIid())
            ->getQuery()
            ->getSingleResult()
        ;

        $total = (int) $counts['total'];
        $done = (int) $counts['done'];
        $progress = PathProgress::percentage($done, $total);
        $view->setProgress($progress);

        return ['completedItems' => $done, 'totalItems' => $total, 'progress' => $progress, 'progressMode' => '%'];
    }
}
