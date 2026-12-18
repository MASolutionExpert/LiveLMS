<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Legacy;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CourseBundle\Component\CourseCopy\Course as Snapshot;
use LiveLMS\CourseBundle\Component\CourseCopy\CourseBuilder;
use LiveLMS\CourseBundle\Component\CourseCopy\CourseRestorer;

final class CourseSnapshot
{
    /**
     * @return array<string,mixed>
     */
    public function metadata(Course $course): array
    {
        return api_format_course_array($course);
    }

    public function capture(Course $source, array $metadata, array $tools): Snapshot
    {
        $builder = new CourseBuilder('partial', $metadata);
        $builder->set_tools_to_build($tools);

        return $builder->build(0, $source->getCode());
    }

    /**
     * @return array{ok:bool, failed:array, scormDisabled:bool}
     */
    public function restore(Snapshot $snapshot, Course $target): array
    {
        $restorer = new CourseRestorer($snapshot);
        if (!\defined('FILE_RENAME')) {
            \define('FILE_RENAME', 2);
        }
        $restorer->set_file_option(FILE_RENAME);
        $restored = $restorer->restore($target->getCode());
        $failed = $restorer->getFailedTools();
        $disabled = $restorer->isScormImportDisabled();

        return ['ok' => false !== $restored && [] === $failed && !$disabled, 'failed' => $failed, 'scormDisabled' => $disabled];
    }
}
