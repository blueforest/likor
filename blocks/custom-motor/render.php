<?php
defined( 'ABSPATH' ) || exit;

$image = (int) get_field( 'image' );
$video = (string) get_field( 'video_url' );

likor_section( $block, 'oem', 'blockpad', 'white' );
?>
	<div class="shell grid items-center gap-12<?php echo $image || $video ? ' lg:grid-cols-2' : ''; ?>">
		<div>
			<?php
			likor_kicker();
			likor_heading( 'h2' );
			likor_rich( get_field( 'section_description' ) );
			likor_link( get_field( 'button' ), 'btn red' );
			?>
		</div>
		<?php if ( $image || $video ) : ?>
			<div class="assembly<?php echo $image ? '' : ' aspect-video'; ?>">
				<?php
				likor_image( $image );
				likor_video_button( $video, __( 'Play custom drone motor video', 'likor' ) );
				?>
			</div>
		<?php endif; ?>
	</div>
</section>
