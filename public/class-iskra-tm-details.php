<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Public training detail pages with optional editorial or simple layouts. */
final class Iskra_TM_Details {
    public static function init() {
        add_filter( 'the_content', array( __CLASS__, 'render' ), 20 );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_filter( 'template_include', array( __CLASS__, 'single_template' ), 99 );
        add_shortcode( 'iskra_tm_training_facts', array( __CLASS__, 'facts_shortcode' ) );
    }

    public static function single_template( $template ) {
        if ( self::is_training() ) {
            $custom = ISKRA_TM_PATH . 'public/templates/single-training.php';
            if ( is_readable( $custom ) ) { return $custom; }
        }
        return $template;
    }
    private static function is_training() { return is_singular( Iskra_TM_Trainings::TYPE ); }
    public static function assets() {
        $page_with_facts = is_singular( 'page' ) && ( has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'iskra_tm_training_facts' ) || isset( $_GET['iskra_tm_training'] ) );
        if ( self::is_training() || $page_with_facts ) {
            wp_enqueue_style( 'iskra-tm-details', plugins_url( 'public/assets/details.css', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION );
        }
    }
    private static function date( $raw ) {
        if ( ! is_string( $raw ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $raw ) ) { return false; }
        $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $raw, wp_timezone() );
        return $date && $date->format( 'Y-m-d' ) === $raw ? $date : false;
    }
    /** Respect the selected weekly occurrence and its exception overrides. */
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
    private static function german() {
        $locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
        return 0 === strpos( strtolower( $locale ), 'de' );
    }
    private static function date_label( DateTimeImmutable $day ) {
        // Force a human-readable date order even when the site uses an English-format setting.
        $pattern = self::german() ? 'l, j. F Y' : 'l, F j, Y';
        return wp_date( $pattern, $day->getTimestamp(), wp_timezone() );
    }
    private static function sport_label( $name ) {
        if ( ! self::german() ) { return $name; }
        $known = array( 'running' => 'Laufen', 'cycling' => 'Radfahren', 'swimming' => 'Schwimmen', 'strength' => 'Krafttraining', 'other' => 'Sonstiges' );
        return isset( $known[ strtolower( trim( $name ) ) ] ) ? $known[ strtolower( trim( $name ) ) ] : $name;
    }
    /** Optional internal custom page, validated at render time. */
    public static function custom_page_url( $post_id ) {
        $raw = get_post_meta( $post_id, Iskra_TM_Trainings::META . 'custom_details_url', true );
        if ( ! is_string( $raw ) || ! $raw ) { return ''; }
        $url = esc_url_raw( $raw, array( 'http', 'https' ) );
        $home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        $link_host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
        return $url && $home_host && $link_host === $home_host ? $url : '';
    }

    /** Optional shortcode for a club-designed Gutenberg Page. Never shows private or password-protected training data. */
    public static function facts_shortcode() {
        $id = isset( $_GET['iskra_tm_training'] ) && is_scalar( $_GET['iskra_tm_training'] ) ? absint( wp_unslash( $_GET['iskra_tm_training'] ) ) : 0;
        if ( ! $id || Iskra_TM_Trainings::TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) { return ''; }
        $item = self::occurrence( $id );
        if ( ! $item ) { return ''; }
        $fields = array(
            array( __( 'Date', 'iskracore-training-manager' ), self::date_label( $item['date'] ) ),
            array( __( 'Time', 'iskracore-training-manager' ), trim( (string) $item['start'] ) . ' – ' . trim( (string) $item['end'] ) ),
            array( __( 'Coach', 'iskracore-training-manager' ), $item['coach'] ),
            array( __( 'Location', 'iskracore-training-manager' ), $item['location'] ),
        );
        ob_start();
        echo '<div class="iskra-tm-facts">';
        if ( $item['cancelled'] ) { echo '<p class="iskra-tm-detail-notice">' . esc_html__( 'This training session has been cancelled.', 'iskracore-training-manager' ) . '</p>'; }
        echo '<div class="iskra-tm-facts-heading">' . esc_html( get_the_title( $id ) ) . '</div><div class="iskra-tm-facts-grid">';
        foreach ( $fields as $field ) {
            if ( ! trim( (string) $field[1] ) ) { continue; }
            echo '<div><small>' . esc_html( $field[0] ) . '</small><strong>' . esc_html( $field[1] ) . '</strong></div>';
        }
        echo '</div></div>';
        return ob_get_clean();
    }

    public static function render( $content ) {
        if ( ! self::is_training() || ! in_the_loop() || ! is_main_query() ) { return $content; }
        $id = get_the_ID();
        if ( ! $id || post_password_required( $id ) ) { return $content; }
        $item = self::occurrence( $id );
        if ( ! $item ) { return $content; }

        $terms = get_the_terms( $id, Iskra_TM_Trainings::TAX );
        $term = $terms && ! is_wp_error( $terms ) ? $terms[0] : false;
        $sport = $term ? self::sport_label( $term->name ) : '';
        $color = $term ? Iskra_TM_Colors::get( $term ) : '#16a34a';
        $color = sanitize_hex_color( $color );
        if ( ! $color ) { $color = '#16a34a'; }
        $layout = get_post_meta( $id, Iskra_TM_Trainings::META . 'detail_layout', true );
        $layout = 'simple' === $layout ? 'simple' : 'editorial';
        $map_url = esc_url( (string) get_post_meta( $id, Iskra_TM_Trainings::META . 'map_url', true ) );
        $date_label = self::date_label( $item['date'] );
        $time_label = trim( (string) $item['start'] ) . ' – ' . trim( (string) $item['end'] );
        $title = get_the_title( $id );
        $excerpt = has_excerpt( $id ) ? get_the_excerpt( $id ) : '';
        $hero_image_id = absint( get_post_meta( $id, Iskra_TM_Trainings::META . 'hero_image_id', true ) );
        if ( ! $hero_image_id || ! wp_attachment_is_image( $hero_image_id ) ) { $hero_image_id = get_post_thumbnail_id( $id ); }
        // Optional summary comes only from the user's excerpt; do not duplicate the whole description.
        $has_description = '' !== trim( (string) $content );
        $back_url = wp_get_referer();
        $back_url = $back_url ? wp_validate_redirect( $back_url, '' ) : '';
        if ( $back_url && untrailingslashit( strtok( $back_url, '?' ) ) === untrailingslashit( get_permalink( $id ) ) ) { $back_url = ''; }
        $map_label = __( 'Open map', 'iskracore-training-manager' );
        $data = array(
            array( __( 'Date', 'iskracore-training-manager' ), $date_label ),
            array( __( 'Time', 'iskracore-training-manager' ), $time_label ),
            array( __( 'Coach', 'iskracore-training-manager' ), $item['coach'] ),
            array( __( 'Location', 'iskracore-training-manager' ), $item['location'] ),
        );
        ob_start();
        ?>
        <article class="iskra-tm-detail iskra-tm-detail--<?php echo esc_attr( $layout ); ?>" style="--tm-accent:<?php echo esc_attr( $color ); ?>" aria-label="<?php echo esc_attr__( 'Training details', 'iskracore-training-manager' ); ?>">
            <header class="iskra-tm-detail-hero">
                <?php if ( 'editorial' === $layout && $hero_image_id ) : ?>
                    <div class="iskra-tm-detail-photo" aria-hidden="true"><?php echo wp_get_attachment_image( $hero_image_id, 'full', false, array( 'loading' => 'eager', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress thumbnail markup. ?></div>
                <?php endif; ?>
                <div class="iskra-tm-detail-container iskra-tm-detail-hero-content">
                    <div class="iskra-tm-detail-overline"><i aria-hidden="true"></i><?php echo esc_html__( 'Training details', 'iskracore-training-manager' ); ?><?php if ( $sport ) : ?><span aria-hidden="true"> / </span><?php echo esc_html( $sport ); ?><?php endif; ?></div>
                    <?php if ( $item['cancelled'] ) : ?><div class="iskra-tm-detail-cancelled" role="status"><?php echo esc_html__( 'Cancelled', 'iskracore-training-manager' ); ?></div><?php endif; ?>
                    <h1 class="iskra-tm-detail-title"><?php echo esc_html( $title ); ?></h1>
                    <?php if ( $excerpt ) : ?><p class="iskra-tm-detail-lead"><?php echo esc_html( wp_strip_all_tags( $excerpt ) ); ?></p><?php endif; ?>
                    <div class="iskra-tm-detail-hero-meta">
                        <?php foreach ( $data as $field ) : ?>
                            <?php if ( '' === trim( (string) $field[1] ) ) { continue; } ?>
                            <div class="iskra-tm-detail-meta-item"><small><?php echo esc_html( $field[0] ); ?></small><strong><?php echo esc_html( $field[1] ); ?></strong></div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ( $back_url ) : ?><a class="iskra-tm-detail-back" href="<?php echo esc_url( $back_url ); ?>">← <?php echo esc_html__( 'Back to calendar', 'iskracore-training-manager' ); ?></a><?php endif; ?>
                </div>
            </header>
            <div class="iskra-tm-detail-main">
                <div class="iskra-tm-detail-container iskra-tm-detail-columns">
                    <div class="iskra-tm-detail-article">
                        <?php if ( $item['cancelled'] ) : ?><p class="iskra-tm-detail-notice" role="status"><?php echo esc_html__( 'This training session has been cancelled.', 'iskracore-training-manager' ); ?></p><?php endif; ?>
                        <?php if ( $has_description ) : ?>
                            <div class="iskra-tm-detail-section-label"><i></i><?php echo esc_html__( 'About this training', 'iskracore-training-manager' ); ?></div>
                            <div class="iskra-tm-detail-richtext"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content was already sanitized and filtered by WordPress. ?></div>
                        <?php else : ?>
                            <div class="iskra-tm-detail-section-label"><i></i><?php echo esc_html__( 'About this training', 'iskracore-training-manager' ); ?></div>
                            <p class="iskra-tm-detail-empty"><?php echo esc_html__( 'More information about this training will be available soon.', 'iskracore-training-manager' ); ?></p>
                        <?php endif; ?>
                    </div>
                    <aside class="iskra-tm-detail-aside" aria-label="<?php echo esc_attr__( 'Training information', 'iskracore-training-manager' ); ?>">
                        <div class="iskra-tm-detail-side-card">
                            <div class="iskra-tm-detail-side-label"><?php echo esc_html__( 'Training information', 'iskracore-training-manager' ); ?></div>
                            <?php if ( $sport ) : ?><span class="iskra-tm-detail-sport"><i></i><?php echo esc_html( $sport ); ?></span><?php endif; ?>
                            <?php if ( $item['location'] ) : ?><div class="iskra-tm-detail-side-row"><small><?php echo esc_html__( 'Location', 'iskracore-training-manager' ); ?></small><strong><?php echo esc_html( $item['location'] ); ?></strong></div><?php endif; ?>
                            <?php if ( $map_url ) : ?><a class="iskra-tm-detail-side-link" href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $map_label ); ?> ↗</a><?php endif; ?>
                            <?php if ( $item['coach'] ) : ?><div class="iskra-tm-detail-side-row"><small><?php echo esc_html__( 'Coach', 'iskracore-training-manager' ); ?></small><strong><?php echo esc_html( $item['coach'] ); ?></strong></div><?php endif; ?>
                            <?php if ( $item['repeat'] ) : ?><div class="iskra-tm-detail-side-row"><small><?php echo esc_html__( 'Repeat', 'iskracore-training-manager' ); ?></small><strong><?php echo esc_html__( 'Repeats weekly', 'iskracore-training-manager' ); ?><?php if ( $item['until'] ) { echo ' · ' . esc_html__( 'Until', 'iskracore-training-manager' ) . ' ' . esc_html( self::date_label( $item['until'] ) ); } ?></strong></div><?php endif; ?>
                        </div>
                    </aside>
                </div>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }
}
