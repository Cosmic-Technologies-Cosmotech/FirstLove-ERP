@extends('layouts.app')

@section('title', 'Attendance Log')

@section('header')
    Attendance Log
@endsection

@section('content')
    <div class="min-h-screen bg-gray-50">
        <div class="bg-white border-b border-gray-200">
            <div class="container mx-auto px-6 py-4 flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">{{ $member->first_name }} {{ $member->last_name }}</h1>
                    <p class="text-sm text-gray-500">{{ $member->bacenta->bacenta_name ?? '' }}</p>
                </div>
                <a href="{{ route('member.details', $member->id) }}" class="bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-800">
                    Back to Profile
                </a>
            </div>
        </div>

        <div class="container mx-auto px-6 py-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Member Level This Month</p>
                        <h2 class="text-2xl font-bold text-gray-900">{{ $attendanceSummary['level'] }}</h2>
                        <p class="text-sm text-gray-600">{{ $attendanceSummary['description'] }}</p>
                    </div>
                    <div class="md:w-1/2">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-semibold text-gray-700">{{ $attendanceSummary['attendedServices'] }}/{{ $attendanceSummary['totalServices'] }} services attended</span>
                            <span class="px-3 py-1 rounded-full border text-xs font-semibold {{ $attendanceSummary['badgeClass'] }}">{{ $attendanceSummary['percentage'] }}%</span>
                        </div>
                        <div class="h-4 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full {{ $attendanceSummary['barClass'] }} rounded-full" style="width: {{ $attendanceSummary['percentage'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-200">
                    <h2 class="font-semibold text-gray-900">Attendance History</h2>
                    <p class="text-xs text-gray-500">{{ $attendances->count() }} recorded service{{ $attendances->count() === 1 ? '' : 's' }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full table-fixed">
                        <thead class="bg-gray-700">
                        <tr>
                            <th class="w-3/12 px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Date</th>
                            <th class="w-5/12 px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Service</th>
                            <th class="w-4/12 px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider">Bacenta</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($attendances as $attendance)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ \Carbon\Carbon::parse($attendance->service_date)->format('M j, Y') }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 truncate">{{ $attendance->service->name ?? 'Unknown Service' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 truncate">{{ $attendance->bacenta->bacenta_name ?? '' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-gray-500">No attendance log found for this member.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
