@php
    $navStudent = auth('student')->user();
    $unreadNotices = $navStudent ? $navStudent->unreadAnnouncements() : 0;
@endphp
<nav class="portal-nav" aria-label="Student portal">
    <div class="container portal-nav__inner">
        <a href="{{ route('student.dashboard') }}" @class(['is-active' => request()->routeIs('student.dashboard', 'student.course', 'student.lesson', 'student.quiz*', 'student.assignment')])><i class="fa-solid fa-house" aria-hidden="true"></i>My courses</a>
        <a href="{{ route('student.messages') }}" @class(['is-active' => request()->routeIs('student.messages*')])><i class="fa-solid fa-comments" aria-hidden="true"></i>Messages</a>
        <a href="{{ route('student.announcements') }}" @class(['is-active' => request()->routeIs('student.announcements')])><i class="fa-solid fa-bullhorn" aria-hidden="true"></i>Announcements @if ($unreadNotices > 0)<span class="portal-nav__count">{{ $unreadNotices }} new</span>@endif</a>
        <a href="{{ route('student.profile') }}" @class(['is-active' => request()->routeIs('student.profile')])><i class="fa-solid fa-user" aria-hidden="true"></i>My details</a>
        <form method="post" action="{{ route('student.logout') }}">
            @csrf
            <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>Log out</button>
        </form>
    </div>
</nav>
