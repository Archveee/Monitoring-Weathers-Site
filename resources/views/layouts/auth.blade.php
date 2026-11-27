<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') — STAMET BMKG Sabang</title>

    {{-- Anti-FOUC Theme Script (sinkron dengan layouts/app.blade.php) --}}
    <script>
        (function () {
            const theme = localStorage.getItem('theme') || 'dark';
            const isDark = theme === 'dark' || (theme === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-slate-100 text-slate-900 dark:text-white dark:bg-slate-950 dark:text-slate-100 antialiased selection:bg-sky-500 selection:text-white">
    <div class="w-full max-w-md">
        @yield('content')
    </div>
</body>
</html>