<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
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
    public function index(Request $request) {
        $pageTitle = "Attendance";
        $error = "";

        $services = Service::orderBy('name')->get();
        $sundayService = Service::where('sunday_service', 1)->orderBy('id')->first();
        $bacentaService = Service::where('bacenta_level', 1)->first();
        $selectedService = $sundayService;
        if ($request->input('service_id') === 'all') {
            $selectedService = null;
        } elseif ($request->filled('service_id')) {
            $selectedService = Service::find($request->service_id);
        }

        if (!$request->filled('service_id') && !$sundayService) {
            $error = "No Sunday service has been configured";
        } elseif ($request->filled('service_id') && $request->input('service_id') !== 'all' && !$selectedService) {
            $error = "Selected service not found";
        }

        $serviceDate = $request->filled('service_date')
            ? Carbon::parse($request->service_date)->toDateString()
            : Carbon::now()->startOfWeek(Carbon::SUNDAY)->toDateString();

        $serviceId = $selectedService?->id;

        $totalBacenta = Bacenta::where('is_active', 1)->count();
        $allBacenta = Bacenta::where('is_active', 1)->get();
        $ushersHeadcount = null;
        $busingAttendace = 0;
        $membershipAttendance = 0;

        if (empty($error)) {
            $ushersHeadcountQuery = UsherHeadcount::with('service')->whereDate('service_date', $serviceDate);
            $busingAttendanceQuery = BusingAttendance::whereDate('service_date', $serviceDate);
            $membershipAttendanceQuery = MembershipAttendance::whereDate('service_date', $serviceDate);

            if ($serviceId) {
                $ushersHeadcountQuery->where('service_id', $serviceId);
                $busingAttendanceQuery->where('service_id', $serviceId);
                $membershipAttendanceQuery->where('service_id', $serviceId);
            }

            $ushersHeadcount = (object) ['headcount' => $ushersHeadcountQuery->sum('headcount')];
            $busingAttendace = $busingAttendanceQuery->sum('bus_count');
            $membershipAttendance = $membershipAttendanceQuery->sum('member_count');

            foreach($allBacenta as $each){
                $attendanceQuery = MembershipAttendance::where('bacenta_id', $each->id)
                    ->whereDate('service_date', $serviceDate);

                if ($serviceId) {
                    $attendanceQuery->where('service_id', $serviceId);
                }

                $each['attendance'] = $attendanceQuery->sum('member_count');
            }
        }

        return view('admin.attendance.index', compact('pageTitle', 'ushersHeadcount', 'services', 'sundayService', 'selectedService', 'bacentaService', 'membershipAttendance', 'error', 'busingAttendace', 'serviceDate', 'totalBacenta', 'allBacenta'));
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

    public function presentMembers(Request $request)
    {
        $services = Service::orderBy('name')->get();
        $serviceDate = $request->filled('service_date')
            ? Carbon::parse($request->service_date)->toDateString()
            : Carbon::now()->startOfWeek(Carbon::SUNDAY)->toDateString();

        $selectedService = $request->filled('service_id') && $request->service_id !== 'all'
            ? Service::find($request->service_id)
            : null;

        $attendancesQuery = MembershipAttendance::with(['bacenta', 'service'])
            ->whereDate('service_date', $serviceDate);

        if ($selectedService) {
            $attendancesQuery->where('service_id', $selectedService->id);
        }

        $attendances = $attendancesQuery->orderBy('service_date', 'desc')->get();
        $memberIds = $attendances->flatMap(fn ($attendance) => $attendance->presentMemberIds())->unique()->values();
        $members = Member::with('bacenta')->whereIn('id', $memberIds)->orderBy('first_name')->get();

        return view('admin.attendance.present_members', compact('services', 'serviceDate', 'selectedService', 'attendances', 'members'));
    }
}
