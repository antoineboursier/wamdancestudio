<?php
/**
 * Bloc « Galerie WAM » : photos et vidéos en mosaïque, ouvertes en lightbox.
 *
 * Bloc dynamique : l'article ne stocke que la liste des médias de la
 * médiathèque (`{"id":123}`), le HTML est produit ici à l'affichage.
 *
 * @package wamv1
 */

add_action( 'init', 'wamv1_register_galerie_block' );

if ( ! function_exists( 'wamv1_register_galerie_block' ) ) {
    function wamv1_register_galerie_block(): void {
        $dir = get_template_directory();
        $uri = get_template_directory_uri();

        wp_register_script(
            'wam-galerie-editor',
            $uri . '/blocks/galerie/index.js',
            [ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-data', 'wp-core-data' ],
            filemtime( $dir . '/blocks/galerie/index.js' ),
            true
        );

        wp_register_style( 'wam-galerie', $uri . '/assets/css/galerie.css', [], filemtime( $dir . '/assets/css/galerie.css' ) );

        wp_register_script(
            'wam-galerie',
            $uri . '/assets/js/galerie.js',
            [],
            filemtime( $dir . '/assets/js/galerie.js' ),
            [ 'in_footer' => true, 'strategy' => 'defer' ]
        );

        register_block_type( 'wam/galerie', [
            'editor_script'   => 'wam-galerie-editor',
            'editor_style'    => 'wam-galerie',
            'attributes'      => [
                'items' => [ 'type' => 'array', 'default' => [] ],
            ],
            'render_callback' => 'wamv1_render_galerie_block',
        ] );
    }
}

/* Le CSS part dans le <head> quand le contenu porte le bloc (évite un flash sans style). */
add_action( 'wp_enqueue_scripts', 'wamv1_enqueue_galerie_css', 20 );

if ( ! function_exists( 'wamv1_enqueue_galerie_css' ) ) {
    function wamv1_enqueue_galerie_css(): void {
        if ( is_singular() && has_block( 'wam/galerie', get_queried_object_id() ) ) {
            wp_enqueue_style( 'wam-galerie' );
        }
    }
}

if ( ! function_exists( 'wamv1_galerie_item' ) ) {
    /** HTML d'une vignette. Chaîne vide si le média n'existe plus ou n'est pas pris en charge. */
    function wamv1_galerie_item( array $item ): string {
        $id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;

        $fichier = wp_get_attachment_url( $id );
        if ( ! $id || ! $fichier || 'attachment' !== get_post_type( $id ) ) {
            return '';
        }

        // Format du média (hauteur / largeur), utilisé par le JS pour placer la tuile.
        $meta  = (array) wp_get_attachment_metadata( $id );
        $ratio = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? round( $meta['height'] / $meta['width'], 3 ) : 0.75;

        if ( wp_attachment_is( 'image', $id ) ) {
            $alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
            $grande  = wp_get_attachment_image_url( $id, '2048x2048' ) ?: $fichier;
            $origine = wp_get_original_image_url( $id ) ?: $fichier;

            return sprintf(
                '<a class="wam-galerie__item" data-ratio="%s" href="%s" data-type="image" data-download="%s" aria-label="%s">%s</a>',
                esc_attr( (string) $ratio ),
                esc_url( $grande ),
                esc_url( $origine ),
                esc_attr( $alt ? 'Agrandir : ' . $alt : 'Agrandir la photo' ),
                wp_get_attachment_image( $id, 'large', false, [
                    'class'           => 'wam-galerie__media',
                    // Large : certaines tuiles occupent deux colonnes.
                    'sizes'           => '(max-width: 639px) 100vw, (max-width: 1023px) 50vw, 420px',
                    'loading'         => 'lazy',
                    'data-no-overlay' => '1',
                ] )
            );
        }

        if ( wp_attachment_is( 'video', $id ) ) {
            // `#t=0.1` : le navigateur affiche la première image au lieu d'un cadre noir.
            return sprintf(
                '<a class="wam-galerie__item wam-galerie__item--video" data-ratio="%s" href="%s" data-type="video" aria-label="%s"><video class="wam-galerie__media" src="%s" preload="metadata" muted playsinline tabindex="-1"></video></a>',
                esc_attr( (string) $ratio ),
                esc_url( $fichier ),
                esc_attr( 'Lire la vidéo : ' . get_the_title( $id ) ),
                esc_url( $fichier . '#t=0.1' )
            );
        }

        return '';
    }
}

if ( ! function_exists( 'wamv1_render_galerie_block' ) ) {
    function wamv1_render_galerie_block( $attributes ): string {
        $html = '';
        foreach ( (array) ( $attributes['items'] ?? [] ) as $item ) {
            $html .= wamv1_galerie_item( (array) $item );
        }

        if ( '' === $html ) {
            return '';
        }

        wp_enqueue_style( 'wam-galerie' );
        wp_enqueue_script( 'wam-galerie' );

        return '<div class="wam-galerie">' . $html . '</div>';
    }
}
