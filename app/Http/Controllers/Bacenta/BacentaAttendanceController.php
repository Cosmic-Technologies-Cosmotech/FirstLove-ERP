<?php

namespace App\Http\Controllers\Bacenta;

use App\Http\Controllers\Controller;
use App\Models\Bacenta;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BacentaAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $context = $this->context($request);
        $bacenta = $context['bacenta'];
        $myMembers = Member::with(['fellowship', 'bacenta'])->where('bacenta_id', $bacenta->id)->orderBy('first_name')->orderBy('id')->get();
        $records = $this->reports($context)->get();
        $currentReport = $records->first();
        $memberIds = $myMembers->pluck('id');
        $preserved = $this->preservedAttendance($currentReport, $memberIds);
        $revision = $this->revision($records, $memberIds);
        $selectedIds = collect($request->session()->hasOldInput('register_complete')
            ? $request->old('user_ids', []) : ($currentReport?->presentMemberIds() ?? []))
            ->map(fn ($id) => (int) $id)->intersect($memberIds)->unique()->values();
        $recentReports = MembershipAttendance::with('service')->where('bacenta_id', $bacenta->id)
            ->whereDate('service_date', '<=', Carbon::today())->orderByDesc('service_date')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('bacenta.attendance.index', $context + compact('myMembers', 'records', 'currentReport', 'preserved', 'revision', 'selectedIds', 'recentReports'));
    }

    public function membershipAttendance(Request $request)
    {
        $bacentaId = auth()->guard('bacenta')->id();
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'service_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['required', 'integer', 'distinct'],
            'revision' => ['required', 'string', 'size:64'],
            'register_complete' => ['required', 'accepted'],
        ], ['register_complete.required' => 'The complete register was not received. Reload the page and try again.']);

        DB::transaction(function () use ($data, $bacentaId) {
            Bacenta::whereKey($bacentaId)->lockForUpdate()->firstOrFail();
            $memberIds = Member::where('bacenta_id', $bacentaId)->lockForUpdate()->pluck('id');
            $records = MembershipAttendance::where('bacenta_id', $bacentaId)
                ->where('service_id', $data['service_id'])->whereDate('service_date', $data['service_date'])->get();
            if (!hash_equals($this->revision($records, $memberIds), $data['revision'])) {
                throw ValidationException::withMessages(['revision' => 'The register or saved attendance changed while this page was open. Review the latest saved report and your selections before saving again.']);
            }
            if ($records->count() > 1) {
                throw ValidationException::withMessages(['revision' => 'There are multiple historical reports for this service and date. Ask an administrator to reconcile them before editing.']);
            }
            $selectedIds = collect($data['user_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
            if ($selectedIds->diff($memberIds)->isNotEmpty()) {
                throw ValidationException::withMessages(['user_ids' => 'Only members currently in your Bacenta can be selected. Reload the register and try again.']);
            }
            $report = $records->first();
            $preserved = $this->preservedAttendance($report, $memberIds);
            $allIds = $selectedIds->merge($preserved['ids'])->unique()->values();
            $report ??= new MembershipAttendance();
            $report->fill([
                'service_id' => $data['service_id'],
                'service_date' => $data['service_date'],
                'bacenta_id' => $bacentaId,
                'user_ids' => $allIds->all(),
                'member_count' => $allIds->count() + $preserved['unlistedCount'],
            ])->save();
        });

        return to_route('membership.index', ['service_id' => $data['service_id'], 'service_date' => $data['service_date']])
            ->with('success', 'Attendance saved successfully. Your Bacenta and church reports have been updated.');
    }

    public function presentMembers(Request $request)
    {
        $context = $this->context($request, true);
        $records = $this->reports($context)->get();
        $ids = $records->flatMap(fn ($report) => $report->presentMemberIds())->unique();
        $members = Member::with(['fellowship', 'bacenta'])->where('bacenta_id', $context['bacenta']->id)->whereIn('id', $ids)
            ->orderBy('first_name')->orderBy('id')->paginate(25)->withQueryString();
        $reportedTotal = $records->isNotEmpty() ? (int) $records->sum('member_count') : null;

        return view('bacenta.attendance.present_members', $context + compact('members', 'reportedTotal'));
    }

    private function context(Request $request, bool $results = false): array
    {
        $filters = $request->validate([
            'service_id' => $results && $request->input('service_id') === 'all'
                ? ['in:all'] : ['nullable', 'integer', 'exists:services,id'],
            'service_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $bacenta = auth()->guard('bacenta')->user();
        $services = Service::orderByDesc('sunday_service')->orderBy('name')->get();
        $allServices = ($filters['service_id'] ?? null) === 'all';
        $selectedService = $allServices ? null : (isset($filters['service_id'])
            ? $services->firstWhere('id', (int) $filters['service_id']) : $services->first());
        $serviceFilter = $allServices ? 'all' : ($selectedService?->id ?? '');
        $latestDate = $results ? MembershipAttendance::where('bacenta_id', $bacenta->id)
            ->when(!$allServices, fn ($query) => $query->where('service_id', $selectedService?->id ?? 0))
            ->whereDate('service_date', '<=', Carbon::today())->max('service_date') : null;
        $serviceDate = $filters['service_date'] ?? $latestDate ?? Carbon::today()->startOfWeek(Carbon::SUNDAY)->toDateString();

        return compact('bacenta', 'services', 'allServices', 'selectedService', 'serviceFilter', 'serviceDate');
    }

    private function reports(array $context)
    {
        return MembershipAttendance::where('bacenta_id', $context['bacenta']->id)
            ->whereDate('service_date', $context['serviceDate'])
            ->when(!$context['allServices'], fn ($query) => $query->where('service_id', $context['selectedService']?->id ?? 0))
            ->orderByDesc('id');
    }

    private function revision(Collection $reports, Collection $memberIds): string
    {
        return hash('sha256', json_encode([
            $reports->sortBy('id')->map(fn ($report) => [$report->id, (int) $report->member_count, $report->presentMemberIds(), $report->updated_at?->toJSON()])->values()->all(),
            $memberIds->map(fn ($id) => (int) $id)->sort()->values()->all(),
        ]));
    }

    private function preservedAttendance(?MembershipAttendance $report, Collection $memberIds): array
    {
        $savedIds = collect($report?->presentMemberIds() ?? [])->unique()->values();
        $ids = $savedIds->diff($memberIds)->values();
        $unlistedCount = max(0, (int) ($report?->member_count ?? 0) - $savedIds->count());

        return ['ids' => $ids, 'unlistedCount' => $unlistedCount, 'count' => $ids->count() + $unlistedCount];
    }
}
