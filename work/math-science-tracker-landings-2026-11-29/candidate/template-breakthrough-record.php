<?php
/**
 * Virtual canonical record for one Breakthrough Tracker entry.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$record = $GLOBALS['kingy_breakthrough_record'] ?? null;
if ( ! is_array( $record ) ) {
	status_header( 404 );
	get_template_part( '404' );
	return;
}

$landing = kingy_breakthrough_landing( $record['record_id'] );
$show_landing = $landing && ( kingy_breakthrough_landing_ready( $record['record_id'] ) || kingy_breakthrough_landing_preview() );
get_header();
?>
<style id="kingy-breakthrough-record-css">
.kingy-breakthrough-record .content-area{max-width:1000px;overflow-wrap:anywhere}.kingy-breakthrough-record .single-head h1{max-width:1000px}.kingy-breakthrough-record .kmsbt-facts{display:grid;grid-template-columns:1fr 1fr;gap:1px;border:1px solid #d9d2c4;background:#d9d2c4;border-radius:10px;overflow:hidden}.kingy-breakthrough-record .kmsbt-facts div{padding:14px;background:#faf9f6}.kingy-breakthrough-record dt{font-weight:800}.kingy-breakthrough-record dd{margin:5px 0 0}.kingy-breakthrough-record .kmsbt-record-hero{margin:24px 0}.kingy-breakthrough-record .kmsbt-record-hero img{display:block;width:100%;height:auto;max-height:440px;object-fit:contain;background:#fff}.kingy-breakthrough-record figcaption{font-size:14px;color:#5c625b;margin-top:10px}.kingy-breakthrough-record .kmsbt-record-status{padding:18px;border-left:4px solid #9b6b20;background:#f6f2e9}.kingy-breakthrough-record .kmsbt-record-section{margin:34px 0;max-width:850px}@media(max-width:600px){.kingy-breakthrough-record .kmsbt-facts{grid-template-columns:1fr}}
</style>
<main id="main-content">
	<article class="kingy-breakthrough-record">
		<header class="single-head">
			<div class="wrap">
				<p class="tagchip">Breakthrough Tracker record</p>
				<h1><?php echo esc_html( $show_landing ? $landing['title'] : $record['title'] ); ?></h1>
				<p><?php echo esc_html( $show_landing ? $landing['description'] : $record['explicit_claim'] ); ?></p>
			</div>
		</header>
		<div class="wrap content-area">
			<p><a href="<?php echo esc_url( home_url( '/mathematics-science-breakthrough-tracker/' ) ); ?>">← Back to the filtered Breakthrough Tracker</a></p>
			<?php if ( $show_landing ) : ?>
				<p class="kmsbt-record-status"><strong>Evidence status:</strong> <?php echo esc_html( $record['status']['label'] ); ?> · <?php echo esc_html( $record['peer_review']['label'] ); ?>. <a href="<?php echo esc_url( home_url( '/mathematics-science-breakthrough-tracker/#methodology' ) ); ?>">How the evidence labels work</a>.</p>
				<?php if ( ! empty( $landing['image']['attachment_id'] ) ) : ?>
					<figure class="kmsbt-record-hero" data-kingy-record-featured-hero="theme">
						<?php echo wp_get_attachment_image( (int) $landing['image']['attachment_id'], 'full', false, array( 'alt' => $landing['image']['alt'], 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
						<figcaption><?php echo esc_html( $landing['image']['caption'] ?? '' ); ?> <a href="<?php echo esc_url( $landing['image']['credit_url'] ); ?>"><?php echo esc_html( $landing['image']['credit'] ); ?></a> <?php if ( ! empty( $landing['image']['license_url'] ) ) : ?><a href="<?php echo esc_url( $landing['image']['license_url'] ); ?>">Source license</a><?php endif; ?></figcaption>
					</figure>
				<?php endif; ?>
				<?php foreach ( $landing['sections'] as $section ) : ?>
					<section class="kmsbt-record-section"><h2><?php echo esc_html( $section['heading'] ); ?></h2><?php echo wp_kses_post( $section['html'] ); ?></section>
				<?php endforeach; ?>
				<p><small>Landing explanation reviewed <?php echo esc_html( $landing['reviewed_on'] ); ?>. The record's own last-checked date and append-only history are listed separately below.</small></p>
			<?php endif; ?>
			<dl class="kmsbt-facts">
				<div><dt>Stable ID</dt><dd><code><?php echo esc_html( $record['record_id'] ); ?></code></dd></div>
				<div><dt>Revision</dt><dd><code><?php echo esc_html( $record['revision_id'] ); ?></code></dd></div>
				<div><dt>Field</dt><dd><?php echo esc_html( $record['field']['name'] . ( $record['field']['specialty'] ? ' · ' . $record['field']['specialty'] : '' ) ); ?></dd></div>
				<div><dt>Evidence</dt><dd>Tier <?php echo esc_html( (string) $record['evidence_tier'] ); ?> · <?php echo esc_html( $record['peer_review']['label'] ); ?></dd></div>
				<div><dt>Record state</dt><dd><?php echo esc_html( ucfirst( $record['status']['state'] ) . ' · ' . $record['status']['label'] ); ?></dd></div>
				<div><dt>Last checked</dt><dd><time datetime="<?php echo esc_attr( $record['last_checked'] ); ?>"><?php echo esc_html( $record['last_checked'] ); ?></time></dd></div>
			</dl>

			<?php if ( ! $show_landing ) : ?>
			<h2>AI role</h2>
			<p><?php echo esc_html( $record['ai_role']['description'] ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $record['facts'] ) ) : ?>
				<h2>Record details</h2>
				<dl class="kmsbt-facts">
					<?php foreach ( $record['facts'] as $term => $value ) : ?>
						<div><dt><?php echo esc_html( $term ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>

			<?php if ( ! $show_landing ) : ?>
			<h2>Why it matters</h2>
			<p><?php echo esc_html( $record['why_it_matters'] ); ?></p>
			<h2>Limits</h2>
			<p><?php echo esc_html( $record['limits'] ); ?></p>
			<?php endif; ?>

			<h2>Sources</h2>
			<ol class="kmsbt-sources">
				<?php foreach ( $record['sources'] as $source ) : ?>
					<li><strong><?php echo esc_html( $source['type'] ); ?>:</strong> <a href="<?php echo esc_url( $source['url'] ); ?>" rel="noopener"><?php echo esc_html( $source['title'] ); ?></a></li>
				<?php endforeach; ?>
			</ol>

			<h2>Correction and revision history</h2>
			<ol class="kmsbt-history">
				<?php foreach ( $record['correction_history'] as $event ) : ?>
					<li><?php echo esc_html( $event['summary'] ); ?></li>
				<?php endforeach; ?>
			</ol>

			<p><strong>Machine-readable:</strong>
				<a href="<?php echo esc_url( home_url( '/mathematics-science-breakthrough-tracker/exports/v1/records.json' ) ); ?>">JSON v1</a> ·
				<a href="<?php echo esc_url( home_url( '/mathematics-science-breakthrough-tracker/exports/v1/records.csv' ) ); ?>">CSV v1</a> ·
				<a href="<?php echo esc_url( home_url( '/mathematics-science-breakthrough-tracker/schema/v1.json' ) ); ?>">Schema v1</a>
			</p>
			<p><small>The dataset's publication fields describe each stored revision. <a href="<?php echo esc_url( home_url( '/?kingy_breakthrough_export=landing-status' ) ); ?>">Live landing publication status</a> reports current indexability separately. <?php echo kingy_breakthrough_record_is_indexable( $record['record_id'] ) ? 'This reviewed landing page is indexable.' : 'This record remains noindex; the source-linked tracker hub remains the public index.'; ?></small></p>
		</div>
	</article>
</main>
<?php get_footer(); ?>
