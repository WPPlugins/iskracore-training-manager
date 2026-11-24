<?php
/**
 * Informational premium feature previews; no premium feature implementations ship here.
 * Only render within IskraCore Training Manager administration screens.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Iskra_TM_Upgrade {
    const CHECKOUT_URL = 'https://checkout.freemius.com/plugin/46262/plan/81490/';
    private static function features() {
        return array(
            'members' => array(
                'title' => __( 'Members', 'iskracore-training-manager' ),
                'subtitle' => __( 'Keep your club member records organized.', 'iskracore-training-manager' ),
                'description' => __( 'The separate PRO add-on provides member administration so organizers can keep participant records in the site\'s WordPress database.', 'iskracore-training-manager' ),
                'bullets' => array(
                    __( 'Manage club members in the WordPress dashboard', 'iskracore-training-manager' ),
                    __( 'Organize member information in one place', 'iskracore-training-manager' ),
                    __( 'Keep member records on your own WordPress installation', 'iskracore-training-manager' ),
                ),
            ),
            'registrations' => array(
                'title' => __( 'Registrations', 'iskracore-training-manager' ),
                'subtitle' => __( 'Handle training sign-ups without spreadsheets.', 'iskracore-training-manager' ),
                'description' => __( 'The optional PRO add-on adds training registration management and attendance-ready participant lists.', 'iskracore-training-manager' ),
                'bullets' => array(
                    __( 'Collect training registrations', 'iskracore-training-manager' ),
                    __( 'Manage participant lists per training session', 'iskracore-training-manager' ),
                    __( 'Set participant capacity where supported', 'iskracore-training-manager' ),
                ),
            ),
            'attendance' => array(
                'title' => __( 'Attendance', 'iskracore-training-manager' ),
                'subtitle' => __( 'Record who attended each training.', 'iskracore-training-manager' ),
                'description' => __( 'The optional PRO add-on includes tools for tracking participant attendance by session.', 'iskracore-training-manager' ),
                'bullets' => array(
                    __( 'Track attendance per training date', 'iskracore-training-manager' ),
                    __( 'Review attendance history', 'iskracore-training-manager' ),
                    __( 'Use registration data in attendance workflows', 'iskracore-training-manager' ),
                ),
            ),
            'reports' => array(
                'title' => __( 'Reports & Statistics', 'iskracore-training-manager' ),
                'subtitle' => __( 'Understand club activity with practical reports.', 'iskracore-training-manager' ),
                'description' => __( 'PRO includes dashboards, reporting and export tools for training activity and attendance.', 'iskracore-training-manager' ),
                'bullets' => array(
                    __( 'Review registrations and attendance trends', 'iskracore-training-manager' ),
                    __( 'Use a dedicated club dashboard', 'iskracore-training-manager' ),
                    __( 'Export reports as CSV', 'iskracore-training-manager' ),
                ),
            ),
            'notifications' => array(
                'title' => __( 'Email Notifications', 'iskracore-training-manager' ),
                'subtitle' => __( 'Keep participants informed.', 'iskracore-training-manager' ),
                'description' => __( 'The optional PRO add-on offers email notification workflows related to training registrations and club activity.', 'iskracore-training-manager' ),
                'bullets' => array(
                    __( 'Send training-related email notifications', 'iskracore-training-manager' ),
                    __( 'Manage notifications from WordPress', 'iskracore-training-manager' ),
                    __( 'Keep training data hosted on your site', 'iskracore-training-manager' ),
                ),
            ),
        );
    }

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
    }

    private static function pro_active() {
        // Avoid creating duplicate menus if the installed PRO implementation is active.
        return class_exists( 'Iskra_TM_Pro_License', false ) &&
            is_callable( array( 'Iskra_TM_Pro_License', 'active' ) ) &&
            Iskra_TM_Pro_License::active();
    }

    public static function menu() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        if ( self::pro_active() ) { return; }
        add_submenu_page(
            'iskra-training-manager',
            __( 'Explore PRO', 'iskracore-training-manager' ),
            __( 'Explore PRO', 'iskracore-training-manager' ),
            'manage_options', 'iskra-tm-explore-pro', array( __CLASS__, 'overview' )
        );
        foreach ( self::features() as $key => $feature ) {
            // Demo pages intentionally have a different slug from actual PRO module pages.
            add_submenu_page(
                'iskra-training-manager',
                $feature['title'] . ' - PRO',
                $feature['title'] . ' 🔒 PRO',
                'manage_options', 'iskra-tm-preview-' . $key,
                array( __CLASS__, 'preview' )
            );
        }
    }

    public static function assets( $hook ) {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        if ( 'iskra-tm-explore-pro' !== $page && 0 !== strpos( $page, 'iskra-tm-preview-' ) ) { return; }
        wp_enqueue_style( 'iskra-tm-upgrade', plugins_url( 'admin/assets/upgrade.css', ISKRA_TM_FILE ), array(), ISKRA_TM_VERSION );
    }

    private static function link( $key ) {
        return admin_url( 'admin.php?page=iskra-tm-preview-' . $key );
    }

    private static function header( $title, $subtitle ) {
        echo '<div class="wrap iskra-tm-pro-preview"><div class="iskra-tm-pro-header">';
        echo '<span class="iskra-tm-eyebrow">ISKRACORE TRAINING MANAGER <span class="iskra-tm-pill">PRO</span></span>';
        echo '<h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $subtitle ) . '</p>';
        echo '</div>';
    }

    private static function screenshot( $key, $title, $compact = false ) {
        $allowed = array( 'dashboard', 'members', 'registrations', 'attendance', 'reports', 'notifications' );
        if ( ! in_array( $key, $allowed, true ) ) { return; }
        $url = plugins_url( 'admin/assets/pro-preview/' . $key . '.jpg', ISKRA_TM_FILE );
        echo '<a class="iskra-tm-screenshot' . ( $compact ? ' iskra-tm-screenshot--single' : '' ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( sprintf( __( 'View %s PRO screenshot full size', 'iskracore-training-manager' ), $title ) ) . '">';
        echo '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( sprintf( __( '%s in Training Manager PRO', 'iskracore-training-manager' ), $title ) ) . '" loading="lazy">';
        echo '<span>' . esc_html( $title ) . '<span aria-hidden="true"> ↗</span></span></a>';
    }

    private static function screenshots() {
        $gallery = array(
            'dashboard' => __( 'PRO Dashboard', 'iskracore-training-manager' ),
            'members' => __( 'Members', 'iskracore-training-manager' ),
            'registrations' => __( 'Registrations', 'iskracore-training-manager' ),
            'attendance' => __( 'Attendance', 'iskracore-training-manager' ),
            'reports' => __( 'Reports', 'iskracore-training-manager' ),
            'notifications' => __( 'Email Notifications', 'iskracore-training-manager' ),
        );
        echo '<section class="iskra-tm-gallery" aria-labelledby="iskra-tm-gallery-title"><div class="iskra-tm-gallery-heading"><div><span class="iskra-tm-label">REAL PLUGIN SCREENSHOTS</span><h2 id="iskra-tm-gallery-title">See Training Manager PRO in action</h2><p>Actual screenshots from the separate PRO add-on, shown with example club data.</p></div></div><div class="iskra-tm-gallery-grid">';
        foreach ( $gallery as $key => $title ) { self::screenshot( $key, $title ); }
        echo '</div></section>';
    }

    private static function footer() {
        echo '<div class="iskra-tm-pro-footer">';
        echo '<strong>' . esc_html__( 'Want to unlock the full club management toolkit?', 'iskracore-training-manager' ) . '</strong>';
        echo '<p>' . esc_html__( 'PRO is a separately installed premium add-on. Your free training calendar remains fully functional.', 'iskracore-training-manager' ) . '</p>';
        echo '<div class="iskra-tm-upgrade-actions">';
        echo '<a class="button button-primary iskra-tm-buy-button" href="' . esc_url( self::CHECKOUT_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Buy PRO – $39/year', 'iskracore-training-manager' ) . ' ↗</a>';
        echo '<a class="button iskra-tm-explore-button" href="' . esc_url( 'https://iskracore.com/iskracore-training-manager/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Explore product details', 'iskracore-training-manager' ) . ' ↗</a>';
        echo '</div>';
        echo '</div></div>';
    }

    public static function overview() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'iskracore-training-manager' ) ); }
        self::header( __( 'Upgrade your training management', 'iskracore-training-manager' ), __( 'Explore optional features for club administration, available in the separate PRO add-on.', 'iskracore-training-manager' ) );
        echo '<div class="iskra-tm-pro-grid">';
        foreach ( self::features() as $key => $feature ) {
            echo '<a class="iskra-tm-pro-feature" href="' . esc_url( self::link( $key ) ) . '">';
            echo '<span class="iskra-tm-label">🔒 PRO FEATURE</span><h2>' . esc_html( $feature['title'] ) . '</h2><p>' . esc_html( $feature['subtitle'] ) . '</p>';
            echo '<span class="iskra-tm-more">' . esc_html__( 'See what is included', 'iskracore-training-manager' ) . ' →</span></a>';
        }
        echo '</div>';
        self::screenshots();
        self::footer();
    }

    public static function preview() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'iskracore-training-manager' ) ); }
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        $key = str_replace( 'iskra-tm-preview-', '', $page );
        $features = self::features();
        if ( ! isset( $features[ $key ] ) ) { wp_die( esc_html__( 'Feature preview not found.', 'iskracore-training-manager' ) ); }
        $feature = $features[ $key ];
        self::header( $feature['title'], $feature['subtitle'] );
        echo '<div class="iskra-tm-pro-body"><div class="iskra-tm-notice">🔒 <strong>' . esc_html__( 'Available with Training Manager PRO', 'iskracore-training-manager' ) . '</strong><p>' . esc_html__( 'This is an informational preview. The functionality is not included in the Free plugin.', 'iskracore-training-manager' ) . '</p></div>';
        echo '<h2>' . esc_html__( 'What you get', 'iskracore-training-manager' ) . '</h2>';
        echo '<p>' . esc_html( $feature['description'] ) . '</p><ul class="iskra-tm-checks">';
        foreach ( $feature['bullets'] as $bullet ) { echo '<li>✓ ' . esc_html( $bullet ) . '</li>'; }
        echo '</ul>';
        self::screenshot( $key, $feature['title'], true );
        echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=iskra-tm-explore-pro' ) ) . '">← ' . esc_html__( 'All PRO features', 'iskracore-training-manager' ) . '</a></p></div>';
        self::footer();
    }
}
