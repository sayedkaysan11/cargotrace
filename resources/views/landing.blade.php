<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#031633">
    <meta name="description" content="CargoTrace brings shipment status, route visibility, and logistics updates together in one clear workspace.">
    <title>CargoTrace · Global Shipment Visibility</title>
    <style>
        :root{color-scheme:dark;--navy:#031633;--panel:#071b38;--blue:#0877ff;--cyan:#21b9ff;--text:#f4f8ff;--muted:#aebfdd;--line:#29466f}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;background:var(--navy);color:var(--text);font:16px/1.55 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        a{color:inherit;text-decoration:none}
        .shell{min-height:100vh;overflow:hidden;background:radial-gradient(ellipse at 8% 2%,#0a3470 0,transparent 32%),var(--navy)}
        .nav{position:relative;z-index:2;display:flex;max-width:1320px;align-items:center;justify-content:space-between;margin:auto;padding:24px 36px}
        .brand{display:flex;align-items:center;gap:12px}
        .brand-mark{width:48px;height:52px;filter:drop-shadow(0 5px 15px #0877ff55)}
        .brand-name{font-size:23px;font-weight:780;letter-spacing:-1px;line-height:1.1}
        .brand-name span{color:var(--cyan)}
        .brand-caption{display:block;margin-top:3px;color:#c1d1ed;font-size:12px;letter-spacing:.02em}
        .nav-links{display:flex;align-items:center;gap:30px;color:#c5d4eb;font-size:14px}
        .nav-links a:not(.nav-cta):hover{color:white}
        .nav-cta,.button{display:inline-flex;min-height:46px;align-items:center;justify-content:center;gap:9px;padding:0 19px;border:1px solid #1685ff;border-radius:11px;background:linear-gradient(100deg,#075eff,#087cff);color:#fff;font-size:14px;font-weight:720;box-shadow:0 10px 28px #0067ff30;transition:filter .18s,transform .18s}
        .nav-cta:hover,.button:hover{transform:translateY(-1px);filter:brightness(1.1)}
        .hero{position:relative;display:grid;min-height:min(720px,calc(100vh - 96px));grid-template-columns:1fr 1fr;max-width:1320px;align-items:center;margin:auto;padding:56px 36px 76px}
        .hero-copy{position:relative;z-index:1;max-width:590px;padding:24px 0 60px}
        .eyebrow{display:inline-flex;align-items:center;gap:9px;padding:7px 13px;border:1px solid #3a79bc66;border-radius:99px;background:#0a2d58;color:#b9d9ff;font-size:11px;font-weight:750;letter-spacing:.12em;text-transform:uppercase}
        .eyebrow:before{width:8px;height:8px;border-radius:50%;background:#25d6ab;box-shadow:0 0 12px #25d6ab;content:""}
        h1{max-width:620px;margin:24px 0 18px;font-size:clamp(48px,6vw,76px);font-weight:790;letter-spacing:-.055em;line-height:1.03}
        h1 span{color:#23a9ff}
        .lead{max-width:520px;margin:0;color:#c1d1e8;font-size:18px;line-height:1.65}
        .hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:30px}
        .button{min-height:52px;padding:0 22px;font-size:15px}
        .button-secondary{border-color:#47658e;background:#071b38c7;box-shadow:none;color:#dceaff}
        .trust-note{display:flex;align-items:center;gap:9px;margin-top:20px;color:#9eb4d8;font-size:12px}
        .trust-note svg{width:17px;height:17px;color:#62c7ff}
        .hero-visual{position:absolute;inset:18px 0 0 43%;overflow:hidden;border:1px solid #3c70a04d;border-radius:30px;background:#06152d}
        .hero-visual img{position:absolute;width:100%;height:100%;object-fit:cover;object-position:center 55%;filter:brightness(.82) saturate(1.12)}
        .hero-visual:after{position:absolute;inset:0;background:linear-gradient(90deg,#031633 0%,#03163363 24%,#0316330d 70%),linear-gradient(0deg,#031633e8 0%,transparent 47%),linear-gradient(180deg,#03163330,transparent 45%);content:""}
        .route-art{position:absolute;z-index:1;inset:7% 2% auto;width:96%;height:49%;opacity:.84;pointer-events:none}
        .visual-label{position:absolute;z-index:2;right:24px;bottom:22px;display:flex;align-items:center;gap:9px;padding:10px 13px;border:1px solid #8acaff42;border-radius:99px;background:#061a36bd;color:#d4e7ff;font-size:11px;backdrop-filter:blur(10px)}
        .visual-label i{width:7px;height:7px;border-radius:50%;background:#26c7ff;box-shadow:0 0 10px #26c7ff}
        .features{position:relative;z-index:1;max-width:1320px;margin:0 auto;padding:8px 36px 68px}
        .section-heading{max-width:600px;margin-bottom:24px}
        .section-heading small{color:#65baff;font-size:11px;font-weight:760;letter-spacing:.15em;text-transform:uppercase}
        .section-heading h2{margin:8px 0 0;font-size:clamp(27px,3vw,36px);letter-spacing:-.035em;line-height:1.15}
        .feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
        .feature-card{min-height:168px;padding:23px;border:1px solid #29466f;border-radius:17px;background:linear-gradient(145deg,#0b2040e8,#071831e8)}
        .feature-icon{display:grid;width:43px;height:43px;place-items:center;border:1px solid #2586ff55;border-radius:13px;background:#0755a64a;color:#45bcff}
        .feature-icon svg{width:22px;height:22px}
        .feature-card h3{margin:17px 0 5px;font-size:16px;letter-spacing:-.02em}
        .feature-card p{margin:0;color:#aebfdd;font-size:13px;line-height:1.55}
        .bottom-cta{display:flex;max-width:1248px;align-items:center;justify-content:space-between;gap:24px;margin:0 auto 54px;padding:27px 30px;border:1px solid #2c5484;border-radius:18px;background:linear-gradient(110deg,#0a2a52,#071a35)}
        .bottom-cta h2{margin:0;font-size:22px;letter-spacing:-.03em}
        .bottom-cta p{margin:5px 0 0;color:#b3c7e4;font-size:13px}
        footer{display:flex;max-width:1320px;justify-content:space-between;gap:18px;margin:auto;padding:20px 36px 26px;border-top:1px solid #29466f;color:#8299bb;font-size:12px}
        @media(max-width:850px){.nav{padding:18px 22px}.nav-links{gap:14px}.nav-links>a:not(.nav-cta){display:none}.hero{min-height:unset;grid-template-columns:1fr;padding:44px 22px 26px}.hero-copy{max-width:650px;padding:18px 0 30px}.hero-visual{position:relative;inset:auto;height:clamp(250px,48vw,390px);grid-row:2;border-radius:22px}.hero-visual:after{background:linear-gradient(0deg,#031633b0,transparent 55%),linear-gradient(90deg,#03163322,transparent)}.route-art{top:3%;height:52%}.features{padding:36px 22px 48px}.bottom-cta{margin:0 22px 42px}.feature-grid{gap:12px}.feature-card{padding:18px}}
        @media(max-width:600px){.nav{padding:15px 18px}.brand-mark{width:42px;height:46px}.brand-name{font-size:20px}.brand-caption{font-size:11px}.nav-cta{min-height:41px;padding:0 13px;font-size:12px}.hero{padding:34px 18px 20px}.hero-copy{padding:12px 0 23px}.eyebrow{font-size:9px}h1{margin:18px 0 13px;font-size:clamp(43px,12vw,58px)}.lead{font-size:15px}.hero-actions{gap:10px;margin-top:23px}.button{min-height:48px;padding:0 16px;font-size:13px}.trust-note{align-items:flex-start;font-size:11px}.hero-visual{height:260px;border-radius:17px}.visual-label{right:12px;bottom:12px;padding:8px 10px;font-size:10px}.features{padding:27px 18px 36px}.section-heading{margin-bottom:16px}.section-heading h2{font-size:28px}.feature-grid{grid-template-columns:1fr;gap:10px}.feature-card{display:grid;min-height:unset;grid-template-columns:43px 1fr;column-gap:13px;padding:15px}.feature-icon{grid-row:span 2}.feature-card h3{align-self:end;margin:0 0 3px}.feature-card p{font-size:12px}.bottom-cta{align-items:flex-start;flex-direction:column;margin:0 18px 30px;padding:20px}.bottom-cta h2{font-size:19px}footer{flex-direction:column;padding:18px;font-size:11px}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*:before,*:after{transition:none!important}}
    </style>
</head>
<body>
<div class="shell">
    <header class="nav">
        <a class="brand" href="{{ route('home') }}" aria-label="CargoTrace home">
            <svg class="brand-mark" viewBox="0 0 64 70" fill="none" aria-hidden="true"><path d="M32 2 60 18v34L32 68 4 52V18L32 2Z" fill="#0877ff" stroke="#48c9ff" stroke-width="2.5"/><path d="m32 2 28 16-28 17L4 18 32 2Z" fill="#19aaf4"/><path d="M32 35v33M4 18v34l28 16m28-50v34L32 68M18 10l28 16v17L32 52 18 44V10Z" stroke="#dff7ff" stroke-width="2.5" stroke-linejoin="round"/></svg>
            <span><span class="brand-name">Cargo<span>Trace</span></span><span class="brand-caption">Global Shipment Visibility</span></span>
        </a>
        <nav class="nav-links" aria-label="Main navigation"><a href="#platform">Platform</a><a href="#features">Features</a><a class="nav-cta" href="{{ route('login') }}">Sign in <span aria-hidden="true">→</span></a></nav>
    </header>

    <main>
        <section class="hero" id="platform">
            <div class="hero-copy">
                <span class="eyebrow">Shipment visibility platform</span>
                <h1>Know where every shipment is <span>headed.</span></h1>
                <p class="lead">Bring shipment status, route details, and the latest logistics updates into one clear view for your team.</p>
                <div class="hero-actions"><a class="button" href="{{ route('login') }}">Open CargoTrace <span aria-hidden="true">→</span></a><a class="button button-secondary" href="#features">Explore the platform <span aria-hidden="true">↓</span></a></div>
                <p class="trust-note"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6l8-3Z" stroke="currentColor" stroke-width="1.7"/><path d="m8.5 12 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>Shipment information is organized from recorded carrier and tracking updates.</p>
            </div>
            <div class="hero-visual" aria-label="Cargo ship at an international port">
                <img src="{{ asset('images/login/container-port.jpg') }}" alt="Cargo ship at a harbor at sunset" fetchpriority="high">
                <svg class="route-art" viewBox="0 0 900 430" fill="none" aria-hidden="true"><path d="M50 235C170 80 280 310 410 175S655 70 840 155M60 300C190 205 265 115 400 245S650 300 840 205" stroke="#29baff" stroke-width="2" opacity=".8"/><path d="M120 185c120-70 170 130 305 37s210-72 330 34" stroke="#90e3ff" stroke-width="1.5" opacity=".62"/><g fill="#c4f5ff"><circle cx="50" cy="235" r="5"/><circle cx="205" cy="170" r="5"/><circle cx="410" cy="175" r="5"/><circle cx="605" cy="105" r="5"/><circle cx="840" cy="155" r="5"/><circle cx="400" cy="245" r="5"/><circle cx="695" cy="278" r="5"/></g><g fill="#31baff" opacity=".55"><circle cx="50" cy="235" r="13"/><circle cx="410" cy="175" r="13"/><circle cx="840" cy="155" r="13"/></g></svg>
                <span class="visual-label"><i></i>Global routes · shipment updates</span>
            </div>
        </section>

        <section class="features" id="features">
            <div class="section-heading"><small>One workspace, clearer operations</small><h2>Visibility at every step of the journey.</h2></div>
            <div class="feature-grid">
                <article class="feature-card"><span class="feature-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg></span><h3>Shipment tracking</h3><p>Find shipment records and follow their latest recorded status updates.</p></article>
                <article class="feature-card"><span class="feature-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 6h7l3 4h8M3 18h7l3-4h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m17 6 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><h3>Route visibility</h3><p>Review origin, destination, route details, and recorded locations on the map.</p></article>
                <article class="feature-card"><span class="feature-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v9l6 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M5.5 19.5 4 21m14-1.5 2 1.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><h3>Exceptions and ETA</h3><p>Keep delays, estimated arrivals, and shipment exceptions easier to review.</p></article>
            </div>
        </section>

        <section class="bottom-cta"><div><h2>Get a clearer view of your logistics.</h2><p>Sign in to continue to your CargoTrace workspace.</p></div><a class="button" href="{{ route('login') }}">Sign in to CargoTrace <span aria-hidden="true">→</span></a></section>
    </main>
    <footer><span>© {{ now()->year }} CargoTrace. All rights reserved.</span><span>Global Shipment Visibility</span></footer>
</div>
</body>
</html>
