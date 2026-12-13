<?php
/**
 * Content Pages Module — Rashtrotthana Admin Portal
 * 100% In-Portal Management for Centers, Activities, Events, News, and Inquiries.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$is_standalone = isset( $radm_standalone_section ) && in_array( $radm_standalone_section, [ 'centers', 'news' ], true );
if ( $is_standalone ) {
    $section = $radm_standalone_section;
} else {
    $section = sanitize_key( $_GET['section'] ?? 'activities' );
    if ( ! in_array( $section, [ 'activities', 'events', 'faqs', 'inquiries', 'activity-inquiries' ], true ) ) {
        $section = 'activities';
    }
}

// Global cached lists for dropdowns throughout this module
$all_centers_list = get_posts( [
    'post_type'      => [ 'rs_center', 'center' ],
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

$all_activities_list = get_posts( [
    'post_type'      => [ 'activity', 'rs_activity' ],
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

// Counts for tabs (include both CPT slugs and publish + draft to match section tables)
$count_centers    = radm_count_posts_multi( [ 'rs_center', 'center' ], [ 'publish', 'draft' ] );
$count_activities = radm_count_posts_multi( [ 'activity', 'rs_activity' ], [ 'publish', 'draft' ] );
$count_events     = radm_count_posts_multi( [ 'event', 'rs_event' ], [ 'publish', 'draft' ] );
$count_news       = radm_count_posts_multi( [ 'post' ], [ 'publish', 'draft' ] );
$count_faqs       = radm_count_posts_multi( [ 'faq', 'rs_faq' ], [ 'publish', 'draft' ] );

// Inquiries breakdown: Contact vs Activity / Event Registrations
$all_inquiry_ids = get_posts( [
    'post_type'      => 'rs_inquiry',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
] );
$count_contact_inquiries  = 0;
$count_activity_inquiries = 0;
foreach ( $all_inquiry_ids as $inq_post_id ) {
    $inq_act    = get_post_meta( $inq_post_id, '_rs_activity', true );
    $inq_evt    = (int) get_post_meta( $inq_post_id, '_rs_event_id', true );
    $inq_act_id = (int) get_post_meta( $inq_post_id, '_rs_activity_id', true );
    if ( $inq_evt > 0 && ! in_array( get_post_status( $inq_evt ), [ 'publish', 'draft' ], true ) ) {
        continue;
    }
    if ( $inq_act_id > 0 && ! in_array( get_post_status( $inq_act_id ), [ 'publish', 'draft' ], true ) ) {
        continue;
    }
    if ( ! empty( $inq_act ) || $inq_evt > 0 ) {
        $count_activity_inquiries++;
    } else {
        $count_contact_inquiries++;
    }
}

$titles = [
    'centers'            => [ 'Centers', 'Add, edit, or customize Rashtrotthana branch locations, operating hours & yoga batches.' ],
    'activities'         => [ 'Activities & Classes', 'Manage yoga programs, schedules, batches, and activities.' ],
    'events'             => [ 'Events Management', 'Create and oversee upcoming campus events & masterclasses.' ],
    'news'               => [ 'News & Updates', 'Publish updates, news announcements, and articles.' ],
    'faqs'               => [ 'FAQ Questions Management', 'Manage frequently asked questions displayed on Contact Us and Help pages.' ],
    'inquiries'          => [ 'Contact Form Inquiries', 'View and respond to general inquiries submitted from the Contact Us page.' ],
    'activity-inquiries' => [ 'Activity Registrations & Enquiries', 'Manage student applications and batch inquiries submitted for yoga & cultural programs.' ],
];

radm_portal_header( $titles[ $section ][0], $titles[ $section ][1] );
?>

<?php if ( ! $is_standalone ) : ?>
<!-- ── Top Tabs Navigation ────────────────────────────────────────────────── -->
<div class="radm-reg-topbar" style="margin-bottom: 22px;">
    <div class="radm-tabs" style="width: 100%; border-bottom: 2px solid var(--radm-border); display: flex; gap: 4px; overflow-x: auto;">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activities' ) ); ?>"
           class="radm-tab<?php echo $section === 'activities' ? ' active' : ''; ?>">
            🧘 Activities (<?php echo esc_html( $count_activities ); ?>)
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=events' ) ); ?>"
           class="radm-tab<?php echo $section === 'events' ? ' active' : ''; ?>">
            📅 Events (<?php echo esc_html( $count_events ); ?>)
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=faqs' ) ); ?>"
           class="radm-tab<?php echo $section === 'faqs' ? ' active' : ''; ?>">
            ❓ FAQs (<?php echo esc_html( $count_faqs ); ?>)
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=inquiries' ) ); ?>"
           class="radm-tab<?php echo $section === 'inquiries' ? ' active' : ''; ?>">
            📞 Contact Inquiries (<?php echo esc_html( $count_contact_inquiries ); ?>)
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activity-inquiries' ) ); ?>"
           class="radm-tab<?php echo $section === 'activity-inquiries' ? ' active' : ''; ?>">
            🧘 Activity Enquiries (<?php echo esc_html( $count_activity_inquiries ); ?>)
        </a>
    </div>
</div>
<?php endif; ?>

<?php if ( $section === 'centers' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: CENTERS MANAGEMENT
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$center_tab    = sanitize_key( $_GET['tab'] ?? 'manage' );
$center_action = sanitize_key( $_GET['action'] ?? '' );
if ( ! in_array( $center_tab, [ 'manage', 'batches' ], true ) ) {
    $center_tab = 'manage';
}
$selected_batch_cid = absint( $_GET['center_id'] ?? 0 );

$centers_query = new WP_Query( [
    'post_type'      => [ 'rs_center', 'center' ],
    'posts_per_page' => -1,
    'post_status'    => [ 'publish', 'draft' ],
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

$batch_centers_data = [];
if ( $center_tab === 'batches' && $centers_query->have_posts() ) {
    foreach ( $centers_query->posts as $bc_post ) {
        $bc_id    = (int) $bc_post->ID;
        $bc_hours = get_post_meta( $bc_id, 'hours', true ) ?: '';
        $bc_op    = get_post_meta( $bc_id, '_ry_operating_hours', true );
        if ( ! is_array( $bc_op ) || empty( $bc_op ) ) {
            $bc_op = $bc_hours ? radm_parse_legacy_hours_to_schedules( $bc_hours ) : [];
        }
        $bc_progs = get_post_meta( $bc_id, '_ry_yoga_programs', true );
        if ( ! is_array( $bc_progs ) ) {
            $bc_progs = [];
        }
        $batch_centers_data[ $bc_id ] = [
            'id'              => $bc_id,
            'title'           => $bc_post->post_title,
            'area'            => (string) ( get_post_meta( $bc_id, 'area', true ) ?: '' ),
            'operating_hours' => $bc_op,
            'yoga_programs'   => $bc_progs,
        ];
    }
    if ( ! $selected_batch_cid || ! isset( $batch_centers_data[ $selected_batch_cid ] ) ) {
        $first_ids = array_keys( $batch_centers_data );
        $selected_batch_cid = ! empty( $first_ids ) ? (int) $first_ids[0] : 0;
    }
}
?>

<div class="radm-gallery-top-row" style="margin-bottom:16px;">
    <div class="radm-gallery-tabs">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-centers' ) ); ?>" class="radm-gallery-tab<?php echo $center_tab === 'manage' ? ' is-active' : ''; ?>" style="text-decoration:none;">
            Manage Centers (<?php echo esc_html( $centers_query->found_posts ); ?>)
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-centers&tab=batches' ) ); ?>" class="radm-gallery-tab<?php echo $center_tab === 'batches' ? ' is-active' : ''; ?>" style="text-decoration:none;">
            Batch &amp; Timing Management
        </a>
    </div>
    <div class="radm-gallery-top-right">
        <?php if ( $center_tab === 'batches' ) : ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-centers&action=add' ) ); ?>" class="radm-btn radm-btn-primary" style="text-decoration:none;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add Center
            </a>
        <?php else : ?>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmOpenCenterModal()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add New Center
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if ( $center_tab === 'batches' ) : ?>
<div class="radm-card" id="radm-batch-manager-card" data-action-open="<?php echo esc_attr( $center_action ); ?>">
    <div class="radm-table-toolbar" style="flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; flex:1;">
            <label for="batch-mgr-center-select" class="radm-label" style="margin:0; font-size:13px;">Select Center:</label>
            <select id="batch-mgr-center-select" class="radm-select" style="min-width:260px; max-width:360px;">
                <?php if ( empty( $batch_centers_data ) ) : ?>
                    <option value="0">No centers available</option>
                <?php else : ?>
                    <?php foreach ( $batch_centers_data as $bc_id => $bc_row ) : ?>
                        <option value="<?php echo esc_attr( $bc_id ); ?>" <?php selected( $selected_batch_cid, $bc_id ); ?>>
                            <?php echo esc_html( $bc_row['title'] . ( $bc_row['area'] ? ' — ' . $bc_row['area'] : '' ) ); ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <button type="button" class="radm-btn radm-btn-outline radm-btn-sm" onclick="radmAddYogaProgram(null, 'batch-mgr-programs-list')">
                + Add Program Title
            </button>
            <button type="button" class="radm-btn radm-btn-primary" id="batch-mgr-save-btn" onclick="radmSaveBatchManager()">
                Save Batches &amp; Timings
            </button>
        </div>
    </div>

    <div style="padding:18px 20px;">
        <p class="radm-schedule-sub" style="margin:0 0 14px;">
            Add program titles, configure multiple time slots per day, click the <strong>+</strong> divider between batches to insert at a specific position, or drag batches by the <strong>⋮⋮</strong> handle (orange drop line shows placement). New batches added at the top appear at the end on the website unless reordered.
        </p>
        <div id="batch-mgr-programs-list" class="radm-programs-builder-list" data-centers-json="<?php echo esc_attr( wp_json_encode( $batch_centers_data ) ); ?>"></div>
    </div>
</div>
<?php else : ?>
<div class="radm-card" data-auto-open-add="<?php echo $center_action === 'add' ? '1' : '0'; ?>">
    <div class="radm-table-toolbar">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:280px; max-width:100%;">
                <input type="text" id="radm-center-search" class="radm-input" placeholder="Search centers by name or area…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
            <select id="radm-center-zone-filter" class="radm-select" style="width:190px;">
                <option value="">All Zones</option>
                <option value="South Bengaluru">South Bengaluru</option>
                <option value="North Bengaluru">North Bengaluru</option>
                <option value="West Bengaluru">West Bengaluru</option>
                <option value="East Bengaluru">East Bengaluru</option>
            </select>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="radm-count-label"><strong id="radm-center-count"><?php echo esc_html( $centers_query->found_posts ); ?></strong> Centers Total</span>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmOpenCenterModal()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add New Center
            </button>
        </div>
    </div>

    <div class="radm-table-wrap radm-center-table-wrap">
        <table class="radm-table" id="radm-centers-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th style="width:70px;">Image</th>
                    <th>Center Name</th>
                    <th>Zone &amp; Area</th>
                    <th>Contact Info</th>
                    <th>Inquiries / Registrations</th>
                    <th>Directions Link</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( $centers_query->have_posts() ) :
                    $idx = 1;
                    global $wpdb;
                    while ( $centers_query->have_posts() ) :
                        $centers_query->the_post();
                        $cid     = get_the_ID();
                        $title   = get_the_title();
                        $area    = get_post_meta( $cid, 'area', true ) ?: '';
                        $zone    = get_post_meta( $cid, 'zone', true ) ?: 'South Bengaluru';
                        $phone   = get_post_meta( $cid, 'phone', true ) ?: '';
                        $email   = get_post_meta( $cid, 'email', true ) ?: '';
                        $hours   = get_post_meta( $cid, 'hours', true ) ?: '';
                        $op_hours_rows = get_post_meta( $cid, '_ry_operating_hours', true );
                        if ( ! is_array( $op_hours_rows ) || empty( $op_hours_rows ) ) {
                            $op_hours_rows = $hours ? radm_parse_legacy_hours_to_schedules( $hours ) : [];
                        }
                        $op_hours_display = ! empty( $op_hours_rows ) ? radm_build_operating_hours_summary( $op_hours_rows ) : $hours;
                        $yoga_programs = get_post_meta( $cid, '_ry_yoga_programs', true );
                        if ( ! is_array( $yoga_programs ) ) {
                            $yoga_programs = [];
                        }
                        $total_batches_count = 0;
                        foreach ( $yoga_programs as $yp_item ) {
                            $total_batches_count += count( $yp_item['batches'] ?? [] );
                        }
                        $address = get_post_meta( $cid, 'address', true ) ?: get_the_content();
                        $map_url = get_post_meta( $cid, 'map_url', true ) ?: '';
                        $ig_url  = get_post_meta( $cid, 'instagram_url', true ) ?: '';
                        $fb_url  = get_post_meta( $cid, 'facebook_url', true ) ?: '';
                        $lt_url  = get_post_meta( $cid, 'linktree_url', true ) ?: '';
                        $img     = get_the_post_thumbnail_url( $cid, 'medium' ) ?: ( get_post_meta( $cid, '_ry_image_url', true ) ?: '' );
                        $att_id  = (int) get_post_thumbnail_id( $cid );
                        $status  = get_post_status( $cid );
                        $status_label = $status === 'publish' ? 'Published' : 'Draft';
                        $status_class = $status === 'publish' ? 'radm-badge--green' : 'radm-badge--orange';

                        $cen_inq_count = (int) $wpdb->get_var( $wpdb->prepare(
                            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
                             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
                             WHERE p.post_type = 'rs_inquiry'
                               AND p.post_status != 'trash'
                               AND pm.meta_key = '_rs_center'
                               AND (pm.meta_value = %s OR pm.meta_value LIKE %s)",
                            $title,
                            '%' . $wpdb->esc_like( $title ) . '%'
                        ) );
                        $cen_reg_count = 0;
                        $has_ans_table = $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}ry_registration_answers'" );
                        if ( $has_ans_table ) {
                            $cen_reg_count = (int) $wpdb->get_var( $wpdb->prepare(
                                "SELECT COUNT(DISTINCT a.registration_id) FROM {$wpdb->prefix}ry_registration_answers a
                                 WHERE a.field_key IN ('branch','center','location')
                                   AND (a.field_value = %s OR a.field_value LIKE %s)",
                                $title,
                                '%' . $wpdb->esc_like( $title ) . '%'
                            ) );
                        }
                        $total_cen_count = max( $cen_inq_count, $cen_reg_count );
                ?>
                <tr class="radm-center-row"
                    data-title="<?php echo esc_attr( strtolower( $title ) ); ?>"
                    data-area="<?php echo esc_attr( strtolower( $area ) ); ?>"
                    data-zone="<?php echo esc_attr( $zone ); ?>"
                    id="center-row-<?php echo esc_attr( $cid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td>
                        <div style="width:48px; height:48px; border-radius:8px; overflow:hidden; background:#f1f5f9; display:flex; align-items:center; justify-content:center; border:1px solid var(--radm-border);">
                            <?php if ( $img ) : ?>
                                <img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" style="width:100%; height:100%; object-fit:cover;" />
                            <?php else : ?>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20" style="color:#94a3b8;">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <strong style="font-size:14px; color:var(--radm-text); display:block;"><?php echo esc_html( $title ); ?></strong>
                        <?php if ( $area ) : ?>
                            <span style="font-size:12px; color:var(--radm-text-muted);"><?php echo esc_html( $area ); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="radm-branch-badge" style="margin-bottom:4px;"><?php echo esc_html( $zone ); ?></span>
                        <?php if ( $op_hours_display ) : ?>
                            <div style="font-size:11.5px; color:var(--radm-text-muted); line-height:1.4;"><?php echo esc_html( $op_hours_display ); ?></div>
                        <?php endif; ?>
                        <?php if ( ! empty( $yoga_programs ) ) : ?>
                            <div style="font-size:11px; color:var(--radm-green); font-weight:600; margin-top:2px;">
                                <?php echo esc_html( count( $yoga_programs ) ); ?> program<?php echo count( $yoga_programs ) !== 1 ? 's' : ''; ?> &bull; <?php echo esc_html( $total_batches_count ); ?> batch<?php echo $total_batches_count !== 1 ? 'es' : ''; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ( $phone ) : ?>
                            <div style="font-size:12.5px;"><a href="tel:<?php echo esc_attr( $phone ); ?>" style="color:var(--radm-text); text-decoration:none;"><?php echo esc_html( $phone ); ?></a></div>
                        <?php endif; ?>
                        <?php if ( $email ) : ?>
                            <div style="font-size:11.5px; color:var(--radm-text-muted);"><?php echo esc_html( $email ); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activity-inquiries&center=' . urlencode( $title ) ) ); ?>"
                           style="display:inline-flex; align-items:center; gap:5px; font-weight:600; font-size:12.5px; color:<?php echo $total_cen_count > 0 ? 'var(--radm-green)' : 'var(--radm-text-muted)'; ?>; text-decoration:none;"
                           title="Click to view inquiries received for this center">
                            <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:<?php echo $total_cen_count > 0 ? '#10b981' : '#cbd5e1'; ?>;"></span>
                            <strong><?php echo esc_html( $total_cen_count ); ?></strong> inquiries &rarr;
                        </a>
                    </td>
                    <td>
                        <?php if ( $map_url ) : ?>
                            <a href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener" style="display:inline-flex; align-items:center; gap:4px; font-size:12px; color:var(--radm-green); font-weight:600; text-decoration:none;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                                </svg>
                                Google Maps
                            </a>
                        <?php else : ?>
                            <span style="color:#94a3b8; font-size:12px;">Not set</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="radm-badge <?php echo esc_attr( $status_class ); ?>">
                            <?php echo esc_html( $status_label ); ?>
                        </span>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <?php
                            $prog_rows = get_field('programs', $cid);
                            $center_acts = [];
                            if ( is_numeric($prog_rows) || is_string($prog_rows) ) {
                                $prog_cnt = intval($prog_rows);
                                for ( $pi = 0; $pi < $prog_cnt; $pi++ ) {
                                    $pname = get_post_meta($cid, 'programs_' . $pi . '_program_name', true);
                                    if ($pname) { $center_acts[] = $pname; }
                                }
                            } elseif ( is_array($prog_rows) ) {
                                foreach ($prog_rows as $prow) {
                                    if (!empty($prow['program_name'])) { $center_acts[] = $prow['program_name']; }
                                }
                            }
                            $saved_acts = get_post_meta($cid, '_ry_center_activities', true);
                            if ( is_array($saved_acts) ) {
                                $center_acts = array_values(array_unique(array_merge($center_acts, $saved_acts)));
                            }
                            ?>
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="Edit Center"
                                    data-center="<?php echo esc_attr( wp_json_encode( [
                                        'id'            => $cid,
                                        'title'         => $title,
                                        'area'          => $area,
                                        'zone'          => $zone,
                                        'phone'         => $phone,
                                        'email'         => $email,
                                        'hours'           => $hours,
                                        'operating_hours' => $op_hours_rows,
                                        'yoga_programs'   => $yoga_programs,
                                        'address'       => $address,
                                        'map_url'       => $map_url,
                                        'instagram_url' => $ig_url,
                                        'facebook_url'  => $fb_url,
                                        'linktree_url'  => $lt_url,
                                        'image_url'     => $img,
                                        'attachment_id' => $att_id,
                                        'status'        => $status,
                                        'activities'    => $center_acts,
                                    ] ) ); ?>"
                                    onclick="radmEditCenter(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Center"
                                    data-id="<?php echo esc_attr( $cid ); ?>"
                                    data-title="<?php echo esc_attr( $title ); ?>"
                                    data-attachment-id="<?php echo esc_attr( $att_id ); ?>"
                                    onclick="radmPromptDelete(this, '<?php echo esc_attr( addslashes( $title ) ); ?>', 'center', <?php echo esc_attr( $att_id ); ?>)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                <tr>
                    <td colspan="9" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No centers found in database. Click <strong>+ Add New Center</strong> to create one.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php elseif ( $section === 'activities' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: ACTIVITIES & CLASSES MANAGEMENT
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$act_query = new WP_Query( [
    'post_type'      => [ 'activity', 'rs_activity' ],
    'posts_per_page' => -1,
    'post_status'    => [ 'publish', 'draft' ],
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

$categories = get_terms( [
    'taxonomy'   => 'activity_category',
    'hide_empty' => false,
] );
?>

<div class="radm-card">
    <div class="radm-table-toolbar">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:280px; max-width:100%;">
                <input type="text" id="radm-activity-search" class="radm-input" placeholder="Search activities…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
            <select id="radm-activity-cat-filter" class="radm-select" style="width:180px;">
                <option value="">All Categories</option>
                <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                    <?php foreach ( $categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <select id="radm-activity-inq-filter" class="radm-select" style="width:165px;">
                <option value="">All Inquiries</option>
                <option value="has_inquiries">With Inquiries Only</option>
                <option value="no_inquiries">Zero Inquiries</option>
            </select>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="radm-count-label"><strong id="radm-activity-count"><?php echo esc_html( $act_query->found_posts ); ?></strong> Activities Total</span>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmOpenActivityModal()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add New Activity
            </button>
        </div>
    </div>

    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-activities-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th style="width:70px;">Image</th>
                    <th>Activity Title</th>
                    <th>Category</th>
                    <th>Batches / Schedule</th>
                    <th>Duration &amp; Frequency</th>
                    <th>Registration</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( $act_query->have_posts() ) :
                    $idx = 1;
                    while ( $act_query->have_posts() ) :
                        $act_query->the_post();
                        $aid     = get_the_ID();
                        $title   = get_the_title();
                        $badge   = get_post_meta( $aid, 'badge', true ) ?: 'Regular Batch';
                        $batches = get_post_meta( $aid, 'batches_text', true ) ?: ( get_post_meta( $aid, 'batches', true ) ?: 'Morning & Evening' );
                        $dur     = get_post_meta( $aid, 'duration_text', true ) ?: ( get_post_meta( $aid, 'duration', true ) ?: '60 Mins' );
                        $freq    = get_post_meta( $aid, 'frequency_text', true ) ?: ( get_post_meta( $aid, 'frequency', true ) ?: 'Weekly Schedule' );
                        $elig    = get_post_meta( $aid, 'eligibility_text', true ) ?: ( get_post_meta( $aid, 'eligibility', true ) ?: 'All Age Groups' );
                        $age_group = get_post_meta( $aid, 'age_group', true ) ?: '';
                        $centers = get_post_meta( $aid, 'centers_text', true ) ?: ( get_post_meta( $aid, 'centers', true ) ?: '' );
                        $reg_open_meta = get_post_meta( $aid, '_ry_registration_open', true );
                        $is_reg_open   = ( $reg_open_meta === '' || $reg_open_meta === false || $reg_open_meta === '1' || $reg_open_meta === 1 );
                        $content = get_the_content();
                        $img     = get_the_post_thumbnail_url( $aid, 'medium' ) ?: ( get_post_meta( $aid, '_ry_image_url', true ) ?: '' );
                        $att_id  = (int) get_post_thumbnail_id( $aid );
                        $terms   = get_the_terms( $aid, 'activity_category' );
                        $cat_name = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'General';
                        $cat_slug = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->slug : '';
                        $cat_id   = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->term_id : 0;
                        $status   = get_post_status( $aid );

                        global $wpdb;
                        $act_slug  = get_post_field( 'post_name', $aid );
                        $inq_count = (int) $wpdb->get_var( $wpdb->prepare(
                            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
                             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID 
                             WHERE p.post_type = 'rs_inquiry' AND p.post_status != 'trash'
                               AND (
                                   (pm.meta_key = '_rs_activity' AND (pm.meta_value = %s OR pm.meta_value = %s))
                                   OR (pm.meta_key = '_rs_activity_id' AND pm.meta_value = %d)
                               )",
                            $title,
                            $act_slug,
                            $aid
                        ) );
                        $has_reg_table = $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}ry_registrations'" );
                        $reg_count = 0;
                        if ( $has_reg_table ) {
                            $reg_count = (int) $wpdb->get_var( $wpdb->prepare(
                                "SELECT COUNT(*) FROM {$wpdb->prefix}ry_registrations WHERE activity_id = %d AND status NOT IN ('cancelled','rejected')",
                                $aid
                            ) );
                        }
                        $total_inq = max( $inq_count, $reg_count );
                ?>
                <tr class="radm-activity-row"
                    data-title="<?php echo esc_attr( strtolower( $title ) ); ?>"
                    data-cat="<?php echo esc_attr( $cat_slug ); ?>"
                    data-inquiries="<?php echo esc_attr( $total_inq ); ?>"
                    style="<?php echo $total_inq > 0 ? 'background: #f0fdf4;' : ''; ?>"
                    id="activity-row-<?php echo esc_attr( $aid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td>
                        <div style="width:48px; height:48px; border-radius:8px; overflow:hidden; background:#f1f5f9; display:flex; align-items:center; justify-content:center; border:1px solid var(--radm-border);">
                            <?php if ( $img ) : ?>
                                <img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" style="width:100%; height:100%; object-fit:cover;" />
                            <?php else : ?>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20" style="color:#94a3b8;">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <strong style="font-size:14px; color:var(--radm-text); display:block;"><?php echo esc_html( $title ); ?></strong>
                        <?php if ( $badge ) : ?>
                            <span style="font-size:11.5px; color:var(--radm-green); font-weight:600;"><?php echo esc_html( $badge ); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="radm-branch-badge"><?php echo esc_html( $cat_name ); ?></span>
                    </td>
                    <td>
                        <div style="font-size:12.5px;"><?php echo esc_html( $batches ); ?></div>
                    </td>
                    <td>
                        <div style="font-size:12px; color:var(--radm-text);"><?php echo esc_html( $dur ); ?></div>
                        <div style="font-size:11px; color:var(--radm-text-muted);"><?php echo esc_html( $freq ); ?></div>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column; gap:4px;">
                            <button type="button" 
                                    class="radm-btn <?php echo $is_reg_open ? 'radm-btn-success' : 'radm-btn-outline'; ?> radm-btn-sm" 
                                    style="padding:3px 10px; font-size:11.5px; display:inline-flex; align-items:center; gap:5px;"
                                    onclick="radmToggleActivityReg(<?php echo esc_attr( $aid ); ?>, this)"
                                    title="Click to toggle Registration open/closed on website">
                                <span class="radm-status-dot" style="display:inline-block; width:7px; height:7px; border-radius:50%; background:<?php echo $is_reg_open ? '#10b981' : '#94a3b8'; ?>;"></span>
                                <span class="reg-label"><?php echo $is_reg_open ? 'Open' : 'Closed'; ?></span>
                            </button>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activity-inquiries&activity=' . urlencode( $title ) ) ); ?>" 
                               style="font-size:11.5px; color:<?php echo $total_inq > 0 ? '#047857' : 'var(--radm-text-muted)'; ?>; font-weight:<?php echo $total_inq > 0 ? '700' : '500'; ?>; text-decoration:none;">
                               <?php echo esc_html( $total_inq ); ?> inquiries &rarr;
                            </a>
                        </div>
                    </td>
                    <td>
                        <span class="radm-badge <?php echo $status === 'publish' ? 'radm-badge--green' : 'radm-badge--orange'; ?>">
                            <?php echo esc_html( ucfirst( $status ) ); ?>
                        </span>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="Edit Activity"
                                    data-activity="<?php echo esc_attr( wp_json_encode( [
                                        'id'                => $aid,
                                        'title'             => $title,
                                        'category_id'       => $cat_id,
                                        'badge'             => $badge,
                                        'content'           => $content,
                                        'batches_text'      => $batches,
                                        'duration_text'     => $dur,
                                        'frequency_text'    => $freq,
                                        'eligibility_text'  => $elig,
                                        'age_group'         => $age_group,
                                        'centers_text'      => $centers,
                                        'registration_open' => $is_reg_open ? 1 : 0,
                                        'image_url'         => $img,
                                        'attachment_id'     => $att_id,
                                        'status'            => $status,
                                    ] ) ); ?>"
                                    onclick="radmEditActivity(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Activity"
                                    data-id="<?php echo esc_attr( $aid ); ?>"
                                    data-title="<?php echo esc_attr( $title ); ?>"
                                    data-attachment-id="<?php echo esc_attr( $att_id ); ?>"
                                    onclick="radmPromptDelete(this, '<?php echo esc_attr( addslashes( $title ) ); ?>', 'activity', <?php echo esc_attr( $att_id ); ?>)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No activities found. Click <strong>+ Add New Activity</strong> to create one.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ( $section === 'events' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: EVENTS MANAGEMENT
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$event_query = new WP_Query( [
    'post_type'      => [ 'event', 'rs_event' ],
    'posts_per_page' => -1,
    'post_status'    => [ 'publish', 'draft' ],
    'orderby'        => 'date',
    'order'          => 'DESC',
] );
?>

<div class="radm-card">
    <div class="radm-table-toolbar">
        <div style="display:flex; align-items:center; gap:12px; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:300px; max-width:100%;">
                <input type="text" id="radm-event-search" class="radm-input" placeholder="Search events by name or venue…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="radm-count-label"><strong><?php echo esc_html( $event_query->found_posts ); ?></strong> Events Total</span>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmOpenEventModal()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Create New Event
            </button>
        </div>
    </div>

    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-events-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th style="width:70px;">Image</th>
                    <th>Event Name</th>
                    <th>Date &amp; Time</th>
                    <th>Venue</th>
                    <th>Registrations</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( $event_query->have_posts() ) :
                    $idx = 1;
                    global $wpdb;
                    $reg_table = $wpdb->prefix . 'ry_registrations';
                    while ( $event_query->have_posts() ) :
                        $event_query->the_post();
                        $eid     = get_the_ID();
                        $title   = get_the_title();
                        $date    = get_post_meta( $eid, '_ry_event_date', true ) ?: ( get_post_meta( $eid, 'event_date', true ) ?: get_the_date( 'Y-m-d' ) );
                        if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', (string) $date, $dm ) ) {
                            $date = $dm[1] . '-' . $dm[2] . '-' . $dm[3];
                        }
                        $start   = get_post_meta( $eid, '_ry_start_time', true );
                        $end     = get_post_meta( $eid, '_ry_end_time', true );
                        if ( ! $start || ! $end ) {
                            $parsed_range = radm_parse_event_time_range( (string) get_post_meta( $eid, 'event_time', true ) );
                            if ( ! $start && ! empty( $parsed_range['start'] ) ) {
                                $start = $parsed_range['start'];
                            }
                            if ( ! $end && ! empty( $parsed_range['end'] ) ) {
                                $end = $parsed_range['end'];
                            }
                        }
                        $start   = $start ?: '06:00';
                        $end     = $end ?: '08:00';
                        $venue_obj_id = (int) get_post_meta( $eid, 'event_venue', true );
                        $venue   = get_post_meta( $eid, '_ry_event_venue', true )
                            ?: ( get_post_meta( $eid, '_ry_venue', true )
                            ?: ( get_post_meta( $eid, 'event_venue_custom', true )
                            ?: ( $venue_obj_id ? get_the_title( $venue_obj_id ) : 'Rashtrotthana Central' ) ) );
                        $category = get_post_meta( $eid, '_ry_event_category', true ) ?: ( get_post_meta( $eid, 'event_category', true ) ?: 'Special Event' );
                        $mode     = get_post_meta( $eid, '_ry_event_mode', true ) ?: ( get_post_meta( $eid, 'event_mode', true ) ?: 'In-Person' );
                        $fee      = get_post_meta( $eid, '_ry_event_fee', true ) ?: ( get_post_meta( $eid, 'event_fee', true ) ?: 'Free' );
                        $reg_open = get_post_meta( $eid, '_ry_registration_open', true );
                        $reg_cfg  = radm_get_event_registration_settings( $eid );
                        $reg_type = $reg_cfg['registration_type'];
                        $reg_link = $reg_cfg['registration_link'];
                        $content  = get_the_content();
                        $img     = get_the_post_thumbnail_url( $eid, 'medium' ) ?: ( get_post_meta( $eid, '_ry_image_url', true ) ?: '' );
                        $att_id  = (int) get_post_thumbnail_id( $eid );
                        $status  = get_post_status( $eid );
                        $reg_cnt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$reg_table} WHERE event_id = %d AND status != 'cancelled'", $eid ) );
                ?>
                <tr class="radm-event-row" data-title="<?php echo esc_attr( strtolower( $title ) ); ?>" id="event-row-<?php echo esc_attr( $eid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td>
                        <div style="width:48px; height:48px; border-radius:8px; overflow:hidden; background:#f1f5f9; display:flex; align-items:center; justify-content:center; border:1px solid var(--radm-border);">
                            <?php if ( $img ) : ?>
                                <img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" style="width:100%; height:100%; object-fit:cover;" />
                            <?php else : ?>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20" style="color:#94a3b8;">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <strong style="font-size:14px; color:var(--radm-text); display:block;"><?php echo esc_html( $title ); ?></strong>
                    </td>
                    <td>
                        <div style="font-size:13px; font-weight:600;"><?php echo esc_html( $date ); ?></div>
                        <div style="font-size:11.5px; color:var(--radm-text-muted);"><?php echo esc_html( ( radm_format_time_12h( $start ) ?: $start ) . ' – ' . ( radm_format_time_12h( $end ) ?: $end ) ); ?></div>
                    </td>
                    <td>
                        <span style="font-size:13px; color:var(--radm-text);"><?php echo esc_html( $venue ); ?></span>
                    </td>
                    <td>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-registrations&radm_tab=users&event=' . $eid ) ); ?>"
                           style="display:inline-flex; align-items:center; gap:6px; font-weight:600; color:var(--radm-green); text-decoration:none;">
                            <strong><?php echo esc_html( $reg_cnt ); ?></strong> participants &rarr;
                        </a>
                    </td>
                    <td>
                        <span class="radm-badge <?php echo $status === 'publish' ? 'radm-badge--green' : 'radm-badge--orange'; ?>">
                            <?php echo esc_html( ucfirst( $status ) ); ?>
                        </span>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="Edit Event"
                                    data-event="<?php echo esc_attr( wp_json_encode( [
                                        'id'                => $eid,
                                        'title'             => $title,
                                        'event_date'        => $date,
                                        'start_time'        => $start,
                                        'end_time'          => $end,
                                        'venue'             => $venue,
                                        'category'          => $category,
                                        'mode'              => $mode,
                                        'fee'               => $fee,
                                        'registration_open' => ( $reg_open === '0' || $reg_open === 0 ) ? 0 : 1,
                                        'registration_type' => $reg_type,
                                        'registration_link' => $reg_link ?: '',
                                        'content'           => $content,
                                        'image_url'         => $img,
                                        'attachment_id'     => $att_id,
                                        'status'            => $status,
                                    ] ) ); ?>"
                                    onclick="radmEditEvent(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Event"
                                    data-id="<?php echo esc_attr( $eid ); ?>"
                                    data-title="<?php echo esc_attr( $title ); ?>"
                                    data-attachment-id="<?php echo esc_attr( $att_id ); ?>"
                                    onclick="radmPromptDelete(this, '<?php echo esc_attr( addslashes( $title ) ); ?>', 'event', <?php echo esc_attr( $att_id ); ?>)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-registrations&event_id=' . $eid ) ); ?>"
                               class="radm-btn radm-btn-outline radm-btn-sm" title="View Registrations" style="margin-left:4px;">
                                Registrations
                            </a>
                        </div>
                    </td>
                </tr>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No events found in database. Click <strong>+ Create New Event</strong> to create one.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ( $section === 'news' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: NEWS & ARTICLES MANAGEMENT
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$news_query = new WP_Query( [
    'post_type'      => 'post',
    'posts_per_page' => -1,
    'post_status'    => [ 'publish', 'draft' ],
    'orderby'        => 'date',
    'order'          => 'DESC',
] );
?>

<div class="radm-card">
    <div class="radm-table-toolbar">
        <div style="display:flex; align-items:center; gap:12px; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:300px; max-width:100%;">
                <input type="text" id="radm-news-search" class="radm-input" placeholder="Search news &amp; press releases…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="radm-count-label"><strong><?php echo esc_html( $news_query->found_posts ); ?></strong> Articles Total</span>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmOpenNewsModal()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add New Article
            </button>
        </div>
    </div>

    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-news-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th style="width:70px;">Image</th>
                    <th>Article Title</th>
                    <th>Published Date</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( $news_query->have_posts() ) :
                    $idx = 1;
                    while ( $news_query->have_posts() ) :
                        $news_query->the_post();
                        $nid     = get_the_ID();
                        $title   = get_the_title();
                        $date    = get_the_date( 'M d, Y' );
                        $author  = get_the_author();
                        $content = get_the_content();
                        $excerpt = get_the_excerpt();
                        $img     = get_the_post_thumbnail_url( $nid, 'medium' ) ?: ( get_post_meta( $nid, '_ry_image_url', true ) ?: '' );
                        $att_id  = (int) get_post_thumbnail_id( $nid );
                        $status  = get_post_status( $nid );
                ?>
                <tr class="radm-news-row" data-title="<?php echo esc_attr( strtolower( $title ) ); ?>" id="news-row-<?php echo esc_attr( $nid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td>
                        <div style="width:48px; height:48px; border-radius:8px; overflow:hidden; background:#f1f5f9; display:flex; align-items:center; justify-content:center; border:1px solid var(--radm-border);">
                            <?php if ( $img ) : ?>
                                <img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" style="width:100%; height:100%; object-fit:cover;" />
                            <?php else : ?>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20" style="color:#94a3b8;">
                                    <path d="M4 22h16a2 2 0 002-2V4a2 2 0 00-2-2H8a2 2 0 00-2 2v16a2 2 0 01-2 2zm0 0a2 2 0 01-2-2v-9c0-1.1.9-2 2-2h2"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <strong style="font-size:14px; color:var(--radm-text); display:block;"><?php echo esc_html( $title ); ?></strong>
                        <?php if ( $excerpt ) : ?>
                            <span style="font-size:12px; color:var(--radm-text-muted); display:block; max-width:400px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                <?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><span style="font-size:13px; color:var(--radm-text);"><?php echo esc_html( $date ); ?></span></td>
                    <td><span style="font-size:12.5px; color:var(--radm-text-muted);"><?php echo esc_html( $author ); ?></span></td>
                    <td>
                        <span class="radm-badge <?php echo $status === 'publish' ? 'radm-badge--green' : 'radm-badge--orange'; ?>">
                            <?php echo esc_html( ucfirst( $status ) ); ?>
                        </span>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="Edit Article"
                                    data-news="<?php echo esc_attr( wp_json_encode( [
                                        'id'            => $nid,
                                        'title'         => $title,
                                        'content'       => $content,
                                        'excerpt'       => $excerpt,
                                        'image_url'     => $img,
                                        'attachment_id' => $att_id,
                                        'status'        => $status,
                                    ] ) ); ?>"
                                    onclick="radmEditNews(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Article"
                                    data-id="<?php echo esc_attr( $nid ); ?>"
                                    data-title="<?php echo esc_attr( $title ); ?>"
                                    data-attachment-id="<?php echo esc_attr( $att_id ); ?>"
                                    onclick="radmPromptDelete(this, '<?php echo esc_attr( addslashes( $title ) ); ?>', 'post', <?php echo esc_attr( $att_id ); ?>)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No news articles found. Click <strong>+ Add New Article</strong> to publish one.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ( $section === 'faqs' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: FAQ QUESTIONS MANAGEMENT
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$faq_query = new WP_Query( [
    'post_type'      => [ 'faq', 'rs_faq' ],
    'posts_per_page' => -1,
    'post_status'    => [ 'publish', 'draft' ],
    'orderby'        => [ 'menu_order' => 'ASC', 'ID' => 'DESC' ],
] );
?>

<div class="radm-card">
    <div class="radm-table-toolbar">
        <div style="display:flex; align-items:center; gap:12px; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:300px; max-width:100%;">
                <input type="text" id="radm-faq-search" class="radm-input" placeholder="Search FAQs by question or answer…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="radm-count-label"><strong><?php echo esc_html( $faq_query->found_posts ); ?></strong> FAQs Total</span>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmOpenFaqModal()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add New FAQ
            </button>
        </div>
    </div>

    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-faqs-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th style="width:30%;">Question</th>
                    <th>Answer</th>
                    <th style="width:80px;">Order</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( $faq_query->have_posts() ) :
                    $idx = 1;
                    while ( $faq_query->have_posts() ) :
                        $faq_query->the_post();
                        $fid        = get_the_ID();
                        $question   = get_the_title();
                        $answer     = get_the_content();
                        $menu_order = (int) get_post_field( 'menu_order', $fid );
                        $status     = get_post_status( $fid );
                ?>
                <tr class="radm-faq-row" data-title="<?php echo esc_attr( strtolower( $question . ' ' . wp_strip_all_tags( $answer ) ) ); ?>" id="faq-row-<?php echo esc_attr( $fid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td>
                        <strong style="font-size:13.5px; color:var(--radm-text); display:block;"><?php echo esc_html( $question ); ?></strong>
                    </td>
                    <td>
                        <div style="font-size:12.5px; color:var(--radm-text-muted); max-width:420px; line-height:1.5;">
                            <?php echo esc_html( wp_trim_words( wp_strip_all_tags( $answer ), 24, '…' ) ); ?>
                        </div>
                    </td>
                    <td>
                        <span style="font-size:12.5px; font-weight:600;"><?php echo esc_html( $menu_order ); ?></span>
                    </td>
                    <td>
                        <span class="radm-badge <?php echo $status === 'publish' ? 'radm-badge--green' : 'radm-badge--orange'; ?>">
                            <?php echo esc_html( ucfirst( $status ) ); ?>
                        </span>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="Edit FAQ"
                                    data-faq="<?php echo esc_attr( wp_json_encode( [
                                        'id'         => $fid,
                                        'title'      => $question,
                                        'content'    => $answer,
                                        'menu_order' => $menu_order,
                                        'status'     => $status,
                                    ] ) ); ?>"
                                    onclick="radmEditFaq(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete FAQ"
                                    data-id="<?php echo esc_attr( $fid ); ?>"
                                    data-title="<?php echo esc_attr( $question ); ?>"
                                    onclick="radmPromptDelete(this, '<?php echo esc_attr( addslashes( $question ) ); ?>', 'faq')">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No FAQs found. Click <strong>+ Add New FAQ</strong> to create one.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ( $section === 'inquiries' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: CONTACT FORM INQUIRIES
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$inq_query = new WP_Query( [
    'post_type'      => 'rs_inquiry',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
    'meta_query'     => [
        'relation' => 'AND',
        [
            'relation' => 'OR',
            [
                'key'     => '_rs_activity',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key'     => '_rs_activity',
                'value'   => '',
                'compare' => '=',
            ],
        ],
        [
            'relation' => 'OR',
            [
                'key'     => '_rs_event_id',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key'     => '_rs_event_id',
                'value'   => '',
                'compare' => '=',
            ],
        ],
    ],
] );
?>

<div class="radm-card">
    <div class="radm-table-toolbar">
        <div style="display:flex; align-items:center; gap:12px; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:300px; max-width:100%;">
                <input type="text" id="radm-inq-search" class="radm-input" placeholder="Search inquiries by name, email or message…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
        </div>
        <span class="radm-count-label"><strong><?php echo esc_html( $inq_query->found_posts ); ?></strong> Contact Inquiries Received</span>
    </div>

    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-inquiries-table">
            <thead>
                <tr>
                    <th style="width:50px;">#</th>
                    <th>Date</th>
                    <th>Name</th>
                    <th>Email &amp; Phone</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( $inq_query->have_posts() ) :
                    $idx = 1;
                    while ( $inq_query->have_posts() ) :
                        $inq_query->the_post();
                        $iid     = get_the_ID();
                        $date    = get_the_date( 'M d, Y H:i' );
                        $name    = get_post_meta( $iid, 'inquiry_name', true ) ?: ( get_post_meta( $iid, '_rs_name', true ) ?: get_the_title() );
                        $email   = get_post_meta( $iid, 'inquiry_email', true ) ?: get_post_meta( $iid, '_rs_email', true );
                        $phone   = get_post_meta( $iid, 'inquiry_phone', true ) ?: get_post_meta( $iid, '_rs_phone', true );
                        $subj    = get_post_meta( $iid, 'inquiry_subject', true ) ?: 'General Inquiry';
                        $msg     = get_the_content();
                ?>
                <tr class="radm-inquiry-row" data-title="<?php echo esc_attr( strtolower( $name . ' ' . $email . ' ' . $subj . ' ' . $msg ) ); ?>" id="inq-row-<?php echo esc_attr( $iid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td><span style="font-size:12.5px; color:var(--radm-text-muted);"><?php echo esc_html( $date ); ?></span></td>
                    <td><strong style="font-size:13.5px; color:var(--radm-text);"><?php echo esc_html( $name ); ?></strong></td>
                    <td>
                        <div style="font-size:13px;"><a href="mailto:<?php echo esc_attr( $email ); ?>" style="color:var(--radm-green);"><?php echo esc_html( $email ); ?></a></div>
                        <?php if ( $phone ) : ?>
                            <div style="font-size:11.5px; color:var(--radm-text-muted);"><?php echo esc_html( $phone ); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><span class="radm-branch-badge"><?php echo esc_html( $subj ); ?></span></td>
                    <td>
                        <div style="font-size:12.5px; color:var(--radm-text-muted); max-width:320px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <?php echo esc_html( wp_strip_all_tags( $msg ) ); ?>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="View Full Message"
                                    onclick='radmViewInquiry(<?php echo wp_json_encode( [
                                        'name'    => $name,
                                        'email'   => $email,
                                        'phone'   => $phone,
                                        'subject' => $subj,
                                        'date'    => $date,
                                        'message' => $msg,
                                    ] ); ?>)'>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Inquiry"
                                    data-id="<?php echo esc_attr( $iid ); ?>"
                                    data-title="Inquiry from <?php echo esc_attr( $name ); ?>"
                                    data-type="inquiry"
                                    onclick="radmPromptDelete(this, '', 'inquiry', 0)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No contact inquiries received yet.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ( $section === 'activity-inquiries' ) : ?>
<!-- ══════════════════════════════════════════════════════════════════════════
     SECTION: ACTIVITY REGISTRATIONS & PROGRAM ENQUIRIES
     ══════════════════════════════════════════════════════════════════════════ -->
<?php
$filter_act = sanitize_text_field( $_GET['activity'] ?? '' );
$filter_cen = sanitize_text_field( $_GET['center'] ?? '' );

$act_meta_query = [
    'relation' => 'AND',
];
if ( ! empty( $filter_act ) ) {
    $act_meta_query[] = [
        'relation' => 'OR',
        [
            'key'     => '_rs_activity',
            'value'   => $filter_act,
            'compare' => '=',
        ],
        [
            'key'     => '_rs_activity',
            'value'   => $filter_act,
            'compare' => 'LIKE',
        ],
        [
            'key'     => '_rs_event_title',
            'value'   => $filter_act,
            'compare' => 'LIKE',
        ],
    ];
} else {
    $act_meta_query[] = [
        'relation' => 'OR',
        [
            'key'     => '_rs_activity',
            'value'   => '',
            'compare' => '!=',
        ],
        [
            'key'     => '_rs_event_id',
            'value'   => '',
            'compare' => '!=',
        ],
    ];
}
if ( ! empty( $filter_cen ) ) {
    $act_meta_query[] = [
        'key'     => '_rs_center',
        'value'   => $filter_cen,
        'compare' => 'LIKE',
    ];
}

$act_inq_query = new WP_Query( [
    'post_type'      => 'rs_inquiry',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'date',
    'order'          => 'DESC',
    'meta_query'     => $act_meta_query,
] );
$act_inq_posts = array_values( array_filter( $act_inq_query->posts, function ( $p ) {
    $ev_id  = (int) get_post_meta( $p->ID, '_rs_event_id', true );
    $ac_id  = (int) get_post_meta( $p->ID, '_rs_activity_id', true );
    if ( $ev_id > 0 && ! in_array( get_post_status( $ev_id ), [ 'publish', 'draft' ], true ) ) {
        return false;
    }
    if ( $ac_id > 0 && ! in_array( get_post_status( $ac_id ), [ 'publish', 'draft' ], true ) ) {
        return false;
    }
    return true;
} ) );
?>

<div class="radm-card">
    <div class="radm-table-toolbar" style="flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; flex:1;">
            <div class="radm-search-wrap" style="position:relative; width:260px; max-width:100%;">
                <input type="text" id="radm-actinq-search" class="radm-input" placeholder="Search student name, phone, email…" style="padding-left:36px;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:12px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>

            <!-- Activity Dropdown Filter -->
            <div style="display:flex; align-items:center; gap:6px;">
                <label for="radm-actinq-filter-activity" style="font-size:12px; font-weight:600; color:var(--radm-text-muted);">Activity:</label>
                <select id="radm-actinq-filter-activity" class="radm-select" style="font-size:13px; max-width:240px;" onchange="radmFilterActInquiries()">
                    <option value="">All Activities</option>
                    <?php foreach ( $all_activities_list as $act_obj ) : ?>
                        <option value="<?php echo esc_attr( $act_obj->post_title ); ?>" <?php selected( $filter_act, $act_obj->post_title ); ?>>
                            <?php echo esc_html( $act_obj->post_title ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Center Dropdown Filter -->
            <div style="display:flex; align-items:center; gap:6px;">
                <label for="radm-actinq-filter-center" style="font-size:12px; font-weight:600; color:var(--radm-text-muted);">Center:</label>
                <select id="radm-actinq-filter-center" class="radm-select" style="font-size:13px; max-width:200px;" onchange="radmFilterActInquiries()">
                    <option value="">All Centers</option>
                    <?php foreach ( $all_centers_list as $cen_obj ) : ?>
                        <option value="<?php echo esc_attr( $cen_obj->post_title ); ?>" <?php selected( $filter_cen, $cen_obj->post_title ); ?>>
                            <?php echo esc_html( $cen_obj->post_title ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ( ! empty( $filter_act ) || ! empty( $filter_cen ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activity-inquiries' ) ); ?>" class="radm-btn radm-btn-outline radm-btn-sm" style="font-size:12px; color:#ef4444; border-color:#fca5a5;">
                    ✕ Clear Filter
                </a>
            <?php endif; ?>
        </div>

        <span class="radm-count-label"><strong><?php echo esc_html( count( $act_inq_posts ) ); ?></strong> Registrations</span>
    </div>

    <div class="radm-table-wrap">
        <table class="radm-table" id="radm-activity-inquiries-table">
            <thead>
                <tr>
                    <th style="width:45px;">#</th>
                    <th>Date</th>
                    <th>Student Name</th>
                    <th>Contact</th>
                    <th>Activity Program</th>
                    <th>Center / Branch</th>
                    <th>Timing</th>
                    <th>Notes</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ( ! empty( $act_inq_posts ) ) :
                    $idx = 1;
                    foreach ( $act_inq_posts as $act_inq_post ) :
                        $aid     = $act_inq_post->ID;
                        $date    = get_the_date( 'M d, Y H:i', $aid );
                        $s_name  = get_post_meta( $aid, '_rs_student_name', true ) ?: ( get_post_meta( $aid, 'inquiry_name', true ) ?: $act_inq_post->post_title );
                        $s_phone = get_post_meta( $aid, '_rs_student_phone', true ) ?: get_post_meta( $aid, 'inquiry_phone', true );
                        $s_email = get_post_meta( $aid, '_rs_student_email', true ) ?: get_post_meta( $aid, 'inquiry_email', true );
                        $s_act   = get_post_meta( $aid, '_rs_activity', true ) ?: ( get_post_meta( $aid, '_rs_event_title', true ) ?: 'Program Enrollment' );
                        $s_cen   = get_post_meta( $aid, '_rs_center', true ) ?: 'All Centers';
                        $s_time  = get_post_meta( $aid, '_rs_timing', true ) ?: 'Flexible';
                        $content = $act_inq_post->post_content;
                ?>
                <tr class="radm-actinq-row" 
                    data-title="<?php echo esc_attr( strtolower( $s_name . ' ' . $s_phone . ' ' . $s_email . ' ' . $s_act . ' ' . $s_cen ) ); ?>"
                    data-act="<?php echo esc_attr( $s_act ); ?>"
                    data-cen="<?php echo esc_attr( $s_cen ); ?>"
                    id="actinq-row-<?php echo esc_attr( $aid ); ?>">
                    <td style="color:var(--radm-text-muted); font-size:12px;"><?php echo esc_html( $idx++ ); ?></td>
                    <td><span style="font-size:12.5px; color:var(--radm-text-muted);"><?php echo esc_html( $date ); ?></span></td>
                    <td><strong style="font-size:13.5px; color:var(--radm-text);"><?php echo esc_html( $s_name ); ?></strong></td>
                    <td>
                        <?php if ( $s_phone ) : ?>
                            <div style="font-size:13px; font-weight:600;"><a href="tel:<?php echo esc_attr( $s_phone ); ?>" style="color:var(--radm-text); text-decoration:none;">📞 <?php echo esc_html( $s_phone ); ?></a></div>
                        <?php endif; ?>
                        <?php if ( $s_email ) : ?>
                            <div style="font-size:12px;"><a href="mailto:<?php echo esc_attr( $s_email ); ?>" style="color:var(--radm-green);"><?php echo esc_html( $s_email ); ?></a></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="radm-badge radm-badge--green" style="font-weight:600;">
                            <?php echo esc_html( $s_act ); ?>
                        </span>
                    </td>
                    <td><span class="radm-branch-badge"><?php echo esc_html( $s_cen ); ?></span></td>
                    <td><span style="font-size:12.5px; color:var(--radm-text);"><?php echo esc_html( $s_time ); ?></span></td>
                    <td>
                        <div style="font-size:12px; color:var(--radm-text-muted); max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <?php echo esc_html( wp_strip_all_tags( $content ) ); ?>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <div class="radm-action-group" style="justify-content:flex-end;">
                            <button type="button" class="radm-icon-btn radm-icon-btn--edit" title="View Full Registration"
                                    onclick='radmViewActivityInquiry(<?php echo wp_json_encode( [
                                        'name'     => $s_name,
                                        'phone'    => $s_phone,
                                        'email'    => $s_email,
                                        'activity' => $s_act,
                                        'center'   => $s_cen,
                                        'timing'   => $s_time,
                                        'date'     => $date,
                                        'notes'    => $content,
                                    ] ); ?>)'>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                            <button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Registration"
                                    data-id="<?php echo esc_attr( $aid ); ?>"
                                    data-title="Registration from <?php echo esc_attr( $s_name ); ?>"
                                    data-type="inquiry"
                                    onclick="radmPromptDelete(this, '', 'inquiry', 0)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php
                    endforeach;
                else :
                ?>
                <tr>
                    <td colspan="9" style="text-align:center; padding:36px; color:var(--radm-text-muted);">
                        No activity registrations received yet.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: ADD / EDIT CENTER
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-center-modal" aria-hidden="true">
    <div class="radm-modal radm-modal--center-lg">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 id="radm-center-modal-title" style="margin:0; font-size:17px; font-weight:700;">Add New Center</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <form id="radm-center-form" onsubmit="radmSubmitCenter(event)">
            <input type="hidden" id="center-id" name="post_id" value="0" />
            <input type="hidden" id="center-attachment-id" name="attachment_id" value="0" />
            <input type="hidden" id="center-old-attachment-id" name="old_attachment_id" value="0" />
            
            <div class="radm-modal-body" style="padding:22px 24px; overflow-y:auto; max-height:70vh; display:flex; flex-direction:column; gap:16px;">
                <div class="radm-form-group">
                    <label class="radm-label" for="center-name">Center Name <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="center-name" name="post_title" class="radm-input" placeholder="e.g. Sadashivnagar Center" required />
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="center-area">Area / Locality</label>
                        <input type="text" id="center-area" name="area" class="radm-input" placeholder="e.g. Sadashivnagar" />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="center-zone">Zone</label>
                        <select id="center-zone" name="zone" class="radm-select">
                            <option value="South Bengaluru">South Bengaluru</option>
                            <option value="North Bengaluru">North Bengaluru</option>
                            <option value="West Bengaluru">West Bengaluru</option>
                            <option value="East Bengaluru">East Bengaluru</option>
                        </select>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="center-phone">Contact Phone</label>
                        <input type="text" id="center-phone" name="phone" class="radm-input" placeholder="e.g. +91 94801 23456" />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="center-email">Email Address</label>
                        <input type="email" id="center-email" name="email" class="radm-input" placeholder="e.g. center@rashtrotthana.org" />
                    </div>
                </div>

                <!-- ── 1. Center Operating Hours ─────────────────────────────── -->
                <div class="radm-form-group radm-schedule-section" id="center-op-hours-section">
                    <div class="radm-schedule-section-head">
                        <div>
                            <label class="radm-label" style="margin-bottom:2px;">1. Center Operating Hours</label>
                            <p class="radm-schedule-sub">Configure opening and closing hours by day. Use the arrow keys to move between custom days and Space or Enter to select.</p>
                        </div>
                        <button type="button" class="radm-btn radm-btn-outline radm-btn-sm" id="center-add-op-hour-btn" onclick="radmAddOpHourRow()">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            Add Schedule
                        </button>
                    </div>
                    <input type="hidden" id="center-operating-hours-json" name="operating_hours_json" value="[]" />
                    <div id="center-op-hours-list" class="radm-schedule-list"></div>
                </div>

                <!-- ── 2. Yoga Programs & Batch Timings ──────────────────────── -->
                <div class="radm-form-group radm-schedule-section" id="center-yoga-programs-section">
                    <div class="radm-schedule-section-head">
                        <div>
                            <label class="radm-label" style="margin-bottom:2px;">2. Program Titles &amp; Batch Timings</label>
                            <p class="radm-schedule-sub">Add program titles and configure batch days &amp; multiple time slots. New batches open at the top here for quick editing (appended at the end on the website by default), or drag by <strong>⋮⋮</strong> / click <strong>+</strong> between batches to position anywhere.</p>
                        </div>
                        <button type="button" class="radm-btn radm-btn-primary radm-btn-sm" id="center-add-program-btn" onclick="radmAddYogaProgram()">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            Add Program Title
                        </button>
                    </div>
                    <input type="hidden" id="center-yoga-programs-json" name="yoga_programs_json" value="[]" />
                    <div id="center-yoga-programs-list" class="radm-programs-builder-list"></div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="center-address">Full Address</label>
                    <textarea id="center-address" name="address" class="radm-textarea" rows="2" placeholder="Street address, landmark, PIN code…"></textarea>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="center-map-url">Google Maps Directions URL</label>
                    <input type="url" id="center-map-url" name="map_url" class="radm-input" placeholder="https://maps.app.goo.gl/..." />
                </div>

                <!-- Offered Activities / Programs Multi-select -->
                <div class="radm-form-group">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label class="radm-label" style="margin-bottom:0;">Offered Activities / Programs <small style="font-weight:400; color:var(--radm-text-muted);">(Select multiple)</small></label>
                        <button type="button" id="center-toggle-all-acts-btn" onclick="radmToggleAllCenterActs()" style="background:none; border:none; color:var(--radm-green); font-size:12px; font-weight:600; cursor:pointer; text-decoration:underline;">
                            Select All Activities
                        </button>
                    </div>

                    <!-- Selected Activities Pills Display -->
                    <div id="center-activities-pills" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;"></div>

                    <!-- Multi-select Dropdown Trigger -->
                    <div class="radm-multiselect-wrap" id="center-activities-ms-wrap" style="position:relative;">
                        <button type="button" class="radm-multiselect-btn radm-input" id="center-activities-ms-btn" onclick="radmToggleCenterActsDropdown()" style="display:flex; justify-content:space-between; align-items:center; text-align:left; cursor:pointer; font-size:13px; background:#fff;">
                            <span id="center-activities-ms-label" style="color:var(--radm-text-muted);">Choose Activities offered at this Center…</span>
                            <span style="font-size:10px; color:#64748b;">▼</span>
                        </button>

                        <!-- Dropdown Menu -->
                        <div class="radm-multiselect-dropdown" id="center-activities-ms-dropdown" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:60; background:#fff; border:1px solid var(--radm-border); border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.12); padding:8px; max-height:240px; overflow-y:auto; margin-top:4px;">
                            <div style="margin-bottom:6px; padding:2px;">
                                <input type="text" id="center-acts-search-box" class="radm-input" placeholder="Search activities..." style="font-size:12px; padding:5px 8px;" oninput="radmFilterCenterActsList(this.value)" />
                            </div>
                            <div class="radm-ms-options-list" id="center-acts-options-list">
                                <?php foreach ( $all_activities_list as $act_item ) : ?>
                                    <label class="radm-ms-item center-act-opt" style="display:flex; align-items:center; gap:8px; padding:6px 8px; border-radius:6px; cursor:pointer; font-size:13px;" data-title="<?php echo esc_attr( strtolower( $act_item->post_title ) ); ?>">
                                        <input type="checkbox" name="activities[]" class="center-act-cb" value="<?php echo esc_attr( $act_item->post_title ); ?>" data-name="<?php echo esc_attr( $act_item->post_title ); ?>" onchange="radmOnCenterActCbChange()" />
                                        <span><?php echo esc_html( $act_item->post_title ); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="center-ig">Instagram URL</label>
                        <input type="url" id="center-ig" name="instagram_url" class="radm-input" placeholder="https://instagram.com/..." />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="center-fb">Facebook URL</label>
                        <input type="url" id="center-fb" name="facebook_url" class="radm-input" placeholder="https://facebook.com/..." />
                    </div>
                </div>

                <!-- Center Image Selection -->
                <div class="radm-form-group">
                    <label class="radm-label">Featured Image</label>
                    <input type="hidden" id="center-image-url" name="image_url" value="" />
                    <div class="radm-image-selector-wrap" id="center-image-picker-box">
                        <div id="center-img-preview" class="radm-image-preview-card" style="display:none;">
                            <img src="" alt="Center Preview" />
                            <div class="radm-image-preview-details">
                                <div class="radm-image-preview-name">Selected Center Image</div>
                                <div class="radm-image-preview-url"></div>
                            </div>
                            <button type="button" class="radm-btn-remove-img" onclick="radmClearSelectedImage('center-image-url', 'center-attachment-id', 'center-img-preview')">✕ Remove</button>
                        </div>
                        <div class="radm-image-action-buttons">
                            <button type="button" class="radm-btn radm-btn-primary" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmUploadFromLocal('center-image-url', 'center-attachment-id', 'center-img-preview', 'center-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Upload from Local
                            </button>
                            <button type="button" class="radm-btn radm-btn-outline" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmOpenDbMediaPicker('center-image-url', 'center-attachment-id', 'center-img-preview', 'center-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                Choose from Database
                            </button>
                        </div>
                    </div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="center-status">Status</label>
                    <select id="center-status" name="post_status" class="radm-select">
                        <option value="publish">Published (Visible on site)</option>
                        <option value="draft">Draft (Hidden)</option>
                    </select>
                </div>
            </div>

            <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseModals()">Cancel</button>
                <button type="submit" class="radm-btn radm-btn-primary" id="center-save-btn">Save Center</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: ADD / EDIT ACTIVITY
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-activity-modal" aria-hidden="true">
    <div class="radm-modal" style="max-width: 600px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 id="radm-activity-modal-title" style="margin:0; font-size:17px; font-weight:700;">Add New Activity</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <form id="radm-activity-form" onsubmit="radmSubmitActivity(event)">
            <input type="hidden" id="act-id" name="post_id" value="0" />
            <input type="hidden" id="act-attachment-id" name="attachment_id" value="0" />
            <input type="hidden" id="act-old-attachment-id" name="old_attachment_id" value="0" />

            <div class="radm-modal-body" style="padding:22px 24px; overflow-y:auto; max-height:70vh; display:flex; flex-direction:column; gap:16px;">
                <div class="radm-form-group">
                    <label class="radm-label" for="act-name">Activity Title <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="act-name" name="post_title" class="radm-input" placeholder="e.g. Yoga for Beginners (Sarala Yoga)" required />
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-cat">Category</label>
                        <select id="act-cat" name="category_id" class="radm-select">
                            <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                                <?php foreach ( $categories as $cat ) : ?>
                                    <option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-badge">Badge Label</label>
                        <input type="text" id="act-badge" name="badge" class="radm-input" placeholder="e.g. Certified Program / Regular Batch" />
                    </div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="act-content">Activity Description</label>
                    <textarea id="act-content" name="content" class="radm-textarea" rows="3" placeholder="Overview of the program, benefits, syllabus…"></textarea>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-batches">Batches / Timing Text</label>
                        <input type="text" id="act-batches" name="batches_text" class="radm-input" placeholder="e.g. Morning & Evening Batches" />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-duration">Duration</label>
                        <input type="text" id="act-duration" name="duration_text" class="radm-input" placeholder="e.g. 60 Mins / Class" />
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-frequency">Frequency</label>
                        <input type="text" id="act-frequency" name="frequency_text" class="radm-input" placeholder="e.g. Mon to Fri / 3 Days a Week" />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-eligibility">Eligibility</label>
                        <input type="text" id="act-eligibility" name="eligibility_text" class="radm-input" placeholder="e.g. 14+ Years / All Age Groups" />
                    </div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="act-age-group">Age Group</label>
                    <input type="text" id="act-age-group" name="age_group" class="radm-input" placeholder="e.g. Children (6–14), Adults, Seniors" />
                </div>

                <div class="radm-form-group">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label class="radm-label" style="margin-bottom:0;">Available Centers <small style="font-weight:400; color:var(--radm-text-muted);">(Select multiple)</small></label>
                        <button type="button" id="act-toggle-all-centers-btn" onclick="radmToggleAllActCenters()" style="background:none; border:none; color:var(--radm-green); font-size:12px; font-weight:600; cursor:pointer; text-decoration:underline;">
                            Select All Centers
                        </button>
                    </div>

                    <!-- Selected Centers Pills Display -->
                    <div id="act-centers-pills" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;"></div>

                    <!-- Multi-select Dropdown Trigger -->
                    <div class="radm-multiselect-wrap" id="act-centers-ms-wrap" style="position:relative;">
                        <button type="button" class="radm-multiselect-btn radm-input" id="act-centers-ms-btn" onclick="radmToggleActCentersDropdown()" style="display:flex; justify-content:space-between; align-items:center; text-align:left; cursor:pointer; font-size:13px; background:#fff;">
                            <span id="act-centers-ms-label" style="color:var(--radm-text);">Available across all Bangalore Centers</span>
                            <span style="font-size:10px; color:#64748b;">▼</span>
                        </button>

                        <!-- Dropdown Menu -->
                        <div class="radm-multiselect-dropdown" id="act-centers-ms-dropdown" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:60; background:#fff; border:1px solid var(--radm-border); border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.12); padding:8px; max-height:240px; overflow-y:auto; margin-top:4px;">
                            <div style="margin-bottom:6px; padding:2px;">
                                <input type="text" id="act-centers-search-box" class="radm-input" placeholder="Search centers..." style="font-size:12px; padding:5px 8px;" oninput="radmFilterActCentersList(this.value)" />
                            </div>
                            <div style="border-bottom:1px solid var(--radm-border); padding-bottom:6px; margin-bottom:6px;">
                                <label class="radm-ms-item" style="display:flex; align-items:center; gap:8px; padding:6px 8px; border-radius:6px; cursor:pointer; font-size:13px; font-weight:600; background:#f0fdf4; color:#166534;">
                                    <input type="checkbox" id="act-center-all-cb" value="Available across all Bangalore Centers" onchange="radmOnActAllCentersCbChange(this)" />
                                    <span>All Bangalore Centers (Available Everywhere)</span>
                                </label>
                            </div>
                            <div class="radm-ms-options-list" id="act-centers-options-list">
                                <?php foreach ( $all_centers_list as $cen ) : ?>
                                    <label class="radm-ms-item act-center-opt" style="display:flex; align-items:center; gap:8px; padding:6px 8px; border-radius:6px; cursor:pointer; font-size:13px;" data-title="<?php echo esc_attr( strtolower( $cen->post_title ) ); ?>">
                                        <input type="checkbox" class="act-center-cb" value="<?php echo esc_attr( $cen->post_title . ' Center' ); ?>" data-name="<?php echo esc_attr( $cen->post_title ); ?>" onchange="radmOnActCenterCbChange()" />
                                        <span><?php echo esc_html( $cen->post_title ); ?> Center</span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <input type="text" id="act-centers" name="centers_text" class="radm-input" value="Available across all Bangalore Centers" style="display:none; margin-top:8px;" />
                </div>

                <!-- Activity Image Selection -->
                <div class="radm-form-group">
                    <label class="radm-label">Featured Image</label>
                    <input type="hidden" id="act-image-url" name="image_url" value="" />
                    <div class="radm-image-selector-wrap" id="act-image-picker-box">
                        <div id="act-img-preview" class="radm-image-preview-card" style="display:none;">
                            <img src="" alt="Activity Preview" />
                            <div class="radm-image-preview-details">
                                <div class="radm-image-preview-name">Selected Activity Image</div>
                                <div class="radm-image-preview-url"></div>
                            </div>
                            <button type="button" class="radm-btn-remove-img" onclick="radmClearSelectedImage('act-image-url', 'act-attachment-id', 'act-img-preview')">✕ Remove</button>
                        </div>
                        <div class="radm-image-action-buttons">
                            <button type="button" class="radm-btn radm-btn-primary" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmUploadFromLocal('act-image-url', 'act-attachment-id', 'act-img-preview', 'act-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Upload from Local
                            </button>
                            <button type="button" class="radm-btn radm-btn-outline" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmOpenDbMediaPicker('act-image-url', 'act-attachment-id', 'act-img-preview', 'act-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                Choose from Database
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-reg-open">Registration Open?</label>
                        <select id="act-reg-open" name="registration_open" class="radm-select">
                            <option value="1">Yes (Registration Open)</option>
                            <option value="0">No (Registration Closed)</option>
                        </select>
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="act-status">Status</label>
                        <select id="act-status" name="post_status" class="radm-select">
                            <option value="publish">Published (Visible on site)</option>
                            <option value="draft">Draft (Hidden)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseModals()">Cancel</button>
                <button type="submit" class="radm-btn radm-btn-primary" id="act-save-btn">Save Activity</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: ADD / EDIT NEWS ARTICLE
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-news-modal" aria-hidden="true">
    <div class="radm-modal" style="max-width: 600px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 id="radm-news-modal-title" style="margin:0; font-size:17px; font-weight:700;">Add News Article</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <form id="radm-news-form" onsubmit="radmSubmitNews(event)">
            <input type="hidden" id="news-id" name="post_id" value="0" />
            <input type="hidden" id="news-attachment-id" name="attachment_id" value="0" />
            <input type="hidden" id="news-old-attachment-id" name="old_attachment_id" value="0" />

            <div class="radm-modal-body" style="padding:22px 24px; overflow-y:auto; max-height:70vh; display:flex; flex-direction:column; gap:16px;">
                <div class="radm-form-group">
                    <label class="radm-label" for="news-title">Article Title <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="news-title" name="post_title" class="radm-input" placeholder="e.g. Annual Yoga Convocation Successfully Completed" required />
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="news-excerpt">Short Summary / Excerpt</label>
                    <textarea id="news-excerpt" name="excerpt" class="radm-textarea" rows="2" placeholder="Brief 1-2 sentence preview…"></textarea>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="news-content">Article Content</label>
                    <textarea id="news-content" name="content" class="radm-textarea" rows="6" placeholder="Full announcement or press release body…"></textarea>
                </div>

                <!-- News Image Selection -->
                <div class="radm-form-group">
                    <label class="radm-label">Featured Image</label>
                    <input type="hidden" id="news-image-url" name="image_url" value="" />
                    <div class="radm-image-selector-wrap" id="news-image-picker-box">
                        <div id="news-img-preview" class="radm-image-preview-card" style="display:none;">
                            <img src="" alt="News Preview" />
                            <div class="radm-image-preview-details">
                                <div class="radm-image-preview-name">Selected News Image</div>
                                <div class="radm-image-preview-url"></div>
                            </div>
                            <button type="button" class="radm-btn-remove-img" onclick="radmClearSelectedImage('news-image-url', 'news-attachment-id', 'news-img-preview')">✕ Remove</button>
                        </div>
                        <div class="radm-image-action-buttons">
                            <button type="button" class="radm-btn radm-btn-primary" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmUploadFromLocal('news-image-url', 'news-attachment-id', 'news-img-preview', 'news-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Upload from Local
                            </button>
                            <button type="button" class="radm-btn radm-btn-outline" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmOpenDbMediaPicker('news-image-url', 'news-attachment-id', 'news-img-preview', 'news-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                Choose from Database
                            </button>
                        </div>
                    </div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="news-status">Status</label>
                    <select id="news-status" name="post_status" class="radm-select">
                        <option value="publish">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
            </div>

            <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseModals()">Cancel</button>
                <button type="submit" class="radm-btn radm-btn-primary" id="news-save-btn">Save Article</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: ADD / EDIT EVENT
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-event-modal" aria-hidden="true">
    <div class="radm-modal" style="max-width: 600px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 id="radm-event-modal-title" style="margin:0; font-size:17px; font-weight:700;">Add New Event</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <form id="radm-event-form" onsubmit="radmSubmitEvent(event)">
            <input type="hidden" id="event-id" name="post_id" value="0" />
            <input type="hidden" id="event-attachment-id" name="attachment_id" value="0" />
            <input type="hidden" id="event-old-attachment-id" name="old_attachment_id" value="0" />

            <div class="radm-modal-body" style="padding:22px 24px; overflow-y:auto; max-height:70vh; display:flex; flex-direction:column; gap:16px;">
                <div class="radm-form-group">
                    <label class="radm-label" for="event-title">Event Name <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="event-title" name="post_title" class="radm-input" placeholder="e.g. International Yoga Day 2025" required />
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-date">Event Date <span style="color:#ef4444;">*</span></label>
                        <input type="date" id="event-date" name="event_date" class="radm-input" required />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-venue-select">Venue / Location</label>
                        <select id="event-venue-select" class="radm-select" onchange="radmOnVenueSelectChange(this)">
                            <option value="">-- Choose Center / Venue --</option>
                            <?php foreach ( $all_centers_list as $cen ) : ?>
                                <option value="<?php echo esc_attr( $cen->post_title . ' Center' ); ?>"><?php echo esc_html( $cen->post_title ); ?> Center</option>
                            <?php endforeach; ?>
                            <option value="__custom__">Other / Custom Venue…</option>
                        </select>
                        <input type="text" id="event-venue" name="venue" class="radm-input" placeholder="e.g. Jayanagar Central Yogashala" style="display:none; margin-top:8px;" />
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-start">Start Time (AM/PM)</label>
                        <?php radm_render_time_picker_12h( 'event-start', 'start_time', '6:00 AM', false ); ?>
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-end">End Time (AM/PM)</label>
                        <?php radm_render_time_picker_12h( 'event-end', 'end_time', '8:00 AM', false ); ?>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-category">Category</label>
                        <select id="event-category" name="event_category" class="radm-select">
                            <option value="Special Event">Special Event</option>
                            <option value="Workshop">Workshop</option>
                            <option value="Wellness">Wellness</option>
                            <option value="Children">Children</option>
                            <option value="Achievement">Achievement</option>
                            <option value="Community">Community</option>
                        </select>
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-mode">Mode</label>
                        <select id="event-mode" name="event_mode" class="radm-select">
                            <option value="In-Person">In-Person</option>
                            <option value="Online">Online</option>
                            <option value="Hybrid Mode">Hybrid Mode</option>
                        </select>
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-fee">Fee / Entry</label>
                        <input type="text" id="event-fee" name="event_fee" class="radm-input" placeholder="e.g. Free &amp; Open for All" value="Free" />
                    </div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="event-desc">Description</label>
                    <textarea id="event-desc" name="content" class="radm-textarea" rows="3" placeholder="Overview of the event, schedule, highlights…"></textarea>
                </div>

                <!-- Event Image Selection -->
                <div class="radm-form-group">
                    <label class="radm-label">Featured Image / Banner</label>
                    <input type="hidden" id="event-image-url" name="image_url" value="" />
                    <div class="radm-image-selector-wrap" id="event-image-picker-box">
                        <div id="event-img-preview" class="radm-image-preview-card" style="display:none;">
                            <img src="" alt="Event Preview" />
                            <div class="radm-image-preview-details">
                                <div class="radm-image-preview-name">Selected Event Banner</div>
                                <div class="radm-image-preview-url"></div>
                            </div>
                            <button type="button" class="radm-btn-remove-img" onclick="radmClearSelectedImage('event-image-url', 'event-attachment-id', 'event-img-preview')">✕ Remove</button>
                        </div>
                        <div class="radm-image-action-buttons">
                            <button type="button" class="radm-btn radm-btn-primary" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmUploadFromLocal('event-image-url', 'event-attachment-id', 'event-img-preview', 'event-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Upload from Local
                            </button>
                            <button type="button" class="radm-btn radm-btn-outline" style="font-size:12.5px; padding:7px 14px; display:inline-flex; align-items:center; gap:6px;" onclick="radmOpenDbMediaPicker('event-image-url', 'event-attachment-id', 'event-img-preview', 'event-old-attachment-id')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                Choose from Database
                            </button>
                        </div>
                    </div>
                </div>

                <div class="radm-form-group">
                    <label class="radm-label">Registration Type <span style="color:#ef4444;">*</span></label>
                    <div class="radm-reg-type-grid" id="event-reg-type-grid">
                        <label class="radm-reg-type-card">
                            <input type="radio" name="registration_type" id="event-reg-type-internal" value="internal" checked onchange="radmSyncContentEventRegType()" />
                            <div>
                                <strong>Internal Registration</strong>
                                <small>Website registration form</small>
                            </div>
                        </label>
                        <label class="radm-reg-type-card">
                            <input type="radio" name="registration_type" id="event-reg-type-external" value="external" onchange="radmSyncContentEventRegType()" />
                            <div>
                                <strong>External Registration</strong>
                                <small>External URL (e.g. Google Forms)</small>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="radm-form-group" id="event-reg-link-wrap" style="display:none;">
                    <label class="radm-label" for="event-reg-link">External Registration URL <span style="color:#ef4444;">*</span></label>
                    <input type="url" id="event-reg-link" name="registration_link" class="radm-input" placeholder="https://docs.google.com/forms/... or external registration URL" />
                    <span style="font-size:11.5px; color:var(--radm-text-muted); margin-top:4px; display:block;">Visitors clicking Register on the public website will be redirected to this URL in a new tab.</span>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-reg-open">Registrations Open?</label>
                        <select id="event-reg-open" name="registration_open" class="radm-select">
                            <option value="1">Yes (Open)</option>
                            <option value="0">No (Closed)</option>
                        </select>
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="event-status">Status</label>
                        <select id="event-status" name="post_status" class="radm-select">
                            <option value="publish">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseModals()">Cancel</button>
                <button type="submit" class="radm-btn radm-btn-primary" id="event-save-btn">Save Event</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: ADD / EDIT FAQ
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-faq-modal" aria-hidden="true">
    <div class="radm-modal" style="max-width: 560px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 id="radm-faq-modal-title" style="margin:0; font-size:17px; font-weight:700;">Add FAQ Question</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <form id="radm-faq-form" onsubmit="radmSubmitFaq(event)">
            <input type="hidden" id="faq-id" name="post_id" value="0" />

            <div class="radm-modal-body" style="padding:22px 24px; overflow-y:auto; max-height:70vh; display:flex; flex-direction:column; gap:16px;">
                <div class="radm-form-group">
                    <label class="radm-label" for="faq-question">Question <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="faq-question" name="post_title" class="radm-input" placeholder="e.g. What are the timings for beginner yoga classes?" required />
                </div>

                <div class="radm-form-group">
                    <label class="radm-label" for="faq-answer">Answer <span style="color:#ef4444;">*</span></label>
                    <textarea id="faq-answer" name="content" class="radm-textarea" rows="5" placeholder="Provide a helpful and clear answer for visitors…" required></textarea>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="radm-form-group">
                        <label class="radm-label" for="faq-order">Display Order</label>
                        <input type="number" id="faq-order" name="menu_order" class="radm-input" value="0" min="0" placeholder="0" />
                    </div>
                    <div class="radm-form-group">
                        <label class="radm-label" for="faq-status">Status</label>
                        <select id="faq-status" name="post_status" class="radm-select">
                            <option value="publish">Published (Visible on site)</option>
                            <option value="draft">Draft (Hidden)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseModals()">Cancel</button>
                <button type="submit" class="radm-btn radm-btn-primary" id="faq-save-btn">Save FAQ</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: VIEW INQUIRY DETAILS
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-inquiry-modal" aria-hidden="true">
    <div class="radm-modal" style="max-width: 520px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0; font-size:17px; font-weight:700;">Inquiry Details</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <div class="radm-modal-body" style="padding:22px 24px; display:flex; flex-direction:column; gap:14px;">
            <div>
                <span style="font-size:12px; color:var(--radm-text-muted);">From:</span>
                <strong id="inq-modal-name" style="font-size:15px; color:var(--radm-text); display:block;"></strong>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Email:</span>
                    <div id="inq-modal-email" style="font-size:13px; color:var(--radm-green); font-weight:600;"></div>
                </div>
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Phone:</span>
                    <div id="inq-modal-phone" style="font-size:13px; color:var(--radm-text);"></div>
                </div>
            </div>
            <div>
                <span style="font-size:12px; color:var(--radm-text-muted);">Subject / Center:</span>
                <div id="inq-modal-subj" style="font-size:13px; font-weight:600;"></div>
            </div>
            <div>
                <span style="font-size:12px; color:var(--radm-text-muted);">Submitted On:</span>
                <div id="inq-modal-date" style="font-size:12px; color:var(--radm-text-muted);"></div>
            </div>
            <div>
                <span style="font-size:12px; color:var(--radm-text-muted);">Message:</span>
                <div id="inq-modal-msg" style="padding:14px; background:#f8fafc; border:1px solid var(--radm-border); border-radius:8px; font-size:13.5px; line-height:1.6; color:var(--radm-text); white-space:pre-wrap; margin-top:4px;"></div>
            </div>
        </div>
        <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end;">
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmCloseModals()">Close</button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: VIEW ACTIVITY REGISTRATION DETAILS
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-activity-inquiry-modal" aria-hidden="true">
    <div class="radm-modal" style="max-width: 540px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0; font-size:17px; font-weight:700;">Student Registration Details</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <div class="radm-modal-body" style="padding:22px 24px; display:flex; flex-direction:column; gap:14px;">
            <div>
                <span style="font-size:12px; color:var(--radm-text-muted);">Student Name:</span>
                <strong id="act-modal-name" style="font-size:16px; color:var(--radm-text); display:block;"></strong>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Phone Number:</span>
                    <div id="act-modal-phone" style="font-size:13.5px; font-weight:600; color:var(--radm-text);"></div>
                </div>
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Email Address:</span>
                    <div id="act-modal-email" style="font-size:13px; color:var(--radm-green); font-weight:600;"></div>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Program / Activity:</span>
                    <div id="act-modal-activity" style="font-size:13.5px; font-weight:600; color:#15803d;"></div>
                </div>
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Selected Center:</span>
                    <div id="act-modal-center" style="font-size:13px; font-weight:600;"></div>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Preferred Timing:</span>
                    <div id="act-modal-timing" style="font-size:13px; color:var(--radm-text);"></div>
                </div>
                <div>
                    <span style="font-size:12px; color:var(--radm-text-muted);">Submitted On:</span>
                    <div id="act-modal-date" style="font-size:12px; color:var(--radm-text-muted);"></div>
                </div>
            </div>
            <div>
                <span style="font-size:12px; color:var(--radm-text-muted);">Student Notes / Details:</span>
                <div id="act-modal-notes" style="padding:14px; background:#f8fafc; border:1px solid var(--radm-border); border-radius:8px; font-size:13px; line-height:1.6; color:var(--radm-text); white-space:pre-wrap; margin-top:4px;"></div>
            </div>
        </div>
        <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <div id="act-modal-whatsapp-wrap"></div>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmCloseModals()">Close</button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: DELETE CONFIRMATION
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-delete-modal" aria-hidden="true">
    <div class="radm-modal radm-modal--sm" style="max-width:440px;">
        <div class="radm-modal-header" style="padding:18px 24px; border-bottom:1px solid var(--radm-border); display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0; font-size:16px; font-weight:700; color:#dc2626;">Confirm Deletion</h3>
            <button type="button" class="radm-icon-btn" onclick="radmCloseModals()" style="border:none;">✕</button>
        </div>
        <div class="radm-modal-body" style="padding:20px 24px;">
            <p style="margin:0; font-size:14px;">Are you sure you want to remove <strong id="delete-target-title">this item</strong>?</p>
            <p style="margin:6px 0 0; font-size:12.5px; color:var(--radm-text-muted);">This action will move it to trash in WordPress.</p>
        </div>
        <div class="radm-modal-footer" style="padding:16px 24px; border-top:1px solid var(--radm-border); display:flex; justify-content:flex-end; gap:12px;">
            <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseModals()">Cancel</button>
            <button type="button" class="radm-btn radm-btn-primary" id="delete-confirm-btn" style="background:#dc2626; border-color:#dc2626;" onclick="radmExecuteDelete()">
                Yes, Delete
            </button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     CLIENT-SIDE INTERACTION CONTROLLER
     ══════════════════════════════════════════════════════════════════════════ -->
<script>
(function() {
    var fallbackAjaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
    var fallbackNonce   = '<?php echo esc_js( wp_create_nonce( 'radm_nonce' ) ); ?>';
    function getAjaxUrl() {
        return (window.RADMConfig && window.RADMConfig.ajaxUrl) || fallbackAjaxUrl;
    }
    function getNonce() {
        return (window.RADMConfig && window.RADMConfig.nonce) || fallbackNonce;
    }

    // Search & Filter: Centers
    var cSearch = document.getElementById('radm-center-search');
    var cZone   = document.getElementById('radm-center-zone-filter');
    if (cSearch || cZone) {
        function filterCenters() {
            var q = (cSearch ? cSearch.value : '').toLowerCase().trim();
            var z = (cZone ? cZone.value : '');
            var rows = document.querySelectorAll('.radm-center-row');
            var visible = 0;
            rows.forEach(function(row) {
                var title = row.getAttribute('data-title') || '';
                var area  = row.getAttribute('data-area') || '';
                var zone  = row.getAttribute('data-zone') || '';
                var matchText = !q || title.indexOf(q) !== -1 || area.indexOf(q) !== -1;
                var matchZone = !z || zone === z;
                if (matchText && matchZone) {
                    row.style.display = '';
                    visible++;
                } else {
                    row.style.display = 'none';
                }
            });
            var cntEl = document.getElementById('radm-center-count');
            if (cntEl) cntEl.textContent = visible;
        }
        if (cSearch) cSearch.addEventListener('input', filterCenters);
        if (cZone) cZone.addEventListener('change', filterCenters);
    }

    // Search & Filter: Activities
    var aSearch = document.getElementById('radm-activity-search');
    var aCat    = document.getElementById('radm-activity-cat-filter');
    var aInq    = document.getElementById('radm-activity-inq-filter');
    if (aSearch || aCat || aInq) {
        function filterActivities() {
            var q = (aSearch ? aSearch.value : '').toLowerCase().trim();
            var c = (aCat ? aCat.value : '');
            var inqVal = (aInq ? aInq.value : '');
            var rows = document.querySelectorAll('.radm-activity-row');
            var visible = 0;
            rows.forEach(function(row) {
                var title = row.getAttribute('data-title') || '';
                var cat   = row.getAttribute('data-cat') || '';
                var inqCnt = parseInt(row.getAttribute('data-inquiries') || '0', 10);
                var matchText = !q || title.indexOf(q) !== -1;
                var matchCat  = !c || cat === c;
                var matchInq  = !inqVal || (inqVal === 'has_inquiries' ? inqCnt > 0 : inqCnt === 0);
                if (matchText && matchCat && matchInq) {
                    row.style.display = '';
                    visible++;
                } else {
                    row.style.display = 'none';
                }
            });
            var cntEl = document.getElementById('radm-activity-count');
            if (cntEl) cntEl.textContent = visible;
        }
        if (aSearch) aSearch.addEventListener('input', filterActivities);
        if (aCat) aCat.addEventListener('change', filterActivities);
        if (aInq) aInq.addEventListener('change', filterActivities);
    }

    // Search: News
    var nSearch = document.getElementById('radm-news-search');
    if (nSearch) {
        nSearch.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll('.radm-news-row').forEach(function(row) {
                var title = row.getAttribute('data-title') || '';
                row.style.display = (!q || title.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // Search: FAQs
    var fSearch = document.getElementById('radm-faq-search');
    if (fSearch) {
        fSearch.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll('.radm-faq-row').forEach(function(row) {
                var title = row.getAttribute('data-title') || '';
                row.style.display = (!q || title.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // Search: Inquiries
    var iSearch = document.getElementById('radm-inq-search');
    if (iSearch) {
        iSearch.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll('.radm-inquiry-row').forEach(function(row) {
                var title = row.getAttribute('data-title') || '';
                row.style.display = (!q || title.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // Search: Activity Inquiries
    var actInqSearch = document.getElementById('radm-actinq-search');
    if (actInqSearch) {
        actInqSearch.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll('.radm-actinq-row').forEach(function(row) {
                var title = row.getAttribute('data-title') || '';
                row.style.display = (!q || title.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // Modal Helpers
    window.radmCloseModals = function() {
        document.querySelectorAll('.radm-modal-overlay').forEach(function(m) {
            m.classList.remove('radm-modal-open');
        });
    };

    // Forward radmPickMedia to custom in-portal media picker (No wp.media)
    window.radmPickMedia = function(urlInputId, attachmentInputId, previewId) {
        if (typeof window.radmOpenDbMediaPicker === 'function') {
            window.radmOpenDbMediaPicker(urlInputId, attachmentInputId, previewId, null);
        }
    };

    // ── Center Operating Hours & Yoga Programs / Batches Builders ────────────
    var RADM_DAY_CODES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    function radmEscAttr(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function radmBuildDaysSelectorHtml(dayMode, selectedDays, onChangeFn) {
        var mode = (dayMode === 'weekdays' || dayMode === 'weekends' || dayMode === 'custom') ? dayMode : 'weekdays';
        var daysArr = Array.isArray(selectedDays) ? selectedDays.slice() : [];
        if (mode === 'weekdays') daysArr = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
        if (mode === 'weekends') daysArr = ['Sat', 'Sun'];

        var cbHtml = '';
        RADM_DAY_CODES.forEach(function(code) {
            var checked = daysArr.indexOf(code) !== -1 ? ' checked' : '';
            cbHtml += '<label class="radm-day-pill-cb">'
                + '<input type="checkbox" class="radm-day-cb" value="' + code + '" aria-label="' + code + '"' + checked + ' onkeydown="radmOnDayCheckboxKeydown(event, this)" onchange="' + onChangeFn + '(this)" />'
                + '<span>' + code + '</span>'
                + '</label>';
        });

        return '<div class="radm-days-selector">'
            + '<select class="radm-select radm-day-mode-select" onchange="radmOnDayModeChange(this, \'' + onChangeFn + '\')">'
            + '<option value="weekdays"' + (mode === 'weekdays' ? ' selected' : '') + '>Weekdays (Mon–Fri)</option>'
            + '<option value="weekends"' + (mode === 'weekends' ? ' selected' : '') + '>Weekends (Sat–Sun)</option>'
            + '<option value="custom"' + (mode === 'custom' ? ' selected' : '') + '>Custom Days (Mon–Sun)</option>'
            + '</select>'
            + '<div class="radm-custom-days-pills" style="display:' + (mode === 'custom' ? 'flex' : 'none') + ';">' + cbHtml + '</div>'
            + '<span class="radm-days-summary" aria-live="polite"></span>'
            + '</div>';
    }

    window.radmUpdateDaySelectorSummary = function(container) {
        var wrap = container && container.closest ? (container.closest('.radm-days-selector') || container) : container;
        if (!wrap) return;
        var summary = wrap.querySelector('.radm-days-summary');
        if (!summary) return;
        var selection = radmReadDaysFromRow(wrap);
        if (selection.day_mode === 'weekdays') {
            summary.textContent = 'Mon–Fri';
        } else if (selection.day_mode === 'weekends') {
            summary.textContent = 'Sat AND Sun';
        } else {
            summary.textContent = selection.days.length ? selection.days.join(' AND ') : 'Select at least one day';
        }
    };

    window.radmOnDayCheckboxKeydown = function(e, checkbox) {
        if (e.key === 'Enter') {
            e.preventDefault();
            checkbox.checked = !checkbox.checked;
            checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }
        if (['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown'].indexOf(e.key) === -1) return;
        var wrap = checkbox.closest('.radm-custom-days-pills');
        var checks = wrap ? Array.prototype.slice.call(wrap.querySelectorAll('.radm-day-cb')) : [];
        var index = checks.indexOf(checkbox);
        if (index < 0 || !checks.length) return;
        e.preventDefault();
        var delta = (e.key === 'ArrowRight' || e.key === 'ArrowDown') ? 1 : -1;
        checks[(index + delta + checks.length) % checks.length].focus();
    };

    window.radmOnDayModeChange = function(sel, onChangeFn) {
        var wrap = sel.closest('.radm-days-selector');
        if (!wrap) return;
        var pills = wrap.querySelector('.radm-custom-days-pills');
        var val = sel.value;
        var cbs = wrap.querySelectorAll('.radm-day-cb');
        if (val === 'weekdays') {
            cbs.forEach(function(cb) { cb.checked = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'].indexOf(cb.value) !== -1; });
            if (pills) pills.style.display = 'none';
        } else if (val === 'weekends') {
            cbs.forEach(function(cb) { cb.checked = (cb.value === 'Sat' || cb.value === 'Sun'); });
            if (pills) pills.style.display = 'none';
        } else {
            if (pills) pills.style.display = 'flex';
        }
        window.radmUpdateDaySelectorSummary(wrap);
        if (onChangeFn && typeof window[onChangeFn] === 'function') {
            window[onChangeFn](sel);
        }
    };

    window.radmOnScheduleDayCbChange = function(input) {
        var selector = input && input.closest ? input.closest('.radm-days-selector') : input;
        window.radmUpdateDaySelectorSummary(selector);
        var batchRow = selector && selector.closest ? selector.closest('.radm-batch-row') : null;
        var dayToggle = batchRow ? batchRow.querySelector('.radm-batch-separate-day-times') : null;
        if (dayToggle && dayToggle.checked) {
            radmSyncBatchDayTimingRows(batchRow);
        }
    };

    function radmReadDaysFromRow(containerEl) {
        var modeSel = containerEl.querySelector('.radm-day-mode-select');
        var mode = modeSel ? modeSel.value : 'weekdays';
        var days = [];
        if (mode === 'weekdays') {
            days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
        } else if (mode === 'weekends') {
            days = ['Sat', 'Sun'];
        } else {
            containerEl.querySelectorAll('.radm-day-cb:checked').forEach(function(cb) {
                days.push(cb.value);
            });
        }
        return { day_mode: mode, days: days };
    }

    // ── Section 1: Operating Hours Rows ──
    window.radmAddOpHourRow = function(rowData) {
        var list = document.getElementById('center-op-hours-list');
        if (!list) return;
        var emptyEl = list.querySelector('.radm-schedule-empty');
        if (emptyEl) emptyEl.remove();

        var d = rowData || {};
        var mode = d.day_mode || 'weekdays';
        var days = Array.isArray(d.days) ? d.days : (mode === 'weekends' ? ['Sat', 'Sun'] : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri']);
        var openTime = d.open_time || '6:00 AM';
        var closeTime = d.close_time || '8:30 PM';

        var row = document.createElement('div');
        row.className = 'radm-schedule-row';
        row.innerHTML = ''
            + '<div class="radm-schedule-col radm-schedule-col--days">'
            + '<span class="radm-mini-label">Days</span>'
            + radmBuildDaysSelectorHtml(mode, days, 'radmOnScheduleDayCbChange')
            + '</div>'
            + '<div class="radm-schedule-col radm-schedule-col--time">'
            + '<span class="radm-mini-label">Opening Time</span>'
            + window.radmBuildTimePicker12hHtml('radm-op-open-time', openTime, 'Opening Time')
            + '</div>'
            + '<div class="radm-schedule-col radm-schedule-col--time">'
            + '<span class="radm-mini-label">Closing Time</span>'
            + window.radmBuildTimePicker12hHtml('radm-op-close-time', closeTime, 'Closing Time')
            + '</div>'
            + '<div class="radm-schedule-col radm-schedule-col--action">'
            + '<button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Schedule" onclick="radmRemoveOpHourRow(this)">'
            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>'
            + '</button>'
            + '</div>';
        list.appendChild(row);
        window.radmUpdateDaySelectorSummary(row);
    };

    window.radmRemoveOpHourRow = function(btn) {
        var row = btn.closest('.radm-schedule-row');
        var list = document.getElementById('center-op-hours-list');
        if (row) row.remove();
        if (list && !list.querySelector('.radm-schedule-row')) {
            list.innerHTML = '<div class="radm-schedule-empty">No operating schedules added. Click <strong>+ Add Schedule</strong> above to add opening and closing hours.</div>';
        }
    };

    window.radmRenderOperatingHours = function(rows) {
        var list = document.getElementById('center-op-hours-list');
        if (!list) return;
        list.innerHTML = '';
        if (Array.isArray(rows) && rows.length > 0) {
            rows.forEach(function(r) { radmAddOpHourRow(r); });
        } else {
            radmAddOpHourRow({ day_mode: 'weekdays', days: ['Mon','Tue','Wed','Thu','Fri'], open_time: '6:00 AM', close_time: '8:30 PM' });
        }
    };

    // ── Section 2: Yoga Programs & Batch Timings (Enhanced Drag-Drop + Multi-Slot + Divider Insert) ──
    var radmDragBatchSource = null;

    function radmGetActiveProgramsList(explicitListId) {
        if (explicitListId) {
            return document.getElementById(explicitListId);
        }
        return document.getElementById('center-yoga-programs-list') || document.getElementById('batch-mgr-programs-list');
    }

    function radmClearBatchDropHighlights(container) {
        if (!container) return;
        container.querySelectorAll('.radm-batch-row').forEach(function(r) {
            r.classList.remove('radm-drop-before', 'radm-drop-after');
        });
        container.querySelectorAll('.radm-batch-insert-divider').forEach(function(d) {
            d.classList.remove('is-drop-target');
        });
    }

    function radmMarkBatchOrderCustomized(container) {
        if (!container) return;
        container.dataset.customOrder = '1';
        container.querySelectorAll('.radm-batch-row').forEach(function(r) {
            delete r.dataset.appendEnd;
            var badge = r.querySelector('.radm-batch-new-badge');
            if (badge) badge.remove();
        });
    }

    function radmBuildBatchInsertDivider(container) {
        var div = document.createElement('div');
        div.className = 'radm-batch-insert-divider';
        div.innerHTML = '<button type="button" class="radm-batch-insert-btn" title="Insert new batch at this position" aria-label="Insert new batch here">+</button>';
        div.querySelector('.radm-batch-insert-btn').addEventListener('click', function() {
            var count = container.querySelectorAll('.radm-batch-row').length + 1;
            var newRow = radmCreateBatchRowElement({
                batch_name: 'Batch ' + count,
                day_mode: 'weekdays',
                days: ['Mon','Tue','Wed','Thu','Fri'],
                start_time: '6:00 AM',
                end_time: '7:00 AM'
            }, { isNewAtTop: false });
            container.insertBefore(newRow, div.nextSibling);
            radmMarkBatchOrderCustomized(container);
            radmRebuildBatchDividers(container);
            var inp = newRow.querySelector('.radm-batch-name-input');
            if (inp) inp.focus();
        });

        div.addEventListener('dragover', function(e) {
            if (!radmDragBatchSource || radmDragBatchSource.parentElement !== container) return;
            e.preventDefault();
            radmClearBatchDropHighlights(container);
            div.classList.add('is-drop-target');
        });

        div.addEventListener('dragleave', function() {
            div.classList.remove('is-drop-target');
        });

        div.addEventListener('drop', function(e) {
            if (!radmDragBatchSource || radmDragBatchSource.parentElement !== container) return;
            e.preventDefault();
            radmClearBatchDropHighlights(container);
            container.insertBefore(radmDragBatchSource, div);
            radmMarkBatchOrderCustomized(container);
            radmRebuildBatchDividers(container);
        });
        return div;
    }

    function radmRebuildBatchDividers(container) {
        if (!container) return;
        container.querySelectorAll('.radm-batch-insert-divider').forEach(function(d) { d.remove(); });
        var rows = Array.prototype.slice.call(container.querySelectorAll(':scope > .radm-batch-row'));
        for (var i = 0; i < rows.length - 1; i++) {
            container.insertBefore(radmBuildBatchInsertDivider(container), rows[i + 1]);
        }
    }

    function radmCreateCommonSlotElement(startTime, endTime) {
        var slotEl = document.createElement('div');
        slotEl.className = 'radm-common-slot-row';
        slotEl.innerHTML = ''
            + '<div><span class="radm-mini-label">Start Time</span>'
            + window.radmBuildTimePicker12hHtml('radm-batch-start-time', startTime || '6:00 AM', 'Batch Start Time') + '</div>'
            + '<div><span class="radm-mini-label">End Time</span>'
            + window.radmBuildTimePicker12hHtml('radm-batch-end-time', endTime || '7:00 AM', 'Batch End Time') + '</div>'
            + '<button type="button" class="radm-slot-remove-btn" title="Remove time slot" aria-label="Remove time slot">&times;</button>';
        slotEl.querySelector('.radm-slot-remove-btn').addEventListener('click', function() {
            var wrap = slotEl.parentElement;
            if (!wrap) return;
            if (wrap.querySelectorAll('.radm-common-slot-row').length > 1) {
                slotEl.remove();
            }
        });
        return slotEl;
    }

    function radmCreateDaySlotItemElement(day, startTime, endTime) {
        var item = document.createElement('div');
        item.className = 'radm-day-slot-item';
        item.innerHTML = ''
            + '<div><span class="radm-mini-label">Start Time</span>'
            + window.radmBuildTimePicker12hHtml('radm-batch-day-start-time', startTime || '6:00 AM', day + ' Start Time') + '</div>'
            + '<div><span class="radm-mini-label">End Time</span>'
            + window.radmBuildTimePicker12hHtml('radm-batch-day-end-time', endTime || '7:00 AM', day + ' End Time') + '</div>'
            + '<button type="button" class="radm-slot-remove-btn" title="Remove day slot" aria-label="Remove day time slot">&times;</button>';
        item.querySelector('.radm-slot-remove-btn').addEventListener('click', function() {
            var wrap = item.parentElement;
            if (!wrap) return;
            if (wrap.querySelectorAll('.radm-day-slot-item').length > 1) {
                item.remove();
            }
        });
        return item;
    }

    function radmAttachBatchDragHandlers(row) {
        row.setAttribute('draggable', 'true');
        row.addEventListener('dragstart', function(e) {
            if (e.target && e.target.closest('input, select, textarea, button, label')) {
                e.preventDefault();
                return;
            }
            radmDragBatchSource = row;
            row.classList.add('is-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                try { e.dataTransfer.setData('text/plain', 'radm-batch'); } catch(err) {}
            }
        });

        row.addEventListener('dragend', function() {
            row.classList.remove('is-dragging');
            if (row.parentElement) radmClearBatchDropHighlights(row.parentElement);
            radmDragBatchSource = null;
        });

        row.addEventListener('dragover', function(e) {
            if (!radmDragBatchSource || radmDragBatchSource === row || radmDragBatchSource.parentElement !== row.parentElement) {
                return;
            }
            e.preventDefault();
            radmClearBatchDropHighlights(row.parentElement);
            var rect = row.getBoundingClientRect();
            var after = (e.clientY - rect.top) > (rect.height / 2);
            row.classList.add(after ? 'radm-drop-after' : 'radm-drop-before');
        });

        row.addEventListener('dragleave', function() {
            row.classList.remove('radm-drop-before', 'radm-drop-after');
        });

        row.addEventListener('drop', function(e) {
            if (!radmDragBatchSource || radmDragBatchSource === row || radmDragBatchSource.parentElement !== row.parentElement) {
                return;
            }
            e.preventDefault();
            var container = row.parentElement;
            var rect = row.getBoundingClientRect();
            var after = (e.clientY - rect.top) > (rect.height / 2);
            radmClearBatchDropHighlights(container);
            container.insertBefore(radmDragBatchSource, after ? row.nextSibling : row);
            radmMarkBatchOrderCustomized(container);
            radmRebuildBatchDividers(container);
        });
    }

    function radmCreateBatchRowElement(batchData, opts) {
        var b = batchData || {};
        var options = opts || {};
        var countHint = options.countHint || 1;
        var batchName = b.batch_name !== undefined ? b.batch_name : ('Batch ' + countHint);
        var mode = b.day_mode || 'weekdays';
        var days = Array.isArray(b.days) ? b.days : (mode === 'weekends' ? ['Sat', 'Sun'] : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri']);
        var startTime = b.start_time || '6:00 AM';
        var endTime = b.end_time || '7:00 AM';
        var commonSlots = Array.isArray(b.time_slots) && b.time_slots.length > 0
            ? b.time_slots
            : [{ start_time: startTime, end_time: endTime }];
        var dayTimings = Array.isArray(b.day_timings) ? b.day_timings : [];
        var separateDayTimes = b.day_timings_enabled === true || dayTimings.length > 0;

        var row = document.createElement('div');
        row.className = 'radm-batch-row';
        if (options.isNewAtTop) {
            row.dataset.appendEnd = '1';
        }
        row.innerHTML = ''
            + '<div class="radm-batch-col radm-batch-col--drag">'
            + '<span class="radm-batch-drag-handle" title="Drag to reorder batch">⋮⋮</span>'
            + '</div>'
            + '<div class="radm-batch-col radm-batch-col--name">'
            + '<span class="radm-mini-label">Batch Name <span class="req">*</span></span>'
            + '<input type="text" class="radm-input radm-batch-name-input" value="' + radmEscAttr(batchName) + '" placeholder="e.g. Batch 1" />'
            + (options.isNewAtTop ? '<span class="radm-batch-new-badge">New · added at top for editing</span>' : '')
            + '</div>'
            + '<div class="radm-batch-col radm-batch-col--days">'
            + '<span class="radm-mini-label">Days</span>'
            + radmBuildDaysSelectorHtml(mode, days, 'radmOnScheduleDayCbChange')
            + '</div>'
            + '<div class="radm-batch-col radm-batch-col--time-settings">'
            + '<label class="radm-batch-time-mode"><input type="checkbox" class="radm-batch-separate-day-times"' + (separateDayTimes ? ' checked' : '') + ' onchange="radmToggleBatchDayTimings(this)" /> Different timings for different days</label>'
            + '<div class="radm-batch-common-times" style="display:' + (separateDayTimes ? 'none' : 'flex') + ';">'
            + '<div class="radm-common-slots-list"></div>'
            + '<div style="display:flex; justify-content:flex-start;"><button type="button" class="radm-btn radm-btn-outline radm-btn-sm radm-add-common-slot-btn">+ Add Time Slot</button></div>'
            + '</div>'
            + '<div class="radm-batch-day-times" style="display:' + (separateDayTimes ? 'grid' : 'none') + ';"></div>'
            + '</div>'
            + '<div class="radm-batch-col radm-batch-col--action">'
            + '<button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Batch" onclick="radmRemoveBatchRow(this)">'
            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>'
            + '</button>'
            + '</div>';

        var commonList = row.querySelector('.radm-common-slots-list');
        commonSlots.forEach(function(sl) {
            commonList.appendChild(radmCreateCommonSlotElement(sl.start_time || startTime, sl.end_time || endTime));
        });
        row.querySelector('.radm-add-common-slot-btn').addEventListener('click', function() {
            commonList.appendChild(radmCreateCommonSlotElement('6:00 AM', '7:00 AM'));
        });

        row._radmDayTimings = dayTimings;
        window.radmUpdateDaySelectorSummary(row);
        if (separateDayTimes) {
            radmSyncBatchDayTimingRows(row);
        }
        radmAttachBatchDragHandlers(row);
        return row;
    }

    window.radmAddYogaProgram = function(progData, targetListId) {
        var list = radmGetActiveProgramsList(targetListId);
        if (!list) return;
        var emptyEl = list.querySelector('.radm-schedule-empty');
        if (emptyEl) emptyEl.remove();

        var p = progData || {};
        var progName = p.program_name || '';
        var batches = Array.isArray(p.batches) && p.batches.length > 0
            ? p.batches
            : [{ batch_name: 'Batch 1', day_mode: 'weekdays', days: ['Mon','Tue','Wed','Thu','Fri'], start_time: '6:00 AM', end_time: '7:00 AM' }];

        var card = document.createElement('div');
        card.className = 'radm-program-card';
        card.innerHTML = ''
            + '<div class="radm-program-card-head">'
            + '<div class="radm-program-name-wrap">'
            + '<span class="radm-mini-label">Program Title Name <span class="req">*</span></span>'
            + '<input type="text" class="radm-input radm-prog-name-input" value="' + radmEscAttr(progName) + '" placeholder="e.g. Senior Yoga, Junior Yoga, Bharatanatyam Class" />'
            + '</div>'
            + '<div class="radm-program-head-actions">'
            + '<button type="button" class="radm-btn radm-btn-outline radm-btn-sm radm-program-move-up" onclick="radmMoveYogaProgram(this, -1)" aria-label="Move program title up">Move Up</button>'
            + '<button type="button" class="radm-btn radm-btn-outline radm-btn-sm radm-program-move-down" onclick="radmMoveYogaProgram(this, 1)" aria-label="Move program title down">Move Down</button>'
            + '<button type="button" class="radm-btn radm-btn-outline radm-btn-sm" onclick="radmAddBatchRow(this)">+ Add Batch</button>'
            + '<button type="button" class="radm-icon-btn radm-icon-btn--delete" title="Delete Yoga Program" onclick="radmRemoveYogaProgram(this)">'
            + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>'
            + '</button>'
            + '</div>'
            + '</div>'
            + '<div class="radm-prog-batches-list"></div>';

        list.appendChild(card);
        var batchesWrap = card.querySelector('.radm-prog-batches-list');
        batches.forEach(function(b) {
            radmAppendBatchRowToContainer(batchesWrap, b, { isNewAtTop: false });
        });
        radmRebuildBatchDividers(batchesWrap);
        radmUpdateProgramOrderButtons(list);
    };

    window.radmMoveYogaProgram = function(btn, direction) {
        var card = btn.closest('.radm-program-card');
        var list = card ? card.parentElement : null;
        if (!card || !list) return;
        if (direction < 0 && card.previousElementSibling) {
            list.insertBefore(card, card.previousElementSibling);
        } else if (direction > 0 && card.nextElementSibling) {
            list.insertBefore(card.nextElementSibling, card);
        }
        radmUpdateProgramOrderButtons(list);
    };

    function radmUpdateProgramOrderButtons(list) {
        if (!list) return;
        var cards = list.querySelectorAll('.radm-program-card');
        cards.forEach(function(card, index) {
            var up = card.querySelector('.radm-program-move-up');
            var down = card.querySelector('.radm-program-move-down');
            if (up) up.disabled = index === 0;
            if (down) down.disabled = index === cards.length - 1;
        });
    }

    function radmAppendBatchRowToContainer(container, batchData, opts) {
        if (!container) return;
        var options = opts || {};
        var count = container.querySelectorAll('.radm-batch-row').length + 1;
        options.countHint = count;
        var row = radmCreateBatchRowElement(batchData, options);
        if (options.prepend && container.firstChild) {
            container.insertBefore(row, container.firstChild);
        } else {
            container.appendChild(row);
        }
        radmRebuildBatchDividers(container);
    }

    window.radmToggleBatchDayTimings = function(checkbox) {
        var row = checkbox.closest('.radm-batch-row');
        if (!row) return;
        var commonTimes = row.querySelector('.radm-batch-common-times');
        var dayTimes = row.querySelector('.radm-batch-day-times');
        if (commonTimes) commonTimes.style.display = checkbox.checked ? 'none' : 'flex';
        if (dayTimes) dayTimes.style.display = checkbox.checked ? 'grid' : 'none';
        if (checkbox.checked) radmSyncBatchDayTimingRows(row);
    };

    function radmSyncBatchDayTimingRows(row) {
        var container = row ? row.querySelector('.radm-batch-day-times') : null;
        if (!container) return;
        var previousMap = {};
        (Array.isArray(row._radmDayTimings) ? row._radmDayTimings : []).forEach(function(item) {
            if (!item || !item.day) return;
            if (!previousMap[item.day]) previousMap[item.day] = [];
            if (Array.isArray(item.slots) && item.slots.length) {
                item.slots.forEach(function(sl) {
                    previousMap[item.day].push({ start_time: sl.start_time, end_time: sl.end_time });
                });
            } else if (item.start_time && item.end_time) {
                previousMap[item.day].push({ start_time: item.start_time, end_time: item.end_time });
            }
        });
        container.querySelectorAll('.radm-batch-day-timing-row').forEach(function(dayCard) {
            var day = dayCard.getAttribute('data-day');
            if (!day) return;
            var slots = [];
            dayCard.querySelectorAll('.radm-day-slot-item').forEach(function(sRow) {
                var start = sRow.querySelector('.radm-batch-day-start-time .radm-time12-hidden');
                var end = sRow.querySelector('.radm-batch-day-end-time .radm-time12-hidden');
                if (start && end) {
                    slots.push({ start_time: start.value, end_time: end.value });
                }
            });
            if (slots.length) previousMap[day] = slots;
        });

        var sharedStart = row.querySelector('.radm-batch-start-time .radm-time12-hidden');
        var sharedEnd = row.querySelector('.radm-batch-end-time .radm-time12-hidden');
        var defaultStart = sharedStart ? sharedStart.value : '6:00 AM';
        var defaultEnd = sharedEnd ? sharedEnd.value : '7:00 AM';
        var selectedDays = radmReadDaysFromRow(row).days;
        container.innerHTML = '';
        var nextDayTimings = [];

        selectedDays.forEach(function(day) {
            var savedSlots = (previousMap[day] && previousMap[day].length)
                ? previousMap[day]
                : [{ start_time: defaultStart, end_time: defaultEnd }];
            var dayCard = document.createElement('div');
            dayCard.className = 'radm-batch-day-timing-row';
            dayCard.setAttribute('data-day', day);
            dayCard.innerHTML = ''
                + '<div class="radm-batch-day-card-head">'
                + '<strong class="radm-batch-day-name">' + day + '</strong>'
                + '<button type="button" class="radm-btn radm-btn-outline radm-btn-sm radm-add-day-slot-btn">+ Add Slot</button>'
                + '</div>'
                + '<div class="radm-day-slots-list"></div>';
            var slotsList = dayCard.querySelector('.radm-day-slots-list');
            savedSlots.forEach(function(sl) {
                slotsList.appendChild(radmCreateDaySlotItemElement(day, sl.start_time, sl.end_time));
                nextDayTimings.push({ day: day, start_time: sl.start_time, end_time: sl.end_time });
            });
            dayCard.querySelector('.radm-add-day-slot-btn').addEventListener('click', function() {
                slotsList.appendChild(radmCreateDaySlotItemElement(day, defaultStart, defaultEnd));
            });
            container.appendChild(dayCard);
        });
        row._radmDayTimings = nextDayTimings;
    }

    window.radmAddBatchRow = function(btn) {
        var card = btn.closest('.radm-program-card');
        if (!card) return;
        var container = card.querySelector('.radm-prog-batches-list');
        var isNewAtTop = container && container.dataset.customOrder !== '1';
        radmAppendBatchRowToContainer(container, null, {
            prepend: true,
            isNewAtTop: isNewAtTop
        });
    };

    window.radmRemoveBatchRow = function(btn) {
        var row = btn.closest('.radm-batch-row');
        var container = row ? row.parentElement : null;
        if (row) row.remove();
        if (container && !container.querySelector('.radm-batch-row')) {
            radmAppendBatchRowToContainer(container, { batch_name: 'Batch 1', day_mode: 'weekdays', days: ['Mon','Tue','Wed','Thu','Fri'], start_time: '6:00 AM', end_time: '7:00 AM' }, { isNewAtTop: false });
        } else if (container) {
            radmRebuildBatchDividers(container);
        }
    };

    window.radmRemoveYogaProgram = function(btn) {
        var card = btn.closest('.radm-program-card');
        var list = card ? card.parentElement : radmGetActiveProgramsList();
        if (card) card.remove();
        if (list && !list.querySelector('.radm-program-card')) {
            list.innerHTML = '<div class="radm-schedule-empty">No program titles configured yet. Click <strong>+ Add Program Title</strong> to add one.</div>';
        }
        radmUpdateProgramOrderButtons(list);
    };

    window.radmRenderYogaPrograms = function(programs, targetListId) {
        var list = radmGetActiveProgramsList(targetListId);
        if (!list) return;
        list.innerHTML = '';
        if (Array.isArray(programs) && programs.length > 0) {
            programs.forEach(function(p) { radmAddYogaProgram(p, list.id); });
            radmUpdateProgramOrderButtons(list);
        } else {
            list.innerHTML = '<div class="radm-schedule-empty">No program titles configured yet. Click <strong>+ Add Program Title</strong> to add one.</div>';
        }
    };

    function radmCollectProgramsFromList(progList) {
        var progRows = [];
        if (!progList) return { yoga_programs: progRows };
        var cardEls = progList.querySelectorAll('.radm-program-card');
        for (var pi = 0; pi < cardEls.length; pi++) {
            var cEl = cardEls[pi];
            var pNameEl = cEl.querySelector('.radm-prog-name-input');
            var pName = pNameEl ? pNameEl.value.trim() : '';
            if (!pName) {
                if (pNameEl) pNameEl.focus();
                return { error: 'Please enter a Program Title name for program #' + (pi + 1) + '.' };
            }
            var batchesContainer = cEl.querySelector('.radm-prog-batches-list');
            var batchEls = batchesContainer ? batchesContainer.querySelectorAll(':scope > .radm-batch-row') : [];
            var customOrder = batchesContainer && batchesContainer.dataset.customOrder === '1';
            var normalBatches = [];
            var appendEndBatches = [];

            for (var bi = 0; bi < batchEls.length; bi++) {
                var bEl = batchEls[bi];
                var bNameEl = bEl.querySelector('.radm-batch-name-input');
                var bName = bNameEl ? bNameEl.value.trim() : '';
                if (!bName) {
                    if (bNameEl) bNameEl.focus();
                    return { error: 'Please enter a Batch name under "' + pName + '".' };
                }
                var bdObj = radmReadDaysFromRow(bEl);
                if (!bdObj.days.length) {
                    return { error: 'Please select at least one day for "' + pName + ' — ' + bName + '".' };
                }
                var separateDayTimes = !!bEl.querySelector('.radm-batch-separate-day-times:checked');
                var dayTimings = [];
                var timeSlots = [];
                var sTime = '';
                var eTime = '';

                if (separateDayTimes) {
                    var dayCards = bEl.querySelectorAll('.radm-batch-day-timing-row');
                    if (dayCards.length !== bdObj.days.length) {
                        return { error: 'Please set a timing for every selected day in "' + pName + ' — ' + bName + '".' };
                    }
                    for (var di = 0; di < dayCards.length; di++) {
                        var dayCard = dayCards[di];
                        var dayName = dayCard.getAttribute('data-day');
                        var slotRows = dayCard.querySelectorAll('.radm-day-slot-item');
                        if (!slotRows.length) {
                            return { error: 'Please add at least one time slot for ' + dayName + ' in "' + pName + ' — ' + bName + '".' };
                        }
                        for (var si = 0; si < slotRows.length; si++) {
                            var sRow = slotRows[si];
                            var dayStartEl = sRow.querySelector('.radm-batch-day-start-time .radm-time12-hidden');
                            var dayEndEl = sRow.querySelector('.radm-batch-day-end-time .radm-time12-hidden');
                            var dayStart = dayStartEl ? dayStartEl.value : '';
                            var dayEnd = dayEndEl ? dayEndEl.value : '';
                            if (window.radmTime12hToMinutes(dayStart) < 0 || window.radmTime12hToMinutes(dayEnd) < 0) {
                                return { error: 'Please choose valid start and end times for ' + dayName + ' in "' + pName + ' — ' + bName + '".' };
                            }
                            if (window.radmTime12hToMinutes(dayStart) >= window.radmTime12hToMinutes(dayEnd)) {
                                return { error: 'End time must be later than start time for ' + dayName + ' in "' + pName + ' — ' + bName + '".' };
                            }
                            dayTimings.push({
                                day: dayName,
                                start_time: dayStart,
                                end_time: dayEnd
                            });
                        }
                    }
                    if (dayTimings.length) {
                        sTime = dayTimings[0].start_time;
                        eTime = dayTimings[0].end_time;
                    }
                } else {
                    var commonSlotRows = bEl.querySelectorAll('.radm-common-slot-row');
                    if (!commonSlotRows.length) {
                        return { error: 'Please configure at least one time slot for "' + pName + ' — ' + bName + '".' };
                    }
                    for (var csi = 0; csi < commonSlotRows.length; csi++) {
                        var csRow = commonSlotRows[csi];
                        var csStartEl = csRow.querySelector('.radm-batch-start-time .radm-time12-hidden');
                        var csEndEl = csRow.querySelector('.radm-batch-end-time .radm-time12-hidden');
                        var csStart = csStartEl ? csStartEl.value : '';
                        var csEnd = csEndEl ? csEndEl.value : '';
                        if (window.radmTime12hToMinutes(csStart) < 0 || window.radmTime12hToMinutes(csEnd) < 0) {
                            return { error: 'Please choose valid start and end times for "' + pName + ' — ' + bName + '".' };
                        }
                        if (window.radmTime12hToMinutes(csStart) >= window.radmTime12hToMinutes(csEnd)) {
                            return { error: 'End time must be later than start time for "' + pName + ' — ' + bName + '".' };
                        }
                        timeSlots.push({ start_time: csStart, end_time: csEnd });
                    }
                    sTime = timeSlots[0].start_time;
                    eTime = timeSlots[0].end_time;
                }

                var batchPayload = {
                    batch_name: bName,
                    day_mode: bdObj.day_mode,
                    days: bdObj.days,
                    start_time: sTime,
                    end_time: eTime,
                    time_slots: timeSlots,
                    day_timings_enabled: separateDayTimes,
                    day_timings: dayTimings
                };
                if (!customOrder && bEl.dataset.appendEnd === '1') {
                    appendEndBatches.push(batchPayload);
                } else {
                    normalBatches.push(batchPayload);
                }
            }

            var finalBatches = normalBatches.concat(appendEndBatches);
            if (!finalBatches.length) {
                return { error: 'Please add at least one batch under "' + pName + '".' };
            }
            progRows.push({
                program_name: pName,
                batches: finalBatches
            });
        }
        return { yoga_programs: progRows };
    }

    function radmCollectAndValidateCenterSchedules() {
        var opRows = [];
        var opList = document.getElementById('center-op-hours-list');
        if (opList) {
            var opEls = opList.querySelectorAll('.radm-schedule-row');
            for (var i = 0; i < opEls.length; i++) {
                var rEl = opEls[i];
                var dObj = radmReadDaysFromRow(rEl);
                var openHidden = rEl.querySelector('.radm-op-open-time .radm-time12-hidden');
                var closeHidden = rEl.querySelector('.radm-op-close-time .radm-time12-hidden');
                var openTime = openHidden ? openHidden.value : '';
                var closeTime = closeHidden ? closeHidden.value : '';
                if (!dObj.days.length) {
                    return { error: 'Please select at least one day for Center Operating Hours row #' + (i + 1) + '.' };
                }
                if (window.radmTime12hToMinutes(openTime) < 0 || window.radmTime12hToMinutes(closeTime) < 0) {
                    return { error: 'Please choose valid opening and closing times for Center Operating Hours row #' + (i + 1) + '.' };
                }
                if (window.radmTime12hToMinutes(openTime) >= window.radmTime12hToMinutes(closeTime)) {
                    return { error: 'Closing time must be later than opening time in Center Operating Hours row #' + (i + 1) + '.' };
                }
                opRows.push({
                    day_mode: dObj.day_mode,
                    days: dObj.days,
                    open_time: openTime,
                    close_time: closeTime
                });
            }
        }

        var progCollected = radmCollectProgramsFromList(document.getElementById('center-yoga-programs-list'));
        if (progCollected.error) {
            return { error: progCollected.error };
        }
        return { operating_hours: opRows, yoga_programs: progCollected.yoga_programs };
    }

    // Batch & Timing Management Dedicated Tab Initialization + Save
    (function initBatchManagerTab() {
        var batchSel = document.getElementById('batch-mgr-center-select');
        var batchList = document.getElementById('batch-mgr-programs-list');
        if (batchSel && batchList) {
            var centersData = {};
            try { centersData = JSON.parse(batchList.getAttribute('data-centers-json') || '{}'); } catch (e) {}
            function loadSelectedCenterBatches() {
                var cid = String(batchSel.value || '0');
                var c = centersData[cid] || {};
                radmRenderYogaPrograms(Array.isArray(c.yoga_programs) ? c.yoga_programs : [], 'batch-mgr-programs-list');
            }
            batchSel.addEventListener('change', loadSelectedCenterBatches);
            loadSelectedCenterBatches();

            window.radmSaveBatchManager = function() {
                var cid = parseInt(batchSel.value || '0', 10);
                if (!cid) { alert('Please select a center first.'); return; }
                var collected = radmCollectProgramsFromList(batchList);
                if (collected.error) {
                    alert(collected.error);
                    return;
                }
                var saveBtn = document.getElementById('batch-mgr-save-btn');
                if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Saving…'; }
                var fd = new FormData();
                fd.append('action', 'radm_save_center_batches');
                fd.append('nonce', getNonce());
                fd.append('post_id', String(cid));
                fd.append('yoga_programs_json', JSON.stringify(collected.yoga_programs));

                fetch(getAjaxUrl(), { method: 'POST', body: fd })
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Save Batches & Timings'; }
                        if (res.success) {
                            if (centersData[String(cid)]) {
                                centersData[String(cid)].yoga_programs = (res.data && res.data.yoga_programs) ? res.data.yoga_programs : collected.yoga_programs;
                            }
                            radmRenderYogaPrograms(centersData[String(cid)] ? centersData[String(cid)].yoga_programs : collected.yoga_programs, 'batch-mgr-programs-list');
                            if (typeof radmToast === 'function') {
                                radmToast((res.data && res.data.message) || 'Batches & timings saved successfully!', 'success');
                            } else {
                                alert((res.data && res.data.message) || 'Batches & timings saved successfully!');
                            }
                        } else {
                            alert((res.data && res.data.message) || 'Failed to save batches.');
                        }
                    })
                    .catch(function() {
                        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Save Batches & Timings'; }
                        alert('Network error while saving batches.');
                    });
            };
        }

        // Auto-open Add Center modal if ?page=radm-centers&action=add
        var manageCard = document.querySelector('.radm-card[data-auto-open-add="1"]');
        if (manageCard && typeof window.radmOpenCenterModal === 'function') {
            setTimeout(function() { window.radmOpenCenterModal(); }, 60);
        }
    })();

    // Center Modal
    window.radmOpenCenterModal = function() {
        document.getElementById('radm-center-form').reset();
        document.getElementById('center-id').value = '0';
        document.getElementById('center-attachment-id').value = '0';
        document.getElementById('center-old-attachment-id').value = '0';
        document.getElementById('center-image-url').value = '';
        document.getElementById('radm-center-modal-title').textContent = 'Add New Center';
        var prev = document.getElementById('center-img-preview');
        if (prev) prev.style.display = 'none';

        radmRenderOperatingHours([]);
        radmRenderYogaPrograms([]);

        // Reset activities multi-select
        document.querySelectorAll('.center-act-cb').forEach(function(cb) { cb.checked = false; });
        radmRenderCenterActPills([]);
        var actLbl = document.getElementById('center-activities-ms-label');
        if (actLbl) actLbl.textContent = 'Choose Activities offered at this Center…';

        document.getElementById('radm-center-modal').classList.add('radm-modal-open');
    };

    window.radmEditCenter = function(dataOrEl) {
        var data = dataOrEl;
        if (dataOrEl && dataOrEl.nodeType) {
            try {
                data = JSON.parse(dataOrEl.getAttribute('data-center') || dataOrEl.getAttribute('data-json') || '{}');
            } catch(e) {
                console.error('Error parsing center data:', e);
                data = {};
            }
        }
        if (!data) data = {};
        document.getElementById('center-id').value = data.id || '0';
        document.getElementById('center-name').value = data.title || '';
        document.getElementById('center-area').value = data.area || '';
        document.getElementById('center-zone').value = data.zone || 'South Bengaluru';
        document.getElementById('center-phone').value = data.phone || '';
        document.getElementById('center-email').value = data.email || '';
        document.getElementById('center-address').value = data.address || '';
        document.getElementById('center-map-url').value = data.map_url || '';
        document.getElementById('center-ig').value = data.instagram_url || '';
        document.getElementById('center-fb').value = data.facebook_url || '';
        document.getElementById('center-image-url').value = data.image_url || '';
        document.getElementById('center-attachment-id').value = data.attachment_id || '0';
        document.getElementById('center-old-attachment-id').value = data.attachment_id || '0';
        document.getElementById('center-status').value = data.status || 'publish';

        radmRenderOperatingHours(Array.isArray(data.operating_hours) ? data.operating_hours : []);
        radmRenderYogaPrograms(Array.isArray(data.yoga_programs) ? data.yoga_programs : []);

        // Populate activities
        var acts = Array.isArray(data.activities) ? data.activities : [];
        document.querySelectorAll('.center-act-cb').forEach(function(cb) {
            cb.checked = acts.indexOf(cb.value) !== -1;
        });
        radmRenderCenterActPills(acts);
        var actLbl = document.getElementById('center-activities-ms-label');
        if (actLbl) {
            actLbl.textContent = acts.length > 0 ? (acts.length + ' Activities selected') : 'Choose Activities offered at this Center…';
        }

        var prev = document.getElementById('center-img-preview');
        if (prev) {
            if (data.image_url) {
                prev.style.display = 'flex';
                var img = prev.querySelector('img');
                if (img) img.src = data.image_url;
                var urlEl = prev.querySelector('.radm-image-preview-url');
                if (urlEl) urlEl.textContent = data.image_url;
            } else {
                prev.style.display = 'none';
            }
        }
        document.getElementById('radm-center-modal-title').textContent = 'Edit Center: ' + (data.title || '');
        document.getElementById('radm-center-modal').classList.add('radm-modal-open');
    };

    // Center Activities Multi-Select Helpers
    window.radmToggleCenterActsDropdown = function() {
        var dd = document.getElementById('center-activities-ms-dropdown');
        if (dd) {
            dd.style.display = (dd.style.display === 'none' || !dd.style.display) ? 'block' : 'none';
        }
    };

    window.radmFilterCenterActsList = function(q) {
        var query = (q || '').trim().toLowerCase();
        var items = document.querySelectorAll('.center-act-opt');
        items.forEach(function(item) {
            var title = item.getAttribute('data-title') || '';
            item.style.display = (!query || title.indexOf(query) !== -1) ? 'flex' : 'none';
        });
    };

    window.radmRenderCenterActPills = function(acts) {
        var wrap = document.getElementById('center-activities-pills');
        if (!wrap) return;
        wrap.innerHTML = '';
        if (!acts || !acts.length) return;

        acts.forEach(function(actName) {
            var pill = document.createElement('span');
            pill.className = 'radm-filter-tag';
            pill.style.cssText = 'display:inline-flex; align-items:center; gap:5px; background:#dcfce7; color:#15803d; padding:3px 9px; border-radius:14px; font-size:12px; font-weight:600;';
            pill.innerHTML = '<span>' + actName + '</span><button type="button" style="background:none; border:none; color:#15803d; font-size:13px; cursor:pointer; padding:0; line-height:1;" title="Remove">×</button>';
            pill.querySelector('button').onclick = function() {
                var cb = document.querySelector('.center-act-cb[value="' + CSS.escape(actName) + '"]');
                if (cb) { cb.checked = false; }
                radmOnCenterActCbChange();
            };
            wrap.appendChild(pill);
        });
    };

    window.radmToggleAllCenterActs = function() {
        var cbs = document.querySelectorAll('.center-act-cb');
        var anyUnchecked = Array.prototype.some.call(cbs, function(cb) { return !cb.checked; });
        cbs.forEach(function(cb) { cb.checked = anyUnchecked; });
        radmOnCenterActCbChange();
    };

    window.radmOnCenterActCbChange = function() {
        var cbs = document.querySelectorAll('.center-act-cb');
        var selected = [];
        cbs.forEach(function(cb) {
            if (cb.checked) {
                selected.push(cb.value);
            }
        });
        radmRenderCenterActPills(selected);
        var labelEl = document.getElementById('center-activities-ms-label');
        if (labelEl) {
            labelEl.textContent = selected.length > 0 ? (selected.length + ' Activities selected') : 'Choose Activities offered at this Center…';
        }
    };

    window.radmSubmitCenter = function(e) {
        e.preventDefault();
        var collected = radmCollectAndValidateCenterSchedules();
        if (collected.error) {
            alert(collected.error);
            return;
        }
        document.getElementById('center-operating-hours-json').value = JSON.stringify(collected.operating_hours);
        document.getElementById('center-yoga-programs-json').value = JSON.stringify(collected.yoga_programs);

        var btn = document.getElementById('center-save-btn');
        btn.disabled = true;
        btn.textContent = 'Saving…';

        var oldAtt = parseInt(document.getElementById('center-old-attachment-id').value, 10) || 0;
        var newAtt = parseInt(document.getElementById('center-attachment-id').value, 10) || 0;

        var fd = new FormData(document.getElementById('radm-center-form'));
        fd.append('action', 'radm_save_content_center');
        fd.append('nonce', getNonce());

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = 'Save Center';
                if (res.success) {
                    var savedId = res.data.id || 0;
                    radmCloseModals();

                    // Check if previous image was changed and is now an orphan
                    if (oldAtt > 0 && oldAtt !== newAtt && typeof window.radmCheckAndPromptOrphan === 'function') {
                        window.radmCheckAndPromptOrphan(oldAtt, savedId, function() {
                            alert(res.data.message || 'Center saved successfully!');
                            window.location.reload();
                        });
                    } else {
                        alert(res.data.message || 'Center saved successfully!');
                        window.location.reload();
                    }
                } else {
                    alert(res.data.message || 'Error saving center.');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = 'Save Center';
                alert('Network error while saving center.');
            });
    };

    // Activity Multi-Select Centers Helpers
    window.radmToggleActCentersDropdown = function() {
        var dd = document.getElementById('act-centers-ms-dropdown');
        if (dd) {
            dd.style.display = (dd.style.display === 'none' || !dd.style.display) ? 'block' : 'none';
        }
    };

    window.radmFilterActCentersList = function(q) {
        var query = (q || '').trim().toLowerCase();
        var items = document.querySelectorAll('.act-center-opt');
        items.forEach(function(item) {
            var title = item.getAttribute('data-title') || '';
            item.style.display = (!query || title.indexOf(query) !== -1) ? 'flex' : 'none';
        });
    };

    window.radmRenderActCenterPills = function(centers) {
        var wrap = document.getElementById('act-centers-pills');
        if (!wrap) return;
        wrap.innerHTML = '';
        if (!centers || !centers.length) return;

        centers.forEach(function(c) {
            var pill = document.createElement('span');
            pill.className = 'radm-filter-tag';
            pill.style.cssText = 'display:inline-flex; align-items:center; gap:5px; background:#e0f2fe; color:#0369a1; padding:3px 9px; border-radius:14px; font-size:12px; font-weight:600;';
            pill.innerHTML = '<span>' + (c.replace(/ Center$/i, '')) + '</span><button type="button" style="background:none; border:none; color:#0369a1; font-size:13px; cursor:pointer; padding:0; line-height:1;" title="Remove">×</button>';
            pill.querySelector('button').onclick = function() {
                var cb = document.querySelector('.act-center-cb[value="' + CSS.escape(c) + '"]');
                if (cb) { cb.checked = false; }
                var allCb = document.getElementById('act-center-all-cb');
                if (allCb) { allCb.checked = false; }
                radmOnActCenterCbChange();
            };
            wrap.appendChild(pill);
        });
    };

    window.radmOnActAllCentersCbChange = function(allCb) {
        var cbs = document.querySelectorAll('.act-center-cb');
        var isAll = allCb.checked;
        cbs.forEach(function(cb) {
            cb.checked = isAll;
        });
        radmOnActCenterCbChange();
    };

    window.radmOnActCenterCbChange = function() {
        var cbs = document.querySelectorAll('.act-center-cb');
        var allCb = document.getElementById('act-center-all-cb');
        var selected = [];
        var total = cbs.length;
        var checkedCount = 0;

        cbs.forEach(function(cb) {
            if (cb.checked) {
                selected.push(cb.value);
                checkedCount++;
            }
        });

        var hiddenInput = document.getElementById('act-centers');
        var labelEl     = document.getElementById('act-centers-ms-label');

        if (checkedCount === total && total > 0) {
            if (allCb) allCb.checked = true;
            if (hiddenInput) hiddenInput.value = 'Available across all Bangalore Centers';
            if (labelEl) labelEl.textContent = 'Available across all Bangalore Centers (' + total + ' Centers)';
            radmRenderActCenterPills(['All Bangalore Centers']);
        } else if (checkedCount === 0) {
            if (allCb) allCb.checked = false;
            if (hiddenInput) hiddenInput.value = '';
            if (labelEl) labelEl.textContent = 'None selected (Click to choose centers)';
            radmRenderActCenterPills([]);
        } else {
            if (allCb) allCb.checked = false;
            if (hiddenInput) hiddenInput.value = selected.join(', ');
            if (labelEl) labelEl.textContent = checkedCount + ' Centers selected';
            radmRenderActCenterPills(selected);
        }
    };

    window.radmToggleAllActCenters = function() {
        var allCb = document.getElementById('act-center-all-cb');
        if (allCb) {
            allCb.checked = !allCb.checked;
            radmOnActAllCentersCbChange(allCb);
        }
    };

    // Close act centers dropdown when clicked outside
    document.addEventListener('click', function(e) {
        var msWrap = document.getElementById('act-centers-ms-wrap');
        var msDropdown = document.getElementById('act-centers-ms-dropdown');
        if (msWrap && msDropdown && !msWrap.contains(e.target)) {
            msDropdown.style.display = 'none';
        }
    });

    window.radmOpenActivityModal = function() {
        document.getElementById('radm-activity-form').reset();
        document.getElementById('act-id').value = '0';
        document.getElementById('act-attachment-id').value = '0';
        document.getElementById('act-old-attachment-id').value = '0';
        document.getElementById('act-image-url').value = '';
        
        // Reset centers to All Bangalore Centers
        var allCb = document.getElementById('act-center-all-cb');
        if (allCb) allCb.checked = true;
        var cbs = document.querySelectorAll('.act-center-cb');
        cbs.forEach(function(cb) { cb.checked = true; });
        radmOnActCenterCbChange();

        if (document.getElementById('act-reg-open')) document.getElementById('act-reg-open').value = '1';
        document.getElementById('radm-activity-modal-title').textContent = 'Add New Activity';
        var prev = document.getElementById('act-img-preview');
        if (prev) prev.style.display = 'none';
        document.getElementById('radm-activity-modal').classList.add('radm-modal-open');
    };

    window.radmEditActivity = function(dataOrEl) {
        var data = dataOrEl;
        if (dataOrEl && dataOrEl.nodeType) {
            try {
                data = JSON.parse(dataOrEl.getAttribute('data-activity') || dataOrEl.getAttribute('data-json') || '{}');
            } catch(e) {
                console.error('Error parsing activity data:', e);
                data = {};
            }
        }
        if (!data) data = {};
        document.getElementById('act-id').value = data.id || '0';
        document.getElementById('act-name').value = data.title || '';
        if (data.category_id) document.getElementById('act-cat').value = data.category_id;
        document.getElementById('act-badge').value = data.badge || '';
        document.getElementById('act-content').value = data.content || '';
        document.getElementById('act-batches').value = data.batches_text || '';
        document.getElementById('act-duration').value = data.duration_text || '';
        document.getElementById('act-frequency').value = data.frequency_text || '';
        document.getElementById('act-eligibility').value = data.eligibility_text || '';
        document.getElementById('act-age-group').value = data.age_group || '';
        
        // Multi-select centers sync
        var cVal = (data.centers_text || '').trim();
        var allCb = document.getElementById('act-center-all-cb');
        var cbs = document.querySelectorAll('.act-center-cb');

        if (!cVal || cVal.toLowerCase().indexOf('all bangalore') !== -1 || cVal.toLowerCase().indexOf('all centers') !== -1) {
            if (allCb) allCb.checked = true;
            cbs.forEach(function(cb) { cb.checked = true; });
            radmOnActCenterCbChange();
        } else {
            if (allCb) allCb.checked = false;
            var parts = cVal.split(',').map(function(s) { return s.trim().toLowerCase(); });
            cbs.forEach(function(cb) {
                var v = cb.value.toLowerCase();
                var n = (cb.getAttribute('data-name') || '').toLowerCase();
                var isMatch = parts.some(function(p) {
                    return p === v || p === n || v.indexOf(p) !== -1 || p.indexOf(n) !== -1;
                });
                cb.checked = isMatch;
            });
            radmOnActCenterCbChange();
        }

        if (document.getElementById('act-reg-open')) document.getElementById('act-reg-open').value = (data.registration_open === 0 || data.registration_open === '0') ? '0' : '1';
        document.getElementById('act-image-url').value = data.image_url || '';
        document.getElementById('act-attachment-id').value = data.attachment_id || '0';
        document.getElementById('act-old-attachment-id').value = data.attachment_id || '0';
        document.getElementById('act-status').value = data.status || 'publish';

        var prev = document.getElementById('act-img-preview');
        if (prev) {
            if (data.image_url) {
                prev.style.display = 'flex';
                var img = prev.querySelector('img');
                if (img) img.src = data.image_url;
                var urlEl = prev.querySelector('.radm-image-preview-url');
                if (urlEl) urlEl.textContent = data.image_url;
            } else {
                prev.style.display = 'none';
            }
        }
        document.getElementById('radm-activity-modal-title').textContent = 'Edit Activity: ' + (data.title || '');
        document.getElementById('radm-activity-modal').classList.add('radm-modal-open');
    };

    window.radmSubmitActivity = function(e) {
        e.preventDefault();
        var btn = document.getElementById('act-save-btn');
        btn.disabled = true;
        btn.textContent = 'Saving…';

        var oldAtt = parseInt(document.getElementById('act-old-attachment-id').value, 10) || 0;
        var newAtt = parseInt(document.getElementById('act-attachment-id').value, 10) || 0;

        var fd = new FormData(document.getElementById('radm-activity-form'));
        fd.append('action', 'radm_save_activity');
        fd.append('nonce', getNonce());

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = 'Save Activity';
                if (res.success) {
                    var savedId = res.data.id || 0;
                    radmCloseModals();

                    // Check if previous image was changed and is now an orphan
                    if (oldAtt > 0 && oldAtt !== newAtt && typeof window.radmCheckAndPromptOrphan === 'function') {
                        window.radmCheckAndPromptOrphan(oldAtt, savedId, function() {
                            alert(res.data.message || 'Activity saved successfully!');
                            window.location.reload();
                        });
                    } else {
                        alert(res.data.message || 'Activity saved successfully!');
                        window.location.reload();
                    }
                } else {
                    alert(res.data.message || 'Error saving activity.');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = 'Save Activity';
                alert('Network error while saving activity.');
            });
    };

    // News Modal
    window.radmOpenNewsModal = function() {
        document.getElementById('radm-news-form').reset();
        document.getElementById('news-id').value = '0';
        document.getElementById('news-attachment-id').value = '0';
        document.getElementById('news-old-attachment-id').value = '0';
        document.getElementById('news-image-url').value = '';
        document.getElementById('radm-news-modal-title').textContent = 'Add News Article';
        var prev = document.getElementById('news-img-preview');
        if (prev) prev.style.display = 'none';
        document.getElementById('radm-news-modal').classList.add('radm-modal-open');
    };

    window.radmEditNews = function(dataOrEl) {
        var data = dataOrEl;
        if (dataOrEl && dataOrEl.nodeType) {
            try {
                data = JSON.parse(dataOrEl.getAttribute('data-news') || dataOrEl.getAttribute('data-json') || '{}');
            } catch(e) {
                console.error('Error parsing news data:', e);
                data = {};
            }
        }
        if (!data) data = {};
        document.getElementById('news-id').value = data.id || '0';
        document.getElementById('news-title').value = data.title || '';
        document.getElementById('news-excerpt').value = data.excerpt || '';
        document.getElementById('news-content').value = data.content || '';
        document.getElementById('news-image-url').value = data.image_url || '';
        document.getElementById('news-attachment-id').value = data.attachment_id || '0';
        document.getElementById('news-old-attachment-id').value = data.attachment_id || '0';
        document.getElementById('news-status').value = data.status || 'publish';

        var prev = document.getElementById('news-img-preview');
        if (prev) {
            if (data.image_url) {
                prev.style.display = 'flex';
                var img = prev.querySelector('img');
                if (img) img.src = data.image_url;
                var urlEl = prev.querySelector('.radm-image-preview-url');
                if (urlEl) urlEl.textContent = data.image_url;
            } else {
                prev.style.display = 'none';
            }
        }
        document.getElementById('radm-news-modal-title').textContent = 'Edit Article: ' + (data.title || '');
        document.getElementById('radm-news-modal').classList.add('radm-modal-open');
    };

    window.radmSubmitNews = function(e) {
        e.preventDefault();
        var btn = document.getElementById('news-save-btn');
        btn.disabled = true;
        btn.textContent = 'Saving…';

        var oldAtt = parseInt(document.getElementById('news-old-attachment-id').value, 10) || 0;
        var newAtt = parseInt(document.getElementById('news-attachment-id').value, 10) || 0;

        var fd = new FormData(document.getElementById('radm-news-form'));
        fd.append('action', 'radm_save_post');
        fd.append('nonce', getNonce());

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = 'Save Article';
                if (res.success) {
                    var savedId = res.data.id || 0;
                    radmCloseModals();

                    // Check if previous image was changed and is now an orphan
                    if (oldAtt > 0 && oldAtt !== newAtt && typeof window.radmCheckAndPromptOrphan === 'function') {
                        window.radmCheckAndPromptOrphan(oldAtt, savedId, function() {
                            alert(res.data.message || 'Article saved successfully!');
                            window.location.reload();
                        });
                    } else {
                        alert(res.data.message || 'Article saved successfully!');
                        window.location.reload();
                    }
                } else {
                    alert(res.data.message || 'Error saving article.');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = 'Save Article';
                alert('Network error while saving article.');
            });
    };

    // Toggle Activity Registration Quick Action
    window.radmToggleActivityReg = function(actId, btn) {
        var dot = btn.querySelector('.radm-status-dot');
        var lbl = btn.querySelector('.reg-label');
        btn.disabled = true;

        var fd = new FormData();
        fd.append('action', 'radm_toggle_activity_registration');
        fd.append('nonce', getNonce());
        fd.append('post_id', actId);

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                if (res.success) {
                    var isOpen = res.data.open === 1;
                    if (isOpen) {
                        btn.className = 'radm-btn radm-btn-success radm-btn-sm';
                        if (dot) dot.style.background = '#10b981';
                        if (lbl) lbl.textContent = 'Open';
                    } else {
                        btn.className = 'radm-btn radm-btn-outline radm-btn-sm';
                        if (dot) dot.style.background = '#94a3b8';
                        if (lbl) lbl.textContent = 'Closed';
                    }
                    radmToast(res.data.message || 'Status updated!', 'success');
                } else {
                    alert(res.data.message || 'Error updating registration.');
                }
            })
            .catch(function() {
                btn.disabled = false;
                alert('Network error while toggling registration.');
            });
    };

    // Event Modal Controllers
    window.radmOnVenueSelectChange = function(sel) {
        var customInput = document.getElementById('event-venue');
        if (sel.value === '__custom__') {
            customInput.style.display = 'block';
            customInput.value = '';
            customInput.focus();
        } else {
            customInput.style.display = 'none';
            customInput.value = sel.value;
        }
    };

    window.radmSyncContentEventRegType = function() {
        var extRadio = document.getElementById('event-reg-type-external');
        var isExt = !!(extRadio && extRadio.checked);
        var wrap = document.getElementById('event-reg-link-wrap');
        var input = document.getElementById('event-reg-link');
        if (wrap) wrap.style.display = isExt ? 'block' : 'none';
        if (input) input.required = isExt;
        var grid = document.getElementById('event-reg-type-grid');
        if (grid) {
            grid.querySelectorAll('.radm-reg-type-card').forEach(function(card) {
                var r = card.querySelector('input[type="radio"]');
                card.classList.toggle('is-selected', !!(r && r.checked));
            });
        }
    };

    window.radmOpenEventModal = function() {
        document.getElementById('radm-event-form').reset();
        document.getElementById('event-id').value = '0';
        document.getElementById('event-attachment-id').value = '0';
        document.getElementById('event-old-attachment-id').value = '0';
        document.getElementById('event-image-url').value = '';
        var intRadio = document.getElementById('event-reg-type-internal');
        if (intRadio) intRadio.checked = true;
        var regLinkEl = document.getElementById('event-reg-link');
        if (regLinkEl) regLinkEl.value = '';
        window.radmSyncContentEventRegType();
        var venueSel = document.getElementById('event-venue-select');
        if (venueSel) venueSel.selectedIndex = 0;
        var venueInput = document.getElementById('event-venue');
        if (venueInput) { venueInput.value = ''; venueInput.style.display = 'none'; }
        var catEl = document.getElementById('event-category');
        if (catEl) catEl.value = 'Special Event';
        var modeEl = document.getElementById('event-mode');
        if (modeEl) modeEl.value = 'In-Person';
        var feeEl = document.getElementById('event-fee');
        if (feeEl) feeEl.value = 'Free';
        if (typeof window.radmSetTimePicker12h === 'function') {
            window.radmSetTimePicker12h('event-start', '6:00 AM');
            window.radmSetTimePicker12h('event-end', '8:00 AM');
        }
        document.getElementById('radm-event-modal-title').textContent = 'Add New Event';
        var prev = document.getElementById('event-img-preview');
        if (prev) prev.style.display = 'none';
        document.getElementById('radm-event-modal').classList.add('radm-modal-open');
    };

    function radmFormatTime24(t) {
        if (!t) return '';
        var m = String(t).trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)?$/i);
        if (!m) return t;
        var h = parseInt(m[1], 10);
        var min = m[2];
        var ampm = (m[3] || '').toUpperCase();
        if (ampm === 'PM' && h < 12) h += 12;
        if (ampm === 'AM' && h === 12) h = 0;
        return (h < 10 ? '0' : '') + h + ':' + min;
    }

    window.radmEditEvent = function(dataOrEl) {
        var data = dataOrEl;
        if (dataOrEl && dataOrEl.nodeType) {
            try {
                data = JSON.parse(dataOrEl.getAttribute('data-event') || dataOrEl.getAttribute('data-json') || '{}');
            } catch(e) {
                console.error('Error parsing event data:', e);
                data = {};
            }
        }
        if (!data) data = {};

        var idEl = document.getElementById('event-id');
        if (idEl) idEl.value = data.id || '0';
        var titleEl = document.getElementById('event-title');
        if (titleEl) titleEl.value = data.title || '';
        var dateEl = document.getElementById('event-date');
        if (dateEl) dateEl.value = data.event_date || '';
        var startEl = document.getElementById('event-start');
        var endEl = document.getElementById('event-end');
        if (typeof window.radmSetTimePicker12h === 'function') {
            window.radmSetTimePicker12h('event-start', data.start_time, '6:00 AM');
            window.radmSetTimePicker12h('event-end', data.end_time, '8:00 AM');
        } else {
            if (startEl) startEl.value = data.start_time || '6:00 AM';
            if (endEl) endEl.value = data.end_time || '8:00 AM';
        }

        var venueSel = document.getElementById('event-venue-select');
        var venueInput = document.getElementById('event-venue');
        var vVal = data.venue || '';
        if (venueSel) {
            var found = false;
            for (var i = 0; i < venueSel.options.length; i++) {
                if (venueSel.options[i].value === vVal) {
                    venueSel.selectedIndex = i;
                    found = true;
                    break;
                }
            }
            if (found) {
                if (venueInput) { venueInput.value = vVal; venueInput.style.display = 'none'; }
            } else if (vVal) {
                venueSel.value = '__custom__';
                if (venueInput) { venueInput.value = vVal; venueInput.style.display = 'block'; }
            } else {
                venueSel.selectedIndex = 0;
                if (venueInput) { venueInput.value = ''; venueInput.style.display = 'none'; }
            }
        } else if (venueInput) {
            venueInput.value = vVal;
        }

        var regOpenEl = document.getElementById('event-reg-open');
        if (regOpenEl) regOpenEl.value = (data.registration_open === 0 || data.registration_open === '0') ? '0' : '1';
        var regType = data.registration_type || (data.registration_link ? 'external' : 'internal');
        var isExt = (regType === 'external');
        var intRadio = document.getElementById('event-reg-type-internal');
        var extRadio = document.getElementById('event-reg-type-external');
        if (intRadio) intRadio.checked = !isExt;
        if (extRadio) extRadio.checked = isExt;
        var regLinkEl = document.getElementById('event-reg-link');
        if (regLinkEl) regLinkEl.value = data.registration_link || '';
        window.radmSyncContentEventRegType();
        var descEl = document.getElementById('event-desc');
        if (descEl) descEl.value = data.content || '';
        var catEl = document.getElementById('event-category');
        if (catEl && data.category) catEl.value = data.category;
        var modeEl = document.getElementById('event-mode');
        if (modeEl && data.mode) modeEl.value = data.mode;
        var feeEl = document.getElementById('event-fee');
        if (feeEl) feeEl.value = data.fee || 'Free';
        var imgUrlEl = document.getElementById('event-image-url');
        if (imgUrlEl) imgUrlEl.value = data.image_url || '';
        var attEl = document.getElementById('event-attachment-id');
        if (attEl) attEl.value = data.attachment_id || '0';
        var oldAttEl = document.getElementById('event-old-attachment-id');
        if (oldAttEl) oldAttEl.value = data.attachment_id || '0';
        var statEl = document.getElementById('event-status');
        if (statEl) statEl.value = data.status || 'publish';

        var prev = document.getElementById('event-img-preview');
        if (prev) {
            if (data.image_url) {
                prev.style.display = 'flex';
                var img = prev.querySelector('img');
                if (img) img.src = data.image_url;
                var urlEl = prev.querySelector('.radm-image-preview-url');
                if (urlEl) urlEl.textContent = data.image_url;
            } else {
                prev.style.display = 'none';
            }
        }
        var modalTitleEl = document.getElementById('radm-event-modal-title');
        if (modalTitleEl) modalTitleEl.textContent = 'Edit Event: ' + (data.title || '');
        var modalEl = document.getElementById('radm-event-modal');
        if (modalEl) modalEl.classList.add('radm-modal-open');
    };

    window.radmSubmitEvent = function(e) {
        e.preventDefault();
        var extRadio = document.getElementById('event-reg-type-external');
        var isExt = !!(extRadio && extRadio.checked);
        var regLinkEl = document.getElementById('event-reg-link');
        var regLinkVal = regLinkEl ? regLinkEl.value.trim() : '';
        if (isExt && (!regLinkVal || !/^https?:\/\/.+/i.test(regLinkVal))) {
            alert('Please enter a valid external registration URL starting with http:// or https://.');
            if (regLinkEl) regLinkEl.focus();
            return;
        }

        var btn = document.getElementById('event-save-btn');
        btn.disabled = true;
        btn.textContent = 'Saving…';

        var oldAtt = parseInt(document.getElementById('event-old-attachment-id').value, 10) || 0;
        var newAtt = parseInt(document.getElementById('event-attachment-id').value, 10) || 0;

        var fd = new FormData(document.getElementById('radm-event-form'));
        fd.set('registration_type', isExt ? 'external' : 'internal');
        fd.set('registration_link', isExt ? regLinkVal : '');
        fd.set('use_google_form', isExt ? '1' : '0');
        fd.append('action', 'radm_save_content_event');
        fd.append('nonce', getNonce());

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = 'Save Event';
                if (res.success) {
                    var savedId = res.data.id || 0;
                    radmCloseModals();

                    if (oldAtt > 0 && oldAtt !== newAtt && typeof window.radmCheckAndPromptOrphan === 'function') {
                        window.radmCheckAndPromptOrphan(oldAtt, savedId, function() {
                            alert(res.data.message || 'Event saved successfully!');
                            window.location.reload();
                        });
                    } else {
                        alert(res.data.message || 'Event saved successfully!');
                        window.location.reload();
                    }
                } else {
                    alert(res.data.message || 'Error saving event.');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = 'Save Event';
                alert('Network error while saving event.');
            });
    };

    // FAQ Modal Controllers
    window.radmOpenFaqModal = function() {
        document.getElementById('radm-faq-form').reset();
        document.getElementById('faq-id').value = '0';
        document.getElementById('radm-faq-modal-title').textContent = 'Add FAQ Question';
        document.getElementById('radm-faq-modal').classList.add('radm-modal-open');
    };

    window.radmEditFaq = function(dataOrEl) {
        var data = dataOrEl;
        if (dataOrEl && dataOrEl.nodeType) {
            try {
                data = JSON.parse(dataOrEl.getAttribute('data-faq') || dataOrEl.getAttribute('data-json') || '{}');
            } catch(e) {
                console.error('Error parsing FAQ data:', e);
                data = {};
            }
        }
        if (!data) data = {};
        document.getElementById('faq-id').value = data.id || '0';
        document.getElementById('faq-question').value = data.title || '';
        document.getElementById('faq-answer').value = data.content || '';
        document.getElementById('faq-order').value = data.menu_order || '0';
        document.getElementById('faq-status').value = data.status || 'publish';
        document.getElementById('radm-faq-modal-title').textContent = 'Edit FAQ Question';
        document.getElementById('radm-faq-modal').classList.add('radm-modal-open');
    };

    window.radmSubmitFaq = function(e) {
        e.preventDefault();
        var btn = document.getElementById('faq-save-btn');
        btn.disabled = true;
        btn.textContent = 'Saving…';

        var fd = new FormData(document.getElementById('radm-faq-form'));
        fd.append('action', 'radm_save_faq');
        fd.append('nonce', getNonce());

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                btn.disabled = false;
                btn.textContent = 'Save FAQ';
                if (res.success) {
                    radmCloseModals();
                    alert(res.data.message || 'FAQ saved successfully!');
                    window.scrollTo(0, 0);
                    window.location.reload();
                } else {
                    alert(res.data.message || 'Error saving FAQ.');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = 'Save FAQ';
                alert('Network error while saving FAQ.');
            });
    };

    // Inquiry View Modal
    window.radmViewInquiry = function(data) {
        document.getElementById('inq-modal-name').textContent = data.name || '';
        document.getElementById('inq-modal-email').textContent = data.email || '';
        document.getElementById('inq-modal-phone').textContent = data.phone || 'N/A';
        document.getElementById('inq-modal-subj').textContent = data.subject || 'General Inquiry';
        document.getElementById('inq-modal-date').textContent = data.date || '';
        document.getElementById('inq-modal-msg').textContent = data.message || '';
        document.getElementById('radm-inquiry-modal').classList.add('radm-modal-open');
    };

    // Activity Registration View Modal
    window.radmViewActivityInquiry = function(data) {
        document.getElementById('act-modal-name').textContent = data.name || '';
        document.getElementById('act-modal-phone').innerHTML = data.phone ? ('<a href="tel:' + encodeURIComponent(data.phone) + '" style="color:var(--radm-text); text-decoration:none;">📞 ' + data.phone + '</a>') : 'N/A';
        document.getElementById('act-modal-email').innerHTML = data.email ? ('<a href="mailto:' + encodeURIComponent(data.email) + '" style="color:var(--radm-green);">' + data.email + '</a>') : 'N/A';
        document.getElementById('act-modal-activity').textContent = data.activity || '';
        document.getElementById('act-modal-center').textContent = data.center || 'All Centers';
        document.getElementById('act-modal-timing').textContent = data.timing || 'Flexible';
        document.getElementById('act-modal-date').textContent = data.date || '';
        document.getElementById('act-modal-notes').textContent = data.notes || 'No special notes or medical requirements provided.';

        var waWrap = document.getElementById('act-modal-whatsapp-wrap');
        if (waWrap) {
            if (data.phone) {
                var cleanPhone = data.phone.replace(/[^0-9]/g, '');
                if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
                var waMsg = encodeURIComponent('Namaste ' + (data.name || '') + ', greetings from Rashtrotthana Yoga regarding your inquiry for ' + (data.activity || 'yoga classes') + '!');
                waWrap.innerHTML = '<a href="https://wa.me/' + cleanPhone + '?text=' + waMsg + '" target="_blank" class="radm-btn radm-btn-success" style="font-size:12.5px; padding:6px 14px; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>' +
                    'Chat on WhatsApp</a>';
            } else {
                waWrap.innerHTML = '';
            }
        }

        document.getElementById('radm-activity-inquiry-modal').classList.add('radm-modal-open');
    };

    // Filter Activity Inquiries on dropdown change
    window.radmFilterActInquiries = function() {
        var actEl = document.getElementById('radm-actinq-filter-activity');
        var cenEl = document.getElementById('radm-actinq-filter-center');
        var act = actEl ? actEl.value : '';
        var cen = cenEl ? cenEl.value : '';
        var url = 'admin.php?page=radm-pages&section=activity-inquiries';
        if (act) url += '&activity=' + encodeURIComponent(act);
        if (cen) url += '&center=' + encodeURIComponent(cen);
        window.location.href = url;
    };

    // Generic Delete Controller
    var activeDeleteId = 0;
    var activeDeleteType = '';
    var activeDeleteAttachmentId = 0;
    var activeDeleteRowEl = null;

    window.radmPromptDelete = function(idOrEl, title, type, attachmentId) {
        activeDeleteRowEl = null;
        if (idOrEl && idOrEl.nodeType) {
            activeDeleteId = parseInt(idOrEl.getAttribute('data-id'), 10) || 0;
            activeDeleteType = type || idOrEl.getAttribute('data-type') || 'item';
            activeDeleteAttachmentId = parseInt(idOrEl.getAttribute('data-att-id') || idOrEl.getAttribute('data-attachment-id'), 10) || 0;
            activeDeleteRowEl = idOrEl.closest('tr');
            var t = idOrEl.getAttribute('data-title') || title || 'this item';
            var titleEl = document.getElementById('delete-target-title');
            if (titleEl) titleEl.textContent = t;
        } else {
            activeDeleteId = parseInt(idOrEl, 10) || 0;
            activeDeleteType = type || '';
            activeDeleteAttachmentId = parseInt(attachmentId, 10) || 0;
            var titleEl = document.getElementById('delete-target-title');
            if (titleEl) titleEl.textContent = title || 'this item';
        }
        var delModal = document.getElementById('radm-delete-modal');
        if (delModal) delModal.classList.add('radm-modal-open');
    };

    window.radmExecuteDelete = function() {
        if (!activeDeleteId || !activeDeleteType) return;
        var btn = document.getElementById('delete-confirm-btn');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Deleting…';
        }

        var deletedAttId = activeDeleteAttachmentId;
        var actionName = (activeDeleteType === 'center') ? 'radm_delete_content_center' : ('radm_delete_' + activeDeleteType);
        var fd = new FormData();
        fd.append('action', actionName);
        fd.append('nonce', getNonce());
        fd.append('post_id', activeDeleteId);
        fd.append('event_id', activeDeleteId);

        fetch(getAjaxUrl(), { method: 'POST', body: fd })
            .then(function(r) {
                return r.json().catch(function() {
                    return { success: false, data: { message: 'Invalid server response (' + r.status + ').' } };
                });
            })
            .then(function(res) {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Yes, Delete';
                }
                radmCloseModals();
                if (res.success) {
                    var row = activeDeleteRowEl
                        || document.getElementById(activeDeleteType + '-row-' + activeDeleteId)
                        || document.getElementById('news-row-' + activeDeleteId)
                        || document.getElementById('inq-row-' + activeDeleteId)
                        || document.getElementById('actinq-row-' + activeDeleteId);
                    if (row) row.remove();

                    if (deletedAttId > 0 && typeof window.radmCheckAndPromptOrphan === 'function') {
                        window.radmCheckAndPromptOrphan(deletedAttId, 0, function() {
                            alert((res.data && res.data.message) || 'Item removed successfully.');
                        });
                    } else {
                        alert((res.data && res.data.message) || 'Item removed successfully.');
                    }
                } else {
                    alert((res.data && res.data.message) || 'Error removing item.');
                }
            })
            .catch(function() {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Yes, Delete';
                }
                radmCloseModals();
                alert('Network error while deleting item.');
            });
    };
})();
</script>

<?php radm_portal_footer(); ?>

