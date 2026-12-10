@extends('layouts.app')

@section('title', 'Attendance')

@section('header')
    Attendance
@endsection

@section('content')
    <div class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 p-4 md:p-6 lg:p-8">
        <!-- Header Section -->
        <div class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-slate-800 mb-2">Mark Attendance</h1>
            <p class="text-slate-600">Record attendance for your bacenta members</p>
            <a href="{{ route('membership.present-members') }}" class="inline-flex items-center mt-3 px-4 py-2 bg-slate-700 text-white rounded-lg hover:bg-slate-800 transition-colors text-sm font-medium">
                <i class="mdi mdi-account-check mr-2"></i>
                Members Who Came
            </a>
        </div>

        @if(session('notify'))
            <div class="mb-6 p-4 rounded-lg border-l-4 {{ session('notify_type') === 'success' ? 'bg-green-50 border-green-500 text-green-700' : 'bg-blue-50 border-blue-500 text-blue-700' }}">
                {{ session('notify') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Attendance Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Total Members</p>
                        <p class="text-2xl font-bold text-slate-800" id="totalCount">0</p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Present</p>
                        <p class="text-2xl font-bold text-green-600" id="presentCount">0</p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Absent</p>
                        <p class="text-2xl font-bold text-red-600" id="absentCount">0</p>
                    </div>
                    <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Attendance Rate</p>
                        <p class="text-2xl font-bold text-amber-600" id="attendancePercentage">0%</p>
                    </div>
                    <div class="w-12 h-12 bg-amber-100 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Form -->
        <form action="{{ route('membership.submit') }}" method="POST" id="attendanceForm" class="space-y-6">
            @csrf

            <!-- Service Selection -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Service Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Service Date</label>
                        <input type="date" name="service_date" id="date" value="{{ date('Y-m-d') }}" required
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Service Type</label>
                        <select name="service_id" required
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="">-- Select Service --</option>
                            @foreach($services as $service)
                                <option value="{{ $service->id }}">{{ $service->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <input type="hidden" name="member_count" id="count" />
                <input type="hidden" name="bacenta_id" value="{{ $bacenta->id }}" />
            </div>

            <!-- Members List -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-slate-800">Select Members Present</h3>
                    <button type="button" onclick="toggleAll(true)"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
                        Select All
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @forelse ($myMembers as $member)
                        <div class="member-card group cursor-pointer" data-member-id="{{ $member->id }}">
                            <div class="flex items-center p-4 bg-slate-50 rounded-lg border-2 border-transparent hover:border-blue-200 transition-all">
                                <div class="flex-shrink-0 mr-3">
                                    @if($member->profile_picture)
                                        <img src="{{ asset($member->profile_picture) }}"
                                             alt="{{ $member->first_name }}"
                                             class="w-12 h-12 rounded-full object-cover border-2 border-white shadow-sm">
                                    @else
                                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-white font-semibold text-lg">
                                            {{ substr($member->first_name, 0, 1) }}{{ substr($member->last_name, 0, 1) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-slate-800 truncate">{{ $member->first_name }} {{ $member->last_name }}</p>
                                    <p class="text-sm text-slate-500 truncate">{{ $member->phone }}</p>
                                </div>
                                <div class="ml-3">
                                    <input type="checkbox" name="user_ids[]" value="{{ $member->id }}"
                                           class="member-checkbox w-5 h-5 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-12">
                            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                </svg>
                            </div>
                            <p class="text-slate-500">No members found</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end">
                <button type="submit"
                        class="px-8 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-medium shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all">
                <span class="flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Submit Attendance
                </span>
                </button>
            </div>
        </form>
    </div>

    <script>
        // Toggle all checkboxes
        function toggleAll(select) {
            const checkboxes = document.querySelectorAll('.member-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = select;
                const card = checkbox.closest('.member-card');
                const cardInner = card.querySelector('.bg-slate-50');
                if (select) {
                    cardInner.classList.remove('bg-slate-50');
                    cardInner.classList.add('bg-green-50', 'border-green-300');
                } else {
                    cardInner.classList.remove('bg-green-50', 'border-green-300');
                    cardInner.classList.add('bg-slate-50');
                }
            });
            updateAttendanceCounts();
        }

        // Update attendance counts
        function updateAttendanceCounts() {
            const checkboxes = document.querySelectorAll('.member-checkbox');
            const total = checkboxes.length;
            const present = Array.from(checkboxes).filter(cb => cb.checked).length;
            const absent = total - present;
            const percentage = total ? Math.round((present / total) * 100) : 0;

            document.getElementById('totalCount').innerText = total;
            document.getElementById('presentCount').innerText = present;
            document.getElementById('count').value = present;
            document.getElementById('absentCount').innerText = absent;
            document.getElementById('attendancePercentage').innerText = percentage + '%';
        }

        // Card click functionality
        document.querySelectorAll('.member-card').forEach(card => {
            card.addEventListener('click', function(e) {
                if (e.target.classList.contains('member-checkbox')) return;

                const checkbox = this.querySelector('.member-checkbox');
                const cardInner = this.querySelector('.bg-slate-50, .bg-green-50');

                checkbox.checked = !checkbox.checked;

                if (checkbox.checked) {
                    cardInner.classList.remove('bg-slate-50');
                    cardInner.classList.add('bg-green-50', 'border-green-300');
                } else {
                    cardInner.classList.remove('bg-green-50', 'border-green-300');
                    cardInner.classList.add('bg-slate-50');
                }

                updateAttendanceCounts();
            });
        });

        // Checkbox change handler
        document.querySelectorAll('.member-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const cardInner = this.closest('.member-card').querySelector('.bg-slate-50, .bg-green-50');

                if (this.checked) {
                    cardInner.classList.remove('bg-slate-50');
                    cardInner.classList.add('bg-green-50', 'border-green-300');
                } else {
                    cardInner.classList.remove('bg-green-50', 'border-green-300');
                    cardInner.classList.add('bg-slate-50');
                }

                updateAttendanceCounts();
            });
        });

        // Initialize counts
        updateAttendanceCounts();
    </script>

@endsection
