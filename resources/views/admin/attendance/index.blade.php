@extends('layouts.app')

@section('title', 'Attendance Dashboard')
<style>
    .attendance-card {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        border: 1px solid #e2e8f0;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .attendance-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.08);
    }
    .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.06);
    }
    .chart-container {
        position: relative;
        height: 220px;
        margin: 12px 0;
    }
    .legend-item {
        display: inline-flex;
        align-items: center;
        margin: 3px 6px;
        padding: 2px 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        transition: all 0.2s ease;
        font-size: 12px;
    }
    .legend-item:hover {
        background: #ffffff;
        border-color: #cbd5e1;
        transform: scale(1.02);
    }
    .filter-btn {
        background: linear-gradient(135deg, #64748b 0%, #475569 100%);
        transition: all 0.3s ease;
    }
    .filter-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(71, 85, 105, 0.3);
    }
    .clear-btn {
        background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        transition: all 0.3s ease;
    }
    .clear-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(75, 85, 99, 0.3);
    }
</style>

@section('header')
    Attendance Dashboard
@endsection

@section('content')
    <div class="min-h-screen bg-gray-50">
        <!-- Ultra Compact Hero Section -->
        <div class="bg-white border-b border-gray-200">
            <div class="container mx-auto px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-bold text-gray-900 flex items-center">
                            <i class="mdi mdi-chart-pie mr-2 text-gray-600"></i>
                            Attendance Analytics
                        </h1>
                    </div>
                    <div class="hidden md:flex items-center">
                        <div class="text-center">
                            <p class="text-gray-500 text-xs">Today</p>
                            <p class="text-sm font-semibold text-gray-900">{{ now()->format('M j, Y') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="container mx-auto px-6 py-4">
            <!-- Filter Section -->
            <div class="mb-4 flex flex-wrap gap-2 items-center">
                <button onclick="openModal('modal')" class="filter-btn text-white px-4 py-1 rounded-lg font-medium shadow-md text-xs">
                    <i class="mdi mdi-filter-variant mr-1"></i>
                    Filter
                </button>
                <a href="{{ route('attendance.present-members', ['service_id' => request('service_id', $selectedService->id ?? 'all'), 'service_date' => request('service_date', $serviceDate)]) }}" class="bg-gray-700 text-white px-4 py-1 rounded-lg font-medium shadow-md text-xs">
                    <i class="mdi mdi-account-check mr-1"></i>
                    Members Present
                </a>
                @if(request('service_date') || request('service_id'))
                    <a href="{{ route('attendance.index') }}" class="clear-btn text-white px-4 py-1 rounded-lg font-medium shadow-md text-xs">
                        <i class="mdi mdi-close-circle mr-1"></i>
                        Clear
                    </a>
                @endif
                @if(request('service_date'))
                    <div class="bg-white rounded-lg px-2 py-1 shadow-sm border border-gray-300">
                        <span class="text-gray-700 font-medium text-xs">{{ request('service_date') }}</span>
                    </div>
                @endif
                @if(request('service_id') === 'all')
                    <div class="bg-white rounded-lg px-2 py-1 shadow-sm border border-gray-300">
                        <span class="text-gray-700 font-medium text-xs">All Services</span>
                    </div>
                @elseif(request('service_id') && $selectedService)
                    <div class="bg-white rounded-lg px-2 py-1 shadow-sm border border-gray-300">
                        <span class="text-gray-700 font-medium text-xs">{{ $selectedService->name }}</span>
                    </div>
                @endif
            </div>

            <!-- Ultra Compact Stats Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
                <!-- Chart Card -->
                <div class="lg:col-span-2">
                    <div class="attendance-card rounded-xl p-4 shadow-lg">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h2 class="text-base font-bold text-gray-900">
                                    {{ $selectedService->name ?? 'All Services' }}
                                </h2>
                                <p class="text-gray-600 text-xs">
                                    {{ $serviceDate ? \Carbon\Carbon::parse($serviceDate)->format('l, F j, Y') : 'Select a date' }}
                                </p>
                            </div>
                            <div class="bg-gray-100 rounded-full p-1">
                                <i class="mdi mdi-chart-donut text-lg text-gray-600"></i>
                            </div>
                        </div>

                        @if(!empty($error))
                            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-center">
                                <i class="mdi mdi-alert-circle text-xl text-red-500 mb-1"></i>
                                <p class="text-sm font-semibold text-red-700">{{ $error }}</p>
                            </div>
                        @else
                            <div class="chart-container">
                                <canvas id="attendanceChart"></canvas>
                            </div>
                            <div class="text-center mt-2">
                                <p class="text-sm font-bold text-gray-800">Average: <span id="averageValue">{{ $average ?? '0.0' }}</span></p>
                            </div>
                            <div id="chartLegend" class="flex flex-wrap justify-center mt-2"></div>
                        @endif
                    </div>
                </div>

                <!-- Stats Card -->
                <div class="space-y-3">
                    <div class="stat-card rounded-xl p-4 shadow-lg">
                        <div class="flex items-center justify-between mb-2">
                            <div class="bg-gray-100 rounded-full p-1">
                                <i class="mdi mdi-church text-gray-600 text-sm"></i>
                            </div>
                            <div class="text-right">
                                <p class="text-gray-600 text-xs font-medium">Total Bacentas</p>
                                <p class="text-lg font-bold text-gray-900">{{ $totalBacenta ?? 0 }}</p>
                            </div>
                        </div>
                        <div class="border-t border-gray-200 pt-2">
                            <h3 class="text-sm font-semibold text-gray-900 mb-1">Bacenta Attendance</h3>
                            @if($membershipAttendance)
                                <p class="text-base font-bold text-gray-900">{{ $membershipAttendance }}</p>
                                <p class="text-xs text-gray-600">Members present</p>
                            @else
                                <p class="text-gray-500 text-xs">No Bacenta Service Recorded Yet</p>
                            @endif
                        </div>
                    </div>

                    <!-- Bacenta Attendance Breakdown -->
                    <div class="stat-card rounded-xl p-4 shadow-lg">
                        <h3 class="text-sm font-semibold text-gray-900 mb-2 flex items-center">
                            <i class="mdi mdi-home-group mr-1 text-gray-600"></i>
                            Bacenta Attendance
                        </h3>
                        @if($allBacenta && $allBacenta->count() > 0)
                            <div class="space-y-1 max-h-32 overflow-y-auto">
                                @forelse ($allBacenta->take(5) as $item)
                                    <div class="flex justify-between items-center p-1 bg-gray-50 rounded">
                                        <div class="flex-1">
                                            <span class="text-gray-700 font-medium text-xs truncate">{{ $item->bacenta_name }}</span>
                                        </div>
                                        <div class="bg-gray-700 text-white rounded-full w-5 h-5 flex items-center justify-center font-bold text-xs ml-2">
                                            {{ $item->attendance }}
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-gray-500 text-xs text-center py-2">No bacenta data available</p>
                                @endforelse
                                @if($allBacenta->count() > 5)
                                    <div class="text-center pt-1">
                                        <span class="text-gray-500 text-xs">+{{ $allBacenta->count() - 5 }} more</span>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="text-center py-4">
                                <i class="mdi mdi-home-group text-lg text-gray-300 mb-1"></i>
                                <p class="text-gray-500 text-xs">No bacenta data available</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Modal -->
        <div id="modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 hidden p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4 rounded-t-xl">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-white flex items-center">
                            <i class="mdi mdi-filter-variant mr-2 text-xl"></i>
                            Filter Attendance
                        </h3>
                        <button onclick="closeModal('modal')" class="text-white/80 hover:text-white transition-colors">
                            <i class="mdi mdi-close text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="p-6">
                    @if ($errors->any())
                        <div class="mb-4 p-4 rounded-lg border-l-4 bg-red-50 border-red-500 text-red-700">
                            <div class="flex items-center">
                                <i class="mdi mdi-alert-circle mr-2"></i>
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('attendance.index') }}" method="get" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Service</label>
                            <div class="relative">
                                <select name="service_id"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors appearance-none">
                                    <option value="all" @selected(request('service_id') === 'all')>All Services</option>
                                    @foreach($services as $service)
                                        <option value="{{ $service->id }}" @selected(request('service_id') !== 'all' && (string) request('service_id', $selectedService->id ?? '') === (string) $service->id)>
                                            {{ $service->name }}
                                        </option>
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
                                <input type="date" name="service_date"
                                       value="{{ request('service_date', $serviceDate) }}"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors">
                                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
                                    <i class="mdi mdi-calendar text-gray-400"></i>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200 font-medium">
                                <i class="mdi mdi-check mr-2"></i>
                                Apply Filter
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

            var chartCanvas = document.getElementById('attendanceChart');

            if (chartCanvas) {
                var ctx = chartCanvas.getContext('2d');

                const attendanceData = [{{ $ushersHeadcount->headcount ?? 0 }}, {{ $busingAttendace ?? 0 }}, {{ $membershipAttendance ?? 0 }}];
                const average = (attendanceData.reduce((a, b) => a + b, 0) / attendanceData.length).toFixed(1);

                document.getElementById('averageValue').textContent = average;

                var attendanceChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Ushers', 'Busing', 'Membership'],
                        datasets: [{
                            data: attendanceData,
                            backgroundColor: ['#6366f1', '#06b6d4', '#10b981'],
                            borderWidth: 0,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutoutPercentage: 70,
                        rotation: -Math.PI,
                        circumference: Math.PI,
                        layout: {
                            padding: 10
                        },
                        legend: {
                            display: false
                        },
                        tooltips: {
                            backgroundColor: 'rgba(0,0,0,0.8)',
                            xPadding: 8,
                            yPadding: 8,
                            cornerRadius: 4,
                            titleFontSize: 12,
                            titleFontStyle: 'bold',
                            bodyFontSize: 11
                        }
                    }
                });

                var legendContainer = document.getElementById("chartLegend");
                legendContainer.innerHTML = attendanceChart.data.labels
                    .map((label, i) => `
                    <div class="legend-item">
                        <span style="width: 10px; height: 10px; border-radius: 50%; background-color: ${attendanceChart.data.datasets[0].backgroundColor[i]}; margin-right: 4px; display: inline-block;"></span>
                        <span style="font-size: 11px; font-weight: 500; color: #374151;">${label}: ${attendanceChart.data.datasets[0].data[i]}</span>
                    </div>
                `)
                    .join("");
            }
        </script>
    </div>

@endsection
