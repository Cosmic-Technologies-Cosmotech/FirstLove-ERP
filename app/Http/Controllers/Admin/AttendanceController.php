<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Services\AdminAttendanceReport;
use App\Models\Member;
use App\Models\Bacenta;
use App\Models\Service;
use App\Models\Attendance;
use Illuminate\Http\Request;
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

    public function record() {
        $pageTitle = "Record Attendance";

        $headcounts = UsherHeadcount::orderBy('created_at', 'asc')->limit(5)->get();
        // Services
        $services = Service::where('bacenta_level', 0)->get();

        return view('admin.attendance.record', compact('pageTitle', 'headcounts', 'services'));
    }

    public function saveHeadcount(Request $request) {
        $attendance = new UsherHeadcount();

        $attendance->service_id = $request->service_id;
        $attendance->service_date = $request->service_date;
        $attendance->headcount = $request->headcount;

        $attendance->save();

        return to_route('attendance.record');
    }

    public function saveBusingAttendance(Request $request) {
        // dd($request);

        $serviceId = $request->input('service_id');
        $serviceDate = $request->input('service_date');

        $existBefore = BusingAttendance::where('service_id', $serviceId)
            ->where('service_date', $serviceDate)
            ->exists();

        if ($existBefore) {
            return back()->with('error', 'You cannot record multiple busing attendances for the same service on the same day.');
        }

        foreach ($request->all() as $key => $value) {
            // Skip the known non-bacenta keys
            if (in_array($key, ['_token', 'service_id', 'service_date'])) {
                continue;
            }

            // Ensure key is numeric and value is not null
            if (is_numeric($key) && $value !== null) {
                BusingAttendance::create([
                    'bacenta_id'   => $key,      // key is bacenta_id
                    'bus_count'   => $value,    // value is the count
                    'service_id'   => $serviceId,
                    'service_date' => $serviceDate,
                ]);
            }
        }
        return to_route('attendance.index');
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

    public function busing_home(){
        $bacentas = Bacenta::get();
        $services = Service::get();
        return view('admin.attendance.busing_attendance', compact('bacentas', 'services'));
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
