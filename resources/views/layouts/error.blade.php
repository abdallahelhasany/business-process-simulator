<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Abdallah Elhasany</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<header class="site-header"><div class="inner"><a class="brand" href="/">Abdallah Elhasany<small>Process Simulator</small></a></div></header>
<main>
    <div class="error-page card" style="padding:40px">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="btn" href="/">Back to the dashboard</a>
    </div>
</main>
<footer class="site-footer">Abdallah Elhasany | عبدالله الحسني</footer>
</body>
</html>
