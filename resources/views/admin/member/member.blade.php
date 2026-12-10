@extends('layouts.app')
<style>
    /* Custom styles for better table appearance */
    .pagination {
        display: flex;
        gap: 0.25rem;
    }

    .pagination .page-item {
        @apply border border-gray-300 rounded-md;
    }

    .pagination .page-item.active .page-link {
        @apply bg-gray-600 text-white border-gray-600;
    }

    .pagination .page-link {
        @apply px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors duration-150;
    }

    .member-avatar {
        @apply w-8 h-8 rounded-full flex items-center justify-center text-white text-sm font-semibold;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        transition: all 0.2s ease;
    }

    .member-avatar:hover {
        transform: scale(1.1);
        box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3);
    }

    .fellowship-badge {
        @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200;
    }

    .ministry-badge {
        @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200;
    }

    .phone-display {
        @apply inline-flex items-center text-sm text-gray-600;
    }
</style>
@section('title', 'Members')

@section('header')
    Members
@endsection

@section('content')
    <!-- Content Section -->

    <div id="app">
        <section class="is-title-bar">
            <div
                    class="flex flex-col md:flex-row items-center justify-between space-y-6 md:space-y-0"
            >
                <ul>
                    <li>Admin</li>
                    <li>{{ $pageTitle }}</li>
                </ul>
            </div>
        </section>
        <section class="section main-section">
            @if ($errors->any())
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li class="text-sm">{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Members Management</h1>
                    <p class="text-gray-600 mt-1">Manage and view all fellowship members</p>
                </div>
                <!-- Add New Member Button -->
                <a href="{{ route('member.create') }}"
                   class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-gray-600 to-gray-700 text-white font-medium rounded-lg hover:from-gray-700 hover:to-gray-800 transition-all duration-200 shadow-md hover:shadow-lg transform hover:scale-105">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add New Member</span>
                </a>
            </div>

            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="bg-white/20 p-2 rounded-lg">
                                <i class="mdi mdi-account-multiple text-white text-xl"></i>
                            </div>
                            <h3 class="text-white text-lg font-semibold">Members List</h3>
                        </div>
                        <div class="text-white/80 text-sm">
                            {{ $members->total() }} Total Members
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">S/N</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Name</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Phone</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">School</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Fellowship</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Ministry</th>
                                <th class="text-center py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Actions</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                            @forelse($members as $member)
                                <tr class="hover:bg-gray-50 transition-colors duration-150">
                                    <td class="py-3 px-4 text-sm text-gray-600 font-medium">{{ $loop->index + $members->firstItem() }}</td>
                                    <td class="py-3 px-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $member->first_name }} {{ $member->last_name }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="phone-display">
                                            <i class="mdi mdi-phone mr-2 text-gray-400"></i>
                                            {{ $member->phone }}
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-sm text-gray-600">{{ $member->school ?: 'Not specified' }}</td>
                                    <td class="py-3 px-4">
                              <span class="fellowship-badge">
                                {{ $member->bacenta->bacenta_name }}
                              </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($member->fellowship)
                                            <span class="ministry-badge">
                                  {{ $member->fellowship->name }}
                                </span>
                                        @else
                                            <span class="text-sm text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <a href="{{ route('member.details', ['id' => $member->id]) }}"
                                           class="inline-flex items-center space-x-2 px-4 py-2 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200 shadow-sm hover:shadow-md">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125Z" />
                                            </svg>
                                            <span>View</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center">
                                        <div class="flex flex-col items-center space-y-3">
                                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                                <i class="mdi mdi-account-multiple-outline text-gray-400 text-2xl"></i>
                                            </div>
                                            <p class="text-gray-500 font-medium">No Members Added Yet</p>
                                            <p class="text-gray-400 text-sm">Start by adding your first member</p>
                                            <a href="{{ route('member.create') }}" class="mt-2 inline-flex items-center space-x-2 px-4 py-2 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200">
                                                <i class="mdi mdi-plus"></i>
                                                <span>Add First Member</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 flex items-center justify-between">
                        <div class="text-sm text-gray-600">
                            Showing {{ $members->firstItem() }} to {{ $members->lastItem() }} of {{ $members->total() }} members
                        </div>
                        {{ $members->links('pagination::tailwind') }}
                    </div>
                </div>
            </div>
        </section>
    </div>

@endsection

