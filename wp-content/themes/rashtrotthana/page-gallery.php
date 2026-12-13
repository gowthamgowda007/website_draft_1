<?php
/**
 * Template Name: Gallery Page
 * Description: Redesigned Gallery page matching Home, Activities, Centers, and Events pages.
 *              Features event-wise photo and video categorization with interactive event viewer.
 */

get_header();

// Event-wise photo galleries — fetched dynamically from rs_get_gallery_albums()
$gallery_events = rs_get_gallery_albums();
?>

<style>
/* ============================================================
   Rashtrotthana Gallery Page Design System
   Matches Home, Activities, Centers & Events Pages
   ============================================================ */
:root {
    --color-maroon: #404E3B;
    --color-maroon-dark: #2e382b;
    --color-saffron: #7B9669;
    --color-gold: #BAC8B1;
    --color-cream: transparent;
    --color-sand: #E6E6E6;
    --color-text: #263124;
    --color-text-muted: #5e6b5a;
}

/* Base Page Wrapper */
.rs-gallery-page {
    background: transparent !important;
    background-image: none !important;
    position: relative;
    isolation: isolate;
    color: var(--color-text);
    font-family: 'Poppins', sans-serif !important;
    min-height: 100vh;
    padding-bottom: 3.5rem;
}

.rs-gallery-page::before,
.rs-gallery-page::after {
    display: none !important;
}

.rs-gallery-page * {
    font-family: 'Poppins', sans-serif !important;
    box-sizing: border-box;
}

/* Ambient Floating Glow Orbs */
.rs-gallery-page::before,
.rs-gallery-page::after {
    position: absolute;
    z-index: -1;
    display: block;
    width: 28rem;
    height: 28rem;
    border-radius: 50%;
    content: "";
    filter: blur(14px);
    opacity: .75;
    pointer-events: none;
}

.rs-gallery-page::before {
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 0;
    background:
        radial-gradient(circle at 8% 10%, rgba(186, 200, 177, .18), transparent 26rem),
        radial-gradient(circle at 92% 16%, rgba(123, 150, 105, .14), transparent 30rem);
    filter: none;
    opacity: 1;
}

.rs-gallery-page::after {
    top: 55rem;
    right: -15rem;
    background: radial-gradient(circle, rgba(186, 200, 177, .24), transparent 68%);
    animation: rsg-atmosphere-pulse 5s ease-in-out infinite alternate;
}

@keyframes rs-nature-drift {
    0%   { background-position: center top, 48% top; }
    100% { background-position: center top, 52% top; }
}

@keyframes rsg-atmosphere-pulse {
    0%   { opacity: .28; transform: scale(.96); }
    100% { opacity: .6;  transform: scale(1.08); }
}

@media (prefers-reduced-motion: reduce) {
    .rs-gallery-page {
    background: transparent !important;
    background-image: none !important;

}
    .rs-gallery-page::after { animation: none; }
}

/* Side Margins: Matching Home, Centers, and Events pages exactly */
.rs-gallery-page .rs-container {
    width: 100%;
    max-width: 100%;
    margin-inline: 0;
    box-sizing: border-box;
    position: relative;
    z-index: 2;
}

/* ============================================================
   Page Header Section (Replacing the old bulky Hero)
   ============================================================ */
.rs-gallery-header-section {
    padding: 3.5rem 0 2.25rem;
    text-align: center;
}

.rs-gallery-title-block {
    max-width: 820px;
    margin: 0 auto;
}

.rs-gallery-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    margin-bottom: .85rem;
    padding: .35rem .95rem;
    border: 1px solid rgba(64, 78, 59, .18);
    border-radius: 999px;
    background: rgba(245, 246, 244, .85);
    box-shadow: 0 4px 14px rgba(64, 78, 59, .06);
    color: var(--color-maroon);
    font-size: .82rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
}

.rs-gallery-eyebrow-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--color-saffron);
    box-shadow: 0 0 10px rgba(123, 150, 105, .8);
    animation: rsg-dot-blink 1.8s ease-in-out infinite;
}

@keyframes rsg-dot-blink {
    0%, 100% { transform: scale(1); opacity: 1; }
    50%      { transform: scale(1.35); opacity: .6; }
}

.rs-gallery-page-title {
    margin: 0 0 1rem;
    color: #404E3B;
    font-size: clamp(2.3rem, 4vw, 3.4rem);
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -.02em;
}

.rs-gallery-page-title em {
    font-style: normal;
    color: var(--color-maroon);
    background: linear-gradient(135deg, var(--color-maroon), var(--color-saffron));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.rs-gallery-page-subtitle {
    margin: 0 auto 2.25rem;
    max-width: 680px;
    color: #67574c;
    font-size: clamp(1rem, 1.25vw, 1.12rem);
    line-height: 1.65;
}

/* Number Cards / Stat Pills (Clean typography without icons, matching Events page) */
.rs-gallery-stats-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 1.15rem;
    margin-bottom: 2.25rem;
}

.rs-gallery-stat-pill {
    display: inline-flex;
    align-items: center;
    gap: .65rem;
    padding: .65rem 1.45rem;
    border: 1px solid rgba(255, 255, 255, .85);
    border-radius: 999px;
    background: rgba(255, 255, 255, .75);
    box-shadow: 0 6px 20px rgba(64, 78, 59, .06);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    color: #404E3B;
}

.rs-gallery-stat-pill strong {
    color: var(--color-maroon);
    font-size: 1.4rem;
    font-weight: 800;
    line-height: 1;
}

.rs-gallery-stat-pill span {
    color: #67574c;
    font-size: .88rem;
    font-weight: 600;
}

/* ============================================================
   Section Headers
   ============================================================ */
.rs-gallery-section {
    padding: 2.25rem 0 3.25rem;
    position: relative;
}

.rs-gallery-section-header {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 2rem;
}

.rs-gallery-section-header h2 {
    position: relative;
    margin: 0;
    color: #404E3B;
    font-size: clamp(1.85rem, 3vw, 2.5rem);
    font-weight: 800;
    line-height: 1.2;
    letter-spacing: -.015em;
}

.rs-gallery-section-header h2 em {
    font-style: normal;
    color: var(--color-maroon);
    background: linear-gradient(135deg, var(--color-maroon), var(--color-saffron));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.rs-gallery-section-header h2::after {
    content: "";
    display: block;
    width: 48px;
    height: 4px;
    margin-top: .65rem;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--color-maroon), var(--color-saffron));
}

.rs-gallery-section-desc {
    max-width: 600px;
    margin: .4rem 0 0;
    color: #67574c;
    font-size: .92rem;
    line-height: 1.55;
}

/* ============================================================
   Event Album Showcase Grid (The Event-Wise Categorization)
   ============================================================ */
.rs-event-albums-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.75rem;
}

.rs-event-album-card {
    position: relative;
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 490px;
    border: 1px solid rgba(64, 78, 59, .13) !important;
    border-radius: 1.25rem;
    background: rgba(245, 246, 244, .75);
    box-shadow: 0 14px 34px rgba(64, 78, 59, .08), inset 0 1px 0 rgba(255, 255, 255, .9);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    overflow: hidden;
    cursor: pointer;
    transition: transform 260ms cubic-bezier(.2,.8,.2,1), box-shadow 260ms ease, border-color 260ms ease;
    text-align: left;
}

.rs-event-album-card::after {
    position: absolute;
    top: 0;
    right: 1.2rem;
    width: 4rem;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--color-gold), transparent);
    box-shadow: 0 0 12px rgba(186, 200, 177, .8);
    content: "";
}

.rs-event-album-card:hover {
    transform: translateY(-7px);
    border-color: rgba(123, 150, 105, .48) !important;
    box-shadow: 0 24px 44px rgba(64, 78, 59, .16), 0 0 20px rgba(186, 200, 177, .14), inset 0 1px 0 #fff;
}

.rs-album-media {
    position: relative;
    width: 100%;
    height: 220px;
    overflow: hidden;
    background: var(--color-sand);
}

.rs-album-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 450ms cubic-bezier(.2,.8,.2,1), filter 450ms ease;
}

.rs-event-album-card:hover .rs-album-media img {
    transform: scale(1.08);
}

/* Floating Badges on Album Cover */
.rs-album-count-badge {
    position: absolute;
    bottom: .9rem;
    left: .9rem;
    z-index: 2;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .35rem .75rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, .92);
    border: 1px solid rgba(64, 78, 59, .15);
    box-shadow: 0 4px 12px rgba(64, 78, 59, .15);
    color: #404E3B;
    font-size: .74rem;
    font-weight: 700;
}

.rs-album-count-badge svg {
    width: 14px;
    height: 14px;
    stroke: var(--color-maroon);
    stroke-width: 2.2;
    fill: none;
}

/* Album Card Body */
.rs-album-body {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    padding: 1.35rem 1.4rem;
}

.rs-album-meta-row {
    display: flex;
    align-items: center;
    gap: .85rem;
    font-size: .8rem;
    color: #756a61;
    margin-bottom: .6rem;
}

.rs-album-meta-row span {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
}

.rs-album-meta-row svg {
    width: 14px;
    height: 14px;
    stroke: var(--color-maroon);
    stroke-width: 2;
    fill: none;
}

.rs-album-title {
    margin: 0 0 .55rem;
    color: #404E3B;
    font-size: 1.18rem;
    font-weight: 700;
    line-height: 1.32;
    transition: color 180ms ease;
}

.rs-event-album-card:hover .rs-album-title {
    color: var(--color-maroon);
}

.rs-album-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: auto;
    padding-top: .9rem;
    border-top: 1px solid rgba(64, 78, 59, .1);
}

.rs-view-album-btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .45rem 1.15rem;
    border-radius: 999px;
    background: #7B9669;
    border: 1px solid #7B9669;
    color: #fff;
    font-size: .82rem;
    font-weight: 700;
    box-shadow: 0 6px 16px rgba(64, 78, 59, .25);
    transition: all 180ms ease;
}

.rs-event-album-card:hover .rs-view-album-btn {
    background: #404E3B;
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(64, 78, 59, .38);
}

.rs-view-hint {
    font-size: .78rem;
    color: var(--color-saffron);
    font-weight: 600;
}

/* ============================================================
   Interactive Event Media Viewer (Revealed on Click)
   ============================================================ */
.rs-event-media-hub {
    display: none !important;
    margin-bottom: 3.5rem;
    padding: 2.25rem 2.25rem 2.5rem;
    border: 1px solid rgba(64, 78, 59, .18);
    border-radius: 1.45rem;
    background: rgba(245, 246, 244, .92);
    box-shadow: 0 18px 45px rgba(64, 78, 59, .12), inset 0 1px 0 rgba(255, 255, 255, .95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    animation: rsg-fade-up 350ms cubic-bezier(.2,.8,.2,1);
}

.rs-event-media-hub.is-active {
    display: block !important;
}

@keyframes rsg-fade-up {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
}

.rs-hub-top-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1.75rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid rgba(64, 78, 59, .14);
}

.rs-hub-back-btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .5rem 1.15rem;
    border-radius: 999px;
    border: 1px solid rgba(64, 78, 59, .22);
    background: #fff;
    color: var(--color-maroon);
    font-size: .82rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 180ms ease;
}

.rs-hub-back-btn:hover {
    background: var(--color-maroon);
    color: #fff;
    box-shadow: 0 4px 14px rgba(64, 78, 59, .24);
}

.rs-hub-event-switcher {
    display: flex;
    align-items: center;
    gap: .65rem;
}

.rs-hub-event-switcher label {
    font-size: .84rem;
    font-weight: 600;
    color: #404E3B;
}

.rs-hub-select {
    height: 2.35rem;
    padding: 0 2rem 0 .95rem;
    border: 1px solid rgba(64, 78, 59, .2);
    border-radius: .6rem;
    background: rgba(255, 255, 255, .95) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238F171D' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right .75rem center;
    color: #404E3B;
    font-family: 'Poppins', sans-serif;
    font-size: .82rem;
    font-weight: 600;
    outline: none;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
}

.rs-hub-header-info {
    margin-bottom: 2rem;
}

.rs-hub-title {
    margin: 0 0 .5rem;
    font-size: clamp(1.6rem, 2.8vw, 2.2rem);
    font-weight: 800;
    color: #404E3B;
}

.rs-hub-meta-pills {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .75rem;
    margin-bottom: .85rem;
}

.rs-hub-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .3rem .75rem;
    border-radius: 999px;
    background: #fff0d8;
    color: #7B9669;
    font-size: .76rem;
    font-weight: 600;
}

.rs-hub-meta-pill svg {
    width: 14px;
    height: 14px;
    stroke: currentColor;
    stroke-width: 2.2;
    fill: none;
}

.rs-hub-desc {
    margin: 0;
    max-width: 820px;
    color: #67574c;
    font-size: .94rem;
    line-height: 1.6;
}

/* Hub Type Filters (All, Photos, Videos) */
.rs-hub-type-tabs {
    display: flex;
    align-items: center;
    gap: .5rem;
    margin-bottom: 1.75rem;
}

.rs-hub-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .45rem 1.15rem;
    border-radius: 999px;
    border: 1px solid rgba(64, 78, 59, .15);
    background: rgba(255, 255, 255, .7);
    color: #67574c;
    font-size: .82rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 180ms ease;
}

.rs-hub-tab-btn.is-active {
    background: var(--color-maroon);
    color: #fff;
    border-color: var(--color-maroon);
    box-shadow: 0 4px 12px rgba(64, 78, 59, .25);
}

/* Hub Media Grid (Both Photos and Videos) */
.rs-hub-media-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.35rem;
}

.rs-hub-media-card {
    position: relative;
    border-radius: 1.1rem;
    overflow: hidden;
    background: #fff;
    border: 1px solid rgba(64, 78, 59, .14);
    box-shadow: 0 8px 22px rgba(64, 78, 59, .06);
    cursor: pointer;
    transition: transform 220ms ease, box-shadow 220ms ease, border-color 220ms ease;
    display: flex;
    flex-direction: column;
}

.rs-hub-media-card:hover {
    transform: translateY(-5px);
    border-color: var(--color-saffron);
    box-shadow: 0 16px 32px rgba(64, 78, 59, .14);
}

.rs-hub-thumb-wrap {
    position: relative;
    width: 100%;
    height: 190px;
    overflow: hidden;
    background: var(--color-sand);
}

.rs-hub-thumb-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 380ms ease;
}

.rs-hub-media-card:hover .rs-hub-thumb-wrap img {
    transform: scale(1.07);
}

/* Media Card Play / Zoom Icon Badge */
.rs-hub-play-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(42, 20, 15, .28);
    transition: background 200ms ease;
}

.rs-hub-media-card:hover .rs-hub-play-overlay {
    background: rgba(42, 20, 15, .15);
}

.rs-hub-play-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .94);
    color: var(--color-maroon);
    box-shadow: 0 6px 18px rgba(0, 0, 0, .25);
    transition: transform 200ms ease, background 200ms ease;
}

.rs-hub-media-card:hover .rs-hub-play-btn {
    transform: scale(1.15);
    background: var(--color-maroon);
    color: #fff;
}

.rs-hub-play-btn svg {
    width: 22px;
    height: 22px;
    fill: currentColor;
    margin-left: 2px;
}

.rs-hub-zoom-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .92);
    color: var(--color-maroon);
    opacity: 0;
    transform: scale(.85);
    box-shadow: 0 6px 16px rgba(0, 0, 0, .2);
    transition: all 200ms ease;
}

.rs-hub-media-card:hover .rs-hub-zoom-btn {
    opacity: 1;
    transform: scale(1);
}

.rs-hub-zoom-btn svg {
    width: 20px;
    height: 20px;
    stroke: currentColor;
    stroke-width: 2.2;
    fill: none;
}

.rs-hub-duration-badge {
    position: absolute;
    top: .75rem;
    right: .75rem;
    padding: .2rem .55rem;
    border-radius: 4px;
    background: rgba(20, 12, 10, .85);
    color: #fff;
    font-size: .7rem;
    font-weight: 700;
}

.rs-hub-type-tag {
    position: absolute;
    top: .75rem;
    left: .75rem;
    padding: .2rem .6rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, .92);
    color: var(--color-maroon);
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.rs-hub-card-body {
    padding: .95rem 1.15rem;
}

.rs-hub-card-title {
    margin: 0 0 .25rem;
    font-size: .94rem;
    font-weight: 700;
    color: #404E3B;
    line-height: 1.35;
}

.rs-hub-card-caption {
    margin: 0;
    font-size: .78rem;
    color: #79695f;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* ============================================================
   Stay Connected Newsletter Banner
   ============================================================ */
.rs-gallery-subscribe-banner {
    margin-top: 2rem;
    padding: 2.25rem 2.5rem;
    border: 1px solid rgba(64, 78, 59, .15);
    border-radius: 1.35rem;
    background: linear-gradient(135deg, rgba(255, 240, 218, .92), rgba(255, 250, 242, .92));
    box-shadow: 0 14px 34px rgba(64, 78, 59, .08), inset 0 1px 0 #fff;
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
}

.rs-sub-content {
    display: flex;
    align-items: center;
    gap: 1.25rem;
}

.rs-sub-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: rgba(123, 150, 105, .12);
    border: 1px solid rgba(123, 150, 105, .25);
    color: var(--color-saffron);
    flex-shrink: 0;
}

.rs-sub-icon svg {
    width: 28px;
    height: 28px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
}

.rs-sub-text strong {
    display: block;
    font-size: 1.25rem;
    font-weight: 800;
    color: #404E3B;
    margin-bottom: .25rem;
}

.rs-sub-text p {
    margin: 0;
    font-size: .9rem;
    color: #67574c;
    line-height: 1.45;
}

.rs-sub-form {
    display: flex;
    align-items: center;
    gap: .65rem;
    flex-shrink: 0;
    min-width: 340px;
}

.rs-sub-form input {
    flex: 1;
    height: 2.75rem;
    padding: 0 1.15rem;
    border: 1px solid rgba(64, 78, 59, .22);
    border-radius: 999px;
    background: #fff;
    font-size: .85rem;
    outline: none;
}

.rs-sub-form input:focus {
    border-color: var(--color-maroon);
    box-shadow: 0 0 0 3px rgba(64, 78, 59, .14);
}

.rs-sub-form button {
    height: 2.75rem;
    padding: 0 1.4rem;
    border-radius: 999px;
    border: 0;
    background: var(--color-maroon);
    color: #fff;
    font-size: .84rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(64, 78, 59, .25);
    transition: all 180ms ease;
    white-space: nowrap;
}

.rs-sub-form button:hover {
    background: #2e382b;
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(64, 78, 59, .35);
}

/* ============================================================
   Full-Screen Lightbox Modal for Photos & Videos
   ============================================================ */
.rs-gallery-lightbox {
    position: fixed;
    inset: 0;
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
}

.rs-gallery-lightbox.is-open {
    display: flex;
}

.rs-lightbox-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(22, 10, 8, .88);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}

.rs-lightbox-panel {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    max-width: 960px;
    width: 100%;
    max-height: 92vh;
    border-radius: 1.25rem;
    background: rgba(245, 246, 244, .98);
    box-shadow: 0 25px 60px rgba(0, 0, 0, .45);
    overflow: hidden;
    animation: rsg-modal-in 240ms cubic-bezier(.2,.8,.2,1);
}

@keyframes rsg-modal-in {
    from { opacity: 0; transform: scale(.95); }
    to   { opacity: 1; transform: scale(1); }
}

.rs-lightbox-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .85rem 1.4rem;
    border-bottom: 1px solid rgba(64, 78, 59, .12);
    background: rgba(255, 255, 255, .8);
}

.rs-lightbox-header h4 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    color: #404E3B;
}

.rs-lightbox-close-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 0;
    background: rgba(64, 78, 59, .1);
    color: var(--color-maroon);
    font-size: 1.3rem;
    line-height: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 160ms ease;
}

.rs-lightbox-close-btn:hover {
    background: var(--color-maroon);
    color: #fff;
}

.rs-lightbox-stage {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #0f0806;
    min-height: 380px;
    max-height: 65vh;
    overflow: hidden;
}

.rs-lightbox-media-container {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.rs-lightbox-media-container img {
    max-width: 100%;
    max-height: 65vh;
    object-fit: contain;
}

.rs-lightbox-media-container iframe {
    width: 100%;
    height: 520px;
    max-height: 65vh;
    border: 0;
}

.rs-lightbox-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 46px;
    height: 46px;
    border-radius: 50%;
    border: 0;
    background: rgba(255, 255, 255, .85);
    color: var(--color-maroon);
    font-size: 1.6rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(0, 0, 0, .3);
    transition: all 180ms ease;
    z-index: 5;
}

.rs-lightbox-nav-btn:hover {
    background: var(--color-maroon);
    color: #fff;
    transform: translateY(-50%) scale(1.1);
}

.rs-lightbox-nav-prev {
    left: 1rem;
}

.rs-lightbox-nav-next {
    right: 1rem;
}

.rs-lightbox-footer {
    padding: .95rem 1.4rem;
    background: #fff;
    border-top: 1px solid rgba(64, 78, 59, .1);
}

.rs-lightbox-caption {
    margin: 0;
    font-size: .88rem;
    color: #67574c;
    line-height: 1.5;
}

/* ============================================================
   Responsive Layout Media Queries
   ============================================================ */
@media (max-width: 1120px) {
    .rs-event-albums-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .rs-hub-media-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .rs-gallery-header-section {
        padding: 2.25rem 0 1.25rem;
    }
    .rs-gallery-page-title {
        font-size: clamp(1.85rem, 6.8vw, 2.4rem);
    }
    .rs-event-albums-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    .rs-hub-media-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 10px !important;
    }
    .rs-hub-media-item {
        border-radius: 12px;
    }
    .rs-gallery-subscribe-banner {
        flex-direction: column;
        text-align: center;
        padding: 1.5rem 1.25rem;
    }
    .rs-sub-content {
        flex-direction: column;
    }
    .rs-sub-form {
        width: 100%;
        min-width: 0;
        flex-direction: column;
    }
    .rs-sub-form button {
        width: 100%;
    }
    .rs-event-media-hub {
        padding: 1.15rem;
        border-radius: 18px;
    }
}
</style>

<main class="rs-gallery-page" id="main-content">
    <header class="rs-gallery-header-section" aria-labelledby="gallery-page-heading">
        <div class="rs-container">
            <div class="rs-gallery-title-block">
                <div class="rs-gallery-eyebrow">
                    <span class="rs-gallery-eyebrow-dot" aria-hidden="true"></span>
                    <span>COMMUNITY GALLERY</span>
                </div>
                <h1 id="gallery-page-heading" class="rs-gallery-page-title">Moments of <em>Serenity &amp; Practice</em></h1>
                <p class="rs-gallery-page-subtitle">
                    Explore celebrations, workshops, and daily yoga gatherings across our Bengaluru centers.
                </p>
            </div>
        </div>
    </header>

    <!-- Main Event Galleries Showcase Section -->
    <section class="rs-gallery-section" id="event-albums-section">
        <div class="rs-container">
            <!-- Interactive Event Photo Viewer (Revealed when an Event Card is clicked) -->
            <div class="rs-event-media-hub" id="rs-event-media-hub" role="region" aria-label="Event Photo Viewer">
                <div class="rs-hub-top-bar">
                    <button type="button" class="rs-hub-back-btn" id="rs-hub-back-btn">
                        <span aria-hidden="true">&larr;</span>
                        <span>Back to All Galleries</span>
                    </button>

                    <?php if ( count( $gallery_events ) > 1 ) : ?>
                    <div class="rs-hub-event-switcher">
                        <label for="rs-hub-select-dropdown">Switch Event:</label>
                        <select id="rs-hub-select-dropdown" class="rs-hub-select">
                            <?php foreach ( $gallery_events as $ev ) : ?>
                                <option value="<?php echo esc_attr( $ev['id'] ); ?>"><?php echo esc_html( $ev['title'] ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Hub Header Details (Event Name, Date, Photo Count only) -->
                <div class="rs-hub-header-info">
                    <h2 class="rs-hub-title" id="rs-hub-active-title">Event Title</h2>
                    <div class="rs-hub-meta-pills">
                        <span class="rs-hub-meta-pill" id="rs-hub-active-date">
                            <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            <span>Date</span>
                        </span>
                        <span class="rs-hub-meta-pill" id="rs-hub-active-count">
                            <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                            <span>0 Photos</span>
                        </span>
                    </div>
                </div>

                <!-- Responsive Photo Grid for Selected Event -->
                <div class="rs-hub-media-grid" id="rs-hub-media-grid"></div>
            </div>

            <div class="rs-gallery-section-header">
                <div>
                    <h2>Event <em>Photo Galleries</em></h2>
                </div>
            </div>

            <?php if ( empty( $gallery_events ) ) : ?>
                <div style="text-align:center; padding:3.5rem 1.5rem; background:rgba(255,255,255,0.72); border:1px dashed rgba(64,78,59,0.28); border-radius:18px;">
                    <p style="margin:0; font-size:1.1rem; font-weight:600; color:#404E3B;">No event photo galleries are available right now.</p>
                </div>
            <?php else : ?>
            <div class="rs-event-albums-grid" id="rs-event-albums-grid">
                <?php foreach ( $gallery_events as $event ) :
                    $photo_count = isset( $event['photo_count'] ) ? (int) $event['photo_count'] : count( $event['photos'] );
                ?>
                    <article class="rs-event-album-card"
                             data-event-id="<?php echo esc_attr( $event['id'] ); ?>"
                             tabindex="0"
                             role="button"
                             aria-label="View photos for <?php echo esc_attr( $event['title'] ); ?>">

                        <div class="rs-album-media">
                            <img src="<?php echo esc_url( $event['cover_image'] ); ?>" alt="<?php echo esc_attr( $event['title'] ); ?>" loading="lazy">
                            <span class="rs-album-count-badge">
                                <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                                <span><?php echo esc_html( $photo_count . ' ' . ( $photo_count === 1 ? 'Photo' : 'Photos' ) ); ?></span>
                            </span>
                        </div>

                        <div class="rs-album-body">
                            <div class="rs-album-meta-row">
                                <span>
                                    <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                    <?php echo esc_html( $event['date'] ); ?>
                                </span>
                            </div>

                            <h3 class="rs-album-title"><?php echo esc_html( $event['title'] ); ?></h3>

                            <div class="rs-album-footer">
                                <span class="rs-view-album-btn">
                                    <span>View Photos</span> &rarr;
                                </span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<!-- Full-Screen Interactive Lightbox Modal -->
<div class="rs-gallery-lightbox" id="rs-gallery-lightbox" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Full Screen Photo Viewer">
    <div class="rs-lightbox-backdrop" id="rs-lightbox-backdrop"></div>
    <div class="rs-lightbox-panel">
        <div class="rs-lightbox-header">
            <h4 id="rs-lightbox-title">Event Photo</h4>
            <button type="button" class="rs-lightbox-close-btn" id="rs-lightbox-close-btn" aria-label="Close photo viewer">&times;</button>
        </div>

        <div class="rs-lightbox-stage">
            <button type="button" class="rs-lightbox-nav-btn rs-lightbox-nav-prev" id="rs-lightbox-prev-btn" aria-label="Previous photo">&#8249;</button>

            <div class="rs-lightbox-media-container" id="rs-lightbox-media-container"></div>

            <button type="button" class="rs-lightbox-nav-btn rs-lightbox-nav-next" id="rs-lightbox-nav-next-btn" aria-label="Next photo">&#8250;</button>
        </div>

        <div class="rs-lightbox-footer">
            <p class="rs-lightbox-caption" id="rs-lightbox-caption">1 / 1</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var galleryEvents = <?php echo wp_json_encode( $gallery_events ); ?>;

    var hubSection        = document.getElementById('rs-event-media-hub');
    var hubBackBtn        = document.getElementById('rs-hub-back-btn');
    var hubSelectDropdown = document.getElementById('rs-hub-select-dropdown');
    var hubTitle          = document.getElementById('rs-hub-active-title');
    var hubDate           = document.getElementById('rs-hub-active-date');
    var hubCount          = document.getElementById('rs-hub-active-count');
    var hubGrid           = document.getElementById('rs-hub-media-grid');

    var currentEvent = null;

    // Lightbox references
    var lightbox         = document.getElementById('rs-gallery-lightbox');
    var lightboxBackdrop = document.getElementById('rs-lightbox-backdrop');
    var lightboxCloseBtn = document.getElementById('rs-lightbox-close-btn');
    var lightboxMedia    = document.getElementById('rs-lightbox-media-container');
    var lightboxTitle    = document.getElementById('rs-lightbox-title');
    var lightboxCaption  = document.getElementById('rs-lightbox-caption');
    var lightboxPrev     = document.getElementById('rs-lightbox-prev-btn');
    var lightboxNext     = document.getElementById('rs-lightbox-nav-next-btn');

    var currentPhotosQueue = [];
    var currentPhotoIndex  = 0;

    function escStr(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function openEventHub(eventId) {
        var foundEvent = galleryEvents.find(function (ev) {
            return ev.id === eventId;
        });
        if (!foundEvent) return;
        currentEvent = foundEvent;

        var photos = Array.isArray(currentEvent.photos) ? currentEvent.photos : [];
        var cnt = photos.length;

        if (hubTitle) hubTitle.textContent = currentEvent.title || '';
        if (hubDate) {
            hubDate.innerHTML = '<svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg> <span>' + escStr(currentEvent.date || '') + '</span>';
        }
        if (hubCount) {
            hubCount.innerHTML = '<svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg> <span>' + cnt + ' ' + (cnt === 1 ? 'Photo' : 'Photos') + '</span>';
        }
        if (hubSelectDropdown) {
            hubSelectDropdown.value = currentEvent.id;
        }

        renderHubPhotos(photos);

        if (hubSection) {
            hubSection.classList.add('is-active');
            hubSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function renderHubPhotos(photos) {
        if (!hubGrid) return;
        hubGrid.innerHTML = '';
        currentPhotosQueue = photos.map(function (photo) {
            return {
                title: photo.title || (currentEvent ? currentEvent.title : 'Photo'),
                url: photo.url
            };
        });

        if (!currentPhotosQueue.length) {
            hubGrid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:2.5rem; color:#5e6b5a; background:rgba(255,255,255,0.65); border-radius:14px;">No photos have been added to this gallery yet.</div>';
            return;
        }

        currentPhotosQueue.forEach(function (item, index) {
            var card = document.createElement('div');
            card.className = 'rs-hub-media-card';
            card.tabIndex = 0;
            card.setAttribute('role', 'button');
            card.setAttribute('aria-label', 'View photo: ' + item.title);

            card.innerHTML =
                '<div class="rs-hub-thumb-wrap" style="aspect-ratio:4/3;">' +
                    '<img src="' + escStr(item.url) + '" alt="' + escStr(item.title) + '" loading="lazy" style="width:100%; height:100%; object-fit:cover; display:block;">' +
                    '<div class="rs-hub-play-overlay"><div class="rs-hub-zoom-btn"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" x2="16.65" y1="21" y2="16.65"/><line x1="11" x2="11" y1="8" y2="14"/><line x1="8" x2="14" y1="11" y2="11"/></svg></div></div>' +
                '</div>';

            card.addEventListener('click', function () {
                openLightbox(index);
            });
            card.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openLightbox(index);
                }
            });

            hubGrid.appendChild(card);
        });
    }

    document.querySelectorAll('.rs-event-album-card').forEach(function (card) {
        var eventId = card.dataset.eventId;
        card.addEventListener('click', function () {
            openEventHub(eventId);
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openEventHub(eventId);
            }
        });
    });

    if (hubBackBtn) {
        hubBackBtn.addEventListener('click', function () {
            if (hubSection) hubSection.classList.remove('is-active');
            var albumsGrid = document.getElementById('event-albums-section');
            if (albumsGrid) albumsGrid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    if (hubSelectDropdown) {
        hubSelectDropdown.addEventListener('change', function () {
            openEventHub(this.value);
        });
    }

    function openLightbox(index) {
        if (!currentPhotosQueue || currentPhotosQueue.length === 0 || !lightbox) return;
        currentPhotoIndex = (index + currentPhotosQueue.length) % currentPhotosQueue.length;
        renderLightboxItem();
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function renderLightboxItem() {
        var item = currentPhotosQueue[currentPhotoIndex];
        if (!item) return;

        if (lightboxTitle) lightboxTitle.textContent = currentEvent ? currentEvent.title : (item.title || 'Photo');
        if (lightboxCaption) lightboxCaption.textContent = (currentPhotoIndex + 1) + ' / ' + currentPhotosQueue.length + (currentEvent && currentEvent.date ? ' • ' + currentEvent.date : '');
        if (lightboxMedia) lightboxMedia.innerHTML = '<img src="' + escStr(item.url) + '" alt="' + escStr(item.title) + '">';

        var hasMultiple = currentPhotosQueue.length > 1;
        if (lightboxPrev) lightboxPrev.style.display = hasMultiple ? 'flex' : 'none';
        if (lightboxNext) lightboxNext.style.display = hasMultiple ? 'flex' : 'none';
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        if (lightboxMedia) lightboxMedia.innerHTML = '';
        document.body.style.overflow = '';
    }

    if (lightboxCloseBtn) lightboxCloseBtn.addEventListener('click', closeLightbox);
    if (lightboxBackdrop) lightboxBackdrop.addEventListener('click', closeLightbox);
    if (lightboxNext) lightboxNext.addEventListener('click', function () { openLightbox(currentPhotoIndex + 1); });
    if (lightboxPrev) lightboxPrev.addEventListener('click', function () { openLightbox(currentPhotoIndex - 1); });

    document.addEventListener('keydown', function (e) {
        if (!lightbox || !lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowRight') openLightbox(currentPhotoIndex + 1);
        if (e.key === 'ArrowLeft') openLightbox(currentPhotoIndex - 1);
    });
});
</script>

<?php get_footer(); ?>
