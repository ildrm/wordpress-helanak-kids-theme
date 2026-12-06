<?php
/** Canonical language URLs and indexable WooCommerce sitemap entries. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Helanak_Core_SEO {

	public static function init(): void {
		add_filter( 'rank_math/frontend/canonical', array( __CLASS__, 'canonical' ), 20 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'robots' ), 20 );
		add_filter( 'rank_math/sitemap/entry', array( __CLASS__, 'sitemap_entry' ), 20, 3 );
		add_filter( 'rank_math/sitemap/url', array( __CLASS__, 'sitemap_url' ), 20, 2 );
		foreach ( array( 'feed_link', 'taxonomy_feed_link', 'category_feed_link', 'tag_feed_link', 'post_comments_feed_link', 'post_type_archive_feed_link' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'feed_url' ), 20 );
		}
	}

	public static function private_page( int $id = 0 ): bool {
		if ( ! function_exists( 'wc_get_page_id' ) ) { return false; }
		if ( ! $id && ! is_page() ) { return false; }
		$id = $id ?: get_queried_object_id();
		return $id > 0 && in_array( $id, array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) ), true );
	}

	/** Sorting and filter combinations are useful to shoppers, not separate search landing pages. */
	public static function filtered_archive(): bool {
		if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_tax( get_object_taxonomies( 'product' ) ) ) ) { return false; }
		$keys = class_exists( 'Helanak_Core_Catalog_Filters' ) ? Helanak_Core_Catalog_Filters::request_keys() : array();
		$keys[] = 'orderby';
		foreach ( $keys as $key ) {
			$value = $_GET[ $key ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only request classification.
			if ( is_array( $value ) ? (bool) array_filter( $value, static function ( $item ) { return is_scalar( $item ) && '' !== (string) $item; } ) : ( is_scalar( $value ) && '' !== (string) $value ) ) { return true; }
		}
		return false;
	}

	public static function robots( array $robots ): array {
		if ( self::private_page() || self::filtered_archive() ) { $robots['index'] = 'noindex'; }
		return $robots;
	}

	/** Keep an archive's page number and each language's own canonical; discard tracking/filter state. */
	public static function canonical( string $url ): string {
		if ( wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { return $url; }
		if ( is_paged() ) { $url = get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false ); }
		$remove = array( 'lang', 'orderby', 'gclid', 'fbclid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id' );
		if ( class_exists( 'Helanak_Core_Catalog_Filters' ) && ! is_search() ) { $remove = array_merge( $remove, Helanak_Core_Catalog_Filters::request_keys() ); }
		$url = remove_query_arg( $remove, $url );
		return Helanak_Core_Content_Translations::active() ? add_query_arg( 'lang', 'en', $url ) : $url;
	}

	public static function sitemap_entry( $url, string $type, $object ) {
		if ( ! is_array( $url ) || empty( $url['loc'] ) ) { return $url; }
		if ( 'post' === $type && isset( $object->ID ) ) {
			if ( self::private_page( (int) $object->ID ) || ! empty( $object->post_password ) ) { return false; }
			$url['helanak_english'] = '' !== (string) get_post_meta( $object->ID, '_helanak_en_title', true );
		} elseif ( 'term' === $type && isset( $object->term_id, $object->taxonomy ) ) {
			$url['helanak_english'] = '' !== (string) get_term_meta( $object->term_id, Helanak_Core_Content_Translations::term_name_key( $object->taxonomy ), true ) || ! preg_match( '/[\x{0600}-\x{06FF}]/u', $object->name );
		}
		$url['loc'] = remove_query_arg( 'lang', $url['loc'] );
		return $url;
	}

	/** Add translated canonical URLs, preserving Rank Math's lastmod and image markup. */
	public static function sitemap_url( string $xml, array $url ): string {
		if ( empty( $url['loc'] ) || wp_parse_url( $url['loc'], PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { return $xml; }
		$base = remove_query_arg( 'lang', $url['loc'] );
		$xml = preg_replace_callback( '/<loc>[^<]*<\/loc>/', static function () use ( $base ) { return '<loc>' . esc_xml( $base ) . '</loc>'; }, $xml, 1 );
		$translated = ! empty( $url['helanak_english'] ) || untrailingslashit( $base ) === untrailingslashit( home_url( '/' ) );
		if ( function_exists( 'wc_get_page_permalink' ) && remove_query_arg( 'lang', wc_get_page_permalink( 'shop' ) ) === $base ) { $translated = true; }
		// HTML hreflang remains available when a custom sitemap page size leaves no room to double URLs.
		if ( class_exists( '\RankMath\Helper' ) && (int) \RankMath\Helper::get_settings( 'sitemap.items_per_page' ) > 25000 ) { $translated = false; }
		if ( ! $translated ) { return $xml; }
		$english = add_query_arg( 'lang', 'en', $base );
		return $xml . preg_replace_callback( '/<loc>[^<]*<\/loc>/', static function () use ( $english ) { return '<loc>' . esc_xml( $english ) . '</loc>'; }, $xml, 1 );
	}

	/** WordPress appends /feed/ after a permalink query; put the language query after the feed path. */
	public static function feed_url( string $url ): string {
		if ( ! Helanak_Core_Content_Translations::active() ) { return $url; }
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$language = $query['lang'] ?? '';
		if ( is_string( $language ) && preg_match( '#^en(/feed(?:/(?:rss|rss2|atom|rdf))?/?)$#', $language, $match ) ) {
			$parts = explode( '?', remove_query_arg( 'lang', $url ), 2 );
			$url = trailingslashit( $parts[0] ) . ltrim( $match[1], '/' ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
		}
		return add_query_arg( 'lang', 'en', $url );
	}
}
