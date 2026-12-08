@php
    $role = auth()->user()->role;
    if ($role === 'owner') {
        $groups = ['Platform' => [['owner.dashboard', 'Company admins', 'users']]];
    } else {
    $transactions = [['sales', 'Sales', 'receipt'], ['purchases', 'Purchases', 'shopping-cart']];
    $transactions[] = ['expenses', 'Expenses', 'receipt'];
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
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route) || ($role === 'owner' && $route === 'owner.dashboard')]) @if (request()->routeIs($route) || ($role === 'owner' && $route === 'owner.dashboard')) aria-current="page" @endif>
                    <svg class="nav-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"></use></svg>{{ $label }}
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="lock"><svg class="icon" aria-hidden="true"><use href="#icon-lock"></use></svg>{{ $role === 'owner' ? 'Platform access is restricted and logged.' : 'Company data is access-controlled and audit logged.' }}</div>
</aside>