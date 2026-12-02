{{-- Gaya kartu traffic di dashboard admin (inline, seperti gaya dashboard lain, supaya langsung jalan tanpa build ulang) --}}
<style>
    body .ad-dash .tf-sub { font-size: .75rem; font-weight: 700; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-note { margin: 0; font-size: .74rem; line-height: 1.45; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-empty { margin: 1.2rem 0 .4rem; padding: 1.4rem 1rem; border-radius: 1rem; background: var(--color-graphite-50, #f6f8fb); text-align: center; font-size: .82rem; line-height: 1.5; color: var(--color-graphite-500, #667794); }

    /* Pilihan rentang hari */
    body .ad-dash .tf-range { display: inline-flex; gap: .2rem; padding: .2rem; border-radius: .8rem; background: var(--color-graphite-100, #edf0f5); }
    body .ad-dash .tf-range a { padding: .3rem .7rem; border-radius: .6rem; font-size: .74rem; font-weight: 700; color: var(--color-graphite-600, #4a5a73); text-decoration: none; }
    body .ad-dash .tf-range a.is-on { background: #fff; color: var(--color-accent-700, #2f58b0); box-shadow: 0 1px 3px rgb(31 42 61 / .12); }

    /* Ringkasan angka */
    body .ad-dash .tf-sum { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; margin: .9rem 0 1rem; }
    body .ad-dash .tf-sum > div { min-width: 0; padding: .6rem .75rem; border-radius: .85rem; background: var(--color-graphite-50, #f6f8fb); }
    body .ad-dash .tf-sum small { display: block; font-size: .62rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-sum b { display: block; margin-top: .15rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 1rem; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--color-ink, #1b2638); }
    body .ad-dash .tf-sum em { display: block; font-style: normal; font-size: .68rem; color: var(--color-graphite-500, #667794); }
    @media (min-width: 640px) { body .ad-dash .tf-sum { grid-template-columns: repeat(4, minmax(0, 1fr)); } }

    /* Peta panas hari x jam */
    body .ad-dash .tf-scroll { overflow-x: auto; padding-bottom: .3rem; }
    body .ad-dash .tf-hm { display: grid; grid-template-columns: 3.6rem repeat(24, minmax(1.45rem, 1fr)) 3.4rem; gap: 2px; min-width: 43rem; font-variant-numeric: tabular-nums; }
    body .ad-dash .tf-hm > * { min-width: 0; }
    body .ad-dash .tf-h { padding-bottom: .2rem; text-align: center; font-size: .64rem; font-weight: 800; color: var(--color-graphite-500, #667794); }
    body .ad-dash .tf-d { display: flex; align-items: center; font-size: .7rem; font-weight: 700; white-space: nowrap; color: var(--color-graphite-600, #4a5a73); }
    body .ad-dash .tf-d.is-today { color: var(--color-accent-700, #2f58b0); }
    body .ad-dash .tf-c { display: grid; place-items: center; height: 1.55rem; border-radius: .3rem; font-style: normal; font-size: .62rem; font-weight: 700; background: var(--color-graphite-100, #edf0f5); color: var(--color-graphite-700, #34435c); }
    body .ad-dash .tf-c.l1 { background: rgb(59 108 212 / .16); }
    body .ad-dash .tf-c.l2 { background: rgb(59 108 212 / .36); }
    body .ad-dash .tf-c.l3 { background: rgb(59 108 212 / .64); color: #fff; }
    body .ad-dash .tf-c.l4 { background: var(--color-accent-700, #2f58b0); color: #fff; }
    body .ad-dash .tf-t { position: relative; display: grid; place-items: center; height: 1.55rem; overflow: hidden; border-radius: .3rem; background: var(--color-graphite-100, #edf0f5); font-size: .7rem; }
    body .ad-dash .tf-t i { position: absolute; inset: 0 auto 0 0; width: var(--w, 0%); background: rgb(59 108 212 / .22); }
    body .ad-dash .tf-t b { position: relative; font-weight: 800; color: var(--color-ink, #1b2638); }
    body .ad-dash .tf-f { display: grid; place-items: center; height: 1.55rem; margin-top: .25rem; border-radius: .3rem; font-size: .62rem; font-weight: 800; color: var(--color-graphite-600, #4a5a73); }
    body .ad-dash .tf-f.is-peak { background: var(--color-ink, #1b2638); color: #fff; }
    body .ad-dash .tf-fl { margin-top: .25rem; display: flex; align-items: center; font-size: .66rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--color-graphite-500, #667794); }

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
    body .ad-dash .tf-card-note { margin-top: .8rem; }
</style>
