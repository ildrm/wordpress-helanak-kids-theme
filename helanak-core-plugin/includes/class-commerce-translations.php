<?php
/** English copies of merchant-authored WooCommerce notices and gateway text. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Helanak_Core_Commerce_Translations {

	const PRIVACY_DEFAULT = 'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our [privacy_policy].';
	const PAYPAL_DEFAULT = 'Pay via PayPal; you can pay with your credit card if you do not have a PayPal account.';

	public static function init(): void {
		add_filter( 'woocommerce_get_settings_account', array( __CLASS__, 'privacy_settings' ) );
		foreach ( array( 'registration', 'checkout' ) as $context ) {
			add_filter( 'option_woocommerce_' . $context . '_privacy_policy_text', static function ( $text ) use ( $context ) {
				return Helanak_Core_Content_Translations::active() ? get_option( 'helanak_' . $context . '_privacy_text_en', self::PRIVACY_DEFAULT ) : $text;
			} );
		}
		add_filter( 'woocommerce_settings_api_form_fields_paypal', array( __CLASS__, 'paypal_fields' ) );
		add_filter( 'option_woocommerce_paypal_settings', array( __CLASS__, 'paypal_text' ) );
	}

	public static function privacy_settings( array $settings ): array {
		$output = array();
		foreach ( $settings as $setting ) {
			$output[] = $setting;
			foreach ( array( 'registration', 'checkout' ) as $context ) {
				if ( 'woocommerce_' . $context . '_privacy_policy_text' === ( $setting['id'] ?? '' ) ) {
					$output[] = array( 'title' => 'registration' === $context ? __( 'English registration privacy text', 'helanak-core' ) : __( 'English checkout privacy text', 'helanak-core' ),
						'id' => 'helanak_' . $context . '_privacy_text_en', 'type' => 'textarea', 'default' => self::PRIVACY_DEFAULT,
						'css' => 'min-width:50%;height:100px;direction:ltr;', 'desc' => __( 'Shown in English. Keep the [privacy_policy] placeholder for the policy link. Edit Persian in the standard field above.', 'helanak-core' ) );
				}
			}
		}
		return $output;
	}

	public static function paypal_fields( array $fields ): array {
		$fields['helanak_title_en'] = array( 'title' => __( 'English payment method title', 'helanak-core' ), 'type' => 'text', 'default' => 'PayPal' );
		$fields['helanak_description_en'] = array( 'title' => __( 'English payment method description', 'helanak-core' ), 'type' => 'textarea', 'default' => self::PAYPAL_DEFAULT );
		return $fields;
	}
	public static function paypal_text( $settings ) {
		if ( ! is_array( $settings ) ) { return $settings; }
		if ( Helanak_Core_Content_Translations::active() ) {
			$settings['title'] = $settings['helanak_title_en'] ?? 'PayPal';
			$settings['description'] = $settings['helanak_description_en'] ?? self::PAYPAL_DEFAULT;
		}
		return $settings;
	}
}
