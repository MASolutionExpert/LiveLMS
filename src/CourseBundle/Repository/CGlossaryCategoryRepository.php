<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CGlossaryCategory;

/**
 * @extends ResourceRepository<CGlossaryCategory>
 */
final class CGlossaryCategoryRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CGlossaryCategory::class);
    }

    public function findInCourseContext(int $categoryId, Course $course, ?Session $session): ?CGlossaryCategory
    {
        if ($categoryId <= 0) {
            return null;
        }

        $qb = $this->createQueryBuilder('category')
            ->innerJoin('category.resourceNode', 'node')
            ->innerJoin('node.resourceLinks', 'link')
            ->andWhere('category.iid = :categoryId')
            ->andWhere('link.course = :course')
            ->setParameter('categoryId', $categoryId)
            ->setParameter('course', (int) $course->getId())
            ->setMaxResults(1)
        ;

        if ($session instanceof Session) {
            $qb->andWhere('(link.session = :session OR link.session IS NULL)')
                ->setParameter('session', (int) $session->getId())
            ;
        } else {
            $qb->andWhere('link.session IS NULL');
        }

        $category = $qb->getQuery()->getOneOrNullResult();

        return $category instanceof CGlossaryCategory ? $category : null;
    }

    public function findOneByTitleInExactContext(string $title, Course $course, ?Session $session): ?CGlossaryCategory
    {
        $qb = $this->createQueryBuilder('category')
            ->innerJoin('category.resourceNode', 'node')
            ->innerJoin('node.resourceLinks', 'link')
            ->andWhere('category.title = :title')
            ->andWhere('link.course = :course')
            ->setParameter('title', $title)
            ->setParameter('course', (int) $course->getId())
            ->setMaxResults(1)
        ;

        if ($session instanceof Session) {
            $qb->andWhere('link.session = :session')
                ->setParameter('session', (int) $session->getId())
            ;
        } else {
            $qb->andWhere('link.session IS NULL');
        }

        $category = $qb->getQuery()->getOneOrNullResult();

        return $category instanceof CGlossaryCategory ? $category : null;
    }

    public function findInExactCourseContext(int $categoryId, Course $course, ?Session $session): ?CGlossaryCategory
    {
        if ($categoryId <= 0) {
            return null;
        }

        $qb = $this->createQueryBuilder('category')
            ->innerJoin('category.resourceNode', 'node')
            ->innerJoin('node.resourceLinks', 'link')
            ->andWhere('category.iid = :categoryId')
            ->andWhere('link.course = :course')
            ->setParameter('categoryId', $categoryId)
            ->setParameter('course', (int) $course->getId())
            ->setMaxResults(1)
        ;

        if ($session instanceof Session) {
            $qb->andWhere('link.session = :session')
                ->setParameter('session', (int) $session->getId())
            ;
        } else {
            $qb->andWhere('link.session IS NULL');
        }

        $category = $qb->getQuery()->getOneOrNullResult();

        return $category instanceof CGlossaryCategory ? $category : null;
    }
}
