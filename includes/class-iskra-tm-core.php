<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Iskra_TM_Core {
    public static function activate() {
        Iskra_TM_Trainings::register();
        if ( ! get_terms( array( 'taxonomy' => Iskra_TM_Trainings::TAX, 'hide_empty' => false, 'number' => 1, 'fields' => 'ids' ) ) ) {
            foreach ( array( 'Running', 'Cycling', 'Swimming', 'Strength', 'Triathlon', 'Other' ) as $sport ) {
                if ( ! term_exists( $sport, Iskra_TM_Trainings::TAX ) ) { wp_insert_term( $sport, Iskra_TM_Trainings::TAX ); }
            }
        }
        flush_rewrite_rules();
        update_option( 'iskra_tm_version', ISKRA_TM_VERSION, false );
    }
    public static function maybe_seed_sports() {
        if ( get_option( 'iskra_tm_sports_initialized' ) ) { return; }
        if ( ! taxonomy_exists( Iskra_TM_Trainings::TAX ) ) { return; }
        $existing = get_terms( array( 'taxonomy' => Iskra_TM_Trainings::TAX, 'hide_empty' => false, 'number' => 1, 'fields' => 'ids' ) );
        if ( ! is_wp_error( $existing ) && ! $existing ) {
            foreach ( array( 'Running', 'Cycling', 'Swimming', 'Strength', 'Triathlon', 'Other' ) as $sport ) {
                if ( ! term_exists( $sport, Iskra_TM_Trainings::TAX ) ) { wp_insert_term( $sport, Iskra_TM_Trainings::TAX ); }
            }
        }
        update_option( 'iskra_tm_sports_initialized', 1, false );
    }
    public static function deactivate() {
        flush_rewrite_rules(); // Never erase content or settings when deactivating.
    }
    public static function init() {
        Iskra_TM_I18n::init();
        Iskra_TM_Trainings::init();
        Iskra_TM_Colors::init();
        Iskra_TM_Appearance::init();
        // WP replaces plugin files without necessarily running activation hooks.
        add_action( 'init', array( __CLASS__, 'maybe_seed_sports' ), 20 );
        Iskra_TM_Calendar::init();
        Iskra_TM_Details::init();
        if ( is_admin() ) {
            require_once ISKRA_TM_PATH . 'admin/class-iskra-tm-admin.php';
            Iskra_TM_Admin::init();
            Iskra_TM_Upgrade::init();
        }
        do_action( 'iskra_tm_loaded', ISKRA_TM_VERSION );
    }
}
