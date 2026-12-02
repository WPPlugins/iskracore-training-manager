<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Public calendar (Free). Excludes non-public and password-protected trainings. */
final class Iskra_TM_Calendar {
    public static function init() {
        add_shortcode( 'iskracore_training_calendar', array( __CLASS__, 'shortcode' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
    }
    public static function routes() {
        register_rest_route( 'iskra-tm/v1', '/calendar', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array( __CLASS__, 'api_events' ),
            'permission_callback' => '__return_true',
            'args' => array(
                'start' => array( 'required' => true, 'type' => 'string' ),
                'end' => array( 'required' => true, 'type' => 'string' ),
            ),
        ) );
    }
    private static function date( $value ) {
        if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) { return false; }
        $dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
        return $dt && $dt->format( 'Y-m-d' ) === $value ? $dt : false;
    }
    public static function api_events( WP_REST_Request $request ) {
        $start = self::date( $request->get_param( 'start' ) );
        $end = self::date( $request->get_param( 'end' ) );
        if ( ! $start || ! $end || $start > $end || (int) $start->diff( $end )->format( '%a' ) > 42 ) {
            return new WP_Error( 'iskra_tm_invalid_range', __( 'Invalid calendar range (maximum 43 days).', 'iskracore-training-manager' ), array( 'status' => 400 ) );
        }
        $start_date = $start->format( 'Y-m-d' );
        $end_date = $end->format( 'Y-m-d' );
        $prefix = Iskra_TM_Trainings::META;
        // Include single trainings within range and weekly series whose start predates the end.
        $query = new WP_Query( array(
            'post_type' => Iskra_TM_Trainings::TYPE,
            'post_status' => 'publish',
            // Password-protected published posts are not publicly readable.
            'has_password' => false,
            'posts_per_page' => 500,
            'no_found_rows' => true,
            'orderby' => 'ID',
            'order' => 'ASC',
            'meta_query' => array(
                'relation' => 'AND',
                array( 'key' => $prefix . 'date', 'value' => $end_date, 'compare' => '<=', 'type' => 'DATE' ),
                array( 'relation' => 'OR',
                    array( 'key' => $prefix . 'date', 'value' => $start_date, 'compare' => '>=', 'type' => 'DATE' ),
                    array( 'relation' => 'AND',
                        array( 'key' => $prefix . 'repeat', 'value' => 'weekly', 'compare' => '=' ),
                        array( 'key' => $prefix . 'until', 'value' => $start_date, 'compare' => '>=', 'type' => 'DATE' ),
                    ),
                ),
            ),
        ) );
        $events = array();
        foreach ( $query->posts as $post ) {
            // Defense in depth: never serialize protected content, even if another
            // plugin modifies the query or a custom filter injects extra posts.
            if ( 'publish' !== $post->post_status || ! empty( $post->post_password ) ) {
                continue;
            }
            $date = self::date( get_post_meta( $post->ID, $prefix . 'date', true ) );
            $from = get_post_meta( $post->ID, $prefix . 'start', true );
            $to = get_post_meta( $post->ID, $prefix . 'end', true );
            if ( ! $date || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $from ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $to ) ) { continue; }
            $repeat = get_post_meta( $post->ID, $prefix . 'repeat', true ) === 'weekly';
            $until = $repeat ? self::date( get_post_meta( $post->ID, $prefix . 'until', true ) ) : false;
            $last = $repeat && $until ? min( $end, $until ) : $date;
            $first = $date;
            if ( $repeat && $first < $start ) {
                $days = (int) $first->diff( $start )->format( '%a' );
                $weeks = (int) ceil( $days / 7 );
                $first = $first->modify( '+' . $weeks . ' weeks' );
            }
            $sports = wp_get_post_terms( $post->ID, Iskra_TM_Trainings::TAX );
            $sport_term = ! is_wp_error( $sports ) && $sports ? $sports[0] : false;
            $sport = $sport_term ? $sport_term->name : '';
            $sport_color = $sport_term ? Iskra_TM_Colors::get( $sport_term ) : '#64748b';
            $exceptions = get_post_meta( $post->ID, $prefix . 'exceptions', true );
            if ( ! is_array( $exceptions ) ) { $exceptions = array(); }
            for ( $d = $first; $d <= $last && $d <= $end; $d = $d->modify( '+7 days' ) ) {
                if ( $d >= $start ) {
                    $exception = $repeat && isset( $exceptions[ $d->format( 'Y-m-d' ) ] ) && is_array( $exceptions[ $d->format( 'Y-m-d' ) ] ) ? $exceptions[ $d->format( 'Y-m-d' ) ] : array();
                    $cancelled = isset( $exception['action'] ) && 'cancel' === $exception['action'];
                    $changed = isset( $exception['action'] ) && 'change' === $exception['action'];
                    $effective_start = $changed && ! empty( $exception['start'] ) ? $exception['start'] : $from;
                    $effective_end = $changed && ! empty( $exception['end'] ) ? $exception['end'] : $to;
                    $effective_coach = $changed && ! empty( $exception['coach'] ) ? $exception['coach'] : get_post_meta( $post->ID, $prefix . 'coach', true );
                    $effective_location = $changed && ! empty( $exception['location'] ) ? $exception['location'] : get_post_meta( $post->ID, $prefix . 'location', true );
                    $events[] = array(
                        'id' => (int) $post->ID,
                        'cancelled' => $cancelled,
                        'date' => $d->format( 'Y-m-d' ),
                        'start' => $effective_start,
                        'end' => $effective_end,
                        'title' => get_the_title( $post ),
                        'sport' => $sport,
                        'sport_color' => $sport_color,
                        'coach' => $effective_coach,
                        'location' => $effective_location,
                        'description' => wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 45 ),
                        'url' => add_query_arg( Iskra_TM_Details::custom_page_url( $post->ID ) ? array( 'iskra_tm_training' => $post->ID, 'iskra_tm_date' => $d->format( 'Y-m-d' ) ) : array( 'iskra_tm_date' => $d->format( 'Y-m-d' ) ), Iskra_TM_Details::custom_page_url( $post->ID ) ?: get_permalink( $post ) ),
                    );
                    if ( count( $events ) >= 1000 ) { break 2; }
                }
                if ( ! $repeat ) { break; }
            }
        }
        usort( $events, function( $a, $b ) {
            return strcmp( $a['date'] . $a['start'] . $a['title'], $b['date'] . $b['start'] . $b['title'] );
        } );
        return rest_ensure_response( $events );
    }
    public static function shortcode( $atts ) {
        $atts = shortcode_atts( array( 'view' => 'month', 'wide' => 'yes' ), $atts, 'iskracore_training_calendar' );
        $view = in_array( $atts['view'], array( 'month', 'week', 'list' ), true ) ? $atts['view'] : 'month';
        $wide = in_array( strtolower( (string) $atts['wide'] ), array( 'no', 'false', '0' ), true ) ? 'no' : 'yes';
        wp_enqueue_style( 'iskra-tm-calendar', plugins_url( 'public/assets/calendar.css', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION );
        wp_enqueue_script( 'iskra-tm-calendar', plugins_url( 'public/assets/calendar.js', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION, true );
        $sport_terms = get_terms( array( 'taxonomy' => Iskra_TM_Trainings::TAX, 'hide_empty' => false ) );
        $sport_options = array();
        $sport_colors = array();
        if ( ! is_wp_error( $sport_terms ) ) { foreach ( $sport_terms as $term ) { $sport_options[] = $term->name; $sport_colors[ $term->name ] = Iskra_TM_Colors::get( $term ); } }
        wp_add_inline_script( 'iskra-tm-calendar', 'window.IskraTMCalendarConfig = ' . wp_json_encode( array(
            'endpoint' => esc_url_raw( rest_url( 'iskra-tm/v1/calendar' ) ),
            'locale' => get_locale(),
            'today' => current_datetime()->format( 'Y-m-d' ),
            'sports' => $sport_options,
            'sportColors' => $sport_colors,
            'strings' => array(
                'eyebrow' => __( 'Club training calendar', 'iskracore-training-manager' ),
                'calendarTitle' => __( 'Training & Events', 'iskracore-training-manager' ),
                'calendarSubtitle' => __( 'Training sessions, competitions and club events at a glance.', 'iskracore-training-manager' ),
                'headline' => __( 'Training & Events.', 'iskracore-training-manager' ),
                'sessionSingular' => __( 'session', 'iskracore-training-manager' ),
                'sessionPlural' => __( 'sessions', 'iskracore-training-manager' ),
                'nextSessions' => __( 'Upcoming sessions', 'iskracore-training-manager' ),
                'month' => __( 'Month', 'iskracore-training-manager' ),
                'week' => __( 'Week', 'iskracore-training-manager' ),
                'list' => __( 'List', 'iskracore-training-manager' ),
                'today' => __( 'Today', 'iskracore-training-manager' ),
                'loading' => __( 'Loading trainings…', 'iskracore-training-manager' ),
                'empty' => __( 'No trainings scheduled.', 'iskracore-training-manager' ),
                'error' => __( 'Calendar could not load. Please try again.', 'iskracore-training-manager' ),
                'coach' => __( 'Coach', 'iskracore-training-manager' ),
                'location' => __( 'Location', 'iskracore-training-manager' ),
                'details' => __( 'Training details', 'iskracore-training-manager' ),
                'close' => __( 'Close', 'iskracore-training-manager' ),
                'agenda' => __( 'Scheduled trainings', 'iskracore-training-manager' ),
                'previous' => __( 'Previous', 'iskracore-training-manager' ),
                'next' => __( 'Next', 'iskracore-training-manager' ),
                'allSports' => __( 'All sports', 'iskracore-training-manager' ),
                'sportFilter' => __( 'Filter by sport', 'iskracore-training-manager' ),
                'showCancelled' => __( 'Show cancelled trainings', 'iskracore-training-manager' ),
                'cancelled' => __( 'Cancelled', 'iskracore-training-manager' ),
            ),
        ) ) . ';', 'before' );
        $appearance = Iskra_TM_Appearance::get();
        $inline_colors = '--it-brand-accent:' . $appearance['accent'] . ';--it-backdrop:' . $appearance['background'] . ';--it-head:' . $appearance['header'] . ';';
        return '<div class="iskra-tm-calendar" data-view="' . esc_attr( $view ) . '" data-wide="' . esc_attr( $wide ) . '" style="' . esc_attr( $inline_colors ) . '"><div class="iskra-tm-loading">' . esc_html__( 'Loading trainings…', 'iskracore-training-manager' ) . '</div></div>';
    }
}
