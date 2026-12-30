<?php
defined( 'ABSPATH' ) || exit;

$image = (int) get_field( 'image' );
$video = (string) get_field( 'video_url' );

likor_section( $block, 'about', 'blockpad', 'white' );
?>
	<div class="shell grid gap-10 lg:gap-20 items-center<?php echo $image || $video ? ' md:grid-cols-2' : ''; ?>">
		<?php if ( $video ) : ?>
			<div class="assembly relative aspect-[6/5]">
		<?php endif; ?>
		<?php likor_image( $image, 'w-full rounded-2xl object-cover aspect-[6/5]' ); ?>
		<?php if ( $video ) : ?>
				<?php likor_video_button( $video, __( 'Play company video', 'likor' ) ); ?>
			</div>
		<?php endif; ?>
		<div>
			<?php
			likor_kicker();
			likor_heading( 'h2' );
			likor_rich( get_field( 'section_description' ) );
			likor_link( get_field( 'button' ), 'btn outline-btn' );
			?>
		</div>
	</div>
</section>
