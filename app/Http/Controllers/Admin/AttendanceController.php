<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Services\AdminAttendanceReport;
use App\Models\Member;
use App\Models\Bacenta;
use App\Models\Service;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\UsherHeadcount;
use App\Models\BusingAttendance;
use App\Http\Controllers\Controller;
use App\Models\MembershipAttendance;

class AttendanceController extends Controller
{
    public function index(Request $request, AdminAttendanceReport $report)
    {
        return view('admin.attendance.index', $report->build($report->selection($request)));
    }

    public function record(Request $request)
    {
        $context = $this->recordingContext($request, true);
        $records = UsherHeadcount::where('service_id', $context['selectedService']?->id ?? 0)
            ->whereDate('service_date', $context['serviceDate'])->orderByDesc('id')->get();
        $currentHeadcount = $request->filled('entry_id') ? $records->firstWhere('id', $request->integer('entry_id')) : $records->first();
        $revision = $this->recordingRevision($records, 'headcount');
        $headcounts = UsherHeadcount::with('service')->orderByDesc('service_date')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.attendance.record', $context + compact('records', 'currentHeadcount', 'revision', 'headcounts'));
    }

    public function saveHeadcount(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('bacenta_level', 0)],
            'service_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'headcount' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'entry_id' => ['nullable', 'integer', 'exists:usher_headcounts,id'],
            'revision' => ['required', 'string', 'size:64'],
        ]);
        DB::transaction(function () use ($data) {
            // Serialize submissions for this service, including simultaneous first entries.
            Service::whereKey($data['service_id'])->lockForUpdate()->firstOrFail();
            $records = UsherHeadcount::where('service_id', $data['service_id'])->whereDate('service_date', $data['service_date'])->get();
            $this->checkRecordingRevision($records, 'headcount', $data['revision']);
            $record = !empty($data['entry_id']) ? $records->firstWhere('id', (int) $data['entry_id']) : null;
            if ((!empty($data['entry_id']) && !$record) || (empty($data['entry_id']) && $records->isNotEmpty())) {
                throw ValidationException::withMessages(['headcount' => 'Load the saved headcount for this service and date before editing it.']);
            }
            $record ??= new UsherHeadcount();
            $record->forceFill(collect($data)->only(['service_id', 'service_date', 'headcount'])->all())->save();
        });

        return to_route('attendance.record', ['service_id' => $data['service_id'], 'service_date' => $data['service_date']])
            ->with('success', 'Headcount saved successfully. Attendance results have been updated.');
    }

    public function saveBusingAttendance(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'service_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'counts' => ['required', 'array', 'min:1'],
            'counts.*' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'revision' => ['required', 'string', 'size:64'],
        ], ['counts.*.integer' => 'Each busing count must be a whole number.', 'counts.*.min' => 'Busing counts cannot be negative.']);
        $ids = array_keys($data['counts']);
        if (collect($ids)->contains(fn ($id) => !preg_match('/^[1-9][0-9]*$/', (string) $id)) || Bacenta::whereIn('id', $ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['counts' => 'One of the Bacentas is no longer available. Reload the page and try again.']);
        }
        $counts = collect($data['counts'])->filter(fn ($count) => $count !== null && $count !== '');
        if ($counts->isEmpty()) {
            throw ValidationException::withMessages(['counts' => 'Enter a count for at least one Bacenta. Use 0 to confirm nobody came by bus.']);
        }
        DB::transaction(function () use ($data, $counts) {
            Service::whereKey($data['service_id'])->lockForUpdate()->firstOrFail();
            $records = BusingAttendance::where('service_id', $data['service_id'])->whereDate('service_date', $data['service_date'])->get();
            $this->checkRecordingRevision($records, 'bus_count', $data['revision']);
            foreach ($counts as $id => $count) {
                $existing = $records->where('bacenta_id', $id);
                if ($existing->count() > 1) {
                    throw ValidationException::withMessages(['counts.'.$id => 'This Bacenta has duplicate historical records. Resolve those records before changing this count.']);
                }
                $record = $existing->first() ?? new BusingAttendance();
                $record->fill(['service_id' => $data['service_id'], 'service_date' => $data['service_date'], 'bacenta_id' => $id, 'bus_count' => $count])->save();
            }
        });

        return to_route('attendance.busing', ['service_id' => $data['service_id'], 'service_date' => $data['service_date']])
            ->with('success', 'Busing attendance saved successfully. Attendance results have been updated.');
    }

    public function attendance(Request $request) {
        $attendance = new Attendance();

        $attendance->service_id = $request->service_id;
        $attendance->service_date = $request->service_date;
        $attendance->bacenta_id = $request->bacenta_id;
        $attendance->member_ids = $request->member_ids;

        $attendance->save();

        $count = 0;
        foreach($request->member_ids as $member) {
            $count += 1;
        }

        $mebership_attendance = new MembershipAttendance();

        $mebership_attendance->service_id = $request->service_id;
        $mebership_attendance->service_date = $request->service_date;
        $mebership_attendance->bacenta_id = $request->bacenta_id;
        $mebership_attendance->count = $count;

        $mebership_attendance->save();
    }

    public function busing_home(Request $request)
    {
        $context = $this->recordingContext($request);
        $bacentas = Bacenta::orderByDesc('is_active')->orderBy('bacenta_name')->get();
        $records = BusingAttendance::where('service_id', $context['selectedService']?->id ?? 0)
            ->whereDate('service_date', $context['serviceDate'])->get();
        $savedCounts = $records->groupBy('bacenta_id')->map(fn ($reports) => (int) $reports->sum('bus_count'));
        $revision = $this->recordingRevision($records, 'bus_count');
        $recentReports = BusingAttendance::select('service_id', 'service_date')->selectRaw('SUM(bus_count) as total, COUNT(DISTINCT bacenta_id) as groups_reported')
            ->groupBy('service_id', 'service_date')->orderByDesc('service_date')->orderBy('service_id')->limit(6)->get();

        return view('admin.attendance.busing_attendance', $context + compact('bacentas', 'savedCounts', 'revision', 'recentReports'));
    }

    private function recordingContext(Request $request, bool $headcount = false): array
    {
        $serviceRule = Rule::exists('services', 'id');
        if ($headcount) $serviceRule->where('bacenta_level', 0);
        $filters = $request->validate([
            'service_id' => ['nullable', 'integer', $serviceRule],
            'service_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'entry_id' => ['nullable', 'integer', 'exists:usher_headcounts,id'],
        ]);
        $entry = $headcount && !empty($filters['entry_id']) ? UsherHeadcount::findOrFail($filters['entry_id']) : null;
        $services = Service::when($headcount, fn ($query) => $query->where('bacenta_level', 0))
            ->orderByDesc('sunday_service')->orderBy('name')->get();
        $serviceId = $entry?->service_id ?? ($filters['service_id'] ?? null);
        $selectedService = $serviceId ? $services->firstWhere('id', (int) $serviceId) : $services->first();
        abort_if($entry && !$selectedService, 404);
        $serviceDate = $entry?->service_date ?? ($filters['service_date'] ?? Carbon::today()->startOfWeek(Carbon::SUNDAY)->toDateString());

        return compact('services', 'selectedService', 'serviceDate');
    }

    private function recordingRevision($records, string $countColumn): string
    {
        return hash('sha256', $records->sortBy('id')->map(fn ($record) => [
            $record->id, (int) $record->{$countColumn}, $record->updated_at?->toJSON(),
        ])->values()->toJson());
    }

    private function checkRecordingRevision($records, string $countColumn, string $revision): void
    {
        if (!hash_equals($this->recordingRevision($records, $countColumn), $revision)) {
            throw ValidationException::withMessages(['revision' => 'These records changed while this page was open. Review the latest saved counts shown below before saving again.']);
        }
    }

    public function presentMembers(Request $request, AdminAttendanceReport $report)
    {
        $selection = $report->selection($request);
        $attendances = MembershipAttendance::with(['bacenta', 'service'])
            ->whereDate('service_date', $selection['serviceDate'])
            ->when(!$selection['allServices'], fn ($query) => $query->where('service_id', $selection['selectedService']?->id ?? 0))
            ->when($selection['selectedBacenta'], fn ($query) => $query->where('bacenta_id', $selection['selectedBacenta']->id))
            ->get();
        $memberIds = $attendances->flatMap(fn ($attendance) => $attendance->presentMemberIds())->unique()->values();
        $members = Member::with(['bacenta', 'fellowship'])->whereIn('id', $memberIds)
            ->orderBy('first_name')->paginate(25)->withQueryString();
        $reportedTotal = $attendances->isNotEmpty() ? (int) $attendances->sum('member_count') : null;

        return view('admin.attendance.present_members', $selection + compact('members', 'reportedTotal'));
    }
}
