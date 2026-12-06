<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="theme-color" content="#10243d">
    <title>Create your account | Kim Apple Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/repair-ui.css') }}" rel="stylesheet">
</head>
<body class="repair-app">
<main class="repair-login">
    <section class="repair-login-card p-4 p-md-5" style="max-width:560px">
        <div class="text-center mb-4">
            <img class="site-brand-logo mx-auto mb-3" style="width:56px;height:56px" src="{{ asset('images/kim-apple-tech-logo.png') }}" alt="Kim Apple Tech logo">
            <h1 class="h3 mb-1">Create your account</h1>
            <p class="text-secondary small mb-0">Register to book repairs and track service updates</p>
        </div>
        @if($errors->any())<div class="alert alert-danger py-2 small" role="alert"><strong>Please check your details.</strong><ul class="mb-0 mt-1 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="/register" autocomplete="on">@csrf
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label" for="first_name">First name</label><input class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="50" required>@error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label" for="last_name">Last name</label><input class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="50" required>@error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label" for="email">Email address</label><input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" maxlength="255" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label" for="contact_number">Contact number</label><input class="form-control @error('contact_number') is-invalid @enderror" id="contact_number" name="contact_number" type="tel" inputmode="numeric" pattern="09[0-9]{9}" value="{{ old('contact_number') }}" placeholder="09XXXXXXXXX" autocomplete="tel" maxlength="11" required>@error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12"><label class="form-label" for="address">Address <span class="text-secondary fw-normal">(optional)</span></label><input class="form-control @error('address') is-invalid @enderror" id="address" name="address" value="{{ old('address') }}" placeholder="Barangay, city or municipality" autocomplete="street-address" maxlength="255">@error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label" for="password">Password</label><input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required><div class="form-text">Use at least 8 characters.</div>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control @error('password') is-invalid @enderror" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="form-check mt-3">
                <input class="form-check-input @error('data_privacy_consent') is-invalid @enderror" type="checkbox" value="1" id="data_privacy_consent" name="data_privacy_consent" @checked(old('data_privacy_consent')) required>
                <label class="form-check-label small" for="data_privacy_consent">I agree to the collection and processing of my personal information under the <a href="{{ route('privacy-notice') }}" target="_blank" rel="noopener">Data Privacy Notice</a>, in accordance with the Data Privacy Act of 2012 (RA 10173).</label>
                @error('data_privacy_consent')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary w-100 mt-4" type="submit"><i class="bi bi-person-plus me-1" aria-hidden="true"></i> Create account</button>
        </form>
        <div class="text-center mt-4"><span class="small text-secondary">Already have an account?</span> <a class="small fw-semibold text-decoration-none" href="/login">Sign in</a></div>
    </section>
</main>
</body>
</html>
