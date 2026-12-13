<?php
/*
Plugin Name: Taxonomy Term Widget
Plugin URI: https://www.addonspress.com/wordpress-plugins/taxonomy-term-widget/
Description: Add an advanced widget to your WordPress blog,like an extension of the Categories widget
Version: 2.3.7
Author: addonspress
Author URI: https://www.addonspress.com/
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Requires at least: 6.5
Requires PHP: 7.2
Text Domain: taxonomy-term-widget
Domain Path: /languages
*/
/*Make sure we don't expose any info if called directly*/
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'TAXONOMY_TERM_WIDGET_VERSION' ) ) {
	define( 'TAXONOMY_TERM_WIDGET_VERSION', '2.3.7' );
}

if ( ! function_exists( 'coder_taxonomy_term_widget_load_textdomain' ) ) {
	/**
	 * Load the plugin text domain.
	 *
	 * @since 2.3.6
	 */
	function coder_taxonomy_term_widget_load_textdomain() {
		load_plugin_textdomain( 'taxonomy-term-widget', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
}
add_action( 'plugins_loaded', 'coder_taxonomy_term_widget_load_textdomain' );

if ( ! class_exists( 'Coder_Taxonomy_Term' ) ) {
	/**
	 * Class for adding widget
	 *
	 * @package Coder Customizer Framework
	 * @since 1.0
	 */
	class Coder_Taxonomy_Term extends WP_Widget {
		function __construct() {
			parent::__construct(
			/*Base ID of your widget*/
				'taxonomy_term_widget',
				/*Widget name will appear in UI*/
				__( 'Taxonomy Term Widget', 'taxonomy-term-widget' ),
				/*Widget description*/
				array( 'description' => __( 'Add advanced widget to your wordpress blog,like an extension of Categories widget', 'taxonomy-term-widget' ) )
			);
		}

		/**
		 * Normalizes a widget instance to the full, safe shape.
		 *
		 * Single source of truth used by update(), form() and widget() so
		 * legacy stored instances (missing keys, deleted taxonomies,
		 * bogus values saved before validation existed) render with
		 * sane defaults instead of PHP warnings or broken queries.
		 *
		 * @since 2.3.6
		 *
		 * @param mixed $instance Raw instance from storage or a form submission.
		 * @return array Normalized instance with all 11 keys.
		 */
		private function normalize_instance( $instance ) {
			$defaults = array(
				'title'                   => '',
				'taxonomy'                => 'category',
				'tax_is_display_dropdown' => '',
				'tax_is_show_posts_count' => '',
				'tax_is_show_hierarchy'   => '',
				'tax_hidempty'            => '',
				'tax_orderby'             => 'NAME',
				'tax_order'               => 'ASC',
				'child_of'                => 0,
				'tax_exclude'             => '',
				'tax_firstoption'         => '',
			);
			if ( ! is_array( $instance ) ) {
				$instance = array();
			}
			$instance = array_merge( $defaults, array_intersect_key( $instance, $defaults ) );

			$normalized = $defaults;

			$normalized['title'] = isset( $instance['title'] ) && is_scalar( $instance['title'] ) ? sanitize_text_field( (string) $instance['title'] ) : '';

			$allowed_taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
			if ( ! is_array( $allowed_taxonomies ) ) {
				$allowed_taxonomies = array( 'category' );
			}
			$allowed_taxonomies = array_diff( $allowed_taxonomies, array( 'post_format' ) );
			$taxonomy           = isset( $instance['taxonomy'] ) && is_scalar( $instance['taxonomy'] ) ? sanitize_key( (string) $instance['taxonomy'] ) : '';
			$normalized['taxonomy'] = in_array( $taxonomy, $allowed_taxonomies, true ) ? $taxonomy : 'category';

			foreach ( array( 'tax_is_display_dropdown', 'tax_is_show_posts_count', 'tax_is_show_hierarchy', 'tax_hidempty' ) as $checkbox_key ) {
				$normalized[ $checkbox_key ] = ! empty( $instance[ $checkbox_key ] ) ? '1' : '';
			}

			$orderby = isset( $instance['tax_orderby'] ) && is_scalar( $instance['tax_orderby'] ) ? strtoupper( sanitize_text_field( (string) $instance['tax_orderby'] ) ) : '';
			$normalized['tax_orderby'] = in_array( $orderby, array( 'ID', 'NAME', 'SLUG', 'COUNT' ), true ) ? $orderby : 'NAME';

			$order = isset( $instance['tax_order'] ) && is_scalar( $instance['tax_order'] ) ? strtoupper( sanitize_text_field( (string) $instance['tax_order'] ) ) : '';
			$normalized['tax_order'] = in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'ASC';

			$normalized['child_of'] = isset( $instance['child_of'] ) && is_scalar( $instance['child_of'] ) ? absint( $instance['child_of'] ) : 0;

			$exclude_ids = array();
			if ( isset( $instance['tax_exclude'] ) && is_scalar( $instance['tax_exclude'] ) ) {
				foreach ( explode( ',', (string) $instance['tax_exclude'] ) as $exclude_item ) {
					$exclude_id = intval( trim( $exclude_item ) );
					if ( $exclude_id > 0 && ! in_array( $exclude_id, $exclude_ids, true ) ) {
						$exclude_ids[] = $exclude_id;
					}
				}
			}
			$normalized['tax_exclude'] = implode( ',', $exclude_ids );

			$normalized['tax_firstoption'] = isset( $instance['tax_firstoption'] ) && is_scalar( $instance['tax_firstoption'] ) ? sanitize_text_field( (string) $instance['tax_firstoption'] ) : '';

			return $normalized;
		}

		/*Widget Backend*/
		public function form( $instance ) {
			$instance = $this->normalize_instance( $instance );

			$title                   = $instance['title'];
			$selected_taxonomy       = $instance['taxonomy'];
			$tax_is_display_dropdown = $instance['tax_is_display_dropdown'];
			$tax_is_show_posts_count = $instance['tax_is_show_posts_count'];
			$tax_is_show_hierarchy   = $instance['tax_is_show_hierarchy'];
			$tax_orderby             = $instance['tax_orderby'];
			$tax_order               = $instance['tax_order'];
			$child_of                = $instance['child_of'];
			$tax_exclude             = $instance['tax_exclude'];
			$tax_hidempty            = $instance['tax_hidempty'];
			$tax_firstoption         = $instance['tax_firstoption'];
			/*Widget admin form*/
			?>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Enter title:', 'taxonomy-term-widget' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'taxonomy' ) ); ?>"><?php esc_html_e( 'Select Taxonomy', 'taxonomy-term-widget' ); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'taxonomy' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'taxonomy' ) ); ?>" class="widefat">
					<?php
					$args       = array(
						'public' => true,
					);
					$taxonomies = get_taxonomies( $args, 'objects' );
					foreach ( $taxonomies as $taxonomy ) {
						if ( 'post_format' == $taxonomy->name ) {
							continue;
						}
						$taxonomy_label = isset( $taxonomy->labels->name ) && '' !== $taxonomy->labels->name ? $taxonomy->labels->name : $taxonomy->name;
						echo '<option value="' . esc_attr( $taxonomy->name ) . '"', selected( $selected_taxonomy, $taxonomy->name, false ), '>', esc_html( $taxonomy_label ), '</option>';
					}
					?>
				</select>
			</p>
			<p>
				<input id="<?php echo esc_attr( $this->get_field_id( 'tax_is_display_dropdown' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tax_is_display_dropdown' ) ); ?>" type="checkbox" value="1" <?php checked( '1', $tax_is_display_dropdown ); ?> />
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_is_display_dropdown' ) ); ?>"><?php esc_html_e( 'Display as dropdown', 'taxonomy-term-widget' ); ?></label><br>

				<input id="<?php echo esc_attr( $this->get_field_id( 'tax_is_show_posts_count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tax_is_show_posts_count' ) ); ?>" type="checkbox" value="1" <?php checked( '1', $tax_is_show_posts_count ); ?> />
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_is_show_posts_count' ) ); ?>"><?php esc_html_e( 'Show post counts', 'taxonomy-term-widget' ); ?></label><br>

				<input id="<?php echo esc_attr( $this->get_field_id( 'tax_is_show_hierarchy' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tax_is_show_hierarchy' ) ); ?>" type="checkbox" value="1" <?php checked( '1', $tax_is_show_hierarchy ); ?> />
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_is_show_hierarchy' ) ); ?>"><?php esc_html_e( 'Show hierarchy', 'taxonomy-term-widget' ); ?></label><br>

				<input id="<?php echo esc_attr( $this->get_field_id( 'tax_hidempty' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tax_hidempty' ) ); ?>" type="checkbox" value="1" <?php checked( '1', $tax_hidempty ); ?> />
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_hidempty' ) ); ?>"><?php esc_html_e( 'Hide empty', 'taxonomy-term-widget' ); ?></label><br>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_orderby' ) ); ?>"><?php esc_html_e( 'Select Order By', 'taxonomy-term-widget' ); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'tax_orderby' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'tax_orderby' ) ); ?>" class="widefat">
					<?php
					$options_orderby = array( 'ID', 'NAME', 'SLUG', 'COUNT' );
					foreach ( $options_orderby as $option_orderby ) {
						echo '<option value="' . esc_attr( $option_orderby ) . '"', selected( $tax_orderby, $option_orderby, false ), '>', esc_html( $option_orderby ), '</option>';
					}
					?>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_order' ) ); ?>"><?php esc_html_e( 'Select Order', 'taxonomy-term-widget' ); ?></label>
				<select name="<?php echo esc_attr( $this->get_field_name( 'tax_order' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'tax_order' ) ); ?>" class="widefat">
					<?php
					$options_order = array( 'ASC', 'DESC' );
					foreach ( $options_order as $option_order ) {
						echo '<option value="' . esc_attr( $option_order ) . '"', selected( $tax_order, $option_order, false ), '>', esc_html( $option_order ), '</option>';
					}
					?>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'child_of' ) ); ?>"><?php esc_html_e( 'Enter parent term id ( Only display terms that are children of this ):', 'taxonomy-term-widget' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'child_of' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'child_of' ) ); ?>" type="text" value="<?php echo esc_attr( $child_of ); ?>" placeholder="<?php esc_attr_e( '12', 'taxonomy-term-widget' ); ?>"/>
				<br>
				<small><?php esc_html_e( 'Left empty for show all terms, also make sure if the term have any child. For finding id, edit term, in the address bar you will see tag_ID=3 or others number, the number is id of any term.', 'taxonomy-term-widget' ); ?></small>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_exclude' ) ); ?>"><?php esc_html_e( 'Enter comma separated id/ids to exclude:', 'taxonomy-term-widget' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'tax_exclude' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tax_exclude' ) ); ?>" type="text" value="<?php echo esc_attr( $tax_exclude ); ?>" placeholder="<?php esc_attr_e( '1,25,9', 'taxonomy-term-widget' ); ?>"/>
				<br>
				<small><?php esc_html_e( 'Left empty for show all terms without excluding any', 'taxonomy-term-widget' ); ?></small>
			</p>
			<p>
				<label for="<?php echo esc_attr( $this->get_field_id( 'tax_firstoption' ) ); ?>"><?php esc_html_e( 'Enter first option value to display only if you have checked- Display as dropdown', 'taxonomy-term-widget' ); ?></label>
				<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'tax_firstoption' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'tax_firstoption' ) ); ?>" type="text" value="<?php echo esc_attr( $tax_firstoption ); ?>" placeholder="<?php esc_attr_e( 'Select option', 'taxonomy-term-widget' ); ?>"/>
			</p>
			<?php
		}

		/**
		 * Function to Updating widget replacing old instances with new
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param array $new_instance new arrays value
		 * @param array $old_instance old arrays value
		 * @return array
		 */
		public function update( $new_instance, $old_instance ) {
			return $this->normalize_instance( $new_instance );
		}
		/**
		 * Function to Creating widget front-end. This is where the action happens
		 *
		 * @access public
		 * @since 1.0
		 *
		 * @param array $args widget setting
		 * @param array $instance saved values
		 * @return array
		 */
		public function widget( $args, $instance ) {
			$instance = $this->normalize_instance( $instance );

			$title                   = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );
			$taxonomy                = $instance['taxonomy'];
			$tax_is_display_dropdown = $instance['tax_is_display_dropdown'];
			$tax_is_show_posts_count = $instance['tax_is_show_posts_count'];
			$tax_is_show_hierarchy   = $instance['tax_is_show_hierarchy'];
			$tax_hidempty            = $instance['tax_hidempty'];
			$tax_orderby             = $instance['tax_orderby'];
			$tax_order               = $instance['tax_order'];
			$child_of                = $instance['child_of'];
			$tax_exclude             = $instance['tax_exclude'];
			$tax_firstoption         = $instance['tax_firstoption'];
			// before and after widget arguments are defined by themes
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-supplied widget wrapper markup (core pattern).
			echo isset( $args['before_widget'] ) ? $args['before_widget'] : '';
			if ( ! empty( $title ) ) {
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered widget title, echoed as in core widgets.
				echo ( isset( $args['before_title'] ) ? $args['before_title'] : '' ) . $title . ( isset( $args['after_title'] ) ? $args['after_title'] : '' );
			}
			if ( '1' === $tax_is_display_dropdown ) {
				wp_enqueue_script( 'taxonomy-term-widget' );

				$widget_key  = isset( $args['widget_id'] ) && '' !== $args['widget_id'] ? sanitize_html_class( $args['widget_id'] ) : 'taxonomy-term-widget';
				$select_id   = $widget_key . '-coder-taxonomy';
				$hidden_id   = $widget_key . '-coder-taxonomy-taxonomy';
				$args1 = array(
					'show_option_none' => $tax_firstoption,
					'orderby'          => $tax_orderby,
					'order'            => $tax_order,
					'show_count'       => '1' === $tax_is_show_posts_count ? 1 : 0,
					'hide_empty'       => '1' === $tax_hidempty ? 1 : 0,
					'child_of'         => $child_of,
					'exclude'          => $tax_exclude,
					'echo'             => 1,
					'hierarchical'     => '1' === $tax_is_show_hierarchy ? 1 : 0,
					'name'             => 'coder_taxonomy',
					'id'               => $select_id,
					'class'            => 'postform coder_taxonomy',
					'taxonomy'         => $taxonomy,
					'hide_if_empty'    => false,
				);
				wp_dropdown_categories( $args1 );
				echo '<input type="hidden" id="' . esc_attr( $hidden_id ) . '" class="coder-taxonomy-term-taxonomy" value="' . esc_attr( $taxonomy ) . '">';
			} else {
				$args2 = array(
					'show_option_all'    => '',
					'orderby'            => $tax_orderby,
					'order'            => $tax_order,
					'style'              => 'list',
					'show_count'         => '1' === $tax_is_show_posts_count ? 1 : 0,
					'hide_empty'       => '1' === $tax_hidempty ? 1 : 0,
					'use_desc_for_title' => 1,
					'child_of'           => $child_of,
					'exclude'            => $tax_exclude,
					'hierarchical'     => '1' === $tax_is_show_hierarchy ? 1 : 0,
					'title_li'           => '',
					'show_option_none'   => __( 'No Terms', 'taxonomy-term-widget' ),
					'number'             => null,
					'echo'               => 1,
					'taxonomy'           => $taxonomy,
				);
				echo '<ul>';
				wp_list_categories( $args2 );
				echo '</ul>';
			}
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme-supplied widget wrapper markup (core pattern).
			echo isset( $args['after_widget'] ) ? $args['after_widget'] : '';
		}
	} // Class coder_taxonomy_term ends here

}


if ( ! function_exists( 'coder_taxonomy_term_widget' ) ) :
	/**
	 * Function to Register and load the widget
	 *
	 * @since 1.0
	 *
	 * @param null
	 * @return null
	 */
	function coder_taxonomy_term_widget() {
		register_widget( 'Coder_Taxonomy_Term' );
	}
endif;
add_action( 'widgets_init', 'coder_taxonomy_term_widget' );

if ( ! function_exists( 'coder_taxonomy_term_widget_register_assets' ) ) :
	/**
	 * Registers the frontend script (enqueued only when a dropdown
	 * instance of the widget actually renders).
	 *
	 * @since 2.3.6
	 */
	function coder_taxonomy_term_widget_register_assets() {
		wp_register_script( 'taxonomy-term-widget', plugins_url( 'assets/js/taxonomy-term-widget.js', __FILE__ ), array( 'jquery' ), TAXONOMY_TERM_WIDGET_VERSION, true );
		wp_localize_script(
			'taxonomy-term-widget',
			'taxonomyTermWidgetAjax',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
			)
		);
	}
endif;
add_action( 'wp_enqueue_scripts', 'coder_taxonomy_term_widget_register_assets' );

if ( ! function_exists( 'coder_taxonomy_term_widget_ajax_callback' ) ) :
	/**
	 * Function to handle callback ajax
	 *
	 * Responds JSON both ways: success carries the term URL, any
	 * invalid/missing/non-scalar input is a 400 JSON error. Never
	 * echoes a WP_Error (a PHP 8 fatal on the old plain-text path).
	 *
	 * @since 2.0
	 * @since 2.3.6 Validated inputs, JSON responses.
	 */
	function coder_taxonomy_term_widget_ajax_callback() {
		$invalid = array(
			'message' => __( 'Invalid term selection.', 'taxonomy-term-widget' ),
		);

		// Non-scalar guard first: crafted array params must never reach
		// sanitize_key()/absint() (PHP 8 TypeError on array values).
		$raw_term_id = isset( $_POST['taxonomy_term_id'] ) && is_scalar( $_POST['taxonomy_term_id'] ) ? wp_unslash( $_POST['taxonomy_term_id'] ) : '';
		$raw_taxonomy = isset( $_POST['taxonomy'] ) && is_scalar( $_POST['taxonomy'] ) ? wp_unslash( $_POST['taxonomy'] ) : '';

		$taxonomy_term_id = absint( $raw_term_id );
		$taxonomy         = sanitize_key( (string) $raw_taxonomy );

		if ( ! $taxonomy_term_id || ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			wp_send_json_error( $invalid, 400 );
		}

		$term = get_term( $taxonomy_term_id, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			wp_send_json_error( $invalid, 400 );
		}

		$term_link = get_term_link( $term->term_id, $taxonomy );
		if ( ! $term_link || is_wp_error( $term_link ) ) {
			wp_send_json_error( $invalid, 400 );
		}

		wp_send_json_success( esc_url_raw( $term_link ) );
	}
endif;
add_action( 'wp_ajax_coder_taxonomy_term_widget_ajax', 'coder_taxonomy_term_widget_ajax_callback' );
add_action( 'wp_ajax_nopriv_coder_taxonomy_term_widget_ajax', 'coder_taxonomy_term_widget_ajax_callback' );
