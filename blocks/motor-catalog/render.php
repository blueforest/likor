<?php
defined( 'ABSPATH' ) || exit;

$source    = get_field( 'product_source' ) ?: 'all';
$selection = array();
if ( 'manual' === $source ) {
	$selection = get_field( 'selected_motors' ) ?: array();
} elseif ( 'category' === $source ) {
	$selection = get_field( 'motor_category' ) ?: array();
}
$motors    = likor_get_motors( $source, $selection );
$positions = array_flip( array_column( $motors, 'id' ) );
$sort      = get_field( 'default_sort' ) ?: 'default';
$list      = 'list' === get_field( 'default_view' );
$compare   = count( $motors ) > 1 && get_field( 'enable_compare' );
$sorting   = count( $motors ) > 1 && get_field( 'enable_sort' );
$switch    = $motors && get_field( 'enable_view_switch' );
$options   = array(
	'default' => 'Default',
	'model'   => 'Model',
	'peak'    => 'Thrust: high to low',
	'weight'  => 'Weight: low to high',
	'kv'      => 'KV: low to high',
);
// Keep the original four choices when the source order already equals model order.
if ( 'manual' !== $source ) {
	$by_model = $motors;
	likor_sort_motors( $by_model, 'model', $positions );
	if ( $by_model === $motors ) {
		unset( $options['default'] );
		$sort = 'default' === $sort ? 'model' : $sort;
	}
}
likor_sort_motors( $motors, $sort, $positions );
likor_section( $block, 'catalog', 'catalog blockpad', 'warm' );
?>
<div class="shell">
	<?php likor_kicker(); ?>
	<div class="heading flex flex-wrap items-center justify-between gap-5">
		<?php likor_heading( 'h2' ); ?>
		<?php if ( $sorting || $switch ) : ?>
			<div class="tools flex items-center gap-4">
				<?php if ( $sorting ) : ?>
					<label class="ml-auto"><span>Sort by</span>
						<select class="sort" aria-label="Sort motors">
							<?php foreach ( $options as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $sort ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
				<?php if ( $switch ) : ?>
					<div class="switch flex">
						<button type="button" aria-label="Grid view" data-view="grid" aria-pressed="<?php echo $list ? 'false' : 'true'; ?>"><?php likor_icon( 'grid' ); ?></button>
						<button type="button" aria-label="List view" data-view="list" aria-pressed="<?php echo $list ? 'true' : 'false'; ?>"><?php likor_icon( 'list' ); ?></button>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php likor_rich( get_field( 'section_description' ), 'mb-6' ); ?>
	<?php if ( $motors ) : ?>
		<div class="results<?php echo $list ? ' rows' : ''; ?><?php echo $compare ? '' : ' no-compare'; ?>">
			<div class="columns" aria-hidden="true">
				<span>Model</span><span>Battery</span><span>Propeller</span><span>Weight</span><span>Peak thrust</span>
				<?php if ( $compare ) : ?><span>Compare</span><?php endif; ?>
				<span>Details</span>
			</div>
			<div class="products">
				<?php foreach ( $motors as $motor ) : ?>
					<?php
					$kv   = null === $motor['kv'] ? '—' : $motor['kv'] . ' KV';
					$name = $motor['model'] . ' · ' . $kv;
					?>
					<article class="motor" data-motor-id="<?php echo (int) $motor['id']; ?>" data-order="<?php echo (int) $positions[ $motor['id'] ]; ?>">
						<div class="visual relative">
							<?php if ( $motor['image'] ) : ?>
								<button type="button" aria-haspopup="dialog" aria-label="<?php echo esc_attr( 'View ' . $name . ' specifications' ); ?>">
									<?php likor_image( $motor['imageId'], '', '', array( 'sizes' => '(max-width: 767px) 90vw, (max-width: 1023px) 44vw, 360px' ) ); ?>
								</button>
							<?php endif; ?>
							<h3><?php echo esc_html( $motor['model'] ); ?> <span>· <?php echo esc_html( $kv ); ?></span>
								<?php if ( $motor['photoNote'] ) : ?>
									<small class="block text-xs font-normal tracking-normal"><?php echo esc_html( $motor['photoNote'] ); ?></small>
								<?php endif; ?>
								<?php likor_video_button( $motor['video'], 'Play ' . $name . ' motor video' ); ?>
							</h3>
						</div>
						<dl class="specs">
							<?php foreach ( likor_motor_card_specs( $motor ) as $label => $value ) : ?>
								<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
						<div class="actions">
							<?php if ( $compare ) : ?>
								<label><input type="checkbox" aria-label="<?php echo esc_attr( 'Compare ' . $name ); ?>">Compare</label>
							<?php endif; ?>
							<button type="button" class="specLink" aria-haspopup="dialog" aria-label="<?php echo esc_attr( 'Details for ' . $name ); ?>">Details <?php likor_icon( 'arrow' ); ?></button>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<?php likor_rich( get_field( 'footnote' ), 'footnote' ); ?>
		<?php likor_motor_json( $motors ); ?>
	<?php elseif ( ! empty( $is_preview ) ) : ?>
		<p>没有可展示的电机。请发布电机产品，或检查所选产品和分类。</p>
	<?php endif; ?>
</div>
</section>
