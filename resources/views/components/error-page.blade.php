@props(['code', 'heading', 'message'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} · StockPoint</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #475569; font-family: Inter, system-ui, sans-serif; text-align: center; padding: 1.5rem; box-sizing: border-box; }
        img { width: 72px; height: 72px; }
        p { margin: .5rem 0; }
        .code { margin-top: 1.5rem; color: #0d9488; font-weight: 700; letter-spacing: .2em; }
        h1 { color: #0f2a44; margin: .25rem 0; font-size: 1.75rem; }
        a { display: inline-block; margin-top: 1.25rem; padding: .7rem 1.4rem; border-radius: .75rem; background: #0f766e; color: #fff; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <img src="/images/logo-mark.svg" alt="StockPoint">
        <p class="code">{{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $message }}</p>
        <a href="/">Back to StockPoint</a>
    </main>
</body>
</html>
