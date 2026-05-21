<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="LulaVend — South Africa's trusted digital vending platform for prepaid electricity, airtime, data bundles and DStv payments. Fast, secure, 24/7.">
  <meta name="keywords" content="electricity tokens, prepaid electricity, airtime, data bundles, DStv payment, South Africa, digital vending">
  <meta property="og:title" content="LulaVend | Instant Electricity, Airtime & Bill Payments">
  <meta property="og:description" content="Buy prepaid electricity, airtime, data and pay bills instantly. Available 24/7 for customers and agents across South Africa.">
  <meta property="og:type" content="website">
  <title>LulaVend | Electricity, Airtime, Data & Bill Payments</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    :root {
      --navy:       #04143a;
      --navy2:      #071e55;
      --blue:       #0b35c4;
      --accent:     #f0a500;
      --accent2:    #ffbf33;
      --soft-bg:    #f4f6fb;
      --card-bg:    #ffffff;
      --text:       #0d1b3e;
      --muted:      #6b7694;
      --border:     rgba(0,0,0,0.07);
      --radius:     20px;
      --radius-lg:  32px;
      --shadow:     0 8px 32px rgba(4,20,58,0.10);
      --shadow-lg:  0 20px 64px rgba(4,20,58,0.16);
      --transition: 0.3s cubic-bezier(0.4,0,0.2,1);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body { font-family: 'Plus Jakarta Sans', Inter, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: var(--text); background: #fff; overflow-x: hidden; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; text-rendering: optimizeLegibility; font-feature-settings: 'kern' 1, 'liga' 1, 'calt' 1; }
    h1,h2,h3,h4,h5,h6 { font-family: 'Space Grotesk', 'Plus Jakarta Sans', system-ui, sans-serif; letter-spacing: -0.035em; }
    p, a, button, input, select, textarea, li, small, span { font-family: inherit; }

    /* NAV */
    .lv-nav { position: fixed; top: 0; left: 0; right: 0; z-index: 1000; padding: 18px 0; transition: background var(--transition), box-shadow var(--transition), padding var(--transition); }
    .lv-nav.scrolled { background: rgba(255,255,255,0.96); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); box-shadow: 0 2px 24px rgba(4,20,58,0.08); padding: 12px 0; }
    .lv-nav .container { display: flex; align-items: center; justify-content: space-between; }
    .lv-brand { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 1.58rem; color: var(--navy); text-decoration: none; letter-spacing: -0.5px; }
    .lv-brand span { color: var(--blue); }
    .lv-nav-links { display: flex; align-items: center; gap: 4px; list-style: none; }
    .lv-nav-links a { color: var(--text); text-decoration: none; font-weight: 650; font-size: 0.9rem; letter-spacing: -0.01em; padding: 8px 14px; border-radius: 50px; transition: color var(--transition), background var(--transition); }
    .lv-nav-links a:hover { color: var(--blue); background: rgba(11,53,196,0.06); }
    .lv-nav-cta { display: flex; align-items: center; gap: 10px; }
    .btn-nav-login { color: var(--navy); text-decoration: none; font-weight: 700; font-size: 0.9rem; letter-spacing: -0.01em; padding: 8px 20px; border-radius: 50px; border: 1.5px solid var(--border); transition: all var(--transition); }
    .btn-nav-login:hover { border-color: var(--blue); color: var(--blue); }
    .btn-nav-register { background: var(--blue); color: #fff !important; text-decoration: none; font-weight: 750; font-size: 0.9rem; letter-spacing: -0.01em; padding: 9px 22px; border-radius: 50px; transition: all var(--transition); box-shadow: 0 4px 16px rgba(11,53,196,0.3); }
    .btn-nav-register:hover { background: var(--navy2); transform: translateY(-1px); box-shadow: 0 6px 24px rgba(11,53,196,0.4); }
    .nav-toggle { display: none; background: none; border: 1.5px solid var(--border); border-radius: 10px; padding: 7px 10px; cursor: pointer; color: var(--navy); }
    .mobile-menu { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: #fff; z-index: 999; flex-direction: column; align-items: center; justify-content: center; gap: 24px; }
    .mobile-menu.open { display: flex; }
    .mobile-menu a { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-size: 2rem; font-weight: 700; color: var(--navy); text-decoration: none; }
    .mobile-menu a:hover { color: var(--blue); }
    .mobile-close { position: absolute; top: 24px; right: 24px; background: none; border: none; font-size: 1.8rem; color: var(--navy); cursor: pointer; }
    @media(max-width:991px){ .lv-nav-links, .lv-nav-cta { display: none; } .nav-toggle { display: flex; align-items: center; } }

    /* HERO */
    .hero { min-height: 100vh; background: linear-gradient(135deg, var(--navy) 0%, var(--navy2) 55%, #0d2a7a 100%); display: flex; align-items: center; position: relative; overflow: hidden; padding: 120px 0 80px; isolation: isolate; }
    .hero::before { content: ''; position: absolute; inset: 0; background:
      linear-gradient(90deg, rgba(4,20,58,0.9) 0%, rgba(4,20,58,0.75) 38%, rgba(4,20,58,0.56) 58%, rgba(4,20,58,0.72) 100%),
      radial-gradient(ellipse at 70% 50%, rgba(11,53,196,0.28) 0%, transparent 65%);
      z-index: 1;
    }
    .hero-slider { position: absolute; inset: 0; z-index: 0; }
    .hero-slide { position: absolute; inset: 0; opacity: 0; transition: opacity 1.2s ease, transform 7s ease; background-size: cover; background-position: center center; background-repeat: no-repeat; transform: scale(1.03); }
    .hero-slide.is-active { opacity: 1; transform: scale(1.08); }
    .hero-slide::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(4,20,58,0.16) 0%, rgba(4,20,58,0.26) 100%); }
    .hero-slider-indicators { position: absolute; left: 50%; bottom: 24px; transform: translateX(-50%); display: flex; align-items: center; gap: 10px; z-index: 3; }
    .hero-slider-dot { width: 10px; height: 10px; border: none; border-radius: 50%; background: rgba(255,255,255,0.32); box-shadow: 0 0 0 1px rgba(255,255,255,0.2) inset; transition: all var(--transition); cursor: pointer; }
    .hero-slider-dot.active { width: 28px; border-radius: 999px; background: var(--accent); box-shadow: 0 8px 20px rgba(240,165,0,0.35); }
    .hero-dot-grid { position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.05) 1px, transparent 1px); background-size: 40px 40px; pointer-events: none; z-index: 2; }
    .hero-glow { position: absolute; border-radius: 50%; filter: blur(80px); pointer-events: none; }
    .hero-glow-1 { width: 500px; height: 500px; background: rgba(11,53,196,0.3); top: -100px; right: -50px; }
    .hero-glow-2 { width: 350px; height: 350px; background: rgba(240,165,0,0.1); bottom: -80px; left: -60px; }
    .hero-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(240,165,0,0.15); border: 1px solid rgba(240,165,0,0.3); color: var(--accent2); border-radius: 50px; padding: 7px 16px; font-size: 0.8rem; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase; margin-bottom: 28px; }
    .hero-badge .pulse-dot { width: 7px; height: 7px; background: var(--accent); border-radius: 50%; animation: pulse 2s infinite; }
    @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.5;transform:scale(0.85)} }
    .hero h1 { font-size: clamp(2.45rem, 5.7vw, 4.45rem); font-weight: 700; color: #fff; line-height: 1.04; letter-spacing: -0.055em; margin-bottom: 24px; }
    .hero h1 .accent-text { color: var(--accent); }
    .hero-sub { font-size: clamp(1rem, 1.7vw, 1.14rem); color: rgba(255,255,255,0.72); line-height: 1.75; max-width: 520px; margin-bottom: 40px; }
    .hero-actions { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 56px; }
    .btn-hero-primary { background: var(--accent); color: var(--navy); font-weight: 800; font-size: 0.96rem; letter-spacing: -0.015em; padding: 14px 32px; border-radius: 50px; text-decoration: none; transition: all var(--transition); box-shadow: 0 8px 28px rgba(240,165,0,0.35); display: inline-flex; align-items: center; gap: 8px; }
    .btn-hero-primary:hover { background: var(--accent2); transform: translateY(-2px); box-shadow: 0 12px 36px rgba(240,165,0,0.45); color: var(--navy); }
    .btn-hero-secondary { background: rgba(255,255,255,0.1); color: #fff; border: 1.5px solid rgba(255,255,255,0.25); font-weight: 750; font-size: 0.96rem; letter-spacing: -0.015em; padding: 14px 32px; border-radius: 50px; text-decoration: none; transition: all var(--transition); backdrop-filter: blur(8px); display: inline-flex; align-items: center; gap: 8px; }
    .btn-hero-secondary:hover { background: rgba(255,255,255,0.18); border-color: rgba(255,255,255,0.45); color: #fff; transform: translateY(-2px); }
    .hero-stats { display: flex; gap: 40px; flex-wrap: wrap; }
    .hero-stat h3 { font-size: 2rem; font-weight: 800; color: #fff; letter-spacing: -1px; line-height: 1; }
    .hero-stat p { color: rgba(255,255,255,0.5); font-size: 0.82rem; font-weight: 500; margin-top: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
    .hero-stat-divider { width: 1px; background: rgba(255,255,255,0.12); height: 44px; align-self: center; }

    /* PHONE */
    .phone-wrap { position: relative; display: flex; justify-content: center; }
    .phone-outer { width: 280px; background: #0d1530; border-radius: 44px; padding: 12px; box-shadow: 0 40px 100px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.06); position: relative; z-index: 2; animation: floatPhone 5s ease-in-out infinite; }
    @keyframes floatPhone { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-14px)} }
    .phone-screen { background: #f4f6fb; border-radius: 34px; padding: 20px; overflow: hidden; }
    .phone-notch { width: 80px; height: 8px; background: #0d1530; border-radius: 8px; margin: 0 auto 16px; }
    .ph-header { background: linear-gradient(135deg,#04143a,#0b35c4); border-radius: 20px; padding: 16px; color: #fff; margin-bottom: 14px; }
    .ph-greeting { font-size: 10px; opacity: 0.6; font-weight: 500; }
    .ph-name { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 15px; margin-top: 2px; }
    .ph-balance-label { font-size: 9px; opacity: 0.55; text-transform: uppercase; letter-spacing: 0.8px; margin-top: 14px; margin-bottom: 3px; }
    .ph-balance { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-size: 26px; font-weight: 800; letter-spacing: -1px; }
    .ph-badge { display: inline-block; background: rgba(16,185,129,0.2); color: #10b981; border-radius: 20px; font-size: 9px; font-weight: 700; padding: 3px 9px; margin-top: 6px; }
    .ph-services { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
    .ph-svc { background: #fff; border-radius: 14px; padding: 14px 10px; text-align: center; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .ph-svc i { font-size: 20px; display: block; margin-bottom: 6px; }
    .ph-svc span { font-size: 10px; font-weight: 700; color: #0d1b3e; }
    .ph-txn { background: #fff; border-radius: 14px; padding: 13px 14px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .ph-txn-label { font-size: 9px; color: #9099b5; font-weight: 600; text-transform: uppercase; letter-spacing: 0.7px; margin-bottom: 8px; }
    .ph-txn-row { display: flex; justify-content: space-between; align-items: center; }
    .ph-txn-name { font-size: 11px; font-weight: 700; color: #0d1b3e; }
    .ph-txn-amount { font-size: 11px; font-weight: 800; color: #0d1b3e; }
    .ph-txn-status { font-size: 9px; color: #10b981; font-weight: 600; }
    .phone-floater { position: absolute; background: #fff; border-radius: 16px; padding: 12px 16px; box-shadow: 0 16px 48px rgba(0,0,0,0.18); white-space: nowrap; z-index: 3; }
    .ph-float-1 { top: 20%; left: -80px; animation: floatCard1 6s ease-in-out infinite 1s; }
    .ph-float-2 { bottom: 22%; right: -80px; animation: floatCard2 6s ease-in-out infinite 2s; }
    @keyframes floatCard1 { 0%,100%{transform:translateY(0) rotate(-2deg)} 50%{transform:translateY(-10px) rotate(-2deg)} }
    @keyframes floatCard2 { 0%,100%{transform:translateY(0) rotate(2deg)} 50%{transform:translateY(10px) rotate(2deg)} }
    .pf-icon { font-size: 18px; }
    .pf-text { font-size: 10px; font-weight: 700; color: #0d1b3e; }
    .pf-sub { font-size: 9px; color: #9099b5; }
    @media(max-width:991px){ .phone-wrap { margin-top: 60px; } .ph-float-1,.ph-float-2 { display: none; } }

    /* TRUST BAR */
    .trust-bar { background: var(--soft-bg); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); padding: 20px 0; }
    .trust-bar-inner { display: flex; align-items: center; justify-content: center; gap: 40px; flex-wrap: wrap; }
    .trust-item { display: flex; align-items: center; gap: 10px; color: var(--muted); font-size: 0.88rem; font-weight: 600; }
    .trust-item i { color: var(--blue); font-size: 1.2rem; }

    /* SECTIONS */
    .section { padding: 100px 0; }
    .section-sm { padding: 60px 0; }
    .section-label { display: inline-flex; align-items: center; gap: 8px; font-size: 0.78rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--blue); background: rgba(11,53,196,0.08); border-radius: 50px; padding: 6px 14px; margin-bottom: 18px; }
    .section-title { font-size: clamp(1.9rem, 3.5vw, 2.8rem); font-weight: 800; color: var(--navy); letter-spacing: -0.8px; line-height: 1.15; }
    .section-sub { font-size: 1.05rem; color: var(--muted); max-width: 560px; line-height: 1.7; margin-top: 14px; }

    /* SERVICES */
    .services-bg { background: var(--soft-bg); }
    .svc-card { background: var(--card-bg); border-radius: var(--radius-lg); padding: 36px 30px; border: 1px solid var(--border); box-shadow: var(--shadow); height: 100%; transition: all var(--transition); position: relative; overflow: hidden; }
    .svc-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, var(--blue), #5b8fff); transform: scaleX(0); transform-origin: left; transition: transform var(--transition); }
    .svc-card:hover::before { transform: scaleX(1); }
    .svc-card:hover { transform: translateY(-8px); box-shadow: var(--shadow-lg); }
    .svc-icon { width: 64px; height: 64px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 1.7rem; margin-bottom: 24px; }
    .svc-icon.amber { background: rgba(240,165,0,0.12); color: var(--accent); }
    .svc-icon.blue { background: rgba(11,53,196,0.1); color: var(--blue); }
    .svc-icon.green { background: rgba(16,185,129,0.1); color: #10b981; }
    .svc-icon.red { background: rgba(239,68,68,0.1); color: #ef4444; }
    .svc-card h4 { font-size: 1.2rem; font-weight: 700; color: var(--navy); margin-bottom: 12px; }
    .svc-card p { color: var(--muted); line-height: 1.7; font-size: 0.95rem; margin-bottom: 20px; }
    .svc-link { color: var(--blue); font-weight: 700; font-size: 0.88rem; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; transition: gap var(--transition); }
    .svc-link:hover { gap: 10px; color: var(--blue); }

    /* HOW IT WORKS */
    .step-card { display: flex; gap: 24px; align-items: flex-start; padding: 28px; border-radius: var(--radius); background: #fff; border: 1px solid var(--border); box-shadow: var(--shadow); }
    .step-num { width: 48px; height: 48px; border-radius: 14px; background: linear-gradient(135deg, var(--blue), #5b8fff); color: #fff; font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .step-card h5 { font-size: 1rem; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
    .step-card p { color: var(--muted); font-size: 0.9rem; line-height: 1.65; margin: 0; }
    .step-connector { width: 2px; height: 28px; background: linear-gradient(to bottom, var(--blue), transparent); margin: 0 auto; opacity: 0.2; }

    /* FEATURES DARK */
    .features-dark { background: var(--navy); }
    .feat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
    .feat-card { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08); border-radius: var(--radius); padding: 28px; transition: all var(--transition); }
    .feat-card:hover { background: rgba(255,255,255,0.09); border-color: rgba(255,255,255,0.16); transform: translateY(-4px); }
    .feat-icon { font-size: 1.6rem; margin-bottom: 18px; display: block; }
    .feat-card h5 { font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 10px; }
    .feat-card p { color: rgba(255,255,255,0.5); font-size: 0.9rem; line-height: 1.65; margin: 0; }

    /* AGENTS */
    .agents-section { background: linear-gradient(135deg, #f4f6fb, #eef1f9); }
    .agents-card { background: linear-gradient(135deg, var(--navy2), #0b35c4); border-radius: 40px; padding: 64px 56px; box-shadow: 0 32px 80px rgba(4,20,58,0.2); position: relative; overflow: hidden; }
    .agents-card::after { content: ''; position: absolute; top: -80px; right: -80px; width: 350px; height: 350px; border-radius: 50%; background: rgba(255,255,255,0.05); pointer-events: none; }
    .agents-card h2 { color: #fff; font-size: clamp(1.8rem, 3vw, 2.5rem); font-weight: 800; letter-spacing: -0.8px; margin-bottom: 18px; }
    .agents-card p { color: rgba(255,255,255,0.65); font-size: 1.05rem; line-height: 1.7; max-width: 420px; margin-bottom: 36px; }
    .agents-perks { display: flex; flex-direction: column; gap: 12px; margin-bottom: 36px; }
    .agent-perk { display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.8); font-size: 0.95rem; font-weight: 500; }
    .agent-perk i { color: var(--accent); }
    .btn-agent-cta { background: var(--accent); color: var(--navy); font-weight: 700; font-size: 1rem; padding: 14px 32px; border-radius: 50px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 8px 28px rgba(240,165,0,0.4); transition: all var(--transition); }
    .btn-agent-cta:hover { background: var(--accent2); transform: translateY(-2px); color: var(--navy); }
    .agents-stats { display: flex; gap: 36px; flex-wrap: wrap; margin-bottom: 28px; }
    .agent-stat h3 { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-size: 1.8rem; font-weight: 800; color: #fff; letter-spacing: -1px; }
    .agent-stat p { color: rgba(255,255,255,0.5); font-size: 0.8rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.6px; margin-top: 4px; }
    @media(max-width:767px){ .agents-card { padding: 40px 28px; } }

    /* NETWORKS */
    .network-pill { display: inline-flex; align-items: center; gap: 10px; background: #fff; border: 1px solid var(--border); border-radius: 50px; padding: 12px 22px; font-weight: 700; font-size: 0.95rem; color: var(--navy); box-shadow: var(--shadow); transition: all var(--transition); }
    .network-pill:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
    .ndot { width: 10px; height: 10px; border-radius: 50%; }

    /* TESTIMONIALS */
    .testi-bg { background: var(--soft-bg); }
    .testi-card { background: #fff; border-radius: var(--radius-lg); padding: 36px 32px; border: 1px solid var(--border); box-shadow: var(--shadow); height: 100%; }
    .testi-stars { color: var(--accent); font-size: 0.9rem; letter-spacing: 2px; margin-bottom: 16px; }
    .testi-text { font-size: 0.98rem; color: var(--text); line-height: 1.75; margin-bottom: 24px; font-style: italic; }
    .testi-author { display: flex; align-items: center; gap: 14px; }
    .testi-avatar { width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, var(--blue), #5b8fff); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 1rem; font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; flex-shrink: 0; }
    .testi-name { font-weight: 700; color: var(--navy); font-size: 0.95rem; }
    .testi-role { font-size: 0.8rem; color: var(--muted); }

    /* FAQ */
    .faq-item { border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 12px; }
    .faq-q { width: 100%; background: #fff; border: none; padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 1rem; color: var(--navy); cursor: pointer; text-align: left; transition: background var(--transition); }
    .faq-q:hover { background: var(--soft-bg); }
    .faq-q i { transition: transform var(--transition); color: var(--blue); flex-shrink: 0; margin-left: 12px; }
    .faq-q.open i { transform: rotate(45deg); }
    .faq-a { padding: 0 24px 20px; color: var(--muted); line-height: 1.7; font-size: 0.95rem; background: #fff; display: none; }
    .faq-a.open { display: block; }

    /* FINAL CTA */
    .final-cta-wrap { background: linear-gradient(135deg, var(--navy), #0b35c4); border-radius: 40px; padding: 80px 60px; text-align: center; position: relative; overflow: hidden; box-shadow: 0 32px 80px rgba(4,20,58,0.25); }
    .final-cta-wrap::before { content: ''; position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.03) 1px, transparent 1px); background-size: 32px 32px; pointer-events: none; }
    .final-cta-wrap h2 { font-size: clamp(1.8rem, 3.5vw, 2.8rem); font-weight: 800; color: #fff; letter-spacing: -1px; margin-bottom: 18px; position: relative; }
    .final-cta-wrap p { color: rgba(255,255,255,0.6); font-size: 1.1rem; max-width: 500px; margin: 0 auto 40px; line-height: 1.7; position: relative; }
    .final-cta-actions { display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; position: relative; }
    @media(max-width:576px){ .final-cta-wrap { padding: 52px 28px; } }

    /* FOOTER */
    footer { background: var(--navy); color: rgba(255,255,255,0.6); }
    .footer-top { padding: 72px 0 48px; border-bottom: 1px solid rgba(255,255,255,0.07); }
    .footer-brand { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-weight: 800; font-size: 1.6rem; color: #fff; letter-spacing: -0.5px; text-decoration: none; display: inline-block; margin-bottom: 14px; }
    .footer-brand span { color: var(--accent); }
    .footer-desc { font-size: 0.9rem; color: rgba(255,255,255,0.4); line-height: 1.7; max-width: 300px; }
    .footer-heading { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 0.85rem; color: #fff; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 20px; }
    .footer-links { list-style: none; display: flex; flex-direction: column; gap: 10px; }
    .footer-links a { color: rgba(255,255,255,0.4); text-decoration: none; font-size: 0.9rem; transition: color var(--transition); }
    .footer-links a:hover { color: #fff; }
    .footer-bottom { padding: 24px 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .footer-bottom p { font-size: 0.85rem; color: rgba(255,255,255,0.3); margin: 0; }
    .footer-socials { display: flex; gap: 12px; }
    .social-btn { width: 36px; height: 36px; border-radius: 50%; background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.1); color: rgba(255,255,255,0.5); display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 0.9rem; transition: all var(--transition); }
    .social-btn:hover { background: var(--blue); border-color: var(--blue); color: #fff; }

    /* SCROLL REVEAL */
    .reveal { opacity: 0; transform: translateY(28px); transition: opacity 0.65s ease, transform 0.65s ease; }
    .reveal.visible { opacity: 1; transform: translateY(0); }
    .reveal-delay-1 { transition-delay: 0.1s; }
    .reveal-delay-2 { transition-delay: 0.2s; }
    .reveal-delay-3 { transition-delay: 0.3s; }
    .reveal-delay-4 { transition-delay: 0.4s; }


    /* MODERN FONT TUNING */
    .hero-badge, .footer-heading { letter-spacing: 0.08em; }
    .feature-card h3, .service-card h3, .step-content h3, .testi-card h4 { letter-spacing: -0.025em; }
    .feature-card p, .service-card p, .step-content p, .faq-a, .testi-card p { line-height: 1.72; }
    @media (max-width: 575px) {
      .hero h1 { letter-spacing: -0.048em; }
      .mobile-menu a { font-size: 1.65rem; letter-spacing: -0.04em; }
      .btn-hero-primary, .btn-hero-secondary { width: 100%; justify-content: center; }
      .hero-actions { gap: 10px; }
      .hero-slider-indicators { bottom: 14px; }
    }
  </style>
</head>
<body>

<!-- MOBILE MENU -->
<div class="mobile-menu" id="mobileMenu">
  <button class="mobile-close" onclick="closeMobile()"><i class="bi bi-x-lg"></i></button>
  <a href="#services" onclick="closeMobile()">Services</a>
  <a href="#how-it-works" onclick="closeMobile()">How It Works</a>
  <a href="#agents" onclick="closeMobile()">For Agents</a>
  <a href="#faq" onclick="closeMobile()">FAQ</a>
  <a href="login.php" style="font-size:1rem;padding:14px 36px;" class="btn-nav-register">Login</a>
  <a href="register.php" style="color:var(--blue);font-size:1.1rem;">Create Account</a>
</div>

<!-- NAVBAR -->
<nav class="lv-nav" id="navbar">
  <div class="container">
    <a href="index.php" class="lv-brand"><img src="" alt="" class="lv-logo-img"><span>LulaVend</span></a>
    <ul class="lv-nav-links">
      <li><a href="#services">Services</a></li>
      <li><a href="#how-it-works">How It Works</a></li>
      <li><a href="#agents">For Agents</a></li>
      <li><a href="#faq">FAQ</a></li>
    </ul>
    <div class="lv-nav-cta">
      <a href="login.php" class="btn-nav-login">Login</a>
      <a href="register.php" class="btn-nav-register">Get Started</a>
    </div>
    <button class="nav-toggle" onclick="openMobile()"><i class="bi bi-list" style="font-size:1.3rem"></i></button>
  </div>
</nav>

<!-- HERO -->
<header class="hero">
  <div class="hero-slider" id="heroSlider" aria-hidden="true">
    <div class="hero-slide is-active" style="background-image:url('assets/img/hero/hero-slide-1.png');"></div>
    <div class="hero-slide" style="background-image:url('assets/img/hero/hero-slide-2.png');"></div>
    <div class="hero-slide" style="background-image:url('assets/img/hero/hero-slide-3.png');"></div>
  </div>
  <div class="hero-dot-grid"></div>
  <div class="hero-glow hero-glow-1"></div>
  <div class="hero-glow hero-glow-2"></div>
  <div class="hero-slider-indicators" id="heroSliderIndicators" aria-label="Hero background slider controls">
    <button class="hero-slider-dot active" type="button" aria-label="Show hero slide 1"></button>
    <button class="hero-slider-dot" type="button" aria-label="Show hero slide 2"></button>
    <button class="hero-slider-dot" type="button" aria-label="Show hero slide 3"></button>
  </div>
  <div class="container position-relative" style="z-index:3;">
    <div class="row align-items-center gy-5">
      <div class="col-lg-6">
        <div class="hero-badge"><span class="pulse-dot"></span> South Africa's Digital Vending Platform</div>
        <h1>Instant Utilities.<br><span class="accent-text">Anywhere.</span><br>Anytime.</h1>
        <p class="hero-sub">Buy prepaid electricity tokens, airtime, data bundles and pay DStv bills in seconds. LulaVend is built for South Africans — secure, fast, and accessible 24/7.</p>
        <div class="hero-actions">
          <a href="register.php" class="btn-hero-primary"><i class="bi bi-person-plus-fill"></i> Create Free Account</a>
          <a href="agent-register.php" class="btn-hero-secondary"><i class="bi bi-people-fill"></i> Become an Agent</a>
        </div>
        <div class="hero-stats">
          <div class="hero-stat"><h3>24/7</h3><p>Always Online</p></div>
          <div class="hero-stat-divider"></div>
          <div class="hero-stat"><h3>4+</h3><p>Core Services</p></div>
          <div class="hero-stat-divider"></div>
          <div class="hero-stat"><h3>100%</h3><p>Secure Payments</p></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="phone-wrap">
          <div class="phone-floater ph-float-1">
            <div class="pf-icon">⚡</div>
            <div class="pf-text">Electricity Token Sent</div>
            <div class="pf-sub">Just now · R250.00</div>
          </div>
          <div class="phone-floater ph-float-2">
            <div class="pf-icon">✅</div>
            <div class="pf-text">Payment Successful</div>
            <div class="pf-sub">DStv · R799.00</div>
          </div>
          <div class="phone-outer">
            <div class="phone-screen">
              <div class="phone-notch"></div>
              <div class="ph-header">
                <div class="ph-greeting">Welcome back 👋</div>
                <div class="ph-name">LulaVend</div>
                <div class="ph-balance-label">Wallet Balance</div>
                <div class="ph-balance">R 2,450.00</div>
                <div class="ph-badge">● Active Account</div>
              </div>
              <div class="ph-services">
                <div class="ph-svc"><i class="bi bi-lightning-charge-fill text-warning"></i><span>Electricity</span></div>
                <div class="ph-svc"><i class="bi bi-phone-fill text-primary"></i><span>Airtime</span></div>
                <div class="ph-svc"><i class="bi bi-wifi text-success"></i><span>Data</span></div>
                <div class="ph-svc"><i class="bi bi-tv-fill text-danger"></i><span>DStv</span></div>
              </div>
              <div class="ph-txn">
                <div class="ph-txn-label">Recent Transaction</div>
                <div class="ph-txn-row">
                  <div class="ph-txn-name">⚡ Eskom Electricity</div>
                  <div class="ph-txn-amount">R 350.00</div>
                </div>
                <div class="ph-txn-status">✓ Successful · Token delivered</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- TRUST BAR -->
<div class="trust-bar">
  <div class="container">
    <div class="trust-bar-inner">
      <div class="trust-item"><i class="bi bi-shield-check-fill"></i> Bank-grade Security</div>
      <div class="trust-item"><i class="bi bi-lightning-charge-fill"></i> Instant Token Delivery</div>
      <div class="trust-item"><i class="bi bi-clock-fill"></i> 24/7 Availability</div>
      <div class="trust-item"><i class="bi bi-receipt"></i> Digital Receipts</div>
      <div class="trust-item"><i class="bi bi-phone-fill"></i> Mobile Friendly</div>
    </div>
  </div>
</div>

<!-- SERVICES -->
<section id="services" class="section services-bg">
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-label reveal"><i class="bi bi-grid-fill"></i> Our Services</div>
      <h2 class="section-title reveal reveal-delay-1">Everything You Need,<br>In One Platform</h2>
      <p class="section-sub mx-auto reveal reveal-delay-2">Essential prepaid and payment services delivered instantly — for individuals, households and businesses across South Africa.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-6 col-lg-3 reveal reveal-delay-1">
        <div class="svc-card">
          <div class="svc-icon amber"><i class="bi bi-lightning-charge-fill"></i></div>
          <h4>Eskom Electricity</h4>
          <p>Purchase prepaid electricity tokens for any Eskom meter. Receive your token instantly via receipt — no queues, no delays.</p>
          <a href="register.php" class="svc-link">Buy Electricity <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-3 reveal reveal-delay-2">
        <div class="svc-card">
          <div class="svc-icon blue"><i class="bi bi-phone-fill"></i></div>
          <h4>Airtime Top-Up</h4>
          <p>Instantly recharge any number across all major South African networks — MTN, Vodacom, Cell C and Telkom. No minimums.</p>
          <a href="register.php" class="svc-link">Buy Airtime <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-3 reveal reveal-delay-3">
        <div class="svc-card">
          <div class="svc-icon green"><i class="bi bi-wifi"></i></div>
          <h4>Data Bundles</h4>
          <p>Browse bundle options for your network and get connected immediately. Daily, weekly and monthly plans available.</p>
          <a href="register.php" class="svc-link">Buy Data <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-md-6 col-lg-3 reveal reveal-delay-4">
        <div class="svc-card">
          <div class="svc-icon red"><i class="bi bi-tv-fill"></i></div>
          <h4>DStv Payments</h4>
          <p>Pay your DStv subscription quickly and securely. Keep entertainment uninterrupted with instant payment confirmation.</p>
          <a href="register.php" class="svc-link">Pay DStv <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section id="how-it-works" class="section">
  <div class="container">
    <div class="row align-items-center gy-5">
      <div class="col-lg-5">
        <div class="section-label reveal"><i class="bi bi-info-circle-fill"></i> How It Works</div>
        <h2 class="section-title reveal reveal-delay-1">Simple, Fast &amp; Secure</h2>
        <p class="section-sub reveal reveal-delay-2">Getting started with LulaVend takes under two minutes. No paperwork. No branches. Just digital convenience at your fingertips.</p>
        <div class="mt-5 reveal reveal-delay-3">
          <a href="register.php" class="btn-nav-register" style="font-size:1rem;padding:14px 32px;display:inline-flex;align-items:center;gap:8px;">Start for Free <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
      <div class="col-lg-6 offset-lg-1 reveal reveal-delay-1">
        <div class="step-card mb-3">
          <div class="step-num">1</div>
          <div><h5>Create Your Account</h5><p>Register in minutes with your name, phone and email. No credit checks — your account is ready immediately.</p></div>
        </div>
        <div class="step-connector"></div>
        <div class="step-card mb-3">
          <div class="step-num">2</div>
          <div><h5>Fund Your Wallet</h5><p>Add funds to your LulaVend wallet using your preferred payment method. Funds are credited instantly and securely.</p></div>
        </div>
        <div class="step-connector"></div>
        <div class="step-card mb-3">
          <div class="step-num">3</div>
          <div><h5>Select a Service &amp; Pay</h5><p>Choose electricity, airtime, data or DStv — enter the details and confirm. Your token or receipt arrives in seconds.</p></div>
        </div>
        <div class="step-connector"></div>
        <div class="step-card">
          <div class="step-num">4</div>
          <div><h5>Receive Your Digital Receipt</h5><p>Every transaction generates a downloadable receipt. Review your full history anytime from your dashboard.</p></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PLATFORM FEATURES -->
<section class="section features-dark">
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-label reveal" style="background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.7)"><i class="bi bi-stars"></i> Platform Features</div>
      <h2 class="section-title text-white reveal reveal-delay-1">Built for Reliability &amp; Scale</h2>
      <p class="section-sub mx-auto reveal reveal-delay-2" style="color:rgba(255,255,255,0.5)">LulaVend is engineered with enterprise-grade infrastructure to ensure every transaction is fast, accurate and protected.</p>
    </div>
    <div class="feat-grid reveal reveal-delay-1">
      <div class="feat-card"><span class="feat-icon">🔐</span><h5>Secure Authentication</h5><p>Session-based login with bcrypt password hashing and CSRF protection on every form submission.</p></div>
      <div class="feat-card"><span class="feat-icon">🧾</span><h5>Instant Digital Receipts</h5><p>Every purchase generates a full receipt with transaction ID, timestamp and token details — printable on demand.</p></div>
      <div class="feat-card"><span class="feat-icon">📊</span><h5>Transaction Dashboard</h5><p>Review your full purchase history, filter by date or service type, and export records for reconciliation.</p></div>
      <div class="feat-card"><span class="feat-icon">🔌</span><h5>API-Ready Integration</h5><p>Built for live provider connections — Eskom XMLVend, major airtime wholesalers and DStv APIs plug in seamlessly.</p></div>
      <div class="feat-card"><span class="feat-icon">👥</span><h5>Agent Reseller Network</h5><p>Agents register, receive verified accounts and earn commission on every sale — fully tracked in the admin panel.</p></div>
      <div class="feat-card"><span class="feat-icon">⚙️</span><h5>Admin Control Panel</h5><p>Approve agents, manage users, monitor API logs, configure services and view platform analytics from one hub.</p></div>
      <div class="feat-card"><span class="feat-icon">📱</span><h5>Mobile-First Experience</h5><p>Fully responsive and optimised for smartphone use — customers transact comfortably on any device or screen size.</p></div>
      <div class="feat-card"><span class="feat-icon">💳</span><h5>Wallet System</h5><p>Top up your balance once and spend across all services. Full balance visibility and transaction flow control.</p></div>
    </div>
  </div>
</section>

<!-- NETWORKS -->
<section class="section-sm" style="background:var(--soft-bg)">
  <div class="container text-center">
    <div class="section-label d-inline-flex mb-4 reveal"><i class="bi bi-broadcast"></i> Supported Networks &amp; Providers</div>
    <div class="d-flex justify-content-center flex-wrap gap-3 reveal reveal-delay-1">
      <div class="network-pill"><span class="ndot" style="background:#003F7F"></span> Eskom</div>
      <div class="network-pill"><span class="ndot" style="background:#FFC800"></span> MTN</div>
      <div class="network-pill"><span class="ndot" style="background:#E60000"></span> Vodacom</div>
      <div class="network-pill"><span class="ndot" style="background:#005FAA"></span> Cell C</div>
      <div class="network-pill"><span class="ndot" style="background:#0082CB"></span> Telkom</div>
      <div class="network-pill"><i class="bi bi-tv-fill text-danger" style="font-size:0.85rem"></i> DStv</div>
    </div>
  </div>
</section>

<!-- AGENT CTA -->
<section id="agents" class="section agents-section">
  <div class="container">
    <div class="agents-card">
      <div class="row align-items-center gy-5 position-relative" style="z-index:2">
        <div class="col-lg-6">
          <div class="section-label" style="background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.8)"><i class="bi bi-people-fill"></i> Agent Programme</div>
          <h2>Earn While You Vend</h2>
          <p>Join LulaVend's growing agent network. Resell prepaid services, earn commission on every transaction, and build a sustainable income stream.</p>
          <div class="agents-perks">
            <div class="agent-perk"><i class="bi bi-check-circle-fill"></i> Commission on every electricity, airtime and data sale</div>
            <div class="agent-perk"><i class="bi bi-check-circle-fill"></i> Dedicated agent dashboard and transaction history</div>
            <div class="agent-perk"><i class="bi bi-check-circle-fill"></i> Quick approval — start selling within 24 hours</div>
            <div class="agent-perk"><i class="bi bi-check-circle-fill"></i> Full receipt and reconciliation support</div>
          </div>
          <a href="agent-register.php" class="btn-agent-cta"><i class="bi bi-person-badge-fill"></i> Register as Agent</a>
        </div>
        <div class="col-lg-5 offset-lg-1">
          <div class="agents-stats">
            <div class="agent-stat"><h3>R0</h3><p>Startup Cost</p></div>
            <div class="agent-stat"><h3>24h</h3><p>Approval Time</p></div>
            <div class="agent-stat"><h3>4+</h3><p>Revenue Streams</p></div>
          </div>
          <div class="p-4 rounded-4" style="background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12)">
            <div class="d-flex align-items-center gap-3 mb-3">
              <div style="width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.15);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-family:'Space Grotesk','Plus Jakarta Sans',sans-serif;flex-shrink:0">T</div>
              <div><div style="color:#fff;font-weight:700;font-size:0.9rem">Thabo M. · Agent</div><div style="color:rgba(255,255,255,0.4);font-size:0.8rem">Johannesburg, GP</div></div>
            </div>
            <p style="color:rgba(255,255,255,0.65);font-size:0.9rem;line-height:1.65;font-style:italic;margin:0">"LulaVend makes it easy to run my vending business from a single platform. Commission payments are reliable and the dashboard is excellent."</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section testi-bg">
  <div class="container">
    <div class="text-center mb-5">
      <div class="section-label reveal"><i class="bi bi-chat-quote-fill"></i> Customer Reviews</div>
      <h2 class="section-title reveal reveal-delay-1">What Our Customers Say</h2>
    </div>
    <div class="row g-4">
      <div class="col-md-4 reveal reveal-delay-1">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <p class="testi-text">"Bought electricity for my meter at midnight — token arrived in under 30 seconds. This is exactly what I needed. No more queuing at the shops."</p>
          <div class="testi-author"><div class="testi-avatar">N</div><div><div class="testi-name">Nomsa D.</div><div class="testi-role">Household Customer · Soweto</div></div></div>
        </div>
      </div>
      <div class="col-md-4 reveal reveal-delay-2">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <p class="testi-text">"As an agent, I manage airtime and data sales for my whole neighbourhood. The dashboard is clean, commissions are accurate, and support responds fast."</p>
          <div class="testi-author"><div class="testi-avatar">S</div><div><div class="testi-name">Sipho K.</div><div class="testi-role">LulaVend Agent · Durban</div></div></div>
        </div>
      </div>
      <div class="col-md-4 reveal reveal-delay-3">
        <div class="testi-card">
          <div class="testi-stars">★★★★★</div>
          <p class="testi-text">"I use LulaVend for all my prepaid needs — electricity, data and DStv. Having it all in one place saves time and the receipts keep my accounts organised."</p>
          <div class="testi-author"><div class="testi-avatar">L</div><div><div class="testi-name">Lerato M.</div><div class="testi-role">Business Owner · Pretoria</div></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FAQ -->
<section id="faq" class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="text-center mb-5">
          <div class="section-label reveal"><i class="bi bi-question-circle-fill"></i> FAQ</div>
          <h2 class="section-title reveal reveal-delay-1">Frequently Asked Questions</h2>
        </div>
        <div class="reveal reveal-delay-2">
          <div class="faq-item">
            <button class="faq-q" onclick="toggleFaq(this)">How quickly do I receive my electricity token after purchase?<i class="bi bi-plus-lg"></i></button>
            <div class="faq-a">Electricity tokens are delivered within seconds of a successful payment. Your token appears on screen and is included in your downloadable receipt. You can reprint any receipt from your transaction history.</div>
          </div>
          <div class="faq-item">
            <button class="faq-q" onclick="toggleFaq(this)">Which networks are supported for airtime and data?<i class="bi bi-plus-lg"></i></button>
            <div class="faq-a">LulaVend supports all four major South African mobile networks: MTN, Vodacom, Cell C and Telkom. You can top up any number on these networks instantly.</div>
          </div>
          <div class="faq-item">
            <button class="faq-q" onclick="toggleFaq(this)">Is my payment information secure?<i class="bi bi-plus-lg"></i></button>
            <div class="faq-a">Absolutely. LulaVend uses bank-grade security including bcrypt password hashing, CSRF protection, and secure session management. We do not store raw card data — all sensitive payment details are handled by certified payment processors.</div>
          </div>
          <div class="faq-item">
            <button class="faq-q" onclick="toggleFaq(this)">How do I become a LulaVend agent?<i class="bi bi-plus-lg"></i></button>
            <div class="faq-a">Complete the agent registration form with your business and contact details. Our admin team reviews applications within 24 hours. Once approved, you receive full agent access and can begin selling immediately.</div>
          </div>
          <div class="faq-item">
            <button class="faq-q" onclick="toggleFaq(this)">What happens if a transaction fails?<i class="bi bi-plus-lg"></i></button>
            <div class="faq-a">Failed transactions are logged and your wallet is not debited. You can retry immediately or contact our support team. All errors are captured in your transaction history with a full status description.</div>
          </div>
          <div class="faq-item">
            <button class="faq-q" onclick="toggleFaq(this)">Can I use LulaVend on my mobile phone?<i class="bi bi-plus-lg"></i></button>
            <div class="faq-a">Yes — LulaVend is designed mobile-first. The platform works on any smartphone browser with no app download required. The interface is optimised for small screens with fast load times on mobile data connections.</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FINAL CTA -->
<section class="section-sm">
  <div class="container">
    <div class="final-cta-wrap reveal">
      <h2>Ready to Start Vending?</h2>
      <p>Join thousands of South Africans who trust LulaVend for fast, reliable prepaid services — 24 hours a day, 7 days a week.</p>
      <div class="final-cta-actions">
        <a href="register.php" class="btn-hero-primary"><i class="bi bi-person-plus-fill"></i> Create Free Account</a>
        <a href="login.php" class="btn-hero-secondary"><i class="bi bi-box-arrow-in-right"></i> Login to Dashboard</a>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="footer-top">
    <div class="container">
      <div class="row gy-5">
        <div class="col-lg-4">
          <a href="index.php" class="footer-brand"><img src="assets/img/logo.png" alt="LulaVend logo" class="lv-logo-img">Lula<span>Vend</span></a>
          <p class="footer-desc">South Africa's trusted digital vending platform for prepaid electricity, airtime, data bundles and DStv payments. Powered by Lula Payment Solutions.</p>
        </div>
        <div class="col-sm-4 col-lg-2 offset-lg-2">
          <div class="footer-heading">Services</div>
          <ul class="footer-links">
            <li><a href="register.php">Electricity Tokens</a></li>
            <li><a href="register.php">Airtime</a></li>
            <li><a href="register.php">Data Bundles</a></li>
            <li><a href="register.php">DStv Payments</a></li>
          </ul>
        </div>
        <div class="col-sm-4 col-lg-2">
          <div class="footer-heading">Company</div>
          <ul class="footer-links">
            <li><a href="register.php">Create Account</a></li>
            <li><a href="login.php">Login</a></li>
            <li><a href="agent-register.php">Become an Agent</a></li>
          </ul>
        </div>
        <div class="col-sm-4 col-lg-2">
          <div class="footer-heading">Support</div>
          <ul class="footer-links">
            <li><a href="#faq">FAQ</a></li>
            <li><a href="login.php">My Account</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
  <div class="container">
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> LulaVend by Lula Payment Solutions. All rights reserved.</p>
      <div class="footer-socials">
        <a href="#" class="social-btn"><i class="bi bi-facebook"></i></a>
        <a href="#" class="social-btn"><i class="bi bi-twitter-x"></i></a>
        <a href="#" class="social-btn"><i class="bi bi-whatsapp"></i></a>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  /* Navbar scroll */
  const navbar = document.getElementById('navbar');
  window.addEventListener('scroll', () => { navbar.classList.toggle('scrolled', window.scrollY > 40); }, { passive: true });

  /* Mobile menu */
  function openMobile() { document.getElementById('mobileMenu').classList.add('open'); document.body.style.overflow = 'hidden'; }
  function closeMobile() { document.getElementById('mobileMenu').classList.remove('open'); document.body.style.overflow = ''; }

  /* Scroll reveal */
  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); revealObserver.unobserve(e.target); } });
  }, { threshold: 0.1 });
  document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

  /* FAQ */
  function toggleFaq(btn) {
    const answer = btn.nextElementSibling;
    const isOpen = answer.classList.contains('open');
    document.querySelectorAll('.faq-a.open').forEach(a => a.classList.remove('open'));
    document.querySelectorAll('.faq-q.open').forEach(b => b.classList.remove('open'));
    if (!isOpen) { answer.classList.add('open'); btn.classList.add('open'); }
  }

  /* Hero background slider */
  (function () {
    const slides = Array.from(document.querySelectorAll('#heroSlider .hero-slide'));
    const dots = Array.from(document.querySelectorAll('#heroSliderIndicators .hero-slider-dot'));
    if (!slides.length || !dots.length) return;

    let current = 0;
    let autoSlide = null;

    function showSlide(index) {
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
      dots.forEach((dot, i) => {
        dot.classList.toggle('active', i === current);
        dot.setAttribute('aria-current', i === current ? 'true' : 'false');
      });
    }

    function startAutoSlide() {
      clearInterval(autoSlide);
      autoSlide = setInterval(() => showSlide(current + 1), 5000);
    }

    dots.forEach((dot, i) => {
      dot.addEventListener('click', () => {
        showSlide(i);
        startAutoSlide();
      });
    });

    showSlide(0);
    startAutoSlide();
  })();
</script>
</body>
</html>
