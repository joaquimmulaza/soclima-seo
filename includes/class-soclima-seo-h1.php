<?php
/**
 * Um H1 por página.
 *
 * O tema Constructo escreve sempre o título num H1 dentro do banner (.page-heading),
 * mas esse banner está escondido no site (CSS Adicional: body .page-heading h1 { display:none }).
 * Além disso, o tema usa H1 nos títulos de cada cartão das listagens.
 *
 * Regras, aplicadas ao HTML final da página:
 * - Listagens (arquivos, tags, blog, portfólio, ou páginas com vários cartões .post):
 *   fica o H1 do banner (se estiver vazio, recebe o nome do arquivo); os outros H1 passam a H2.
 * - Restantes páginas (páginas, posts, obras, 404): se houver H1 no conteúdo, fica o primeiro;
 *   o H1 escondido do banner deixa de ser H1 e os restantes H1 passam a H2.
 * - Uma página sem nenhum H1 no conteúdo fica como está.
 * Os H2 novos levam a classe sc-was-h1 e recebem uma cópia de todas as regras CSS escritas para h1
 * (ver Soclima_SEO_CSS_Mirror), por isso ficam exatamente com o aspeto que tinham.
 *
 * @package Soclima_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Soclima_SEO_H1 {

	const OPTION = 'soclima_seo_h1_mode'; // off | preview | on

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'print_css' ), 99 );
	}

	public static function mode() {
		$mode = get_option( self::OPTION, 'preview' );
		return in_array( $mode, array( 'off', 'preview', 'on' ), true ) ? $mode : 'preview';
	}

	/** A correção aplica-se a este pedido? Em pré-visualização só para administradores. */
	public static function is_active() {
		$mode = self::mode();
		if ( 'on' === $mode ) {
			return true;
		}
		return 'preview' === $mode && current_user_can( 'manage_options' );
	}

	public static function start_buffer() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_customize_preview() ) {
			return;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['vc_editable'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! self::is_active() ) {
			return;
		}
		$context = array(
			'listing'       => is_archive() || is_home() || is_search(),
			'archive_title' => self::archive_title(),
		);
		ob_start(
			function ( $html ) use ( $context ) {
				return Soclima_SEO_H1::fix( $html, $context );
			}
		);
	}

	private static function archive_title() {
		if ( is_category() || is_tag() || is_tax() ) {
			return single_term_title( '', false );
		}
		if ( is_post_type_archive() ) {
			return post_type_archive_title( '', false );
		}
		return '';
	}

	/**
	 * Corrige os H1 de um documento HTML. Função pura (sem WordPress), para se poder testar.
	 *
	 * @param string $html    Página completa.
	 * @param array  $context listing (bool), archive_title (string).
	 * @return string
	 */
	public static function fix( $html, $context = array() ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<h1' ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$context  = array_merge( array( 'listing' => false, 'archive_title' => '', 'read_local' => null ), $context );
		$original = $html;

		// Guarda o que não é marcação visível (scripts, estilos, comentários): pode ter "<h1" em texto.
		$stash = array();
		$html  = preg_replace_callback(
			'#<script\b.*?</script>|<style\b.*?</style>|<textarea\b.*?</textarea>|<template\b.*?</template>|<!--.*?-->#is',
			function ( $m ) use ( &$stash ) {
				$key           = "\x02SCSEO" . count( $stash ) . "\x03";
				$stash[ $key ] = $m[0];
				return $key;
			},
			$html
		);
		if ( null === $html ) {
			return $original;
		}

		$h1_re = '#<h1\b([^>]*)>(.*?)</h1\s*>#is';
		if ( ! preg_match_all( $h1_re, $html, $all, PREG_OFFSET_CAPTURE ) ) {
			return strtr( $html, $stash );
		}

		// Onde está o H1 do banner do tema (se existir).
		$banner_pos = -1;
		if ( preg_match( '#<div\s+class=[\'"]page-heading\b[^\'"]*[\'"]\s*>\s*<div\s+class=[\'"]container[\'"]\s*>\s*(<h1\b)#i', $html, $bm, PREG_OFFSET_CAPTURE ) ) {
			$banner_pos = $bm[1][1];
		}

		// Muitos cartões do tema (<article class="post ...">) = listagem, mesmo numa página (ex.: /ennews/).
		$cards   = preg_match_all( '#<article\b[^>]*class=[\'"][^\'"]*\bpost\b#i', $html );
		$listing = $context['listing'] || $cards >= 2;

		$banner_index = -1;
		foreach ( $all[0] as $i => $found ) {
			if ( $found[1] === $banner_pos ) {
				$banner_index = $i;
			}
		}
		$content_count = count( $all[0] ) - ( $banner_index >= 0 ? 1 : 0 );
		$kept_content  = false;
		$index         = -1;

		$html = preg_replace_callback(
			$h1_re,
			function ( $m ) use ( &$kept_content, &$index, $banner_index, $listing, $content_count, $context ) {
				$index++;

				if ( $index === $banner_index ) {
					if ( $listing || $content_count < 1 ) {
						// Fica H1. Se estiver vazio numa listagem, recebe o nome do arquivo.
						if ( '' === trim( strip_tags( $m[2] ) ) && '' !== $context['archive_title'] ) {
							return '<h1' . $m[1] . '>' . htmlspecialchars( $context['archive_title'], ENT_QUOTES, 'UTF-8' ) . '</h1>';
						}
						return $m[0];
					}
					// Há um H1 visível no conteúdo: o do banner (escondido) deixa de ser H1.
					return '<div' . Soclima_SEO_H1::add_class( $m[1], 'sc-banner-title' ) . '>' . $m[2] . '</div>';
				}

				if ( ! $listing && ! $kept_content ) {
					$kept_content = true;
					return $m[0];
				}
				return '<h2' . Soclima_SEO_H1::add_class( $m[1], 'sc-was-h1' ) . '>' . $m[2] . '</h2>';
			},
			$html
		);
		if ( null === $html ) {
			return $original;
		}

		// Os títulos que passaram a H2 continuam a receber as regras CSS escritas para h1.
		if ( false !== strpos( $html, 'sc-was-h1' ) ) {
			foreach ( $stash as $key => $block ) {
				if ( 0 === stripos( $block, '<style' ) ) {
					$stash[ $key ] = Soclima_SEO_CSS_Mirror::style_block( $block );
				}
			}
			$links = Soclima_SEO_CSS_Mirror::links( $html, $context['read_local'] );
			if ( null !== $links ) {
				$html = $links;
			}
		}

		return strtr( $html, $stash );
	}

	/** Junta uma classe aos atributos de uma tag (aspas simples ou duplas). */
	public static function add_class( $attrs, $class ) {
		if ( preg_match( '#\bclass\s*=\s*(["\'])(.*?)\1#is', $attrs ) ) {
			return preg_replace( '#\bclass\s*=\s*(["\'])(.*?)\1#is', 'class=$1$2 ' . $class . '$1', $attrs, 1 );
		}
		return ' class="' . $class . '"' . rtrim( $attrs );
	}

	/** O banner do tema continua escondido depois de o seu H1 passar a div. */
	public static function print_css() {
		if ( ! self::is_active() ) {
			return;
		}
		?>
<style id="soclima-seo-h1">body .page-heading .sc-banner-title{display:none!important}</style>
		<?php
	}
}
