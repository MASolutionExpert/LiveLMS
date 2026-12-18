<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\LearningPath;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CourseBundle\Entity\CLpItem;
use LiveLMS\CourseBundle\Entity\CLpItemView;

final readonly class ExercisePathProgress
{
    // Finishing an attempt and passing an assessment are separate outcomes.
    private const FINISHED = ['completed', 'passed', 'succeeded', 'browsed', 'failed'];

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * @return array{completedItems: int, totalItems: int, progress: int, progressMode: string}
     */
    public function update(CLpItemView $pending): array
    {
        $view = $pending->getView();
        // Substitute the in-memory status for this row without flushing the caller's transaction.
        $finished = 'v.status IN (:statuses) AND v.iid <> :pending';
        if (\in_array($pending->getStatus(), self::FINISHED, true)) {
            $finished = '('.$finished.') OR v.iid = :pending';
        }

        $counts = $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT i.iid) AS total', 'COUNT(DISTINCT IDENTITY(v.item)) AS done')
            ->from(CLpItem::class, 'i')
            ->leftJoin(CLpItemView::class, 'v', 'WITH', 'v.item = i AND v.view = :view AND ('.$finished.')')
            ->where('i.lp = :path AND i.itemType NOT IN (:containers)')
            ->setParameter('path', $view->getLp())
            ->setParameter('view', $view)
            ->setParameter('containers', ['dir', 'root'], ArrayParameterType::STRING)
            ->setParameter('statuses', self::FINISHED, ArrayParameterType::STRING)
            ->setParameter('pending', $pending->getIid())
            ->getQuery()
            ->getSingleResult()
        ;

        $total = (int) $counts['total'];
        $done = (int) $counts['done'];
        $progress = 0 === $total ? 0 : ($done === $total ? 100 : min(99, (int) round(100 * $done / $total)));
        $view->setProgress($progress);

        return ['completedItems' => $done, 'totalItems' => $total, 'progress' => $progress, 'progressMode' => '%'];
    }
}
