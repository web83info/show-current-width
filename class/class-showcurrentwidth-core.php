<?php
/**
 * ShowCurrentWidth_Core
 *
 * @package Show_Current_Width
 */

namespace ShowCurrentWidth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core class
 */
class ShowCurrentWidth_Core {

	// Singleton trait.
	use Singleton;

	/**
	 * Plugin constants.
	 */
	const PLUGIN_VERSION           = '1.2.10';
	const PLUGIN_PREFIX            = 'show-current-width';
	const PLUGIN_PREFIX_DEPRECATED = 'w83-show-current-width';
	const PLUGIN_GITHUB            = 'https://github.com/web83info/show-current-width';

	const OPTION_DEFAULT_BREAKPOINTS_DEFINITION     =
		'0,576,xs,Extra small' . PHP_EOL .
		'576,768,sm,Small' . PHP_EOL .
		'768,992,md,Medium' . PHP_EOL .
		'992,1200,lg,Large' . PHP_EOL .
		'1200,1400,xl,Extra large' . PHP_EOL .
		'1400,9999,xxl,Extra extra large';
	const OPTION_DEFAULT_BREAKPOINTS_SHOW           = 1;
	const OPTION_DEFAULT_BREAKPOINTS_LIMITWIDTH     = 0;
	const OPTION_DEFAULT_BREAKPOINTS_LIMITWIDTH_MIN = 0;
	const OPTION_DEFAULT_BREAKPOINTS_LIMITWIDTH_MAX = 9999;
	const OPTION_DEFAULT_ANIMATION_SHOW             = 1;
	const OPTION_DEFAULT_ANIMATION_TIMEOUT          = 500;
	const OPTION_DEFAULT_ADMIN_SHOW                 = 0;
	const OPTION_DEFAULT_CONDITION_ROLE             = array( 'administrator' );
	const OPTION_DEFAULT_OTHER_INIT                 = 0;
	const OPTION_DEFAULT_OTHER_UNINSTALL            = 0;

	/**
	 * Default values for table 'options'.
	 * Saved under the key 'show-current-width_*'.
	 */
	const DEFAULT_SETTINGS = array(
		'breakpoints_definition'     => self::OPTION_DEFAULT_BREAKPOINTS_DEFINITION,
		'breakpoints_show'           => self::OPTION_DEFAULT_BREAKPOINTS_SHOW,
		'breakpoints_limitwidth'     => self::OPTION_DEFAULT_BREAKPOINTS_LIMITWIDTH,
		'breakpoints_limitwidth_min' => self::OPTION_DEFAULT_BREAKPOINTS_LIMITWIDTH_MIN,
		'breakpoints_limitwidth_max' => self::OPTION_DEFAULT_BREAKPOINTS_LIMITWIDTH_MAX,
		'animation_show'             => self::OPTION_DEFAULT_ANIMATION_SHOW,
		'animation_timeout'          => self::OPTION_DEFAULT_ANIMATION_TIMEOUT,
		'admin_show'                 => self::OPTION_DEFAULT_ADMIN_SHOW,
		'condition_role'             => self::OPTION_DEFAULT_CONDITION_ROLE,
		'other_init'                 => self::OPTION_DEFAULT_OTHER_INIT,
		'other_uninstall'            => self::OPTION_DEFAULT_OTHER_UNINSTALL,
	);

	/**
	 * Constructor.
	 *
	 * @return void
	 */
	protected function __construct() {
		$this->maybe_initialize_options();

		// Load CSS and JS.
		add_action( 'wp_enqueue_scripts', array( $this, 'load_css_js' ) );
		if ( '1' === (string) self::get_option( 'admin_show' ) ) {
			add_action( 'admin_enqueue_scripts', array( $this, 'load_css_js' ) );
		}

		// Display width.
		add_action( 'admin_bar_menu', array( $this, 'display_width' ), 999 );
	}

	/**
	 * Get full option name for a setting key.
	 *
	 * @param string $key Setting key without prefix.
	 * @return string
	 */
	public static function get_option_name( string $key ): string {
		return self::PLUGIN_PREFIX . '_' . $key;
	}

	/**
	 * Get option value with default fallback.
	 *
	 * @param string $key Setting key without prefix.
	 * @return mixed
	 */
	public static function get_option( string $key ) {
		$default = array_key_exists( $key, self::DEFAULT_SETTINGS ) ? self::DEFAULT_SETTINGS[ $key ] : false;
		return get_option( self::get_option_name( $key ), $default );
	}

	/**
	 * Initialize, reset, or migrate options only when needed.
	 *
	 * @return void
	 */
	private function maybe_initialize_options(): void {
		// Reset all options if 'other_init' is checked.
		if ( '1' === (string) get_option( self::get_option_name( 'other_init' ) ) ) {
			foreach ( array_keys( self::DEFAULT_SETTINGS ) as $option_key ) {
				delete_option( self::get_option_name( $option_key ) );
			}
		}

		// Skip migration and seeding when options are already initialized.
		if ( false !== get_option( self::get_option_name( 'breakpoints_definition' ) ) ) {
			return;
		}

		$this->migrate_deprecated_options();

		foreach ( self::DEFAULT_SETTINGS as $option_key => $default_value ) {
			if ( false === get_option( self::get_option_name( $option_key ) ) ) {
				update_option( self::get_option_name( $option_key ), $default_value );
			}
		}
	}

	/**
	 * Migrate deprecated options (remove legacy 'w83-' prefix).
	 *
	 * @return void
	 */
	private function migrate_deprecated_options(): void {
		foreach ( array_keys( self::DEFAULT_SETTINGS ) as $option_key ) {
			$deprecated_name = self::PLUGIN_PREFIX_DEPRECATED . '_' . $option_key;
			$option          = get_option( $deprecated_name );
			if ( false !== $option ) {
				update_option( self::get_option_name( $option_key ), $option );
				delete_option( $deprecated_name );
			}
		}
	}

	/**
	 * Check whether the width indicator should be displayed for the current request and user.
	 *
	 * @return bool
	 */
	private function should_display(): bool {
		if ( ! is_admin_bar_showing() ) {
			return false;
		}

		if ( is_admin() && '1' !== (string) self::get_option( 'admin_show' ) ) {
			return false;
		}

		$roles = self::get_option( 'condition_role' );
		if ( ! is_array( $roles ) || empty( $roles ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return false;
		}

		return ! empty( array_intersect( $user->roles, $roles ) );
	}

	/**
	 * Parse breakpoint definitions into structured arrays.
	 *
	 * @param string $definition Raw breakpoint definition text.
	 * @return array<int, array{min: string, max: string, abbr: string, name: string}>
	 */
	private function parse_breakpoints( string $definition ): array {
		$normalized  = str_replace( array( "\r\n", "\r" ), "\n", $definition );
		$lines       = explode( "\n", $normalized );
		$breakpoints = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}

			$parts = array_map( 'trim', explode( ',', $line ) );
			if ( count( $parts ) < 4 ) {
				continue;
			}

			$breakpoints[] = array(
				'min'  => $parts[0],
				'max'  => $parts[1],
				'abbr' => $parts[2],
				'name' => $parts[3],
			);
		}

		return $breakpoints;
	}

	/**
	 * Load CSS and JS.
	 *
	 * @return void
	 */
	public function load_css_js(): void {
		if ( ! $this->should_display() ) {
			return;
		}

		// CSS.
		wp_enqueue_style(
			self::PLUGIN_PREFIX . '-css',
			plugins_url( 'assets/show-current-width.min.css', __DIR__ ),
			array(),
			self::PLUGIN_VERSION
		);

		// Load inline CSS for width limit.
		if ( '1' === (string) self::get_option( 'breakpoints_limitwidth' ) ) {
			$limitwidth_min = absint( self::get_option( 'breakpoints_limitwidth_min' ) );
			$limitwidth_max = absint( self::get_option( 'breakpoints_limitwidth_max' ) );
			$css            = sprintf(
				'@media (max-width: %1$dpx), (min-width: %2$dpx) { #wp-admin-bar-show-current-width { display: none !important; } }',
				$limitwidth_min,
				$limitwidth_max
			);
			wp_add_inline_style( self::PLUGIN_PREFIX . '-css', $css );
		}

		// JavaScript.
		wp_enqueue_script(
			self::PLUGIN_PREFIX . '-js',
			plugins_url( 'assets/show-current-width.min.js', __DIR__ ),
			array(),
			self::PLUGIN_VERSION,
			array(
				'strategy' => 'defer',
			)
		);

		// Pass variables to JavaScript.
		$pass_to_js = array(
			'breakpoints_definition' => self::get_option( 'breakpoints_definition' ),
			'breakpoints_show'       => self::get_option( 'breakpoints_show' ),
			'animation_show'         => self::get_option( 'animation_show' ),
			'animation_timeout'      => self::get_option( 'animation_timeout' ),
		);
		wp_localize_script( self::PLUGIN_PREFIX . '-js', 'ShowCurrentWidthVariables', $pass_to_js );
	}

	/**
	 * Display width in the WordPress admin bar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar WordPress admin bar.
	 * @return void
	 */
	public function display_width( $wp_admin_bar ): void {
		if ( ! $this->should_display() ) {
			return;
		}

		$show_breakpoints = '1' === (string) self::get_option( 'breakpoints_show' );

		$title  = '<span class="ab-icon" aria-hidden="true"><span class="width">0</span></span>';
		$title .= '<span class="ab-label">';
		$title .= '<span class="width-wrap"><span class="width">0</span>px</span>';
		if ( $show_breakpoints ) {
			$title .= '<span class="breakpoint-wrap">(<span class="breakpoint"></span>)</span>';
		}
		$title .= '</span>';

		$wp_admin_bar->add_node(
			array(
				'id'     => self::PLUGIN_PREFIX,
				'class'  => 'menupop',
				'title'  => $title,
				'parent' => '',
				'href'   => '#',
			)
		);

		if ( $show_breakpoints ) {
			$wp_admin_bar->add_node(
				array(
					'id'     => self::PLUGIN_PREFIX . '-breakpoint',
					'title'  => '<span class="label">' . esc_html__( 'Breakpoint:', 'show-current-width' ) . '</span>' .
						'<span class="breakpoint-wrap"><span class="breakpoint"></span></span>',
					'parent' => self::PLUGIN_PREFIX,
					'href'   => '#',
				)
			);

			$breakpoints = $this->parse_breakpoints( (string) self::get_option( 'breakpoints_definition' ) );
			foreach ( $breakpoints as $index => $breakpoint ) {
				$wp_admin_bar->add_node(
					array(
						'id'     => self::PLUGIN_PREFIX . '-breakpoint-' . $index,
						'title'  => sprintf(
							'<span class="icon"></span>' .
							'<span class="name">%1$s:</span>' .
							'<span class="range">%2$s &le; %3$s &lt; %4$s</span>',
							esc_html( $breakpoint['name'] ),
							esc_html( $breakpoint['min'] ),
							esc_html( $breakpoint['abbr'] ),
							esc_html( $breakpoint['max'] )
						),
						'parent' => self::PLUGIN_PREFIX,
						'href'   => '#',
					)
				);
			}
		}

		if ( current_user_can( 'manage_options' ) ) {
			$wp_admin_bar->add_node(
				array(
					'id'     => self::PLUGIN_PREFIX . '-link-setting',
					'class'  => 'menupop',
					'title'  => esc_html__( 'Open settings page', 'show-current-width' ),
					'parent' => self::PLUGIN_PREFIX,
					'href'   => esc_url( admin_url( 'options-general.php?page=' . self::PLUGIN_PREFIX ) ),
				)
			);
		}
	}
}
