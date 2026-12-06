<?php
/** Editable English content on the same WordPress/WooCommerce records. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Helanak_Core_Content_Translations {

	const DICTIONARY = 'helanak_english_attribute_text';
	public static function init(): void {
		add_filter( 'the_title', array( __CLASS__, 'title' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'content' ), 5 );
		add_filter( 'get_the_excerpt', array( __CLASS__, 'excerpt' ), 5, 2 );
		add_filter( 'woocommerce_short_description', array( __CLASS__, 'short_description' ), 5 );
		add_filter( 'woocommerce_product_title', array( __CLASS__, 'product_title' ), 10, 2 );
		foreach ( array( 'product', 'product_variation' ) as $type ) {
			add_filter( 'woocommerce_' . $type . '_get_name', array( __CLASS__, 'product_name' ), 10, 2 );
			add_filter( 'woocommerce_' . $type . '_get_description', array( __CLASS__, 'product_description' ), 10, 2 );
			add_filter( 'woocommerce_' . $type . '_get_short_description', array( __CLASS__, 'product_excerpt' ), 10, 2 );
		}
		add_filter( 'get_term', array( __CLASS__, 'term' ) );
		add_filter( 'get_terms', array( __CLASS__, 'terms' ) );
		add_filter( 'woocommerce_get_product_terms', array( __CLASS__, 'product_terms' ), 10, 4 );
		add_filter( 'woocommerce_attribute_label', array( __CLASS__, 'attribute_label' ) );
		add_filter( 'woocommerce_variation_option_name', array( __CLASS__, 'text' ) );
		add_filter( 'woocommerce_display_product_attributes', array( __CLASS__, 'display_attributes' ), 10, 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'image_attributes' ), 10, 2 );
		add_filter( 'wp_get_attachment_caption', array( __CLASS__, 'caption' ), 10, 2 );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_image' ), 10, 3 );
		add_filter( 'posts_search', array( __CLASS__, 'search' ), 20, 2 );
		add_filter( 'document_title_parts', array( __CLASS__, 'document_title' ) );
		add_filter( 'option_blogname', array( __CLASS__, 'site_name' ) );
		foreach ( array( 'post_link', 'post_type_link', 'page_link', 'term_link' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'english_url' ) );
		}
		add_action( 'wp_head', array( __CLASS__, 'alternate_links' ), 5 );
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'schema' ), 100 );
		foreach ( array( 'rank_math/frontend/title', 'rank_math/opengraph/facebook/title', 'rank_math/opengraph/twitter/title' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'seo_title' ) );
		}
		foreach ( array( 'rank_math/frontend/description', 'rank_math/opengraph/facebook/description', 'rank_math/opengraph/twitter/description' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'seo_description' ) );
		}
		Helanak_Core_Translation_Admin::init();
		add_action( 'rest_api_init', static function () { ( new Helanak_Core_Translation_REST() )->register_routes(); } );
	}

	/** Never translate editable/admin/API source data or background operations. */
	public static function active(): bool {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || 'en' !== Helanak_Core_Language_Switcher::current_lang() ) { return false; }
		if ( is_admin() ) {
			$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			return wp_doing_ajax() && in_array( $action, array( 'helanak_quick_view', 'helanak_search_suggest', 'helanak_compare' ), true );
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$route = $GLOBALS['wp']->query_vars['rest_route'] ?? '';
			return 0 === strpos( $route, '/wc/store/' );
		}
		return true;
	}

	public static function post_value( int $id, string $field, string $fallback ): string {
		if ( ! self::active() ) { return $fallback; }
		if ( in_array( $field, array( 'content', 'excerpt' ), true ) && post_password_required( $id ) ) { return $fallback; }
		$value = get_post_meta( $id, '_helanak_en_' . $field, true );
		return is_string( $value ) && '' !== $value ? $value : $fallback;
	}

	public static function title( string $title, int $id = 0 ): string { return self::post_value( $id, 'title', $title ); }
	public static function content( string $content ): string { return self::post_value( (int) get_the_ID(), 'content', $content ); }
	public static function excerpt( string $excerpt, $post ): string { return self::post_value( (int) $post->ID, 'excerpt', $excerpt ); }
	public static function product_description( string $value, $product ): string { return self::post_value( $product->get_id(), 'content', $value ); }
	public static function product_excerpt( string $value, $product ): string { return self::post_value( $product->get_id(), 'excerpt', $value ); }
	public static function product_title( string $value, $product ): string { return self::post_value( $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id(), 'title', $value ); }
	/** The native single-product template reads the raw post excerpt, bypassing WC getters. */
	public static function short_description( string $value ): string {
		global $post;
		return $post instanceof WP_Post && 'product' === $post->post_type ? self::post_value( $post->ID, 'excerpt', $value ) : $value;
	}
	public static function caption( $caption, int $id ) { return self::post_value( $id, 'caption', (string) $caption ); }

	public static function product_name( string $name, $product ): string {
		if ( ! self::active() ) { return $name; }
		if ( $product->is_type( 'variation' ) ) {
			$parent = get_post_meta( $product->get_parent_id(), '_helanak_en_title', true );
			if ( $parent ) {
				$parts = array();
				foreach ( $product->get_variation_attributes() as $key => $value ) {
					if ( '' === $value ) { continue; }
					$taxonomy = rawurldecode( str_replace( 'attribute_', '', $key ) );
					$term = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $value, $taxonomy ) : null;
					$parts[] = $term instanceof WP_Term ? $term->name : self::text( rawurldecode( $value ) );
				}
				$details = implode( ', ', $parts );
				return $parent . ( $details ? ' – ' . $details : '' );
			}
		}
		return self::post_value( $product->get_id(), 'title', $name );
	}

	public static function term_name_key( string $taxonomy ): string {
		if ( 'product_cat' === $taxonomy ) { return Helanak_Core_Category_Theme::META_LABEL_EN; }
		if ( 'age_range' === $taxonomy ) { return Helanak_Core_Age_Taxonomy::META_LABEL_EN; }
		return '_helanak_en_name';
	}

	public static function taxonomies(): array {
		return array_values( array_filter( get_taxonomies(), static function ( $name ) {
			return in_array( $name, array( 'category', 'post_tag', 'product_cat', 'product_tag', 'product_brand', 'age_range' ), true ) || 0 === strpos( $name, 'pa_' );
		} ) );
	}

	/** Clone before changing display labels: the shared term cache stays original. */
	public static function term( $term ) {
		if ( ! self::active() || ! $term instanceof WP_Term || ! in_array( $term->taxonomy, self::taxonomies(), true ) ) { return $term; }
		$copy = clone $term;
		$name = get_term_meta( $term->term_id, self::term_name_key( $term->taxonomy ), true );
		$description = get_term_meta( $term->term_id, '_helanak_en_description', true );
		if ( is_string( $name ) && '' !== $name ) { $copy->name = $name; }
		if ( is_string( $description ) && '' !== $description ) { $copy->description = $description; }
		return $copy;
	}

	public static function terms( $terms ) { return is_array( $terms ) ? array_map( array( __CLASS__, 'term' ), $terms ) : $terms; }
	public static function product_terms( array $terms, int $id, string $taxonomy, array $args ): array {
		if ( self::active() && 'names' === ( $args['fields'] ?? '' ) ) {
			return array_map( static function ( $name ) use ( $taxonomy ) {
				$term = get_term_by( 'name', $name, $taxonomy );
				return $term instanceof WP_Term ? $term->name : $name;
			}, $terms );
		}
		return $terms;
	}

	public static function text( string $text ): string {
		if ( ! self::active() ) { return $text; }
		$dictionary = get_option( self::DICTIONARY, array() );
		$value = $dictionary[ $text ] ?? $dictionary[ rawurldecode( $text ) ] ?? '';
		return '' !== $value ? $value : $text;
	}
	public static function attribute_label( $label ) {
		if ( ! is_string( $label ) ) { return $label; }
		$value = self::text( 'label:' . $label );
		return 'label:' . $label === $value ? $label : $value;
	}

	public static function display_attributes( array $rows, $product ): array {
		if ( ! self::active() ) { return $rows; }
		foreach ( $product->get_attributes() as $attribute ) {
			$key = 'attribute_' . sanitize_title_with_dashes( $attribute->get_name() );
			if ( ! $attribute->is_taxonomy() && isset( $rows[ $key ] ) ) {
				$rows[ $key ]['label'] = self::attribute_label( $attribute->get_name() );
				$rows[ $key ]['value'] = wpautop( implode( ', ', array_map( static function ( $value ) { return esc_html( self::text( $value ) ); }, $attribute->get_options() ) ) );
			}
		}
		return $rows;
	}

	public static function image_attributes( array $attributes, $attachment ): array {
		if ( self::active() ) {
			$alt = self::post_value( $attachment->ID, 'alt', '' );
			if ( '' !== $alt ) { $attributes['alt'] = $alt; }
			if ( isset( $attributes['title'] ) ) { $attributes['title'] = self::post_value( $attachment->ID, 'title', $attributes['title'] ); }
			if ( isset( $attributes['data-caption'] ) ) { $attributes['data-caption'] = self::post_value( $attachment->ID, 'caption', $attributes['data-caption'] ); }
		}
		return $attributes;
	}

	public static function variation_image( array $data, $product, $variation ): array {
		if ( self::active() && ! empty( $data['image'] ) ) {
			$data['image']['alt'] = self::post_value( $variation->get_image_id(), 'alt', $product->get_name() );
		}
		return $data;
	}

	/** Match English names with the same taxonomy, stock, price and visibility constraints. */
	public static function search( string $search, WP_Query $query ): string {
		global $wpdb;
		if ( ! self::active() || ! $search || ! $query->get( 's' ) ) { return $search; }
		$clauses = array();
		$columns = array_intersect( (array) ( $query->get( 'search_columns' ) ?: array( 'post_title', 'post_excerpt', 'post_content' ) ), array( 'post_title', 'post_excerpt', 'post_content' ) );
		$fields = array( 'post_title' => 'title', 'post_excerpt' => 'excerpt', 'post_content' => 'content' );
		$prefix = apply_filters( 'wp_query_search_exclusion_prefix', '-' );
		$wildcard = $query->get( 'exact' ) ? '' : '%';
		foreach ( (array) $query->get( 'search_terms' ) as $word ) {
			$exclude = $prefix && 0 === strpos( $word, $prefix );
			$word = $exclude ? substr( $word, strlen( $prefix ) ) : $word;
			$matches = array();
			foreach ( $columns as $column ) {
				$expression = "COALESCE(NULLIF((SELECT helanak_en_search.meta_value FROM {$wpdb->postmeta} helanak_en_search WHERE helanak_en_search.post_id = {$wpdb->posts}.ID AND helanak_en_search.meta_key = '_helanak_en_" . $fields[ $column ] . "' LIMIT 1), ''), {$wpdb->posts}.{$column})";
				$matches[] = $wpdb->prepare( $expression . ( $exclude ? ' NOT LIKE %s' : ' LIKE %s' ), $wildcard . $wpdb->esc_like( $word ) . $wildcard );
			}
			if ( $matches ) { $clauses[] = '(' . implode( $exclude ? ' AND ' : ' OR ', $matches ) . ')'; }
		}
		if ( ! $clauses ) { return $search; }
		return ' AND (' . implode( ' AND ', $clauses ) . ')' . ( is_user_logged_in() ? '' : " AND ({$wpdb->posts}.post_password = '')" );
	}

	public static function document_title( array $parts ): array {
		if ( self::active() && is_singular() ) { $parts['title'] = self::title( $parts['title'] ?? '', get_queried_object_id() ); }
		return $parts;
	}
	public static function seo_title( string $title ): string {
		if ( is_front_page() ) {
			$title = self::site_text( 'home_seo_title', __( 'Helanak | Baby & Kids Store', 'helanak-core' ) );
		} elseif ( self::active() ) {
			if ( is_search() ) {
				/* translators: %s: the visitor's search query. */
				$title = sprintf( __( 'Search results for “%s”', 'helanak-core' ), get_search_query( false ) ) . ' | Helanak';
			} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
				$title = self::post_value( wc_get_page_id( 'shop' ), 'seo_title', 'Shop | Helanak' );
			} elseif ( is_singular() ) {
				$title = self::post_value( get_queried_object_id(), 'seo_title', self::title( $title, get_queried_object_id() ) . ' | Helanak' );
			} else {
				$term = get_queried_object();
				if ( $term instanceof WP_Term ) { $title = self::term( $term )->name . ' | Helanak'; }
			}
		}
		if ( is_paged() && ! preg_match( '/(?:Page|صفحه[ٔ‌]?)\s*[0-9۰-۹]+/iu', $title ) ) {
			/* translators: %d: archive page number. */
			$title .= ' | ' . sprintf( __( 'Page %d', 'helanak-core' ), max( 1, (int) get_query_var( 'paged' ) ) );
		}
		return $title;
	}
	public static function seo_description( string $description ): string {
		if ( is_front_page() ) { return self::site_text( 'home_seo_description', __( 'Discover baby clothing, bedding, toys and everyday essentials at Helanak.', 'helanak-core' ) ); }
		if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
			$id = wc_get_page_id( 'shop' );
			$default = __( 'Browse baby clothing, bedding, toys and everyday essentials at Helanak. Find products by category, age and the details that matter to your family.', 'helanak-core' );
			return self::active() ? self::post_value( $id, 'seo_description', $default ) : ( get_post_meta( $id, 'rank_math_description', true ) ?: $default );
		}
		$term = get_queried_object();
		if ( $term instanceof WP_Term && ( self::active() || '' === trim( $description ) ) ) {
			$term = self::term( $term );
			/* translators: %s: product category, tag, age range or brand name. */
			return wp_html_excerpt( wp_strip_all_tags( $term->description ?: sprintf( __( 'Explore %s at Helanak.', 'helanak-core' ), $term->name ) ), 160, '…' );
		}
		if ( ! self::active() ) { return $description; }
		if ( ! is_singular() ) { return $description; }
		$id = get_queried_object_id();
		if ( post_password_required( $id ) ) { return $description; }
		$fallback = get_post_meta( $id, '_helanak_en_excerpt', true ) ?: get_post_meta( $id, '_helanak_en_content', true );
		return self::post_value( $id, 'seo_description', $fallback ? wp_html_excerpt( wp_strip_all_tags( $fallback ), 160, '…' ) : $description );
	}

	public static function site_text( string $key, string $fallback ): string {
		$text = get_option( 'helanak_site_text', array() );
		return $text[ Helanak_Core_Language_Switcher::current_lang() ][ $key ] ?? $fallback;
	}

	/** Rank Math also reads raw post fields for schema; translate text without touching offers. */
	public static function schema( array $data ): array {
		if ( ! self::active() ) { return $data; }
		$id = get_queried_object_id();
		$thumbnail = $id ? get_post_thumbnail_id( $id ) : 0;
		$image_url = $thumbnail ? wp_get_attachment_url( $thumbnail ) : '';
		foreach ( $data as &$entity ) {
			if ( ! is_array( $entity ) ) { continue; }
			$types = (array) ( $entity['@type'] ?? array() );
			if ( in_array( 'Product', $types, true ) && is_singular( 'product' ) && ! post_password_required( $id ) ) {
				$entity['name'] = self::post_value( $id, 'title', (string) ( $entity['name'] ?? '' ) );
				$description = self::post_value( $id, 'excerpt', '' ) ?: self::post_value( $id, 'content', (string) ( $entity['description'] ?? '' ) );
				$entity['description'] = wp_strip_all_tags( strip_shortcodes( $description ), true );
			}
			if ( in_array( 'ImageObject', $types, true ) && $image_url && ( $entity['url'] ?? '' ) === $image_url && isset( $entity['caption'] ) ) {
				$entity['caption'] = self::post_value( $thumbnail, 'caption', (string) $entity['caption'] );
			}
			if ( in_array( 'WebSite', $types, true ) && isset( $entity['potentialAction']['target'] ) && is_string( $entity['potentialAction']['target'] ) ) {
				$entity['potentialAction']['target'] = str_replace( '%7Bsearch_term_string%7D', '{search_term_string}', self::english_url( $entity['potentialAction']['target'] ) );
			}
			$entity = self::schema_brand( $entity );
		}
		unset( $entity );
		return $data;
	}

	private static function schema_brand( array $entity ): array {
		$site_id = trailingslashit( home_url() );
		if ( isset( $entity['name'], $entity['@id'] ) && in_array( $entity['@id'], array( $site_id, $site_id . '#organization', $site_id . '#website' ), true ) ) {
			$entity['name'] = self::site_name( (string) $entity['name'] );
		}
		foreach ( $entity as &$value ) { if ( is_array( $value ) ) { $value = self::schema_brand( $value ); } }
		unset( $value );
		return $entity;
	}

	public static function english_url( string $url ): string { return self::active() ? add_query_arg( 'lang', 'en', $url ) : $url; }
	public static function site_name( string $value ): string {
		if ( self::active() ) {
			foreach ( explode( '|', $value ) as $part ) { if ( trim( $part ) && ! preg_match( '/[\x{0600}-\x{06FF}]/u', $part ) ) { return trim( $part ); } }
		}
		return $value;
	}
	public static function alternate_links(): void {
		if ( is_404() || is_search() || Helanak_Core_SEO::private_page() || Helanak_Core_SEO::filtered_archive() || ( is_singular() && post_password_required() ) ) { return; }
		if ( class_exists( '\RankMath\Paper\Paper' ) && 'noindex' === ( \RankMath\Paper\Paper::get()->get_robots()['index'] ?? '' ) ) { return; }
		$url = remove_query_arg( 'lang', Helanak_Core_SEO::canonical( get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false ) ) );
		foreach ( array( 'fa-IR' => $url, 'en-US' => add_query_arg( 'lang', 'en', $url ), 'x-default' => $url ) as $language => $link ) {
			echo '<link rel="alternate" hreflang="' . esc_attr( $language ) . '" href="' . esc_url( $link ) . '">' . "\n";
		}
	}
}
