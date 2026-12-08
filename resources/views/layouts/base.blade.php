<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Presensi') — {{ $instansi['agency_name'] }}</title>
    @if ($instansi['agency_logo'])
        <link rel="icon" href="{{ asset('storage/'.$instansi['agency_logo']) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
            --font-display: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
        @layer base {
            h1, h2, h3 { font-family: var(--font-display); }
            button:not(:disabled) { cursor: pointer; }
        }
        @utility btn {
            @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-50;
        }
        @layer components {
            .card { @apply rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5; }
            .btn-primary { @apply btn bg-blue-800 text-white hover:bg-blue-900; }
            .btn-secondary { @apply btn border border-slate-300 bg-white text-slate-700 hover:bg-slate-50; }
            .btn-danger { @apply btn border border-red-200 bg-red-50 text-red-700 hover:bg-red-100; }
            .label { @apply mb-1 block text-sm font-medium text-slate-700; }
            .input { @apply w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:ring-2 focus:ring-blue-200 focus:outline-none; }
            .table { @apply w-full text-left text-sm; }
            .table th { @apply border-b border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold tracking-wide whitespace-nowrap text-slate-500 uppercase; }
            .table td { @apply border-b border-slate-100 px-3 py-2 align-middle; }
            .badge { @apply inline-block rounded-full px-2 py-0.5 text-xs font-semibold whitespace-nowrap; }
        }
    </style>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
    @yield('body')

    @stack('scripts')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>window.lucide && lucide.createIcons();</script>
</body>
</html>
