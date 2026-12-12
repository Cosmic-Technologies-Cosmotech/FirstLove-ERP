<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MemberAttendanceHistory
{
    public function page(Member $member, Request $request, bool $isAdmin): array
    {
        $filters = $request->validate([
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'month' => ['nullable', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')],
            'status' => ['nullable', 'in:all,present,absent,unconfirmed'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $serviceFilter = $filters['service_id'] ?? '';
        $monthFilter = $filters['month'] ?? '';
        $statusFilter = $filters['status'] ?? 'all';
        $start = $monthFilter ? Carbon::createFromFormat('!Y-m', $monthFilter)->startOfMonth()->toDateString() : null;
        $end = $monthFilter ? Carbon::createFromFormat('!Y-m', $monthFilter)->endOfMonth()->toDateString() : null;
        $entries = $this->entries($member, $isAdmin, $serviceFilter ?: null, $start, $end);
        $summary = $this->summary($entries);
        $rhythm = $entries->take(12)->reverse()->values();
        $filtered = $entries->when($statusFilter !== 'all', fn ($rows) => $rows->where('status', $statusFilter))->values();
        $attendances = new LengthAwarePaginator(
            $filtered->forPage((int) ($filters['page'] ?? 1), 20)->values(), $filtered->count(), 20,
            (int) ($filters['page'] ?? 1), ['path' => $request->url(), 'query' => $request->query()]
        );
        $services = Service::orderByDesc('sunday_service')->orderBy('name')->get();
        $periodLabel = $monthFilter ? Carbon::createFromFormat('!Y-m', $monthFilter)->format('F Y') : 'All recorded dates';

        return compact('attendances', 'summary', 'rhythm', 'services', 'serviceFilter', 'monthFilter', 'statusFilter', 'periodLabel');
    }

    public function monthSummary(Member $member): array
    {
        // Profiles describe the member's current Bacenta, for the current month.
        $entries = $this->entries($member, false, null, now()->startOfMonth()->toDateString());
        $summary = $this->summary($entries);
        $totalServices = $summary['confirmed'];
        $attendedServices = $summary['present'];
        $percentage = $summary['percentage'] ?? 0;
        $level = $totalServices === 0 ? 'Awaiting member details' : ($percentage >= 80 ? 'Sheep Stage' : ($percentage >= 50 ? 'Goat Stage' : 'Deer Stage'));

        return compact('totalServices', 'attendedServices', 'percentage', 'level') + [
            'reportedServices' => $summary['reported'], 'unconfirmedServices' => $summary['unconfirmed'],
            'recentAttendance' => $entries->take(4)->values(),
        ];
    }

    private function entries(Member $member, bool $includeHistoricalGroups, ?int $serviceId = null, ?string $start = null, ?string $end = null): Collection
    {
        $query = MembershipAttendance::with(['service', 'bacenta'])->whereDate('service_date', '<=', now()->toDateString())
            ->when($serviceId, fn ($query) => $query->where('service_id', $serviceId))
            ->when($start, fn ($query) => $query->whereDate('service_date', '>=', $start))
            ->when($end, fn ($query) => $query->whereDate('service_date', '<=', $end))
            ->where(function ($query) use ($member, $includeHistoricalGroups) {
                $query->where('bacenta_id', $member->bacenta_id);
                if ($includeHistoricalGroups) {
                    // A coarse SQL prefilter supports both arrays and legacy double-encoded JSON.
                    // Exact ID membership is always verified below before a report is included.
                    $query->orWhere('user_ids', 'like', '%'.(int) $member->id.'%');
                }
            })->orderByDesc('service_date')->orderByDesc('id');

        $relevant = collect();
        foreach ($query->lazy(500) as $report) {
            $ids = collect($report->presentMemberIds())->unique();
            $present = $ids->containsStrict((int) $member->id);
            $currentGroup = (int) $report->bacenta_id === (int) $member->bacenta_id;
            if (!$present && (!$currentGroup || ($member->joined_at && $report->service_date < Carbon::parse($member->joined_at)->toDateString()))) {
                continue;
            }
            $relevant->push([
                'date' => $report->service_date,
                'service_id' => $report->service_id,
                'service_name' => $report->service?->name ?? 'Service no longer available',
                'bacenta_name' => $report->bacenta?->bacenta_name ?? 'Bacenta no longer available',
                'status' => $present ? 'present' : ((int) $report->member_count > $ids->count() ? 'unconfirmed' : 'absent'),
            ]);
        }

        // Count each service/date once, even when legacy reports overlap.
        return $relevant->groupBy(fn ($row) => $row['date'].'|'.$row['service_id'])->map(function ($reports) {
            $entry = $reports->firstWhere('status', 'present') ?? $reports->firstWhere('status', 'unconfirmed') ?? $reports->first();
            $entry['report_count'] = $reports->count();
            $entry['status_label'] = ['present' => 'Present', 'absent' => 'Absent', 'unconfirmed' => 'Unconfirmed'][$entry['status']];
            return $entry;
        })->values();
    }

    private function summary(Collection $entries): array
    {
        $present = $entries->where('status', 'present')->count();
        $absent = $entries->where('status', 'absent')->count();
        $unconfirmed = $entries->where('status', 'unconfirmed')->count();
        $confirmed = $present + $absent;

        return [
            'reported' => $entries->count(), 'present' => $present, 'absent' => $absent,
            'unconfirmed' => $unconfirmed, 'confirmed' => $confirmed,
            'percentage' => $confirmed ? (int) round($present / $confirmed * 100) : null,
            'lastPresent' => $entries->firstWhere('status', 'present'),
        ];
    }
}
