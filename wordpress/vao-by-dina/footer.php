<?php
/**
 * Pied de page du site. Coordonnées, réseaux sociaux : Apparence > Personnaliser > Thème VAO.
 * Inscription à la newsletter : envoyée par e-mail (destinataires réglables dans Personnaliser > Formulaires).
 * Disposition demandée par le client : logo SDOI, coordonnées et réseaux à gauche, newsletter à droite.
 * Pas de liens de menu (déjà dans l'en-tête, toujours visible).
 */

$vao_phone    = vao_mod( 'telephone' );
$vao_email    = vao_mod( 'email' );
$vao_siege    = vao_mod( 'siege' );
$vao_facebook = vao_mod( 'facebook_url' );
$vao_linkedin = vao_mod( 'linkedin_url' );
$vao_wa       = $vao_phone ? vao_whatsapp_link( $vao_phone ) : '';
?>
<footer class="site-footer">
	<span class="footer-wave" aria-hidden="true"></span>

	<div class="footer-top">
		<div class="footer-brand">
			<img class="footer-logo" src="<?php echo esc_url( vao_mod( 'logo_vao' ) ); ?>" alt="VAO - SDOI, <?php echo esc_attr( vao_t( 'Savons et Détergents de l’Océan Indien' ) ); ?>" width="1124" height="327" loading="lazy" decoding="async">
			<ul class="footer-contact">
				<?php if ( $vao_phone ) : ?>
					<li>
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
						<a href="<?php echo esc_url( vao_tel_link( $vao_phone ) ); ?>"><?php echo esc_html( $vao_phone ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( $vao_email ) : ?>
					<li>
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
						<a href="<?php echo esc_url( 'mailto:' . $vao_email ); ?>"><?php echo esc_html( $vao_email ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( $vao_siege ) : ?>
					<li class="footer-contact-address">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
						<span><?php echo esc_html( $vao_siege ); ?></span>
					</li>
				<?php endif; ?>
			</ul>

			<div class="footer-social">
				<?php if ( $vao_facebook ) : ?>
					<a href="<?php echo esc_url( $vao_facebook ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.4v7A10 10 0 0 0 22 12"/></svg>
					</a>
				<?php endif; ?>
				<?php if ( $vao_linkedin ) : ?>
					<a href="<?php echo esc_url( $vao_linkedin ); ?>" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5M3 9.5h4V21H3zm6.5 0h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.1c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V21h-4z"/></svg>
					</a>
				<?php endif; ?>
				<?php if ( $vao_wa ) : ?>
					<a href="<?php echo esc_url( $vao_wa ); ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2m0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2m4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 2.9 2.9 0 0 0-.9 2.2 5 5 0 0 0 1.1 2.7 11.5 11.5 0 0 0 4.4 3.9c1.6.7 2.3.8 3.1.6.5-.1 1.5-.6 1.7-1.2s.2-1.1.1-1.2l-.5-.3"/></svg>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<div class="footer-news">
			<p class="footer-news-title"><?php vao_e( 'Restez informés' ); ?></p>
			<p class="footer-news-text"><?php vao_e( 'Recevez nos nouveautés et nos offres en avant-première.' ); ?></p>
			<form class="footer-newsletter" id="newsletter" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php vao_form_fields( 'newsletter' ); ?>
				<p class="visually-hidden"><?php vao_e( 'Inscription à la newsletter' ); ?></p>
				<?php vao_form_notice( 'newsletter' ); ?>
				<div class="footer-newsletter-grid">
					<input type="text" name="vao[Nom]" placeholder="<?php echo esc_attr( vao_t( 'Nom' ) ); ?>" aria-label="<?php echo esc_attr( vao_t( 'Nom' ) ); ?>" autocomplete="name" required>
					<input type="email" name="vao[E-mail]" placeholder="<?php echo esc_attr( vao_t( 'Mail' ) ); ?>" aria-label="<?php echo esc_attr( vao_t( 'Mail' ) ); ?>" autocomplete="email" required>
					<input type="tel" name="vao[Téléphone]" placeholder="<?php echo esc_attr( vao_t( 'Téléphone' ) ); ?>" aria-label="<?php echo esc_attr( vao_t( 'Téléphone' ) ); ?>" autocomplete="tel">
					<button type="submit" class="footer-submit"><?php vao_e( "S'abonner" ); ?></button>
				</div>
				<?php // Case « J'accepte la politique de confidentialité » retirée (décision du 15/12/2026 : pas de pages légales). ?>
			</form>
		</div>

		<?php // Label « Malagasy Ny Antsika » (SIM) demandé par le client le 11/12/2026 : badge rond à droite. ?>
		<div class="footer-sim">
			<img src="<?php echo esc_url( vao_img( 'logos/logo-sim.png' ) ); ?>" alt="<?php echo esc_attr( vao_t( 'Label Malagasy Ny Antsika' ) ); ?>" width="240" height="240" loading="lazy" decoding="async">
		</div>
	</div>

	<div class="footer-bottom">
		<p><?php echo esc_html( gmdate( 'Y' ) ); ?> &copy; <?php vao_e( 'Savons et Détergents de l’Océan Indien' ); ?></p>
		<p class="footer-made"><?php vao_e( 'Fabriqué à Madagascar' ); ?></p>
	</div>
</footer>

<button type="button" class="to-top" id="to-top" aria-label="<?php echo esc_attr( vao_t( 'Retour en haut' ) ); ?>">
	<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>

<?php wp_footer(); ?>
</body>
</html>
