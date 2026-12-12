@php($directoryGroup = $directoryGroup ?? null)
@if($directoryGroup)<a class="fl-back-link mb-4" href="{{ route('bacenta.index') }}">← Back to Bacentas</a>@endif
<div class="fl-page-heading"><div><p class="db-eyebrow"><span></span> KNOWN BY NAME. LOVED AS FAMILY.</p><h1>{{ $directoryTitle ?? $directoryGroup?->bacenta_name ?? 'People make the family.' }}</h1><p>{{ $directoryGroup ? 'A family within the family. Know, connect with, and care for every member.' : 'A place to know, connect with, and care for every member.' }}</p></div><a class="db-button db-button-primary" href="{{ route($memberDirectoryIsAdmin ? 'member.create' : 'members.create') }}"><x-dashboard-icon name="plus"/>Add member</a></div>
<section class="fl-member-register" aria-labelledby="register-title">
    <div class="fl-directory-heading"><div><h2 id="register-title">{{ $directoryGroup ? 'Bacenta members' : ($memberDirectoryIsAdmin ? ($directoryTitle ?? 'Church members') : 'Your members') }} <span>{{ $members->total() }}</span></h2><p>{{ $directoryGroup ? ($directoryGroup->location ?: 'The people who make up this Bacenta.') : ($memberDirectoryIsAdmin ? 'Our church family, across all Bacentas.' : 'The people who make up your Bacenta.') }}</p></div><x-dashboard-icon name="members"/></div>
    @if($members->isNotEmpty())
        <table class="fl-member-table"><thead><tr><th scope="col">Member</th><th scope="col">Phone</th><th scope="col" class="fl-register-group">Bacenta</th><th scope="col"><span class="db-sr-only">Profile</span></th></tr></thead><tbody>
        @foreach($members as $member)
            <tr><td><a class="db-person" href="{{ route($memberDirectoryIsAdmin ? 'member.details' : 'members.detail', $member->id) }}"><span class="db-avatar db-avatar-{{ $loop->index % 3 }}"><x-member-photo :member="$member"/></span><span><strong>{{ $member->first_name }} {{ $member->last_name }} <x-member-leader-badge :member="$member"/></strong><small>{{ $member->fellowship?->name ?? 'No Sonta assigned' }}</small><small class="fl-register-mobile-group">{{ $member->bacenta?->bacenta_name ?? 'Unassigned' }}</small></span></a></td><td class="fl-register-phone">{{ $member->phone }}</td><td class="fl-register-group"><span class="db-group-badge">{{ $member->bacenta?->bacenta_name ?? 'Unassigned' }}</span></td><td><a class="fl-profile-link" href="{{ route($memberDirectoryIsAdmin ? 'member.details' : 'members.detail', $member->id) }}" aria-label="View {{ $member->first_name }} {{ $member->last_name }}"><x-dashboard-icon name="arrow"/></a></td></tr>
        @endforeach
        </tbody></table>
    @else
        <div class="fl-empty"><span class="fl-card-icon"><x-dashboard-icon name="members"/></span><h3>{{ isset($directoryTitle) ? 'No shepherds found.' : 'Your family starts with a name.' }}</h3><p>{{ $directoryGroup ? 'No members have been registered in this Bacenta yet.' : 'Add your first member to start building meaningful connections.' }}</p><a class="db-button db-button-primary" href="{{ route($memberDirectoryIsAdmin ? 'member.create' : 'members.create') }}">Add first member</a></div>
    @endif
    <div class="fl-pagination">{{ $members->links() }}</div>
</section>
