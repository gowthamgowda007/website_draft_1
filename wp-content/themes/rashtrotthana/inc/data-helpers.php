<?php
/**
 * Data Helper Functions — Rashtrotthana Yoga
 * Fully integrated with WP Database and ACF
 */

// ── Time Formatting Helper (12-Hour AM/PM) ──────────────────────────────────

if ( ! function_exists( 'rs_format_time_12h' ) ) {
    function rs_format_time_12h( $raw ) {
        $raw = trim( (string) $raw );
        if ( $raw === '' ) {
            return '';
        }
        if ( preg_match( '/^(\d{1,2})[:\.](\d{2})(?::\d{2})?\s*(AM|PM)?$/i', $raw, $m ) ) {
            $hour = (int) $m[1];
            $min  = (int) $m[2];
            if ( $min < 0 || $min > 59 ) {
                return $raw;
            }
            $ampm = isset( $m[3] ) ? strtoupper( $m[3] ) : '';
            if ( $ampm !== '' ) {
                if ( $hour < 1 || $hour > 12 ) {
                    return $raw;
                }
                return sprintf( '%d:%02d %s', $hour, $min, $ampm );
            }
            if ( $hour < 0 || $hour > 23 ) {
                return $raw;
            }
            $period = $hour >= 12 ? 'PM' : 'AM';
            $h12    = $hour % 12;
            if ( $h12 === 0 ) {
                $h12 = 12;
            }
            return sprintf( '%d:%02d %s', $h12, $min, $period );
        }
        return $raw;
    }
}

if ( ! function_exists( 'rs_normalize_day_name' ) ) {
    function rs_normalize_day_name( $raw_day ) {
        $map = array(
            'mon'       => 'Monday',
            'monday'    => 'Monday',
            'tue'       => 'Tuesday',
            'tues'      => 'Tuesday',
            'tuesday'   => 'Tuesday',
            'wed'       => 'Wednesday',
            'wednesday' => 'Wednesday',
            'thu'       => 'Thursday',
            'thur'      => 'Thursday',
            'thurs'     => 'Thursday',
            'thursday'  => 'Thursday',
            'fri'       => 'Friday',
            'friday'    => 'Friday',
            'sat'       => 'Saturday',
            'saturday'  => 'Saturday',
            'sun'       => 'Sunday',
            'sunday'    => 'Sunday',
        );
        $key = strtolower( trim( (string) $raw_day ) );
        return $map[ $key ] ?? trim( (string) $raw_day );
    }
}

if ( ! function_exists( 'rs_format_days_label' ) ) {
    function rs_format_days_label( $day_mode = 'custom', $days = array(), $raw_label = '' ) {
        $mode = strtolower( trim( (string) $day_mode ) );
        if ( $mode === 'everyday' || $mode === 'mon_sun' ) {
            return 'Monday–Sunday';
        }
        if ( $mode === 'mon_sat' ) {
            return 'Monday–Saturday';
        }
        if ( $mode === 'mon_fri' || $mode === 'weekdays' ) {
            return 'Monday–Friday';
        }
        if ( $mode === 'weekend' || $mode === 'weekends' || $mode === 'sat_sun' ) {
            return 'Saturday–Sunday';
        }

        $order = array(
            'Monday'    => 0,
            'Tuesday'   => 1,
            'Wednesday' => 2,
            'Thursday'  => 3,
            'Friday'    => 4,
            'Saturday'  => 5,
            'Sunday'    => 6,
        );
        $ordered_names = array_keys( $order );

        $normalized = array();
        if ( is_array( $days ) && ! empty( $days ) ) {
            foreach ( $days as $d ) {
                $full = rs_normalize_day_name( $d );
                if ( isset( $order[ $full ] ) ) {
                    $normalized[ $order[ $full ] ] = $full;
                }
            }
        } elseif ( $raw_label !== '' ) {
            // Parse legacy strings like "Mon AND Tue AND Wed" or "Mon, Wed, Fri"
            if ( preg_match( '/\bAND\b|,/i', $raw_label ) ) {
                $parts = preg_split( '/\s*(?:\bAND\b|,|&)\s*/i', $raw_label );
                foreach ( $parts as $p ) {
                    $full = rs_normalize_day_name( $p );
                    if ( isset( $order[ $full ] ) ) {
                        $normalized[ $order[ $full ] ] = $full;
                    }
                }
            } else {
                $trimmed = trim( $raw_label );
                $single_full = rs_normalize_day_name( $trimmed );
                if ( isset( $order[ $single_full ] ) ) {
                    return $single_full;
                }
                $trimmed = preg_replace_callback(
                    '/\b(Mon|Tue|Tues|Wed|Thu|Thur|Thurs|Fri|Sat|Sun)\b/i',
                    function ( $m ) {
                        return rs_normalize_day_name( $m[1] );
                    },
                    $trimmed
                );
                $trimmed = str_replace( array( ' - ', '-' ), '–', $trimmed );
                return $trimmed;
            }
        }

        if ( empty( $normalized ) ) {
            return trim( (string) $raw_label );
        }

        ksort( $normalized );
        $indices = array_keys( $normalized );
        $ranges  = array();
        $start   = $indices[0];
        $prev    = $indices[0];

        $count = count( $indices );
        for ( $i = 1; $i < $count; $i++ ) {
            $curr = $indices[ $i ];
            if ( $curr === $prev + 1 ) {
                $prev = $curr;
            } else {
                $ranges[] = array( $start, $prev );
                $start    = $curr;
                $prev     = $curr;
            }
        }
        $ranges[] = array( $start, $prev );

        $formatted = array();
        foreach ( $ranges as $r ) {
            $len = $r[1] - $r[0] + 1;
            if ( $len >= 3 || ( $len === 2 && $r[0] === 5 && $r[1] === 6 ) ) {
                $formatted[] = $ordered_names[ $r[0] ] . '–' . $ordered_names[ $r[1] ];
            } elseif ( $len === 2 ) {
                $formatted[] = $ordered_names[ $r[0] ] . ', ' . $ordered_names[ $r[1] ];
            } else {
                $formatted[] = $ordered_names[ $r[0] ];
            }
        }

        return implode( ', ', $formatted );
    }
}

if ( ! function_exists( 'rs_is_redundant_batch_name' ) ) {
    function rs_is_redundant_batch_name( $batch_name, $program_name ) {
        $b = trim( (string) $batch_name );
        $p = trim( (string) $program_name );
        if ( $b === '' ) {
            return true;
        }
        $clean = function ( $str ) {
            $s = strtolower( trim( (string) $str ) );
            $s = preg_replace( '/\b(classes|class|yoga|program|programme)\b/i', '', $s );
            $s = preg_replace( '/[^a-z0-9]+/', '', $s );
            return $s;
        };
        $cb = $clean( $b );
        $cp = $clean( $p );
        if ( $cb === '' || $cb === $cp ) {
            return true;
        }
        if ( $cp !== '' && strlen( $cb ) >= 4 && strpos( $cp, $cb ) !== false ) {
            return true;
        }
        return false;
    }
}

// ── Centers ──────────────────────────────────────────────────────────────────

function rs_get_centers( $zone_slug = '' ) {
    $args = array(
        'post_type'      => array( 'rs_center', 'center' ),
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    );
    $posts = get_posts( $args );
    $centers = array();

    foreach ( $posts as $p ) {
        $zone = get_field('zone', $p->ID) ?: ( get_post_meta($p->ID, 'zone', true) ?: 'South Bengaluru' );
        $z_slug = strtolower(explode(' ', $zone)[0]);
        
        if ( $zone_slug && $z_slug !== $zone_slug ) continue;

        $programs = [];
        $activity_details = [];
        $prog_rows = get_field('programs', $p->ID);
        if ( empty( $prog_rows ) ) {
            $raw_prog = get_post_meta( $p->ID, 'programs', true );
            if ( ! empty( $raw_prog ) ) {
                $prog_rows = maybe_unserialize( $raw_prog );
            }
        }
        if ( is_numeric($prog_rows) || is_string($prog_rows) ) {
            $count = intval($prog_rows);
            $prog_rows = [];
            for ( $i = 0; $i < $count; $i++ ) {
                $prog_rows[] = [
                    'program_name' => get_post_meta($p->ID, 'programs_' . $i . '_program_name', true),
                    'badge'        => get_post_meta($p->ID, 'programs_' . $i . '_badge', true),
                    'days'         => get_post_meta($p->ID, 'programs_' . $i . '_days', true),
                    'timings'      => get_post_meta($p->ID, 'programs_' . $i . '_timings', true),
                    'dates'        => get_post_meta($p->ID, 'programs_' . $i . '_dates', true),
                    'desc'         => get_post_meta($p->ID, 'programs_' . $i . '_desc', true),
                ];
            }
        }
        if (is_array($prog_rows)) {
            foreach ($prog_rows as $row) {
                if ( is_string( $row ) ) {
                    $row = [ 'program_name' => $row ];
                }
                $p_name = ! empty( $row['program_name'] ) ? $row['program_name'] : ( ! empty( $row['name'] ) ? $row['name'] : '' );
                if ( ! $p_name ) continue;
                $programs[] = $p_name;
                $raw_days_str = !empty($row['days']) ? (string) $row['days'] : 'As per schedule';
                if ( stripos( $raw_days_str, ' AND ' ) !== false ) {
                    $raw_days_str = preg_replace_callback(
                        '/\b(?:Mon(?:day)?|Tue(?:sday|s)?|Wed(?:nesday)?|Thu(?:rsday|rs|r)?|Fri(?:day)?|Sat(?:urday)?|Sun(?:day)?)(?:\s+AND\s+\b(?:Mon(?:day)?|Tue(?:sday|s)?|Wed(?:nesday)?|Thu(?:rsday|rs|r)?|Fri(?:day)?|Sat(?:urday)?|Sun(?:day)?)\b)+/i',
                        function ( $m ) {
                            return rs_format_days_label( 'custom', array(), $m[0] );
                        },
                        $raw_days_str
                    );
                }
                $activity_details[] = array(
                    'name' => $p_name,
                    'badge' => !empty($row['badge']) ? $row['badge'] : 'Regular Batch',
                    'days' => $raw_days_str,
                    'timings' => !empty($row['timings']) ? $row['timings'] : '',
                    'dates' => !empty($row['dates']) ? $row['dates'] : 'Ongoing',
                    'desc' => !empty($row['desc']) ? $row['desc'] : 'Certified instruction.'
                );
            }
        }
        
        $features = [];
        $feat_rows = get_field('features', $p->ID);
        if ( empty( $feat_rows ) ) {
            $raw_feat = get_post_meta( $p->ID, 'features', true );
            if ( ! empty( $raw_feat ) ) {
                $feat_rows = maybe_unserialize( $raw_feat );
            }
        }
        if ( is_numeric($feat_rows) || is_string($feat_rows) ) {
            $count = intval($feat_rows);
            $feat_rows = [];
            for ( $i = 0; $i < $count; $i++ ) {
                $feat_rows[] = [
                    'feature_name' => get_post_meta($p->ID, 'features_' . $i . '_feature_name', true),
                ];
            }
        }
        if (is_array($feat_rows)) {
            foreach ($feat_rows as $row) {
                if ( is_string( $row ) ) {
                    $features[] = $row;
                } elseif ( ! empty( $row['feature_name'] ) ) {
                    $features[] = $row['feature_name'];
                }
            }
        }

        $lat = get_post_meta($p->ID, 'lat', true) ?: (get_field('lat', $p->ID) ?: 0);
        $lng = get_post_meta($p->ID, 'lng', true) ?: (get_field('lng', $p->ID) ?: 0);

        if ( empty($lat) || empty($lng) || ($lat == 12.9716 && $lng == 77.5946) ) {
            $fallback_coords = array(
                'sadashivnagar' => array( 13.0068, 77.5813 ),
                'gayathrinagar' => array( 12.9982, 77.5615 ),
                'rbi-layout'    => array( 12.8894, 77.5746 ),
                'kamakshipalya' => array( 12.9835, 77.5255 ),
                'kg-nagar'      => array( 12.9488, 77.5637 ),
                'nagarbhavi'    => array( 12.9602, 77.5103 ),
                'vijaynagar'    => array( 12.9698, 77.5358 ),
                'sunkenahalli'  => array( 12.9421, 77.5678 ),
                'girinagar'     => array( 12.9372, 77.5385 ),
                'aksharam'      => array( 12.9355, 77.5398 ),
                'kundalahalli'  => array( 12.9698, 77.7199 ),
                'jayanagar'     => array( 12.9250, 77.5938 ),
            );
            $slug_check = $p->post_name;
            foreach ($fallback_coords as $k => $c_pair) {
                if ($slug_check === $k || strpos($slug_check, $k) !== false || strpos(strtolower($p->post_title), $k) !== false) {
                    $lat = $c_pair[0];
                    $lng = $c_pair[1];
                    break;
                }
            }
        }
        $lat = floatval($lat ?: 12.9716);
        $lng = floatval($lng ?: 77.5946);
        $hours = get_field('hours', $p->ID) ?: (get_post_meta($p->ID, 'hours', true) ?: 'Please refer to batch timings');
        $raw_op_hours = get_post_meta($p->ID, '_ry_operating_hours', true);
        $operating_hours_list = array();
        if ( is_array($raw_op_hours) && !empty($raw_op_hours) ) {
            foreach ( $raw_op_hours as $oh_row ) {
                if ( !is_array($oh_row) ) continue;
                $o_time = rs_format_time_12h($oh_row['open_time'] ?? '');
                $c_time = rs_format_time_12h($oh_row['close_time'] ?? '');
                $d_mode = $oh_row['day_mode'] ?? 'custom';
                $d_arr  = is_array($oh_row['days'] ?? null) ? $oh_row['days'] : array();
                $d_lbl  = rs_format_days_label($d_mode, $d_arr, (string)($oh_row['days_label'] ?? ''));
                if ( $d_lbl && $o_time && $c_time ) {
                    $operating_hours_list[] = array(
                        'day_mode'   => $d_mode,
                        'days'       => $d_arr,
                        'days_label' => $d_lbl,
                        'open_time'  => $o_time,
                        'close_time' => $c_time,
                    );
                }
            }
            if ( !empty($operating_hours_list) ) {
                $op_parts = array();
                foreach ( $operating_hours_list as $oh_item ) {
                    $op_parts[] = $oh_item['days_label'] . ': ' . $oh_item['open_time'] . ' – ' . $oh_item['close_time'];
                }
                $hours = implode(' | ', $op_parts);
            }
        }

        $raw_yoga_programs = get_post_meta($p->ID, '_ry_yoga_programs', true);
        $yoga_programs = array();
        if ( is_array($raw_yoga_programs) && !empty($raw_yoga_programs) ) {
            foreach ( $raw_yoga_programs as $yp_item ) {
                if ( !is_array($yp_item) || empty($yp_item['program_name']) ) continue;
                $yp_name = trim((string)$yp_item['program_name']);
                $yp_batches = array();
                if ( !empty($yp_item['batches']) && is_array($yp_item['batches']) ) {
                    $day_order_lookup = array(
                        'Monday' => 0, 'Tuesday' => 1, 'Wednesday' => 2,
                        'Thursday' => 3, 'Friday' => 4, 'Saturday' => 5, 'Sunday' => 6,
                    );
                    foreach ( $yp_item['batches'] as $yb ) {
                        if ( !is_array($yb) ) continue;
                        $bs = rs_format_time_12h($yb['start_time'] ?? '');
                        $be = rs_format_time_12h($yb['end_time'] ?? '');
                        $b_mode = $yb['day_mode'] ?? 'custom';
                        $b_days = is_array($yb['days'] ?? null) ? $yb['days'] : array();
                        $bd = rs_format_days_label($b_mode, $b_days, (string)($yb['days_label'] ?? ''));
                        $bn = trim((string)($yb['batch_name'] ?? ''));

                        // Collect multiple common time slots
                        $common_slots = array();
                        if ( ! empty( $yb['time_slots'] ) && is_array( $yb['time_slots'] ) ) {
                            foreach ( $yb['time_slots'] as $ts ) {
                                if ( ! is_array( $ts ) ) continue;
                                $ts_s = rs_format_time_12h( $ts['start_time'] ?? '' );
                                $ts_e = rs_format_time_12h( $ts['end_time'] ?? '' );
                                if ( $ts_s && $ts_e ) {
                                    $slot_str = $ts_s . ' – ' . $ts_e;
                                    if ( ! in_array( $slot_str, $common_slots, true ) ) {
                                        $common_slots[] = $slot_str;
                                    }
                                    if ( ! $bs ) {
                                        $bs = $ts_s;
                                        $be = $ts_e;
                                    }
                                }
                            }
                        }
                        if ( empty( $common_slots ) && $bs && $be ) {
                            $common_slots[] = $bs . ' – ' . $be;
                        }

                        // Collect per-day time slots (supports multiple time slots per day)
                        $day_groups_map = array();
                        if ( ! empty( $yb['day_timings'] ) && is_array( $yb['day_timings'] ) ) {
                            foreach ( $yb['day_timings'] as $day_timing ) {
                                if ( ! is_array( $day_timing ) ) continue;
                                $day_full = rs_normalize_day_name( $day_timing['day'] ?? '' );
                                if ( ! $day_full ) continue;

                                $dt_slots = array();
                                if ( ! empty( $day_timing['slots'] ) && is_array( $day_timing['slots'] ) ) {
                                    foreach ( $day_timing['slots'] as $dts ) {
                                        if ( ! is_array( $dts ) ) continue;
                                        $ds = rs_format_time_12h( $dts['start_time'] ?? '' );
                                        $de = rs_format_time_12h( $dts['end_time'] ?? '' );
                                        if ( $ds && $de ) {
                                            $dt_slots[] = $ds . ' – ' . $de;
                                            if ( ! $bs ) { $bs = $ds; $be = $de; }
                                        }
                                    }
                                } else {
                                    $ds = rs_format_time_12h( $day_timing['start_time'] ?? '' );
                                    $de = rs_format_time_12h( $day_timing['end_time'] ?? '' );
                                    if ( $ds && $de ) {
                                        $dt_slots[] = $ds . ' – ' . $de;
                                        if ( ! $bs ) { $bs = $ds; $be = $de; }
                                    }
                                }

                                if ( ! empty( $dt_slots ) ) {
                                    if ( ! isset( $day_groups_map[ $day_full ] ) ) {
                                        $day_groups_map[ $day_full ] = array();
                                    }
                                    foreach ( $dt_slots as $s_lbl ) {
                                        if ( ! in_array( $s_lbl, $day_groups_map[ $day_full ], true ) ) {
                                            $day_groups_map[ $day_full ][] = $s_lbl;
                                        }
                                    }
                                }
                            }
                        }

                        if ( ! empty( $day_groups_map ) ) {
                            uksort( $day_groups_map, function ( $a, $b ) use ( $day_order_lookup ) {
                                return ( $day_order_lookup[ $a ] ?? 99 ) <=> ( $day_order_lookup[ $b ] ?? 99 );
                            } );
                        }

                        $day_timings_grouped = array();
                        foreach ( $day_groups_map as $d_name => $d_slots ) {
                            $day_timings_grouped[] = array(
                                'day'   => $d_name,
                                'slots' => $d_slots,
                            );
                        }

                        if ( ! $bd && ! empty( $day_timings_grouped ) ) {
                            $bd = rs_format_days_label( 'custom', array_keys( $day_groups_map ), '' );
                        }

                        if ( $bd && ( ! empty( $common_slots ) || ! empty( $day_timings_grouped ) ) ) {
                            $time_label = '';
                            if ( ! empty( $day_timings_grouped ) ) {
                                $dt_parts = array();
                                foreach ( $day_timings_grouped as $dg ) {
                                    $dt_parts[] = $dg['day'] . ': ' . implode( ', ', $dg['slots'] );
                                }
                                $time_label = implode( '; ', $dt_parts );
                            } else {
                                $time_label = implode( ', ', $common_slots );
                            }

                            $yp_batches[] = array(
                                'batch_name'              => $bn,
                                'is_redundant_batch_name' => rs_is_redundant_batch_name( $bn, $yp_name ),
                                'days_label'              => $bd,
                                'start_time'              => $bs,
                                'end_time'                => $be,
                                'common_slots'            => $common_slots,
                                'day_timings_grouped'     => $day_timings_grouped,
                                'timing_mode'             => ! empty( $day_timings_grouped ) ? 'per_day' : 'same_all',
                                'time_label'              => $time_label,
                            );
                        }
                    }
                }
                if ( !empty($yp_batches) ) {
                    $yoga_programs[] = array(
                        'program_name' => $yp_name,
                        'batches'      => $yp_batches,
                    );
                    if ( !in_array($yp_name, $programs, true) ) {
                        $programs[] = $yp_name;
                    }
                }
            }
        }

        $timing_mode = 'both';
        $timing_label = 'Morning & Evening';
        if ( !empty($operating_hours_list) ) {
            $first_oh = $operating_hours_list[0];
            $timing_label = $first_oh['days_label'] . ': ' . $first_oh['open_time'] . ' – ' . $first_oh['close_time'];
            if ( count($operating_hours_list) > 1 ) {
                $timing_label .= ' (+' . (count($operating_hours_list) - 1) . ' more)';
            }
        } elseif ( $hours && $hours !== 'Please refer to batch timings' ) {
            $timing_label = $hours;
        }
        $has_morning = false;
        $has_evening = false;
        foreach ( $yoga_programs as $yp ) {
            foreach ( $yp['batches'] as $yb ) {
                $t_check = ($yb['start_time'] ?? '') . ' ' . ($yb['end_time'] ?? '') . ' ' . ($yb['time_label'] ?? '');
                if ( stripos($t_check, 'AM') !== false ) $has_morning = true;
                if ( stripos($t_check, 'PM') !== false ) $has_evening = true;
            }
        }
        if ( $has_morning && !$has_evening ) $timing_mode = 'morning';
        elseif ( $has_evening && !$has_morning ) $timing_mode = 'evening';
        $phone = get_field('phone', $p->ID) ?: (get_post_meta($p->ID, 'phone', true) ?: '');
        $email = get_field('email', $p->ID) ?: (get_post_meta($p->ID, 'email', true) ?: 'info@rashtrotthana.org');
        $area = get_field('area', $p->ID) ?: (get_post_meta($p->ID, 'area', true) ?: '');

        $upload_dir = wp_upload_dir();
        $fallback_images = array(
            'sadashivnagar' => $upload_dir['baseurl'] . '/2026/10/Sadashivnagar.jpg',
            'gayathrinagar' => $upload_dir['baseurl'] . '/2026/10/Gayathrinagar.jpg',
            'rbi-layout'    => $upload_dir['baseurl'] . '/2026/10/RBI-layout.jpeg',
            'rbilayout'     => $upload_dir['baseurl'] . '/2026/10/RBI-layout.jpeg',
            'kamakshipalya' => $upload_dir['baseurl'] . '/2026/10/KAMAKSHIPALYA.jpg',
            'kg-nagar'      => $upload_dir['baseurl'] . '/2026/10/Kempegowda-Nagar.jpg',
            'kgnagar'       => $upload_dir['baseurl'] . '/2026/10/Kempegowda-Nagar.jpg',
            'nagarbhavi'    => $upload_dir['baseurl'] . '/2026/10/Nagarbhavi.jpeg',
            'vijaynagar'    => $upload_dir['baseurl'] . '/2026/10/Vijaynagar.jpg',
            'sunkenahalli'  => $upload_dir['baseurl'] . '/2026/10/Basavangudi.jpeg',
            'girinagar'     => $upload_dir['baseurl'] . '/2026/10/Girinagar.jpg',
            'aksharam'      => $upload_dir['baseurl'] . '/2026/10/Yoga-Prashikshana.jpg',
            'kundalahalli'  => $upload_dir['baseurl'] . '/2026/10/Kundalahalli.jpg',
            'jayanagar'     => $upload_dir['baseurl'] . '/2026/10/Jayanagara.jpg',
        );
        $c_slug = $p->post_name;
        $img = get_the_post_thumbnail_url($p->ID, 'large') ?: get_post_meta($p->ID, '_ry_image_url', true);
        if (!$img && isset($fallback_images[$c_slug])) {
            $img = $fallback_images[$c_slug];
        }
        if (!$img) $img = get_template_directory_uri() . '/assets/images/client/20200529-175453.jpg';

        $fallback_maps = array(
            'sadashivnagar' => 'https://maps.app.goo.gl/E3Dipy67Wwf5xkam8',
            'gayathrinagar' => 'https://maps.app.goo.gl/SCep2hzRv1xH2RmL9',
            'rbi-layout'    => 'https://maps.app.goo.gl/VNRgWBJkF2T9L2mo7',
            'rbilayout'     => 'https://maps.app.goo.gl/VNRgWBJkF2T9L2mo7',
            'kamakshipalya' => 'https://maps.app.goo.gl/QjpNjSdqVkfGjW3D6',
            'kg-nagar'      => 'https://maps.app.goo.gl/7x6twgWcDWvWVKRx9',
            'kgnagar'       => 'https://maps.app.goo.gl/7x6twgWcDWvWVKRx9',
            'nagarbhavi'    => 'https://maps.app.goo.gl/95rZNUx1rdTghNhq6',
            'vijaynagar'    => 'https://maps.app.goo.gl/jFy3yMB2wZTEjYWPA',
            'sunkenahalli'  => 'https://maps.app.goo.gl/mJV4THKcNoTKD4yk8',
            'kundalahalli'  => 'https://maps.app.goo.gl/8LNFGappKdPDxSHJ7',
            'jayanagar'     => 'https://maps.app.goo.gl/xkzHbuQHGYkNyoHG7',
        );

        $fallback_socials = array(
            'sadashivnagar' => array(
                'instagram' => 'https://www.instagram.com/invites/contact/?utm_source=ig_contact_invite&utm_medium=copy_link&utm_content=oihehvp',
                'facebook'  => 'https://www.facebook.com/rashtrotthanapathanjaliyogamandir.yoga',
                'linktree'  => 'https://linktr.ee/rysrisadashivnagar',
            ),
            'gayathrinagar' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanagayatrinagar?stkn=MWtjeGVkN2lmcG9hdA==',
                'facebook'  => 'https://www.facebook.com/profile.php?id=100087916731697&mibextid=ZbWKwL',
                'linktree'  => '',
            ),
            'rbi-layout' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanarbilayout/?hl=en',
                'facebook'  => 'https://www.facebook.com/photo/?fbid=122093703260352686&set=a.122093703290352686',
                'linktree'  => '',
            ),
            'rbilayout' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanarbilayout/?hl=en',
                'facebook'  => 'https://www.facebook.com/photo/?fbid=122093703260352686&set=a.122093703290352686',
                'linktree'  => '',
            ),
            'kamakshipalya' => array(
                'instagram' => 'https://www.instagram.com/rashtrottanabasaveshwaranagar?stkn=MXV1MnR3Z2sxNWVxOA==',
                'facebook'  => 'https://www.facebook.com/share/1ERBp1zPAh/',
                'linktree'  => '',
            ),
            'kg-nagar' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanakempegowdanagara?stkn=emk4NGNlcWl2ZWdu',
                'facebook'  => 'https://www.facebook.com/share/19M3dXaSLQ/',
                'linktree'  => '',
            ),
            'kgnagar' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanakempegowdanagara?stkn=emk4NGNlcWl2ZWdu',
                'facebook'  => 'https://www.facebook.com/share/19M3dXaSLQ/',
                'linktree'  => '',
            ),
            'nagarbhavi' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthananagarbhavi?stkn=MXRzcDl2OWp2aHFoaA==',
                'facebook'  => 'https://www.facebook.com/share/18Fz6TzN9z/',
                'linktree'  => '',
            ),
            'vijaynagar' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanavijayanagar?stkn=MmRuZ3h5bXB5dmVj',
                'facebook'  => 'https://www.facebook.com/share/1Jd2zSBJ2q/',
                'linktree'  => 'https://linktr.ee/RysriVijaynagar',
            ),
            'sunkenahalli' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanasunkenahalli?stkn=MWZyNXk4anRzbWtkcg==',
                'facebook'  => 'https://www.facebook.com/share/1Hip7xW11i/',
                'linktree'  => 'https://linktr.ee/sunkenahalli.rysri1',
            ),
            'kundalahalli' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanakundalahalli/',
                'facebook'  => 'https://www.facebook.com/rashtrotthanakundalahalli',
                'linktree'  => 'https://linktr.ee/admin/links',
            ),
            'jayanagar' => array(
                'instagram' => 'https://www.instagram.com/rashtrotthanajayanagar?stkn=cThsbDd3bDdidzl5',
                'facebook'  => 'https://www.facebook.com/share/1BsXeenHuR/',
                'linktree'  => '',
            ),
        );

        $map_url = get_post_meta($p->ID, 'map_url', true) ?: (get_field('map_url', $p->ID) ?: '');
        if (empty($map_url) && isset($fallback_maps[$c_slug])) {
            $map_url = $fallback_maps[$c_slug];
        }

        $ig_url = get_post_meta($p->ID, 'instagram_url', true) ?: (get_field('instagram_url', $p->ID) ?: '');
        if (empty($ig_url) && isset($fallback_socials[$c_slug]['instagram'])) {
            $ig_url = $fallback_socials[$c_slug]['instagram'];
        }

        $fb_url = get_post_meta($p->ID, 'facebook_url', true) ?: (get_field('facebook_url', $p->ID) ?: '');
        if (empty($fb_url) && isset($fallback_socials[$c_slug]['facebook'])) {
            $fb_url = $fallback_socials[$c_slug]['facebook'];
        }

        $lt_url = get_post_meta($p->ID, 'linktree_url', true) ?: (get_field('linktree_url', $p->ID) ?: '');
        if (empty($lt_url) && isset($fallback_socials[$c_slug]['linktree'])) {
            $lt_url = $fallback_socials[$c_slug]['linktree'];
        }

        $address = get_post_meta($p->ID, 'address', true) ?: (get_field('address', $p->ID) ?: $p->post_content);

        $act_tags = [];
        foreach ($programs as $pr) {
            $pr_low = strtolower($pr);
            if (strpos($pr_low, 'gym') !== false || strpos($pr_low, 'swim') !== false || strpos($pr_low, 'tennis') !== false) {
                $act_tags[] = 'fitness';
            }
            if (strpos($pr_low, 'karate') !== false || strpos($pr_low, 'taekwondo') !== false || strpos($pr_low, 'kalari') !== false) {
                $act_tags[] = 'martial-arts';
            }
            if (strpos($pr_low, 'bharatanatyam') !== false || strpos($pr_low, 'music') !== false || strpos($pr_low, 'flute') !== false || strpos($pr_low, 'violin') !== false || strpos($pr_low, 'veena') !== false || strpos($pr_low, 'tabla') !== false || strpos($pr_low, 'keyboard') !== false || strpos($pr_low, 'mridangam') !== false || strpos($pr_low, 'kathak') !== false || strpos($pr_low, 'art') !== false || strpos($pr_low, 'calligraphy') !== false || strpos($pr_low, 'rangoli') !== false || strpos($pr_low, 'kannada') !== false || strpos($pr_low, 'chess') !== false || strpos($pr_low, 'carnatic') !== false || strpos($pr_low, 'hindustani') !== false) {
                $act_tags[] = 'culture';
            }
            if (strpos($pr_low, 'ayurveda') !== false || strpos($pr_low, 'counselling') !== false || strpos($pr_low, 'acupressure') !== false || strpos($pr_low, 'acupuncture') !== false || strpos($pr_low, 'massage') !== false || strpos($pr_low, 'remedies') !== false) {
                $act_tags[] = 'therapy';
            }
            if (strpos($pr_low, 'bala') !== false || strpos($pr_low, 'samskara') !== false || strpos($pr_low, 'vishnu') !== false || strpos($pr_low, 'gita') !== false) {
                $act_tags[] = 'children';
            }
        }
        $act_tags = array_values(array_unique($act_tags));

        $centers[] = array(
            'id' => $p->post_name,
            'name' => $p->post_title,
            'area' => $area,
            'zone' => $zone,
            'zone_slug' => $z_slug,
            'lat' => $lat,
            'lng' => $lng,
            'phone' => $phone,
            'hours' => $hours,
            'operating_hours_list' => $operating_hours_list,
            'yoga_programs' => $yoga_programs,
            'timing' => $timing_mode,
            'timing_label' => $timing_label,
            'programs' => $programs,
            'activities' => $act_tags,
            'address' => $address,
            'email' => $email,
            'image' => $img,
            'features' => !empty($features) ? $features : ['Certified Instructors', 'Spacious Shala'],
            'activity_details' => $activity_details,
            'is_hq' => get_field('is_hq', $p->ID) ?: false,
            'map_url' => $map_url,
            'instagram_url' => $ig_url,
            'facebook_url' => $fb_url,
            'linktree_url' => $lt_url,
        );
    }
    return $centers;
}

function rs_get_flagship_centers() {
    $centers = rs_get_centers();
    $hq = array_values( array_filter( $centers, function($c) {
        return !empty($c['is_hq']);
    }));
    if ( empty( $hq ) && ! empty( $centers ) ) {
        return array_slice( $centers, 0, 4 );
    }
    return $hq;
}

function rs_get_faqs() {
    $posts = get_posts( array(
        'post_type'      => array( 'faq', 'rs_faq' ),
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'DESC' ),
    ) );
    $faqs = array();
    foreach ( $posts as $p ) {
        $faqs[] = array(
            'q' => $p->post_title,
            'a' => trim( strip_tags( $p->post_content ) )
        );
    }
    return $faqs;
}

// ── Activities ───────────────────────────────────────────────────────────────


function rs_get_activity_categories() {
    static $cached = null;
    if ( $cached !== null ) {
        return $cached;
    }

    $terms = get_terms( array(
        'taxonomy'   => 'activity_category',
        'hide_empty' => false,
    ) );

    if ( empty( $terms ) || is_wp_error( $terms ) ) {
        require get_template_directory() . '/data/activities-data.php';
        $cached = isset( $activity_categories ) ? $activity_categories : array();
        return $cached;
    }

    // Desired category display order matching all 8 categories
    $order_map = array(
        'yoga'                           => 1,
        'music-instrumental-arts'        => 2,
        'dance-performing-arts'          => 3,
        'sports-fitness-martial-arts'    => 4,
        'art-creative-skills'            => 5,
        'culture-education-values'       => 6,
        'traditional-therapies-wellness' => 7,
        'counselling-mental-wellbeing'   => 8,
    );

    $fallback_images = array(
        'yoga'                           => content_url( '/uploads/2026/10/Yoga.jpg' ),
        'music-instrumental-arts'        => content_url( '/uploads/2026/10/Music.jpg' ),
        'dance-performing-arts'          => content_url( '/uploads/2026/10/dance.jpg' ),
        'sports-fitness-martial-arts'    => content_url( '/uploads/2026/10/martial-arts.jpeg' ),
        'art-creative-skills'            => content_url( '/uploads/2026/10/arts.webp' ),
        'culture-education-values'       => content_url( '/uploads/2026/10/culture.jpeg' ),
        'traditional-therapies-wellness' => content_url( '/uploads/2026/10/Therapy.jpeg' ),
        'counselling-mental-wellbeing'   => content_url( '/uploads/2026/10/Counselling.jpeg' ),
    );

    $fallback_taglines = array(
        'yoga'                           => 'Authentic Asanas, Pranayama & Inner Harmony',
        'music-instrumental-arts'        => 'Vocal Classical, Strings & Percussion',
        'dance-performing-arts'          => 'Classical Expressions, Rhythms & Traditions',
        'sports-fitness-martial-arts'    => 'Endurance, Martial Disciplines & Agility',
        'art-creative-skills'            => 'Visual Arts, Fine Lettering & Heritage Designs',
        'culture-education-values'       => 'Vedic Wisdom, Sanskrit & Foundational Values',
        'traditional-therapies-wellness' => 'Holistic Healing, Ayurveda & Restorative Care',
        'counselling-mental-wellbeing'   => 'Adolescent Guidance, Family & Mental Wellness',
    );

    $categories = array();

    foreach ( $terms as $term ) {
        $term_id = 'activity_category_' . $term->term_id;
        $slug    = $term->slug;

        $tagline = get_field( 'tagline', $term_id ) ?: ( get_term_meta( $term->term_id, 'tagline', true ) ?: ( isset( $fallback_taglines[ $slug ] ) ? $fallback_taglines[ $slug ] : '' ) );
        $text    = get_field( 'text', $term_id ) ?: ( get_term_meta( $term->term_id, 'text', true ) ?: $term->description );
        $image   = get_field( 'image', $term_id ) ?: ( get_term_meta( $term->term_id, 'image', true ) ?: ( get_term_meta( $term->term_id, 'image_url', true ) ?: ( isset( $fallback_images[ $slug ] ) ? $fallback_images[ $slug ] : '' ) ) );

        $cat_data = array(
            'slug'    => $slug,
            'title'   => $term->name,
            'tagline' => $tagline,
            'text'    => $text,
            'image'   => $image,
            'order'   => isset( $order_map[ $slug ] ) ? $order_map[ $slug ] : 99,
            'items'   => array(),
        );

        // Query sub-activities for this category
        $activities = get_posts( array(
            'post_type'      => array( 'activity', 'rs_activity' ),
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order title',
            'order'          => 'ASC',
            'tax_query'      => array(
                array(
                    'taxonomy' => 'activity_category',
                    'field'    => 'term_id',
                    'terms'    => $term->term_id,
                ),
            ),
        ) );

        $seen_titles = array();
        foreach ( $activities as $act ) {
            $clean_title = trim( $act->post_title );
            if ( isset( $seen_titles[ $clean_title ] ) ) {
                continue;
            }
            $seen_titles[ $clean_title ] = true;

            $badge       = get_field( 'badge', $act->ID ) ?: ( get_post_meta( $act->ID, 'badge', true ) ?: 'Certified Program' );
            $centers_val = get_field( 'centers_text', $act->ID ) ?: ( get_post_meta( $act->ID, 'centers_text', true ) ?: ( get_field( 'centers', $act->ID ) ?: get_post_meta( $act->ID, 'centers', true ) ) );
            if ( empty( $centers_val ) || $centers_val === '0' || $centers_val === 0 ) {
                $centers_val = 'Available across Bengaluru Centers';
            }
            $batches     = get_field( 'batches_text', $act->ID ) ?: ( get_post_meta( $act->ID, 'batches_text', true ) ?: ( get_field( 'batches', $act->ID ) ?: ( get_post_meta( $act->ID, 'batches', true ) ?: 'Morning & Evening Batches Available' ) ) );
            $duration    = get_field( 'duration_text', $act->ID ) ?: ( get_post_meta( $act->ID, 'duration_text', true ) ?: ( get_field( 'duration', $act->ID ) ?: ( get_post_meta( $act->ID, 'duration', true ) ?: '60 Mins / Class' ) ) );
            $frequency   = get_field( 'frequency_text', $act->ID ) ?: ( get_post_meta( $act->ID, 'frequency_text', true ) ?: ( get_field( 'frequency', $act->ID ) ?: ( get_post_meta( $act->ID, 'frequency', true ) ?: 'Regular Weekly Schedule' ) ) );
            $eligibility = get_field( 'eligibility_text', $act->ID ) ?: ( get_post_meta( $act->ID, 'eligibility_text', true ) ?: ( get_field( 'eligibility', $act->ID ) ?: ( get_post_meta( $act->ID, 'eligibility', true ) ?: 'All Age Groups' ) ) );
            $age_group = trim( (string) get_post_meta( $act->ID, 'age_group', true ) );
            if ( $age_group && stripos( $eligibility, $age_group ) === false ) {
                $eligibility = $age_group . ( $eligibility ? ' — ' . $eligibility : '' );
            }

            $reg_open_val = get_post_meta( $act->ID, '_ry_registration_open', true );
            $is_reg_open  = ( $reg_open_val === '' || $reg_open_val === false || $reg_open_val === '1' || $reg_open_val === 1 );

            $cat_data['items'][] = array(
                'id'                => $act->ID,
                'name'              => $clean_title,
                'badge'             => $badge,
                'desc'              => $act->post_content,
                'centers'           => $centers_val,
                'batches'           => $batches,
                'duration'          => $duration,
                'frequency'         => $frequency,
                'eligibility'       => $eligibility,
                'registration_open' => $is_reg_open,
            );
        }

        $categories[] = $cat_data;
    }

    // Sort according to canonical order
    usort( $categories, function( $a, $b ) {
        return $a['order'] - $b['order'];
    } );

    $cached = $categories;
    return $cached;
}

// ── Student Registration AJAX Handler ─────────────────────────────────────────
add_action( 'wp_ajax_rs_submit_activity_registration', 'rs_handle_activity_registration' );
add_action( 'wp_ajax_nopriv_rs_submit_activity_registration', 'rs_handle_activity_registration' );

function rs_handle_activity_registration() {
    check_ajax_referer( 'rs_activity_reg_nonce', 'nonce' );

    $name        = sanitize_text_field( $_POST['student_name'] ?? '' );
    $phone       = sanitize_text_field( $_POST['student_phone'] ?? '' );
    $email       = sanitize_email( $_POST['student_email'] ?? '' );
    $activity    = sanitize_text_field( $_POST['activity_name'] ?? '' );
    $activity_id = absint( $_POST['activity_id'] ?? 0 );
    $center      = sanitize_text_field( $_POST['center_choice'] ?? '' );
    $timing      = sanitize_text_field( $_POST['preferred_timing'] ?? '' );
    $notes       = sanitize_textarea_field( $_POST['student_notes'] ?? '' );

    if ( empty( $name ) || empty( $phone ) || empty( $center ) ) {
        wp_send_json_error( array( 'message' => 'Please provide your Name, Phone Number, and select a Center.' ) );
    }

    // Resolve activity ID if missing
    if ( ! $activity_id && ! empty( $activity ) ) {
        $act_post = get_page_by_title( $activity, OBJECT, 'activity' );
        if ( ! $act_post ) {
            $act_post = get_page_by_title( $activity, OBJECT, 'rs_activity' );
        }
        if ( $act_post ) {
            $activity_id = $act_post->ID;
        }
    }

    $title = sprintf( 'Registration: %s (%s) - %s', $activity, $center, $name );
    $content = sprintf(
        "Student Registration Details:\n\nName: %s\nPhone: %s\nEmail: %s\nActivity: %s\nActivity ID: %d\nCenter: %s\nPreferred Timing: %s\nNotes: %s\nSubmitted: %s",
        $name, $phone, $email, $activity, $activity_id, $center, $timing, $notes, current_time( 'mysql' )
    );

    $inquiry_id = wp_insert_post( array(
        'post_title'   => $title,
        'post_content' => $content,
        'post_status'  => 'publish',
        'post_type'    => 'rs_inquiry',
    ) );

    if ( $inquiry_id && ! is_wp_error( $inquiry_id ) ) {
        update_post_meta( $inquiry_id, '_rs_student_name', $name );
        update_post_meta( $inquiry_id, '_rs_student_phone', $phone );
        update_post_meta( $inquiry_id, '_rs_student_email', $email );
        update_post_meta( $inquiry_id, '_rs_activity', $activity );
        if ( $activity_id ) {
            update_post_meta( $inquiry_id, '_rs_activity_id', $activity_id );
        }
        update_post_meta( $inquiry_id, '_rs_center', $center );
        update_post_meta( $inquiry_id, '_rs_timing', $timing );

        // Also insert into ry_registrations table for unified portal visibility
        global $wpdb;
        $reg_table = $wpdb->prefix . 'ry_registrations';
        $ans_table = $wpdb->prefix . 'ry_registration_answers';
        $has_reg_table = $wpdb->get_var( "SHOW TABLES LIKE '{$reg_table}'" ) === $reg_table;
        if ( $has_reg_table ) {
            $wpdb->insert(
                $reg_table,
                array(
                    'registration_uuid' => wp_generate_uuid4(),
                    'form_id'           => 1,
                    'activity_id'       => $activity_id,
                    'event_id'          => 0,
                    'name'              => $name,
                    'email'             => $email,
                    'phone'             => $phone,
                    'status'            => 'pending',
                    'language'          => 'en',
                    'source'            => 'web',
                    'submitted_at'      => current_time( 'mysql' ),
                )
            );
            $reg_id = $wpdb->insert_id;
            if ( $reg_id ) {
                if ( ! empty( $center ) ) {
                    $wpdb->insert( $ans_table, array(
                        'registration_id' => $reg_id,
                        'field_key'       => 'branch',
                        'field_value'     => $center,
                    ) );
                }
                if ( ! empty( $timing ) ) {
                    $wpdb->insert( $ans_table, array(
                        'registration_id' => $reg_id,
                        'field_key'       => 'timing',
                        'field_value'     => $timing,
                    ) );
                }
            }
        }

        wp_send_json_success( array(
            'message' => sprintf(
                'Namaste %s! Your registration for "%s" at our %s Center has been successfully submitted. Our coordinator will contact you shortly.',
                $name, $activity, $center
            ),
            'registration_id' => $reg_id ?? 0,
            'inquiry_id'      => $inquiry_id,
        ) );
    } else {
        wp_send_json_error( array( 'message' => 'Unable to save registration right now. Please try again or call your nearest center directly.' ) );
    }
}

// ── Event Registration AJAX Handler ───────────────────────────────────────────
add_action( 'wp_ajax_rs_submit_event_registration', 'rs_handle_event_registration' );
add_action( 'wp_ajax_nopriv_rs_submit_event_registration', 'rs_handle_event_registration' );

function rs_handle_event_registration() {
    check_ajax_referer( 'rs_event_reg_nonce', 'nonce' );

    $raw_event_id = sanitize_text_field( wp_unslash( $_POST['event_id'] ?? '' ) );
    $event_id     = 0;
    $event_post   = null;

    if ( is_numeric( $raw_event_id ) && absint( $raw_event_id ) > 0 ) {
        $event_id   = absint( $raw_event_id );
        $event_post = get_post( $event_id );
    } elseif ( ! empty( $raw_event_id ) ) {
        $event_post = get_page_by_path( sanitize_title( $raw_event_id ), OBJECT, array( 'event', 'rs_event' ) );
        if ( ! $event_post ) {
            $matched = get_posts( array(
                'name'           => $raw_event_id,
                'post_type'      => array( 'event', 'rs_event' ),
                'post_status'    => 'publish',
                'posts_per_page' => 1,
            ) );
            if ( ! empty( $matched ) ) {
                $event_post = $matched[0];
            }
        }
        if ( $event_post ) {
            $event_id = $event_post->ID;
        }
    }

    $name     = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
    $phone    = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
    $email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    $center   = sanitize_text_field( wp_unslash( $_POST['center'] ?? '' ) );

    if ( empty( $name ) || empty( $phone ) || empty( $event_id ) ) {
        wp_send_json_error( array( 'message' => 'Please provide your Full Name, Phone Number, and select an Event.' ) );
    }

    if ( ! $event_post ) {
        $event_post = get_post( $event_id );
    }
    if ( $event_post ) {
        $ev_reg_type = (string) get_post_meta( $event_id, '_ry_registration_type', true );
        $ev_reg_link = trim( (string) ( get_post_meta( $event_id, '_ry_registration_link', true ) ?: get_post_meta( $event_id, '_ry_google_form_url', true ) ) );
        $ev_use_gf   = get_post_meta( $event_id, '_ry_use_google_form', true );
        $is_external = ( $ev_reg_type === 'external' ) || ( $ev_reg_type !== 'internal' && $ev_reg_link !== '' && ( $ev_use_gf === '' || (int) $ev_use_gf === 1 ) );
        if ( $is_external ) {
            wp_send_json_error( array( 'message' => 'This event uses external registration. Please register using the external registration link.' ), 400 );
        }
    }
    $event_title = $event_post ? $event_post->post_title : 'Special Event';

    global $wpdb;
    $reg_table = $wpdb->prefix . 'ry_registrations';
    $ans_table = $wpdb->prefix . 'ry_registration_answers';
    $has_reg_table = $wpdb->get_var( "SHOW TABLES LIKE '{$reg_table}'" ) === $reg_table;

    $reg_id = 0;
    if ( $has_reg_table ) {
        $wpdb->insert(
            $reg_table,
            array(
                'registration_uuid' => wp_generate_uuid4(),
                'form_id'           => 1,
                'activity_id'       => 0,
                'event_id'          => $event_id,
                'name'              => $name,
                'email'             => $email,
                'phone'             => $phone,
                'status'            => 'pending',
                'language'          => 'en',
                'source'            => 'web',
                'submitted_at'      => current_time( 'mysql' ),
            )
        );
        $reg_id = $wpdb->insert_id;
        if ( $reg_id && ! empty( $center ) ) {
            $wpdb->insert( $ans_table, array(
                'registration_id' => $reg_id,
                'field_key'       => 'branch',
                'field_value'     => $center,
            ) );
        }
    }

    // Also persist as rs_inquiry so it is visible in inquiries & unified search
    $inquiry_title = sprintf( 'Event Registration: %s (%s) - %s', $event_title, $center ?: 'General', $name );
    $content = sprintf(
        "Event Registration Details:\n\nEvent: %s (ID: %d)\nName: %s\nPhone: %s\nEmail: %s\nPreferred Center / Branch: %s\nSubmitted: %s",
        $event_title, $event_id, $name, $phone, $email, $center ?: 'General', current_time( 'mysql' )
    );

    $inquiry_id = wp_insert_post( array(
        'post_title'   => $inquiry_title,
        'post_content' => $content,
        'post_status'  => 'publish',
        'post_type'    => 'rs_inquiry',
    ) );

    if ( $inquiry_id && ! is_wp_error( $inquiry_id ) ) {
        update_post_meta( $inquiry_id, '_rs_student_name', $name );
        update_post_meta( $inquiry_id, '_rs_student_phone', $phone );
        update_post_meta( $inquiry_id, '_rs_student_email', $email );
        update_post_meta( $inquiry_id, '_rs_event_id', $event_id );
        update_post_meta( $inquiry_id, '_rs_event_title', $event_title );
        update_post_meta( $inquiry_id, '_rs_activity', 'Event: ' . $event_title );
        update_post_meta( $inquiry_id, '_rs_center', $center );
    }

    wp_send_json_success( array(
        'message' => sprintf(
            'Namaste %s! Your registration for "%s" has been successfully received. Our coordinators will contact you soon.',
            $name, $event_title
        ),
        'registration_id' => $reg_id,
        'inquiry_id'      => $inquiry_id,
    ) );
}

// ── Events ───────────────────────────────────────────────────────────────────

function rs_get_events( $type = '' ) {
    $posts = get_posts( array('post_type' => array( 'event', 'rs_event' ), 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'ASC') );
    $events = array();
    foreach ( $posts as $p ) {
        $date_iso = get_field('event_date', $p->ID) ?: get_post_meta($p->ID, '_ry_event_date', true);
        if (!$date_iso) $date_iso = get_the_date('Y-m-d', $p);
        
        // ACF date could be Ymd (e.g., 20261015) or Y-m-d
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $date_iso, $m)) {
            $date_iso = $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        $ts = strtotime($date_iso);
        
        $start_raw = get_post_meta($p->ID, '_ry_start_time', true);
        $end_raw   = get_post_meta($p->ID, '_ry_end_time', true);
        $start     = rs_format_time_12h($start_raw);
        $end       = rs_format_time_12h($end_raw);
        if ($start && $end) {
            $time = "$start – $end";
        } else {
            $time = get_field('event_time', $p->ID) ?: ($start ?: "6:00 AM – 8:00 AM");
        }
        
        $img = get_the_post_thumbnail_url($p->ID, 'large') ?: get_post_meta($p->ID, '_ry_image_url', true);
        if (!$img) $img = get_template_directory_uri() . '/assets/images/client/18-01-25-suggi-sambhrama-kolata-in-rysri-kg-nagar-1-.jpg';
        
        $venue_obj = get_field('event_venue', $p->ID);
        $venue = get_post_meta($p->ID, '_ry_event_venue', true)
            ?: (get_post_meta($p->ID, '_ry_venue', true)
            ?: (get_field('event_venue_custom', $p->ID)
            ?: ($venue_obj ? $venue_obj->post_title : 'Rashtrotthana Center')));

        // Compare using midnight to ensure today's events are not marked past
        $today_midnight = strtotime(current_time('Y-m-d 00:00:00'));
        $is_past = $ts < $today_midnight;
        $override_type = get_post_meta($p->ID, '_ry_event_type', true);
        $e_type = $override_type ?: ($is_past ? 'past' : 'upcoming');

        if ( $type && $type !== $e_type ) {
            continue;
        }

        $category      = get_post_meta($p->ID, '_ry_event_category', true) ?: (get_field('event_category', $p->ID) ?: 'Special Event');
        $reg_open_meta = get_post_meta($p->ID, '_ry_registration_open', true);
        $reg_status    = get_field('registration_status', $p->ID) ?: get_post_meta($p->ID, '_ry_registration_status', true);
        if (!$reg_status) {
            if ($reg_open_meta === '0' || $reg_open_meta === 0 || $is_past || $e_type === 'past') {
                $reg_status = 'closed';
            } else {
                $reg_status = 'open';
            }
        }
        $raw_reg_type = (string) get_post_meta($p->ID, '_ry_registration_type', true);
        $raw_reg_link = trim((string) (
            get_post_meta($p->ID, '_ry_registration_link', true)
            ?: (get_post_meta($p->ID, '_ry_google_form_url', true)
            ?: (get_field('registration_link', $p->ID) ?: ''))
        ));
        $use_gf_flag  = get_post_meta($p->ID, '_ry_use_google_form', true);

        if ($raw_reg_type === 'internal') {
            $reg_type = 'internal';
        } elseif ($raw_reg_type === 'external') {
            $reg_type = ($raw_reg_link !== '') ? 'external' : 'internal';
        } else {
            $reg_type = ($raw_reg_link !== '' && ($use_gf_flag === '' || (int) $use_gf_flag === 1)) ? 'external' : 'internal';
        }
        $reg_link = ($reg_type === 'external' && $raw_reg_link !== '') ? esc_url_raw($raw_reg_link) : '';

        $events[] = array(
            'id' => $p->post_name ?: (string) $p->ID,
            'post_id' => $p->ID,
            'day' => date('d', $ts),
            'month' => date('M', $ts),
            'year' => date('Y', $ts),
            'date_iso' => $date_iso,
            'timeframe' => $is_past ? 'past' : strtolower(date('F', $ts)),
            'title' => $p->post_title,
            'venue' => $venue,
            'time' => $time,
            'category' => $category,
            'category_slug' => sanitize_title($category),
            'mode' => get_field('event_mode', $p->ID) ?: (get_post_meta($p->ID, '_ry_event_mode', true) ?: 'In-Person'),
            'type' => $e_type,
            'image' => $img,
            'desc' => $p->post_excerpt ?: wp_trim_words(strip_tags($p->post_content), 24, '...'),
            'full_text' => wpautop($p->post_content),
            'fee' => get_field('event_fee', $p->ID) ?: (get_post_meta($p->ID, '_ry_event_fee', true) ?: 'Free'),
            'registration_status' => $reg_status,
            'registration_type' => $reg_type,
            'registration_link' => $reg_link,
        );
    }

    usort( $events, function( $a, $b ) {
        return strcmp( (string) ( $a['date_iso'] ?? '' ), (string) ( $b['date_iso'] ?? '' ) );
    } );

    return $events;
}

function rs_get_news() {
    $posts = get_posts( array('post_type' => 'post', 'posts_per_page' => -1, 'post_status' => 'publish') );
    $news = array();
    foreach ( $posts as $p ) {
        $img = get_the_post_thumbnail_url($p->ID, 'large') ?: get_post_meta($p->ID, '_ry_image_url', true);
        if (!$img) $img = get_template_directory_uri() . '/assets/images/client/20200529-182250.jpg';
        
        $rt = get_post_meta($p->ID, '_ry_read_time', true) ?: '2 min read';
        
        $cats = wp_get_post_categories($p->ID, ['fields' => 'all']);
        $cat_name = !empty($cats) ? $cats[0]->name : 'News';
        $cat_slug = !empty($cats) ? $cats[0]->slug : 'news';

        $news[] = array(
            'id' => $p->post_name,
            'title' => $p->post_title,
            'date' => get_the_date('M j, Y', $p),
            'category' => $cat_name,
            'category_slug' => $cat_slug,
            'read_time' => $rt,
            'image' => $img,
            'excerpt' => $p->post_excerpt ?: wp_trim_words(strip_tags($p->post_content), 22, '...'),
            'full_text' => wpautop($p->post_content)
        );
    }
    
    return $news;
}

// ── Gallery ──────────────────────────────────────────────────────────────────

function rs_format_youtube_embed( $url ) {
    if ( preg_match( '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $url, $match ) ) {
        return 'https://www.youtube.com/embed/' . $match[1];
    }
    return $url;
}

function rs_get_gallery_albums() {
    $db_albums = get_posts( array(
        'post_type'      => 'rs_gallery_album',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );

    if ( ! empty( $db_albums ) ) {
        $albums = array();
        foreach ( $db_albums as $p ) {
            $raw_date = trim( (string) get_post_meta( $p->ID, '_rs_album_date', true ) );
            if ( ! $raw_date ) {
                $raw_date = get_the_date( 'F j, Y', $p );
            }
            $ts       = strtotime( $raw_date );
            $date_fmt = $ts ? date( 'M j, Y', $ts ) : $raw_date;
            $sort_ts  = $ts ?: strtotime( $p->post_date );

            $cover_url = get_the_post_thumbnail_url( $p->ID, 'large' );

            // Photos stored in _rs_album_photos
            $photos_raw = get_post_meta( $p->ID, '_rs_album_photos', true );
            $photo_ids  = array();
            if ( is_string( $photos_raw ) && ! empty( $photos_raw ) ) {
                if ( $photos_raw[0] === '[' ) {
                    $photo_ids = json_decode( $photos_raw, true ) ?: array();
                } else {
                    $photo_ids = array_filter( array_map( 'intval', explode( ',', $photos_raw ) ) );
                }
            } elseif ( is_array( $photos_raw ) ) {
                $photo_ids = $photos_raw;
            }
            $photo_ids = array_values( array_unique( array_filter( array_map( 'intval', $photo_ids ) ) ) );

            // Direct child image attachments on album post
            $attached = get_posts( array(
                'post_type'      => 'attachment',
                'post_mime_type' => 'image',
                'post_parent'    => $p->ID,
                'posts_per_page' => 200,
                'fields'         => 'ids',
                'orderby'        => 'menu_order ID',
                'order'          => 'ASC',
            ) );
            foreach ( $attached as $att_pid ) {
                $att_pid = (int) $att_pid;
                if ( $att_pid > 0 && ! in_array( $att_pid, $photo_ids, true ) ) {
                    $photo_ids[] = $att_pid;
                }
            }

            $photos    = array();
            $seen_att  = array();
            $seen_urls = array();
            foreach ( $photo_ids as $pid ) {
                $img_url = wp_get_attachment_image_url( $pid, 'large' ) ?: wp_get_attachment_url( $pid );
                if ( ! $img_url || in_array( $img_url, $seen_urls, true ) ) {
                    continue;
                }
                $seen_att[ $pid ] = true;
                $seen_urls[]      = $img_url;
                $photos[] = array(
                    'id'    => $pid,
                    'title' => get_the_title( $pid ) ?: html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
                    'url'   => $img_url,
                );
            }

            // Preserve any legacy ry_gallery image items linked to this album
            $linked_items = get_posts( array(
                'post_type'      => 'ry_gallery',
                'post_status'    => 'publish',
                'posts_per_page' => 200,
                'meta_query'     => array(
                    'relation' => 'OR',
                    array( 'key' => '_ry_gallery_album_id', 'value' => $p->ID ),
                    array( 'key' => '_ry_gallery_album_ids', 'value' => '"' . $p->ID . '"', 'compare' => 'LIKE' ),
                    array( 'key' => '_ry_gallery_album_ids', 'value' => '[' . $p->ID . ',', 'compare' => 'LIKE' ),
                    array( 'key' => '_ry_gallery_album_ids', 'value' => ',' . $p->ID . ',', 'compare' => 'LIKE' ),
                    array( 'key' => '_ry_gallery_album_ids', 'value' => ',' . $p->ID . ']', 'compare' => 'LIKE' ),
                    array( 'key' => '_ry_gallery_album_ids', 'value' => '[' . $p->ID . ']', 'compare' => '=' ),
                ),
            ) );
            foreach ( $linked_items as $li ) {
                if ( get_post_meta( $li->ID, '_ry_gallery_type', true ) === 'video' ) {
                    continue;
                }
                $att_id  = (int) get_post_thumbnail_id( $li->ID );
                if ( $att_id > 0 && isset( $seen_att[ $att_id ] ) ) {
                    continue;
                }
                $img_url = $att_id ? ( wp_get_attachment_image_url( $att_id, 'large' ) ?: wp_get_attachment_url( $att_id ) ) : '';
                if ( ! $img_url ) {
                    $img_url = get_post_meta( $li->ID, '_ry_gallery_image_url', true );
                }
                if ( ! $img_url || in_array( $img_url, $seen_urls, true ) ) {
                    continue;
                }
                $seen_urls[] = $img_url;
                $photos[] = array(
                    'id'    => $att_id ?: $li->ID,
                    'title' => html_entity_decode( $li->post_title, ENT_QUOTES, 'UTF-8' ),
                    'url'   => $img_url,
                );
            }

            if ( ! $cover_url && ! empty( $photos ) ) {
                $cover_url = $photos[0]['url'];
            }

            $albums[] = array(
                'id'          => $p->post_name ?: ( 'album-' . $p->ID ),
                'post_id'     => (int) $p->ID,
                'title'       => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
                'date'        => $date_fmt,
                'sort_ts'     => $sort_ts,
                'cover_image' => $cover_url ?: get_template_directory_uri() . '/assets/images/mandala-bg.jpg',
                'photo_count' => count( $photos ),
                'photos'      => $photos,
            );
        }

        usort( $albums, function ( $a, $b ) {
            return (int) ( $b['sort_ts'] ?? 0 ) <=> (int) ( $a['sort_ts'] ?? 0 );
        } );

        return $albums;
    }

    return array();
}

/**
 * Retrieve homepage Hero Slider images configured in Admin Portal -> Gallery
 */
function rs_get_hero_slider_images() {
    $saved  = get_option( 'radm_homepage_hero_slider', null );
    $slides = array();

    if ( is_array( $saved ) && ! empty( $saved ) ) {
        foreach ( $saved as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            $att_id = absint( $item['attachment_id'] ?? 0 );
            $url    = $att_id > 0 ? (string) wp_get_attachment_url( $att_id ) : '';
            if ( $url === '' ) {
                $url = trim( (string) ( $item['url'] ?? '' ) );
            }
            if ( $url === '' ) {
                continue;
            }
            $slides[] = array(
                'id'    => $att_id,
                'url'   => $url,
                'title' => trim( (string) ( $item['title'] ?? '' ) ) ?: 'Rashtrotthana Yoga',
                'alt'   => trim( (string) ( $item['alt'] ?? '' ) ) ?: ( trim( (string) ( $item['title'] ?? '' ) ) ?: 'Rashtrotthana Yoga community practitioners' ),
            );
        }
    }

    if ( empty( $slides ) ) {
        $slides[] = array(
            'id'    => 0,
            'url'   => content_url( '/uploads/2026/10/hero-section-1.jpg' ),
            'title' => 'Rashtrotthana Yoga Outdoor Session',
            'alt'   => 'Rashtrotthana Yoga community practitioners meditating outdoors',
        );
    }

    return $slides;
}

/**
 * Retrieve homepage Key Moments images (configured in Admin Portal -> Gallery, or fallback to Event Gallery)
 */
function rs_get_home_gallery_images( $limit = 12 ) {
    $saved_moments = get_option( 'radm_homepage_key_moments', null );
    if ( is_array( $saved_moments ) ) {
        $custom = array();
        foreach ( $saved_moments as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            $att_id = absint( $item['attachment_id'] ?? 0 );
            $url    = $att_id > 0 ? (string) wp_get_attachment_url( $att_id ) : '';
            if ( $url === '' ) {
                $url = trim( (string) ( $item['url'] ?? '' ) );
            }
            if ( $url === '' ) {
                continue;
            }
            $custom[] = array(
                'id'    => $att_id,
                'title' => ! empty( $item['title'] ) ? $item['title'] : 'Key Moment',
                'url'   => $url,
                'link'  => home_url( '/gallery/' ),
            );
        }
        return $custom;
    }

    $gallery   = array();
    $seen_urls = array();

    if ( function_exists( 'rs_get_gallery_albums' ) ) {
        $albums = rs_get_gallery_albums();
        foreach ( $albums as $album ) {
            $photos = isset( $album['photos'] ) && is_array( $album['photos'] ) ? $album['photos'] : array();
            foreach ( $photos as $photo ) {
                $url = isset( $photo['url'] ) ? trim( (string) $photo['url'] ) : '';
                if ( ! $url || isset( $seen_urls[ $url ] ) ) {
                    continue;
                }
                $seen_urls[ $url ] = true;
                $gallery[] = array(
                    'id'    => isset( $photo['id'] ) ? (int) $photo['id'] : 0,
                    'title' => ! empty( $photo['title'] ) ? $photo['title'] : ( $album['title'] ?? 'Gallery Photo' ),
                    'url'   => $url,
                    'link'  => home_url( '/gallery/' ),
                );
                if ( count( $gallery ) >= $limit ) {
                    return $gallery;
                }
            }
        }
    }

    return $gallery;
}

// ── Homepage ─────────────────────────────────────────────────────────────────

function rs_get_homepage_data() {
    require get_template_directory() . '/data/homepage-data.php';

    // Build dynamic center cards directly from database centers
    $db_centers = rs_get_centers();
    $center_cards = array();
    if ( ! empty( $db_centers ) ) {
        foreach ( $db_centers as $idx => $c ) {
            $center_cards[] = array(
                'name'        => $c['name'],
                'slug'        => $c['id'],
                'area'        => $c['area'],
                'image'       => $c['image'],
                'timing'      => ! empty( $c['timing_label'] ) ? $c['timing_label'] : 'Morning & Evening',
                'programs'    => ! empty( $c['programs'] ) ? $c['programs'] : array( 'General Yoga', 'Pranayama' ),
                'phone'       => $c['phone'],
                'address'     => $c['address'],
                'is_default'  => ( $idx < 4 ),
            );
        }
    } else {
        $center_cards = $rs_home_center_cards;
    }

    // Build dynamic activities if categories exist
    $db_cats = rs_get_activity_categories();
    $activities_list = array();
    if ( ! empty( $db_cats ) ) {
        foreach ( $db_cats as $cat ) {
            $activities_list[] = array(
                'name'  => $cat['title'],
                'slug'  => $cat['slug'],
                'desc'  => $cat['text'],
                'image' => $cat['image'],
                'link'  => home_url( '/activities/#' . $cat['slug'] ),
            );
        }
    }
    if ( empty( $activities_list ) ) {
        $activities_list = isset( $rs_home_activities ) ? $rs_home_activities : array();
    }

    return array(
        'activities'         => $activities_list,
        'center_cards'       => $center_cards,
        'stats'              => $rs_home_stats,
        'values'             => $rs_home_values,
        'founder'            => $rs_home_founder,
        'activity_fallbacks' => isset( $rs_activity_fallbacks ) ? $rs_activity_fallbacks : array(),
        'event_fallbacks'    => $rs_event_fallbacks,
    );
}
