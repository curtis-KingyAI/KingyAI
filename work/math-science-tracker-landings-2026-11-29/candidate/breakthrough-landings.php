<?php
/** Curated landing overlays: independent of the append-only scientific dataset. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function kingy_breakthrough_landing_ids() {
	return array( 'math-local-smoothing-all-dimensions-openai-2026', 'cs-exponential-time-hypothesis-refutation-openai-2026', 'math-kakeya-three-dimensions-2025', 'math-cogentic-randomized-integer-factoring-2026', 'cs-strongly-polynomial-linear-programming-openai-2026', 'math-axiom-extended-riemann-hypothesis-totally-real-cm-2026', 'math-prime-gap-186-bound-2026' );
}

function kingy_breakthrough_landing( $record_id ) {
	if ( ! in_array( $record_id, kingy_breakthrough_landing_ids(), true ) ) { return null; }
	$path = get_stylesheet_directory() . '/data/breakthrough-landings-v1.json';
	$data = is_readable( $path ) ? json_decode( file_get_contents( $path ), true ) : null;
	$entry = is_array( $data ) ? ( $data['records'][ $record_id ] ?? null ) : null;
	return is_array( $entry ) ? $entry : null;
}

/** A review receipt covers the exact prose and the selected image metadata. */
function kingy_breakthrough_landing_hash( $landing ) {
	return hash( 'sha256', wp_json_encode( array(
		'title' => $landing['title'] ?? '', 'description' => $landing['description'] ?? '',
		'sections' => $landing['sections'] ?? array(), 'image' => $landing['image'] ?? array(),
	), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
}

function kingy_breakthrough_landing_ready( $record_id ) {
	$landing = kingy_breakthrough_landing( $record_id );
	if ( ! $landing || empty( $landing['public_ready'] ) || empty( $landing['review']['editorial_pass'] )
		|| empty( $landing['review']['image_pass'] ) || empty( $landing['review']['rendered_pass'] )
		|| empty( $landing['review']['receipt'] ) || empty( $landing['sections'] )
		|| count( $landing['sections'] ) < 6 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $landing['reviewed_on'] ?? '' )
		|| ! hash_equals( kingy_breakthrough_landing_hash( $landing ), (string) ( $landing['review']['content_sha256'] ?? '' ) ) ) { return false; }
	$image_id = (int) ( $landing['image']['attachment_id'] ?? 0 );
	return $image_id > 0 && wp_attachment_is_image( $image_id ) && ! empty( $landing['image']['alt'] )
		&& ! empty( $landing['image']['credit'] ) && ! empty( $landing['image']['credit_url'] );
}

/** A candidate record is visible only to an editor with a nonce bound to that ID. */
function kingy_breakthrough_landing_preview() {
	$record_id = (string) get_query_var( 'kingy_breakthrough_record', '' );
	return isset( $_GET['kingy_breakthrough_preview'] ) && '1' === (string) $_GET['kingy_breakthrough_preview']
		&& is_user_logged_in() && current_user_can( 'edit_post', 925354 )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'kingy-breakthrough-preview-' . $record_id );
}

function kingy_breakthrough_record_is_indexable( $record_id ) {
	return ! isset( $_GET['kingy_breakthrough_preview'] ) && kingy_breakthrough_landing_ready( (string) $record_id );
}

function kingy_breakthrough_landing_status() {
	$items = array();
	foreach ( kingy_breakthrough_landing_ids() as $id ) {
		$landing = kingy_breakthrough_landing( $id );
		$ready = kingy_breakthrough_landing_ready( $id );
		$items[] = array( 'record_id' => $id, 'canonical_url' => kingy_breakthrough_record_url( $id ),
			'indexability' => $ready ? 'index_follow' : 'noindex_follow', 'sitemap_included' => $ready,
			'landing_revision' => $landing['revision'] ?? null, 'reviewed_on' => $ready ? $landing['reviewed_on'] : null,
			'content_sha256' => $landing ? kingy_breakthrough_landing_hash( $landing ) : null );
	}
	return array( 'scope' => 'Live curated landing publication status. Scientific dataset publication fields remain revision snapshots; all other virtual records remain noindex_follow.', 'records' => $items );
}

add_action( 'template_redirect', static function () {
	if ( ! kingy_is_breakthrough_record_request() ) { return; }
	remove_action( 'wp_head', 'rel_canonical' );
	if ( isset( $_GET['kingy_breakthrough_preview'] ) ) {
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		if ( ! kingy_breakthrough_landing_preview() ) { status_header( 404 ); wp_die( 'Preview unavailable.', '', array( 'response' => 404 ) ); }
	} else {
		header( 'X-Robots-Tag: ' . ( kingy_breakthrough_record_is_indexable( get_query_var( 'kingy_breakthrough_record' ) ) ? 'index, follow' : 'noindex, follow' ) );
	}
}, 2 );

add_filter( 'wpseo_sitemap_index', static function ( $xml ) {
	foreach ( kingy_breakthrough_landing_ids() as $id ) {
		if ( kingy_breakthrough_landing_ready( $id ) ) {
			return $xml . '<sitemap><loc>' . esc_xml( home_url( '/?kingy_breakthrough_export=records-sitemap' ) ) . '</loc></sitemap>';
		}
	}
	return $xml;
} );

/** These virtual pages have no Yoast presentation object for their own image. */
function kingy_breakthrough_social_landing() {
	if ( ! kingy_is_breakthrough_record_request() || is_404() ) { return null; }
	$id = (string) get_query_var( 'kingy_breakthrough_record' );
	if ( ! kingy_breakthrough_landing_ready( $id ) && ! kingy_breakthrough_landing_preview() ) { return null; }
	return kingy_breakthrough_landing( $id );
}

// Own only the four missing properties; preserve Yoast locale/type/site_name.
add_filter( 'wpseo_frontend_presenters', static function ( $presenters ) {
	if ( ! kingy_breakthrough_social_landing() ) { return $presenters; }
	$owned = array( 'Title_Presenter', 'Description_Presenter', 'Url_Presenter', 'Image_Presenter' );
	return array_values( array_filter( $presenters, static function ( $presenter ) use ( $owned ) {
		if ( ! is_object( $presenter ) ) { return true; }
		$class = get_class( $presenter );
		if ( false === strpos( $class, '\\Open_Graph\\' ) ) { return true; }
		return ! in_array( substr( $class, strrpos( $class, '\\' ) + 1 ), $owned, true );
	} ) );
} );

add_action( 'wp_head', static function () {
	if ( ! kingy_is_breakthrough_record_request() || is_404() ) { return; }
	$id = (string) get_query_var( 'kingy_breakthrough_record' );
	$landing = kingy_breakthrough_landing( $id );
	if ( ! $landing || ! ( kingy_breakthrough_landing_ready( $id ) || kingy_breakthrough_landing_preview() ) ) { return; }
	$url = kingy_breakthrough_record_url( $id );
	$image = wp_get_attachment_image_src( (int) ( $landing['image']['attachment_id'] ?? 0 ), 'full' );
	foreach ( array( 'og:title' => $landing['title'], 'og:description' => $landing['description'], 'og:url' => $url ) as $property => $value ) {
		echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '">' . "\n";
	}
	if ( $image ) {
		foreach ( array( 'og:image' => $image[0], 'og:image:width' => (string) $image[1], 'og:image:height' => (string) $image[2], 'og:image:alt' => $landing['image']['alt'] ) as $property => $value ) {
			echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '">' . "\n";
		}
	}
	$schema = array( '@context' => 'https://schema.org', '@type' => 'WebPage',
		'@id' => kingy_breakthrough_record_url( $id ) . '#webpage', 'url' => kingy_breakthrough_record_url( $id ),
		'name' => $landing['title'], 'description' => $landing['description'], 'dateModified' => $landing['reviewed_on'],
		'isPartOf' => array( '@id' => home_url( '/mathematics-science-breakthrough-tracker/#dataset' ) ) );
	if ( $image ) {
		$schema['primaryImageOfPage'] = array( '@type' => 'ImageObject', '@id' => $url . '#primaryimage',
			'url' => $image[0], 'contentUrl' => $image[0], 'width' => (int) $image[1], 'height' => (int) $image[2],
			'caption' => $landing['image']['alt'] );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
}, 30 );
