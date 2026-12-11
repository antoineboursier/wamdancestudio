<?php
/** Usage : ddev wp eval-file wp-content/plugins/wam-by-wam/tests/test-cash-payment.php */
defined( 'ABSPATH' ) || exit;

use WamByWam\CashPayment;

$echecs  = 0;
$verifie = static function ( bool $ok, string $quoi ) use ( &$echecs ) {
	$echecs += $ok ? 0 : 1;
	echo ( $ok ? '  OK   ' : '  FAIL ' ) . $quoi . "\n";
};

$wam = get_posts( array(
	'post_type'   => 'product',
	'post_status' => 'any',
	'numberposts' => 1,
	'fields'      => 'ids',
	'tax_query'   => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => CashPayment::CATEGORY ) ),
) );
$autre = get_posts( array(
	'post_type'   => 'product',
	'post_status' => 'any',
	'numberposts' => 1,
	'fields'      => 'ids',
	'tax_query'   => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => CashPayment::CATEGORY, 'operator' => 'NOT IN' ) ),
) );

$verifie( CashPayment::only_wam_products( array() ) === false, 'panier vide : espèces refusées' );

if ( $wam ) {
	$wam_id = (int) $wam[0];
	$verifie( CashPayment::only_wam_products( array( $wam_id ) ), 'un seul produit WAM : espèces autorisées' );
	$verifie( CashPayment::only_wam_products( array( $wam_id, $wam_id ) ), 'deux produits WAM : espèces autorisées' );
} else {
	echo "  SKIP aucun produit dans la catégorie « " . CashPayment::CATEGORY . " » (vérifier le slug)\n";
}

if ( $wam && $autre ) {
	$verifie( ! CashPayment::only_wam_products( array( (int) $wam[0], (int) $autre[0] ) ), 'produit WAM + autre produit : espèces refusées' );
} else {
	echo "  SKIP mélange WAM / hors WAM : il faut un produit de chaque sorte\n";
}

// Hors panier (CLI, pas de WC()->cart) : le moyen doit être retiré, les autres conservés.
$gateways = array( 'cod' => 'espèces', 'bacs' => 'virement', 'helloasso' => 'HelloAsso' );
$resultat = CashPayment::restrict_gateways( $gateways );
$verifie( ! isset( $resultat['cod'] ), 'sans panier : espèces retirées' );
$verifie( isset( $resultat['bacs'] ) && isset( $resultat['helloasso'] ), 'sans panier : virement et HelloAsso conservés' );

// Interrupteur : tant que ENABLED vaut false, les espèces sont retirées même avec un panier WAM.
if ( $wam && function_exists( 'wc_get_product' ) ) {
	$variations = wc_get_product( (int) $wam[0] ) ? wc_get_product( (int) $wam[0] )->get_children() : array();
	if ( $variations && WC()->cart instanceof WC_Cart ) {
		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( (int) $wam[0], 1, (int) $variations[0], wc_get_product( (int) $variations[0] )->get_variation_attributes() );
		$avec_panier = CashPayment::restrict_gateways( array( 'cod' => 'espèces', 'bacs' => 'virement' ) );
		$verifie( CashPayment::ENABLED ? isset( $avec_panier['cod'] ) : ! isset( $avec_panier['cod'] ), 'panier WAM : espèces selon l\'interrupteur (' . ( CashPayment::ENABLED ? 'activé' : 'désactivé' ) . ')' );
		WC()->cart->empty_cart();
	} else {
		echo "  SKIP panier WAM : pas de variation ou pas de panier en CLI\n";
	}
}

echo $echecs ? "\n$echecs échec(s)\n" : "\nTous les contrôles sont OK\n";
