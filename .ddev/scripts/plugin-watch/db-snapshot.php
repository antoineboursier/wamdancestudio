<?php
/**
 * Veille wam-custom-plugin, volet BASE : exporte l'etat de configuration que le plugin laisse en base.
 * LECTURE SEULE : aucune ecriture, aucun appel reseau. Secrets et adresses e-mail masques.
 *
 *   MSYS_NO_PATHCONV=1 ddev wp eval-file /var/www/html/.ddev/scripts/plugin-watch/db-snapshot.php
 *
 * Sortie : /var/www/html/.plugin-watch/db/<date>-db.json (dossier non versionne).
 * But : garder de quoi RECREER la configuration si le plugin etait retire (valeurs des options, offres,
 * mails, groupes ACF, compteurs de factures). Ce n'est pas un remplacement du plugin.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

global $wpdb;

function wpw_masquer( $nom, $valeur ) {
	if ( preg_match( '/(pass|secret|token|cle|key|iban|bic|seal)/i', $nom ) && ! preg_match( '/(_actif|_active|_id|product|_ids)$/i', $nom ) ) {
		return is_scalar( $valeur ) && $valeur !== '' ? '[masque:' . strlen( (string) $valeur ) . ' car.]' : $valeur;
	}
	return wpw_masquer_valeur( $valeur );
}

function wpw_masquer_valeur( $v ) {
	if ( is_array( $v ) ) {
		$out = [];
		foreach ( $v as $k => $x ) { $out[ $k ] = is_string( $k ) ? wpw_masquer( $k, $x ) : wpw_masquer_valeur( $x ); }
		return $out;
	}
	if ( is_string( $v ) ) {
		return preg_replace( '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[e-mail]', $v );
	}
	return $v;
}

// 1. Options du plugin et de son ecosysteme
$options = [];
$lignes  = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options}
	WHERE option_name REGEXP '^(coulisses_|wam_|smtp_|fci_|wcc_|helloasso_refresh_token_asso$)' ORDER BY option_name" );
foreach ( $lignes as $l ) {
	if ( $l->option_name === 'helloasso_refresh_token_asso' ) { $options[ $l->option_name ] = $l->option_value ? '[masque]' : ''; continue; }
	$options[ $l->option_name ] = wpw_masquer( $l->option_name, maybe_unserialize( $l->option_value ) );
}
foreach ( [ 'woocommerce_helloasso_settings', 'woocommerce_bacs_settings', 'woocommerce_cheque_settings', 'woocommerce_ancv_connect_settings', 'woocommerce_ancv_cheque_settings' ] as $n ) {
	$v = get_option( $n, null );
	if ( $v !== null ) { $options[ $n ] = wpw_masquer( $n, $v ); }
}
$bacs = get_option( 'woocommerce_bacs_accounts', [] );
$options['woocommerce_bacs_accounts'] = is_array( $bacs ) ? count( $bacs ) . ' compte(s) (details masques)' : '';

// 2. Interrupteurs : etat reel
$interrupteurs = [];
foreach ( $options as $n => $v ) {
	if ( preg_match( '/^coulisses_.*_(active|actif)$/', $n ) ) { $interrupteurs[ $n ] = $v; }
}

// 3. Contenus de configuration : offres (prix, regles). Les packs et le carnet contiennent des donnees d'eleves : comptes seulement.
$offres = [];
foreach ( get_posts( [ 'post_type' => 'coulisses_offre', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'ID' ] ) as $p ) {
	$metas = [];
	foreach ( get_post_meta( $p->ID ) as $k => $vals ) {
		if ( strpos( $k, 'coulisses_offre' ) === 0 || $k === 'coulisses_offres_cours' ) { $metas[ $k ] = maybe_unserialize( $vals[0] ); }
	}
	$offres[] = [ 'id' => $p->ID, 'titre' => $p->post_title, 'statut' => $p->post_status, 'metas' => $metas ];
}
$nb_cours_offres = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'coulisses_offres_cours' AND meta_value <> ''" );

// 4. Groupes ACF tels qu'enregistres (base ou JSON local), avec leurs champs
$acf = [];
if ( function_exists( 'acf_get_field_groups' ) ) {
	foreach ( acf_get_field_groups() as $g ) {
		$champs = [];
		foreach ( (array) acf_get_fields( $g['key'] ) as $c ) {
			$ligne = [ 'key' => $c['key'], 'name' => $c['name'], 'type' => $c['type'], 'label' => $c['label'] ];
			if ( isset( $c['choices'] ) && is_array( $c['choices'] ) ) { $ligne['nb_choix'] = count( $c['choices'] ); }
			if ( ! empty( $c['sub_fields'] ) ) { $ligne['sous_champs'] = array_map( function ( $s ) { return $s['name']; }, $c['sub_fields'] ); }
			$champs[] = $ligne;
		}
		$acf[] = [ 'key' => $g['key'], 'titre' => $g['title'], 'source' => ! empty( $g['local'] ) ? $g['local'] : 'base', 'actif' => (bool) $g['active'],
			'emplacement' => $g['location'] ?? [], 'champs' => $champs ];
	}
}

// 5. Taches planifiees du plugin
$cron = [];
foreach ( (array) _get_cron_array() as $ts => $hooks ) {
	foreach ( $hooks as $hook => $_ ) {
		if ( strpos( $hook, 'coulisses_' ) === 0 || strpos( $hook, 'wam_' ) === 0 ) { $cron[ $hook ][] = gmdate( 'c', $ts ); }
	}
}

// 6. Compteurs et volumes (aucune donnee personnelle)
$table_factures = $wpdb->prefix . 'wam_invoices';
$volumes = [
	'compteur_factures' => get_option( 'wam_invoice_counter_L' ), 'compteur_avoirs' => get_option( 'wam_invoice_counter_AV' ),
	'lignes_wam_invoices' => $wpdb->get_var( "SHOW TABLES LIKE '{$table_factures}'" ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_factures}" ) : null,
	'offres' => count( $offres ), 'packs' => (int) wp_count_posts( 'coulisses_pack' )->publish ?? 0,
	'cours_publies' => (int) wp_count_posts( 'cours' )->publish, 'stages_publies' => (int) wp_count_posts( 'stages' )->publish,
	'comptes_avec_carnet' => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = 'coulisses_carnet'" ),
	'comptes_carnet_repris_v3' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'coulisses_carnet_repris_v3' AND meta_value <> 'erreur'" ),
	'comptes_total' => (int) count_users()['total_users'],
	'cours_avec_offres' => $nb_cours_offres,
];

// 7. Extensions actives
$ext = [];
foreach ( (array) get_option( 'active_plugins', [] ) as $f ) {
	$d = get_plugin_data( WP_PLUGIN_DIR . '/' . $f, false, false );
	$ext[ $f ] = $d['Version'] ?? '?';
}

$sortie = [
	'meta' => [ 'pris_le' => gmdate( 'c' ), 'wordpress' => get_bloginfo( 'version' ), 'url' => home_url(),
		'attention' => 'Copie LOCALE de la base (ddev pull). Valeurs = celles de la prod au moment du pull.' ],
	'extensions' => $ext, 'interrupteurs' => $interrupteurs, 'options' => $options, 'offres' => $offres,
	'acf' => $acf, 'cron' => $cron, 'volumes' => $volumes,
];

$dossier = ABSPATH . '.plugin-watch/db';
if ( ! is_dir( $dossier ) ) { mkdir( $dossier, 0775, true ); }
$fichier = $dossier . '/' . gmdate( 'Ymd-His' ) . '-db.json';
file_put_contents( $fichier, wp_json_encode( $sortie, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
echo 'OK ' . $fichier . "\n";
echo count( $options ) . " options, " . count( $interrupteurs ) . " interrupteurs, " . count( $offres ) . " offres, " . count( $acf ) . " groupes ACF\n";
