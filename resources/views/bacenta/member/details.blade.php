@extends('layouts.app')

@section('title', 'Member Details')

@section('header')
    Member Details
@endsection

@section('content')
    <div id="app">
        @if(session('success'))
            <div id="successMessage"
                 class="mb-4 p-4 rounded-lg bg-green-100 text-green-800 border border-green-200 transition-opacity duration-500">
                {{ session('success') }}
            </div>

            <script>
                setTimeout(() => {
                    const msg = document.getElementById('successMessage');
                    if (msg) {
                        msg.style.opacity = '0';
                        setTimeout(() => msg.remove(), 500);
                    }
                }, 3000);
            </script>
        @endif
        <section class="is-title-bar">
            <div class="flex flex-col md:flex-row items-center justify-between space-y-6 md:space-y-0">
                <ul>
                    <li>Admin</li>
                    <li>{{ $member->first_name . " " . $member->last_name . "'s" }} Profile</li>
                </ul>
            </div>
        </section>
        <section class="section main-section">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-4 mb-6">
                <div class="card lg:col-span-1">
                    <header class="card-header">
                        <p class="card-header-title">
                            <span class="icon"><i class="mdi mdi-account"></i></span>
                            Profile Card
                        </p>
                    </header>
                    <div class="card-content">
                        <div class="image w-48 h-48" style="margin-bottom: 6rem;">
                            {{-- <img src="https://avatars.dicebear.com/v2/initials/john-doe.svg" alt="John Doe" class="rounded-full"> --}}
                            @if($member->profile_picture)
                                {{-- <img src="{{ asset('storage/' . $member->profile_picture) }}" alt="Profile Picture" class="rounded-full" style="width: 200px; height: 200px"> --}}
                                <img src="{{ asset($member->profile_picture) }}" alt="Profile Picture" class="rounded-full" style="width: 200px; height: 200px">
                            @else
                                <img src="https://avatars.dicebear.com/v2/initials/john-doe.svg" alt="John Doe" class="rounded-full">
                            @endif
                            <div class="my-2 ">
                                <button type="button" onclick="openImageModal()"
                                        class="w-full px-4 py-3 bg-gradient-to-r from-gray-100 to-gray-300 text-gray-800 font-medium rounded-lg hover:from-gray-200 hover:to-gray-400 transition-all duration-200">
                                    Change Profile Image
                                </button>
                            </div>
                        </div>
                        <hr>
                        <table class="table-auto w-full text-left mt-auto">
                            <tbody>
                            <tr>
                                <th class="p-2">Name:</th>
                                <td class="p-2">{{ $member->first_name . " " . $member->last_name }}</td>
                            </tr>
                            <tr>
                                <th class="p-2">School:</th>
                                <td class="p-2">{{ $member->school }}</td>
                            </tr>
                            <tr>
                                <th class="p-2">Phone:</th>
                                <td class="p-2">{{ $member->phone }}</td>
                            </tr>
                            <tr>
                                <th class="p-2">Bacenta:</th>
                                <td class="p-2">{{ $member->bacenta->bacenta_name }}</td>
                            </tr>
                            </tbody>
                        </table>
                        <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <div>
                                    <p class="text-xs font-medium text-gray-500">Member Level This Month</p>
                                    <p class="text-lg font-bold text-gray-900">{{ $attendanceSummary['level'] }}</p>
                                </div>
                                <div class="flex flex-col items-end gap-2">
                                    <span class="px-3 py-1 rounded-full border text-xs font-semibold {{ $attendanceSummary['badgeClass'] }}">
                                        {{ $attendanceSummary['percentage'] }}%
                                    </span>
                                    <a href="{{ route('members.attendance', $member->id) }}" class="inline-flex items-center gap-1 rounded-lg bg-gray-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-gray-800 transition-colors">
                                        <i class="mdi mdi-calendar-check"></i>
                                        Log
                                    </a>
                                </div>
                            </div>
                            <div class="h-3 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-full {{ $attendanceSummary['barClass'] }} rounded-full" style="width: {{ $attendanceSummary['percentage'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between mt-2 text-xs text-gray-600">
                                <span>{{ $attendanceSummary['description'] }}</span>
                                <span>{{ $attendanceSummary['attendedServices'] }}/{{ $attendanceSummary['totalServices'] }} services</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card lg:col-span-3">
                    <header class="card-header">
                        <p class="card-header-title">
                            <span class="icon"><i class="mdi mdi-account-circle"></i></span>
                            Edit Profile
                        </p>
                    </header>
                    <div class="card-content">
                        @if ($errors->any())
                            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded-lg">
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form action="{{ route('members.update', $member->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <input type="file" name="profile_picture" class="file w-full" accept="image/*" style="display: none;">
                            <div class="flex flex-col gap-4 sm:flex-row sm:gap-6">
                                <div class="field w-full">
                                    <label class="label">First Name</label>
                                    <div class="control">
                                        <input type="text" name="first_name" value="{{ $member->first_name }}" class="input w-full" required>
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                                <div class="field w-full">
                                    <label class="label">Middle Name</label>
                                    <div class="control">
                                        <input type="text" name="middle_name" value="{{ $member->middle_name }}" class="input w-full">
                                    </div>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                                <div class="field w-full">
                                    <label class="label">Last Name</label>
                                    <div class="control">
                                        <input type="text" name="last_name" value="{{ $member->last_name }}" class="input w-full" required>
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:gap-2 mt-6 sm:mt-6">
                                <div class="field w-full">
                                    <label class="label">Mobile</label>
                                    <div class="control">
                                        <input type="text" name="phone" value="{{ $member->phone }}" class="input w-full" required>
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                                <div class="field w-full">
                                    <label class="label">NBS Certified</label>
                                    <select class="w-full px-3 py-2 border rounded controller" name="nbs_certified">
                                        <option disabled value="">-- Select an Option --</option>
                                        <option value="1" @selected($member->nbs_certified == 1)>Yes</option>
                                        <option value="0" @selected($member->nbs_certified == 0)>No</option>
                                    </select>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                                <div class="field w-full">
                                    <label class="label">School</label>
                                    <div class="control">
                                        <input type="text" name="school" value="{{ $member->school }}" class="input w-full" required>
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:gap-2 mt-6 sm:mt-6">
                                <div class="field w-full">
                                    <label class="label">Date of Birth</label>
                                    <div class="control">
                                        <input type="date" autocomplete="on" name="dob" value="{{ $member->dob }}" class="input w-full">
                                    </div>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                                <div class="field w-full">
                                    <label class="label">WhatsApp</label>
                                    <div class="control">
                                        <input type="text" autocomplete="on" name="whatsapp" value="{{ $member->whatsapp }}" class="input w-full">
                                    </div>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                                <div class="field w-full">
                                    <label class="label">Address</label>
                                    <div class="control">
                                        <input type="text" autocomplete="on" name="address" value="{{ $member->address }}" class="input w-full" required>
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:gap-2 mt-6 sm:mt-6">
                                <div class="field w-full">
                                    <label class="label">Ministry</label>
                                    <select class="w-full px-3 py-2 border rounded controller" name="ministry_id">
                                        <option selected value="{{ $member->fellowship->id ?? "" }}">{{ $member->fellowship->name ?? "" }}</option>
                                        @foreach($ministries as $ministry)
                                            <option value="{{ $ministry->id }}">{{ $ministry->name }}</option>
                                        @endforeach
                                    </select>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                                <div class="field w-full">
                                    <label class="label">Speak In Tongues</label>
                                    <select class="w-full px-3 py-2 border rounded controller" name="speaks_in_tongues">
                                        <option disabled value="">-- Select an Option --</option>
                                        <option value="1" @selected($member->speaks_in_tongues == 1)>Yes</option>
                                        <option value="0" @selected($member->speaks_in_tongues == 0)>No</option>
                                    </select>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                                <div class="field w-full">
                                    <label class="label">Baptized</label>
                                    <select class="w-full px-3 py-2 border rounded controller" name="baptized">
                                        <option disabled value="">-- Select an Option --</option>
                                        <option value="1" @selected($member->baptized == 1)>Yes</option>
                                        <option value="0" @selected($member->baptized == 0)>No</option>
                                    </select>
                                    {{-- <p class="help">Required.</p> --}}
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row sm:gap-2 mt-6 sm:mt-6">
                                {{-- <div class="field w-full">
                                    <label class="label">Bacenta</label>
                                    <select class="w-full px-3 py-2 border rounded controller" name="bacenta_id">
                                        <option disabled value="">-- Select an Option --</option>
                                        @foreach($bacentas as $bacenta)
                                            <option value="{{ $bacenta->id }}">{{ $bacenta->bacenta_name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="help">Required.</p>
                                </div> --}}
                                <input type="hidden" name="bacenta_id" value="{{ $bacenta->id }}" />
                                <div class="field w-full">
                                    <label class="label">Date Joined</label>
                                    <div class="control">
                                        <input type="date" name="joined_at" value="{{ $member->joined_at }}" class="input w-full">
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                                <div class="field w-full">
                                    <label class="label">Last Visit</label>
                                    <div class="control">
                                        <input type="date" name="last_visited_at" value="{{ $member->last_visited_at }}" class="input w-full" required>
                                    </div>
                                    <p class="help">Required.</p>
                                </div>
                            </div>

                            <hr>
                            <div class="field">
                                <div class="control">
                                    <button type="submit" class="w-full px-4 py-3 bg-gray-600 text-white font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200">
                                        Submit
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <!-- Modal -->
                <div id="imageUploadModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50">
                    <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6 relative">
                        <button type="button" onclick="closeImageModal()"
                                class="absolute top-3 right-3 text-gray-500 hover:text-gray-700 text-xl">
                            &times;
                        </button>

                        <h2 class="text-lg font-semibold text-gray-800 mb-4">Upload Profile Image</h2>

                        <div>
                            <form action="{{ route('members.image') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <label for="profile_picture" class="block text-sm font-medium text-gray-700 mb-2">
                                    Select Image
                                </label>
                                <input type="hidden" name="member_id" value="{{ $member->id }}">
                                <input type="file" id="profile_picture" name="profile_picture"
                                       class="block w-full text-sm text-gray-700 border border-gray-300 rounded-lg p-2" accept="image/*">

                                <button type="submit" class="w-full px-4 py-3 mt-3 bg-gray-600 text-white font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200">Upload</button>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
            {{-- <div class="card">
              <header class="card-header">
                <p class="card-header-title">
                  <span class="icon"><i class="mdi mdi-lock"></i></span>
                  Change Password
                </p>
              </header>
              <div class="card-content">
                <form>
                  <div class="field">
                    <label class="label">Current password</label>
                    <div class="control">
                      <input type="password" name="password_current" autocomplete="current-password" class="input" required>
                    </div>
                    <p class="help">Required. Your current password</p>
                  </div>
                  <hr>
                  <div class="field">
                    <label class="label">New password</label>
                    <div class="control">
                      <input type="password" autocomplete="new-password" name="password" class="input" required>
                    </div>
                    <p class="help">Required. New password</p>
                  </div>
                  <div class="field">
                    <label class="label">Confirm password</label>
                    <div class="control">
                      <input type="password" autocomplete="new-password" name="password_confirmation" class="input" required>
                    </div>
                    <p class="help">Required. New password one more time</p>
                  </div>
                  <hr>
                  <div class="field">
                    <div class="control">
                      <button type="submit" class="px-4 py-3 bg-gray-600 text-white font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200">
                        Submit
                      </button>
                    </div>
                  </div>
                </form>
              </div>
            </div> --}}
        </section>

    </div>

    <script>
        function openImageModal() {
            const modal = document.getElementById('imageUploadModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeImageModal() {
            const modal = document.getElementById('imageUploadModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('imageUploadModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeImageModal();
            }
        });
    </script>
@endsection
