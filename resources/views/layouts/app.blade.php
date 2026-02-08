<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Humanitarian System'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script>
            console.warn('Run "npm run build" so styles and scripts load correctly.');
        </script>
        <style>
            body{font-family:'Instrument Sans',system-ui,sans-serif;margin:0;min-height:100vh;background:#09090b;color:#fafafa}
            .border-b{border-bottom:1px solid #27272a}
            .border-t{border-top:1px solid #27272a}
            .bg-zinc-900{background:#18181b}
            .bg-zinc-950{background:#09090b}
            .text-zinc-400{color:#a1a1aa}
            .text-zinc-500{color:#71717a}
            .text-white{color:#fff}
            .max-w-7xl{max-width:80rem}
            .mx-auto{margin-left:auto;margin-right:auto}
            .px-4{padding-left:1rem;padding-right:1rem}
            .py-6{padding-top:1.5rem;padding-bottom:1.5rem}
            .flex{display:flex}
            .min-h-screen{min-height:100vh}
            .flex-col{flex-direction:column}
            .flex-1{flex:1}
            .items-center{align-items:center}
            .justify-between{justify-content:space-between}
            .gap-6{gap:1.5rem}
            .h-16{height:4rem}
            .text-xl{font-size:1.25rem}
            .font-semibold{font-weight:600}
            .text-sm{font-size:.875rem}
            .hover\:text-white:hover{color:#fff}
            .text-zinc-300{color:#d4d4d8}
        </style>
    @endif
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 font-sans antialiased">
    <div class="min-h-screen flex flex-col">
        {{-- Header --}}
        <header class="border-b border-zinc-800 bg-zinc-900/80 backdrop-blur">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-xl font-semibold text-white">Humanitarian System</span>
                    </div>
                    <nav class="flex items-center gap-6 text-sm">
                        <a href="{{ url('/') }}" class="text-zinc-300 hover:text-white transition">Home</a>
                        <a href="{{ url('/') }}#about" class="text-zinc-300 hover:text-white transition">About</a>
                        <a href="{{ url('/') }}#status" class="text-zinc-300 hover:text-white transition">Status</a>
                    </nav>
                </div>
            </div>
        </header>

        {{-- Main content --}}
        <main class="flex-1">
            @yield('content')
        </main>

        {{-- Footer --}}
        <footer class="border-t border-zinc-800 bg-zinc-900/50 py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center text-sm text-zinc-500">
                &copy; {{ date('Y') }} Humanitarian System. All rights reserved.
            </div>
        </footer>
    </div>
</body>
</html>
