<?php
/**
 * Rashtrotthana Admin Portal — Menu Registration & Asset Loading
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// Shared layout helpers (sidebar, header, footer wrappers)
require_once __DIR__ . '/portal-helpers.php';

// AJAX handlers (events CRUD, participants CRUD, stats, CSV export, form groups)
require_once __DIR__ . '/ajax-handlers.php';

// Shortcodes (form-group & ongoing-events)
require_once RADM_PLUGIN_DIR . 'shortcodes/form-group.php';
require_once RADM_PLUGIN_DIR . 'shortcodes/ongoing-events.php';

// ── Register Announcements Custom Post Type ─────────────────────────────────
function radm_register_announcement_cpt(): void {
    if ( post_type_exists( 'rs_announcement' ) ) {
        return;
    }
    register_post_type( 'rs_announcement', [
        'labels' => [
            'name'          => 'Announcements',
            'singular_name' => 'Announcement',
        ],
        'public'              => false,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'exclude_from_search' => true,
        'publicly_queryable'  => false,
        'supports'            => [ 'title', 'editor', 'thumbnail' ],
    ] );
}
add_action( 'init', 'radm_register_announcement_cpt', 5 );

// ── Roles Initialization ───────────────────────────────────────────────────────
function radm_create_roles(): void {
    // Admin Role (Can manage content and registrations, but NOT options/roles)
    if ( ! get_role( 'radm_admin' ) ) {
        add_role( 'radm_admin', 'Portal Admin', [
            'read'                      => true,
            'edit_posts'                => true,
            'edit_pages'                => true,
            'edit_others_posts'         => true,
            'edit_others_pages'         => true,
            'manage_ry_registrations'   => true, // Custom cap for registrations
            'upload_files'              => true,
        ] );
    }

    // Gallery Management Role (Can only upload files and read)
    if ( ! get_role( 'radm_gallery' ) ) {
        add_role( 'radm_gallery', 'Gallery Manager', [
            'read'                      => true,
            'upload_files'              => true,
        ] );
    }

    // Center Admin Role (Center-specific registrations & forms)
    if ( ! get_role( 'radm_center_admin' ) ) {
        add_role( 'radm_center_admin', 'Center Admin', [
            'read'                      => true,
            'manage_ry_registrations'   => true,
            'upload_files'              => true,
        ] );
    }

    // Dynamic Custom Roles registered by Super Admin (sync into WP roles if missing, e.g. after DB import)
    $custom_roles = get_option( 'radm_custom_roles', [] );
    if ( is_array( $custom_roles ) ) {
        foreach ( $custom_roles as $role_slug => $role_data ) {
            if ( ! get_role( $role_slug ) ) {
                $modules = $role_data['modules'] ?? [ 'dashboard' ];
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
                add_role( $role_slug, $role_data['name'] ?? ucfirst( $role_slug ), $caps );
            }
        }
    }

    // Ensure every portal role retains at least 'read' capability
    foreach ( [ 'radm_admin', 'radm_gallery', 'radm_center_admin' ] as $sys_role ) {
        $r = get_role( $sys_role );
        if ( $r && ! $r->has_cap( 'read' ) ) {
            $r->add_cap( 'read' );
        }
    }
}
add_action( 'admin_init', 'radm_create_roles', 5 );

/**
 * Returns mapping of portal admin page slugs to module permission keys.
 */
function radm_get_page_module_map(): array {
    return [
        'radm-dashboard'     => 'dashboard',
        'radm-registrations' => 'registrations',
        'radm-gallery'       => 'gallery',
        'radm-announcements' => 'announcements',
        'radm-form-groups'   => 'form-groups',
        'radm-whatsapp'      => 'whatsapp',
        'radm-centers'       => 'centers',
        'radm-pages'         => 'pages',
        'radm-news'          => 'news',
        'radm-roles'         => 'roles',
        'radm-settings'      => 'settings',
    ];
}

// ── Menu Registration ────────────────────────────────────────────────────────
function radm_register_menu(): void {
    $is_super_admin = current_user_can( 'manage_options' );
    $perms          = radm_get_user_module_permissions();
    $allowed        = $perms['modules'] ?? [];

    if ( ! $is_super_admin && empty( $allowed ) ) {
        return;
    }

    $all_pages = [
        [ 'radm-dashboard',     'Dashboard',                'dashboard',     'radm_page_dashboard'     ],
        [ 'radm-centers',       'Centers',                  'centers',       'radm_page_centers'       ],
        [ 'radm-registrations', 'Registrations',            'registrations', 'radm_page_registrations' ],
        [ 'radm-form-groups',   'Form Groups',              'form-groups',   'radm_page_form_groups'   ],
        [ 'radm-gallery',       'Gallery',                  'gallery',       'radm_page_gallery'       ],
        [ 'radm-announcements', 'Announcements',            'announcements', 'radm_page_announcements' ],
        [ 'radm-news',          'News & Updates',           'news',          'radm_page_news'          ],
        [ 'radm-whatsapp',      'WhatsApp (WATI)',          'whatsapp',      'radm_page_whatsapp'      ],
        [ 'radm-pages',         'Content Pages',            'pages',         'radm_page_pages'         ],
        [ 'radm-roles',         'Roles & Responsibilities', 'roles',         'radm_page_roles'         ],
        [ 'radm-settings',      'Settings',                 'settings',      'radm_page_settings'      ],
    ];

    // Pick first authorized page as parent menu target for staff
    $top_slug = 'radm-dashboard';
    if ( ! $is_super_admin && ! in_array( 'dashboard', $allowed, true ) ) {
        foreach ( $all_pages as $p_def ) {
            if ( in_array( $p_def[2], $allowed, true ) ) {
                $top_slug = $p_def[0];
                break;
            }
        }
    }

    $top_cap = $is_super_admin ? 'manage_options' : 'read';
    add_menu_page(
        'Rashtrotthana Portal',
        'Rashtrotthana',
        $top_cap,
        $top_slug,
        function() use ( $top_slug, $all_pages ) {
            foreach ( $all_pages as $p_def ) {
                if ( $p_def[0] === $top_slug ) {
                    call_user_func( $p_def[3] );
                    return;
                }
            }
            radm_page_dashboard();
        },
        'none',
        2
    );

    foreach ( $all_pages as [ $slug, $title, $mod_key, $callback ] ) {
        if ( ! $is_super_admin && ! radm_user_can_access_module( $mod_key ) ) {
            continue;
        }
        $cap = ( $mod_key === 'roles' ) ? 'manage_options' : ( $is_super_admin ? 'manage_options' : 'read' );
        add_submenu_page( $top_slug, $title, $title, $cap, $slug, $callback );
    }
}
add_action( 'admin_menu', 'radm_register_menu' );

/**
 * Enforce portal access control on direct URL navigation in wp-admin.
 * - Super Admins retain complete WordPress & portal access.
 * - Staff users can access ONLY their assigned portal modules and are redirected
 *   away from raw wp-admin screens or blocked from unauthorized portal URLs.
 */
function radm_enforce_portal_access(): void {
    if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
        return;
    }
    if ( ! is_user_logged_in() ) {
        return;
    }

    global $pagenow;
    $current_page = sanitize_key( $_GET['page'] ?? '' );

    // Redirect legacy Content Pages sections ('centers', 'news') to their standalone modules
    if ( $pagenow === 'admin.php' && $current_page === 'radm-pages' ) {
        $req_sec = sanitize_key( $_GET['section'] ?? '' );
        if ( $req_sec === 'centers' ) {
            if ( ! current_user_can( 'manage_options' ) && ! radm_user_can_access_module( 'centers' ) ) {
                radm_require_module_access( 'centers' );
            }
            wp_safe_redirect( admin_url( 'admin.php?page=radm-centers' ) );
            exit;
        }
        if ( $req_sec === 'news' ) {
            if ( ! current_user_can( 'manage_options' ) && ! radm_user_can_access_module( 'news' ) ) {
                radm_require_module_access( 'news' );
            }
            wp_safe_redirect( admin_url( 'admin.php?page=radm-news' ) );
            exit;
        }
    }

    if ( current_user_can( 'manage_options' ) ) {
        return;
    }

    $allowed_wp_scripts = [ 'admin-ajax.php', 'admin-post.php', 'async-upload.php' ];
    if ( in_array( $pagenow, $allowed_wp_scripts, true ) ) {
        return;
    }

    $page_map = radm_get_page_module_map();

    if ( $pagenow === 'admin.php' && $current_page !== '' ) {
        if ( isset( $page_map[ $current_page ] ) ) {
            $mod_key = $page_map[ $current_page ];
            if ( $mod_key === 'roles' || ! radm_user_can_access_module( $mod_key ) ) {
                radm_require_module_access( $mod_key );
            }
            return;
        }
        // Other unauthorized plugin admin page
        wp_safe_redirect( radm_get_user_home_url() );
        exit;
    }

    // Any other raw wp-admin URL (index.php, edit.php, users.php, options-general.php, etc.)
    wp_safe_redirect( radm_get_user_home_url() );
    exit;
}
add_action( 'admin_init', 'radm_enforce_portal_access', 20 );

/**
 * Redirect users after login:
 * - Staff users are directed to their first authorized portal module.
 * - Super Admin retains full access (goes to requested URL or portal dashboard).
 */
function radm_login_redirect_handler( string $redirect_to, string $requested_redirect_to, $user ): string {
    if ( is_wp_error( $user ) || ! ( $user instanceof WP_User ) ) {
        return $redirect_to;
    }

    if ( user_can( $user, 'manage_options' ) ) {
        if ( ! empty( $requested_redirect_to ) && rtrim( $requested_redirect_to, '/' ) !== rtrim( admin_url(), '/' ) ) {
            return $requested_redirect_to;
        }
        return admin_url( 'admin.php?page=radm-dashboard' );
    }

    $perms = radm_get_user_module_permissions( $user->ID );
    if ( empty( $perms['modules'] ) ) {
        return home_url( '/' );
    }

    // Check if requested URL targets an authorized portal page
    if ( ! empty( $requested_redirect_to ) ) {
        $query_str = wp_parse_url( $requested_redirect_to, PHP_URL_QUERY );
        if ( $query_str ) {
            parse_str( $query_str, $q_vars );
            $req_page = sanitize_key( $q_vars['page'] ?? '' );
            $page_map = radm_get_page_module_map();
            if ( isset( $page_map[ $req_page ] ) && radm_user_can_access_module( $page_map[ $req_page ], $user->ID ) ) {
                return $requested_redirect_to;
            }
        }
    }

    return radm_get_user_home_url( $user->ID );
}
add_filter( 'login_redirect', 'radm_login_redirect_handler', 99, 3 );

// ── Asset Enqueueing ──────────────────────────────────────────────────────────
function radm_enqueue_assets( string $hook ): void {
    $page = sanitize_key( $_GET['page'] ?? '' );
    $is_our_page = ( strpos( $hook, 'radm-' ) !== false || strpos( $hook, 'rashtrotthana' ) !== false || strpos( $page, 'radm-' ) === 0 );

    if ( ! $is_our_page ) {
        return;
    }

    // Support WordPress Media Uploader Modal
    if ( ! did_action( 'wp_enqueue_media' ) ) {
        wp_enqueue_media();
    }

    wp_enqueue_style(
        'radm-inter-font',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
        [],
        null
    );
    $radm_css_ver = file_exists( RADM_PLUGIN_DIR . 'assets/css/admin-portal.css' ) ? (string) filemtime( RADM_PLUGIN_DIR . 'assets/css/admin-portal.css' ) : RADM_VERSION;
    $radm_js_ver  = file_exists( RADM_PLUGIN_DIR . 'assets/js/admin-portal.js' ) ? (string) filemtime( RADM_PLUGIN_DIR . 'assets/js/admin-portal.js' ) : RADM_VERSION;

    wp_enqueue_style(
        'radm-portal',
        RADM_PLUGIN_URL . 'assets/css/admin-portal.css',
        [ 'radm-inter-font' ],
        $radm_css_ver
    );
    wp_enqueue_script(
        'radm-portal',
        RADM_PLUGIN_URL . 'assets/js/admin-portal.js',
        [ 'jquery' ],
        $radm_js_ver,
        true
    );
    wp_localize_script( 'radm-portal', 'RADMConfig', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'radm_nonce' ),
        'page'    => sanitize_key( $_GET['page'] ?? 'radm-dashboard' ),
        'user'    => wp_get_current_user()->display_name,
    ] );
}
add_action( 'admin_enqueue_scripts', 'radm_enqueue_assets' );

// ── Body Class ────────────────────────────────────────────────────────────────
function radm_body_class( string $classes ): string {
    $screen = get_current_screen();
    if ( $screen && strpos( $screen->id, 'radm-' ) !== false ) {
        $classes .= ' radm-portal-active';
    }
    return $classes;
}
add_filter( 'admin_body_class', 'radm_body_class' );

// ── Page Callbacks (defense-in-depth module checks) ───────────────────────────
function radm_page_dashboard():     void { radm_require_module_access( 'dashboard' );     require RADM_PLUGIN_DIR . 'pages/dashboard.php';     }
function radm_page_registrations(): void { radm_require_module_access( 'registrations' ); require RADM_PLUGIN_DIR . 'pages/registrations.php'; }
function radm_page_centers():       void { radm_require_module_access( 'centers' ); $radm_standalone_section = 'centers'; require RADM_PLUGIN_DIR . 'pages/pages.php'; }
function radm_page_pages():         void { radm_require_module_access( 'pages' );         require RADM_PLUGIN_DIR . 'pages/pages.php';         }
function radm_page_news():          void { radm_require_module_access( 'news' ); $radm_standalone_section = 'news'; require RADM_PLUGIN_DIR . 'pages/pages.php'; }
function radm_page_gallery():       void { radm_require_module_access( 'gallery' );       require RADM_PLUGIN_DIR . 'pages/gallery.php';       }
function radm_page_announcements(): void { radm_require_module_access( 'announcements' ); require RADM_PLUGIN_DIR . 'pages/announcements.php'; }
function radm_page_form_groups():   void { radm_require_module_access( 'form-groups' );   require RADM_PLUGIN_DIR . 'pages/form-groups.php';   }
function radm_page_whatsapp():      void { radm_require_module_access( 'whatsapp' );      require RADM_PLUGIN_DIR . 'pages/whatsapp.php';      }
function radm_page_roles():         void { radm_require_module_access( 'roles' );         require RADM_PLUGIN_DIR . 'pages/roles.php';         }
function radm_page_settings():      void { radm_require_module_access( 'settings' );      require RADM_PLUGIN_DIR . 'pages/settings.php';      }
