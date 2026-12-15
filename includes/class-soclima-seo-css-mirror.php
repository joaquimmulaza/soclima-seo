<?php
/**
 * Mantém o aspeto dos títulos que deixaram de ser H1.
 *
 * Um título que passa de <h1> a <h2 class="sc-was-h1"> deixa de receber as regras CSS escritas
 * para "h1" (no tema, no Elementor, no WPBakery, no CSS Adicional...). Esta classe copia cada uma
 * dessas regras para "h2.sc-was-h1" e põe a cópia logo a seguir à folha de estilos original,
 * para manter a ordem da cascata. Funciona com:
 * - <style> no HTML (cópia gerada no momento);
 * - <link rel="stylesheet"> deste site (o ficheiro é lido do disco; cópia guardada em cache
 *   até o ficheiro mudar).
 *
 * @package Soclima_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Soclima_SEO_CSS_Mirror {

	const TARGET   = 'h2.sc-was-h1';
	const MAX_FILE = 1500000; // bytes

	/**
	 * Junta as cópias ao HTML. $html é a página já corrigida (sem scripts guardados à parte).
	 *
	 * @param string   $html
	 * @param callable $read_local Devolve o CSS de um URL local ou null (para testes).
	 * @return string
	 */
	/** Um bloco <style>…</style> completo: devolve-o com a cópia das regras h1 logo a seguir. */
	public static function style_block( $block ) {
		if ( ! preg_match( '#^(<style\b[^>]*>)(.*)(</style>)$#is', $block, $m ) || false !== strpos( $m[1], 'soclima-seo' ) ) {
			return $block;
		}
		$mirror = self::mirror_css( $m[2] );
		return '' === $mirror ? $block : $block . '<style class="soclima-seo-h1-mirror">' . $mirror . '</style>';
	}

	/** <link rel="stylesheet"> locais: cópia das regras h1 logo a seguir a cada um. */
	public static function links( $html, $read_local = null ) {
		if ( null === $read_local ) {
			$read_local = array( __CLASS__, 'read_local_css' );
		}
		return preg_replace_callback(
			'#<link\b[^>]*>#i',
			function ( $m ) use ( $read_local ) {
				$tag = $m[0];
				if ( ! preg_match( '#\brel\s*=\s*["\']?[^"\'>]*stylesheet#i', $tag ) || ! preg_match( '#\bhref\s*=\s*(["\'])(.*?)\1#i', $tag, $h ) ) {
					return $tag;
				}
				$css = call_user_func( $read_local, html_entity_decode( $h[2], ENT_QUOTES ) );
				if ( null === $css || '' === $css ) {
					return $tag;
				}
				$media = '';
				if ( preg_match( '#\bmedia\s*=\s*(["\'])(.*?)\1#i', $tag, $mm ) && '' !== trim( $mm[2] ) && 'all' !== strtolower( trim( $mm[2] ) ) ) {
					$media = trim( $mm[2] );
				}
				if ( '' !== $media ) {
					$css = '@media ' . $media . '{' . $css . '}';
				}
				return $tag . '<style class="soclima-seo-h1-mirror">' . $css . '</style>';
			},
			$html
		);
	}

	/** CSS espelhado de um ficheiro local, com cache até o ficheiro mudar. */
	public static function read_local_css( $url ) {
		$path = self::url_to_path( $url );
		if ( null === $path ) {
			return null;
		}
		$mtime = @filemtime( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$size  = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $mtime || ! $size || $size > self::MAX_FILE ) {
			return null;
		}
		$key    = 'scseo_m_' . md5( $path . '|' . $mtime . '|' . SOCLIMA_SEO_VERSION . '|' . self::code_hash() );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return $cached;
		}
		$mirror = self::mirror_file( $path, 0 );
		// Um dia: os ficheiros importados (@import) podem mudar sem o principal mudar.
		set_transient( $key, $mirror, DAY_IN_SECONDS );
		return $mirror;
	}

	/** Muda quando o código deste ficheiro muda: a cache de uma versão nunca é usada por outra. */
	private static function code_hash() {
		static $hash = null;
		if ( null === $hash ) {
			$hash = (string) @md5_file( __FILE__ ); // phpcs:ignore
		}
		return $hash;
	}

	/** Espelha um ficheiro e os que ele importa (@import), pela mesma ordem da cascata. */
	private static function mirror_file( $path, $depth ) {
		if ( $depth > 3 || @filesize( $path ) > self::MAX_FILE ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return '';
		}
		$css = (string) @file_get_contents( $path ); // phpcs:ignore
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$out = '';
		if ( preg_match_all( '#@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)["\']?\s*\)?\s*([^;]*);#i', $css, $imports, PREG_SET_ORDER ) ) {
			foreach ( $imports as $imp ) {
				$target = $imp[1];
				if ( preg_match( '#^(https?:)?//#i', $target ) ) {
					$child = self::url_to_path( $target );
				} else {
					$child = realpath( dirname( $path ) . '/' . preg_replace( '#[?\#].*$#', '', $target ) );
					if ( false === $child || 0 !== strpos( $child, realpath( ABSPATH ) ) || '.css' !== strtolower( substr( $child, -4 ) ) ) {
						$child = null;
					}
				}
				if ( null === $child ) {
					continue;
				}
				$inner = self::mirror_file( $child, $depth + 1 );
				$media = trim( $imp[2] );
				if ( '' !== $inner ) {
					$out .= ( '' !== $media && 'all' !== strtolower( $media ) ) ? '@media ' . $media . '{' . $inner . '}' : $inner;
				}
			}
		}
		return $out . self::walk( $css );
	}

	private static function url_to_path( $url ) {
		$url   = preg_replace( '#[?\#].*$#', '', $url );
		$site  = wp_parse_url( home_url() );
		$parts = wp_parse_url( $url );
		if ( empty( $parts['path'] ) || '.css' !== strtolower( substr( $parts['path'], -4 ) ) ) {
			return null;
		}
		if ( ! empty( $parts['host'] ) ) {
			$a = preg_replace( '#^www\.#', '', strtolower( $parts['host'] ) );
			$b = preg_replace( '#^www\.#', '', strtolower( $site['host'] ) );
			if ( $a !== $b ) {
				return null;
			}
		}
		$rel  = ltrim( rawurldecode( $parts['path'] ), '/' );
		$base = isset( $site['path'] ) ? trim( $site['path'], '/' ) : '';
		if ( '' !== $base && 0 === strpos( $rel, $base . '/' ) ) {
			$rel = substr( $rel, strlen( $base ) + 1 );
		}
		if ( false !== strpos( $rel, '..' ) ) {
			return null;
		}
		$path = ABSPATH . $rel;
		$real = realpath( $path );
		if ( false === $real || 0 !== strpos( $real, realpath( ABSPATH ) ) ) {
			return null;
		}
		return $real;
	}

	/**
	 * Devolve só as regras que mencionam "h1", reescritas para h2.sc-was-h1 (com os @media à volta).
	 */
	public static function mirror_css( $css ) {
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		return self::walk( $css );
	}

	private static function walk( $css ) {
		$out = '';
		$len = strlen( $css );
		$i   = 0;
		while ( $i < $len ) {
			$open = strpos( $css, '{', $i );
			if ( false === $open ) {
				break;
			}
			$prelude = trim( substr( $css, $i, $open - $i ) );
			// Ignora declarações soltas (ex.: @import …; @charset …;) antes do prelúdio.
			$semi = strrpos( $prelude, ';' );
			if ( false !== $semi ) {
				$prelude = trim( substr( $prelude, $semi + 1 ) );
			}
			$close = self::matching_brace( $css, $open );
			if ( null === $close ) {
				break;
			}
			$body = substr( $css, $open + 1, $close - $open - 1 );
			$i    = $close + 1;

			if ( '' !== $prelude && '@' === $prelude[0] ) {
				if ( preg_match( '#^@(media|supports|layer|container|document)\b#i', $prelude ) && false !== stripos( $body, 'h1' ) ) {
					$inner = self::walk( $body );
					if ( '' !== $inner ) {
						$out .= $prelude . '{' . $inner . '}';
					}
				}
				continue;
			}
			if ( false === stripos( $prelude, 'h1' ) ) {
				continue;
			}
			$mirrored = self::mirror_selectors( $prelude );
			if ( '' !== $mirrored ) {
				$out .= $mirrored . '{' . $body . '}';
			}
		}
		return $out;
	}

	private static function matching_brace( $css, $open ) {
		$depth = 0;
		$len   = strlen( $css );
		$quote = '';
		for ( $j = $open; $j < $len; $j++ ) {
			$c = $css[ $j ];
			if ( '' !== $quote ) {
				if ( '\\' === $c ) {
					$j++;
				} elseif ( $c === $quote ) {
					$quote = '';
				}
				continue;
			}
			if ( '"' === $c || "'" === $c ) {
				$quote = $c;
			} elseif ( '{' === $c ) {
				$depth++;
			} elseif ( '}' === $c ) {
				$depth--;
				if ( 0 === $depth ) {
					return $j;
				}
			}
		}
		return null;
	}

	/** "a h1, .x h2, h1.foo span" → ".a h2.sc-was-h1, h2.sc-was-h1.foo span" (só os que tinham h1). */
	public static function mirror_selectors( $prelude ) {
		$parts = array();
		$buf   = '';
		$depth = 0;
		$len   = strlen( $prelude );
		for ( $k = 0; $k < $len; $k++ ) {
			$c = $prelude[ $k ];
			if ( '(' === $c || '[' === $c ) {
				$depth++;
			} elseif ( ')' === $c || ']' === $c ) {
				$depth--;
			}
			if ( ',' === $c && 0 === $depth ) {
				$parts[] = $buf;
				$buf     = '';
				continue;
			}
			$buf .= $c;
		}
		$parts[] = $buf;

		$out = array();
		foreach ( $parts as $sel ) {
			$sel = trim( $sel );
			if ( '' === $sel ) {
				continue;
			}
			// h1 como tipo de elemento: não pode vir depois de . # - _ letra : [ = " '
			$new = preg_replace( '/(?<![\w\-.#:\[="\'\\\\])h1(?![\w-])/i', self::TARGET, $sel, -1, $n );
			if ( $n > 0 && null !== $new ) {
				$out[] = $new;
			}
		}
		return implode( ',', $out );
	}
}
