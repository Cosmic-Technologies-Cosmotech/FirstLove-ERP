<x-workspace-nav-link :route="$shellIsAdmin ? 'dashboard' : 'bacenta.dashboard'" icon="home" :active="request()->routeIs('dashboard', 'bacenta.dashboard')">Overview</x-workspace-nav-link>
<x-workspace-nav-link :route="$shellIsAdmin ? 'member.index' : 'members.index'" icon="members" :active="request()->routeIs('member.*', 'members.*')">Members</x-workspace-nav-link>
<x-workspace-nav-link :route="$shellIsAdmin ? 'shepherds.index' : 'bacenta.shepherds'" icon="heart" :active="request()->routeIs('shepherds.*', 'bacenta.shepherds')">Shepherds</x-workspace-nav-link>
@if ($shellIsAdmin)
    <x-workspace-nav-link route="bacenta.index" icon="groups" :active="request()->routeIs('bacenta.index', 'bacenta.member', 'bacenta.add', 'bacenta.overview', 'bacenta.compare', 'bacenta.leader')">Bacentas</x-workspace-nav-link>
@endif
<x-workspace-nav-link :route="$shellIsAdmin ? 'attendance.index' : 'membership.index'" icon="chart" :active="request()->routeIs('attendance.*', 'membership.*') && !request()->routeIs('attendance.busing*')">Attendance</x-workspace-nav-link>
@if ($shellIsAdmin)
    <x-workspace-nav-link route="attendance.busing" icon="bus" :active="request()->routeIs('attendance.busing*')">Busing</x-workspace-nav-link>
    <x-workspace-nav-link route="ministry.index" icon="heart" :active="request()->routeIs('ministry.*')">Sontas</x-workspace-nav-link>
    <x-workspace-nav-link route="service.index" icon="calendar" :active="request()->routeIs('service.*')">Services</x-workspace-nav-link>
    <x-workspace-nav-link route="profile.edit" icon="members" :active="request()->routeIs('profile.*')">My profile</x-workspace-nav-link>
@endif
<form class="db-signout" action="{{ route($shellIsAdmin ? 'logout' : 'bacenta.logout') }}" method="POST">
    @csrf
    <button class="db-nav-link" type="submit"><x-dashboard-icon name="logout"/> Sign out</button>
</form>
