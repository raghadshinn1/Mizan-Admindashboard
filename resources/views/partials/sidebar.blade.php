@php
    $role = auth()->user()->role;
    if ($role === 'owner') {
        $groups = [
            'Platform' => [
                ['owner.dashboard', 'Overview', 'home'],
                ['owner.companies', 'Companies', 'building'],
                ['owner.company-applications.index', 'Applications', 'file-text'],
                ['owner.company-admins', 'Company admins', 'users'],
                ['owner.users', 'Platform users', 'user'],
            ],
            'Security' => [
                ['owner.audit-log', 'Audit log', 'lock'],
                ['owner.login-activity', 'Login activity', 'clock'],
            ],
            'Billing' => [
                ['owner.subscriptions', 'Subscriptions', 'credit-card'],
                ['owner.platform-invoices', 'Platform invoices', 'receipt'],
            ],
            'Settings' => [['owner.settings', 'Platform settings', 'settings']],
        ];
    } else {
    $transactions = [['sales', 'Sales', 'receipt'], ['purchases', 'Purchases', 'shopping-cart']];
    if ($role !== 'viewer') {
        $transactions[] = ['ai-capture', 'AI Invoice Capture', 'sparkles'];
    }
    $transactions[] = ['payments', 'Payments & Bank', 'landmark'];
    $manage = [['contacts', 'Customers & Suppliers', 'users']];
    if ($role === 'admin') {
        $manage[] = ['settings', 'Settings', 'settings'];
    }
    $groups = [
        'Overview'     => [['dashboard', 'Dashboard', 'home']],
        'Transactions' => $transactions,
        'Accounting'   => [['accounting', 'Journal & Accounts', 'book-open'], ['reports', 'Reports & VAT', 'chart']],
        'Manage'       => $manage,
    ];
    }
@endphp
<aside id="sidebar">
    <a class="logo" href="{{ route($role === 'owner' ? 'owner.dashboard' : 'dashboard') }}"><i></i>Mizan</a>
    <nav class="nav" aria-label="Main">
        @foreach ($groups as $name => $items)
            <div class="sec">{{ $name }}</div>
            @foreach ($items as [$route, $label, $icon])
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>
                    <svg class="nav-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"></use></svg>{{ $label }}
                    @if ($role === 'owner' && $route === 'owner.company-applications.index' && $pendingApplicationCount > 0)
                        <span class="nav-count">{{ $pendingApplicationCount }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="lock"><svg class="icon" aria-hidden="true"><use href="#icon-lock"></use></svg>{{ $role === 'owner' ? 'Platform access is restricted and logged.' : 'Company data is access-controlled and audit logged.' }}</div>
</aside>