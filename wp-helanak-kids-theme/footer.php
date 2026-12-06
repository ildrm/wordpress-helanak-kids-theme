<?php
/** Footer, preserved animal companions and shared cart dialog. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="helanak-site-footer">
	<div class="helanak-footer-companions" aria-hidden="true">
		<?php
		helanak_character( 'cat', array( 'scale' => .55, 'behavior' => 'sleep', 'class' => 'helanak-character--footer-peek helanak-footer-cat--awake' ) );
		helanak_character( 'cat', array( 'scale' => .55, 'awake' => false, 'behavior' => 'sleep', 'class' => 'helanak-character--footer-peek helanak-footer-cat--asleep' ) );
		?>
	</div>
	<div class="helanak-container">
		<nav class="helanak-nav helanak-nav--footer" aria-label="<?php esc_attr_e( 'Footer', 'wp-helanak-kids-theme' ); ?>"><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_id' => 'helanak-footer-menu', 'menu_class' => 'helanak-menu', 'fallback_cb' => 'helanak_primary_menu_fallback' ) ); ?></nav>
		<div class="helanak-footer-identity">
			<?php
			$helanak_tagline = helanak_content_text( 'brand_tagline', __( "Life's Sweetest Beginning", 'wp-helanak-kids-theme' ) );
			// Keep the supplied English lockup; use real text for Persian or an edited slogan.
			$helanak_text_tagline = 'fa' === helanak_current_lang() || "Life's Sweetest Beginning" !== $helanak_tagline;
			$helanak_footer_logo = $helanak_text_tagline ? 'helanak-logo-no-tagline.svg' : 'helanak-logo-with-name-and-tagline.svg';
			?>
			<a class="helanak-footer-brand" href="<?php echo esc_url( add_query_arg( 'lang', helanak_current_lang(), home_url( '/' ) ) ); ?>" rel="home">
				<img src="<?php echo esc_url( Helanak_Theme_Branding::asset( $helanak_footer_logo ) ); ?>" width="732" height="<?php echo $helanak_text_tagline ? '508' : '581'; ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" loading="lazy" decoding="async">
				<?php if ( $helanak_text_tagline ) : ?><span class="helanak-footer-brand__tagline"><?php echo esc_html( $helanak_tagline ); ?></span><?php endif; ?>
			</a>
			<a class="helanak-enamad" referrerpolicy="origin" target="_blank" rel="noopener" href="https://trustseal.enamad.ir/?id=8602542&amp;Code=mNl62jCD0nm6fYIIYBbwAaKYZnfclC6l">
				<img referrerpolicy="origin" src="https://trustseal.enamad.ir/logo.aspx?id=8602542&amp;Code=mNl62jCD0nm6fYIIYBbwAaKYZnfclC6l" alt="<?php esc_attr_e( 'E-Namad electronic trust seal', 'wp-helanak-kids-theme' ); ?>" width="125" height="136" loading="lazy" decoding="async" code="mNl62jCD0nm6fYIIYBbwAaKYZnfclC6l">
			</a>
		</div>
		<button type="button" class="helanak-motion-toggle" data-helanak-motion-toggle aria-pressed="false"><span aria-hidden="true">Ⅱ</span> <span data-helanak-motion-label><?php esc_html_e( 'Pause animations', 'wp-helanak-kids-theme' ); ?></span></button>
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. <?php esc_html_e( 'All rights reserved.', 'wp-helanak-kids-theme' ); ?></p>
	</div>
</footer>
<?php if ( Helanak_Character_Engine::is_enabled( 'bird' ) ) : ?>
	<div class="helanak-flyby" data-helanak-flyby-stage aria-hidden="true">
		<?php helanak_character( 'bird', array( 'scale' => 1.4, 'behavior' => 'fly' ) ); ?>
	</div>
<?php endif; ?>
<?php if ( function_exists( 'WC' ) ) : ?>
	<button type="button" class="helanak-mini-cart-button" data-helanak-section="mini_cart" data-helanak-cart-toggle aria-haspopup="dialog" aria-expanded="false" aria-controls="helanak-mini-cart-drawer" aria-label="<?php esc_attr_e( 'Open cart', 'wp-helanak-kids-theme' ); ?>"<?php helanak_section_hidden_attr( 'mini_cart' ); ?>><svg viewBox="0 0 24 24" width="25" height="25" aria-hidden="true"><path d="M5 8h14l1 12H4L5 8Zm3 0V6a4 4 0 0 1 8 0v2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/></svg><?php echo helanak_cart_count_badge(); // phpcs:ignore WordPress.Security.EscapeOutput -- pre-escaped markup. ?></button>
	<div id="helanak-mini-cart-drawer" class="helanak-cart-modal" data-helanak-cart-drawer hidden role="dialog" aria-modal="true" aria-labelledby="helanak-cart-title" tabindex="-1">
		<div class="helanak-cart-backdrop" data-helanak-cart-close aria-hidden="true"></div>
		<div class="helanak-mini-cart-drawer">
			<div class="helanak-mini-cart-drawer__head">
				<h2 id="helanak-cart-title" class="helanak-mini-cart-drawer__title"><?php esc_html_e( 'Your cart', 'wp-helanak-kids-theme' ); ?></h2>
				<?php helanak_character( 'rabbit', array( 'wave' => true, 'scale' => .3 ) ); ?>
				<button type="button" class="helanak-mini-cart-drawer__close" data-helanak-cart-close aria-label="<?php esc_attr_e( 'Close', 'wp-helanak-kids-theme' ); ?>"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="helanak-mini-cart-drawer__empty">
				<?php helanak_character( 'cat', array( 'awake' => false, 'scale' => .5 ) ); ?>
				<p><?php esc_html_e( 'Your cart is napping — nothing in it yet.', 'wp-helanak-kids-theme' ); ?></p>
				<a class="helanak-btn helanak-btn--primary" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Start shopping', 'wp-helanak-kids-theme' ); ?></a>
			</div>
			<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
		</div>
	</div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
