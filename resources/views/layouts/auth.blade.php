<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') — STAMET BMKG Sabang</title>

    {{-- Anti-FOUC Theme Script --}}
    <script>
        (function () {
            const theme = localStorage.getItem('theme') || 'dark';
            const isDark = theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen flex items-center justify-center p-4 overflow-hidden bg-gradient-to-br from-sky-100 via-indigo-50 to-pink-100 text-slate-900 dark:from-slate-950 dark:via-[#0f172a] dark:to-[#1a1033] dark:text-slate-100 antialiased selection:bg-indigo-500 selection:text-white">
    {{-- Background Mesh Gradient --}}
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        <div class="absolute -top-24 -left-24 h-[520px] w-[520px] rounded-full bg-cyan-300/45 dark:bg-cyan-500/20 blur-[110px]"></div>
        <div class="absolute top-1/4 -right-24 h-[480px] w-[480px] rounded-full bg-fuchsia-300/40 dark:bg-fuchsia-500/20 blur-[110px]"></div>
        <div class="absolute -bottom-28 left-1/3 h-[500px] w-[500px] rounded-full bg-indigo-300/45 dark:bg-indigo-500/25 blur-[120px]"></div>
        <div class="absolute inset-0 bg-[radial-gradient(#6366f1_1px,transparent_1px)] [background-size:28px_28px] opacity-[0.06] dark:opacity-[0.12]"></div>
    </div>

    <div class="relative z-10 w-full max-w-md">
        @yield('content')
    </div>
</body>
</html>