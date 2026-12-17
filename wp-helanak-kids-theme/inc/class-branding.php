<?php
/** Supplied Helanak artwork, sized for each presentation context. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Helanak_Theme_Branding {
	const DEFAULT_PHONE = '09389962401';

	public static function init(): void {
		add_filter( 'get_site_icon_url', array( __CLASS__, 'site_icon' ), 10, 3 );
		add_action( 'wp_head', array( __CLASS__, 'favicon' ), 100 );
		add_action( 'login_head', array( __CLASS__, 'favicon' ), 100 );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_assets' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'login_url' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'login_title' ) );
		add_filter( 'option_woocommerce_email_header_image', array( __CLASS__, 'email_logo' ) );
		add_filter( 'default_option_woocommerce_email_header_image', array( __CLASS__, 'email_logo' ) );
		add_filter( 'woocommerce_email_styles', array( __CLASS__, 'email_styles' ) );
	}

	public static function asset( string $name ): string {
		return add_query_arg( 'ver', HELANAK_THEME_VERSION, HELANAK_THEME_URI . '/assets/images/brand/' . $name );
	}

	/** Keep existing editable copy, while upgrading the previous default slogans. */
	public static function tagline(): string {
		$default = __( "Life's Sweetest Beginning...", 'wp-helanak-kids-theme' );
		$value = helanak_content_text( 'brand_tagline', $default );
		if ( '' === trim( $value ) || in_array( $value, array( "Life's Sweetest Beginning", 'برای شروع قشنگ‌ترین قصه زندگی', 'رای شروع قشنگ‌ترین قصه زندگی' ), true ) ) {
			return $default;
		}
		return $value;
	}

	public static function contact_phone(): string {
		$value = get_theme_mod( 'helanak_contact_phone', self::DEFAULT_PHONE );
		return is_string( $value ) && '' !== trim( $value ) ? trim( $value ) : self::DEFAULT_PHONE;
	}

	public static function instagram_url(): string {
		$url = get_theme_mod( 'helanak_contact_instagram', '' );
		return is_string( $url ) ? esc_url_raw( $url, array( 'https', 'http' ) ) : '';
	}

	public static function contact_address(): string {
		$default = __( 'No. 93, Jannat 1, Jannat Street, Shirvan, Iran', 'wp-helanak-kids-theme' );
		$value = helanak_content_text( 'contact_address', (string) get_theme_mod( 'helanak_contact_address', '' ) );
		return '' !== trim( $value ) ? $value : $default;
	}

	public static function contact_phone_url(): string {
		$phone = strtr( self::contact_phone(), array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
		$phone = preg_replace( '/[^0-9+]/', '', $phone );
		if ( preg_match( '/^09[0-9]{9}$/', $phone ) ) {
			$phone = '+98' . substr( $phone, 1 );
		}
		return 'tel:' . $phone;
	}

	/** Keep the relevant part of a bilingual configured site name in compact UI. */
	public static function name(): string {
		$name = get_bloginfo( 'name' );
		foreach ( explode( '|', $name ) as $part ) {
			$part = trim( $part );
			if ( $part && (bool) preg_match( '/[\x{0600}-\x{06FF}]/u', $part ) === is_rtl() ) {
				return $part;
			}
		}
		return $name;
	}

	public static function site_icon( string $url, int $size, int $blog_id ): string {
		if ( $url || ( $blog_id && $blog_id !== get_current_blog_id() ) ) {
			return $url;
		}
		foreach ( array( 16, 32, 48, 180, 192, 270, 512 ) as $available ) {
			if ( $available >= $size ) {
				return self::asset( 'helanak-icon-' . $available . '.png' );
			}
		}
		return self::asset( 'helanak-icon-512.png' );
	}

	public static function favicon(): void {
		if ( ! get_option( 'site_icon' ) ) {
			echo '<link rel="shortcut icon" href="' . esc_url( self::asset( 'helanak-favicon.ico' ) ) . '">' . "\n";
			echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( self::asset( 'helanak-favicon.svg' ) ) . '">' . "\n";
		}
	}

	public static function login_assets(): void {
		wp_enqueue_style( 'helanak-login-brand', HELANAK_THEME_URI . '/assets/css/login-brand.css', array(), HELANAK_THEME_VERSION );
	}

	public static function login_url(): string {
		return home_url( '/' );
	}

	public static function login_title(): string {
		return get_bloginfo( 'name' );
	}

	/** Use a mail-compatible PNG when the store has no custom email logo. */
	public static function email_logo( $value ): string {
		return $value ? (string) $value : self::asset( 'helanak-logo-no-tagline-360.png' );
	}

	public static function email_styles( string $css ): string {
		if ( get_option( 'woocommerce_email_header_image' ) === self::asset( 'helanak-logo-no-tagline-360.png' ) ) {
			$css .= "\n#template_header_image img { width: 180px; max-width: 100%; height: auto; }";
		}
		return $css;
	}
}
