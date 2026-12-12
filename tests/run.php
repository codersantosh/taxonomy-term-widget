<?php
/**
 * Dependency-free test runner for Taxonomy Term Widget.
 *
 * @package Taxonomy_Term_Widget
 */

error_reporting( E_ALL );
date_default_timezone_set( 'UTC' );
set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

define( 'ABSPATH', '/tmp/opencode/ttw-tests/' );

$GLOBALS['hooks']    = array();
$GLOBALS['enqueued'] = array();
$GLOBALS['registered_scripts'] = array();
$GLOBALS['localized'] = array();
$GLOBALS['registered_widgets'] = array();
$GLOBALS['textdomain_loads'] = array();
$GLOBALS['last_list_args'] = null;
$GLOBALS['last_dropdown_args'] = null;
$GLOBALS['last_title_filter_args'] = null;

class WP_Error {
	public $code;
	public function __construct( $code = '' ) {
		$this->code = $code;
	}
}
class Json_Exit extends Exception {
	public $payload;
	public $status;
	public function __construct( $payload, $status ) {
		parent::__construct( 'json-exit' );
		$this->payload = $payload;
		$this->status  = $status;
	}
}
class WP_Widget {
	public $id_base = 'taxonomy-term-widget';
	public $id;
	public $name;
	public $option_name = 'widget_taxonomy_term_widget';
	public function __construct( $id_base = '', $name = '', $args = array() ) {
		$this->id_base = $id_base ? $id_base : $this->id_base;
		$this->name    = $name;
	}
	public function get_field_id( $field ) {
		return 'widget-taxonomy-term-widget-field-' . $field;
	}
	public function get_field_name( $field ) {
		return 'widget-taxonomy-term-widget[' . $field . ']';
	}
}

function add_action( $hook, $callback ) {
	$GLOBALS['hooks'][ $hook ][] = $callback;
	return true;
}
function __( $s, $d = null ) {
	return $s;
}
function _e( $s, $d = null ) {
	echo $s;
}
function esc_html__( $s, $d = null ) {
	return $s;
}
function esc_html_e( $s, $d = null ) {
	echo $s;
}
function esc_attr_e( $s, $d = null ) {
	echo esc_attr( $s );
}
function esc_attr( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_html( $s ) {
	return htmlspecialchars( is_scalar( $s ) ? (string) $s : '', ENT_QUOTES, 'UTF-8' );
}
function esc_url_raw( $s ) {
	return trim( (string) $s );
}
function sanitize_text_field( $s ) {
	if ( ! is_scalar( $s ) ) {
		return '';
	}
	$s = strip_tags( (string) $s );
	$s = preg_replace( '/[\r\n\t]+/', ' ', $s );
	return trim( $s );
}
function sanitize_key( $k ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}
function sanitize_html_class( $c ) {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c );
}
function absint( $i ) {
	return abs( (int) $i );
}
function wp_unslash( $v ) {
	return $v;
}
function apply_filters( $tag, $value = null ) {
	if ( 'widget_title' === $tag ) {
		$GLOBALS['last_title_filter_args'] = func_get_args();
	}
	return $value;
}
function checked( $checked, $current = true, $echo = true ) {
	$result = ( $checked == $current ) ? ' checked="checked"' : '';
	if ( $echo ) {
		echo $result;
	}
	return $result;
}
function selected( $selected, $current = true, $echo = true ) {
	$result = ( $selected == $current ) ? ' selected="selected"' : '';
	if ( $echo ) {
		echo $result;
	}
	return $result;
}
function ttw_taxonomy_fixtures() {
	return array(
		'category'    => array( 'name' => 'category', 'label' => 'Categories', 'public' => true ),
		'post_tag'    => array( 'name' => 'post_tag', 'label' => 'Tags', 'public' => true ),
		'post_format' => array( 'name' => 'post_format', 'label' => 'Formats', 'public' => true ),
		'recipe_cat'  => array( 'name' => 'recipe_cat', 'label' => 'Recipe Categories', 'public' => true ),
		'secret_tax'  => array( 'name' => 'secret_tax', 'label' => 'Secret', 'public' => false ),
	);
}
function get_taxonomies( $args = array(), $output = 'names' ) {
	$public_only = isset( $args['public'] ) && true === $args['public'];
	$result      = array();
	foreach ( ttw_taxonomy_fixtures() as $name => $tax ) {
		if ( $public_only && ! $tax['public'] ) {
			continue;
		}
		if ( 'objects' === $output ) {
			$result[ $name ] = (object) array(
				'name'   => $tax['name'],
				'labels' => (object) array( 'name' => $tax['label'] ),
			);
		} else {
			$result[ $name ] = $name;
		}
	}
	return $result;
}
function taxonomy_exists( $taxonomy ) {
	return isset( ttw_taxonomy_fixtures()[ $taxonomy ] );
}
function get_term( $term_id, $taxonomy = '' ) {
	$map = array(
		4 => array( 'term_id' => 4, 'taxonomy' => 'category', 'slug' => 'fruits' ),
		5 => array( 'term_id' => 5, 'taxonomy' => 'post_tag', 'slug' => 'alpha' ),
	);
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return new WP_Error( 'invalid_taxonomy' );
	}
	if ( ! isset( $map[ $term_id ] ) || $map[ $term_id ]['taxonomy'] !== $taxonomy ) {
		return null;
	}
	return (object) $map[ $term_id ];
}
function get_term_link( $term, $taxonomy = '' ) {
	if ( $term instanceof WP_Error || ! $term ) {
		return new WP_Error( 'invalid_term' );
	}
	if ( is_object( $term ) ) {
		return 'https://example.test/' . $term->taxonomy . '/' . $term->slug . '/';
	}
	$resolved = get_term( (int) $term, $taxonomy );
	if ( ! $resolved ) {
		return new WP_Error( 'invalid_term' );
	}
	return 'https://example.test/' . $resolved->taxonomy . '/' . $resolved->slug . '/';
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function wp_send_json_success( $data ) {
	throw new Json_Exit( array( 'success' => true, 'data' => $data ), 200 );
}
function wp_send_json_error( $data, $status = 200 ) {
	throw new Json_Exit( array( 'success' => false, 'data' => $data ), $status );
}
function register_widget( $class ) {
	$GLOBALS['registered_widgets'][] = $class;
	return true;
}
function plugins_url( $path = '', $plugin = '' ) {
	return 'https://example.test/wp-content/plugins/taxonomy-term-widget/' . ltrim( $path, '/' );
}
function plugin_basename( $file ) {
	return basename( $file );
}
function load_plugin_textdomain( $domain, $deprecated = false, $path = false ) {
	$GLOBALS['textdomain_loads'][] = array( $domain, $path );
	return true;
}
function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}
function wp_register_script( $handle, $src, $deps = array(), $ver = false, $footer = false ) {
	$GLOBALS['registered_scripts'][ $handle ] = compact( 'src', 'deps', 'ver', 'footer' );
	return true;
}
function wp_localize_script( $handle, $object_name, $l10n ) {
	$GLOBALS['localized'][ $handle ] = array( 'name' => $object_name, 'data' => $l10n );
	return true;
}
function wp_enqueue_script( $handle ) {
	$GLOBALS['enqueued'][] = $handle;
	return true;
}
function wp_dropdown_categories( $args ) {
	$GLOBALS['last_dropdown_args'] = $args;
	echo '<select id="' . esc_attr( $args['id'] ) . '" class="' . esc_attr( $args['class'] ) . '">stub</select>';
}
function wp_list_categories( $args ) {
	$GLOBALS['last_list_args'] = $args;
	echo '<li class="cat-item">stub</li>';
}

$root = dirname( __DIR__ );
require $root . '/taxonomy-term-widget.php';

$failures = array();
$checks   = 0;
function check( $cond, $label ) {
	global $failures, $checks;
	$checks++;
	if ( ! $cond ) {
		$failures[] = $label;
		echo "FAIL: $label\n";
	}
}
function run_case( $label, $fn ) {
	try {
		$fn();
	} catch ( Throwable $e ) {
		check( false, "$label threw " . get_class( $e ) . ': ' . $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine() );
	}
}
function fire_hook( $hook ) {
	foreach ( $GLOBALS['hooks'][ $hook ] ?? array() as $cb ) {
		if ( is_string( $cb ) ) {
			call_user_func( $cb );
		}
	}
}

// --- Hook registration hygiene ---
run_case(
	'hooks',
	function () {
		check( isset( $GLOBALS['hooks']['widgets_init'] ) && 1 === count( $GLOBALS['hooks']['widgets_init'] ), 'hooks: widgets_init registered once' );
		check( ! isset( $GLOBALS['hooks']['wp_footer'] ), 'hooks: no wp_footer registration (spurious register_widget removed)' );
		check( isset( $GLOBALS['hooks']['plugins_loaded'] ), 'hooks: textdomain loads on plugins_loaded' );
		check( isset( $GLOBALS['hooks']['wp_enqueue_scripts'] ), 'hooks: assets register on wp_enqueue_scripts' );
		check( isset( $GLOBALS['hooks']['wp_ajax_coder_taxonomy_term_widget_ajax'] ), 'hooks: ajax (priv) registered' );
		check( isset( $GLOBALS['hooks']['wp_ajax_nopriv_coder_taxonomy_term_widget_ajax'] ), 'hooks: ajax (nopriv) registered' );

		fire_hook( 'widgets_init' );
		check( array( 'Coder_Taxonomy_Term' ) === $GLOBALS['registered_widgets'], 'widgets_init: widget registered exactly once with proper class case' );

		fire_hook( 'plugins_loaded' );
		check( isset( $GLOBALS['textdomain_loads'][0] ) && 'taxonomy-term-widget' === $GLOBALS['textdomain_loads'][0][0], 'textdomain: domain loaded' );
		check( false !== strpos( $GLOBALS['textdomain_loads'][0][1], '/languages' ), 'textdomain: languages path' );

		fire_hook( 'wp_enqueue_scripts' );
		$script = $GLOBALS['registered_scripts']['taxonomy-term-widget'] ?? null;
		check( null !== $script, 'assets: script registered' );
		check( false !== strpos( $script['src'], 'assets/js/taxonomy-term-widget.js' ), 'assets: external js file' );
		check( array( 'jquery' ) === $script['deps'], 'assets: jquery dependency declared' );
		check( true === $script['footer'], 'assets: registered for footer' );
		check( '2.3.7' === $script['ver'], 'assets: version is plugin version' );
		$loc = $GLOBALS['localized']['taxonomy-term-widget'] ?? null;
		check( null !== $loc && 'taxonomyTermWidgetAjax' === $loc['name'], 'assets: ajax object localized' );
		check( false !== strpos( $loc['data']['ajaxurl'], 'admin-ajax.php' ), 'assets: ajaxurl localized (not a frontend global)' );
	}
);

// --- normalize_instance ---
run_case(
	'normalize',
	function () {
		$w    = new Coder_Taxonomy_Term();
		$meth = new ReflectionMethod( $w, 'normalize_instance' );
		$meth->setAccessible( true );
		$norm = function ( $in ) use ( $meth, $w ) {
			return $meth->invoke( $w, $in );
		};

		$d = $norm( array() );
		check( 'category' === $d['taxonomy'] && 'NAME' === $d['tax_orderby'] && 'ASC' === $d['tax_order'] && 0 === $d['child_of'] && '' === $d['tax_exclude'], 'normalize: empty -> sane defaults' );

		$d = $norm( 'garbage-string' );
		check( 'category' === $d['taxonomy'], 'normalize: non-array -> defaults' );

		$d = $norm( array( 'title' => 'Legacy partial' ) );
		check( 'Legacy partial' === $d['title'] && 'category' === $d['taxonomy'], 'normalize: legacy partial fills defaults' );

		check( 'category' === $norm( array( 'taxonomy' => 'no-such-tax' ) )['taxonomy'], 'normalize: bogus taxonomy -> category' );
		check( 'category' === $norm( array( 'taxonomy' => 'post_format' ) )['taxonomy'], 'normalize: post_format excluded -> category' );
		check( 'category' === $norm( array( 'taxonomy' => 'secret_tax' ) )['taxonomy'], 'normalize: non-public taxonomy -> category' );
		check( 'recipe_cat' === $norm( array( 'taxonomy' => 'recipe_cat' ) )['taxonomy'], 'normalize: public custom taxonomy kept' );
		check( 'category' === $norm( array( 'taxonomy' => array( 'x' ) ) )['taxonomy'], 'normalize: array taxonomy -> category (no TypeError)' );

		check( 'NAME' === $norm( array( 'tax_orderby' => 'bogus' ) )['tax_orderby'], 'normalize: bogus orderby -> NAME' );
		check( 'SLUG' === $norm( array( 'tax_orderby' => 'slug' ) )['tax_orderby'], 'normalize: lowercase orderby upper-cased and kept' );
		check( 'ASC' === $norm( array( 'tax_order' => 'sideways' ) )['tax_order'], 'normalize: bogus order -> ASC' );
		check( 'DESC' === $norm( array( 'tax_order' => 'desc' ) )['tax_order'], 'normalize: desc -> DESC' );

		check( 12 === $norm( array( 'child_of' => '12' ) )['child_of'], 'normalize: child_of int cast' );
		check( 5 === $norm( array( 'child_of' => -5 ) )['child_of'], 'normalize: child_of absint' );
		check( 0 === $norm( array( 'child_of' => 'abc' ) )['child_of'], 'normalize: child_of garbage -> 0' );
		check( 0 === $norm( array( 'child_of' => array( 1 ) ) )['child_of'], 'normalize: child_of array -> 0' );

		check( '3,1,2' === $norm( array( 'tax_exclude' => '3,1,3,x, 2 ,0,-4' ) )['tax_exclude'], 'normalize: exclude deduped int string' );
		check( '' === $norm( array( 'tax_exclude' => array( 1, 2 ) ) )['tax_exclude'], 'normalize: exclude array -> empty string (stored shape kept)' );

		check( '1' === $norm( array( 'tax_is_show_posts_count' => '1' ) )['tax_is_show_posts_count'], 'normalize: checkbox 1 kept' );
		check( '' === $norm( array( 'tax_is_show_posts_count' => '0' ) )['tax_is_show_posts_count'], 'normalize: checkbox 0 -> empty' );
		check( '' === $norm( array( 'tax_is_show_posts_count' => '' ) )['tax_is_show_posts_count'], 'normalize: checkbox empty kept' );

		check( '' === $norm( array( 'title' => array( 'x' ) ) )['title'], 'normalize: array title -> empty (no warnings)' );
		check( 'Hi there' === $norm( array( 'title' => '<b>Hi</b> there' ) )['title'], 'normalize: title tags stripped' );
	}
);

// --- update() ---
run_case(
	'update',
	function () {
		$w = new Coder_Taxonomy_Term();
		$out = $w->update(
			array(
				'title'                   => ' <b>Hi</b> ',
				'taxonomy'                => 'no-such-tax',
				'tax_is_display_dropdown' => '1',
				'tax_is_show_posts_count' => '1',
				'tax_order'               => 'down',
				'tax_orderby'             => 'count',
				'child_of'                => '7',
				'tax_exclude'             => '2,2,9',
				'tax_firstoption'         => ' Pick ',
			),
			array()
		);
		check( 'Hi' === $out['title'], 'update: title sanitized' );
		check( 'category' === $out['taxonomy'], 'update: bogus taxonomy normalized at save' );
		check( 'COUNT' === $out['tax_orderby'] && 'ASC' === $out['tax_order'], 'update: orderby/order allowlisted at save' );
		check( 7 === $out['child_of'], 'update: child_of stored as int' );
		check( '2,9' === $out['tax_exclude'], 'update: exclude stored as deduped string' );
		check( '' === $out['tax_is_show_hierarchy'], 'update: absent checkbox stored empty' );
	}
);

// --- form() ---
run_case(
	'form',
	function () {
		$w = new Coder_Taxonomy_Term();
		ob_start();
		$w->form( array( 'title' => 'Legacy partial' ) );
		$html = ob_get_clean();
		check( false !== strpos( $html, 'Legacy partial' ), 'form: legacy partial renders title without warnings' );
		check( substr_count( $html, 'value="category" selected="selected"' ) === 1, 'form: category selected by default for legacy instance' );
		check( false === strpos( $html, '<option value="category" id=' ), 'form: no duplicate id attributes on options' );
		check( false !== strpos( $html, 'value="NAME" selected="selected"' ), 'form: NAME selected by default' );

		ob_start();
		$w->form( array( 'taxonomy' => 'post_tag', 'tax_is_display_dropdown' => '1', 'tax_order' => 'DESC' ) );
		$html = ob_get_clean();
		check( false !== strpos( $html, 'value="post_tag" selected="selected"' ), 'form: saved taxonomy selected' );
		check( false !== strpos( $html, 'checked="checked"' ), 'form: saved checkbox checked' );
		check( false !== strpos( $html, 'value="DESC" selected="selected"' ), 'form: saved order selected' );
	}
);

// --- widget() ---
run_case(
	'widget',
	function () {
		$w = new Coder_Taxonomy_Term();
		$args = array( 'before_widget' => '<div>', 'after_widget' => '</div>', 'before_title' => '<h2>', 'after_title' => '</h2>', 'widget_id' => 'taxonomy-term-widget-7' );

		// Legacy partial instance in list mode: no warnings, category fallback.
		$GLOBALS['last_list_args'] = null;
		ob_start();
		$w->widget( $args, array( 'title' => 'Legacy' ) );
		$out = ob_get_clean();
		$la = $GLOBALS['last_list_args'];
		check( null !== $la && 'category' === $la['taxonomy'], 'widget list: legacy falls back to category' );
		check( 'NAME' === $la['orderby'] && 'ASC' === $la['order'] && 0 === $la['show_count'] && 0 === $la['hide_empty'], 'widget list: normalized args' );
		check( isset( $GLOBALS['last_title_filter_args'] ) && 4 === count( $GLOBALS['last_title_filter_args'] ), 'widget: widget_title filter gets instance + id_base (core parity)' );
		check( ! in_array( 'taxonomy-term-widget', $GLOBALS['enqueued'], true ), 'widget list: script NOT enqueued in list mode' );

		// Dropdown mode: enqueue + unique ids.
		$GLOBALS['enqueued'] = array();
		$obj = array( 'title' => 'Pick', 'taxonomy' => 'post_tag', 'tax_is_display_dropdown' => '1', 'tax_firstoption' => 'Select tag' );
		ob_start();
		$w->widget( $args, $obj );
		$out = ob_get_clean();
		check( in_array( 'taxonomy-term-widget', $GLOBALS['enqueued'], true ), 'widget dropdown: script enqueued' );
		$da = $GLOBALS['last_dropdown_args'];
		check( 'taxonomy-term-widget-7-coder-taxonomy' === $da['id'], 'widget dropdown: select id derived from widget_id' );
		check( false !== strpos( $out, 'id="taxonomy-term-widget-7-coder-taxonomy-taxonomy"' ), 'widget dropdown: hidden input id unique per widget' );
		check( false !== strpos( $out, 'value="post_tag"' ), 'widget dropdown: hidden taxonomy value present' );

		$args2 = $args;
		$args2['widget_id'] = 'taxonomy-term-widget-9';
		ob_start();
		$w->widget( $args2, $obj );
		$out2 = ob_get_clean();
		check( false !== strpos( $out2, 'id="taxonomy-term-widget-9-coder-taxonomy"' ), 'widget dropdown: second instance gets its own id' );
	}
);

// --- AJAX callback ---
run_case(
	'ajax',
	function () {
		$call = function ( $post ) {
			$_POST = $post;
			try {
				coder_taxonomy_term_widget_ajax_callback();
				return array( null, null );
			} catch ( Json_Exit $e ) {
				return array( $e->payload, $e->status );
			}
		};

		list( $p, $s ) = $call( array( 'taxonomy_term_id' => '4', 'taxonomy' => 'category' ) );
		check( 200 === $s && true === $p['success'] && 'https://example.test/category/fruits/' === $p['data'], 'ajax: valid category returns JSON url' );

		list( $p, $s ) = $call( array( 'taxonomy_term_id' => '5', 'taxonomy' => 'post_tag' ) );
		check( 200 === $s && true === $p['success'] && 'https://example.test/post_tag/alpha/' === $p['data'], 'ajax: valid tag returns JSON url' );

		$bad = array(
			'invalid id'        => array( 'taxonomy_term_id' => '9999', 'taxonomy' => 'category' ),
			'invalid taxonomy'  => array( 'taxonomy_term_id' => '4', 'taxonomy' => 'no-such' ),
			'term in wrong tax' => array( 'taxonomy_term_id' => '4', 'taxonomy' => 'post_tag' ),
			'missing both'      => array(),
			'missing taxonomy'  => array( 'taxonomy_term_id' => '4' ),
			'empty taxonomy'    => array( 'taxonomy_term_id' => '4', 'taxonomy' => '' ),
			'array taxonomy'    => array( 'taxonomy_term_id' => '4', 'taxonomy' => array( 'x' ) ),
			'array term id'     => array( 'taxonomy_term_id' => array( '4' ), 'taxonomy' => 'category' ),
			'zero term id'      => array( 'taxonomy_term_id' => '0', 'taxonomy' => 'category' ),
		);
		foreach ( $bad as $label => $post ) {
			list( $p, $s ) = $call( $post );
			check( 400 === $s && false === $p['success'], "ajax: $label -> 400 JSON error (no warnings/fatal)" );
		}
		$_POST = array();
	}
);

// --- Metadata sync ---
run_case(
	'metadata',
	function () use ( $root ) {
		$main   = file_get_contents( $root . '/taxonomy-term-widget.php' );
		$readme = file_get_contents( $root . '/readme.txt' );
		$header = preg_match( '/^Version:\s+(\S+)/m', $main, $m ) ? $m[1] : '';
		$stable = preg_match( '/^Stable tag: (.+)$/m', $readme, $m ) ? trim( $m[1] ) : '';
		$section = substr( $readme, strpos( $readme, '== Changelog ==' ) );
		$latest  = preg_match( '/^= ([0-9]+\.[0-9]+\.[0-9]+)[^\n]*=$/m', $section, $m ) ? $m[1] : '';
		check( '2.3.7' === $header, "metadata: header 2.3.7 (got $header)" );
		check( defined( 'TAXONOMY_TERM_WIDGET_VERSION' ) && '2.3.7' === TAXONOMY_TERM_WIDGET_VERSION, 'metadata: version constant matches' );
		check( $stable === $header, 'metadata: Stable tag matches header' );
		check( $latest === $header, 'metadata: newest changelog entry matches header' );
		check( preg_match( '/^Requires PHP: 7\.2$/m', $readme ) === 1, 'metadata: readme Requires PHP 7.2' );
		check( preg_match( '/^Requires at least: 6\.5$/m', $readme ) === 1, 'metadata: readme Requires at least 6.5' );
		check( preg_match( '/^Tested up to: 7\.2$/m', $readme ) === 1, 'metadata: readme Tested up to 7.2' );
		check( preg_match( '/^Requires PHP: 7\.2$/m', $main ) === 1, 'metadata: header Requires PHP 7.2' );
		check( file_exists( $root . '/LICENSE' ) && false !== strpos( file_get_contents( $root . '/LICENSE' ), 'GNU GENERAL PUBLIC LICENSE' ), 'metadata: GPLv3 LICENSE present' );
		$uninstall = file_exists( $root . '/uninstall.php' ) ? file_get_contents( $root . '/uninstall.php' ) : '';
		check( false !== strpos( $uninstall, "delete_option( 'widget_taxonomy_term_widget' )" ), 'uninstall: deletes widget option' );
		$js = file_exists( $root . '/assets/js/taxonomy-term-widget.js' ) ? file_get_contents( $root . '/assets/js/taxonomy-term-widget.js' ) : '';
		check( false !== strpos( $js, ".on( 'change', '.coder_taxonomy'" ) || false !== strpos( $js, '.on( \'change\', \'.coder_taxonomy\'' ), 'js: delegated change handler' );
		check( false !== strpos( $js, 'response.success' ), 'js: checks JSON success before redirect' );
		check( false === strpos( $js, 'console.log' ), 'js: no console.log leftovers' );
		$pot = file_exists( $root . '/languages/taxonomy-term-widget.pot' ) ? file_get_contents( $root . '/languages/taxonomy-term-widget.pot' ) : '';
		check( false !== strpos( $pot, 'Project-Id-Version: Taxonomy Term Widget 2.3.7' ), 'metadata: POT regenerated for domain + version' );
	}
);

echo "\n$checks checks, " . count( $failures ) . " failures\n";
if ( $failures ) {
	echo "FAILED:\n - " . implode( "\n - ", $failures ) . "\n";
	exit( 1 );
}
echo "ALL TESTS PASSED\n";
