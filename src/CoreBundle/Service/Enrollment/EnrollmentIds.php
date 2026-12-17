<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Enrollment;

use const FILTER_VALIDATE_INT;

final class EnrollmentIds
{
    /**
     * @return list<int>|null reject the entire selection on malformed input
     */
    public static function parse(mixed $values, bool $allowStrings = false, ?int $limit = null): ?array
    {
        if (!\is_array($values) || !array_is_list($values) || (null !== $limit && \count($values) > $limit)) {
            return null;
        }

        $ids = [];
        foreach ($values as $value) {
            if ($allowStrings && \is_string($value)) {
                $value = filter_var($value, FILTER_VALIDATE_INT);
            }
            if (!\is_int($value) || $value < 1) {
                return null;
            }
            $ids[$value] = $value;
        }

        return array_values($ids);
    }
}
