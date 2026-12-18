<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('admin.dashboard') }}" class="brand-link">
            @if($siteSettings->logo_path)<img src="{{ Storage::disk('public')->url($siteSettings->logo_path) }}" alt="{{ $siteSettings->site_name }}" class="brand-image opacity-75 shadow" style="max-height:32px">@else<img src="{{ asset('admintema/assets/img/AdminLTELogo.png') }}" alt="{{ $siteSettings->site_name }}" class="brand-image opacity-75 shadow">@endif
            <span class="brand-text fw-light">{{ $siteSettings->site_name }}</span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                <li class="nav-header">YÖNETİM</li>
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-speedometer2"></i><p>Dashboard</p>
                    </a>
                </li>
                @if(auth()->user()->role === 'yönetici')
                    <li class="nav-item">
                        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-people"></i><p>Kullanıcı yönetimi</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.notifications.index') }}" class="nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-bell"></i><p>Bildirimler</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.contact-messages.index') }}" class="nav-link {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-envelope"></i><p>Kullanıcı mesajları @php($unreadContactMessages = \App\Models\ContactMessage::whereNull('read_at')->count()) @if($unreadContactMessages)<span class="badge text-bg-warning ms-1">{{ $unreadContactMessages }}</span>@endif</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.site-settings.edit') }}" class="nav-link {{ request()->routeIs('admin.site-settings.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-gear"></i><p>Site ayarları</p>
                        </a>
                    </li>
                @endif
                <li class="nav-item">
                    <a href="{{ route('admin.blogs.index') }}" class="nav-link {{ request()->routeIs('admin.blogs.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-journal-text"></i><p>Blog yazıları</p>
                    </a>
                </li>
                @if(auth()->user()->role === 'yönetici')
                    <li class="nav-item">
                        <a href="{{ route('admin.comments.index') }}" class="nav-link {{ request()->routeIs('admin.comments.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-chat-dots"></i><p>Yorum yönetimi</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.user-errors.index') }}" class="nav-link {{ request()->routeIs('admin.user-errors.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-exclamation-triangle"></i><p>Kullanıcı hataları</p>
                        </a>
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</aside>
