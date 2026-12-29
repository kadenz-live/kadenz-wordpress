<?php
/**
 * Settings > Kadenz.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * Built with the Settings API, which handles the nonce and checks manage_options.
 */
class Settings_Page {

	const PAGE = 'kadenz';

	/**
	 * Adds the page to the Settings menu.
	 */
	public static function register_menu() {
		add_options_page( 'Kadenz', 'Kadenz', 'manage_options', self::PAGE, array( self::class, 'render_page' ) );
	}

	/**
	 * Registers the option and its fields.
	 */
	public static function register_settings() {
		register_setting(
			self::PAGE,
			Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => Options::defaults(),
			)
		);

		add_settings_section( 'kadenz_defaults', __( 'Defaults for every widget', 'kadenz' ), array( self::class, 'render_intro' ), self::PAGE );

		foreach ( self::fields() as $key => $field ) {
			add_settings_field(
				'kadenz_' . $key,
				$field['label'],
				array( self::class, 'render_field' ),
				self::PAGE,
				'kadenz_defaults',
				array(
					'key'       => $key,
					'field'     => $field,
					'label_for' => 'kadenz_' . $key,
				)
			);
		}
	}

	/**
	 * Sanitises the submitted form.
	 *
	 * @param mixed $input Submitted data.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$slug  = isset( $input['slug'] ) && is_string( $input['slug'] ) ? trim( $input['slug'] ) : '';
		// The whole profile address is what people paste.
		if ( preg_match( '#\Ahttps://kadenz\.live/[a-z]+/([a-z0-9-]+)/?\z#', $slug, $match ) ) {
			$slug = $match[1];
		}
		$clean = Options::normalize( array( 'slug' => $slug ) + $input );
		if ( '' !== $slug && null === Options::clean( 'slug', $slug ) ) {
			add_settings_error(
				Options::OPTION,
				'kadenz_slug',
				__( 'The profile name may only contain letters a to z, digits and hyphens. It was not saved.', 'kadenz' )
			);
			// Keeps the stored name: an empty one would remove every widget.
			$clean['slug'] = Options::all()['slug'];
		}
		return $clean;
	}

	/**
	 * The form fields.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private static function fields() {
		$yes_no = array(
			'1' => __( 'Yes', 'kadenz' ),
			'0' => __( 'No', 'kadenz' ),
		);
		return array(
			'mode'     => array(
				'label'   => __( 'How the widget is loaded', 'kadenz' ),
				'type'    => 'select',
				'help'    => __( 'By this website: your server fetches the content from Kadenz. Embed line: the visitor\'s browser loads it from kadenz.live; use this if your server may not make outgoing requests.', 'kadenz' ),
				'choices' => array(
					'server' => __( 'By this website (recommended)', 'kadenz' ),
					'script' => __( 'Embed line', 'kadenz' ),
				),
			),
			'pictures' => array(
				'label'   => __( 'Pictures', 'kadenz' ),
				'type'    => 'select',
				'help'    => __( 'Only for "By this website". Copies: your server fetches the pictures once, stores them in the uploads folder and delivers them itself. On click: visitors see a button, and their browser loads the pictures from Kadenz only after they click it.', 'kadenz' ),
				'choices' => array(
					'copy'  => __( 'Copies on this website (recommended)', 'kadenz' ),
					'click' => __( 'Load from Kadenz on click', 'kadenz' ),
				),
			),
			'slug'     => array(
				'label' => __( 'Profile name (slug)', 'kadenz' ),
				'type'  => 'text',
				'help'  => __( 'The last part of the address of your Kadenz profile.', 'kadenz' ),
			),
			'show'     => array(
				'label'   => __( 'Show', 'kadenz' ),
				'type'    => 'select',
				'help'    => __( 'Open slots are for venues and promoters. Service providers always get their profile card.', 'kadenz' ),
				'choices' => array(
					'events'  => __( 'Dates', 'kadenz' ),
					'slots'   => __( 'Open slots', 'kadenz' ),
					'profile' => __( 'Profile card', 'kadenz' ),
				),
			),
			'view'     => array(
				'label'   => __( 'View', 'kadenz' ),
				'type'    => 'select',
				'choices' => array(
					'posters' => __( 'Posters', 'kadenz' ),
					'list'    => __( 'List', 'kadenz' ),
				),
			),
			'theme'    => array(
				'label'   => __( 'Theme', 'kadenz' ),
				'type'    => 'select',
				'choices' => array(
					'dark'  => __( 'Dark', 'kadenz' ),
					'light' => __( 'Light', 'kadenz' ),
					'site'  => __( 'Like this website', 'kadenz' ),
				),
			),
			'accent'   => array(
				'label' => __( 'Accent colour', 'kadenz' ),
				'type'  => 'color',
			),
			'radius'   => array(
				'label'   => __( 'Corners', 'kadenz' ),
				'type'    => 'select',
				'choices' => array(
					'0'  => __( 'Square', 'kadenz' ),
					'6'  => __( 'Slightly rounded', 'kadenz' ),
					'18' => __( 'Very rounded', 'kadenz' ),
				),
			),
			'count'    => array(
				'label' => __( 'Number of entries', 'kadenz' ),
				'type'  => 'number',
			),
			'doors'    => array(
				'label'   => __( 'Show door times', 'kadenz' ),
				'type'    => 'select',
				'choices' => $yes_no,
			),
			'more'     => array(
				'label'   => __( 'Button for more entries', 'kadenz' ),
				'type'    => 'select',
				'choices' => $yes_no,
			),
			'lang'     => array(
				'label'   => __( 'Language of the widget', 'kadenz' ),
				'type'    => 'select',
				'choices' => array(
					'auto' => __( 'Like this website', 'kadenz' ),
					'de'   => 'Deutsch',
					'en'   => 'English',
				),
			),
			'click'    => array(
				'label' => __( 'Embed line: load on click', 'kadenz' ),
				'type'  => 'checkbox',
				'help'  => __( 'Visitors see a button first. Nothing is loaded from kadenz.live before they click it.', 'kadenz' ),
			),
		);
	}

	/**
	 * Text above the fields.
	 */
	public static function render_intro() {
		echo '<p>' . esc_html__( 'Use the block "Kadenz" or the shortcode [kadenz]. Values set there replace these defaults.', 'kadenz' ) . '</p>';
		echo '<p>' . esc_html__( 'If your website uses a page cache, changes at Kadenz appear only when that cache is renewed. Set it to one hour or less for pages with Kadenz content, or empty it.', 'kadenz' ) . '</p>';
	}

	/**
	 * One field.
	 *
	 * @param array<string,mixed> $args Key and description of the field.
	 */
	public static function render_field( $args ) {
		$key   = $args['key'];
		$field = $args['field'];
		$value = Options::all()[ $key ];
		$id    = 'kadenz_' . $key;
		$name  = Options::OPTION . '[' . $key . ']';

		if ( 'select' === $field['type'] ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $field['choices'] as $choice => $label ) {
				// Numeric keys arrive as integers.
				echo '<option value="' . esc_attr( (string) $choice ) . '"' . selected( (string) $value, (string) $choice, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'checkbox' === $field['type'] ) {
			// An unchecked box sends nothing; the hidden field says "off".
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
			echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $value, true, false ) . '>';
		} else {
			$value = 'color' === $field['type'] ? '#' . $value : $value;
			$range = 'number' === $field['type'] ? ' min="1" max="10" step="1"' : '';
			echo '<input type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"'
				. $range . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text.
		}

		if ( ! empty( $field['help'] ) ) {
			echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
		}
	}

	/**
	 * The page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>Kadenz</h1><form action="options.php" method="post">';
		settings_fields( self::PAGE );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form></div>';
	}
}
