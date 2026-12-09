<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#031633">
    <title>Sign in · CargoTrace</title>
    <style>
        :root {
            color-scheme: dark;
            --login-navy:#031633;
            --login-panel:#061b3b;
            --login-blue:#0877ff;
            --login-cyan:#21b9ff;
            --login-muted:#9eb4d8;
            --login-text:#f4f8ff;
            --login-line:#274776;
        }
        * { box-sizing:border-box; }
        html,body { min-height:100%; }
        body { display:grid; grid-template-columns:minmax(370px,34.1%) minmax(0,65.9%); min-height:100vh; margin:0; background:var(--login-navy); color:var(--login-text); font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif; }
        .login-side { position:relative; z-index:2; display:flex; min-height:100svh; flex-direction:column; justify-content:flex-start; padding:clamp(26px,4vh,44px) clamp(28px,5.7vw,110px) 24px; border-right:1px solid #1685ff70; background:radial-gradient(ellipse at 20% 0%,#0d3776 0,transparent 38%),linear-gradient(145deg,#041b40 0%,#02132f 68%,#03132d 100%); }
        .login-side > :not(.login-waves) { position:relative; z-index:1; }
        .brand { display:inline-flex; align-items:center; gap:19px; width:max-content; margin-top:auto; color:inherit; text-decoration:none; }
        .brand-mark { display:grid; width:88px; height:96px; flex:none; place-items:center; color:#fff; filter:drop-shadow(0 8px 18px #0877ff55); }
        .brand-mark svg { width:100%; height:100%; }
        .brand-mark svg { transform:translate(-6px,-10px) scale(1.1); transform-origin:center; }
        .brand strong,.brand small { display:block; }
        .brand strong { font-size:clamp(25px,2.6vw,44px); font-weight:760; letter-spacing:-1.7px; line-height:1.05; }
        .brand strong span { color:#159bf5; }
        .brand small { margin-top:6px; color:#c1d1ed; font-size:18px; line-height:1.2; }
        .login-content { position:relative!important; inset:auto; width:100%; max-width:440px; margin:clamp(44px,7vh,72px) 0 auto; padding:0; transform:none; }
        .login-content h1 { margin:0 0 14px; font-size:clamp(34px,3vw,48px); font-weight:760; letter-spacing:-1.5px; line-height:1.15; }
        .login-subtitle { margin:0 0 clamp(32px,5vh,48px); color:#aebfdd; font-size:17px; }
        .field { margin-top:18px; }
        .login-content > .field:first-of-type { margin-top:0; }
        .login-content > .field + .field { margin-top:18px; }
        .field > label { display:block; margin-bottom:6px; color:#f1f5fc; font-size:16px; font-weight:650; }
        .input-wrap { position:relative; }
        .input-icon { position:absolute; top:50%; left:15px; width:21px; height:21px; transform:translateY(-50%); color:#a9c8f3; pointer-events:none; }
        .input-wrap input { width:100%; min-height:56px; padding:10px 46px; border:1px solid #345684; border-radius:13px; outline:0; background:linear-gradient(110deg,#112b53e8,#0a2145e8); color:var(--login-text); font:inherit; font-size:16px; transition:border-color .18s,box-shadow .18s,background .18s; }
        .input-wrap input::placeholder { color:#88a1c7; }
        .input-wrap input:focus { border-color:#28aaff; background:#102b53; box-shadow:0 0 0 4px #0877ff27; }
        .input-wrap input[aria-invalid="true"] { border-color:#ff8491; }
        .password-wrap input { padding-right:54px; }
        .password-toggle { position:absolute; top:50%; right:10px; display:grid; width:36px; height:36px; place-items:center; transform:translateY(-50%); border:0; border-radius:9px; background:transparent; color:#a9c8f3; cursor:pointer; }
        .password-toggle:hover { background:#ffffff0b; color:#fff; }
        .password-toggle:focus-visible,.submit-button:focus-visible,.remember input:focus-visible { outline:2px solid #79c9ff; outline-offset:3px; }
        .password-toggle svg { width:20px; height:20px; }
        .form-options { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:15px; }
        .remember { display:inline-flex; align-items:center; gap:9px; color:#c7d5eb; font-size:13px; cursor:pointer; }
        .remember input { width:18px; height:18px; margin:0; accent-color:#0877ff; }
        .submit-button { display:flex; width:100%; min-height:60px; align-items:center; justify-content:center; gap:11px; margin-top:29px; border:1px solid #258bff; border-radius:13px; background:linear-gradient(100deg,#075eff,#087cff); color:#fff; cursor:pointer; font:inherit; font-size:17px; font-weight:730; box-shadow:0 12px 30px #0067ff38; transition:filter .18s,transform .18s,box-shadow .18s; }
        .submit-button:hover { transform:translateY(-1px); filter:brightness(1.08); box-shadow:0 15px 36px #0067ff58; }
        .submit-button:active { transform:translateY(1px); }
        .submit-button svg { width:21px; height:21px; }
        .register-prompt { margin:18px 0 0; color:#aebfdd; font-size:13px; text-align:center; }
        .register-prompt a { color:#70caff; font-weight:650; }
        .error { margin-top:6px; color:#ff9eaa; font-size:12px; }
        .login-flash { margin-bottom:15px; padding:11px 13px; border:1px solid #ff879344; border-radius:10px; background:#651c2b55; color:#ffd8dc; font-size:13px; }
        .footer { position:relative!important; bottom:auto; left:auto; flex:none; margin-top:20px; color:#8299bb; font-size:13px; }
        .visual { position:relative; min-width:0; min-height:100vh; overflow:hidden; background:#06152d; }
        .visual-photo { position:absolute; z-index:0; inset:0; width:100%; height:100%; object-fit:cover; object-position:center 56%; filter:brightness(1.15) saturate(1.16); }
        .visual::before { position:absolute; inset:0; z-index:1; background:linear-gradient(115deg,#06152d75 0%,#0b3d7960 46%,#06152d86 100%),linear-gradient(90deg,#06152dcc 0%,#06152d52 25%,transparent 68%),linear-gradient(0deg,#06152dc9 0%,#06152d6c 17%,transparent 48%),linear-gradient(180deg,#06152d42 0%,transparent 38%); content:""; pointer-events:none; }
        .visual-art { position:absolute; z-index:2; inset:0; width:100%; height:100%; opacity:.56; mix-blend-mode:screen; }
        .visual-copy { position:absolute; z-index:3; top:47%; left:5.8%; max-width:min(610px,65%); transform:translateY(-2%); }
        .visual-copy h2 { margin:0 0 14px; font-size:clamp(38px,3.5vw,58px); font-weight:780; letter-spacing:-2.2px; line-height:1.08; }
        .visual-copy h2 span { color:#19a9fb; }
        .visual-copy p { max-width:440px; margin:0; color:#cad8ed; font-size:clamp(15px,1.2vw,19px); line-height:1.5; }
        .feature-row { position:absolute; z-index:3; right:5%; bottom:19.5%; left:5%; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); }
        .feature { display:flex; min-width:0; align-items:center; gap:13px; padding:0 16px; }
        .feature + .feature { border-left:1px solid #a9caff5c; }
        .feature-icon { display:grid; width:55px; height:55px; flex:none; place-items:center; border:1px solid #2586ff44; border-radius:17px; background:linear-gradient(145deg,#0866ccad,#06376fab); color:#39baff; }
        .feature-icon svg { width:28px; height:28px; }
        .feature strong,.feature small { display:block; }
        .feature strong { font-size:14px; line-height:1.3; }
        .feature small { margin-top:4px; color:#b3c7e4; font-size:12px; line-height:1.45; }
        @media(max-width:1120px) {
            body { grid-template-columns:minmax(370px,40%) minmax(0,60%); }
            .login-side { padding-right:clamp(27px,4vw,54px); padding-left:clamp(27px,4vw,54px); }
            .login-content { max-width:440px; }
            .brand-mark { width:70px; height:76px; }
            .brand-mark svg { transform:none; }
            .feature { gap:9px; padding:0 10px; }
            .feature-icon { width:46px; height:46px; border-radius:14px; }
            .feature strong { font-size:12px; }
            .feature small { font-size:10px; }
        }
        @media(max-width:850px) {
            body { display:block; min-height:100svh; min-height:100dvh; overflow-x:hidden; }
            .visual { position:fixed; z-index:0; inset:0; display:block; min-height:100svh; min-height:100dvh; }
            .visual-photo { object-position:center; filter:brightness(.72) saturate(1.12); }
            .visual::before { background:linear-gradient(180deg,#03163345 0%,#03163335 48%,#03163380 100%),linear-gradient(90deg,#03163335,#03163315 50%,#03163345); }
            .visual-art { opacity:.28; }
            .visual-copy,.feature-row { display:none; }
            .login-side { min-height:100svh; min-height:100dvh; padding:clamp(20px,4svh,34px) max(22px,calc((100vw - 440px)/2)) max(16px,env(safe-area-inset-bottom)); border:0; background:radial-gradient(ellipse at 20% 0%,#0d3776c4 0,transparent 46%),linear-gradient(145deg,#041b40c7 0%,#02132fd6 68%,#03132dd9 100%); }
            .login-side > :not(.login-waves) { position:relative; }
            .brand { margin-top:0; }
            .brand-mark { width:52px; height:52px; }
            .field > label { font-size:14px; }
            .input-wrap input { min-height:48px; font-size:16px; }
            .submit-button { min-height:52px; font-size:16px; }
            .brand strong { font-size:27px; }
            .brand small { font-size:12px; }
            .brand { gap:11px; }
            .login-content { position:relative!important; inset:auto; width:100%; min-width:0; max-width:440px; align-self:stretch; margin:clamp(22px,4svh,36px) 0 0; padding:0; transform:none; }
            .login-content > .field:first-of-type { margin-top:0; }
            .login-content > .field + .field { margin-top:clamp(12px,2svh,18px); }
            .login-content h1 { margin-bottom:7px; font-size:clamp(30px,8vw,34px); }
            .login-subtitle { margin-bottom:clamp(18px,3svh,26px); font-size:clamp(14px,3.8vw,16px); }
            .form-options { margin-top:12px; }
            .submit-button { margin-top:18px; }
            .visual { display:none; }
            .footer { position:relative!important; bottom:auto; left:auto; margin-top:clamp(24px,4svh,36px); }
            .input-wrap,.input-wrap input,.submit-button { max-width:100%; }
        }
        @media(max-height:760px) and (min-width:851px) {
            .login-side { padding-top:20px; padding-bottom:16px; }
            .brand { margin-top:0; }
            .brand-mark { width:64px; height:68px; }
            .brand strong { font-size:clamp(24px,2.1vw,34px); }
            .brand small { margin-top:3px; font-size:14px; }
            .login-content { margin:24px 0 auto; }
            .login-content h1 { margin-bottom:8px; font-size:clamp(28px,2.5vw,36px); }
            .login-subtitle { margin-bottom:18px; font-size:14px; }
            .login-content > .field + .field { margin-top:10px; }
            .field > label { margin-bottom:4px; }
            .input-wrap input { min-height:44px; }
            .form-options { margin-top:8px; }
            .submit-button { min-height:48px; margin-top:14px; }
            .footer { margin-top:12px; }
        }
        @media(max-width:850px) and (max-height:760px) {
            .login-side { padding-top:14px; }
            .brand-mark { width:40px; height:40px; }
            .brand { gap:9px; }
            .brand strong { font-size:23px; }
            .brand small { margin-top:3px; font-size:11px; }
            .login-content { margin-top:14px; }
            .login-content h1 { margin-bottom:5px; font-size:28px; }
            .login-subtitle { margin-bottom:12px; font-size:13px; }
            .login-content > .field + .field { margin-top:10px; }
            .field > label { margin-bottom:3px; font-size:13px; }
            .input-wrap input { min-height:44px; font-size:15px; }
            .form-options { margin-top:7px; }
            .remember { font-size:12px; }
            .submit-button { min-height:48px; margin-top:12px; font-size:15px; }
            .footer { margin-top:16px; font-size:12px; }
        }
        @media(max-width:420px) {
            .login-side { padding-right:20px; padding-left:20px; }
            .brand-mark { width:46px; height:46px; }
            .brand strong { font-size:24px; }
            .form-options { align-items:flex-start; }
        }
        @media(max-width:360px) {
            .login-side { padding-right:16px; padding-left:16px; }
            .brand-mark { width:42px; height:42px; }
            .brand strong { font-size:22px; letter-spacing:-1px; }
            .brand small { font-size:11px; }
            .login-content h1 { font-size:29px; }
            .remember { font-size:12px; }
        }
        @media(prefers-reduced-motion:reduce) { *,*::before,*::after { scroll-behavior:auto!important; transition:none!important; } }
    </style>
</head>
<body>
<section class="login-side" aria-label="Sign in to CargoTrace">
    <a class="brand" href="{{ route('login') }}" aria-label="CargoTrace home">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 72 72" fill="none">
                <path d="m36 4 30 16.5v31L36 68 6 51.5v-31L36 4Z" fill="url(#brand-fill)" stroke="#30b9ff" stroke-width="2"/>
                <path d="m6 20.5 30 17 30-17M36 37.5V68M21 12.3l30 17v16l-15 8.3-15-8.3v-33Z" stroke="#e7f6ff" stroke-width="2.2" stroke-linejoin="round"/>
                <defs><linearGradient id="brand-fill" x1="8" y1="7" x2="61" y2="66" gradientUnits="userSpaceOnUse"><stop stop-color="#12bfff"/><stop offset="1" stop-color="#0750de"/></linearGradient></defs>
            </svg>
        </span>
        <span><strong>Cargo<span>Trace</span></strong><small>Global Shipment Visibility</small></span>
    </a>

    <form class="login-content" method="POST" action="{{ url('/login') }}">
        @csrf
        <h1>Welcome Back</h1>
        <p class="login-subtitle">Sign in to access your logistics dashboard.</p>

        <div class="field">
            <label for="email">Email Address</label>
            <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" autocomplete="username" required @if($errors->has('email')) aria-invalid="true" @endif>
            </div>
            @error('email') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <div class="input-wrap password-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required @if($errors->has('password')) aria-invalid="true" @endif>
                <button class="password-toggle" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.8"/><path class="eye-slash" d="m4 4 16 16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
            </div>
            @error('password') <div class="error" role="alert">{{ $message }}</div> @enderror
        </div>

        <div class="form-options">
            <label class="remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> <span>Remember me</span></label>
        </div>
        <button class="submit-button" type="submit">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5M10 16l4-4-4-4m4 4H3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Sign In
        </button>
        <p class="register-prompt">New to CargoTrace? <a href="{{ route('register') }}">Create a customer account</a></p>
    </form>

    <footer class="footer">© {{ now()->year }} CargoTrace. All rights reserved.</footer>
</section>

<section class="visual" aria-label="CargoTrace global shipping network">
    <img class="visual-photo" src="{{ asset('images/login/container-port.jpg') }}" alt="" aria-hidden="true">
    <svg class="visual-art" viewBox="0 0 1200 900" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration of global routes, an aircraft, and a cargo ship">
        <defs>
            <radialGradient id="map-glow"><stop stop-color="#0c66c8" stop-opacity=".72"/><stop offset="1" stop-color="#06234b" stop-opacity="0"/></radialGradient>
            <linearGradient id="route-line"><stop stop-color="#22a8ff" stop-opacity="0"/><stop offset=".48" stop-color="#36c3ff"/><stop offset="1" stop-color="#22a8ff" stop-opacity="0"/></linearGradient>
            <pattern id="map-dots" width="6" height="6" patternUnits="userSpaceOnUse"><circle cx="1.2" cy="1.2" r="1" fill="#21a9ff" fill-opacity=".8"/></pattern>
            <filter id="route-glow" x="-80%" y="-80%" width="260%" height="260%"><feGaussianBlur stdDeviation="7" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
            <filter id="light-glow" x="-100%" y="-100%" width="300%" height="300%"><feGaussianBlur stdDeviation="12" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
        </defs>
        <ellipse cx="631" cy="315" rx="640" ry="410" fill="url(#map-glow)"/>
        <ellipse cx="1035" cy="358" rx="335" ry="365" fill="url(#map-glow)" opacity=".5"/>
        <g fill="#0879d1" fill-opacity=".11" stroke="#20a5ff" stroke-opacity=".16" stroke-width="1.5">
            <path d="m83 200 35-44 53-18 21-32 67-7 49 21 42 3 34 33-10 29-34 13-8 35-45 10-25 37-34 2-22 38-36-5-15-31-43-18-17-38-35-11Z"/>
            <path d="m294 349 36 3 33 32-5 45-23 31-12 58-27 36-19-21-9-50-23-40 13-52Z"/>
            <path d="m512 167 40-25 52 3 39 24-8 26-40 5-18 27-35-8-8-27-33 2Z"/>
            <path d="m527 238 51-25 47 12 42 36-11 46-28 22-16 52-35 36-23-19-2-43-36-25-15-42-24-20Z"/>
            <path d="m641 167 39-36 78-5 41 21 56-8 66 24 22 29-46 23-56-7-37 29-43-12-33 26-31-23-26-1-21-33-38-3Z"/>
            <path d="m834 332 39-20 58 12 45 32-15 25-46-4-37-20-36 3Z"/>
            <path d="m1032 478 21-10 21 12-9 17-25-3Z"/>
        </g>
        <g fill="url(#map-dots)" opacity=".8">
            <path d="m83 200 35-44 53-18 21-32 67-7 49 21 42 3 34 33-10 29-34 13-8 35-45 10-25 37-34 2-22 38-36-5-15-31-43-18-17-38-35-11Z"/>
            <path d="m294 349 36 3 33 32-5 45-23 31-12 58-27 36-19-21-9-50-23-40 13-52Z"/>
            <path d="m512 167 40-25 52 3 39 24-8 26-40 5-18 27-35-8-8-27-33 2Z"/>
            <path d="m527 238 51-25 47 12 42 36-11 46-28 22-16 52-35 36-23-19-2-43-36-25-15-42-24-20Z"/>
            <path d="m641 167 39-36 78-5 41 21 56-8 66 24 22 29-46 23-56-7-37 29-43-12-33 26-31-23-26-1-21-33-38-3Z"/>
            <path d="m834 332 39-20 58 12 45 32-15 25-46-4-37-20-36 3Z"/>
        </g>
        <g fill="none" stroke="url(#route-line)" stroke-width="2.2" opacity=".9">
            <path d="M176 178 Q390 42 598 211 T1008 182"/>
            <path d="M294 308 Q555 68 750 259 T1021 347"/>
            <path d="M176 178 Q519 433 1008 182"/>
            <path d="M348 387 Q621 166 901 363"/>
            <path d="M411 184 Q646 392 839 298"/>
        </g>
        <g fill="#d9f8ff" filter="url(#route-glow)">
            <circle cx="176" cy="178" r="4"/><circle cx="398" cy="109" r="4"/><circle cx="598" cy="211" r="4.5"/><circle cx="794" cy="261" r="4"/><circle cx="1008" cy="182" r="4.5"/><circle cx="294" cy="308" r="4"/><circle cx="750" cy="259" r="4"/><circle cx="1021" cy="347" r="4"/><circle cx="411" cy="184" r="3.5"/><circle cx="839" cy="298" r="4"/>
        </g>
        <g fill="#48c8ff" opacity=".4" filter="url(#light-glow)"><circle cx="176" cy="178" r="10"/><circle cx="598" cy="211" r="11"/><circle cx="1008" cy="182" r="10"/></g>

        <g transform="translate(910 195) scale(5.8 3.4) rotate(-10)" fill="#f1f7ff" filter="url(#route-glow)">
            <path d="M0-2 17 0 25-8 28-8 25 1 36 3 39 1 41 2 38 6 24 6 18 15 15 14 17 6 0 4Z" stroke="#75dfff" stroke-width=".35"/>
        </g>
        <path d="m1020 252-145 122" stroke="#88d7ff" stroke-opacity=".12" stroke-width="26"/>

        <path d="M0 655q174-27 326 0t311 0 310 0 253-3M0 710q166-22 330 0t322 0 310 0 238-2M0 769q178-19 355 0t355 0 310 0 180-2" fill="none" stroke="#8bbfff" stroke-opacity=".17" stroke-width="2"/>
        <g fill="none" stroke="#91dfff" stroke-opacity=".6" stroke-width="3"><path d="M1100 685v-143h37v143m-57-142h78m-58 51h57m-62 47h65"/><path d="M1150 683V490h18v193m-29-190h39m-44 64h45m-49 62h52"/></g>
        <circle cx="979" cy="674" r="4" fill="#bdf7ff" filter="url(#route-glow)"/>
    </svg>

    <div class="visual-copy">
        <h2>Global Shipment<br>Visibility &amp; <span>Tracking</span></h2>
        <p>Track shipments, manage logistics, and monitor operations in real time.</p>
    </div>

    <div class="feature-row" aria-label="CargoTrace features">
        <div class="feature">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.3" stroke="currentColor" stroke-width="1.8"/></svg></span>
            <span><strong>Real-time Tracking</strong><small>Live shipment updates.</small></span>
        </div>
        <div class="feature">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m12 2 9 5v10l-9 5-9-5V7l9-5Z" stroke="currentColor" stroke-width="1.7"/><path d="m3 7 9 5 9-5m-9 5v10" stroke="currentColor" stroke-width="1.7"/></svg></span>
            <span><strong>Shipment Management</strong><small>Efficient shipment operations.</small></span>
        </div>
        <div class="feature">
            <span class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M3 12h18M12 3c2.2 2.4 3.2 5.4 3.2 9s-1 6.6-3.2 9c-2.2-2.4-3.2-5.4-3.2-9s1-6.6 3.2-9Z" stroke="currentColor" stroke-width="1.6"/></svg></span>
            <span><strong>Global Visibility</strong><small>Worldwide shipment visibility.</small></span>
        </div>
    </div>
</section>

<script>
    const passwordField = document.getElementById('password');
    const passwordToggle = document.querySelector('.password-toggle');
    const passwordEyeSlash = document.querySelector('.eye-slash');
    passwordToggle.addEventListener('click', () => {
        const reveal = passwordField.type === 'password';
        passwordField.type = reveal ? 'text' : 'password';
        passwordEyeSlash.hidden = reveal;
        passwordToggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        passwordToggle.setAttribute('aria-pressed', String(reveal));
        passwordField.focus();
    });
</script>
</body>
</html>
