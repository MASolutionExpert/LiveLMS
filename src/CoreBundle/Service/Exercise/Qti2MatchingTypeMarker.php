<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Exercise;

/**
 * A QTI 2.1 item label identifying LiveLMS draggable matching questions.
 *
 * Standard matchInteraction alone cannot distinguish matching type 4 from draggable type 19.
 * A label is a standard optional assessmentItem attribute and can be ignored by other tools.
 */
final class Qti2MatchingTypeMarker
{
    public const DRAGGABLE_LABEL = 'livelms:matching-draggable';

    public static function isDraggable(string $label): bool
    {
        return self::DRAGGABLE_LABEL === $label;
    }
}
