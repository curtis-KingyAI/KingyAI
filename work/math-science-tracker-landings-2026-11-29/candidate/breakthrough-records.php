<?php
/**
 * Stable, citable data records behind the existing Breakthrough Tracker.
 *
 * The tracker page remains the interface owner. This file normalizes its
 * existing methodology into an append-only dataset and virtual record URLs;
 * it does not create a second CPT or publish WordPress posts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KINGY_BREAKTHROUGH_PAGE_ID        = 925350;
const KINGY_BREAKTHROUGH_SCHEMA_VERSION = '1.0.0';
const KINGY_BREAKTHROUGH_ROUTE_VERSION  = '2026-08-01-v1';

require_once __DIR__ . '/breakthrough-landings.php';

/**
 * Load and minimally validate the immutable dataset file.
 *
 * @return array<string,mixed>
 */
function kingy_breakthrough_dataset() {
	static $dataset = null;

	if ( null !== $dataset ) {
		return $dataset;
	}

	$path = get_stylesheet_directory() . '/data/breakthrough-records-v1.json';
	$raw  = is_readable( $path ) ? file_get_contents( $path ) : false;
	$data = is_string( $raw ) ? json_decode( $raw, true ) : null;

	if (
		! is_array( $data )
		|| KINGY_BREAKTHROUGH_SCHEMA_VERSION !== ( $data['schema_version'] ?? '' )
		|| empty( $data['records'] )
		|| ! is_array( $data['records'] )
	) {
		$dataset = array( 'records' => array() );
		return $dataset;
	}

	$dataset = $data;
	return $dataset;
}

/**
 * Resolve the newest non-superseded revision for one stable record ID.
 *
 * @param string $record_id Stable record ID.
 * @return array<string,mixed>|null
 */
function kingy_breakthrough_record( $record_id ) {
	$record_id = sanitize_title( (string) $record_id );
	$matches   = array();

	foreach ( kingy_breakthrough_dataset()['records'] as $record ) {
		if ( $record_id !== ( $record['record_id'] ?? '' ) ) {
			continue;
		}
		$matches[] = $record;
	}

	if ( empty( $matches ) ) {
		return null;
	}

	usort(
		$matches,
		static function ( $left, $right ) {
			return (int) ( $right['revision'] ?? 0 ) <=> (int) ( $left['revision'] ?? 0 );
		}
	);

	foreach ( $matches as $record ) {
		if ( empty( $record['status']['superseded'] ) ) {
			return $record;
		}
	}

	return $matches[0];
}

/**
 * Canonical URL for a stable record ID.
 */
function kingy_breakthrough_record_url( $record_id ) {
	return home_url( '/mathematics-science-breakthrough-tracker/records/' . sanitize_title( (string) $record_id ) . '/' );
}

add_action(
	'init',
	static function () {
		add_rewrite_tag( '%kingy_breakthrough_record%', '([^&]+)' );
		add_rewrite_tag( '%kingy_breakthrough_export%', '([^&]+)' );
		add_rewrite_rule(
			'^mathematics-science-breakthrough-tracker/records/([^/]+)/?$',
			'index.php?kingy_breakthrough_record=$matches[1]',
			'top'
		);
		add_rewrite_rule(
			'^mathematics-science-breakthrough-tracker/exports/v1/records\.json$',
			'index.php?kingy_breakthrough_export=records-json',
			'top'
		);
		add_rewrite_rule(
			'^mathematics-science-breakthrough-tracker/exports/v1/records\.csv$',
			'index.php?kingy_breakthrough_export=records-csv',
			'top'
		);
		add_rewrite_rule(
			'^mathematics-science-breakthrough-tracker/schema/v1\.json$',
			'index.php?kingy_breakthrough_export=schema-json',
			'top'
		);

		if ( KINGY_BREAKTHROUGH_ROUTE_VERSION !== get_option( 'kingy_breakthrough_route_version', '' ) ) {
			flush_rewrite_rules( false );
			update_option( 'kingy_breakthrough_route_version', KINGY_BREAKTHROUGH_ROUTE_VERSION, false );
		}
	},
	20
);

/**
 * Whether the request is for one virtual canonical record.
 */
function kingy_is_breakthrough_record_request() {
	return '' !== (string) get_query_var( 'kingy_breakthrough_record', '' );
}

add_filter(
	'pre_handle_404',
	static function ( $preempt, $query ) {
		if ( ! kingy_is_breakthrough_record_request() ) {
			return $preempt;
		}

		$record = kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) );
		if ( ! $record ) {
			return $preempt;
		}

		if ( is_object( $query ) ) {
			$query->is_404 = false;
		}
		status_header( 200 );
		return true;
	},
	10,
	2
);

add_filter(
	'template_include',
	static function ( $template ) {
		if ( ! kingy_is_breakthrough_record_request() || is_404() ) {
			return $template;
		}

		$record = kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) );
		$path   = get_stylesheet_directory() . '/template-breakthrough-record.php';
		if ( ! $record || ! is_readable( $path ) ) {
			return $template;
		}

		$GLOBALS['kingy_breakthrough_record'] = $record;
		return $path;
	},
	999
);

add_filter(
	'redirect_canonical',
	static function ( $redirect_url ) {
		return kingy_is_breakthrough_record_request() ? false : $redirect_url;
	}
);

/**
 * Fail closed for unknown stable IDs before the normal template is selected.
 */
add_action(
	'template_redirect',
	static function () {
		if ( ! kingy_is_breakthrough_record_request() ) {
			return;
		}

		if ( kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) ) ) {
			return;
		}

		global $wp_query;
		if ( is_object( $wp_query ) && method_exists( $wp_query, 'set_404' ) ) {
			$wp_query->set_404();
		} elseif ( is_object( $wp_query ) ) {
			$wp_query->is_404 = true;
		}
		status_header( 404 );
		nocache_headers();
	},
	1
);

/**
 * Yoast has no indexable object for virtual records, so emit one self-canonical.
 */
add_action(
	'wp_head',
	static function () {
		if ( ! kingy_is_breakthrough_record_request() || is_404() ) {
			return;
		}

		$record = kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) );
		if ( $record ) {
			echo '<link rel="canonical" href="' . esc_url( kingy_breakthrough_record_url( $record['record_id'] ) ) . '">' . "\n";
		}
	},
	1
);

/**
 * Serve a versioned data or schema export and stop template rendering.
 */
add_action(
	'template_redirect',
	static function () {
		$export = (string) get_query_var( 'kingy_breakthrough_export', '' );
		if ( '' === $export ) {
			return;
		}

		$dataset = kingy_breakthrough_dataset();
		if ( 'landing-status' === $export ) {
			status_header( 200 );
			header( 'Content-Type: application/json; charset=UTF-8' );
			header( 'X-Robots-Tag: noindex, follow' );
			header( 'Cache-Control: public, max-age=300' );
			echo wp_json_encode( kingy_breakthrough_landing_status(), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
			exit;
		}
		if ( 'records-sitemap' === $export ) {
			status_header( 200 );
			header( 'Content-Type: application/xml; charset=UTF-8' );
			echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
			echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
			foreach ( kingy_breakthrough_landing_status()['records'] as $item ) {
				if ( 'index_follow' === $item['indexability'] ) {
					echo '<url><loc>' . esc_xml( $item['canonical_url'] ) . '</loc><lastmod>' . esc_xml( $item['reviewed_on'] ) . '</lastmod></url>';
				}
			}
			echo '</urlset>';
			exit;
		}
		$schema  = get_stylesheet_directory() . '/data/breakthrough-record-schema-v1.json';
		$flags   = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;

		status_header( 200 );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Cache-Control: public, max-age=300, s-maxage=300' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, follow' );

		if ( 'records-json' === $export ) {
			header( 'Content-Type: application/json; charset=UTF-8' );
			header( 'Content-Disposition: inline; filename="kingy-breakthrough-records-v1.json"' );
			echo wp_json_encode( $dataset, $flags ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}

		if ( 'schema-json' === $export && is_readable( $schema ) ) {
			header( 'Content-Type: application/schema+json; charset=UTF-8' );
			header( 'Content-Disposition: inline; filename="kingy-breakthrough-record-schema-v1.json"' );
			echo (string) file_get_contents( $schema ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}

		if ( 'records-csv' === $export ) {
			header( 'Content-Type: text/csv; charset=UTF-8' );
			header( 'Content-Disposition: attachment; filename="kingy-breakthrough-records-v1.csv"' );
			$output  = fopen( 'php://output', 'w' );
			$headers = array(
				'record_id', 'revision_id', 'revision', 'canonical_url', 'title', 'explicit_claim',
				'field', 'specialty', 'ai_substantive', 'ai_role', 'evidence_tier', 'peer_reviewed',
				'methodology_status', 'record_state', 'provisional', 'disputed', 'corrected',
				'superseded', 'supersedes_revision_id', 'superseded_by_revision_id', 'last_checked',
				'why_it_matters', 'limits', 'sources_json', 'correction_history_json',
				'completeness_gate', 'indexability', 'content_sha256',
			);
			fputcsv( $output, $headers );

			foreach ( $dataset['records'] as $record ) {
				fputcsv(
					$output,
					array(
						$record['record_id'],
						$record['revision_id'],
						$record['revision'],
						$record['canonical_url'],
						$record['title'],
						$record['explicit_claim'],
						$record['field']['name'],
						$record['field']['specialty'],
						$record['ai_role']['substantive'] ? 'true' : 'false',
						$record['ai_role']['description'],
						$record['evidence_tier'],
						$record['peer_review']['peer_reviewed'] ? 'true' : 'false',
						$record['status']['methodology_status'],
						$record['status']['state'],
						$record['status']['provisional'] ? 'true' : 'false',
						$record['status']['disputed'] ? 'true' : 'false',
						$record['status']['corrected'] ? 'true' : 'false',
						$record['status']['superseded'] ? 'true' : 'false',
						$record['supersedes_revision_id'],
						$record['superseded_by_revision_id'],
						$record['last_checked'],
						$record['why_it_matters'],
						$record['limits'],
						wp_json_encode( $record['sources'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
						wp_json_encode( $record['correction_history'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
						$record['publication']['completeness_gate'],
						$record['publication']['indexability'],
						$record['content_sha256'],
					)
				);
			}
			fclose( $output );
			exit;
		}

		status_header( 404 );
		exit;
	},
	0
);

/**
 * Render one normalized record as a tracker card.
 *
 * @param array<string,mixed> $record Record revision.
 * @return string
 */
function kingy_breakthrough_render_card( $record ) {
	$status_class = sanitize_html_class( 'kmsbt-status-' . ( $record['status']['methodology_status'] ?? '' ) );
	$url          = kingy_breakthrough_record_url( $record['record_id'] );

	ob_start();
	?>
	<article class="kmsbt-entry" data-ai="<?php echo $record['ai_role']['substantive'] ? 'yes' : 'no'; ?>" data-peer="<?php echo $record['peer_review']['peer_reviewed'] ? 'yes' : 'no'; ?>" data-section="<?php echo esc_attr( $record['field']['tracker_section'] ); ?>" data-status="<?php echo esc_attr( $record['status']['methodology_status'] ); ?>" data-tier="<?php echo esc_attr( (string) $record['evidence_tier'] ); ?>" data-year="<?php echo esc_attr( (string) $record['year'] ); ?>" id="<?php echo esc_attr( $record['record_id'] ); ?>">
		<div class="kmsbt-entry-topline">
			<span class="kmsbt-field"><?php echo esc_html( $record['field']['name'] . ( $record['field']['specialty'] ? ' · ' . $record['field']['specialty'] : '' ) ); ?></span>
			<time datetime="<?php echo esc_attr( $record['last_checked'] ); ?>">Checked <?php echo esc_html( $record['last_checked'] ); ?></time>
		</div>
		<h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $record['title'] ); ?></a></h3>
		<div aria-label="Verification labels" class="kmsbt-badges">
			<span class="kmsbt-badge <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $record['status']['label'] ); ?></span>
			<span class="kmsbt-badge">Evidence tier <?php echo esc_html( (string) $record['evidence_tier'] ); ?></span>
			<span class="kmsbt-badge"><?php echo esc_html( $record['peer_review']['label'] ); ?></span>
			<span class="kmsbt-badge"><?php echo esc_html( $record['ai_role']['label'] ); ?></span>
		</div>
		<p class="kmsbt-summary"><?php echo esc_html( $record['explicit_claim'] ); ?></p>
		<dl class="kmsbt-facts">
			<?php foreach ( $record['facts'] as $term => $value ) : ?>
				<div><dt><?php echo esc_html( $term ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
		<p><strong>Why it matters:</strong> <?php echo esc_html( $record['why_it_matters'] ); ?></p>
		<p class="kmsbt-caveat"><strong>Limits:</strong> <?php echo esc_html( $record['limits'] ); ?></p>
		<details>
			<summary>Sources and record details</summary>
			<div class="kmsbt-details-body">
				<p><strong>Stable ID:</strong> <code><?php echo esc_html( $record['record_id'] ); ?></code> · <a href="<?php echo esc_url( $url ); ?>">Permanent record URL</a></p>
				<ul class="kmsbt-sources">
					<?php foreach ( $record['sources'] as $source ) : ?>
						<li><span class="kmsbt-source-type"><?php echo esc_html( $source['type'] ); ?></span> <a href="<?php echo esc_url( $source['url'] ); ?>" rel="noopener"><?php echo esc_html( $source['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
				<p><strong>AI involvement:</strong> <?php echo esc_html( $record['ai_role']['description'] ); ?></p>
				<p class="kmsbt-history-heading"><strong>Change history</strong></p>
				<ul class="kmsbt-history">
					<?php foreach ( $record['correction_history'] as $event ) : ?>
						<li><?php echo esc_html( $event['summary'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</details>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * Make the current tracker interface a filtered view over the canonical data.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_page( array( KINGY_BREAKTHROUGH_PAGE_ID, 925354 ) ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$records = array();
		foreach ( kingy_breakthrough_dataset()['records'] as $record ) {
			if ( empty( $record['status']['superseded'] ) ) {
				$records[ $record['record_id'] ] = $record;
			}
		}

		$replaced = 0;
		$filtered = preg_replace_callback(
			'~<article\s+class="kmsbt-entry"[^>]*\bid="([^"]+)"[^>]*>.*?</article>~s',
			static function ( $matches ) use ( $records, &$replaced ) {
				$record_id = sanitize_title( $matches[1] );
				if ( ! isset( $records[ $record_id ] ) ) {
					return $matches[0];
				}
				++$replaced;
				return kingy_breakthrough_render_card( $records[ $record_id ] );
			},
			$content
		);

		if ( ! is_string( $filtered ) || $replaced !== count( $records ) ) {
			return $content;
		}

		foreach ( $records as $record_id => $record ) {
			$filtered = str_replace(
				array( 'href="#' . $record_id . '"', home_url( '/mathematics-science-breakthrough-tracker/#' . $record_id ) ),
				array( 'href="' . esc_url( kingy_breakthrough_record_url( $record_id ) ) . '"', esc_url( kingy_breakthrough_record_url( $record_id ) ) ),
				$filtered
			);
		}

		return $filtered;
	},
	20
);

add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( kingy_is_breakthrough_record_request() ) {
			$record = kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) );
			if ( $record ) {
				$landing = kingy_breakthrough_landing( $record['record_id'] );
				$parts['title'] = $landing && ( kingy_breakthrough_landing_ready( $record['record_id'] ) || kingy_breakthrough_landing_preview() ) ? $landing['title'] : $record['title'];
			}
		}
		return $parts;
	}
);

add_filter(
	'wpseo_canonical',
	static function ( $canonical ) {
		if ( kingy_is_breakthrough_record_request() ) {
			// The priority-1 wp_head handler emits the single virtual-record canonical.
			return false;
		}
		return $canonical;
	}
);

add_filter(
	'wpseo_robots',
	static function ( $robots ) {
		if ( kingy_is_breakthrough_record_request() ) {
			return kingy_breakthrough_record_is_indexable( get_query_var( 'kingy_breakthrough_record' ) ) ? 'index, follow' : 'noindex, follow';
		}
		return $robots;
	}
);

add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( kingy_is_breakthrough_record_request() ) {
			unset( $robots['index'], $robots['nofollow'] );
			if ( kingy_breakthrough_record_is_indexable( get_query_var( 'kingy_breakthrough_record' ) ) ) {
				unset( $robots['noindex'] );
				$robots['index'] = true;
			} else {
				$robots['noindex'] = true;
			}
			$robots['follow']  = true;
		}
		return $robots;
	}
);

add_filter(
	'wpseo_title',
	static function ( $title ) {
		if ( is_page( KINGY_BREAKTHROUGH_PAGE_ID ) ) {
			return 'Math & Science Breakthroughs 2026: Proofs, AI Claims & Updates';
		}
		if ( kingy_is_breakthrough_record_request() ) {
			$record = kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) );
			$landing = $record ? kingy_breakthrough_landing( $record['record_id'] ) : null;
			if ( $landing && ( kingy_breakthrough_landing_ready( $record['record_id'] ) || kingy_breakthrough_landing_preview() ) ) { return $landing['title'] . ' | Kingy AI'; }
			return $record ? $record['title'] . ' | Kingy AI' : $title;
		}
		return $title;
	}
);

add_filter(
	'wpseo_metadesc',
	static function ( $description ) {
		if ( is_page( KINGY_BREAKTHROUGH_PAGE_ID ) ) {
			return 'Track math and science breakthroughs in 2026: proof claims, AI contributions, independent checks, peer review and corrections, with sources and updates.';
		}
		if ( kingy_is_breakthrough_record_request() ) {
			$record = kingy_breakthrough_record( get_query_var( 'kingy_breakthrough_record' ) );
			$landing = $record ? kingy_breakthrough_landing( $record['record_id'] ) : null;
			if ( $landing && ( kingy_breakthrough_landing_ready( $record['record_id'] ) || kingy_breakthrough_landing_preview() ) ) { return $landing['description']; }
			return $record ? wp_trim_words( $record['explicit_claim'], 32, '…' ) : $description;
		}
		return $description;
	}
);
