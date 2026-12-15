<?php
/**
 * Sitemap do Yoast: tira URLs que dão 404.
 *
 * A taxonomia antiga "Marca" (marcas, de 2016) tem termos sem idioma no Polylang,
 * cujos arquivos dão 404 mas continuam no marcas-sitemap.xml (verificado em Dez 2026):
 * /marcas/samsung/ (36), /marcas/samsung-en/ (52), /marcas/carrier-en/ (53), /marcas/toshiba-en/ (54).
 * /marcas/toshiba/ abre normalmente e fica.
 *
 * @package Soclima_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Soclima_SEO_Sitemap {

	const BROKEN_TERM_IDS = array( 36, 52, 53, 54 );

	public static function init() {
		add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', array( __CLASS__, 'exclude_terms' ) );
	}

	public static function exclude_terms( $ids ) {
		return array_unique( array_merge( (array) $ids, self::BROKEN_TERM_IDS ) );
	}
}
