<?php
defined( 'ABSPATH' ) || exit;

$items = get_field( 'items' );
likor_section( $block, 'faq', 'blockpad', 'warm' );
?>
	<div class="shell grid lg:grid-cols-[2fr_3fr] gap-9">
		<div>
			<?php
			likor_kicker();
			likor_heading( 'h2' );
			likor_rich( get_field( 'section_description' ) );
			?>
		</div>
		<div>
			<?php foreach ( $items ?: array() as $item ) : ?>
				<?php if ( ! empty( $item['question'] ) && ! empty( $item['answer'] ) ) : ?>
					<details>
						<summary><?php echo esc_html( $item['question'] ); ?></summary>
						<?php likor_rich( $item['answer'] ); ?>
					</details>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
