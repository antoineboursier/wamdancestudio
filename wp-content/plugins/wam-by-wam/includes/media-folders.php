<?php
namespace WamByWam;

defined( 'ABSPATH' ) || exit;

/**
 * Dossiers de la médiathèque : une taxonomie sur les pièces jointes.
 * Aucun fichier n'est déplacé, les adresses des images ne changent pas.
 * Création, renommage et suppression : écran natif Médias > Dossiers.
 */
class MediaFolders {

	const TAXONOMY = 'wam_dossier';
	const PARAM    = 'wam_folder';

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register_taxonomy' ) );

		// Filtre : fenêtres de médias, vue grille et vue liste.
		add_filter( 'ajax_query_attachments_args', array( self::class, 'filter_ajax' ) );
		add_action( 'restrict_manage_posts', array( self::class, 'list_dropdown' ) );
		add_action( 'pre_get_posts', array( self::class, 'filter_list' ) );

		// Envoi : choisir le dossier avant de déposer les fichiers.
		add_action( 'pre-upload-ui', array( self::class, 'upload_dropdown' ) );
		add_action( 'add_attachment', array( self::class, 'assign_on_upload' ) );

		// Ranger des médias existants.
		add_filter( 'bulk_actions-upload', array( self::class, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-upload', array( self::class, 'handle_bulk' ), 10, 3 );
		add_filter( 'attachment_fields_to_edit', array( self::class, 'edit_field' ), 10, 2 );
		add_filter( 'attachment_fields_to_save', array( self::class, 'save_field' ), 10, 2 );

		add_action( 'wp_enqueue_media', array( self::class, 'enqueue' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_upload_page' ) );
	}

	public static function register_taxonomy(): void {
		register_taxonomy(
			self::TAXONOMY,
			'attachment',
			array(
				'labels'                => array(
					'name'          => 'Dossiers',
					'singular_name' => 'Dossier',
					'menu_name'     => 'Dossiers',
					'all_items'     => 'Tous les dossiers',
					'edit_item'     => 'Modifier le dossier',
					'update_item'   => 'Mettre à jour le dossier',
					'add_new_item'  => 'Ajouter un dossier',
					'new_item_name' => 'Nom du nouveau dossier',
					'parent_item'   => 'Dossier parent',
					'search_items'  => 'Rechercher un dossier',
					'not_found'     => 'Aucun dossier',
				),
				'public'                => false,
				'show_ui'               => true,
				'show_admin_column'     => true,
				'hierarchical'          => true,
				'query_var'             => false,
				'rewrite'               => false,
				'update_count_callback' => '_update_generic_term_count',
				'capabilities'          => array(
					'manage_terms' => 'upload_files',
					'edit_terms'   => 'upload_files',
					'delete_terms' => 'upload_files',
					'assign_terms' => 'upload_files',
				),
			)
		);
	}

	/**
	 * Dossiers dans l'ordre de l'arborescence, nom préfixé selon la profondeur.
	 *
	 * @return array<int, array{id:int, name:string}>
	 */
	public static function tree(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAXONOMY,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$enfants = array();
		foreach ( $terms as $term ) {
			$enfants[ $term->parent ][] = $term;
		}
		$liste    = array();
		$parcours = function ( int $parent, int $niveau ) use ( &$parcours, &$liste, $enfants ) {
			foreach ( $enfants[ $parent ] ?? array() as $term ) {
				$liste[] = array(
					'id'   => (int) $term->term_id,
					'name' => str_repeat( '- ', $niveau ) . $term->name,
				);
				$parcours( (int) $term->term_id, $niveau + 1 );
			}
		};
		$parcours( 0, 0 );
		return $liste;
	}

	/** Valeur de filtre : un identifiant de dossier, ou « none » pour les médias non rangés. */
	public static function tax_query( string $valeur ): array {
		if ( 'none' === $valeur ) {
			return array(
				array(
					'taxonomy' => self::TAXONOMY,
					'operator' => 'NOT EXISTS',
				),
			);
		}
		if ( (int) $valeur > 0 ) {
			return array(
				array(
					'taxonomy' => self::TAXONOMY,
					'terms'    => array( (int) $valeur ),
				),
			);
		}
		return array();
	}

	public static function filter_ajax( array $args ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lecture seule, droits vérifiés par WordPress.
		$brut      = $_REQUEST['query'][ self::PARAM ] ?? '';
		$valeur    = is_string( $brut ) ? sanitize_key( wp_unslash( $brut ) ) : '';
		$tax_query = self::tax_query( $valeur );
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query;
		}
		return $args;
	}

	public static function filter_list( \WP_Query $query ): void {
		global $pagenow;
		if ( ! is_admin() || 'upload.php' !== $pagenow || ! $query->is_main_query() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$valeur    = isset( $_GET[ self::PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::PARAM ] ) ) : '';
		$tax_query = self::tax_query( $valeur );
		if ( $tax_query ) {
			$query->set( 'tax_query', $tax_query );
		}
	}

	private static function options( string $choisi ): string {
		$html = '';
		foreach ( self::tree() as $dossier ) {
			$html .= sprintf(
				'<option value="%d"%s>%s</option>',
				$dossier['id'],
				selected( $choisi, (string) $dossier['id'], false ),
				esc_html( $dossier['name'] )
			);
		}
		return $html;
	}

	public static function list_dropdown( string $post_type ): void {
		if ( 'attachment' !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$choisi = isset( $_GET[ self::PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::PARAM ] ) ) : '';
		printf(
			'<select name="%s" aria-label="Filtrer par dossier"><option value="">Tous les dossiers</option><option value="none"%s>Non rangés</option>%s</select>',
			esc_attr( self::PARAM ),
			selected( $choisi, 'none', false ),
			self::options( $choisi ) // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans options().
		);
	}

	public static function upload_dropdown(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		printf(
			'<p class="wam-folder-upload"><label>Ranger dans le dossier : <select class="wam-folder-upload__select"><option value="">Aucun</option>%s</select></label></p>',
			self::options( '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans options().
		);
	}

	/** Range un média dans un dossier existant, 0 pour le sortir de tout dossier. */
	public static function assign( int $attachment_id, int $folder_id ): void {
		if ( $folder_id > 0 && ! term_exists( $folder_id, self::TAXONOMY ) ) {
			return;
		}
		wp_set_object_terms( $attachment_id, $folder_id > 0 ? array( $folder_id ) : array(), self::TAXONOMY );
	}

	public static function assign_on_upload( int $attachment_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce vérifié par l'envoi WordPress.
		$folder_id = isset( $_REQUEST[ self::PARAM ] ) ? (int) $_REQUEST[ self::PARAM ] : 0;
		if ( $folder_id > 0 && current_user_can( 'upload_files' ) ) {
			self::assign( $attachment_id, $folder_id );
		}
	}

	public static function bulk_actions( array $actions ): array {
		foreach ( self::tree() as $dossier ) {
			$actions[ 'wam_folder_' . $dossier['id'] ] = 'Ranger dans : ' . esc_html( $dossier['name'] ); // WordPress n'échappe pas ces libellés.
		}
		$actions['wam_folder_0'] = 'Sortir du dossier';
		return $actions;
	}

	public static function handle_bulk( string $redirect, string $action, array $ids ): string {
		if ( preg_match( '/^wam_folder_(\d+)$/', $action, $m ) ) {
			foreach ( $ids as $id ) {
				if ( current_user_can( 'edit_post', (int) $id ) ) {
					self::assign( (int) $id, (int) $m[1] );
				}
			}
		}
		return $redirect;
	}

	public static function edit_field( array $fields, \WP_Post $post ): array {
		$termes = wp_get_object_terms( $post->ID, self::TAXONOMY, array( 'fields' => 'ids' ) );
		$choisi = ( ! is_wp_error( $termes ) && $termes ) ? (string) $termes[0] : '0';
		// Remplace le champ texte natif (liste de slugs) par un menu.
		unset( $fields[ self::TAXONOMY ] );
		$fields[ self::PARAM ] = array(
			'label' => 'Dossier',
			'input' => 'html',
			'html'  => sprintf(
				'<select name="attachments[%d][%s]"><option value="0">Aucun</option>%s</select>',
				$post->ID,
				self::PARAM,
				self::options( $choisi )
			),
		);
		return $fields;
	}

	public static function save_field( array $post, array $data ): array {
		if ( isset( $data[ self::PARAM ] ) && current_user_can( 'edit_post', (int) $post['ID'] ) ) {
			self::assign( (int) $post['ID'], (int) $data[ self::PARAM ] );
		}
		return $post;
	}

	private static function script( array $deps ): void {
		$chemin = 'assets/media-folders.js';
		wp_enqueue_script( 'wam-media-folders', WAM_BY_WAM_URL . $chemin, $deps, (string) filemtime( WAM_BY_WAM_DIR . $chemin ), true );
		$dossiers = array_map(
			static fn( $d ) => array(
				'id'   => $d['id'],
				'name' => esc_html( $d['name'] ),
			),
			self::tree()
		);
		wp_add_inline_script( 'wam-media-folders', 'window.wamFolders=' . wp_json_encode( $dossiers ) . ';', 'before' );
	}

	public static function enqueue(): void {
		self::script( array( 'jquery', 'media-views', 'wp-plupload' ) );
		// WordPress range les filtres sur une grille à deux colonnes : le nôtre en prend une troisième.
		wp_add_inline_style(
			'media-views',
			'.media-toolbar-secondary > label[for="wam-folder-filter"]{grid-column:3;grid-row:1}'
			. '.media-toolbar-secondary > #wam-folder-filter{grid-column:3;grid-row:2}'
		);
	}

	/** media-new.php n'utilise pas les fenêtres de médias, seulement l'envoi. */
	public static function enqueue_upload_page( string $ecran ): void {
		if ( 'media-new.php' === $ecran ) {
			self::script( array( 'jquery', 'plupload-handlers' ) );
		}
	}
}
