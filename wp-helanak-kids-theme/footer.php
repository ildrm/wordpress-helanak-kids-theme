<?php
/** Footer, preserved animal companions and shared cart dialog. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer id="helanak-footer" class="helanak-site-footer">
	<div class="helanak-footer-companions" aria-hidden="true">
		<?php
		helanak_character( 'cat', array( 'scale' => .55, 'behavior' => 'sleep', 'class' => 'helanak-character--footer-peek helanak-footer-cat--awake' ) );
		helanak_character( 'cat', array( 'scale' => .55, 'awake' => false, 'behavior' => 'sleep', 'class' => 'helanak-character--footer-peek helanak-footer-cat--asleep' ) );
		?>
	</div>
	<div class="helanak-container">
		<nav class="helanak-nav helanak-nav--footer" aria-label="<?php esc_attr_e( 'Footer', 'wp-helanak-kids-theme' ); ?>"><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_id' => 'helanak-footer-menu', 'menu_class' => 'helanak-menu', 'fallback_cb' => 'helanak_primary_menu_fallback' ) ); ?></nav>
		<div class="helanak-footer-identity">
			<a class="helanak-footer-brand" href="<?php echo esc_url( add_query_arg( 'lang', helanak_current_lang(), home_url( '/' ) ) ); ?>" rel="home">
				<img src="<?php echo esc_url( Helanak_Theme_Branding::asset( 'helanak-logo-no-tagline.svg' ) ); ?>" width="720" height="494" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" loading="lazy" decoding="async">
				<span class="helanak-footer-brand__tagline"><?php echo esc_html( Helanak_Theme_Branding::tagline() ); ?></span>
			</a>
			<div class="helanak-footer-contact">
				<address class="helanak-footer-contact__address">
					<span><?php echo nl2br( esc_html( Helanak_Theme_Branding::contact_address() ) ); ?></span>
				</address>
				<div class="helanak-footer-contact__links helanak-footer-contact__phone">
					<a href="<?php echo esc_url( Helanak_Theme_Branding::contact_phone_url() ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3.1-8.6A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .3 2 .7 2.9a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.4 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/></svg><bdi dir="ltr"><?php echo esc_html( Helanak_Theme_Branding::contact_phone() ); ?></bdi></a>
					<?php $helanak_instagram_url = Helanak_Theme_Branding::instagram_url(); ?>
					<?php if ( $helanak_instagram_url ) : ?>
						<a class="helanak-footer-contact__instagram" href="<?php echo esc_url( $helanak_instagram_url ); ?>" aria-label="<?php esc_attr_e( 'Instagram', 'wp-helanak-kids-theme' ); ?>">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
						</a>
					<?php endif; ?>
				</div>
			</div>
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
