<?php
/** Variation prices and shipping measurements in WooCommerce Quick Edit. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Helanak_Core_Quick_Edit_Prices {

	const NONCE_ACTION = 'helanak_quick_edit_prices';
	private const MEASUREMENTS = array( 'weight', 'length', 'width', 'height' );
	private static $pending = array();

	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'woocommerce_product_quick_edit_end', array( __CLASS__, 'fields' ) );
		add_action( 'wp_ajax_helanak_quick_edit_prices', array( __CLASS__, 'load' ) );
		// Validate the whole variation batch before WordPress changes any product fields.
		add_action( 'wp_ajax_inline-save', array( __CLASS__, 'validate_request' ), 0 );
		add_action( 'woocommerce_product_quick_edit_save', array( __CLASS__, 'save' ) );
	}

	public static function assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-product' !== $screen->id ) {
			return;
		}
		wp_enqueue_style( 'helanak-quick-edit-prices', HELANAK_CORE_URL . 'assets/css/quick-edit-prices.css', array(), HELANAK_CORE_VERSION );
		wp_enqueue_script( 'helanak-quick-edit-prices', HELANAK_CORE_URL . 'assets/js/quick-edit-prices.js', array( 'jquery', 'inline-edit-post', 'woocommerce_quick-edit' ), HELANAK_CORE_VERSION, true );
		wp_localize_script( 'helanak-quick-edit-prices', 'helanakQuickPrices', array(
			'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			'loading' => __( 'Loading variation details…', 'helanak-core' ),
			'failed'  => __( 'Variation details could not be loaded. Try again.', 'helanak-core' ),
			'empty'   => __( 'This product has no variations. Add its sizes or models in the full product editor first.', 'helanak-core' ),
			'limit'   => __( 'Use the full product editor for products with more than 200 variations.', 'helanak-core' ),
		) );
	}

	public static function fields(): void {
		$weight_unit    = get_option( 'woocommerce_weight_unit', 'kg' );
		$dimension_unit = get_option( 'woocommerce_dimension_unit', 'cm' );
		$currency       = get_woocommerce_currency();
		?>
		<div class="helanak-quick-prices" hidden>
			<h4><?php esc_html_e( 'Variation prices and measurements', 'helanak-core' ); ?></h4>
			<p class="description"><?php esc_html_e( 'Leave weight or a dimension blank to use the main product’s value. Clear the sale price to remove the discount.', 'helanak-core' ); ?></p>
			<p class="helanak-quick-prices-status" role="status" aria-live="polite"></p>
			<button type="button" class="button helanak-quick-prices-retry" hidden><?php esc_html_e( 'Retry', 'helanak-core' ); ?></button>
			<div class="helanak-quick-prices-scroll">
				<table class="widefat striped helanak-quick-prices-table">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Variation', 'helanak-core' ); ?></th>
						<th scope="col" data-helanak-field="regular"><?php esc_html_e( 'Regular price', 'woocommerce' ); ?> (<?php echo esc_html( $currency ); ?>)</th>
						<th scope="col" data-helanak-field="sale"><?php esc_html_e( 'Sale price', 'woocommerce' ); ?> (<?php echo esc_html( $currency ); ?>)</th>
						<th scope="col" data-helanak-field="weight"><?php esc_html_e( 'Weight', 'woocommerce' ); ?> (<?php echo esc_html( $weight_unit ); ?>)</th>
						<th scope="col" data-helanak-field="length"><?php esc_html_e( 'Length', 'woocommerce' ); ?> (<?php echo esc_html( $dimension_unit ); ?>)</th>
						<th scope="col" data-helanak-field="width"><?php esc_html_e( 'Width', 'woocommerce' ); ?> (<?php echo esc_html( $dimension_unit ); ?>)</th>
						<th scope="col" data-helanak-field="height"><?php esc_html_e( 'Height', 'woocommerce' ); ?> (<?php echo esc_html( $dimension_unit ); ?>)</th>
					</tr></thead>
					<tbody></tbody>
				</table>
			</div>
			<input type="hidden" name="helanak_variation_prices" value="{}">
			<input type="hidden" name="helanak_quick_price_nonce" value="<?php echo esc_attr( wp_create_nonce( self::NONCE_ACTION ) ); ?>">
		</div>
		<?php
	}

	public static function fingerprint( WC_Product_Variation $variation ): string {
		return hash( 'sha256', $variation->get_regular_price( 'edit' ) . '|' . $variation->get_sale_price( 'edit' ) );
	}

	private static function measurements( WC_Product_Variation $variation ): array {
		$values = array();
		foreach ( self::MEASUREMENTS as $field ) {
			// Edit context omits the fallback to the main product's values.
			$values[ $field ] = $variation->{"get_{$field}"}( 'edit' );
		}
		return $values;
	}

	private static function measurement_fingerprint( array $values ): string {
		return hash( 'sha256', implode( '|', $values ) );
	}

	public static function load(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );
		$id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array(), 403 );
		}
		$product = wc_get_product( $id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			wp_send_json_error( array(), 400 );
		}
		$children = $product->get_children();
		if ( count( $children ) > 200 ) {
			wp_send_json_error( array( 'limit' => true ), 400 );
		}
		$rows = array();
		foreach ( $children as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof WC_Product_Variation || ! current_user_can( 'edit_post', $child_id ) ) {
				continue;
			}
			$label = wc_get_formatted_variation( $variation, true, true, false );
			$measurements = self::measurements( $variation );
			$rows[] = array(
				'id'                    => $child_id,
				'label'                 => wp_strip_all_tags( $label ?: '#' . $child_id ),
				'regular'               => wc_format_localized_price( $variation->get_regular_price( 'edit' ) ),
				'sale'                  => wc_format_localized_price( $variation->get_sale_price( 'edit' ) ),
				'original'              => self::fingerprint( $variation ),
				'measurements_original' => self::measurement_fingerprint( $measurements ),
			) + array_map( 'wc_format_localized_decimal', $measurements );
		}
		wp_send_json_success( array( 'rows' => $rows ) );
	}

	public static function price( $value ) {
		return self::parse_decimal( $value ) ?? new WP_Error( 'helanak_invalid_price', __( 'Enter a valid non-negative price.', 'helanak-core' ) );
	}

	/** Accept localized decimal/group separators and Persian/Arabic digits. */
	private static function parse_decimal( $value ): ?string {
		if ( ! is_string( $value ) || strlen( $value ) > 96 ) {
			return null;
		}
		$value = trim( strtr( $value, array_combine(
			preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ),
			str_split( '01234567890123456789' )
		) ) );
		if ( '' === $value ) {
			return '';
		}
		$decimal = wc_get_price_decimal_separator();
		$group   = wc_get_price_thousand_separator();
		$value   = str_replace( array( '٫', '٬' ), array( $decimal, $group ), $value );
		$integer = '[0-9]+';
		if ( '' !== $group && $decimal !== $group ) {
			$integer = '(?:[0-9]+|[0-9]{1,3}(?:' . preg_quote( $group, '/' ) . '[0-9]{3})+)';
		}
		if ( ! preg_match( '/^' . $integer . '(?:' . preg_quote( $decimal, '/' ) . '[0-9]+)?$/D', $value ) ) {
			return null;
		}
		if ( '' !== $group && $group !== $decimal ) {
			$value = str_replace( $group, '', $value );
		}
		$value = str_replace( $decimal, '.', $value );
		if ( ! is_finite( (float) $value ) ) {
			return null;
		}
		return wc_format_decimal( $value );
	}

	/** Validate all changes before saving any of the batch. */
	public static function changes( int $parent_id, array $rows ) {
		$parent = wc_get_product( $parent_id );
		if ( ! current_user_can( 'edit_post', $parent_id ) || ! $parent || ! $parent->is_type( 'variable' ) || count( $rows ) > 200 ) {
			return new WP_Error( 'helanak_price_permission', __( 'You cannot edit variations for this product.', 'helanak-core' ) );
		}
		$changes = array();
		foreach ( $rows as $id => $row ) {
			$variation = ctype_digit( (string) $id ) ? wc_get_product( (int) $id ) : false;
			if ( ! $variation instanceof WC_Product_Variation || $variation->get_parent_id() !== $parent_id || ! current_user_can( 'edit_post', (int) $id ) || ! is_array( $row ) ) {
				return new WP_Error( 'helanak_price_permission', __( 'You cannot edit variations for this product.', 'helanak-core' ) );
			}
			$prices = self::price_changes( $variation, $row );
			if ( is_wp_error( $prices ) ) {
				return $prices;
			}
			$measurements = self::measurement_changes( $variation, $row );
			if ( is_wp_error( $measurements ) ) {
				return $measurements;
			}
			if ( $prices || $measurements ) {
				$changes[] = array( 'variation' => $variation, 'props' => $prices + $measurements );
			}
		}
		return $changes;
	}

	private static function price_changes( WC_Product_Variation $variation, array $row ) {
		$has_regular = array_key_exists( 'regular', $row );
		$has_sale    = array_key_exists( 'sale', $row );
		if ( ! $has_regular && ! $has_sale ) {
			return array();
		}
		if ( ! isset( $row['original'] ) || ! is_string( $row['original'] ) || ! hash_equals( self::fingerprint( $variation ), $row['original'] ) ) {
			return new WP_Error( 'helanak_stale_price', __( 'Prices changed since you opened Quick Edit. Reopen it to load the latest prices.', 'helanak-core' ) );
		}

		$current = array(
			'regular_price' => $variation->get_regular_price( 'edit' ),
			'sale_price'    => $variation->get_sale_price( 'edit' ),
		);
		$regular = $has_regular ? self::price( $row['regular'] ) : $current['regular_price'];
		$sale    = $has_sale ? self::price( $row['sale'] ) : $current['sale_price'];
		if ( is_wp_error( $regular ) || is_wp_error( $sale ) ) {
			return new WP_Error( 'helanak_invalid_price', __( 'Enter a valid non-negative price.', 'helanak-core' ) );
		}
		if ( '' !== $sale && ( '' === $regular || (float) $sale >= (float) $regular ) ) {
			return new WP_Error( 'helanak_invalid_sale', __( 'The sale price must be lower than the regular price.', 'helanak-core' ) );
		}
		return array_diff_assoc( array( 'regular_price' => $regular, 'sale_price' => $sale ), $current );
	}

	private static function measurement_changes( WC_Product_Variation $variation, array $row ) {
		$requested = array_intersect_key( $row, array_flip( self::MEASUREMENTS ) );
		if ( ! $requested ) {
			return array();
		}
		$current  = self::measurements( $variation );
		$original = $row['measurements_original'] ?? null;
		if ( ! is_string( $original ) || ! hash_equals( self::measurement_fingerprint( $current ), $original ) ) {
			return new WP_Error( 'helanak_stale_measurements', __( 'Weight or dimensions changed since you opened Quick Edit. Reopen it to load the latest values.', 'helanak-core' ) );
		}
		foreach ( $requested as $field => $input ) {
			$value = self::parse_decimal( $input );
			if ( null === $value ) {
				return new WP_Error( 'helanak_invalid_measurement', __( 'Enter a non-negative number for weight and dimensions, or leave the field blank.', 'helanak-core' ) );
			}
			$requested[ $field ] = $value;
		}
		return array_diff_assoc( $requested, $current );
	}

	public static function validate_request(): void {
		if ( ! isset( $_POST['helanak_variation_prices'] ) || '{}' === $_POST['helanak_variation_prices'] ) {
			return;
		}
		$nonce = isset( $_POST['helanak_quick_price_nonce'] ) && is_string( $_POST['helanak_quick_price_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['helanak_quick_price_nonce'] ) ) : '';
		if ( ! check_ajax_referer( 'inlineeditnonce', '_inline_edit', false ) || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Your session expired. Refresh the page and try again.', 'helanak-core' ) );
		}
		$raw = is_string( $_POST['helanak_variation_prices'] ) ? wp_unslash( $_POST['helanak_variation_prices'] ) : '';
		$rows = strlen( $raw ) <= 200000 ? json_decode( $raw, true ) : null;
		$id = isset( $_POST['post_ID'] ) && is_scalar( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0;
		$changes = is_array( $rows ) ? self::changes( $id, $rows ) : new WP_Error( 'helanak_invalid_prices', __( 'Invalid variation data. Reopen Quick Edit and try again.', 'helanak-core' ) );
		if ( is_wp_error( $changes ) ) {
			// Match WordPress inline-save's plain-text error response convention.
			wp_die( esc_html( $changes->get_error_message() ) );
		}
		self::$pending[ $id ] = $changes;
	}

	public static function save( WC_Product $product ): void {
		$id = $product->get_id();
		if ( ! $product->is_type( 'variable' ) || ! isset( self::$pending[ $id ] ) ) {
			return;
		}
		foreach ( self::$pending[ $id ] as $change ) {
			$variation = $change['variation'];
			$variation->set_props( $change['props'] );
			if ( isset( $change['props']['regular_price'] ) || isset( $change['props']['sale_price'] ) ) {
				$variation->set_price( $variation->is_on_sale( 'edit' ) ? $variation->get_sale_price( 'edit' ) : $variation->get_regular_price( 'edit' ) );
			}
			$variation->save();
		}
		if ( self::$pending[ $id ] ) {
			WC_Product_Variable::sync( $id );
			wc_delete_product_transients( $id );
		}
		unset( self::$pending[ $id ] );
	}
}
