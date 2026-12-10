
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

    .members-btn {
        @apply bg-gray-600 text-white hover:bg-gray-700 shadow-sm hover:shadow-md;
    }
</style>

@section('title', 'Bacenta')

@section('header')
    Bacenta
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
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Bacenta Management</h1>
                    <p class="text-gray-600 text-sm mt-0.5">Manage and view all bacentas</p>
                </div>
                <!-- Add New Bacenta Button -->
                <button onclick="openModal('modal')"
                        class="inline-flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-gray-600 to-gray-700 text-white font-medium rounded-lg hover:from-gray-700 hover:to-gray-800 transition-all duration-200 shadow-md hover:shadow-lg transform hover:scale-105">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add Bacenta</span>
                </button>
            </div>

            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-4 py-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="bg-white/20 p-2 rounded-lg">
                                <i class="mdi mdi-church text-white text-xl"></i>
                            </div>
                            <h3 class="text-white text-base font-semibold">Bacentas List</h3>
                        </div>
                        <div class="text-white/80 text-xs">
                            {{ $bacentas->total() }} Total Bacentas
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">S/N</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Bacenta Name</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Leader</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Location</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Status</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Username</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Members</th>
                                <th class="text-center py-2 px-3 font-semibold text-gray-700 text-xs uppercase tracking-wider">Actions</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                            @forelse($bacentas as $bacenta)
                                <tr class="hover:bg-gray-50 transition-colors duration-150">
                                    <td class="py-2 px-3 text-sm text-gray-600 font-medium">{{ $loop->index + $bacentas->firstItem() }}</td>
                                    <td class="py-2 px-3 text-sm font-medium text-gray-900">{{ $bacenta->bacenta_name }}</td>
                                    <td class="py-2 px-3 text-sm text-gray-600">{{ ($bacenta->leader->first_name ?? '') . ' ' . ($bacenta->leader->last_name ?? '') }}</td>
                                    <td class="py-2 px-3 text-sm text-gray-600">{{ $bacenta->location }}</td>
                                    <td class="py-3 px-4">
                                        @if($bacenta->is_active)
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
                                    <td class="py-2 px-3 text-sm text-gray-600">{{ $bacenta->username }}</td>
                                    <td class="py-3 px-4">
                                        <a href="{{ route('bacenta.member', ['id' => $bacenta->id]) }}"
                                           class="inline-flex items-center space-x-1 px-2 py-1 text-xs font-medium rounded transition-all duration-200 bg-gray-600 text-white hover:bg-gray-700 shadow-sm hover:shadow-md">
                                            <i class="mdi mdi-account-group text-xs"></i>
                                            <span>{{ $bacenta->members_count }} Members</span>
                                        </a>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <button onclick="openModal('editModal')"
                                                class="inline-flex items-center space-x-1 px-2 py-1 text-xs font-medium rounded transition-all duration-200 bg-gray-600 text-white hover:bg-gray-700 shadow-sm hover:shadow-md"
                                                data-id="{{ $bacenta->id }}"
                                                data-name="{{ $bacenta->bacenta_name }}"
                                                data-leader="{{ $bacenta->bacenta_leader_id }}"
                                                data-location="{{ $bacenta->location }}"
                                                data-status="{{ $bacenta->is_active }}"
                                                data-user="{{ $bacenta->username }}"
                                                data-password="{{ $bacenta->password }}"
                                                id="editBtn">
                                            <i class="mdi mdi-account-edit text-xs"></i>
                                            <span>Edit</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center">
                                        <div class="flex flex-col items-center space-y-2">
                                            <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center">
                                                <i class="mdi mdi-church-outline text-gray-400 text-xl"></i>
                                            </div>
                                            <p class="text-gray-500 font-medium text-sm">No Bacentas Added Yet</p>
                                            <p class="text-gray-400 text-xs">Start by adding your first bacenta</p>
                                            <button onclick="openModal('modal')"
                                                    class="mt-1 inline-flex items-center space-x-1 px-3 py-1.5 bg-gray-600 text-white text-xs font-medium rounded hover:bg-gray-700 transition-colors duration-200">
                                                <i class="mdi mdi-plus"></i>
                                                <span>Add First Bacenta</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <div class="text-sm text-gray-600">
                            <span class="text-xs text-gray-600">Showing {{ $bacentas->firstItem() }} to {{ $bacentas->lastItem() }} of {{ $bacentas->total() }} bacentas</span>
                        </div>
                        {{ $bacentas->links('pagination::tailwind') }}
                    </div>
                </div>
            </div>
        </section>
        {{-- <div class="table-pagination">
          <div class="flex items-center justify-between">
            <div class="buttons">
              <button type="button" class="button active">1</button>
              <button type="button" class="button">2</button>
              <button type="button" class="button">3</button>
            </div>
            <small>Page 1 of 3</small>
          </div>
        </div> --}}
    </div>
    </div>
    </div>
    </section>
    </div>

    <!-- Modal (Hidden by Default) -->
    <div id="modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 hidden p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 transform transition-all max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-white flex items-center">
                        <i class="mdi mdi-plus-circle mr-2 text-lg"></i>
                        Add New Bacenta
                    </h3>
                    <button onclick="closeModal('modal')" class="text-white/80 hover:text-white transition-colors">
                        <i class="mdi mdi-close text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="p-6">
                <form action="{{ route('bacenta.add') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bacenta Name</label>
                        <input type="text" name="bacenta_name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bacenta Leader</label>
                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" name="bacenta_leader_id">
                            <option disabled selected value="">-- Select an Option --</option>
                            @forelse ($leaders as $leader)
                                <option value="{{ $leader->id }}">{{ $leader->first_name . " " . $leader->last_name  }}</option>
                            @empty
                                <option disabled value="">-- No Members Added Yet --</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Bacenta Location</label>
                        <input type="text" name="location" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" name="is_active">
                            <option disabled selected value="">-- Select an Option --</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <input type="text" name="username" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input type="text" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" required>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4">
                        <button type="submit"
                                class="w-full bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200 font-medium">
                            <i class="mdi mdi-check mr-2"></i>
                            Add Bacenta
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="editModal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 hidden p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 transform transition-all max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-gray-600 to-gray-700 px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-white flex items-center">
                        <i class="mdi mdi-pencil-circle mr-2 text-lg"></i>
                        Edit Bacenta
                    </h3>
                    <button onclick="closeModal('editModal')" class="text-white/80 hover:text-white transition-colors">
                        <i class="mdi mdi-close text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Edit Modal Body -->
            <div class="p-6">
                <form action="{{ route('bacenta.add') }}" method="POST" class="space-y-4">
                    @csrf
                    <input name="id" id="id" hidden>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bacenta Name</label>
                        <input type="text" name="bacenta_name" id="name" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bacenta Leader</label>
                        <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" name="bacenta_leader_id">
                            <option disabled selected value="">-- Select an Option --</option>
                            @forelse ($leaders as $leader)
                                <option value="{{ $leader->id }}">{{ $leader->first_name . " " . $leader->last_name  }}</option>
                            @empty
                                <option disabled value="">-- No Members Added Yet --</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bacenta Location</label>
                        <input type="text" name="location" id="location" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" name="is_active">
                            <option disabled selected value="">-- Select an Option --</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                        <input type="text" name="username" id="username" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <span class="text-xs text-gray-500 italic block mb-2">
                            Leave empty if you do not intend to change password
                        </span>
                        <input type="text" name="password" id="password" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-colors" placeholder="Optional">
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200 font-medium">
                            <i class="mdi mdi-check mr-2"></i>
                            Update Bacenta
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
                // modal.querySelector("#lead_id").value = data.leader || "";
                modal.querySelector("#location").value = data.location || "";
                modal.querySelector("#username").value = data.user || "";
                //modal.querySelector("#password").value = data.password || "";

                modal.querySelector('select[name="is_active"]').value = data.status || "";
                modal.querySelector('select[name="bacenta_leader_id"]').value = data.leader || "";
            });
        });
    });

</script>
