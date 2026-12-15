<?php
/**
 * Ferramentas → Soclima SEO: escolher o modo da correção dos H1.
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
		register_setting(
			'soclima_seo',
			Soclima_SEO_H1::OPTION,
			array(
				'type'              => 'string',
				'default'           => 'preview',
				'sanitize_callback' => function ( $v ) {
					return in_array( $v, array( 'off', 'preview', 'on' ), true ) ? $v : 'preview';
				},
			)
		);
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

	public static function render() {
		$mode    = Soclima_SEO_H1::mode();
		$choices = array(
			'off'     => array( 'Desligado', 'O site fica como estava.' ),
			'preview' => array( 'Pré-visualização', 'Só os administradores com sessão iniciada veem a correção. Os visitantes continuam a ver a versão antiga.' ),
			'on'      => array( 'Ligado', 'Todos os visitantes e o Google recebem as páginas corrigidas.' ),
		);
		?>
		<div class="wrap">
			<h1>Soclima SEO</h1>
			<h2>Um H1 por página</h2>
			<p>O banner do tema tem sempre um H1, mas está escondido pelo CSS Adicional, e as listagens usam H1 no título de cada cartão.
			Com esta correção, cada página fica com um só H1, e os títulos que deixam de ser H1 mantêm o mesmo aspeto.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'soclima_seo' ); ?>
				<fieldset>
					<?php foreach ( $choices as $value => $c ) : ?>
						<p><label>
							<input type="radio" name="<?php echo esc_attr( Soclima_SEO_H1::OPTION ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?>>
							<strong><?php echo esc_html( $c[0] ); ?></strong> — <?php echo esc_html( $c[1] ); ?>
						</label></p>
					<?php endforeach; ?>
				</fieldset>
				<?php submit_button( 'Guardar' ); ?>
			</form>
		</div>
		<?php
	}
}
