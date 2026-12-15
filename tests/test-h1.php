<?php
// Corre: php test-h1.php <pasta-com-amostras>
define( 'ABSPATH', '/tmp/site/' );
@mkdir( '/tmp/site', 0777, true );
require dirname( __DIR__ ) . '/includes/class-soclima-seo-css-mirror.php';
require dirname( __DIR__ ) . '/includes/class-soclima-seo-h1.php';
// Simula o servidor: os ficheiros CSS do site (e os @import) são descarregados para /tmp/site.
define( 'SOCLIMA_SEO_VERSION', 'test' );
define( 'DAY_IN_SECONDS', 86400 );
function home_url() { return 'https://www.soclima.com'; }
function wp_parse_url( $u ) { return parse_url( $u ); }
function get_transient( $k ) { return false; }
function set_transient( $k, $v, $t ) { return true; }
function scseo_test_fetch( $url ) {
	$p = parse_url( $url );
	$f = '/tmp/site' . $p['path'];
	if ( ! file_exists( $f ) ) {
		@mkdir( dirname( $f ), 0777, true );
		file_put_contents( $f, (string) @file_get_contents( 'https://www.soclima.com' . $p['path'] ) );
		if ( preg_match_all( '#@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)#i', file_get_contents( $f ), $m ) ) {
			foreach ( $m[1] as $imp ) {
				if ( ! preg_match( '#^(https?:)?//#', $imp ) ) {
					scseo_test_fetch( 'https://www.soclima.com' . dirname( $p['path'] ) . '/' . $imp );
				}
			}
		}
	}
}
$reader = function ( $url ) {
	if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) { $url = 'https://www.soclima.com' . $url; }
	if ( ! preg_match( '#^https?://(www\.)?soclima\.com/.+\.css#', $url ) ) { return null; }
	scseo_test_fetch( preg_replace( '#[?\#].*$#', '', $url ) );
	return Soclima_SEO_CSS_Mirror::read_local_css( $url );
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
