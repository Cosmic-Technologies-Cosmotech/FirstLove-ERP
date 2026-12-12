<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Ministry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MinistryController extends Controller
{
    public function index(Request $request)
    {
        $ministries = Ministry::with('leader')->withCount('members')->orderBy('name')->paginate(12)->withQueryString();
        $editing = $request->filled('edit') ? Ministry::findOrFail($request->integer('edit')) : null;
        $selectedLeader = $editing?->members()->find(old('leader_id', $editing?->leader_id));
        $activeCount = Ministry::where('status', true)->count();

        return view('admin.ministry.index', compact('ministries', 'editing', 'activeCount', 'selectedLeader'));
    }

    public function members($id)
    {
        $ministry = Ministry::findOrFail($id);
        $members = Member::where('ministry', $id)->with(['fellowship', 'bacenta'])->paginate(20);

        return view('admin.ministry.members', compact('members', 'ministry'));
    }

    public function addEdit(Request $request)
    {
        $request->validate(['id' => ['nullable', 'integer', 'exists:ministries,id']]);
        $ministry = $request->filled('id') ? Ministry::findOrFail($request->integer('id')) : new Ministry();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('ministries', 'name')->ignore($ministry->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'boolean'],
        ]);
        $account = $request->validate([
            'leader_id' => ['nullable', 'integer', Rule::exists('members', 'id')->where('ministry', $ministry->id ?? 0)],
            'username' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('ministries', 'username')->ignore($ministry->id)],
            'password' => [($request->filled('username') && !$ministry->password) ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
        ]);
        if ($request->filled('password') && !$request->filled('username')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['username' => 'Set a username when creating a password.']);
        }
        $ministry->fill($data);
        $ministry->forceFill(['leader_id' => $account['leader_id'] ?? null, 'username' => $account['username'] ?? null]);
        if (!empty($account['password'])) $ministry->password = \Illuminate\Support\Facades\Hash::make($account['password']);
        $ministry->save();

        return to_route('ministry.index')->with('success', 'Sonta saved successfully.');
    }
}
