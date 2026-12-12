<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;

class MemberSearch
{
    public function search(string $term, ?int $bacentaId = null, ?int $ministryId = null): array
    {
        $tokens = preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY);
        $query = Member::query()->select(['id', 'first_name', 'last_name', 'bacenta_id'])
            ->when($bacentaId, fn (Builder $q) => $q->where('bacenta_id', $bacentaId))
            ->when($ministryId, fn (Builder $q) => $q->where('ministry', $ministryId));
        foreach (array_slice($tokens, 0, 4) as $token) {
            $prefix = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $token).'%';
            $query->where(function (Builder $q) use ($prefix) {
                foreach (['first_name', 'middle_name', 'last_name', 'phone'] as $column) {
                    $q->orWhereRaw("$column LIKE ? ESCAPE '!'", [$prefix]);
                }
            });
        }
        $rows = $query->with('bacenta:id,bacenta_name')->orderBy('first_name')->orderBy('id')->limit(21)->get();
        return [
            'results' => $rows->take(20)->map(fn ($member) => [
                'id' => $member->id,
                'text' => trim($member->first_name.' '.$member->last_name).' · '.($member->bacenta?->bacenta_name ?? 'Unassigned').' (#'.$member->id.')',
            ])->values(),
            'more' => $rows->count() > 20,
        ];
    }
}
