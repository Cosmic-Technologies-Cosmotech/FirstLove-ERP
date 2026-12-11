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
        $ministries = Ministry::withCount('members')->orderBy('name')->paginate(12)->withQueryString();
        $editing = $request->filled('edit') ? Ministry::findOrFail($request->integer('edit')) : null;
        $activeCount = Ministry::where('status', true)->count();

        return view('admin.ministry.index', compact('ministries', 'editing', 'activeCount'));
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
        $ministry->fill($data)->save();

        return to_route('ministry.index')->with('success', 'Sonta saved successfully.');
    }
}
