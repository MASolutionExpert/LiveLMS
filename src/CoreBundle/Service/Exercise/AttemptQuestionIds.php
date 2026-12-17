<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Exercise;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class AttemptQuestionIds
{
    /**
     * @return list<int> first occurrence in the persisted question order
     */
    public static function parse(string $value, bool $strict = false): array
    {
        $ids = [];
        foreach (explode(',', str_replace(';', ',', $value)) as $token) {
            $token = trim($token);
            if ('' === $token || '0' === $token) {
                continue;
            }

            $id = (int) $token;
            if ($id <= 0 || !ctype_digit($token) || (string) $id !== ltrim($token, '0')) {
                if ($strict) {
                    throw new BadRequestHttpException('Invalid persisted question identifier.');
                }

                continue;
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }
}
