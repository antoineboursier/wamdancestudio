/**
 * Lightbox du bloc « Galerie WAM ».
 * Sans JS, chaque vignette reste un lien vers le fichier.
 * <dialog> natif : focus piégé, Échap et fond inerte fournis par le navigateur.
 */
(function () {
	if (!window.HTMLDialogElement) {
		return;
	}

	var dialog, scene, compteur, telecharger, precedent, suivant;
	var items = [];
	var index = 0;
	var zoomMoins, zoomPlus;
	var zoom = 1, decalX = 0, decalY = 0;
	var aGlisse = false;
	var ZOOM_MAX = 4;
	var PAS = 1.5;

	/** Bouton rond du thème : `.btn-secondary` + icône `.btn-icon` (l'image est choisie en CSS). */
	function bouton(balise, classe, label) {
		var b = document.createElement(balise);
		if (balise === 'button') {
			b.type = 'button';
		}
		b.className = 'btn-secondary wam-lightbox__btn ' + classe;
		b.setAttribute('aria-label', label);
		var icone = document.createElement('span');
		icone.className = 'btn-icon btn-icon--md';
		icone.setAttribute('aria-hidden', 'true');
		b.appendChild(icone);
		return b;
	}

	function construire() {
		dialog = document.createElement('dialog');
		dialog.className = 'wam-lightbox';
		dialog.setAttribute('aria-label', 'Galerie en plein écran');

		scene = document.createElement('div');
		scene.className = 'wam-lightbox__scene';

		compteur = document.createElement('span');
		compteur.className = 'wam-lightbox__compteur text-sm';
		compteur.setAttribute('aria-live', 'polite');

		telecharger = bouton('a', 'wam-lightbox__telecharger', 'Télécharger la photo');
		telecharger.setAttribute('download', '');
		telecharger.append('Télécharger');
		var fermer = bouton('button', 'wam-lightbox__fermer', 'Fermer');
		precedent = bouton('button', 'wam-lightbox__precedent', 'Précédent');
		suivant = bouton('button', 'wam-lightbox__suivant', 'Suivant');

		zoomMoins = bouton('button', 'wam-lightbox__zoom-moins', 'Dézoomer');
		zoomPlus = bouton('button', 'wam-lightbox__zoom-plus', 'Zoomer');

		dialog.append(scene, compteur, telecharger, fermer, precedent, suivant, zoomMoins, zoomPlus);
		document.body.appendChild(dialog);

		fermer.addEventListener('click', function () { dialog.close(); });
		precedent.addEventListener('click', function () { afficher(index - 1); });
		suivant.addEventListener('click', function () { afficher(index + 1); });
		zoomMoins.addEventListener('click', function () { zoomer(zoom / PAS); });
		zoomPlus.addEventListener('click', function () { zoomer(zoom * PAS); });

		dialog.addEventListener('close', function () {
			// L'événement arrive en différé : si la galerie a été rouverte entre-temps, on ne touche à rien.
			if (dialog.open) {
				return;
			}
			scene.textContent = ''; // coupe le son des vidéos
			document.documentElement.classList.remove('wam-lightbox-open');
		});

		// Clic à côté du média : on ferme (sauf à la fin d'un glissement).
		scene.addEventListener('click', function (e) {
			if (e.target === scene && !aGlisse) {
				dialog.close();
			}
		});

		dialog.addEventListener('keydown', function (e) {
			// Sur une vidéo, les flèches gardent leur rôle d'avance / recul.
			if (e.target.tagName === 'VIDEO') {
				return;
			}
			if (e.key === '+' || e.key === '=') {
				zoomer(zoom * PAS);
			} else if (e.key === '-') {
				zoomer(zoom / PAS);
			} else if (zoom > 1 && e.key.indexOf('Arrow') === 0) {
				// Photo agrandie : les flèches du clavier la déplacent.
				e.preventDefault();
				decalX += e.key === 'ArrowLeft' ? 80 : e.key === 'ArrowRight' ? -80 : 0;
				decalY += e.key === 'ArrowUp' ? 80 : e.key === 'ArrowDown' ? -80 : 0;
				appliquerZoom();
			} else if (e.key === 'ArrowLeft') {
				afficher(index - 1);
			} else if (e.key === 'ArrowRight') {
				afficher(index + 1);
			}
		});

		scene.addEventListener('wheel', function (e) {
			if (!scene.querySelector('img')) {
				return;
			}
			e.preventDefault();
			zoomer(zoom * Math.exp(-e.deltaY * 0.002), e.clientX, e.clientY);
		}, { passive: false });

		// Doigts et souris : pincer pour zoomer, glisser pour déplacer ou changer de photo.
		var doigts = {};
		var depart = null;

		scene.addEventListener('pointerdown', function (e) {
			doigts[e.pointerId] = { x: e.clientX, y: e.clientY };
			if (Object.keys(doigts).length === 1) {
				depart = { x: e.clientX, y: e.clientY, id: e.pointerId };
				aGlisse = false;
			} else {
				depart = null; // deux doigts : ce n'est plus un balayage
				aGlisse = true;
			}
		});

		window.addEventListener('pointermove', function (e) {
			var avant = doigts[e.pointerId];
			if (!avant) {
				return;
			}
			var apres = { x: e.clientX, y: e.clientY };
			var autre = Object.keys(doigts).filter(function (id) { return id !== String(e.pointerId); })[0];
			doigts[e.pointerId] = apres;

			if (depart && Math.hypot(apres.x - depart.x, apres.y - depart.y) > 5) {
				aGlisse = true;
			}

			if (autre && scene.querySelector('img')) {
				var a = doigts[autre];
				var ecartAvant = Math.hypot(avant.x - a.x, avant.y - a.y);
				decalX += (apres.x - avant.x) / 2;
				decalY += (apres.y - avant.y) / 2;
				zoomer(zoom * Math.hypot(apres.x - a.x, apres.y - a.y) / (ecartAvant || 1), (apres.x + a.x) / 2, (apres.y + a.y) / 2);
			} else if (zoom > 1) {
				decalX += apres.x - avant.x;
				decalY += apres.y - avant.y;
				appliquerZoom();
			}
		});

		function lacher(e) {
			if (!doigts[e.pointerId]) {
				return;
			}
			delete doigts[e.pointerId];
			if (e.type !== 'pointerup' || e.pointerType !== 'touch' || !depart || depart.id !== e.pointerId || zoom > 1) {
				return;
			}
			var dx = e.clientX - depart.x;
			var dy = e.clientY - depart.y;
			depart = null;
			if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) {
				afficher(index + (dx < 0 ? 1 : -1));
			}
		}
		window.addEventListener('pointerup', lacher);
		window.addEventListener('pointercancel', lacher);
	}

	function appliquerZoom() {
		var img = scene.querySelector('img');
		if (!img) {
			return;
		}
		// Taille réellement dessinée (l'image est ajustée dans son cadre).
		var k = img.naturalWidth ? Math.min(img.offsetWidth / img.naturalWidth, img.offsetHeight / img.naturalHeight) : 0;
		var maxX = Math.max(0, (img.naturalWidth * k * zoom - scene.clientWidth) / 2);
		var maxY = Math.max(0, (img.naturalHeight * k * zoom - scene.clientHeight) / 2);
		decalX = Math.min(maxX, Math.max(-maxX, decalX));
		decalY = Math.min(maxY, Math.max(-maxY, decalY));

		img.style.transform = zoom > 1 ? 'translate(' + decalX + 'px, ' + decalY + 'px) scale(' + zoom + ')' : '';
		scene.classList.toggle('is-zoomee', zoom > 1);
		zoomMoins.setAttribute('aria-disabled', String(zoom <= 1));
		zoomPlus.setAttribute('aria-disabled', String(zoom >= ZOOM_MAX));
	}

	/** Zoome en gardant fixe le point (x, y) de l'écran, ou le centre par défaut. */
	function zoomer(valeur, x, y) {
		var cadre = scene.getBoundingClientRect();
		var px = x === undefined ? 0 : x - cadre.left - cadre.width / 2;
		var py = y === undefined ? 0 : y - cadre.top - cadre.height / 2;
		valeur = Math.min(ZOOM_MAX, Math.max(1, valeur));
		decalX = px - (px - decalX) * valeur / zoom;
		decalY = py - (py - decalY) * valeur / zoom;
		zoom = valeur;
		appliquerZoom();
	}

	function media(item) {
		var node;

		if (item.getAttribute('data-type') === 'video') {
			node = document.createElement('video');
			node.src = item.href;
			node.controls = true;
			node.autoplay = true;
			node.playsInline = true;
		} else {
			node = document.createElement('img');
			node.src = item.href;
			var vignette = item.querySelector('img');
			node.alt = vignette ? vignette.alt : '';
			node.draggable = false;
		}
		return node;
	}

	function afficher(n) {
		index = (n + items.length) % items.length;
		var item = items[index];

		scene.textContent = '';
		scene.appendChild(media(item));
		zoom = 1;
		decalX = decalY = 0;
		scene.classList.remove('is-zoomee');
		zoomMoins.hidden = zoomPlus.hidden = item.getAttribute('data-type') !== 'image';
		zoomMoins.setAttribute('aria-disabled', 'true');
		zoomPlus.setAttribute('aria-disabled', 'false');
		compteur.textContent = (index + 1) + ' / ' + items.length + (items.length > 1 ? ' photos' : ' photo');

		var fichier = item.getAttribute('data-download');
		telecharger.hidden = !fichier;
		if (fichier) {
			telecharger.href = fichier;
		}
		precedent.hidden = suivant.hidden = items.length < 2;
	}

	document.addEventListener('click', function (e) {
		var item = e.target.closest ? e.target.closest('.wam-galerie__item') : null;
		// Ctrl / Cmd / Maj + clic : on laisse le navigateur ouvrir le fichier.
		if (!item || e.ctrlKey || e.metaKey || e.shiftKey) {
			return;
		}
		e.preventDefault();
		if (!dialog) {
			construire();
		}
		items = Array.prototype.slice.call(item.closest('.wam-galerie').querySelectorAll('.wam-galerie__item'));
		document.documentElement.classList.add('wam-lightbox-open');
		dialog.showModal();
		afficher(items.indexOf(item));
	});
})();

/*
 * Mosaïque : chaque tuile va dans la colonne la moins haute, certaines (tirées
 * au hasard) sur deux colonnes. Le tirage dépend de l'adresse du média, il est
 * donc le même à chaque visite. Sans JS, les colonnes CSS prennent le relais.
 */
(function () {
	'use strict';

	function hasard(texte, graine) {
		var h = graine;
		for (var i = 0; i < texte.length; i++) {
			h = Math.imul(h ^ texte.charCodeAt(i), 16777619);
		}
		h ^= h >>> 15;
		h = Math.imul(h, 2246822507);
		h ^= h >>> 13;
		return (h >>> 0) / 4294967296;
	}

	function placer(galerie) {
		var largeur = galerie.clientWidth;
		if (!largeur) { return; }

		var colonnes = window.matchMedia('(min-width: 1024px)').matches ? 6
			: window.matchMedia('(min-width: 640px)').matches ? 4 : 2;
		galerie.classList.add('is-mosaique');

		var items = galerie.querySelectorAll('.wam-galerie__item');
		var ecart = parseFloat(getComputedStyle(items[0]).getPropertyValue('--wam-spacing-xs')) *
			parseFloat(getComputedStyle(document.documentElement).fontSize) || 12;
		var colonne = (largeur - ecart * (colonnes - 1)) / colonnes;
		var bas = [];
		var dernieres = [];
		for (var i = 0; i < colonnes; i++) { bas.push(0); dernieres.push(null); }

		Array.prototype.forEach.call(items, function (item) {
			var adresse = item.getAttribute('href');
			var ratio = Math.min(1.6, Math.max(0.6, parseFloat(item.dataset.ratio) || 0.75));
			var debut = -1;
			var c;

			// Grande tuile : il faut deux colonnes voisines à peu près au même niveau.
			if (hasard(adresse, 7) < (colonnes > 2 ? 0.25 : 0.15)) {
				var meilleur = Infinity;
				for (c = 0; c < colonnes - 1; c++) {
					var ecartNiveau = Math.abs(bas[c] - bas[c + 1]);
					var courte = bas[c] < bas[c + 1] ? c : c + 1;
					var rattrapable = ecartNiveau < 1 || (ecartNiveau <= colonne * 0.35 && dernieres[courte] && !dernieres[courte].large);
					var score = Math.max(bas[c], bas[c + 1]) + ecartNiveau;
					if (rattrapable && score < meilleur) { meilleur = score; debut = c; }
				}
			}

			var large = debut > -1;
			var w = large ? colonne * 2 + ecart : colonne;
			var h = w * ratio;
			var y;

			if (large) {
				y = Math.max(bas[debut], bas[debut + 1]);
				// La colonne la plus courte est rallongée pour ne pas laisser de trou.
				var basse = bas[debut] < bas[debut + 1] ? debut : debut + 1;
				if (y - bas[basse] >= 1) {
					var precedente = dernieres[basse].element;
					precedente.style.height = (parseFloat(precedente.style.height) + y - bas[basse]) + 'px';
				}
			} else {
				debut = bas.indexOf(Math.min.apply(null, bas));
				y = bas[debut];
				// Hauteur légèrement variée : des photos de même format ne s'alignent pas.
				h *= 0.82 + hasard(adresse, 31) * 0.36;
			}

			item.style.left = (debut * (colonne + ecart)) + 'px';
			item.style.top = y + 'px';
			item.style.width = w + 'px';
			item.style.height = h + 'px';

			for (c = debut; c <= debut + (large ? 1 : 0); c++) {
				bas[c] = y + h + ecart;
				dernieres[c] = { element: item, large: large };
			}
		});

		galerie.style.height = (Math.max.apply(null, bas) - ecart) + 'px';
	}

	Array.prototype.forEach.call(document.querySelectorAll('.wam-galerie'), function (galerie) {
		var largeur = 0;
		new ResizeObserver(function () {
			if (galerie.clientWidth !== largeur) {
				largeur = galerie.clientWidth;
				placer(galerie);
			}
		}).observe(galerie);
	});
})();
