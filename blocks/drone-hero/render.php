<?php
defined( 'ABSPATH' ) || exit;

$featured = get_field( 'featured_motors' ) ?: array();
$marks    = get_field( 'certifications' ) ?: array();
$stats    = get_field( 'stats' ) ?: array();
$points   = get_field( 'selling_points' ) ?: array();
$primary  = get_field( 'primary_button' );
$second   = get_field( 'secondary_button' );
$media    = array_merge( array_column( $featured, 'hero_image' ), array_column( $marks, 'image' ) );
$motors   = likor_get_motors( 'manual', array_column( $featured, 'motor' ), $media );
$by_id    = array_column( $motors, null, 'id' );
$slides   = array();

// Preserve repeated motors with distinct images, even if the catalog doesn't include them.
foreach ( $featured as $row ) {
	$motor = $by_id[ $row['motor'] ?? 0 ] ?? null;
	if ( ! $motor ) {
		continue;
	}
	$image = (int) ( $row['hero_image'] ?? 0 );
	if ( ! $image || ! wp_get_attachment_image_url( $image, 'full' ) ) {
		$image = $motor['imageId'];
	}
	if ( $image && wp_get_attachment_image_url( $image, 'full' ) ) {
		$slides[] = array( 'motor' => $motor, 'image' => $image, 'alt' => $row['image_alt'] ?? '' );
	}
}
$total = count( $slides );
likor_section( $block, 'hero', '', 'white' );
?>
<div class="shell">
	<div class="hero grid items-center pb-0 <?php echo $total ? 'lg:grid-cols-2' : 'grid-cols-1'; ?>">
		<div class="intro">
			<?php
			likor_kicker();
			likor_heading( 'h1' );
			likor_rich( get_field( 'section_description' ), 'text-[#545454] leading-relaxed mt-6 text-lg max-w-[480px]' );
			?>
			<?php if ( $points ) : ?>
				<ul>
					<?php foreach ( $points as $point ) : ?>
						<li><?php echo esc_html( $point['text'] ?? '' ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $primary || $second ) : ?>
				<div class="flex flex-wrap gap-3">
					<?php likor_link( $primary, 'btn red' ); ?>
					<?php likor_link( $second, 'btn outline-btn', false ); ?>
				</div>
			<?php endif; ?>
			<?php if ( $marks ) : ?>
				<div class="marks flex flex-wrap items-center gap-4">
					<?php foreach ( $marks as $mark ) : ?>
						<?php likor_image( $mark['image'] ?? 0, '', '', array( 'sizes' => '30px' ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $total ) : ?>
			<?php $first = $slides[0]['motor']; ?>
			<div class="showcase" aria-label="Featured motors" role="region">
				<div class="drawing">
					<svg class="rings" viewBox="0 0 500 500" aria-hidden="true" fill="none" stroke="#d3d6da">
						<circle cx="250" cy="250" r="211"/><circle cx="250" cy="250" r="235" stroke-dasharray="1 6" stroke-width="4"/>
						<path d="M250 0v55m0 390v55M0 250h55m390 0h55" stroke="#a6adb4"/>
						<path d="M56 117A235 235 0 0 1 160 33" stroke="#e4002b" stroke-width="3"/>
					</svg>
					<?php
					foreach ( $slides as $index => $slide ) {
						$attrs = array(
							'data-motor-id' => $slide['motor']['id'],
							'sizes'         => '(max-width: 767px) 95vw, (max-width: 1304px) 46vw, 588px',
						);
						if ( 0 === $index ) {
							$attrs['fetchpriority'] = 'high';
						} else {
							$attrs['hidden'] = true;
						}
						likor_image( $slide['image'], '', $slide['alt'], $attrs );
					}
					?>
					<div class="pointer">
						<b class="heroKV"><?php echo null === $first['kv'] ? '—' : esc_html( $first['kv'] . ' KV' ); ?></b>
						<span class="heroBattery"><?php echo $first['battery'] ? esc_html( $first['battery'] . ' LiPo' ) : '—'; ?></span>
					</div>
				</div>
				<div class="rail flex items-center gap-4">
					<?php if ( $total > 1 ) : ?>
						<span class="number"><?php printf( '01 / %02d', $total ); ?></span>
					<?php endif; ?>
					<button type="button" class="heroDetail" aria-live="polite" aria-haspopup="dialog">
						<span><?php echo esc_html( $first['model'] . ' Series' ); ?></span><?php likor_icon( 'arrow' ); ?>
					</button>
					<?php if ( $total > 1 ) : ?>
						<div class="flex gap-2 ml-auto">
							<button type="button" class="prev round" aria-label="Previous motor"><?php likor_icon( 'arrow' ); ?></button>
							<button type="button" class="next round" aria-label="Next motor"><?php likor_icon( 'arrow' ); ?></button>
						</div>
					<?php endif; ?>
				</div>
			</div>
			<?php likor_motor_json( array_column( $slides, 'motor' ) ); ?>
		<?php endif; ?>
	</div>
	<?php if ( $stats ) : ?>
		<div class="text-center py-12 grid grid-cols-2 lg:grid-cols-4 gap-y-7 stats">
			<?php foreach ( $stats as $stat ) : ?>
				<div>
					<strong class="text-[6.7vw] sm:text-4xl lg:text-[3.32vw] xl:text-[46px] font-bold tracking-[-0.045em] leading-[1.08] text-[#424242]"><?php echo esc_html( trim( ( $stat['value'] ?? '' ) . ' ' . ( $stat['unit'] ?? '' ) ) ); ?></strong>
					<?php if ( ! empty( $stat['label'] ) ) : ?>
						<p class="mt-2 text-xs md:text-sm text-[#545454] leading-relaxed"><?php echo esc_html( $stat['label'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
</section>
