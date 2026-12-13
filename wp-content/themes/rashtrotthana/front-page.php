<?php get_header(); ?>

<style>
    .rs-homepage { font-size: 16px; }
    .rs-homepage .rs-reveal { opacity: 0; transform: translateY(22px); transition: opacity 700ms ease var(--reveal-delay, 0ms), transform 700ms cubic-bezier(.2,.7,.2,1) var(--reveal-delay, 0ms); }
    .rs-homepage .rs-reveal.is-visible { opacity: 1; transform: translateY(0); }
    .rs-navbar { background: rgba(245, 246, 244, .78); border-bottom-color: rgba(64, 78, 59, .1); box-shadow: 0 8px 28px rgba(64, 78, 59, .06); backdrop-filter: blur(14px); }
    .rs-homepage .rs-activity-card, .rs-homepage .rs-event-card, .rs-homepage .rs-team-card, .rs-homepage .rs-center-card { transition: transform 220ms ease, box-shadow 220ms ease, border-color 220ms ease; }
    .rs-homepage .rs-activity-card:hover, .rs-homepage .rs-event-card:hover, .rs-homepage .rs-center-card:hover { transform: translateY(-6px); box-shadow: 0 18px 34px rgba(64, 78, 59, .14); }
    .rs-homepage .rs-btn, .rs-homepage .rs-center-button, .rs-homepage .rs-register-button { transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease, color 180ms ease; }
    .rs-cursor-glow { display: none !important; }

    .rs-homepage .rs-hero-title { font-size: clamp(2.05rem, 3.2vw, 2.9rem); line-height: 1.18; letter-spacing: -.02em; }
    .rs-homepage .rs-hero-description { max-width: 34rem; font-size: clamp(1rem, 1.25vw, 1.12rem); line-height: 1.7; }
    .rs-homepage .rs-heading { max-width: 48rem; margin-inline: auto; text-align: center; }
    .rs-homepage .rs-heading:after { text-align: center; }
    .rs-homepage .rs-values .rs-heading, .rs-homepage .rs-values .rs-heading h2, .rs-homepage .rs-values .rs-heading:after { text-align: center; }
    .rs-homepage .rs-values .rs-heading { max-width: 760px; margin-bottom: 2.4rem; }
    .rs-homepage .rs-heading h2, .rs-homepage .rs-section-row h2 { font-size: clamp(1.9rem, 3.2vw, 2.85rem); line-height: 1.15; }
    .rs-homepage .rs-section-row { align-items: end; }
    .rs-homepage .rs-value-card { position: relative; min-height: 0; padding: 2rem 1.6rem; text-align: left; border: 1px solid rgba(255, 255, 255, .72) !important; border-radius: 1.15rem; background: linear-gradient(145deg, rgba(255, 255, 255, .68), rgba(245, 246, 244, .42)); box-shadow: 0 14px 34px rgba(64, 78, 59, .08), inset 0 1px 0 rgba(255, 255, 255, .8); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); overflow: hidden; transition: transform 220ms ease, box-shadow 220ms ease, border-color 220ms ease; }
    .rs-homepage .rs-value-card::before { content: ""; display: block; width: 42px; height: 3px; margin-bottom: 1.35rem; background: linear-gradient(90deg, var(--color-maroon), var(--color-saffron)); }
    .rs-homepage .rs-value-card:hover { transform: translateY(-7px); border-color: rgba(123, 150, 105, .48) !important; box-shadow: 0 22px 42px rgba(64, 78, 59, .14), inset 0 1px 0 rgba(255, 255, 255, .9); }
    .rs-homepage .rs-value-card h3, .rs-homepage .rs-activity-card h3, .rs-homepage .rs-event-card h3 { font-size: 1.2rem; line-height: 1.25; }
    .rs-homepage .rs-value-card p, .rs-homepage .rs-activity-card p, .rs-homepage .rs-event-card p { font-size: .92rem; line-height: 1.65; }
    .rs-homepage .rs-team-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.4rem; }
    .rs-homepage .rs-team-card { flex: none; min-width: 0; overflow: hidden; padding: .8rem .8rem 1.25rem; border: var(--glass-border-card) !important; border-radius: var(--radius-card); background: var(--glass-bg-card) !important; backdrop-filter: var(--glass-blur-card) !important; -webkit-backdrop-filter: var(--glass-blur-card) !important; box-shadow: var(--glass-shadow-card); transition: transform 220ms ease, box-shadow 220ms ease, border-color 220ms ease; }
    .rs-homepage .rs-team-card:hover { transform: translateY(-4px); border-color: rgba(123, 150, 105, .45); box-shadow: 0 16px 30px rgba(64, 78, 59, .13); }
    .rs-homepage .rs-team-card img { width: 100%; aspect-ratio: 1 / 1; object-fit: cover; object-position: center; border-radius: .45rem; background: var(--color-sand); }
    .rs-homepage .rs-team-card h3 { margin: .85rem .35rem .2rem; color: var(--color-maroon); font-size: 1.08rem; line-height: 1.25; }
    .rs-homepage .rs-team-card > p { min-height: 0; margin-left: .35rem; margin-right: .35rem; }
    .rs-homepage .rs-team-card .rs-team-role { margin-top: 0; margin-bottom: .65rem; color: var(--color-saffron); font-size: .82rem; font-weight: 600; line-height: 1.35; }
    .rs-homepage .rs-team-card > p:last-child { margin-top: 0; margin-bottom: 0; color: var(--color-text-muted); font-size: .8rem; line-height: 1.5; }
    .rs-homepage .rs-stat-grid strong { font-size: clamp(2rem, 3.2vw, 3rem); }
    .rs-homepage .rs-stat-value { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rs-homepage .rs-stat-grid span { font-size: .78rem; }
    .rs-homepage .rs-center-heading { align-items: end; }
    .rs-homepage .rs-center-heading h2 { font-size: clamp(1.9rem, 3vw, 2.7rem); }
    .rs-homepage .rs-center-card h3 { font-size: 1.1rem; }
    .rs-homepage .rs-center-location, .rs-homepage .rs-center-meta, .rs-homepage .rs-testimonial-grid p { font-size: .9rem; line-height: 1.55; }
    @media (max-width: 600px) {
        .rs-homepage .rs-hero-title { font-size: 1.85rem; }
        .rs-homepage .rs-heading, .rs-homepage .rs-heading:after { text-align: left; }
        .rs-homepage .rs-team-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem 1rem; }
        .rs-homepage .rs-section-row, .rs-homepage .rs-center-heading { align-items: flex-start; flex-direction: column; }
        .rs-homepage .rs-outline-link { margin-top: .35rem; }
        .rs-homepage .rs-value-card { padding: 1.5rem 1.25rem; }
        .rs-homepage .rs-values .rs-heading { margin-bottom: 1.6rem; }
    }
    @media (max-width: 600px) {
        .rs-homepage .rs-team-grid { grid-template-columns: 1fr; }
        .rs-homepage .rs-team-card img { aspect-ratio: 1 / 1; }
    }
    @media (pointer: coarse), (prefers-reduced-motion: reduce) {
        .rs-cursor-glow { display: none; }
        .rs-homepage .rs-reveal { opacity: 1; transform: none; transition: none; }
    }
</style>

<style>
    /* ============================================================
       CENTERS SECTION (Matches Image 2 Layout, Theme Colors)
       ============================================================ */
    .rs-homepage .rs-centers {
        padding-block: 4.75rem;
        background: transparent !important;
    }

    .rs-homepage .rs-center-finder {
        display: block;
        width: 100%;
    }

    /* Top Header: Left Title block, Right Search & Action */
    .rs-centers-top-bar {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1.75rem;
        margin-bottom: 2.25rem;
        flex-wrap: wrap;
    }

    .rs-centers-title-col {
        max-width: 560px;
    }

    .rs-centers-title-col .rs-kicker {
        display: inline-block;
        font-size: .84rem;
        font-weight: 700;
        letter-spacing: .08em;
        color: var(--color-saffron);
        text-transform: uppercase;
        margin-bottom: .35rem;
    }

    .rs-centers-heading {
        margin: 0 0 .35rem;
        color: #404E3B;
        font-size: clamp(2rem, 3.2vw, 2.75rem);
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -.02em;
    }

    .rs-centers-subheading {
        margin: 0;
        color: #67574c;
        font-size: .95rem;
        line-height: 1.55;
    }

    .rs-centers-action-col {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    /* Search Pill */
    .rs-center-search-box {
        position: relative;
        display: flex;
        align-items: center;
        width: 380px;
        max-width: 100%;
    }

    .rs-center-search-box svg {
        position: absolute;
        left: 1.1rem;
        width: 1.05rem;
        height: 1.05rem;
        fill: none;
        stroke: #404E3B;
        stroke-width: 2.2;
        stroke-linecap: round;
        stroke-linejoin: round;
        pointer-events: none;
    }

    .rs-center-search-box input {
        width: 100%;
        height: 2.9rem;
        padding: .5rem 1rem .5rem 2.65rem;
        border: 1px solid rgba(255, 255, 255, 0.9);
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        color: #404E3B;
        font-family: 'Poppins', sans-serif;
        font-size: .84rem;
        outline: none;
        box-shadow: 0 4px 14px rgba(64, 78, 59, .04), inset 0 1px 2px rgba(64, 78, 59, 0.05);
        transition: border-color 180ms ease, box-shadow 180ms ease;
    }

    .rs-center-search-box input:focus {
        border-color: #7B9669;
        box-shadow: 0 0 0 3px rgba(123, 150, 105, .25), 0 6px 18px rgba(64, 78, 59, .08);
    }

    .rs-center-search-box input::placeholder {
        color: #6C8480;
    }

    /* Locate Centers Button */
    .rs-center-locate-btn {
        display: inline-flex;
        align-items: center;
        gap: .55rem;
        height: 2.9rem;
        padding: 0 1.45rem;
        border-radius: 999px;
        background: linear-gradient(135deg, #7B9669 0%, #404E3B 100%);
        color: #fff !important;
        font-family: 'Poppins', sans-serif;
        font-size: .86rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        border: 1px solid rgba(255, 255, 255, 0.4);
        box-shadow: 0 8px 20px rgba(64, 78, 59, .24);
        transition: transform 180ms ease, box-shadow 180ms ease, background 180ms ease;
    }

    .rs-center-locate-btn svg {
        width: 1.05rem;
        height: 1.05rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 2.2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .rs-center-locate-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(64, 78, 59, .34);
        background: linear-gradient(135deg, #8ca879 0%, #4a5c43 100%);
        color: #fff !important;
    }

    /* Nearest Center Button */
    .rs-btn-nearest-center {
        display: inline-flex;
        align-items: center;
        gap: .55rem;
        height: 2.9rem;
        padding: 0 1.45rem;
        border-radius: 999px;
        background: linear-gradient(135deg, #7B9669 0%, #404E3B 100%);
        color: #fff !important;
        font-family: 'Poppins', sans-serif;
        font-size: .86rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        border: 1px solid rgba(255, 255, 255, 0.4);
        cursor: pointer;
        box-shadow: 0 8px 20px rgba(64, 78, 59, .24);
        transition: transform 180ms ease, box-shadow 180ms ease, background 180ms ease;
    }

    .rs-btn-nearest-center svg {
        width: 1.05rem;
        height: 1.05rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 2.2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .rs-btn-nearest-center:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(64, 78, 59, .34);
        background: linear-gradient(135deg, #8ca879 0%, #4a5c43 100%);
        color: #fff !important;
    }

    /* 4-Card Horizontal Grid */
    .rs-homepage .rs-center-cards {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1.4rem;
        align-items: stretch;
    }

    .rs-homepage .rs-center-card {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border-radius: var(--radius-card);
        border: var(--glass-border-card) !important;
        background: var(--glass-bg-card) !important;
        backdrop-filter: var(--glass-blur-card) !important;
        -webkit-backdrop-filter: var(--glass-blur-card) !important;
        box-shadow: var(--glass-shadow-card);
        transition: transform 220ms ease, box-shadow 220ms ease, border-color 220ms ease;
    }

    .rs-homepage .rs-center-card[hidden] {
        display: none !important;
    }

    .rs-homepage .rs-center-card:hover {
        transform: translateY(-6px);
        border-color: rgba(123, 150, 105, .48) !important;
        background: var(--glass-bg-card-hover) !important;
        box-shadow: var(--glass-shadow-card-hover);
    }

    .rs-center-card-img-wrap {
        width: 100% !important;
        height: 195px !important;
        min-height: 195px !important;
        max-height: 195px !important;
        overflow: hidden !important;
        position: relative !important;
        flex-shrink: 0 !important;
        background: var(--color-sand) !important;
    }

    .rs-center-card-img-wrap img {
        width: 100% !important;
        height: 100% !important;
        min-height: 195px !important;
        max-height: 195px !important;
        object-fit: cover !important;
        object-position: center !important;
        display: block !important;
        transition: transform 420ms ease;
    }

    .rs-center-card:hover .rs-center-card-img-wrap img {
        transform: scale(1.06);
    }

    .rs-homepage .rs-center-card-body {
        display: flex;
        flex: 1;
        flex-direction: column;
        justify-content: space-between;
        padding: 1.25rem 1.15rem 1.35rem;
    }

    .rs-homepage .rs-center-card h3 {
        margin: 0 0 1rem;
        color: #404E3B;
        font-size: 1.1rem;
        font-weight: 700;
        line-height: 1.3;
        min-height: 2.6rem;
        display: flex;
        align-items: center;
    }

    .rs-homepage .rs-center-card .rs-center-button {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        width: 100%;
        min-height: 2.65rem;
        margin-top: auto;
        padding: .6rem 1.1rem;
        border-radius: 999px;
        background: #404E3B;
        color: #fff !important;
        font-family: 'Poppins', sans-serif;
        font-size: .82rem;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        box-shadow: 0 6px 16px rgba(64, 78, 59, .22);
        transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease;
    }

    .rs-homepage .rs-center-card .rs-center-button:hover {
        transform: translateY(-2px);
        background: #2e382b;
        box-shadow: 0 10px 22px rgba(64, 78, 59, .32);
        color: #fff !important;
    }

    .rs-center-search-status {
        min-height: 1.2rem;
        margin: 0 0 .85rem;
        color: #795c4b;
        font-size: .82rem;
    }

    .rs-center-no-results {
        grid-column: 1 / -1;
        text-align: center;
        padding: 3rem 1.5rem;
        color: #795c4b;
        font-size: 1.05rem;
        font-weight: 600;
    }

    @media (max-width: 1080px) {
        .rs-homepage .rs-center-cards {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
        }
    }

    @media (max-width: 768px) {
        .rs-centers-top-bar {
            flex-direction: column;
            align-items: flex-start;
            gap: 1.25rem;
        }
        .rs-centers-action-col {
            width: 100%;
        }
        .rs-center-search-box {
            width: 100%;
        }
        .rs-center-locate-btn {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 580px) {
        .rs-homepage .rs-center-cards {
            grid-template-columns: 1fr;
        }
    }
</style>

<style>
    .rs-homepage .rs-activity-grid,
    .rs-homepage .rs-event-grid,
    .rs-homepage .rs-gallery-grid {
        display: flex;
        gap: 1.5rem;
        overflow-x: auto;
        overscroll-behavior-x: contain;
        padding: .5rem .25rem 1.75rem;
        scroll-behavior: smooth;
        scroll-snap-type: x mandatory;
        scrollbar-width: none;
        align-items: stretch;
    }
    .rs-homepage .rs-activity-grid::-webkit-scrollbar,
    .rs-homepage .rs-event-grid::-webkit-scrollbar,
    .rs-homepage .rs-gallery-grid::-webkit-scrollbar { display: none; }
    
    .rs-homepage .rs-event-grid > *,
    .rs-homepage .rs-gallery-grid > * {
        flex: 0 0 min(22rem, 82vw);
        scroll-snap-align: start;
    }
    
    /* Enlarged & Consistent Activity Cards */
    .rs-homepage .rs-activity-grid > .rs-activity-card {
        flex: 0 0 min(25rem, 86vw) !important;
        min-height: 420px !important;
        scroll-snap-align: start;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.62) 0%, rgba(230, 230, 230, 0.35) 50%, rgba(255, 255, 255, 0.48) 100%) !important;
        border: 1px solid rgba(64, 78, 59, 0.16) !important;
        border-radius: 1.35rem !important;
        box-shadow: 0 12px 30px rgba(64, 78, 59, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.95) !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
        transition: transform 260ms ease, box-shadow 260ms ease, border-color 260ms ease !important;
    }
    .rs-homepage .rs-activity-grid > .rs-activity-card:hover {
        transform: translateY(-8px) !important;
        box-shadow: 0 22px 44px rgba(64, 78, 59, 0.16) !important;
        border-color: rgba(123, 150, 105, 0.5) !important;
    }
    .rs-homepage .rs-activity-card a {
        display: flex !important;
        flex-direction: column !important;
        height: 100% !important;
        text-decoration: none !important;
        color: inherit !important;
    }
    .rs-homepage .rs-activity-card-media {
        position: relative !important;
        width: 100% !important;
        height: 220px !important;
        overflow: hidden !important;
        background: #f7ede2 !important;
        flex-shrink: 0 !important;
    }
    .rs-homepage .rs-activity-card-media img,
    .rs-homepage .rs-activity-card img {
        width: 100% !important;
        height: 100% !important;
        max-height: 220px !important;
        object-fit: cover !important;
        object-position: center !important;
        display: block !important;
        transition: transform 500ms ease !important;
    }
    .rs-homepage .rs-activity-card:hover .rs-activity-card-media img {
        transform: scale(1.05) !important;
    }
    .rs-homepage .rs-activity-card-body {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        text-align: center !important;
        padding: 1.5rem 1.4rem 1.65rem !important;
        flex: 1 1 auto !important;
        background: transparent !important;
    }
    .rs-homepage .rs-activity-card-body h3,
    .rs-homepage .rs-activity-card h3 {
        font-size: clamp(1.15rem, 1.25vw, 1.28rem) !important;
        font-weight: 700 !important;
        color: #404E3B !important;
        margin: 0 0 0.75rem !important;
        height: 2.6rem !important;
        min-height: 2.6rem !important;
        max-height: 2.6rem !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
        line-height: 1.25 !important;
        width: 100% !important;
        white-space: nowrap !important;
    }
    .rs-homepage .rs-activity-card-body p,
    .rs-homepage .rs-activity-card p {
        font-size: 0.94rem !important;
        line-height: 1.6 !important;
        color: #6c544a !important;
        margin: 0 !important;
        height: 4.8em !important;
        min-height: 4.8em !important;
        display: -webkit-box !important;
        -webkit-line-clamp: 3 !important;
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        text-align: center !important;
        width: 100% !important;
    }

    .rs-homepage .rs-gallery-grid > img,
    .rs-homepage .rs-gallery-grid .rs-gallery-item img { height: 13.75rem; width: 100%; object-fit: cover; border-radius: 12px; display: block; }
    .rs-homepage .rs-gallery-grid .rs-gallery-item { display: block; border-radius: 12px; overflow: hidden; transition: transform 0.25s ease, box-shadow 0.25s ease; }
    .rs-homepage .rs-gallery-grid .rs-gallery-item:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0,0,0,0.12); }

    /* ============================================================
       Event Item Card (Identical Design between Events page & Homepage)
       ============================================================ */
    .rs-homepage .rs-event-grid > .rs-event-item-card {
        flex: 0 0 min(24rem, 84vw) !important;
        min-width: 310px !important;
        max-width: 390px !important;
        scroll-snap-align: start;
        display: flex;
        flex-direction: column;
    }

    .rs-homepage .rs-event-item-card {
        position: relative;
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 485px;
        box-sizing: border-box;
        border: 1px solid rgba(64, 78, 59, .13) !important;
        border-radius: 1.25rem;
        background: rgba(245, 246, 244, .75);
        box-shadow: 0 14px 34px rgba(64, 78, 59, .08), inset 0 1px 0 rgba(255, 255, 255, .9);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        overflow: hidden;
        transition: transform 260ms cubic-bezier(.2,.8,.2,1), box-shadow 260ms ease, border-color 260ms ease;
    }

    .rs-homepage .rs-event-item-card::after {
        position: absolute;
        top: 0;
        right: 1.2rem;
        width: 4rem;
        height: 1px;
        background: linear-gradient(90deg, transparent, #f9b72a, transparent);
        box-shadow: 0 0 12px rgba(186, 200, 177, .8);
        content: "";
    }

    .rs-homepage .rs-event-item-card:hover {
        transform: translateY(-7px);
        border-color: rgba(123, 150, 105, .48) !important;
        box-shadow: 0 24px 44px rgba(64, 78, 59, .16), 0 0 20px rgba(186, 200, 177, .14), inset 0 1px 0 #fff;
    }

    .rs-homepage .rs-event-media {
        position: relative;
        width: 100%;
        height: 200px;
        min-height: 200px;
        max-height: 200px;
        flex-shrink: 0;
        overflow: hidden;
        background: var(--color-sand, #f7efe4);
    }

    .rs-homepage .rs-event-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 450ms cubic-bezier(.2,.8,.2,1), filter 450ms ease;
        filter: saturate(1.06) contrast(1.02);
    }

    .rs-homepage .rs-event-item-card:hover .rs-event-media img {
        transform: scale(1.08);
        filter: saturate(1.15) contrast(1.06);
    }

    .rs-homepage .rs-event-date-badge {
        position: absolute;
        top: .9rem;
        left: .9rem;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 58px;
        padding: .4rem .55rem;
        border-radius: .85rem;
        border: 1px solid rgba(255, 255, 255, .9);
        background: rgba(255, 255, 255, .88);
        box-shadow: 0 6px 18px rgba(64, 78, 59, .22);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        text-align: center;
    }

    .rs-homepage .rs-event-date-badge strong {
        display: block;
        color: #404E3B;
        font-size: 1.35rem;
        font-weight: 800;
        line-height: 1;
    }

    .rs-homepage .rs-event-date-badge span {
        display: block;
        color: #f36a21;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        margin-top: 2px;
    }

    .rs-homepage .rs-event-category-pill {
        position: absolute;
        top: .9rem;
        right: .9rem;
        z-index: 2;
        padding: .35rem .75rem;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, .8);
        background: rgba(84, 32, 25, .78);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #fff;
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .02em;
    }

    .rs-homepage .rs-event-body {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        padding: 1.35rem 1.4rem 1.35rem;
    }

    .rs-homepage .rs-event-meta-list {
        display: flex;
        flex-direction: column;
        gap: .35rem;
        height: 48px;
        min-height: 48px;
        margin-bottom: .75rem;
        justify-content: center;
    }

    .rs-homepage .rs-event-meta-item {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        color: #756a61;
        font-size: .84rem;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .rs-homepage .rs-event-meta-item svg {
        flex-shrink: 0;
        width: 15px;
        height: 15px;
        stroke: #404E3B;
        stroke-width: 2;
        fill: none;
    }

    .rs-homepage .rs-event-title {
        margin: 0 0 .65rem;
        color: #404E3B;
        font-size: 1.18rem;
        font-weight: 700;
        line-height: 1.32;
        height: 3.15rem;
        min-height: 3.15rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        transition: color 180ms ease;
    }

    .rs-homepage .rs-event-item-card:hover .rs-event-title {
        color: #404E3B;
    }

    .rs-homepage .rs-event-desc {
        margin: 0 0 1rem;
        color: #67574c;
        font-size: .88rem;
        line-height: 1.55;
        height: 4.1rem;
        min-height: 4.1rem;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .rs-homepage .rs-event-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .6rem;
        margin-top: auto;
        padding-top: .9rem;
        border-top: 1px solid rgba(64, 78, 59, .1);
        min-height: 54px;
    }

    .rs-homepage .rs-event-mode-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: .35rem .65rem;
        border-radius: .45rem;
        background: #fff0d8;
        color: #a34812;
        font-size: .74rem;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 130px;
        flex-shrink: 1;
    }

    .rs-homepage .rs-event-footer .rs-register-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: .4rem !important;
        width: 140px !important;
        min-width: 140px !important;
        height: 2.55rem !important;
        padding: 0 1rem !important;
        border: 1px solid #7B9669 !important;
        border-radius: 999px !important;
        background: #7B9669 !important;
        box-shadow: 0 8px 20px rgba(64, 78, 59, .28), inset 0 1px 0 rgba(255, 255, 255, .42) !important;
        color: #fff !important;
        font-family: 'Poppins', sans-serif !important;
        font-size: .84rem !important;
        font-weight: 700 !important;
        line-height: 1 !important;
        text-shadow: 0 1px 0 rgba(0, 0, 0, .16) !important;
        cursor: pointer !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
        text-decoration: none !important;
        transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease !important;
    }

    .rs-homepage .rs-event-footer .rs-register-btn:hover {
        transform: translateY(-2px) !important;
        background: #404E3B !important;
        box-shadow: 0 12px 26px rgba(64, 78, 59, .38), 0 0 18px rgba(123, 150, 105, .25), inset 0 1px 0 #fff !important;
        color: #fff !important;
    }

    .rs-homepage .rs-event-footer .rs-card-closed-pill {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 140px !important;
        min-width: 140px !important;
        height: 2.55rem !important;
        padding: 0 1rem !important;
        border: 1px solid rgba(117, 106, 97, .24) !important;
        border-radius: 999px !important;
        background: rgba(117, 106, 97, .09) !important;
        color: #756a61 !important;
        font-family: 'Poppins', sans-serif !important;
        font-size: .84rem !important;
        font-weight: 600 !important;
        line-height: 1 !important;
        cursor: not-allowed !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
        box-sizing: border-box !important;
    }

    .rs-homepage .rs-event-title a {
        color: inherit !important;
        text-decoration: none !important;
        transition: color 180ms ease !important;
    }

    .rs-homepage .rs-event-title a:hover {
        color: #404E3B !important;
    }
    @media (max-width: 700px) {
        .rs-homepage .rs-activity-grid,
        .rs-homepage .rs-event-grid,
        .rs-homepage .rs-gallery-grid { gap: 1rem; padding-bottom: 1rem; }
        .rs-homepage .rs-activity-grid > .rs-activity-card { flex-basis: min(20rem, 88vw) !important; }
        .rs-homepage .rs-event-grid > *,
        .rs-homepage .rs-gallery-grid > * { flex-basis: min(19rem, 86vw); }
    }
</style>

<style>
    /* Homepage visual system: translucent surfaces, electric accents, and depth. */
    body.home {
        --home-ink: var(--color-text);
        --home-muted: var(--color-text-muted);
        --home-glass: rgba(255, 255, 255, .48);
        --home-glass-strong: rgba(255, 255, 255, .68);
        --home-line: rgba(255, 255, 255, .72);
        --home-violet: var(--color-maroon);
        --home-cyan: var(--color-gold);
        --home-pink: var(--color-saffron);
        background: var(--color-cream);
    }

    /* Navbar & header styling handled by home-hero-v2.css */

    body.home .rs-homepage {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        color: var(--home-ink);
        background: transparent !important;
    }

    body.home .rs-homepage::before,
    body.home .rs-homepage::after {
        display: none !important;
    }

    body.home .rs-hero {
        position: relative;
        background: transparent !important;
    }

    body.home .rs-hero::after {
        display: none;
    }

    body.home .rs-hero-content,
    body.home .rs-hero-visual {
        position: relative;
        z-index: 1;
    }

    body.home .rs-hero-content {
        max-width: 570px;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    body.home .rs-hero-eyebrow,
    body.home .rs-kicker {
        color: var(--home-violet);
        text-shadow: 0 0 16px rgba(64, 78, 59, .28);
    }

    body.home .rs-hero-title,
    body.home .rs-heading h2,
    body.home .rs-section-row h2,
    body.home .rs-center-intro h2 {
        color: var(--home-ink);
    }

    body.home .rs-hero-title {
        background: none;
        color: #404E3B;
        text-shadow: 0 3px 18px rgba(245, 246, 244, .88);
    }

    body.home .rs-hero-description,
    body.home .rs-value-card p,
    body.home .rs-activity-card p,
    body.home .rs-event-card p,
    body.home .rs-team-card > p:last-child,
    body.home .rs-center-location {
        color: var(--home-muted);
    }

    body.home .rs-hero-description {
        color: #4f4741;
        text-shadow: 0 2px 12px rgba(245, 246, 244, .92);
    }

    body.home .rs-hero-icon {
        display: block;
        width: 96px;
        height: 96px;
        margin: 0;
        object-fit: contain;
        mix-blend-mode: multiply;
        opacity: .82;
    }

    body.home .rs-hero-action-row {
        display: flex;
        align-items: center;
        gap: 1.35rem;
        margin-top: 1.35rem;
    }

    body.home .rs-hero-actions {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        justify-content: center;
        gap: .75rem;
    }

    body.home .rs-hero-action-row .rs-btn {
        min-width: 174px;
    }

    body.home .rs-hero-action-row .rs-btn-secondary {
        border: 1.5px solid rgba(255, 255, 255, 0.88) !important;
        background: rgba(255, 255, 255, 0.58) !important;
        color: #404E3B !important;
        -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
        backdrop-filter: blur(16px) saturate(180%) !important;
        text-shadow: none;
    }

    body.home .rs-hero-image-wrapper {
        border: 1px solid rgba(255, 255, 255, .84);
        border-radius: 28px 0 0 28px;
        box-shadow: 0 18px 44px rgba(64, 78, 59, .18), 0 0 0 8px rgba(255, 255, 255, .14), 0 0 42px rgba(123, 150, 105, .18);
        -webkit-backdrop-filter: blur(12px);
        backdrop-filter: blur(12px);
    }

    body.home .rs-hero-slide-dots button {
        border-color: rgba(255, 255, 255, .9);
        background: rgba(255, 255, 255, .4);
        box-shadow: 0 0 10px rgba(186, 200, 177, .3);
    }

    body.home .rs-hero-slide-dots button.is-active {
        background: var(--color-gold);
        box-shadow: 0 0 14px rgba(186, 200, 177, .8);
    }

    body.home .rs-btn,
    body.home .rs-center-button,
    body.home .rs-register-button {
        border: 1px solid #7B9669;
        background: #7B9669;
        box-shadow: 0 10px 24px rgba(64, 78, 59, .3), 0 0 16px rgba(64, 78, 59, .16), inset 0 1px 0 rgba(255, 255, 255, .42);
        color: #fff;
        text-shadow: 0 1px 0 rgba(0, 0, 0, .16);
    }

    body.home .rs-btn-secondary,
    body.home .rs-outline-link {
        border-color: #7B9669;
        background: rgba(245, 246, 244, .5);
        color: #7B9669;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .72);
        -webkit-backdrop-filter: blur(12px);
        backdrop-filter: blur(12px);
    }

    body.home .rs-btn:hover,
    body.home .rs-center-button:hover,
    body.home .rs-register-button:hover {
        background: #7B9669;
        box-shadow: 0 14px 30px rgba(64, 78, 59, .36), 0 0 22px rgba(64, 78, 59, .24), inset 0 1px 0 #fff;
    }

    body.home .rs-values,
    body.home .rs-content-section,
    body.home .rs-centers,
    body.home .rs-testimonials,
    body.home .rs-gallery {
        background: transparent;
    }

    /* Surface card styling handled by site-theme-v2.css */

    body.home .rs-value-card::after,
    body.home .rs-activity-card::after,
    body.home .rs-event-card::after,
    body.home .rs-team-card::after,
    body.home .rs-center-card::after {
        position: absolute;
        top: 0;
        right: 1.2rem;
        width: 4rem;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--home-cyan), transparent);
        box-shadow: 0 0 12px rgba(186, 200, 177, .8);
        content: "";
    }

    body.home .rs-value-card:hover,
    body.home .rs-activity-card:hover,
    body.home .rs-event-card:hover,
    body.home .rs-team-card:hover,
    body.home .rs-center-card:hover,
    body.home .rs-gallery-grid img:hover {
        border-color: rgba(186, 200, 177, .68) !important;
        box-shadow: 0 34px 58px rgba(64, 78, 59, .2), 0 0 26px rgba(186, 200, 177, .18), inset 0 1px 0 #fff, inset 0 -1px 0 rgba(64, 78, 59, .1);
    }

    body.home .rs-value-card h3,
    body.home .rs-activity-card h3,
    body.home .rs-event-card h3,
    body.home .rs-team-card h3,
    body.home .rs-center-card h3 {
        color: var(--home-ink);
    }

    body.home .rs-value-card {
        min-height: 260px;
        padding: 2.35rem 2rem;
        border-radius: 1.35rem;
    }

    body.home .rs-value-card h3 {
        font-size: 1.35rem !important;
        line-height: 1.25 !important;
    }

    body.home .rs-value-card p {
        max-width: 29rem;
        font-size: 1rem;
        line-height: 1.7;
    }

    body.home .rs-center-card h3 {
        font-size: 1.15rem !important;
        line-height: 1.3 !important;
    }

    body.home .rs-center-card .rs-center-location {
        margin-top: .55rem;
        font-size: .95rem !important;
        line-height: 1.5 !important;
    }

    body.home .rs-center-card .rs-center-button {
        font-size: .82rem !important;
    }

    body.home .rs-value-card::before {
        background: linear-gradient(90deg, var(--home-cyan), var(--home-violet), var(--home-pink));
        box-shadow: 0 0 12px rgba(123, 150, 105, .5);
    }

    body.home .rs-activity-card img,
    body.home .rs-event-image img,
    body.home .rs-team-card img,
    body.home .rs-center-card-img-wrap img,
    body.home .rs-center-card > img,
    body.home .rs-center-card > a > img,
    body.home .rs-gallery-grid img {
        filter: saturate(1.08) contrast(1.02);
    }

    body.home .rs-stats {
        background: transparent;
    }

    /* Stat grid styling handled by site-theme-v2.css */

    body.home .rs-center-search-box input,
    body.home .rs-center-search input {
        border-color: rgba(64, 78, 59, .24);
        background: rgba(255, 255, 255, .92);
        color: var(--home-ink);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .78);
        -webkit-backdrop-filter: blur(12px);
        backdrop-filter: blur(12px);
    }

    body.home .rs-center-locate {
        background: transparent !important;
        background-image: none !important;
        color: var(--color-maroon);
        text-shadow: 0 1px 8px rgba(255, 255, 255, .82);
        box-shadow: 0 28px 46px rgba(64, 78, 59, .18), 0 10px 16px rgba(64, 78, 59, .08), inset 0 1px 0 rgba(255, 255, 255, .86), inset 0 -1px 0 rgba(64, 78, 59, .1);
    }

    body.home .rs-section-row h2::after,
    body.home .rs-heading h2::after {
        background: linear-gradient(90deg, var(--home-cyan), var(--home-pink));
        box-shadow: 0 0 12px rgba(186, 200, 177, .55);
    }

    body.home .rs-cursor-glow {
        border-color: rgba(186, 200, 177, .66);
        background: rgba(186, 200, 177, .1);
        box-shadow: 0 0 22px rgba(186, 200, 177, .42);
        mix-blend-mode: screen;
    }

    /* Footer styling handled by site-theme-v2.css */

    /* ============================================================
       FOUNDER SECTION (Home Page)
       ============================================================ */
    body.home .rs-founder-section {
        padding-block: 4.5rem;
        position: relative;
    }

    body.home .rs-founder-grid {
        display: grid;
        grid-template-columns: 38% 62%;
        gap: 3.25rem;
        align-items: center;
    }

    body.home .rs-founder-portrait-wrap {
        position: relative;
        border-radius: 1.35rem;
        overflow: hidden;
        border: 1px solid rgba(64, 78, 59, .18);
        box-shadow: 0 18px 42px rgba(64, 78, 59, .12), inset 0 1px 0 rgba(255, 255, 255, .9);
        background: var(--color-sand);
    }

    body.home .rs-founder-portrait-wrap::after {
        position: absolute;
        top: 0;
        right: 1.5rem;
        width: 5rem;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--color-gold), transparent);
        box-shadow: 0 0 14px rgba(186, 200, 177, .85);
        content: "";
    }

    body.home .rs-founder-portrait-wrap img {
        width: 100%;
        height: 100%;
        max-height: 480px;
        object-fit: cover;
        transition: transform 500ms ease;
    }

    body.home .rs-founder-portrait-wrap:hover img {
        transform: scale(1.05);
    }

    body.home .rs-founder-content .rs-about-section-header {
        margin-bottom: 1.5rem;
    }

    body.home .rs-founder-content .rs-about-section-header h2 {
        position: relative;
        margin: 0;
        color: #404E3B;
        font-size: clamp(1.85rem, 3vw, 2.5rem);
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -.015em;
        text-align: left;
    }

    body.home .rs-founder-content .rs-about-section-header h2 em {
        font-style: normal;
        color: var(--color-maroon);
        background: linear-gradient(135deg, var(--color-maroon), var(--color-saffron));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    body.home .rs-founder-content .rs-about-section-header h2::after {
        content: "";
        display: block;
        width: 48px;
        height: 4px;
        margin-top: .65rem;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--color-maroon), var(--color-saffron));
    }

    body.home .rs-founder-content .rs-about-section-desc {
        max-width: 680px;
        margin: .5rem 0 0;
        color: #67574c;
        font-size: .95rem;
        line-height: 1.6;
        text-align: left;
    }

    body.home .rs-founder-content p {
        color: #67574c;
        font-size: 1.02rem;
        line-height: 1.75;
        margin: 0 0 1.25rem;
        text-align: left;
    }

    body.home .rs-founder-content p strong {
        color: #404E3B;
        font-weight: 700;
    }

    body.home .rs-founder-quote-card {
        position: relative;
        margin-top: 2rem;
        padding: 1.75rem 2rem;
        border-radius: 1.25rem;
        background: linear-gradient(135deg, rgba(255, 245, 228, .9), rgba(245, 246, 244, .95));
        border: 1px solid rgba(64, 78, 59, .15);
        box-shadow: 0 14px 34px rgba(64, 78, 59, .08), inset 0 1px 0 #fff;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        display: flex;
        gap: 1.25rem;
    }

    body.home .rs-founder-quote-card::after {
        position: absolute;
        top: 0;
        right: 2rem;
        width: 4rem;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--color-gold), transparent);
        box-shadow: 0 0 12px rgba(186, 200, 177, .8);
        content: "";
    }

    body.home .rs-quote-mark {
        font-size: 3.5rem;
        line-height: .9;
        color: var(--color-saffron);
        font-weight: 900;
        font-family: Georgia, serif !important;
        flex-shrink: 0;
    }

    body.home .rs-quote-body {
        flex: 1;
    }

    body.home .rs-quote-text {
        font-size: 1.02rem;
        line-height: 1.65;
        font-style: italic;
        color: #404E3B;
        font-weight: 600;
        margin-bottom: .65rem;
    }

    body.home .rs-quote-author {
        display: block;
        font-size: .88rem;
        font-weight: 700;
        color: var(--color-maroon);
        letter-spacing: .02em;
    }

    @media (max-width: 1024px) {
        body.home .rs-founder-grid {
            grid-template-columns: 1fr;
            gap: 2.5rem;
        }
    }

    @media (max-width: 768px) {
        body.home .rs-founder-quote-card {
            flex-direction: column;
            gap: .5rem;
            padding: 1.35rem 1.5rem;
        }
    }

    @media (min-width: 901px) {
        body.home .rs-hero-container {
            display: grid;
            grid-template-columns: .95fr 1.35fr;
            align-items: center;
            gap: 20px;
            min-height: 560px;
            padding-top: 55px;
            padding-bottom: 105px;
        }
    }

    @media (max-width: 900px) {
        body.home .rs-hero-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            min-height: auto;
            padding-top: 50px;
            padding-bottom: 120px;
        }
        body.home .rs-hero-image-wrapper { border-radius: 24px; }
    }

    @media (max-width: 600px) {
        body.home .rs-hero-container { padding-top: 36px; padding-bottom: 105px; }
        body.home .rs-hero-content { width: auto; }
        body.home .rs-hero-image-wrapper { margin-top: 8px; }
    }

    /* Hero composition handled cleanly by theme-refresh.css */

    /* Button styling handled by site-theme-v2.css */

    body.home .rs-menu-toggle {
        border-color: #7B9669;
        background: transparent;
    }

    body.home .rs-menu-toggle span,
    body.home .rs-hero-slide-dots button {
        background: #7B9669;
    }

    body.home .rs-hero-slide-dots button {
        border-color: #7B9669;
    }

    body.home .rs-hero-slide-dots button.is-active {
        background: #7B9669 !important;
        border-color: #7B9669 !important;
    }

    /* Navbar link sizing handled by home-hero-v2.css */

    @media (hover: hover) and (pointer: fine) {
        body.home .rs-value-card,
        body.home .rs-activity-card,
        body.home .rs-event-card,
        body.home .rs-center-card,
        body.home .rs-team-card,
        body.home .rs-center-intro,
        body.home .rs-center-locate,
        body.home .rs-stat-grid {
            --card-rotate-x: 0deg;
            --card-rotate-y: 0deg;
            --card-lift: 0px;
            --card-scale: 1;
            position: relative;
            transform: perspective(1100px) rotateX(var(--card-rotate-x)) rotateY(var(--card-rotate-y)) translateY(var(--card-lift)) scale(var(--card-scale));
            transform-style: preserve-3d;
            will-change: transform;
            transition: transform 180ms cubic-bezier(.2, .8, .2, 1), box-shadow 220ms ease, border-color 220ms ease;
        }

        body.home .rs-value-card:hover,
        body.home .rs-activity-card:hover,
        body.home .rs-event-card:hover,
        body.home .rs-center-card:hover,
        body.home .rs-team-card:hover,
        body.home .rs-center-intro:hover,
        body.home .rs-center-locate:hover,
        body.home .rs-stat-grid:hover {
            --card-lift: -8px;
            --card-scale: 1.025;
        }

        body.home .rs-value-card > *,
        body.home .rs-activity-card > *,
        body.home .rs-event-card > *,
        body.home .rs-center-card > *,
        body.home .rs-team-card > *,
        body.home .rs-center-intro > *,
        body.home .rs-center-locate > *,
        body.home .rs-stat-grid > * {
            transform: translateZ(16px);
        }

        body.home .rs-homepage .rs-btn,
        body.home .rs-homepage .rs-center-button,
        body.home .rs-homepage .rs-register-button,
        body.home .rs-homepage .rs-outline-link {
            --button-x: 50%;
            --button-y: 50%;
            position: relative;
            isolation: isolate;
            overflow: hidden;
            transform: translateY(0) scale(1);
            transition: transform 180ms ease, box-shadow 180ms ease, color 180ms ease;
        }

        body.home .rs-homepage .rs-btn::before,
        body.home .rs-homepage .rs-center-button::before,
        body.home .rs-homepage .rs-register-button::before,
        body.home .rs-homepage .rs-outline-link::before {
            position: absolute;
            top: var(--button-y);
            left: var(--button-x);
            z-index: -1;
            width: 24px;
            height: 24px;
            border: 1px solid rgba(255, 255, 255, .88);
            border-radius: 50%;
            content: "";
            opacity: 0;
            transform: translate(-50%, -50%) scale(.45);
            transition: opacity 160ms ease, transform 220ms ease;
        }

        body.home .rs-homepage .rs-btn::after,
        body.home .rs-homepage .rs-center-button::after,
        body.home .rs-homepage .rs-register-button::after,
        body.home .rs-homepage .rs-outline-link::after {
            position: absolute;
            top: var(--button-y);
            left: var(--button-x);
            z-index: -1;
            width: 34px;
            height: 34px;
            background: linear-gradient(#fff, #fff) center / 1px 100% no-repeat, linear-gradient(90deg, #fff, #fff) center / 100% 1px no-repeat;
            content: "";
            opacity: 0;
            transform: translate(-50%, -50%) rotate(45deg) scale(.6);
            transition: opacity 160ms ease, transform 220ms ease;
        }

        body.home .rs-homepage .rs-btn:hover,
        body.home .rs-homepage .rs-center-button:hover,
        body.home .rs-homepage .rs-register-button:hover,
        body.home .rs-homepage .rs-outline-link:hover {
            transform: translateY(-3px) scale(1.035);
        }

        body.home .rs-homepage .rs-btn:hover::before,
        body.home .rs-homepage .rs-center-button:hover::before,
        body.home .rs-homepage .rs-register-button:hover::before,
        body.home .rs-homepage .rs-outline-link:hover::before,
        body.home .rs-homepage .rs-btn:hover::after,
        body.home .rs-homepage .rs-center-button:hover::after,
        body.home .rs-homepage .rs-register-button:hover::after,
        body.home .rs-homepage .rs-outline-link:hover::after {
            opacity: .8;
            transform: translate(-50%, -50%) rotate(0) scale(1);
        }

        body.home .rs-homepage .rs-btn.rs-crosshair-active::before,
        body.home .rs-homepage .rs-center-button.rs-crosshair-active::before,
        body.home .rs-homepage .rs-register-button.rs-crosshair-active::before,
        body.home .rs-homepage .rs-outline-link.rs-crosshair-active::before,
        body.home .rs-homepage .rs-btn.rs-crosshair-active::after,
        body.home .rs-homepage .rs-center-button.rs-crosshair-active::after,
        body.home .rs-homepage .rs-register-button.rs-crosshair-active::after,
        body.home .rs-homepage .rs-outline-link.rs-crosshair-active::after {
            opacity: .8 !important;
            transform: translate(-50%, -50%) rotate(0) scale(1) !important;
        }

        body.home .rs-homepage .rs-hero-icon,
        body.home .rs-homepage .rs-center-locate svg,
        body.home .rs-homepage .rs-center-search svg,
        body.home .rs-homepage .rs-value-card i,
        body.home .rs-homepage .rs-activity-card > i {
            transform: translateZ(24px) rotateX(0deg) rotateY(0deg) scale(1);
            transform-style: preserve-3d;
            filter: drop-shadow(0 8px 5px rgba(64, 78, 59, .22));
            transition: transform 260ms cubic-bezier(.2, .8, .2, 1), filter 260ms ease;
        }

        body.home .rs-homepage .rs-value-card:hover i,
        body.home .rs-homepage .rs-activity-card:hover > i,
        body.home .rs-homepage .rs-center-locate:hover svg,
        body.home .rs-homepage .rs-center-search:focus-within svg,
        body.home .rs-homepage .rs-hero-action-row:hover .rs-hero-icon {
            transform: translateZ(34px) rotateX(10deg) rotateY(-12deg) scale(1.12);
            filter: drop-shadow(0 14px 8px rgba(64, 78, 59, .3));
        }

        body.home .rs-homepage .rs-activity-card img,
        body.home .rs-homepage .rs-event-card img,
        body.home .rs-homepage .rs-center-card img,
        body.home .rs-homepage .rs-team-card img,
        body.home .rs-homepage .rs-gallery-grid img {
            transition: transform 450ms cubic-bezier(.2, .8, .2, 1), filter 450ms ease;
        }

        body.home .rs-homepage .rs-activity-card:hover img,
        body.home .rs-homepage .rs-event-card:hover img,
        body.home .rs-homepage .rs-center-card:hover img,
        body.home .rs-homepage .rs-team-card:hover img,
        body.home .rs-homepage .rs-gallery-grid img:hover {
            transform: scale(1.08) translateZ(12px);
            filter: saturate(1.18) contrast(1.06) brightness(1.06);
        }

        body.home .rs-navigation .rs-nav-link {
            transition: color 180ms ease, transform 180ms ease;
        }

        body.home .rs-navigation .rs-nav-link:hover {
            transform: translateY(-3px);
        }

        body.home .rs-brand,
        body.home .rs-footer-logo,
        body.home .rs-header-logo,
        body.home .rs-homepage h1,
        body.home .rs-homepage h2,
        body.home .rs-homepage h3,
        body.home .rs-homepage p,
        body.home .rs-homepage .rs-kicker,
        body.home .rs-homepage .rs-hero-eyebrow {
            transition: transform 260ms cubic-bezier(.2, .8, .2, 1), color 220ms ease, text-shadow 220ms ease, filter 220ms ease;
        }

        body.home .rs-brand:hover {
            transform: perspective(600px) rotateY(-10deg) rotateX(4deg) translateY(-3px) scale(1.04);
        }

        body.home .rs-footer-logo:hover {
            transform: perspective(600px) rotateY(10deg) rotateX(4deg) translateY(-3px) scale(1.04);
        }

        body.home .rs-brand:hover img,
        body.home .rs-footer-logo:hover img,
        body.home .rs-header-logo:hover {
            filter: drop-shadow(0 8px 6px rgba(64, 78, 59, .3)) saturate(1.2);
            transform: translateZ(22px) rotateZ(-2deg) scale(1.08);
        }

        /* Subtle hover transitions handled by site-theme-v2.css */

        body.home .rs-homepage .rs-section-row h2::before,
        body.home .rs-homepage .rs-value-card::before {
            transform-origin: left center;
            transition: transform 300ms cubic-bezier(.2, .8, .2, 1), box-shadow 300ms ease;
        }

        body.home .rs-homepage .rs-section-row h2:hover::before,
        body.home .rs-homepage .rs-value-card:hover::before {
            transform: scaleX(1.9);
            box-shadow: 0 0 18px rgba(123, 150, 105, .75);
        }

        body.home .rs-homepage .rs-btn:hover,
        body.home .rs-homepage .rs-center-button:hover,
        body.home .rs-homepage .rs-register-button:hover,
        body.home .rs-homepage .rs-outline-link:hover {
            animation: rs-button-pulse 1.15s ease-in-out infinite alternate;
        }

        body.home .rs-homepage .rs-btn::marker,
        body.home .rs-homepage .rs-center-button::marker,
        body.home .rs-homepage .rs-register-button::marker {
            display: none;
        }

        body.home .rs-homepage::before {
            transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), 0) scale(1.04);
            transition: transform 900ms cubic-bezier(.2, .8, .2, 1);
        }

        body.home .rs-homepage::after {
            animation: rs-atmosphere-pulse 5s ease-in-out infinite alternate;
        }
    }

    @keyframes rs-button-pulse {
        0% { box-shadow: 0 12px 26px rgba(64, 78, 59, .28), 0 0 12px rgba(64, 78, 59, .12); }
        100% { box-shadow: 0 18px 34px rgba(64, 78, 59, .42), 0 0 28px rgba(123, 150, 105, .3); }
    }

    @keyframes rs-atmosphere-pulse {
        0% { opacity: .28; transform: scale(.96); }
        100% { opacity: .6; transform: scale(1.08); }
    }

    body.home .rs-homepage > section {
        position: relative;
        z-index: 1;
    }

    body.home .rs-home-atmosphere {
        position: absolute;
        inset: 0;
        z-index: 0;
        overflow: hidden;
        pointer-events: none;
        perspective: 900px;
        transform-style: preserve-3d;
    }

    body.home .rs-atmosphere-ring,
    body.home .rs-atmosphere-petal {
        position: absolute;
        display: block;
        transform-style: preserve-3d;
        pointer-events: none;
        will-change: transform;
    }

    body.home .rs-atmosphere-ring {
        border: 1px solid rgba(64, 78, 59, .22);
        border-radius: 50%;
        box-shadow: 0 0 26px rgba(123, 150, 105, .14), inset 0 0 24px rgba(186, 200, 177, .1);
        opacity: .72;
    }

    body.home .rs-atmosphere-ring::before,
    body.home .rs-atmosphere-ring::after {
        position: absolute;
        inset: 12%;
        border: 1px solid rgba(123, 150, 105, .24);
        border-radius: 50%;
        content: "";
    }

    body.home .rs-atmosphere-ring::after {
        inset: 25%;
        border-color: rgba(186, 200, 177, .36);
        box-shadow: 0 0 18px rgba(186, 200, 177, .3);
    }

    body.home .rs-atmosphere-ring-one {
        top: 9%;
        right: -5rem;
        width: 11rem;
        height: 11rem;
        animation: rs-ring-orbit-one 16s ease-in-out infinite alternate;
    }

    body.home .rs-atmosphere-ring-two {
        top: 58%;
        left: -7rem;
        width: 14rem;
        height: 14rem;
        border-color: rgba(64, 78, 59, .16);
        animation: rs-ring-orbit-two 21s ease-in-out infinite alternate-reverse;
    }

    body.home .rs-atmosphere-petal {
        width: 3.2rem;
        height: 5.8rem;
        border: 1px solid rgba(64, 78, 59, .2);
        border-radius: 100% 0 100% 0;
        background: linear-gradient(145deg, rgba(245, 246, 244, .1), rgba(123, 150, 105, .08));
        box-shadow: 8px 12px 20px rgba(64, 78, 59, .1), inset 0 0 18px rgba(186, 200, 177, .16);
        opacity: .72;
    }

    body.home .rs-atmosphere-petal-one {
        top: 34%;
        right: 18%;
        animation: rs-petal-float-one 11s ease-in-out infinite alternate;
    }

    body.home .rs-atmosphere-petal-two {
        top: 72%;
        right: 29%;
        width: 2.6rem;
        height: 4.7rem;
        border-color: rgba(186, 200, 177, .3);
        animation: rs-petal-float-two 13s ease-in-out infinite alternate-reverse;
    }

    body.home .rs-atmosphere-petal-three {
        top: 18%;
        left: 24%;
        width: 2.2rem;
        height: 4rem;
        border-color: rgba(123, 150, 105, .26);
        animation: rs-petal-float-three 9s ease-in-out infinite alternate;
    }

    body.home .rs-atmosphere-petal-four,
    body.home .rs-atmosphere-petal-five,
    body.home .rs-atmosphere-petal-six,
    body.home .rs-atmosphere-petal-seven,
    body.home .rs-atmosphere-petal-eight,
    body.home .rs-atmosphere-petal-nine,
    body.home .rs-atmosphere-petal-ten,
    body.home .rs-atmosphere-petal-eleven,
    body.home .rs-atmosphere-petal-twelve,
    body.home .rs-atmosphere-petal-thirteen,
    body.home .rs-atmosphere-petal-fourteen,
    body.home .rs-atmosphere-petal-fifteen {
        width: 1.8rem;
        height: 3.2rem;
        opacity: .58;
        animation: rs-petal-float-three 12s ease-in-out infinite alternate;
    }

    body.home .rs-atmosphere-petal-four { top: 7%; left: 18%; }
    body.home .rs-atmosphere-petal-five { top: 29%; right: 7%; animation-delay: -2s; }
    body.home .rs-atmosphere-petal-six { top: 38%; left: 6%; animation-delay: -4s; }
    body.home .rs-atmosphere-petal-seven { top: 47%; left: 51%; animation-delay: -6s; }
    body.home .rs-atmosphere-petal-eight { top: 56%; right: 17%; animation-delay: -8s; }
    body.home .rs-atmosphere-petal-nine { top: 63%; left: 24%; animation-delay: -1s; }
    body.home .rs-atmosphere-petal-ten { top: 74%; right: 48%; animation-delay: -3s; }
    body.home .rs-atmosphere-petal-eleven { top: 81%; left: 4%; animation-delay: -5s; }
    body.home .rs-atmosphere-petal-twelve { top: 91%; right: 38%; animation-delay: -7s; }
    body.home .rs-atmosphere-petal-thirteen { top: 14%; right: 48%; animation-delay: -9s; }
    body.home .rs-atmosphere-petal-fourteen { top: 69%; right: 3%; animation-delay: -11s; }
    body.home .rs-atmosphere-petal-fifteen { top: 96%; left: 68%; animation-delay: -13s; }

    body.home .rs-atmosphere-leaf,
    body.home .rs-atmosphere-flower,
    body.home .rs-atmosphere-lotus {
        position: absolute;
        display: grid;
        place-items: center;
        pointer-events: none;
        transform-style: preserve-3d;
        will-change: transform;
    }

    body.home .rs-atmosphere-leaf {
        width: 1.7rem;
        height: 3.2rem;
        border: 1px solid rgba(64, 78, 59, .28);
        border-radius: 100% 0 100% 0;
        background: linear-gradient(135deg, rgba(64, 78, 59, .12), rgba(186, 200, 177, .16));
        box-shadow: 5px 7px 12px rgba(64, 78, 59, .12), inset 0 0 9px rgba(186, 200, 177, .22);
        opacity: .82;
    }

    body.home .rs-atmosphere-leaf::after {
        width: 1px;
        height: 80%;
        background: rgba(64, 78, 59, .34);
        content: "";
        transform: rotate(28deg);
    }

    body.home .rs-atmosphere-leaf-one { top: 12%; left: 8%; animation: rs-leaf-drift-one 8s ease-in-out infinite alternate; }
    body.home .rs-atmosphere-leaf-two { top: 42%; left: 31%; animation: rs-leaf-drift-two 10s ease-in-out infinite alternate-reverse; }
    body.home .rs-atmosphere-leaf-three { top: 67%; right: 9%; animation: rs-leaf-drift-three 12s ease-in-out infinite alternate; }
    body.home .rs-atmosphere-leaf-four { top: 84%; left: 47%; animation: rs-leaf-drift-one 14s ease-in-out infinite alternate-reverse; }

    body.home .rs-atmosphere-leaf-five,
    body.home .rs-atmosphere-leaf-six,
    body.home .rs-atmosphere-leaf-seven,
    body.home .rs-atmosphere-leaf-eight,
    body.home .rs-atmosphere-leaf-nine,
    body.home .rs-atmosphere-leaf-ten,
    body.home .rs-atmosphere-leaf-eleven,
    body.home .rs-atmosphere-leaf-twelve,
    body.home .rs-atmosphere-leaf-thirteen,
    body.home .rs-atmosphere-leaf-fourteen,
    body.home .rs-atmosphere-leaf-fifteen,
    body.home .rs-atmosphere-leaf-sixteen,
    body.home .rs-atmosphere-leaf-seventeen,
    body.home .rs-atmosphere-leaf-eighteen,
    body.home .rs-atmosphere-leaf-nineteen,
    body.home .rs-atmosphere-leaf-twenty {
        width: 1.1rem;
        height: 2.1rem;
        opacity: .64;
        animation: rs-leaf-drift-two 11s ease-in-out infinite alternate;
    }

    body.home .rs-atmosphere-leaf-five { top: 5%; left: 38%; }
    body.home .rs-atmosphere-leaf-six { top: 11%; right: 19%; animation-delay: -1s; }
    body.home .rs-atmosphere-leaf-seven { top: 23%; left: 3%; animation-delay: -2s; }
    body.home .rs-atmosphere-leaf-eight { top: 31%; left: 58%; animation-delay: -3s; }
    body.home .rs-atmosphere-leaf-nine { top: 43%; right: 4%; animation-delay: -4s; }
    body.home .rs-atmosphere-leaf-ten { top: 52%; left: 18%; animation-delay: -5s; }
    body.home .rs-atmosphere-leaf-eleven { top: 61%; left: 72%; animation-delay: -6s; }
    body.home .rs-atmosphere-leaf-twelve { top: 68%; left: 39%; animation-delay: -7s; }
    body.home .rs-atmosphere-leaf-thirteen { top: 76%; right: 23%; animation-delay: -8s; }
    body.home .rs-atmosphere-leaf-fourteen { top: 86%; left: 14%; animation-delay: -9s; }
    body.home .rs-atmosphere-leaf-fifteen { top: 93%; right: 7%; animation-delay: -10s; }
    body.home .rs-atmosphere-leaf-sixteen { top: 98%; left: 31%; animation-delay: -11s; }
    body.home .rs-atmosphere-leaf-seventeen { top: 36%; left: 84%; animation-delay: -12s; }
    body.home .rs-atmosphere-leaf-eighteen { top: 58%; left: 5%; animation-delay: -13s; }
    body.home .rs-atmosphere-leaf-nineteen { top: 79%; left: 58%; animation-delay: -14s; }
    body.home .rs-atmosphere-leaf-twenty { top: 16%; left: 69%; animation-delay: -15s; }

    body.home .rs-atmosphere-flower,
    body.home .rs-atmosphere-lotus {
        color: rgba(64, 78, 59, .42);
        font-family: 'Poppins',sans-serif;
        line-height: 1;
        text-shadow: 5px 7px 8px rgba(64, 78, 59, .16), 0 0 12px rgba(186, 200, 177, .3);
    }

    body.home .rs-atmosphere-flower {
        font-size: 1.8rem;
    }

    body.home .rs-atmosphere-lotus {
        width: 2.8rem;
        height: 2.8rem;
        border: 1px solid rgba(123, 150, 105, .28);
        border-radius: 50%;
        background: radial-gradient(circle, rgba(245, 246, 244, .18), rgba(123, 150, 105, .06));
        font-size: 1.65rem;
    }

    body.home .rs-atmosphere-flower-one { top: 25%; left: 45%; animation: rs-flower-spin 11s linear infinite; }
    body.home .rs-atmosphere-flower-two { top: 54%; right: 37%; font-size: 1.35rem; animation: rs-flower-spin 15s linear infinite reverse; }
    body.home .rs-atmosphere-flower-three { top: 78%; left: 17%; font-size: 1.25rem; animation: rs-flower-spin 9s linear infinite; }
    body.home .rs-atmosphere-lotus-one { top: 16%; right: 32%; animation: rs-lotus-breathe 7s ease-in-out infinite alternate; }
    body.home .rs-atmosphere-lotus-two { top: 49%; left: 13%; animation: rs-lotus-breathe 10s ease-in-out infinite alternate-reverse; }
    body.home .rs-atmosphere-lotus-three { top: 88%; right: 18%; animation: rs-lotus-breathe 8s ease-in-out infinite alternate; }

    body.home .rs-atmosphere-yoga {
        position: absolute;
        color: rgba(64, 78, 59, .38);
        font-size: 1.25rem;
        line-height: 1;
        text-shadow: 3px 5px 7px rgba(64, 78, 59, .18), 0 0 10px rgba(186, 200, 177, .25);
        transform-style: preserve-3d;
        will-change: transform;
        animation: rs-yoga-float 10s ease-in-out infinite alternate;
    }

    body.home .rs-atmosphere-yoga-one { top: 9%; left: 52%; }
    body.home .rs-atmosphere-yoga-two { top: 21%; right: 5%; animation-delay: -1s; }
    body.home .rs-atmosphere-yoga-three { top: 33%; left: 13%; animation-delay: -2s; }
    body.home .rs-atmosphere-yoga-four { top: 46%; right: 28%; animation-delay: -3s; }
    body.home .rs-atmosphere-yoga-five { top: 59%; left: 7%; animation-delay: -4s; }
    body.home .rs-atmosphere-yoga-six { top: 68%; right: 5%; animation-delay: -5s; }
    body.home .rs-atmosphere-yoga-seven { top: 77%; left: 33%; animation-delay: -6s; }
    body.home .rs-atmosphere-yoga-eight { top: 85%; right: 44%; animation-delay: -7s; }
    body.home .rs-atmosphere-yoga-nine { top: 93%; left: 81%; animation-delay: -8s; }
    body.home .rs-atmosphere-yoga-ten { top: 27%; left: 76%; animation-delay: -9s; }

    @keyframes rs-yoga-float {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), -20px) rotateY(-14deg) rotateZ(-8deg) scale(.82); }
        100% { transform: translate3d(calc(var(--background-x, 0px) + 20px), calc(var(--background-y, 0px) - 24px), 60px) rotateY(14deg) rotateZ(8deg) scale(1.08); }
    }

    @keyframes rs-ring-orbit-one {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), -40px) rotateX(62deg) rotateZ(-12deg) scale(.9); }
        100% { transform: translate3d(calc(var(--background-x, 0px) - 34px), calc(var(--background-y, 0px) + 26px), 80px) rotateX(18deg) rotateZ(28deg) scale(1.08); }
    }

    @keyframes rs-ring-orbit-two {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), 50px) rotateY(64deg) rotateZ(8deg) scale(1); }
        100% { transform: translate3d(calc(var(--background-x, 0px) + 38px), calc(var(--background-y, 0px) - 24px), -60px) rotateY(18deg) rotateZ(-30deg) scale(.88); }
    }

    @keyframes rs-petal-float-one {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), -20px) rotateZ(-24deg) rotateY(18deg); }
        100% { transform: translate3d(calc(var(--background-x, 0px) - 24px), calc(var(--background-y, 0px) - 38px), 90px) rotateZ(26deg) rotateY(-24deg); }
    }

    @keyframes rs-petal-float-two {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), 40px) rotateZ(32deg); }
        100% { transform: translate3d(calc(var(--background-x, 0px) + 26px), calc(var(--background-y, 0px) - 28px), -30px) rotateZ(-22deg); }
    }

    @keyframes rs-petal-float-three {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), 20px) rotateZ(-42deg); }
        100% { transform: translate3d(calc(var(--background-x, 0px) + 18px), calc(var(--background-y, 0px) + 30px), 70px) rotateZ(18deg); }
    }

    @keyframes rs-leaf-drift-one {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), -20px) rotateZ(-24deg) rotateY(20deg); }
        100% { transform: translate3d(calc(var(--background-x, 0px) + 22px), calc(var(--background-y, 0px) - 26px), 50px) rotateZ(28deg) rotateY(-18deg); }
    }

    @keyframes rs-leaf-drift-two {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), 35px) rotateZ(34deg) rotateX(18deg); }
        100% { transform: translate3d(calc(var(--background-x, 0px) - 28px), calc(var(--background-y, 0px) + 22px), -30px) rotateZ(-18deg) rotateX(-18deg); }
    }

    @keyframes rs-leaf-drift-three {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), 10px) rotateZ(-42deg); }
        100% { transform: translate3d(calc(var(--background-x, 0px) + 20px), calc(var(--background-y, 0px) - 32px), 65px) rotateZ(22deg); }
    }

    @keyframes rs-flower-spin {
        from { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), -10px) rotateZ(0deg) rotateX(12deg); }
        to { transform: translate3d(calc(var(--background-x, 0px) + 18px), calc(var(--background-y, 0px) - 20px), 45px) rotateZ(360deg) rotateX(-12deg); }
    }

    @keyframes rs-lotus-breathe {
        0% { transform: translate3d(var(--background-x, 0px), var(--background-y, 0px), -10px) rotateY(-18deg) scale(.86); }
        100% { transform: translate3d(calc(var(--background-x, 0px) - 20px), calc(var(--background-y, 0px) - 24px), 60px) rotateY(18deg) scale(1.12); }
    }



    body.home .rs-homepage .rs-btn.rs-crosshair-active::before,
    body.home .rs-homepage .rs-center-button.rs-crosshair-active::before,
    body.home .rs-homepage .rs-register-button.rs-crosshair-active::before,
    body.home .rs-homepage .rs-outline-link.rs-crosshair-active::before {
        opacity: .8 !important;
        transform: translate(-50%, -50%) scale(1) !important;
    }

    body.home .rs-homepage .rs-btn.rs-crosshair-active::after,
    body.home .rs-homepage .rs-center-button.rs-crosshair-active::after,
    body.home .rs-homepage .rs-register-button.rs-crosshair-active::after,
    body.home .rs-homepage .rs-outline-link.rs-crosshair-active::after {
        opacity: .8 !important;
        transform: translate(-50%, -50%) rotate(0) scale(1) !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var homepage = document.querySelector('.rs-homepage');

    if (homepage) {
        var revealItems = homepage.querySelectorAll('.rs-values, .rs-stats, .rs-centers, .rs-content-section, .rs-founder-section, .rs-testimonials, .rs-team-card');
        var revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px' });

        Array.prototype.forEach.call(revealItems, function (item, index) {
            item.classList.add('rs-reveal');
            item.style.setProperty('--reveal-delay', Math.min(index % 4, 3) * 70 + 'ms');
            revealObserver.observe(item);
        });

        var heroVisual = document.querySelector('.rs-hero-visual');
        if (heroVisual && window.matchMedia('(min-width: 901px)').matches) {
            window.addEventListener('scroll', function () {
                heroVisual.style.transform = 'translate3d(0, ' + Math.min(window.scrollY * 0.08, 42) + 'px, 0)';
            }, { passive: true });
        }

        if (window.matchMedia('(pointer: fine)').matches) {
            window.addEventListener('pointermove', function (event) {
                homepage.style.setProperty('--background-x', ((event.clientX / window.innerWidth - .5) * -18).toFixed(2) + 'px');
                homepage.style.setProperty('--background-y', ((event.clientY / window.innerHeight - .5) * -12).toFixed(2) + 'px');
            }, { passive: true });


            var tiltCards = homepage.querySelectorAll('.rs-value-card, .rs-activity-card, .rs-event-card, .rs-center-card, .rs-team-card, .rs-center-intro, .rs-center-locate, .rs-stat-grid');
            Array.prototype.forEach.call(tiltCards, function (card) {
                card.addEventListener('pointermove', function (event) {
                    var bounds = card.getBoundingClientRect();
                    var horizontal = (event.clientX - bounds.left) / bounds.width - .5;
                    var vertical = (event.clientY - bounds.top) / bounds.height - .5;
                    card.style.setProperty('--card-rotate-x', (vertical * -7).toFixed(2) + 'deg');
                    card.style.setProperty('--card-rotate-y', (horizontal * 9).toFixed(2) + 'deg');
                }, { passive: true });

                card.addEventListener('pointerleave', function () {
                    card.style.setProperty('--card-rotate-x', '0deg');
                    card.style.setProperty('--card-rotate-y', '0deg');
                });
            });

            var interactiveButtons = homepage.querySelectorAll('.rs-btn, .rs-center-button, .rs-register-button, .rs-outline-link');
            Array.prototype.forEach.call(interactiveButtons, function (button) {
                button.addEventListener('pointermove', function (event) {
                    var bounds = button.getBoundingClientRect();
                    button.style.setProperty('--button-x', (event.clientX - bounds.left) + 'px');
                    button.style.setProperty('--button-y', (event.clientY - bounds.top) + 'px');
                    button.classList.add('rs-crosshair-active');
                }, { passive: true });

                button.addEventListener('pointerleave', function () {
                    button.style.setProperty('--button-x', '50%');
                    button.style.setProperty('--button-y', '50%');
                    button.classList.remove('rs-crosshair-active');
                });
            });
        }

        var stats = document.querySelector('.rs-stat-grid');
        if (stats) {
            var statValues = stats.querySelectorAll('.rs-stat-value');
            var statsObserver = new IntersectionObserver(function (entries, observer) {
                if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
                Array.prototype.forEach.call(statValues, function (value, index) {
                    if (value.dataset.counting) return;
                    value.dataset.counting = 'true';
                    var target = Number(value.getAttribute('data-count')) || 0;
                    var suffix = value.getAttribute('data-suffix') || '';
                    var start = performance.now() + index * 90;
                    var duration = 1500;

                    function count(timestamp) {
                        var progress = Math.min(Math.max((timestamp - start) / duration, 0), 1);
                        var eased = 1 - Math.pow(1 - progress, 3);
                        var currentVal = Math.floor(target * eased);
                        var noComma = target === 1972 || value.getAttribute('data-no-comma') === 'true' || (target >= 1900 && target <= 2099);
                        value.textContent = (noComma ? String(currentVal) : currentVal.toLocaleString()) + suffix;
                        if (progress < 1) window.requestAnimationFrame(count);
                    }

                    window.requestAnimationFrame(count);
                });
                observer.disconnect();
            }, { threshold: 0.15 });
            statsObserver.observe(stats);
        }
    }

    var centerFinder = document.querySelector('.rs-center-finder');
    var centerSearch = document.querySelector('#rs-center-search-input');
    if (centerFinder && centerSearch) {
        var centerSearchForm = centerSearch.closest('form');
        var centerCards = Array.prototype.slice.call(centerFinder.querySelectorAll('.rs-center-card'));
        var centerStatus = centerFinder.querySelector('.rs-center-search-status');
        var noResults = centerFinder.querySelector('.rs-center-no-results');

        if (centerSearchForm) {
            centerSearchForm.addEventListener('submit', function (event) {
                event.preventDefault();
                var q = (centerSearch.value || '').trim();
                if (q) {
                    window.location.href = '<?php echo esc_url( home_url( "/centers/" ) ); ?>?q=' + encodeURIComponent(q);
                }
            });
        }

        function filterCenters() {
            var query = centerSearch.value.trim().toLowerCase();
            var visibleCount = 0;

            if (!query) {
                // Default state: display only the 4 default centers
                centerCards.forEach(function (card) {
                    var isDefault = card.getAttribute('data-default') === 'true';
                    card.hidden = !isDefault;
                });
                if (centerStatus) centerStatus.textContent = '';
                if (noResults) noResults.hidden = true;
                return;
            }

            // Filter across all 12 centers
            centerCards.forEach(function (card) {
                var name = (card.getAttribute('data-name') || '').toLowerCase();
                var slug = (card.getAttribute('data-slug') || '').toLowerCase();
                var text = card.textContent.toLowerCase();
                var extra = '';
                if (slug === 'kgnagar') extra = 'kempegowda nagar';
                if (slug === 'aksharam') extra = 'basavanagudi basavangudi';

                var matches = name.indexOf(query) !== -1 ||
                              slug.indexOf(query) !== -1 ||
                              text.indexOf(query) !== -1 ||
                              extra.indexOf(query) !== -1;

                card.hidden = !matches;
                if (matches) visibleCount += 1;
            });

            if (centerStatus) {
                centerStatus.textContent = visibleCount + ' center' + (visibleCount === 1 ? '' : 's') + ' found';
            }
            if (noResults) {
                noResults.hidden = (visibleCount !== 0);
            }
        }

        centerSearch.addEventListener('input', filterCenters);
        centerSearch.addEventListener('search', filterCenters);
        centerSearch.addEventListener('keyup', filterCenters);
    }

    document.querySelectorAll('.rs-activity-grid, .rs-gallery-grid').forEach(function (track) {
        var paused = false;
        var animationFrame;
        var lastTimestamp = 0;
        var speed = 0.055; /* px/ms — smooth, elegant auto-scroll */
        var position = 0;

        var resumeTimer = null;

        /* Disable snap & smooth BEFORE any animation so browser snap never fights scrollLeft */
        track.style.setProperty('scroll-behavior', 'auto', 'important');
        track.style.setProperty('scroll-snap-type', 'none', 'important');
        track.scrollLeft = 0;

        /* Clone cards to create seamless infinite loop (clone enough times so track never runs short) */
        var originals = Array.prototype.slice.call(track.children);
        if (originals.length > 0) {
            var passes = originals.length < 6 ? 2 : 1;
            for (var p = 0; p < passes; p++) {
                originals.forEach(function (card) {
                    var clone = card.cloneNode(true);
                    clone.classList.remove('rs-reveal', 'rs-sr', 'rs-sr-left', 'rs-sr-right');
                    clone.classList.add('is-visible', 'rs-sr-visible');
                    clone.style.removeProperty('--reveal-delay');
                    clone.style.opacity = '1';
                    clone.style.transform = 'none';
                    track.appendChild(clone);
                });
            }
        }

        /* Ensure all cards in the track are fully visible */
        Array.prototype.slice.call(track.children).forEach(function (card) {
            card.classList.remove('rs-reveal', 'rs-sr');
            card.classList.add('is-visible', 'rs-sr-visible');
            card.style.opacity = '1';
        });

        function cardStep() {
            var card = track.firstElementChild;
            if (!card) return 0;
            var w = card.offsetWidth; /* offsetWidth is reliable even in flex containers */
            var gap = parseFloat(getComputedStyle(track).gap || getComputedStyle(track).columnGap || '0');
            return w + gap;
        }

        function animate(timestamp) {
            if (!document.contains(track)) return;
            var elapsed = lastTimestamp ? Math.min(timestamp - lastTimestamp, 40) : 0;
            lastTimestamp = timestamp;

            if (!paused) {
                position += elapsed * speed;
                track.scrollLeft = position;
                var step = cardStep();
                var firstCard = track.firstElementChild;
                if (firstCard && step > 0 && position >= step) {
                    track.appendChild(firstCard);
                    position -= step;
                    track.scrollLeft = position;
                }
            }

            animationFrame = window.requestAnimationFrame(animate);
        }

        function pause() {
            if (resumeTimer) {
                clearTimeout(resumeTimer);
                resumeTimer = null;
            }
            paused = true;
        }
        function resumeImmediate() {
            if (resumeTimer) {
                clearTimeout(resumeTimer);
                resumeTimer = null;
            }
            position = track.scrollLeft;
            lastTimestamp = 0;
            paused = false;
        }
        function resumeDelayed() {
            if (resumeTimer) clearTimeout(resumeTimer);
            resumeTimer = setTimeout(function () {
                position = track.scrollLeft;
                lastTimestamp = 0;
                paused = false;
            }, 1100);
        }

        track.addEventListener('mouseenter', pause);
        track.addEventListener('mouseleave', resumeImmediate);
        track.addEventListener('touchstart', pause, { passive: true });
        track.addEventListener('touchend', resumeDelayed, { passive: true });
        track.addEventListener('touchcancel', resumeDelayed, { passive: true });
        track.addEventListener('scroll', function () {
            if (paused) {
                position = track.scrollLeft;
            }
        }, { passive: true });

        animationFrame = window.requestAnimationFrame(animate);
        window.addEventListener('beforeunload', function () { window.cancelAnimationFrame(animationFrame); }, { once: true });
    });
});
</script>

<main class="rs-homepage">

    <?php get_template_part('template-parts/home/hero'); ?>
    <?php get_template_part('template-parts/home/homepage-sections'); ?>

</main>

<?php get_footer(); ?>

