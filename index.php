<?php
// =========================================================
// TEMANGSCAPE - INDEX.PHP  (VERSI 3: beranda animasi + peta 4 layer)
// Beranda  : index.php
// Peta     : index.php?halaman=peta
// Foto     : folder asset/
// Proxy    : proxy.php (WMS + WFS ke GeoServer)
// =========================================================
$halaman = isset($_GET['halaman']) ? $_GET['halaman'] : 'beranda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Temangscape | WebGIS Destinasi Temanggung</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<?php if ($halaman === 'peta'): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
html { scroll-behavior: smooth; }
body { font-family: 'Inter', sans-serif; }

/* ========================= TEMA ========================= */
body.theme-dark {
    --bg-page: #16281F; --bg-alt: #10201A; --text-color: #E7ECE6; --text-muted: #B7C7BC;
    --nav-bg: rgba(16, 26, 20, 0.55); --overlay-from: rgba(10, 18, 13, 0.75); --overlay-to: rgba(10, 18, 13, 0.25);
    --toggle-bg: rgba(231, 236, 230, 0.12); --card-bg: rgba(231, 236, 230, 0.06); --card-border: rgba(231, 236, 230, 0.14);
    --chip-border: rgba(231, 236, 230, 0.3); --contour-a: rgba(231, 236, 230, 0.35);
    --contour-b: rgba(127, 169, 127, 0.5); --contour-c: rgba(232, 163, 61, 0.45);
}
body.theme-light {
    --bg-page: #EEF2EA; --bg-alt: #E1E8DD; --text-color: #10201A; --text-muted: #43524A;
    --nav-bg: rgba(238, 242, 234, 0.7); --overlay-from: rgba(16, 32, 26, 0.55); --overlay-to: rgba(16, 32, 26, 0.12);
    --toggle-bg: rgba(16, 32, 26, 0.08); --card-bg: rgba(16, 32, 26, 0.04); --card-border: rgba(16, 32, 26, 0.12);
    --chip-border: rgba(16, 32, 26, 0.22); --contour-a: rgba(16, 32, 26, 0.28);
    --contour-b: rgba(60, 100, 70, 0.4); --contour-c: rgba(200, 130, 30, 0.4);
}
body { background: var(--bg-page); color: var(--text-color); transition: background 0.4s ease, color 0.4s ease; }

/* ========================= NAVIGASI ========================= */
.progress-bar { position: fixed; top: 0; left: 0; width: 100%; height: 3px; z-index: 60; transform: scaleX(0); transform-origin: left; background: linear-gradient(90deg, #2E8B57, #2878C8, #E88916, #8E44AD); }
.navbar {
    position: fixed; top: 0; left: 0; width: 100%; display: flex; align-items: center; justify-content: space-between;
    padding: 18px 32px; z-index: 50; background: var(--nav-bg); backdrop-filter: blur(8px);
    transition: background 0.4s ease, padding 0.3s ease, box-shadow 0.3s ease;
}
.navbar.scrolled { padding: 10px 32px; box-shadow: 0 6px 24px rgba(0,0,0,0.18); }
.navbar .nav-brand { font-family: 'Space Grotesk', sans-serif; font-size: 1.15rem; font-weight: 700; letter-spacing: 1px; color: var(--text-color); }
.nav-aksi { display: flex; align-items: center; gap: 12px; }
.nav-link {
    padding: 8px 18px; border-radius: 50px; border: 1px solid #E8A33D; color: var(--text-color); text-decoration: none;
    font-size: 0.9rem; font-weight: 500; transition: background 0.25s ease, color 0.25s ease;
}
.nav-link:hover { background: #E8A33D; color: #16281F; }
.theme-toggle {
    display: flex; align-items: center; gap: 8px; padding: 8px 16px; background: var(--toggle-bg);
    border: 1px solid var(--chip-border); border-radius: 50px; color: var(--text-color); cursor: pointer;
    font-family: 'Inter', sans-serif; font-size: 0.9rem; transition: transform 0.2s ease;
}
.theme-toggle:hover { transform: translateY(-2px); }
.nav-link:focus-visible, .theme-toggle:focus-visible, .btn-masuk:focus-visible { outline: 2px solid #E8A33D; outline-offset: 3px; }

/* ========================= HERO ========================= */
.hero { position: relative; width: 100%; height: 100vh; min-height: 640px; overflow: hidden; }
.hero-bg-wrap { position: absolute; inset: -20px; transition: transform 0.6s ease-out; will-change: transform; }
.bg-slide {
    position: absolute; inset: 0; background-size: cover; background-position: center; opacity: 0;
    transform: scale(1); transition: opacity 2s ease-in-out, transform 7s ease-in-out;
}
.bg-slide.active { opacity: 1; transform: scale(1.08); z-index: 2; }
.hero-overlay { position: absolute; inset: 0; z-index: 3; background: linear-gradient(100deg, var(--overlay-from) 35%, var(--overlay-to) 100%); transition: background 0.4s ease; }

/* garis kontur yang tergambar lalu melayang pelan */
.kontur-latar { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 3; pointer-events: none; }
.kontur-latar path { fill: none; stroke-width: 1.2; stroke-dasharray: 2600; stroke-dashoffset: 2600; animation: gambarKontur 3.2s ease-out forwards, melayang 16s ease-in-out infinite alternate; }
.kontur-latar path:nth-child(1) { stroke: rgba(255,255,255,0.22); animation-delay: 0.2s, 0s; }
.kontur-latar path:nth-child(2) { stroke: rgba(127,169,127,0.4); animation-delay: 0.5s, 1s; }
.kontur-latar path:nth-child(3) { stroke: rgba(232,163,61,0.35); animation-delay: 0.8s, 2s; }
.kontur-latar path:nth-child(4) { stroke: rgba(255,255,255,0.16); animation-delay: 1.1s, 3s; }
.kontur-latar path:nth-child(5) { stroke: rgba(127,169,127,0.3); animation-delay: 1.4s, 4s; }
@keyframes gambarKontur { to { stroke-dashoffset: 0; } }
@keyframes melayang { from { transform: translate(0, 0); } to { transform: translate(14px, -10px); } }

/* garis silang yang mengikuti kursor, seperti graticule peta */
.crosshair { position: absolute; z-index: 4; pointer-events: none; background: rgba(255,255,255,0.18); opacity: 0; transition: opacity 0.4s ease; }
.crosshair.h { left: 0; top: 0; width: 100%; height: 1px; }
.crosshair.v { left: 0; top: 0; width: 1px; height: 100%; }
.hero.kursor-aktif .crosshair { opacity: 1; }

.geo-tag { position: absolute; top: 96px; left: 32px; z-index: 5; font-family: 'Space Grotesk', monospace; font-size: 0.78rem; letter-spacing: 0.5px; color: #E7ECE6; opacity: 0.9; display: flex; flex-direction: column; gap: 6px; }
.geo-tag .baris { display: flex; align-items: center; gap: 8px; }
.geo-tag .dot { width: 6px; height: 6px; border-radius: 50%; background: #E8A33D; flex-shrink: 0; animation: pulsarTitik 2.4s ease-in-out infinite; }
.geo-kursor { padding-left: 14px; font-size: 0.72rem; color: #C9D6CC; font-variant-numeric: tabular-nums; }
@keyframes pulsarTitik { 0%, 100% { box-shadow: 0 0 0 0 rgba(232,163,61,0.55); } 50% { box-shadow: 0 0 0 7px rgba(232,163,61,0); } }

.hero-content { position: relative; z-index: 5; height: 100%; display: flex; flex-direction: column; justify-content: center; padding: 0 8vw; max-width: 780px; }
.hero-content > * { opacity: 0; animation: naikHalus 0.9s cubic-bezier(0.2, 0.8, 0.2, 1) forwards; }
.hero-content > .hero-title { opacity: 1; animation: none; }
.hero-subtitle { animation-delay: 0.9s !important; }
.kategori-chips { animation-delay: 1.1s !important; }
.btn-masuk { animation-delay: 1.3s !important; }
@keyframes naikHalus { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }

.hero-title { font-family: 'Space Grotesk', sans-serif; font-size: clamp(2.6rem, 7vw, 5rem); font-weight: 700; letter-spacing: 2px; line-height: 1.02; color: #ffffff; text-shadow: 0 4px 24px rgba(0,0,0,0.4); margin-bottom: 18px; }
.huruf { display: inline-block; opacity: 0; transform: translateY(0.7em) rotate(5deg); animation: hurufNaik 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards; }
@keyframes hurufNaik { to { opacity: 1; transform: translateY(0) rotate(0); } }

.hero-subtitle { font-size: 1.08rem; font-weight: 400; line-height: 1.6; max-width: 46ch; color: #EDF1EA; text-shadow: 0 2px 12px rgba(0,0,0,0.35); margin-bottom: 26px; }
.kategori-chips { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 34px; }
.kategori-chips span {
    display: inline-flex; align-items: center; gap: 9px; font-size: 0.82rem; font-weight: 500; padding: 7px 16px 7px 13px; border-radius: 50px;
    border: 1px solid rgba(255,255,255,0.4); color: #ffffff; background: rgba(255,255,255,0.08); backdrop-filter: blur(4px);
    transition: background 0.25s ease, transform 0.25s ease;
}
.kategori-chips span:hover { background: rgba(255,255,255,0.18); transform: translateY(-2px); }
.kategori-chips i { position: relative; width: 8px; height: 8px; border-radius: 50%; background: var(--c); flex-shrink: 0; }
.kategori-chips i::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--c); animation: cincin 2.6s ease-out infinite; animation-delay: var(--d, 0s); }
@keyframes cincin { from { transform: scale(1); opacity: 0.7; } to { transform: scale(3.4); opacity: 0; } }

.btn-masuk {
    position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 10px; width: fit-content; padding: 15px 34px;
    font-family: 'Space Grotesk', sans-serif; font-size: 1rem; font-weight: 600; color: #16281F; background: #E8A33D; border: none;
    border-radius: 50px; text-decoration: none; letter-spacing: 0.3px; box-shadow: 0 10px 28px rgba(232,163,61,0.35);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.btn-masuk::after { content: ''; position: absolute; top: 0; left: -60%; width: 40%; height: 100%; background: linear-gradient(100deg, transparent, rgba(255,255,255,0.55), transparent); transform: skewX(-20deg); }
.btn-masuk:hover::after { left: 130%; transition: left 0.7s ease; }
.btn-masuk:hover { transform: translateY(-3px); box-shadow: 0 14px 32px rgba(232,163,61,0.45); }
.btn-masuk svg { transition: transform 0.3s ease; }
.btn-masuk:hover svg { transform: translateX(4px); }

.scroll-cue { position: absolute; bottom: 86px; left: 8vw; z-index: 5; display: flex; align-items: center; gap: 8px; font-size: 0.8rem; color: #EDF1EA; text-decoration: none; opacity: 0.85; animation: mengambang 2.6s ease-in-out infinite; }
@keyframes mengambang { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(6px); } }

.contour-divider { position: relative; z-index: 6; display: block; width: 100%; line-height: 0; margin-top: -6px; }
.contour-divider svg { width: 100%; height: 90px; display: block; }
.contour-divider .garis-kontur { stroke-dasharray: 2200; stroke-dashoffset: 2200; animation: gambarKontur 2.4s ease-out forwards; }
.contour-divider .garis-kontur:nth-of-type(2) { animation-delay: 0.15s; }
.contour-divider .garis-kontur:nth-of-type(3) { animation-delay: 0.35s; }
.contour-divider .garis-kontur:nth-of-type(4) { animation-delay: 0.55s; }

/* ========================= REVEAL ========================= */
.reveal { opacity: 0; --ty: 26px; transition: opacity 0.7s ease, transform 0.35s ease; }
.reveal.tampak { opacity: 1; --ty: 0px; }
.reveal:not(.kategori-card) { transform: translateY(var(--ty)); transition: opacity 0.7s ease, transform 0.7s ease; }

/* ========================= KATEGORI ========================= */
.kategori-section { background: var(--bg-page); padding: 30px 8vw 90px; }
.section-heading { font-family: 'Space Grotesk', sans-serif; font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 600; max-width: 30ch; margin-bottom: 12px; }
.section-desc { color: var(--text-muted); max-width: 56ch; line-height: 1.6; margin-bottom: 40px; }
.kategori-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
.kategori-card {
    position: relative; overflow: hidden; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 18px; padding: 24px 22px 26px;
    transform: perspective(800px) rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg)) translateY(var(--ty, 0px)); will-change: transform;
    transition: transform 0.35s ease, border-color 0.25s ease, opacity 0.7s ease;
}
.kategori-card:hover { border-color: var(--c); }
.kategori-card::before { content: ''; position: absolute; left: 0; top: 0; width: 100%; height: 3px; background: var(--c); transform: scaleX(0.22); transform-origin: left; transition: transform 0.5s ease; }
.kategori-card:hover::before { transform: scaleX(1); }
.kategori-card::after { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity 0.3s ease; background: radial-gradient(260px circle at var(--mx, 50%) var(--my, 0%), color-mix(in srgb, var(--c) 24%, transparent), transparent 70%); }
.kategori-card:hover::after { opacity: 1; }
.kartu-atas { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
.kartu-ikon { width: 46px; height: 46px; border-radius: 14px; display: flex; align-items: center; justify-content: center; background: color-mix(in srgb, var(--c) 18%, transparent); color: var(--c); transition: transform 0.3s ease; }
.kartu-ikon svg { width: 24px; height: 24px; }
.kategori-card:hover .kartu-ikon { transform: translateY(-3px) rotate(-6deg); }
.kartu-jumlah { font-size: 0.78rem; color: var(--text-muted); }
.kartu-jumlah b { font-family: 'Space Grotesk', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--text-color); margin-right: 4px; font-variant-numeric: tabular-nums; }
.kategori-card h3 { font-family: 'Space Grotesk', sans-serif; font-size: 1.1rem; font-weight: 600; margin-bottom: 8px; }
.kategori-card p { font-size: 0.9rem; color: var(--text-muted); line-height: 1.55; }

/* ========================= INTEGRASI HOTEL ========================= */
.integrasi-section { background: var(--bg-alt); padding: 90px 8vw; display: grid; grid-template-columns: 1fr 1.1fr; gap: 56px; align-items: center; }
.integrasi-section .section-desc { margin-bottom: 28px; }
.langkah { list-style: none; counter-reset: langkah; display: grid; gap: 16px; margin-bottom: 32px; }
.langkah li { counter-increment: langkah; display: flex; gap: 14px; align-items: flex-start; font-size: 0.95rem; line-height: 1.5; color: var(--text-muted); }
.langkah li::before { content: counter(langkah); flex-shrink: 0; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-family: 'Space Grotesk', sans-serif; font-weight: 600; font-size: 0.85rem; color: #16281F; background: #E8A33D; }
.langkah b { color: var(--text-color); font-weight: 600; }
.diagram-wrap { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 22px; padding: 14px; }
.diagram-wrap svg { width: 100%; height: auto; display: block; }
.diagram-wrap figcaption { margin: 6px 8px 4px; font-size: 0.74rem; color: var(--text-muted); }
.svg-label { font-family: 'Space Grotesk', sans-serif; font-size: 13px; font-weight: 600; fill: var(--text-color); text-anchor: middle; }
.svg-jarak { font-family: 'Inter', sans-serif; font-size: 11px; fill: var(--text-muted); text-anchor: middle; }
.svg-pill { fill: var(--bg-page); stroke: var(--card-border); }
.svg-ring { fill: none; stroke: #E8A33D; stroke-width: 1; opacity: 0; transform-box: fill-box; transform-origin: center; animation: ringMenyebar 4.5s ease-out infinite; }
.svg-ring.r2 { animation-delay: 1.5s; }
.svg-ring.r3 { animation-delay: 3s; }
@keyframes ringMenyebar { 0% { transform: scale(0.35); opacity: 0.7; } 100% { transform: scale(1); opacity: 0; } }
.svg-alir { stroke-width: 1.6; stroke-dasharray: 5 7; fill: none; animation: alir 1.4s linear infinite; }
@keyframes alir { to { stroke-dashoffset: -24; } }
.svg-node { transform-box: fill-box; transform-origin: center; animation: napas 3.4s ease-in-out infinite; }
.svg-node.n2 { animation-delay: 0.6s; }
.svg-node.n3 { animation-delay: 1.2s; }
@keyframes napas { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.08); } }

/* ========================= STATISTIK ========================= */
.stats-section { background: var(--bg-page); padding: 64px 8vw; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; text-align: left; border-top: 1px solid var(--card-border); }
.stat-item { padding-left: 18px; border-left: 2px solid #E8A33D; }
.stat-item .stat-number { font-family: 'Space Grotesk', sans-serif; font-size: clamp(2.4rem, 4.5vw, 3.4rem); font-weight: 700; color: #E8A33D; line-height: 1; margin-bottom: 8px; font-variant-numeric: tabular-nums; }
.stat-item .stat-label { font-size: 0.92rem; color: var(--text-muted); }

/* ========================= FOOTER ========================= */
.site-footer { background: var(--bg-alt); padding: 26px 8vw; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; border-top: 1px solid var(--card-border); }
.site-footer span { font-size: 0.82rem; color: var(--text-muted); }
.site-footer .footer-brand { font-family: 'Space Grotesk', sans-serif; font-weight: 600; color: var(--text-color); letter-spacing: 1px; }

@media (max-width: 860px) {
    .integrasi-section { grid-template-columns: 1fr; gap: 36px; padding: 64px 8vw; }
    .nav-link { display: none; }
    .geo-kursor, .crosshair { display: none; }
}

/* ========================= HALAMAN PETA ========================= */
#map { position: absolute; top: 0; left: 320px; width: calc(100% - 320px); height: 100vh; z-index: 1; transition: left 0.3s ease, width 0.3s ease; }
#map.map-penuh { left: 0; width: 100%; }
.peta-topbar {
    position: fixed; top: 0; left: 0; width: 100%; padding: 14px 24px; background: rgba(16, 26, 20, 0.9);
    color: #ffffff; z-index: 1100; display: flex; align-items: center; justify-content: space-between;
}
.peta-topbar .brand { font-family: 'Space Grotesk', sans-serif; font-weight: 700; letter-spacing: 1px; }
.peta-topbar a { color: #ffffff; text-decoration: none; padding: 6px 16px; border: 1px solid rgba(255,255,255,0.4); border-radius: 30px; font-size: 0.9rem; }
.peta-topbar a:hover { background: rgba(255,255,255,0.15); }
.leaflet-top.leaflet-right { top: 70px; }
.leaflet-control-layers-overlays label { font-family: 'Inter', sans-serif; font-size: 0.85rem; }

/* ========================= PANEL REKOMENDASI ========================= */
#panelRekomendasi {
    position: fixed; top: 62px; left: 0; width: 320px; height: calc(100vh - 62px); background: var(--bg-page);
    border-right: 1px solid var(--card-border); z-index: 1050; display: flex; flex-direction: column; transition: transform 0.3s ease;
}
#panelRekomendasi.panel-tersembunyi { transform: translateX(-320px); }
.panel-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 18px; border-bottom: 1px solid var(--card-border); }
.panel-header span { font-family: 'Space Grotesk', sans-serif; font-weight: 600; color: var(--text-color); letter-spacing: 0.3px; }
.panel-header button {
    background: var(--toggle-bg); border: 1px solid var(--chip-border); color: var(--text-color);
    width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-size: 1rem; flex-shrink: 0;
}
#cariTempat {
    margin: 12px 16px 8px; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--card-border);
    border-radius: 10px; color: var(--text-color); font-family: 'Inter', sans-serif; font-size: 0.85rem; outline: none;
}
#cariTempat::placeholder { color: var(--text-muted); }
#cariTempat:focus-visible, .tab-filter:focus-visible, .kartu-wisata:focus-visible { outline: 2px solid #E8A33D; outline-offset: 2px; }
.tab-wrap { display: flex; flex-wrap: wrap; gap: 6px; padding: 0 16px 10px; }
.tab-filter {
    font-family: 'Inter', sans-serif; font-size: 0.75rem; font-weight: 500; padding: 5px 12px; border-radius: 50px;
    background: transparent; border: 1px solid var(--chip-border); color: var(--text-color); cursor: pointer;
}
.tab-filter.aktif { background: #E8A33D; border-color: #E8A33D; color: #16281F; }
.jumlah-hasil { padding: 0 18px 6px; font-size: 0.74rem; color: var(--text-muted); }
#daftarWisata { flex: 1; overflow-y: auto; padding: 0 10px 16px 10px; }
.kartu-wisata { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 12px; cursor: pointer; transition: background 0.2s ease; margin-bottom: 4px; }
.kartu-wisata:hover, .kartu-wisata.aktif { background: var(--card-bg); }
.kartu-thumb {
    width: 58px; height: 58px; object-fit: cover; border-radius: 10px; flex-shrink: 0; background: var(--card-bg);
    border: 1px solid var(--card-border); display: flex; align-items: center; justify-content: center; font-size: 22px;
}
.kartu-teks { display: flex; flex-direction: column; font-size: 0.85rem; min-width: 0; }
.kartu-teks strong { color: var(--text-color); margin-bottom: 3px; font-family: 'Space Grotesk', sans-serif; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kartu-teks span { color: #E8A33D; font-size: 0.78rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kartu-teks small { color: var(--text-muted); font-size: 0.72rem; margin-top: 2px; }
.empty-state, .error-state { padding: 20px 16px; font-size: 0.85rem; color: var(--text-muted); }
.error-state { color: #E38B6B; }

/* ========================= MARKER ========================= */
.marker-kategori-wrapper { background: transparent !important; border: none !important; }
.marker-kategori {
    width: 38px; height: 38px; border-radius: 50% 50% 50% 0; border: 3px solid #ffffff;
    box-shadow: 0 3px 10px rgba(0,0,0,0.4); transform: rotate(-45deg); display: flex; align-items: center; justify-content: center;
}
.marker-kategori span { transform: rotate(45deg); font-size: 18px; line-height: 1; }

/* ========================= POPUP ========================= */
.popup-wisata { width: 260px; max-height: 360px; overflow-y: auto; font-family: 'Inter', sans-serif; padding-right: 4px; }
.popup-wisata img { width: 100%; height: 140px; object-fit: cover; border-radius: 10px; margin-bottom: 8px; }
.popup-badge { display: inline-block; font-size: 0.7rem; font-weight: 600; color: #ffffff; padding: 2px 10px; border-radius: 50px; margin-bottom: 4px; }
.popup-wisata h3 { font-family: 'Space Grotesk', sans-serif; margin: 2px 0 6px; font-size: 1rem; color: #16281F; line-height: 1.25; }
.popup-desc { margin: 2px 0 8px; font-size: 0.82rem; line-height: 1.45; color: #3A473F; }
.popup-meta { margin: 3px 0; font-size: 0.78rem; line-height: 1.4; color: #3A473F; }
.popup-aksi {
    display: inline-block; margin-top: 8px; padding: 6px 14px; font-size: 0.78rem; font-weight: 600; color: #16281F !important;
    background: #E8A33D; border-radius: 50px; text-decoration: none;
}
.dekat-judul { margin: 12px 0 4px; padding-top: 10px; border-top: 1px solid #D5DDD3; font-family: 'Space Grotesk', sans-serif; font-size: 0.88rem; color: #16281F; }
.dekat-grup { margin: 8px 0 2px; font-size: 0.76rem; font-weight: 600; color: #3A473F; }
.dekat-item {
    display: flex; justify-content: space-between; gap: 8px; width: 100%; padding: 5px 0; background: none; border: none;
    border-bottom: 1px dashed #D5DDD3; font-family: 'Inter', sans-serif; font-size: 0.78rem; color: #1D5E86; text-align: left; cursor: pointer;
}
.dekat-item:hover { text-decoration: underline; }
.dekat-item em { font-style: normal; color: #5B675F; white-space: nowrap; }
.dekat-catatan { margin-top: 6px; font-size: 0.7rem; color: #5B675F; line-height: 1.4; }

/* ========================= TOMBOL BUKA PANEL ========================= */
#bukaPanelBtn {
    position: fixed; top: 78px; left: 12px; z-index: 1040; background: var(--bg-page); border: 1px solid var(--card-border);
    color: var(--text-color); width: 36px; height: 36px; border-radius: 50%; cursor: pointer; font-size: 1.1rem;
    display: none; align-items: center; justify-content: center;
}
#bukaPanelBtn.tampil { display: flex; }

/* ========================= RESPONSIVE ========================= */
@media (max-width: 860px) {
    .kategori-grid { grid-template-columns: repeat(2, 1fr); }
    .stats-section { grid-template-columns: 1fr; gap: 28px; }
    #panelRekomendasi { width: 260px; height: calc(100vh - 62px); }
    #map { left: 0 !important; width: 100% !important; }
    #panelRekomendasi.panel-tersembunyi { transform: translateX(-260px); }
    #panelRekomendasi:not(.panel-tersembunyi) { box-shadow: 4px 0 20px rgba(0,0,0,0.35); }
    .popup-wisata { width: 230px; }
}
@media (max-width: 560px) {
    .navbar { padding: 16px 20px; }
    .geo-tag { left: 20px; top: 84px; font-size: 0.7rem; }
    .hero-content { padding: 0 24px; }
    .scroll-cue { left: 24px; bottom: 64px; }
    .kategori-grid { grid-template-columns: 1fr; }
    .kategori-section { padding: 26px 24px 60px; }
    .stats-section { padding: 44px 24px; }
    .site-footer { padding: 22px 24px; flex-direction: column; align-items: flex-start; }
    .peta-topbar { padding: 14px 14px; }
    .peta-topbar a { font-size: 0.75rem; padding: 6px 10px; }
}
@media (prefers-reduced-motion: reduce) {
    .bg-slide, .hero-content > *, .btn-masuk, .kategori-card, .reveal, .svg-ring, .svg-alir, .svg-node,
    .kategori-chips i::after, .geo-tag .dot, .scroll-cue, .contour-divider .garis-kontur, .kontur-latar path, .huruf {
        transition: none !important;
        animation: none !important;
    }
    .hero-content > *, .huruf, .reveal { opacity: 1 !important; transform: none !important; }
    .kontur-latar path, .contour-divider .garis-kontur { stroke-dashoffset: 0 !important; }
    .hero-bg-wrap { transform: none !important; }
}
</style>
</head>

<!-- TEMANGSCAPE VERSI 3 -->
<body class="theme-dark" id="mainBody">

<?php if ($halaman === 'peta'): ?>

<!-- =========================================================
     HALAMAN PETA
========================================================= -->

<div class="peta-topbar">
    <div class="brand">TEMANGSCAPE</div>
    <a href="index.php">&larr; Kembali ke Beranda</a>
</div>

<div id="panelRekomendasi">
    <div class="panel-header">
        <span>Rekomendasi Destinasi</span>
        <button id="toggleRekomendasi" title="Sembunyikan panel" aria-label="Sembunyikan panel">&laquo;</button>
    </div>

    <input type="text" id="cariTempat" placeholder="Cari tempat..." autocomplete="off">

    <div class="tab-wrap" id="tabWrap">
        <button class="tab-filter aktif" data-filter="semua">Semua</button>
        <button class="tab-filter" data-filter="wisata">Wisata</button>
        <button class="tab-filter" data-filter="kuliner">Kuliner</button>
        <button class="tab-filter" data-filter="spotfoto">Spot Foto</button>
        <button class="tab-filter" data-filter="hotel">Hotel</button>
    </div>

    <div class="jumlah-hasil" id="jumlahHasil"></div>

    <div id="daftarWisata">
        <p class="empty-state">Memuat data...</p>
    </div>
</div>

<button id="bukaPanelBtn" title="Tampilkan panel rekomendasi" aria-label="Tampilkan panel rekomendasi">&raquo;</button>

<div id="map"></div>

<script>
// =========================================================
// 1. KONFIGURASI 4 KATEGORI
//    Semua beda kolom dikumpulkan di sini, jadi kode lain
//    cukup satu fungsi untuk semua layer.
// =========================================================

const FOTO_DIR = 'asset/';
const NAMA_BATAS = 'webgis_tmg:line brooo';
const JUMLAH_TERDEKAT = 3;

const KONFIG = {
    wisata: {
        label: 'Wisata', typeName: 'webgis_tmg:pointtttt', warna: '#2E8B57', ikon: '🏔️', panel: true,
        nama:   p => p.wisata,
        badge:  p => p.kategori || 'Wisata',
        sub:    p => p.tiket,
        ringkas: p => p.deskripsi,
        baris:  p => [['Alamat', p.alamat], ['Jam buka', p.jam_buka], ['Tiket', p.tiket]]
    },
    hotel: {
        label: 'Hotel', typeName: 'webgis_tmg:Hotel', warna: '#2878C8', ikon: '🏨', panel: true,
        nama:   p => p['Nama Tempat'],
        badge:  p => 'Akomodasi',
        sub:    p => p.harga,
        ringkas: p => p.deskripsi,
        baris:  p => [['Alamat', p.Alamat], ['Kelas hotel', formatBintang(p.bintang)], ['Harga', p.harga]]
    },
    kuliner: {
        label: 'Kuliner', typeName: 'webgis_tmg:Kuliner', warna: '#E88916', ikon: '🍜', panel: true,
        nama:   p => p['Nama Tempat'],
        badge:  p => 'Kuliner',
        sub:    p => (p.harga != null ? p.harga : p.tiket),
        ringkas: p => p.deskripsi,
        baris:  p => [['Alamat', p.Alamat], ['Jam buka', p.jam_buka], ['Harga', (p.harga != null ? p.harga : p.tiket)]]
    },
    spotfoto: {
        label: 'Spot Foto', typeName: 'webgis_tmg:Spot Foto', warna: '#8E44AD', ikon: '📷', panel: true,
        nama:   p => p['Nama Tempat'],
        badge:  p => 'Spot Foto',
        sub:    p => p.tiket,
        ringkas: p => p.deskripsi,
        baris:  p => [['Alamat', p.Alamat], ['Jam buka', p.jam_buka], ['Tiket', p.tiket]]
    }
};

// Urutan tampil di kontrol layer
const URUTAN = ['wisata', 'hotel', 'kuliner', 'spotfoto'];

// Penampung data: DATA.wisata = [{key, nama, latlng, marker, p}, ...]
const DATA = { wisata: [], hotel: [], kuliner: [], spotfoto: [] };
const GRUP = {};
URUTAN.forEach(k => { GRUP[k] = L.layerGroup(); });

// =========================================================
// 2. MAP DAN BASEMAP
// =========================================================

const map = L.map('map', { zoomControl: true }).setView([-7.3167, 110.1667], 11);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(map);

// Batas administrasi (WMS lewat proxy)
const layerBatasAdmin = L.tileLayer.wms('proxy.php', {
    layers: NAMA_BATAS,
    format: 'image/png',
    transparent: true,
    version: '1.1.0'
}).addTo(map);

// Urutan penambahan: wisata, hotel, kuliner, spot foto
URUTAN.forEach(k => GRUP[k].addTo(map));

// =========================================================
// 3. FUNGSI BANTU
// =========================================================

function escapeHtml(v) {
    if (v === null || v === undefined) return '';
    return String(v)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

// Rapikan teks dari database: trim, baris baru jadi koma, spasi ganda jadi satu
function bersih(v) {
    if (v === null || v === undefined) return '';
    return String(v).replace(/\s*[\r\n]+\s*/g, ', ').replace(/\s{2,}/g, ' ').trim();
}

function formatBintang(v) {
    const t = bersih(v);
    if (!t) return '';
    return /^\d+(\.\d+)?$/.test(t) ? t + ' bintang' : t;
}

function urlFoto(nama) {
    const t = bersih(nama);
    return t ? FOTO_DIR + encodeURI(t) : null;
}

function urlWFS(typeName) {
    const params = new URLSearchParams({
        service: 'WFS',
        version: '1.0.0',
        request: 'GetFeature',
        typeName: typeName,
        outputFormat: 'application/json',
        srsName: 'EPSG:4326'   // wajib, supaya koordinat lon/lat
    });
    return 'proxy.php?' + params.toString();
}

async function ambilWFS(typeName) {
    const res = await fetch(urlWFS(typeName));
    if (!res.ok) throw new Error('HTTP ' + res.status + ' untuk ' + typeName);
    return res.json();
}

function ambilLatLng(feature) {
    const c = feature && feature.geometry && feature.geometry.coordinates;
    if (!Array.isArray(c) || c.length < 2) return null;
    const lon = parseFloat(c[0]);
    const lat = parseFloat(c[1]);
    if (Number.isNaN(lat) || Number.isNaN(lon)) return null;
    // Pengaman: kalau angkanya jutaan, berarti srsName tidak terbaca
    if (Math.abs(lat) > 90 || Math.abs(lon) > 180) return null;
    return [lat, lon];
}

// Jarak garis lurus (Haversine), hasil dalam kilometer
function haversine(a, b) {
    const R = 6371.0088;
    const rad = x => x * Math.PI / 180;
    const dLat = rad(b[0] - a[0]);
    const dLon = rad(b[1] - a[1]);
    const h = Math.sin(dLat / 2) ** 2 +
              Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLon / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(h));
}

function formatJarak(km) {
    if (km < 1) return '± ' + Math.round(km * 1000) + ' m';
    return '± ' + km.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' km';
}

function buatIcon(warna, simbol) {
    return L.divIcon({
        className: 'marker-kategori-wrapper',
        html: `<div class="marker-kategori" style="background:${warna};"><span>${simbol}</span></div>`,
        iconSize: [38, 46],
        iconAnchor: [19, 46],
        popupAnchor: [0, -42]
    });
}

// =========================================================
// 4. POPUP (satu fungsi untuk semua kategori)
// =========================================================

function terdekatDari(item, kat) {
    return DATA[kat]
        .map((d, i) => ({ d: d, i: i, km: haversine(item.latlng, d.latlng) }))
        .sort((a, b) => a.km - b.km)
        .slice(0, JUMLAH_TERDEKAT);
}

function htmlDestinasiTerdekat(item) {
    const grup = [['wisata', 'Wisata'], ['kuliner', 'Kuliner'], ['spotfoto', 'Spot Foto']];
    let out = '<div class="dekat-judul">Destinasi terdekat</div>';
    let ada = false;

    grup.forEach(([kat, label]) => {
        const hasil = terdekatDari(item, kat);
        if (hasil.length === 0) return;
        ada = true;
        out += `<div class="dekat-grup">${label}</div>`;
        hasil.forEach(h => {
            out += `<button type="button" class="dekat-item" data-kat="${kat}" data-idx="${h.i}">
                        <span>${escapeHtml(h.d.nama)}</span><em>${formatJarak(h.km)}</em>
                    </button>`;
        });
    });

    if (!ada) return '<p class="dekat-catatan">Data destinasi sekitar masih dimuat. Tutup lalu buka popup ini lagi.</p>';
    return out + '<p class="dekat-catatan">Jarak berupa garis lurus, bukan jarak tempuh lewat jalan.</p>';
}

function htmlPopup(kat, item) {
    const cfg = KONFIG[kat];
    const p = item.p;
    const foto = urlFoto(p.foto);
    const ringkas = bersih(cfg.ringkas(p));

    let html = '<div class="popup-wisata">';

    if (foto) html += `<img src="${escapeHtml(foto)}" alt="${escapeHtml(item.nama)}" onerror="this.remove()">`;

    html += `<span class="popup-badge" style="background:${cfg.warna};">${escapeHtml(bersih(cfg.badge(p)))}</span>`;
    html += `<h3>${escapeHtml(item.nama)}</h3>`;

    if (ringkas) html += `<p class="popup-desc">${escapeHtml(ringkas)}</p>`;

    cfg.baris(p).forEach(([label, nilai]) => {
        const t = bersih(nilai);
        if (t) html += `<p class="popup-meta"><b>${escapeHtml(label)}:</b> ${escapeHtml(t)}</p>`;
    });

    const gmaps = `https://www.google.com/maps/dir/?api=1&destination=${item.latlng[0]},${item.latlng[1]}`;
    const labelAksi = kat === 'hotel' ? 'Lihat rute ke hotel' : 'Buka rute di Google Maps';
    html += `<a class="popup-aksi" href="${gmaps}" target="_blank" rel="noopener">${labelAksi}</a>`;

    if (kat === 'hotel') html += htmlDestinasiTerdekat(item);

    return html + '</div>';
}

// Klik pada daftar "destinasi terdekat" memindahkan peta ke titik itu
map.on('popupopen', e => {
    const el = e.popup.getElement();
    if (!el) return;
    el.querySelectorAll('.dekat-item').forEach(btn => {
        btn.addEventListener('click', () => {
            const item = DATA[btn.dataset.kat][Number(btn.dataset.idx)];
            if (item) fokusKe(btn.dataset.kat, item);
        });
    });
});

// =========================================================
// 5. FOKUS KE SATU TITIK
// =========================================================

function fokusKe(kat, item, zoom) {
    if (!map.hasLayer(GRUP[kat])) GRUP[kat].addTo(map);
    map.setView(item.latlng, zoom || 16);
    item.marker.openPopup();
}

// =========================================================
// 6. MUAT DATA SEMUA KATEGORI
// =========================================================

async function muatKategori(kat) {
    const cfg = KONFIG[kat];
    const icon = buatIcon(cfg.warna, cfg.ikon);
    const data = await ambilWFS(cfg.typeName);
    const fitur = data.features || [];

    fitur.forEach((f, i) => {
        const p = f.properties || {};
        const latlng = ambilLatLng(f);
        if (!latlng) {
            console.warn('Titik dilewati (koordinat tidak valid):', kat, f.id);
            return;
        }
        const nama = bersih(cfg.nama(p)) || 'Tanpa nama';
        const item = { key: kat + ':' + (f.id || i), nama: nama, latlng: latlng, p: p, marker: null };

        item.marker = L.marker(latlng, { icon: icon, title: nama })
            .bindPopup(() => htmlPopup(kat, item), { maxWidth: 290 })
            .addTo(GRUP[kat]);

        DATA[kat].push(item);
    });

    console.log('WFS ' + cfg.label + ':', DATA[kat].length, 'titik');
}

// =========================================================
// 7. PANEL REKOMENDASI (Wisata, Kuliner, Spot Foto)
// =========================================================

const daftarEl = document.getElementById('daftarWisata');
const jumlahEl = document.getElementById('jumlahHasil');
const cariEl   = document.getElementById('cariTempat');
let filterAktif = 'semua';

function bangunPanel() {
    daftarEl.innerHTML = '';
    let total = 0;

    URUTAN.filter(k => KONFIG[k].panel).forEach(kat => {
        const cfg = KONFIG[kat];
        DATA[kat].forEach(item => {
            const foto = urlFoto(item.p.foto);
            const sub = bersih(cfg.sub(item.p)) || 'Info belum tersedia';

            const card = document.createElement('div');
            card.className = 'kartu-wisata';
            card.tabIndex = 0;
            card.dataset.nama = item.nama.toLowerCase();
            card.dataset.kat = kat;

            const thumb = foto
                ? `<img class="kartu-thumb" src="${escapeHtml(foto)}" alt="" loading="lazy"
                        onerror="this.outerHTML='<div class=&quot;kartu-thumb&quot;>${cfg.ikon}</div>'">`
                : `<div class="kartu-thumb">${cfg.ikon}</div>`;

            card.innerHTML = `${thumb}
                <div class="kartu-teks">
                    <strong>${escapeHtml(item.nama)}</strong>
                    <span>${escapeHtml(sub)}</span>
                    <small>${cfg.label}</small>
                </div>`;

            const aksi = () => {
                document.querySelectorAll('.kartu-wisata.aktif').forEach(el => el.classList.remove('aktif'));
                card.classList.add('aktif');
                fokusKe(kat, item, 15);
                if (window.innerWidth <= 860) sembunyikanPanel();
            };
            card.addEventListener('click', aksi);
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); aksi(); }
            });

            daftarEl.appendChild(card);
            total++;
        });
    });

    if (total === 0) {
        daftarEl.innerHTML = '<p class="error-state">Data belum termuat. Cek GeoServer dan proxy.php, lalu buka Console (F12).</p>';
    }
    isiJumlahTab();
    terapkanFilter();
}

// Tampilkan jumlah titik di tiap tab, contoh: Semua (55)
function isiJumlahTab() {
    const jml = k => DATA[k].length;
    const label = {
        semua: 'Semua (' + (jml('wisata') + jml('hotel') + jml('kuliner') + jml('spotfoto')) + ')',
        wisata: 'Wisata (' + jml('wisata') + ')',
        kuliner: 'Kuliner (' + jml('kuliner') + ')',
        spotfoto: 'Spot Foto (' + jml('spotfoto') + ')',
        hotel: 'Hotel (' + jml('hotel') + ')'
    };
    document.querySelectorAll('.tab-filter').forEach(b => { b.textContent = label[b.dataset.filter]; });
}

function terapkanFilter() {
    const kata = cariEl.value.toLowerCase().trim();
    let tampil = 0;

    document.querySelectorAll('.kartu-wisata').forEach(card => {
        const cocokKat = filterAktif === 'semua' || card.dataset.kat === filterAktif;
        const cocokNama = (card.dataset.nama || '').includes(kata);
        const lihat = cocokKat && cocokNama;
        card.style.display = lihat ? 'flex' : 'none';
        if (lihat) tampil++;
    });

    jumlahEl.textContent = tampil + ' tempat';

    const kosong = daftarEl.querySelector('.empty-state.hasil');
    if (tampil === 0 && document.querySelector('.kartu-wisata')) {
        if (!kosong) daftarEl.insertAdjacentHTML('beforeend', '<p class="empty-state hasil">Tidak ada tempat yang cocok.</p>');
    } else if (kosong) {
        kosong.remove();
    }
}

cariEl.addEventListener('input', terapkanFilter);

document.getElementById('tabWrap').addEventListener('click', e => {
    const btn = e.target.closest('.tab-filter');
    if (!btn) return;
    document.querySelectorAll('.tab-filter').forEach(b => b.classList.remove('aktif'));
    btn.classList.add('aktif');
    filterAktif = btn.dataset.filter;
    terapkanFilter();
});

// =========================================================
// 8. JALANKAN: muat semua layer bersamaan
// =========================================================

Promise.allSettled(URUTAN.map(muatKategori)).then(hasil => {
    hasil.forEach((h, i) => {
        if (h.status === 'rejected') console.error('Gagal memuat ' + KONFIG[URUTAN[i]].label + ':', h.reason);
    });
    bangunPanel();
});

// =========================================================
// 9. PANEL: BUKA DAN TUTUP
// =========================================================

const panel     = document.getElementById('panelRekomendasi');
const petaEl    = document.getElementById('map');
const btnToggle = document.getElementById('toggleRekomendasi');
const btnBuka   = document.getElementById('bukaPanelBtn');

function sembunyikanPanel() {
    panel.classList.add('panel-tersembunyi');
    petaEl.classList.add('map-penuh');
    btnBuka.classList.add('tampil');
    setTimeout(() => map.invalidateSize(), 320);
}

function tampilkanPanel() {
    panel.classList.remove('panel-tersembunyi');
    petaEl.classList.remove('map-penuh');
    btnBuka.classList.remove('tampil');
    setTimeout(() => map.invalidateSize(), 320);
}

btnToggle.addEventListener('click', sembunyikanPanel);
btnBuka.addEventListener('click', tampilkanPanel);

if (window.innerWidth <= 860) sembunyikanPanel();

// =========================================================
// 10. KONTROL LAYER (semua aktif di awal)
// =========================================================

const overlayLayers = {};
URUTAN.forEach(k => {
    const emoji = { wisata: '🟢', hotel: '🔵', kuliner: '🟠', spotfoto: '🟣' }[k];
    overlayLayers[emoji + ' ' + KONFIG[k].label] = GRUP[k];
});
overlayLayers['Batas Administrasi'] = layerBatasAdmin;

L.control.layers(null, overlayLayers, { collapsed: false }).addTo(map);

setTimeout(() => map.invalidateSize(), 500);
</script>

<?php else: ?>

<!-- =========================================================
     HALAMAN BERANDA
========================================================= -->

<div class="progress-bar" id="progressBar"></div>

<nav class="navbar" id="navbar">
    <div class="nav-brand">TEMANGSCAPE</div>
    <div class="nav-aksi">
        <a class="nav-link" href="index.php?halaman=peta">Buka peta</a>
        <button class="theme-toggle" id="themeToggleBtn" onclick="gantiTema()">
            <span id="themeIcon">🌙</span>
            <span id="themeLabel">Dark</span>
        </button>
    </div>
</nav>

<!-- ============ HERO ============ -->
<section class="hero" id="hero">

    <div class="hero-bg-wrap" id="heroBgWrap">
        <div class="bg-slide active" style="background-image: url('asset/temanggung1.jpg');"></div>
        <div class="bg-slide" style="background-image: url('asset/temanggung2.jpg');"></div>
        <div class="bg-slide" style="background-image: url('asset/temanggung3.jpg');"></div>
    </div>

    <div class="hero-overlay"></div>

    <svg class="kontur-latar" viewBox="0 0 1440 800" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-40,560 C180,500 340,620 560,560 C780,500 940,610 1160,550 C1300,515 1400,560 1500,540"/>
        <path d="M-40,610 C200,550 380,660 600,605 C820,550 980,650 1200,595 C1320,565 1420,600 1500,585"/>
        <path d="M-40,660 C160,610 360,700 580,655 C800,610 1000,700 1220,645 C1340,615 1430,650 1500,635"/>
        <path d="M-40,330 C200,280 360,380 580,330 C800,280 960,370 1180,320 C1300,292 1400,330 1500,310"/>
        <path d="M-40,250 C180,200 340,290 560,245 C780,200 940,280 1160,235 C1290,210 1400,245 1500,225"/>
    </svg>

    <div class="crosshair h" id="crossH"></div>
    <div class="crosshair v" id="crossV"></div>

    <div class="geo-tag">
        <div class="baris">
            <span class="dot"></span>
            7°19'00"S&nbsp;110°10'00"E &nbsp;·&nbsp; Kabupaten Temanggung, Jawa Tengah
        </div>
        <span class="geo-kursor" id="geoKursor">kursor: -7.3167, 110.1667 (ilustrasi)</span>
    </div>

    <div class="hero-content">
        <h1 class="hero-title" id="heroTitle">TEMANGSCAPE</h1>

        <p class="hero-subtitle">
            Satu peta untuk menjelajahi destinasi Temanggung.
            Mulai dari lereng Sindoro-Sumbing, penginapan, kuliner khas dataran tinggi,
            sampai spot foto favorit.
        </p>

        <div class="kategori-chips">
            <span><i style="--c:#2E8B57;--d:0s"></i>Wisata</span>
            <span><i style="--c:#2878C8;--d:0.5s"></i>Hotel</span>
            <span><i style="--c:#E88916;--d:1s"></i>Kuliner</span>
            <span><i style="--c:#8E44AD;--d:1.5s"></i>Spot Foto</span>
        </div>

        <a href="index.php?halaman=peta" class="btn-masuk">
            Masuk ke WebGIS
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>

    <a href="#kategori" class="scroll-cue">
        Lihat kategori destinasi
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
    </a>

    <div class="contour-divider">
        <svg viewBox="0 0 1440 90" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,55 C180,20 340,80 520,50 C700,20 860,70 1040,45 C1220,20 1340,60 1440,40 L1440,90 L0,90 Z" fill="var(--bg-page)"/>
            <path class="garis-kontur" d="M0,40 C160,65 320,15 500,42 C680,68 840,18 1020,44 C1200,68 1320,30 1440,50" fill="none" stroke="var(--contour-a)" stroke-width="1.2"/>
            <path class="garis-kontur" d="M0,58 C170,30 350,72 540,48 C720,26 880,64 1060,42 C1240,22 1350,55 1440,36" fill="none" stroke="var(--contour-b)" stroke-width="1.2"/>
            <path class="garis-kontur" d="M0,24 C150,48 330,10 510,34 C690,58 850,14 1030,38 C1210,60 1330,18 1440,30" fill="none" stroke="var(--contour-c)" stroke-width="1.2"/>
        </svg>
    </div>
</section>

<!-- ============ KATEGORI ============ -->
<section class="kategori-section" id="kategori">

    <h2 class="section-heading reveal">Empat kategori, satu peta</h2>
    <p class="section-desc reveal">
        Wisata, hotel, kuliner, dan spot foto Kabupaten Temanggung dalam satu peta interaktif.
    </p>

    <div class="kategori-grid">

        <article class="kategori-card reveal" style="--c:#2E8B57">
            <div class="kartu-atas">
                <div class="kartu-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 19l6-10 4 6 2-3 6 7H3z"/></svg></div>
                <div class="kartu-jumlah"><b data-target="20">0</b>titik</div>
            </div>
            <h3>Wisata</h3>
            <p>Air terjun, embung, bukit, dan lereng Sindoro-Sumbing yang bikin betah berlama-lama.</p>
        </article>

        <article class="kategori-card reveal" style="--c:#2878C8">
            <div class="kartu-atas">
                <div class="kartu-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21V8l9-5 9 5v13M3 21h18M9 21v-6h6v6"/></svg></div>
                <div class="kartu-jumlah"><b data-target="25">0</b>titik</div>
            </div>
            <h3>Hotel</h3>
            <p>Pilih penginapan, lalu lihat wisata, kuliner, dan spot foto terdekatnya.</p>
        </article>

        <article class="kategori-card reveal" style="--c:#E88916">
            <div class="kartu-atas">
                <div class="kartu-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3v7a2 2 0 002 2v9M6 3v9M4 3v9M18 3c-1.5 1.5-2 3-2 5s.5 4 2 7v4"/></svg></div>
                <div class="kartu-jumlah"><b data-target="25">0</b>titik</div>
            </div>
            <h3>Kuliner</h3>
            <p>Warung, rumah makan, dan kopi dengan cita rasa khas dataran tinggi Temanggung.</p>
        </article>

        <article class="kategori-card reveal" style="--c:#8E44AD">
            <div class="kartu-atas">
                <div class="kartu-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7l1.5-3h5L16 7"/><circle cx="12" cy="13.5" r="3.2"/></svg></div>
                <div class="kartu-jumlah"><b data-target="10">0</b>titik</div>
            </div>
            <h3>Spot Foto</h3>
            <p>Embung, kebun, dan sudut favorit untuk berburu foto dengan latar pegunungan.</p>
        </article>

    </div>
</section>

<!-- ============ INTEGRASI HOTEL ============ -->
<section class="integrasi-section" id="integrasi">

    <div class="reveal">
        <h2 class="section-heading">Hotel jadi titik awal penjelajahan</h2>
        <p class="section-desc">
            Setiap hotel di peta terhubung ke destinasi di sekitarnya. Jaraknya dihitung otomatis dari koordinat,
            jadi daftar terdekat selalu mengikuti data terbaru.
        </p>

        <ol class="langkah">
            <li><span><b>Klik marker hotel</b> di peta untuk membuka popup-nya.</span></li>
            <li><span><b>Lihat 3 terdekat</b> untuk wisata, kuliner, dan spot foto, lengkap dengan jaraknya.</span></li>
            <li><span><b>Klik nama destinasi</b> dan peta langsung berpindah ke lokasinya.</span></li>
        </ol>

        <a href="index.php?halaman=peta" class="btn-masuk" style="animation:none;opacity:1">
            Coba di peta
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>

    <figure class="diagram-wrap reveal">
        <svg viewBox="0 0 560 380" role="img" aria-label="Diagram hotel di tengah, terhubung ke wisata, kuliner, dan spot foto terdekat">

            <circle class="svg-ring" cx="280" cy="190" r="170"/>
            <circle class="svg-ring r2" cx="280" cy="190" r="170"/>
            <circle class="svg-ring r3" cx="280" cy="190" r="170"/>

            <line class="svg-alir" x1="280" y1="190" x2="100" y2="85"  stroke="#2E8B57"/>
            <line class="svg-alir" x1="280" y1="190" x2="480" y2="105" stroke="#E88916"/>
            <line class="svg-alir" x1="280" y1="190" x2="420" y2="320" stroke="#8E44AD"/>

            <rect class="svg-pill" x="151" y="126" width="78" height="22" rx="11"/>
            <text class="svg-jarak" x="190" y="141">± 1,2 km</text>
            <rect class="svg-pill" x="341" y="136" width="78" height="22" rx="11"/>
            <text class="svg-jarak" x="380" y="151">± 2,4 km</text>
            <rect class="svg-pill" x="311" y="244" width="78" height="22" rx="11"/>
            <text class="svg-jarak" x="350" y="259">± 3,1 km</text>

            <g class="svg-node">
                <circle cx="100" cy="85" r="24" fill="#2E8B57"/>
                <text x="100" y="92" text-anchor="middle" font-size="20">🏔️</text>
            </g>
            <text class="svg-label" x="100" y="129">Wisata</text>

            <g class="svg-node n2">
                <circle cx="480" cy="105" r="24" fill="#E88916"/>
                <text x="480" y="112" text-anchor="middle" font-size="20">🍜</text>
            </g>
            <text class="svg-label" x="480" y="149">Kuliner</text>

            <g class="svg-node n3">
                <circle cx="420" cy="320" r="24" fill="#8E44AD"/>
                <text x="420" y="327" text-anchor="middle" font-size="20">📷</text>
            </g>
            <text class="svg-label" x="420" y="364">Spot Foto</text>

            <circle cx="280" cy="190" r="32" fill="#2878C8" stroke="#ffffff" stroke-width="3"/>
            <text x="280" y="199" text-anchor="middle" font-size="26">🏨</text>
            <text class="svg-label" x="280" y="242">Hotel</text>
        </svg>
        <figcaption>Ilustrasi konsep. Jarak di peta dihitung sebagai garis lurus, bukan jarak tempuh lewat jalan.</figcaption>
    </figure>

</section>

<!-- ============ STATISTIK ============ -->
<section class="stats-section">
    <div class="stat-item reveal">
        <div class="stat-number" data-target="80">0</div>
        <div class="stat-label">Titik lokasi telah dipetakan</div>
    </div>
    <div class="stat-item reveal">
        <div class="stat-number" data-target="20">0</div>
        <div class="stat-label">Kecamatan di Kabupaten Temanggung</div>
    </div>
    <div class="stat-item reveal">
        <div class="stat-number" data-target="4">0</div>
        <div class="stat-label">Kategori destinasi</div>
    </div>
</section>

<!-- ============ FOOTER ============ -->
<footer class="site-footer">
    <span class="footer-brand">TEMANGSCAPE</span>
    <span>Peta dasar &copy; OpenStreetMap contributors</span>
</footer>

<script>
// ===================== TEMA (global, dipanggil dari tombol) =====================
const mainBody   = document.getElementById('mainBody');
const themeIcon  = document.getElementById('themeIcon');
const themeLabel = document.getElementById('themeLabel');

function simpanTema(nilai) { try { localStorage.setItem('temangscape_theme', nilai); } catch (e) {} }
let temaTersimpan = null;
try { temaTersimpan = localStorage.getItem('temangscape_theme'); } catch (e) {}

if (temaTersimpan === 'light') {
    mainBody.classList.replace('theme-dark', 'theme-light');
    themeIcon.textContent = '☀️';
    themeLabel.textContent = 'Light';
}

function gantiTema() {
    if (mainBody.classList.contains('theme-dark')) {
        mainBody.classList.replace('theme-dark', 'theme-light');
        themeIcon.textContent = '☀️';
        themeLabel.textContent = 'Light';
        simpanTema('light');
    } else {
        mainBody.classList.replace('theme-light', 'theme-dark');
        themeIcon.textContent = '🌙';
        themeLabel.textContent = 'Dark';
        simpanTema('dark');
    }
}

(function () {
    const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const bisaHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    // ---------- Judul muncul huruf demi huruf ----------
    const judul = document.getElementById('heroTitle');
    const teksJudul = judul.textContent.trim();
    judul.setAttribute('aria-label', teksJudul);
    if (!kurangiGerak) {
        judul.textContent = '';
        Array.from(teksJudul).forEach((ch, i) => {
            const s = document.createElement('span');
            s.className = 'huruf';
            s.setAttribute('aria-hidden', 'true');
            s.textContent = ch;
            s.style.animationDelay = (0.2 + i * 0.055) + 's';
            judul.appendChild(s);
        });
    }

    // ---------- Slideshow ----------
    const slides = document.querySelectorAll('.bg-slide');
    let aktif = 0;
    setInterval(() => {
        slides[aktif].classList.remove('active');
        aktif = (aktif + 1) % slides.length;
        slides[aktif].classList.add('active');
    }, 5000);

    // ---------- Parallax, garis silang, dan koordinat kursor ----------
    const hero = document.getElementById('hero');
    const bgWrap = document.getElementById('heroBgWrap');
    const crossH = document.getElementById('crossH');
    const crossV = document.getElementById('crossV');
    const geoKursor = document.getElementById('geoKursor');
    let menunggu = false, mx = 0, my = 0;

    if (bisaHover && !kurangiGerak && window.innerWidth > 860) {
        hero.addEventListener('mousemove', e => {
            const r = hero.getBoundingClientRect();
            mx = e.clientX - r.left;
            my = e.clientY - r.top;
            hero.classList.add('kursor-aktif');
            if (menunggu) return;
            menunggu = true;
            requestAnimationFrame(() => {
                menunggu = false;
                const px = (mx / r.width - 0.5) * 16;
                const py = (my / r.height - 0.5) * 10;
                bgWrap.style.transform = `translate(${px}px, ${py}px)`;
                crossH.style.transform = `translateY(${my}px)`;
                crossV.style.transform = `translateX(${mx}px)`;
                // Koordinat ilustrasi, dipetakan ke sekitar Temanggung
                const lon = 110.00 + (mx / r.width) * 0.35;
                const lat = -7.10 - (my / r.height) * 0.35;
                geoKursor.textContent = 'kursor: ' + lat.toFixed(4) + ', ' + lon.toFixed(4) + ' (ilustrasi)';
            });
        });
        hero.addEventListener('mouseleave', () => {
            hero.classList.remove('kursor-aktif');
            bgWrap.style.transform = 'translate(0, 0)';
        });
    }

    // ---------- Progress scroll dan navbar ----------
    const bar = document.getElementById('progressBar');
    const nav = document.getElementById('navbar');
    function saatScroll() {
        const tinggi = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.transform = 'scaleX(' + (tinggi > 0 ? window.scrollY / tinggi : 0) + ')';
        nav.classList.toggle('scrolled', window.scrollY > 40);
    }
    window.addEventListener('scroll', saatScroll, { passive: true });
    saatScroll();

    // ---------- Angka naik ----------
    function hitungNaik(el) {
        const target = parseInt(el.dataset.target, 10) || 0;
        if (kurangiGerak) { el.textContent = target; return; }
        const durasi = 1300;
        const mulai = performance.now();
        function frame(now) {
            const t = Math.min((now - mulai) / durasi, 1);
            const ease = 1 - Math.pow(1 - t, 3);
            el.textContent = Math.round(ease * target);
            if (t < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    // ---------- Reveal saat di-scroll ----------
    const reveals = document.querySelectorAll('.reveal');
    function tampilkan(el) {
        el.classList.add('tampak');
        el.querySelectorAll('[data-target]').forEach(hitungNaik);
        if (el.dataset && el.dataset.target) hitungNaik(el);
    }
    if ('IntersectionObserver' in window && !kurangiGerak) {
        const io = new IntersectionObserver(entries => {
            entries.forEach(en => {
                if (en.isIntersecting) { tampilkan(en.target); io.unobserve(en.target); }
            });
        }, { threshold: 0.2 });
        reveals.forEach((el, i) => {
            el.style.transitionDelay = (i % 4) * 0.09 + 's';
            io.observe(el);
        });
    } else {
        reveals.forEach(tampilkan);
    }

    // ---------- Kartu kategori: miring tipis dan cahaya mengikuti kursor ----------
    if (bisaHover && !kurangiGerak) {
        document.querySelectorAll('.kategori-card').forEach(card => {
            card.addEventListener('mousemove', e => {
                const r = card.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width;
                const y = (e.clientY - r.top) / r.height;
                card.style.setProperty('--mx', (x * 100) + '%');
                card.style.setProperty('--my', (y * 100) + '%');
                card.style.setProperty('--ry', ((x - 0.5) * 8) + 'deg');
                card.style.setProperty('--rx', ((0.5 - y) * 8) + 'deg');
            });
            card.addEventListener('mouseleave', () => {
                card.style.setProperty('--rx', '0deg');
                card.style.setProperty('--ry', '0deg');
            });
        });
    }
})();
</script>

<?php endif; ?>

</body>
</html>