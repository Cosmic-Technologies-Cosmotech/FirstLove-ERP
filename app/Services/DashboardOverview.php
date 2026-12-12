<?php

namespace App\Services;

use App\Models\Bacenta;
use App\Models\BusingAttendance;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Ministry;
use App\Models\Service;
use App\Models\UsherHeadcount;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardOverview
{
    public function build(?Bacenta $bacenta, ?int $serviceId): array
    {
        $today = Carbon::today();
        $members = Member::query()->when($bacenta, fn (Builder $query) => $query->where('bacenta_id', $bacenta->id));
        $groups = Bacenta::query()->when($bacenta, fn (Builder $query) => $query->whereKey($bacenta->id));
        $ministries = Ministry::query()->when($bacenta, fn (Builder $query) => $query->whereHas('members', fn (Builder $members) => $members->where('bacenta_id', $bacenta->id)));
        $services = Service::orderByDesc('sunday_service')->orderBy('name')->get();
        $selectedService = $serviceId ? $services->firstWhere('id', $serviceId) : $services->first();

        // A missing service must never turn the overview into an all-services total.
        $attendance = MembershipAttendance::query()
            ->where('service_id', $selectedService?->id ?? 0)
            ->whereDate('service_date', '<=', $today)
            ->when($bacenta, fn (Builder $query) => $query->where('bacenta_id', $bacenta->id));
        $busing = BusingAttendance::query()
            ->where('service_id', $selectedService?->id ?? 0)
            ->whereDate('service_date', '<=', $today)
            ->when($bacenta, fn (Builder $query) => $query->where('bacenta_id', $bacenta->id));
        $headcounts = UsherHeadcount::query()
            ->where('service_id', $selectedService?->id ?? 0)
            ->whereDate('service_date', '<=', $today);

        $latestDate = collect([
            (clone $attendance)->max('service_date'),
            (clone $busing)->max('service_date'),
            $bacenta ? null : (clone $headcounts)->max('service_date'),
        ])->filter()->max();

        $history = (clone $attendance)
            ->select('service_date')->selectRaw('SUM(member_count) as total')
            ->groupBy('service_date')->orderByDesc('service_date')->limit(8)->get()
            ->reverse()->values()->map(fn ($row) => [
                'date' => $row->service_date,
                'label' => Carbon::parse($row->service_date)->format('d M'),
                'total' => (int) $row->total,
            ]);

        $latestAttendance = $latestDate ? (clone $attendance)->whereDate('service_date', $latestDate)->get() : collect();
        $activeGroups = (clone $groups)->where('is_active', true)->orderBy('bacenta_name')->get();
        $reportedIds = $latestAttendance->pluck('bacenta_id')->unique();
        $reportedGroups = $activeGroups->whereIn('id', $reportedIds)->count();
        $missingGroups = $latestDate ? $activeGroups->whereNotIn('id', $reportedIds)->values() : collect();
        $reportingPercent = $activeGroups->isNotEmpty() ? (int) round($reportedGroups / $activeGroups->count() * 100) : 0;

        $latestMembership = $latestAttendance->isNotEmpty() ? (int) $latestAttendance->sum('member_count') : null;
        $latestBusing = $latestDate ? $this->recordedTotal((clone $busing)->whereDate('service_date', $latestDate), 'bus_count') : null;
        $latestHeadcount = $latestDate && !$bacenta ? $this->recordedTotal((clone $headcounts)->whereDate('service_date', $latestDate), 'headcount') : null;

        return [
            'today' => $today,
            'services' => $services,
            'selectedService' => $selectedService,
            'totalShepherds' => (clone $members)->where('is_shepherd', true)->count(),
            'totalMembers' => (clone $members)->count(),
            'newThisMonth' => (clone $members)->whereBetween('created_at', [$today->copy()->startOfMonth(), $today->copy()->endOfDay()])->count(),
            'totalGroups' => (clone $groups)->count(),
            'activeGroups' => $activeGroups->count(),
            'totalMinistries' => (clone $ministries)->count(),
            'activeMinistries' => (clone $ministries)->where('status', true)->count(),
            'recentMembers' => (clone $members)->with(['bacenta', 'fellowship'])->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get(),
            'birthdays' => $this->upcomingBirthdays(clone $members, $today),
            'history' => $history,
            'chartMax' => max(10, (int) ceil(($history->max('total') ?? 0) / 10) * 10),
            'averageAttendance' => $history->isNotEmpty() ? (int) round($history->avg('total')) : null,
            'latestDate' => $latestDate ? Carbon::parse($latestDate) : null,
            'latestMembership' => $latestMembership,
            'latestBusing' => $latestBusing,
            'latestHeadcount' => $latestHeadcount,
            'reportedGroups' => $reportedGroups,
            'reportingPercent' => $reportingPercent,
            'missingGroups' => $missingGroups,
        ];
    }

    private function recordedTotal(Builder $query, string $column): ?int
    {
        // Only internal, fixed column names are passed to this aggregate.
        $result = $query->selectRaw("COUNT(*) as records, SUM({$column}) as total")->first();

        return (int) $result->records > 0 ? (int) $result->total : null;
    }

    private function upcomingBirthdays(Builder $members, Carbon $today): Collection
    {
        $until = $today->copy()->addDays(30);
        $months = collect();
        for ($date = $today->copy(); $date->lte($until); $date->addDay()) {
            $months->push($date->month);
        }

        return $members->with('bacenta')->whereNotNull('dob')
            ->where(function (Builder $query) use ($months) {
                foreach ($months->unique() as $month) {
                    $query->orWhereMonth('dob', $month);
                }
            })->get()->map(function (Member $member) use ($today) {
                $birth = Carbon::parse($member->dob);
                $next = $today->copy()->startOfYear()->month($birth->month);
                // Celebrate February 29 birthdays on February 28 in non-leap years.
                $next->day(min($birth->day, $next->daysInMonth));
                if ($next->lt($today)) {
                    $next = $today->copy()->addYear()->startOfYear()->month($birth->month);
                    $next->day(min($birth->day, $next->daysInMonth));
                }

                return ['member' => $member, 'date' => $next, 'days' => (int) $today->diffInDays($next)];
            })->filter(fn (array $birthday) => $birthday['date']->lte($until))
            ->sortBy(fn (array $birthday) => $birthday['date']->timestamp)->take(5)->values();
    }
}
