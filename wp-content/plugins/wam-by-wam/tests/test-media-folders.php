<?php
/** Usage : ddev wp eval-file wp-content/plugins/wam-by-wam/tests/test-media-folders.php */
defined( 'ABSPATH' ) || exit;

use WamByWam\MediaFolders as Folders;

$echecs = 0;
$verifie = static function ( bool $ok, string $quoi ) use ( &$echecs ) {
	$echecs += $ok ? 0 : 1;
	echo ( $ok ? '  OK   ' : '  FAIL ' ) . $quoi . "\n";
};

wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );

$parent = wp_insert_term( 'ZZTest Soirée', Folders::TAXONOMY );
$enfant = wp_insert_term( 'ZZTest Photos', Folders::TAXONOMY, array( 'parent' => $parent['term_id'] ) );
$media  = wp_insert_attachment( array( 'post_title' => 'ZZTest media', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ) );

$trouve = static function ( string $valeur ) use ( $media ): bool {
	$_REQUEST['query'] = array( 'wam_folder' => $valeur );
	$args              = Folders::filter_ajax( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'posts_per_page' => -1, 'post__in' => array( $media ) ) );
	unset( $_REQUEST['query'] );
	return in_array( $media, get_posts( $args + array( 'suppress_filters' => false ) ), true );
};

try {
	$verifie( $trouve( 'none' ), 'un nouveau média est « non rangé »' );

	$_REQUEST['wam_folder'] = (string) $enfant['term_id'];
	Folders::assign_on_upload( $media );
	unset( $_REQUEST['wam_folder'] );
	$verifie( $trouve( (string) $enfant['term_id'] ), 'envoi : le média arrive dans le dossier choisi' );
	$verifie( $trouve( (string) $parent['term_id'] ), 'le dossier parent montre aussi ses sous-dossiers' );
	$verifie( ! $trouve( 'none' ), 'rangé, il sort de « non rangés »' );

	Folders::handle_bulk( '', 'wam_folder_' . $parent['term_id'], array( $media ) );
	$verifie( array( (int) $parent['term_id'] ) === wp_get_object_terms( $media, Folders::TAXONOMY, array( 'fields' => 'ids' ) ), 'action groupée : change de dossier' );

	Folders::assign( $media, 999999 );
	$verifie( $trouve( (string) $parent['term_id'] ), 'un dossier inexistant est ignoré' );

	Folders::save_field( array( 'ID' => $media ), array( 'wam_folder' => '0' ) );
	$verifie( $trouve( 'none' ), 'fiche du média : « Aucun » le sort du dossier' );

	$noms = wp_list_pluck( Folders::tree(), 'name' );
	$verifie( in_array( '- ZZTest Photos', $noms, true ), 'le sous-dossier est décalé dans le menu' );
} finally {
	wp_delete_attachment( $media, true );
	wp_delete_term( $enfant['term_id'], Folders::TAXONOMY );
	wp_delete_term( $parent['term_id'], Folders::TAXONOMY );
}

echo "\n$echecs échec(s)\n";
exit( $echecs ? 1 : 0 );
