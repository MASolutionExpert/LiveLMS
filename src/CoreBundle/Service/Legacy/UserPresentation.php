<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Legacy;

final class UserPresentation
{
    public function name(?string $first, ?string $last): string
    {
        return api_get_person_name($first ?? '', $last ?? '');
    }

    public function sortByFirstName(): bool
    {
        return (bool) api_sort_by_first_name();
    }

    public function westernOrder(): bool
    {
        return api_is_western_name_order();
    }

    /**
     * @return array<string,mixed>
     */
    public function profile(int $id): array
    {
        // A zero id would implicitly read the current user's session.
        return $id > 0 ? (api_get_user_info($id) ?: []) : [];
    }

    public function localTime(string $date): string
    {
        return (string) api_get_local_time($date);
    }
}
