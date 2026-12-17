<?php
/** Optional bilingual overrides for the static text in Helanak templates. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Helanak_Core_Storefront_Copy {

	const OPTION = 'helanak_interface_text';
	const GROUP = 'helanak_interface_copy';
	const THEME = 'wp-helanak-kids-theme';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		foreach ( array( self::THEME, 'helanak-core' ) as $domain ) {
			add_filter( 'gettext_' . $domain, array( __CLASS__, 'singular' ), 10, 3 );
			add_filter( 'ngettext_' . $domain, array( __CLASS__, 'plural' ), 10, 5 );
		}
	}

	public static function register(): void {
		register_setting( self::GROUP, self::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	private static function key( string $domain, string $source, int $form ): string {
		return substr( hash( 'sha256', $domain . ':' . $source . ':' . $form ), 0, 24 );
	}

	private static function override( string $fallback, string $source, string $domain, int $form = 0 ): string {
		// Keep admin text and background work in the installed translations.
		if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $fallback;
		}
		if ( is_admin() ) {
			if ( ! wp_doing_ajax() ) {
				return $fallback;
			}
			$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects the presentation context only.
			if ( ! in_array( $action, array( 'helanak_quick_view', 'helanak_search_suggest', 'helanak_compare' ), true ) ) {
				return $fallback;
			}
		}
		$values = get_option( self::OPTION, array() );
		if ( empty( $values ) ) {
			return $fallback;
		}
		$key = self::key( $domain, $source, $form );
		return $values[ Helanak_Core_Language_Switcher::current_lang() ][ $key ] ?? $fallback;
	}

	public static function singular( string $translation, string $source, string $domain ): string {
		return self::override( $translation, $source, $domain );
	}

	public static function plural( string $translation, string $single, string $plural, int $number, string $domain ): string {
		return self::override( $translation, $single, $domain, 1 === $number ? 1 : 2 );
	}

	private static function groups(): array {
		return array(
			'home' => __( 'Homepage sections', 'helanak-core' ),
			'shared' => __( 'Header, footer and shared controls', 'helanak-core' ),
			'shop' => __( 'Shop, products and cart', 'helanak-core' ),
			'pages' => __( 'About, contact and other pages', 'helanak-core' ),
			'core' => __( 'Store messages', 'helanak-core' ),
		);
	}

	private static function fields(): array {
		$fields = array();
		$files = array( self::THEME => get_template_directory() . '/inc/helanak-copy-catalog.php', 'helanak-core' => __DIR__ . '/helanak-copy-catalog.php' );
		foreach ( $files as $domain => $file ) {
			if ( ! is_readable( $file ) ) {
				continue;
			}
			foreach ( require $file as $group => $sources ) {
				foreach ( $sources as $source ) {
					$forms = is_array( $source ) ? array( 1 => $source[0], 2 => $source[1] ) : array( $source );
					foreach ( $forms as $form => $text ) {
						$fields[ $group ][ self::key( $domain, reset( $forms ), $form ) ] = array( $domain, $text, $forms, $form );
					}
				}
			}
		}
		return $fields;
	}

	public static function sanitize( $input ): array {
		$output = array();
		$previous = get_option( self::OPTION, array() );
		foreach ( self::fields() as $fields ) {
			foreach ( $fields as $key => list( , $text ) ) {
				foreach ( array( 'fa', 'en' ) as $language ) {
					$value = $input[ $language ][ $key ] ?? '';
					$value = is_string( $value ) ? sanitize_textarea_field( $value ) : '';
					if ( '' === $value ) {
						continue;
					}
					preg_match_all( '/%(?:\d+\$)?[sd]/', $text, $tokens );
					if ( $tokens[0] ) {
						preg_match_all( '/%(?:\d+\$)?[sd]|%/', $value, $entered );
						if ( $tokens[0] !== $entered[0] ) {
							add_settings_error( self::OPTION, 'helanak_copy_placeholder', sprintf(
								/* translators: %s: The default text that contains a placeholder such as %%s. */
								__( 'The placeholders were changed in “%s”. Its previous text was kept.', 'helanak-core' ),
								esc_html( $text )
							) );
							$value = $previous[ $language ][ $key ] ?? '';
						}
					}
					if ( '' !== $value ) {
						$output[ $language ][ $key ] = $value;
					}
				}
			}
		}
		return $output;
	}

	public static function render(): void {
		$groups = self::fields();
		$values = get_option( self::OPTION, array() );
		$defaults = array();
		foreach ( array( 'fa' => 'fa_IR', 'en' => 'en_US' ) as $language => $locale ) {
			$switched = switch_to_locale( $locale );
			foreach ( $groups as $fields ) {
				foreach ( $fields as $key => list( $domain, $text, $forms, $form ) ) {
					$defaults[ $language ][ $key ] = $form ? _n( $forms[1], $forms[2], $form, $domain ) : translate( $text, $domain );
				}
			}
			if ( $switched ) {
				restore_previous_locale();
			}
		}
		echo '<h2 id="helanak-interface-copy">' . esc_html__( 'Other text on storefront pages', 'helanak-core' ) . '</h2>';
		settings_errors( self::OPTION );
		echo '<p>' . esc_html__( 'Expand a section to edit its text. Leave a field empty to use its default. Keep any formatting placeholders in place.', 'helanak-core' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( self::GROUP );
		foreach ( self::groups() as $group => $title ) {
			if ( empty( $groups[ $group ] ) ) {
				continue;
			}
			echo '<details class="card" style="max-width:none"><summary><strong>' . esc_html( $title ) . '</strong></summary>';
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Text', 'helanak-core' ) . '</th><th>' . esc_html__( 'Persian', 'helanak-core' ) . '</th><th>English</th></tr></thead><tbody>';
			foreach ( $groups[ $group ] as $key => list( , $text ) ) {
				echo '<tr><th scope="row">' . esc_html( is_rtl() ? $defaults['fa'][ $key ] : $text ) . '</th>';
				foreach ( array( 'fa', 'en' ) as $language ) {
					printf( '<td><textarea class="large-text" dir="%1$s" name="%2$s" aria-label="%3$s" placeholder="%4$s" rows="2">%5$s</textarea></td>',
						'fa' === $language ? 'rtl' : 'ltr',
						esc_attr( self::OPTION . '[' . $language . '][' . $key . ']' ),
						esc_attr( $defaults[ $language ][ $key ] . ' (' . strtoupper( $language ) . ')' ),
						esc_attr( $defaults[ $language ][ $key ] ),
						esc_textarea( $values[ $language ][ $key ] ?? '' )
					);
				}
				echo '</tr>';
			}
			echo '</tbody></table></details>';
		}
		submit_button( __( 'Save storefront text', 'helanak-core' ) );
		echo '</form>';
	}
}
