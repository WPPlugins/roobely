<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class ROOBELY_Template {

	/**
	 * Roobely Template.
	 * @since 1.1.0
	 */
	public function __construct() {
		//Include Roobely default template without wrapper
		add_filter( 'template_include', array($this, 'template_include') );

		//Add Roobely supported Post type in page template
        $post_types = get_post_types();
		if( !empty($post_types) ){
			foreach ($post_types as $post_type){
				add_filter( "theme_{$post_type}_templates", array( $this, 'add_roobely_template' ) );
			}
		}
	}

	/**
	 * @param $template
	 * @since 1.1.0
	 */
	public function template_include($template){
		if ( is_singular() ) {
			$page_template = get_post_meta( get_the_ID(), '_wp_page_template', true );
			if ( $page_template === 'roobely_full_width' ) {
				$template = ROOBELY_DIR_PATH . 'core/template-full-width.php';
            }
            if ( $page_template === 'roobely_canvas' ) {
				$template = ROOBELY_DIR_PATH . 'core/template-canvas.php';
			}
		}
		return $template;
	}

	/**
	 * @param $post_templates
	 * @since 1.1.0
	 */
	public function add_roobely_template($post_templates){
		$post_templates['roobely_full_width'] = __('Roobely Full Width', 'roobely');
		$post_templates['roobely_canvas'] = __('Roobely Canvas', 'roobely');
		return $post_templates;
	}
}
new ROOBELY_Template();