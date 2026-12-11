/* Dossiers de la médiathèque : menu de filtre et dossier choisi à l'envoi. */
( function ( $ ) {
	var dossierEnvoi = '';

	function choisirDossierEnvoi( valeur ) {
		dossierEnvoi = valeur;
		$( '.wam-folder-upload__select' ).val( valeur );
	}

	$( document ).on( 'change', '.wam-folder-upload__select', function () {
		choisirDossierEnvoi( this.value );
	} );

	function brancher( uploader ) {
		uploader.bind( 'BeforeUpload', function ( up ) {
			up.settings.multipart_params.wam_folder = dossierEnvoi;
		} );
	}

	// Page « Ajouter un média » : l'objet plupload global est créé au chargement.
	$( window ).on( 'load', function () {
		if ( window.uploader && window.uploader.bind ) {
			brancher( window.uploader );
		}
	} );

	var media = window.wp && window.wp.media;
	if ( ! media || ! media.view ) {
		return;
	}

	// Fenêtres de médias : l'outil d'envoi naît au premier « ready » de cette vue.
	// (Pas wp.Uploader.prototype.init : d'autres extensions le remplacent.)
	var Fenetre = media.view.UploaderWindow;
	media.view.UploaderWindow = Fenetre.extend( {
		ready: function () {
			var existait = !! this.uploader;
			var retour = Fenetre.prototype.ready.apply( this, arguments );
			if ( ! existait && this.uploader && this.uploader.uploader ) {
				brancher( this.uploader.uploader );
			}
			return retour;
		},
	} );

	var Filtre = media.view.AttachmentFilters.extend( {
		id: 'wam-folder-filter',
		createFilters: function () {
			var filtres = {
				all: { text: 'Tous les dossiers', props: { wam_folder: null }, priority: 1 },
				none: { text: 'Non rangés', props: { wam_folder: 'none' }, priority: 2 },
			};
			( window.wamFolders || [] ).forEach( function ( dossier, i ) {
				filtres[ 'd' + dossier.id ] = {
					text: dossier.name,
					props: { wam_folder: String( dossier.id ) },
					priority: 10 + i,
				};
			} );
			this.filters = filtres;
		},
	} );

	var Navigateur = media.view.AttachmentsBrowser;
	media.view.AttachmentsBrowser = Navigateur.extend( {
		createToolbar: function () {
			Navigateur.prototype.createToolbar.apply( this, arguments );
			var props = this.collection.props;

			this.toolbar.set( 'wamFolderLabel', new media.view.Label( {
				value: 'Filtrer par dossier',
				attributes: { for: 'wam-folder-filter' },
				priority: -76,
			} ).render() );
			this.toolbar.set( 'wamFolder', new Filtre( {
				controller: this.controller,
				model: props,
				priority: -76,
			} ).render() );

			// Ouvrir un dossier le propose aussi pour les prochains envois.
			this.listenTo( props, 'change:wam_folder', function () {
				var valeur = props.get( 'wam_folder' );
				choisirDossierEnvoi( valeur && 'none' !== valeur ? valeur : '' );
			} );

			// WordPress n'ajoute pas seul les nouveaux fichiers à une liste filtrée.
			if ( window.wp.Uploader ) {
				this.listenTo( window.wp.Uploader.queue, 'reset', function () {
					if ( props.get( 'wam_folder' ) ) {
						props.set( 'ignore', Date.now() );
					}
				} );
			}
		},
	} );

	var Envoi = media.view.UploaderInline;
	media.view.UploaderInline = Envoi.extend( {
		ready: function () {
			this.$( '.wam-folder-upload__select' ).val( dossierEnvoi );
			return Envoi.prototype.ready.apply( this, arguments );
		},
	} );
} )( window.jQuery );
