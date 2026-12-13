<?php
/**
 * Template Name: Contact Us Page
 * Description: Redesigned Contact Us page matching Home, Activities, Centers, and Events pages.
 */

get_header();

// Contact page data — loaded from data/contact-data.php.
// KG Nagar Center Details for Contact Us
$all_centers_list = rs_get_centers();
$kg_nagar_center = null;
foreach ( $all_centers_list as $c ) {
    if ( $c['id'] === 'kg-nagar' || strpos( strtolower($c['name']), 'kg' ) !== false ) {
        $kg_nagar_center = $c;
        break;
    }
}
if ( ! $kg_nagar_center ) {
    $kg_nagar_center = array(
        'id'      => 'kg-nagar',
        'name'    => 'KG Nagar',
        'area'    => 'KG Nagar',
        'address' => 'Keshavashilpa, Kempegowda Nagar, Bengaluru – 560004',
        'phone'   => '9482834425',
        'email'   => 'info@rashtrotthana.org',
        'lat'     => 12.9488,
        'lng'     => 77.5637,
        'image'   => get_template_directory_uri() . '/assets/images/client/18-01-25-suggi-sambhrama-kolata-in-rysri-kg-nagar-1-.jpg',
    );
}

$faqs_dataset     = rs_get_faqs();

// Default variables for the contact bar
$contact_phone    = !empty($kg_nagar_center['phone']) ? $kg_nagar_center['phone'] : '9482834425';
$contact_email    = !empty($kg_nagar_center['email']) ? $kg_nagar_center['email'] : 'info@rashtrotthana.org';
$contact_address  = !empty($kg_nagar_center['address']) ? $kg_nagar_center['address'] : 'Keshavashilpa, Kempegowda Nagar, Bengaluru – 560004';
$contact_whatsapp = function_exists('get_field') ? (get_field('ry_whatsapp_number', 'option') ?: '+91 96060 44453') : '+91 96060 44453';
?>

<!-- Leaflet CSS & JS for Interactive Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<style>
/* ============================================================
   Rashtrotthana Contact Page Design System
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

/* Base Page Wrapper with Animated Nature Atmosphere */
.rs-contact-page::before, .rs-contact-page::after { display: none !important; }

.rs-contact-page {
    background: transparent !important;
    background-image: none !important;
    position: relative;
    isolation: isolate;
    overflow-x: hidden;
    color: var(--color-text);
    font-family: 'Poppins', sans-serif !important;
    padding-bottom: 3.5rem;
}

.rs-contact-page * {
    font-family: 'Poppins', sans-serif !important;
    box-sizing: border-box;
}

/* Ambient Floating Glow Orbs */
.rs-contact-page::before,
.rs-contact-page::after {
    content: "";
    position: absolute;
    pointer-events: none;
    z-index: 0;
    border-radius: 50%;
}

.rs-contact-page::before {
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background:
        radial-gradient(circle at 6% 15%, rgba(186, 200, 177, .18), transparent 28rem),
        radial-gradient(circle at 94% 22%, rgba(123, 150, 105, .14), transparent 32rem);
}

.rs-contact-page::after {
    top: 50rem;
    right: -12rem;
    width: 36rem;
    height: 36rem;
    background: radial-gradient(circle, rgba(186, 200, 177, .22), transparent 70%);
    animation: rsc-atmosphere-pulse 5s ease-in-out infinite alternate;
}

@keyframes rsc-atmosphere-pulse {
    0%   { opacity: .25; transform: scale(.95); }
    100% { opacity: .55; transform: scale(1.08); }
}

/* Side Margins: Matching Home, Centers, and Events pages exactly */
.rs-contact-page .rs-container {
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
.rs-contact-header-section {
    padding: 3.5rem 0 2.25rem;
    text-align: center;
}

.rs-contact-title-block {
    max-width: 820px;
    margin: 0 auto;
}

.rs-contact-eyebrow {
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

.rs-contact-eyebrow-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--color-saffron);
    box-shadow: 0 0 10px rgba(123, 150, 105, .8);
    animation: rsc-dot-blink 1.8s ease-in-out infinite;
}

@keyframes rsc-dot-blink {
    0%, 100% { transform: scale(1); opacity: 1; }
    50%      { transform: scale(1.35); opacity: .6; }
}

.rs-contact-page-title {
    margin: 0 0 1rem;
    color: #404E3B;
    font-size: clamp(2.3rem, 4vw, 3.4rem);
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -.02em;
}

.rs-contact-page-title em {
    font-style: normal;
    color: var(--color-maroon);
    background: linear-gradient(135deg, var(--color-maroon), var(--color-saffron));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.rs-contact-page-subtitle {
    margin: 0 auto 2.5rem;
    max-width: 680px;
    color: #67574c;
    font-size: clamp(1rem, 1.25vw, 1.12rem);
    line-height: 1.65;
}

/* Quick Channels Bar (4 Glassmorphic Contact Channel Cards) */
.rs-contact-channels-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.25rem;
    margin-bottom: 2.75rem;
}

.rs-contact-channel-card {
    position: relative;
    display: flex;
    flex-direction: column;
    padding: 1.45rem 1.35rem;
    border: 1px solid rgba(64, 78, 59, .14);
    border-radius: 1.15rem;
    background: rgba(245, 246, 244, .78);
    box-shadow: 0 10px 28px rgba(64, 78, 59, .07), inset 0 1px 0 rgba(255, 255, 255, .9);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    text-align: left;
    transition: transform 220ms cubic-bezier(.2,.8,.2,1), box-shadow 220ms ease, border-color 220ms ease;
    text-decoration: none;
    color: inherit;
}

.rs-contact-channel-card::after {
    position: absolute;
    top: 0;
    right: 1.2rem;
    width: 3.5rem;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--color-gold), transparent);
    box-shadow: 0 0 12px rgba(186, 200, 177, .8);
    content: "";
}

.rs-contact-channel-card:hover {
    transform: translateY(-5px);
    border-color: rgba(123, 150, 105, .45);
    box-shadow: 0 18px 36px rgba(64, 78, 59, .12), 0 0 20px rgba(186, 200, 177, .12), inset 0 1px 0 #fff;
}

.rs-channel-header {
    display: flex;
    align-items: center;
    gap: .85rem;
    margin-bottom: .85rem;
}

.rs-channel-icon-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: rgba(64, 78, 59, .08);
    border: 1px solid rgba(64, 78, 59, .14);
    color: var(--color-maroon);
    flex-shrink: 0;
    transition: background 180ms ease, color 180ms ease;
}

.rs-contact-channel-card:hover .rs-channel-icon-wrap {
    background: var(--color-maroon);
    color: #fff;
    box-shadow: 0 4px 14px rgba(64, 78, 59, .3);
}

.rs-channel-icon-wrap svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rs-channel-title {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: #404E3B;
}

.rs-channel-value {
    display: block;
    margin-bottom: .35rem;
    font-size: .95rem;
    font-weight: 700;
    color: var(--color-maroon);
    line-height: 1.35;
    word-break: break-word;
}

.rs-channel-timing {
    margin: 0;
    font-size: .78rem;
    line-height: 1.45;
    color: #79695f;
}

.rs-channel-cta-link {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    margin-top: auto;
    padding-top: .85rem;
    border-top: 1px dashed rgba(64, 78, 59, .12);
    font-size: .8rem;
    font-weight: 700;
    color: var(--color-saffron);
    transition: color 160ms ease, transform 160ms ease;
}

.rs-contact-channel-card:hover .rs-channel-cta-link {
    color: var(--color-maroon);
    transform: translateX(3px);
}

/* ============================================================
   Main Interactive Section: Message Form & Leaflet Map
   ============================================================ */
.rs-contact-main-section {
    padding: 1.5rem 0 3.5rem;
}

.rs-contact-split-grid {
    display: grid;
    grid-template-columns: 1.05fr 1.15fr;
    gap: 2rem;
    align-items: stretch;
}

/* Form Glass Card */
.rs-contact-form-card {
    position: relative;
    display: flex;
    flex-direction: column;
    padding: 2.25rem 2.25rem 2rem;
    border: 1px solid rgba(64, 78, 59, .14);
    border-radius: 1.35rem;
    background: rgba(245, 246, 244, .82);
    box-shadow: 0 16px 36px rgba(64, 78, 59, .08), inset 0 1px 0 rgba(255, 255, 255, .95);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
}

.rs-contact-form-card::after {
    position: absolute;
    top: 0;
    right: 2rem;
    width: 5rem;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--color-gold), transparent);
    box-shadow: 0 0 14px rgba(186, 200, 177, .85);
    content: "";
}

.rs-form-card-header {
    margin-bottom: 1.6rem;
}

.rs-form-card-header h2 {
    margin: 0 0 .4rem;
    color: #404E3B;
    font-size: clamp(1.6rem, 2.4vw, 2.1rem);
    font-weight: 800;
    line-height: 1.2;
    letter-spacing: -.015em;
}

.rs-form-card-header h2::after {
    content: "";
    display: block;
    width: 44px;
    height: 4px;
    margin-top: .55rem;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--color-maroon), var(--color-saffron));
}

.rs-form-card-header p {
    margin: .55rem 0 0;
    color: #67574c;
    font-size: .88rem;
    line-height: 1.5;
}

/* Form Controls */
.rs-contact-interactive-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.15rem;
}

.rs-form-group-wide {
    grid-column: 1 / -1;
}

.rs-form-field-wrap {
    display: flex;
    flex-direction: column;
    gap: .4rem;
}

.rs-form-field-wrap label {
    font-size: .82rem;
    font-weight: 600;
    color: #404E3B;
}

.rs-form-field-wrap label span.req {
    color: var(--color-maroon);
}

.rs-contact-input,
.rs-contact-select,
.rs-contact-textarea {
    width: 100%;
    height: 2.75rem;
    padding: .55rem 1rem;
    border: 1px solid rgba(64, 78, 59, .22);
    border-radius: .7rem;
    background: rgba(255, 255, 255, .92);
    color: #4a271f;
    font-family: 'Poppins', sans-serif;
    font-size: .86rem;
    outline: none;
    transition: border-color 180ms ease, box-shadow 180ms ease, background 180ms ease;
}

.rs-contact-input:focus,
.rs-contact-select:focus,
.rs-contact-textarea:focus {
    border-color: var(--color-maroon);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(64, 78, 59, .14);
}

.rs-contact-input::placeholder,
.rs-contact-textarea::placeholder {
    color: #937f72;
    font-size: .84rem;
}

.rs-contact-select {
    padding-right: 2.2rem;
    appearance: none;
    -webkit-appearance: none;
    background: rgba(255, 255, 255, .92) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%238F171D' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right .85rem center;
    cursor: pointer;
}

.rs-contact-textarea {
    height: auto;
    min-height: 120px;
    padding: .75rem 1rem;
    resize: vertical;
    line-height: 1.55;
}

/* Submit Button (Home-Page Styled Maroon Pill) */
.rs-contact-submit-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: .55rem !important;
    min-width: 175px !important;
    height: 2.85rem !important;
    padding: 0 1.65rem !important;
    border: 1px solid #7B9669 !important;
    border-radius: 999px !important;
    background: #7B9669 !important;
    box-shadow: 0 8px 22px rgba(64, 78, 59, .3), inset 0 1px 0 rgba(255, 255, 255, .4) !important;
    color: #fff !important;
    font-family: 'Poppins', sans-serif !important;
    font-size: .88rem !important;
    font-weight: 700 !important;
    line-height: 1 !important;
    cursor: pointer !important;
    white-space: nowrap !important;
    transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease !important;
}

.rs-contact-submit-btn:hover {
    transform: translateY(-2px) !important;
    background: #404E3B !important;
    box-shadow: 0 12px 28px rgba(64, 78, 59, .42), 0 0 18px rgba(123, 150, 105, .25), inset 0 1px 0 #fff !important;
}

.rs-contact-submit-btn svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    transition: transform 180ms ease;
}

.rs-contact-submit-btn:hover svg {
    transform: translateX(3px);
}

/* Form Success & Feedback Alert */
.rs-form-alert {
    display: none;
    margin-top: 1.25rem;
    padding: 1rem 1.25rem;
    border-radius: .85rem;
    font-size: .85rem;
    line-height: 1.5;
    animation: rsc-fade-in 300ms ease;
}

.rs-form-alert.is-success {
    display: none;
    align-items: flex-start;
    gap: .75rem;
    background: #f1f8ea;
    border: 1px solid #b5d89b;
    color: #2b5717;
}

.rs-form-alert.is-success.is-visible {
    display: flex;
}

.rs-form-alert.is-success strong {
    display: block;
    font-weight: 700;
    margin-bottom: 2px;
}

@keyframes rsc-fade-in {
    from { opacity: 0; transform: translateY(6px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ============================================================
   Leaflet Map Column & Head Office Overlay Card
   ============================================================ */
.rs-contact-map-card {
    position: relative;
    display: flex;
    flex-direction: column;
    border: 1px solid rgba(64, 78, 59, .14);
    border-radius: 1.35rem;
    background: rgba(245, 246, 244, .82);
    box-shadow: 0 16px 36px rgba(64, 78, 59, .08);
    overflow: hidden;
    min-height: 520px;
}

.rs-contact-map-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid rgba(64, 78, 59, .12);
    background: rgba(255, 255, 255, .7);
}

.rs-contact-map-header h3 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: #404E3B;
    display: flex;
    align-items: center;
    gap: .5rem;
}

.rs-contact-map-header h3 svg {
    width: 18px;
    height: 18px;
    stroke: var(--color-maroon);
    stroke-width: 2.2;
    fill: none;
}

.rs-map-filter-hint {
    font-size: .78rem;
    font-weight: 600;
    color: var(--color-saffron);
}

/* Map Canvas Container */
.rs-leaflet-canvas-container {
    position: relative;
    flex: 1 1 auto;
    width: 100%;
    min-height: 420px;
}

#rs-contact-leaflet-map {
    width: 100%;
    height: 100%;
    min-height: 420px;
    z-index: 1;
}

/* Leaflet Custom Marker Styling */
.rs-leaflet-custom-marker {
    background: transparent;
    border: none;
}

.rs-leaflet-pin-wrap {
    position: relative;
    width: 38px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    filter: drop-shadow(0 6px 12px rgba(64, 78, 59, .3));
    cursor: pointer;
    transition: transform 180ms ease;
}

.rs-leaflet-pin-wrap:hover,
.rs-leaflet-pin-wrap.is-active {
    transform: scale(1.18) translateY(-4px);
}

.rs-leaflet-pin-wrap.is-hq .rs-pin-svg path {
    fill: #404E3B;
    stroke: #BAC8B1;
    stroke-width: 2;
}

.rs-leaflet-pin-wrap .rs-pin-badge {
    position: absolute;
    top: 6px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-maroon);
    font-size: 10px;
    font-weight: 800;
}

/* Custom Leaflet Popup */
.rs-custom-leaflet-popup .leaflet-popup-content-wrapper {
    background: rgba(245, 246, 244, .96) !important;
    backdrop-filter: blur(14px) !important;
    -webkit-backdrop-filter: blur(14px) !important;
    border: 1px solid rgba(64, 78, 59, .2) !important;
    border-radius: 1rem !important;
    box-shadow: 0 12px 30px rgba(64, 78, 59, .2) !important;
    padding: .85rem 1rem !important;
    color: #4a271f !important;
    font-family: 'Poppins', sans-serif !important;
}

.rs-custom-leaflet-popup .leaflet-popup-tip {
    background: rgba(245, 246, 244, .96) !important;
}

.rs-map-popup-inner h4 {
    margin: 0 0 .25rem;
    font-size: .96rem;
    font-weight: 800;
    color: #404E3B;
}

.rs-map-popup-badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 4px;
    background: #fff0d8;
    color: #7B9669;
    font-size: .68rem;
    font-weight: 700;
    margin-bottom: .45rem;
}

.rs-map-popup-inner p {
    margin: 0 0 .5rem;
    font-size: .78rem;
    line-height: 1.4;
    color: #67574c;
}

.rs-map-popup-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    margin-top: .4rem;
    padding-top: .4rem;
    border-top: 1px dashed rgba(64, 78, 59, .15);
}

.rs-map-popup-phone {
    font-size: .78rem;
    font-weight: 700;
    color: var(--color-maroon);
}

.rs-map-popup-dir {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: .78rem;
    font-weight: 700;
    color: var(--color-saffron);
}

.rs-map-popup-dir:hover {
    color: var(--color-maroon);
    text-decoration: underline;
}

/* Floating Head Office Overlay Bar at Bottom of Map */
.rs-map-hq-overlay {
    padding: 1rem 1.4rem;
    background: rgba(245, 246, 244, .94);
    border-top: 1px solid rgba(64, 78, 59, .12);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.rs-map-hq-info {
    display: flex;
    flex-direction: column;
}

.rs-map-hq-info strong {
    color: #404E3B;
    font-size: .92rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: .35rem;
}

.rs-map-hq-info span {
    color: #67574c;
    font-size: .78rem;
    line-height: 1.35;
    margin-top: 2px;
}

.rs-map-hq-directions-btn {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .45rem 1.05rem;
    border-radius: 999px;
    border: 1px solid rgba(64, 78, 59, .22);
    background: #fff;
    color: var(--color-maroon);
    font-size: .78rem;
    font-weight: 700;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(64, 78, 59, .08);
    transition: all 180ms ease;
}

.rs-map-hq-directions-btn:hover {
    background: var(--color-maroon);
    color: #fff;
    border-color: var(--color-maroon);
    box-shadow: 0 6px 18px rgba(64, 78, 59, .24);
}

/* ============================================================
   Section Headings (Matching Activities, Centers, Events)
   ============================================================ */
.rs-contact-section {
    padding: 2.75rem 0 3.25rem;
    position: relative;
}

.rs-section-header-wrap {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 2rem;
}

.rs-section-header-wrap h2 {
    position: relative;
    margin: 0;
    color: #404E3B;
    font-size: clamp(1.85rem, 3vw, 2.5rem);
    font-weight: 800;
    line-height: 1.2;
    letter-spacing: -.015em;
}

.rs-section-header-wrap h2 em {
    font-style: normal;
    color: var(--color-maroon);
    background: linear-gradient(135deg, var(--color-maroon), var(--color-saffron));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.rs-section-header-wrap h2::after {
    content: "";
    display: block;
    width: 48px;
    height: 4px;
    margin-top: .65rem;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--color-maroon), var(--color-saffron));
}

.rs-section-desc {
    max-width: 580px;
    margin: .4rem 0 0;
    color: #67574c;
    font-size: .92rem;
    line-height: 1.55;
}

.rs-all-centers-btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .55rem 1.25rem;
    border: 1px solid rgba(64, 78, 59, .25);
    border-radius: 999px;
    background: rgba(255, 255, 255, .75);
    color: var(--color-maroon);
    font-size: .84rem;
    font-weight: 700;
    transition: all 180ms ease;
    box-shadow: 0 4px 14px rgba(64, 78, 59, .06);
}

.rs-all-centers-btn:hover {
    background: var(--color-maroon);
    color: #fff;
    box-shadow: 0 8px 22px rgba(64, 78, 59, .25);
    transform: translateY(-2px);
}

/* ============================================================
   Connect with Flagship Centers (4 Equal-Sized Glass Cards)
   ============================================================ */
.rs-contact-centers-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.35rem;
}

.rs-contact-center-card {
    position: relative;
    display: flex;
    flex-direction: column;
    border: 1px solid rgba(64, 78, 59, .13);
    border-radius: 1.2rem;
    background: rgba(245, 246, 244, .75);
    box-shadow: 0 12px 30px rgba(64, 78, 59, .07), inset 0 1px 0 rgba(255, 255, 255, .9);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    overflow: hidden;
    transition: transform 240ms cubic-bezier(.2,.8,.2,1), box-shadow 240ms ease, border-color 240ms ease;
    height: 100%;
}

.rs-contact-center-card::after {
    position: absolute;
    top: 0;
    right: 1.2rem;
    width: 3.5rem;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--color-gold), transparent);
    box-shadow: 0 0 12px rgba(186, 200, 177, .8);
    content: "";
}

.rs-contact-center-card:hover {
    transform: translateY(-6px);
    border-color: rgba(123, 150, 105, .45);
    box-shadow: 0 20px 40px rgba(64, 78, 59, .14), 0 0 18px rgba(186, 200, 177, .12), inset 0 1px 0 #fff;
}

.rs-contact-center-media {
    position: relative;
    width: 100%;
    height: 160px;
    overflow: hidden;
    background: var(--color-sand);
}

.rs-contact-center-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 400ms ease;
}

.rs-contact-center-card:hover .rs-contact-center-media img {
    transform: scale(1.08);
}

.rs-contact-center-badge {
    position: absolute;
    top: .75rem;
    right: .75rem;
    padding: .25rem .65rem;
    border-radius: 999px;
    background: rgba(84, 32, 25, .82);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    color: #fff;
    font-size: .68rem;
    font-weight: 700;
}

.rs-contact-center-body {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    padding: 1.15rem 1.25rem 1.25rem;
}

.rs-contact-center-title {
    margin: 0 0 .5rem;
    font-size: 1.05rem;
    font-weight: 700;
    color: #404E3B;
    line-height: 1.3;
}

.rs-contact-center-meta {
    display: flex;
    flex-direction: column;
    gap: .4rem;
    margin-bottom: 1rem;
}

.rs-contact-center-meta-item {
    display: flex;
    align-items: flex-start;
    gap: .45rem;
    font-size: .8rem;
    color: #756a61;
    line-height: 1.35;
}

.rs-contact-center-meta-item svg {
    width: 14px;
    height: 14px;
    stroke: var(--color-maroon);
    stroke-width: 2;
    fill: none;
    flex-shrink: 0;
    margin-top: 2px;
}

.rs-contact-center-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: auto;
    padding-top: .8rem;
    border-top: 1px solid rgba(64, 78, 59, .1);
}

.rs-contact-center-footer a {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    font-size: .8rem;
    font-weight: 700;
    color: var(--color-saffron);
    transition: color 160ms ease, transform 160ms ease;
}

.rs-contact-center-footer a:hover {
    color: var(--color-maroon);
    transform: translateX(3px);
}

/* ============================================================
   Frequently Asked Questions (Accessible & Polished Accordion)
   ============================================================ */
.rs-contact-faq-section {
    padding: 1.5rem 0 3.5rem;
}

.rs-faq-accordion-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    max-width: 920px;
    margin: 0 auto;
}

.rs-faq-card {
    border: 1px solid rgba(64, 78, 59, .13);
    border-radius: 1.15rem;
    background: rgba(245, 246, 244, .8);
    box-shadow: 0 6px 20px rgba(64, 78, 59, .05), inset 0 1px 0 rgba(255, 255, 255, .9);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    overflow: hidden;
    transition: border-color 200ms ease, box-shadow 200ms ease;
}

.rs-faq-card.is-active {
    border-color: rgba(123, 150, 105, .45);
    box-shadow: 0 12px 30px rgba(64, 78, 59, .1);
}

.rs-faq-trigger {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.25rem;
    padding: 1.25rem 1.6rem;
    border: none;
    background: transparent;
    color: #404E3B;
    font-family: 'Poppins', sans-serif;
    font-size: 1.02rem;
    font-weight: 700;
    text-align: left;
    cursor: pointer;
    line-height: 1.4;
    transition: color 180ms ease;
}

.rs-faq-trigger:hover {
    color: var(--color-maroon);
}

.rs-faq-icon-pill {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid rgba(64, 78, 59, .2);
    background: #fff;
    color: var(--color-maroon);
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1;
    flex-shrink: 0;
    transition: all 220ms ease;
}

.rs-faq-card.is-active .rs-faq-icon-pill {
    background: var(--color-maroon);
    color: #fff;
    transform: rotate(45deg);
    border-color: var(--color-maroon);
    box-shadow: 0 4px 12px rgba(64, 78, 59, .25);
}

.rs-faq-body {
    max-height: 0;
    overflow: hidden;
    transition: max-height 320ms cubic-bezier(.2,.8,.2,1), padding 320ms ease;
}

.rs-faq-card.is-active .rs-faq-body {
    max-height: 1000px; /* high enough for typical content */
}

.rs-faq-body-inner {
    padding: 0 1.6rem 1.35rem;
    color: #67574c;
    font-size: .92rem;
    line-height: 1.65;
    border-top: 1px dashed rgba(64, 78, 59, .12);
    padding-top: 1rem;
}

/* ============================================================
   Immediate Assistance Callout Banner (Home/Centers Design)
   ============================================================ */
.rs-contact-assistance-banner {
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

.rs-assistance-content {
    display: flex;
    align-items: center;
    gap: 1.25rem;
}

.rs-assistance-icon {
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

.rs-assistance-icon svg {
    width: 28px;
    height: 28px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2.2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rs-assistance-text strong {
    display: block;
    font-size: 1.25rem;
    font-weight: 800;
    color: #404E3B;
    margin-bottom: .25rem;
}

.rs-assistance-text p {
    margin: 0;
    font-size: .9rem;
    color: #67574c;
    line-height: 1.45;
}

.rs-assistance-actions {
    display: flex;
    align-items: center;
    gap: .85rem;
    flex-shrink: 0;
}

.rs-assistance-call-btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .75rem 1.45rem;
    border-radius: 999px;
    background: var(--color-maroon);
    color: #fff;
    font-size: .86rem;
    font-weight: 700;
    box-shadow: 0 8px 22px rgba(64, 78, 59, .28);
    transition: all 180ms ease;
    white-space: nowrap;
}

.rs-assistance-call-btn:hover {
    background: #2e382b;
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(64, 78, 59, .4);
    color: #fff;
}

.rs-assistance-whatsapp-btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .75rem 1.45rem;
    border-radius: 999px;
    background: #fff;
    border: 1px solid rgba(64, 78, 59, .2);
    color: #436928;
    font-size: .86rem;
    font-weight: 700;
    box-shadow: 0 6px 16px rgba(64, 78, 59, .06);
    transition: all 180ms ease;
    white-space: nowrap;
}

.rs-assistance-whatsapp-btn:hover {
    border-color: #436928;
    background: #f7faf4;
    transform: translateY(-2px);
    box-shadow: 0 10px 22px rgba(67, 105, 40, .18);
    color: #436928;
}

/* ============================================================
   Responsive Media Queries
   ============================================================ */
@media (max-width: 1080px) {
    .rs-contact-channels-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .rs-contact-split-grid {
        grid-template-columns: 1fr;
    }
    .rs-contact-centers-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .rs-contact-header-section {
        padding: 2.25rem 0 1.25rem;
    }
    .rs-contact-page-title {
        font-size: clamp(1.85rem, 6.8vw, 2.4rem);
    }
    .rs-contact-channels-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    .rs-contact-centers-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    .rs-contact-interactive-form {
        grid-template-columns: 1fr;
    }
    .rs-contact-form-card {
        padding: 1.25rem;
        border-radius: 18px;
    }
    .rs-contact-form-card input,
    .rs-contact-form-card select,
    .rs-contact-form-card textarea {
        font-size: 16px !important;
    }
    .rs-contact-assistance-banner {
        flex-direction: column;
        text-align: center;
        padding: 1.5rem 1.25rem;
        border-radius: 20px;
    }
    .rs-assistance-content {
        flex-direction: column;
    }
    .rs-assistance-actions {
        flex-direction: column;
        width: 100%;
    }
    .rs-assistance-call-btn,
    .rs-assistance-whatsapp-btn {
        width: 100%;
        justify-content: center;
    }
    .rs-map-hq-overlay {
        flex-direction: column;
        align-items: flex-start;
        padding: 1.25rem;
    }
    .rs-map-hq-directions-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<main class="rs-contact-page" id="main-content">
    <!-- Page Header Block (Hero Removed) -->
    <header class="rs-contact-header-section">
        <div class="rs-container">
            <div class="rs-contact-title-block">
                <h1 class="rs-contact-page-title">We’re Here to <em>Connect</em> with You</h1>
                <p class="rs-contact-page-subtitle">
                    Have a question, need assistance with yoga batch enrolments, or looking to visit our centers? Reach out through any of our direct channels below.
                </p>
            </div>

            <!-- Quick Contact Channels Bar (4 Glass Cards) -->
            <div class="rs-contact-channels-grid">
                <!-- Phone Support -->
                <a href="tel:<?php echo esc_attr( preg_replace('/[^0-9+]/', '', $contact_phone) ); ?>" class="rs-contact-channel-card" aria-label="Call central support">
                    <div class="rs-channel-header">
                        <div class="rs-channel-icon-wrap" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </div>
                        <h3 class="rs-channel-title">Call Us</h3>
                    </div>
                    <strong class="rs-channel-value"><?php echo esc_html( $contact_phone ); ?></strong>
                    <p class="rs-channel-timing">Mon – Sat: 5:00 AM – 9:00 PM<br>Sun: 6:00 AM – 1:00 PM</p>
                    <span class="rs-channel-cta-link">Call Now &rarr;</span>
                </a>

                <!-- WhatsApp Desk -->
                <a href="https://wa.me/<?php echo esc_attr( preg_replace('/[^0-9]/', '', $contact_whatsapp) ); ?>" target="_blank" rel="noopener" class="rs-contact-channel-card" aria-label="Chat on WhatsApp">
                    <div class="rs-channel-header">
                        <div class="rs-channel-icon-wrap" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                        </div>
                        <h3 class="rs-channel-title">WhatsApp</h3>
                    </div>
                    <strong class="rs-channel-value"><?php echo esc_html( $contact_whatsapp ); ?></strong>
                    <p class="rs-channel-timing">Instant replies and queries<br>during working hours</p>
                    <span class="rs-channel-cta-link">Start Chat &rarr;</span>
                </a>

                <!-- Email Support -->
                <a href="mailto:<?php echo esc_attr( $contact_email ); ?>" class="rs-contact-channel-card" aria-label="Send email">
                    <div class="rs-channel-header">
                        <div class="rs-channel-icon-wrap" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        </div>
                        <h3 class="rs-channel-title">Email Us</h3>
                    </div>
                    <strong class="rs-channel-value"><?php echo esc_html( $contact_email ); ?></strong>
                    <p class="rs-channel-timing">We respond within<br>24 working hours</p>
                    <span class="rs-channel-cta-link">Write to Us &rarr;</span>
                </a>

                <!-- Visit Head Office -->
                <a href="#rs-contact-map-section" class="rs-contact-channel-card" aria-label="View Head Office on map">
                    <div class="rs-channel-header">
                        <div class="rs-channel-icon-wrap" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </div>
                        <h3 class="rs-channel-title">Visit Us</h3>
                    </div>
                    <strong class="rs-channel-value" style="font-size: 1.1rem; line-height: 1.4;">Rashtrotthana Yoga</strong>
                    <p class="rs-channel-timing"><?php echo nl2br( esc_html( $contact_address ) ); ?></p>
                    <span class="rs-channel-cta-link">Locate on Map &rarr;</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main 2-Column Section: Send Message Form + Interactive Leaflet Map -->
    <section class="rs-contact-main-section" id="rs-contact-map-section">
        <div class="rs-container">
            <div class="rs-contact-split-grid">
                <!-- Column 1: Send Us a Message Form -->
                <div class="rs-contact-form-card">
                    <div class="rs-form-card-header">
                        <h2>Send Us a Message</h2>
                        <p>Fill out the form below with your requirements and our counseling team will get in touch with you shortly.</p>
                    </div>

                    <?php
                    $preset_topic   = isset( $_GET['topic'] ) ? sanitize_text_field( wp_unslash( $_GET['topic'] ) ) : '';
                    $preset_center  = isset( $_GET['center'] ) ? sanitize_text_field( wp_unslash( $_GET['center'] ) ) : '';
                    $preset_subject = '';
                    if ( ! empty( $preset_center ) ) {
                        $preset_subject = 'Enquiry for ' . $preset_center;
                        if ( empty( $preset_topic ) ) {
                            $preset_topic = 'center-inquiry';
                        }
                    }
                    ?>
                    <form class="rs-contact-interactive-form" id="rs-contact-main-form" action="#" method="post">
                        <?php wp_nonce_field( 'radm_contact_nonce', 'radm_contact_nonce' ); ?>
                        <input type="hidden" id="contact-center" name="center" value="<?php echo esc_attr( $preset_center ); ?>">
                        <!-- Full Name -->
                        <div class="rs-form-field-wrap">
                            <label for="contact-name">Full Name <span class="req">*</span></label>
                            <input type="text" id="contact-name" name="name" class="rs-contact-input" placeholder="e.g. Anand Sharma" required minlength="2" maxlength="70" pattern="[A-Za-zÀ-ÿ .'-]+" title="Please enter your full name.">
                        </div>

                        <!-- Email Address -->
                        <div class="rs-form-field-wrap">
                            <label for="contact-email">Email Address <span class="req">*</span></label>
                            <input type="email" id="contact-email" name="email" class="rs-contact-input" placeholder="e.g. anand@example.com" required maxlength="100" autocomplete="email">
                        </div>

                        <!-- Phone Number -->
                        <div class="rs-form-field-wrap">
                            <label for="contact-phone">Phone / WhatsApp <span class="req">*</span></label>
                            <input type="tel" id="contact-phone" name="phone" class="rs-contact-input" placeholder="e.g. +91 98765 43210" required pattern="[0-9+() -]{7,20}" minlength="7" maxlength="20" inputmode="tel" title="Please enter a valid phone number.">
                        </div>

                        <!-- Topic Dropdown -->
                        <div class="rs-form-field-wrap">
                            <label for="contact-topic">Inquiry Topic <span class="req">*</span></label>
                            <select id="contact-topic" name="topic" class="rs-contact-select" required>
                                <option value="" <?php echo empty( $preset_topic ) ? 'selected' : ''; ?> disabled>Select a topic...</option>
                                <option value="general-classes" <?php selected( $preset_topic, 'general-classes' ); ?>>Regular Yoga &amp; Pranayama Classes</option>
                                <option value="center-inquiry" <?php selected( $preset_topic, 'center-inquiry' ); ?>>Bengaluru Center Batch Enquiry</option>
                                <option value="yoga-therapy" <?php selected( $preset_topic, 'yoga-therapy' ); ?>>Yoga Therapy &amp; Holistic Healing</option>
                                <option value="online-classes" <?php selected( $preset_topic, 'online-classes' ); ?>>Online Live Zoom Batches</option>
                                <option value="children-seniors" <?php selected( $preset_topic, 'children-seniors' ); ?>>Children &amp; Senior Citizen Yoga</option>
                                <option value="events-workshops" <?php selected( $preset_topic, 'events-workshops' ); ?>>Upcoming Events &amp; Workshops</option>
                                <option value="other" <?php selected( $preset_topic, 'other' ); ?>>Other Suggestions / Feedback</option>
                            </select>
                        </div>

                        <!-- Subject -->
                        <div class="rs-form-field-wrap rs-form-group-wide">
                            <label for="contact-subject">Subject <span class="req">*</span></label>
                            <input type="text" id="contact-subject" name="subject" class="rs-contact-input" placeholder="e.g. Morning batch availability at Jayanagar" value="<?php echo esc_attr( $preset_subject ); ?>" required minlength="3" maxlength="120">
                        </div>

                        <!-- Message Body -->
                        <div class="rs-form-field-wrap rs-form-group-wide">
                            <label for="contact-message">Your Message <span class="req">*</span></label>
                            <textarea id="contact-message" name="message" class="rs-contact-textarea" placeholder="Please share any specific health conditions, batch preference, or questions..." required minlength="10" maxlength="1200" rows="5"></textarea>
                        </div>

                        <!-- Submit Action -->
                        <div class="rs-form-group-wide" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-top: .5rem;">
                            <button type="submit" class="rs-contact-submit-btn" id="rs-contact-submit-btn">
                                <span>Send Message</span>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </button>
                            <span style="font-size: .78rem; color: #79695f;">Fields marked with <span style="color: var(--color-maroon);">*</span> are required.</span>
                        </div>
                    </form>

                    <!-- Success Confirmation Banner (Hidden by default, shown only after submit) -->
                    <div class="rs-form-alert is-success" id="rs-contact-success-alert" role="alert" style="display: none; padding: 1.25rem 1.5rem; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px; margin-top: 1.5rem;">
                        <div style="display:flex; align-items:flex-start; gap:14px;">
                            <div style="width:38px; height:38px; border-radius:50%; background:#dcfce7; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <svg style="width: 22px; height: 22px; stroke: #15803d; stroke-width: 2.5; fill: none;" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            </div>
                            <div style="flex:1;">
                                <h4 style="margin:0 0 4px; font-size:1.08rem; color:#14532d; font-weight:700;" id="rs-contact-conf-title">Message Received &amp; Confirmed!</h4>
                                <p style="margin:0 0 8px; color:#166534; font-size:0.92rem; line-height:1.45;" id="rs-contact-conf-msg">
                                    Thank you! Your inquiry has been successfully received by our counseling team.
                                </p>
                                <div style="display:inline-block; font-size:0.82rem; font-family:monospace; background:#dcfce7; color:#166534; padding:3px 10px; border-radius:6px; font-weight:600;" id="rs-contact-conf-ref">
                                    Ref: #RY-INQ
                                </div>
                                <p style="margin:8px 0 0; font-size:0.84rem; color:#15803d; font-style:italic;">
                                    Our counselors will review your message and contact you within 24 working hours.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rs-form-alert is-error" id="rs-contact-error-alert" role="alert" style="display: none; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px 16px; margin-top: 1rem;">
                        <span id="rs-contact-error-text">Failed to send message. Please try again.</span>
                    </div>
                </div>

                <!-- Column 2: Interactive Leaflet Map showing KG Nagar Center Only -->
                <div class="rs-contact-map-card">
                    <div class="rs-contact-map-header">
                        <h3>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>KG Nagar Center Location</span>
                        </h3>
                        <span class="rs-map-filter-hint">Keshavashilpa</span>
                    </div>

                    <!-- Leaflet Canvas -->
                    <div class="rs-leaflet-canvas-container">
                        <div id="rs-contact-leaflet-map"></div>
                    </div>

                    <!-- KG Nagar Quick Info Footer Bar -->
                    <div class="rs-map-hq-overlay">
                        <div class="rs-map-hq-info">
                            <strong>
                                <svg style="width: 15px; height: 15px; stroke: var(--color-maroon); stroke-width: 2.5; fill: none;" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <span>KG Nagar Center</span>
                            </strong>
                            <span>Keshavashilpa, Kempegowda Nagar, Bengaluru – 560004</span>
                        </div>
                        <a href="<?php echo !empty($kg_nagar_center['map_url']) ? esc_url($kg_nagar_center['map_url']) : 'https://share.google/09YU1kWIcbb0tTmlc'; ?>" target="_blank" rel="noopener" class="rs-map-hq-directions-btn">
                            <span>Get Directions</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Frequently Asked Questions (FAQ) Accordion Section -->
    <section class="rs-contact-faq-section" id="faqs">
        <div class="rs-container">
            <div class="rs-section-header-wrap" style="text-align: center; justify-content: center; flex-direction: column; align-items: center;">
                <h2>Frequently Asked <em>Questions</em></h2>
                <p class="rs-section-desc" style="text-align: center;">
                    Everything you need to know about class timings, trial registrations, online programs, and yoga therapy.
                </p>
            </div>

            <div class="rs-faq-accordion-list" role="region" aria-label="Frequently Asked Questions">
                <?php foreach ( $faqs_dataset as $idx => $faq ) : ?>
                    <div class="rs-faq-card<?php echo ( $idx === 0 ) ? ' is-active' : ''; ?>" id="faq-item-<?php echo esc_attr( $idx ); ?>">
                        <button type="button" 
                                class="rs-faq-trigger" 
                                aria-expanded="<?php echo ( $idx === 0 ) ? 'true' : 'false'; ?>" 
                                aria-controls="faq-body-<?php echo esc_attr( $idx ); ?>">
                            <span><?php echo esc_html( $faq['q'] ); ?></span>
                            <span class="rs-faq-icon-pill" aria-hidden="true">+</span>
                        </button>
                        <div class="rs-faq-body" id="faq-body-<?php echo esc_attr( $idx ); ?>">
                            <div class="rs-faq-body-inner">
                                <p><?php echo esc_html( $faq['a'] ); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ============================================================
    // 1. LEAFLET MAP INITIALIZATION & BRANDED MARKERS
    // ============================================================
    var mapContainer = document.getElementById('rs-contact-leaflet-map');
    if (mapContainer && typeof L !== 'undefined') {
        var kgNagarCenter = <?php echo json_encode( $kg_nagar_center ); ?>;
        var map = L.map('rs-contact-leaflet-map', {
            center: [kgNagarCenter.lat, kgNagarCenter.lng],
            zoom: 16,
            scrollWheelZoom: false
        });

        // Standard OpenStreetMap tiles (Free, no API key needed)
        var tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        L.tileLayer(tileUrl, {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            subdomains: 'abcd',
            maxZoom: 19
        }).addTo(map);

        var mapIconUrl = '<?php echo esc_url( get_template_directory_uri() . "/assets/images/map_icon.png" ); ?>';

        var kgMarkerIcon = L.divIcon({
            className: 'rs-leaflet-custom-marker',
            html: '<div class="rs-map-flag-pin is-highlighted">' +
                  '<div class="rs-flag-base-shadow"></div>' +
                  '<img src="' + mapIconUrl + '" class="rs-map-flag-img" alt="KG Nagar Center Marker">' +
                  '<div class="rs-flag-pulse"></div>' +
                  '</div>',
            iconSize: [40, 40],
            iconAnchor: [20, 38],
            popupAnchor: [0, -38]
        });

        var marker = L.marker([kgNagarCenter.lat, kgNagarCenter.lng], {
            icon: kgMarkerIcon,
            title: kgNagarCenter.name
        }).addTo(map);

        function refreshContactMapLayout() {
            map.invalidateSize({ animate: false });
            map.setView([kgNagarCenter.lat, kgNagarCenter.lng], 16);
        }
        setTimeout(refreshContactMapLayout, 250);
        setTimeout(refreshContactMapLayout, 750);
        window.addEventListener('resize', refreshContactMapLayout);

        marker.bindTooltip(
            '<div class="rs-map-flag-tooltip-box">' +
                '<span class="rs-flag-tooltip-name">' + kgNagarCenter.name + '</span>' +
                '<span class="rs-flag-tooltip-area">Keshavashilpa</span>' +
            '</div>',
            {
                permanent: false,
                direction: 'top',
                offset: [14, -50],
                className: 'rs-flag-leaflet-tooltip'
            }
        );

        var directionsUrl = '<?php echo !empty($kg_nagar_center["map_url"]) ? esc_url($kg_nagar_center["map_url"]) : "https://share.google/09YU1kWIcbb0tTmlc"; ?>';

        var popupHtml = '<div class="rs-map-popup-inner">' +
            '<img src="' + kgNagarCenter.image + '" alt="' + kgNagarCenter.name + '" class="rs-map-popup-media" style="height:100px;width:100%;object-fit:cover;border-radius:10px;margin-bottom:6px;" loading="lazy">' +
            '<h4 style="margin:0 0 4px;font-size:1rem;color:var(--color-maroon);font-weight:700;">' + kgNagarCenter.name + '</h4>' +
            '<span class="rs-map-popup-badge" style="display:inline-block;padding:2px 8px;background:rgba(123, 150, 105,0.12);color:var(--color-saffron);border-radius:20px;font-size:0.7rem;font-weight:600;margin-bottom:6px;">Keshavashilpa</span>' +
            '<p style="margin:0 0 8px;font-size:0.8rem;color:#555;line-height:1.4;">' + kgNagarCenter.address + '</p>' +
            '<div class="rs-map-popup-actions" style="display:flex;justify-content:space-between;align-items:center;gap:8px;">' +
                '<a href="tel:9482834425" class="rs-map-popup-phone" style="font-size:0.78rem;font-weight:600;color:var(--color-maroon);">☎ 9482834425</a>' +
                '<a href="' + directionsUrl + '" target="_blank" rel="noopener" class="rs-map-popup-dir" style="font-size:0.78rem;font-weight:700;color:var(--color-saffron);">Directions &rarr;</a>' +
            '</div>' +
        '</div>';

        marker.bindPopup(popupHtml, {
            maxWidth: 290,
            className: 'rs-custom-leaflet-popup'
        });

        setTimeout(function () {
            marker.openPopup();
        }, 500);
    }

    // ============================================================
    // 2. CONTACT FORM SUBMISSION & USER FEEDBACK
    // ============================================================
    var contactForm  = document.getElementById('rs-contact-main-form');
    var successAlert = document.getElementById('rs-contact-success-alert');
    var errorAlert   = document.getElementById('rs-contact-error-alert');
    var errorText    = document.getElementById('rs-contact-error-text');
    var submitBtn    = document.getElementById('rs-contact-submit-btn');

    if (contactForm) {
        contactForm.addEventListener('submit', function (e) {
            e.preventDefault();

            if (!contactForm.checkValidity()) {
                contactForm.reportValidity();
                return;
            }

            if (errorAlert) errorAlert.style.display = 'none';
            if (successAlert) {
                successAlert.style.display = 'none';
                successAlert.classList.remove('is-visible');
            }

            var originalBtnHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Sending Message...</span>';

            var formData = new FormData(contactForm);
            formData.append('action', 'radm_submit_contact');

            var ajaxUrl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;

                if (result.success) {
                    var inqName = (formData.get('name') || '').trim();
                    var inqId = result.data && result.data.inquiry_id ? result.data.inquiry_id : '';
                    contactForm.reset();
                    if (successAlert) {
                        var confTitle = document.getElementById('rs-contact-conf-title');
                        var confRef = document.getElementById('rs-contact-conf-ref');
                        if (confTitle && inqName) confTitle.textContent = 'Namaste ' + inqName + ', Message Confirmed!';
                        if (confRef) confRef.textContent = inqId ? 'Ref: #RY-INQ-' + inqId : 'Ref: #RY-INQ';
                        successAlert.style.display = 'block';
                        successAlert.classList.add('is-visible');
                        successAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } else {
                    if (errorAlert) {
                        if (errorText) {
                            errorText.textContent = (result.data && result.data.message) ? result.data.message : 'Failed to send message. Please try again.';
                        }
                        errorAlert.style.display = 'block';
                    }
                }
            })
            .catch(function (err) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
                if (errorAlert) {
                    if (errorText) errorText.textContent = 'Network or server error. Please try again later.';
                    errorAlert.style.display = 'block';
                }
            });
        });

        // Check URL parameters to pre-fill inquiry topic or center if navigated client-side
        var cParams = new URLSearchParams(window.location.search);
        var pTopic  = cParams.get('topic');
        var pCenter = cParams.get('center');
        if (pTopic || pCenter) {
            var topicEl   = document.getElementById('contact-topic');
            var subjEl    = document.getElementById('contact-subject');
            var centerEl  = document.getElementById('contact-center');
            if (pTopic && topicEl) {
                topicEl.value = pTopic;
            }
            if (pCenter) {
                if (centerEl) centerEl.value = pCenter;
                if (subjEl && !subjEl.value) {
                    subjEl.value = 'Enquiry for ' + pCenter;
                }
            }
            var formCard = document.querySelector('.rs-contact-form-card');
            if (formCard) {
                setTimeout(function() {
                    formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 200);
            }
        }
    }

    // ============================================================
    // 3. ACCESSIBLE FAQ ACCORDION CONTROLLER
    // ============================================================
    var faqCards = document.querySelectorAll('.rs-faq-card');

    faqCards.forEach(function (card) {
        var trigger = card.querySelector('.rs-faq-trigger');
        var body = card.querySelector('.rs-faq-body');

        if (trigger && body) {
            trigger.addEventListener('click', function () {
                var isOpen = card.classList.contains('is-active');

                // Close all other accordions for a crisp single-expansion feel
                faqCards.forEach(function (otherCard) {
                    if (otherCard !== card) {
                        otherCard.classList.remove('is-active');
                        var otherTrigger = otherCard.querySelector('.rs-faq-trigger');
                        if (otherTrigger) otherTrigger.setAttribute('aria-expanded', 'false');
                    }
                });

                // Toggle current card
                if (isOpen) {
                    card.classList.remove('is-active');
                    trigger.setAttribute('aria-expanded', 'false');
                } else {
                    card.classList.add('is-active');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });
        }
    });
});
</script>

<?php get_footer(); ?>
