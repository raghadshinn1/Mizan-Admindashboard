@php
    $groups = [
        'Overview'     => [['dashboard', 'Dashboard', '🏠']],
        'Transactions' => [['sales', 'Sales', '🧾'], ['purchases', 'Purchases', '🛒'], ['ai-capture', 'AI Invoice Capture', '✦'], ['payments', 'Payments & Bank', '🏦']],
        'Accounting'   => [['accounting', 'Journal & Accounts', '📒'], ['reports', 'Reports & VAT', '📊']],
        'Manage'       => [['contacts', 'Customers & Suppliers', '👥'], ['settings', 'Settings', '⚙️']],
    ];
@endphp
<aside id="sidebar">
    <a class="logo" href="{{ route('dashboard') }}"><i></i>Mizan</a>
    <nav class="nav" aria-label="Main">
        @foreach ($groups as $name => $items)
            <div class="sec">{{ $name }}</div>
            @foreach ($items as [$route, $label, $icon])
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>
                    <span>{{ $icon }}</span>{{ $label }}
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="lock">🔒 Company data is access-controlled and audit logged.</div>
</aside>