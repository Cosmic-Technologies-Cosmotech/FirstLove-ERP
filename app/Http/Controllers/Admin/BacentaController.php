<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bacenta;
use App\Models\Member;
use App\Models\Service;
use App\Services\BacentaInsights;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class BacentaController extends Controller
{
    public function index(Request $request)
    {
        $bacentas = Bacenta::with('leader')->withCount('members')->orderBy('bacenta_name')->paginate(12)->withQueryString();
        $leaders = collect();
        $editing = $request->filled('edit') ? Bacenta::findOrFail($request->integer('edit')) : null;
        $selectedLeader = Member::find(old('bacenta_leader_id', $editing?->bacenta_leader_id));
        $activeCount = Bacenta::where('is_active', true)->count();

        return view('admin.bacenta.bacenta_list', compact('bacentas', 'leaders', 'editing', 'activeCount', 'selectedLeader'));
    }

    public function eachBacentaMember(Request $request, $id)
    {
        $members = Member::where('bacenta_id', $id)->with(['fellowship', 'bacenta'])->orderBy('first_name')->paginate(20);
        $bacentaName = Bacenta::findOrFail($id);

        return view('admin.bacenta.member', compact('members', 'bacentaName'));
    }

    public function overview($id, BacentaInsights $insights)
    {
        $bacenta = Bacenta::with('leader')->withCount('members')->findOrFail($id);
        return view('admin.bacenta.overview', ['bacenta' => $bacenta, 'selectedLeader' => $bacenta->members()->find(old('bacenta_leader_id', $bacenta->bacenta_leader_id))] + $insights->build($bacenta));
    }

    public function assignLeader(Request $request, $id)
    {
        $bacenta = Bacenta::findOrFail($id);
        $data = $request->validate(['bacenta_leader_id' => ['nullable', 'integer', Rule::exists('members', 'id')->where('bacenta_id', $bacenta->id)]]);
        $bacenta->forceFill(['bacenta_leader_id' => $data['bacenta_leader_id'] ?? null])->save();
        return to_route('bacenta.overview', $id)->with('success', 'Bacenta leader updated.');
    }

    public function compare(Request $request, BacentaInsights $insights)
    {
        $data = $request->validate([
            'bacenta_a' => ['nullable', 'integer', 'exists:bacentas,id'],
            'bacenta_b' => ['nullable', 'integer', 'different:bacenta_a', 'exists:bacentas,id'],
        ]);
        $bacentas = Bacenta::orderBy('bacenta_name')->get();
        $first = !empty($data['bacenta_a']) ? Bacenta::with('leader')->findOrFail($data['bacenta_a']) : null;
        $second = !empty($data['bacenta_b']) ? Bacenta::with('leader')->findOrFail($data['bacenta_b']) : null;
        $comparison = $first && $second ? $insights->compare($first, $second) : ['first' => null, 'second' => null];
        return view('admin.bacenta.compare', ['bacentas' => $bacentas] + $comparison);
    }

    public function addEdit(Request $request)
    {
        $request->validate(['id' => ['nullable', 'integer', 'exists:bacentas,id']]);
        $bacenta = $request->filled('id') ? Bacenta::findOrFail($request->integer('id')) : new Bacenta();
        $data = $request->validate([
            'bacenta_name' => ['required', 'string', 'max:255'],
            'bacenta_leader_id' => ['nullable', 'integer', 'exists:members,id'],
            'location' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'username' => ['required', 'string', 'max:255', Rule::unique('bacentas', 'username')->ignore($bacenta->id)],
            'password' => [$bacenta->exists ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);

        $password = $data['password'] ?? null;
        unset($data['password']);
        $bacenta->forceFill($data);
        if ($password !== null && $password !== '') {
            $bacenta->password = Hash::make($password);
        }
        $bacenta->save();

        return to_route('bacenta.index')->with('success', 'Bacenta saved successfully.');
    }
}
