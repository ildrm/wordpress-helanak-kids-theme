<?php
/** Editable marketing content for each storefront language. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function helanak_content_text( string $key, string $fallback ): string {
	if ( ! class_exists( 'Helanak_Core_Content_Translations' ) ) {
		return $fallback;
	}
	$value = Helanak_Core_Content_Translations::site_text( $key, $fallback );
	return 'copy_ec79bb0af7' === $key && '' === trim( $value ) ? $fallback : $value;
}

add_filter( 'helanak_site_text_fields', static function ( array $fields ): array {
	return array_merge( $fields, array(
		'copy_4984dd743e' => "Life's Sweetest Beginning...",
		'brand_tagline' => "Life's Sweetest Beginning...",
		'copy_ec79bb0af7' => 'Chosen with love to be by your side in life’s most beautiful moments',
		'copy_5a1077ee9f' => 'Explore clothes and toys by age, category, and the details that matter to your family.',
		'copy_6f16cbc94c' => 'Join the helanak club',
		'copy_c1c921665f' => 'New arrivals and little discoveries, delivered to your inbox.',
		'copy_b357b524e7' => 'Email address',
		'copy_492510e993' => 'Shop by category',
		'copy_a6323ba095' => 'Shop by age',
		'copy_f48a7d069c' => 'Sizes that grow with them',
		'copy_6ae5d0fbdf' => 'Meet our friends',
		'copy_a264ec9bb0' => 'The little companions who play along while you shop',
		'copy_ab1734971b' => 'A little world of discovery',
		'copy_9473715c17' => 'Explore clothes, toys, and everyday finds for little ones.',
		'copy_25f213c69f' => "We'd love to hear from you",
		'copy_3f69426f1e' => 'Questions about an order, sizing, or just want to say hi? Send us a message.',
		'copy_27648ccc93' => 'A little help, when you need it',
		'announcement' => 'Little discoveries for every stage of growing up',
		'home_seo_title' => 'Helanak | Baby & Kids Store',
		'home_seo_description' => 'Discover baby clothing, bedding, toys and everyday essentials at Helanak.',
		'contact_address' => '',
		'contact_hours' => '',
	) );
} );
