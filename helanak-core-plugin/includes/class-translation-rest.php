<?php
/** Authenticated, conflict-checked translation inventory and batch updates. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Helanak_Core_Translation_REST extends WP_REST_Controller {

	public function register_routes() {
		register_rest_route( 'helanak/v1', '/translations', array(
			array( 'methods' => WP_REST_Server::READABLE, 'permission_callback' => array( $this, 'allowed' ), 'callback' => array( $this, 'inventory' ), 'args' => array(
				'kind' => array( 'type' => 'string', 'enum' => array( 'post', 'term', 'attribute' ), 'default' => 'post' ),
				'page' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 1 ), 'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 100 ),
			) ),
			array( 'methods' => WP_REST_Server::CREATABLE, 'permission_callback' => array( $this, 'allowed' ), 'callback' => array( $this, 'update' ), 'args' => array(
				'entries' => array( 'required' => true, 'type' => 'array', 'minItems' => 1, 'maxItems' => 100, 'items' => array( 'type' => 'object', 'additionalProperties' => false,
					'required' => array( 'kind', 'id', 'field', 'value', 'source_hash', 'value_hash' ), 'properties' => array(
						'kind' => array( 'type' => 'string', 'enum' => array( 'post', 'term', 'attribute' ) ), 'id' => array( 'type' => 'integer', 'minimum' => 0 ),
						'field' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 300 ), 'value' => array( 'type' => 'string', 'maxLength' => 100000 ),
						'source_hash' => array( 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$' ), 'value_hash' => array( 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$' ),
					) ) ),
			) ),
		) );
	}

	public function allowed(): bool { return current_user_can( 'manage_options' ); }

	private function fields( string $kind, int $id ): array {
		if ( 'attribute' !== $kind && $id < 1 ) { return array(); }
		if ( 'post' === $kind ) {
			$post = get_post( $id );
			return $post && in_array( $post->post_type, array( 'product', 'product_variation', 'post', 'page', 'attachment' ), true ) && current_user_can( 'edit_post', $id ) ? Helanak_Core_Translation_Admin::fields( $post ) : array();
		}
		if ( 'term' === $kind ) {
			$term = get_term( $id );
			if ( ! $term instanceof WP_Term || ! in_array( $term->taxonomy, Helanak_Core_Content_Translations::taxonomies(), true ) || ! current_user_can( get_taxonomy( $term->taxonomy )->cap->edit_terms ) ) { return array(); }
			return array( 'name' => $term->name, 'description' => $term->description );
		}
		return 'attribute' === $kind && 0 === $id ? array_fill_keys( Helanak_Core_Translation_Admin::dictionary_sources(), '' ) : array();
	}

	private function key( string $kind, int $id, string $field ): string {
		return 'term' === $kind && 'name' === $field ? Helanak_Core_Content_Translations::term_name_key( get_term( $id )->taxonomy ) : '_helanak_en_' . $field;
	}
	private function value( string $kind, int $id, string $field ): string {
		if ( 'attribute' === $kind ) { $dictionary = get_option( Helanak_Core_Content_Translations::DICTIONARY, array() ); return (string) ( $dictionary[ $field ] ?? '' ); }
		return (string) ( 'term' === $kind ? get_term_meta( $id, $this->key( $kind, $id, $field ), true ) : get_post_meta( $id, $this->key( $kind, $id, $field ), true ) );
	}
	private function record( string $kind, int $id ): array {
		$record = array( 'kind' => $kind, 'id' => $id, 'fields' => array() );
		if ( 'post' === $kind ) { $post = get_post( $id ); $record += array( 'type' => $post->post_type, 'parent' => (int) $post->post_parent, 'status' => $post->post_status ); }
		if ( 'term' === $kind ) { $record['taxonomy'] = get_term( $id )->taxonomy; }
		foreach ( $this->fields( $kind, $id ) as $field => $source ) {
			$value = $this->value( $kind, $id, $field );
			$record['fields'][] = array( 'field' => $field, 'source' => $source, 'value' => $value, 'source_hash' => hash( 'sha256', $source ), 'value_hash' => hash( 'sha256', $value ) );
		}
		return $record;
	}

	public function inventory( WP_REST_Request $request ) {
		$kind = $request['kind'];
		$offset = ( $request['page'] - 1 ) * $request['per_page'];
		if ( 'post' === $kind ) {
			$query = new WP_Query( array( 'post_type' => array( 'product', 'product_variation', 'post', 'page', 'attachment' ), 'post_status' => array( 'publish', 'draft', 'private', 'inherit' ), 'posts_per_page' => $request['per_page'], 'offset' => $offset, 'orderby' => 'ID', 'order' => 'ASC' ) );
			$ids = wp_list_pluck( $query->posts, 'ID' );
			$total = $query->found_posts;
		} elseif ( 'term' === $kind ) {
			$ids = get_terms( array( 'taxonomy' => Helanak_Core_Content_Translations::taxonomies(), 'hide_empty' => false, 'fields' => 'ids', 'number' => $request['per_page'], 'offset' => $offset, 'orderby' => 'term_id' ) );
			$total = wp_count_terms( array( 'taxonomy' => Helanak_Core_Content_Translations::taxonomies(), 'hide_empty' => false ) );
			if ( is_wp_error( $ids ) || is_wp_error( $total ) ) { return new WP_Error( 'helanak_inventory', __( 'Translation inventory could not be read.', 'helanak-core' ), array( 'status' => 500 ) ); }
		} else { $ids = $offset ? array() : array( 0 ); $total = 1; }
		$data = array_map( function ( $id ) use ( $kind ) { return $this->record( $kind, (int) $id ); }, $ids );
		$response = rest_ensure_response( $data );
		$response->header( 'X-WP-Total', (int) $total );
		$response->header( 'X-WP-TotalPages', (int) ceil( $total / $request['per_page'] ) );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	public function update( WP_REST_Request $request ) {
		$entries = $request['entries'];
		$seen = array();
		foreach ( $entries as $entry ) {
			$fields = $this->fields( $entry['kind'], $entry['id'] );
			$key = $entry['kind'] . ':' . $entry['id'] . ':' . $entry['field'];
			if ( ! array_key_exists( $entry['field'], $fields ) || isset( $seen[ $key ] ) ) { return new WP_Error( 'helanak_translation_field', __( 'Unsupported or duplicate translation field.', 'helanak-core' ), array( 'status' => 400 ) ); }
			$seen[ $key ] = true;
			if ( ! hash_equals( hash( 'sha256', $fields[ $entry['field'] ] ), $entry['source_hash'] ) || ! hash_equals( hash( 'sha256', $this->value( $entry['kind'], $entry['id'], $entry['field'] ) ), $entry['value_hash'] ) ) {
				return new WP_Error( 'helanak_translation_conflict', __( 'Content changed after export. Refresh before updating translations.', 'helanak-core' ), array( 'status' => 409, 'field' => $key ) );
			}
		}
		$dictionary = get_option( Helanak_Core_Content_Translations::DICTIONARY, array() );
		$updated = array();
		foreach ( $entries as $entry ) {
			$value = Helanak_Core_Translation_Admin::clean( 'attribute' === $entry['kind'] ? 'name' : $entry['field'], $entry['value'] );
			if ( 'attribute' === $entry['kind'] ) { $dictionary[ $entry['field'] ] = $value; }
			elseif ( 'term' === $entry['kind'] ) { update_term_meta( $entry['id'], $this->key( 'term', $entry['id'], $entry['field'] ), wp_slash( $value ) ); }
			else { update_post_meta( $entry['id'], $this->key( 'post', $entry['id'], $entry['field'] ), wp_slash( $value ) ); }
			$updated[] = array( 'kind' => $entry['kind'], 'id' => $entry['id'], 'field' => $entry['field'], 'value_hash' => hash( 'sha256', $value ) );
		}
		if ( in_array( 'attribute', wp_list_pluck( $entries, 'kind' ), true ) ) { update_option( Helanak_Core_Content_Translations::DICTIONARY, $dictionary, false ); }
		return rest_ensure_response( array( 'updated' => $updated ) );
	}
}
