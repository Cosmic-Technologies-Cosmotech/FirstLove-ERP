<?php

namespace App\Http\Controllers\Bacenta;

use App\Services\MemberPhoto;
use App\Services\MemberAttendanceHistory;
use App\Services\MemberTransfers;
use App\Models\MemberTransfer;
use App\Models\Bacenta;
use Illuminate\Validation\Rule;
use App\Models\Member;
use App\Models\Ministry;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class MembersController extends Controller
{
    //

    function index() {
        $pageTitle = "Members";

        $bacenta = auth()->guard('bacenta')->user();

        $members = Member::where('bacenta_id', $bacenta->id)->with(['bacenta', 'fellowship'])->orderBy('first_name')->paginate(20);

        return view('bacenta.member.member', compact('pageTitle', 'members'));
    }

    public function shepherd(Request $request, $id)
    {
        $data = $request->validate(['is_shepherd' => ['required', 'boolean']]);
        \Illuminate\Support\Facades\DB::transaction(function () use ($id, $data) {
            $member = Member::where('bacenta_id', auth('bacenta')->id())->lockForUpdate()->findOrFail($id);
            $member->update(['is_shepherd' => $data['is_shepherd']]);
        });
        return to_route('members.detail', $id)->with('success', 'Shepherd status updated.');
    }

    public function shepherds()
    {
        $bacenta = auth('bacenta')->user();
        $members = Member::where('bacenta_id', $bacenta->id)->where('is_shepherd', true)
            ->with(['bacenta', 'fellowship'])->orderBy('first_name')->orderBy('id')->paginate(20);
        return view('bacenta.member.shepherds', compact('members', 'bacenta'));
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
            'profile_picture' => MemberPhoto::rules(),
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
        ], MemberPhoto::messages());

        if ($request->hasFile('profile_picture')) {
            $validatedData['profile_picture'] = app(MemberPhoto::class)->store($request->file('profile_picture'));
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
            'profile_picture' => MemberPhoto::rules(required: true),
        ], MemberPhoto::messages());
        $member = Member::where('bacenta_id', auth()->guard('bacenta')->id())->findOrFail($data['member_id']);
        $member->profile_picture = app(MemberPhoto::class)->store($request->file('profile_picture'), 'photo');
        $member->save();

        return to_route('members.detail', $member->id)->with('success', 'Member photo updated successfully.');
    }

    public function detail($id)
    {
        $member = Member::with(['bacenta', 'fellowship'])->findOrFail($id);
        $bacenta = auth()->guard('bacenta')->user();
        abort_if((int) $member->bacenta_id !== (int) $bacenta->id, 403);
        $ministries = Ministry::orderBy('name')->get();
        $bacentas = Bacenta::where('is_active', true)->orderBy('bacenta_name')->get();
        $attendanceSummary = app(MemberAttendanceHistory::class)->monthSummary($member);
        $transferHistory = MemberTransfer::with(['fromBacenta', 'toBacenta', 'fromMinistry', 'toMinistry', 'bacentaActor', 'adminActor'])->where('member_id', $member->id)->orderByDesc('transferred_at')->paginate(10, ['*'], 'transfers_page');

        return view('bacenta.member.details', compact('member', 'bacenta', 'bacentas', 'ministries', 'attendanceSummary', 'transferHistory'));
    }

    public function attendanceLog(Request $request, $id, MemberAttendanceHistory $history)
    {
        $member = Member::with(['bacenta', 'fellowship'])
            ->where('bacenta_id', auth()->guard('bacenta')->id())->findOrFail($id);

        return view('bacenta.member.attendance_log', ['member' => $member] + $history->page($member, $request, false));
    }

    public function update(Request $request, $id, MemberTransfers $transfers)
    {
        $member = Member::where('bacenta_id', auth()->guard('bacenta')->id())->findOrFail($id);
        $request->merge(['bacenta_id' => auth()->guard('bacenta')->id()]);
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'profile_picture' => MemberPhoto::rules(),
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
        ], MemberPhoto::messages());
    
        // Handle file upload
        if ($request->hasFile('profile_picture')) {
            $validatedData['profile_picture'] = app(MemberPhoto::class)->store($request->file('profile_picture'));
        }
    
        // Ensure boolean fields are properly cast
        $validatedData['speaks_in_tongues'] = $request->boolean('speaks_in_tongues');
        $validatedData['baptized'] = $request->boolean('baptized');
        $validatedData['nbs_certified'] = $request->boolean('nbs_certified');

        $transfers->transfer($member, ['ministry' => $validatedData['ministry'] ?? null], 'bacenta', auth('bacenta')->id(), true);
        unset($validatedData['bacenta_id'], $validatedData['ministry']);
        $member->update($validatedData);
        return redirect()->route('members.detail', $member->id)->with('success', 'Member updated successfully.');
    }

    public function transfer(Request $request, $id, MemberTransfers $transfers)
    {
        $bacentaId = auth('bacenta')->id();
        $member = Member::where('bacenta_id', $bacentaId)->findOrFail($id);
        $data = $request->validate([
            'bacenta_id' => ['required', 'integer', 'exists:bacentas,id'],
            'ministry' => ['nullable', 'integer', 'exists:ministries,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $movedToAnotherBacenta = $transfers->transfer($member, $data, 'bacenta', $bacentaId);
        if ($movedToAnotherBacenta) {
            return to_route('members.index')->with('success', 'Member transferred and added to their history.');
        }
        return to_route('members.detail', $member->id)->with('success', 'Member transfer saved and added to their history.');
    }
}
