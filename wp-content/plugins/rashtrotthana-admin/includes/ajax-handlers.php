<?php
/**
 * Rashtrotthana Admin Portal — AJAX Handlers
 *
 * All handlers are registered here and wired to admin-ajax.php.
 * Every action verifies the RADM nonce and manage_options capability.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// ── Helper: verify nonce + module permission ─────────────────────────────────
function radm_ajax_auth( $required_modules = '' ): void {
    if ( ! check_ajax_referer( 'radm_nonce', 'nonce', false ) ) {
        wp_send_json_error( [ 'message' => 'Security check failed.' ], 403 );
    }
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( [ 'message' => 'Authentication required.' ], 401 );
    }
    if ( current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( ! empty( $required_modules ) ) {
        $modules = is_array( $required_modules ) ? $required_modules : [ $required_modules ];
        $allowed = false;
        foreach ( $modules as $mod ) {
            if ( $mod === 'roles' ) {
                // Only Super Admin can manage Roles & Responsibilities
                continue;
            }
            if ( radm_user_can_access_module( $mod ) ) {
                $allowed = true;
                break;
            }
        }
        if ( ! $allowed ) {
            wp_send_json_error( [ 'message' => 'Insufficient permissions for this module.' ], 403 );
        }
        return;
    }

    // Shared portal utilities (e.g. media picker / upload): require any authorized portal module
    $perms = radm_get_user_module_permissions();
    if ( empty( $perms['modules'] ) ) {
        wp_send_json_error( [ 'message' => 'Insufficient permissions.' ], 403 );
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// 1. DASHBOARD STATS
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_get_dashboard_stats', 'radm_ajax_get_dashboard_stats' );
function radm_ajax_get_dashboard_stats(): void {
    radm_ajax_auth( 'dashboard' );
    global $wpdb;

    $table = $wpdb->prefix . 'ry_registrations';
    $ans   = $wpdb->prefix . 'ry_registration_answers';
    $allowed_centers = radm_get_user_allowed_centers();

    if ( $allowed_centers === null ) {
        // Total registrations for active published events (all time, non-cancelled)
        $total = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT r.id) FROM {$table} r
             INNER JOIN {$wpdb->posts} p ON p.ID = r.event_id
             WHERE r.event_id > 0
               AND p.post_type IN ('event','rs_event')
               AND p.post_status = 'publish'
               AND r.status NOT IN ('cancelled','rejected')"
        );

        // Registrations submitted today for active published events
        $today = current_time( 'Y-m-d' );
        $today_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT r.id) FROM {$table} r
             INNER JOIN {$wpdb->posts} p ON p.ID = r.event_id
             WHERE r.event_id > 0
               AND p.post_type IN ('event','rs_event')
               AND p.post_status = 'publish'
               AND DATE(r.submitted_at) = %s
               AND r.status NOT IN ('cancelled','rejected')",
            $today
        ) );
    } elseif ( empty( $allowed_centers ) ) {
        $total       = 0;
        $today_count = 0;
    } else {
        $likes = [];
        $params = [];
        foreach ( $allowed_centers as $ac ) {
            $likes[]  = 'a.field_value LIKE %s';
            $params[] = '%' . $wpdb->esc_like( $ac ) . '%';
        }
        $like_sql = '(' . implode( ' OR ', $likes ) . ')';

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT r.id) FROM {$table} r
             INNER JOIN {$wpdb->posts} p ON p.ID = r.event_id
             INNER JOIN {$ans} a ON a.registration_id = r.id
             WHERE r.event_id > 0
               AND p.post_type IN ('event','rs_event')
               AND p.post_status = 'publish'
               AND r.status NOT IN ('cancelled','rejected')
               AND a.field_key IN ('branch','center','location')
               AND {$like_sql}",
            $params
        ) );

        $today = current_time( 'Y-m-d' );
        $today_params = array_merge( [ $today ], $params );
        $today_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT r.id) FROM {$table} r
             INNER JOIN {$wpdb->posts} p ON p.ID = r.event_id
             INNER JOIN {$ans} a ON a.registration_id = r.id
             WHERE r.event_id > 0
               AND p.post_type IN ('event','rs_event')
               AND p.post_status = 'publish'
               AND DATE(r.submitted_at) = %s
               AND r.status NOT IN ('cancelled','rejected')
               AND a.field_key IN ('branch','center','location')
               AND {$like_sql}",
            $today_params
        ) );
    }

    // Active events (published CPT 'event' / 'rs_event')
    $active_events = radm_count_posts_multi( [ 'event', 'rs_event' ], [ 'publish' ] );

    wp_send_json_success( [
        'total_registrations'  => $total,
        'active_events'        => $active_events,
        'registrations_today'  => $today_count,
    ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. GET EVENTS LIST
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_get_events', 'radm_ajax_get_events' );
function radm_ajax_get_events(): void {
    radm_ajax_auth( [ 'dashboard', 'registrations', 'pages' ] );
    global $wpdb;

    $limit   = absint( $_POST['limit'] ?? 100 );
    $status  = sanitize_text_field( $_POST['event_status'] ?? 'any' );

    $args = [
        'post_type'      => [ 'event', 'rs_event' ],
        'post_status'    => 'publish',
        'numberposts'    => -1,
        'orderby'        => 'date',
        'order'          => 'ASC',
    ];

    $posts = get_posts( $args );
    $table = $wpdb->prefix . 'ry_registrations';

    $events = [];
    foreach ( $posts as $post ) {
        $event_date    = get_post_meta( $post->ID, '_ry_event_date', true ) ?: get_post_meta( $post->ID, 'event_date', true );
        if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', (string) $event_date, $dm ) ) {
            $event_date = $dm[1] . '-' . $dm[2] . '-' . $dm[3];
        }
        $start_time    = get_post_meta( $post->ID, '_ry_start_time', true );
        $end_time      = get_post_meta( $post->ID, '_ry_end_time', true );
        if ( ! $start_time || ! $end_time ) {
            $parsed_range = radm_parse_event_time_range( (string) get_post_meta( $post->ID, 'event_time', true ) );
            if ( ! $start_time && ! empty( $parsed_range['start'] ) ) {
                $start_time = $parsed_range['start'];
            }
            if ( ! $end_time && ! empty( $parsed_range['end'] ) ) {
                $end_time = $parsed_range['end'];
            }
        }
        $reg_open      = get_post_meta( $post->ID, '_ry_registration_open', true );
        $reg_last_date = get_post_meta( $post->ID, '_ry_reg_last_date', true );
        $centers       = get_post_meta( $post->ID, '_ry_event_centers', true );

        // Count real registrations for this event
        $reg_count       = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE event_id = %d AND status NOT IN ('cancelled','rejected')",
            $post->ID
        ) );

        // Determine open/closed status
        $now     = current_time( 'Y-m-d' );
        $is_open = ( $reg_open === '' || $reg_open === '1' || $reg_open === 1 || $reg_open === true ) && ( ! $reg_last_date || $now <= $reg_last_date );

        $events[] = [
            'id'              => $post->ID,
            'num'             => 0,
            'name'            => $post->post_title,
            'date'            => $event_date ? date( 'd M Y', strtotime( $event_date ) ) : '—',
            'date_raw'        => $event_date ?: get_the_date( 'Y-m-d', $post->ID ),
            'start_time'    => radm_format_time_12h( (string) $start_time ) ?: $start_time,
            'end_time'      => radm_format_time_12h( (string) $end_time ) ?: $end_time,
            'reg_last_date' => $reg_last_date,
            'registration_open' => (bool) $is_open,
            'centers'       => is_array( $centers ) ? $centers : [],
            'reg_count'     => $reg_count,
            'status'        => $is_open ? 'open' : 'closed',
        ];
    }

    usort( $events, function ( $a, $b ) {
        return strcmp( (string) ( $a['date_raw'] ?? '' ), (string) ( $b['date_raw'] ?? '' ) );
    } );
    if ( $limit > 0 && count( $events ) > $limit ) {
        $events = array_slice( $events, 0, $limit );
    }
    foreach ( $events as $i => &$ev_item ) {
        $ev_item['num'] = $i + 1;
    }
    unset( $ev_item );

    wp_send_json_success( [ 'events' => $events ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 11. GET CENTRES LIST
// ─────────────────────────────────────────────────────────────────────────────
// ─────────────────────────────────────────────────────────────────────────────

// ─────────────────────────────────────────────────────────────────────────────
// 3. CREATE EVENT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_create_event', 'radm_ajax_create_event' );
function radm_ajax_create_event(): void {
    radm_ajax_auth( [ 'registrations', 'pages' ] );

    $name              = sanitize_text_field( $_POST['event_name'] ?? '' );
    $description       = sanitize_textarea_field( $_POST['event_description'] ?? '' );
    $event_date        = sanitize_text_field( $_POST['event_date'] ?? '' );
    $raw_start         = sanitize_text_field( $_POST['start_time'] ?? '' );
    $raw_end           = sanitize_text_field( $_POST['end_time'] ?? '' );
    $start_time        = radm_format_time_12h( $raw_start ) ?: $raw_start;
    $end_time          = radm_format_time_12h( $raw_end ) ?: $raw_end;
    $reg_last_date     = sanitize_text_field( $_POST['reg_last_date'] ?? '' );
    $reg_open          = ! empty( $_POST['registration_open'] ) ? 1 : 0;
    $centers           = isset( $_POST['centers'] ) && is_array( $_POST['centers'] )
                            ? array_map( 'sanitize_text_field', $_POST['centers'] )
                            : [];

    if ( ! $name || ! $event_date ) {
        wp_send_json_error( [ 'message' => 'Event name and date are required.' ], 400 );
    }

    // Pre-validate External Registration URL before inserting post.
    $req_reg_type = isset( $_POST['registration_type'] ) ? sanitize_key( (string) $_POST['registration_type'] ) : '';
    $req_reg_link = trim( (string) ( $_POST['registration_link'] ?? ( $_POST['google_form_url'] ?? '' ) ) );
    if ( $req_reg_type === 'external' ) {
        $checked_url = radm_validate_external_registration_url( $req_reg_link );
        if ( is_wp_error( $checked_url ) ) {
            wp_send_json_error( [ 'message' => $checked_url->get_error_message() ], 400 );
        }
    }

    $post_id = wp_insert_post( [
        'post_title'   => $name,
        'post_content' => $description,
        'post_type'    => 'event',
        'post_status'  => 'publish',
        'post_author'  => get_current_user_id(),
    ], true );

    if ( is_wp_error( $post_id ) ) {
        wp_send_json_error( [ 'message' => $post_id->get_error_message() ], 500 );
    }

    update_post_meta( $post_id, '_ry_event_date',        $event_date );
    update_post_meta( $post_id, 'event_date',            $event_date );
    update_post_meta( $post_id, '_ry_start_time',        $start_time );
    update_post_meta( $post_id, '_ry_end_time',          $end_time );
    if ( $start_time && $end_time ) {
        update_post_meta( $post_id, 'event_time', $start_time . ' – ' . $end_time );
    }
    update_post_meta( $post_id, '_ry_reg_last_date',     $reg_last_date );
    update_post_meta( $post_id, '_ry_registration_open', $reg_open );
    update_post_meta( $post_id, 'registration_status',   $reg_open ? 'open' : 'closed' );
    update_post_meta( $post_id, '_ry_event_centers',     $centers );

    $venue_label = sanitize_text_field( $_POST['venue'] ?? '' );
    if ( empty( $venue_label ) && ! empty( $centers ) ) {
        $center_posts = get_posts( [
            'post_type'      => [ 'rs_center', 'center' ],
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ] );
        $slug_to_name = [];
        foreach ( $center_posts as $cp ) {
            $slug_to_name[ $cp->post_name ] = $cp->post_title;
        }
        $venue_names = [];
        foreach ( $centers as $cs ) {
            $venue_names[] = $slug_to_name[ $cs ] ?? ucwords( str_replace( '-', ' ', (string) $cs ) );
        }
        $venue_label = implode( ', ', $venue_names );
    }
    if ( $venue_label !== '' ) {
        update_post_meta( $post_id, '_ry_venue', $venue_label );
        update_post_meta( $post_id, '_ry_event_venue', $venue_label );
        update_post_meta( $post_id, 'event_venue_custom', $venue_label );
    }

    $reg_cfg = radm_save_event_registration_meta( $post_id, $_POST );
    if ( is_wp_error( $reg_cfg ) ) {
        wp_delete_post( $post_id, true );
        wp_send_json_error( [ 'message' => $reg_cfg->get_error_message() ], 400 );
    }

    // Handle image upload
    if ( ! empty( $_FILES['event_image']['name'] ) ) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        $attach_id = media_handle_upload( 'event_image', $post_id );
        if ( ! is_wp_error( $attach_id ) ) {
            set_post_thumbnail( $post_id, $attach_id );
        }
    }

    wp_send_json_success( [
        'message'           => 'Event created successfully.',
        'event_id'          => $post_id,
        'registration_type' => $reg_cfg['registration_type'],
        'registration_link' => $reg_cfg['registration_link'],
    ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. UPDATE EVENT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_update_event', 'radm_ajax_update_event' );
function radm_ajax_update_event(): void {
    radm_ajax_auth( [ 'registrations', 'pages' ] );

    $post_id    = absint( $_POST['event_id'] ?? 0 );
    $name       = sanitize_text_field( $_POST['event_name'] ?? '' );
    $event_date = sanitize_text_field( $_POST['event_date'] ?? '' );
    $reg_open   = ! empty( $_POST['registration_open'] ) ? 1 : 0;

    if ( ! $post_id || ! $name ) {
        wp_send_json_error( [ 'message' => 'Event ID and name are required.' ], 400 );
    }

    $post = get_post( $post_id );
    if ( ! $post || ! in_array( $post->post_type, [ 'event', 'rs_event' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Event not found.' ], 404 );
    }

    wp_update_post( [
        'ID'           => $post_id,
        'post_title'   => $name,
    ] );

    if ( $event_date ) {
        update_post_meta( $post_id, '_ry_event_date', $event_date );
        update_post_meta( $post_id, 'event_date', $event_date );
    }
    update_post_meta( $post_id, '_ry_registration_open', $reg_open );
    update_post_meta( $post_id, 'registration_status', $reg_open ? 'open' : 'closed' );

    // Optionally update other meta if passed
    $times_changed = false;
    if ( isset( $_POST['start_time'] ) ) {
        $raw_s = sanitize_text_field( $_POST['start_time'] );
        update_post_meta( $post_id, '_ry_start_time', radm_format_time_12h( $raw_s ) ?: $raw_s );
        $times_changed = true;
    }
    if ( isset( $_POST['end_time'] ) ) {
        $raw_e = sanitize_text_field( $_POST['end_time'] );
        update_post_meta( $post_id, '_ry_end_time', radm_format_time_12h( $raw_e ) ?: $raw_e );
        $times_changed = true;
    }
    if ( $times_changed ) {
        $cur_s = radm_format_time_12h( (string) get_post_meta( $post_id, '_ry_start_time', true ) );
        $cur_e = radm_format_time_12h( (string) get_post_meta( $post_id, '_ry_end_time', true ) );
        if ( $cur_s && $cur_e ) {
            update_post_meta( $post_id, 'event_time', $cur_s . ' – ' . $cur_e );
        }
    }
    if ( isset( $_POST['reg_last_date'] ) ) {
        update_post_meta( $post_id, '_ry_reg_last_date', sanitize_text_field( $_POST['reg_last_date'] ) );
    }
    if ( isset( $_POST['registration_type'] ) || isset( $_POST['registration_link'] ) || isset( $_POST['google_form_url'] ) || isset( $_POST['use_google_form'] ) ) {
        $reg_cfg = radm_save_event_registration_meta( $post_id, $_POST );
        if ( is_wp_error( $reg_cfg ) ) {
            wp_send_json_error( [ 'message' => $reg_cfg->get_error_message() ], 400 );
        }
    } else {
        $reg_cfg = radm_get_event_registration_settings( $post_id );
    }

    // Re-derive status for the response
    $reg_last_date = get_post_meta( $post_id, '_ry_reg_last_date', true );
    $now           = current_time( 'Y-m-d' );
    $is_open       = $reg_open && ( ! $reg_last_date || $now <= $reg_last_date );

    wp_send_json_success( [
        'message'           => 'Event updated.',
        'event_id'          => $post_id,
        'new_name'          => $name,
        'new_date'          => $event_date ? date( 'd M Y', strtotime( $event_date ) ) : '',
        'new_status'        => $is_open ? 'open' : 'closed',
        'registration_type' => $reg_cfg['registration_type'],
        'registration_link' => $reg_cfg['registration_link'],
    ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 5. DELETE EVENT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_event', 'radm_ajax_delete_event' );
function radm_ajax_delete_event(): void {
    radm_ajax_auth( [ 'registrations', 'pages' ] );

    $post_id = absint( $_POST['event_id'] ?? ( $_POST['post_id'] ?? 0 ) );
    if ( ! $post_id ) {
        wp_send_json_error( [ 'message' => 'Missing event ID.' ], 400 );
    }

    $post = get_post( $post_id );
    if ( ! $post || ! in_array( $post->post_type, [ 'event', 'rs_event' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Event not found.' ], 404 );
    }

    // Trash the event post (recoverable) and any linked event-registration inquiry records
    wp_trash_post( $post_id );

    $linked_inquiries = get_posts( [
        'post_type'      => 'rs_inquiry',
        'post_status'    => [ 'publish', 'draft' ],
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => '_rs_event_id',
                'value'   => (string) $post_id,
                'compare' => '=',
            ],
        ],
    ] );
    foreach ( $linked_inquiries as $inq_id ) {
        wp_trash_post( (int) $inq_id );
    }

    wp_send_json_success( [ 'message' => 'Event deleted.' ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 6. GET PARTICIPANTS FOR AN EVENT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_get_participants', 'radm_ajax_get_participants' );
function radm_ajax_get_participants(): void {
    radm_ajax_auth( 'registrations' );
    global $wpdb;

    $event_id = absint( $_POST['event_id'] ?? 0 );
    if ( ! $event_id ) {
        wp_send_json_error( [ 'message' => 'Missing event ID.' ], 400 );
    }

    $ev_post = get_post( $event_id );
    if ( ! $ev_post || $ev_post->post_status === 'trash' || ! in_array( $ev_post->post_type, [ 'event', 'rs_event' ], true ) ) {
        wp_send_json_success( [ 'participants' => [] ] );
    }

    $table = $wpdb->prefix . 'ry_registrations';
    $rows  = $wpdb->get_results( $wpdb->prepare(
        "SELECT id, name, phone, email, status, submitted_at
         FROM {$table}
         WHERE event_id = %d AND status NOT IN ('cancelled','rejected')
         ORDER BY submitted_at DESC, id DESC",
        $event_id
    ), ARRAY_A );

    // Resolve branch from registration answers if available & apply center scope
    $answers_table   = $wpdb->prefix . 'ry_registration_answers';
    $allowed_centers = radm_get_user_allowed_centers();
    $filtered_rows   = [];
    foreach ( $rows as $row ) {
        $branch = $wpdb->get_var( $wpdb->prepare(
            "SELECT field_value FROM {$answers_table}
             WHERE registration_id = %d AND field_key IN ('branch','center','location')
             LIMIT 1",
            $row['id']
        ) );
        $row['branch'] = $branch ?: '—';
        if ( $allowed_centers !== null && ! radm_user_can_access_center( $row['branch'] ) ) {
            continue;
        }
        $filtered_rows[] = $row;
    }

    wp_send_json_success( [ 'participants' => $filtered_rows ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 7. ADD PARTICIPANT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_add_participant', 'radm_ajax_add_participant' );
function radm_ajax_add_participant(): void {
    radm_ajax_auth( 'registrations' );
    global $wpdb;

    $event_id = absint( $_POST['event_id'] ?? 0 );
    $name     = sanitize_text_field( $_POST['name'] ?? '' );
    $phone    = sanitize_text_field( $_POST['phone'] ?? '' );
    $email    = sanitize_email( $_POST['email'] ?? '' );
    $branch   = sanitize_text_field( $_POST['branch'] ?? '' );

    if ( ! $event_id || ! $name || ! $phone ) {
        wp_send_json_error( [ 'message' => 'Event ID, name and phone are required.' ], 400 );
    }
    if ( ! radm_user_can_access_center( $branch ) ) {
        wp_send_json_error( [ 'message' => 'You are not permitted to add participants for this center.' ], 403 );
    }

    $table  = $wpdb->prefix . 'ry_registrations';
    $uuid   = wp_generate_uuid4();

    $inserted = $wpdb->insert( $table, [
        'registration_uuid' => $uuid,
        'form_id'           => 0,
        'event_id'          => $event_id,
        'name'              => $name,
        'email'             => $email,
        'phone'             => $phone,
        'status'            => 'confirmed',
        'language'          => 'en',
        'source'            => 'admin',
        'submitted_at'      => current_time( 'mysql' ),
        'confirmed_at'      => current_time( 'mysql' ),
    ], [ '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ] );

    if ( ! $inserted ) {
        wp_send_json_error( [ 'message' => 'Database error. Could not add participant.' ], 500 );
    }

    $reg_id = $wpdb->insert_id;

    // Save branch as an answer
    if ( $branch ) {
        $wpdb->insert( $wpdb->prefix . 'ry_registration_answers', [
            'registration_id' => $reg_id,
            'field_key'       => 'branch',
            'field_value'     => $branch,
            'created_at'      => current_time( 'mysql' ),
        ], [ '%d', '%s', '%s', '%s' ] );
    }

    wp_send_json_success( [
        'message' => 'Participant added.',
        'id'      => $reg_id,
    ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 8. UPDATE PARTICIPANT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_update_participant', 'radm_ajax_update_participant' );
function radm_ajax_update_participant(): void {
    radm_ajax_auth( 'registrations' );
    global $wpdb;

    $reg_id = absint( $_POST['reg_id'] ?? 0 );
    $name   = sanitize_text_field( $_POST['name'] ?? '' );
    $phone  = sanitize_text_field( $_POST['phone'] ?? '' );
    $email  = sanitize_email( $_POST['email'] ?? '' );
    $branch = sanitize_text_field( $_POST['branch'] ?? '' );

    if ( ! $reg_id || ! $name || ! $phone ) {
        wp_send_json_error( [ 'message' => 'Registration ID, name and phone are required.' ], 400 );
    }
    if ( ! radm_user_can_access_center( $branch ) ) {
        wp_send_json_error( [ 'message' => 'You are not permitted to assign participants to this center.' ], 403 );
    }

    $table = $wpdb->prefix . 'ry_registrations';
    $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $reg_id ) );
    if ( ! $exists ) {
        wp_send_json_error( [ 'message' => 'Participant not found.' ], 404 );
    }

    $wpdb->update( $table,
        [ 'name' => $name, 'phone' => $phone, 'email' => $email ],
        [ 'id'   => $reg_id ],
        [ '%s', '%s', '%s' ],
        [ '%d' ]
    );

    // Update or insert branch answer
    $answers_table = $wpdb->prefix . 'ry_registration_answers';
    $existing = $wpdb->get_var( $wpdb->prepare(
        "SELECT id FROM {$answers_table} WHERE registration_id = %d AND field_key = 'branch'",
        $reg_id
    ) );
    if ( $existing ) {
        $wpdb->update( $answers_table, [ 'field_value' => $branch ], [ 'id' => $existing ], [ '%s' ], [ '%d' ] );
    } else {
        $wpdb->insert( $answers_table, [
            'registration_id' => $reg_id,
            'field_key'       => 'branch',
            'field_value'     => $branch,
            'created_at'      => current_time( 'mysql' ),
        ], [ '%d', '%s', '%s', '%s' ] );
    }

    wp_send_json_success( [ 'message' => 'Participant updated.' ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 9. DELETE PARTICIPANT
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_participant', 'radm_ajax_delete_participant' );
function radm_ajax_delete_participant(): void {
    radm_ajax_auth( 'registrations' );
    global $wpdb;

    $reg_id = absint( $_POST['reg_id'] ?? 0 );
    if ( ! $reg_id ) {
        wp_send_json_error( [ 'message' => 'Missing registration ID.' ], 400 );
    }

    $table = $wpdb->prefix . 'ry_registrations';
    $answers_table = $wpdb->prefix . 'ry_registration_answers';
    if ( radm_get_user_allowed_centers() !== null ) {
        $p_branch = (string) $wpdb->get_var( $wpdb->prepare(
            "SELECT field_value FROM {$answers_table} WHERE registration_id = %d AND field_key IN ('branch','center','location') LIMIT 1",
            $reg_id
        ) );
        if ( ! radm_user_can_access_center( $p_branch ) ) {
            wp_send_json_error( [ 'message' => 'You are not permitted to remove participants from this center.' ], 403 );
        }
    }

    // Soft-delete: set status to 'cancelled'
    $updated = $wpdb->update(
        $table,
        [ 'status' => 'cancelled', 'cancelled_at' => current_time( 'mysql' ) ],
        [ 'id' => $reg_id ],
        [ '%s', '%s' ],
        [ '%d' ]
    );

    if ( $updated === false ) {
        wp_send_json_error( [ 'message' => 'Database error. Could not delete participant.' ], 500 );
    }

    wp_send_json_success( [ 'message' => 'Participant removed.' ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 10. EXPORT CSV
// ─────────────────────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_export_csv', 'radm_ajax_export_csv' );
function radm_ajax_export_csv(): void {
    if ( ! check_ajax_referer( 'radm_nonce', 'nonce', false ) ) { wp_die( 'Security check failed.', 403 ); }
    if ( ! is_user_logged_in() || ( ! current_user_can( 'manage_options' ) && ! radm_user_can_access_module( 'registrations' ) ) ) {
        wp_die( 'Insufficient permissions.', 403 );
    }

    global $wpdb;

    $event_id = absint( $_GET['event_id'] ?? 0 );
    $table    = $wpdb->prefix . 'ry_registrations';
    $at       = $wpdb->prefix . 'ry_registration_answers';

    if ( $event_id ) {
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT r.id, r.name, r.phone, r.email, r.status, r.submitted_at,
                    MAX(CASE WHEN a.field_key IN ('branch','center','location') THEN a.field_value END) AS branch
             FROM {$table} r
             LEFT JOIN {$at} a ON a.registration_id = r.id
             WHERE r.event_id = %d AND r.status NOT IN ('cancelled','rejected')
             GROUP BY r.id
             ORDER BY r.submitted_at ASC",
            $event_id
        ), ARRAY_A );
        $filename = 'event-' . $event_id . '-participants.csv';
    } else {
        $rows = $wpdb->get_results(
            "SELECT r.id, r.name, r.phone, r.email, r.status, r.submitted_at,
                    r.event_id,
                    MAX(CASE WHEN a.field_key IN ('branch','center','location') THEN a.field_value END) AS branch
             FROM {$table} r
             INNER JOIN {$wpdb->posts} p ON p.ID = r.event_id
             LEFT JOIN {$at} a ON a.registration_id = r.id
             WHERE r.event_id > 0
               AND p.post_type IN ('event','rs_event')
               AND p.post_status = 'publish'
               AND r.status NOT IN ('cancelled','rejected')
             GROUP BY r.id
             ORDER BY r.submitted_at DESC
             LIMIT 5000",
            ARRAY_A
        );
        $filename = 'all-registrations.csv';
    }

    $allowed_centers = radm_get_user_allowed_centers();
    if ( $allowed_centers !== null ) {
        $rows = array_values( array_filter( $rows, function( $r ) {
            return radm_user_can_access_center( (string) ( $r['branch'] ?? '' ) );
        } ) );
    }

    // Output CSV
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
    header( 'Pragma: no-cache' );
    header( 'Expires: 0' );

    $out = fopen( 'php://output', 'w' );

    // BOM for Excel UTF-8 compatibility
    fputs( $out, "\xEF\xBB\xBF" );

    if ( $event_id ) {
        fputcsv( $out, [ '#', 'Name', 'Phone', 'Email', 'Branch', 'Status', 'Registered At' ] );
        foreach ( $rows as $i => $row ) {
            fputcsv( $out, [
                $i + 1,
                $row['name'],
                $row['phone'],
                $row['email'],
                $row['branch'] ?? '—',
                $row['status'],
                $row['submitted_at'],
            ] );
        }
    } else {
        fputcsv( $out, [ '#', 'Name', 'Phone', 'Email', 'Branch', 'Event ID', 'Status', 'Registered At' ] );
        foreach ( $rows as $i => $row ) {
            fputcsv( $out, [
                $i + 1,
                $row['name'],
                $row['phone'],
                $row['email'],
                $row['branch'] ?? '—',
                $row['event_id'] ?? '—',
                $row['status'],
                $row['submitted_at'],
            ] );
        }
    }

    fclose( $out );
    exit;
}

// ═════════════════════════════════════════════════════════════════════════════
// FORM GROUPS AJAX HANDLERS
// ═════════════════════════════════════════════════════════════════════════════

require_once __DIR__ . '/class-form-groups-db.php';

/**
 * 1. Get Form Groups List
 */
add_action( 'wp_ajax_radm_get_form_groups', 'radm_ajax_get_form_groups' );
function radm_ajax_get_form_groups(): void {
    radm_ajax_auth( 'form-groups' );

    $search   = sanitize_text_field( $_POST['search'] ?? '' );
    $status   = sanitize_key( $_POST['status'] ?? '' );
    $page     = max( 1, absint( $_POST['page'] ?? 1 ) );
    $per_page = max( 1, absint( $_POST['per_page'] ?? 10 ) );

    $result = RADM_Form_Groups_DB::get_all( [
        'search'   => $search,
        'status'   => $status,
        'page'     => $page,
        'per_page' => $per_page,
    ] );

    wp_send_json_success( $result );
}

/**
 * 2. Get Single Form Group
 */
add_action( 'wp_ajax_radm_get_form_group', 'radm_ajax_get_form_group' );
function radm_ajax_get_form_group(): void {
    radm_ajax_auth( 'form-groups' );

    $id = absint( $_POST['id'] ?? 0 );
    if ( ! $id ) {
        wp_send_json_error( [ 'message' => 'Invalid Form Group ID.' ], 400 );
    }

    $group = RADM_Form_Groups_DB::get( $id );
    if ( ! $group ) {
        wp_send_json_error( [ 'message' => 'Form Group not found.' ], 404 );
    }

    wp_send_json_success( $group );
}

/**
 * 3. Save Form Group (Create / Update)
 */
add_action( 'wp_ajax_radm_save_form_group', 'radm_ajax_save_form_group' );
function radm_ajax_save_form_group(): void {
    radm_ajax_auth( 'form-groups' );

    $id          = absint( $_POST['id'] ?? 0 );
    $name        = sanitize_text_field( $_POST['name'] ?? '' );
    $description = sanitize_textarea_field( $_POST['description'] ?? '' );
    $status      = sanitize_key( $_POST['status'] ?? 'active' );
    $raw_centers = isset( $_POST['centers'] ) ? $_POST['centers'] : [];

    // If sent as JSON string
    if ( is_string( $raw_centers ) ) {
        $decoded = json_decode( stripslashes( $raw_centers ), true );
        if ( is_array( $decoded ) ) {
            $raw_centers = $decoded;
        }
    }

    if ( empty( $name ) ) {
        wp_send_json_error( [ 'message' => 'Form Group Name is required.' ], 400 );
    }

    try {
        $group_id = RADM_Form_Groups_DB::save( [
            'id'          => $id,
            'name'        => $name,
            'description' => $description,
            'status'      => $status,
            'centers'     => is_array( $raw_centers ) ? $raw_centers : [],
        ] );

        $saved = RADM_Form_Groups_DB::get( $group_id );

        wp_send_json_success( [
            'message'  => $id > 0 ? 'Form Group updated successfully.' : 'Form Group created successfully.',
            'group_id' => $group_id,
            'group'    => $saved,
        ] );
    } catch ( \Exception $e ) {
        wp_send_json_error( [ 'message' => $e->getMessage() ], 500 );
    }
}

/**
 * 4. Delete Form Group
 */
add_action( 'wp_ajax_radm_delete_form_group', 'radm_ajax_delete_form_group' );
function radm_ajax_delete_form_group(): void {
    radm_ajax_auth( 'form-groups' );

    $id = absint( $_POST['id'] ?? 0 );
    if ( ! $id ) {
        wp_send_json_error( [ 'message' => 'Invalid Form Group ID.' ], 400 );
    }

    $deleted = RADM_Form_Groups_DB::delete( $id );
    if ( ! $deleted ) {
        wp_send_json_error( [ 'message' => 'Failed to delete Form Group.' ], 500 );
    }

    wp_send_json_success( [ 'message' => 'Form Group deleted successfully.' ] );
}

/**
 * 5. Toggle Status
 */
add_action( 'wp_ajax_radm_toggle_form_group_status', 'radm_ajax_toggle_form_group_status' );
function radm_ajax_toggle_form_group_status(): void {
    radm_ajax_auth( 'form-groups' );

    $id = absint( $_POST['id'] ?? 0 );
    if ( ! $id ) {
        wp_send_json_error( [ 'message' => 'Invalid Form Group ID.' ], 400 );
    }

    try {
        $new_status = RADM_Form_Groups_DB::toggle_status( $id );
        wp_send_json_success( [
            'id'         => $id,
            'new_status' => $new_status,
            'message'    => 'Status updated to ' . ucfirst( $new_status ),
        ] );
    } catch ( \Exception $e ) {
        wp_send_json_error( [ 'message' => $e->getMessage() ], 500 );
    }
}

/**
 * 6. Public Center Link Endpoint for Website Modal
 */
add_action( 'wp_ajax_ry_get_public_form_group',        'ry_ajax_get_public_form_group' );
add_action( 'wp_ajax_nopriv_ry_get_public_form_group', 'ry_ajax_get_public_form_group' );
function ry_ajax_get_public_form_group(): void {
    $id = absint( $_POST['id'] ?? $_GET['id'] ?? 0 );
    if ( ! $id ) {
        wp_send_json_error( [ 'message' => 'Invalid Form Group ID.' ], 400 );
    }

    $group = RADM_Form_Groups_DB::get( $id );
    if ( ! $group || $group['status'] !== 'active' ) {
        wp_send_json_error( [ 'message' => 'This registration form is currently unavailable or inactive.' ], 404 );
    }

    if ( empty( $group['centers'] ) ) {
        wp_send_json_error( [ 'message' => 'No active center forms configured for this program.' ], 404 );
    }

    wp_send_json_success( [
        'id'          => $group['id'],
        'name'        => $group['name'],
        'description' => $group['description'],
        'centers'     => $group['centers'],
    ] );
}

/**
 * Resolve all photos belonging to an event gallery (rs_gallery_album).
 * Merges _rs_album_photos, direct child image attachments, and legacy linked ry_gallery posts
 * so no existing photos are lost.
 */
function radm_resolve_album_photos( int $album_id ): array {
    $photos_raw = get_post_meta( $album_id, '_rs_album_photos', true );
    $photo_ids  = [];
    if ( is_string( $photos_raw ) && ! empty( $photos_raw ) ) {
        if ( $photos_raw[0] === '[' ) {
            $photo_ids = json_decode( $photos_raw, true ) ?: [];
        } else {
            $photo_ids = array_filter( array_map( 'intval', explode( ',', $photos_raw ) ) );
        }
    } elseif ( is_array( $photos_raw ) ) {
        $photo_ids = $photos_raw;
    }
    $photo_ids = array_values( array_unique( array_filter( array_map( 'intval', $photo_ids ) ) ) );

    $attached = get_posts( [
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'post_parent'    => $album_id,
        'posts_per_page' => 200,
        'fields'         => 'ids',
        'orderby'        => 'menu_order ID',
        'order'          => 'ASC',
    ] );
    foreach ( $attached as $att_pid ) {
        $att_pid = (int) $att_pid;
        if ( $att_pid > 0 && ! in_array( $att_pid, $photo_ids, true ) ) {
            $photo_ids[] = $att_pid;
        }
    }

    $photos    = [];
    $seen_att  = [];
    $seen_urls = [];

    foreach ( $photo_ids as $pid ) {
        $full_url  = wp_get_attachment_image_url( $pid, 'large' ) ?: wp_get_attachment_url( $pid );
        $thumb_url = wp_get_attachment_image_url( $pid, 'medium' ) ?: $full_url;
        if ( ! $full_url ) {
            continue;
        }
        $seen_att[ $pid ]       = true;
        $seen_urls[ $full_url ] = true;
        $photos[] = [
            'key'           => 'att:' . $pid,
            'attachment_id' => $pid,
            'ry_gallery_id' => 0,
            'url'           => $full_url,
            'thumb'         => $thumb_url,
            'title'         => get_the_title( $pid ) ?: 'Gallery Photo',
        ];
    }

    // Preserve any legacy ry_gallery image items linked to this album
    $linked_items = get_posts( [
        'post_type'      => 'ry_gallery',
        'post_status'    => [ 'publish', 'draft', 'pending', 'private' ],
        'posts_per_page' => 200,
        'meta_query'     => [
            'relation' => 'OR',
            [ 'key' => '_ry_gallery_album_id', 'value' => $album_id, 'compare' => '=' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => '"' . $album_id . '"', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => '[' . $album_id . ',', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => ',' . $album_id . ',', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => ',' . $album_id . ']', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => '[' . $album_id . ']', 'compare' => '=' ],
        ],
    ] );

    foreach ( $linked_items as $li ) {
        if ( get_post_meta( $li->ID, '_ry_gallery_type', true ) === 'video' ) {
            continue;
        }
        $att_id   = (int) get_post_thumbnail_id( $li->ID );
        $full_url = $att_id ? ( wp_get_attachment_image_url( $att_id, 'large' ) ?: wp_get_attachment_url( $att_id ) ) : '';
        $thumb    = $att_id ? ( wp_get_attachment_image_url( $att_id, 'medium' ) ?: $full_url ) : '';
        if ( ! $full_url ) {
            $full_url = (string) get_post_meta( $li->ID, '_ry_gallery_image_url', true );
            $thumb    = $full_url;
        }
        if ( ! $full_url ) {
            continue;
        }
        if ( ( $att_id > 0 && isset( $seen_att[ $att_id ] ) ) || isset( $seen_urls[ $full_url ] ) ) {
            continue;
        }
        if ( $att_id > 0 ) {
            $seen_att[ $att_id ] = true;
        }
        $seen_urls[ $full_url ] = true;
        $photos[] = [
            'key'           => $att_id > 0 ? 'att:' . $att_id : 'ry:' . $li->ID,
            'attachment_id' => $att_id,
            'ry_gallery_id' => (int) $li->ID,
            'url'           => $full_url,
            'thumb'         => $thumb ?: $full_url,
            'title'         => $li->post_title ?: 'Gallery Photo',
        ];
    }

    return $photos;
}

/**
 * Format an event gallery (rs_gallery_album) payload for Admin Portal UI.
 */
function radm_format_event_gallery_payload( \WP_Post $post ): array {
    $raw_date = trim( (string) get_post_meta( $post->ID, '_rs_album_date', true ) );
    if ( ! $raw_date ) {
        $raw_date = get_the_date( 'Y-m-d', $post->ID );
    }
    $ts = strtotime( $raw_date );
    $date_iso = $ts ? date( 'Y-m-d', $ts ) : '';
    $date_fmt = $ts ? date( 'M j, Y', $ts ) : $raw_date;

    $photos   = radm_resolve_album_photos( (int) $post->ID );
    $cover_id = (int) get_post_thumbnail_id( $post->ID );
    $cover_url = $cover_id ? ( wp_get_attachment_image_url( $cover_id, 'large' ) ?: wp_get_attachment_url( $cover_id ) ) : '';
    if ( ! $cover_url && ! empty( $photos ) ) {
        $cover_id  = (int) ( $photos[0]['attachment_id'] ?? 0 );
        $cover_url = $photos[0]['url'];
    }
    if ( ! $cover_url ) {
        $cover_url = 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?auto=format&fit=crop&w=900&q=80';
    }

    return [
        'id'                  => (int) $post->ID,
        'event_name'          => html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ),
        'date_raw'            => $date_iso,
        'date_text'           => $raw_date,
        'date_fmt'            => $date_fmt,
        'sort_ts'             => $ts ?: strtotime( $post->post_date ),
        'status'              => $post->post_status,
        'is_published'        => $post->post_status === 'publish',
        'cover_attachment_id' => $cover_id,
        'cover_url'           => $cover_url,
        'photo_count'         => count( $photos ),
        'photos'              => $photos,
    ];
}

/**
 * Normalize a homepage media collection (Hero Slider / Key Moments).
 */
function radm_normalize_homepage_media_items( $raw_items ): array {
    if ( ! is_array( $raw_items ) ) {
        return [];
    }
    $clean = [];
    foreach ( $raw_items as $item ) {
        if ( ! is_array( $item ) ) {
            continue;
        }
        $att_id = absint( $item['attachment_id'] ?? ( $item['id'] ?? 0 ) );
        $url    = '';
        $thumb  = '';
        if ( $att_id > 0 && get_post_type( $att_id ) === 'attachment' ) {
            $url   = (string) wp_get_attachment_url( $att_id );
            $thumb = (string) ( wp_get_attachment_image_url( $att_id, 'medium' ) ?: $url );
        }
        if ( $url === '' ) {
            $url = esc_url_raw( trim( (string) ( $item['url'] ?? '' ) ) );
        }
        if ( $url === '' ) {
            continue;
        }
        if ( $thumb === '' ) {
            $thumb = esc_url_raw( trim( (string) ( $item['thumb_url'] ?? $url ) ) ) ?: $url;
        }
        $clean[] = [
            'attachment_id' => $att_id,
            'url'           => $url,
            'thumb_url'     => $thumb,
            'title'         => sanitize_text_field( wp_unslash( (string) ( $item['title'] ?? '' ) ) ),
            'alt'           => sanitize_text_field( wp_unslash( (string) ( $item['alt'] ?? '' ) ) ),
        ];
    }
    return $clean;
}

function radm_get_default_hero_slider_items(): array {
    $default_url = content_url( '/uploads/2026/10/hero-section-1.jpg' );
    return [
        [
            'attachment_id' => 0,
            'url'           => $default_url,
            'thumb_url'     => $default_url,
            'title'         => 'Rashtrotthana Yoga Outdoor Session',
            'alt'           => 'Rashtrotthana Yoga community practitioners meditating outdoors',
        ],
    ];
}

function radm_get_default_key_moments_items(): array {
    $items = [];
    if ( function_exists( 'rs_get_home_gallery_images' ) ) {
        foreach ( rs_get_home_gallery_images( 12 ) as $img ) {
            if ( empty( $img['url'] ) ) {
                continue;
            }
            $att_id = absint( $img['id'] ?? 0 );
            $thumb  = $att_id > 0 ? ( wp_get_attachment_image_url( $att_id, 'medium' ) ?: $img['url'] ) : $img['url'];
            $items[] = [
                'attachment_id' => $att_id,
                'url'           => $img['url'],
                'thumb_url'     => $thumb,
                'title'         => sanitize_text_field( (string) ( $img['title'] ?? 'Key Moment' ) ),
                'alt'           => sanitize_text_field( (string) ( $img['title'] ?? 'Key Moment' ) ),
            ];
        }
    }
    return $items;
}

/**
 * GET HOMEPAGE MEDIA COLLECTIONS (Hero Slider + Key Moments)
 */
add_action( 'wp_ajax_radm_get_homepage_media', 'radm_ajax_get_homepage_media' );
function radm_ajax_get_homepage_media(): void {
    radm_ajax_auth( 'gallery' );

    $hero_saved    = get_option( 'radm_homepage_hero_slider', null );
    $moments_saved = get_option( 'radm_homepage_key_moments', null );

    $hero_items = ( $hero_saved === null || $hero_saved === false )
        ? radm_get_default_hero_slider_items()
        : radm_normalize_homepage_media_items( $hero_saved );

    $moment_items = ( $moments_saved === null || $moments_saved === false )
        ? radm_get_default_key_moments_items()
        : radm_normalize_homepage_media_items( $moments_saved );

    wp_send_json_success( [
        'hero_slider'          => $hero_items,
        'hero_customized'      => ( $hero_saved !== null && $hero_saved !== false ),
        'key_moments'          => $moment_items,
        'key_moments_customized' => ( $moments_saved !== null && $moments_saved !== false ),
    ] );
}

/**
 * SAVE HOMEPAGE MEDIA COLLECTION (Hero Slider or Key Moments)
 */
add_action( 'wp_ajax_radm_save_homepage_media', 'radm_ajax_save_homepage_media' );
function radm_ajax_save_homepage_media(): void {
    radm_ajax_auth( 'gallery' );

    $collection = sanitize_key( $_POST['collection'] ?? '' );
    if ( ! in_array( $collection, [ 'hero_slider', 'key_moments' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Invalid homepage media collection.' ], 400 );
    }

    $raw_json = wp_unslash( $_POST['items'] ?? '[]' );
    $decoded  = is_array( $raw_json ) ? $raw_json : json_decode( (string) $raw_json, true );
    if ( ! is_array( $decoded ) ) {
        wp_send_json_error( [ 'message' => 'Invalid items payload.' ], 400 );
    }

    $clean_items = radm_normalize_homepage_media_items( $decoded );
    $option_key  = $collection === 'hero_slider' ? 'radm_homepage_hero_slider' : 'radm_homepage_key_moments';
    update_option( $option_key, $clean_items, false );

    $label = $collection === 'hero_slider' ? 'Homepage Hero Slider' : 'Homepage Key Moments';
    wp_send_json_success( [
        'collection' => $collection,
        'items'      => $clean_items,
        'message'    => $label . ' saved successfully!',
    ] );
}

/**
 * 1. GET EVENT GALLERIES LIST
 */
add_action( 'wp_ajax_radm_get_event_galleries', 'radm_ajax_get_event_galleries' );
function radm_ajax_get_event_galleries(): void {
    radm_ajax_auth( 'gallery' );

    $status = sanitize_key( $_POST['status'] ?? 'all' );
    $search = strtolower( trim( sanitize_text_field( $_POST['search'] ?? '' ) ) );

    $all_albums = get_posts( [
        'post_type'      => 'rs_gallery_album',
        'post_status'    => [ 'publish', 'draft' ],
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ] );

    $counts = [
        'all'     => 0,
        'publish' => 0,
        'draft'   => 0,
    ];

    $galleries = [];
    foreach ( $all_albums as $album ) {
        $counts['all']++;
        if ( $album->post_status === 'publish' ) {
            $counts['publish']++;
        } else {
            $counts['draft']++;
        }

        if ( in_array( $status, [ 'publish', 'draft' ], true ) && $album->post_status !== $status ) {
            continue;
        }

        $payload = radm_format_event_gallery_payload( $album );

        if ( $search !== '' ) {
            $haystack = strtolower( $payload['event_name'] . ' ' . $payload['date_fmt'] . ' ' . $payload['date_raw'] );
            if ( strpos( $haystack, $search ) === false ) {
                continue;
            }
        }

        $galleries[] = $payload;
    }

    usort( $galleries, function ( $a, $b ) {
        return (int) ( $b['sort_ts'] ?? 0 ) <=> (int) ( $a['sort_ts'] ?? 0 );
    } );

    wp_send_json_success( [
        'galleries' => $galleries,
        'total'     => count( $galleries ),
        'counts'    => $counts,
    ] );
}

/**
 * 2. SAVE (CREATE / UPDATE) EVENT GALLERY WITH MULTIPLE PHOTO UPLOADS
 */
add_action( 'wp_ajax_radm_save_event_gallery', 'radm_ajax_save_event_gallery' );
function radm_ajax_save_event_gallery(): void {
    radm_ajax_auth( 'gallery' );

    $gallery_id   = absint( $_POST['gallery_id'] ?? 0 );
    $event_name   = sanitize_text_field( wp_unslash( $_POST['event_name'] ?? '' ) );
    $event_date   = sanitize_text_field( wp_unslash( $_POST['event_date'] ?? '' ) );
    $status       = sanitize_key( $_POST['status'] ?? 'publish' );
    $cover_att_id = absint( $_POST['cover_attachment_id'] ?? 0 );
    $cover_new_ix = isset( $_POST['cover_new_index'] ) && $_POST['cover_new_index'] !== '' ? intval( $_POST['cover_new_index'] ) : -1;

    if ( ! in_array( $status, [ 'publish', 'draft' ], true ) ) {
        $status = 'publish';
    }
    if ( empty( $event_name ) ) {
        wp_send_json_error( [ 'message' => 'Event Name is required.' ], 400 );
    }
    if ( empty( $event_date ) ) {
        wp_send_json_error( [ 'message' => 'Event Date is required.' ], 400 );
    }
    if ( $gallery_id > 0 && get_post_type( $gallery_id ) !== 'rs_gallery_album' ) {
        wp_send_json_error( [ 'message' => 'Gallery not found.' ], 404 );
    }

    $post_data = [
        'post_title'  => $event_name,
        'post_type'   => 'rs_gallery_album',
        'post_status' => $status,
    ];

    if ( $gallery_id > 0 ) {
        $post_data['ID'] = $gallery_id;
        $saved_id = wp_update_post( $post_data, true );
    } else {
        $post_data['post_author'] = get_current_user_id();
        $saved_id = wp_insert_post( $post_data, true );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => is_wp_error( $saved_id ) ? $saved_id->get_error_message() : 'Failed to save gallery.' ], 500 );
    }
    $saved_id = (int) $saved_id;

    // Collect retained attachment IDs & legacy ry_gallery IDs
    $kept_att_raw = $_POST['kept_attachment_ids'] ?? null;
    $photo_ids    = [];
    if ( $gallery_id > 0 ) {
        if ( $kept_att_raw !== null ) {
            $decoded = is_array( $kept_att_raw ) ? $kept_att_raw : ( json_decode( stripslashes( (string) $kept_att_raw ), true ) ?: [] );
            $photo_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $decoded ) ) ) );
        } else {
            foreach ( radm_resolve_album_photos( $saved_id ) as $existing_p ) {
                if ( ! empty( $existing_p['attachment_id'] ) ) {
                    $photo_ids[] = (int) $existing_p['attachment_id'];
                }
            }
        }
    }

    // Add newly selected Media Library attachment IDs
    $lib_raw = $_POST['library_attachment_ids'] ?? '[]';
    $lib_ids = is_array( $lib_raw ) ? $lib_raw : ( json_decode( stripslashes( (string) $lib_raw ), true ) ?: [] );
    foreach ( (array) $lib_ids as $lid ) {
        $lid = absint( $lid );
        if ( $lid > 0 && ! in_array( $lid, $photo_ids, true ) ) {
            $photo_ids[] = $lid;
        }
    }

    // Handle multiple uploaded photo files ($_FILES['photos'] or single $_FILES['photo'])
    $new_uploaded_ids = [];
    if ( ! empty( $_FILES['photos'] ) && ! empty( $_FILES['photos']['name'] ) ) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $names     = (array) $_FILES['photos']['name'];
        $types     = (array) $_FILES['photos']['type'];
        $tmp_names = (array) $_FILES['photos']['tmp_name'];
        $errors    = (array) $_FILES['photos']['error'];
        $sizes     = (array) $_FILES['photos']['size'];

        foreach ( $names as $idx => $fname ) {
            if ( empty( $fname ) || empty( $tmp_names[ $idx ] ) ) {
                continue;
            }
            $_FILES['_radm_single_photo'] = [
                'name'     => $fname,
                'type'     => $types[ $idx ] ?? '',
                'tmp_name' => $tmp_names[ $idx ],
                'error'    => $errors[ $idx ] ?? 0,
                'size'     => $sizes[ $idx ] ?? 0,
            ];
            $att_id = media_handle_upload( '_radm_single_photo', $saved_id );
            if ( ! is_wp_error( $att_id ) && $att_id > 0 ) {
                $att_id = (int) $att_id;
                $new_uploaded_ids[] = $att_id;
                if ( ! in_array( $att_id, $photo_ids, true ) ) {
                    $photo_ids[] = $att_id;
                }
            }
        }
        unset( $_FILES['_radm_single_photo'] );
    }

    // Detach removed direct child attachments so deleted items do not reappear
    if ( $gallery_id > 0 ) {
        $direct_children = get_posts( [
            'post_type'      => 'attachment',
            'post_mime_type' => 'image',
            'post_parent'    => $saved_id,
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ] );
        foreach ( $direct_children as $dc_id ) {
            if ( ! in_array( (int) $dc_id, $photo_ids, true ) ) {
                wp_update_post( [ 'ID' => (int) $dc_id, 'post_parent' => 0 ] );
            }
        }

        // Handle removed legacy ry_gallery links
        if ( isset( $_POST['kept_ry_ids'] ) ) {
            $kept_ry_raw = $_POST['kept_ry_ids'];
            $kept_ry_ids = array_map( 'intval', (array) ( is_array( $kept_ry_raw ) ? $kept_ry_raw : ( json_decode( stripslashes( (string) $kept_ry_raw ), true ) ?: [] ) ) );
            $linked_ry = get_posts( [
                'post_type'      => 'ry_gallery',
                'post_status'    => [ 'publish', 'draft', 'pending', 'private' ],
                'posts_per_page' => -1,
                'meta_query'     => [
                    'relation' => 'OR',
                    [ 'key' => '_ry_gallery_album_id', 'value' => $saved_id, 'compare' => '=' ],
                    [ 'key' => '_ry_gallery_album_ids', 'value' => '"' . $saved_id . '"', 'compare' => 'LIKE' ],
                    [ 'key' => '_ry_gallery_album_ids', 'value' => '[' . $saved_id . ',', 'compare' => 'LIKE' ],
                    [ 'key' => '_ry_gallery_album_ids', 'value' => ',' . $saved_id . ',', 'compare' => 'LIKE' ],
                    [ 'key' => '_ry_gallery_album_ids', 'value' => ',' . $saved_id . ']', 'compare' => 'LIKE' ],
                    [ 'key' => '_ry_gallery_album_ids', 'value' => '[' . $saved_id . ']', 'compare' => '=' ],
                ],
            ] );
            foreach ( $linked_ry as $lry ) {
                if ( ! in_array( (int) $lry->ID, $kept_ry_ids, true ) ) {
                    $ry_att = (int) get_post_thumbnail_id( $lry->ID );
                    if ( $ry_att > 0 && in_array( $ry_att, $photo_ids, true ) ) {
                        continue;
                    }
                    $raw_aids = get_post_meta( $lry->ID, '_ry_gallery_album_ids', true );
                    $aids = array_map( 'intval', (array) ( is_array( $raw_aids ) ? $raw_aids : ( json_decode( (string) $raw_aids, true ) ?: [] ) ) );
                    $primary = (int) get_post_meta( $lry->ID, '_ry_gallery_album_id', true );
                    if ( $primary > 0 && ! in_array( $primary, $aids, true ) ) {
                        $aids[] = $primary;
                    }
                    $rem = array_values( array_diff( array_unique( array_filter( $aids ) ), [ $saved_id ] ) );
                    if ( empty( $rem ) ) {
                        wp_delete_post( $lry->ID, true );
                    } else {
                        update_post_meta( $lry->ID, '_ry_gallery_album_id', $rem[0] );
                        update_post_meta( $lry->ID, '_ry_gallery_album_ids', wp_json_encode( $rem ) );
                    }
                }
            }
        }
    }

    $photo_ids = array_values( array_unique( array_filter( array_map( 'intval', $photo_ids ) ) ) );

    // Save Event Name & Date + Photos meta (no categories, no description)
    update_post_meta( $saved_id, '_rs_album_date', $event_date );
    update_post_meta( $saved_id, '_rs_album_photos', wp_json_encode( $photo_ids ) );

    // Resolve chosen cover photo (existing ID or newly uploaded index)
    if ( $cover_new_ix >= 0 && isset( $new_uploaded_ids[ $cover_new_ix ] ) ) {
        $cover_att_id = (int) $new_uploaded_ids[ $cover_new_ix ];
    }
    if ( $cover_att_id > 0 && in_array( $cover_att_id, $photo_ids, true ) ) {
        set_post_thumbnail( $saved_id, $cover_att_id );
    } elseif ( ! empty( $photo_ids ) ) {
        set_post_thumbnail( $saved_id, $photo_ids[0] );
    } else {
        delete_post_thumbnail( $saved_id );
    }

    $saved_post = get_post( $saved_id );
    $payload    = $saved_post ? radm_format_event_gallery_payload( $saved_post ) : [ 'id' => $saved_id ];

    wp_send_json_success( [
        'gallery' => $payload,
        'message' => $gallery_id > 0 ? 'Gallery updated successfully.' : 'Gallery created and published successfully!',
    ] );
}

/**
 * 3. DELETE INDIVIDUAL PHOTO FROM AN EVENT GALLERY
 */
add_action( 'wp_ajax_radm_delete_gallery_photo', 'radm_ajax_delete_gallery_photo' );
function radm_ajax_delete_gallery_photo(): void {
    radm_ajax_auth( 'gallery' );

    $gallery_id    = absint( $_POST['gallery_id'] ?? 0 );
    $attachment_id = absint( $_POST['attachment_id'] ?? 0 );
    $ry_gallery_id = absint( $_POST['ry_gallery_id'] ?? 0 );

    if ( ! $gallery_id || get_post_type( $gallery_id ) !== 'rs_gallery_album' ) {
        wp_send_json_error( [ 'message' => 'Invalid gallery ID.' ], 400 );
    }
    if ( ! $attachment_id && ! $ry_gallery_id ) {
        wp_send_json_error( [ 'message' => 'Invalid photo identifier.' ], 400 );
    }

    if ( $attachment_id > 0 ) {
        $photos_raw = get_post_meta( $gallery_id, '_rs_album_photos', true );
        $photo_ids  = [];
        if ( is_string( $photos_raw ) && ! empty( $photos_raw ) ) {
            $photo_ids = ( $photos_raw[0] === '[' )
                ? ( json_decode( $photos_raw, true ) ?: [] )
                : array_filter( array_map( 'intval', explode( ',', $photos_raw ) ) );
        } elseif ( is_array( $photos_raw ) ) {
            $photo_ids = $photos_raw;
        }
        $photo_ids = array_values( array_diff( array_map( 'intval', $photo_ids ), [ $attachment_id ] ) );
        update_post_meta( $gallery_id, '_rs_album_photos', wp_json_encode( $photo_ids ) );

        if ( (int) wp_get_post_parent_id( $attachment_id ) === $gallery_id ) {
            wp_update_post( [ 'ID' => $attachment_id, 'post_parent' => 0 ] );
        }
    }

    // Also unlink any legacy ry_gallery post referencing this photo in this album
    if ( $ry_gallery_id > 0 && get_post_type( $ry_gallery_id ) === 'ry_gallery' ) {
        $raw_aids  = get_post_meta( $ry_gallery_id, '_ry_gallery_album_ids', true );
        $aids      = array_map( 'intval', (array) ( is_array( $raw_aids ) ? $raw_aids : ( json_decode( (string) $raw_aids, true ) ?: [] ) ) );
        $primary   = (int) get_post_meta( $ry_gallery_id, '_ry_gallery_album_id', true );
        if ( $primary > 0 && ! in_array( $primary, $aids, true ) ) {
            $aids[] = $primary;
        }
        $rem = array_values( array_diff( array_unique( array_filter( $aids ) ), [ $gallery_id ] ) );
        if ( empty( $rem ) ) {
            wp_delete_post( $ry_gallery_id, true );
        } else {
            update_post_meta( $ry_gallery_id, '_ry_gallery_album_id', $rem[0] );
            update_post_meta( $ry_gallery_id, '_ry_gallery_album_ids', wp_json_encode( $rem ) );
        }
    }

    // Reassign cover if deleted photo was cover
    $remaining_photos = radm_resolve_album_photos( $gallery_id );
    $cur_cover        = (int) get_post_thumbnail_id( $gallery_id );
    if ( $attachment_id > 0 && $cur_cover === $attachment_id ) {
        if ( ! empty( $remaining_photos ) && ! empty( $remaining_photos[0]['attachment_id'] ) ) {
            set_post_thumbnail( $gallery_id, (int) $remaining_photos[0]['attachment_id'] );
        } else {
            delete_post_thumbnail( $gallery_id );
        }
    }

    $gallery_post = get_post( $gallery_id );
    wp_send_json_success( [
        'gallery' => $gallery_post ? radm_format_event_gallery_payload( $gallery_post ) : null,
        'message' => 'Photo removed from gallery.',
    ] );
}

/**
 * 3b. DELETE ENTIRE EVENT GALLERY (with linked sole-album items cleanup)
 */
add_action( 'wp_ajax_radm_delete_gallery_album', 'radm_ajax_delete_gallery_album' );
function radm_ajax_delete_gallery_album(): void {
    radm_ajax_auth( 'gallery' );

    $album_id = absint( $_POST['album_id'] ?? 0 );
    if ( ! $album_id || get_post_type( $album_id ) !== 'rs_gallery_album' ) {
        wp_send_json_error( [ 'message' => 'Invalid gallery ID.' ], 400 );
    }

    $linked_items = get_posts( [
        'post_type'      => 'ry_gallery',
        'post_status'    => [ 'publish', 'draft', 'pending', 'private' ],
        'posts_per_page' => -1,
        'meta_query'     => [
            'relation' => 'OR',
            [ 'key' => '_ry_gallery_album_id', 'value' => $album_id, 'compare' => '=' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => '"' . $album_id . '"', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => '[' . $album_id . ',', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => ',' . $album_id . ',', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => ',' . $album_id . ']', 'compare' => 'LIKE' ],
            [ 'key' => '_ry_gallery_album_ids', 'value' => '[' . $album_id . ']', 'compare' => '=' ],
        ],
    ] );

    $removed_items = 0;
    foreach ( $linked_items as $item ) {
        $raw_aids = get_post_meta( $item->ID, '_ry_gallery_album_ids', true );
        $aids     = [];
        if ( ! empty( $raw_aids ) ) {
            $decoded = is_array( $raw_aids ) ? $raw_aids : ( json_decode( (string) $raw_aids, true ) ?: [] );
            $aids    = array_map( 'intval', (array) $decoded );
        }
        $primary = (int) get_post_meta( $item->ID, '_ry_gallery_album_id', true );
        if ( $primary > 0 && ! in_array( $primary, $aids, true ) ) {
            $aids[] = $primary;
        }
        $remaining = array_values( array_diff( array_unique( array_filter( $aids ) ), [ (int) $album_id ] ) );

        if ( empty( $remaining ) ) {
            wp_delete_post( $item->ID, true );
            $removed_items++;
        } else {
            update_post_meta( $item->ID, '_ry_gallery_album_id', $remaining[0] );
            update_post_meta( $item->ID, '_ry_gallery_album_ids', wp_json_encode( $remaining ) );
        }
    }

    $deleted = wp_delete_post( $album_id, true );
    if ( ! $deleted ) {
        wp_send_json_error( [ 'message' => 'Failed to delete gallery.' ], 500 );
    }

    wp_send_json_success( [
        'album_id'      => $album_id,
        'removed_items' => $removed_items,
        'message'       => 'Gallery deleted successfully.',
    ] );
}

/**
 * 4. TOGGLE EVENT GALLERY STATUS (Publish <-> Draft)
 */
add_action( 'wp_ajax_radm_toggle_event_gallery_status', 'radm_ajax_toggle_event_gallery_status' );
function radm_ajax_toggle_event_gallery_status(): void {
    radm_ajax_auth( 'gallery' );

    $gallery_id = absint( $_POST['gallery_id'] ?? 0 );
    if ( ! $gallery_id || get_post_type( $gallery_id ) !== 'rs_gallery_album' ) {
        wp_send_json_error( [ 'message' => 'Invalid gallery ID.' ], 400 );
    }

    $current_status = get_post_status( $gallery_id );
    $new_status     = ( $current_status === 'publish' ) ? 'draft' : 'publish';

    wp_update_post( [
        'ID'          => $gallery_id,
        'post_status' => $new_status,
    ] );

    wp_send_json_success( [
        'id'         => $gallery_id,
        'new_status' => $new_status,
        'message'    => 'Gallery status updated to ' . ( $new_status === 'publish' ? 'Published' : 'Draft' ) . '.',
    ] );
}

// ─────────────────────────────────────────────────────────────────────────────
// 10. ROLES & MODULE ACCESS MANAGEMENT
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Get all staff users with their roles, module access tags, and center scopes
 */
add_action( 'wp_ajax_radm_get_staff_users', 'radm_ajax_get_staff_users' );
function radm_ajax_get_staff_users(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $all_modules        = radm_get_all_modules();
    $assignable_modules = radm_get_assignable_modules();
    $all_centers        = radm_get_all_centers();
    $users = get_users( [ 'orderby' => 'display_name', 'order' => 'ASC' ] );

    $all_roles   = radm_get_all_roles();
    $role_labels = [];
    $all_roles_ui = [];
    foreach ( $all_roles as $rk => $rinfo ) {
        $role_labels[ $rk ] = $rinfo['name'];
        $rinfo['assignable_modules'] = ( $rk === 'administrator' )
            ? array_keys( $assignable_modules )
            : radm_collapse_module_keys( (array) ( $rinfo['modules'] ?? [] ) );
        $all_roles_ui[ $rk ] = $rinfo;
    }

    $items = [];
    foreach ( $users as $u ) {
        $perms = radm_get_user_module_permissions( $u->ID );
        $role_key = ! empty( $u->roles ) ? $u->roles[0] : 'subscriber';
        $raw_mods = (array) ( $perms['modules'] ?? [] );
        $collapsed_mods = ! empty( $perms['is_super_admin'] )
            ? array_keys( $assignable_modules )
            : radm_collapse_module_keys( $raw_mods );

        $mod_items = [];
        foreach ( $collapsed_mods as $opt_key ) {
            if ( isset( $assignable_modules[ $opt_key ] ) ) {
                $mod_items[] = [
                    'key'   => $opt_key,
                    'label' => $assignable_modules[ $opt_key ]['label'],
                ];
            }
        }

        $items[] = [
            'id'              => (int) $u->ID,
            'name'            => $u->display_name ?: $u->user_login,
            'username'        => $u->user_login,
            'email'           => $u->user_email,
            'role'            => $role_key,
            'role_label'      => $role_labels[ $role_key ] ?? ucfirst( str_replace( [ 'radm_', '_' ], [ '', ' ' ], $role_key ) ),
            'is_super_admin'  => ! empty( $perms['is_super_admin'] ),
            'modules'         => $collapsed_mods,
            'module_items'    => $mod_items,
            'restrict_center' => ! empty( $perms['restrict_center'] ),
            'centers'         => $perms['centers'] ?? [],
            'is_self'         => ( (int) $u->ID === (int) get_current_user_id() ),
            'registered_fmt'  => date( 'M d, Y', strtotime( $u->user_registered ) ),
        ];
    }

    wp_send_json_success( [
        'users'              => $items,
        'all_modules'        => $all_modules,
        'assignable_modules' => $assignable_modules,
        'all_centers'        => $all_centers,
        'roles'              => $role_labels,
        'all_roles'          => $all_roles_ui,
        'custom_roles'       => get_option( 'radm_custom_roles', [] ),
    ] );
}

/**
 * Get single user module & role access
 */
add_action( 'wp_ajax_radm_get_user_access', 'radm_ajax_get_user_access' );
function radm_ajax_get_user_access(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $user_id = absint( $_POST['user_id'] ?? 0 );
    $user = get_userdata( $user_id );
    if ( ! $user ) {
        wp_send_json_error( [ 'message' => 'User not found.' ], 404 );
    }

    $perms = radm_get_user_module_permissions( $user_id );
    $role_key = ! empty( $user->roles ) ? $user->roles[0] : 'subscriber';

    wp_send_json_success( [
        'id'                 => $user->ID,
        'name'               => $user->display_name ?: $user->user_login,
        'email'              => $user->user_email,
        'role'               => $role_key,
        'is_super_admin'     => in_array( 'administrator', $user->roles, true ),
        'modules'            => in_array( 'administrator', $user->roles, true ) ? array_keys( radm_get_assignable_modules() ) : radm_collapse_module_keys( (array) ( $perms['modules'] ?? [] ) ),
        'restrict_center'    => ! empty( $perms['restrict_center'] ),
        'centers'            => $perms['centers'] ?? [],
        'all_modules'        => radm_get_all_modules(),
        'assignable_modules' => radm_get_assignable_modules(),
        'all_centers'        => radm_get_all_centers(),
    ] );
}

/**
 * Save user role, accessible modules (multi-select), and center restriction
 */
add_action( 'wp_ajax_radm_save_user_access', 'radm_ajax_save_user_access' );
function radm_ajax_save_user_access(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $user_id = absint( $_POST['user_id'] ?? 0 );
    $user = get_userdata( $user_id );
    if ( ! $user ) {
        wp_send_json_error( [ 'message' => 'User not found.' ], 404 );
    }

    // Role update
    $new_role = sanitize_text_field( $_POST['role'] ?? '' );
    if ( $new_role && $new_role !== ( ! empty( $user->roles ) ? $user->roles[0] : '' ) ) {
        // Prevent demoting yourself if only admin
        if ( $user_id === get_current_user_id() && $new_role !== 'administrator' ) {
            wp_send_json_error( [ 'message' => 'You cannot demote yourself from Super Admin.' ], 400 );
        }
        $user->set_role( $new_role );
    }

    // Accessible Modules Multi-Select parsing (expands combined options like 'registrations_forms')
    $raw_modules = $_POST['modules'] ?? [];
    if ( is_string( $raw_modules ) ) {
        $raw_modules = json_decode( stripslashes( $raw_modules ), true ) ?: [];
    }
    $modules = radm_expand_module_keys( (array) $raw_modules );

    // Center Restriction parsing
    $restrict_center = ! empty( $_POST['restrict_center'] );
    $raw_centers = $_POST['centers'] ?? [];
    if ( is_string( $raw_centers ) ) {
        $raw_centers = json_decode( stripslashes( $raw_centers ), true ) ?: [];
    }
    $centers = array_map( 'sanitize_text_field', (array) $raw_centers );

    // Save to user meta
    update_user_meta( $user_id, '_radm_allowed_modules', $modules );
    update_user_meta( $user_id, '_radm_custom_modules_set', 1 );
    update_user_meta( $user_id, '_radm_restrict_center', $restrict_center ? 1 : 0 );
    update_user_meta( $user_id, '_radm_assigned_centers', $centers );

    wp_send_json_success( [
        'message' => 'Module access and role permissions updated successfully for ' . ( $user->display_name ?: $user->user_login ) . '.',
        'user_id' => $user_id,
        'modules' => $modules,
        'restrict_center' => $restrict_center,
        'centers' => $centers,
    ] );
}

/**
 * Quick Create New Staff User with direct module & role assignment
 */
add_action( 'wp_ajax_radm_create_staff_user', 'radm_ajax_create_staff_user' );
function radm_ajax_create_staff_user(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $name         = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
    $email        = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    $raw_username = trim( (string) wp_unslash( $_POST['username'] ?? '' ) );
    $username     = sanitize_user( $raw_username, true );
    $password     = (string) wp_unslash( $_POST['password'] ?? '' );
    $role         = sanitize_key( wp_unslash( $_POST['role'] ?? 'radm_admin' ) );

    if ( ! $name || ! $email ) {
        wp_send_json_error( [ 'message' => 'Full Name and Email Address are compulsory.' ], 400 );
    }
    if ( ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => 'Please provide a valid email address.' ], 400 );
    }
    if ( email_exists( $email ) ) {
        wp_send_json_error( [ 'message' => 'A user with this email address already exists.' ], 400 );
    }

    if ( empty( $raw_username ) ) {
        wp_send_json_error( [ 'message' => 'Username is compulsory. Please provide a username.' ], 400 );
    }
    if ( $username !== $raw_username || preg_match( '/\s/', $raw_username ) || ! validate_username( $username ) ) {
        wp_send_json_error( [ 'message' => 'Username contains invalid characters or spaces. Use letters, numbers, dots, hyphens, and underscores only.' ], 400 );
    }
    if ( username_exists( $username ) ) {
        wp_send_json_error( [ 'message' => "The username '{$username}' is already taken. Please choose another." ], 400 );
    }

    if ( empty( $password ) ) {
        wp_send_json_error( [ 'message' => 'Password is compulsory. Please provide a secure password.' ], 400 );
    }
    if ( strlen( $password ) < 6 ) {
        wp_send_json_error( [ 'message' => 'Password must be at least 6 characters long.' ], 400 );
    }

    if ( ! get_role( $role ) ) {
        wp_send_json_error( [ 'message' => 'Selected role does not exist.' ], 400 );
    }

    $user_id = wp_create_user( $username, $password, $email );
    if ( is_wp_error( $user_id ) ) {
        wp_send_json_error( [ 'message' => $user_id->get_error_message() ], 400 );
    }

    wp_update_user( [
        'ID'           => $user_id,
        'display_name' => $name,
        'role'         => $role,
    ] );

    // Modules Multi-Select: only save user-level override if modules were explicitly sent
    $has_explicit_modules = isset( $_POST['modules'] );
    $modules = [];
    if ( $has_explicit_modules ) {
        $raw_modules = $_POST['modules'];
        if ( is_string( $raw_modules ) ) {
            $raw_modules = json_decode( stripslashes( $raw_modules ), true ) ?: [];
        }
        $modules = radm_expand_module_keys( (array) $raw_modules );
        update_user_meta( $user_id, '_radm_allowed_modules', $modules );
        update_user_meta( $user_id, '_radm_custom_modules_set', 1 );
    } else {
        delete_user_meta( $user_id, '_radm_allowed_modules' );
        delete_user_meta( $user_id, '_radm_custom_modules_set' );
    }

    $restrict_center = ! empty( $_POST['restrict_center'] );
    $raw_centers = $_POST['centers'] ?? [];
    if ( is_string( $raw_centers ) ) {
        $raw_centers = json_decode( stripslashes( $raw_centers ), true ) ?: [];
    }
    $centers = array_map( 'sanitize_text_field', (array) $raw_centers );

    update_user_meta( $user_id, '_radm_restrict_center', $restrict_center ? 1 : 0 );
    update_user_meta( $user_id, '_radm_assigned_centers', $centers );

    wp_send_json_success( [
        'message'  => "Staff user '{$name}' created successfully!",
        'user_id'  => $user_id,
        'username' => $username,
    ] );
}

/**
 * Delete staff user
 */
add_action( 'wp_ajax_radm_delete_staff_user', 'radm_ajax_delete_staff_user' );
function radm_ajax_delete_staff_user(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $user_id = absint( $_POST['user_id'] ?? 0 );
    if ( ! $user_id ) {
        wp_send_json_error( [ 'message' => 'Invalid user ID.' ], 400 );
    }

    if ( $user_id === get_current_user_id() ) {
        wp_send_json_error( [ 'message' => 'You cannot delete your own account.' ], 400 );
    }

    $user = get_userdata( $user_id );
    if ( ! $user ) {
        wp_send_json_error( [ 'message' => 'User not found.' ], 404 );
    }

    // Require user deletion functions if not already loaded
    require_once ABSPATH . 'wp-admin/includes/user.php';

    $deleted = wp_delete_user( $user_id, get_current_user_id() );
    if ( ! $deleted ) {
        wp_send_json_error( [ 'message' => 'Failed to delete user.' ], 500 );
    }

    wp_send_json_success( [
        'message' => "User '{$user->display_name}' has been deleted successfully.",
        'user_id' => $user_id,
    ] );
}

/**
 * Super Admin Reset Password for any Staff User
 */
add_action( 'wp_ajax_radm_admin_reset_user_password', 'radm_ajax_admin_reset_user_password' );
function radm_ajax_admin_reset_user_password(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $target_user_id = absint( $_POST['user_id'] ?? 0 );
    $new_pass       = (string) wp_unslash( $_POST['new_password'] ?? '' );
    $confirm_pass   = (string) wp_unslash( $_POST['confirm_password'] ?? '' );

    if ( ! $target_user_id ) {
        wp_send_json_error( [ 'message' => 'Invalid user ID.' ], 400 );
    }

    $target_user = get_userdata( $target_user_id );
    if ( ! $target_user ) {
        wp_send_json_error( [ 'message' => 'User not found.' ], 404 );
    }

    if ( empty( $new_pass ) || empty( $confirm_pass ) ) {
        wp_send_json_error( [ 'message' => 'New password and confirmation are compulsory.' ], 400 );
    }

    if ( strlen( $new_pass ) < 6 ) {
        wp_send_json_error( [ 'message' => 'Password must be at least 6 characters long.' ], 400 );
    }

    if ( $new_pass !== $confirm_pass ) {
        wp_send_json_error( [ 'message' => 'New password and confirmation do not match.' ], 400 );
    }

    wp_set_password( $new_pass, $target_user_id );

    // Invalidate stale sessions for target user so they must log in with new credentials
    if ( class_exists( 'WP_Session_Tokens' ) ) {
        $sessions = WP_Session_Tokens::get_instance( $target_user_id );
        $sessions->destroy_all();
    }

    // If Super Admin reset their own password, refresh auth cookie to keep active session
    if ( $target_user_id === get_current_user_id() ) {
        wp_set_current_user( $target_user_id );
        wp_set_auth_cookie( $target_user_id, true );
    }

    wp_send_json_success( [
        'message' => 'Password for ' . esc_html( $target_user->display_name ?: $target_user->user_login ) . ' has been reset successfully!',
    ] );
}

/**
 * Self-Service Change Password for logged-in user (Settings page)
 */
add_action( 'wp_ajax_radm_change_own_password', 'radm_ajax_change_own_password' );
function radm_ajax_change_own_password(): void {
    radm_ajax_auth( 'settings' );
    $user_id = get_current_user_id();
    if ( ! $user_id ) {
        wp_send_json_error( [ 'message' => 'You must be logged in to change your password.' ], 401 );
    }

    $current_pass = (string) wp_unslash( $_POST['current_password'] ?? '' );
    $new_pass     = (string) wp_unslash( $_POST['new_password'] ?? '' );
    $confirm_pass = (string) wp_unslash( $_POST['confirm_password'] ?? '' );

    if ( empty( $current_pass ) || empty( $new_pass ) || empty( $confirm_pass ) ) {
        wp_send_json_error( [ 'message' => 'All password fields are compulsory.' ], 400 );
    }

    $user = get_userdata( $user_id );
    if ( ! $user || ! wp_check_password( $current_pass, $user->user_pass, $user_id ) ) {
        wp_send_json_error( [ 'message' => 'The current password you entered is incorrect.' ], 400 );
    }

    if ( strlen( $new_pass ) < 6 ) {
        wp_send_json_error( [ 'message' => 'New password must be at least 6 characters long.' ], 400 );
    }

    if ( $new_pass !== $confirm_pass ) {
        wp_send_json_error( [ 'message' => 'New password and confirmation do not match.' ], 400 );
    }

    wp_set_password( $new_pass, $user_id );

    // Keep the current user logged in smoothly
    wp_set_current_user( $user_id );
    wp_set_auth_cookie( $user_id, true );

    wp_send_json_success( [
        'message' => 'Your password has been changed successfully! Your session remains active.',
    ] );
}

/**
 * Create Custom Role with attached access rights & optional center scope
 */
add_action( 'wp_ajax_radm_create_custom_role', 'radm_ajax_create_custom_role' );
function radm_ajax_create_custom_role(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $role_name = sanitize_text_field( $_POST['role_name'] ?? '' );
    $role_slug = sanitize_key( $_POST['role_slug'] ?? '' );

    if ( empty( $role_name ) ) {
        wp_send_json_error( [ 'message' => 'Role name is compulsory.' ], 400 );
    }

    if ( empty( $role_slug ) ) {
        $clean_slug = sanitize_title( str_replace( ' ', '_', strtolower( $role_name ) ) );
        $role_slug  = 'radm_' . $clean_slug;
    } else {
        if ( strpos( $role_slug, 'radm_' ) !== 0 ) {
            $role_slug = 'radm_' . $role_slug;
        }
    }

    // Ensure role does not collide with existing or reserved roles
    $reserved = [ 'administrator', 'editor', 'author', 'contributor', 'subscriber' ];
    if ( in_array( $role_slug, $reserved, true ) || get_role( $role_slug ) ) {
        wp_send_json_error( [ 'message' => "Role key '{$role_slug}' already exists. Please choose a different name or slug." ], 400 );
    }

    // Parse attached module access rights (expands combined options cleanly)
    $raw_modules = $_POST['modules'] ?? [];
    if ( is_string( $raw_modules ) ) {
        $raw_modules = json_decode( stripslashes( $raw_modules ), true ) ?: [];
    }
    $modules = radm_expand_module_keys( (array) $raw_modules );
    if ( empty( $modules ) ) {
        wp_send_json_error( [ 'message' => 'Please select at least one module.' ], 400 );
    }

    // Parse center restriction
    $restrict_center = ! empty( $_POST['restrict_center'] );
    $raw_centers = $_POST['centers'] ?? [];
    if ( is_string( $raw_centers ) ) {
        $raw_centers = json_decode( stripslashes( $raw_centers ), true ) ?: [];
    }
    $centers = array_map( 'sanitize_text_field', (array) $raw_centers );

    // Capabilities based on attached modules
    $caps = [
        'read'         => true,
        'upload_files' => (
            in_array( 'gallery', $modules, true )
            || in_array( 'announcements', $modules, true )
            || in_array( 'pages', $modules, true )
            || in_array( 'centers', $modules, true )
            || in_array( 'news', $modules, true )
        ),
    ];
    if ( in_array( 'registrations', $modules, true ) || in_array( 'form-groups', $modules, true ) ) {
        $caps['manage_ry_registrations'] = true;
    }
    if ( in_array( 'pages', $modules, true ) || in_array( 'news', $modules, true ) || in_array( 'centers', $modules, true ) ) {
        $caps['edit_posts'] = true;
        $caps['edit_pages'] = true;
        $caps['edit_others_posts'] = true;
        $caps['edit_others_pages'] = true;
    }

    // Register with WordPress
    $added = add_role( $role_slug, $role_name, $caps );
    if ( ! $added ) {
        wp_send_json_error( [ 'message' => 'Failed to create WordPress role.' ], 500 );
    }

    // Persist in radm_custom_roles option
    $custom_roles = get_option( 'radm_custom_roles', [] );
    if ( ! is_array( $custom_roles ) ) { $custom_roles = []; }
    $custom_roles[ $role_slug ] = [
        'key'             => $role_slug,
        'name'            => $role_name,
        'modules'         => $modules,
        'restrict_center' => $restrict_center,
        'centers'         => $centers,
        'created_at'      => current_time( 'mysql' ),
    ];
    update_option( 'radm_custom_roles', $custom_roles );

    // Also persist in radm_role_permissions
    $role_perms = get_option( 'radm_role_permissions', [] );
    if ( ! is_array( $role_perms ) ) { $role_perms = []; }
    $role_perms[ $role_slug ] = [
        'modules'         => $modules,
        'restrict_center' => $restrict_center,
        'centers'         => $centers,
    ];
    update_option( 'radm_role_permissions', $role_perms );

    wp_send_json_success( [
        'message' => "Custom role '{$role_name}' created successfully with " . count( $modules ) . ' module access rights!',
        'role'    => [
            'key'             => $role_slug,
            'name'            => $role_name,
            'modules'         => $modules,
            'restrict_center' => $restrict_center,
            'centers'         => $centers,
        ],
    ] );
}

/**
 * Delete Custom Role
 */
add_action( 'wp_ajax_radm_delete_custom_role', 'radm_ajax_delete_custom_role' );
function radm_ajax_delete_custom_role(): void {
    radm_ajax_auth( 'roles' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Super Admin permission required.' ], 403 );
    }

    $role_slug = sanitize_key( $_POST['role_slug'] ?? '' );
    $built_in = [ 'administrator', 'radm_admin', 'radm_gallery', 'radm_center_admin', 'subscriber', 'editor', 'author', 'contributor' ];
    if ( in_array( $role_slug, $built_in, true ) ) {
        wp_send_json_error( [ 'message' => 'Default system roles cannot be deleted.' ], 400 );
    }

    // Reassign existing users with this role to subscriber
    $users_with_role = get_users( [ 'role' => $role_slug ] );
    foreach ( $users_with_role as $u ) {
        $u->set_role( 'subscriber' );
    }

    // Remove from WordPress
    remove_role( $role_slug );

    // Remove from custom roles option & role permissions
    $custom_roles = get_option( 'radm_custom_roles', [] );
    if ( isset( $custom_roles[ $role_slug ] ) ) {
        unset( $custom_roles[ $role_slug ] );
        update_option( 'radm_custom_roles', $custom_roles );
    }

    $role_perms = get_option( 'radm_role_permissions', [] );
    if ( isset( $role_perms[ $role_slug ] ) ) {
        unset( $role_perms[ $role_slug ] );
        update_option( 'radm_role_permissions', $role_perms );
    }

    wp_send_json_success( [
        'message' => "Custom role '{$role_slug}' deleted successfully.",
        'role_slug' => $role_slug,
    ] );
}

/**
 * Save Organization Settings (Name, Logo, Contact Email)
 */
add_action( 'wp_ajax_radm_save_org_settings', 'radm_ajax_save_org_settings' );
function radm_ajax_save_org_settings(): void {
    radm_ajax_auth( 'settings' );

    $org_name      = sanitize_text_field( $_POST['org_name'] ?? '' );
    $org_logo      = esc_url_raw( $_POST['org_logo'] ?? '' );
    $contact_email = sanitize_email( $_POST['contact_email'] ?? '' );

    if ( empty( $org_name ) ) {
        wp_send_json_error( [ 'message' => 'Organization name is required.' ], 400 );
    }
    if ( empty( $contact_email ) || ! is_email( $contact_email ) ) {
        wp_send_json_error( [ 'message' => 'A valid contact email is required.' ], 400 );
    }

    update_option( 'blogname', $org_name );
    update_option( 'radm_org_name', $org_name );
    if ( ! empty( $org_logo ) ) {
        update_option( 'radm_org_logo', $org_logo );
    }
    update_option( 'admin_email', $contact_email );
    update_option( 'radm_contact_email', $contact_email );

    wp_send_json_success( [
        'message'       => 'Organization settings saved successfully!',
        'org_name'      => $org_name,
        'org_logo'      => $org_logo,
        'contact_email' => $contact_email,
    ] );
}

/**
 * Get all Centers
 */
add_action( 'wp_ajax_radm_get_centers', 'radm_ajax_get_centers' );
function radm_ajax_get_centers(): void {
    radm_ajax_auth( 'settings' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized.' ], 403 );
    }

    $centers = radm_get_centers_list();
    wp_send_json_success( [
        'centers' => $centers,
    ] );
}

/**
 * Save or Create Center
 */
add_action( 'wp_ajax_radm_save_center', 'radm_ajax_save_center' );
function radm_ajax_save_center(): void {
    radm_ajax_auth( 'settings' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized.' ], 403 );
    }

    $center_id = sanitize_key( $_POST['center_id'] ?? '' );
    $name      = sanitize_text_field( $_POST['name'] ?? '' );
    $location  = sanitize_text_field( $_POST['location'] ?? 'Bangalore' );
    $status    = sanitize_key( $_POST['status'] ?? 'active' );

    if ( empty( $name ) ) {
        wp_send_json_error( [ 'message' => 'Center name is required.' ], 400 );
    }

    $cpt_status = ( $status === 'active' ) ? 'publish' : 'draft';

    if ( ! empty( $center_id ) && is_numeric( $center_id ) ) {
        // Update existing rs_center post in WordPress
        wp_update_post( [
            'ID'          => (int) $center_id,
            'post_title'  => $name,
            'post_status' => $cpt_status,
        ] );
        update_post_meta( (int) $center_id, 'area', $location );
    } else {
        // Create new rs_center post in WordPress
        $new_id = wp_insert_post( [
            'post_type'   => 'rs_center',
            'post_title'  => $name,
            'post_status' => $cpt_status,
        ] );
        if ( $new_id && ! is_wp_error( $new_id ) ) {
            update_post_meta( $new_id, 'area', $location );
            $center_id = (string) $new_id;
        } else {
            $center_id = 'center-' . uniqid();
        }
    }

    $centers = radm_get_centers_list();
    update_option( 'radm_centers_list', $centers );

    wp_send_json_success( [
        'message' => ! empty( $_POST['center_id'] ) ? 'Center updated successfully!' : 'New center added successfully!',
        'center'  => [
            'id'       => $center_id,
            'name'     => $name,
            'location' => $location,
            'status'   => $status,
        ],
        'centers' => $centers,
    ] );
}

/**
 * Delete Center
 */
add_action( 'wp_ajax_radm_delete_center', 'radm_ajax_delete_center' );
function radm_ajax_delete_center(): void {
    radm_ajax_auth( 'settings' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Unauthorized.' ], 403 );
    }

    $center_id = sanitize_key( $_POST['center_id'] ?? '' );
    if ( empty( $center_id ) ) {
        wp_send_json_error( [ 'message' => 'Invalid center ID.' ], 400 );
    }

    $deleted_name = '';
    if ( is_numeric( $center_id ) ) {
        $p = get_post( (int) $center_id );
        if ( $p ) {
            $deleted_name = $p->post_title;
            wp_trash_post( (int) $center_id );
        }
    }

    $centers = radm_get_centers_list();
    $new_centers = [];
    foreach ( $centers as $c ) {
        if ( (string) $c['id'] === (string) $center_id ) {
            if ( ! $deleted_name ) {
                $deleted_name = $c['name'];
            }
        } else {
            $new_centers[] = $c;
        }
    }

    update_option( 'radm_centers_list', $new_centers );

    wp_send_json_success( [
        'message'   => "Center '{$deleted_name}' deleted successfully.",
        'center_id' => $center_id,
        'centers'   => $new_centers,
    ] );
}










/**
 * Contact form handler
 */
add_action('wp_ajax_radm_submit_contact', 'radm_ajax_submit_contact');
add_action('wp_ajax_nopriv_radm_submit_contact', 'radm_ajax_submit_contact');
function radm_ajax_submit_contact(): void {
    if ( isset( $_POST['radm_contact_nonce'] ) ) {
        wp_verify_nonce( sanitize_text_field( $_POST['radm_contact_nonce'] ), 'radm_contact_nonce' );
    }

    $name    = sanitize_text_field( $_POST['name'] ?? '' );
    $email   = sanitize_email( $_POST['email'] ?? '' );
    $phone   = sanitize_text_field( $_POST['phone'] ?? '' );
    $topic   = sanitize_text_field( $_POST['topic'] ?? '' );
    $subject = sanitize_text_field( $_POST['subject'] ?? '' );
    $message = sanitize_textarea_field( $_POST['message'] ?? '' );
    $center  = sanitize_text_field( $_POST['center'] ?? '' );

    if ( empty( $center ) && ! empty( $subject ) ) {
        if ( preg_match( '/Enquiry for (.+)$/i', $subject, $m ) ) {
            $center = trim( $m[1] );
        }
    }

    if ( ! $name || ! $email || ! $message ) {
        wp_send_json_error( [ 'message' => 'Please fill all required fields.' ], 400 );
    }

    $admin_email = get_option('radm_contact_email');
    if ( empty($admin_email) ) {
        $admin_email = get_option('admin_email');
    }

    $email_subject = "New Contact Form Submission: " . ($subject ? $subject : 'General Inquiry');
    $email_body    = "You have received a new message from the contact form.\n\n";
    $email_body   .= "Name: $name\n";
    $email_body   .= "Email: $email\n";
    $email_body   .= "Phone: $phone\n";
    if ( $center ) {
        $email_body .= "Center: $center\n";
    }
    if ( $topic ) {
        $email_body .= "Topic: $topic\n";
    }
    $email_body   .= "Subject: $subject\n\n";
    $email_body   .= "Message:\n$message\n";

    $headers = [ 'Reply-To: ' . $name . ' <' . $email . '>' ];

    // Insert into database as rs_inquiry post type
    $post_id = wp_insert_post([
        'post_title'   => sanitize_text_field($name . ' - ' . ($subject ?: 'Contact Inquiry')),
        'post_content' => "Name: " . sanitize_text_field($name) . "\n" .
                          "Email: " . sanitize_email($email) . "\n" .
                          "Phone: " . sanitize_text_field($phone) . "\n" .
                          ($center ? "Center: " . sanitize_text_field($center) . "\n" : "") .
                          ($topic ? "Topic: " . sanitize_text_field($topic) . "\n" : "") .
                          "Subject: " . sanitize_text_field($subject) . "\n\n" .
                          "Message:\n" . sanitize_textarea_field($message),
        'post_status'  => 'publish',
        'post_type'    => 'rs_inquiry',
        'meta_input'   => [
            'inquiry_name'      => sanitize_text_field($name),
            'inquiry_email'     => sanitize_email($email),
            'inquiry_phone'     => sanitize_text_field($phone),
            'inquiry_subject'   => sanitize_text_field($subject),
            'inquiry_topic'     => sanitize_text_field($topic),
            'inquiry_center'    => sanitize_text_field($center),
            '_rs_student_name'  => sanitize_text_field($name),
            '_rs_student_email' => sanitize_email($email),
            '_rs_student_phone' => sanitize_text_field($phone),
            '_rs_topic'         => sanitize_text_field($topic),
            '_rs_subject'       => sanitize_text_field($subject),
            '_rs_center'        => sanitize_text_field($center),
            '_rs_activity'      => '',
        ]
    ]);

    $sent = wp_mail( $admin_email, $email_subject, $email_body, $headers );

    if ( $post_id || $sent ) {
        wp_send_json_success( [ 'message' => 'Thank you for reaching out. We will get back to you soon.', 'inquiry_id' => $post_id ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to send message. Please try again later.' ], 500 );
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// CONTENT PAGES IN-PORTAL MANAGEMENT (Centers, Activities, Posts, Inquiries)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Helper: Build ACF/legacy `programs` repeater entries from Yoga Programs + Offered Activities.
 */
function radm_build_center_programs_repeater( array $yoga_programs_clean, array $clean_acts ): array {
    $prog_repeater   = [];
    $seen_prog_names = [];

    if ( ! empty( $yoga_programs_clean ) ) {
        foreach ( $yoga_programs_clean as $yp ) {
            $pname    = $yp['program_name'];
            $batches  = $yp['batches'] ?? [];
            $days_arr = [];
            $time_arr = [];
            foreach ( $batches as $b ) {
                $days_arr[] = $b['batch_name'] . ' (' . $b['days_label'] . ')';
                $by_day     = [];
                foreach ( $b['day_timings'] ?? [] as $day_timing ) {
                    $d = $day_timing['day'] ?? '';
                    $s = $day_timing['start_time'] ?? '';
                    $e = $day_timing['end_time'] ?? '';
                    if ( $d && $s && $e ) {
                        $by_day[ $d ][] = $s . ' – ' . $e;
                    }
                }
                if ( ! empty( $by_day ) ) {
                    $batch_times = [];
                    foreach ( $by_day as $d => $slots ) {
                        $batch_times[] = $d . ': ' . implode( ', ', $slots );
                    }
                    $time_str = implode( '; ', $batch_times );
                } elseif ( ! empty( $b['time_slots'] ) && is_array( $b['time_slots'] ) ) {
                    $slot_strs = [];
                    foreach ( $b['time_slots'] as $ts ) {
                        if ( ! empty( $ts['start_time'] ) && ! empty( $ts['end_time'] ) ) {
                            $slot_strs[] = $ts['start_time'] . ' – ' . $ts['end_time'];
                        }
                    }
                    $time_str = $slot_strs ? implode( ', ', $slot_strs ) : ( $b['start_time'] . ' – ' . $b['end_time'] );
                } else {
                    $time_str = $b['start_time'] . ' – ' . $b['end_time'];
                }
                $time_arr[] = $b['batch_name'] . ': ' . $time_str;
            }
            $prog_repeater[] = [
                'program_name' => $pname,
                'badge'        => count( $batches ) . ' Batch' . ( count( $batches ) !== 1 ? 'es' : '' ),
                'days'         => implode( ', ', $days_arr ),
                'timings'      => implode( ' | ', $time_arr ),
                'dates'        => 'Ongoing Admissions',
                'desc'         => 'Certified instruction in ' . $pname,
            ];
            $seen_prog_names[ strtolower( $pname ) ] = true;
        }
    }

    foreach ( $clean_acts as $act_name ) {
        if ( isset( $seen_prog_names[ strtolower( $act_name ) ] ) ) {
            continue;
        }
        $prog_repeater[] = [
            'program_name' => $act_name,
            'badge'        => 'Regular Batch',
            'days'         => 'Monday–Saturday',
            'timings'      => 'Morning & Evening Batches',
            'dates'        => 'Ongoing Admissions',
            'desc'         => 'Certified instruction in ' . $act_name,
        ];
    }

    return $prog_repeater;
}

// ── Save Center Batches & Operating Hours Only (Batch & Timing Management) ───
add_action( 'wp_ajax_radm_save_center_batches', 'radm_ajax_save_center_batches' );
function radm_ajax_save_center_batches(): void {
    radm_ajax_auth( [ 'centers', 'pages' ] );

    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || ! in_array( get_post_type( $post_id ), [ 'rs_center', 'center' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Invalid center selected.' ], 400 );
    }

    $has_op_json    = isset( $_POST['operating_hours_json'] );
    $op_hours_clean = $has_op_json ? radm_sanitize_operating_hours( $_POST['operating_hours_json'] ) : null;
    if ( is_wp_error( $op_hours_clean ) ) {
        wp_send_json_error( [ 'message' => $op_hours_clean->get_error_message() ], 400 );
    }

    $has_prog_json       = isset( $_POST['yoga_programs_json'] );
    $yoga_programs_clean = $has_prog_json ? radm_sanitize_yoga_programs( $_POST['yoga_programs_json'] ) : [];
    if ( is_wp_error( $yoga_programs_clean ) ) {
        wp_send_json_error( [ 'message' => $yoga_programs_clean->get_error_message() ], 400 );
    }

    if ( $has_op_json && is_array( $op_hours_clean ) ) {
        $hours = radm_build_operating_hours_summary( $op_hours_clean );
        update_post_meta( $post_id, 'hours', $hours );
        update_post_meta( $post_id, '_ry_operating_hours', $op_hours_clean );
        if ( function_exists( 'update_field' ) ) {
            update_field( 'hours', $hours, $post_id );
        }
    }

    if ( $has_prog_json ) {
        update_post_meta( $post_id, '_ry_yoga_programs', $yoga_programs_clean );
        $clean_acts = get_post_meta( $post_id, '_ry_center_activities', true );
        if ( ! is_array( $clean_acts ) ) {
            $clean_acts = [];
        }
        $old_prog_count = intval( get_post_meta( $post_id, 'programs', true ) );
        for ( $oi = 0; $oi < $old_prog_count; $oi++ ) {
            foreach ( [ 'program_name', 'badge', 'days', 'timings', 'dates', 'desc' ] as $sub_key ) {
                delete_post_meta( $post_id, 'programs_' . $oi . '_' . $sub_key );
            }
        }
        $prog_repeater = radm_build_center_programs_repeater( $yoga_programs_clean, $clean_acts );
        foreach ( $prog_repeater as $idx => $p_item ) {
            update_post_meta( $post_id, 'programs_' . $idx . '_program_name', $p_item['program_name'] );
            update_post_meta( $post_id, 'programs_' . $idx . '_badge',        $p_item['badge'] );
            update_post_meta( $post_id, 'programs_' . $idx . '_days',         $p_item['days'] );
            update_post_meta( $post_id, 'programs_' . $idx . '_timings',      $p_item['timings'] );
            update_post_meta( $post_id, 'programs_' . $idx . '_dates',        $p_item['dates'] );
            update_post_meta( $post_id, 'programs_' . $idx . '_desc',         $p_item['desc'] );
        }
        update_post_meta( $post_id, 'programs', count( $prog_repeater ) );
        if ( function_exists( 'update_field' ) ) {
            update_field( 'programs', $prog_repeater, $post_id );
        }
    }

    wp_send_json_success( [
        'message'       => 'Batches & timings saved successfully!',
        'id'            => $post_id,
        'yoga_programs' => $yoga_programs_clean,
    ] );
}

// ── Save Center (Content Post) ───────────────────────────────────────────────
add_action( 'wp_ajax_radm_save_content_center', 'radm_ajax_save_content_center' );
function radm_ajax_save_content_center(): void {
    radm_ajax_auth( [ 'centers', 'pages' ] );

    $post_id    = absint( $_POST['post_id'] ?? 0 );
    $post_title = sanitize_text_field( $_POST['post_title'] ?? '' );
    if ( empty( $post_title ) ) {
        wp_send_json_error( [ 'message' => 'Center Name is required.' ] );
    }

    $area          = sanitize_text_field( $_POST['area'] ?? '' );
    $zone          = sanitize_text_field( $_POST['zone'] ?? 'South Bengaluru' );
    $phone         = sanitize_text_field( $_POST['phone'] ?? '' );
    $email         = sanitize_email( $_POST['email'] ?? '' );
    $address       = sanitize_textarea_field( $_POST['address'] ?? '' );
    $map_url       = esc_url_raw( $_POST['map_url'] ?? '' );
    $instagram_url = esc_url_raw( $_POST['instagram_url'] ?? '' );
    $facebook_url  = esc_url_raw( $_POST['facebook_url'] ?? '' );
    $linktree_url  = esc_url_raw( $_POST['linktree_url'] ?? '' );
    $image_url     = esc_url_raw( $_POST['image_url'] ?? '' );
    $attachment_id = absint( $_POST['attachment_id'] ?? 0 );
    $post_status   = in_array( $_POST['post_status'] ?? 'publish', [ 'publish', 'draft' ], true ) ? $_POST['post_status'] : 'publish';

    // Validate & sanitize Section 1: Center Operating Hours
    $has_op_json = isset( $_POST['operating_hours_json'] );
    $op_hours_clean = $has_op_json ? radm_sanitize_operating_hours( $_POST['operating_hours_json'] ) : [];
    if ( is_wp_error( $op_hours_clean ) ) {
        wp_send_json_error( [ 'message' => $op_hours_clean->get_error_message() ] );
    }

    // Validate & sanitize Section 2: Yoga Programs & Batch Timings
    $has_prog_json = isset( $_POST['yoga_programs_json'] );
    $yoga_programs_clean = $has_prog_json ? radm_sanitize_yoga_programs( $_POST['yoga_programs_json'] ) : [];
    if ( is_wp_error( $yoga_programs_clean ) ) {
        wp_send_json_error( [ 'message' => $yoga_programs_clean->get_error_message() ] );
    }

    $hours = $has_op_json
        ? radm_build_operating_hours_summary( $op_hours_clean )
        : sanitize_text_field( $_POST['hours'] ?? '' );

    $existing_type = $post_id > 0 ? get_post_type( $post_id ) : '';
    $post_data = [
        'post_title'   => $post_title,
        'post_content' => $address,
        'post_status'  => $post_status,
        'post_type'    => in_array( $existing_type, [ 'rs_center', 'center' ], true ) ? $existing_type : 'rs_center',
    ];

    if ( $post_id > 0 ) {
        $post_data['ID'] = $post_id;
        $saved_id = wp_update_post( $post_data );
    } else {
        $saved_id = wp_insert_post( $post_data );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => 'Failed to save center.' ] );
    }

    // Save Meta Fields
    update_post_meta( $saved_id, 'area', $area );
    update_post_meta( $saved_id, 'zone', $zone );
    update_post_meta( $saved_id, 'phone', $phone );
    update_post_meta( $saved_id, 'email', $email );
    update_post_meta( $saved_id, 'hours', $hours );
    if ( $has_op_json ) {
        update_post_meta( $saved_id, '_ry_operating_hours', $op_hours_clean );
    }
    if ( $has_prog_json ) {
        update_post_meta( $saved_id, '_ry_yoga_programs', $yoga_programs_clean );
    }
    update_post_meta( $saved_id, 'address', $address );
    update_post_meta( $saved_id, 'map_url', $map_url );
    update_post_meta( $saved_id, 'instagram_url', $instagram_url );
    update_post_meta( $saved_id, 'facebook_url', $facebook_url );
    update_post_meta( $saved_id, 'linktree_url', $linktree_url );

    if ( $image_url ) {
        update_post_meta( $saved_id, '_ry_image_url', $image_url );
    } else {
        delete_post_meta( $saved_id, '_ry_image_url' );
    }
    if ( $attachment_id > 0 ) {
        set_post_thumbnail( $saved_id, $attachment_id );
    } elseif ( ! $image_url ) {
        delete_post_thumbnail( $saved_id );
    }

    // Process and Save Offered Activities
    $raw_acts = $_POST['activities'] ?? [];
    $clean_acts = [];
    if ( is_array( $raw_acts ) ) {
        foreach ( $raw_acts as $act ) {
            $act_clean = sanitize_text_field( $act );
            if ( $act_clean ) {
                $clean_acts[] = $act_clean;
            }
        }
    }
    $clean_acts = array_values( array_unique( $clean_acts ) );
    update_post_meta( $saved_id, '_ry_center_activities', $clean_acts );

    // Clean stale repeater meta keys before writing current programs
    $old_prog_count = intval( get_post_meta( $saved_id, 'programs', true ) );
    for ( $oi = 0; $oi < $old_prog_count; $oi++ ) {
        foreach ( [ 'program_name', 'badge', 'days', 'timings', 'dates', 'desc' ] as $sub_key ) {
            delete_post_meta( $saved_id, 'programs_' . $oi . '_' . $sub_key );
        }
    }

    // Build repeater structure from Yoga Programs + Offered Activities so public pages & filters stay in sync
    $prog_repeater = radm_build_center_programs_repeater( $yoga_programs_clean, $clean_acts );

    foreach ( $prog_repeater as $idx => $p_item ) {
        update_post_meta( $saved_id, 'programs_' . $idx . '_program_name', $p_item['program_name'] );
        update_post_meta( $saved_id, 'programs_' . $idx . '_badge',        $p_item['badge'] );
        update_post_meta( $saved_id, 'programs_' . $idx . '_days',         $p_item['days'] );
        update_post_meta( $saved_id, 'programs_' . $idx . '_timings',      $p_item['timings'] );
        update_post_meta( $saved_id, 'programs_' . $idx . '_dates',        $p_item['dates'] );
        update_post_meta( $saved_id, 'programs_' . $idx . '_desc',         $p_item['desc'] );
    }
    update_post_meta( $saved_id, 'programs', count( $prog_repeater ) );

    // Also update ACF fields if ACF is installed
    if ( function_exists( 'update_field' ) ) {
        update_field( 'area', $area, $saved_id );
        update_field( 'zone', $zone, $saved_id );
        update_field( 'phone', $phone, $saved_id );
        update_field( 'email', $email, $saved_id );
        update_field( 'hours', $hours, $saved_id );
        update_field( 'address', $address, $saved_id );
        update_field( 'map_url', $map_url, $saved_id );
        update_field( 'programs', $prog_repeater, $saved_id );
    }

    // Bidirectional sync: ensure selected activities also list this center
    if ( ! empty( $clean_acts ) ) {
        $center_title_clean = $post_title . ' Center';
        foreach ( $clean_acts as $act_name ) {
            $act_post = get_page_by_title( $act_name, OBJECT, [ 'activity', 'rs_activity' ] );
            if ( $act_post ) {
                $cur_centers = get_post_meta( $act_post->ID, 'centers_text', true ) ?: ( get_post_meta( $act_post->ID, 'centers', true ) ?: '' );
                if ( $cur_centers && strpos( $cur_centers, 'all' ) === false && strpos( $cur_centers, $post_title ) === false ) {
                    $new_centers = trim( $cur_centers . ', ' . $center_title_clean, ', ' );
                    update_post_meta( $act_post->ID, 'centers_text', $new_centers );
                    update_post_meta( $act_post->ID, 'centers', $new_centers );
                }
            }
        }
    }

    update_option( 'radm_centers_list', radm_get_centers_list() );

    wp_send_json_success( [
        'message' => 'Center saved successfully!',
        'id'      => $saved_id,
    ] );
}

// ── Delete Center (Content Post) ─────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_content_center', 'radm_ajax_delete_content_center' );
function radm_ajax_delete_content_center(): void {
    radm_ajax_auth( [ 'centers', 'pages' ] );
    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || ! in_array( get_post_type( $post_id ), [ 'rs_center', 'center' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Invalid center ID.' ] );
    }
    $res = wp_trash_post( $post_id );
    if ( $res ) {
        update_option( 'radm_centers_list', radm_get_centers_list() );
        wp_send_json_success( [ 'message' => 'Center removed successfully.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to remove center.' ] );
    }
}

// ── Save Activity ────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_save_activity', 'radm_ajax_save_activity' );
function radm_ajax_save_activity(): void {
    radm_ajax_auth( 'pages' );

    $post_id    = absint( $_POST['post_id'] ?? 0 );
    $post_title = sanitize_text_field( $_POST['post_title'] ?? '' );
    if ( empty( $post_title ) ) {
        wp_send_json_error( [ 'message' => 'Activity Name is required.' ] );
    }

    $category_id      = absint( $_POST['category_id'] ?? 0 );
    $badge            = sanitize_text_field( $_POST['badge'] ?? 'Regular Batch' );
    $content          = sanitize_textarea_field( $_POST['content'] ?? '' );
    $batches_text     = sanitize_text_field( $_POST['batches_text'] ?? '' );
    $duration_text    = sanitize_text_field( $_POST['duration_text'] ?? '' );
    $frequency_text   = sanitize_text_field( $_POST['frequency_text'] ?? '' );
    $eligibility_text = sanitize_text_field( $_POST['eligibility_text'] ?? '' );
    $age_group        = sanitize_text_field( $_POST['age_group'] ?? '' );
    $centers_text     = sanitize_text_field( $_POST['centers_text'] ?? '' );
    $image_url        = esc_url_raw( $_POST['image_url'] ?? '' );
    $attachment_id    = absint( $_POST['attachment_id'] ?? 0 );
    $post_status      = in_array( $_POST['post_status'] ?? 'publish', [ 'publish', 'draft' ], true ) ? $_POST['post_status'] : 'publish';

    $existing_type = $post_id > 0 ? get_post_type( $post_id ) : '';
    $post_data = [
        'post_title'   => $post_title,
        'post_content' => $content,
        'post_status'  => $post_status,
        'post_type'    => in_array( $existing_type, [ 'activity', 'rs_activity' ], true ) ? $existing_type : 'activity',
    ];

    if ( $post_id > 0 ) {
        $post_data['ID'] = $post_id;
        $saved_id = wp_update_post( $post_data );
    } else {
        $saved_id = wp_insert_post( $post_data );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => 'Failed to save activity.' ] );
    }

    if ( $category_id > 0 ) {
        wp_set_object_terms( $saved_id, [ $category_id ], 'activity_category' );
    }

    $registration_open = isset( $_POST['registration_open'] ) ? ( ! empty( $_POST['registration_open'] ) ? 1 : 0 ) : 1;

    update_post_meta( $saved_id, 'badge', $badge );
    update_post_meta( $saved_id, 'batches_text', $batches_text );
    update_post_meta( $saved_id, 'batches', $batches_text );
    update_post_meta( $saved_id, 'duration_text', $duration_text );
    update_post_meta( $saved_id, 'duration', $duration_text );
    update_post_meta( $saved_id, 'frequency_text', $frequency_text );
    update_post_meta( $saved_id, 'frequency', $frequency_text );
    update_post_meta( $saved_id, 'eligibility_text', $eligibility_text );
    update_post_meta( $saved_id, 'eligibility', $eligibility_text );
    update_post_meta( $saved_id, 'age_group', $age_group );
    update_post_meta( $saved_id, 'centers_text', $centers_text );
    update_post_meta( $saved_id, 'centers', $centers_text );
    update_post_meta( $saved_id, '_ry_registration_open', $registration_open );

    if ( $image_url ) {
        update_post_meta( $saved_id, '_ry_image_url', $image_url );
    } else {
        delete_post_meta( $saved_id, '_ry_image_url' );
    }
    if ( $attachment_id > 0 ) {
        set_post_thumbnail( $saved_id, $attachment_id );
    } elseif ( ! $image_url ) {
        delete_post_thumbnail( $saved_id );
    }

    if ( function_exists( 'update_field' ) ) {
        update_field( 'badge', $badge, $saved_id );
        update_field( 'batches_text', $batches_text, $saved_id );
        update_field( 'batches', $batches_text, $saved_id );
        update_field( 'duration_text', $duration_text, $saved_id );
        update_field( 'duration', $duration_text, $saved_id );
        update_field( 'frequency_text', $frequency_text, $saved_id );
        update_field( 'frequency', $frequency_text, $saved_id );
        update_field( 'eligibility_text', $eligibility_text, $saved_id );
        update_field( 'eligibility', $eligibility_text, $saved_id );
        update_field( 'centers_text', $centers_text, $saved_id );
        update_field( 'centers', $centers_text, $saved_id );
    }

    wp_send_json_success( [
        'message' => 'Activity saved successfully!',
        'id'      => $saved_id,
    ] );
}

// ── Toggle Activity Registration Open/Closed ────────────────────────────────
add_action( 'wp_ajax_radm_toggle_activity_registration', 'radm_ajax_toggle_activity_registration' );
function radm_ajax_toggle_activity_registration(): void {
    radm_ajax_auth( 'pages' );
    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id ) {
        wp_send_json_error( [ 'message' => 'Invalid activity ID.' ] );
    }

    $current = get_post_meta( $post_id, '_ry_registration_open', true );
    $new_val = ( $current === '0' || $current === 0 ) ? 1 : 0;
    update_post_meta( $post_id, '_ry_registration_open', $new_val );

    wp_send_json_success( [
        'id'      => $post_id,
        'open'    => $new_val,
        'label'   => $new_val ? 'Open' : 'Closed',
        'message' => 'Registration is now ' . ( $new_val ? 'Open' : 'Closed' ) . ' for this activity.',
    ] );
}

// ── Delete Activity ──────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_activity', 'radm_ajax_delete_activity' );
function radm_ajax_delete_activity(): void {
    radm_ajax_auth( 'pages' );
    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || ( get_post_type( $post_id ) !== 'activity' && get_post_type( $post_id ) !== 'rs_activity' ) ) {
        wp_send_json_error( [ 'message' => 'Invalid activity ID.' ] );
    }
    $res = wp_trash_post( $post_id );
    if ( $res ) {
        wp_send_json_success( [ 'message' => 'Activity removed successfully.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to remove activity.' ] );
    }
}

// ── Save News Article (Post) ─────────────────────────────────────────────────
add_action( 'wp_ajax_radm_save_post', 'radm_ajax_save_post' );
function radm_ajax_save_post(): void {
    radm_ajax_auth( [ 'news', 'pages' ] );

    $post_id    = absint( $_POST['post_id'] ?? 0 );
    $post_title = sanitize_text_field( $_POST['post_title'] ?? '' );
    if ( empty( $post_title ) ) {
        wp_send_json_error( [ 'message' => 'Article Title is required.' ] );
    }

    $content       = wp_kses_post( $_POST['content'] ?? '' );
    $excerpt       = sanitize_textarea_field( $_POST['excerpt'] ?? '' );
    $attachment_id = absint( $_POST['attachment_id'] ?? 0 );
    $image_url     = esc_url_raw( $_POST['image_url'] ?? '' );
    $post_status   = in_array( $_POST['post_status'] ?? 'publish', [ 'publish', 'draft' ], true ) ? $_POST['post_status'] : 'publish';

    $post_data = [
        'post_title'   => $post_title,
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'post_status'  => $post_status,
        'post_type'    => 'post',
    ];

    if ( $post_id > 0 ) {
        $post_data['ID'] = $post_id;
        $saved_id = wp_update_post( $post_data );
    } else {
        $saved_id = wp_insert_post( $post_data );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => 'Failed to save article.' ] );
    }

    if ( $attachment_id > 0 ) {
        set_post_thumbnail( $saved_id, $attachment_id );
    } elseif ( ! $image_url ) {
        delete_post_thumbnail( $saved_id );
    }
    if ( $image_url ) {
        update_post_meta( $saved_id, '_ry_image_url', $image_url );
    } else {
        delete_post_meta( $saved_id, '_ry_image_url' );
    }

    wp_send_json_success( [
        'message' => 'Article saved successfully!',
        'id'      => $saved_id,
    ] );
}

// ── Delete News Article ──────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_post', 'radm_ajax_delete_post' );
function radm_ajax_delete_post(): void {
    radm_ajax_auth( [ 'news', 'pages' ] );
    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || get_post_type( $post_id ) !== 'post' ) {
        wp_send_json_error( [ 'message' => 'Invalid article ID.' ] );
    }
    $res = wp_trash_post( $post_id );
    if ( $res ) {
        wp_send_json_success( [ 'message' => 'Article removed successfully.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to remove article.' ] );
    }
}

// ── Delete Inquiry ───────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_inquiry', 'radm_ajax_delete_inquiry' );
function radm_ajax_delete_inquiry(): void {
    radm_ajax_auth( 'pages' );
    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || get_post_type( $post_id ) !== 'rs_inquiry' ) {
        wp_send_json_error( [ 'message' => 'Invalid inquiry ID.' ] );
    }
    $res = wp_trash_post( $post_id );
    if ( $res ) {
        wp_send_json_success( [ 'message' => 'Inquiry removed successfully.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to remove inquiry.' ] );
    }
}

// ── Save Content Event (Add / Edit Event directly in portal) ────────────────
add_action( 'wp_ajax_radm_save_content_event', 'radm_ajax_save_content_event' );
function radm_ajax_save_content_event(): void {
    radm_ajax_auth( 'pages' );

    $post_id       = absint( $_POST['post_id'] ?? 0 );
    $post_title    = sanitize_text_field( $_POST['post_title'] ?? '' );
    if ( empty( $post_title ) ) {
        wp_send_json_error( [ 'message' => 'Event Name is required.' ] );
    }

    $event_date    = sanitize_text_field( $_POST['event_date'] ?? '' );
    $raw_start     = sanitize_text_field( $_POST['start_time'] ?? '6:00 AM' );
    $raw_end       = sanitize_text_field( $_POST['end_time'] ?? '8:00 AM' );
    $start_time    = radm_format_time_12h( $raw_start ) ?: '6:00 AM';
    $end_time      = radm_format_time_12h( $raw_end ) ?: '8:00 AM';
    $venue         = sanitize_text_field( $_POST['venue'] ?? 'Rashtrotthana Central' );
    $event_cat     = sanitize_text_field( $_POST['event_category'] ?? 'Special Event' );
    $event_mode    = sanitize_text_field( $_POST['event_mode'] ?? 'In-Person' );
    $event_fee     = sanitize_text_field( $_POST['event_fee'] ?? 'Free' );
    $reg_open      = isset( $_POST['registration_open'] ) ? ( ! empty( $_POST['registration_open'] ) ? 1 : 0 ) : 1;
    $content       = wp_kses_post( $_POST['content'] ?? '' );

    $req_reg_type  = isset( $_POST['registration_type'] ) ? sanitize_key( (string) $_POST['registration_type'] ) : '';
    $req_reg_link  = trim( (string) ( $_POST['registration_link'] ?? ( $_POST['google_form_url'] ?? '' ) ) );
    if ( $req_reg_type === 'external' ) {
        $checked_url = radm_validate_external_registration_url( $req_reg_link );
        if ( is_wp_error( $checked_url ) ) {
            wp_send_json_error( [ 'message' => $checked_url->get_error_message() ] );
        }
    }
    $image_url     = esc_url_raw( $_POST['image_url'] ?? '' );
    $attachment_id = absint( $_POST['attachment_id'] ?? 0 );
    $post_status   = in_array( $_POST['post_status'] ?? 'publish', [ 'publish', 'draft' ], true ) ? $_POST['post_status'] : 'publish';

    $existing_type = $post_id > 0 ? get_post_type( $post_id ) : '';
    $post_data = [
        'post_title'   => $post_title,
        'post_content' => $content,
        'post_status'  => $post_status,
        'post_type'    => in_array( $existing_type, [ 'event', 'rs_event' ], true ) ? $existing_type : 'event',
    ];

    if ( $post_id > 0 ) {
        $post_data['ID'] = $post_id;
        $saved_id = wp_update_post( $post_data );
    } else {
        $post_data['post_author'] = get_current_user_id();
        $saved_id = wp_insert_post( $post_data );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => 'Failed to save event.' ] );
    }

    update_post_meta( $saved_id, '_ry_event_date', $event_date );
    update_post_meta( $saved_id, 'event_date', $event_date );
    update_post_meta( $saved_id, '_ry_start_time', $start_time );
    update_post_meta( $saved_id, '_ry_end_time', $end_time );
    update_post_meta( $saved_id, 'event_time', $start_time . ' – ' . $end_time );
    update_post_meta( $saved_id, '_ry_venue', $venue );
    update_post_meta( $saved_id, '_ry_event_venue', $venue );
    update_post_meta( $saved_id, 'event_venue_custom', $venue );
    delete_post_meta( $saved_id, 'event_venue' );
    update_post_meta( $saved_id, '_ry_event_category', $event_cat );
    update_post_meta( $saved_id, 'event_category', $event_cat );
    update_post_meta( $saved_id, '_ry_event_mode', $event_mode );
    update_post_meta( $saved_id, 'event_mode', $event_mode );
    update_post_meta( $saved_id, '_ry_event_fee', $event_fee );
    update_post_meta( $saved_id, 'event_fee', $event_fee );
    update_post_meta( $saved_id, '_ry_registration_open', $reg_open );
    update_post_meta( $saved_id, 'registration_status', $reg_open ? 'open' : 'closed' );
    $reg_cfg = radm_save_event_registration_meta( $saved_id, $_POST );
    if ( is_wp_error( $reg_cfg ) ) {
        wp_send_json_error( [ 'message' => $reg_cfg->get_error_message() ] );
    }

    if ( $image_url ) {
        update_post_meta( $saved_id, '_ry_image_url', $image_url );
    } else {
        delete_post_meta( $saved_id, '_ry_image_url' );
    }
    if ( $attachment_id > 0 ) {
        set_post_thumbnail( $saved_id, $attachment_id );
    } elseif ( ! $image_url ) {
        delete_post_thumbnail( $saved_id );
    }

    wp_send_json_success( [
        'message' => 'Event saved successfully!',
        'id'      => $saved_id,
    ] );
}

// ── Save FAQ (Add / Edit FAQ) ────────────────────────────────────────────────
add_action( 'wp_ajax_radm_save_faq', 'radm_ajax_save_faq' );
function radm_ajax_save_faq(): void {
    radm_ajax_auth( 'pages' );
    global $wpdb;

    $post_id    = absint( $_POST['post_id'] ?? 0 );
    $question   = sanitize_text_field( $_POST['post_title'] ?? '' );
    if ( empty( $question ) ) {
        wp_send_json_error( [ 'message' => 'Question is required.' ] );
    }

    $answer      = wp_kses_post( $_POST['content'] ?? '' );
    $menu_order  = absint( $_POST['menu_order'] ?? 0 );
    $post_status = in_array( $_POST['post_status'] ?? 'publish', [ 'publish', 'draft' ], true ) ? $_POST['post_status'] : 'publish';

    $existing_type = $post_id > 0 ? get_post_type( $post_id ) : '';
    $post_data = [
        'post_title'   => $question,
        'post_content' => $answer,
        'menu_order'   => $menu_order,
        'post_status'  => $post_status,
        'post_type'    => in_array( $existing_type, [ 'faq', 'rs_faq' ], true ) ? $existing_type : 'faq',
    ];

    if ( $post_id > 0 ) {
        $post_data['ID'] = $post_id;
        $saved_id = wp_update_post( $post_data );
    } else {
        // Place newly created FAQs at the top of both admin and public lists by default
        if ( $menu_order === 0 ) {
            $wpdb->query(
                "UPDATE {$wpdb->posts}
                 SET menu_order = menu_order + 1
                 WHERE post_type IN ('faq', 'rs_faq')
                 AND post_status != 'trash'"
            );
        }
        $saved_id = wp_insert_post( $post_data );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => 'Failed to save FAQ.' ] );
    }

    wp_send_json_success( [
        'message' => 'FAQ saved successfully!',
        'id'      => $saved_id,
    ] );
}

// ── Delete FAQ ───────────────────────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_faq', 'radm_ajax_delete_faq' );
function radm_ajax_delete_faq(): void {
    radm_ajax_auth( 'pages' );
    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || ! in_array( get_post_type( $post_id ), [ 'faq', 'rs_faq' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Invalid FAQ ID.' ] );
    }
    $res = wp_trash_post( $post_id );
    if ( $res ) {
        wp_send_json_success( [ 'message' => 'FAQ removed successfully.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to remove FAQ.' ] );
    }
}

// ── Direct Image Upload (Custom In-Portal Local File Upload) ─────────────────
add_action( 'wp_ajax_radm_direct_image_upload', 'radm_ajax_direct_image_upload' );
function radm_ajax_direct_image_upload(): void {
    radm_ajax_auth();

    if ( empty( $_FILES['image_file'] ) || empty( $_FILES['image_file']['name'] ) ) {
        wp_send_json_error( [ 'message' => 'No image file was received.' ], 400 );
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $attachment_id = media_handle_upload( 'image_file', 0 );
    if ( is_wp_error( $attachment_id ) ) {
        wp_send_json_error( [ 'message' => 'Upload failed: ' . $attachment_id->get_error_message() ], 400 );
    }

    $url       = wp_get_attachment_url( $attachment_id );
    $thumb     = wp_get_attachment_image_url( $attachment_id, 'medium' ) ?: $url;
    $file_path = get_attached_file( $attachment_id );
    $filename  = $file_path ? basename( $file_path ) : '';

    wp_send_json_success( [
        'attachment_id' => $attachment_id,
        'url'           => $url,
        'thumb_url'     => $thumb,
        'filename'      => $filename,
        'message'       => 'Image uploaded successfully.',
    ] );
}

// ── Query Database Images (Custom In-Portal Media Library Browser) ───────────
add_action( 'wp_ajax_radm_get_db_images', 'radm_ajax_get_db_images' );
function radm_ajax_get_db_images(): void {
    radm_ajax_auth();

    $search    = sanitize_text_field( $_POST['search'] ?? '' );
    $mime_type = sanitize_text_field( $_POST['mime_type'] ?? '' );
    $page      = max( 1, absint( $_POST['page'] ?? 1 ) );
    $per_page  = max( 1, min( 60, absint( $_POST['per_page'] ?? 24 ) ) );

    $query_args = [
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => $per_page,
        'paged'          => $page,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ];

    if ( ! empty( $mime_type ) && $mime_type !== 'all' ) {
        if ( $mime_type === 'image' ) {
            $query_args['post_mime_type'] = 'image';
        } elseif ( $mime_type === 'document' || $mime_type === 'application' ) {
            $query_args['post_mime_type'] = [ 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain', 'text/csv' ];
        } else {
            $query_args['post_mime_type'] = $mime_type;
        }
    }

    if ( ! empty( $search ) ) {
        $query_args['s'] = $search;
    }

    $q = new WP_Query( $query_args );

    $items = [];
    foreach ( $q->posts as $post ) {
        $att_id   = $post->ID;
        $url      = wp_get_attachment_url( $att_id );
        $thumb    = wp_get_attachment_image_url( $att_id, 'thumbnail' ) ?: $url;
        $meta     = wp_get_attachment_metadata( $att_id );
        $file     = get_attached_file( $att_id );
        $filename = $file ? basename( $file ) : ( $post->post_name ?: 'file' );
        $mime     = get_post_mime_type( $att_id );
        $is_img   = strpos( $mime, 'image' ) === 0;
        
        $filesize = '';
        if ( $file && file_exists( $file ) ) {
            $bytes = filesize( $file );
            $filesize = size_format( $bytes, 1 );
        }

        $dims = '';
        if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
            $dims = $meta['width'] . ' × ' . $meta['height'];
        }

        $items[] = [
            'id'         => $att_id,
            'title'      => $post->post_title ?: $filename,
            'filename'   => $filename,
            'url'        => $url,
            'thumb'      => $thumb,
            'dimensions' => $dims,
            'filesize'   => $filesize,
            'mime'       => $mime,
            'is_image'   => $is_img,
            'date'       => get_the_date( 'M j, Y', $post ),
        ];
    }

    wp_send_json_success( [
        'items'       => $items,
        'total'       => (int) $q->found_posts,
        'page'        => $page,
        'per_page'    => $per_page,
        'total_pages' => (int) $q->max_num_pages,
    ] );
}

// ── Check If Attachment is Used Elsewhere ────────────────────────────────────
add_action( 'wp_ajax_radm_check_attachment_usage', 'radm_ajax_check_attachment_usage' );
function radm_ajax_check_attachment_usage(): void {
    radm_ajax_auth();

    $att_id  = absint( $_POST['attachment_id'] ?? 0 );
    $post_id = absint( $_POST['current_post_id'] ?? 0 );

    if ( ! $att_id ) {
        wp_send_json_error( [ 'message' => 'Invalid attachment ID.' ], 400 );
    }

    global $wpdb;

    // 1. Post thumbnail check in wp_postmeta
    $thumb_count = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %d AND post_id != %d",
        $att_id, $post_id
    ) );

    // 2. Postmeta URL check
    $att_url = wp_get_attachment_url( $att_id );
    $meta_url_count = 0;
    if ( $att_url ) {
        $meta_url_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE (meta_value = %s OR meta_value LIKE %s) AND post_id != %d",
            $att_url, '%' . $wpdb->esc_like( basename( $att_url ) ) . '%', $post_id
        ) );
    }

    // 3. Post content check across posts
    $content_count = 0;
    $file_path = get_attached_file( $att_id );
    $filename = $file_path ? basename( $file_path ) : '';
    if ( $filename ) {
        $content_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE %s AND ID != %d AND post_status NOT IN ('trash', 'auto-draft')",
            '%' . $wpdb->esc_like( $filename ) . '%', $post_id
        ) );
    }

    // 4. Site icon or custom logo check
    $is_site_logo = false;
    $site_icon   = (int) get_option( 'site_icon' );
    $custom_logo = (int) get_theme_mod( 'custom_logo' );
    if ( $site_icon === $att_id || $custom_logo === $att_id ) {
        $is_site_logo = true;
    }

    $total_usage = $thumb_count + $meta_url_count + $content_count + ( $is_site_logo ? 1 : 0 );

    wp_send_json_success( [
        'attachment_id' => $att_id,
        'filename'      => $filename,
        'url'           => $att_url,
        'usage_count'   => $total_usage,
        'is_used'       => ( $total_usage > 0 ),
    ] );
}

// ── Delete Attachment Permanently ─────────────────────────────────────────────
add_action( 'wp_ajax_radm_delete_attachment', 'radm_ajax_delete_attachment' );
function radm_ajax_delete_attachment(): void {
    radm_ajax_auth();

    $att_id = absint( $_POST['attachment_id'] ?? 0 );
    if ( ! $att_id || get_post_type( $att_id ) !== 'attachment' ) {
        wp_send_json_error( [ 'message' => 'Invalid attachment ID.' ], 400 );
    }

    $res = wp_delete_attachment( $att_id, true );
    if ( $res ) {
        wp_send_json_success( [ 'message' => 'Unused image file deleted permanently from storage.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Failed to delete attachment.' ], 500 );
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// ANNOUNCEMENTS MODULE AJAX HANDLERS (Protected by 'announcements' RBAC)
// ─────────────────────────────────────────────────────────────────────────────

function radm_announcement_timezone(): DateTimeZone {
    $tz_string = (string) get_option( 'timezone_string', '' );
    $offset    = (float) get_option( 'gmt_offset', 0 );
    if ( $tz_string !== '' || $offset !== 0.0 ) {
        return wp_timezone();
    }
    return new DateTimeZone( 'Asia/Kolkata' );
}

function radm_compute_announcement_status( int $post_id ): string {
    $is_active = get_post_meta( $post_id, '_ra_is_active', true );
    if ( $is_active !== '1' || get_post_status( $post_id ) !== 'publish' ) {
        return 'inactive';
    }

    $tz     = radm_announcement_timezone();
    $now_ts = ( new DateTimeImmutable( 'now', $tz ) )->getTimestamp();

    $start_raw = trim( (string) get_post_meta( $post_id, '_ra_start_datetime', true ) );
    $end_raw   = trim( (string) get_post_meta( $post_id, '_ra_end_datetime', true ) );

    if ( $end_raw !== '' ) {
        $dt_end = date_create_immutable( $end_raw, $tz );
        if ( $dt_end && $now_ts > $dt_end->getTimestamp() ) {
            return 'expired';
        }
    }

    if ( $start_raw !== '' ) {
        $dt_start = date_create_immutable( $start_raw, $tz );
        if ( $dt_start && $now_ts < $dt_start->getTimestamp() ) {
            return 'scheduled';
        }
    }

    return 'active';
}

function radm_format_announcement_payload( WP_Post $post ): array {
    $pid       = $post->ID;
    $poster_id = absint( get_post_meta( $pid, '_ra_poster_id', true ) );
    $poster_url = $poster_id > 0 ? (string) ( wp_get_attachment_image_url( $poster_id, 'large' ) ?: wp_get_attachment_url( $poster_id ) ) : '';
    $poster_thumb = $poster_id > 0 ? (string) ( wp_get_attachment_image_url( $poster_id, 'thumbnail' ) ?: $poster_url ) : '';
    if ( $poster_url === '' ) {
        $poster_url   = trim( (string) get_post_meta( $pid, '_ra_poster_url', true ) );
        $poster_thumb = $poster_url;
    }

    $start_raw = trim( (string) get_post_meta( $pid, '_ra_start_datetime', true ) );
    $end_raw   = trim( (string) get_post_meta( $pid, '_ra_end_datetime', true ) );
    $tz        = radm_announcement_timezone();

    $fmt_dt = function ( string $raw ) use ( $tz ): string {
        if ( $raw === '' ) {
            return 'Always';
        }
        $dt = date_create_immutable( $raw, $tz );
        return $dt ? $dt->format( 'M j, Y · g:i A' ) : $raw;
    };

    $freq = sanitize_key( (string) get_post_meta( $pid, '_ra_frequency', true ) );
    if ( ! in_array( $freq, [ 'session', 'daily', 'once_per_visitor', 'every_visit' ], true ) ) {
        $freq = 'every_visit';
    }

    $event_date = trim( (string) get_post_meta( $pid, '_ra_event_date', true ) );

    return [
        'id'             => (int) $pid,
        'title'          => html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ),
        'description'    => $post->post_content,
        'poster_id'      => $poster_id,
        'poster_url'     => $poster_url,
        'poster_thumb'   => $poster_thumb,
        'event_date'     => $event_date,
        'event_date_fmt' => $event_date !== '' && ( $ts = strtotime( $event_date ) ) ? date_i18n( 'M j, Y', $ts ) : '',
        'event_time'     => trim( (string) get_post_meta( $pid, '_ra_event_time', true ) ),
        'cta_link'       => trim( (string) get_post_meta( $pid, '_ra_cta_link', true ) ),
        'start_datetime' => $start_raw,
        'end_datetime'   => $end_raw,
        'start_fmt'      => $start_raw !== '' ? $fmt_dt( $start_raw ) : 'Immediate',
        'end_fmt'        => $end_raw !== '' ? $fmt_dt( $end_raw ) : 'No End Date',
        'priority'       => (int) get_post_meta( $pid, '_ra_priority', true ),
        'frequency'      => $freq,
        'is_active'      => ( get_post_meta( $pid, '_ra_is_active', true ) === '1' && $post->post_status === 'publish' ),
        'status'         => radm_compute_announcement_status( $pid ),
    ];
}

add_action( 'wp_ajax_radm_get_announcements', 'radm_ajax_get_announcements' );
function radm_ajax_get_announcements(): void {
    radm_ajax_auth( 'announcements' );

    $filter_status = sanitize_key( $_POST['status'] ?? 'all' );
    $search        = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) ) ) );

    $posts = get_posts( [
        'post_type'      => 'rs_announcement',
        'post_status'    => [ 'publish', 'draft' ],
        'posts_per_page' => -1,
        'orderby'        => 'ID',
        'order'          => 'DESC',
    ] );

    $counts = [
        'all'       => 0,
        'active'    => 0,
        'scheduled' => 0,
        'inactive'  => 0,
        'expired'   => 0,
    ];

    $items = [];
    foreach ( $posts as $post ) {
        $payload = radm_format_announcement_payload( $post );
        $st      = $payload['status'];
        $counts['all']++;
        if ( isset( $counts[ $st ] ) ) {
            $counts[ $st ]++;
        }

        if ( $filter_status !== 'all' && $st !== $filter_status ) {
            continue;
        }
        if ( $search !== '' ) {
            $haystack = strtolower( $payload['title'] . ' ' . $payload['description'] . ' ' . $payload['event_date_fmt'] );
            if ( strpos( $haystack, $search ) === false ) {
                continue;
            }
        }
        $items[] = $payload;
    }

    usort( $items, function ( $a, $b ) {
        if ( $a['priority'] !== $b['priority'] ) {
            return $b['priority'] <=> $a['priority'];
        }
        return $b['id'] <=> $a['id'];
    } );

    wp_send_json_success( [
        'announcements' => $items,
        'counts'        => $counts,
    ] );
}

add_action( 'wp_ajax_radm_save_announcement', 'radm_ajax_save_announcement' );
function radm_ajax_save_announcement(): void {
    radm_ajax_auth( 'announcements' );

    $ann_id = absint( $_POST['announcement_id'] ?? 0 );
    $title  = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
    if ( $title === '' ) {
        wp_send_json_error( [ 'message' => 'Announcement Title is required.' ], 400 );
    }

    if ( $ann_id > 0 && get_post_type( $ann_id ) !== 'rs_announcement' ) {
        wp_send_json_error( [ 'message' => 'Announcement not found.' ], 404 );
    }

    $desc       = wp_kses_post( wp_unslash( $_POST['description'] ?? '' ) );
    $poster_id  = absint( $_POST['poster_id'] ?? 0 );
    $poster_url = esc_url_raw( trim( wp_unslash( (string) ( $_POST['poster_url'] ?? '' ) ) ) );
    $event_date = sanitize_text_field( wp_unslash( $_POST['event_date'] ?? '' ) );
    $event_time = sanitize_text_field( wp_unslash( $_POST['event_time'] ?? '' ) );
    $cta_link   = esc_url_raw( trim( wp_unslash( (string) ( $_POST['cta_link'] ?? '' ) ) ) );
    $start_dt   = sanitize_text_field( wp_unslash( $_POST['start_datetime'] ?? '' ) );
    $end_dt     = sanitize_text_field( wp_unslash( $_POST['end_datetime'] ?? '' ) );
    $priority   = max( 0, min( 9999, intval( $_POST['priority'] ?? 10 ) ) );
    $frequency  = sanitize_key( $_POST['frequency'] ?? 'every_visit' );
    $is_active  = ! empty( $_POST['is_active'] ) ? '1' : '0';

    if ( ! in_array( $frequency, [ 'session', 'daily', 'once_per_visitor', 'every_visit' ], true ) ) {
        $frequency = 'every_visit';
    }

    if ( $start_dt !== '' && $end_dt !== '' ) {
        $tz  = radm_announcement_timezone();
        $dt1 = date_create_immutable( $start_dt, $tz );
        $dt2 = date_create_immutable( $end_dt, $tz );
        if ( $dt1 && $dt2 && $dt2->getTimestamp() < $dt1->getTimestamp() ) {
            wp_send_json_error( [ 'message' => 'Display End Date & Time cannot be earlier than Start Date & Time.' ], 400 );
        }
    }

    $post_data = [
        'post_type'    => 'rs_announcement',
        'post_title'   => $title,
        'post_content' => $desc,
        'post_status'  => 'publish',
    ];

    if ( $ann_id > 0 ) {
        $post_data['ID'] = $ann_id;
        $saved_id = wp_update_post( $post_data, true );
    } else {
        $post_data['post_author'] = get_current_user_id();
        $saved_id = wp_insert_post( $post_data, true );
    }

    if ( is_wp_error( $saved_id ) || ! $saved_id ) {
        wp_send_json_error( [ 'message' => 'Failed to save announcement.' ], 500 );
    }
    $saved_id = (int) $saved_id;

    update_post_meta( $saved_id, '_ra_poster_id', $poster_id );
    update_post_meta( $saved_id, '_ra_poster_url', $poster_url );
    update_post_meta( $saved_id, '_ra_event_date', $event_date );
    update_post_meta( $saved_id, '_ra_event_time', $event_time );
    update_post_meta( $saved_id, '_ra_cta_link', $cta_link );
    update_post_meta( $saved_id, '_ra_start_datetime', $start_dt );
    update_post_meta( $saved_id, '_ra_end_datetime', $end_dt );
    update_post_meta( $saved_id, '_ra_priority', $priority );
    update_post_meta( $saved_id, '_ra_frequency', $frequency );
    update_post_meta( $saved_id, '_ra_is_active', $is_active );

    if ( $poster_id > 0 ) {
        set_post_thumbnail( $saved_id, $poster_id );
    } else {
        delete_post_thumbnail( $saved_id );
    }

    $saved_post = get_post( $saved_id );
    wp_send_json_success( [
        'message'      => $ann_id > 0 ? 'Announcement updated successfully!' : 'Announcement created successfully!',
        'announcement' => $saved_post ? radm_format_announcement_payload( $saved_post ) : null,
    ] );
}

add_action( 'wp_ajax_radm_toggle_announcement_status', 'radm_ajax_toggle_announcement_status' );
function radm_ajax_toggle_announcement_status(): void {
    radm_ajax_auth( 'announcements' );

    $ann_id = absint( $_POST['announcement_id'] ?? 0 );
    if ( ! $ann_id || get_post_type( $ann_id ) !== 'rs_announcement' ) {
        wp_send_json_error( [ 'message' => 'Announcement not found.' ], 404 );
    }

    $current = get_post_meta( $ann_id, '_ra_is_active', true );
    $next    = ( $current === '1' ) ? '0' : '1';
    update_post_meta( $ann_id, '_ra_is_active', $next );

    $post = get_post( $ann_id );
    wp_send_json_success( [
        'message'      => $next === '1' ? 'Announcement activated.' : 'Announcement deactivated.',
        'announcement' => $post ? radm_format_announcement_payload( $post ) : null,
    ] );
}

add_action( 'wp_ajax_radm_delete_announcement', 'radm_ajax_delete_announcement' );
function radm_ajax_delete_announcement(): void {
    radm_ajax_auth( 'announcements' );

    $ann_id = absint( $_POST['announcement_id'] ?? 0 );
    if ( ! $ann_id || get_post_type( $ann_id ) !== 'rs_announcement' ) {
        wp_send_json_error( [ 'message' => 'Announcement not found.' ], 404 );
    }

    $deleted = wp_trash_post( $ann_id );
    if ( ! $deleted ) {
        wp_send_json_error( [ 'message' => 'Failed to delete announcement.' ], 500 );
    }

    wp_send_json_success( [ 'message' => 'Announcement deleted successfully.' ] );
}

