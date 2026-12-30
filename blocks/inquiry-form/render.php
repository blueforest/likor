<?php
defined( 'ABSPATH' ) || exit;

$preview = ! empty( $is_preview );
$label   = get_field( 'submit_label' ) ?: __( 'Submit', 'likor' );
likor_section( $block, 'quote', 'blockpad', 'white' );
?>
	<div class="shell grid md:grid-cols-2 gap-12">
		<div>
			<?php
			likor_kicker();
			likor_heading( 'h2' );
			likor_rich( get_field( 'section_description' ) );
			likor_contacts();
			?>
		</div>
		<?php if ( $preview ) : ?>
			<div class="inquiry grid sm:grid-cols-2 gap-5" inert>
		<?php else : ?>
			<form class="inquiry grid sm:grid-cols-2 gap-5" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="likor_submit_inquiry">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'likor_submit_inquiry' ) ); ?>">
				<input type="hidden" name="source_id" value="<?php echo absint( get_queried_object_id() ); ?>">
				<input type="hidden" name="source_url" value="">
				<input type="hidden" name="motor_ids" value="">
				<label class="sr-only" aria-hidden="true">Website
					<input type="text" name="website" tabindex="-1" autocomplete="off">
				</label>
		<?php endif; ?>
			<label><?php esc_html_e( 'Contact Person', 'likor' ); ?> *
				<input name="contact_person" type="text" autocomplete="name" maxlength="100" required>
			</label>
			<label><?php esc_html_e( 'Email', 'likor' ); ?> *
				<input name="email" type="email" autocomplete="email" maxlength="254" required>
			</label>
			<label><?php esc_html_e( 'Company name', 'likor' ); ?> *
				<input name="company_name" type="text" autocomplete="organization" maxlength="200" required>
			</label>
			<label><?php esc_html_e( 'Country', 'likor' ); ?>
				<input name="country" type="text" autocomplete="country-name" maxlength="100">
			</label>
			<label class="sm:col-span-2"><?php esc_html_e( 'Details', 'likor' ); ?> *
				<textarea name="details" rows="4" maxlength="5000" required placeholder="<?php esc_attr_e( 'Model, quantity and project requirements', 'likor' ); ?>"></textarea>
			</label>
			<div class="sm:col-span-2 flex flex-wrap items-center gap-4">
				<button type="<?php echo $preview ? 'button' : 'submit'; ?>" class="btn red" <?php disabled( $preview ); ?>>
					<span><?php echo esc_html( $label ); ?></span> <?php likor_icon( 'arrow' ); ?>
				</button>
				<span class="form-status" role="status" aria-live="polite"></span>
			</div>
		<?php if ( $preview ) : ?>
			</div>
		<?php else : ?>
			</form>
		<?php endif; ?>
	</div>
</section>
