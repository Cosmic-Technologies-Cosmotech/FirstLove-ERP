<?php

namespace App\Http\Controllers\Admin;

use App\Services\MemberPhoto;
use App\Services\MemberAttendanceHistory;
use App\Services\MemberTransfers;
use App\Models\MemberTransfer;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Bacenta;
use App\Models\Ministry;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function shepherds(Request $request)
    {
        $data = $request->validate(['bacenta_id' => ['nullable', 'integer', 'exists:bacentas,id']]);
        $members = Member::with(['bacenta', 'fellowship'])->where('is_shepherd', true)
            ->when($data['bacenta_id'] ?? null, fn ($query, $id) => $query->where('bacenta_id', $id))
            ->orderBy('first_name')->paginate(20)->withQueryString();
        $bacentas = Bacenta::orderBy('bacenta_name')->get();
        $totalShepherds = Member::where('is_shepherd', true)->count();
        return view('admin.member.shepherds', compact('members', 'bacentas', 'totalShepherds'));
    }

    public function shepherd(Request $request, $id)
    {
        $data = $request->validate(['is_shepherd' => ['required', 'boolean']]);
        Member::findOrFail($id)->update($data);
        return to_route('member.details', $id)->with('success', 'Shepherd status updated.');
    }

    public function search(Request $request, \App\Services\MemberSearch $search)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'ministry_id' => ['nullable', 'integer', 'exists:ministries,id'], 'bacenta_id' => ['nullable', 'integer', 'exists:bacentas,id']]);
        return response()->json($search->search($data['q'] ?? '', isset($data['bacenta_id']) ? (int) $data['bacenta_id'] : null, isset($data['ministry_id']) ? (int) $data['ministry_id'] : null));
    }

    public function index()
    {
        $members = Member::with(['bacenta', 'fellowship'])->orderBy('first_name')->paginate(20);
        $pageTitle = "Members";
        return view('admin.member.member', compact('members', 'pageTitle'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $bacentas = Bacenta::where('is_active', 1)->get();
        $ministries = Ministry::where('status', true)->get();
        return view('admin.member.create', compact('bacentas', 'ministries'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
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
    
        return redirect()->route('member.index')->with('success', 'Member created successfully.');
    }
    

    /**
     * Display the specified resource.
     */
    public function show(Member $member)
    {
        return view('members.show', compact('member'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $member = Member::with(['bacenta', 'fellowship'])->findOrFail($id);
        $bacentas = Bacenta::orderBy('bacenta_name')->get();
        $ministries = Ministry::orderBy('name')->get();
        $attendanceSummary = app(MemberAttendanceHistory::class)->monthSummary($member);
        $transferHistory = MemberTransfer::with(['fromBacenta', 'toBacenta', 'fromMinistry', 'toMinistry', 'bacentaActor', 'adminActor'])->where('member_id', $member->id)->orderByDesc('transferred_at')->paginate(10, ['*'], 'transfers_page');

        return view('admin.member.details', compact('member', 'bacentas', 'ministries', 'attendanceSummary', 'transferHistory'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id, MemberTransfers $transfers)
    {
        $member = Member::findOrFail($id);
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

        $transfers->transfer($member, ['bacenta_id' => $validatedData['bacenta_id'], 'ministry' => $validatedData['ministry'] ?? null], 'web', auth('web')->id(), true);
        unset($validatedData['bacenta_id'], $validatedData['ministry']);
        $member->update($validatedData);
        return redirect()->route('member.details', $member->id)->with('success', 'Member updated successfully.');
    }

    public function transfer(Request $request, $id, MemberTransfers $transfers)
    {
        $member = Member::findOrFail($id);
        $data = $request->validate([
            'bacenta_id' => ['required', 'integer', 'exists:bacentas,id'],
            'ministry' => ['nullable', 'integer', 'exists:ministries,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $transfers->transfer($member, $data, 'web', auth('web')->id());
        return to_route('member.details', $member->id)->with('success', 'Member transfer saved and added to their history.');
    }

    public function change_profile_image(Request $request)
    {
        $data = $request->validateWithBag('photo', [
            'member_id' => ['required', 'integer'],
            'profile_picture' => MemberPhoto::rules(required: true),
        ], MemberPhoto::messages());
        $member = Member::findOrFail($data['member_id']);
        $member->profile_picture = app(MemberPhoto::class)->store($request->file('profile_picture'), 'photo');
        $member->save();

        return to_route('member.details', $member->id)->with('success', 'Member photo updated successfully.');
    }

    public function attendanceLog(Request $request, $id, MemberAttendanceHistory $history)
    {
        $member = Member::with(['bacenta', 'fellowship'])->findOrFail($id);

        return view('admin.member.attendance_log', ['member' => $member] + $history->page($member, $request, true));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member)
    {
        $member->delete();
        return redirect()->route('members.index')->with('success', 'Member deleted successfully.');
    }
}
