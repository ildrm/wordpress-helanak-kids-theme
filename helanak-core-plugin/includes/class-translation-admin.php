<?php
/** Merchant editors for English content; standard WordPress fields remain Persian. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Helanak_Core_Translation_Admin {

	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_post' ) );
		add_action( 'init', array( __CLASS__, 'term_hooks' ), 30 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_filter( 'attachment_fields_to_edit', array( __CLASS__, 'media_fields' ), 10, 2 );
		add_filter( 'attachment_fields_to_save', array( __CLASS__, 'save_media' ), 10, 2 );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'variation_field' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
	}

	public static function fields( WP_Post $post ): array {
		if ( 'attachment' === $post->post_type ) { return array( 'alt' => get_post_meta( $post->ID, '_wp_attachment_image_alt', true ), 'title' => $post->post_title, 'caption' => $post->post_excerpt ); }
		if ( 'product_variation' === $post->post_type ) { return array( 'content' => get_post_meta( $post->ID, '_variation_description', true ) ); }
		$fields = array( 'title' => $post->post_title, 'content' => $post->post_content, 'excerpt' => $post->post_excerpt,
			'seo_title' => get_post_meta( $post->ID, 'rank_math_title', true ), 'seo_description' => get_post_meta( $post->ID, 'rank_math_description', true ) );
		if ( 'product' === $post->post_type ) {
			$fields['age_suitability'] = get_post_meta( $post->ID, '_helanak_age_suitability', true );
			$fields['choking_text'] = get_post_meta( $post->ID, '_helanak_choking_hazard_text', true );
			$fields['certification'] = get_post_meta( $post->ID, '_helanak_safety_certification', true );
		}
		return $fields;
	}

	public static function labels(): array {
		return array( 'title' => __( 'English title', 'helanak-core' ), 'content' => __( 'English description / content', 'helanak-core' ),
			'excerpt' => __( 'English short description / excerpt', 'helanak-core' ), 'seo_title' => __( 'English SEO title', 'helanak-core' ),
			'seo_description' => __( 'English SEO description', 'helanak-core' ), 'age_suitability' => __( 'English age suitability note', 'helanak-core' ),
			'choking_text' => __( 'English choking hazard text', 'helanak-core' ), 'certification' => __( 'English material / certification', 'helanak-core' ) );
	}

	public static function boxes(): void {
		foreach ( array( 'post', 'page', 'product' ) as $type ) {
			add_meta_box( 'helanak-english-content', __( 'English content — Helanak', 'helanak-core' ), array( __CLASS__, 'box' ), $type, 'normal', 'default', array( '__block_editor_compatible_meta_box' => true ) );
		}
	}

	public static function box( WP_Post $post ): void {
		wp_nonce_field( 'helanak_content_translation', 'helanak_translation_nonce' );
		echo '<p>' . esc_html__( 'Edit Persian content in the standard fields above. Edit its English version here. Product IDs, prices, stock and attribute values are shared between languages.', 'helanak-core' ) . '</p>';
		$labels = self::labels();
		foreach ( self::fields( $post ) as $field => $source ) {
			$value = get_post_meta( $post->ID, '_helanak_en_' . $field, true );
			echo '<p><label for="helanak-en-' . esc_attr( $field ) . '"><strong>' . esc_html( $labels[ $field ] ) . '</strong></label></p><div dir="ltr">';
			if ( in_array( $field, array( 'content', 'excerpt' ), true ) ) {
				wp_editor( $value, 'helanak-en-' . $field, array( 'textarea_name' => 'helanak_en[' . $field . ']', 'textarea_rows' => 'content' === $field ? 12 : 4, 'media_buttons' => false, 'tinymce' => array( 'directionality' => 'ltr' ) ) );
			} else {
				echo '<textarea class="widefat" id="helanak-en-' . esc_attr( $field ) . '" name="helanak_en[' . esc_attr( $field ) . ']" rows="2">' . esc_textarea( $value ) . '</textarea>';
			}
			echo '</div>';
		}
	}

	public static function clean( string $field, string $value ): string {
		return in_array( $field, array( 'content', 'excerpt', 'description' ), true ) ? wp_kses_post( $value ) : sanitize_text_field( $value );
	}

	public static function save_post( int $id ): void {
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ) { return; }
		$nonce = isset( $_POST['helanak_translation_nonce'] ) && is_string( $_POST['helanak_translation_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['helanak_translation_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'helanak_content_translation' ) || ! isset( $_POST['helanak_en'] ) || ! is_array( $_POST['helanak_en'] ) ) { return; }
		$post = get_post( $id );
		foreach ( self::fields( $post ) as $field => $source ) {
			if ( isset( $_POST['helanak_en'][ $field ] ) && is_string( $_POST['helanak_en'][ $field ] ) ) {
				update_post_meta( $id, '_helanak_en_' . $field, wp_slash( self::clean( $field, wp_unslash( $_POST['helanak_en'][ $field ] ) ) ) );
			}
		}
	}

	public static function term_hooks(): void {
		foreach ( Helanak_Core_Content_Translations::taxonomies() as $taxonomy ) {
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'term_fields' ), 20, 2 );
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'term_add' ) );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'save_term' ), 20, 3 );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_term' ), 20, 3 );
		}
	}

	public static function term_add( string $taxonomy ): void { self::term_editor( null, $taxonomy ); }
	public static function term_fields( WP_Term $term, string $taxonomy ): void { self::term_editor( $term, $taxonomy ); }
	private static function term_editor( ?WP_Term $term, string $taxonomy ): void {
		wp_nonce_field( 'helanak_term_translation', 'helanak_term_translation_nonce' );
		$fields = array( 'name' => __( 'English display title', 'helanak-core' ), 'description' => __( 'English description / content', 'helanak-core' ) );
		if ( in_array( $taxonomy, array( 'product_cat', 'age_range' ), true ) ) { unset( $fields['name'] ); }
		foreach ( $fields as $field => $label ) {
			$key = 'name' === $field ? Helanak_Core_Content_Translations::term_name_key( $taxonomy ) : '_helanak_en_description';
			$value = $term ? get_term_meta( $term->term_id, $key, true ) : '';
			echo $term ? '<tr class="form-field"><th><label>' . esc_html( $label ) . '</label></th><td>' : '<div class="form-field"><label>' . esc_html( $label ) . '</label>';
			echo '<textarea dir="ltr" class="large-text" aria-label="' . esc_attr( $label ) . '" name="helanak_term_en[' . esc_attr( $field ) . ']" rows="' . ( 'name' === $field ? '1' : '4' ) . '">' . esc_textarea( $value ) . '</textarea>';
			echo $term ? '</td></tr>' : '</div>';
		}
	}

	public static function save_term( int $id, int $tt_id, array $args ): void {
		$term = get_term( $id );
		$taxonomy = $term instanceof WP_Term ? get_taxonomy( $term->taxonomy ) : null;
		$nonce = isset( $_POST['helanak_term_translation_nonce'] ) && is_string( $_POST['helanak_term_translation_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['helanak_term_translation_nonce'] ) ) : '';
		if ( ! $taxonomy || ! current_user_can( $taxonomy->cap->edit_terms ) || ! wp_verify_nonce( $nonce, 'helanak_term_translation' ) ) { return; }
		foreach ( array( 'name', 'description' ) as $field ) {
			if ( isset( $_POST['helanak_term_en'][ $field ] ) && is_string( $_POST['helanak_term_en'][ $field ] ) ) {
				$key = 'name' === $field ? Helanak_Core_Content_Translations::term_name_key( $term->taxonomy ) : '_helanak_en_description';
				update_term_meta( $id, $key, wp_slash( self::clean( $field, wp_unslash( $_POST['helanak_term_en'][ $field ] ) ) ) );
			}
		}
	}

	public static function dictionary_sources(): array {
		static $cached = null;
		if ( null !== $cached ) { return $cached; }
		$sources = array();
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) { return $sources; }
		foreach ( wc_get_attribute_taxonomies() as $attribute ) { $sources[] = 'label:' . $attribute->attribute_label; }
		$posts = get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1 ) );
		update_postmeta_cache( wp_list_pluck( $posts, 'ID' ) );
		foreach ( $posts as $post ) {
			$attributes = get_post_meta( $post->ID, '_product_attributes', true );
			if ( ! is_array( $attributes ) ) { continue; }
			foreach ( $attributes as $attribute ) {
				if ( is_array( $attribute ) && isset( $attribute['name'] ) && is_string( $attribute['name'] ) && empty( $attribute['is_taxonomy'] ) ) {
					$sources[] = 'label:' . $attribute['name'];
					$values = isset( $attribute['value'] ) && is_string( $attribute['value'] ) ? explode( '|', $attribute['value'] ) : array();
					$sources = array_merge( $sources, array_map( 'trim', $values ) );
				}
			}
		}
		$sources = array_values( array_unique( array_filter( $sources ) ) );
		sort( $sources );
		$cached = $sources;
		return $sources;
	}

	public static function menu(): void {
		$hook = add_submenu_page( 'woocommerce', __( 'Bilingual content', 'helanak-core' ), __( 'Bilingual content', 'helanak-core' ), 'manage_options', 'helanak-translations', array( __CLASS__, 'page' ) );
		add_action( 'load-' . $hook, static function () { wp_enqueue_script( 'wp-api' ); } );
	}
	public static function settings(): void {
		register_setting( 'helanak_translations', Helanak_Core_Content_Translations::DICTIONARY, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_dictionary' ) ) );
		register_setting( 'helanak_translations', 'helanak_site_text', array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_site' ) ) );
	}
	public static function sanitize_dictionary( $input ): array {
		$output = array();
		foreach ( self::dictionary_sources() as $source ) {
			if ( isset( $input[ $source ] ) && is_string( $input[ $source ] ) ) { $output[ $source ] = sanitize_text_field( $input[ $source ] ); }
		}
		return $output;
	}
	public static function sanitize_site( $input ): array {
		$output = array();
		foreach ( array( 'fa', 'en' ) as $language ) {
			foreach ( apply_filters( 'helanak_site_text_fields', array() ) as $key => $default ) {
				if ( isset( $input[ $language ][ $key ] ) && is_string( $input[ $language ][ $key ] ) ) { $output[ $language ][ $key ] = sanitize_textarea_field( $input[ $language ][ $key ] ); }
			}
		}
		return $output;
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		echo '<div class="wrap"><h1>' . esc_html__( 'Bilingual content', 'helanak-core' ) . '</h1><p>' . esc_html__( 'Persian uses the standard WordPress fields. Open a product, page, post or taxonomy term to edit its English content. Attribute identifiers and variation values stay unchanged.', 'helanak-core' ) . '</p>';
		echo '<p><a href="#helanak-interface-copy">' . esc_html__( 'Other text on storefront pages', 'helanak-core' ) . '</a></p>';
		$posts = get_posts( array( 'post_type' => array( 'product', 'page', 'post' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1 ) );
		echo '<details><summary>' . esc_html__( 'Content translation status', 'helanak-core' ) . '</summary><ul>';
		foreach ( $posts as $post ) { echo '<li><a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html( $post->post_title ) . '</a> — <span dir="ltr">' . esc_html( get_post_meta( $post->ID, '_helanak_en_title', true ) ?: '—' ) . '</span></li>'; }
		echo '</ul></details><form method="post" action="options.php">';
		settings_fields( 'helanak_translations' );
		$site = get_option( 'helanak_site_text', array() );
		echo '<h2>' . esc_html__( 'Storefront text in both languages', 'helanak-core' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Text', 'helanak-core' ) . '</th><th>' . esc_html__( 'Persian', 'helanak-core' ) . '</th><th>English</th></tr></thead><tbody>';
		$fields = apply_filters( 'helanak_site_text_fields', array() );
		if ( isset( $fields['copy_ec79bb0af7'] ) ) {
			$fields = array( 'copy_ec79bb0af7' => $fields['copy_ec79bb0af7'] ) + $fields;
		}
		foreach ( $fields as $key => $default ) {
			$label = $default ? translate( $default, 'wp-helanak-kids-theme' ) : ( 'contact_address' === $key ? __( 'Contact address', 'helanak-core' ) : __( 'Support hours', 'helanak-core' ) );
			if ( 'copy_ec79bb0af7' === $key ) {
				$label = __( 'Homepage headline', 'helanak-core' );
			}
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( array( 'fa', 'en' ) as $lang ) {
				$switched = switch_to_locale( 'fa' === $lang ? 'fa_IR' : 'en_US' );
				$fallback = translate( $default, 'wp-helanak-kids-theme' );
				if ( $switched ) { restore_previous_locale(); }
				echo '<td><textarea class="large-text" dir="' . ( 'fa' === $lang ? 'rtl' : 'ltr' ) . '" aria-label="' . esc_attr( $label . ' (' . strtoupper( $lang ) . ')' ) . '" name="helanak_site_text[' . esc_attr( $lang ) . '][' . esc_attr( $key ) . ']" rows="3">' . esc_textarea( $site[ $lang ][ $key ] ?? $fallback ) . '</textarea></td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'English attribute labels and custom options', 'helanak-core' ) . '</h2><table class="widefat striped"><tbody>';
		$dictionary = get_option( Helanak_Core_Content_Translations::DICTIONARY, array() );
		foreach ( self::dictionary_sources() as $source ) {
			$label = 0 === strpos( $source, 'label:' ) ? substr( $source, 6 ) . ' — ' . __( 'Attribute label', 'helanak-core' ) : $source;
			echo '<tr><th>' . esc_html( $label ) . '</th><td><input class="large-text" dir="ltr" aria-label="' . esc_attr( $label ) . ' English" name="' . esc_attr( Helanak_Core_Content_Translations::DICTIONARY . '[' . $source . ']' ) . '" value="' . esc_attr( $dictionary[ $source ] ?? '' ) . '"></td></tr>';
		}
		echo '</tbody></table>';
		submit_button();
		echo '</form>';
		Helanak_Core_Storefront_Copy::render();
		echo '</div>';
	}

	public static function media_fields( array $fields, WP_Post $post ): array {
		$fields['helanak_en_alt'] = array( 'label' => __( 'English alternative text', 'helanak-core' ), 'input' => 'text', 'value' => get_post_meta( $post->ID, '_helanak_en_alt', true ) );
		$fields['helanak_en_title'] = array( 'label' => __( 'English title', 'helanak-core' ), 'input' => 'text', 'value' => get_post_meta( $post->ID, '_helanak_en_title', true ) );
		$fields['helanak_en_caption'] = array( 'label' => __( 'English caption', 'helanak-core' ), 'input' => 'textarea', 'value' => get_post_meta( $post->ID, '_helanak_en_caption', true ) );
		return $fields;
	}
	public static function save_media( array $post, array $attachment ): array {
		foreach ( array( 'alt', 'title', 'caption' ) as $field ) {
			if ( current_user_can( 'edit_post', $post['ID'] ) && isset( $attachment[ 'helanak_en_' . $field ] ) && is_string( $attachment[ 'helanak_en_' . $field ] ) ) { update_post_meta( $post['ID'], '_helanak_en_' . $field, wp_slash( sanitize_text_field( $attachment[ 'helanak_en_' . $field ] ) ) ); }
		}
		return $post;
	}
	public static function variation_field( $loop, $data, $variation ): void {
		woocommerce_wp_textarea_input( array( 'id' => 'helanak_en_variation_' . $loop, 'name' => 'helanak_en_variation[' . $loop . ']', 'label' => __( 'English variation description', 'helanak-core' ), 'value' => get_post_meta( $variation->ID, '_helanak_en_content', true ), 'wrapper_class' => 'form-row form-row-full' ) );
	}
	public static function save_variation( int $id, int $loop ): void {
		// WooCommerce validates its variation-save nonce before firing this hook.
		if ( current_user_can( 'edit_post', $id ) && isset( $_POST['helanak_en_variation'][ $loop ] ) && is_string( $_POST['helanak_en_variation'][ $loop ] ) ) { update_post_meta( $id, '_helanak_en_content', wp_slash( wp_kses_post( wp_unslash( $_POST['helanak_en_variation'][ $loop ] ) ) ) ); } // phpcs:ignore WordPress.Security.NonceVerification
	}
}
