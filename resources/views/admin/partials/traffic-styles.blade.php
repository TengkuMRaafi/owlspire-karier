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

    /* Grafik batang kunjungan per hari */
    body .ad-dash .tf-bars { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); align-items: end; gap: .2rem; height: 8.5rem; border-bottom: 1px solid var(--color-graphite-300, #c5cfde); }
    body .ad-dash .tf-bar { position: relative; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; min-width: 0; height: 100%; }
    body .ad-dash .tf-bar i { display: block; width: 100%; max-width: 1.6rem; border-radius: .35rem .35rem .1rem .1rem; background: linear-gradient(180deg, var(--color-accent-500, #5b86e0), var(--color-accent-600, #3b6cd4)); }
    body .ad-dash .tf-bar.is-today i { background: linear-gradient(180deg, var(--color-accent-600, #3b6cd4), var(--color-accent-800, #254690)); }
    body .ad-dash .tf-bar.is-zero i { opacity: .25; }
    body .ad-dash .tf-bar em { margin-bottom: .15rem; font-style: normal; font-size: .64rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; color: var(--color-graphite-700, #34435c); }
    body .ad-dash .tf-xs { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); gap: .2rem; margin: .3rem 0 1.2rem; }
    body .ad-dash .tf-xs small { display: grid; justify-items: center; min-width: 0; min-height: 1.9rem; padding: .15rem 0; border-radius: .5rem; line-height: 1.1; font-variant-numeric: tabular-nums; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-xs small b { font-size: .64rem; font-weight: 700; }
    body .ad-dash .tf-xs small span { font-size: .74rem; font-weight: 800; color: var(--color-graphite-700, #34435c); white-space: nowrap; }
    body .ad-dash .tf-xs small.is-today { background: var(--color-accent-600, #3b6cd4); color: rgb(255 255 255 / .85); }
    body .ad-dash .tf-xs small.is-today span { color: #fff; }

    /* Jam ramai: 24 batang kecil, jam tersibuk digelapkan */
    body .ad-dash .tf-hrs { display: grid; grid-template-columns: repeat(24, minmax(0, 1fr)); align-items: end; gap: 2px; height: 3.6rem; border-bottom: 1px solid var(--color-graphite-300, #c5cfde); }
    body .ad-dash .tf-hr { display: flex; align-items: flex-end; height: 100%; min-width: 0; }
    body .ad-dash .tf-hr i { display: block; width: 100%; border-radius: .2rem .2rem 0 0; background: rgb(59 108 212 / .38); }
    body .ad-dash .tf-hr.is-peak i { background: var(--color-ink, #1b2638); }
    body .ad-dash .tf-hx { display: flex; justify-content: space-between; margin-top: .25rem; font-size: .62rem; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--color-graphite-500, #667794); }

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
