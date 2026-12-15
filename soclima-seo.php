<?php
/**
 * Plugin Name:       Soclima SEO
 * Description:       Correções de SEO do soclima.com que dependem do tema: um só H1 por página (sem mudar o aspeto), redirecionamentos 301 de duplicados e um sitemap sem URLs 404. Definições em Ferramentas → Soclima SEO.
 * Version:           0.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Soclima
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       soclima-seo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SOCLIMA_SEO_VERSION', '0.3.0' );
define( 'SOCLIMA_SEO_PATH', plugin_dir_path( __FILE__ ) );

require_once SOCLIMA_SEO_PATH . 'includes/class-soclima-seo-css-mirror.php';
require_once SOCLIMA_SEO_PATH . 'includes/class-soclima-seo-h1.php';
require_once SOCLIMA_SEO_PATH . 'includes/class-soclima-seo-admin.php';
require_once SOCLIMA_SEO_PATH . 'includes/class-soclima-seo-sitemap.php';
require_once SOCLIMA_SEO_PATH . 'includes/class-soclima-seo-redirects.php';

Soclima_SEO_H1::init();
Soclima_SEO_Admin::init();
Soclima_SEO_Sitemap::init();
Soclima_SEO_Redirects::init();

// Atualizações a partir do GitHub (Plugin Update Checker): o WordPress mostra
// "Atualizar agora" quando a versão no ramo main for maior que a instalada.
require_once SOCLIMA_SEO_PATH . 'lib/plugin-update-checker/plugin-update-checker.php';
$soclima_seo_updater = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/joaquimmulaza/soclima-seo/',
	__FILE__,
	'soclima-seo'
);
$soclima_seo_updater->setBranch( 'main' );
