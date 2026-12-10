<a class="db-nav-link is-current" href="{{ route('dashboard') }}" aria-current="page"><x-dashboard-icon name="home"/> Overview <span class="db-nav-dot"></span></a>
<a class="db-nav-link" href="{{ route($isAdmin ? 'member.index' : 'members.index') }}"><x-dashboard-icon name="members"/> Members</a>
@if ($isAdmin)
    <a class="db-nav-link" href="{{ route('bacenta.index') }}"><x-dashboard-icon name="groups"/> Bacentas</a>
@endif
<a class="db-nav-link" href="{{ route($isAdmin ? 'attendance.index' : 'membership.index') }}"><x-dashboard-icon name="chart"/> Attendance</a>
@if ($isAdmin)
    <a class="db-nav-link" href="{{ route('attendance.busing') }}"><x-dashboard-icon name="bus"/> Busing</a>
    <a class="db-nav-link" href="{{ route('ministry.index') }}"><x-dashboard-icon name="heart"/> Sontas</a>
    <a class="db-nav-link" href="{{ route('service.index') }}"><x-dashboard-icon name="calendar"/> Services</a>
@endif
<form class="db-signout" action="{{ route($isAdmin ? 'logout' : 'bacenta.logout') }}" method="POST">
    @csrf
    <button class="db-nav-link" type="submit"><x-dashboard-icon name="logout"/> Sign out</button>
</form>
