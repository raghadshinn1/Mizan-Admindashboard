<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - Mizan</title>
    <link rel="stylesheet" href="{{ asset('css/company-applications.css') }}">
</head>
<body>
<main class="shell">
    <section class="panel">
        <a class="brand" href="{{ route('home') }}">MIZAN</a>
        <p class="eyebrow">Legal</p>
        <h1>{{ $title }}</h1>
        <p class="intro">{{ $summary }}</p>
        @foreach ($sections as $heading => $body)
            <h2>{{ $heading }}</h2>
            <p>{{ $body }}</p>
        @endforeach
        <div class="actions">
            <a class="button secondary" href="{{ route('company.register') }}">Back to application</a>
        </div>
    </section>
</main>
</body>
</html>
