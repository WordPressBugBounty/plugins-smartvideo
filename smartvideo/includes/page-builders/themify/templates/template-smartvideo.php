<?php

/** @var array $args */
$smartvideo_html = Smartvideo_Themify::render( $args['mod_settings'] );
if ( '' !== $smartvideo_html || Themify_Builder::$frontedit_active ) {
	echo '<div class="module module-smartvideo tf_mw ' . esc_attr( $args['module_ID'] ) . '">' . $smartvideo_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes attributes.
}
