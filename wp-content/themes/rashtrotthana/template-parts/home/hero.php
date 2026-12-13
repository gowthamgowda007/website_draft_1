<?php
/**
 * Hero section — Rashtrotthana Yoga (Home V2)
 */

$hero_flow_uri = get_template_directory_uri() . '/assets/images/hero-flow';
$hero_slides   = function_exists( 'rs_get_hero_slider_images' ) ? rs_get_hero_slider_images() : array(
    array(
        'id'    => 0,
        'url'   => content_url( '/uploads/2026/10/hero-section-1.jpg' ),
        'alt'   => 'Rashtrotthana Yoga community practitioners meditating outdoors',
        'title' => 'Rashtrotthana Yoga',
    ),
);
$hero_image    = $hero_slides[0]['url'];

$hero_stats = array(
    array(
        'value' => '50+',
        'label' => 'Centers',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l7-4v18"/><path d="M12 21V11l7-3v13"/><path d="M8 10h1"/><path d="M8 14h1"/><path d="M15 13h1"/><path d="M15 17h1"/></svg>',
    ),
    array(
        'value' => '10,000+',
        'label' => 'Practitioners',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg>',
    ),
    array(
        'value' => '25+',
        'label' => 'Years of Service',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 9h18"/><path d="M8 13h2"/><path d="M14 13h2"/><path d="M8 17h2"/><path d="M14 17h2"/></svg>',
    ),
    array(
        'value' => '500+',
        'label' => 'Instructors',
        'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12.5V17c0 1.66 2.69 3 6 3s6-1.34 6-3v-4.5"/><path d="M22 10v6"/></svg>',
    ),
);
?>

<section class="rs-hero-v2" aria-label="Welcome to Rashtrotthana Yoga">
    <!-- Photorealistic Sunlit Botanical Background Layer -->
    <div class="rs-hero-bg-ambient" aria-hidden="true">
        <img class="rs-hero-bg-photo"
             src="<?php echo esc_url( $hero_flow_uri . '/hero-ambient-bg.jpg' ); ?>"
             alt=""
             fetchpriority="high">
        <div class="rs-bg-sunbeams"></div>
        <span class="rs-bg-orb rs-bg-orb-1"></span>
        <span class="rs-bg-orb rs-bg-orb-2"></span>

        <!-- Optical lens-bokeh morning light motes -->
        <div class="rs-bg-particles">
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
            <span class="rs-bg-bokeh"></span>
        </div>
    </div>

    <!-- Subtle right-edge mandala watermark -->
    <div class="rs-hero-v2-mandala" aria-hidden="true">
        <svg viewBox="0 0 320 320" fill="none" stroke="currentColor">
            <g stroke-width="1.15">
                <circle cx="160" cy="160" r="144" stroke-dasharray="3 5"/>
                <circle cx="160" cy="160" r="122"/>
                <circle cx="160" cy="160" r="88"/>
                <circle cx="160" cy="160" r="52"/>
                <circle cx="160" cy="160" r="22"/>
                <?php for ( $a = 0; $a < 12; $a++ ) : $deg = $a * 30; ?>
                    <path d="M160 38 C176 72 176 108 160 138 C144 108 144 72 160 38 Z" transform="rotate(<?php echo esc_attr( $deg ); ?> 160 160)"/>
                <?php endfor; ?>
                <?php for ( $b = 0; $b < 16; $b++ ) : $deg2 = $b * 22.5; ?>
                    <path d="M160 16 C170 30 168 42 160 52 C152 42 150 30 160 16 Z" transform="rotate(<?php echo esc_attr( $deg2 ); ?> 160 160)"/>
                <?php endfor; ?>
            </g>
        </svg>
    </div>

    <!-- Bottom layered organic sage waves -->
    <svg class="rs-hero-v2-waves" viewBox="0 0 1440 210" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <linearGradient id="rsWaveBack" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#dfe6d5" stop-opacity="0.55"/>
                <stop offset="55%" stop-color="#d7e1cc" stop-opacity="0.72"/>
                <stop offset="100%" stop-color="#c3d0b5" stop-opacity="0.9"/>
            </linearGradient>
            <linearGradient id="rsWaveFront" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#2c5938" stop-opacity="0.95"/>
                <stop offset="30%" stop-color="#7c966f" stop-opacity="0.55"/>
                <stop offset="70%" stop-color="#d9e3cf" stop-opacity="0.7"/>
                <stop offset="100%" stop-color="#a5b896" stop-opacity="0.88"/>
            </linearGradient>
        </defs>
        <path d="M0,130 C260,80 540,185 880,120 C1120,75 1300,45 1440,85 L1440,210 L0,210 Z" fill="url(#rsWaveBack)"/>
        <path d="M0,108 C145,125 220,200 470,206 C760,212 1080,122 1440,115 L1440,210 L0,210 Z" fill="url(#rsWaveFront)"/>
        <path d="M0,108 C145,125 220,200 470,206" fill="none" stroke="#c8ad70" stroke-width="1.6" stroke-opacity="0.7"/>
    </svg>

    <div class="rs-hero-v2-inner">
        <div class="rs-hero-v2-content">
            <div class="rs-hero-v2-eyebrow">
                <span class="rs-hero-v2-eyebrow-line" aria-hidden="true"></span>
                <span>RASHTROTTHANA YOGA</span>
            </div>

            <h1 class="rs-hero-v2-title">
                <span class="rs-hero-v2-line">Yoga for</span>
                <span class="rs-hero-v2-line rs-hero-v2-highlight">
                    <em>Healthier</em>
                    <svg class="rs-hero-v2-swoosh" viewBox="0 0 240 16" fill="none" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M4 11 C72 3 168 3 236 10" stroke="#bdd1ad" stroke-width="4.5" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="rs-hero-v2-line">Communities</span>
            </h1>

            <p class="rs-hero-v2-desc">Build physical health, mental balance and a more mindful society.</p>

            <div class="rs-hero-v2-actions">
                <a href="<?php echo esc_url( home_url( '/activities/' ) ); ?>" class="rs-hero-v2-btn rs-hero-v2-btn-primary">
                    <svg class="rs-hero-v2-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 4c2.2 3.2 2.2 6.8 0 10-2.2-3.2-2.2-6.8 0-10Z"/>
                        <path d="M12 14c-3.8-1-6.5-3.4-7.5-7 3.6.3 6.2 2.4 7.5 7Z"/>
                        <path d="M12 14c3.8-1 6.5-3.4 7.5-7-3.6.3-6.2 2.4-7.5 7Z"/>
                        <path d="M4 16.5c2.6.8 5.2.6 8-.5 2.8 1.1 5.4 1.3 8 .5-2.1 2.2-4.8 3.2-8 3.2s-5.9-1-8-3.2Z"/>
                    </svg>
                    <span>Explore Activities</span>
                    <svg class="rs-hero-v2-btn-arrow" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 10h12"/>
                        <path d="m11 5 5 5-5 5"/>
                    </svg>
                </a>

                <a href="<?php echo esc_url( home_url( '/centers/' ) ); ?>" class="rs-hero-v2-btn rs-hero-v2-btn-secondary">
                    <svg class="rs-hero-v2-btn-icon rs-hero-v2-pin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 21s-6.5-5.8-6.5-11a6.5 6.5 0 1 1 13 0c0 5.2-6.5 11-6.5 11Z"/>
                        <circle cx="12" cy="10" r="2.3"/>
                    </svg>
                    <span>Find a Center</span>
                </a>
            </div>
        </div>

        <div class="rs-hero-v2-visual">
            <!-- SVG ClipPath for organic pebble frame -->
            <svg width="0" height="0" class="rs-hero-v2-clip-defs" aria-hidden="true">
                <defs>
                    <clipPath id="rsHeroBlobClip" clipPathUnits="objectBoundingBox">
                        <path d="M 0.64,0.02 C 0.84,0.00 0.97,0.12 0.99,0.34 C 1.01,0.58 0.98,0.82 0.80,0.93 C 0.62,1.03 0.25,1.01 0.09,0.87 C -0.02,0.77 0.00,0.54 0.10,0.37 C 0.22,0.18 0.44,0.04 0.64,0.02 Z"/>
                    </clipPath>
                </defs>
            </svg>

            <!-- Delicate warm-gold curved arc behind top-left of pebble -->
            <svg class="rs-hero-v2-gold-arc" viewBox="0 0 320 260" fill="none" aria-hidden="true">
                <path d="M 28,245 C 24,135 125,36 275,26" stroke="#c8ae74" stroke-width="1.4" stroke-linecap="round"/>
            </svg>

            <!-- Floating sage-green lotus badge on upper-left rim -->
            <div class="rs-hero-v2-lotus-badge" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 5.5c2.7 3.8 2.7 8.4 0 12.2-2.7-3.8-2.7-8.4 0-12.2Z"/>
                    <path d="M16 17.7c-4.5-1.1-7.8-4-9-8.3 4.3.4 7.4 3 9 8.3Z"/>
                    <path d="M16 17.7c4.5-1.1 7.8-4 9-8.3-4.3.4-7.4 3-9 8.3Z"/>
                    <path d="M5.5 19.8c3.2 1 6.6.8 10.5-.6 3.9 1.4 7.3 1.6 10.5.6-2.7 2.8-6.2 4.2-10.5 4.2s-7.8-1.4-10.5-4.2Z"/>
                </svg>
            </div>

            <!-- Organic clipped real community yoga photo slider -->
            <div class="rs-hero-v2-blob-frame" data-hero-slider data-slide-count="<?php echo esc_attr( count( $hero_slides ) ); ?>">
                <div class="rs-hero-slider-track">
                    <?php foreach ( $hero_slides as $s_idx => $slide ) : ?>
                        <img class="rs-hero-v2-photo rs-hero-slide <?php echo $s_idx === 0 ? 'is-active' : ''; ?>"
                             src="<?php echo esc_url( $slide['url'] ); ?>"
                             alt="<?php echo esc_attr( $slide['alt'] ?: $slide['title'] ); ?>"
                             <?php echo $s_idx === 0 ? 'fetchpriority="high"' : 'loading="eager" decoding="async"'; ?>>
                    <?php endforeach; ?>
                </div>
                <div class="rs-human-sun-sheen" aria-hidden="true"></div>
                <?php if ( count( $hero_slides ) > 1 ) : ?>
                    <div class="rs-hero-slider-controls" aria-label="Hero image slider controls">
                        <button type="button" class="rs-hero-slider-btn rs-hero-slider-prev" aria-label="Previous hero image">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                        </button>
                        <div class="rs-hero-slider-dots" role="tablist" aria-label="Choose hero slide">
                            <?php foreach ( $hero_slides as $d_idx => $slide ) : ?>
                                <button type="button"
                                        class="rs-hero-slider-dot <?php echo $d_idx === 0 ? 'is-active' : ''; ?>"
                                        data-slide-index="<?php echo esc_attr( $d_idx ); ?>"
                                        aria-label="<?php echo esc_attr( 'Slide ' . ( $d_idx + 1 ) ); ?>"
                                        aria-pressed="<?php echo $d_idx === 0 ? 'true' : 'false'; ?>"></button>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="rs-hero-slider-btn rs-hero-slider-next" aria-label="Next hero image">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Green leaf crescent hugging outer lower-right pebble rim (behind photo frame) -->
            <svg class="rs-hero-v2-rim-accent" viewBox="0 0 100 100" preserveAspectRatio="none" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="rsRimGrad" x1="40%" y1="100%" x2="100%" y2="40%">
                        <stop offset="0%" stop-color="#5d7949" stop-opacity="0.96"/>
                        <stop offset="55%" stop-color="#7c9866" stop-opacity="0.94"/>
                        <stop offset="100%" stop-color="#b4c8a0" stop-opacity="0.88"/>
                    </linearGradient>
                </defs>
                <path d="M 46,98 C 68,103 87,97 96,83 C 103,72 103,56 99,42 C 94,65 76,86 46,98 Z" fill="url(#rsRimGrad)"/>
            </svg>
        </div>
    </div>

    <!-- Floating 4-stat pill bar -->
    <div class="rs-hero-v2-stats-wrap">
        <div class="rs-hero-v2-stats" aria-label="Key impact highlights">
            <?php foreach ( $hero_stats as $stat ) : ?>
                <div class="rs-hero-v2-stat-item">
                    <div class="rs-hero-v2-stat-icon">
                        <?php echo $stat['icon']; ?>
                    </div>
                    <div class="rs-hero-v2-stat-text">
                        <strong><?php echo esc_html( $stat['value'] ); ?></strong>
                        <span><?php echo esc_html( $stat['label'] ); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
