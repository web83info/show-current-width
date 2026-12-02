<?php
/**
 * ShowCurrentWidth_Admin
 *
 * @package Show_Current_Width
 */

namespace ShowCurrentWidth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class
 */
class ShowCurrentWidth_Admin {

	// Singleton trait.
	use Singleton;

	/**
	 * Settings option group name.
	 */
	const OPTION_GROUP = ShowCurrentWidth_Core::PLUGIN_PREFIX . '-field1';

	/**
	 * Constructor.
	 *
	 * @return void
	 */
	protected function __construct() {
		// Plugin setting page.
		add_action( 'admin_menu', array( $this, 'register_option_page' ) );
		add_action( 'admin_init', array( $this, 'register_section_field' ) );

		// Register settings.
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		// Add links to plugin setting page and GitHub on wp-admin/plugins.php.
		add_filter(
			'plugin_action_links_' . ShowCurrentWidth_Core::PLUGIN_PREFIX . '/' . ShowCurrentWidth_Core::PLUGIN_PREFIX_DEPRECATED . '.php',
			array( $this, 'plugin_action_links' )
		);
	}

	/**
	 * Option page.
	 *
	 * @return void
	 */
	public function register_option_page(): void {
		add_options_page(
			'Show Current Width',
			'Show Current Width',
			'manage_options',
			ShowCurrentWidth_Core::PLUGIN_PREFIX,
			array( $this, 'register_option_page_html' )
		);
	}

	/**
	 * Option page HTML.
	 *
	 * @return void
	 */
	public function register_option_page_html(): void {
		echo '<div class="wrap">';
		echo '<h1>Show Current Width</h1>';
		echo '<p>' . esc_html__( 'Screen width can be displayed in the WordPress admin bar.', 'show-current-width' ) . '</p>';
		echo '<form method="post" action="options.php">';
		settings_fields( self::OPTION_GROUP );
		do_settings_sections( ShowCurrentWidth_Core::PLUGIN_PREFIX );
		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Add sections and fields.
	 *
	 * @return void
	 */
	public function register_section_field(): void {
		$page     = ShowCurrentWidth_Core::PLUGIN_PREFIX;
		$section1 = $page . '-section1';
		$section2 = $page . '-section2';
		$section3 = $page . '-section3';

		// Sections.
		$sections = array(
			$section1 => __( 'Breakpoint settings', 'show-current-width' ),
			$section2 => __( 'Display settings', 'show-current-width' ),
			$section3 => __( 'Other settings', 'show-current-width' ),
		);
		foreach ( $sections as $section_id => $section_title ) {
			add_settings_section(
				$section_id,
				$section_title,
				array( $this, 'render_section_description' ),
				$page
			);
		}

		// Fields.
		$fields = array(
			// Section 1: Breakpoint settings.
			array(
				'key'      => 'breakpoints_show',
				'title'    => __( 'Display breakpoint names', 'show-current-width' ),
				'callback' => array( $this, 'render_checkbox_field' ),
				'section'  => $section1,
				'args'     => array(
					'key'   => 'breakpoints_show',
					'label' => __( 'Display breakpoint names', 'show-current-width' ),
				),
			),
			array(
				'key'      => 'breakpoints_definition',
				'title'    => __( 'Breakpoint definiiton', 'show-current-width' ),
				'callback' => array( $this, 'render_breakpoints_definition_field' ),
				'section'  => $section1,
			),
			array(
				'key'      => 'breakpoints_limitwidth',
				'title'    => __( 'Width limit to show screen width', 'show-current-width' ),
				'callback' => array( $this, 'render_breakpoints_limitwidth_field' ),
				'section'  => $section1,
			),

			// Section 2: Display settings.
			array(
				'key'      => 'admin_show',
				'title'    => __( 'Admin page display', 'show-current-width' ),
				'callback' => array( $this, 'render_checkbox_field' ),
				'section'  => $section2,
				'args'     => array(
					'key'   => 'admin_show',
					'label' => __( 'Display screen width on admin page', 'show-current-width' ),
				),
			),
			array(
				'key'      => 'condition_role',
				'title'    => __( 'Role condition', 'show-current-width' ),
				'callback' => array( $this, 'render_condition_role_field' ),
				'section'  => $section2,
			),
			array(
				'key'      => 'animation_show',
				'title'    => __( 'Animation', 'show-current-width' ),
				'callback' => array( $this, 'render_checkbox_field' ),
				'section'  => $section2,
				'args'     => array(
					'key'   => 'animation_show',
					'label' => __( 'Enable count up animation', 'show-current-width' ),
				),
			),
			array(
				'key'      => 'animation_timeout',
				'title'    => __( 'Animation timeout', 'show-current-width' ),
				'callback' => array( $this, 'render_animation_timeout_field' ),
				'section'  => $section2,
			),

			// Section 3: Other settings.
			array(
				'key'      => 'other_init',
				'title'    => __( 'Initialize the settings', 'show-current-width' ),
				'callback' => array( $this, 'render_checkbox_field' ),
				'section'  => $section3,
				'args'     => array(
					'key'   => 'other_init',
					'label' => __( 'Initialize all the settings to default values', 'show-current-width' ),
				),
			),
			array(
				'key'      => 'other_uninstall',
				'title'    => __( 'Delete the settings when uninstall', 'show-current-width' ),
				'callback' => array( $this, 'render_checkbox_field' ),
				'section'  => $section3,
				'args'     => array(
					'key'   => 'other_uninstall',
					'label' => __( 'Delete all the settings when this plugin is uninstalled', 'show-current-width' ),
				),
			),
		);

		foreach ( $fields as $field ) {
			$option_name       = ShowCurrentWidth_Core::get_option_name( $field['key'] );
			$args              = isset( $field['args'] ) ? $field['args'] : array();
			$args['label_for'] = $option_name;

			add_settings_field(
				$option_name,
				$field['title'],
				$field['callback'],
				$page,
				$field['section'],
				$args
			);
		}
	}

	/**
	 * Render section description HTML.
	 *
	 * @param array $args Section arguments passed by WordPress.
	 * @return void
	 */
	public function render_section_description( array $args ): void {
		$prefix       = ShowCurrentWidth_Core::PLUGIN_PREFIX;
		$descriptions = array(
			$prefix . '-section1' => __( 'Setting about breakpoints', 'show-current-width' ),
			$prefix . '-section2' => __( 'Setting about display', 'show-current-width' ),
			$prefix . '-section3' => __( 'Other settings which are not included in the above', 'show-current-width' ),
		);

		if ( isset( $descriptions[ $args['id'] ] ) ) {
			echo esc_html( $descriptions[ $args['id'] ] );
		}
	}

	/**
	 * Render a standard checkbox field HTML.
	 *
	 * @param array $args Field arguments ('key' and 'label').
	 * @return void
	 */
	public function render_checkbox_field( array $args ): void {
		$key         = $args['key'];
		$option_name = ShowCurrentWidth_Core::get_option_name( $key );
		$value       = (string) ShowCurrentWidth_Core::get_option( $key );

		printf(
			'<input type="hidden" name="%1$s" value="0" />' .
			'<input type="checkbox" name="%1$s" id="%1$s" value="1" %2$s />' .
			'<label for="%1$s">%3$s</label>',
			esc_attr( $option_name ),
			checked( $value, '1', false ),
			esc_html( $args['label'] )
		);
	}

	/**
	 * Render breakpoint definition textarea field HTML.
	 *
	 * @return void
	 */
	public function render_breakpoints_definition_field(): void {
		$option_name = ShowCurrentWidth_Core::get_option_name( 'breakpoints_definition' );
		printf(
			'<textarea rows="8" cols="30" name="%1$s" id="%1$s">%2$s</textarea>',
			esc_attr( $option_name ),
			esc_textarea( (string) ShowCurrentWidth_Core::get_option( 'breakpoints_definition' ) )
		);
		echo '<p><code>' . esc_html__( 'Min width, Max width, Breakpoint abbr, Breakpoint name', 'show-current-width' ) . '</code></p>';
		echo '<p>' . esc_html__( 'Each breakpoint is separated by a new line.', 'show-current-width' ) . '</p>';
	}

	/**
	 * Render width limit field HTML.
	 *
	 * @return void
	 */
	public function render_breakpoints_limitwidth_field(): void {
		$toggle_name = ShowCurrentWidth_Core::get_option_name( 'breakpoints_limitwidth' );
		$min_name    = ShowCurrentWidth_Core::get_option_name( 'breakpoints_limitwidth_min' );
		$max_name    = ShowCurrentWidth_Core::get_option_name( 'breakpoints_limitwidth_max' );

		printf(
			'<input type="hidden" name="%1$s" value="0" />' .
			'<input type="checkbox" name="%1$s" id="%1$s" value="1" %2$s />' .
			'<label for="%1$s">%3$s</label>',
			esc_attr( $toggle_name ),
			checked( (string) ShowCurrentWidth_Core::get_option( 'breakpoints_limitwidth' ), '1', false ),
			esc_html__( 'Show current width when the it is in the following range. ', 'show-current-width' )
		);
		printf(
			'<input type="text" name="%1$s" id="%1$s" class="small-text" value="%2$s" /> ~ ',
			esc_attr( $min_name ),
			esc_attr( (string) ShowCurrentWidth_Core::get_option( 'breakpoints_limitwidth_min' ) )
		);
		printf(
			'<input type="text" name="%1$s" id="%1$s" class="small-text" value="%2$s" /> px',
			esc_attr( $max_name ),
			esc_attr( (string) ShowCurrentWidth_Core::get_option( 'breakpoints_limitwidth_max' ) )
		);
	}

	/**
	 * Render role condition checkboxes field HTML.
	 *
	 * @return void
	 */
	public function render_condition_role_field(): void {
		$roles          = wp_roles()->roles;
		$option_name    = ShowCurrentWidth_Core::get_option_name( 'condition_role' );
		$selected_roles = ShowCurrentWidth_Core::get_option( 'condition_role' );
		if ( ! is_array( $selected_roles ) ) {
			$selected_roles = array();
		}

		echo esc_html__( 'Display width only for the user who has one of the following roles.', 'show-current-width' );
		echo '<ul>';
		foreach ( $roles as $role_key => $role_value ) {
			$field_id = $option_name . '_' . $role_key;
			echo '<li>';
			printf(
				'<input type="checkbox" name="%1$s[]" id="%2$s" value="%3$s" %4$s />' .
				'<label for="%2$s">%5$s</label>',
				esc_attr( $option_name ),
				esc_attr( $field_id ),
				esc_attr( $role_key ),
				checked( in_array( $role_key, $selected_roles, true ), true, false ),
				esc_html( translate_user_role( $role_value['name'] ) )
			);
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Render animation timeout field HTML.
	 *
	 * @return void
	 */
	public function render_animation_timeout_field(): void {
		$option_name = ShowCurrentWidth_Core::get_option_name( 'animation_timeout' );
		printf(
			'<label for="%1$s">%2$s</label> ' .
			'<input type="text" name="%1$s" id="%1$s" class="small-text" value="%3$s" /> ms',
			esc_attr( $option_name ),
			esc_html__( 'Time to display the screen width after it is changed. (millisecond)', 'show-current-width' ),
			esc_attr( (string) ShowCurrentWidth_Core::get_option( 'animation_timeout' ) )
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		$settings = array(
			'breakpoints_definition'     => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
			),
			'breakpoints_show'           => array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			),
			'breakpoints_limitwidth'     => array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			),
			'breakpoints_limitwidth_min' => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'breakpoints_limitwidth_max' => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'admin_show'                 => array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			),
			'condition_role'             => array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_roles' ),
			),
			'animation_show'             => array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			),
			'animation_timeout'          => array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'other_init'                 => array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			),
			'other_uninstall'            => array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			),
		);

		foreach ( $settings as $key => $args ) {
			register_setting(
				self::OPTION_GROUP,
				ShowCurrentWidth_Core::get_option_name( $key ),
				$args
			);
		}
	}

	/**
	 * Sanitize checkbox value to '1' or '0'.
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string
	 */
	public function sanitize_checkbox( $value ): string {
		return '1' === (string) $value ? '1' : '0';
	}

	/**
	 * Sanitize user role keys array.
	 *
	 * @param mixed $args Value to sanitize.
	 * @return array<int, string>
	 */
	public function sanitize_roles( $args ): array {
		if ( ! is_array( $args ) ) {
			return array();
		}

		return array_values( array_map( 'sanitize_key', $args ) );
	}

	/**
	 * Add links to plugin setting page and GitHub on wp-admin/plugins.php.
	 *
	 * @param array $actions Links for action.
	 * @return array Links for action.
	 */
	public function plugin_action_links( array $actions ): array {
		$link_setting = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . ShowCurrentWidth_Core::PLUGIN_PREFIX ) ),
			esc_html__( 'Settings', 'show-current-width' )
		);
		$link_github  = sprintf(
			'<a href="%s">%s</a>',
			esc_url( ShowCurrentWidth_Core::PLUGIN_GITHUB ),
			'GitHub'
		);
		array_unshift( $actions, $link_setting, $link_github );
		return $actions;
	}
}
