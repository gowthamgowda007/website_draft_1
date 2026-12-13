<?php
/**
 * Rashtrotthana Admin Portal — Shared Layout & Permission Helpers
 * Included once via admin-init.php. Safe to call from any page.
 **/

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Returns all available portal modules with metadata
 */
function radm_get_all_modules(): array {
    return [
        'dashboard'     => [
            'slug'   => 'radm-dashboard',
            'label'  => 'Dashboard',
            'icon'   => '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
            'desc'   => 'Overview, quick stats & recent activity',
        ],
        'centers'       => [
            'slug'   => 'radm-centers',
            'label'  => 'Centers',
            'icon'   => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
            'desc'   => 'Centers, operating hours & yoga batches',
        ],
        'registrations' => [
            'slug'   => 'radm-registrations',
            'label'  => 'Registrations',
            'icon'   => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
            'desc'   => 'Participant submissions, statuses & CSV exports',
        ],
        'form-groups'   => [
            'slug'   => 'radm-form-groups',
            'label'  => 'Form Groups',
            'icon'   => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>',
            'desc'   => 'Single registration link with center Google forms',
        ],
        'gallery'       => [
            'slug'   => 'radm-gallery',
            'label'  => 'Gallery',
            'icon'   => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
            'desc'   => 'Event galleries, hero slider & homepage key moments',
        ],
        'announcements' => [
            'slug'   => 'radm-announcements',
            'label'  => 'Announcements',
            'icon'   => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
            'desc'   => 'Homepage promotional pop-ups & scheduled announcements',
        ],
        'news'          => [
            'slug'   => 'radm-news',
            'label'  => 'News & Updates',
            'icon'   => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
            'desc'   => 'News articles & press releases',
        ],
        'whatsapp'      => [
            'slug'   => 'radm-whatsapp',
            'label'  => 'WATI',
            'icon'   => '<path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>',
            'desc'   => 'WhatsApp templates, messaging & broadcasts',
        ],
        'pages'         => [
            'slug'   => 'radm-pages',
            'label'  => 'Content Pages',
            'icon'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>',
            'desc'   => 'Activities, Events, FAQs & Inquiries',
        ],
        'roles'         => [
            'slug'   => 'radm-roles',
            'label'  => 'Roles & Responsibilities',
            'icon'   => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
            'desc'   => 'Staff roles, access permissions & center scopes',
        ],
        'settings'      => [
            'slug'   => 'radm-settings',
            'label'  => 'Settings',
            'icon'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>',
            'desc'   => 'Organization branding & global contact settings',
        ],
    ];
}

/**
 * Returns the assignable module options shown in Roles & Responsibilities.
 * Combines Registrations & Form Groups into one permission option.
 */
function radm_get_assignable_modules(): array {
    return [
        'dashboard'           => [
            'label'   => 'Dashboard',
            'desc'    => 'Overview, quick stats & recent activity',
            'modules' => [ 'dashboard' ],
        ],
        'centers'             => [
            'label'   => 'Centers',
            'desc'    => 'Centers, operating hours & yoga batch timings',
            'modules' => [ 'centers' ],
        ],
        'registrations_forms' => [
            'label'   => 'Registration & Form Groups',
            'desc'    => 'Participant submissions, exports & center form links',
            'modules' => [ 'registrations', 'form-groups' ],
        ],
        'gallery'             => [
            'label'   => 'Gallery',
            'desc'    => 'Event galleries, hero slider & key moments management',
            'modules' => [ 'gallery' ],
        ],
        'announcements'       => [
            'label'   => 'Announcements',
            'desc'    => 'Homepage announcement pop-ups, posters & scheduling',
            'modules' => [ 'announcements' ],
        ],
        'news'                => [
            'label'   => 'News & Updates',
            'desc'    => 'News articles & press releases',
            'modules' => [ 'news' ],
        ],
        'whatsapp'            => [
            'label'   => 'WATI',
            'desc'    => 'WhatsApp templates, messaging & broadcasts',
            'modules' => [ 'whatsapp' ],
        ],
        'pages'               => [
            'label'   => 'Content Pages',
            'desc'    => 'Activities, Events, FAQs & Inquiries',
            'modules' => [ 'pages' ],
        ],
        'settings'            => [
            'label'   => 'Settings',
            'desc'    => 'Organization branding & global contact settings',
            'modules' => [ 'settings' ],
        ],
    ];
}

/**
 * Expand UI assignable module keys (e.g. 'registrations_forms') into underlying portal keys.
 */
function radm_expand_module_keys( array $raw_keys ): array {
    $assignable  = radm_get_assignable_modules();
    $valid_real  = array_keys( radm_get_all_modules() );
    $expanded    = [];

    foreach ( $raw_keys as $rk ) {
        $rk = sanitize_key( (string) $rk );
        if ( $rk === 'roles' || $rk === '' ) {
            continue;
        }
        if ( isset( $assignable[ $rk ] ) ) {
            foreach ( $assignable[ $rk ]['modules'] as $mk ) {
                $expanded[] = $mk;
            }
        } elseif ( in_array( $rk, $valid_real, true ) ) {
            $expanded[] = $rk;
        }
    }

    return array_values( array_unique( $expanded ) );
}

/**
 * Collapse underlying portal module keys into UI assignable option keys.
 */
function radm_collapse_module_keys( array $allowed_keys ): array {
    $assignable = radm_get_assignable_modules();
    $collapsed  = [];
    foreach ( $assignable as $opt_key => $meta ) {
        foreach ( $meta['modules'] as $mk ) {
            if ( in_array( $mk, $allowed_keys, true ) ) {
                $collapsed[] = $opt_key;
                break;
            }
        }
    }
    return array_values( array_unique( $collapsed ) );
}

/**
 * Count posts across one or more post types and statuses.
 */
function radm_count_posts_multi( array $post_types, array $statuses = [ 'publish' ] ): int {
    $total = 0;
    foreach ( $post_types as $pt ) {
        $counts = wp_count_posts( $pt );
        if ( ! $counts ) {
            continue;
        }
        foreach ( $statuses as $st ) {
            if ( isset( $counts->$st ) ) {
                $total += (int) $counts->$st;
            }
        }
    }
    return $total;
}

/**
 * Parse a combined event time string (e.g. "6:00 AM – 8:00 AM") into start/end 12h strings.
 */
function radm_parse_event_time_range( string $time_str ): array {
    $time_str = trim( $time_str );
    if ( $time_str === '' ) {
        return [ 'start' => '', 'end' => '' ];
    }
    $parts = preg_split( '/\s*(?:–|—|-|to)\s*/i', $time_str, 2 );
    $start = isset( $parts[0] ) ? ( radm_format_time_12h( $parts[0] ) ?: trim( $parts[0] ) ) : '';
    $end   = isset( $parts[1] ) ? ( radm_format_time_12h( $parts[1] ) ?: trim( $parts[1] ) ) : '';
    return [ 'start' => $start, 'end' => $end ];
}

/**
 * Returns managed centers list (Settings -> Centers Management & Dropdowns)
 * Dynamically queries the real centers from the database (rs_center / center)
 */
function radm_get_centers_list(): array {
    // 1. Fetch real centers directly from the database CPT (rs_center / center)
    $cpt_centers = get_posts( [
        'post_type'      => [ 'rs_center', 'center' ],
        'post_status'    => [ 'publish', 'draft' ],
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ] );

    if ( ! empty( $cpt_centers ) ) {
        $list = [];
        foreach ( $cpt_centers as $c ) {
            $cid  = (string) $c->ID;
            $name = $c->post_title;
            $loc  = get_post_meta( $c->ID, 'area', true )
                ?: ( get_post_meta( $c->ID, 'center_location', true )
                ?: ( get_post_meta( $c->ID, 'zone', true ) ?: 'Bangalore' ) );

            $status = ( $c->post_status === 'publish' ) ? 'active' : 'inactive';

            $list[] = [
                'id'       => $cid,
                'name'     => $name,
                'location' => $loc,
                'status'   => $status,
            ];
        }

        return $list;
    }

    $saved = get_option( 'radm_centers_list', null );
    if ( is_array( $saved ) && ! empty( $saved ) ) {
        return $saved;
    }

    return [];
}

/**
 * Returns all active centers for dropdowns & restrictions
 */
function radm_get_all_centers(): array {
    $list = radm_get_centers_list();
    $centers = [];
    foreach ( $list as $c ) {
        if ( ( $c['status'] ?? 'active' ) === 'active' ) {
            $centers[] = [
                'id'       => (string) ( $c['id'] ?? $c['name'] ),
                'name'     => $c['name'],
                'location' => $c['location'] ?? 'Bangalore',
                'status'   => $c['status'] ?? 'active',
            ];
        }
    }
    if ( empty( $centers ) ) {
        foreach ( $list as $c ) {
            $centers[] = [
                'id'       => (string) ( $c['id'] ?? $c['name'] ),
                'name'     => $c['name'],
                'location' => $c['location'] ?? 'Bangalore',
                'status'   => $c['status'] ?? 'active',
            ];
        }
    }
    return $centers;
}

/**
 * Returns all portal roles (built-in and custom created)
 */
function radm_get_all_roles(): array {
    $default_roles = [
        'administrator'    => [
            'key'             => 'administrator',
            'name'            => 'Super Admin',
            'is_system'       => true,
            'modules'         => array_keys( radm_get_all_modules() ),
            'restrict_center' => false,
            'centers'         => [],
        ],
        'radm_admin'       => [
            'key'             => 'radm_admin',
            'name'            => 'Admin (Content & Reg)',
            'is_system'       => true,
            'modules'         => [ 'dashboard', 'registrations', 'gallery', 'form-groups', 'whatsapp', 'centers', 'pages', 'news' ],
            'restrict_center' => false,
            'centers'         => [],
        ],
        'radm_gallery'     => [
            'key'             => 'radm_gallery',
            'name'            => 'Gallery Manager',
            'is_system'       => true,
            'modules'         => [ 'dashboard', 'gallery' ],
            'restrict_center' => false,
            'centers'         => [],
        ],
        'radm_center_admin'=> [
            'key'             => 'radm_center_admin',
            'name'            => 'Center Admin',
            'is_system'       => true,
            'modules'         => [ 'dashboard', 'registrations', 'form-groups' ],
            'restrict_center' => true,
            'centers'         => [],
        ],
        'subscriber'       => [
            'key'             => 'subscriber',
            'name'            => 'Subscriber',
            'is_system'       => true,
            'modules'         => [ 'dashboard' ],
            'restrict_center' => false,
            'centers'         => [],
        ],
    ];

    $custom_roles = get_option( 'radm_custom_roles', [] );
    if ( is_array( $custom_roles ) ) {
        foreach ( $custom_roles as $role_key => $role_data ) {
            $default_roles[ $role_key ] = array_merge( [
                'key'             => $role_key,
                'name'            => $role_data['name'] ?? ucfirst( str_replace( [ 'radm_', '_' ], [ '', ' ' ], $role_key ) ),
                'is_system'       => false,
                'modules'         => $role_data['modules'] ?? [ 'dashboard' ],
                'restrict_center' => ! empty( $role_data['restrict_center'] ),
                'centers'         => $role_data['centers'] ?? [],
            ], $role_data );
        }
    }

    return $default_roles;
}

/**
 * Returns module & center permissions for a given user
 */
function radm_get_user_module_permissions( int $user_id = 0 ): array {
    if ( ! $user_id ) {
        $user_id = get_current_user_id();
    }
    $user = get_userdata( $user_id );
    if ( ! $user ) {
        return [ 'modules' => [], 'restrict_center' => false, 'centers' => [], 'is_super_admin' => false ];
    }

    // Super Admin has full access to everything
    if ( in_array( 'administrator', $user->roles, true ) || user_can( $user_id, 'manage_options' ) ) {
        return [
            'modules'         => array_keys( radm_get_all_modules() ),
            'restrict_center' => false,
            'centers'         => [],
            'is_super_admin'  => true,
        ];
    }

    // Check user-level custom override first
    $has_custom_override = (bool) get_user_meta( $user_id, '_radm_custom_modules_set', true );
    $custom_modules      = get_user_meta( $user_id, '_radm_allowed_modules', true );
    $restrict_center     = (bool) get_user_meta( $user_id, '_radm_restrict_center', true );
    $assigned_centers    = get_user_meta( $user_id, '_radm_assigned_centers', true );
    if ( ! is_array( $assigned_centers ) ) { $assigned_centers = []; }

    if ( is_array( $custom_modules ) && ( $has_custom_override || ! empty( $custom_modules ) ) ) {
        return [
            'modules'         => array_values( $custom_modules ),
            'restrict_center' => $restrict_center,
            'centers'         => $assigned_centers,
            'is_super_admin'  => false,
        ];
    }

    // Check custom roles option and role-level defaults
    $primary_role = ! empty( $user->roles ) ? $user->roles[0] : 'subscriber';

    $all_roles = radm_get_all_roles();
    if ( isset( $all_roles[ $primary_role ] ) && ! empty( $all_roles[ $primary_role ]['modules'] ) ) {
        return [
            'modules'         => $all_roles[ $primary_role ]['modules'],
            'restrict_center' => $restrict_center || ! empty( $all_roles[ $primary_role ]['restrict_center'] ),
            'centers'         => ! empty( $assigned_centers ) ? $assigned_centers : ( $all_roles[ $primary_role ]['centers'] ?? [] ),
            'is_super_admin'  => false,
        ];
    }

    $role_perms = get_option( 'radm_role_permissions', [] );
    if ( isset( $role_perms[ $primary_role ] ) && is_array( $role_perms[ $primary_role ] ) ) {
        return [
            'modules'         => $role_perms[ $primary_role ]['modules'] ?? [ 'dashboard' ],
            'restrict_center' => $restrict_center || ! empty( $role_perms[ $primary_role ]['restrict_center'] ),
            'centers'         => ! empty( $assigned_centers ) ? $assigned_centers : ( $role_perms[ $primary_role ]['centers'] ?? [] ),
            'is_super_admin'  => false,
        ];
    }

    // Default fallbacks for built-in roles
    switch ( $primary_role ) {
        case 'radm_admin':
            return [
                'modules'         => [ 'dashboard', 'registrations', 'gallery', 'form-groups', 'whatsapp', 'centers', 'pages', 'news' ],
                'restrict_center' => false,
                'centers'         => [],
                'is_super_admin'  => false,
            ];
        case 'radm_gallery':
            return [
                'modules'         => [ 'dashboard', 'gallery' ],
                'restrict_center' => false,
                'centers'         => [],
                'is_super_admin'  => false,
            ];
        case 'radm_center_admin':
            return [
                'modules'         => [ 'dashboard', 'registrations', 'form-groups' ],
                'restrict_center' => true,
                'centers'         => [],
                'is_super_admin'  => false,
            ];
        default:
            return [
                'modules'         => [ 'dashboard' ],
                'restrict_center' => false,
                'centers'         => [],
                'is_super_admin'  => false,
            ];
    }
}

/**
 * Checks if current user can access a specific module key or slug
 */
function radm_user_can_access_module( string $module_key, int $user_id = 0 ): bool {
    $perms = radm_get_user_module_permissions( $user_id );
    if ( ! empty( $perms['is_super_admin'] ) ) {
        return true;
    }
    $allowed = $perms['modules'] ?? [];
    return in_array( $module_key, $allowed, true );
}

/**
 * Returns the authorized landing URL for a user inside the portal.
 */
function radm_get_user_home_url( int $user_id = 0 ): string {
    $perms = radm_get_user_module_permissions( $user_id );
    if ( ! empty( $perms['is_super_admin'] ) ) {
        return admin_url( 'admin.php?page=radm-dashboard' );
    }
    $all_modules = radm_get_all_modules();
    $allowed     = $perms['modules'] ?? [];
    if ( in_array( 'dashboard', $allowed, true ) ) {
        return admin_url( 'admin.php?page=radm-dashboard' );
    }
    foreach ( $all_modules as $mod_key => $item ) {
        if ( in_array( $mod_key, $allowed, true ) ) {
            return admin_url( 'admin.php?page=' . $item['slug'] );
        }
    }
    return home_url( '/' );
}

/**
 * Returns assigned center names if the user is center-restricted, or null if unrestricted.
 */
function radm_get_user_allowed_centers( int $user_id = 0 ): ?array {
    $perms = radm_get_user_module_permissions( $user_id );
    if ( ! empty( $perms['is_super_admin'] ) || empty( $perms['restrict_center'] ) ) {
        return null;
    }
    return array_values( array_filter( array_map( 'strval', $perms['centers'] ?? [] ) ) );
}

/**
 * Checks whether the current user is permitted to view/manage a specific center name.
 */
function radm_user_can_access_center( string $center_name, int $user_id = 0 ): bool {
    $allowed_centers = radm_get_user_allowed_centers( $user_id );
    if ( $allowed_centers === null ) {
        return true;
    }
    if ( empty( $allowed_centers ) ) {
        return false;
    }
    $needle = strtolower( trim( $center_name ) );
    if ( $needle === '' ) {
        return false;
    }
    foreach ( $allowed_centers as $ac ) {
        $ac_low = strtolower( trim( $ac ) );
        if ( $ac_low === $needle || strpos( $needle, $ac_low ) !== false || strpos( $ac_low, $needle ) !== false ) {
            return true;
        }
    }
    return false;
}

/**
 * Renders a styled Access Denied notice and exits if user lacks module access.
 */
function radm_require_module_access( string $module_key ): void {
    if ( radm_user_can_access_module( $module_key ) ) {
        return;
    }
    $home_url = radm_get_user_home_url();
    wp_die(
        '<div style="font-family:Inter,sans-serif;text-align:center;padding:56px 24px;max-width:480px;margin:40px auto;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 10px 25px rgba(0,0,0,0.06);">'
        . '<div style="width:52px;height:52px;border-radius:50%;background:#fee2e2;color:#dc2626;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:22px;font-weight:700;">!</div>'
        . '<h2 style="margin:0 0 8px;color:#0f172a;font-size:20px;">Access Restricted</h2>'
        . '<p style="margin:0 0 20px;color:#64748b;font-size:14px;line-height:1.5;">You do not have permission to access this module. Please contact your Super Administrator if you need access.</p>'
        . '<a href="' . esc_url( $home_url ) . '" style="display:inline-block;padding:10px 20px;background:#EA580C;color:#fff;border-radius:8px;font-weight:600;font-size:13.5px;text-decoration:none;">&larr; Go to Authorized Dashboard</a>'
        . '</div>',
        'Access Restricted',
        [ 'response' => 403 ]
    );
}

/**
 * Resolve an event's registration settings cleanly and consistently.
 *
 * @return array{registration_type:string, registration_link:string, use_google_form:int}
 */
function radm_get_event_registration_settings( int $event_id ): array {
    $raw_type = (string) get_post_meta( $event_id, '_ry_registration_type', true );
    $raw_link = trim( (string) get_post_meta( $event_id, '_ry_registration_link', true ) );
    if ( $raw_link === '' ) {
        $raw_link = trim( (string) get_post_meta( $event_id, '_ry_google_form_url', true ) );
    }
    $use_gf_flag = get_post_meta( $event_id, '_ry_use_google_form', true );

    if ( $raw_type === 'internal' ) {
        return [
            'registration_type' => 'internal',
            'registration_link' => '',
            'use_google_form'   => 0,
        ];
    }

    if ( $raw_type === 'external' ) {
        return [
            'registration_type' => 'external',
            'registration_link' => $raw_link,
            'use_google_form'   => 1,
        ];
    }

    // Backward-compatible resolution for events saved before _ry_registration_type existed.
    $is_external = ( $raw_link !== '' && ( $use_gf_flag === '' || (int) $use_gf_flag === 1 ) );
    return [
        'registration_type' => $is_external ? 'external' : 'internal',
        'registration_link' => $is_external ? $raw_link : '',
        'use_google_form'   => $is_external ? 1 : 0,
    ];
}

/**
 * Validate an external registration URL cleanly.
 *
 * @return string|\WP_Error Sanitized URL string on success, WP_Error on failure.
 */
function radm_validate_external_registration_url( string $raw_link ) {
    $raw_link = trim( $raw_link );
    if ( $raw_link === '' || ! preg_match( '#^https?://#i', $raw_link ) ) {
        return new \WP_Error(
            'invalid_registration_url',
            'Please enter a valid external registration URL starting with http:// or https://.'
        );
    }

    $clean_link = esc_url_raw( $raw_link );
    $host       = (string) wp_parse_url( $clean_link, PHP_URL_HOST );
    if (
        $clean_link === ''
        || ! filter_var( $clean_link, FILTER_VALIDATE_URL )
        || $host === ''
        || ( strpos( $host, '.' ) === false && strtolower( $host ) !== 'localhost' )
    ) {
        return new \WP_Error(
            'invalid_registration_url',
            'Please enter a valid external registration URL starting with http:// or https://.'
        );
    }

    return $clean_link;
}

/**
 * Validate and persist an event's Registration Type and optional External URL.
 * Keeps Internal Registration and External Registration strictly separate.
 *
 * @return array{registration_type:string, registration_link:string, use_google_form:int}|\WP_Error
 */
function radm_save_event_registration_meta( int $post_id, array $source ) {
    $raw_link = trim( (string) ( $source['registration_link'] ?? ( $source['google_form_url'] ?? '' ) ) );

    if ( isset( $source['registration_type'] ) ) {
        $reg_type = sanitize_key( (string) $source['registration_type'] ) === 'external' ? 'external' : 'internal';
    } else {
        $use_gf   = ! empty( $source['use_google_form'] );
        $reg_type = ( $raw_link !== '' || $use_gf ) ? 'external' : 'internal';
    }

    if ( $reg_type === 'external' ) {
        $clean_link = radm_validate_external_registration_url( $raw_link );
        if ( is_wp_error( $clean_link ) ) {
            return $clean_link;
        }

        update_post_meta( $post_id, '_ry_registration_type', 'external' );
        update_post_meta( $post_id, '_ry_use_google_form', 1 );
        update_post_meta( $post_id, '_ry_registration_link', $clean_link );
        update_post_meta( $post_id, '_ry_google_form_url', $clean_link );
        update_post_meta( $post_id, '_ry_requires_registration', 1 );

        return [
            'registration_type' => 'external',
            'registration_link' => $clean_link,
            'use_google_form'   => 1,
        ];
    }

    // Internal Registration: clear any external URL so only the built-in form is active.
    update_post_meta( $post_id, '_ry_registration_type', 'internal' );
    update_post_meta( $post_id, '_ry_use_google_form', 0 );
    update_post_meta( $post_id, '_ry_registration_link', '' );
    update_post_meta( $post_id, '_ry_google_form_url', '' );
    update_post_meta( $post_id, '_ry_requires_registration', 1 );

    return [
        'registration_type' => 'internal',
        'registration_link' => '',
        'use_google_form'   => 0,
    ];
}

/**
 * Normalizes a 24-hour ("18:30", "06:00") or 12-hour ("06:30 pm") time string
 * into strict 12-hour AM/PM format (e.g. "6:30 PM", "6:00 AM").
 */
function radm_format_time_12h( string $raw ): string {
    $raw = trim( $raw );
    if ( $raw === '' ) {
        return '';
    }
    if ( preg_match( '/^(\d{1,2})[:\.](\d{2})(?::\d{2})?\s*(AM|PM|NOON)?$/i', $raw, $m ) ) {
        $hour = (int) $m[1];
        $min  = (int) $m[2];
        if ( $min < 0 || $min > 59 ) {
            return '';
        }
        $ampm = isset( $m[3] ) ? strtoupper( $m[3] ) : '';
        if ( $ampm === 'NOON' ) {
            return ( $hour === 12 && $min === 0 ) ? '12:00 PM' : '';
        }
        if ( $ampm !== '' ) {
            if ( $hour < 1 || $hour > 12 ) {
                return '';
            }
            return sprintf( '%d:%02d %s', $hour, $min, $ampm );
        }
        if ( $hour < 0 || $hour > 23 ) {
            return '';
        }
        $period = $hour >= 12 ? 'PM' : 'AM';
        $h12    = $hour % 12;
        if ( $h12 === 0 ) {
            $h12 = 12;
        }
        return sprintf( '%d:%02d %s', $h12, $min, $period );
    }
    return '';
}

/**
 * Converts a 12-hour AM/PM string (or 24h) to minutes since midnight for comparisons.
 * Returns -1 if unparseable.
 */
function radm_time_to_minutes( string $raw ): int {
    $t12 = radm_format_time_12h( $raw );
    if ( $t12 === '' || ! preg_match( '/^(\d{1,2}):(\d{2})\s+(AM|PM)$/', $t12, $m ) ) {
        return -1;
    }
    $h = (int) $m[1];
    $min = (int) $m[2];
    if ( $m[3] === 'AM' ) {
        if ( $h === 12 ) $h = 0;
    } else {
        if ( $h !== 12 ) $h += 12;
    }
    return $h * 60 + $min;
}

/**
 * Formats selected days + mode into a clean readable label (e.g. "Monday–Saturday", "Tuesday, Thursday").
 */
function radm_format_days_label( string $day_mode, array $days, bool $compact = false ): string {
    $day_map = [
        'Mon' => 'Monday',
        'Tue' => 'Tuesday',
        'Wed' => 'Wednesday',
        'Thu' => 'Thursday',
        'Fri' => 'Friday',
        'Sat' => 'Saturday',
        'Sun' => 'Sunday',
    ];
    $order = array_keys( $day_map );

    if ( $day_mode === 'weekdays' ) {
        return $compact ? 'Mon–Fri' : 'Monday–Friday';
    }
    if ( $day_mode === 'weekends' ) {
        return $compact ? 'Sat–Sun' : 'Saturday–Sunday';
    }

    $clean = [];
    foreach ( $order as $idx => $code ) {
        if ( in_array( $code, $days, true ) ) {
            $clean[] = $idx;
        }
    }
    if ( empty( $clean ) ) {
        return '';
    }
    if ( count( $clean ) === 7 ) {
        return $compact ? 'Mon–Sun' : 'Monday–Sunday';
    }

    $label_for = static function ( int $idx ) use ( $order, $day_map, $compact ): string {
        $code = $order[ $idx ];
        return $compact ? $code : $day_map[ $code ];
    };

    // Group consecutive day indices into clean readable ranges (e.g. Monday–Saturday, Saturday–Sunday)
    $groups = [];
    $start  = $clean[0];
    $prev   = $clean[0];
    $count  = count( $clean );
    for ( $i = 1; $i < $count; $i++ ) {
        if ( $clean[ $i ] === $prev + 1 ) {
            $prev = $clean[ $i ];
        } else {
            $groups[] = [ $start, $prev ];
            $start    = $clean[ $i ];
            $prev     = $clean[ $i ];
        }
    }
    $groups[] = [ $start, $prev ];

    $parts = [];
    foreach ( $groups as $g ) {
        [ $g_start, $g_end ] = $g;
        $len = $g_end - $g_start + 1;
        if ( $len >= 3 || ( $len === 2 && $g_start === 5 && $g_end === 6 ) ) {
            $parts[] = $label_for( $g_start ) . '–' . $label_for( $g_end );
        } elseif ( $len === 2 ) {
            $parts[] = $label_for( $g_start ) . ', ' . $label_for( $g_end );
        } else {
            $parts[] = $label_for( $g_start );
        }
    }

    return implode( ', ', $parts );
}

/**
 * Normalizes a day array from preset/custom selection.
 */
function radm_normalize_days_array( string $day_mode, $raw_days ): array {
    $valid = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ];
    if ( $day_mode === 'weekdays' ) {
        return [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri' ];
    }
    if ( $day_mode === 'weekends' ) {
        return [ 'Sat', 'Sun' ];
    }
    $out = [];
    if ( is_array( $raw_days ) ) {
        foreach ( $valid as $d ) {
            foreach ( $raw_days as $rd ) {
                if ( strcasecmp( trim( (string) $rd ), $d ) === 0 ) {
                    $out[] = $d;
                    break;
                }
            }
        }
    }
    return $out;
}

/**
 * Sanitizes Center Operating Hours repeater payload.
 * Returns normalized list, or WP_Error on validation failure.
 */
function radm_sanitize_operating_hours( $raw_input ) {
    if ( is_string( $raw_input ) ) {
        $decoded = json_decode( wp_unslash( $raw_input ), true );
    } elseif ( is_array( $raw_input ) ) {
        $decoded = $raw_input;
    } else {
        $decoded = [];
    }
    if ( ! is_array( $decoded ) ) {
        return [];
    }

    $clean = [];
    foreach ( $decoded as $idx => $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }
        $day_mode = in_array( $row['day_mode'] ?? 'weekdays', [ 'weekdays', 'weekends', 'custom' ], true )
            ? $row['day_mode']
            : 'custom';
        $days       = radm_normalize_days_array( $day_mode, $row['days'] ?? [] );
        $open_time  = radm_format_time_12h( (string) ( $row['open_time'] ?? '' ) );
        $close_time = radm_format_time_12h( (string) ( $row['close_time'] ?? '' ) );

        if ( empty( $days ) ) {
            return new \WP_Error( 'invalid_op_days', 'Please select at least one day for operating hours row #' . ( $idx + 1 ) . '.' );
        }
        if ( $open_time === '' || $close_time === '' ) {
            return new \WP_Error( 'invalid_op_time', 'Please choose valid AM/PM opening and closing times for operating hours row #' . ( $idx + 1 ) . '.' );
        }
        if ( radm_time_to_minutes( $open_time ) >= radm_time_to_minutes( $close_time ) ) {
            return new \WP_Error( 'invalid_op_range', 'Closing time must be later than opening time for operating hours row #' . ( $idx + 1 ) . '.' );
        }

        $clean[] = [
            'day_mode'   => $day_mode,
            'days'       => $days,
            'days_label' => radm_format_days_label( $day_mode, $days, false ),
            'open_time'  => $open_time,
            'close_time' => $close_time,
        ];
    }

    return $clean;
}

/**
 * Builds a clean single-line/multi-part summary string from structured operating hours.
 */
function radm_build_operating_hours_summary( array $schedules ): string {
    $parts = [];
    foreach ( $schedules as $row ) {
        $lbl   = $row['days_label'] ?? '';
        $open  = $row['open_time'] ?? '';
        $close = $row['close_time'] ?? '';
        if ( $lbl && $open && $close ) {
            $parts[] = $lbl . ': ' . $open . ' – ' . $close;
        }
    }
    return implode( ' | ', $parts );
}

/**
 * Parses legacy plain-text `hours` strings into structured operating schedules when possible.
 */
function radm_parse_legacy_hours_to_schedules( string $hours_str ): array {
    $hours_str = trim( $hours_str );
    if ( $hours_str === '' ) {
        return [];
    }
    $valid_days = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ];
    $day_lookup = [
        'mon' => 'Mon', 'monday' => 'Mon',
        'tue' => 'Tue', 'tues' => 'Tue', 'tuesday' => 'Tue',
        'wed' => 'Wed', 'wednesday' => 'Wed',
        'thu' => 'Thu', 'thur' => 'Thu', 'thurs' => 'Thu', 'thursday' => 'Thu',
        'fri' => 'Fri', 'friday' => 'Fri',
        'sat' => 'Sat', 'saturday' => 'Sat',
        'sun' => 'Sun', 'sunday' => 'Sun',
    ];

    $segments = preg_split( '/\s*\|\s*/', $hours_str );
    $parsed   = [];
    foreach ( $segments as $seg ) {
        if ( ! preg_match( '/(\d{1,2}[:\.]\d{2}\s*(?:AM|PM)?)\s*[-–to]+\s*(\d{1,2}[:\.]\d{2}\s*(?:AM|PM)?)/i', $seg, $tm ) ) {
            continue;
        }
        $open_12  = radm_format_time_12h( $tm[1] );
        $close_12 = radm_format_time_12h( $tm[2] );
        if ( $open_12 === '' || $close_12 === '' ) {
            continue;
        }

        $prefix = trim( preg_replace( '/:?\s*$/', '', substr( $seg, 0, strpos( $seg, $tm[0] ) ) ) );
        $low    = strtolower( $prefix );
        $days   = [];
        $mode   = 'custom';

        if ( strpos( $low, 'weekday' ) !== false || preg_match( '/\bmon(?:day)?\s*[-–to]+\s*fri(?:day)?\b/i', $low ) ) {
            $mode = 'weekdays';
            $days = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri' ];
        } elseif ( strpos( $low, 'weekend' ) !== false || preg_match( '/\bsat(?:urday)?\s*[-–to]+\s*sun(?:day)?\b/i', $low ) ) {
            $mode = 'weekends';
            $days = [ 'Sat', 'Sun' ];
        } elseif ( preg_match( '/\b([a-z]+)\s*[-–to]+\s*([a-z]+)\b/i', $low, $dm )
            && isset( $day_lookup[ strtolower( $dm[1] ) ], $day_lookup[ strtolower( $dm[2] ) ] ) ) {
            $i1 = (int) array_search( $day_lookup[ strtolower( $dm[1] ) ], $valid_days, true );
            $i2 = (int) array_search( $day_lookup[ strtolower( $dm[2] ) ], $valid_days, true );
            if ( $i1 <= $i2 ) {
                $days = array_slice( $valid_days, $i1, $i2 - $i1 + 1 );
            }
        } else {
            foreach ( $day_lookup as $k => $code ) {
                if ( preg_match( '/\b' . preg_quote( $k, '/' ) . '\b/i', $low ) && ! in_array( $code, $days, true ) ) {
                    $days[] = $code;
                }
            }
        }
        if ( empty( $days ) ) {
            $mode = 'weekdays';
            $days = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri' ];
        }
        $parsed[] = [
            'day_mode'   => $mode,
            'days'       => $days,
            'days_label' => radm_format_days_label( $mode, $days, false ),
            'open_time'  => $open_12,
            'close_time' => $close_12,
        ];
    }

    return $parsed;
}

/**
 * Sanitizes Yoga Programs & Batches repeater payload.
 * Returns normalized list, or WP_Error on validation failure.
 */
function radm_sanitize_yoga_programs( $raw_input ) {
    if ( is_string( $raw_input ) ) {
        $decoded = json_decode( wp_unslash( $raw_input ), true );
    } elseif ( is_array( $raw_input ) ) {
        $decoded = $raw_input;
    } else {
        $decoded = [];
    }
    if ( ! is_array( $decoded ) ) {
        return [];
    }

    $clean_programs = [];
    foreach ( $decoded as $p_idx => $prog ) {
        if ( ! is_array( $prog ) ) {
            continue;
        }
        $prog_name = sanitize_text_field( (string) ( $prog['program_name'] ?? '' ) );
        $batches_in = isset( $prog['batches'] ) && is_array( $prog['batches'] ) ? $prog['batches'] : [];
        if ( $prog_name === '' && empty( $batches_in ) ) {
            continue;
        }
        if ( $prog_name === '' ) {
            return new \WP_Error( 'invalid_prog_name', 'Please enter a Yoga Program name for program #' . ( $p_idx + 1 ) . '.' );
        }

        $clean_batches = [];
        foreach ( $batches_in as $b_idx => $batch ) {
            if ( ! is_array( $batch ) ) {
                continue;
            }
            $batch_name = sanitize_text_field( (string) ( $batch['batch_name'] ?? '' ) );
            $day_mode   = in_array( $batch['day_mode'] ?? 'weekdays', [ 'weekdays', 'weekends', 'custom' ], true )
                ? $batch['day_mode']
                : 'custom';
            $days       = radm_normalize_days_array( $day_mode, $batch['days'] ?? [] );
            $start_time = radm_format_time_12h( (string) ( $batch['start_time'] ?? '' ) );
            $end_time   = radm_format_time_12h( (string) ( $batch['end_time'] ?? '' ) );
            $raw_day_timings = isset( $batch['day_timings'] ) && is_array( $batch['day_timings'] )
                ? $batch['day_timings']
                : [];
            $raw_time_slots  = isset( $batch['time_slots'] ) && is_array( $batch['time_slots'] )
                ? $batch['time_slots']
                : [];
            $use_day_timings = ! empty( $batch['day_timings_enabled'] ) || ! empty( $raw_day_timings );

            if ( $batch_name === '' ) {
                return new \WP_Error( 'invalid_batch_name', 'Please enter a Batch name under "' . $prog_name . '".' );
            }
            if ( empty( $days ) ) {
                return new \WP_Error( 'invalid_batch_days', 'Please select at least one day for "' . $prog_name . ' — ' . $batch_name . '".' );
            }

            $time_slots = [];
            if ( ! $use_day_timings ) {
                if ( ! empty( $raw_time_slots ) ) {
                    foreach ( $raw_time_slots as $slot ) {
                        if ( ! is_array( $slot ) ) {
                            continue;
                        }
                        $slot_start = radm_format_time_12h( (string) ( $slot['start_time'] ?? '' ) );
                        $slot_end   = radm_format_time_12h( (string) ( $slot['end_time'] ?? '' ) );
                        if ( $slot_start === '' || $slot_end === '' ) {
                            return new \WP_Error( 'invalid_batch_time', 'Please choose valid AM/PM start and end times for "' . $prog_name . ' — ' . $batch_name . '".' );
                        }
                        if ( radm_time_to_minutes( $slot_start ) >= radm_time_to_minutes( $slot_end ) ) {
                            return new \WP_Error( 'invalid_batch_range', 'End time must be later than start time for "' . $prog_name . ' — ' . $batch_name . '".' );
                        }
                        $time_slots[] = [
                            'start_time' => $slot_start,
                            'end_time'   => $slot_end,
                        ];
                    }
                }
                if ( empty( $time_slots ) ) {
                    if ( $start_time === '' || $end_time === '' ) {
                        return new \WP_Error( 'invalid_batch_time', 'Please choose valid AM/PM start and end times for "' . $prog_name . ' — ' . $batch_name . '".' );
                    }
                    if ( radm_time_to_minutes( $start_time ) >= radm_time_to_minutes( $end_time ) ) {
                        return new \WP_Error( 'invalid_batch_range', 'End time must be later than start time for "' . $prog_name . ' — ' . $batch_name . '".' );
                    }
                    $time_slots[] = [
                        'start_time' => $start_time,
                        'end_time'   => $end_time,
                    ];
                }
                $start_time = $time_slots[0]['start_time'];
                $end_time   = $time_slots[0]['end_time'];
            }

            $day_timings = [];
            if ( $use_day_timings ) {
                $timed_days = [];
                $day_order  = array_flip( $days );
                foreach ( $raw_day_timings as $day_timing ) {
                    if ( ! is_array( $day_timing ) ) {
                        continue;
                    }
                    $day = sanitize_text_field( (string) ( $day_timing['day'] ?? '' ) );
                    if ( ! in_array( $day, $days, true ) ) {
                        continue;
                    }

                    $day_slots = [];
                    if ( isset( $day_timing['slots'] ) && is_array( $day_timing['slots'] ) && ! empty( $day_timing['slots'] ) ) {
                        foreach ( $day_timing['slots'] as $ds_row ) {
                            if ( ! is_array( $ds_row ) ) {
                                continue;
                            }
                            $day_start = radm_format_time_12h( (string) ( $ds_row['start_time'] ?? '' ) );
                            $day_end   = radm_format_time_12h( (string) ( $ds_row['end_time'] ?? '' ) );
                            if ( $day_start === '' || $day_end === '' || radm_time_to_minutes( $day_start ) >= radm_time_to_minutes( $day_end ) ) {
                                return new \WP_Error( 'invalid_day_time_range', 'Please choose valid start and end times for ' . $day . ' in "' . $prog_name . ' — ' . $batch_name . '".' );
                            }
                            $day_slots[] = [
                                'start_time' => $day_start,
                                'end_time'   => $day_end,
                            ];
                        }
                    } else {
                        $day_start = radm_format_time_12h( (string) ( $day_timing['start_time'] ?? '' ) );
                        $day_end   = radm_format_time_12h( (string) ( $day_timing['end_time'] ?? '' ) );
                        if ( $day_start === '' || $day_end === '' || radm_time_to_minutes( $day_start ) >= radm_time_to_minutes( $day_end ) ) {
                            return new \WP_Error( 'invalid_day_time_range', 'Please choose valid start and end times for ' . $day . ' in "' . $prog_name . ' — ' . $batch_name . '".' );
                        }
                        $day_slots[] = [
                            'start_time' => $day_start,
                            'end_time'   => $day_end,
                        ];
                    }

                    foreach ( $day_slots as $ds_item ) {
                        $timed_days[ $day ] = true;
                        $day_timings[] = [
                            'day'        => $day,
                            'start_time' => $ds_item['start_time'],
                            'end_time'   => $ds_item['end_time'],
                        ];
                    }
                }

                if ( count( $timed_days ) !== count( $days ) ) {
                    return new \WP_Error( 'missing_day_timing', 'Please set at least one timing slot for every selected day in "' . $prog_name . ' — ' . $batch_name . '".' );
                }

                usort( $day_timings, static function ( $a, $b ) use ( $day_order ) {
                    return ( $day_order[ $a['day'] ] ?? 99 ) <=> ( $day_order[ $b['day'] ] ?? 99 );
                } );

                if ( ! empty( $day_timings ) ) {
                    $start_time = $day_timings[0]['start_time'];
                    $end_time   = $day_timings[0]['end_time'];
                }
            }

            $clean_batches[] = [
                'batch_name'          => $batch_name,
                'day_mode'            => $day_mode,
                'days'                => $days,
                'days_label'          => radm_format_days_label( $day_mode, $days, false ),
                'start_time'          => $start_time,
                'end_time'            => $end_time,
                'time_slots'          => $time_slots,
                'day_timings_enabled' => $use_day_timings,
                'day_timings'         => $day_timings,
            ];
        }

        if ( empty( $clean_batches ) ) {
            return new \WP_Error( 'empty_prog_batches', 'Please add at least one batch under "' . $prog_name . '" (or remove the empty program).' );
        }

        $clean_programs[] = [
            'program_name' => $prog_name,
            'batches'      => $clean_batches,
        ];
    }

    return $clean_programs;
}

/**
 * Renders a reusable 12-hour AM/PM time selector synchronized with a hidden input.
 */
function radm_render_time_picker_12h( string $id, string $name, string $default_time = '6:00 AM', bool $required = false ): void {
    $norm = radm_format_time_12h( $default_time ) ?: '6:00 AM';
    preg_match( '/^(\d{1,2}):(\d{2})\s+(AM|PM)$/', $norm, $m );
    $def_h    = isset( $m[1] ) ? (int) $m[1] : 6;
    $def_min  = isset( $m[2] ) ? $m[2] : '00';
    $def_ampm = isset( $m[3] ) ? $m[3] : 'AM';
    if ( $def_h === 12 && $def_min === '00' && $def_ampm === 'PM' ) {
        $def_ampm = 'NOON';
    }
    ?>
    <div class="radm-time12-picker" data-time-target="<?php echo esc_attr( $id ); ?>">
        <input type="hidden"
               id="<?php echo esc_attr( $id ); ?>"
               name="<?php echo esc_attr( $name ); ?>"
               value="<?php echo esc_attr( $norm ); ?>"
               class="radm-time12-hidden"
               <?php echo $required ? 'required' : ''; ?> />
        <select class="radm-select radm-time12-hour" aria-label="Hour" onchange="radmSyncTimePicker12h(this)">
            <?php for ( $h = 1; $h <= 12; $h++ ) : ?>
                <option value="<?php echo esc_attr( $h ); ?>" <?php selected( $def_h, $h ); ?>><?php echo esc_html( $h ); ?></option>
            <?php endfor; ?>
        </select>
        <span class="radm-time12-sep" aria-hidden="true">:</span>
        <select class="radm-select radm-time12-min" aria-label="Minute" onchange="radmSyncTimePicker12h(this)">
            <?php for ( $min = 0; $min < 60; $min += 5 ) : $ms = sprintf( '%02d', $min ); ?>
                <option value="<?php echo esc_attr( $ms ); ?>" <?php selected( $def_min, $ms ); ?>><?php echo esc_html( $ms ); ?></option>
            <?php endfor; ?>
            <?php if ( ( (int) $def_min ) % 5 !== 0 ) : ?>
                <option value="<?php echo esc_attr( $def_min ); ?>" selected><?php echo esc_html( $def_min ); ?></option>
            <?php endif; ?>
        </select>
        <select class="radm-select radm-time12-ampm" aria-label="AM, Noon, or PM" onchange="radmSyncTimePicker12h(this)">
            <option value="AM" <?php selected( $def_ampm, 'AM' ); ?>>AM</option>
            <option value="NOON" <?php selected( $def_ampm, 'NOON' ); ?>>Noon</option>
            <option value="PM" <?php selected( $def_ampm, 'PM' ); ?>>PM</option>
        </select>
    </div>
    <?php
}

/**
 * Outputs the full portal shell: sidebar + header + opens .radm-content.
 * Call radm_portal_footer() to close it.
 */
function radm_portal_header( string $page_title, string $page_subtitle ): void {
    $all_modules = radm_get_all_modules();
    $perms       = radm_get_user_module_permissions();
    $allowed     = $perms['modules'] ?? [];
    $portal_home = radm_get_user_home_url();

    $current_page = sanitize_key( $_GET['page'] ?? 'radm-dashboard' );
    $current_screen_id = get_current_screen() ? get_current_screen()->id : '';
    ?>
<script>
window.RADMConfig = window.RADMConfig || {
    ajaxUrl: <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,
    nonce:   <?php echo wp_json_encode( wp_create_nonce( 'radm_nonce' ) ); ?>,
    page:    <?php echo wp_json_encode( $current_page ); ?>,
    user:    <?php echo wp_json_encode( wp_get_current_user()->display_name ); ?>
};
</script>
<div class="radm-portal" id="radm-portal">
    <div class="radm-sidebar-backdrop" id="radm-sidebar-backdrop" aria-hidden="true"></div>

    <!-- ░░ SIDEBAR ░░ -->
    <aside class="radm-sidebar" id="radm-sidebar" aria-label="Portal Navigation">

        <?php
        $org_logo_url = get_option( 'radm_org_logo', '' );
        $theme_logo   = get_template_directory_uri() . '/assets/images/rashtrotthana-group-logo.png';
        $display_logo = ! empty( $org_logo_url ) ? $org_logo_url : $theme_logo;
        ?>
        <div class="radm-sidebar-brand">
            <a href="<?php echo esc_url( $portal_home ); ?>" class="radm-logo" title="Rashtrotthana Yoga">
                <img src="<?php echo esc_url( $display_logo ); ?>" alt="Rashtrotthana Yoga" />
            </a>
            <button type="button" class="radm-sidebar-close" id="radm-sidebar-close" aria-label="Close navigation menu">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <nav class="radm-nav">
            <?php
            foreach ( $all_modules as $mod_key => $item ) :
                // Only render if user has permission for this module
                if ( ! in_array( $mod_key, $allowed, true ) ) {
                    continue;
                }

                $is_cpt = ! empty( $item['is_cpt'] );
                $url = $is_cpt ? admin_url( $item['slug'] ) : admin_url( 'admin.php?page=' . $item['slug'] );
                
                $active = '';
                if ( $is_cpt ) {
                    $active = ( strpos( $current_screen_id, 'event' ) !== false ) ? ' active' : '';
                } else {
                    $active = ( $current_page === $item['slug'] ) ? ' active' : '';
                }
            ?>
            <?php if ( $mod_key === 'centers' ) :
                $c_tab        = sanitize_key( $_GET['tab'] ?? '' );
                $c_action     = sanitize_key( $_GET['action'] ?? '' );
                $is_c_add     = ( $current_page === 'radm-centers' && $c_action === 'add' );
                $is_c_batches = ( $current_page === 'radm-centers' && $c_tab === 'batches' );
                $is_c_manage  = ( $current_page === 'radm-centers' && ! $is_c_add && ! $is_c_batches );
            ?>
            <div class="radm-nav-group">
                <button type="button"
                        class="radm-nav-item radm-nav-dropdown-btn<?php echo $active; ?>"
                        aria-expanded="false"
                        aria-controls="radm-nav-sub-centers"
                        title="<?php echo esc_attr( $item['label'] ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php echo $item['icon']; ?>
                    </svg>
                    <span class="radm-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
                    <svg class="radm-nav-caret" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="radm-nav-sub" id="radm-nav-sub-centers" hidden>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-centers&action=add' ) ); ?>" class="radm-nav-sub-item<?php echo $is_c_add ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Add Center
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-centers' ) ); ?>" class="radm-nav-sub-item<?php echo $is_c_manage ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Manage Centers
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-centers&tab=batches' ) ); ?>" class="radm-nav-sub-item<?php echo $is_c_batches ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Batch &amp; Timing Management
                    </a>
                </div>
            </div>
            <?php elseif ( $mod_key === 'pages' ) :
                $cur_sec = sanitize_key( $_GET['section'] ?? 'activities' );
            ?>
            <div class="radm-nav-group">
                <button type="button"
                        class="radm-nav-item radm-nav-dropdown-btn<?php echo $active; ?>"
                        aria-expanded="false"
                        aria-controls="radm-nav-sub-pages"
                        title="<?php echo esc_attr( $item['label'] ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php echo $item['icon']; ?>
                    </svg>
                    <span class="radm-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
                    <svg class="radm-nav-caret" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
                <div class="radm-nav-sub" id="radm-nav-sub-pages" hidden>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activities' ) ); ?>" class="radm-nav-sub-item<?php echo ( $current_page === 'radm-pages' && $cur_sec === 'activities' ) ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Activities
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=faqs' ) ); ?>" class="radm-nav-sub-item<?php echo ( $current_page === 'radm-pages' && $cur_sec === 'faqs' ) ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> FAQ
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=events' ) ); ?>" class="radm-nav-sub-item<?php echo ( $current_page === 'radm-pages' && $cur_sec === 'events' ) ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Events
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=inquiries' ) ); ?>" class="radm-nav-sub-item<?php echo ( $current_page === 'radm-pages' && $cur_sec === 'inquiries' ) ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Contact Inquiries
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=radm-pages&section=activity-inquiries' ) ); ?>" class="radm-nav-sub-item<?php echo ( $current_page === 'radm-pages' && $cur_sec === 'activity-inquiries' ) ? ' active' : ''; ?>">
                        <span class="radm-sub-dot"></span> Activity Enquiries
                    </a>
                </div>
            </div>
            <?php else : ?>
            <a href="<?php echo esc_url( $url ); ?>" class="radm-nav-item<?php echo $active; ?>" title="<?php echo esc_attr( $item['label'] ); ?>">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <?php echo $item['icon']; ?>
                </svg>
                <span class="radm-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
            </a>
            <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="radm-sidebar-footer">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s-8-4.5-8-11.8A8 8 0 0112 2a8 8 0 018 8.2c0 7.3-8 11.8-8 11.8z"/>
                <circle cx="12" cy="10" r="3"/>
            </svg>
            <span>Yoga for a<br>Better Tomorrow</span>
        </div>

    </aside>

    <!-- ░░ MAIN ░░ -->
    <main class="radm-main">

        <header class="radm-header">
            <div class="radm-header-left">
                <button type="button" class="radm-sidebar-toggle" id="radm-sidebar-toggle" aria-label="Toggle sidebar navigation" aria-controls="radm-sidebar" aria-expanded="false" title="Toggle Sidebar">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <div class="radm-header-titles">
                    <h1><?php echo esc_html( $page_title ); ?></h1>
                    <p><?php echo esc_html( $page_subtitle ); ?></p>
                </div>
            </div>
            <div class="radm-header-right">
                <span class="radm-header-date" id="radm-date"></span>
                <button class="radm-notif-btn" title="Notifications">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 01-3.46 0"/>
                    </svg>
                    <span class="radm-notif-dot"></span>
                </button>
                <div class="radm-user-pill" style="position:relative;">
                    <div class="radm-user-avatar" id="radm-user-avatar">
                        <?php echo esc_html( strtoupper( substr( wp_get_current_user()->display_name ?: 'A', 0, 1 ) ) ); ?>
                    </div>
                    <span id="radm-user-name"><?php echo esc_html( wp_get_current_user()->display_name ?: 'Admin' ); ?></span>
                </div>
                <a href="<?php echo esc_url( wp_logout_url( wp_login_url() ) ); ?>" class="radm-btn radm-btn-outline radm-btn-sm" title="Sign Out" style="display:inline-flex; align-items:center; gap:5px; font-size:12px; padding:6px 12px; text-decoration:none;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="14" height="14">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Logout
                </a>
            </div>
        </header>

        <div class="radm-content">
<?php }

function radm_portal_footer(): void { ?>
        </div><!-- /.radm-content -->
    </main>
</div><!-- /.radm-portal -->

<!-- ══════════════════════════════════════════════════════════════════════════
     UNIVERSAL IN-PORTAL MEDIA PICKER MODAL (NO WP.MEDIA)
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-db-media-picker-modal" aria-hidden="true">
    <div class="radm-modal radm-modal--media-picker">
        <div class="radm-modal-header">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:34px; height:34px; border-radius:8px; background:rgba(46,125,50,0.12); display:flex; align-items:center; justify-content:center; color:#2E7D32;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21 15 16 10 5 21"/>
                    </svg>
                </div>
                <div>
                    <h3 style="margin:0; font-size:16px; font-weight:700;">Select from Media Library</h3>
                    <p style="margin:2px 0 0; font-size:12px; color:var(--radm-text-muted);">Choose an existing image or upload directly from your device</p>
                </div>
            </div>
            <button type="button" class="radm-modal-close" onclick="radmCloseMediaPickerModal()" title="Close">✕</button>
        </div>

        <!-- Search Bar & Direct Local Upload Trigger -->
        <div style="padding:12px 20px; background:#f8fafc; border-bottom:1px solid var(--radm-border); display:flex; gap:12px; align-items:center; justify-content:space-between; flex-wrap:wrap;">
            <div style="position:relative; flex:1; min-width:220px;">
                <input type="text" id="radm-media-picker-search" class="radm-input" placeholder="Search images by filename or title…" style="padding-left:36px; height:38px; width:100%; box-sizing:border-box;" />
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute; left:12px; top:11px; color:var(--radm-text-muted); pointer-events:none;">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
            <button type="button" class="radm-btn radm-btn-primary" onclick="radmTriggerPickerUpload()" style="height:38px; display:inline-flex; align-items:center; gap:6px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                + Upload from Local
            </button>
        </div>

        <!-- Media Grid -->
        <div class="radm-modal-body" id="radm-media-picker-grid-wrap" style="padding:16px 20px; overflow-y:auto; flex:1; min-height:280px;">
            <div id="radm-media-picker-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(115px, 1fr)); gap:12px;"></div>
            <div id="radm-media-picker-loading" style="display:none; text-align:center; padding:48px 20px; color:var(--radm-text-muted);">
                <div style="font-size:14px; font-weight:600;">Loading Media Library…</div>
            </div>
            <div id="radm-media-picker-empty" style="display:none; text-align:center; padding:48px 20px; color:var(--radm-text-muted);">
                <p style="margin:0; font-size:14px;">No images found matching your search.</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="radm-modal-footer" style="padding:12px 20px; display:flex; justify-content:space-between; align-items:center;">
            <div id="radm-media-picker-info" style="font-size:12.5px; color:var(--radm-text-muted); display:flex; align-items:center; gap:8px;">
                <span>Click an image to select</span>
            </div>
            <div style="display:flex; gap:10px;">
                <button type="button" class="radm-btn radm-btn-outline" onclick="radmCloseMediaPickerModal()">Cancel</button>
                <button type="button" class="radm-btn radm-btn-primary" id="radm-media-picker-select-btn" disabled onclick="radmConfirmMediaPickerSelection()">
                    Use Selected Image
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════
     MODAL: ORPHAN IMAGE DELETION CONFIRMATION
     ══════════════════════════════════════════════════════════════════════════ -->
<div class="radm-modal-overlay" id="radm-orphan-delete-modal" aria-hidden="true">
    <div class="radm-modal radm-modal--sm" style="max-width:440px;">
        <div class="radm-modal-header" style="border-bottom:1px solid var(--radm-border); padding:16px 20px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:34px; height:34px; border-radius:50%; background:#FEF3C7; color:#D97706; display:flex; align-items:center; justify-content:center; font-size:16px; font-weight:bold;">
                    ⚠️
                </div>
                <div>
                    <h3 style="margin:0; font-size:15px; font-weight:700; color:#B45309;">Unused Image Detected</h3>
                    <p style="margin:1px 0 0; font-size:11.5px; color:var(--radm-text-muted);">Storage Cleanup Confirmation</p>
                </div>
            </div>
            <button type="button" class="radm-modal-close" onclick="radmDismissOrphanModal()">✕</button>
        </div>
        <div class="radm-modal-body" style="padding:18px 20px;">
            <p style="margin:0; font-size:13.5px; color:var(--radm-text); line-height:1.5;">
                The previous image <strong id="radm-orphan-filename" style="word-break:break-all; color:#1e293b;"></strong> is <strong>not used anywhere else</strong> on your website.
            </p>
            <p style="margin:10px 0 0; font-size:12.5px; color:var(--radm-text-muted); line-height:1.5;">
                Would you like to permanently delete this unused file from the server storage and database to free up disk space?
            </p>
        </div>
        <div class="radm-modal-footer" style="padding:14px 20px; display:flex; justify-content:flex-end; gap:10px;">
            <button type="button" class="radm-btn radm-btn-outline" id="radm-orphan-keep-btn" onclick="radmDismissOrphanModal()">
                Keep in Library
            </button>
            <button type="button" class="radm-btn radm-btn-danger" id="radm-orphan-delete-btn" onclick="radmExecuteOrphanDelete()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/>
                </svg>
                Delete from Storage
            </button>
        </div>
    </div>
</div>

<!-- Hidden Universal File Input for Local Uploads -->
<input type="file" id="radm-universal-file-input" accept="image/*" style="display:none;" onchange="radmHandleUniversalFileSelect(this)" />
<?php }

