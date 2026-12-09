<?php

class TB_Smartvideo_Module extends Themify_Builder_Component_Module {
	public static function get_module_name(): string {
		return __( 'SmartVideo', 'swarmify' );
	}

	public static function get_module_icon(): string {
		return 'video-clapper';
	}
}
