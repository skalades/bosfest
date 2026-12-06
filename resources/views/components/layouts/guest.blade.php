@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Login Panitia' }} · BOSFEST Sport Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $activeTournament?->googleFontHref() ?? 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap' }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.577.0/dist/umd/lucide.min.js" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --blue: {{ $activeTournament->primary_color ?? '#315de8' }};
            --font-sans: '{{ $activeTournament?->safeThemeFont() ?? 'DM Sans' }}', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }
        body { font-family: var(--font-sans); }
    </style>
</head>
<body class="min-h-screen bg-white text-[#101d3b] antialiased selection:bg-[var(--blue)] selection:text-white">
    {{ $slot }}

    <script>
        document.addEventListener('DOMContentLoaded', () => window.lucide && window.lucide.createIcons());
    </script>
</body>
</html>
