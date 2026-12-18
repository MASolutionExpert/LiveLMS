<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Conference;

final class PlugNmeetAttendance
{
    /**
     * Merge overlapping connections before counting whole seconds. Ignore unpaired events.
     */
    public function summarize(iterable $activities): array
    {
        $groups = [];
        foreach ($activities as $activity) {
            $user = $activity->getParticipant();
            $meeting = $activity->getMeeting();
            $start = $activity->getInAt()?->getTimestamp();
            $end = $activity->getOutAt()?->getTimestamp();
            if (!$user || !$meeting || !$start || !$end || $end <= $start) {
                continue;
            }
            $key = $meeting->getId().'-'.$user->getId();
            $groups[$key]['title'] = $meeting->getTitle();
            $groups[$key]['name'] = $user->getFullName();
            $groups[$key]['times'][] = [$start, $end];
        }
        $rows = [];
        foreach ($groups as $group) {
            sort($group['times']);
            $seconds = 0;
            $last = 0;
            foreach ($group['times'] as [$start,$end]) {
                $seconds += max(0, $end - max($last, $start));
                $last = max($last, $end);
            }
            $rows[] = ['title' => $group['title'], 'name' => $group['name'], 'first' => $group['times'][0][0], 'last' => $last, 'seconds' => $seconds];
        }

        return $rows;
    }
}
