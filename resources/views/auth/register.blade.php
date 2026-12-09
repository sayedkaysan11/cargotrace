<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#031633">
    <title>Create a customer account · CargoTrace</title>
    <style>
        :root{color-scheme:dark;--navy:#031633;--panel:#071b38;--blue:#0877ff;--cyan:#21b9ff;--text:#f4f8ff;--muted:#aebfdd;--line:#29466f}
        *{box-sizing:border-box}
        body{display:grid;min-height:100vh;place-items:center;margin:0;padding:24px;background:radial-gradient(ellipse at 12% 0%,#0a3470 0,transparent 36%),var(--navy);color:var(--text);font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .card{width:min(100%,520px);padding:clamp(24px,5vw,42px);border:1px solid var(--line);border-radius:20px;background:linear-gradient(145deg,#0b2040ed,#071831f5);box-shadow:0 28px 80px #0005}
        a{color:#70caff}
        .brand{display:inline-block;margin-bottom:28px;color:var(--text);font-size:21px;font-weight:780;letter-spacing:-.7px;text-decoration:none}
        .brand span{color:var(--cyan)}
        h1{margin:0;font-size:clamp(28px,6vw,36px);letter-spacing:-1px;line-height:1.15}
        .intro{margin:9px 0 24px;color:var(--muted)}
        .field{margin-top:16px}
        label{display:block;margin-bottom:6px;font-weight:650}
        input{width:100%;min-height:48px;padding:10px 13px;border:1px solid #345684;border-radius:10px;outline:0;background:#0b2142;color:var(--text);font:inherit}
        input:focus{border-color:#28aaff;box-shadow:0 0 0 4px #0877ff27}
        input[aria-invalid="true"]{border-color:#ff8491}
        .error{margin-top:5px;color:#ff9eaa;font-size:12px}
        .submit{width:100%;min-height:51px;margin-top:24px;border:1px solid #258bff;border-radius:11px;background:linear-gradient(100deg,#075eff,#087cff);color:#fff;font:inherit;font-weight:730;cursor:pointer}
        .submit:hover{filter:brightness(1.08)}
        .signin{margin:20px 0 0;text-align:center;color:var(--muted)}
        @media(max-width:480px){body{padding:14px}.card{border-radius:15px}}
    </style>
</head>
<body>
<main class="card">
    <a class="brand" href="{{ route('home') }}">Cargo<span>Trace</span></a>
    <h1>Create your customer account</h1>
    <p class="intro">Register to view and track your company's shipments.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="field">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required @if($errors->has('name')) aria-invalid="true" @endif>
            @error('name') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required @if($errors->has('email')) aria-invalid="true" @endif>
            @error('email') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="company_name">Company name <span>(optional)</span></label>
            <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" autocomplete="organization" maxlength="255" @if($errors->has('company_name')) aria-invalid="true" @endif>
            @error('company_name') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="phone">Phone number <span>(optional)</span></label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="30" @if($errors->has('phone')) aria-invalid="true" @endif>
            @error('phone') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required @if($errors->has('password')) aria-invalid="true" @endif>
            @error('password') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <button class="submit" type="submit">Create customer account</button>
    </form>

    <p class="signin">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</main>
</body>
</html>
