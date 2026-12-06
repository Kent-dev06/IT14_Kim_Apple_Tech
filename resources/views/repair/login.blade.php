<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="theme-color" content="#10243d">
    <title>Sign in | Kim Apple Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/repair-ui.css') }}" rel="stylesheet">
</head>
<body class="repair-app">
<main class="repair-login">
    <section class="repair-login-card p-4 p-md-5" style="max-width:440px">
        <div class="text-center mb-4">
            <img class="site-brand-logo mx-auto mb-3" style="width:64px;height:64px" src="{{ asset('images/kim-apple-tech-logo.png') }}" alt="Kim Apple Tech logo">
            <h1 class="h3 mb-1">Kim Apple Tech</h1>
            <p class="text-secondary small mb-0">Sign in to continue</p>
        </div>
        @if($errors->any())<div class="alert alert-danger py-2 small" role="alert">{{ $errors->first() }}</div>@endif
        <form method="post" action="/login" autocomplete="on">@csrf
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="you@example.com" required autofocus></div>
            <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Sign in</button>
        </form>
        <div class="text-center mt-4"><a class="small fw-semibold text-decoration-none" href="/register">Create customer account</a></div>
    </section>
</main>
</body>
</html>
