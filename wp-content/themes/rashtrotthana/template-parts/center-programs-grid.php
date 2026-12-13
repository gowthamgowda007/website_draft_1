<?php
/**
 * Reusable Program & Batch Schedule Grid for Centers & Center Details Modal.
 * Supports multiple time slots per day, common multi-slots, clean day labels,
 * non-redundant batch names, and Show More / Show Less (>6 batches).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$programs_grouped = $args['yoga_programs_grouped'] ?? array();
if ( empty( $programs_grouped ) || ! is_array( $programs_grouped ) ) {
    return;
}
?>
<div class="rs-yoga-programs-grid">
    <?php foreach ( $programs_grouped as $yp ) :
        $batches     = is_array( $yp['batches'] ?? null ) ? $yp['batches'] : array();
        $total_count = count( $batches );
        $has_more    = $total_count > 6;
    ?>
        <div class="rs-yoga-program-card">
            <div class="rs-yoga-program-head">
                <h4 class="rs-yoga-program-title"><?php echo esc_html( $yp['program_name'] ); ?></h4>
                <span class="rs-center-act-badge">
                    <?php echo esc_html( $total_count . ' ' . ( $total_count === 1 ? 'Batch' : 'Batches' ) ); ?>
                </span>
            </div>

            <div class="rs-yoga-batch-list">
                <?php foreach ( $batches as $b_idx => $yb ) :
                    $is_extra        = $b_idx >= 6;
                    $show_batch_name = empty( $yb['is_redundant_batch_name'] ) && ! empty( $yb['batch_name'] );
                    $day_groups      = is_array( $yb['day_timings_grouped'] ?? null ) ? $yb['day_timings_grouped'] : array();
                    $common_slots    = is_array( $yb['common_slots'] ?? null ) ? $yb['common_slots'] : array();
                    if ( empty( $common_slots ) && ! empty( $yb['start_time'] ) && ! empty( $yb['end_time'] ) ) {
                        $common_slots = array( $yb['start_time'] . ' – ' . $yb['end_time'] );
                    }
                ?>
                    <div class="rs-yoga-batch-row<?php echo $is_extra ? ' rs-yoga-batch-extra' : ''; ?>"<?php echo $is_extra ? ' hidden' : ''; ?>>
                        <?php if ( ! empty( $day_groups ) ) : ?>
                            <?php if ( $show_batch_name ) : ?>
                                <div class="rs-yoga-batch-header">
                                    <span class="rs-yoga-batch-name"><?php echo esc_html( $yb['batch_name'] ); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="rs-yoga-day-slots-list">
                                <?php foreach ( $day_groups as $dg ) :
                                    $slots = is_array( $dg['slots'] ?? null ) ? $dg['slots'] : array();
                                ?>
                                    <div class="rs-yoga-day-slot-line">
                                        <span class="rs-yoga-batch-days"><?php echo esc_html( $dg['day'] ); ?></span>
                                        <div class="rs-yoga-batch-time-group">
                                            <?php foreach ( $slots as $slot_lbl ) : ?>
                                                <span class="rs-yoga-batch-time-pill"><?php echo esc_html( $slot_lbl ); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <div class="rs-yoga-batch-common-line">
                                <div class="rs-yoga-batch-left">
                                    <?php if ( $show_batch_name ) : ?>
                                        <span class="rs-yoga-batch-name"><?php echo esc_html( $yb['batch_name'] ); ?></span>
                                    <?php endif; ?>
                                    <?php if ( ! empty( $yb['days_label'] ) ) : ?>
                                        <span class="rs-yoga-batch-days"><?php echo esc_html( $yb['days_label'] ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="rs-yoga-batch-time-group">
                                    <?php foreach ( $common_slots as $slot_lbl ) : ?>
                                        <span class="rs-yoga-batch-time-pill"><?php echo esc_html( $slot_lbl ); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ( $has_more ) :
                $hidden_count = $total_count - 6;
            ?>
                <button type="button"
                        class="rs-yoga-batches-toggle"
                        aria-expanded="false"
                        data-more-label="<?php echo esc_attr( 'Show More (' . $hidden_count . ' more)' ); ?>"
                        data-less-label="Show Less">
                    <span class="rs-yoga-batches-toggle-text"><?php echo esc_html( 'Show More (' . $hidden_count . ' more)' ); ?></span>
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
