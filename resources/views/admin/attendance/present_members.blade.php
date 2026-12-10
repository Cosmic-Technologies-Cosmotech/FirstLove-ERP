@extends('layouts.app')

@section('title', 'Present Members')

@section('header')
    Present Members
@endsection

@section('content')
    <div class="min-h-screen bg-gray-50">
        <div class="bg-white border-b border-gray-200">
            <div class="container mx-auto px-6 py-4">
                <h1 class="text-xl font-bold text-gray-900 flex items-center">
                    <i class="mdi mdi-account-check mr-2 text-gray-600"></i>
                    Members Who Came
                </h1>
            </div>
        </div>

        <div class="container mx-auto px-6 py-4">
            <form action="{{ route('attendance.present-members') }}" method="get" class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm mb-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Service</label>
                        <select name="service_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="all" @selected(request('service_id') === 'all')>All Services</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}" @selected((string) request('service_id') === (string) $service->id)>
                                    {{ $service->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Service Date</label>
                        <input type="date" name="service_date" value="{{ request('service_date', $serviceDate) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-gray-700 text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-800">
                            Filter
                        </button>
                    </div>
                </div>
            </form>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-gray-900">{{ $selectedService->name ?? 'All Services' }}</h2>
                        <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($serviceDate)->format('l, F j, Y') }}</p>
                    </div>
                    <span class="text-sm font-semibold text-gray-700">{{ $members->count() }} present</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full table-fixed">
                        <thead class="bg-gray-700">
                        <tr>
                            <th class="w-4/12 px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Member</th>
                            <th class="w-3/12 px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Bacenta</th>
                            <th class="w-2/12 px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Phone</th>
                            <th class="w-3/12 px-4 py-3 text-center text-xs font-medium text-white uppercase tracking-wider">Attendance</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($members as $member)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center min-w-0">
                                        @if($member->profile_picture)
                                            <img src="{{ asset($member->profile_picture) }}" alt="{{ $member->first_name }}" class="w-10 h-10 rounded-full object-cover border border-gray-200 flex-shrink-0">
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-gray-700 text-white flex items-center justify-center text-sm font-semibold flex-shrink-0">
                                                {{ substr($member->first_name, 0, 1) }}{{ substr($member->last_name, 0, 1) }}
                                            </div>
                                        @endif
                                        <div class="ml-3 min-w-0">
                                            <p class="text-sm font-semibold text-gray-900 truncate">{{ $member->first_name }} {{ $member->last_name }}</p>
                                            <p class="text-xs text-gray-500 truncate">{{ $member->school }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 truncate">{{ $member->bacenta->bacenta_name ?? '' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 truncate">{{ $member->phone }}</td>
                                <td class="px-4 py-3 text-center">
                                    <a href="{{ route('member.attendance', $member->id) }}" class="inline-flex items-center justify-center gap-1 rounded-lg border border-gray-600 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-700 hover:text-white transition-colors">
                                        <i class="mdi mdi-calendar-check text-sm"></i>
                                        View Log
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">No members recorded for this filter.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
