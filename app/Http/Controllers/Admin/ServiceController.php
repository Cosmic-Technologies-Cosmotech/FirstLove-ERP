<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $services = Service::orderByDesc('sunday_service')->orderBy('name')->paginate(12)->withQueryString();
        $editing = $request->filled('edit') ? Service::findOrFail($request->integer('edit')) : null;
        $sundayService = Service::where('sunday_service', true)->first();

        return view('admin.service.index', compact('services', 'editing', 'sundayService'));
    }

    public function addEdit(Request $request)
    {
        $request->validate(['id' => ['nullable', 'integer', 'exists:services,id']]);
        $service = $request->filled('id') ? Service::findOrFail($request->integer('id')) : new Service();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('services', 'name')->ignore($service->id)],
            'is_special' => ['required', 'boolean'],
            'bacenta_level' => ['required', 'boolean'],
            'sunday_service' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($service, $data) {
            $service->fill($data)->save();
            if ($data['sunday_service']) {
                Service::where('id', '!=', $service->id)->update(['sunday_service' => false]);
            }
        });

        return to_route('service.index')->with('success', 'Service saved successfully.');
    }
}
