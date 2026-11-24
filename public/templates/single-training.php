<?php
/**
 * Standalone single training layout. Keeps theme site chrome while excluding
 * theme post headers, author lines, taxonomy meta and article navigation.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) :
    ?><!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class( 'iskra-tm-details-page' ); ?>>
    <?php wp_body_open(); ?>
    <?php echo do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress block renderer. ?>
<?php else :
    get_header();
endif;
?>
<main id="iskra-tm-training-main" class="iskra-tm-training-main" role="main">
    <?php
    while ( have_posts() ) :
        the_post();
        if ( post_password_required() ) {
            echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress form HTML.
        } else {
            the_content();
        }
    endwhile;
    ?>
</main>
<?php if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) : ?>
    <?php echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress block renderer. ?>
    <?php wp_footer(); ?>
    </body>
    </html>
<?php else :
    get_footer();
endif;
