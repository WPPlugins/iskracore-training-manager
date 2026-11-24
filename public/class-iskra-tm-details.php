<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Theme-compatible single training details. Each calendar occurrence has its own dated link. */
final class Iskra_TM_Details {
    public static function init() {
        add_filter( 'the_content', array( __CLASS__, 'render' ), 20 );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_filter( 'template_include', array( __CLASS__, 'single_template' ), 99 );
    }

    /** Use a purpose-built training template instead of theme post metadata blocks. */
    public static function single_template( $template ) {
        if ( self::is_training() ) {
            $custom = ISKRA_TM_PATH . 'public/templates/single-training.php';
            if ( is_readable( $custom ) ) {
                return $custom;
            }
        }
        return $template;
    }

    private static function is_training() {
        return is_singular( Iskra_TM_Trainings::TYPE );
    }

    public static function assets() {
        if ( self::is_training() ) {
            wp_enqueue_style( 'iskra-tm-details', plugins_url( 'public/assets/details.css', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION );
        }
    }

    private static function date( $raw ) {
        if ( ! is_string( $raw ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $raw ) ) { return false; }
        $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $raw, wp_timezone() );
        return $date && $date->format( 'Y-m-d' ) === $raw ? $date : false;
    }

    private static function occurrence( $id ) {
        $prefix = Iskra_TM_Trainings::META;
        $initial = self::date( get_post_meta( $id, $prefix . 'date', true ) );
        if ( ! $initial ) { return false; }
        $repeat = 'weekly' === get_post_meta( $id, $prefix . 'repeat', true );
        $until = $repeat ? self::date( get_post_meta( $id, $prefix . 'until', true ) ) : false;
        $selected = $initial;
        if ( isset( $_GET['iskra_tm_date'] ) && is_string( $_GET['iskra_tm_date'] ) ) {
            $requested = self::date( sanitize_text_field( wp_unslash( $_GET['iskra_tm_date'] ) ) );
            if ( $requested ) {
                $difference = (int) $initial->diff( $requested )->format( '%r%a' );
                if ( ( $repeat && $until && $requested >= $initial && $requested <= $until && 0 === $difference % 7 ) || ( ! $repeat && $requested == $initial ) ) {
                    $selected = $requested;
                }
            }
        }
        $key = $selected->format( 'Y-m-d' );
        $exceptions = $repeat ? get_post_meta( $id, $prefix . 'exceptions', true ) : array();
        $override = is_array( $exceptions ) && isset( $exceptions[ $key ] ) && is_array( $exceptions[ $key ] ) ? $exceptions[ $key ] : array();
        $changed = isset( $override['action'] ) && 'change' === $override['action'];
        $get = function( $field ) use ( $id, $prefix, $changed, $override ) {
            $base = get_post_meta( $id, $prefix . $field, true );
            return $changed && isset( $override[ $field ] ) && '' !== $override[ $field ] ? $override[ $field ] : $base;
        };
        return array(
            'date' => $selected,
            'start' => $get( 'start' ),
            'end' => $get( 'end' ),
            'coach' => $get( 'coach' ),
            'location' => $get( 'location' ),
            'repeat' => $repeat,
            'until' => $until,
            'cancelled' => isset( $override['action'] ) && 'cancel' === $override['action'],
        );
    }

    public static function render( $content ) {
        if ( ! self::is_training() || ! in_the_loop() || ! is_main_query() ) { return $content; }
        $id = get_the_ID();
        if ( ! $id || post_password_required( $id ) ) { return $content; }
        $item = self::occurrence( $id );
        if ( ! $item ) { return $content; }

        $terms = get_the_terms( $id, Iskra_TM_Trainings::TAX );
        $sport = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
        $date_label = wp_date( get_option( 'date_format', 'F j, Y' ), $item['date']->getTimestamp(), wp_timezone() );
        $start = trim( (string) $item['start'] );
        $end = trim( (string) $item['end'] );
        $time_label = $start && $end ? $start . ' – ' . $end : ( $start ? $start : $end );
        $fields = array(
            array( __( 'Date', 'iskracore-training-manager' ), $date_label, 'calendar' ),
            array( __( 'Time', 'iskracore-training-manager' ), $time_label, 'clock' ),
            array( __( 'Coach', 'iskracore-training-manager' ), $item['coach'], 'coach' ),
            array( __( 'Location', 'iskracore-training-manager' ), $item['location'], 'location' ),
        );
        ob_start();
        ?>
        <section class="iskra-tm-single" aria-label="<?php echo esc_attr__( 'Training details', 'iskracore-training-manager' ); ?>">
            <div class="iskra-tm-single-head">
                <span class="iskra-tm-single-eyebrow"><?php echo esc_html__( 'Training details', 'iskracore-training-manager' ); ?></span>
                <?php if ( $sport ) : ?><span class="iskra-tm-single-sport"><?php echo esc_html( $sport ); ?></span><?php endif; ?>
                <?php if ( $item['cancelled'] ) : ?><span class="iskra-tm-single-cancelled"><?php echo esc_html__( 'Cancelled', 'iskracore-training-manager' ); ?></span><?php endif; ?>
                <h2 class="iskra-tm-single-title"><?php echo esc_html( get_the_title( $id ) ); ?></h2>
                <p class="iskra-tm-single-subtitle"><?php echo esc_html__( 'Training information', 'iskracore-training-manager' ); ?></p>
            </div>
            <div class="iskra-tm-single-body">
                <?php if ( $item['cancelled'] ) : ?>
                    <p class="iskra-tm-single-notice" role="status"><?php echo esc_html__( 'This training session has been cancelled.', 'iskracore-training-manager' ); ?></p>
                <?php endif; ?>
                <div class="iskra-tm-single-grid">
                    <?php foreach ( $fields as $field ) : ?>
                        <?php if ( '' === trim( (string) $field[1] ) ) { continue; } ?>
                        <div class="iskra-tm-single-field">
                            <span class="iskra-tm-single-field-label"><?php echo esc_html( $field[0] ); ?></span>
                            <span class="iskra-tm-single-field-value"><?php echo esc_html( $field[1] ); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ( $item['repeat'] ) : ?>
                    <p class="iskra-tm-single-repeat"><?php echo esc_html__( 'Repeats weekly', 'iskracore-training-manager' ); ?><?php if ( $item['until'] ) { echo ' · ' . esc_html__( 'Until', 'iskracore-training-manager' ) . ' ' . esc_html( wp_date( get_option( 'date_format', 'F j, Y' ), $item['until']->getTimestamp(), wp_timezone() ) ); } ?></p>
                <?php endif; ?>
                <?php if ( trim( wp_strip_all_tags( $content ) ) !== '' ) : ?>
                    <div class="iskra-tm-single-description">
                        <h3><?php echo esc_html__( 'About this training', 'iskracore-training-manager' ); ?></h3>
                        <?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already filtered by the_content. ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }
}
