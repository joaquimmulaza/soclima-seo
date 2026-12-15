<?php
/**
 * Corre só quando o plugin é apagado no painel.
 *
 * @package Soclima_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'soclima_seo_h1_mode' );
