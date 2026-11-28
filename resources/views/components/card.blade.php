@props(['title' => null, 'action' => null, 'href' => '#'])
<section class="card">
    @if ($title)
        <header>
            <h3>{{ $title }}</h3>
            @if ($action)<a class="link" href="{{ $href }}">{{ $action }} →</a>@endif
        </header>
    @endif
    {{ $slot }}
</section>