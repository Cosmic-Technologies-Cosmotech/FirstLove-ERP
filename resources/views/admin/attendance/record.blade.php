@extends('layouts.app')

@section('title', 'Attendance Records')

<style>
    .attendance-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }
    .attendance-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.06);
    }
</style>

@section('header')
    Attendance Records
@endsection

@section('content')
    <div class="min-h-screen bg-gray-50">
        <!-- Ultra Compact Hero Section -->
        <div class="bg-white border-b border-gray-200">
            <div class="container mx-auto px-6 py-4">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold text-gray-900 flex items-center">
                        <i class="mdi mdi-church mr-2 text-gray-600"></i>
                        Attendance Records
                    </h1>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="container mx-auto px-6 py-4">
            @if ($errors->any())
                <div class="mb-4 p-3 rounded-lg border-l-4 bg-red-50 border-red-500 text-red-700">
                    <div class="flex items-center">
                        <i class="mdi mdi-alert-circle mr-2"></i>
                        <ul class="list-disc list-inside text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="attendance-card rounded-xl p-4 shadow-lg">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Sunday Attendance</h2>
                        <p class="text-gray-600 text-xs">View and record attendance data for Sunday services</p>
                    </div>
                    <div class="bg-gray-100 rounded-full p-1">
                        <i class="mdi mdi-calendar text-lg text-gray-600"></i>
                    </div>
                </div>

                <div class="bg-gray-50 rounded-lg border border-gray-200 overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-700 border-b border-gray-600">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-white uppercase tracking-wider">Attendance Type</th>
                            @foreach ($headcounts as $sunday)
                                <th class="px-3 py-2 text-left text-xs font-medium text-white uppercase tracking-wider">{{ \Carbon\Carbon::parse($sunday->service_date)->format('M d, Y') }}</th>
                            @endforeach
                            <th class="px-3 py-2 text-left text-xs font-medium text-white uppercase tracking-wider">Action</th>
                        </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-3 py-2 text-sm font-medium text-gray-900 bg-gray-50">Usher's Headcount</td>
                            @foreach ($headcounts as $sunday)
                                <td class="px-3 py-2 text-sm text-gray-900 bg-gray-50">{{ $sunday->headcount }}</td>
                            @endforeach
                            <td class="px-3 py-2 bg-gray-50">
                                <button onclick="openModal('modal')" class="bg-gray-600 text-white px-3 py-1 rounded-lg font-medium shadow-md text-xs hover:bg-gray-700 transition-colors duration-200">
                                    <i class="mdi mdi-plus mr-1"></i>
                                    Record
                                </button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Record Modal -->
        <div id="modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 hidden p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4 rounded-t-xl">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-white flex items-center">
                            <i class="mdi mdi-plus-circle mr-2 text-xl"></i>
                            Record Attendance
                        </h3>
                        <button onclick="closeModal('modal')" class="text-white/80 hover:text-white transition-colors">
                            <i class="mdi mdi-close text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="p-6">
                    <form action="{{ route('attendance.headcount') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Service</label>
                            <div class="relative">
                                <select name="service_id" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors appearance-none">
                                    <option disabled selected value="">-- Select an Option --</option>
                                    @foreach($services as $service)
                                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                                    @endforeach
                                </select>
                                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
                                    <i class="mdi mdi-chevron-down text-gray-400"></i>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Service Date</label>
                            <div class="relative">
                                <input type="date" name="service_date" required
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors">
                                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
                                    <i class="mdi mdi-calendar text-gray-400"></i>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Count</label>
                            <div class="relative">
                                <input type="number" name="headcount" required
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors"
                                       placeholder="Enter headcount">
                                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
                                    <i class="mdi mdi-counter text-gray-400"></i>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200 font-medium">
                                <i class="mdi mdi-check mr-2"></i>
                                Submit
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function openModal(modal) {
                let tmodal = document.getElementById(`${modal}`);
                tmodal.classList.remove('hidden');
            }

            function closeModal(modal) {
                let tModal = document.getElementById(`${modal}`);
                tModal.classList.add('hidden');
            }
        </script>
    </div>

@endsection