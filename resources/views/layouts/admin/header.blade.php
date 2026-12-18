<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Menüyü aç/kapat"><i class="bi bi-list"></i></a></li>
            <li class="nav-item d-none d-md-block"><a href="{{ route('admin.dashboard') }}" class="nav-link">Yönetim Paneli</a></li>
        </ul>
        <ul class="navbar-nav ms-auto">
            @if(auth()->user()->role === 'yönetici')
                @php($adminUnreadNotifications = auth()->user()->unreadNotifications()->count())
                <li class="nav-item"><a class="nav-link position-relative" href="{{ route('admin.notifications.index') }}" aria-label="Bildirimler"><i class="bi bi-bell"></i>@if($adminUnreadNotifications)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger">{{ $adminUnreadNotifications }}</span>@endif</a></li>
            @endif
            <li class="nav-item"><a class="nav-link" href="{{ url('/') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i> Siteyi görüntüle</a></li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle"></i>{{ auth()->user()->name }}
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.mine') }}"><i class="bi bi-person me-2"></i>Profil sayfam</a></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Bildirimler</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form action="{{ route('logout') }}" method="post">@csrf<button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Oturumu kapat</button></form></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
