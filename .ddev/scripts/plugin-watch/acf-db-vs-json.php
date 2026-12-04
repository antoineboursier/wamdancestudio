<?php
/**
 * Veille : compare, pour chaque groupe ACF, la version enregistree EN BASE (celle de la prod au dernier pull)
 * avec le fichier JSON du theme (acf-json, celui de git). Lecture seule.
 *
 *   MSYS_NO_PATHCONV=1 ddev wp eval-file /var/www/html/.ddev/scripts/plugin-watch/acf-db-vs-json.php
 *
 * Contexte : ACF charge le JSON du theme en priorite ; une modification faite dans l'admin de prod est
 * ecrite en base (et dans le JSON du serveur, ecrase au deploiement suivant). Ce script montre ce qui
 * differe, donc ce qui serait perdu ou incoherent entre git et la prod.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function wpw_champs_base( $parent_id ) {
	$out = [];
	$posts = get_posts( [ 'post_type' => 'acf-field', 'post_parent' => $parent_id, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ] );
	foreach ( $posts as $p ) {
		$r = maybe_unserialize( $p->post_content );
		$r = is_array( $r ) ? $r : [];
		$r['key'] = $p->post_name; $r['name'] = $p->post_excerpt; $r['label'] = $p->post_title;
		$sub = wpw_champs_base( $p->ID );
		if ( $sub ) { $r['sub_fields'] = $sub; }
		$out[] = $r;
	}
	return $out;
}

function wpw_aplatir( array $champs, $prefixe = '' ) {
	$out = [];
	foreach ( $champs as $c ) {
		$chemin = $prefixe . ( $c['name'] ?? '' );
		$out[ $chemin ] = $c;
		if ( ! empty( $c['sub_fields'] ) ) { $out += wpw_aplatir( $c['sub_fields'], $chemin . '.' ); }
		if ( ! empty( $c['layouts'] ) ) { foreach ( $c['layouts'] as $l ) { $out += wpw_aplatir( $l['sub_fields'] ?? [], $chemin . '.' . ( $l['name'] ?? '' ) . '.' ); } }
	}
	return $out;
}

// Proprietes qui comptent pour la reprise (le reste, comme les identifiants internes ou les dates, est du bruit)
$suivi = [ 'key', 'label', 'type', 'required', 'instructions', 'default_value', 'choices', 'return_format', 'min', 'max', 'multiple', 'allow_null', 'post_type', 'taxonomy', 'conditional_logic', 'message', 'display_format' ];

$resultat = [];
$export = [];
foreach ( glob( get_stylesheet_directory() . '/acf-json/group_*.json' ) as $fichier ) {
	$json = json_decode( file_get_contents( $fichier ), true );
	$cle  = $json['key'];
	$post = get_posts( [ 'post_type' => 'acf-field-group', 'name' => $cle, 'post_status' => 'any', 'numberposts' => 1 ] );
	$ligne = [ 'groupe' => $json['title'], 'cle' => $cle, 'json_modifie' => gmdate( 'c', (int) ( $json['modified'] ?? 0 ) ) ];
	if ( ! $post ) { $ligne['base'] = 'ABSENT de la base'; $resultat[] = $ligne; continue; }
	$ligne['base_modifie'] = $post[0]->post_modified_gmt;

	$arbre = wpw_champs_base( $post[0]->ID );
	$export[ $cle ] = [ 'titre' => $json['title'], 'reglages' => maybe_unserialize( $post[0]->post_content ), 'modifie' => $post[0]->post_modified_gmt, 'champs' => $arbre ];
	$base = wpw_aplatir( $arbre );
	$loc  = wpw_aplatir( $json['fields'] ?? [] );
	$ligne['ajoutes_en_base']  = array_values( array_diff( array_keys( $base ), array_keys( $loc ) ) );
	$ligne['absents_en_base']  = array_values( array_diff( array_keys( $loc ), array_keys( $base ) ) );
	$diffs = [];
	foreach ( array_intersect( array_keys( $base ), array_keys( $loc ) ) as $n ) {
		foreach ( $suivi as $p ) {
			$a = $loc[ $n ][ $p ] ?? null; $b = $base[ $n ][ $p ] ?? null;
			if ( $p === 'required' || $p === 'multiple' || $p === 'allow_null' ) { $a = (int) $a; $b = (int) $b; }
			if ( $a === '' ) { $a = null; } if ( $b === '' ) { $b = null; }
			if ( $a != $b ) {
				$diffs[ $n ][ $p ] = [ 'json' => is_array( $a ) ? count( $a ) . ' element(s)' : $a, 'base' => is_array( $b ) ? count( $b ) . ' element(s)' : $b ];
				if ( $p === 'choices' && is_array( $a ) && is_array( $b ) ) {
					$diffs[ $n ][ $p ] = [ 'json_seulement' => array_values( array_diff( array_keys( $a ), array_keys( $b ) ) ), 'base_seulement' => array_values( array_diff( array_keys( $b ), array_keys( $a ) ) ), 'libelle_change' => count( array_filter( array_intersect_key( $a, $b ), function ( $v, $k ) use ( $b ) { return $b[ $k ] !== $v; }, ARRAY_FILTER_USE_BOTH ) ) ];
				}
			}
		}
	}
	$ligne['champs_modifies'] = $diffs;
	$ligne['champs_json'] = count( $loc ); $ligne['champs_base'] = count( $base );
	$resultat[] = $ligne;
}

$dossier = ABSPATH . '.plugin-watch/db';
if ( ! is_dir( $dossier ) ) { mkdir( $dossier, 0775, true ); }
$f = $dossier . '/' . gmdate( 'Ymd-His' ) . '-acf-base-vs-json.json';
file_put_contents( $f, wp_json_encode( $resultat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n" );
file_put_contents( $dossier . '/' . gmdate( 'Ymd-His' ) . '-acf-groupes-EN-BASE.json', wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "
" );
echo wp_json_encode( $resultat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";
