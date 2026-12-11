<?php
namespace WamByWam;

defined( 'ABSPATH' ) || exit;

/**
 * Paiement en espèces, réservé à la boutique « Produits WAM ».
 *
 * Le moyen utilisé est la passerelle native de WooCommerce « Paiement à la livraison »
 * (identifiant `cod`), activée à la main dans WooCommerce > Réglages > Paiements.
 *
 * Règle : ce moyen n'est proposé que si TOUS les articles du panier sont dans la
 * catégorie « produits-wam ». Raison : une commande en espèces attend son règlement
 * hors ligne, elle n'est pas annulée automatiquement comme un virement. Une inscription
 * à un cours ou un stage payée en espèces bloquerait donc une place indéfiniment.
 *
 * Les commandes créées dans l'administration ne sont pas concernées (ventes au stand).
 * La règle est aussi appliquée côté serveur : WooCommerce refuse à la validation
 * un moyen de paiement absent de la liste des moyens disponibles.
 */
class CashPayment {

	const GATEWAY  = 'cod';
	const CATEGORY = 'produits-wam';

	/**
	 * Interrupteur. Désactivé (false) : aucun paiement en espèces proposé sur le site, même si
	 * la passerelle est activée dans WooCommerce.
	 *
	 * Pour le réactiver : passer à true, déployer le plugin, puis activer « Paiement à la livraison »
	 * dans WooCommerce > Réglages > Paiements (et renseigner ses instructions).
	 * Hors local, le garde-fou du dépôt ne laisse que le virement et le chèque : voir README.md.
	 */
	const ENABLED = false;

	public static function register_hooks(): void {
		add_filter( 'woocommerce_available_payment_gateways', array( self::class, 'restrict_gateways' ) );
		add_action( 'admin_notices', array( self::class, 'notice' ) );
	}

	/**
	 * Retire le paiement en espèces dès qu'un article du panier n'est pas une « Produit WAM ».
	 *
	 * @param array $gateways Passerelles disponibles, indexées par identifiant.
	 * @return array
	 */
	public static function restrict_gateways( $gateways ) {
		if ( ! is_array( $gateways ) || ! isset( $gateways[ self::GATEWAY ] ) ) {
			return $gateways;
		}

		// Ventes au stand saisies dans l'administration : aucune restriction.
		if ( is_admin() ) {
			return $gateways;
		}

		if ( ! self::ENABLED || ! self::cart_is_wam_only() ) {
			unset( $gateways[ self::GATEWAY ] );
		}

		return $gateways;
	}

	/**
	 * Le panier contient-il au moins un article, et uniquement des « Produits WAM » ?
	 */
	public static function cart_is_wam_only(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof \WC_Cart ) {
			return false;
		}

		$product_ids = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$product_ids[] = (int) $item['product_id']; // Parent pour une variation.
		}

		return self::only_wam_products( $product_ids );
	}

	/**
	 * Vrai si la liste n'est pas vide et que chaque produit est dans la catégorie WAM.
	 *
	 * @param int[] $product_ids Identifiants de produits (parents pour les variations).
	 */
	public static function only_wam_products( array $product_ids ): bool {
		if ( empty( $product_ids ) ) {
			return false;
		}

		foreach ( $product_ids as $product_id ) {
			if ( ! has_term( self::CATEGORY, 'product_cat', (int) $product_id ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Indique, dans les réglages de paiement de WooCommerce, que la règle est active.
	 */
	public static function notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'woocommerce_page_wc-settings' !== $screen->id ) {
			return;
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'checkout' !== $tab ) {
			return;
		}

		if ( ! self::ENABLED ) {
			echo '<div class="notice notice-warning"><p><strong>WAM by WAM :</strong> ';
			echo esc_html(
				'le paiement en espèces est DÉSACTIVÉ sur le site, même si « Paiement à la livraison » est coché ci-dessous. '
				. 'Pour le réactiver, voir includes/cash-payment.php (constante ENABLED) et README.md.'
			);
			echo '</p></div>';
			return;
		}

		echo '<div class="notice notice-info"><p><strong>WAM by WAM :</strong> ';
		echo esc_html(
			'le paiement à la livraison (espèces) n\'est proposé au moment du paiement que si le panier ne contient '
			. 'que des produits de la catégorie « Produits WAM ». Les cours et les stages ne le voient jamais. '
			. 'Les ventes saisies dans Commandes > Ajouter ne sont pas concernées.'
		);
		echo '</p></div>';
	}
}
