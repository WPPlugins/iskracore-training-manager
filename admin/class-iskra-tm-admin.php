<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Iskra_TM_Admin {
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 15 );
        add_action( 'admin_notices', array( 'Iskra_TM_Trainings', 'notification' ) );
    }
    public static function register_menu() {
        add_menu_page( __( 'Training Manager', 'iskracore-training-manager' ), __( 'Training Manager', 'iskracore-training-manager' ), 'edit_posts', 'iskra-training-manager', array( __CLASS__, 'render' ), 'dashicons-calendar-alt', 27 );
    }
    public static function render() {
        if ( ! current_user_can( 'edit_posts' ) ) { wp_die( esc_html__( 'Permission denied.', 'iskracore-training-manager' ) ); }
        $counts = wp_count_posts( Iskra_TM_Trainings::TYPE );
        $published = isset( $counts->publish ) ? (int) $counts->publish : 0;
        ?>
        <div class="wrap" style="max-width:1000px">
          <h1><?php esc_html_e( 'IskraCore Training Manager', 'iskracore-training-manager' ); ?></h1>
          <p><?php esc_html_e( 'Publish and manage your training schedule directly in WordPress.', 'iskracore-training-manager' ); ?></p>
          <div class="notice notice-info inline"><p><?php esc_html_e( 'Add your calendar shortcode to a page to display public training schedules.', 'iskracore-training-manager' ); ?></p></div>
          <div style="display:flex;gap:18px;flex-wrap:wrap;margin:20px 0">
            <div style="background:white;border:1px solid #dcdcde;border-radius:8px;padding:18px;min-width:175px"><strong style="font-size:26px"><?php echo esc_html( (string) $published ); ?></strong><p><?php esc_html_e( 'Published trainings', 'iskracore-training-manager' ); ?></p></div>
            <div style="background:white;border:1px solid #dcdcde;border-radius:8px;padding:18px;min-width:175px"><strong style="font-size:26px"><?php echo esc_html( ISKRA_TM_VERSION ); ?></strong><p>FREE</p></div>
          </div>
          <p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Iskra_TM_Trainings::TYPE ) ); ?>"><?php esc_html_e( '+ Add Training', 'iskracore-training-manager' ); ?></a> <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Iskra_TM_Trainings::TYPE ) ); ?>"><?php esc_html_e( 'All Trainings', 'iskracore-training-manager' ); ?></a> <a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . Iskra_TM_Trainings::TAX . '&post_type=' . Iskra_TM_Trainings::TYPE ) ); ?>"><?php esc_html_e( 'Sports', 'iskracore-training-manager' ); ?></a></p>
          <div style="background:#fff;border:1px solid #dcdcde;padding:20px;border-radius:8px;margin-top:20px"><h2><?php esc_html_e( 'Display your calendar', 'iskracore-training-manager' ); ?></h2><p><?php esc_html_e( 'Add this shortcode to any page or post:', 'iskracore-training-manager' ); ?> <code>[iskracore_training_calendar]</code></p><p><?php esc_html_e( 'The calendar displays published trainings and expands weekly schedules automatically.', 'iskracore-training-manager' ); ?></p></div>
          <p><em><?php esc_html_e( 'All training data stays in this website’s WordPress database.', 'iskracore-training-manager' ); ?></em></p>
          <?php if ( current_user_can( 'manage_options' ) && ! ( class_exists( 'Iskra_TM_Pro_License', false ) && Iskra_TM_Pro_License::active() ) ) : ?>
          <div style="background:#f6f8ff;border:1px solid #dfe6f3;padding:18px 20px;border-radius:8px;margin-top:20px">
            <h2><?php esc_html_e( 'Explore optional PRO features', 'iskracore-training-manager' ); ?></h2>
            <p><?php esc_html_e( 'Members, registrations, attendance, reporting and notifications are available in the separately installed PRO add-on.', 'iskracore-training-manager' ); ?></p>
            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=iskra-tm-explore-pro' ) ); ?>"><?php esc_html_e( 'View PRO features', 'iskracore-training-manager' ); ?></a>
          </div>
          <?php endif; ?>
          <?php do_action( 'iskra_tm_admin_overview_after_status' ); ?>
        </div>
        <?php
    }
}
