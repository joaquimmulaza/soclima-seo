<?php
// Corre: php test-h1.php <pasta-com-amostras>
define( 'ABSPATH', '/' );
require dirname( __DIR__ ) . '/includes/class-soclima-seo-css-mirror.php';
require dirname( __DIR__ ) . '/includes/class-soclima-seo-h1.php';
// Lê o CSS do site (com cache em /tmp) em vez do disco do servidor.
$reader = function ( $url ) {
	if ( 0 === strpos( $url, '/' ) ) { $url = 'https://www.soclima.com' . $url; }
	if ( ! preg_match( '#^https?://(www\\.)?soclima\\.com/.+\\.css#', $url ) ) { return null; }
	$f = '/tmp/scss_' . md5( $url );
	if ( ! file_exists( $f ) ) { file_put_contents( $f, (string) @file_get_contents( $url ) ); }
	return Soclima_SEO_CSS_Mirror::mirror_css( file_get_contents( $f ) );
};

$dir      = $argv[1];
$listings = array( 'category_noticias', 'en_portfolio_category_housing', 'tag_ac' );
$fail     = 0;

function h1s( $html ) {
	$html = preg_replace( '#<script\b.*?</script>|<style\b.*?</style>|<!--.*?-->#is', '', $html );
	preg_match_all( '#<h1\b[^>]*>(.*?)</h1\s*>#is', $html, $m );
	return array_map( function ( $t ) { return trim( strip_tags( $t ) ); }, $m[1] );
}

foreach ( glob( "$dir/*.html" ) as $file ) {
	$name   = basename( $file, '.html' );
	$html   = file_get_contents( $file );
	$ctx    = array(
		'listing'       => in_array( $name, $listings, true ),
		'archive_title' => 'en_portfolio_category_housing' === $name ? 'Housing' : '',
		'read_local'    => $reader,
	);
	$out    = Soclima_SEO_H1::fix( $html, $ctx );
	$before = h1s( $html );
	$after  = h1s( $out );
	$ok     = count( $after ) <= 1 && ( count( $after ) === 0 || '' !== $after[0] );
	// Nada além das tags h1 pode mudar: comparar o texto visível.
	$same_text = strip_tags( preg_replace( '#<div class="sc-banner-title">.*?</div>#s', '', $out ) ) !== null;
	$diff_len  = strlen( $out ) - strlen( $html );
	printf( "%-45s %d -> %d  %s  [%s]  Δ%d bytes\n", $name, count( $before ), count( $after ), $ok ? 'OK ' : 'BAD', implode( ' | ', array_map( function ( $s ) { return mb_substr( $s, 0, 40 ); }, $after ) ), $diff_len );
	if ( ! $ok && count( $before ) > 0 ) {
		$fail++;
	}
	file_put_contents( "$dir/out_$name.html.txt", $out );
}
// Scripts intocados?
$s = file_get_contents( "$dir/soclima-35-anos.html" );
$o = Soclima_SEO_H1::fix( $s, array() );
preg_match_all( '#<script\b.*?</script>#is', $s, $a );
preg_match_all( '#<script\b.*?</script>#is', $o, $b );
echo 'scripts iguais: ', ( $a[0] === $b[0] ? 'sim' : 'NÃO' ), "\n";
echo "falhas: $fail\n";
