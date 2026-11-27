<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — STAMET BMKG Sabang</title>
    <script>
        (function () {
            const saved = localStorage.getItem('stamet-theme') || 'system';
            const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', saved === 'dark' || (saved === 'system' && systemDark));
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-slate-100 dark:bg-slate-950">
    <div class="w-full max-w-md">
        @yield('content')
    </div>
</body>
</html>