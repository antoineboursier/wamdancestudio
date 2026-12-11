/**
 * Bloc « Galerie WAM » (éditeur). ES5 + createElement, sans étape de build,
 * comme blocks/tarifs/index.js. Le rendu public est dans inc/galerie-block.php.
 */
(function () {
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useRef = wp.element.useRef;
	var useRefEffect = wp.compose.useRefEffect;
	var useSelect = wp.data.useSelect;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var Button = wp.components.Button;

	function Vignette(props) {
		var item = props.item;
		var media = useSelect(function (select) {
			return item.id ? select('core').getMedia(item.id) : null;
		}, [item.id]);

		if (!media) {
			return el('span', { className: 'wam-galerie-edit__attente' }, 'Média ' + item.id);
		}
		if (media.media_type !== 'image' && (media.mime_type || '').indexOf('video/') === 0) {
			return el('video', { src: media.source_url + '#t=0.1', preload: 'metadata', muted: true });
		}
		var sizes = (media.media_details && media.media_details.sizes) || {};
		var petite = sizes.medium || sizes.thumbnail;
		return el('img', { src: petite ? petite.source_url : media.source_url, alt: media.alt_text || '', draggable: false });
	}

	function Edit(props) {
		var items = (props.attributes.items || []).filter(function (i) { return i.id; });
		var glisseState = useState(null);
		var glisse = glisseState[0];
		var setGlisse = glisseState[1];
		var deplacerRef = useRef();

		function enregistrer(liste) {
			props.setAttributes({ items: liste });
		}

		function deplacer(de, vers) {
			if (de === null || vers < 0 || vers >= items.length || de === vers) {
				return;
			}
			var liste = items.slice();
			liste.splice(vers, 0, liste.splice(de, 1)[0]);
			enregistrer(liste);
		}

		function ajouterMedias(medias) {
			var presents = items.map(function (i) { return i.id; });
			var nouveaux = medias
				.filter(function (m) { return presents.indexOf(m.id) === -1; })
				.map(function (m) { return { id: m.id }; });
			enregistrer(items.concat(nouveaux));
		}

		deplacerRef.current = deplacer;

		/*
		 * Glisser-déposer en événements natifs, arrêtés au niveau de la grille.
		 * Le bloc WordPress qui l'entoure écoute « dragstart » et annule tout
		 * glissement qui ne part pas du bloc lui-même : sans stopPropagation(),
		 * les vignettes ne bougent jamais.
		 */
		var grilleRef = useRefEffect(function (grille) {
			var depuis = null;

			function position(e) {
				var c = e.target.closest ? e.target.closest('.wam-galerie-edit__case') : null;
				return c ? Number(c.getAttribute('data-index')) : null;
			}
			function fin() {
				depuis = null;
				setGlisse(null);
			}
			var ecouteurs = {
				dragstart: function (e) {
					e.stopPropagation();
					depuis = position(e);
					e.dataTransfer.effectAllowed = 'move';
					e.dataTransfer.setData('wam-galerie', String(depuis));
					setGlisse(depuis);
				},
				dragover: function (e) {
					if (depuis !== null) {
						e.preventDefault();
						e.stopPropagation();
					}
				},
				drop: function (e) {
					if (depuis === null) {
						return;
					}
					e.preventDefault();
					e.stopPropagation();
					var vers = position(e);
					if (vers !== null) {
						deplacerRef.current(depuis, vers);
					}
					fin();
				},
				dragend: function (e) {
					e.stopPropagation();
					fin();
				}
			};
			Object.keys(ecouteurs).forEach(function (nom) { grille.addEventListener(nom, ecouteurs[nom]); });
			return function () {
				Object.keys(ecouteurs).forEach(function (nom) { grille.removeEventListener(nom, ecouteurs[nom]); });
			};
		}, []);

		var vignettes = items.map(function (item, i) {
			return el(
				'div',
				{
					key: item.id,
					className: 'wam-galerie-edit__case' + (glisse === i ? ' is-dragged' : ''),
					draggable: true,
					'data-index': i
				},
				el(Vignette, { item: item }),
				el(
					'div',
					{ className: 'wam-galerie-edit__actions' },
					el(Button, { icon: 'arrow-left-alt2', label: 'Avancer', size: 'small', disabled: i === 0, onClick: function () { deplacer(i, i - 1); } }),
					el(Button, { icon: 'arrow-right-alt2', label: 'Reculer', size: 'small', disabled: i === items.length - 1, onClick: function () { deplacer(i, i + 1); } }),
					el(Button, {
						icon: 'trash',
						label: 'Retirer de la galerie',
						size: 'small',
						onClick: function () {
							enregistrer(items.filter(function (_, j) { return j !== i; }));
						}
					})
				)
			);
		});

		return el(
			'div',
			useBlockProps({ className: 'wam-galerie-edit' }),
			items.length
				? el('div', { className: 'wam-galerie-edit__titre' }, items.length + (items.length > 1 ? ' médias' : ' média'))
				: null,
			items.length ? el('div', { className: 'wam-galerie-edit__grille', ref: grilleRef }, vignettes) : null,
			el(MediaUploadCheck, null, el(MediaUpload, {
				multiple: 'add',
				allowedTypes: ['image', 'video'],
				onSelect: ajouterMedias,
				render: function (r) {
					return el(Button, { variant: 'primary', onClick: r.open }, 'Ajouter des photos ou vidéos');
				}
			}))
		);
	}

	wp.blocks.registerBlockType('wam/galerie', {
		apiVersion: 2,
		title: 'Galerie WAM',
		description: 'Photos et vidéos en mosaïque, ouvertes en grand au clic. Les photos sont téléchargeables une à une.',
		icon: 'format-gallery',
		category: 'media',
		keywords: ['galerie', 'photo', 'vidéo', 'wam'],
		supports: { html: false },
		attributes: {
			items: { type: 'array', default: [] }
		},
		edit: Edit,
		save: function () {
			return null;
		}
	});
})();
