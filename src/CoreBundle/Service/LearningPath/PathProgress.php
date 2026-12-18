<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\LearningPath;

final class PathProgress
{
    public const array CONTAINERS = ['dir', 'root'];
    public const array FINISHED = ['completed', 'passed', 'succeeded', 'browsed', 'failed'];

    public static function percentage(float $done, int $total): int
    {
        if ($total <= 0 || $done <= 0) {
            return 0;
        }

        return $done >= $total ? 100 : min(99, (int) round(100 * $done / $total));
    }

    /**
     * @return array{int|string, string}
     */
    public static function display(int $done, int $total, string $mode): array
    {
        return match ($mode) {
            '%' => [(string) self::percentage($done, $total), '%'],
            'abs' => [max(0, min($done, $total)), '/'.$total],
            default => [0, ''],
        };
    }
}
