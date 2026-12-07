<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Jericho &amp; Camille · The Estrellados</title>
    @vite('resources/js/app.js')
</head>
<body>
    <div id="app"></div>
    <script>window.wedding = {{ Illuminate\Support\Js::from(['screen' => $screen, 'data' => (object) $data, 'csrf' => csrf_token(), 'errors' => $errors->all(), 'old' => (object) session()->getOldInput(), 'notice' => session('status')]) }};</script>
    <noscript>Please enable JavaScript to open the wedding invitation.</noscript>
</body>
</html>
