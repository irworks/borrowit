<?php

namespace App\Services;

use App\Models\Organisation;

class OrganisationService
{
    public function index()
    {
        return Organisation::all();
    }

    public function selectArray(bool $withNone): array
    {
        $data = Organisation::pluck('name', 'id')->toArray();
        if ($withNone) {
            return [0 => __('general.none')] + $data;
        }

        return $data;
    }

    /**
     * Like {@link selectArray}, but locked organisations are marked as such.
     */
    public function selectArrayWithLockState(bool $withNone): array
    {
        $data = Organisation::orderBy('name')->get()->mapWithKeys(fn (Organisation $organisation) => [
            $organisation->id => $organisation->is_locked
                ? $organisation->name . ' (' . __('organisation.locked') . ')'
                : $organisation->name,
        ])->toArray();

        if ($withNone) {
            return [0 => __('general.none')] + $data;
        }

        return $data;
    }

    public function isLocked(?int $organisationId): bool
    {
        if (empty($organisationId)) {
            return false;
        }

        return Organisation::whereKey($organisationId)->where('is_locked', true)->exists();
    }
}
