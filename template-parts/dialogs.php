<?php if ( wp_script_is( 'likor-motors' ) ) : ?>
	<aside id="tray" hidden>
		<div class="shell flex items-center flex-wrap gap-3">
			<div id="chosen" class="flex flex-wrap gap-2"></div>
			<button type="button" id="clear">Clear</button>
			<span class="text-sm ml-auto" id="limit" role="status"></span>
			<button type="button" class="btn red" id="compare" disabled>Compare Motors <?php likor_icon( 'arrow' ); ?></button>
		</div>
	</aside>
	<dialog id="panel" aria-labelledby="panelHeading">
		<div class="panelTop flex items-center justify-between">
			<div class="kicker" id="panelType"></div>
			<button type="button" class="round" aria-label="Close" data-dismiss><?php likor_icon( 'close' ); ?></button>
		</div>
		<h2 id="panelHeading"></h2>
		<div id="panelBody"></div>
		<?php likor_rich( likor_option( 'motor_disclaimer' ), 'footnote' ); ?>
		<button type="button" class="btn red" id="pick" hidden><?php echo esc_html( likor_option( 'quote_button_text' ) ?: 'Request a Quote' ); ?> <?php likor_icon( 'arrow' ); ?></button>
	</dialog>
<?php endif; ?>
<?php if ( wp_script_is( 'likor-video' ) ) : ?>
	<dialog id="motorVideo" aria-labelledby="videoTitle">
		<div class="video-bar">
			<strong id="videoTitle"></strong>
			<button type="button" class="round" aria-label="Close video" data-dismiss autofocus><?php likor_icon( 'close' ); ?></button>
		</div>
		<div id="videoPlayer"></div>
	</dialog>
<?php endif; ?>
