<?php
/**
 * Plugin Name:       WAM by WAM
 * Description:       Fonctionnalités propres au site WAM Dance Studio. Pour l'instant : les dossiers de la médiathèque, et le paiement en espèces réservé à la boutique « Produits WAM ».
 * Version:           0.2.0
 * Author:            WAM Dance Studio
 * Requires at least: 6.5
 * Requires PHP:      8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'WAM_BY_WAM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAM_BY_WAM_URL', plugin_dir_url( __FILE__ ) );

require_once WAM_BY_WAM_DIR . 'includes/media-folders.php';
WamByWam\MediaFolders::register_hooks();

require_once WAM_BY_WAM_DIR . 'includes/cash-payment.php';
WamByWam\CashPayment::register_hooks();
