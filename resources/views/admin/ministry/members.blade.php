@extends('layouts.app')
<style>
    .svg_details {
        width: 18px;
        height: 18px;
    }
</style>
@section('title', 'Members')

@section('header')
    {{ $ministry->name }}
@endsection

@section('content')
    <div id="app">
        <div class="p-6 bg-white shadow-md m-6 rounded-lg">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h1 class="text-xl font-bold">{{ $ministry->name }} Members</h1>
                    <p class="text-sm text-gray-600">{{ $members->total() }} {{ $members->total() === 1 ? 'member' : 'members' }}</p>
                </div>
                <a href="{{ route('ministry.index') }}"
                   style="background-color: #4b5563; color: #fff; padding: 8px 16px; border-radius: 6px; display: inline-block; text-decoration: none;"
                   onmouseover="this.style.backgroundColor='#374151'"
                   onmouseout="this.style.backgroundColor='#4b5563'">
                    Back to Ministries
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse shadow-md rounded-lg overflow-hidden text-sm">
                    <thead class="bg-gray-200 text-gray-700">
                    <tr class="text-left">
                        <th class="p-2 border border-gray-300">S.N.</th>
                        <th class="p-2 border border-gray-300">Name</th>
                        <th class="p-2 border border-gray-300">Phone Number</th>
                        <th class="p-2 border border-gray-300">School</th>
                        <th class="p-2 border border-gray-300">Fellowship</th>
                        <th class="p-2 border border-gray-300">Ministry</th>
                        <th class="p-2 border border-gray-300 text-center">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($members as $member)
                        <tr class="hover:bg-gray-100 transition">
                            <td class="p-2 border border-gray-300">{{ __($loop->index + $members->firstItem()) }}</td>
                            <td class="p-2 border border-gray-300">{{ $member->first_name }} {{ $member->last_name }} <x-member-leader-badge :member="$member"/></td>
                            <td class="p-2 border border-gray-300">{{ $member->phone }}</td>
                            <td class="p-2 border border-gray-300">{{ $member->school }}</td>
                            <td class="p-2 border border-gray-300">{{ $member->bacenta->bacenta_name ?? '' }}</td>
                            <td class="p-2 border border-gray-300">{{ $member->fellowship->name ?? '' }}</td>
                            <td class="p-2 border border-gray-300 text-center">
                                <a href="{{ route('member.details', ['id' => $member->id]) }}" class="text-gray-600">
                                    <div class="border border-gray-600 rounded-md flex align-center justify-center gap-2 hover:text-white hover:bg-gray-700 py-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="svg_details">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125Z" />
                                        </svg>
                                        <span>Details</span>
                                    </div>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="100%" class="text-center p-4">No Member Added Yet</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $members->links('pagination::tailwind') }}
            </div>
        </div>
    </div>
@endsection
