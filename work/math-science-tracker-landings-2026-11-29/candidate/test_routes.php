<?php
/** WordPress boundary stubs: checks logic without a CMS write or network call. */
define( 'ABSPATH', '/tmp/' );
$hooks = array(); $vars = array(); $logged_in = false; $can_edit = false;
$fixture = sys_get_temp_dir() . '/kingy-tracker-route-test-' . getmypid();
mkdir( $fixture . '/data', 0700, true );
copy( __DIR__ . '/breakthrough-records-v1.json', $fixture . '/data/breakthrough-records-v1.json' );
$landings = json_decode( file_get_contents( __DIR__ . '/breakthrough-landings-v1.json' ), true );
// Exercise the unreviewed boundary regardless of the candidate's release state.
foreach ( $landings['records'] as &$initial_entry ) {
    $initial_entry['public_ready'] = false;
    $initial_entry['review']['rendered_pass'] = false;
    $initial_entry['review']['content_sha256'] = '';
}
unset( $initial_entry );
function save_landings() { global $fixture, $landings; file_put_contents( $fixture . '/data/breakthrough-landings-v1.json', json_encode( $landings ) ); }
save_landings();
register_shutdown_function( static function () use ( $fixture ) { foreach ( glob( $fixture . '/data/*' ) as $p ) { unlink( $p ); } rmdir( $fixture . '/data' ); rmdir( $fixture ); } );
function get_stylesheet_directory() { global $fixture; return $fixture; }
function add_filter( $hook, $fn, $priority = 10, $args = 1 ) { global $hooks; $hooks[$hook][$priority][] = $fn; }
function add_action( $hook, $fn, $priority = 10, $args = 1 ) { add_filter( $hook, $fn, $priority, $args ); }
function home_url( $path ) { return 'https://kingy.ai' . $path; }
function get_query_var( $name, $default = '' ) { global $vars; return $vars[$name] ?? $default; }
function sanitize_title( $s ) { return preg_replace( '/[^a-z0-9-]/', '', $s ); }
function sanitize_text_field( $s ) { return (string) $s; }
function wp_unslash( $s ) { return $s; }
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
function wp_attachment_is_image( $id ) { return in_array( $id, array( 935526, 935527, 935528 ), true ); }
function is_user_logged_in() { global $logged_in; return $logged_in; }
function current_user_can( $cap, $id ) { global $can_edit; return $can_edit && 'edit_post' === $cap && 925354 === $id; }
function wp_verify_nonce( $nonce, $action ) { return hash_equals( 'valid:' . $action, $nonce ); }
function is_page( $id ) { return false; }
function is_404() { return false; }
function esc_url( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_xml( $s ) { return htmlspecialchars( $s, ENT_XML1 | ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function wp_get_attachment_image_src( $id, $size ) { return array( 'https://kingy.ai/image-' . $id . '.png', 1200, 600, false ); }
function status_header( $s ) {}
function check( $ok, $label ) { if ( ! $ok ) { throw new RuntimeException( $label ); } }
require __DIR__ . '/breakthrough-records.php';
check( count( kingy_breakthrough_dataset()['records'] ) === 211, 'dataset row count' );
check( kingy_breakthrough_record( 'math-kakeya-three-dimensions-2025' )['revision'] === 2, 'latest scientific revision' );
check( count( array_filter( kingy_breakthrough_landing_status()['records'], static function ( $r ) { return $r['sitemap_included']; } ) ) === 0, 'unreviewed manifest fails closed' );
foreach ( $landings['records'] as &$entry ) {
	$entry['public_ready'] = true; $entry['review']['rendered_pass'] = true;
	$entry['review']['content_sha256'] = kingy_breakthrough_landing_hash( $entry );
}
unset( $entry ); save_landings();
check( count( array_filter( kingy_breakthrough_landing_status()['records'], static function ( $r ) { return $r['sitemap_included']; } ) ) === 3, 'exact three ready pages' );
$id = kingy_breakthrough_landing_ids()[0]; $vars['kingy_breakthrough_record'] = $id;
check( kingy_breakthrough_record_is_indexable( $id ), 'ready record indexable' );
check( ! kingy_breakthrough_record_is_indexable( 'unselected-record' ), 'all other records noindex' );
$landings['records'][$id]['sections'][0]['html'] .= '<p>Tamper.</p>'; save_landings();
check( ! kingy_breakthrough_landing_ready( $id ), 'content drift invalidates review' );
$landings['records'][$id]['sections'][0]['html'] = str_replace( '<p>Tamper.</p>', '', $landings['records'][$id]['sections'][0]['html'] ); save_landings();
$_GET['kingy_breakthrough_preview'] = '1'; $_GET['_wpnonce'] = 'valid:kingy-breakthrough-preview-' . $id;
check( ! kingy_breakthrough_landing_preview(), 'anonymous preview rejected' );
$logged_in = true; check( ! kingy_breakthrough_landing_preview(), 'missing capability rejected' );
$can_edit = true; check( kingy_breakthrough_landing_preview(), 'authorized ID-bound preview works' );
check( ! kingy_breakthrough_record_is_indexable( $id ), 'private preview noindex' );
$_GET['_wpnonce'] = 'valid:kingy-breakthrough-preview-other'; check( ! kingy_breakthrough_landing_preview(), 'cross-record nonce rejected' );
$_GET = array();
check( ($hooks['wpseo_robots'][10][0])( 'noindex, follow' ) === 'index, follow', 'Yoast selected robots' );
$robots = ($hooks['wp_robots'][10][0])( array( 'noindex' => true, 'nofollow' => true ) );
check( ! isset( $robots['noindex'], $robots['nofollow'] ) && ! empty( $robots['index'] ) && ! empty( $robots['follow'] ), 'core selected robots' );
check( false === ($hooks['wpseo_canonical'][10][0])( 'old-url' ), 'Yoast canonical suppressed in favor of one emitter' );
ob_start(); ($hooks['wp_head'][1][0])(); $canonical = ob_get_clean();
check( substr_count( $canonical, 'rel="canonical"' ) === 1 && str_contains( $canonical, $id ), 'one self-canonical' );
check( substr_count( ($hooks['wpseo_sitemap_index'][10][0])( '' ), '<sitemap>' ) === 1, 'one curated sitemap index entry' );
foreach ( kingy_breakthrough_landing_ids() as $selected_id ) {
	$vars['kingy_breakthrough_record'] = $selected_id;
	$entry = kingy_breakthrough_landing( $selected_id );
	ob_start(); ($hooks['wp_head'][30][0])(); $head = ob_get_clean();
	check( substr_count( $head, 'property="og:title"' ) === 1 && substr_count( $head, 'property="og:description"' ) === 1 && substr_count( $head, 'property="og:url"' ) === 1 && substr_count( $head, 'property="og:image"' ) === 1, 'four selected OG properties exactly once' );
	check( str_contains( $head, 'https://kingy.ai/image-' . $entry['image']['attachment_id'] . '.png' ) && str_contains( $head, 'property="og:image:width" content="1200"' ) && str_contains( $head, 'property="og:image:height" content="600"' ), 'exact selected image and dimensions' );
	preg_match( '~<script type="application/ld\\+json">(.*?)</script>~s', $head, $matches );
	$schema = json_decode( $matches[1], true );
	check( $schema['primaryImageOfPage']['url'] === 'https://kingy.ai/image-' . $entry['image']['attachment_id'] . '.png' && 1200 === $schema['primaryImageOfPage']['width'], 'WebPage primary image matches OG' );
}
$vars['kingy_breakthrough_record'] = 'unselected-record';
ob_start(); ($hooks['wp_head'][30][0])(); $unselected_head = ob_get_clean();
check( '' === $unselected_head, 'no social/schema overrides on unselected records' );
$vars['kingy_breakthrough_record'] = $id;
require __DIR__ . '/test_og_presenters.php';
$presenters = array( new \Yoast\WP\SEO\Presenters\Open_Graph\Title_Presenter(), new \Yoast\WP\SEO\Presenters\Open_Graph\Description_Presenter(), new \Yoast\WP\SEO\Presenters\Open_Graph\Url_Presenter(), new \Yoast\WP\SEO\Presenters\Open_Graph\Image_Presenter(), new \Yoast\WP\SEO\Presenters\Open_Graph\Locale_Presenter(), new \Yoast\WP\SEO\Presenters\Twitter\Title_Presenter() );
$remaining = ($hooks['wpseo_frontend_presenters'][10][0])( $presenters );
check( count( $remaining ) === 2 && $remaining[0] instanceof \Yoast\WP\SEO\Presenters\Open_Graph\Locale_Presenter && $remaining[1] instanceof \Yoast\WP\SEO\Presenters\Twitter\Title_Presenter, 'only owned OpenGraph presenters removed; other metadata preserved' );
$landings['records'][$id]['public_ready'] = false; save_landings();
$_GET = array( 'kingy_breakthrough_preview' => '1', '_wpnonce' => 'valid:kingy-breakthrough-preview-' . $id );
ob_start(); ($hooks['wp_head'][30][0])(); $private_head = ob_get_clean();
check( substr_count( $private_head, 'property="og:image"' ) === 1, 'authenticated unready preview has source OG image' );
$logged_in = false;
ob_start(); ($hooks['wp_head'][30][0])(); $anonymous_head = ob_get_clean();
check( '' === $anonymous_head && ($hooks['wpseo_frontend_presenters'][10][0])( $presenters ) === $presenters, 'anonymous unready request has no candidate metadata' );
$_GET = array(); $landings['records'][$id]['public_ready'] = true; save_landings();
if ( ( $argv[1] ?? '' ) === 'sitemap' ) { $vars['kingy_breakthrough_export'] = 'records-sitemap'; ($hooks['template_redirect'][0][0])(); }
echo json_encode( array( 'ok' => true, 'scope' => 'Stubbed route/robots/canonical/readiness, exact-image OG/schema, presenter deduplication and authenticated-preview boundaries; no CMS or live proof' ) ) . "\n";
