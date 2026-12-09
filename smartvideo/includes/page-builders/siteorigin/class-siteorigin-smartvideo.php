<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'siteorigin_widgets_widget_folders',
	static function ( $folders ) {
		$folders[] = __DIR__ . '/widgets/';
		return $folders;
	}
);
