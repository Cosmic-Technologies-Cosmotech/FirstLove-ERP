@extends('layouts.app')

@section('title', 'Busing Attendance')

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
  Busing Attendance
@endsection

@section('content')
  <div class="min-h-screen bg-gray-50">
    <!-- Ultra Compact Hero Section -->
    <div class="bg-white border-b border-gray-200">
      <div class="container mx-auto px-6 py-4">
        <div class="flex items-center">
          <h1 class="text-xl font-bold text-gray-900 flex items-center">
            <i class="mdi mdi-bus mr-2 text-gray-600"></i>
            Busing Attendance
          </h1>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-6 py-4">
      @if(session('error'))
        <div class="mb-4 p-3 rounded-lg border-l-4 bg-red-50 border-red-500 text-red-700">
          <div class="flex items-center">
            <i class="mdi mdi-alert-circle mr-2"></i>
            <p class="text-sm">{{ session('error') }}</p>
          </div>
        </div>
      @endif

      <div class="attendance-card rounded-xl p-4 shadow-lg">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-base font-bold text-gray-900">Number of Members in the Bus</h2>
            <p class="text-gray-600 text-xs">Record bus attendance for all bacentas</p>
          </div>
          <div class="bg-gray-100 rounded-full p-1">
            <i class="mdi mdi-bus text-lg text-gray-600"></i>
          </div>
        </div>

        <form action="{{ route('attendance.busing.submit') }}" method="POST">
          @csrf

          <!-- Service and Date Row -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <!-- Service Dropdown -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Select Service</label>
              <div class="relative">
                <select name="service_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors appearance-none text-sm">
                  <option disabled selected value="">Select a Service</option>
                  @forelse($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                  @empty
                  @endforelse
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
                  <i class="mdi mdi-chevron-down text-gray-400 text-sm"></i>
                </div>
              </div>
            </div>

            <!-- Service Date Picker -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Service Date</label>
              <div class="relative">
                <input type="date" name="service_date" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors text-sm">
                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
                  <i class="mdi mdi-calendar text-gray-400 text-sm"></i>
                </div>
              </div>
            </div>
          </div>

          <!-- Bacenta Table -->
          <div class="mb-4">
            <div class="bg-gray-50 rounded-lg border border-gray-200 overflow-hidden">
              <table class="w-full">
                <thead class="bg-gray-700 border-b border-gray-600">
                <tr>
                  <th class="px-3 py-2 text-left text-xs font-medium text-white uppercase tracking-wider">#</th>
                  <th class="px-3 py-2 text-left text-xs font-medium text-white uppercase tracking-wider">Bacenta Name</th>
                  <th class="px-3 py-2 text-left text-xs font-medium text-white uppercase tracking-wider">Bus Member Count</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($bacentas as $index => $bacenta)
                  <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-3 py-2 text-sm text-gray-900 bg-gray-50">{{ $index + 1 }}</td>
                    <td class="px-3 py-2 text-sm font-medium text-gray-900 bg-gray-50">{{ $bacenta->bacenta_name }}</td>
                    <td class="px-3 py-2 bg-gray-50">
                      <input type="number" name="{{ $bacenta->id }}"
                             class="w-full px-2 py-1 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-gray-500 transition-colors text-sm"
                             placeholder="Enter Busing Number" min="0" required>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="3" class="px-3 py-6 text-center text-gray-500">
                      <i class="mdi mdi-bus text-2xl text-gray-300 mb-2 block"></i>
                      No Bacenta Records Yet
                    </td>
                  </tr>
                @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="flex justify-end">
            <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium shadow-md text-sm hover:bg-gray-700 transition-colors duration-200">
              <i class="mdi mdi-check mr-1"></i>
              Submit Attendance
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

@endsection
