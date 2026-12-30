<?php
defined( 'ABSPATH' ) || exit;

$items = get_field( 'items' );
likor_section( $block, 'applications', 'blockpad', 'warm' );
?>
	<div class="shell">
		<?php
		likor_kicker();
		likor_heading( 'h2' );
		likor_rich( get_field( 'section_description' ) );
		?>
		<?php if ( is_array( $items ) && $items ) : ?>
			<div class="grid md:grid-cols-3 gap-6 mt-9">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$link        = $item['link'] ?? array();
					$url         = esc_url( $link['url'] ?? '' );
					$title       = ! empty( $item['title'] ) ? $item['title'] : ( $link['title'] ?? '' );
					$description = $item['description'] ?? '';
					// Keep links entered in the rich text outside the card's main link.
					$split_link  = $url && preg_match( '/<a\b/i', $description );
					?>
					<article class="application<?php echo ! empty( $item['contain'] ) ? ' is-contain' : ''; ?>">
						<?php if ( $url ) : ?>
							<a class="block" href="<?php echo $url; ?>"
								<?php if ( ! empty( $item['project'] ) ) : ?>data-project="<?php echo esc_attr( $item['project'] ); ?>"<?php endif; ?>
								<?php if ( ! empty( $link['title'] ) ) : ?>title="<?php echo esc_attr( $link['title'] ); ?>"<?php endif; ?>
								<?php if ( '_blank' === ( $link['target'] ?? '' ) ) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
						<?php endif; ?>
						<?php if ( ! empty( $item['image'] ) ) : ?>
							<div class="application-media"><?php likor_image( $item['image'] ); ?></div>
						<?php endif; ?>
						<h3><?php echo esc_html( $title ); ?> <?php if ( $url ) { likor_icon( 'arrow' ); } ?></h3>
						<?php if ( $split_link ) : ?></a><?php endif; ?>
						<?php likor_rich( $description ); ?>
						<?php if ( $url && ! $split_link ) : ?></a><?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
