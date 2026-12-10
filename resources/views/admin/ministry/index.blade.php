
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

    .status-badge {
        @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium;
    }

    .status-active {
        @apply bg-green-100 text-green-800 border border-green-200;
    }

    .status-inactive {
        @apply bg-red-100 text-red-800 border border-red-200;
    }

    .action-btn {
        @apply inline-flex items-center space-x-2 px-3 py-1.5 text-sm font-medium rounded-md transition-all duration-200;
    }

    .edit-btn {
        @apply bg-gray-600 text-white hover:bg-gray-700 shadow-sm hover:shadow-md;
    }
</style>

@section('title', 'Ministries')

@section('header')
    Ministries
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
                    <h1 class="text-2xl font-bold text-gray-900">Ministry Management</h1>
                    <p class="text-gray-600 mt-1">Manage and view all ministries</p>
                </div>
                <!-- Add New Ministry Button -->
                <button onclick="openModal('modal')"
                        class="inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-gray-600 to-gray-700 text-white font-medium rounded-lg hover:from-gray-700 hover:to-gray-800 transition-all duration-200 shadow-md hover:shadow-lg transform hover:scale-105">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add Ministry</span>
                </button>
            </div>

            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="bg-white/20 p-2 rounded-lg">
                                <i class="mdi mdi-church text-white text-xl"></i>
                            </div>
                            <h3 class="text-white text-lg font-semibold">Ministries List</h3>
                        </div>
                        <div class="text-white/80 text-sm">
                            {{ $ministries->total() }} Total Ministries
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">S/N</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Ministry Name</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Description</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Members</th>
                                <th class="text-left py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Status</th>
                                <th class="text-center py-3 px-4 font-semibold text-gray-700 text-sm uppercase tracking-wider">Actions</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                            @forelse($ministries as $ministry)
                                <tr class="hover:bg-gray-50 transition-colors duration-150">
                                    <td class="py-3 px-4 text-sm text-gray-600 font-medium">{{ $loop->index + $ministries->firstItem() }}</td>
                                    <td class="py-3 px-4 text-sm font-medium text-gray-900">{{ $ministry->name }}</td>
                                    <td class="py-3 px-4 text-sm text-gray-600">{{ $ministry->description }}</td>
                                    <td class="py-3 px-4">
                                        <a href="{{ route('ministry.member', $ministry->id) }}" class="inline-flex items-center px-3 py-1 rounded-md bg-gray-100 text-gray-700 text-sm font-semibold hover:bg-gray-700 hover:text-white transition-colors duration-200">
                                            {{ $ministry->members_count }} {{ $ministry->members_count === 1 ? 'member' : 'members' }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($ministry->status)
                                            <span class="status-badge status-active">
                                        <i class="mdi mdi-check-circle mr-1 text-xs"></i>
                                        Active
                                    </span>
                                        @else
                                            <span class="status-badge status-inactive">
                                        <i class="mdi mdi-close-circle mr-1 text-xs"></i>
                                        Inactive
                                    </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button onclick="openModal('editModal')"
                                                class="action-btn edit-btn"
                                                data-id="{{ $ministry->id }}"
                                                data-name="{{ $ministry->name }}"
                                                data-description="{{ $ministry->description }}"
                                                data-status="{{ $ministry->status }}"
                                                id="editBtn">
                                            <i class="mdi mdi-account-edit text-xs"></i>
                                            <span>Edit</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center">
                                        <div class="flex flex-col items-center space-y-3">
                                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center">
                                                <i class="mdi mdi-church-outline text-gray-400 text-2xl"></i>
                                            </div>
                                            <p class="text-gray-500 font-medium">No Ministries Added Yet</p>
                                            <p class="text-gray-400 text-sm">Start by adding your first ministry</p>
                                            <button onclick="openModal('modal')"
                                                    class="mt-2 inline-flex items-center space-x-2 px-4 py-2 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200">
                                                <i class="mdi mdi-plus"></i>
                                                <span>Add First Ministry</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 flex items-center justify-between">
                        <div class="text-sm text-gray-600">
                            Showing {{ $ministries->firstItem() }} to {{ $ministries->lastItem() }} of {{ $ministries->total() }} ministries
                        </div>
                        {{ $ministries->links('pagination::tailwind') }}
                    </div>
                </div>
            </div>
        </section>
    </div>
    <!-- Modal (Hidden by Default) -->
    <div id="modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 hidden">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-white flex items-center">
                        <i class="mdi mdi-plus-circle mr-2 text-xl"></i>
                        Add New Ministry
                    </h3>
                    <button onclick="closeModal('modal')" class="text-white/80 hover:text-white transition-colors">
                        <i class="mdi mdi-close text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="p-6">
                <form action="{{ route('ministry.addEdit') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ministry Name</label>
                        <input type="text" name="name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ministry Description</label>
                        <textarea name="description" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors resize-none" rows="4" placeholder="Enter ministry description..."></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" name="status">
                            <option disabled selected value="">-- Select an Option --</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <!-- Submit Button -->
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200 font-medium">
                            <i class="mdi mdi-check mr-2"></i>
                            Add Ministry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="editModal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 hidden">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md mx-4 transform transition-all">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-white flex items-center">
                        <i class="mdi mdi-pencil-circle mr-2 text-xl"></i>
                        Edit Ministry
                    </h3>
                    <button onclick="closeModal('editModal')" class="text-white/80 hover:text-white transition-colors">
                        <i class="mdi mdi-close text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Edit Modal Body -->
            <div class="p-6">
                <form action="{{ route('ministry.addEdit') }}" method="POST" class="space-y-4">
                    @csrf
                    <input name="id" id="id" hidden>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ministry Name</label>
                        <input type="text" name="name" id="name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Ministry Description</label>
                        <textarea id="description" name="description" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors resize-none" rows="4" placeholder="Enter ministry description..."></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" name="status">
                            <option disabled selected value="">-- Select an Option --</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <!-- Submit Button -->
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200 font-medium">
                            <i class="mdi mdi-check mr-2"></i>
                            Update Ministry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection
<!-- JavaScript for Modal -->
<script>
    function openModal(modal) {
        let tmodal = document.getElementById(`${modal}`);
        tmodal.classList.remove('hidden');
    }

    function closeModal(modal) {
        let tModal = document.getElementById(`${modal}`);
        tModal.classList.add('hidden');
    }

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".editBtn").forEach((button) => {
            button.addEventListener("click", (e) => {
                const modal = document.getElementById("editModal");
                const data = e.currentTarget.dataset;

                modal.querySelector("#id").value = data.id || "";
                modal.querySelector("#name").value = data.name || "";
                modal.querySelector("#description").value = data.description || "";

                modal.querySelector('select[name="status"]').value = data.status || "";
            });
        });
    });

</script>
