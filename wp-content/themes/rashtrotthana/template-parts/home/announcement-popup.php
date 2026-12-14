<?php
/**
 * Dynamic Homepage Announcement Pop-up Carousel
 * Displays active & currently scheduled announcements managed from Admin Portal -> Announcements.
 */

if ( ! function_exists( 'rs_get_active_announcements' ) ) {
    function rs_get_active_announcements() {
        $posts = get_posts( array(
            'post_type'      => 'rs_announcement',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'ID',
            'order'          => 'DESC',
        ) );

        if ( empty( $posts ) ) {
            return array();
        }

        $tz_string = (string) get_option( 'timezone_string', '' );
        $offset    = (float) get_option( 'gmt_offset', 0 );
        $tz        = ( $tz_string !== '' || $offset !== 0.0 )
            ? wp_timezone()
            : new DateTimeZone( 'Asia/Kolkata' );
        $now_ts    = ( new DateTimeImmutable( 'now', $tz ) )->getTimestamp();
        $active    = array();

        foreach ( $posts as $p ) {
            $is_active = get_post_meta( $p->ID, '_ra_is_active', true );
            if ( $is_active !== '1' ) {
                continue;
            }

            $start_raw = trim( (string) get_post_meta( $p->ID, '_ra_start_datetime', true ) );
            $end_raw   = trim( (string) get_post_meta( $p->ID, '_ra_end_datetime', true ) );

            if ( $start_raw !== '' ) {
                $dt_start = date_create_immutable( $start_raw, $tz );
                if ( $dt_start && $now_ts < $dt_start->getTimestamp() ) {
                    continue; // Scheduled for future
                }
            }

            if ( $end_raw !== '' ) {
                $dt_end = date_create_immutable( $end_raw, $tz );
                if ( $dt_end && $now_ts > $dt_end->getTimestamp() ) {
                    continue; // Expired
                }
            }

            $poster_id  = absint( get_post_meta( $p->ID, '_ra_poster_id', true ) );
            $poster_url = $poster_id > 0 ? (string) wp_get_attachment_image_url( $poster_id, 'large' ) : '';
            if ( $poster_url === '' && $poster_id > 0 ) {
                $poster_url = (string) wp_get_attachment_url( $poster_id );
            }
            if ( $poster_url === '' ) {
                $poster_url = trim( (string) get_post_meta( $p->ID, '_ra_poster_url', true ) );
            }

            $event_date_raw = trim( (string) get_post_meta( $p->ID, '_ra_event_date', true ) );
            $event_date_fmt = $event_date_raw;
            if ( $event_date_raw !== '' && ( $ts = strtotime( $event_date_raw ) ) ) {
                $event_date_fmt = date_i18n( 'M j, Y', $ts );
            }

            $priority  = (int) get_post_meta( $p->ID, '_ra_priority', true );
            $frequency = sanitize_key( (string) get_post_meta( $p->ID, '_ra_frequency', true ) );
            if ( ! in_array( $frequency, array( 'session', 'daily', 'once_per_visitor', 'every_visit' ), true ) ) {
                $frequency = 'every_visit';
            }

            $active[] = array(
                'id'          => (int) $p->ID,
                'title'       => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
                'description' => trim( wp_strip_all_tags( $p->post_content ) ),
                'poster_url'  => $poster_url,
                'event_date'  => $event_date_fmt,
                'event_time'  => trim( (string) get_post_meta( $p->ID, '_ra_event_time', true ) ),
                'cta_link'    => esc_url_raw( trim( (string) get_post_meta( $p->ID, '_ra_cta_link', true ) ) ),
                'priority'    => $priority,
                'frequency'   => $frequency,
            );
        }

        usort( $active, function ( $a, $b ) {
            if ( $a['priority'] !== $b['priority'] ) {
                return $b['priority'] <=> $a['priority'];
            }
            return $b['id'] <=> $a['id'];
        } );

        return $active;
    }
}

$announcements = rs_get_active_announcements();
if ( empty( $announcements ) ) {
    return;
}
?>
<div id="rs-announcement-popup"
     class="rs-ann-modal"
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     aria-labelledby="rs-ann-popup-title"
     data-announcements="<?php echo esc_attr( wp_json_encode( $announcements ) ); ?>">
    <div class="rs-ann-backdrop" data-ann-close="true"></div>
    <div class="rs-ann-dialog">
        <button type="button" class="rs-ann-close" id="rs-ann-close-btn" aria-label="Close announcement" data-ann-close="true">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>

        <div class="rs-ann-carousel-viewport">
            <div class="rs-ann-carousel-track" id="rs-ann-carousel-track"></div>
        </div>

        <div class="rs-ann-nav-bar" id="rs-ann-nav-bar" hidden>
            <button type="button" class="rs-ann-nav-btn rs-ann-prev" id="rs-ann-prev-btn" aria-label="Previous announcement">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <div class="rs-ann-dots" id="rs-ann-dots" role="tablist" aria-label="Announcement slides"></div>
            <button type="button" class="rs-ann-nav-btn rs-ann-next" id="rs-ann-next-btn" aria-label="Next announcement">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
        <div class="rs-ann-timer-track" aria-hidden="true">
            <div class="rs-ann-timer-fill" id="rs-ann-timer-fill"></div>
        </div>
    </div>
</div>

<style>
.rs-ann-modal {
    position: fixed;
    inset: 0;
    z-index: 999999;
    display: none;
    place-items: center;
    padding: clamp(14px, 3vw, 28px);
}
.rs-ann-modal.is-open {
    display: grid !important;
    visibility: visible !important;
    opacity: 1 !important;
}
.rs-ann-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 18, 0.64);
    -webkit-backdrop-filter: blur(10px) saturate(130%);
    backdrop-filter: blur(10px) saturate(130%);
    cursor: pointer;
    transition: opacity 280ms ease;
}
.rs-ann-dialog {
    position: relative;
    z-index: 2;
    width: auto;
    min-width: min(320px, 92vw);
    max-width: min(92vw, 760px);
    max-height: calc(100dvh - 32px);
    display: flex;
    flex-direction: column;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.55);
    box-shadow: 0 30px 80px rgba(12, 22, 16, 0.42), 0 8px 24px rgba(0, 0, 0, 0.16);
    overflow: hidden;
    animation: rsAnnPopIn 340ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
.rs-ann-modal.is-closing .rs-ann-backdrop {
    opacity: 0;
}
.rs-ann-modal.is-closing .rs-ann-dialog {
    animation: rsAnnFadeOut 260ms cubic-bezier(0.4, 0, 0.2, 1) forwards;
}
@keyframes rsAnnPopIn {
    0% { opacity: 0; transform: scale(0.92) translateY(10px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
}
@keyframes rsAnnFadeOut {
    0% { opacity: 1; transform: scale(1) translateY(0); }
    100% { opacity: 0; transform: scale(0.95) translateY(-6px); }
}
.rs-ann-close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 12;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.85);
    background: rgba(255, 255, 255, 0.92);
    -webkit-backdrop-filter: blur(8px);
    backdrop-filter: blur(8px);
    color: #162219;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22);
    transition: transform 180ms ease, background 180ms ease, color 180ms ease, border-color 180ms ease;
}
.rs-ann-close:hover {
    transform: scale(1.08);
    background: #1d5631;
    border-color: #1d5631;
    color: #ffffff;
}
.rs-ann-carousel-viewport {
    overflow-y: auto;
    overflow-x: hidden;
    overscroll-behavior: contain;
    flex: 1 1 auto;
}
.rs-ann-slide {
    display: none;
    padding: 0;
}
.rs-ann-slide.is-active {
    display: block;
    animation: rsAnnSlideFade 260ms ease;
}
.rs-ann-slide.is-active.is-text-only {
    width: min(560px, 90vw);
    padding: 26px 28px 24px;
    background: linear-gradient(135deg, #ffffff 0%, #fbfcf8 55%, #f4f7f1 100%);
}
@keyframes rsAnnSlideFade {
    0% { opacity: 0; transform: scale(0.985); }
    100% { opacity: 1; transform: scale(1); }
}
.rs-ann-poster-link {
    display: block;
    width: 100%;
    background: #f5f7f3;
    line-height: 0;
    text-decoration: none;
    text-align: center;
}
a.rs-ann-poster-link {
    cursor: pointer;
}
.rs-ann-poster-link img {
    width: auto;
    height: auto;
    max-width: 100%;
    max-height: min(68dvh, 520px);
    margin: 0 auto;
    object-fit: contain;
    display: block;
}
.rs-ann-poster-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px 18px;
    background: #ffffff;
    border-top: 1px solid rgba(29, 86, 49, 0.1);
}
.rs-ann-poster-footer .rs-ann-cta-btn {
    margin-left: 0;
}
.rs-ann-body-col {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding-right: 28px;
    min-width: 0;
}
.rs-ann-timer-track {
    width: 100%;
    height: 4px;
    background: rgba(29, 86, 49, 0.12);
    flex-shrink: 0;
    overflow: hidden;
}
.rs-ann-timer-fill {
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, #1d5631 0%, #f97316 100%);
    transform-origin: left center;
    transform: scaleX(1);
}
@media (max-width: 680px) {
    .rs-ann-dialog {
        max-width: 94vw;
        max-height: calc(100dvh - 24px);
        border-radius: 14px;
    }
    .rs-ann-slide.is-active.is-text-only {
        width: 90vw;
        padding: 20px 18px 18px;
    }
    .rs-ann-poster-link img {
        max-width: 92vw;
        max-height: calc(100dvh - 156px);
    }
    .rs-ann-body-col {
        padding-right: 16px;
    }
}
.rs-ann-kicker {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    align-self: flex-start;
    padding: 3px 10px;
    border-radius: 999px;
    background: #fff4e5;
    border: 1px solid #fed7aa;
    color: #c2410c;
    font: 700 0.7rem/1.2 'Poppins', sans-serif;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 8px;
}
.rs-ann-title {
    margin: 0 0 8px;
    color: #1d3523;
    font: 700 clamp(1.1rem, 2.4vw, 1.35rem)/1.28 'Poppins', sans-serif;
}
.rs-ann-meta-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 10px;
}
.rs-ann-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 8px;
    background: #eef4eb;
    color: #1d5631;
    font: 600 0.78rem/1.3 'Poppins', sans-serif;
}
.rs-ann-desc {
    margin: 0 0 14px;
    color: #4a554d;
    font: 400 0.88rem/1.55 'Poppins', sans-serif;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.rs-ann-cta-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: auto;
    padding-top: 6px;
}
.rs-ann-cta-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 22px;
    border-radius: 999px;
    background: linear-gradient(135deg, #1d5631 0%, #404E3B 100%);
    color: #ffffff !important;
    font: 600 0.86rem 'Poppins', sans-serif;
    text-decoration: none;
    box-shadow: 0 8px 20px rgba(29, 86, 49, 0.28);
    transition: transform 160ms ease, filter 160ms ease;
    margin-left: auto;
}
.rs-ann-cta-btn:hover {
    transform: translateY(-2px);
    filter: brightness(1.06);
}
.rs-ann-nav-bar {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    padding: 10px 18px 14px;
    background: #fafcf8;
    border-top: 1px solid rgba(64, 78, 59, 0.1);
}
.rs-ann-nav-bar[hidden] {
    display: none !important;
}
.rs-ann-nav-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid rgba(64, 78, 59, 0.22);
    background: #ffffff;
    color: #1d5631;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.rs-ann-nav-btn:hover {
    background: #eef4eb;
}
.rs-ann-dots {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.rs-ann-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    border: 0;
    padding: 0;
    background: rgba(64, 78, 59, 0.24);
    cursor: pointer;
    transition: width 180ms ease, background 180ms ease;
}
.rs-ann-dot.is-active {
    width: 22px;
    background: #f97316;
}
html.rs-ann-locked,
body.rs-ann-open {
    overflow: hidden !important;
}
</style>

<script>
(function () {
function initAnnouncementPopup() {
    var root = document.getElementById('rs-announcement-popup');
    if (!root) return;
    if (root.parentElement !== document.body && document.body) {
        document.body.appendChild(root);
    }

    var rawList = [];
    try {
        rawList = JSON.parse(root.getAttribute('data-announcements') || '[]');
    } catch (e) {
        rawList = [];
    }
    if (!Array.isArray(rawList) || !rawList.length) return;

    function getTodayStamp() {
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + day;
    }

    function isEligible(item) {
        var freq = item.frequency || 'every_visit';
        var keySuffix = String(item.id);
        try {
            if (freq === 'every_visit') return true;
            if (freq === 'session') {
                return !sessionStorage.getItem('rs_ann_seen_session_' + keySuffix);
            }
            if (freq === 'daily') {
                return localStorage.getItem('rs_ann_seen_daily_' + keySuffix) !== getTodayStamp();
            }
            if (freq === 'once_per_visitor') {
                return !localStorage.getItem('rs_ann_seen_once_' + keySuffix);
            }
        } catch (err) {
            return true;
        }
        return true;
    }

    function markSeen(item) {
        var freq = item.frequency || 'every_visit';
        var keySuffix = String(item.id);
        try {
            if (freq === 'session') {
                sessionStorage.setItem('rs_ann_seen_session_' + keySuffix, '1');
            } else if (freq === 'daily') {
                localStorage.setItem('rs_ann_seen_daily_' + keySuffix, getTodayStamp());
            } else if (freq === 'once_per_visitor') {
                localStorage.setItem('rs_ann_seen_once_' + keySuffix, '1');
            }
        } catch (err) {}
    }

    var visibleAnnouncements = rawList.filter(isEligible);
    if (!visibleAnnouncements.length) return;

    function esc(str) {
        return String(str || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    var track = document.getElementById('rs-ann-carousel-track');
    var navBar = document.getElementById('rs-ann-nav-bar');
    var dotsEl = document.getElementById('rs-ann-dots');
    var prevBtn = document.getElementById('rs-ann-prev-btn');
    var nextBtn = document.getElementById('rs-ann-next-btn');
    var timerFill = document.getElementById('rs-ann-timer-fill');
    var dialogEl = root.querySelector('.rs-ann-dialog');
    var activeIdx = 0;
    var slideInterval = null;
    var autoCloseTimer = null;
    var PER_ANNOUNCEMENT_MS = 5000;
    var SLIDE_MS = PER_ANNOUNCEMENT_MS;
    var STAY_MS = visibleAnnouncements.length * PER_ANNOUNCEMENT_MS;

    var slidesHtml = '';
    var dotsHtml = '';

    visibleAnnouncements.forEach(function (item, idx) {
        var hasPoster = !!item.poster_url;
        if (hasPoster) {
            var imgTag = '<img src="' + esc(item.poster_url) + '" alt="' + esc(item.title) + '" loading="eager">';
            var posterInner = item.cta_link
                ? '<a class="rs-ann-poster-link" href="' + esc(item.cta_link) + '" target="_blank" rel="noopener noreferrer" aria-label="' + esc(item.title) + '">' + imgTag + '</a>'
                : '<div class="rs-ann-poster-link">' + imgTag + '</div>';
            var posterFooter = item.cta_link
                ? '<div class="rs-ann-poster-footer"><a class="rs-ann-cta-btn rs-ann-poster-cta" href="' + esc(item.cta_link) + '" target="_blank" rel="noopener noreferrer">Register Now &rarr;</a></div>'
                : '';
            slidesHtml += '<article class="rs-ann-slide has-poster' + (idx === 0 ? ' is-active' : '') + '" data-ann-idx="' + idx + '">'
                + posterInner
                + posterFooter
                + '</article>';
        } else {
            var metaHtml = '';
            if (item.event_date || item.event_time) {
                var calSvg = '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
                var clkSvg = '<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';
                metaHtml += '<div class="rs-ann-meta-row">';
                if (item.event_date) {
                    metaHtml += '<span class="rs-ann-meta-pill">' + calSvg + '<span>' + esc(item.event_date) + '</span></span>';
                }
                if (item.event_time) {
                    metaHtml += '<span class="rs-ann-meta-pill">' + clkSvg + '<span>' + esc(item.event_time) + '</span></span>';
                }
                metaHtml += '</div>';
            }

            var ctaHtml = '';
            if (item.cta_link) {
                ctaHtml = '<div class="rs-ann-cta-row"><a class="rs-ann-cta-btn" href="' + esc(item.cta_link) + '" target="_blank" rel="noopener noreferrer">Register Now &rarr;</a></div>';
            }

            slidesHtml += '<article class="rs-ann-slide is-text-only' + (idx === 0 ? ' is-active' : '') + '" data-ann-idx="' + idx + '">'
                + '<div class="rs-ann-body-col">'
                + '<span class="rs-ann-kicker">Announcement</span>'
                + '<h2 class="rs-ann-title"' + (idx === 0 ? ' id="rs-ann-popup-title"' : '') + '>' + esc(item.title) + '</h2>'
                + metaHtml
                + (item.description ? '<p class="rs-ann-desc">' + esc(item.description) + '</p>' : '')
                + ctaHtml
                + '</div>'
                + '</article>';
        }

        dotsHtml += '<button type="button" class="rs-ann-dot' + (idx === 0 ? ' is-active' : '') + '" data-dot-idx="' + idx + '" aria-label="Announcement ' + (idx + 1) + '"></button>';
    });

    track.innerHTML = slidesHtml;
    if (visibleAnnouncements.length > 1) {
        dotsEl.innerHTML = dotsHtml;
        navBar.hidden = false;
    }

    function stopTimers() {
        if (slideInterval) {
            clearInterval(slideInterval);
            slideInterval = null;
        }
        if (autoCloseTimer) {
            clearTimeout(autoCloseTimer);
            autoCloseTimer = null;
        }
    }

    function startSlideRotation() {
        if (slideInterval) {
            clearInterval(slideInterval);
            slideInterval = null;
        }
        if (visibleAnnouncements.length > 1) {
            slideInterval = setInterval(function () {
                showSlide(activeIdx + 1);
            }, SLIDE_MS);
        }
    }

    function startAutoCloseTimer() {
        if (autoCloseTimer) {
            clearTimeout(autoCloseTimer);
            autoCloseTimer = null;
        }
        if (timerFill) {
            timerFill.style.transition = 'none';
            timerFill.style.transform = 'scaleX(1)';
            void timerFill.offsetWidth;
            timerFill.style.transition = 'transform ' + STAY_MS + 'ms linear';
            timerFill.style.transform = 'scaleX(0)';
        }
        autoCloseTimer = setTimeout(closePopup, STAY_MS);
    }

    function showSlide(nextIdx) {
        activeIdx = (nextIdx + visibleAnnouncements.length) % visibleAnnouncements.length;
        track.querySelectorAll('.rs-ann-slide').forEach(function (el, i) {
            el.classList.toggle('is-active', i === activeIdx);
        });
        dotsEl.querySelectorAll('.rs-ann-dot').forEach(function (d, i) {
            d.classList.toggle('is-active', i === activeIdx);
        });
    }

    function openPopup() {
        root.classList.remove('is-closing');
        root.classList.add('is-open');
        root.setAttribute('aria-hidden', 'false');
        document.documentElement.classList.add('rs-ann-locked');
        document.body.classList.add('rs-ann-open');
        visibleAnnouncements.forEach(markSeen);
        startSlideRotation();
        startAutoCloseTimer();
    }

    function closePopup() {
        if (!root.classList.contains('is-open') || root.classList.contains('is-closing')) return;
        stopTimers();
        document.documentElement.classList.remove('rs-ann-locked');
        document.body.classList.remove('rs-ann-open');
        root.classList.add('is-closing');
        setTimeout(function () {
            root.classList.remove('is-open', 'is-closing');
            root.setAttribute('aria-hidden', 'true');
        }, 260);
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            showSlide(activeIdx - 1);
            startSlideRotation();
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            showSlide(activeIdx + 1);
            startSlideRotation();
        });
    }
    if (dotsEl) {
        dotsEl.addEventListener('click', function (e) {
            var dot = e.target.closest('[data-dot-idx]');
            if (dot) {
                showSlide(parseInt(dot.getAttribute('data-dot-idx') || '0', 10));
                startSlideRotation();
            }
        });
    }
    if (dialogEl) {
        dialogEl.addEventListener('mouseenter', function () {
            if (slideInterval) {
                clearInterval(slideInterval);
                slideInterval = null;
            }
        });
        dialogEl.addEventListener('mouseleave', function () {
            if (root.classList.contains('is-open') && !root.classList.contains('is-closing')) {
                startSlideRotation();
            }
        });
    }

    root.addEventListener('click', function (e) {
        if (e.target.closest('[data-ann-close="true"]')) {
            closePopup();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && root.classList.contains('is-open')) {
            closePopup();
        }
    });

    function scheduleOpenWhenReady() {
        if (!document.documentElement.classList.contains('rs-greeting-active')) {
            openPopup();
            return;
        }
        var fallbackTimer = null;
        var obs = new MutationObserver(function () {
            if (!document.documentElement.classList.contains('rs-greeting-active')) {
                obs.disconnect();
                if (fallbackTimer) clearTimeout(fallbackTimer);
                openPopup();
            }
        });
        obs.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        fallbackTimer = setTimeout(function () {
            obs.disconnect();
            document.documentElement.classList.remove('rs-greeting-active');
            openPopup();
        }, 3500);
    }

    scheduleOpenWhenReady();
}
initAnnouncementPopup();
})();
</script>
