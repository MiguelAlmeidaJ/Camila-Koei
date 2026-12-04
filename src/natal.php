<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
$catalog = pageCatalog();
$catalogJson = json_encode($catalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$koeiConfig = json_encode(['csrf' => csrfToken(), 'catalog' => $catalog], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?><!doctype html>
<html lang="pt-BR">
<head>
<link rel="icon" href="/favicon.ico?v=1" type="image/x-icon" sizes="16x16 32x32 48x48">
<meta charset="utf-8">
<title>Camila Koei · Natal</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&amp;family=Cormorant+Garamond:wght@400;500&amp;display=swap" rel="stylesheet">
<style>
.k-wa{position:fixed;z-index:90;right:22px;bottom:22px;height:60px;min-width:60px;padding:0 16px;box-sizing:border-box;border-radius:999px;background:#1F7F86;color:#fff;display:flex;align-items:center;gap:10px;text-decoration:none;box-shadow:0 12px 26px -10px rgba(42,31,23,.55);transition:transform .2s}
.k-wa:hover{transform:translateY(-3px) rotate(-3deg);color:#fff}
.k-wa-t{font-family:"Camila Koei",cursive;font-size:22px;line-height:1}
@media (max-width:600px){.k-wa-t{display:none}.k-wa{padding:0;justify-content:center}}
.k-ck{position:fixed;z-index:95;left:22px;bottom:22px;width:min(360px,calc(100% - 44px));box-sizing:border-box;background:#FAF3E8;border-radius:22px;padding:22px 24px;box-shadow:0 18px 40px -16px rgba(42,31,23,.5);font-family:'DM Sans',sans-serif;color:#2A1F17}
.k-ck[hidden]{display:none}
@media (max-width:600px){.k-ck{bottom:96px}}

.k-icons button:hover,.k-icons a:hover{background:rgba(174,78,48,.1)}
.k-icons .k-open-cart:hover{background:#EBB53A !important}
.k-bump{animation:kbump .5s ease}
@keyframes kbump{30%{transform:scale(1.15) rotate(-6deg)}}
.k-ov{position:fixed;inset:0;z-index:100;background:rgba(42,31,23,.4);opacity:0;visibility:hidden;transition:opacity .25s}
.k-ov.on{opacity:1;visibility:visible}
.k-drawer{position:fixed;z-index:101;top:0;right:0;height:100%;width:min(440px,100%);background:#FAF3E8;box-shadow:-20px 0 50px -20px rgba(42,31,23,.4);transform:translateX(102%);transition:transform .35s cubic-bezier(.3,.9,.4,1);display:flex;flex-direction:column;font-family:'DM Sans',sans-serif;color:#2A1F17}
.k-drawer.on{transform:none}
.k-x{width:44px;height:44px;border:none;border-radius:50%;background:rgba(174,78,48,.1);color:#2A1F17;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;flex:none}
.k-x:hover{background:rgba(174,78,48,.2)}
.k-ci{display:flex;gap:16px;align-items:center;padding:16px 0;border-bottom:1px solid rgba(174,78,48,.18)}
.k-ci img{width:76px;height:92px;object-fit:cover;border-radius:54% 46% 50% 50% / 47% 52% 48% 53%;flex:none}
.k-qty{display:inline-flex;align-items:center;border:1px solid rgba(174,78,48,.35);border-radius:999px;height:36px}
.k-qty button{width:34px;height:34px;border:none;background:none;cursor:pointer;font-size:18px;color:#AE4E30}
.k-qty span{min-width:22px;text-align:center;font-size:14px;font-weight:700}
.k-rm{border:none;background:none;color:#8A5A48;font-size:13px;text-decoration:underline;cursor:pointer;padding:4px 0}
.k-search{position:fixed;z-index:101;top:0;left:0;right:0;background:#FAF3E8;box-shadow:0 20px 50px -20px rgba(42,31,23,.4);transform:translateY(-104%);transition:transform .35s cubic-bezier(.3,.9,.4,1);font-family:'DM Sans',sans-serif;color:#2A1F17;max-height:90vh;overflow:auto}
.k-search.on{transform:none}
.k-sin{flex:1;min-width:0;border:none;border-bottom:2px solid #AE4E30;background:transparent;font-family:"Camila Koei",cursive;font-size:clamp(30px,4vw,48px);color:#AE4E30;padding:6px 0 10px;outline:none}
.k-sin::placeholder{color:rgba(174,78,48,.45)}
.k-sug{display:inline-flex;align-items:center;height:40px;padding:0 18px;border-radius:999px;border:1px solid rgba(174,78,48,.35);background:#FFFDF8;color:#2A1F17;text-decoration:none;font-size:15px;cursor:pointer;font-family:inherit}
.k-sug:hover{background:#AE4E30;color:#fff;border-color:#AE4E30}
.k-res{display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center;color:#2A1F17;text-decoration:none;font-size:15px}
.k-res img{width:120px;height:146px;object-fit:cover;border-radius:54% 46% 50% 50% / 47% 52% 48% 53%;transition:transform .3s}
.k-res:hover img{transform:rotate(-3deg)}
.k-toast{position:fixed;z-index:102;left:50%;bottom:28px;transform:translate(-50%,200px);visibility:hidden;background:#2A1F17;color:#FAF3E8;border-radius:999px;padding:12px 22px;font:500 15px 'DM Sans',sans-serif;transition:transform .3s;display:flex;gap:10px;align-items:center}
.k-toast.on{transform:translate(-50%,0);visibility:visible}
.k-sin::-webkit-search-cancel-button{display:none}
.k-add{position:absolute;right:8px;bottom:8px;width:48px;height:48px;border:none;border-radius:50%;background:#AE4E30;color:#fff;font-size:26px;line-height:1;cursor:pointer;box-shadow:0 8px 18px -8px rgba(42,31,23,.6);opacity:0;transform:scale(.8);transition:opacity .2s,transform .2s}
.k-prod:hover .k-add,.k-add:focus-visible{opacity:1;transform:none}
@media (hover:none){.k-add{opacity:1;transform:none}}
@media (prefers-reduced-motion:reduce){.k-drawer,.k-search,.k-toast{transition:none}}
.k-hand{line-height:1.1}
.k-nav a.k-natal-tab{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 16px;border-radius:999px;background:#AE4E30;color:#FFFFFF !important;font-weight:700;box-shadow:0 6px 14px -6px rgba(174,78,48,.7);transition:transform .2s}
.k-nav a.k-natal-tab:hover{transform:rotate(-3deg);color:#FFFFFF !important}

.k-drop{position:relative}
.k-drop>a{display:inline-flex;align-items:center;gap:6px}
.k-drop-panel{position:absolute;z-index:20;top:100%;left:50%;transform:translate(-50%,8px);padding-top:14px;opacity:0;visibility:hidden;transition:opacity .2s ease,transform .2s ease}
.k-drop:hover .k-drop-panel,.k-drop:focus-within .k-drop-panel{opacity:1;visibility:visible;transform:translate(-50%,0)}
.k-drop-box{width:min(820px,92vw);background:#FAF3E8;border-radius:24px;box-shadow:0 24px 50px -20px rgba(42,31,23,.45);padding:24px;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px}
.k-nt{background:#AE4E30 !important;color:#F2C14E !important;outline-color:#AE4E30 !important;font-family:'DM Sans',sans-serif !important;font-size:30px !important}
.k-drop-item{display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;font-size:14px;font-weight:500;color:#2A1F17;text-decoration:none;padding:8px;border-radius:16px}
.k-drop-item:hover{background:rgba(174,78,48,.08);color:#AE4E30}
.k-drop-item img,.k-drop-item .k-dg{width:84px;height:100px;object-fit:cover;border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%;transition:transform .3s ease}
.k-drop-item:hover img{transform:rotate(-3deg) scale(1.04)}
.k-dg{border-radius:50% !important;width:92px !important;height:92px !important;background:#FFFDF8;outline:1px solid rgba(174,78,48,.45);outline-offset:4px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',Georgia,serif;font-size:26px;color:#AE4E30}
.k-drop-all{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-top:1px solid rgba(174,78,48,.25);padding-top:16px;margin-top:4px}
.k-drop-all a{background:#AE4E30;color:#fff !important;text-decoration:none;border-radius:999px;padding:12px 24px;font-weight:700;font-size:15px}
@media (max-width:760px){.k-drop-box{grid-template-columns:repeat(2,minmax(0,1fr))}.k-drop-panel{left:0;transform:translate(0,8px)}.k-drop:hover .k-drop-panel,.k-drop:focus-within .k-drop-panel{transform:translate(0,0)}}
@media (max-width: 640px){


h1.k-hand{font-size:34px !important}
h2.k-hand{font-size:40px !important}
.k-pad{padding:40px 24px !important}
}
@font-face{font-family:"Camila Koei";src:url(assets/fontes/CamilaKoei-Regular.woff2) format("woff2");font-display:swap;ascent-override:80%;descent-override:24%;line-gap-override:0%}
body{margin:0;background:#FAF3E8}
.t-creme{background-image:url(assets/texturas/barro-creme.jpg);background-size:700px 700px}
.t-areia{background-image:url(assets/texturas/barro-areia.jpg);background-size:700px 700px}
.t-terracota{background-image:url(assets/texturas/barro-terracota.jpg);background-size:700px 700px}
.t-creme{background-color:#FAF3E8}.t-areia{background-color:#F3E8D8}.t-terracota{background-color:#AE4E30}.t-azul{background-color:#1F7F86}.t-amarelo{background-color:#F2C14E}.t-escuro{background-color:#2A1F17}
.k-foto{box-shadow:0 14px 30px -12px rgba(42,31,23,.35)}
@keyframes kmarquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
.k-track{display:flex;align-items:center;gap:22px;width:max-content;animation:kmarquee 110s linear infinite}
.k-faixa:hover .k-track{animation-play-state:paused}

a{color:#AE4E30}a:hover{color:#7E3420}
.k-hand{font-family:"Camila Koei",cursive;font-weight:400}
.k-nav a{color:#2A1F17;text-decoration:none}
.k-nav a:hover{color:#AE4E30}
.k-card img{transition:transform .5s ease}
.k-card:hover img{transform:scale(1.04)}
.k-btn{transition:transform .2s ease}
.k-btn:hover{transform:rotate(-2deg)}
.k-line{white-space:nowrap;display:block}
@media (max-width: 900px){.k-hero-in{min-height:0 !important;padding-bottom:32px !important}.k-hero-foto{position:relative !important;right:auto !important;top:auto !important;display:block;width:calc(100% - 48px) !important;height:auto !important;aspect-ratio:1/1.15;margin:0 auto -40px;transform:rotate(2.5deg) !important}}
</style>
<style>
.k-faq{border-bottom:1px solid rgba(174,78,48,.22)}
.k-faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:20px;padding:22px 4px;font-size:18px;font-weight:500}
.k-faq summary::-webkit-details-marker{display:none}
.k-faq summary::after{content:"+";font-size:26px;color:#AE4E30;transition:transform .2s;flex:none}
.k-faq[open] summary::after{transform:rotate(45deg)}
.k-faq summary:focus-visible{outline:2px solid #1F7F86;outline-offset:2px}
.k-faq p{margin:0 4px 24px;font-size:17px;line-height:1.7;max-width:720px}
.k-ph{color:#8A5A48}
.k-jump a{display:inline-flex;align-items:center;height:44px;padding:0 20px;border-radius:999px;border:1px solid rgba(174,78,48,.35);background:rgba(255,253,249,.75);color:#2A1F17;text-decoration:none;font-size:15px;font-weight:500}
.k-jump a:hover{background:#AE4E30;color:#fff;border-color:#AE4E30}
.k-step{box-sizing:border-box;flex:1 1 220px;min-width:0;border:1px solid rgba(174,78,48,.4);border-radius:24px;padding:30px 28px}
table.k-t{width:100%;border-collapse:collapse;font-size:16px}
table.k-t th,table.k-t td{text-align:left;padding:16px 12px;border-bottom:1px solid rgba(174,78,48,.22)}
table.k-t th{font-size:13px;letter-spacing:.12em;text-transform:uppercase;color:#1F7F86}
</style>
<script>window.KOEI=<?= $koeiConfig ?>;</script><script src="assets/js/ecommerce.js" defer></script>
</head>
<body>
<div class="t-creme" style="font-family: 'DM Sans', system-ui, sans-serif; color: #2A1F17; width: 100%; overflow: hidden">

<div style="position: relative; z-index: 3; background: #1F7F86; color: #FFFFFF; text-align: center; padding: 10px 20px; font-size: 14px; letter-spacing: 0.02em">Cada peça é feita à mão, uma de cada vez. Quando acaba, acabou.</div>

<header class="t-creme" style="position: relative; z-index: 3; border-bottom: 1px solid rgba(42,31,23,.12)">
<nav class="k-nav" aria-label="Principal" style="max-width: 1280px; margin: 0 auto; padding: 14px 32px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px">
<a href="index" aria-label="Camila Koei, página inicial" style="display: flex; align-items: center; gap: 14px; color: #2A1F17">
<img src="assets/logo/coelho-escuro.svg" alt="" style="height: 62px; width: auto; display: block">
<svg aria-hidden="true" viewBox="-6 -6 786 112" style="height: 22px; width: auto; display: block" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><path transform="translate(0 0)" d="M60 20 C48 2 24 0 12 14 C-2 32 -2 70 12 86 C24 100 48 98 60 80"/><path transform="translate(86 0)" d="M0 100 L29 1 L58 100"/><path transform="translate(86 0)" d="M12 64 L46 63"/><path transform="translate(168 0)" d="M2 100 L5 2 L34 72 L63 1 L66 100"/><path transform="translate(268 0)" d="M4 0 L2 100"/><path transform="translate(306 0)" d="M3 0 L1 98 L48 97"/><path transform="translate(378 0)" d="M0 100 L29 1 L58 100"/><path transform="translate(378 0)" d="M12 64 L46 63"/><path transform="translate(516 0)" d="M4 0 L2 100"/><path transform="translate(516 0)" d="M50 4 C34 22 18 40 6 51 C20 64 36 80 52 98"/><path transform="translate(592 0)" d="M32 1 C52 1 63 22 63 50 C63 80 50 99 31 99 C12 99 1 78 1 50 C1 22 13 1 32 1 Z"/><path transform="translate(680 0)" d="M1 6 L47 4"/><path transform="translate(680 0)" d="M4 50 L42 49"/><path transform="translate(680 0)" d="M2 94 L48 93"/><path transform="translate(760 0)" d="M4 0 L2 100"/></svg>
</a>
<div style="display: flex; flex-wrap: wrap; align-items: center; gap: 28px; font-size: 15px; font-weight: 500">
<div class="k-drop"><a href="loja" aria-haspopup="true">Loja<svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"></path></svg></a><div class="k-drop-panel"><div class="k-drop-box"><a class="k-drop-item" href="loja#canecas"><img src="assets/fotos/caneca-sorriso.jpg" alt="" style="object-position: 35% 55%"><span>Canecas</span></a><a class="k-drop-item" href="loja#tigelas"><img src="assets/fotos/tigelas.jpg" alt="" style="object-position: 55% 60%"><span>Tigelas e pratos</span></a><a class="k-drop-item" href="loja#bichinhos"><img src="assets/fotos/coelho-maos.jpg" alt="" style="object-position: 55% 50%"><span>Bichinhos</span></a><a class="k-drop-item" href="loja#cestos"><img src="assets/fotos/cesto-grama.jpg" alt="" style="object-position: 40% 75%"><span>Cestos e potes</span></a><a class="k-drop-item" href="loja#natal"><span class="k-dg k-nt" aria-hidden="true">★</span><span>Natal</span></a><a class="k-drop-item" href="dona-ge"><span class="k-dg" aria-hidden="true">Gê</span><span>Coleção da Dona Gê</span></a><div class="k-drop-all"><span class="k-hand" style="font-size: 26px; color: #AE4E30">cada peça é uma só</span><a href="loja">Ver tudo</a></div></div></div></div>
<a href="loja#bichinhos">Bichinhos</a>
<a href="dona-ge">Dona Gê</a>
<a href="sobre">Sobre a Koei</a>
<a href="diario">Diário</a>
<a href="duvidas">Dúvidas</a><a href="natal" class="k-natal-tab"><svg aria-hidden="true" viewBox="0 0 24 24" width="15" height="15"><path d="M12 2l2.6 6.6L21 9.3l-5 4.4 1.6 6.8L12 16.9 6.4 20.5 8 13.7 3 9.3l6.4-.7z" fill="#F2C14E"></path></svg>Natal</a>
</div>
<div class="k-icons" style="display: flex; align-items: center; gap: 6px"><button type="button" class="k-open-search" aria-label="Buscar" style="width: 44px; height: 44px; border: none; background: transparent; cursor: pointer; color: #2A1F17; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg></button><a href="conta" aria-label="Minha conta" style="width: 44px; height: 44px; border: none; background: transparent; cursor: pointer; color: #2A1F17; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"></path></svg></a><button type="button" class="k-open-cart" aria-label="Sacola, 0 itens" style="height: 44px; padding: 0 16px; border: none; border-radius: 999px; background: #F2C14E; cursor: pointer; display: flex; align-items: center; gap: 8px; font: 700 14px 'DM Sans', sans-serif; color: #2A1F17"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 8h14l-1 13H6z"></path><path d="M9 8V6a3 3 0 016 0v2"></path></svg><span class="k-bag-n">0</span></button></div>
</nav>
</header>
<main>
<section class="t-terracota" style="color: #FAF3E8; position: relative; overflow: hidden">
<div style="max-width: 1180px; margin: 0 auto; padding: 88px 32px 96px; display: flex; flex-wrap: wrap; align-items: center; gap: 56px">
<div style="flex: 1 1 520px; min-width: 0">
<p style="margin: 0 0 16px; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #F2C14E"><svg aria-hidden="true" viewBox="0 0 24 24" style="width: 22px; height: 22px; flex: none"><path d="M12 2l2.6 6.6L21 9.3l-5 4.4 1.6 6.8L12 16.9 6.4 20.5 8 13.7 3 9.3l6.4-.7z" fill="#F2C14E"></path></svg>Natal Koei</p>
<h1 class="k-hand" style="margin: 0; font-size: clamp(52px, 6.2vw, 86px); line-height: 1.12">Um Natal<br>feito à mão.</h1>
<p style="margin: 22px 0 0; font-size: 19px; line-height: 1.6; max-width: 500px">Presente bom é aquele que fica na casa e vira lembrança. Cada peça sai daqui uma de cada vez, pra ninguém ganhar igual a ninguém.</p>
<div style="display: flex; flex-wrap: wrap; align-items: center; gap: 24px; margin-top: 32px">
<a href="#presentes" class="k-btn" style="display: inline-block; background: #F2C14E; color: #2A1F17; text-decoration: none; padding: 18px 32px; border-radius: 999px; font-size: 17px; font-weight: 700">Escolher presentes</a>
<a href="#linha-natal" class="k-btn" style="display: inline-block; background: #FAF3E8; color: #AE4E30; text-decoration: none; padding: 18px 32px; border-radius: 999px; font-size: 17px; font-weight: 700">Linha de Natal</a>
</div>
</div>
<div style="flex: 0 1 420px; min-width: 0; position: relative">
<img class="k-foto" src="assets/fotos/risada-coelho.jpg" alt="Camila gargalhando com um coelho de cerâmica nas mãos" style="width: 100%; aspect-ratio: 4 / 5; height: auto; object-fit: cover; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%; display: block; outline: 10px solid #F2C14E; outline-offset: -2px">
<span class="k-hand k-foto" style="position: absolute; right: -6px; top: 30px; background: #FAF3E8; color: #AE4E30; border-radius: 999px; padding: 6px 20px; font-size: 26px; transform: rotate(8deg)">feliz natal!</span>
</div>
</div>
</section>
<div aria-hidden="true" style="display: flex; justify-content: center; align-items: flex-end; gap: 20px; padding: 28px 0; overflow: hidden"><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5;"><path d="M22 2 L27 3 L29 17 L31 3 L36 4 L35 20 L43 26 L42 33 L35 35 L33 42 L38 52 L40 58 L14 58 L8 56 L6 50 L10 47 L12 36 L18 26 L22 22 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5; transform: scaleX(-1);"><path d="M4 40 L14 30 L28 26 L40 24 L46 16 L44 2 L49 3 L51 14 L53 4 L57 6 L55 18 L58 24 L54 28 L46 30 L44 36 L52 44 L46 46 L36 38 L26 40 L18 46 L10 46 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5;"><path d="M20 4 L25 4 L27 18 L33 16 L44 8 L47 11 L37 21 L40 28 L37 34 L42 42 L42 52 L38 58 L18 58 L14 52 L14 42 L19 34 L17 28 L20 22 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5;"><path d="M16 58 L18 44 L22 38 L20 10 L24 2 L28 10 L29 34 L33 34 L35 8 L40 2 L42 10 L39 38 L44 44 L46 58 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 44px; height: 44px; flex: none; opacity: 0.85; transform: scaleX(-1);"><path d="M22 2 L27 3 L29 17 L31 3 L36 4 L35 20 L43 26 L42 33 L35 35 L33 42 L38 52 L40 58 L14 58 L8 56 L6 50 L10 47 L12 36 L18 26 L22 22 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5;"><path d="M4 40 L14 30 L28 26 L40 24 L46 16 L44 2 L49 3 L51 14 L53 4 L57 6 L55 18 L58 24 L54 28 L46 30 L44 36 L52 44 L46 46 L36 38 L26 40 L18 46 L10 46 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5;"><path d="M20 4 L25 4 L27 18 L33 16 L44 8 L47 11 L37 21 L40 28 L37 34 L42 42 L42 52 L38 58 L18 58 L14 52 L14 42 L19 34 L17 28 L20 22 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5; transform: scaleX(-1);"><path d="M16 58 L18 44 L22 38 L20 10 L24 2 L28 10 L29 34 L33 34 L35 8 L40 2 L42 10 L39 38 L44 44 L46 58 Z" fill="#AE4E30"></path></svg><svg viewBox="0 0 60 60" style="width: 32px; height: 32px; flex: none; opacity: 0.5;"><path d="M22 2 L27 3 L29 17 L31 3 L36 4 L35 20 L43 26 L42 33 L35 35 L33 42 L38 52 L40 58 L14 58 L8 56 L6 50 L10 47 L12 36 L18 26 L22 22 Z" fill="#AE4E30"></path></svg></div>
<section id="linha-natal" style="max-width: 1180px; margin: 0 auto; padding: 24px 32px 96px; scroll-margin-top: 24px">
<p style="margin: 0 0 14px; font-size: 14px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #1F7F86; text-align: center">Linha de Natal</p>
<h2 class="k-hand" style="margin: 0; font-size: clamp(36px, 4vw, 52px); line-height: 1.12; color: #AE4E30; text-align: center">Feita especialmente pra este Natal.</h2>
<p style="margin: 18px auto 0; font-size: 18px; line-height: 1.6; max-width: 560px; text-align: center">Peças de Natal sendo criadas só para esta época, cada uma feita à mão, uma de cada vez.</p>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 64px 40px; margin-top: 56px"><div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center"><div style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%; border: 2px dashed rgba(174,78,48,.45); background: rgba(255,253,249,.6); display: flex; align-items: center; justify-content: center; font-size: 14px; color: #8A5A48">[foto da peça]</div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">[nome da peça]</span><span style="font-size: 15px">[preço]</span></div><div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center"><div style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%; border: 2px dashed rgba(174,78,48,.45); background: rgba(255,253,249,.6); display: flex; align-items: center; justify-content: center; font-size: 14px; color: #8A5A48">[foto da peça]</div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">[nome da peça]</span><span style="font-size: 15px">[preço]</span></div><div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center"><div style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%; border: 2px dashed rgba(174,78,48,.45); background: rgba(255,253,249,.6); display: flex; align-items: center; justify-content: center; font-size: 14px; color: #8A5A48">[foto da peça]</div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">[nome da peça]</span><span style="font-size: 15px">[preço]</span></div><div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center"><div style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%; border: 2px dashed rgba(174,78,48,.45); background: rgba(255,253,249,.6); display: flex; align-items: center; justify-content: center; font-size: 14px; color: #8A5A48">[foto da peça]</div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">[nome da peça]</span><span style="font-size: 15px">[preço]</span></div></div>
</section>
<section id="presentes" style="max-width: 1180px; margin: 0 auto; padding: 88px 32px 96px; border-top: 1px solid rgba(174,78,48,.2); scroll-margin-top: 24px">
<p style="margin: 0 0 14px; font-size: 14px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #1F7F86; text-align: center">Guia de presentes</p>
<h2 class="k-hand" style="margin: 0; font-size: clamp(36px, 4vw, 52px); line-height: 1.12; color: #AE4E30; text-align: center">Um presente pra cada jeito de gente.</h2>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 64px 40px; margin-top: 56px"><a href="loja#canecas" style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; color: #2A1F17; text-decoration: none"><div class="k-foto" style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; overflow: hidden; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%"><img src="assets/fotos/caneca-sorriso.jpg" alt="" style="width: 100%; height: 100%; object-fit: cover; object-position: 35% 55%"></div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">Pra quem ama café</span><span style="font-size: 15px">Canecas</span></a><a href="loja#tigelas" style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; color: #2A1F17; text-decoration: none"><div class="k-foto" style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; overflow: hidden; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%"><img src="assets/fotos/tigelas.jpg" alt="" style="width: 100%; height: 100%; object-fit: cover; object-position: 55% 60%"></div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">Pra quem ama mesa posta</span><span style="font-size: 15px">Tigelas e pratos</span></a><a href="loja#bichinhos" style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; color: #2A1F17; text-decoration: none"><div class="k-foto" style="width: 100%; max-width: 240px; aspect-ratio: 4 / 5; overflow: hidden; border-radius: 54% 46% 50% 50% / 47% 52% 48% 53%"><img src="assets/fotos/fone-amarelo.jpg" alt="" style="width: 100%; height: 100%; object-fit: cover; object-position: 50% 50%"></div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">Pra quem merece um sorriso</span><span style="font-size: 15px">Bichinhos</span></a><a href="dona-ge" style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center; color: #2A1F17; text-decoration: none"><div style="width: 210px; height: 210px; margin: 16px 0; border-radius: 50%; background: #FFFDF8; outline: 1px solid rgba(174,78,48,.45); outline-offset: 8px; display: flex; align-items: center; justify-content: center; font-family: 'Cormorant Garamond', Georgia, serif; font-size: 40px; color: #AE4E30">Gê</div><span class="k-hand" style="font-size: 28px; color: #AE4E30; margin-top: 8px">Pra quem ama o clássico</span><span style="font-size: 15px">Coleção da Dona Gê</span></a></div>
</section>


<section style="max-width: 1180px; margin: 0 auto; padding: 96px 32px; display: flex; flex-wrap: wrap; gap: 24px">
<div class="k-step t-areia"><h3 class="k-hand" style="margin: 0; font-size: 34px; color: #AE4E30">Embrulho de presente</h3><p style="margin: 10px 0 0; font-size: 16px; line-height: 1.6"><span class="k-ph">[Camila: contar como é a embalagem de Natal e se tem bilhete escrito à mão]</span></p></div>
<div class="k-step t-areia"><h3 class="k-hand" style="margin: 0; font-size: 34px; color: #AE4E30">Chega a tempo?</h3><p style="margin: 10px 0 0; font-size: 16px; line-height: 1.6">Pedidos até <span class="k-ph">[data limite]</span> chegam antes do Natal na maior parte do Brasil. <a href="envio">Ver prazos</a></p></div>
<div class="k-step t-areia"><h3 class="k-hand" style="margin: 0; font-size: 34px; color: #AE4E30">Quer algo especial?</h3><p style="margin: 10px 0 0; font-size: 16px; line-height: 1.6">Uma peça pensada para alguém? Conta a ideia na página de <a href="encomendas">Encomendas</a>.</p></div>
</section>

</main>

<!-- rodapé -->
<footer class="t-terracota" style="color: #FAF3E8">
<div style="max-width: 1280px; margin: 0 auto; padding: 80px 32px 0; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 48px">
<div style="flex: 1 1 320px; min-width: 0">
<p class="k-hand" style="margin: 0; font-size: 44px; line-height: 1.1; color: #FAF3E8">Feito à mão,<br>uma de cada vez.</p>
<p style="margin: 18px 0 0; font-size: 16px; line-height: 1.6; max-width: 340px">Cerâmica de Minas para deixar o café, a mesa e a estante com mais graça.</p>
<div style="display: flex; gap: 12px; margin-top: 24px">
<a href="#" style="color: #FAF3E8; text-decoration: none; display: inline-flex; align-items: center; height: 44px; padding: 0 20px; border-radius: 999px; background: rgba(250,243,232,.14); font-size: 15px; font-weight: 500; gap: 8px"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.3" cy="6.7" r="0.6" fill="currentColor"></circle></svg>Instagram</a>
<a href="#" style="color: #FAF3E8; text-decoration: none; display: inline-flex; align-items: center; height: 44px; padding: 0 20px; border-radius: 999px; background: rgba(250,243,232,.14); font-size: 15px; font-weight: 500; gap: 8px"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"></path><path d="M14 3c.4 2.6 2.2 4.4 5 4.6"></path></svg>TikTok</a>
</div>
</div>
<div style="flex: 2 1 560px; min-width: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 32px">
<div style="display: flex; flex-direction: column; gap: 12px; font-size: 15px">
<strong style="font-size: 13px; letter-spacing: 0.12em; text-transform: uppercase">Loja</strong>
<a href="loja#canecas" style="color: #FAF3E8; text-decoration: none">Canecas</a><a href="loja#tigelas" style="color: #FAF3E8; text-decoration: none">Tigelas e pratos</a><a href="loja#bichinhos" style="color: #FAF3E8; text-decoration: none">Bichinhos</a><a href="#dona-ge" style="color: #FAF3E8; text-decoration: none">Coleção da Dona Gê</a>
</div>
<div style="display: flex; flex-direction: column; gap: 12px; font-size: 15px">
<strong style="font-size: 13px; letter-spacing: 0.12em; text-transform: uppercase">Ajuda</strong>
<a href="envio#envio" style="color: #FAF3E8; text-decoration: none">Envio e entrega</a><a href="envio#trocas" style="color: #FAF3E8; text-decoration: none">Trocas e devoluções</a><a href="duvidas#cuidados" style="color: #FAF3E8; text-decoration: none">Cuidados com a cerâmica</a><a href="duvidas" style="color: #FAF3E8; text-decoration: none">Dúvidas</a><a href="encomendas" style="color: #FAF3E8; text-decoration: none">Encomendas</a><a href="contato" style="color: #FAF3E8; text-decoration: none">Contato</a>
</div>
<div style="display: flex; flex-direction: column; gap: 12px; font-size: 15px">
<strong style="font-size: 13px; letter-spacing: 0.12em; text-transform: uppercase">Fala comigo</strong>
<span>Seg a sex, 7h30 às 12h<br>e 13h30 às 17h30</span>
<a href="#" style="color: #FAF3E8; text-decoration: none">WhatsApp [número]</a>
<a href="#" style="color: #FAF3E8; text-decoration: none">[e-mail]</a>
</div>
</div>
</div>
<div style="max-width: 1280px; margin: 0 auto; padding: 64px 32px 0; display: flex; align-items: flex-end; gap: 18px; color: #FAF3E8">
<img src="assets/logo/coelho-claro.svg" alt="" style="height: clamp(48px, 6vw, 76px); width: auto; flex: none">
<div style="flex: 0 1 460px; min-width: 0; padding-bottom: 4px"><svg aria-hidden="true" viewBox="-6 -6 786 112" style="width: 100%; height: auto; display: block" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path transform="translate(0 0)" d="M60 20 C48 2 24 0 12 14 C-2 32 -2 70 12 86 C24 100 48 98 60 80"/><path transform="translate(86 0)" d="M0 100 L29 1 L58 100"/><path transform="translate(86 0)" d="M12 64 L46 63"/><path transform="translate(168 0)" d="M2 100 L5 2 L34 72 L63 1 L66 100"/><path transform="translate(268 0)" d="M4 0 L2 100"/><path transform="translate(306 0)" d="M3 0 L1 98 L48 97"/><path transform="translate(378 0)" d="M0 100 L29 1 L58 100"/><path transform="translate(378 0)" d="M12 64 L46 63"/><path transform="translate(516 0)" d="M4 0 L2 100"/><path transform="translate(516 0)" d="M50 4 C34 22 18 40 6 51 C20 64 36 80 52 98"/><path transform="translate(592 0)" d="M32 1 C52 1 63 22 63 50 C63 80 50 99 31 99 C12 99 1 78 1 50 C1 22 13 1 32 1 Z"/><path transform="translate(680 0)" d="M1 6 L47 4"/><path transform="translate(680 0)" d="M4 50 L42 49"/><path transform="translate(680 0)" d="M2 94 L48 93"/><path transform="translate(760 0)" d="M4 0 L2 100"/></svg></div>
</div>
<div style="max-width: 1280px; margin: 0 auto; padding: 28px 32px 36px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; font-size: 13px; color: #F7E4D8">
<span>Camila Koei Cerâmica · [CNPJ] · <a href="privacidade" style="color: #F7E4D8; text-decoration: none">Privacidade</a> · <a href="termos" style="color: #F7E4D8; text-decoration: none">Termos de uso</a></span>
<span>Feito em Minas Gerais</span>
</div>
</footer>
</div>

<div class="k-ov" id="k-ov"></div>
<aside class="k-drawer" id="k-cart" role="dialog" aria-modal="true" aria-labelledby="k-cart-t" aria-hidden="true">
<div style="display: flex; align-items: center; justify-content: space-between; padding: 24px 28px 16px">
<h2 id="k-cart-t" class="k-hand" style="margin: 0; font-size: 40px; line-height: 1; color: #AE4E30">Sua sacola</h2>
<button type="button" class="k-x k-close" aria-label="Fechar sacola"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
</div>
<div id="k-cart-body" style="flex: 1; overflow: auto; padding: 0 28px"></div>
<div id="k-cart-foot" style="padding: 20px 28px 28px; border-top: 1px solid rgba(174,78,48,.22); background: #F3E8D8">
<div style="display: flex; justify-content: space-between; font-size: 16px"><span>Subtotal</span><strong>[valor]</strong></div>
<p style="margin: 6px 0 0; font-size: 13px; color: #5E4E42">Frete calculado na próxima etapa.</p>
<a href="checkout" style="display: flex; align-items: center; justify-content: center; height: 56px; margin-top: 16px; border-radius: 999px; background: #AE4E30; color: #fff; text-decoration: none; font-weight: 700; font-size: 16px">Finalizar compra</a>
<button type="button" class="k-close" style="display: block; width: 100%; margin-top: 10px; height: 44px; border: none; background: none; color: #2A1F17; font: 500 15px 'DM Sans', sans-serif; text-decoration: underline; cursor: pointer">Continuar olhando</button>
</div>
</aside>
<div class="k-search" id="k-search" role="dialog" aria-modal="true" aria-label="Buscar no site" aria-hidden="true">
<div style="max-width: 1100px; margin: 0 auto; padding: 36px 32px 44px">
<div style="display: flex; align-items: flex-end; gap: 20px">
<label for="k-sin" class="k-sr" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0)">Buscar</label>
<input id="k-sin" class="k-sin" type="search" placeholder="o que você procura?" autocomplete="off">
<button type="button" class="k-x k-close" aria-label="Fechar busca"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
</div>
<div id="k-sugs" style="margin-top: 24px">
<p style="margin: 0 0 12px; font-size: 13px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #1F7F86">Mais procurados</p>
<div style="display: flex; flex-wrap: wrap; gap: 10px">
<a class="k-sug" href="loja#canecas">Canecas</a><a class="k-sug" href="loja#bichinhos">Bichinhos</a><a class="k-sug" href="natal">Natal</a><a class="k-sug" href="loja#tigelas">Tigelas e pratos</a><a class="k-sug" href="dona-ge">Coleção da Dona Gê</a>
</div></div>
<div id="k-res" style="margin-top: 28px"></div>
</div></div>
<div class="k-toast" id="k-toast" role="status" aria-live="polite"></div>
<script>
{
const PRODS=<?= $catalogJson ?>;
const money=window.koeiMoney||((v)=>new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(v));
const KEY='koei-sacola';
let cart=[];
try{cart=JSON.parse(localStorage.getItem(KEY)||'[]')}catch(e){cart=[]}
const save=()=>{try{localStorage.setItem(KEY,JSON.stringify(cart))}catch(e){} window.koeiSyncCart&&window.koeiSyncCart(cart);};
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const ov=document.getElementById('k-ov'),dr=document.getElementById('k-cart'),se=document.getElementById('k-search');
let last=null;
function open(el){last=document.activeElement;el.classList.add('on');el.setAttribute('aria-hidden','false');ov.classList.add('on');document.body.style.overflow='hidden';setTimeout(()=>{const f=el.querySelector('input,button,a');f&&f.focus()},60);}
function close(){[dr,se].forEach(e=>{e.classList.remove('on');e.setAttribute('aria-hidden','true')});ov.classList.remove('on');document.body.style.overflow='';last&&last.focus&&last.focus();}
function count(){return cart.reduce((a,i)=>a+i.q,0)}
function render(){
  const n=count();
  document.querySelectorAll('.k-bag-n').forEach(s=>s.textContent=n);
  document.querySelectorAll('.k-open-cart').forEach(b=>b.setAttribute('aria-label','Sacola, '+n+(n===1?' item':' itens')));
  const body=document.getElementById('k-cart-body'),foot=document.getElementById('k-cart-foot');
  if(!cart.length){
    body.innerHTML='<div style="text-align:center;padding:48px 8px"><svg aria-hidden="true" viewBox="0 0 60 60" width="64" height="64"><path d="M22 2 L27 3 L29 17 L31 3 L36 4 L35 20 L43 26 L42 33 L35 35 L33 42 L38 52 L40 58 L14 58 L8 56 L6 50 L10 47 L12 36 L18 26 L22 22 Z" fill="#AE4E30" opacity=".5"></path></svg><p class="k-hand" style="margin:12px 0 0;font-size:30px;line-height:1.1;color:#AE4E30">sua sacola está vazia</p><p style="margin:10px 0 0;font-size:15px;line-height:1.6">Que tal começar por uma caneca pro café de amanhã?</p><a href="loja" style="display:inline-flex;align-items:center;height:48px;margin-top:20px;padding:0 26px;border-radius:999px;background:#AE4E30;color:#fff;text-decoration:none;font-weight:700">Ir para a loja</a></div>';
    foot.style.display='none'; return;}
  foot.style.display='';
  body.innerHTML=cart.map((it,k)=>{const p=PRODS.find(x=>x.id===it.id)||{};return '<div class="k-ci"><img src="'+esc(p.img)+'" alt=""><div style="flex:1;min-width:0"><p style="margin:0;font-size:16px;font-weight:500">'+esc(p.nome)+'</p><p class="k-hand" style="margin:2px 0 0;font-size:18px;line-height:1.1;color:#9A5A44">'+esc(p.nota)+'</p><div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:10px"><div class="k-qty"><button type="button" data-k="'+k+'" data-d="-1" aria-label="Diminuir">−</button><span>'+it.q+'</span><button type="button" data-k="'+k+'" data-d="1" aria-label="Aumentar">+</button></div><span style="font-size:15px">'+money(p.price)+'</span></div><button type="button" class="k-rm" data-rm="'+k+'">remover</button></div></div>'}).join('')
   +'<div style="margin:20px 0;padding:16px 18px;border-radius:16px;background:#FFFDF8;border:1px dashed rgba(174,78,48,.4);font-size:14px;line-height:1.5"><span class="k-hand" style="font-size:22px;color:#AE4E30">vai de presente?</span><br>Dá para pedir embalagem de presente na finalização.</div>';
}
function toast(t){const e=document.getElementById('k-toast');e.innerHTML=t;e.classList.add('on');clearTimeout(e._t);e._t=setTimeout(()=>e.classList.remove('on'),2400);}
function add(id){const i=cart.find(x=>x.id===id);if(i)i.q++;else cart.push({id,q:1});save();render();document.querySelectorAll('.k-open-cart').forEach(b=>{b.classList.remove('k-bump');void b.offsetWidth;b.classList.add('k-bump')});}
window.koeiAdd=add;
const rs=document.getElementById('k-resumo');
if(rs){rs.innerHTML=cart.length?cart.map(it=>{const p=PRODS.find(x=>x.id===it.id)||{};return '<div style="display:flex;gap:14px;align-items:center;padding:12px 0;border-bottom:1px solid rgba(174,78,48,.18)"><img src="'+esc(p.img)+'" alt="" style="width:56px;height:68px;object-fit:cover;border-radius:54% 46% 50% 50% / 47% 52% 48% 53%"><div style="flex:1;min-width:0;font-size:15px"><div style="font-weight:500">'+esc(p.nome)+'</div><div style="font-size:13px;color:#5E4E42">'+it.q+(it.q===1?' unidade':' unidades')+'</div></div><span style="font-size:14px">'+money(p.price)+'</span></div>'}).join(''):'<p style="margin:8px 0 0;font-size:15px">Sua sacola está vazia. <a href="loja">Ir para a loja</a></p>';}
document.addEventListener('click',e=>{
  const t=e.target.closest('[data-d],[data-rm],.k-open-cart,.k-open-search,.k-close,.k-add,#quero');
  if(e.target===ov){close();return}
  if(!t)return;
  if(t.matches('.k-open-cart')){open(dr)}
  else if(t.matches('.k-open-search')){open(se)}
  else if(t.matches('.k-close')){close()}
  else if(t.dataset.d){const k=+t.dataset.k;cart[k].q+=+t.dataset.d;if(cart[k].q<1)cart.splice(k,1);save();render();}
  else if(t.dataset.rm){cart.splice(+t.dataset.rm,1);save();render();}
  else if(t.matches('.k-add')){e.preventDefault();add(t.dataset.id);toast('<span class="k-hand" style="font-size:22px;color:#F2C14E">oba!</span> foi pra sacola');}
  else if(t.id==='quero'){add('caneca-1');setTimeout(()=>open(dr),350);}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});
const sin=document.getElementById('k-sin'),res=document.getElementById('k-res');
const norm=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
sin.addEventListener('input',()=>{
  const q=norm(sin.value.trim());
  if(!q){res.innerHTML='';return}
  const r=PRODS.filter(p=>p.dona_ge_mode!=='exclusive'&&norm(p.nome+' '+p.cat+' '+p.nota+(p.cat==='Bichinhos'?' coelho coelhos':'')).includes(q));
  res.innerHTML=r.length?'<p style="margin:0 0 18px;font-size:13px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#1F7F86">'+r.length+(r.length===1?' peça encontrada':' peças encontradas')+'</p><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:28px 20px">'+r.map(p=>'<a class="k-res" href="produto"><img src="'+esc(p.img)+'" alt=""><span style="font-weight:500">'+esc(p.nome)+'</span><span style="font-size:13px;color:#5E4E42">'+esc(p.cat)+'</span></a>').join('')+'</div>'
   :'<p class="k-hand" style="margin:0;font-size:30px;color:#AE4E30">não achei nada com esse nome, mas a loja inteira está <a href="loja">aqui</a></p>';
});
sin.addEventListener('keydown',e=>{if(e.key==='Enter'){const a=res.querySelector('a');if(a)location.href=a.href}});
render();
}
</script>
<a href="#" class="k-wa" aria-label="Falar com a Camila no WhatsApp"><svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19.1z"></path><path d="M9 9.5c.3 2 1.8 3.8 4 4.5l1-1 2 .8-.4 1.7c-3.4.2-7.6-3.6-7.6-7.4l1.7-.4.8 2z"></path></svg><span class="k-wa-t">fala comigo!</span></a><div class="k-ck" id="k-ck" role="region" aria-label="Aviso de cookies" hidden>
<p class="k-hand" style="margin: 0; font-size: 26px; line-height: 1.1; color: #AE4E30">psiu, cookies!</p>
<p style="margin: 8px 0 0; font-size: 14px; line-height: 1.55">Uso cookies para a sacola funcionar e para entender como o site é usado. Você escolhe. <a href="privacidade">Saiba mais</a></p>
<div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px"><button type="button" data-ck="todos" style="height: 44px; padding: 0 20px; border: none; border-radius: 999px; background: #AE4E30; color: #fff; font: 700 14px 'DM Sans', sans-serif; cursor: pointer">Aceitar</button><button type="button" data-ck="necessarios" style="height: 44px; padding: 0 18px; border: 1px solid rgba(174,78,48,.4); border-radius: 999px; background: transparent; color: #2A1F17; font: 500 14px 'DM Sans', sans-serif; cursor: pointer">Só os necessários</button></div>
</div><script>
{const c=document.getElementById('k-ck');let v=null;try{v=localStorage.getItem('koei-cookies')}catch(e){}
if(!v)c.hidden=false;
c.querySelectorAll('[data-ck]').forEach(b=>b.addEventListener('click',()=>{try{localStorage.setItem('koei-cookies',b.dataset.ck)}catch(e){}c.hidden=true;}));}
</script>
</body>
</html>
