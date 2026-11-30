<?php
/** Temporary MU loader. Candidate code and JSON must live outside public_html. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp', static function () {
	if ( ! isset( $_GET['kingy_seo_preview'] ) ) { return; }
	$id = (string) get_query_var( 'kingy_breakthrough_record', '' );
	$ids = array( 'math-local-smoothing-all-dimensions-openai-2026', 'cs-exponential-time-hypothesis-refutation-openai-2026', 'math-kakeya-three-dimensions-2025' );
	$record_request = in_array( $id, $ids, true );
	$action = $record_request ? 'kingy-breakthrough-preview-' . $id : 'kingy-tracker-seo-preview';
	if ( '1' !== (string) $_GET['kingy_seo_preview'] || ( ! $record_request && ! is_page( 925354 ) )
		|| ! is_user_logged_in() || ! current_user_can( 'edit_post', 925354 )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), $action ) ) {
		status_header( 404 ); nocache_headers(); wp_die( 'Preview unavailable.', '', array( 'response' => 404 ) );
	}
	$private = '/home/r8hacna/kingy-editorial-maintenance/tracker-seo-preview-2026-10-26';
	if ( ! is_readable( $private . '/breakthrough-records.php' ) ) {
		status_header( 404 ); wp_die( 'Preview unavailable.', '', array( 'response' => 404 ) );
	}
	// Remove only the corresponding live module callbacks for this private request.
	global $wp_filter;
	foreach ( $wp_filter as $hook => $object ) {
		foreach ( $object->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $item ) {
				$callback = $item['function'];
				if ( ! is_string( $callback ) && ! $callback instanceof Closure ) { continue; }
				try { $reflection = new ReflectionFunction( $callback ); } catch ( ReflectionException $error ) { continue; }
				$file = $reflection->getFileName();
				if ( $file && in_array( basename( $file ), array( 'breakthrough-records.php', 'kingy-breakthrough-watch.php' ), true )
					&& 0 !== strpos( $file, $private . '/' ) ) { remove_filter( $hook, $callback, $priority ); }
			}
		}
	}
	if ( $record_request ) { $_GET['kingy_breakthrough_preview'] = '1'; }
	nocache_headers(); header( 'X-Robots-Tag: noindex, nofollow' );
	require_once $private . '/breakthrough-records.php';
	require_once $private . '/kingy-breakthrough-watch.php';
	if ( ! $record_request ) {
		add_filter( 'template_include', static function () use ( $private ) { return $private . '/page-kingy-tracker-preview.php'; }, 1000 );
	}
}, 1 );
