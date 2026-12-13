<?php
/**
 * Asset Enqueuing — Rashtrotthana Yoga
 *
 * Centralizes all wp_enqueue_style / wp_enqueue_script calls.
 * Per-page CSS and JS are enqueued conditionally so they only load on the
 * relevant page — better performance and easier cache-busting.
 */

if ( ! function_exists( 'rashtrotthana_enqueue_assets' ) ) :

function rashtrotthana_enqueue_assets() {

    // ── Global Styles ─────────────────────────────────────────────────────────
    $main_css_path = get_stylesheet_directory() . '/style.css';
    wp_enqueue_style(
        'rashtrotthana-style',
        get_stylesheet_uri(),
        array(),
        file_exists( $main_css_path ) ? (string) filemtime( $main_css_path ) : '1.2.1'
    );

    wp_enqueue_style(
        'rashtrotthana-inner-pages',
        get_template_directory_uri() . '/assets/css/inner-pages.css',
        array( 'rashtrotthana-style' ),
        '2.2.0'
    );

    wp_enqueue_style(
        'rashtrotthana-theme-refresh',
        get_template_directory_uri() . '/assets/css/theme-refresh.css',
        array( 'rashtrotthana-style', 'rashtrotthana-inner-pages' ),
        '1.0.1'
    );

    wp_enqueue_style(
        'rashtrotthana-theme-animations',
        get_template_directory_uri() . '/assets/css/theme-animations.css',
        array( 'rashtrotthana-theme-refresh' ),
        '1.0.0'
    );

    // ── Global Scripts ────────────────────────────────────────────────────────
    wp_enqueue_script(
        'rashtrotthana-theme-animations',
        get_template_directory_uri() . '/assets/js/theme-animations.js',
        array(),
        '1.0.0',
        true
    );

    wp_enqueue_script(
        'rashtrotthana-inner-pages',
        get_template_directory_uri() . '/assets/js/inner-pages.js',
        array(),
        '1.0.0',
        true
    );

    wp_enqueue_script(
        'rashtrotthana-navigation',
        get_template_directory_uri() . '/assets/js/navigation.js',
        array(),
        '1.0.2',
        true
    );

    // ── Homepage & About Us ───────────────────────────────────────────────────
    if ( is_front_page() || is_page( 'about-us' ) ) {
        wp_enqueue_style(
            'rashtrotthana-homepage-effects',
            get_template_directory_uri() . '/assets/css/homepage-effects.css',
            array( 'rashtrotthana-style' ),
            '2.0.3'
        );
        wp_enqueue_script(
            'rashtrotthana-homepage-effects',
            get_template_directory_uri() . '/assets/js/homepage-effects.js',
            array(),
            '2.0.3',
            true
        );
    }

    // ── Dedicated Mobile & Tablet Overrides (strictly scoped to <= 992px) ────
    $mobile_css_path = get_template_directory() . '/assets/css/mobile-responsive.css';
    wp_enqueue_style(
        'rashtrotthana-mobile-responsive',
        get_template_directory_uri() . '/assets/css/mobile-responsive.css',
        array( 'rashtrotthana-theme-animations' ),
        file_exists( $mobile_css_path ) ? (string) filemtime( $mobile_css_path ) : '1.0.0'
    );

    // ── Site-Wide Unified V2 Design System (All Pages) ────────────────────────
    $site_v2_css_path = get_template_directory() . '/assets/css/site-theme-v2.css';
    wp_enqueue_style(
        'rashtrotthana-site-theme-v2',
        get_template_directory_uri() . '/assets/css/site-theme-v2.css',
        array( 'rashtrotthana-mobile-responsive' ),
        file_exists( $site_v2_css_path ) ? (string) filemtime( $site_v2_css_path ) : '1.0.0'
    );

    // ── Homepage Hero V2 ──────────────────────────────────────────────────────
    if ( is_front_page() ) {
        $hero_v2_css_path = get_template_directory() . '/assets/css/home-hero-v2.css';
        wp_enqueue_style(
            'rashtrotthana-home-hero-v2',
            get_template_directory_uri() . '/assets/css/home-hero-v2.css',
            array( 'rashtrotthana-site-theme-v2' ),
            file_exists( $hero_v2_css_path ) ? (string) filemtime( $hero_v2_css_path ) : '1.0.0'
        );
    }

    // ── Activities Page ───────────────────────────────────────────────────────
    // NOTE: page-activities.css / page-activities.js do NOT exist yet.
    // They will be created when inline <style> and <script> blocks are
    // extracted from page-activities.php (Phase 2 of the refactoring).
    /*
    if ( is_page( 'activities' ) ) {
        wp_enqueue_style(
            'rashtrotthana-activities',
            get_template_directory_uri() . '/assets/css/page-activities.css',
            array( 'rashtrotthana-inner-pages' ),
            '1.0.0'
        );
        wp_enqueue_script(
            'rashtrotthana-activities',
            get_template_directory_uri() . '/assets/js/page-activities.js',
            array(),
            '1.0.0',
            true
        );
    }
    */

    // ── Centers Page ──────────────────────────────────────────────────────────
    /*
    if ( is_page( 'centers' ) ) {
        wp_enqueue_style(
            'rashtrotthana-centers',
            get_template_directory_uri() . '/assets/css/page-centers.css',
            array( 'rashtrotthana-inner-pages' ),
            '1.0.0'
        );
        wp_enqueue_script(
            'rashtrotthana-centers',
            get_template_directory_uri() . '/assets/js/page-centers.js',
            array(),
            '1.0.0',
            true
        );
    }
    */

    // ── Events Page ───────────────────────────────────────────────────────────
    /*
    if ( is_page( 'events' ) ) {
        wp_enqueue_style(
            'rashtrotthana-events',
            get_template_directory_uri() . '/assets/css/page-events.css',
            array( 'rashtrotthana-inner-pages' ),
            '1.0.0'
        );
        wp_enqueue_script(
            'rashtrotthana-events',
            get_template_directory_uri() . '/assets/js/page-events.js',
            array(),
            '1.0.0',
            true
        );
    }
    */

    // ── Gallery Page ──────────────────────────────────────────────────────────
    /*
    if ( is_page( 'gallery' ) ) {
        wp_enqueue_style(
            'rashtrotthana-gallery',
            get_template_directory_uri() . '/assets/css/page-gallery.css',
            array( 'rashtrotthana-inner-pages' ),
            '1.0.0'
        );
        wp_enqueue_script(
            'rashtrotthana-gallery',
            get_template_directory_uri() . '/assets/js/page-gallery.js',
            array(),
            '1.0.0',
            true
        );
    }
    */

    // ── Contact Page ─────────────────────────────────────────────────────────
    /*
    if ( is_page( 'contact-us' ) ) {
        wp_enqueue_style(
            'rashtrotthana-contact',
            get_template_directory_uri() . '/assets/css/page-contact.css',
            array( 'rashtrotthana-inner-pages' ),
            '1.0.0'
        );
        wp_enqueue_script(
            'rashtrotthana-contact',
            get_template_directory_uri() . '/assets/js/page-contact.js',
            array(),
            '1.0.0',
            true
        );
    }
    */
}

add_action( 'wp_enqueue_scripts', 'rashtrotthana_enqueue_assets' );

endif;
