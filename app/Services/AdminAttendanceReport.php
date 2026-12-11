<?php

namespace App\Services;

use App\Models\Bacenta;
use App\Models\BusingAttendance;
use App\Models\MembershipAttendance;
use App\Models\Service;
use App\Models\UsherHeadcount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAttendanceReport
{
    public function selection(Request $request): array
    {
        $filters = $request->validate([
            'service_id' => $request->input('service_id') === 'all'
                ? ['in:all'] : ['nullable', 'integer', 'exists:services,id'],
            'service_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'bacenta_id' => ['nullable', 'integer', 'exists:bacentas,id'],
        ]);
        $services = Service::orderByDesc('sunday_service')->orderBy('name')->get();
        $sundayService = $services->firstWhere('sunday_service', true);
        $allServices = ($filters['service_id'] ?? null) === 'all';
        $selectedService = $allServices ? null : (isset($filters['service_id'])
            ? $services->firstWhere('id', (int) $filters['service_id'])
            : ($sundayService ?? $services->first()));
        $serviceFilter = $allServices ? 'all' : ($selectedService?->id ?? '');
        $dates = null;
        foreach (['membership_attendances', 'usher_headcounts', 'busing_attendances'] as $table) {
            $query = DB::table($table)->select('service_date')
                ->where('service_date', '<=', Carbon::today()->toDateString())
                ->when(!$allServices, fn ($query) => $query->where('service_id', $selectedService?->id ?? 0));
            $dates = $dates ? $dates->union($query) : $query;
        }
        $recentDates = $dates->orderByDesc('service_date')->limit(8)->pluck('service_date');
        $serviceDate = $filters['service_date'] ?? $recentDates->first()
            ?? Carbon::today()->startOfWeek(Carbon::SUNDAY)->toDateString();
        $selectedBacenta = isset($filters['bacenta_id']) ? Bacenta::findOrFail($filters['bacenta_id']) : null;

        return compact('services', 'sundayService', 'allServices', 'selectedService', 'serviceFilter', 'serviceDate', 'recentDates', 'selectedBacenta');
    }

    public function build(array $selection): array
    {
        $scope = fn ($query) => $query->whereDate('service_date', $selection['serviceDate'])
            ->when(!$selection['allServices'], fn ($query) => $query->where('service_id', $selection['selectedService']?->id ?? 0));
        $membership = $scope(MembershipAttendance::query())->get()->groupBy('bacenta_id');
        $busing = $scope(BusingAttendance::query())->get()->groupBy('bacenta_id');
        $headcounts = $scope(UsherHeadcount::query())->get();
        $groups = Bacenta::with('leader')->orderByDesc('is_active')->orderBy('bacenta_name')->get();
        $rows = $groups->map(function ($group) use ($membership, $busing) {
            $reports = $membership->get($group->id, collect());
            $busReports = $busing->get($group->id, collect());

            return [
                'group' => $group,
                'reported' => $reports->isNotEmpty(),
                'membership' => $reports->isNotEmpty() ? (int) $reports->sum('member_count') : null,
                'busing' => $busReports->isNotEmpty() ? (int) $busReports->sum('bus_count') : null,
                'recordedAt' => $reports->max('updated_at') ?? $reports->max('recorded_at'),
            ];
        });
        $activeCount = $groups->where('is_active', true)->count();
        $reportedActiveCount = $rows->filter(fn ($row) => $row['group']->is_active && $row['reported'])->count();
        $reportedCount = $rows->where('reported', true)->count();
        $pendingCount = $activeCount - $reportedActiveCount;
        $reportingPercent = $activeCount ? (int) round($reportedActiveCount / $activeCount * 100) : 0;
        $membershipTotal = $membership->isNotEmpty() ? (int) $membership->flatten(1)->sum('member_count') : null;
        $busingTotal = $busing->isNotEmpty() ? (int) $busing->flatten(1)->sum('bus_count') : null;
        $headcountTotal = $headcounts->isNotEmpty() ? (int) $headcounts->sum('headcount') : null;

        return $selection + compact('rows', 'activeCount', 'reportedActiveCount', 'reportedCount', 'pendingCount', 'reportingPercent', 'membershipTotal', 'busingTotal', 'headcountTotal');
    }
}
