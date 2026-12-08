/**
 * Galerie des fiches « Produits WAM » : la vignette cliquée remplace le visuel
 * principal. La photo propre à une variation (taille, couleur) s'affiche aussi.
 */
(function () {
    var media = document.querySelector('.product-wam__media');
    if (!media) return;

    var main = media.querySelector('.page-hero__image-img');
    if (!main) return;

    var thumbs = media.querySelectorAll('.product-wam__thumb');
    var initial = {
        id: thumbs.length ? thumbs[0].dataset.id : '',
        src: main.getAttribute('src'),
        srcset: main.getAttribute('srcset'),
        width: main.getAttribute('width'),
        height: main.getAttribute('height'),
        alt: main.getAttribute('alt')
    };

    function show(image) {
        ['srcset', 'src', 'width', 'height', 'alt'].forEach(function (name) {
            if (image[name]) {
                main.setAttribute(name, image[name]);
            } else if (name === 'srcset') {
                main.removeAttribute(name);
            }
        });
        thumbs.forEach(function (thumb) {
            if (thumb.dataset.id === String(image.id)) {
                thumb.setAttribute('aria-current', 'true');
            } else {
                thumb.removeAttribute('aria-current');
            }
        });
    }

    thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function (event) {
            event.preventDefault();
            show({
                id: thumb.dataset.id,
                src: thumb.getAttribute('href'),
                srcset: thumb.dataset.srcset,
                width: thumb.dataset.width,
                height: thumb.dataset.height,
                alt: thumb.dataset.alt
            });
        });
    });

    // Évènements de variation émis par WooCommerce (jQuery uniquement).
    if (window.jQuery) {
        window.jQuery('.product-wam__content .variations_form')
            .on('found_variation', function (event, variation) {
                var image = variation.image;
                if (!image || !image.src) return;
                show({
                    id: variation.image_id,
                    src: image.src,
                    srcset: image.srcset || '',
                    width: image.src_w,
                    height: image.src_h,
                    alt: image.alt
                });
            })
            .on('reset_data', function () {
                show(initial);
            });
    }
})();
