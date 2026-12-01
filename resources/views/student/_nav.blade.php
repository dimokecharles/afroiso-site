<nav class="portal-nav" aria-label="Student portal">
    <div class="container portal-nav__inner">
        <a href="{{ route('student.dashboard') }}" @class(['is-active' => request()->routeIs('student.dashboard')])><i class="fa-solid fa-house" aria-hidden="true"></i>My courses</a>
        <a href="{{ route('student.profile') }}" @class(['is-active' => request()->routeIs('student.profile')])><i class="fa-solid fa-user" aria-hidden="true"></i>My details</a>
        <form method="post" action="{{ route('student.logout') }}">
            @csrf
            <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>Log out</button>
        </form>
    </div>
</nav>
