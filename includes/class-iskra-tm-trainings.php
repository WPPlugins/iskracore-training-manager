<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Free training records. No registration, attendance or member records are stored here. */
final class Iskra_TM_Trainings {
    const TYPE = 'iskra_tm_training';
    const TAX = 'iskra_tm_sport';
    const META = '_iskra_tm_';

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register' ) );
        // Use the standard WordPress post form for reliable meta-box submissions.
        add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'editor_mode' ), 10, 2 );
        add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
        add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ), 10, 2 );
        add_filter( 'wp_insert_post_data', array( __CLASS__, 'validate_before_publish' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
        add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
        add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
        add_filter( 'manage_edit-' . self::TYPE . '_sortable_columns', array( __CLASS__, 'sortable' ) );
        add_action( 'pre_get_posts', array( __CLASS__, 'sort_posts' ) );
    }
    public static function editor_mode( $use_block_editor, $post_type ) {
        return self::TYPE === $post_type ? false : $use_block_editor;
    }
    public static function register() {
        register_post_type( self::TYPE, array(
            'labels' => array(
                'name' => __( 'Trainings', 'iskracore-training-manager' ),
                'singular_name' => __( 'Training', 'iskracore-training-manager' ),
                'add_new_item' => __( 'Add New Training', 'iskracore-training-manager' ),
                'edit_item' => __( 'Edit Training', 'iskracore-training-manager' ),
                'all_items' => __( 'All Trainings', 'iskracore-training-manager' ),
                'menu_name' => __( 'Trainings', 'iskracore-training-manager' ),
            ),
            'public' => true,
            'publicly_queryable' => true,
            'exclude_from_search' => false,
            'show_in_rest' => true,
            'show_in_menu' => 'iskra-training-manager',
            'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
            'has_archive' => false,
            'rewrite' => array( 'slug' => 'training' ),
            'capability_type' => 'post',
            'map_meta_cap' => true,
        ) );
        $admin_locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
        $german_sports = 0 === strpos( $admin_locale, 'de' );
        register_taxonomy( self::TAX, self::TYPE, array(
            'labels' => array(
                'name' => $german_sports ? 'Sportarten' : __( 'Sports', 'iskracore-training-manager' ),
                'singular_name' => $german_sports ? 'Sportart' : __( 'Sport', 'iskracore-training-manager' ),
                'menu_name' => $german_sports ? 'Sportarten' : __( 'Sports', 'iskracore-training-manager' ),
                'all_items' => $german_sports ? 'Alle Sportarten' : 'All sports',
                'edit_item' => $german_sports ? 'Sportart bearbeiten' : 'Edit sport',
                'view_item' => $german_sports ? 'Sportart ansehen' : 'View sport',
                'update_item' => $german_sports ? 'Sportart aktualisieren' : 'Update sport',
                'add_new_item' => $german_sports ? 'Neue Sportart hinzufügen' : 'Add new sport',
                'new_item_name' => $german_sports ? 'Name der neuen Sportart' : 'New sport name',
                'search_items' => $german_sports ? 'Sportarten suchen' : 'Search sports',
                'popular_items' => $german_sports ? 'Beliebte Sportarten' : 'Popular sports',
                'not_found' => $german_sports ? 'Keine Sportarten gefunden' : 'No sports found',
            ),
            'public' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
            'rewrite' => array( 'slug' => 'training-sport' ),
        ) );
    }
    public static function meta_boxes() {
        remove_meta_box( 'iskra_tm_sportdiv', self::TYPE, 'side' );
        add_meta_box( 'iskra_tm_details', __( 'Training Details', 'iskracore-training-manager' ), array( __CLASS__, 'details_box' ), self::TYPE, 'normal', 'high' );
        add_meta_box( 'iskra_tm_exceptions_box', __( 'Individual dates – cancel or change', 'iskracore-training-manager' ), array( __CLASS__, 'exceptions_box' ), self::TYPE, 'normal', 'default' );
    }
    private static function value( $id, $key, $default = '' ) {
        $value = get_post_meta( $id, self::META . $key, true );
        return '' === $value ? $default : $value;
    }
    public static function details_box( $post ) {
        wp_nonce_field( 'iskra_tm_save_training', 'iskra_tm_nonce' );
        $fields = array(
            'date' => array( __( 'Training date', 'iskracore-training-manager' ), 'date' ),
            'start' => array( __( 'Start time', 'iskracore-training-manager' ), 'time' ),
            'end' => array( __( 'End time', 'iskracore-training-manager' ), 'time' ),
            'coach' => array( __( 'Coach name', 'iskracore-training-manager' ), 'text' ),
            'location' => array( __( 'Location', 'iskracore-training-manager' ), 'text' ),
        );
        echo '<div class="iskra-tm-fields" style="max-width:920px;display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:0 22px">';
        foreach ( $fields as $key => $data ) {
            $id = 'iskra_tm_' . $key;
            printf( '<p><label for="%1$s"><strong>%2$s</strong></label><br><input id="%1$s" name="%1$s" type="%3$s" value="%4$s" %5$s style="width:100%%;max-width:440px"></p>',
                esc_attr( $id ), esc_html( $data[0] ), esc_attr( $data[1] ), esc_attr( self::value( $post->ID, $key ) ), in_array( $key, array( 'date', 'start', 'end' ), true ) ? 'required' : '' );
        }
        $repeat = self::value( $post->ID, 'repeat', 'none' );
        $existing_sport = wp_get_post_terms( $post->ID, self::TAX, array( 'fields' => 'ids' ) );
        $chosen_sport = ( ! is_wp_error( $existing_sport ) && $existing_sport ) ? (int) $existing_sport[0] : 0;
        $sports = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false ) );
        echo '<p><label for="iskra_tm_sport"><strong>' . esc_html__( 'Sport', 'iskracore-training-manager' ) . '</strong></label><br><select id="iskra_tm_sport" name="iskra_tm_sport" style="width:100%;max-width:440px">';
        printf( '<option value="0">%s</option>', esc_html__( 'Select a sport', 'iskracore-training-manager' ) );
        if ( ! is_wp_error( $sports ) ) {
            foreach ( $sports as $sport ) {
                printf( '<option value="%d" %s>%s</option>', (int) $sport->term_id, selected( $chosen_sport, (int) $sport->term_id, false ), esc_html( $sport->name ) );
            }
        }
        echo '</select><br><small>' . esc_html__( 'Manage sports under Training Manager → Sports.', 'iskracore-training-manager' ) . '</small></p>';
        echo '<p><label for="iskra_tm_repeat"><strong>'  . esc_html__( 'Repeat', 'iskracore-training-manager' ) . '</strong></label><br>';
        echo '<select id="iskra_tm_repeat" name="iskra_tm_repeat">';
        foreach ( array( 'none' => __( 'Does not repeat', 'iskracore-training-manager' ), 'weekly' => __( 'Every week (same weekday)', 'iskracore-training-manager' ) ) as $key => $label ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $repeat, $key, false ), esc_html( $label ) );
        }
        echo '</select></p>';
        printf( '<p><label for="iskra_tm_until"><strong>%s</strong></label><br><input id="iskra_tm_until" type="date" name="iskra_tm_until" value="%s"></p>', esc_html__( 'Repeat until (required for weekly)', 'iskracore-training-manager' ), esc_attr( self::value( $post->ID, 'until' ) ) );
        echo '<p class="description" style="grid-column:1/-1">' . esc_html__( 'Weekly repeat is stored as a series rule, not as duplicate posts. Each occurrence is displayed automatically in the public calendar. Time uses this site’s WordPress timezone.', 'iskracore-training-manager' ) . '</p>';
        echo '</div>';
        // Presentation fields are optional; existing training dates and club data remain unchanged.
        $display = self::value( $post->ID, 'detail_layout', 'editorial' );
        $map_url = self::value( $post->ID, 'map_url' );
        $custom_url = self::value( $post->ID, 'custom_details_url' );
        echo '<div style="margin-top:22px;border-top:1px solid #dcdcde;padding-top:10px;max-width:920px">';
        echo '<h3>' . esc_html__( 'Training page design', 'iskracore-training-manager' ) . '</h3>';
        echo '<p><label for="iskra_tm_detail_layout"><strong>' . esc_html__( 'Display style', 'iskracore-training-manager' ) . '</strong></label><br>';
        echo '<select name="iskra_tm_detail_layout" id="iskra_tm_detail_layout">';
        foreach ( array( 'editorial' => __( 'Editorial — photo header and information sidebar', 'iskracore-training-manager' ), 'simple' => __( 'Simple — bright header and clean details', 'iskracore-training-manager' ) ) as $value => $label ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $display, $value, false ), esc_html( $label ) );
        }
        echo '</select></p>';
        printf( '<p><label for="iskra_tm_map_url"><strong>%s</strong></label><br><input type="url" name="iskra_tm_map_url" id="iskra_tm_map_url" value="%s" placeholder="https://maps.google.com/..." style="width:100%%;max-width:620px"></p>', esc_html__( 'Map link (optional)', 'iskracore-training-manager' ), esc_attr( $map_url ) );
        printf( '<p><label for="iskra_tm_custom_details_url"><strong>%s</strong></label><br><input type="url" name="iskra_tm_custom_details_url" id="iskra_tm_custom_details_url" value="%s" placeholder="%s" style="width:100%%;max-width:620px"></p>', esc_html__( 'Custom details page on this site (optional)', 'iskracore-training-manager' ), esc_attr( $custom_url ), esc_attr( home_url( '/my-training-page/' ) ) );
        echo '<p class="description">' . esc_html__( 'Leave the custom page URL empty for the automatic training page. Or create any WordPress Page with your own blocks and insert [iskra_tm_training_facts] where the selected session data should appear. The calendar will open your page and pass the training ID and date.', 'iskracore-training-manager' ) . '</p>';
        echo '<p class="description">' . esc_html__( 'For the automatic page, add photos, links, schedules and files in the training description editor. Set a featured image and optional excerpt for the editorial header.', 'iskracore-training-manager' ) . '</p>';
        $hero_id = absint( self::value( $post->ID, 'hero_image_id', 0 ) );
        $image = $hero_id ? wp_get_attachment_image_url( $hero_id, 'medium' ) : '';
        echo '<div class="iskra-tm-hero-picker" style="margin:20px 0">';
        echo '<label><strong>' . esc_html__( 'Header photo (optional)', 'iskracore-training-manager' ) . '</strong></label><br>';
        printf( '<input type="hidden" name="iskra_tm_hero_image_id" id="iskra_tm_hero_image_id" value="%d">', $hero_id );
        printf( '<img id="iskra_tm_hero_preview" src="%s" alt="" style="%smax-width:230px;max-height:120px;object-fit:cover;display:block;margin:10px 0">', esc_url( $image ), $image ? '' : 'display:none;' );
        echo '<button type="button" class="button" id="iskra_tm_choose_hero">' . esc_html__( 'Choose photo', 'iskracore-training-manager' ) . '</button> ';
        echo '<button type="button" class="button" id="iskra_tm_remove_hero">' . esc_html__( 'Remove photo', 'iskracore-training-manager' ) . '</button>';
        echo '</div></div>';
    }
    public static function admin_assets( $hook ) {
        $screen = get_current_screen();
        if ( ! $screen || self::TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
        wp_enqueue_script( 'iskra-tm-admin-series', plugins_url( 'admin/assets/series.js', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION, true );
        wp_enqueue_style( 'iskra-tm-admin-series', plugins_url( 'admin/assets/series.css', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION );
        wp_enqueue_media();
        wp_enqueue_script( 'iskra-tm-detail-media', plugins_url( 'admin/assets/detail-media.js', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION, true );
        wp_localize_script( 'iskra-tm-admin-series', 'iskraTmSeriesLabels', array(
            'reset' => __( 'Reset changes', 'iskracore-training-manager' ),
            'restore' => __( 'Restore training', 'iskracore-training-manager' ),
            'changed' => __( 'Only this date will use the changed details.', 'iskracore-training-manager' ),
            'cancelled' => __( 'This date will be shown as Cancelled in the public calendar.', 'iskracore-training-manager' ),
        ) );
    }
    public static function exceptions_box( $post ) {
        $items = get_post_meta( $post->ID, self::META . 'exceptions', true );
        if ( ! is_array( $items ) ) { $items = array(); }
        echo '<p>' . esc_html__( 'For weekly trainings: cancel one occurrence or adjust its time, coach and location. Other dates are unchanged. Dates must belong to this training series.', 'iskracore-training-manager' ) . '</p>';
        echo '<div id="iskra-tm-exceptions">';
        foreach ( $items as $date => $item ) { self::exception_row( $date, $item ); }
        echo '</div><button type="button" class="button" id="iskra-tm-add-exception">' . esc_html__( '+ Add date exception', 'iskracore-training-manager' ) . '</button>';
        echo '<template id="iskra-tm-exception-template">'; self::exception_row( '', array() ); echo '</template>';
        echo '<p class="description">' . esc_html__( 'Leave override fields blank to keep the regular value. For a cancelled date, Restore training returns it to the normal schedule. For a changed date, Reset changes restores the original details. Always click Update or Publish to save.', 'iskracore-training-manager' ) . '</p>';
    }
    private static function exception_row( $date, $item ) {
        $item = is_array( $item ) ? $item : array();
        echo '<div class="iskra-tm-ex-row">';
        printf( '<label>%s<input type="date" name="iskra_tm_exception_date[]" value="%s" aria-label="%3$s"></label>', esc_html__( 'Date', 'iskracore-training-manager' ), esc_attr( $date ), esc_attr__( 'Exception date', 'iskracore-training-manager' ) );
        echo '<label>' . esc_html__( 'What should happen?', 'iskracore-training-manager' ) . '<select name="iskra_tm_exception_action[]">';
        foreach ( array( 'cancel' => __( 'Cancel training', 'iskracore-training-manager' ), 'change' => __( 'Change details', 'iskracore-training-manager' ) ) as $key => $name ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( isset( $item['action'] ) ? $item['action'] : 'cancel', $key, false ), esc_html( $name ) );
        }
        echo '</select></label>';
        foreach ( array( 'start' => array( __( 'Start', 'iskracore-training-manager' ), 'time' ), 'end' => array( __( 'End', 'iskracore-training-manager' ), 'time' ), 'coach' => array( __( 'Coach', 'iskracore-training-manager' ), 'text' ), 'location' => array( __( 'Location', 'iskracore-training-manager' ), 'text' ) ) as $key => $field ) {
            printf( '<label class="iskra-tm-override">%s<input type="%s" name="iskra_tm_exception_%s[]" value="%s"></label>', esc_html( $field[0] ), esc_attr( $field[1] ), esc_attr( $key ), esc_attr( isset( $item[$key] ) ? $item[$key] : '' ) );
        }
        echo '<button class="button iskra-tm-ex-remove" type="button">' . esc_html__( 'Restore training', 'iskracore-training-manager' ) . '</button><span class="iskra-tm-ex-feedback" aria-live="polite"></span></div>';
    }
    private static function save_exceptions( $id, $date, $start, $end, $repeat, $until, $raw_dates, $exception_columns ) {
        if ( 'weekly' !== $repeat ) { delete_post_meta( $id, self::META . 'exceptions' ); return ''; }
        if ( count( $raw_dates ) > 200 ) { return __( 'Too many exceptions (maximum 200).', 'iskracore-training-manager' ); }
        $out = array();
        foreach ( $raw_dates as $i => $raw_date ) {
            $one_date = is_scalar( $raw_date ) ? sanitize_text_field( $raw_date ) : '';
            if ( ! $one_date ) { continue; }
            if ( ! self::valid_date( $one_date ) || 'weekly' !== $repeat || $one_date < $date || $one_date > $until || (int) ( new DateTimeImmutable( $date, wp_timezone() ) )->diff( new DateTimeImmutable( $one_date, wp_timezone() ) )->format( '%a' ) % 7 !== 0 ) {
                return __( 'Exception date must be a Monday/weekday in the selected weekly series and between its start and end.', 'iskracore-training-manager' );
            }
            if ( isset( $out[$one_date] ) ) { return __( 'Duplicate exception dates are not allowed.', 'iskracore-training-manager' ); }
            $item = array();
            foreach ( array( 'action', 'start', 'end', 'coach', 'location' ) as $key ) {
                $column = isset( $exception_columns[$key] ) ? $exception_columns[$key] : array();
                $item[$key] = isset( $column[$i] ) && is_scalar( $column[$i] ) ? sanitize_text_field( $column[$i] ) : '';
            }
            if ( ! in_array( $item['action'], array( 'cancel', 'change' ), true ) ) { return __( 'Unknown exception action.', 'iskracore-training-manager' ); }
            if ( 'cancel' === $item['action'] ) { $out[$one_date] = array( 'action' => 'cancel' ); continue; }
            foreach ( array( 'start', 'end' ) as $key ) { if ( $item[$key] !== '' && ! self::valid_time( $item[$key] ) ) { return __( 'Invalid exception time.', 'iskracore-training-manager' ); } }
            if ( ( $item['start'] ?: $start ) >= ( $item['end'] ?: $end ) ) { return __( 'Exception end time must be later than start time.', 'iskracore-training-manager' ); }
            $out[$one_date] = $item;
        }
        ksort( $out );
        update_post_meta( $id, self::META . 'exceptions', $out );
        return '';
    }
    private static function valid_date( $date ) {
        if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) { return false; }
        $dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
        return $dt && $dt->format( 'Y-m-d' ) === $date;
    }
    private static function valid_time( $time ) {
        return is_string( $time ) && (bool) preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time );
    }
    /** Guard the classic editor: do not create a published training with invalid scheduling data. */
    public static function validate_before_publish( $data, $postarr ) {
        if ( ! isset( $data['post_type'] ) || self::TYPE !== $data['post_type'] ||
             ! isset( $data['post_status'] ) || 'publish' !== $data['post_status'] ||
             ! isset( $_POST['iskra_tm_nonce'] ) || ! is_string( $_POST['iskra_tm_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iskra_tm_nonce'] ) ), 'iskra_tm_save_training' ) ) {
            return $data;
        }
        $date = isset( $_POST['iskra_tm_date'] ) && is_scalar( $_POST['iskra_tm_date'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_date'] ) ) : '';
        $start = isset( $_POST['iskra_tm_start'] ) && is_scalar( $_POST['iskra_tm_start'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_start'] ) ) : '';
        $end = isset( $_POST['iskra_tm_end'] ) && is_scalar( $_POST['iskra_tm_end'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_end'] ) ) : '';
        $repeat = isset( $_POST['iskra_tm_repeat'] ) && is_scalar( $_POST['iskra_tm_repeat'] ) ? sanitize_key( wp_unslash( $_POST['iskra_tm_repeat'] ) ) : 'none';
        $until = isset( $_POST['iskra_tm_until'] ) && is_scalar( $_POST['iskra_tm_until'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_until'] ) ) : '';
        $invalid = ! self::valid_date( $date ) || ! self::valid_time( $start ) || ! self::valid_time( $end ) ||
            $start >= $end || ! in_array( $repeat, array( 'none', 'weekly' ), true ) ||
            ( 'weekly' === $repeat && ( ! self::valid_date( $until ) || $until < $date ) );
        if ( $invalid ) {
            // Keep an existing published post's prior valid metadata; new submissions remain drafts.
            $previous_id = isset( $postarr['ID'] ) ? absint( $postarr['ID'] ) : 0;
            $previous = $previous_id ? get_post( $previous_id ) : false;
            if ( $previous && 'publish' === $previous->post_status ) {
                // Reject edits to public content when the accompanying schedule is invalid.
                // The meta save handler below also rejects invalid schedule values.
                $data['post_title']   = $previous->post_title;
                $data['post_content'] = $previous->post_content;
                $data['post_excerpt'] = $previous->post_excerpt;
            } else {
                $data['post_status'] = 'draft';
            }
        }
        return $data;
    }

    public static function save( $id, $post ) {
        if ( ! isset( $_POST['iskra_tm_nonce'] ) || ! is_string( $_POST['iskra_tm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['iskra_tm_nonce'] ) ), 'iskra_tm_save_training' ) ) { return; }
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) { return; }
        if ( $post->post_type !== self::TYPE ) { return; }
        $date = isset( $_POST['iskra_tm_date'] ) && is_string( $_POST['iskra_tm_date'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_date'] ) ) : '';
        $start = isset( $_POST['iskra_tm_start'] ) && is_string( $_POST['iskra_tm_start'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_start'] ) ) : '';
        $end = isset( $_POST['iskra_tm_end'] ) && is_string( $_POST['iskra_tm_end'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_end'] ) ) : '';
        $repeat = isset( $_POST['iskra_tm_repeat'] ) && is_string( $_POST['iskra_tm_repeat'] ) ? sanitize_key( wp_unslash( $_POST['iskra_tm_repeat'] ) ) : 'none';
        $until = isset( $_POST['iskra_tm_until'] ) && is_string( $_POST['iskra_tm_until'] ) ? sanitize_text_field( wp_unslash( $_POST['iskra_tm_until'] ) ) : '';
        if ( ! self::valid_date( $date ) || ! self::valid_time( $start ) || ! self::valid_time( $end ) || $start >= $end || ! in_array( $repeat, array( 'none', 'weekly' ), true ) || ( 'weekly' === $repeat && ( ! self::valid_date( $until ) || $until < $date ) ) ) {
            set_transient( 'iskra_tm_error_' . get_current_user_id(), __( 'Training details were NOT saved. Please enter a valid date, start/end times (end later than start), and a repeat-until date when weekly repeat is selected. New trainings will remain drafts until corrected; existing published schedules are not overwritten.', 'iskracore-training-manager' ), 120 );
            return;
        }
        // The editor nonce and edit_post capability have already been verified above.
        // Normalize all exception arrays before passing them to the storage helper.
        $raw_dates = array();
        if ( isset( $_POST['iskra_tm_exception_date'] ) && is_array( $_POST['iskra_tm_exception_date'] ) ) {
            $submitted_dates = map_deep( wp_unslash( $_POST['iskra_tm_exception_date'] ), 'sanitize_text_field' );
            $raw_dates = array_filter( $submitted_dates, 'is_scalar' );
        }
        $exception_columns = array();
        foreach ( array( 'action', 'start', 'end', 'coach', 'location' ) as $field ) {
            $posted_key = 'iskra_tm_exception_' . $field;
            $exception_columns[$field] = array();
            if ( isset( $_POST[$posted_key] ) && is_array( $_POST[$posted_key] ) ) {
                foreach ( map_deep( wp_unslash( $_POST[$posted_key] ), 'sanitize_text_field' ) as $index => $value ) {
                    if ( is_scalar( $value ) ) {
                        $exception_columns[$field][$index] = sanitize_text_field( $value );
                    }
                }
            }
        }
        $exception_error = self::save_exceptions( $id, $date, $start, $end, $repeat, $until, $raw_dates, $exception_columns );
        if ( $exception_error ) { set_transient( 'iskra_tm_error_' . get_current_user_id(), $exception_error . ' ' . __( 'Training details were not changed.', 'iskracore-training-manager' ), 120 ); return; }
        if ( isset( $_POST['iskra_tm_sport'] ) && is_scalar( $_POST['iskra_tm_sport'] ) ) {
            $sport_id = absint( wp_unslash( $_POST['iskra_tm_sport'] ) );
            if ( 0 === $sport_id || term_exists( $sport_id, self::TAX ) ) {
                wp_set_object_terms( $id, $sport_id ? array( $sport_id ) : array(), self::TAX, false );
            }
        }
        update_post_meta( $id, self::META . 'date', $date );
        update_post_meta( $id, self::META . 'start', $start );
        update_post_meta( $id, self::META . 'end', $end );
        update_post_meta( $id, self::META . 'repeat', $repeat );
        if ( 'weekly' === $repeat ) { update_post_meta( $id, self::META . 'until', $until ); }
        else { delete_post_meta( $id, self::META . 'until' ); }
        foreach ( array( 'coach', 'location' ) as $key ) {
            $val = isset( $_POST[ 'iskra_tm_' . $key ] ) && is_string( $_POST[ 'iskra_tm_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'iskra_tm_' . $key ] ) ) : '';
            update_post_meta( $id, self::META . $key, $val );
        }
        $layout = isset( $_POST['iskra_tm_detail_layout'] ) && is_string( $_POST['iskra_tm_detail_layout'] ) ? sanitize_key( wp_unslash( $_POST['iskra_tm_detail_layout'] ) ) : 'editorial';
        update_post_meta( $id, self::META . 'detail_layout', in_array( $layout, array( 'editorial', 'simple' ), true ) ? $layout : 'editorial' );
        $map = isset( $_POST['iskra_tm_map_url'] ) && is_string( $_POST['iskra_tm_map_url'] ) ? esc_url_raw( wp_unslash( $_POST['iskra_tm_map_url'] ), array( 'https', 'http' ) ) : '';
        update_post_meta( $id, self::META . 'map_url', $map );
        $custom = isset( $_POST['iskra_tm_custom_details_url'] ) && is_string( $_POST['iskra_tm_custom_details_url'] ) ? esc_url_raw( wp_unslash( $_POST['iskra_tm_custom_details_url'] ), array( 'https', 'http' ) ) : '';
        $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        if ( $custom && $host !== strtolower( (string) wp_parse_url( $custom, PHP_URL_HOST ) ) ) {
            $custom = ''; // Do not turn the calendar into an arbitrary off-site redirect.
        }
        update_post_meta( $id, self::META . 'custom_details_url', $custom );
        $photo_id = isset( $_POST['iskra_tm_hero_image_id'] ) && is_scalar( $_POST['iskra_tm_hero_image_id'] ) ? absint( wp_unslash( $_POST['iskra_tm_hero_image_id'] ) ) : 0;
        update_post_meta( $id, self::META . 'hero_image_id', $photo_id && wp_attachment_is_image( $photo_id ) ? $photo_id : 0 );
    }
    public static function columns( $cols ) {
        $cols['iskra_tm_when'] = __( 'Schedule', 'iskracore-training-manager' );
        $cols['iskra_tm_coach'] = __( 'Coach', 'iskracore-training-manager' );
        $cols['iskra_tm_location'] = __( 'Location', 'iskracore-training-manager' );
        return $cols;
    }
    public static function column_value( $column, $id ) {
        if ( 'iskra_tm_when' === $column ) {
            $date = self::value( $id, 'date' );
            $when = trim( $date . ' ' . self::value( $id, 'start' ) . '–' . self::value( $id, 'end' ) );
            echo esc_html( $when );
            if ( 'weekly' === self::value( $id, 'repeat' ) ) { echo '<br><small>' . esc_html( 'Weekly until ' . self::value( $id, 'until' ) ) . '</small>'; }
        }
        if ( 'iskra_tm_coach' === $column ) { echo esc_html( self::value( $id, 'coach' ) ); }
        if ( 'iskra_tm_location' === $column ) { echo esc_html( self::value( $id, 'location' ) ); }
    }
    public static function sortable( $cols ) { $cols['iskra_tm_when'] = 'iskra_tm_when'; return $cols; }
    public static function sort_posts( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() || self::TYPE !== $query->get( 'post_type' ) ) { return; }
        if ( 'iskra_tm_when' === $query->get( 'orderby' ) ) {
            $query->set( 'meta_key', self::META . 'date' );
            $query->set( 'orderby', 'meta_value' );
        }
    }
    public static function notification() {
        $key = 'iskra_tm_error_' . get_current_user_id();
        $msg = get_transient( $key );
        if ( $msg ) { delete_transient( $key ); echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg ) . '</p></div>'; }
    }
}
