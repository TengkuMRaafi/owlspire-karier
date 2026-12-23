{{-- Gaya dan skrip tambahan banner promo (dipasang sekali per halaman, inline supaya langsung jalan tanpa build ulang):
     pita lebih panjang, confetti dan bintang, popup pembuka yang saat ditutup "terbang" ke pita di bawah navbar. --}}
<style>
    /* ---------- Pita lebih panjang supaya isinya pas ---------- */
    .pb-bar { height: 5.6rem; --cf0: var(--pb-tag); --cf1: #fff; --cf2: var(--pb-a); --cf3: var(--pb-b); }
    body:has(.pb-bar:not(.is-inset):not([hidden])) { --pb-h: 5.6rem; }
    .pb-bar.is-inset { height: 5.2rem; }
    .pb-in { gap: 1.3rem; }
    .pb-main { gap: .35rem; }
    .pb-eyebrow { font-size: .7rem; }
    .pb-left { font-size: .74rem; }
    .pb-head { font-size: 2.1rem; }
    .pb-tag { padding: .3rem .85rem .3rem 1.1rem; font-size: .86rem; }
    .pb-off strong { font-size: 2.6rem; }
    .pb-off small { font-size: .7rem; }
    .pb-off small:last-child:not(:first-child) { font-size: .95rem; }
    @media (max-width: 767px) {
        body:has(.pb-bar:not(.is-inset):not([hidden])) { --pb-h: 4.9rem; }
        .pb-bar, .pb-bar.is-inset { height: 4.9rem; }
        .pb-main { gap: .3rem; }
        .pb-eyebrow { display: block; max-width: 9rem; overflow: hidden; font-size: .55rem; letter-spacing: .14em; text-overflow: ellipsis; white-space: nowrap; }
        .pb-tag { display: inline-block; padding: .22rem .6rem .22rem .85rem; font-size: .62rem; }
        .pb-head { font-size: 1.1rem; }
        .pb-off strong { font-size: 1.85rem; }
        .pb-off small { font-size: .55rem; }
        .pb-off small:last-child:not(:first-child) { font-size: .75rem; }
    }
    @media (max-width: 479px) { .pb-eyebrow, .pb-tag { display: none; } }

    /* ---------- Meriah: confetti jatuh, bintang berkelip, kilau lebih sering ---------- */
    .pb-cf { position: absolute; z-index: 0; top: -14%; left: var(--x); width: .42rem; height: .72rem; border-radius: 1px; background: var(--c); opacity: 0; animation: pbCf var(--t) linear var(--dl) infinite; }
    .pb-cf:nth-child(3n) { width: .5rem; height: .5rem; border-radius: 50%; }
    .pb-st { position: absolute; z-index: 0; left: var(--x); top: var(--y); width: .75rem; height: .75rem; background: #fff; clip-path: polygon(50% 0, 62% 38%, 100% 50%, 62% 62%, 50% 100%, 38% 62%, 0 50%, 38% 38%); opacity: 0; animation: pbTwinkle 2.4s ease-in-out var(--dl) infinite; }
    .pb-bar .pb-shine { animation-duration: 4.2s; }
    .pb-bar .pb-off strong { animation: pbBeat 1.6s ease-in-out infinite; }
    .pb-bar .pb-tag { animation-duration: 2.6s; }
    .pb-bar::after { content: ""; position: absolute; inset: 0; z-index: 2; border-radius: inherit; pointer-events: none; box-shadow: inset 0 1px 0 rgb(255 255 255 / .35), inset 0 -2px 0 rgb(0 0 0 / .18); }
    .pb-bar.is-wait { visibility: hidden; }
    .pb-bar.is-drop { animation: pbDrop .85s cubic-bezier(.2, 1.2, .3, 1) both, pbBg 14s ease-in-out infinite alternate; }
    @keyframes pbCf { 0% { transform: translate3d(0, 0, 0) rotate(0); opacity: 0; } 8% { opacity: 1; } 100% { transform: translate3d(1.6rem, 7rem, 0) rotate(var(--r, 540deg)); opacity: 0; } }
    @keyframes pbCfBig { 0% { transform: translate3d(0, 0, 0) rotate(0); opacity: 0; } 8% { opacity: 1; } 100% { transform: translate3d(2rem, 30rem, 0) rotate(var(--r, 540deg)); opacity: 0; } }
    @keyframes pbTwinkle { 0%, 100% { opacity: 0; transform: scale(.3) rotate(0); } 50% { opacity: .95; transform: scale(1) rotate(90deg); } }
    @keyframes pbDrop { 0% { transform: translateY(-40%) scaleY(.2); opacity: 0; filter: brightness(2.2); } 55% { transform: translateY(0) scaleY(1.08); opacity: 1; } 100% { transform: none; opacity: 1; filter: none; } }

    /* ---------- Popup pembuka ---------- */
    html.pb-lock { overflow: hidden; }
    .pb-pop { --pb-bg: linear-gradient(100deg, #1b1038, #35195f 45%, #1b1038 100%); --pb-a: #ff9f1c; --pb-b: #ff3d77; --pb-tag: #ffd23f; --pb-tagtx: #2a1650; --cf0: var(--pb-tag); --cf1: #fff; --cf2: var(--pb-a); --cf3: var(--pb-b);
        position: fixed; inset: 0; z-index: 95; display: grid; place-items: center; padding: 1rem; background: rgb(8 6 22 / 0); transition: background .5s ease, backdrop-filter .5s ease; }
    .pb-pop[hidden] { display: none; }
    .pb-pop[data-tone="violet"] { --pb-bg: linear-gradient(100deg, #0d1236, #232a7a 45%, #0d1236 100%); --pb-a: #8b5cf6; --pb-b: #ec4899; }
    .pb-pop[data-tone="ocean"] { --pb-bg: linear-gradient(100deg, #06182f, #0c3a6b 45%, #06182f); --pb-a: #38bdf8; --pb-b: #6366f1; }
    .pb-pop[data-tone="gold"] { --pb-bg: linear-gradient(100deg, #1c1206, #3d2a08 45%, #1c1206); --pb-a: #fbbf24; --pb-b: #f97316; --pb-tag: #fff1b8; --pb-tagtx: #3d2a08; }
    .pb-pop[data-tone="crimson"] { --pb-bg: linear-gradient(100deg, #2b0711, #5c0f26 45%, #2b0711 100%); --pb-a: #f87171; --pb-b: #be123c; }
    .pb-pop[data-tone="emerald"] { --pb-bg: linear-gradient(100deg, #04231f, #0a4a40 45%, #04231f 100%); --pb-a: #14b8a6; --pb-b: #84cc16; }
    .pb-pop.is-on { background: rgb(8 6 22 / .68); backdrop-filter: blur(5px); }
    .pb-pop.is-closing { background: rgb(8 6 22 / 0); backdrop-filter: blur(0); transition-duration: .55s; }
    .pb-pop-card { position: relative; isolation: isolate; width: min(27rem, 100%); padding: 2.6rem 1.6rem 1.4rem; overflow: hidden; border-radius: 1.7rem; text-align: center; color: #fff; background: var(--pb-bg) 0 50% / 200% 100%; box-shadow: 0 34px 80px -22px rgb(0 0 0 / .75), inset 0 0 0 1px rgb(255 255 255 / .16); opacity: 0; transform: translateY(40px) scale(.7) rotate(-3deg); }
    .pb-pop.is-on .pb-pop-card { animation: pbPopIn .85s cubic-bezier(.2, 1.3, .3, 1) forwards, pbBg 9s ease-in-out infinite alternate; }
    .pb-pop-card::before { content: ""; position: absolute; z-index: -1; inset: -40% -20% auto; height: 70%; background: radial-gradient(ellipse at 50% 0, color-mix(in srgb, var(--pb-a) 55%, transparent), transparent 65%); }
    .pb-pop-rays { position: absolute; z-index: -1; left: 50%; top: 52%; width: 36rem; height: 36rem; margin: -18rem 0 0 -18rem; background: repeating-conic-gradient(from 0deg, rgb(255 255 255 / .17) 0 6deg, transparent 6deg 16deg); -webkit-mask-image: radial-gradient(circle, #000 0 26%, transparent 66%); mask-image: radial-gradient(circle, #000 0 26%, transparent 66%); animation: pbSpin 24s linear infinite; }
    .pb-ring { position: absolute; z-index: -1; left: 50%; top: 52%; width: 9rem; height: 9rem; margin: -4.5rem 0 0 -4.5rem; border: 2px solid rgb(255 255 255 / .5); border-radius: 50%; opacity: 0; animation: pbRing 3s ease-out infinite; }
    .pb-pop-card .pb-cf { animation-name: pbCfBig; }
    .pb-pop-x { position: absolute; z-index: 3; top: .8rem; right: .8rem; display: grid; place-items: center; width: 2.4rem; height: 2.4rem; padding: 0; border: 0; border-radius: 50%; background: rgb(255 255 255 / .16); color: #fff; cursor: pointer; transition: background .2s, transform .25s; }
    .pb-pop-x:hover, .pb-pop-x:focus-visible { background: rgb(255 255 255 / .32); transform: rotate(90deg); outline: none; }
    .pb-pop-x svg { width: 1.1rem; height: 1.1rem; fill: none; stroke: currentColor; stroke-width: 2.6; stroke-linecap: round; }
    .pb-pop-eye { display: inline-block; padding: .3rem .8rem; border-radius: 999px; background: rgb(255 255 255 / .16); font-size: .7rem; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; animation: pbSlide .7s .3s cubic-bezier(.2, .8, .2, 1) both; }
    .pb-pop-head { margin: .9rem 0 0; font-family: 'Plus Jakarta Sans', 'Poppins', system-ui, sans-serif; font-size: 1.7rem; font-weight: 800; line-height: 1.12; text-transform: uppercase; overflow-wrap: anywhere; background: linear-gradient(100deg, #fff 0 42%, var(--pb-tag) 50%, #fff 58% 100%) 100% 0 / 250% 100% no-repeat; -webkit-background-clip: text; background-clip: text; color: transparent; animation: pbText 4s linear infinite, pbSlide .7s .4s cubic-bezier(.2, .8, .2, 1) both; }
    .pb-pop-off { display: grid; justify-items: center; gap: .15rem; margin: .9rem 0 .2rem; line-height: 1; text-shadow: 0 4px 14px rgb(0 0 0 / .35); }
    .pb-pop-off strong { font-size: 6.2rem; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; background: linear-gradient(180deg, #fff, var(--pb-tag)); -webkit-background-clip: text; background-clip: text; color: transparent; filter: drop-shadow(0 4px 0 rgb(0 0 0 / .28)); animation: pbBeat 1.8s ease-in-out infinite; }
    .pb-pop-off small { font-size: .85rem; font-weight: 800; letter-spacing: .28em; text-transform: uppercase; }
    .pb-pop-off small:last-child:not(:first-child) { font-size: 1.3rem; letter-spacing: .2em; color: var(--pb-tag); }
    .pb-pop-left { display: inline-flex; gap: .4rem; margin: .5rem 0 0; padding: .35rem .9rem; border-radius: 999px; background: rgb(0 0 0 / .28); font-size: .85rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .pb-pop-cta { display: inline-block; margin-top: 1.2rem; padding: .95rem 2.4rem; border-radius: 999px; background: var(--pb-tag); box-shadow: 0 6px 0 rgb(0 0 0 / .3), 0 14px 30px -10px var(--pb-b); color: var(--pb-tagtx); font-size: .95rem; font-weight: 800; letter-spacing: .08em; text-decoration: none; text-transform: uppercase; animation: pbCta 2.4s ease-in-out infinite; }
    .pb-pop-cta:hover { filter: brightness(1.06); }
    .pb-pop-later { display: block; margin: .9rem auto 0; padding: .3rem .8rem; border: 0; background: none; color: rgb(255 255 255 / .75); font-size: .8rem; font-weight: 700; text-decoration: underline; cursor: pointer; }
    .pb-pop-later:hover { color: #fff; }
    .pb-burst { position: fixed; inset: 0; z-index: 130; overflow: hidden; pointer-events: none; }
    .pb-burst i { position: absolute; display: block; will-change: transform, opacity; }
    @keyframes pbPopIn { 0% { opacity: 0; transform: translateY(40px) scale(.7) rotate(-3deg); } 100% { opacity: 1; transform: none; } }
    @keyframes pbRing { 0% { transform: scale(.4); opacity: .8; } 100% { transform: scale(3.2); opacity: 0; } }
    @keyframes pbCta { 0%, 60%, 100% { transform: scale(1) rotate(0); } 66% { transform: scale(1.08) rotate(-3deg); } 72% { transform: scale(1.08) rotate(3deg); } 78% { transform: scale(1.06) rotate(-2deg); } 84% { transform: scale(1.04) rotate(0); } }
    @media (max-width: 480px) {
        .pb-pop-card { padding: 2.4rem 1.2rem 1.2rem; border-radius: 1.4rem; }
        .pb-pop-head { font-size: 1.4rem; }
        .pb-pop-off strong { font-size: 4.8rem; }
        .pb-pop-rays { width: 28rem; height: 28rem; margin: -14rem 0 0 -14rem; }
        .pb-pop-cta { width: 100%; padding-inline: 1rem; text-align: center; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pb-cf, .pb-st, .pb-ring, .pb-pop-rays { display: none; }
        .pb-pop-card, .pb-pop-card *, .pb-bar.is-drop { animation: none !important; }
        .pb-pop-card { opacity: 1; transform: none; }
    }

    /* =====================================================================
       Versi 2: popup lebih meriah dan banner mini di HP (aturan di bawah menimpa yang di atas)
       ===================================================================== */
    @property --pb-ang { syntax: '<angle>'; initial-value: 0deg; inherits: false; }

    /* ---------- Popup: masuk 3D, kilatan, cahaya, tepi berputar, orbit, tilt ---------- */
    .pb-pop { perspective: 1400px; }
    .pb-flash { position: absolute; inset: 0; pointer-events: none; opacity: 0; background: radial-gradient(circle at 50% 50%, #fff, rgb(255 255 255 / 0) 62%); }
    .pb-pop.is-on .pb-flash { animation: pbFlash 1s ease-out .12s both; }
    .pb-pop-card { width: min(28rem, 100%); transform-style: preserve-3d; transform: translateY(70px) rotateX(55deg) scale(.55); }
    .pb-pop.is-on .pb-pop-card { animation: pbPopIn2 1.1s cubic-bezier(.18, 1.25, .32, 1) forwards, pbBg 9s ease-in-out infinite alternate, pbGlow 3s ease-in-out 1.2s infinite; }
    .pb-pop-card::after { content: ""; position: absolute; inset: 0; z-index: 4; padding: 2px; border-radius: inherit; pointer-events: none;
        background: conic-gradient(from var(--pb-ang), transparent 0 52%, var(--pb-tag) 74%, #fff 84%, transparent 96%);
        -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask-composite: xor; mask: linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0); mask-composite: exclude;
        animation: pbAng 3.4s linear infinite; }
    .pb-pop-sweep { position: absolute; z-index: 3; top: -10%; bottom: -10%; left: 0; width: 38%; pointer-events: none; background: linear-gradient(100deg, transparent, rgb(255 255 255 / .28), transparent); transform: translateX(-130%) skewX(-18deg); animation: pbSweep 4.6s ease-in-out 1.3s infinite; }
    .pb-pop-beam { position: absolute; z-index: -1; top: -30%; width: 26%; height: 160%; pointer-events: none; opacity: 0; filter: blur(8px); background: linear-gradient(180deg, rgb(255 255 255 / .3), transparent 72%); }
    .pb-b1 { left: 8%; transform: rotate(18deg); animation: pbBeam 6s ease-in-out 1s infinite; }
    .pb-b2 { left: 64%; transform: rotate(-18deg); animation: pbBeam 6s ease-in-out 3.6s infinite; }
    .pb-orb { position: absolute; z-index: -1; left: 50%; top: 50%; width: .6rem; height: .6rem; margin: -.3rem 0 0 -.3rem; border-radius: 50%; pointer-events: none; background: var(--pb-tag); box-shadow: 0 0 14px 3px var(--pb-tag); animation: pbOrbit var(--d) linear calc(var(--o) * -1.4s) infinite; }
    .pb-pop-in { position: relative; transform: perspective(900px) rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg)); transition: transform .18s ease-out; will-change: transform; }

    /* urutan muncul isi popup */
    .pb-pop-eye { animation: pbDrop2 .8s .5s cubic-bezier(.2, 1.4, .3, 1) both; }
    .pb-pop-head { animation: pbText 4s linear infinite, pbHeadIn 1s .6s cubic-bezier(.2, .8, .2, 1) both; }
    .pb-pop-off { position: relative; animation: pbNumIn 1s .8s cubic-bezier(.2, 1.5, .3, 1) both; }
    .pb-pop-burst { position: absolute; z-index: -1; left: 50%; top: 50%; width: 12rem; height: 12rem; margin: -6rem 0 0 -6rem; pointer-events: none; opacity: .55;
        background: radial-gradient(circle, color-mix(in srgb, var(--pb-b) 85%, transparent), color-mix(in srgb, var(--pb-a) 70%, transparent) 68%);
        clip-path: polygon(50% 0, 58% 14%, 73% 6%, 76% 23%, 93% 25%, 87% 41%, 100% 50%, 87% 59%, 93% 75%, 76% 77%, 73% 94%, 58% 86%, 50% 100%, 42% 86%, 27% 94%, 24% 77%, 7% 75%, 13% 59%, 0 50%, 13% 41%, 7% 25%, 24% 23%, 27% 6%, 42% 14%);
        animation: pbSpin 16s linear infinite; }
    .pb-pop-price { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: center; gap: .2rem .8rem; margin: .7rem 0 0; font-variant-numeric: tabular-nums; animation: pbUp .7s 1.15s cubic-bezier(.2, .8, .2, 1) both; }
    .pb-pop-price s { font-size: 1rem; font-weight: 600; opacity: .7; text-decoration-thickness: 2px; }
    .pb-pop-price b { font-size: 1.8rem; font-weight: 800; color: var(--pb-tag); text-shadow: 0 3px 12px rgb(0 0 0 / .4); }
    .pb-pop-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: .45rem; margin: .8rem 0 0; padding: 0; list-style: none; }
    .pb-pop-chips li { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .75rem; border: 1px solid rgb(255 255 255 / .28); border-radius: 999px; background: rgb(255 255 255 / .15); backdrop-filter: blur(4px); font-size: .78rem; font-weight: 700; animation: pbChip .7s calc(1.1s + var(--i, 0) * .13s) cubic-bezier(.2, 1.6, .3, 1) both; }
    .pb-pop-chips b { color: var(--pb-tag); }
    .pb-pop-cta { position: relative; overflow: hidden; animation: pbCtaIn .9s 1.2s cubic-bezier(.2, 1.7, .3, 1) both, pbCta 2.4s ease-in-out 2.2s infinite; }
    .pb-pop-cta::after { content: ""; position: absolute; top: 0; bottom: 0; left: -60%; width: 40%; background: linear-gradient(100deg, transparent, rgb(255 255 255 / .8), transparent); transform: skewX(-20deg); animation: pbCtaSh 2.8s ease-in-out 2s infinite; }
    .pb-pop-later { animation: pbUp .6s 1.6s ease both; }

    @keyframes pbFlash { 0% { opacity: 0; } 20% { opacity: .85; } 100% { opacity: 0; } }
    @keyframes pbPopIn2 { 0% { opacity: 0; transform: translateY(70px) rotateX(55deg) scale(.55); } 55% { opacity: 1; transform: translateY(-8px) rotateX(-6deg) scale(1.05); } 78% { transform: translateY(2px) rotateX(2deg) scale(.99); } 100% { opacity: 1; transform: none; } }
    @keyframes pbGlow { 0%, 100% { box-shadow: 0 34px 80px -22px rgb(0 0 0 / .75), inset 0 0 0 1px rgb(255 255 255 / .16), 0 0 26px -4px color-mix(in srgb, var(--pb-a) 55%, transparent); } 50% { box-shadow: 0 34px 80px -22px rgb(0 0 0 / .75), inset 0 0 0 1px rgb(255 255 255 / .16), 0 0 64px 2px color-mix(in srgb, var(--pb-b) 70%, transparent); } }
    @keyframes pbAng { to { --pb-ang: 360deg; } }
    @keyframes pbSweep { 0% { transform: translateX(-130%) skewX(-18deg); } 38%, 100% { transform: translateX(340%) skewX(-18deg); } }
    @keyframes pbBeam { 0%, 100% { opacity: 0; } 45% { opacity: .75; } }
    @keyframes pbOrbit { from { transform: rotate(0) translateX(calc(5.5rem + var(--o) * 1.3rem)) scale(1); } 50% { transform: rotate(180deg) translateX(calc(5.5rem + var(--o) * 1.3rem)) scale(1.5); } to { transform: rotate(360deg) translateX(calc(5.5rem + var(--o) * 1.3rem)) scale(1); } }
    @keyframes pbDrop2 { from { opacity: 0; transform: translateY(-24px) scale(.6); } to { opacity: 1; transform: none; } }
    @keyframes pbHeadIn { from { opacity: 0; letter-spacing: .35em; filter: blur(8px); transform: scale(1.3); } to { opacity: 1; letter-spacing: 0; filter: none; transform: none; } }
    @keyframes pbNumIn { 0% { opacity: 0; transform: scale(0) rotate(-28deg); } 60% { opacity: 1; transform: scale(1.18) rotate(5deg); } 100% { opacity: 1; transform: none; } }
    @keyframes pbUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
    @keyframes pbChip { from { opacity: 0; transform: translateY(14px) scale(.4); } to { opacity: 1; transform: none; } }
    @keyframes pbCtaIn { 0% { opacity: 0; transform: scale(.2) translateY(30px); } 70% { opacity: 1; transform: scale(1.14); } 100% { opacity: 1; transform: none; } }
    @keyframes pbCtaSh { 0% { left: -60%; } 40%, 100% { left: 130%; } }

    @media (max-width: 480px) {
        .pb-pop-burst { width: 9.5rem; height: 9.5rem; margin: -4.75rem 0 0 -4.75rem; }
        .pb-orb { width: .5rem; height: .5rem; }
        .pb-pop-price b { font-size: 1.5rem; }
    }

    /* ---------- Banner di HP: versi mini, seluruh desain tampil dan tidak ada teks yang terpotong ---------- */
    @media (max-width: 767px) {
        body:has(.pb-bar:not(.is-inset):not([hidden])) { --pb-h: 4.4rem; }
        .pb-bar, .pb-bar.is-inset { height: 4.4rem; }
        .pb-wave-l { width: 2.4rem; }
        .pb-in { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: .5rem; padding: 0 calc(var(--pb-pad) + .5rem) 0 calc(var(--pb-pad) + 1.3rem); }
        .pb-main { gap: .16rem; min-width: 0; }
        .pb-top { display: block; min-width: 0; }
        .pb-eyebrow { display: block !important; max-width: 100%; overflow: hidden; font-size: .5rem; letter-spacing: .14em; text-overflow: ellipsis; white-space: nowrap; }
        .pb-row { flex-wrap: wrap; align-items: flex-start; gap: .18rem .4rem; }
        .pb-head { flex: 1 1 100%; display: -webkit-box; overflow: hidden; font-size: clamp(.78rem, 3.8vw, .95rem); line-height: 1.06; white-space: normal; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .pb-bar[data-hl="long"] .pb-head { font-size: clamp(.68rem, 3.2vw, .8rem); -webkit-line-clamp: 3; }
        .pb-tag { display: inline-block !important; margin: 0; padding: .13rem .5rem .13rem .72rem; font-size: .52rem; letter-spacing: .06em; transform: rotate(-3deg); box-shadow: 0 2px 0 rgb(0 0 0 / .25); animation: none; }
        .pb-tag::before { left: .26rem; width: .2rem; height: .2rem; margin-top: -.1rem; }
        .pb-off { min-width: 3.7rem; }
        .pb-off strong { font-size: 1.55rem; }
        .pb-off small { font-size: .48rem; letter-spacing: .14em; }
        .pb-off small:last-child:not(:first-child) { font-size: .68rem; }
        .pb-deco.pb-d2, .pb-deco.pb-d4 { display: block; }
        .pb-d2 { left: .7rem; bottom: .5rem; width: .55rem; height: .55rem; }
        .pb-d4 { left: auto; right: 5.4rem; bottom: .4rem; width: .6rem; height: .6rem; }
    }
    @media (max-width: 479px) { .pb-eyebrow, .pb-tag { display: inline-block; } }
    @media (max-width: 479px) { .pb-eyebrow { display: block !important; } }
    @media (max-width: 359px) { .pb-off strong { font-size: 1.3rem; } .pb-off { min-width: 3.2rem; } .pb-tag { font-size: .48rem; } }
    @media (prefers-reduced-motion: reduce) {
        .pb-flash, .pb-pop-beam, .pb-pop-sweep, .pb-orb, .pb-pop-burst, .pb-pop-card::after, .pb-pop-cta::after { display: none; }
        .pb-pop-in { transform: none !important; }
    }
</style>
<script>
    (function () {
        var bar = document.querySelector('[data-promo-bar]'), pop = document.querySelector('[data-pb-pop]');
        if (!bar || !pop) return;
        var root = document.documentElement, card = pop.querySelector('[data-pb-card]');
        var key = 'owlspire_promo_pop_' + (bar.getAttribute('data-promo-key') || '');
        var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        var seen = false; try { seen = sessionStorage.getItem(key) === '1'; } catch (e) {}
        if (seen) { pop.remove(); return; }
        bar.classList.add('is-wait'); // pita menunggu: baru muncul setelah popup ditutup
        var closed = false, tick = 0;

        var STAR = 'polygon(50% 0, 62% 38%, 100% 50%, 62% 62%, 50% 100%, 38% 62%, 0 50%, 38% 38%)';
        function css(n, d) { var v = getComputedStyle(card).getPropertyValue(n).trim(); return v || d; }
        function burst(x, y, n, wide) {
            if (reduce || !n) return;
            var cols = [css('--pb-tag', '#ffd23f'), '#ffffff', css('--pb-a', '#ff9f1c'), css('--pb-b', '#ff3d77')];
            var box = document.createElement('div'); box.className = 'pb-burst'; document.body.appendChild(box);
            for (var i = 0; i < n; i++) {
                var el = document.createElement('i'), s = 6 + Math.random() * 7;
                el.style.cssText = 'left:' + x + 'px;top:' + y + 'px;width:' + s + 'px;height:' + (Math.random() > .5 ? s : s * 1.8) + 'px;background:' + cols[i % 4] + ';border-radius:' + (Math.random() > .6 ? '50%' : '2px');
                if (i % 5 === 0) { el.style.width = el.style.height = (s * 2.1) + 'px'; el.style.borderRadius = '0'; el.style.clipPath = STAR; el.style.background = cols[(i + 1) % 4]; } // sebagian serpihan berbentuk bintang
                box.appendChild(el);
                var a = -Math.PI / 2 + (Math.random() - .5) * (wide ? 3.6 : 2.2), v = 160 + Math.random() * 360, r = (Math.random() - .5) * 900;
                var dx = Math.cos(a) * v, dy = Math.sin(a) * v;
                el.animate([
                    { transform: 'translate(0,0) rotate(0)', opacity: 1 },
                    { transform: 'translate(' + dx + 'px,' + dy + 'px) rotate(' + r / 2 + 'deg)', opacity: 1, offset: .42 },
                    { transform: 'translate(' + dx * 1.2 + 'px,' + (dy + 460) + 'px) rotate(' + r + 'deg)', opacity: 0 }
                ], { duration: 1500 + Math.random() * 1000, easing: 'cubic-bezier(.2,.6,.4,1)', fill: 'forwards' });
            }
            setTimeout(function () { box.remove(); }, 2800);
        }
        function countUp() {
            var el = pop.querySelector('[data-pb-cnt]'); if (!el || reduce) return;
            var full = el.textContent.trim(), m = /^\D*(\d+)\D*$/.exec(full); if (!m) return;
            var target = Number(m[1]), t0 = performance.now();
            (function step(t) {
                var p = Math.min(1, (t - t0) / 1300);
                el.textContent = p < 1 ? full.replace(m[1], String(Math.round(target * (1 - Math.pow(1 - p, 3))))) : full;
                if (p < 1) requestAnimationFrame(step);
            })(t0);
        }
        function clock() {
            var els = pop.querySelectorAll('[data-pb-cd]'); if (!els.length) return;
            var pad = function (n) { return String(n).padStart(2, '0'); };
            var run = function () {
                els.forEach(function (el) {
                    var left = Number(el.getAttribute('data-pb-cd')) - Date.now();
                    if (left <= 0) { el.textContent = 'berakhir'; return; }
                    var s = Math.floor(left / 1000), d = Math.floor(s / 86400);
                    var hms = pad(Math.floor(s % 86400 / 3600)) + ':' + pad(Math.floor(s % 3600 / 60)) + ':' + pad(s % 60);
                    el.textContent = d > 0 ? d + ' hari ' + hms : hms;
                });
            };
            run(); tick = setInterval(run, 1000);
        }
        // Isi popup ikut miring sedikit mengikuti kursor (hanya perangkat dengan mouse).
        function tiltOn() {
            var inner = pop.querySelector('[data-pb-tilt]');
            if (!inner || reduce || !(window.matchMedia && matchMedia('(hover: hover)').matches)) return;
            pop.addEventListener('pointermove', function (e) {
                var r = card.getBoundingClientRect();
                var x = (e.clientX - (r.left + r.width / 2)) / r.width, y = (e.clientY - (r.top + r.height / 2)) / r.height;
                inner.style.setProperty('--ry', (Math.max(-.6, Math.min(.6, x)) * 12).toFixed(2) + 'deg');
                inner.style.setProperty('--rx', (Math.max(-.6, Math.min(.6, y)) * -12).toFixed(2) + 'deg');
            });
            pop.addEventListener('pointerleave', function () { inner.style.setProperty('--rx', '0deg'); inner.style.setProperty('--ry', '0deg'); });
        }
        function open() {
            pop.hidden = false; root.classList.add('pb-lock');
            requestAnimationFrame(function () {
                pop.classList.add('is-on');
                var r = card.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height * .45;
                setTimeout(function () { burst(cx, cy, 70, true); }, 380);
                setTimeout(function () { burst(r.left + 24, r.top + r.height * .6, 34, false); burst(r.right - 24, r.top + r.height * .6, 34, false); }, 900);
                // Kembang api susulan dari sudut atas kartu.
                setTimeout(function () { burst(r.left + r.width * .22, r.top + r.height * .18, 26, true); }, 1500);
                setTimeout(function () { burst(r.left + r.width * .78, r.top + r.height * .18, 26, true); }, 1800);
                setTimeout(function () { burst(cx, r.top + r.height * .5, 40, true); }, 2300);
                tiltOn();
                countUp(); clock();
                var x = pop.querySelector('[data-pb-close]'); if (x) x.focus({ preventScroll: true });
            });
        }
        function finish() {
            clearInterval(tick); pop.remove();
            bar.classList.remove('is-wait'); bar.classList.add('is-drop');
            var b = bar.getBoundingClientRect();
            burst(b.left + b.width / 2, b.top + b.height / 2, 46, true);
            setTimeout(function () { bar.classList.remove('is-drop'); }, 1000);
        }
        function close() {
            if (closed) return; closed = true;
            try { sessionStorage.setItem(key, '1'); } catch (e) {}
            root.classList.remove('pb-lock');
            document.removeEventListener('keydown', onKey);
            if (reduce || !card.animate) { finish(); return; }
            // Kartu mengecil dan "terbang" ke posisi pita di bawah navbar.
            var c = card.getBoundingClientRect(), b = bar.getBoundingClientRect();
            var dx = (b.left + b.width / 2) - (c.left + c.width / 2), dy = (b.top + b.height / 2) - (c.top + c.height / 2);
            pop.classList.add('is-closing');
            var a = card.animate([
                { transform: 'none', opacity: 1, borderRadius: '1.7rem' },
                { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(' + b.width / c.width + ',' + b.height / c.height + ')', opacity: .2, borderRadius: '0.5rem' }
            ], { duration: 680, easing: 'cubic-bezier(.6,0,.2,1)', fill: 'forwards' });
            a.onfinish = finish;
        }
        function onKey(e) { if (e.key === 'Escape') close(); }

        pop.addEventListener('click', function (e) { if (e.target === pop || e.target.closest('[data-pb-close]')) close(); });
        document.addEventListener('keydown', onKey);

        // Di landing page, popup menunggu sampai intro selesai (html.intro-lock hilang).
        function go() {
            if (window.self !== window.top) return; // tanpa popup di preview iframe
            if (!root.classList.contains('intro-lock')) { open(); return; }
            var mo = new MutationObserver(function () {
                if (!root.classList.contains('intro-lock')) { mo.disconnect(); setTimeout(open, 600); }
            });
            mo.observe(root, { attributes: true, attributeFilter: ['class'] });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
    })();
</script>
