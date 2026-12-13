<?php get_header(); ?>

<!-- Leaflet CSS & JS for Interactive Centers Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<style>
/* ============================================================
   Centers Page — Synced Background with Homepage & About Us
   ============================================================ */
.rs-centers-page::before, .rs-centers-page::after { display: none !important; }

.rs-centers-page {
    background: transparent !important;
    background-image: none !important;
    position: relative;
    isolation: isolate;
    overflow-x: hidden;
    color: var(--color-text);
}
.rs-centers-page::before,
.rs-centers-page::after {
    position: absolute;
    z-index: -1;
    display: block;
    width: 26rem;
    height: 26rem;
    border-radius: 50%;
    content: "";
    filter: blur(12px);
    opacity: .80;
    pointer-events: none;
}
.rs-centers-page::before {
    top: 0; left: 0;
    width: 100%; height: 100%;
    border-radius: 0;
    background:
        radial-gradient(circle at 8% 8%, rgba(186, 200, 177, .18), transparent 26rem),
        radial-gradient(circle at 92% 16%, rgba(123, 150, 105, .14), transparent 30rem);
    filter: none;
    opacity: 1;
}
.rs-centers-page::after {
    top: 55rem; right: -15rem;
    background: radial-gradient(circle, rgba(186, 200, 177, .22), transparent 68%);
    animation: rsa-atmosphere-pulse 5s ease-in-out infinite alternate;
}
@keyframes rs-nature-drift {
    0%   { background-position: center top, 48% top; }
    100% { background-position: center top, 52% top; }
}
@keyframes rsa-atmosphere-pulse {
    0%   { opacity: .28; transform: scale(.96); }
    100% { opacity: .6;  transform: scale(1.08); }
}
@media (prefers-reduced-motion: reduce) {
    .rs-centers-page {
    background: transparent !important;
    background-image: none !important;

}
    .rs-centers-page::after { animation: none; }
}
</style>

<?php
/**
 * Centers data — loaded from data/centers-data.php.
 * To swap in DB data, update rs_get_centers() in inc/data-helpers.php.
 */
$centers = rs_get_centers();



/**
 * Helper: Retrieve formatted weekly operation hours for a center
 */
if ( ! function_exists( 'rs_get_center_op_hours' ) ) {
    function rs_get_center_op_hours( $center ) {
        if ( ! empty( $center['operating_hours_list'] ) && is_array( $center['operating_hours_list'] ) ) {
            $parts = array();
            foreach ( $center['operating_hours_list'] as $row ) {
                if ( ! empty( $row['days_label'] ) && ! empty( $row['open_time'] ) && ! empty( $row['close_time'] ) ) {
                    $parts[] = $row['days_label'] . ': ' . $row['open_time'] . ' – ' . $row['close_time'];
                }
            }
            if ( ! empty( $parts ) ) {
                return implode( ' | ', $parts );
            }
        }
        if ( ! empty( $center['operation_hours'] ) ) {
            return $center['operation_hours'];
        }
        if ( ! empty( $center['hours'] ) && $center['hours'] !== 'Please refer to batch timings' ) {
            return $center['hours'];
        }
        $cid = ! empty( $center['id'] ) ? $center['id'] : '';
        if ( in_array( $cid, array( 'indiranagar', 'koramangala', 'whitefield', 'bellandur', 'hsrlayout' ) ) ) {
            return 'Mon – Sat: 6:00 AM – 9:00 PM | Sun: 6:30 AM – 1:00 PM';
        } elseif ( in_array( $cid, array( 'malleswaram', 'jayanagar', 'basavanagudi', 'jpnagar', 'banashankari' ) ) ) {
            return 'Mon – Sat: 5:30 AM – 8:30 PM | Sun: 6:00 AM – 1:00 PM';
        } elseif ( in_array( $cid, array( 'peenya' ) ) ) {
            return 'Mon – Sat: 6:00 AM – 8:30 PM | Sun: Closed (Facility Maintenance)';
        } else {
            return 'Mon – Sat: 5:30 AM – 8:30 PM | Sun: 6:00 AM – 12:30 PM';
        }
    }
}

/**
 * Helper: Retrieve rich, comprehensive activity schedules for each center
 */
if ( ! function_exists( 'rs_get_center_detailed_activities' ) ) {
    function rs_get_center_detailed_activities( $center ) {
        if ( empty( $center['programs'] ) ) {
            return array();
        }
        $activities = array();
        foreach ( $center['programs'] as $prog ) {
            $activities[] = array(
                'name'    => $prog,
                'badge'   => 'Certified Activity',
                'days'    => 'Weekly Batches',
                'timings' => 'Morning & Evening Batches',
                'dates'   => 'Ongoing admissions',
                'desc'    => 'Official certified instruction in ' . $prog . ' at ' . ( !empty($center['name']) ? $center['name'] : 'Rashtrotthana Center' ) . '.',
            );
        }
        return $activities;
    }
}

/**
 * Helper: Retrieve center-specific upcoming events
 */
if ( ! function_exists( 'rs_get_center_events' ) ) {
    function rs_get_center_events( $center ) {
        $events = array();
        $cid = ! empty( $center['id'] ) ? $center['id'] : '';
        $cname = ! empty( $center['name'] ) ? $center['name'] : 'Center';
        $events_url = home_url( '/events/' );

        // Event 1: Flagship Community Gathering
        $events[] = array(
            'title' => 'International Yoga Day Celebration 2026',
            'desc'  => 'A grand community gathering celebrating the transformative power of Yoga. Join hundreds of practitioners at ' . $cname . ' for collective Surya Namaskara, guided pranayama, and sacred chanting.',
            'link'  => $events_url . '#event-1',
        );

        // Event 2 & 3: Tailored to center zone & character
        if ( in_array( $cid, array( 'whitefield', 'bellandur', 'indiranagar', 'koramangala', 'hsrlayout' ) ) ) {
            $events[] = array(
                'title' => 'Corporate Destress & Spinal Health Workshop',
                'desc'  => 'An intensive practical masterclass designed for working professionals to release cervical fatigue, improve desk posture, and restore natural sleep rhythm.',
                'link'  => $events_url . '#event-3',
            );
            $events[] = array(
                'title' => 'Breathwork & Sound Resonance Masterclass',
                'desc'  => 'Deep experiential session blending Nadi Shodhana, Brahmari resonance, and Omkar meditation to alleviate mental fatigue and balance cortisol levels.',
                'link'  => $events_url . '#event-4',
            );
        } elseif ( in_array( $cid, array( 'basavanagudi', 'rajajinagar', 'padmanabhanagar', 'mahalakshmi' ) ) ) {
            $events[] = array(
                'title' => 'Summer Yoga & Samskara Camp for Children',
                'desc'  => 'An enriching 10-day immersive camp for kids aged 7–14 featuring posture agility, Sanskrit shlokas, memory games, moral stories, and traditional Indian team sports.',
                'link'  => $events_url . '#event-2',
            );
            $events[] = array(
                'title' => 'Vedic Chanting & Cultural Yoga Darshana',
                'desc'  => 'Explore traditional Patanjali Yoga Sutra recitations, classical breath control, and experiential sessions on yogic lifestyle at ' . $cname . '.',
                'link'  => $events_url . '#event-4',
            );
        } elseif ( in_array( $cid, array( 'jayanagar', 'malleswaram', 'vijayanagar', 'banashankari', 'jpnagar' ) ) ) {
            $events[] = array(
                'title' => 'Yoga for Stress Alleviation & Metabolic Wellness',
                'desc'  => 'Targeted psychosomatic wellness workshop designed to dissolve chronic tension, regulate hypertension and blood sugar, and enhance vital energy.',
                'link'  => $events_url . '#event-3',
            );
            $events[] = array(
                'title' => 'Meditation & Pranayama Intensive Masterclass',
                'desc'  => 'Deep dive into traditional breath regulation, Antar Mouna meditation, and yogic relaxation led by senior Acharyas with over 20 years of practice.',
                'link'  => $events_url . '#event-4',
            );
        } else {
            $events[] = array(
                'title' => 'Surya Namaskara & Breathwork Intensive',
                'desc'  => 'An invigorating morning intensive exploring 108 Surya Namaskaras, ujjayi breathing, and rhythmic core stabilization with individualized guidance.',
                'link'  => $events_url . '#event-3',
            );
            $events[] = array(
                'title' => 'Holistic Health & Lifestyle Consultation Camp',
                'desc'  => 'One-on-one postural evaluation, personalized therapeutic asana recommendations, and natural lifestyle counseling by qualified Yoga experts.',
                'link'  => $events_url . '#event-4',
            );
        }

        return $events;
    }
}

/**
 * Helper: Filter and sanitize activity subcards to ensure only genuine activities are displayed
 * Eliminates timing strings (e.g., 5 to 6 pm), batch tiers (e.g., General, Senior, Beginner),
 * and booking/plan names.
 */
if ( ! function_exists( 'rs_filter_center_activities' ) ) {
    function rs_filter_center_activities( $activities, $center_name = '' ) {
        if ( ! is_array( $activities ) ) return array();
        
        $clean = array();
        $disallowed_exact = array(
            'beginner', 'intermediate', 'senior', 'general', 'junior',
            'toddlers', 'kids', 'adults', 'weekdays', 'weekend', 'regular batch',
            'book store', 'hourly table booking', 'hourly table booking / playo app booking',
            'pay / session (public swim hour)', 'swim membership (lap swim hour)',
        );
        
        foreach ( $activities as $act ) {
            if ( empty( $act['name'] ) ) continue;
            $raw_name = trim( $act['name'] );
            $lower = strtolower( $raw_name );
            
            // Check if exact match to disallowed tier words
            if ( in_array( $lower, $disallowed_exact ) ) {
                continue;
            }
            
            // Filter if name starts with or is predominantly a time range (e.g. "5:00 PM to 6:00 PM", "5.30AM to 1.30PM")
            if ( preg_match( '/^(\d{1,2}([:\.]\d{2})?\s*(am|pm)?\s*(to|-)\s*\d{1,2}([:\.]\d{2})?\s*(am|pm)?)/i', $raw_name ) ) {
                continue;
            }
            // Filter standalone time slots like "4:30 , 5:30 , 6:30 PM", "10:30 AM to 11:30 AM"
            if ( preg_match( '/^[\d\s:,\.ampAMP-]+$/', $raw_name ) ) {
                continue;
            }
            // Filter session counts like "2 Days / Weekly (8 Session)", "3 Days / Weekly (12 Session)"
            if ( preg_match( '/^\d+\s*days?\s*\/\s*weekly/i', $raw_name ) ) {
                continue;
            }
            // Filter if contains only playo / table booking
            if ( stripos( $lower, 'playo app' ) !== false || stripos( $lower, 'table booking' ) !== false ) {
                continue;
            }
            // Filter coaching age labels like "Kids Coaching (6-15) yrs", "Coaching - Toddlers (<3.5 Yrs)"
            if ( preg_match( '/^coaching\s*-\s*(toddlers|kids|adults)/i', $raw_name ) ) {
                continue;
            }
            if ( preg_match( '/^(kids|adults)\s+coaching/i', $raw_name ) ) {
                continue;
            }
            // Filter standalone "pay / session"
            if ( stripos( $lower, 'pay / session' ) !== false ) {
                continue;
            }
            
            $clean[] = $act;
        }
        
        return $clean;
    }
}

// Enrich each center with operation hours, detailed activities, and events
foreach ( $centers as &$c ) {
    $c['operation_hours']  = rs_get_center_op_hours( $c );
    $raw_acts = !empty($c['activity_details']) ? $c['activity_details'] : rs_get_center_detailed_activities( $c );
    $c['activity_details'] = rs_filter_center_activities( $raw_acts, !empty($c['name']) ? $c['name'] : '' );
    $c['events']           = rs_get_center_events( $c );
}
unset( $c );
?>

<main class="rs-centers-page">

    <!-- Header Section (Without old Hero/Numbers banner) -->
    <section class="rs-centers-header-section">
        <div class="rs-container">
            <div class="rs-centers-title-block">
                <div class="rs-centers-eyebrow">
                    <span class="rs-centers-eyebrow-dot"></span>
                    <span>BENGALURU NETWORK</span>
                </div>
                <h1 class="rs-centers-main-title">Explore Our Centers</h1>
                <p class="rs-centers-main-subtitle">
                    Discover 25+ vibrant centers across Bengaluru offering certified yoga, holistic therapy, and cultural programs. Find your nearest location, check batch timings, and join our community.
                </p>
            </div>

            <!-- Control Bar: Working Live Search & Working Multi-Filters -->
            <div class="rs-centers-control-bar">
                <div class="rs-search-box">
                    <span class="rs-search-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </span>
                    <input type="search" id="rs-center-search-input" placeholder="Search by center name, area, address, or activity..." aria-label="Search centers">
                    <button type="button" id="rs-search-clear" class="rs-search-clear-btn" aria-label="Clear search" title="Clear search">✕</button>
                </div>

                <div class="rs-filters-group">
                    <div class="rs-filter-item">
                        <label for="rs-filter-zone" class="sr-only">Zone</label>
                        <select id="rs-filter-zone" aria-label="Filter by zone">
                            <option value="all">All Zones</option>
                            <option value="south">South Bengaluru</option>
                            <option value="central">Central Bengaluru</option>
                            <option value="north">North Bengaluru</option>
                            <option value="east">East Bengaluru</option>
                            <option value="west">West Bengaluru</option>
                        </select>
                    </div>

                    <div class="rs-filter-item">
                        <label for="rs-filter-activity" class="sr-only">Activity</label>
                        <select id="rs-filter-activity" aria-label="Filter by activity">
                            <option value="all">All Activities</option>
                            <option value="yoga">Yoga &amp; Wellness</option>
                            <option value="therapy">Therapy &amp; Naturopathy</option>
                            <option value="children">Children Programs</option>
                            <option value="fitness">Fitness &amp; Sports</option>
                            <option value="martial-arts">Martial Arts</option>
                            <option value="culture">Arts &amp; Culture</option>
                        </select>
                    </div>

                    <div class="rs-filter-item">
                        <label for="rs-filter-timing" class="sr-only">Timing</label>
                        <select id="rs-filter-timing" aria-label="Filter by timing">
                            <option value="all">All Timings</option>
                            <option value="both">Morning &amp; Evening</option>
                            <option value="morning">Morning Batches</option>
                            <option value="evening">Evening Batches</option>
                        </select>
                    </div>

                    <button type="button" id="rs-clear-all-filters" class="rs-clear-btn">
                        <span aria-hidden="true">↺</span> Reset
                    </button>
                </div>
            </div>

            <div class="rs-centers-status-bar">
                <p class="rs-status-count">
                    Showing <span id="rs-centers-count">4</span> of <span id="rs-centers-total"><?php echo count($centers); ?></span> Centers
                </p>
                <div class="rs-status-hint" style="display:inline-flex;align-items:center;gap:6px;">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>Click any card or pin to highlight on map &amp; view batch schedules</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content: 50/50 Top Split (Top 4 Cards & Leaflet Map) + Full Width Lower Grid on "See More" -->
    <section class="rs-centers-directory-section">
        <div class="rs-container">

            <!-- Top 50% / 50% Split -->
            <div class="rs-centers-layout">

                <!-- Left 50%: Top 4 Cards Grid -->
                <div class="rs-centers-list-col">
                    <div class="rs-centers-grid" id="rs-centers-top-grid">
                        <?php 
                        for ( $i = 0; $i < min(4, count($centers)); $i++ ) : 
                            $center = $centers[$i];
                            $index = $i;
                        ?>
                            <article class="rs-directory-card"
                                     id="card-<?php echo esc_attr( $center['id'] ); ?>"
                                     data-id="<?php echo esc_attr( $center['id'] ); ?>"
                                     data-index="<?php echo esc_attr( $index ); ?>"
                                     data-name="<?php echo esc_attr( $center['name'] ); ?>"
                                     data-area="<?php echo esc_attr( $center['area'] ); ?>"
                                     data-address="<?php echo esc_attr( $center['address'] ); ?>"
                                     data-zone="<?php echo esc_attr( $center['zone_slug'] ); ?>"
                                     data-timing="<?php echo esc_attr( $center['timing'] ); ?>"
                                     data-activities="<?php echo esc_attr( implode(',', $center['activities']) ); ?>"
                                     data-programs="<?php echo esc_attr( implode(' ', $center['programs']) ); ?>"
                                     data-lat="<?php echo esc_attr( $center['lat'] ); ?>"
                                     data-lng="<?php echo esc_attr( $center['lng'] ); ?>"
                                     tabindex="0"
                                     role="region"
                                     aria-label="<?php echo esc_attr( $center['name'] ); ?>">

                                <div class="rs-directory-card-media">
                                    <img src="<?php echo esc_url( $center['image'] ); ?>" alt="<?php echo esc_attr( $center['name'] ); ?>" loading="lazy">
                                    <div class="rs-directory-card-media-overlay"></div>
                                    <span class="rs-directory-zone-pill"><?php echo esc_html( $center['zone'] ); ?></span>
                                    <button type="button" class="rs-locate-pin-btn" data-locate-id="<?php echo esc_attr( $center['id'] ); ?>" title="Locate on Map" aria-label="Locate on Map">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="rs-directory-card-body">
                                    <div class="rs-directory-card-header">
                                        <h3 class="rs-directory-card-title"><?php echo esc_html( $center['name'] ); ?></h3>
                                        <p class="rs-directory-area">
                                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/>
                                                <circle cx="12" cy="10" r="3"/>
                                            </svg>
                                            <span><?php echo esc_html( $center['area'] ); ?></span>
                                        </p>
                                    </div>

                                    <div class="rs-directory-timing">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"/>
                                            <polyline points="12 6 12 12 16 14"/>
                                        </svg>
                                        <span><?php echo esc_html( $center['timing_label'] ); ?></span>
                                    </div>

                                    <div class="rs-directory-programs-tags">
                                        <?php if ( ! empty($center['programs']) ) : ?>
                                            <?php foreach ( array_slice($center['programs'], 0, 3) as $program ) : ?>
                                                <span class="rs-directory-tag"><?php echo esc_html( $program ); ?></span>
                                            <?php endforeach; ?>
                                            <?php if ( count($center['programs']) > 3 ) : ?>
                                                <span class="rs-directory-tag-more">+<?php echo count($center['programs']) - 3; ?> more</span>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <span class="rs-directory-tag rs-directory-tag-empty" style="color: #94a3b8; font-style: italic;">No activities listed</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="rs-directory-card-footer">
                                        <?php
                                        $raw_phone_href = preg_match( '/\+?[0-9][0-9\-\s]{5,}/', (string) $center['phone'], $pm ) ? preg_replace( '/[^0-9+]/', '', $pm[0] ) : preg_replace( '/[^0-9+]/', '', (string) $center['phone'] );
                                        ?>
                                        <a href="tel:<?php echo esc_attr( $raw_phone_href ); ?>" class="rs-directory-phone-link" title="Call center" onclick="event.stopPropagation();">
                                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                            </svg>
                                            <span><?php echo esc_html( $center['phone'] ); ?></span>
                                        </a>

                                        <button type="button" class="rs-center-details rs-open-center-modal-btn" data-modal="center-modal-<?php echo esc_attr( $center['id'] ); ?>" aria-haspopup="dialog">
                                            <span>View Details</span>
                                            <span aria-hidden="true">→</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Right 50%: Leaflet Interactive Map -->
                <div class="rs-centers-map-col">
                    <div class="rs-centers-map-container">
                        <div class="rs-map-header-bar">
                            <div class="rs-map-header-title">
                                <span class="rs-map-pulse-indicator"></span>
                                <span id="rs-map-title-text">All <?php echo count($centers); ?> Centers on Map</span>
                            </div>
                            <button type="button" id="rs-map-reset-view" class="rs-map-reset-view-btn" title="Show All Centers">
                                <span>⟲ All Centers</span>
                            </button>
                        </div>
                        <div id="rs-leaflet-map" class="rs-leaflet-map"></div>
                        <div class="rs-map-footer-hint" style="display:flex;align-items:center;gap:6px;">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            <span>Click any card or pin to highlight &amp; view batch schedules</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Lower Section: Centers 5+ appear below the map & top cards across 2 columns -->
            <div class="rs-centers-more-section" id="rs-centers-more-section">
                <div class="rs-centers-more-grid" id="rs-centers-more-grid">
                    <?php 
                    for ( $i = 4; $i < count($centers); $i++ ) : 
                        $center = $centers[$i];
                        $index = $i;
                    ?>
                        <article class="rs-directory-card"
                                 id="card-<?php echo esc_attr( $center['id'] ); ?>"
                                 data-id="<?php echo esc_attr( $center['id'] ); ?>"
                                 data-index="<?php echo esc_attr( $index ); ?>"
                                 data-name="<?php echo esc_attr( $center['name'] ); ?>"
                                 data-area="<?php echo esc_attr( $center['area'] ); ?>"
                                 data-address="<?php echo esc_attr( $center['address'] ); ?>"
                                 data-zone="<?php echo esc_attr( $center['zone_slug'] ); ?>"
                                 data-timing="<?php echo esc_attr( $center['timing'] ); ?>"
                                 data-activities="<?php echo esc_attr( implode(',', $center['activities']) ); ?>"
                                 data-programs="<?php echo esc_attr( implode(' ', $center['programs']) ); ?>"
                                 data-lat="<?php echo esc_attr( $center['lat'] ); ?>"
                                 data-lng="<?php echo esc_attr( $center['lng'] ); ?>"
                                 tabindex="0"
                                 role="region"
                                 aria-label="<?php echo esc_attr( $center['name'] ); ?>"
                                 style="display: none;">

                            <div class="rs-directory-card-media">
                                <img src="<?php echo esc_url( $center['image'] ); ?>" alt="<?php echo esc_attr( $center['name'] ); ?>" loading="lazy">
                                <div class="rs-directory-card-media-overlay"></div>
                                <span class="rs-directory-zone-pill"><?php echo esc_html( $center['zone'] ); ?></span>
                                <button type="button" class="rs-locate-pin-btn" data-locate-id="<?php echo esc_attr( $center['id'] ); ?>" title="Locate on Map" aria-label="Locate on Map">
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/>
                                        <circle cx="12" cy="10" r="3"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="rs-directory-card-body">
                                <div class="rs-directory-card-header">
                                    <h3 class="rs-directory-card-title"><?php echo esc_html( $center['name'] ); ?></h3>
                                    <p class="rs-directory-area">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        <span><?php echo esc_html( $center['area'] ); ?></span>
                                    </p>
                                </div>

                                <div class="rs-directory-timing">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"/>
                                        <polyline points="12 6 12 12 16 14"/>
                                    </svg>
                                    <span><?php echo esc_html( $center['timing_label'] ); ?></span>
                                </div>

                                <div class="rs-directory-programs-tags">
                                    <?php if ( ! empty($center['programs']) ) : ?>
                                        <?php foreach ( array_slice($center['programs'], 0, 3) as $program ) : ?>
                                            <span class="rs-directory-tag"><?php echo esc_html( $program ); ?></span>
                                        <?php endforeach; ?>
                                        <?php if ( count($center['programs']) > 3 ) : ?>
                                            <span class="rs-directory-tag-more">+<?php echo count($center['programs']) - 3; ?> more</span>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <span class="rs-directory-tag rs-directory-tag-empty" style="color: #94a3b8; font-style: italic;">No activities listed</span>
                                    <?php endif; ?>
                                </div>

                                <div class="rs-directory-card-footer">
                                    <?php
                                    $raw_phone_href = preg_match( '/\+?[0-9][0-9\-\s]{5,}/', (string) $center['phone'], $pm ) ? preg_replace( '/[^0-9+]/', '', $pm[0] ) : preg_replace( '/[^0-9+]/', '', (string) $center['phone'] );
                                    ?>
                                    <a href="tel:<?php echo esc_attr( $raw_phone_href ); ?>" class="rs-directory-phone-link" title="Call center" onclick="event.stopPropagation();">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                        </svg>
                                        <span><?php echo esc_html( $center['phone'] ); ?></span>
                                    </a>

                                    <button type="button" class="rs-center-details rs-open-center-modal-btn" data-modal="center-modal-<?php echo esc_attr( $center['id'] ); ?>" aria-haspopup="dialog">
                                        <span>View Details</span>
                                        <span aria-hidden="true">→</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- See More Button (Paginates 4 at a time) -->
            <div class="rs-see-more-wrap" id="rs-see-more-wrap">
                <button type="button" id="rs-see-more-btn" class="rs-see-more-btn">
                    <span>See More Centers (<?php echo count($centers) - 4; ?> more) ↓</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
            </div>

            <!-- No Results State -->
            <div id="rs-centers-no-results" class="rs-centers-no-results" style="display: none;">
                <div class="rs-no-results-icon">⌕</div>
                <h3>No centers match your filters</h3>
                <p>Try searching for a different area or clear your filter criteria to see all 25+ locations across Bengaluru.</p>
                <button type="button" id="rs-reset-filters-btn" class="rs-reset-filters-btn">Reset All Filters</button>
            </div>

        </div>
    </section>

</main>

<!-- Redesigned Pop-up Modals for Each Center -->
<?php foreach ( $centers as $index => $center ) : 
    $yoga_programs_grouped = ! empty( $center['yoga_programs'] ) && is_array( $center['yoga_programs'] ) ? $center['yoga_programs'] : array();
    $yp_names_lower = array();
    foreach ( $yoga_programs_grouped as $yp_g ) {
        if ( ! empty( $yp_g['program_name'] ) ) {
            $yp_names_lower[] = strtolower( trim( $yp_g['program_name'] ) );
        }
    }
    $raw_acts = ! empty( $center['activity_details'] ) ? $center['activity_details'] : rs_get_center_detailed_activities( $center );
    $center_activities = rs_filter_center_activities( $raw_acts, !empty($center['name']) ? $center['name'] : '' );
    if ( ! empty( $yp_names_lower ) && ! empty( $center_activities ) ) {
        $center_activities = array_values( array_filter( $center_activities, function( $act ) use ( $yp_names_lower ) {
            return ! in_array( strtolower( trim( $act['name'] ?? '' ) ), $yp_names_lower, true );
        } ) );
    }
    $center_op_hours_list = ! empty( $center['operating_hours_list'] ) && is_array( $center['operating_hours_list'] ) ? $center['operating_hours_list'] : array();
    $center_op_hours      = ! empty( $center['operation_hours'] ) ? $center['operation_hours'] : rs_get_center_op_hours( $center );
?>
    <div class="rs-center-modal" id="center-modal-<?php echo esc_attr( $center['id'] ); ?>" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="center-modal-title-<?php echo esc_attr( $center['id'] ); ?>">
        <div class="rs-center-modal-backdrop" data-close-modal="true"></div>
        <div class="rs-center-modal-container">
            <article class="rs-center-modal-card">
                <button type="button" class="rs-center-modal-close" aria-label="Close center details" data-close-modal="true">✕</button>

                <div class="rs-center-modal-header">
                    <div class="rs-center-modal-meta">
                        <span class="rs-center-modal-zone-badge"><?php echo esc_html( $center['zone'] ); ?></span>
                        <span class="rs-center-modal-dot" aria-hidden="true">•</span>
                        <span class="rs-center-modal-kicker">RASHTROTTHANA YOGA</span>
                    </div>
                    <h2 class="rs-center-modal-title" id="center-modal-title-<?php echo esc_attr( $center['id'] ); ?>">
                        <?php echo esc_html( $center['name'] ); ?>
                    </h2>
                    <p class="rs-center-modal-address">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span><?php echo esc_html( $center['address'] ); ?></span>
                    </p>
                </div>

                <div class="rs-center-modal-divider" aria-hidden="true"></div>

                <!-- Quick Specs Grid: Operation Hours, Direct Phone & Email Address (Location Zone removed) -->
                <div class="rs-center-specs-grid">
                    <div class="rs-spec-item rs-spec-op-hours">
                        <span class="rs-spec-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                        <div class="rs-spec-content">
                            <strong>Operation Hours</strong>
                            <?php if ( ! empty( $center_op_hours_list ) ) : ?>
                                <div class="rs-op-hours-list">
                                    <?php foreach ( $center_op_hours_list as $oh_row ) : ?>
                                        <div class="rs-op-hour-row">
                                            <span class="rs-op-days"><?php echo esc_html( $oh_row['days_label'] ); ?></span>
                                            <span class="rs-op-times"><?php echo esc_html( $oh_row['open_time'] . ' – ' . $oh_row['close_time'] ); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <p><?php echo esc_html( $center_op_hours ); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="rs-spec-item">
                        <span class="rs-spec-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </span>
                        <div class="rs-spec-content">
                            <strong>Direct Phone</strong>
                            <p><a href="tel:<?php echo esc_attr( preg_replace('/[^0-9+]/', '', $center['phone']) ); ?>"><?php echo esc_html( $center['phone'] ); ?></a></p>
                        </div>
                    </div>

                    <div class="rs-spec-item">
                        <span class="rs-spec-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        </span>
                        <div class="rs-spec-content">
                            <strong>Email Address</strong>
                            <p><a href="mailto:<?php echo esc_attr( $center['email'] ); ?>"><?php echo esc_html( $center['email'] ); ?></a></p>
                        </div>
                    </div>
                </div>

                <!-- Branch Social Links (Instagram, Facebook, Linktree) -->
                <?php if ( ! empty( $center['instagram_url'] ) || ! empty( $center['facebook_url'] ) || ! empty( $center['linktree_url'] ) ) : ?>
                    <div class="rs-center-modal-socials">
                        <span class="rs-center-socials-label">Connect with this branch:</span>
                        <div class="rs-center-socials-links">
                            <?php if ( ! empty( $center['instagram_url'] ) ) : ?>
                                <a href="<?php echo esc_url( $center['instagram_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rs-center-social-btn rs-social-ig" title="Follow <?php echo esc_attr( $center['name'] ); ?> on Instagram" aria-label="Instagram">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                                    </svg>
                                    <span>Instagram</span>
                                </a>
                            <?php endif; ?>
                            <?php if ( ! empty( $center['facebook_url'] ) ) : ?>
                                <a href="<?php echo esc_url( $center['facebook_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rs-center-social-btn rs-social-fb" title="Visit <?php echo esc_attr( $center['name'] ); ?> on Facebook" aria-label="Facebook">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>
                                    </svg>
                                    <span>Facebook</span>
                                </a>
                            <?php endif; ?>
                            <?php if ( ! empty( $center['linktree_url'] ) ) : ?>
                                <a href="<?php echo esc_url( $center['linktree_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rs-center-social-btn rs-social-lt" title="Branch Links on Linktree" aria-label="Linktree">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                                    </svg>
                                    <span>Linktree</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Yoga Programs & Batch Timings (Grouped by Yoga Program) -->
                <?php if ( ! empty( $yoga_programs_grouped ) ) : ?>
                    <div class="rs-center-modal-section">
                        <div class="rs-center-modal-section-header">
                            <div>
                                <h3 class="rs-center-modal-section-title">Yoga Programs &amp; Batch Timings</h3>
                                <p class="rs-center-modal-section-subtitle">Structured yoga programs and batch schedules conducted at this center.</p>
                            </div>
                        </div>
                        <?php get_template_part( 'template-parts/center-programs-grid', null, array( 'yoga_programs_grouped' => $yoga_programs_grouped ) ); ?>
                    </div>
                <?php endif; ?>

                <!-- Detailed Activities Section with Batch Details Nested Inside Each Card -->
                <?php if ( ! empty( $center_activities ) || empty( $yoga_programs_grouped ) ) : ?>
                <div class="rs-center-modal-section">
                    <div class="rs-center-modal-section-header">
                        <div>
                            <h3 class="rs-center-modal-section-title"><?php echo ! empty( $yoga_programs_grouped ) ? 'Additional Activities' : 'Activities'; ?></h3>
                            <p class="rs-center-modal-section-subtitle">Certified yoga programs and classes conducted at this center along with complete batch details.</p>
                        </div>
                    </div>
                    <div class="rs-center-activities-grid">
                        <?php if ( ! empty( $center_activities ) ) : ?>
                            <?php foreach ( $center_activities as $act ) : ?>
                                <div class="rs-center-activity-card">
                                    <div class="rs-center-act-top">
                                        <h4 class="rs-center-act-title"><?php echo esc_html( $act['name'] ); ?></h4>
                                        <?php if ( ! empty( $act['badge'] ) ) : ?>
                                            <span class="rs-center-act-badge"><?php echo esc_html( $act['badge'] ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ( ! empty( $act['desc'] ) ) : ?>
                                        <p class="rs-center-act-desc"><?php echo esc_html( $act['desc'] ); ?></p>
                                    <?php endif; ?>

                                    <!-- Batch Details inside the Activity Card -->
                                    <div class="rs-center-act-batch-details">
                                        <div class="rs-center-act-batch-header">
                                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                            <span class="rs-center-act-batch-title">Batch Details</span>
                                        </div>
                                        <div class="rs-center-act-details">
                                            <?php if ( ! empty( $act['timings'] ) ) : ?>
                                                <div class="rs-center-act-detail-row">
                                                    <span class="rs-act-detail-icon" aria-hidden="true">
                                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                                    </span>
                                                    <span class="rs-act-detail-text"><strong>Timings:</strong> <?php echo esc_html( $act['timings'] ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $act['days'] ) ) : ?>
                                                <div class="rs-center-act-detail-row">
                                                    <span class="rs-act-detail-icon" aria-hidden="true">
                                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                                    </span>
                                                    <span class="rs-act-detail-text"><strong>Batches &amp; Days:</strong> <?php echo esc_html( $act['days'] ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $act['dates'] ) ) : ?>
                                                <div class="rs-center-act-detail-row">
                                                    <span class="rs-act-detail-icon" aria-hidden="true">
                                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                                                    </span>
                                                    <span class="rs-act-detail-text"><strong>Admissions:</strong> <?php echo esc_html( $act['dates'] ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <div class="rs-center-no-activities" style="grid-column: 1 / -1; padding: 24px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;">
                                <p style="margin: 0; font-size: 15px; font-weight: 500;">No activities currently listed for this center.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Facility Highlights -->
                <div class="rs-center-modal-section">
                    <h3 class="rs-center-modal-section-title">Facility Highlights</h3>
                    <div class="rs-center-modal-features">
                        <?php foreach ( $center['features'] as $feat ) : ?>
                            <div class="rs-modal-feature-badge">
                                <span class="rs-feature-check">✓</span>
                                <span><?php echo esc_html( $feat ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Modal Actions (Close button removed from bottom) -->
                <div class="rs-center-modal-footer">
                    <p class="rs-center-modal-footer-note">
                        Need personalized batch timings or trial classes? Reach out directly to this center.
                    </p>
                    <div class="rs-center-modal-actions">
                        <?php 
                        $directions_url = ! empty( $center['map_url'] ) ? $center['map_url'] : ( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( 'Rashtrotthana Yoga ' . $center['name'] . ' ' . $center['address'] ) );
                        $enquire_url    = add_query_arg( array(
                            'topic'  => 'center-inquiry',
                            'center' => $center['name'] ?? '',
                        ), home_url( '/contact-us/' ) );
                        ?>
                        <a href="<?php echo esc_url( $directions_url ); ?>" target="_blank" rel="noopener" class="rs-center-modal-directions-btn">
                            <span>Get Directions ↗</span>
                        </a>
                        <a href="<?php echo esc_url( $enquire_url ); ?>" class="rs-center-modal-enquire-btn">
                            <span>Enquire Now →</span>
                        </a>
                    </div>
                </div>
            </article>
        </div>
    </div>
<?php endforeach; ?>

<!-- JSON Data for Dynamic Scripting -->
<script id="rs-centers-data" type="application/json">
<?php echo wp_json_encode( $centers ); ?>
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var rawData = document.getElementById('rs-centers-data');
    var centersData = [];
    if (rawData) {
        try { centersData = JSON.parse(rawData.textContent); } catch (e) { console.error(e); }
    }

    var body = document.body;
    var searchInput = document.getElementById('rs-center-search-input');
    var searchClearBtn = document.getElementById('rs-search-clear');
    var zoneFilter = document.getElementById('rs-filter-zone');
    var activityFilter = document.getElementById('rs-filter-activity');
    var timingFilter = document.getElementById('rs-filter-timing');
    var resetBtn = document.getElementById('rs-clear-all-filters');
    var emptyResetBtn = document.getElementById('rs-reset-filters-btn');
    var countDisplay = document.getElementById('rs-centers-count');
    var totalCountDisplay = document.getElementById('rs-centers-total');
    var noResultsBox = document.getElementById('rs-centers-no-results');
    var topGrid = document.getElementById('rs-centers-top-grid');
    var moreGrid = document.getElementById('rs-centers-more-grid');
    var cards = Array.from(document.querySelectorAll('.rs-directory-card'));
    var seeMoreWrap = document.getElementById('rs-see-more-wrap');
    var seeMoreBtn = document.getElementById('rs-see-more-btn');
    var mapTitleText = document.getElementById('rs-map-title-text');
    var mapResetBtn = document.getElementById('rs-map-reset-view');

    var visibleLimit = 4;
    var matchingCards = [];
    var markersMap = {};
    var activeMarkerId = null;

    // ============================================================
    // 1. LEAFLET MAP INITIALIZATION & MARKERS
    // ============================================================
    var mapContainer = document.getElementById('rs-leaflet-map');
    if (!mapContainer) return;

    var map = L.map('rs-leaflet-map', {
        scrollWheelZoom: false,
        zoomControl: true
    }).setView([12.9716, 77.5946], 11);

    var tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    L.tileLayer(tileUrl, {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        subdomains: 'abcd',
        maxZoom: 19
    }).addTo(map);

    var mapIconUrl = '<?php echo esc_url( get_template_directory_uri() . "/assets/images/map_icon.png" ); ?>';

    function createMarkerIcon(isHighlighted) {
        return L.divIcon({
            className: 'rs-leaflet-custom-marker',
            html: '<div class="rs-map-flag-pin' + (isHighlighted ? ' is-highlighted' : '') + '">' +
                  '<div class="rs-flag-base-shadow"></div>' +
                  '<img src="' + mapIconUrl + '" class="rs-map-flag-img" alt="Center Marker">' +
                  '<div class="rs-flag-pulse"></div>' +
                  '</div>',
            iconSize: [40, 40],
            iconAnchor: [20, 38],
            popupAnchor: [0, -38]
        });
    }

    var allMarkersLayer = L.featureGroup().addTo(map);
    var initialBounds = null;
    var autoReturnTimer = null;
    var isSoloMode = false;

    // Create Leaflet markers for all Centers with Bhagwa flag icon & hover tooltip
    centersData.forEach(function (center) {
        if (!center.lat || !center.lng) return;

        var marker = L.marker([center.lat, center.lng], {
            icon: createMarkerIcon(false),
            title: center.name,
            riseOnHover: true
        });

        // Hover tooltip showing which center it is
        marker.bindTooltip(
            '<div class="rs-map-flag-tooltip-box">' +
                '<span class="rs-flag-tooltip-name">' + center.name + '</span>' +
                (center.area ? '<span class="rs-flag-tooltip-area">' + center.area + '</span>' : '') +
            '</div>',
            {
                permanent: false,
                direction: 'top',
                offset: [14, -50],
                className: 'rs-flag-leaflet-tooltip'
            }
        );

        var directionsUrl = center.map_url || ('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent('Rashtrotthana Yoga ' + center.name + ' ' + (center.address || '')));

        var popupContent = 
            '<div class="rs-map-popup-inner">' +
                '<img src="' + center.image + '" alt="' + center.name + '" class="rs-map-popup-media" loading="lazy">' +
                '<div class="rs-map-popup-header">' +
                    '<span class="rs-directory-zone-pill" style="position:static;display:inline-block;padding:2px 7px;font-size:0.62rem;">' + center.zone + '</span>' +
                '</div>' +
                '<h4 class="rs-map-popup-title">' + center.name + '</h4>' +
                '<p class="rs-map-popup-area">' +
                    '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Z"/><circle cx="12" cy="10" r="3"/></svg> ' +
                    center.area +
                '</p>' +
                '<p class="rs-map-popup-timing" style="display:flex;align-items:center;gap:5px;"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><span>' + (center.timing_label || center.hours) + '</span></p>' +
                '<div style="display:flex;gap:6px;margin-top:10px;">' +
                    '<button type="button" class="rs-map-popup-btn rs-open-center-modal-btn" data-modal="center-modal-' + center.id + '" style="flex:1;margin-top:0;">View Details →</button>' +
                    '<a href="' + directionsUrl + '" target="_blank" rel="noopener" class="rs-map-popup-btn" style="flex:1;margin-top:0;background:var(--color-maroon);color:#fff;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;">Directions ↗</a>' +
                '</div>' +
            '</div>';

        marker.bindPopup(popupContent, { maxWidth: 280, className: 'rs-custom-leaflet-popup' });

        marker.on('click', function () {
            highlightCenter(center.id, true);
        });

        markersMap[center.id] = marker;
        allMarkersLayer.addLayer(marker);
    });

    if (centersData.length > 0) {
        initialBounds = allMarkersLayer.getBounds();
        map.fitBounds(initialBounds, { padding: [36, 36] });
    }

    function refreshCentersMapLayout(refit) {
        if (!map) return;
        map.invalidateSize({ animate: false });
        if (refit && initialBounds && !isSoloMode) {
            map.fitBounds(initialBounds, { padding: [28, 28] });
        }
    }
    setTimeout(function () { refreshCentersMapLayout(true); }, 250);
    setTimeout(function () { refreshCentersMapLayout(true); }, 750);
    window.addEventListener('resize', function () {
        refreshCentersMapLayout(true);
    });

    // Highlighting Logic: Show ONLY clicked center on map, then automatically return to original position
    function highlightCenter(centerId, doFly) {
        if (autoReturnTimer) {
            clearTimeout(autoReturnTimer);
            autoReturnTimer = null;
        }

        var marker = markersMap[centerId];
        var card = document.getElementById('card-' + centerId);
        if (!marker) return;

        isSoloMode = true;
        activeMarkerId = centerId;

        cards.forEach(function (c) { c.classList.remove('is-active'); });
        if (card) {
            card.classList.add('is-active');
        }

        // Show ONLY this center on the map; hide all others
        centersData.forEach(function (c) {
            var m = markersMap[c.id];
            if (m) {
                if (c.id === centerId) {
                    if (!allMarkersLayer.hasLayer(m)) {
                        allMarkersLayer.addLayer(m);
                    }
                    m.setIcon(createMarkerIcon(true));
                    m.setZIndexOffset(1000);
                } else {
                    if (allMarkersLayer.hasLayer(m)) {
                        allMarkersLayer.removeLayer(m);
                    }
                }
            }
        });

        if (doFly) {
            map.flyTo(marker.getLatLng(), 15, { duration: 0.8 });
            setTimeout(function () {
                marker.openPopup();
            }, 350);
        } else {
            marker.openPopup();
        }

        var centerObj = centersData.find(function(c) { return c.id === centerId; });
        if (mapTitleText && centerObj) {
            mapTitleText.textContent = centerObj.name;
        }

        // Return to original position after 4.5 seconds
        autoReturnTimer = setTimeout(function () {
            resetAllMarkersHighlight();
        }, 4500);
    }

    function resetAllMarkersHighlight() {
        if (autoReturnTimer) {
            clearTimeout(autoReturnTimer);
            autoReturnTimer = null;
        }
        isSoloMode = false;
        activeMarkerId = null;

        // Restore all markers matching current filters
        centersData.forEach(function (c) {
            var m = markersMap[c.id];
            if (m) {
                m.setIcon(createMarkerIcon(false));
                m.setZIndexOffset(0);
                var card = document.getElementById('card-' + c.id);
                if (matchingCards.length === 0 || matchingCards.indexOf(card) !== -1) {
                    if (!allMarkersLayer.hasLayer(m)) {
                        allMarkersLayer.addLayer(m);
                    }
                }
            }
        });

        cards.forEach(function (c) { c.classList.remove('is-active'); });
        map.closePopup();

        if (mapTitleText) {
            var visibleCount = matchingCards.length || centersData.length;
            mapTitleText.textContent = 'All ' + visibleCount + ' Centers on Map';
        }

        // Fly back to original bounds
        if (initialBounds && initialBounds.isValid()) {
            map.flyToBounds(initialBounds, { padding: [36, 36], duration: 0.9 });
        }
    }

    // Reset view when popup is closed
    map.on('popupclose', function () {
        if (isSoloMode) {
            resetAllMarkersHighlight();
        }
    });

    // Reset view when clicked outside markers on map
    map.on('click', function (e) {
        if (isSoloMode && (!e.originalEvent || !e.originalEvent.target.closest('.rs-leaflet-custom-marker'))) {
            resetAllMarkersHighlight();
        }
    });

    // ============================================================
    // 2. FILTERING, SEARCH & PROGRESSIVE "SEE MORE" DISPLAY
    // ============================================================
    function updateCardVisibility() {
        var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var zoneVal = zoneFilter ? zoneFilter.value : 'all';
        var actVal = activityFilter ? activityFilter.value : 'all';
        var timingVal = timingFilter ? timingFilter.value : 'all';

        if (searchClearBtn) {
            searchClearBtn.style.display = query ? 'flex' : 'none';
        }

        matchingCards = [];
        var matchingBounds = L.latLngBounds([]);

        cards.forEach(function (card) {
            var cId = card.dataset.id;
            var cZone = card.dataset.zone;
            var cActivities = card.dataset.activities ? card.dataset.activities.split(',') : [];
            var cTiming = card.dataset.timing;
            var searchable = (
                card.dataset.name + ' ' +
                card.dataset.area + ' ' +
                card.dataset.address + ' ' +
                card.dataset.programs
            ).toLowerCase();

            var matchQuery = !query || searchable.indexOf(query) !== -1;
            var matchZone = (zoneVal === 'all') || (cZone === zoneVal);
            var matchAct = (actVal === 'all') || cActivities.indexOf(actVal) !== -1;
            var matchTiming = (timingVal === 'all') || (cTiming === timingVal) || (cTiming === 'both');

            var isMatch = matchQuery && matchZone && matchAct && matchTiming;
            var marker = markersMap[cId];

            if (isMatch) {
                matchingCards.push(card);
                if (marker) {
                    if (!allMarkersLayer.hasLayer(marker)) {
                        allMarkersLayer.addLayer(marker);
                    }
                    matchingBounds.extend(marker.getLatLng());
                }
            } else {
                if (marker && allMarkersLayer.hasLayer(marker)) {
                    allMarkersLayer.removeLayer(marker);
                }
            }
        });

        // Hide all cards first
        cards.forEach(function (card) {
            card.style.display = 'none';
        });

        // Distribute visible matching cards into Top Grid (first 4) and More Grid (5+)
        matchingCards.forEach(function (card, idx) {
            if (idx < visibleLimit) {
                card.style.display = '';
                if (idx < 4) {
                    if (topGrid && card.parentElement !== topGrid) {
                        topGrid.appendChild(card);
                    }
                } else {
                    if (moreGrid && card.parentElement !== moreGrid) {
                        moreGrid.appendChild(card);
                    }
                }
            }
        });

        // Update status counts
        var currentlyShown = Math.min(visibleLimit, matchingCards.length);
        if (countDisplay) {
            countDisplay.textContent = currentlyShown;
        }
        if (totalCountDisplay) {
            totalCountDisplay.textContent = matchingCards.length;
        }

        // Handle "See More" button visibility
        if (seeMoreWrap && seeMoreBtn) {
            if (matchingCards.length > visibleLimit) {
                seeMoreWrap.style.display = 'flex';
                var remaining = matchingCards.length - visibleLimit;
                seeMoreBtn.querySelector('span').textContent = 'See More Centers (' + remaining + ' more) ↓';
            } else {
                seeMoreWrap.style.display = 'none';
            }
        }

        // Empty state
        if (noResultsBox) {
            noResultsBox.style.display = (matchingCards.length === 0) ? 'block' : 'none';
        }

        // Fit map bounds to matching centers
        if (matchingCards.length > 0 && matchingBounds.isValid()) {
            map.fitBounds(matchingBounds, { padding: [40, 40], maxZoom: 14 });
            if (mapTitleText) {
                mapTitleText.textContent = matchingCards.length + ' Matching Centers on Map';
            }
        } else if (matchingCards.length === 0) {
            if (mapTitleText) {
                mapTitleText.textContent = 'No Matching Centers';
            }
        }
    }

    function onFilterChange() {
        visibleLimit = 4; // Reset to top 4 cards on every filter or search change
        updateCardVisibility();
    }

    function onSeeMoreClick() {
        visibleLimit += 4; // Reveal next 4 cards
        updateCardVisibility();
    }

    function resetAllFilters() {
        if (searchInput) searchInput.value = '';
        if (zoneFilter) zoneFilter.value = 'all';
        if (activityFilter) activityFilter.value = 'all';
        if (timingFilter) timingFilter.value = 'all';
        visibleLimit = 4;
        updateCardVisibility();
        resetAllMarkersHighlight();
    }

    if (seeMoreBtn) seeMoreBtn.addEventListener('click', onSeeMoreClick);
    if (searchInput) searchInput.addEventListener('input', onFilterChange);
    if (searchClearBtn) searchClearBtn.addEventListener('click', function () {
        searchInput.value = '';
        searchInput.focus();
        onFilterChange();
    });
    if (zoneFilter) zoneFilter.addEventListener('change', onFilterChange);
    if (activityFilter) activityFilter.addEventListener('change', onFilterChange);
    if (timingFilter) timingFilter.addEventListener('change', onFilterChange);
    if (resetBtn) resetBtn.addEventListener('click', resetAllFilters);
    if (emptyResetBtn) emptyResetBtn.addEventListener('click', resetAllFilters);
    if (mapResetBtn) mapResetBtn.addEventListener('click', resetAllMarkersHighlight);

    // Clicking card centers & highlights Leaflet Marker
    cards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            if (e.target.closest('.rs-open-center-modal-btn') || e.target.closest('.rs-directory-phone-link')) {
                return;
            }
            highlightCenter(this.dataset.id, true);
        });
    });

    // Locate button on card thumbnail
    document.querySelectorAll('.rs-locate-pin-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var card = this.closest('.rs-directory-card');
            if (card) {
                highlightCenter(card.dataset.id, true);
            }
        });
    });

    // ============================================================
    // 3. CARD 3D TILT EFFECT
    // ============================================================
    cards.forEach(function (card) {
        card.addEventListener('mousemove', function (e) {
            var rect = this.getBoundingClientRect();
            var x = e.clientX - rect.left;
            var y = e.clientY - rect.top;
            var centerX = rect.width / 2;
            var centerY = rect.height / 2;
            var rotateX = ((y - centerY) / centerY) * -5;
            var rotateY = ((x - centerX) / centerX) * 5;
            this.style.setProperty('--card-rotate-x', rotateX.toFixed(2) + 'deg');
            this.style.setProperty('--card-rotate-y', rotateY.toFixed(2) + 'deg');
        });
        card.addEventListener('mouseleave', function () {
            this.style.setProperty('--card-rotate-x', '0deg');
            this.style.setProperty('--card-rotate-y', '0deg');
        });
    });

    // ============================================================
    // 4. REDESIGNED MODAL POPUP LOGIC WITH BACKGROUND BLUR
    // ============================================================
    var lockedScrollY = 0;

    function openModal(modalId) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        if (autoReturnTimer) {
            clearTimeout(autoReturnTimer);
            autoReturnTimer = null;
        }
        if (!body.classList.contains('rs-center-modal-open')) {
            lockedScrollY = window.scrollY || window.pageYOffset || 0;
            document.documentElement.classList.add('rs-center-modal-locked');
            body.classList.add('rs-center-modal-open');
            body.style.position = 'fixed';
            body.style.top = '-' + lockedScrollY + 'px';
            body.style.left = '0';
            body.style.right = '0';
            body.style.width = '100%';
        }
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        var modalScroller = modal.querySelector('.rs-center-modal-container');
        if (modalScroller) modalScroller.scrollTop = 0;
        var closeBtn = modal.querySelector('.rs-center-modal-close');
        if (closeBtn) closeBtn.focus();
    }

    function closeModal() {
        document.querySelectorAll('.rs-center-modal.is-open').forEach(function (modal) {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
        });
        if (body.classList.contains('rs-center-modal-open')) {
            document.documentElement.classList.remove('rs-center-modal-locked');
            body.classList.remove('rs-center-modal-open');
            body.style.position = '';
            body.style.top = '';
            body.style.left = '';
            body.style.right = '';
            body.style.width = '';
            window.scrollTo(0, lockedScrollY);
        }
    }

    document.addEventListener('click', function (e) {
        var openBtn = e.target.closest('.rs-open-center-modal-btn');
        if (openBtn) {
            e.preventDefault();
            e.stopPropagation();
            var modalId = openBtn.dataset.modal;
            if (modalId) openModal(modalId);
            return;
        }

        if (e.target.matches('[data-close-modal="true"]') || e.target.closest('[data-close-modal="true"]')) {
            e.preventDefault();
            closeModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    // Initial render
    updateCardVisibility();

    // Hash checking logic to automatically open center details modal
    function handleCenterHash() {
        if (!window.location.hash) return;
        var rawHash = window.location.hash.substring(1).toLowerCase();
        var slug = rawHash.replace(/^center-modal-/, '').replace(/^center-/, '').replace(/^card-/, '');
        var aliasMap = {
            'kg-nagar': 'kgnagar',
            'rbi-layout': 'rbilayout',
            'kempegowda-nagar': 'kgnagar'
        };
        if (aliasMap[slug]) slug = aliasMap[slug];

        setTimeout(function() {
            var modalId = 'center-modal-' + slug;
            var targetModal = document.getElementById(modalId);
            if (targetModal) {
                openModal(modalId);
                var targetCard = document.getElementById('card-' + slug);
                if (targetCard) {
                    var moreSection = document.getElementById('rs-centers-more-section');
                    if (moreSection && moreSection.contains(targetCard)) {
                        moreSection.style.display = 'block';
                    }
                    targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        }, 350);
    }

    handleCenterHash();
    window.addEventListener('hashchange', handleCenterHash);

    // Check url params for locate logic or search query from homepage
    var urlParams = new URLSearchParams(window.location.search);
    var initialQuery = urlParams.get('q') || urlParams.get('search');
    if (initialQuery && searchInput) {
        searchInput.value = initialQuery;
        onFilterChange();
        setTimeout(function() {
            var dirSection = document.querySelector('.rs-centers-directory');
            if (dirSection) {
                dirSection.scrollIntoView({ behavior: 'smooth' });
            }
        }, 150);
    }
    if (urlParams.get('locate') === '1') {
        if ("geolocation" in navigator) {
            navigator.geolocation.getCurrentPosition(function(position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;
                sortByProximity(lat, lng);
            });
        }
    }

    function sortByProximity(userLat, userLng) {
        // Calculate distance for all cards
        cards.forEach(function(card) {
            var cLat = parseFloat(card.dataset.lat);
            var cLng = parseFloat(card.dataset.lng);
            if (!isNaN(cLat) && !isNaN(cLng)) {
                // simple euclidean distance for small area (Bengaluru)
                card.distance = Math.pow(cLat - userLat, 2) + Math.pow(cLng - userLng, 2);
            } else {
                card.distance = 9999;
            }
        });

        // Sort DOM elements
        cards.sort(function(a, b) {
            return a.distance - b.distance;
        });

        // Re-append all to top grid to show them all sorted
        var fragment = document.createDocumentFragment();
        cards.forEach(function(card) {
            card.style.display = 'flex'; // Make them visible
            fragment.appendChild(card);
        });

        topGrid.innerHTML = '';
        topGrid.appendChild(fragment);
        if (moreGrid) moreGrid.innerHTML = '';
        if (seeMoreWrap) seeMoreWrap.style.display = 'none';

        // Update bounds for map
        var sortedBounds = L.latLngBounds([]);
        cards.forEach(function(card) {
            if (!isNaN(parseFloat(card.dataset.lat))) {
                sortedBounds.extend([parseFloat(card.dataset.lat), parseFloat(card.dataset.lng)]);
            }
        });
        if (map && sortedBounds.isValid()) {
            map.fitBounds(sortedBounds, { padding: [40, 40] });
        }
    }

});
</script>

<?php get_footer(); ?>
