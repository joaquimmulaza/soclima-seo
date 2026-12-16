<?php
/**
 * Redirecionamentos 301 de conteúdos duplicados para a versão que fica.
 *
 * Lista aprovada em Dez 2026 (doc "SEO – Artigos duplicados no soclima.com").
 * Para desfazer um redirecionamento, tira-se a linha da lista e publica-se uma versão nova.
 * Modo próprio (Ferramentas → Soclima SEO): Desligado, Pré-visualização (só administradores) ou Ligado.
 *
 * @package Soclima_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Soclima_SEO_Redirects {

	const OPTION = 'soclima_seo_redirects_mode'; // off | preview | on

	/** Caminho antigo => caminho de destino (ambos com / no fim). */
	public static function map() {
		return array(
			// Artigos do blog duplicados.
			'/bai-tower/'                               => '/torre-bai-soclima-datacenter-solutions/',
			'/torre-bai-soclima-datacenter-solutions2/' => '/torre-bai-soclima-datacenter-solutions/',
			'/seminario-tecnico-sobre-o-produto-vrf-toshiba-smms-e-2/' => '/seminario-tecnico-sobre-o-produto-vrf-toshiba-smms-e/',
			'/soclima-participa-no-encontro-anual-de-distribuidores-e-joint-ventures-carrier-2/' => '/soclima-participa-no-encontro-anual-de-distribuidores-e-joint-ventures-carrier/',
			// Páginas antigas que repetem outras.
			'/toshiba-2/'                               => '/toshiba/',
			'/about-us/'                                => '/en/about-us/',
			'/our-commitment/'                          => '/en/our-commitment/',
			'/soclima-instalation/'                     => '/en/soclima-installation/',
			'/contact-us/'                              => '/en/contacts/',
			'/ennews/'                                  => '/en/news/',
			'/home-2/'                                  => '/',
			'/kaimann/'                                 => '/kaimann-kaiflex-st/',
			// Obras: versão inglesa antiga de Kianda.
			'/portfolio/kianda-towers-2/'               => '/en/portfolio/kianda-towers/',
			// Obras em inglês que estavam marcadas como PT: passaram para /en/.
			'/portfolio/kfc-zango/'                     => '/en/portfolio/kfc-zango/',
			'/portfolio/cambambe-dam/'                  => '/en/portfolio/cambambe-dam/',
			'/portfolio/esso-residential-housing-compound/' => '/en/portfolio/esso-residential-housing-compound/',
			'/portfolio/moncada-building/'              => '/en/portfolio/moncada-building/',
			'/portfolio/mutu-ya-kevela-e-puniv-high-school/' => '/en/portfolio/mutu-ya-kevela-e-puniv-high-school/',
			'/portfolio/national-broadcasting-angola/'  => '/en/portfolio/national-broadcasting-angola/',
			'/portfolio/s-building-national-directorate-of-the-defense-ministry/' => '/en/portfolio/s-building-national-directorate-of-the-defense-ministry/',
			// Páginas com URL novo (Dez 2026): Soclima Serviços passou a Soclima Manutenção; FAQ passou a Perguntas Frequentes.
			'/soclima-service/'                         => '/soclima-manutencao/',
			'/en/soclima-service/'                      => '/en/soclima-maintenance/',
			'/faq/'                                     => '/perguntas-frequentes/',
		);
	}

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 0 );
	}

	public static function mode() {
		$mode = get_option( self::OPTION, 'preview' );
		return in_array( $mode, array( 'off', 'preview', 'on' ), true ) ? $mode : 'preview';
	}

	public static function is_active() {
		$mode = self::mode();
		return 'on' === $mode || ( 'preview' === $mode && current_user_can( 'manage_options' ) );
	}

	/** /Caminho?x=1 → /caminho/ (minúsculas, com / no fim, sem query). */
	public static function normalize( $uri ) {
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$path = strtolower( rawurldecode( $path ) );
		$path = '/' . trim( $path, '/' ) . '/';
		return '//' === $path ? '/' : $path;
	}

	public static function target_for( $uri ) {
		$map  = self::map();
		$path = self::normalize( $uri );
		return isset( $map[ $path ] ) ? $map[ $path ] : null;
	}

	public static function maybe_redirect() {
		if ( is_admin() || ! self::is_active() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$uri    = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$target = self::target_for( $uri );
		if ( null === $target ) {
			return;
		}
		$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
		// get_option( 'home' ) e não home_url(): o Polylang filtra home_url() conforme o idioma.
		$url = untrailingslashit( (string) get_option( 'home' ) ) . $target . ( '' !== $query ? '?' . $query : '' );
		nocache_headers();
		wp_safe_redirect( $url, 301, 'Soclima SEO' );
		exit;
	}
}
