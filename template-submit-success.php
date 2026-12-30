<?php
/**
 * Template Name: 询盘提交成功
 */
likor_block_assets( 'success' );
$title = function_exists( 'get_field' ) ? get_field( 'success_title' ) : '';
$text  = function_exists( 'get_field' ) ? get_field( 'success_description' ) : '';
$link  = function_exists( 'get_field' ) ? get_field( 'success_button' ) : null;
get_header();
?>
<main id="main-content" class="likor-section bg-warm blockpad text-center">
	<div class="shell">
		<div class="inline-flex size-16 items-center justify-center rounded-full bg-brand text-white"><?php likor_icon( 'check' ); ?></div>
		<h1><?php echo esc_html( $title ?: 'Thank You for Your Inquiry!' ); ?></h1>
		<?php likor_rich( $text ?: 'We have received your inquiry. Our technical team will get back to you within 24–48 working hours via email or phone.', 'mx-auto max-w-xl text-lg' ); ?>
		<?php likor_link( $link ?: array( 'title' => 'Back to Home', 'url' => home_url( '/' ) ), 'btn red my-8' ); ?>
		<div class="flex justify-center"><?php likor_contacts(); ?></div>
	</div>
</main>
<?php get_footer(); ?>
