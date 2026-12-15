<?php
/**
 * Ferramentas → Soclima SEO: modos da correção dos H1 e dos redirecionamentos 301.
 *
 * @package Soclima_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Soclima_SEO_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_' . Soclima_SEO_H1::OPTION, array( __CLASS__, 'clear_cache' ) );
		add_action( 'update_option_' . Soclima_SEO_Redirects::OPTION, array( __CLASS__, 'clear_cache' ) );
		add_filter( 'plugin_action_links_soclima-seo/soclima-seo.php', array( __CLASS__, 'action_link' ) );
	}

	public static function menu() {
		add_management_page( 'Soclima SEO', 'Soclima SEO', 'manage_options', 'soclima-seo', array( __CLASS__, 'render' ) );
	}

	public static function action_link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=soclima-seo' ) ) . '">Definições</a>' );
		return $links;
	}

	public static function register() {
		$sanitize = function ( $v ) {
			return in_array( $v, array( 'off', 'preview', 'on' ), true ) ? $v : 'preview';
		};
		foreach ( array( Soclima_SEO_H1::OPTION, Soclima_SEO_Redirects::OPTION ) as $option ) {
			register_setting(
				'soclima_seo',
				$option,
				array(
					'type'              => 'string',
					'default'           => 'preview',
					'sanitize_callback' => $sanitize,
				)
			);
		}
	}

	/**
	 * Ao mudar de modo, limpa a cache do WP Rocket de todos os idiomas (Polylang: PT e EN),
	 * para os visitantes verem logo a versão certa.
	 */
	public static function clear_cache() {
		if ( ! function_exists( 'rocket_clean_domain' ) ) {
			return;
		}
		$langs = function_exists( 'get_rocket_i18n_code' ) ? get_rocket_i18n_code() : array();
		if ( empty( $langs ) || ! is_array( $langs ) ) {
			rocket_clean_domain();
			return;
		}
		foreach ( $langs as $lang ) {
			rocket_clean_domain( $lang );
		}
	}

	/** Três botões de opção para um modo. */
	private static function mode_field( $option, $current, $what ) {
		$choices = array(
			'off'     => array( 'Desligado', 'O site fica como estava.' ),
			'preview' => array( 'Pré-visualização', 'Só os administradores com sessão iniciada veem ' . $what . '. Os visitantes continuam a ver a versão antiga.' ),
			'on'      => array( 'Ligado', 'Todos os visitantes e o Google recebem ' . $what . '.' ),
		);
		echo '<fieldset>';
		foreach ( $choices as $value => $c ) {
			printf(
				'<p><label><input type="radio" name="%s" value="%s" %s> <strong>%s</strong> — %s</label></p>',
				esc_attr( $option ),
				esc_attr( $value ),
				checked( $current, $value, false ),
				esc_html( $c[0] ),
				esc_html( $c[1] )
			);
		}
		echo '</fieldset>';
	}

	public static function render() {
		?>
		<div class="wrap">
			<h1>Soclima SEO</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'soclima_seo' ); ?>

				<h2>Um H1 por página</h2>
				<p>O banner do tema tem sempre um H1, mas está escondido pelo CSS Adicional, e as listagens usam H1 no título de cada cartão.
				Com esta correção, cada página fica com um só H1, e os títulos que deixam de ser H1 mantêm o mesmo aspeto.</p>
				<?php self::mode_field( Soclima_SEO_H1::OPTION, Soclima_SEO_H1::mode(), 'a correção' ); ?>

				<h2>Redirecionamentos 301 de duplicados</h2>
				<p>Os conteúdos duplicados redirecionam para a versão que fica. Para tirar uma linha, é preciso uma versão nova do plugin.</p>
				<?php self::mode_field( Soclima_SEO_Redirects::OPTION, Soclima_SEO_Redirects::mode(), 'os redirecionamentos' ); ?>
				<table class="widefat striped" style="max-width:1100px">
					<thead><tr><th>URL antigo</th><th>Redireciona (301) para</th></tr></thead>
					<tbody>
					<?php foreach ( Soclima_SEO_Redirects::map() as $from => $to ) : ?>
						<tr><td><code><?php echo esc_html( $from ); ?></code></td><td><code><?php echo esc_html( $to ); ?></code></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<?php submit_button( 'Guardar' ); ?>
			</form>
		</div>
		<?php
	}
}
