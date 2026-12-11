<?php

namespace App\Http\Controllers\Bacenta;

use Carbon\Carbon;
use App\Services\MemberPhoto;
use Illuminate\Validation\Rule;
use App\Models\Member;
use App\Models\Ministry;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\MembershipAttendance;

class MembersController extends Controller
{
    //

    function index() {
        $pageTitle = "Members";

        $bacenta = auth()->guard('bacenta')->user();

        $members = Member::where('bacenta_id', $bacenta->id)->with(['bacenta', 'fellowship'])->orderBy('first_name')->paginate(20);

        return view('bacenta.member.member', compact('pageTitle', 'members'));
    }

    function create() {
        $bacenta = auth()->guard('bacenta')->user();
        $ministries = Ministry::where('status', true)->get();
        return view('bacenta.member.create', compact('bacenta', 'ministries'));
    }

    public function store(Request $request)
    {
        $request->merge(['bacenta_id' => auth()->guard('bacenta')->id()]);
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'profile_picture' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // Validate image if provided
            'dob' => 'nullable|date|before:today',
            'school' => 'nullable|string|max:255',
            'phone' => 'required|string|unique:members,phone|regex:/^([0-9\s\-\+\(\)]*)$/', // Phone format validation
            'whatsapp' => 'nullable|string|regex:/^([0-9\s\-\+\(\)]*)$/', // Optional, validate format
            'address' => 'nullable|string|max:1000',
            'bacenta_id' => 'required|exists:bacentas,id',
            'joined_at' => 'nullable|date|before_or_equal:today',
            'last_visited_at' => 'nullable|date|before_or_equal:today',
            'ministry' => 'nullable|integer|exists:ministries,id',
            'speaks_in_tongues' => 'nullable|boolean',
            'baptized' => 'nullable|boolean',
            'nbs_certified' => 'nullable|boolean',
        ]);

        // Handle file upload
        // This will not work because of hostinger storage link limitation
        //if ($request->hasFile('profile_picture')) {
        //    $validatedData['profile_picture'] = $request->file('profile_picture')->store('profile_pictures', 'public');
        //}

        //makeshift code for top reason
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('profile_pictures'), $filename);
            $validatedData['profile_picture'] = 'profile_pictures/' . $filename;
        }
    
        // Ensure boolean fields are properly cast
        $validatedData['speaks_in_tongues'] = $request->boolean('speaks_in_tongues');
        $validatedData['baptized'] = $request->boolean('baptized');
        $validatedData['nbs_certified'] = $request->boolean('nbs_certified');
    
        Member::create($validatedData);
    
        return redirect()->route('members.index')->with('success', 'Member created successfully.');
    }

    public function change_profile_image(Request $request)
    {
        $data = $request->validateWithBag('photo', [
            'member_id' => ['required', 'integer'],
            'profile_picture' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);
        $member = Member::where('bacenta_id', auth()->guard('bacenta')->id())->findOrFail($data['member_id']);
        $member->profile_picture = app(MemberPhoto::class)->store($request->file('profile_picture'));
        $member->save();

        return to_route('members.detail', $member->id)->with('success', 'Member photo updated successfully.');
    }

    public function detail($id)
    {
        $member = Member::with(['bacenta', 'fellowship'])->findOrFail($id);
        $bacenta = auth()->guard('bacenta')->user();
        abort_if((int) $member->bacenta_id !== (int) $bacenta->id, 403);
        $ministries = Ministry::orderBy('name')->get();
        $attendanceSummary = $this->attendanceSummary($member);

        return view('bacenta.member.details', compact('member', 'bacenta', 'ministries', 'attendanceSummary'));
    }

    public function attendanceLog($id)
    {
        $bacenta = auth()->guard('bacenta')->user();
        $member = Member::with('bacenta')->where('bacenta_id', $bacenta->id)->findOrFail($id);
        $attendances = MembershipAttendance::with(['service', 'bacenta'])
            ->where('bacenta_id', $bacenta->id)
            ->orderBy('service_date', 'desc')
            ->get()
            ->filter(fn ($attendance) => in_array((int) $member->id, $attendance->presentMemberIds(), true));
        $attendanceSummary = $this->attendanceSummary($member);

        return view('bacenta.member.attendance_log', compact('member', 'attendances', 'attendanceSummary'));
    }

    private function attendanceSummary(Member $member): array
    {
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $today = Carbon::today()->toDateString();
        $attendances = MembershipAttendance::with('service')->where('bacenta_id', $member->bacenta_id)
            ->whereBetween('service_date', [$startOfMonth, $today])
            ->get();

        $totalServices = $attendances->count();
        $attendedServices = $attendances
            ->filter(fn ($attendance) => in_array((int) $member->id, $attendance->presentMemberIds(), true))
            ->count();
        $percentage = $totalServices > 0 ? round(($attendedServices / $totalServices) * 100) : 0;

        if ($percentage >= 80) {
            $level = 'Sheep Stage';
            $description = 'Very committed';
            $barClass = 'bg-emerald-500';
            $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } elseif ($percentage >= 50) {
            $level = 'Goat Stage';
            $description = 'Moderately committed';
            $barClass = 'bg-amber-500';
            $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
        } else {
            $level = 'Deer Stage';
            $description = 'Not Committed';
            $barClass = 'bg-red-500';
            $badgeClass = 'bg-red-50 text-red-700 border-red-200';
        }

        $recentAttendance = $attendances->sortByDesc('service_date')->take(4)->values();

        return compact('totalServices', 'attendedServices', 'percentage', 'level', 'description', 'barClass', 'badgeClass', 'recentAttendance');
    }

    public function update(Request $request, $id)
    {
        $member = Member::where('bacenta_id', auth()->guard('bacenta')->id())->findOrFail($id);
        $request->merge(['bacenta_id' => auth()->guard('bacenta')->id()]);
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'profile_picture' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // Validate image if provided
            'dob' => 'nullable|date|before:today',
            'school' => 'nullable|string|max:255',
            'phone' => ['required', 'string', 'max:255', 'regex:/^([0-9\s\-\+\(\)]*)$/', Rule::unique('members', 'phone')->ignore($member->id)],
            'whatsapp' => 'nullable|string|regex:/^([0-9\s\-\+\(\)]*)$/', // Optional, validate format
            'address' => 'nullable|string|max:1000',
            'bacenta_id' => 'required|exists:bacentas,id',
            'joined_at' => 'nullable|date|before_or_equal:today',
            'last_visited_at' => 'nullable|date|before_or_equal:today',
            'ministry' => 'nullable|integer|exists:ministries,id',
            'speaks_in_tongues' => 'nullable|boolean',
            'baptized' => 'nullable|boolean',
            'nbs_certified' => 'nullable|boolean',
        ]);
    
        // Handle file upload
        if ($request->hasFile('profile_picture')) {
            $validatedData['profile_picture'] = app(MemberPhoto::class)->store($request->file('profile_picture'));
        }
    
        // Ensure boolean fields are properly cast
        $validatedData['speaks_in_tongues'] = $request->boolean('speaks_in_tongues');
        $validatedData['baptized'] = $request->boolean('baptized');
        $validatedData['nbs_certified'] = $request->boolean('nbs_certified');

        $member->update($validatedData);
        return redirect()->route('members.detail', $member->id)->with('success', 'Member updated successfully.');
    }
}
