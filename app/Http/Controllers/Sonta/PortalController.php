<?php
namespace App\Http\Controllers\Sonta;

use App\Http\Controllers\Controller;
use App\Models\{Member, Ministry, Service, SontaMinistration};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function overview()
    {
        $sonta = auth('sonta')->user();
        $members = $sonta->members()->with(['bacenta', 'fellowship'])->orderBy('first_name')->orderBy('id')->paginate(20);
        $shepherds = $sonta->members()->where('is_shepherd', true)->count();
        $reports = SontaMinistration::with('service')->where('ministry_id', $sonta->id)->orderByDesc('service_date')->limit(5)->get();
        return view('sonta.overview', compact('sonta', 'members', 'shepherds', 'reports'));
    }

    public function register(Request $request)
    {
        $data = $request->validate(['service_id' => ['nullable', 'integer', 'exists:services,id'], 'service_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $sonta = auth('sonta')->user();
        $services = Service::orderByDesc('sunday_service')->orderBy('name')->get();
        $serviceId = $data['service_id'] ?? $services->first()?->id;
        $date = $data['service_date'] ?? now()->toDateString();
        $report = SontaMinistration::where('ministry_id', $sonta->id)->where('service_id', $serviceId)->whereDate('service_date', $date)->first();
        $members = $sonta->members()->with(['bacenta', 'fellowship'])->orderBy('first_name')->orderBy('id')->get();
        $selected = collect(old('member_ids', $report?->member_ids ?? []))->map(fn ($id) => (int) $id);
        $preservedCount = collect($report?->member_ids ?? [])->diff($members->pluck('id'))->count();
        return view('sonta.register', compact('sonta', 'services', 'serviceId', 'date', 'report', 'members', 'selected', 'preservedCount'));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'service_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'revision' => ['required', 'integer', 'min:0'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'distinct'],
            'complete_register' => ['required', 'accepted'],
        ]);
        $sontaId = auth('sonta')->id();
        DB::transaction(function () use ($data, $sontaId) {
            Ministry::whereKey($sontaId)->lockForUpdate()->firstOrFail();
            $currentIds = Member::where('ministry', $sontaId)->lockForUpdate()->pluck('id');
            $report = SontaMinistration::where('ministry_id', $sontaId)->where('service_id', $data['service_id'])->whereDate('service_date', $data['service_date'])->lockForUpdate()->first();
            if ((int) ($report?->revision ?? 0) !== (int) $data['revision']) {
                throw ValidationException::withMessages(['revision' => 'This register has changed. Reload the page before saving.']);
            }
            $selected = collect($data['member_ids'] ?? [])->map(fn ($id) => (int) $id);
            if ($selected->diff($currentIds)->isNotEmpty()) {
                throw ValidationException::withMessages(['member_ids' => 'Only members currently assigned to your Sonta can be marked. Reload the register.']);
            }
            // Preserve historical ministry by people who have since moved to another Sonta.
            $preserved = collect($report?->member_ids ?? [])->diff($currentIds);
            $report ??= new SontaMinistration(['ministry_id' => $sontaId, 'service_id' => $data['service_id'], 'service_date' => $data['service_date']]);
            $report->fill(['member_ids' => $selected->merge($preserved)->unique()->values()->all(), 'revision' => (int) $data['revision'] + 1])->save();
        });
        return to_route('sonta.register', ['service_id' => $data['service_id'], 'service_date' => $data['service_date']])->with('success', 'Ministry register saved.');
    }
}
