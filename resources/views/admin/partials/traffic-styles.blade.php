{{-- Gaya kartu traffic di dashboard admin (inline, seperti gaya dashboard lain, supaya langsung jalan tanpa build ulang) --}}
<style>
    body .ad-dash .tf-sub { font-size: .75rem; font-weight: 700; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-note { margin: 0; font-size: .74rem; line-height: 1.45; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-empty { margin: 1.2rem 0 .4rem; padding: 1.4rem 1rem; border-radius: 1rem; background: var(--color-graphite-50, #f6f8fb); text-align: center; font-size: .82rem; line-height: 1.5; color: var(--color-graphite-500, #667794); }

    /* Pilihan rentang hari */
    body .ad-dash .tf-range { display: inline-flex; gap: .2rem; padding: .2rem; border-radius: .8rem; background: var(--color-graphite-100, #edf0f5); }
    body .ad-dash .tf-range a { padding: .3rem .7rem; border-radius: .6rem; font-size: .74rem; font-weight: 700; color: var(--color-graphite-600, #4a5a73); text-decoration: none; }
    body .ad-dash .tf-range a.is-on { background: #fff; color: var(--color-accent-700, #2f58b0); box-shadow: 0 1px 3px rgb(31 42 61 / .12); }

    /* Kartu traffic: semua isi dibatasi lebar kartu (min-width: 0 di setiap anak grid), tidak ada yang meluber ke samping */
    body .ad-dash .tf { min-width: 0; overflow: hidden; }
    body .ad-dash .tf code { padding: .05rem .3rem; border-radius: .3rem; background: var(--color-graphite-100, #edf0f5); font-size: .95em; word-break: break-all; }
    body .ad-dash .tf-h3 { margin: 0 0 .5rem; font-size: .76rem; font-weight: 800; letter-spacing: .02em; color: var(--color-graphite-700, #34435c); }
    body .ad-dash .tf-h3 small { font-weight: 600; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-cap { margin: 0 0 .35rem; font-size: .76rem; color: var(--color-graphite-500, #667794); }

    /* Ringkasan angka */
    body .ad-dash .tf-sum { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; margin: 0 0 1.1rem; }
    body .ad-dash .tf-sum > div { min-width: 0; padding: .6rem .75rem; border-radius: .85rem; background: var(--color-graphite-50, #f6f8fb); }
    body .ad-dash .tf-sum small { display: block; font-size: .62rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-sum b { display: block; margin-top: .15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 1.05rem; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--color-ink, #1b2638); }
    body .ad-dash .tf-sum em { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-style: normal; font-size: .68rem; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-sum em.is-up { color: #15803d; font-weight: 700; }
    body .ad-dash .tf-sum em.is-down { color: #b91c1c; font-weight: 700; }
    @media (min-width: 720px) { body .ad-dash .tf-sum { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

    /* Dua kolom di layar lebar: grafik di kiri, daftar bertab di kanan; satu kolom di HP */
    body .ad-dash .tf-body { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.4rem; }
    body .ad-dash .tf-body > * { min-width: 0; }
    @media (min-width: 900px) { body .ad-dash .tf-body { grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 1.8rem; } }

    /* Grafik jam ramai: grafik area halus (garis + isian gradasi) supaya beda dari grafik batang Aktivitas */
    body .ad-dash .tf-ch { display: grid; grid-template-columns: 1.6rem minmax(0, 1fr); grid-template-rows: 12rem auto; column-gap: .5rem; margin-top: 1.1rem; }
    body .ad-dash .tf-ch-y { position: relative; }
    body .ad-dash .tf-ch-y span { position: absolute; right: 0; transform: translateY(50%); font-size: .66rem; line-height: 1; font-variant-numeric: tabular-nums; color: var(--color-graphite-400, #94a3bb); }
    body .ad-dash .tf-ch-a { position: relative; min-width: 0; }
    body .ad-dash .tf-ch-grid { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: space-between; pointer-events: none; }
    body .ad-dash .tf-ch-grid i { display: block; height: 0; border-top: 1px dashed var(--color-graphite-200, #e2e6ec); }
    body .ad-dash .tf-ch-grid i:last-child { border-top: 1px solid var(--color-graphite-300, #c5cfde); }
    body .ad-dash .tf-ch-svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; pointer-events: none; }
    body .ad-dash .tf-ch-line { stroke: var(--color-accent-600, #3b6cd4); stroke-width: 2.5px; stroke-linecap: round; stroke-linejoin: round; }
    body .ad-dash .tf-ch-cols { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(24, minmax(0, 1fr)); }
    body .ad-dash .tf-pt { position: relative; min-width: 0; outline: none; }
    body .ad-dash .tf-pt::before { content: ""; position: absolute; top: 0; bottom: 0; left: 50%; border-left: 1px dashed transparent; transition: border-color .15s; }
    body .ad-dash .tf-pt .dot { position: absolute; left: 50%; bottom: var(--y, 0%); width: .6rem; height: .6rem; margin: 0 0 -.3rem -.3rem; border-radius: 50%; border: 2px solid #fff; background: var(--color-accent-600, #3b6cd4); box-shadow: 0 1px 3px rgb(31 42 61 / .3); opacity: 0; transform: scale(.6); transition: opacity .15s, transform .15s; }
    body .ad-dash .tf-pt.has-v .dot { opacity: 1; transform: scale(.75); }
    body .ad-dash .tf-pt:hover::before, body .ad-dash .tf-pt:focus-visible::before { border-color: var(--color-graphite-300, #c5cfde); }
    body .ad-dash .tf-pt:hover .dot, body .ad-dash .tf-pt:focus-visible .dot { opacity: 1; transform: scale(1.1); }
    body .ad-dash .tf-pt.is-peak .dot { opacity: 1; transform: scale(1.2); background: var(--color-ink, #1b2638); }
    body .ad-dash .tf-pt em { position: absolute; left: 50%; bottom: calc(var(--y, 0%) + .65rem); transform: translateX(-50%); padding: .18rem .45rem; border-radius: 999px; background: var(--color-ink, #1b2638); color: #fff; font-style: normal; font-size: .68rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; pointer-events: none; }
    body .ad-dash .tf-pt::after { content: attr(data-tip); position: absolute; z-index: 5; bottom: calc(var(--y, 0%) + 1rem); left: 50%; transform: translate(-50%, 4px); width: max-content; max-width: 12rem; padding: .35rem .6rem; border-radius: .5rem; background: var(--color-ink, #1b2638); color: #fff; font-size: .72rem; font-weight: 600; line-height: 1.3; opacity: 0; pointer-events: none; transition: opacity .15s, transform .15s; }
    body .ad-dash .tf-pt:hover::after, body .ad-dash .tf-pt:focus-visible::after { opacity: 1; transform: translate(-50%, 0); }
    body .ad-dash .tf-pt:nth-child(-n+3)::after { left: 0; transform: translate(0, 4px); }
    body .ad-dash .tf-pt:nth-child(-n+3):hover::after, body .ad-dash .tf-pt:nth-child(-n+3):focus-visible::after { transform: translate(0, 0); }
    body .ad-dash .tf-pt:nth-last-child(-n+3)::after { left: auto; right: 0; transform: translate(0, 4px); }
    body .ad-dash .tf-pt:nth-last-child(-n+3):hover::after, body .ad-dash .tf-pt:nth-last-child(-n+3):focus-visible::after { transform: translate(0, 0); }
    body .ad-dash .tf-ch-x { grid-column: 2; display: grid; grid-template-columns: repeat(24, minmax(0, 1fr)); margin-top: .4rem; }
    body .ad-dash .tf-ch-x small { display: block; min-width: 0; text-align: center; overflow: visible; white-space: nowrap; font-size: .64rem; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-ch-note { margin-top: .6rem; }
    body .ad-dash .tf-code { display: inline-block; margin-top: .3rem; padding: .3rem .55rem; border-radius: .5rem; background: var(--color-graphite-100, #edf0f5); font-size: .78rem; font-weight: 700; overflow-wrap: anywhere; color: var(--color-graphite-800, #1f2a3d); }
    @media (min-width: 900px) { body .ad-dash .tf-ch { grid-template-rows: 15rem auto; } }
    @media (max-width: 639px) { body .ad-dash .tf-ch { grid-template-rows: 10.5rem auto; column-gap: .35rem; grid-template-columns: 1.3rem minmax(0, 1fr); } }

    /* Kartu Gratis / Tiket / Premium */
    body .ad-dash .pl { min-width: 0; overflow: hidden; }
    body .ad-dash .pl-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .55rem; }
    body .ad-dash .pl-tile { min-width: 0; padding: .7rem .75rem; border-radius: .9rem; background: var(--color-graphite-50, #f6f8fb); }
    body .ad-dash .pl-lb { display: flex; align-items: center; gap: .4rem; font-size: .7rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--color-graphite-500, #667794); }
    body .ad-dash .pl-lb .dot { flex: none; width: .6rem; height: .6rem; border-radius: 50%; }
    body .ad-dash .pl-tile b { display: block; margin-top: .3rem; font-size: 1.7rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; color: var(--color-ink, #1b2638); }
    body .ad-dash .pl-tile small { display: block; margin-top: .1rem; font-size: .68rem; font-weight: 600; color: var(--color-graphite-500, #667794); }
    body .ad-dash .pl-bar { display: flex; gap: 3px; height: .8rem; margin: .9rem 0 .7rem; overflow: hidden; border-radius: 999px; }
    body .ad-dash .pl-bar i { display: block; flex-basis: 0; min-width: .5rem; }
    body .ad-dash .pl-hint { margin: 0; font-size: .72rem; line-height: 1.5; color: var(--color-graphite-500, #667794); }
    body .ad-dash .pl-hint b { color: var(--color-graphite-700, #34435c); }
    body .ad-dash .pl .is-free { background: var(--color-graphite-300, #c5cfde); }
    body .ad-dash .pl .is-ticket { background: #e0a21b; }
    body .ad-dash .pl .is-premium { background: var(--color-accent-600, #3b6cd4); }
    body .ad-dash .pl-tix { margin-top: 1rem; padding-top: .8rem; border-top: 1px solid var(--color-graphite-100, #edf0f5); }
    body .ad-dash .pl-tix-h { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .1rem .6rem; margin-bottom: .35rem; font-size: .78rem; }
    body .ad-dash .pl-tix-h b { font-weight: 800; color: var(--color-graphite-800, #1f2a3d); }
    body .ad-dash .pl-tix-h span { font-weight: 600; color: var(--color-graphite-500, #667794); }
    body .ad-dash .pl-tix-r { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; gap: .6rem; padding: .3rem 0; font-size: .78rem; font-variant-numeric: tabular-nums; color: var(--color-graphite-600, #4a5a73); }
    body .ad-dash .pl-tix-r .nm { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 700; color: var(--color-graphite-800, #1f2a3d); }

    /* Tab Kota / Asal / Menu / Perangkat (tanpa JS) */
    body .ad-dash .tf-right { position: relative; }
    body .ad-dash .tf-r { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    body .ad-dash .tf-tabs { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .2rem; padding: .2rem; border-radius: .8rem; background: var(--color-graphite-100, #edf0f5); }
    body .ad-dash .tf-tabs label { display: block; padding: .4rem .2rem; overflow: hidden; text-align: center; text-overflow: ellipsis; white-space: nowrap; border-radius: .6rem; cursor: pointer; font-size: .76rem; font-weight: 700; color: var(--color-graphite-600, #4a5a73); }
    body .ad-dash .tf-panels { margin-top: .8rem; }
    body .ad-dash .tf-p { display: none; min-width: 0; }
    body .ad-dash #tf-t-kota:checked ~ .tf-tabs label[for="tf-t-kota"],
    body .ad-dash #tf-t-asal:checked ~ .tf-tabs label[for="tf-t-asal"],
    body .ad-dash #tf-t-menu:checked ~ .tf-tabs label[for="tf-t-menu"],
    body .ad-dash #tf-t-perangkat:checked ~ .tf-tabs label[for="tf-t-perangkat"] { background: #fff; color: var(--color-accent-700, #2f58b0); box-shadow: 0 1px 3px rgb(31 42 61 / .12); }
    body .ad-dash #tf-t-kota:checked ~ .tf-panels .tf-p-kota,
    body .ad-dash #tf-t-asal:checked ~ .tf-panels .tf-p-asal,
    body .ad-dash #tf-t-menu:checked ~ .tf-panels .tf-p-menu,
    body .ad-dash #tf-t-perangkat:checked ~ .tf-panels .tf-p-perangkat { display: block; }
    body .ad-dash .tf-r:focus-visible ~ .tf-tabs label { outline: 0; }
    body .ad-dash .tf-p .tf-rank li { padding: .42rem 0; }
    body .ad-dash .tf-p .tf-note { margin-top: .6rem; }

    /* Daftar peringkat (profesi, kota/kab) */
    body .ad-dash .tf-rank { display: grid; gap: .15rem; margin: 0; padding: 0; list-style: none; }
    body .ad-dash .tf-rank li { display: grid; grid-template-columns: 1.4rem minmax(0, 1fr) auto; align-items: center; gap: .1rem .6rem; padding: .55rem 0; border-bottom: 1px solid var(--color-graphite-100, #edf0f5); }
    body .ad-dash .tf-rank li:last-child { border-bottom: 0; }
    body .ad-dash .tf-rank .no { display: grid; place-items: center; width: 1.4rem; height: 1.4rem; border-radius: .45rem; background: var(--color-graphite-100, #edf0f5); font-size: .68rem; font-weight: 800; color: var(--color-graphite-600, #4a5a73); }
    body .ad-dash .tf-rank li:first-child .no { background: var(--color-accent-600, #3b6cd4); color: #fff; }
    body .ad-dash .tf-rank .nm { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .85rem; font-weight: 700; color: var(--color-graphite-800, #1f2a3d); text-decoration: none; }
    body .ad-dash .tf-rank a.nm:hover { color: var(--color-accent-700, #2f58b0); }
    body .ad-dash .tf-rank .n { font-size: .85rem; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--color-ink, #1b2638); text-align: right; }
    body .ad-dash .tf-rank .n small { display: block; font-size: .64rem; font-weight: 600; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-rank .bar { grid-column: 2 / 4; height: .35rem; overflow: hidden; border-radius: 999px; background: var(--color-graphite-100, #edf0f5); }
    body .ad-dash .tf-rank .bar i { display: block; height: 100%; width: var(--w, 0%); border-radius: inherit; background: linear-gradient(90deg, var(--color-accent-500, #5b86e0), var(--color-accent-600, #3b6cd4)); }
</style>
