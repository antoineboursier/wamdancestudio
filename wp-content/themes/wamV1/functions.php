<?php
/**
 * Functions and definitions
 *
 * @package wamv1
 */

// -------------------------------------------------------
// Includes
// -------------------------------------------------------
require_once get_template_directory() . '/inc/roles.php';
require_once get_template_directory() . '/inc/admin-ui.php';
require_once get_template_directory() . '/inc/admin-config.php';
require_once get_template_directory() . '/inc/admin-widget-cours.php';
require_once get_template_directory() . '/inc/cours-options.php';
require_once get_template_directory() . '/inc/tarifs.php';
require_once get_template_directory() . '/inc/tarifs-blocks.php';
require_once get_template_directory() . '/inc/galerie-block.php';
require_once get_template_directory() . '/inc/schema.php';
require_once get_template_directory() . '/inc/shortcodes.php';
require_once get_template_directory() . '/inc/no-comments.php';
require_once get_template_directory() . '/inc/accessibility.php';
require_once get_template_directory() . '/inc/theme-tweaks.php';
require_once get_template_directory() . '/inc/nav-walker.php';
require_once get_template_directory() . '/inc/cleanup.php';
require_once get_template_directory() . '/inc/smtp-config.php';
require_once get_template_directory() . '/inc/contact-form-handler.php';
require_once get_template_directory() . '/inc/performance.php';
require_once get_template_directory() . '/inc/google-business.php';
require_once get_template_directory() . '/inc/llms-txt.php';
require_once get_template_directory() . '/inc/seo-meta.php';
require_once get_template_directory() . '/inc/openagenda.php';
require_once get_template_directory() . '/inc/gbp.php';

// -------------------------------------------------------
// Setup
// -------------------------------------------------------
if (!function_exists('wamv1_setup')):
    function wamv1_setup()
    {
        /* Déclaration du textdomain pour la traduction (i18n) */
        load_theme_textdomain('wamv1', get_template_directory() . '/languages');

        /* Largeur maximale du contenu (oEmbeds, images) */
        global $content_width;
        if (!isset($content_width)) {
            $content_width = 1536; // Aligné sur var(--wam-max-screen) dans Tokens CSS
        }

        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_image_size('wamv1-page-hero', 1536, 600, true); // banner pages (landscape)
        add_image_size('wam-page-thumbnail', 1248, 400, true); // header listing pages (Retina x2)
        add_image_size('wam-card-thumbnail', 466, 370, true); // thumbnail cours card (x2 for Retina)
        add_image_size('wam-hero', 1536, 800, true); // héros single plein écran
        add_image_size('wam-card', 1600, 1200, true); // card media & colonne hero (Retina x2)
        add_image_size('wam-square', 1200, 1200, true); // visuel 1:1 stages/événements — hero fiche (600x600 @2x Retina)
        add_image_size('wam-square-md', 600, 600, true); // visuel 1:1 stages/événements — card listing (300x300 @2x Retina)
        add_image_size('wam-portrait', 960, 1440, true); // photo profil portrait 2:3 (480x720 @2x Retina)
        add_image_size('wam-prof-thumb', 400, 600, true); // vignette prof card 2:3 (200x300 @2x Retina)
        add_image_size('wam-thumb', 800, 600, true); // miniature vignette compacte (Retina x2)
        add_theme_support('editor-styles');
        add_theme_support('html5', array(
            'search-form',
            'gallery',
            'caption',
            'style',
            'script',
        ));

        // Menu de navigation principal
        register_nav_menus(array(
            'primary' => __('Menu principal', 'wamv1'),
            'footer' => __('Menu footer', 'wamv1'),
        ));

        // Support WooCommerce
        add_theme_support('woocommerce');
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');

        // Editor styles — back office fidèle au front
        add_editor_style(array(
            'assets/css/tokens.css',
            'assets/css/base.css',
            'assets/css/prose-shared.css',
            'assets/css/editor.css',
        ));
    }
endif;
add_action('after_setup_theme', 'wamv1_setup');

// -------------------------------------------------------
// Injection de la classe wam-prose sur le body de l'éditeur Gutenberg
// Permet à prose-shared.css d'être actif dans le back via un seul fichier CSS
// -------------------------------------------------------
add_filter('block_editor_settings_all', function ($settings) {
    $settings['bodyClassName'] = trim(($settings['bodyClassName'] ?? '') . ' wam-prose');
    return $settings;
});
add_filter('mce_body_class', function ($classes) {
    return $classes . ' wam-prose';
});

// -------------------------------------------------------
// Noindex pages WooCommerce non-SEO
// -------------------------------------------------------
add_action('wp_head', function () {
    // Garde : les conditionnelles WooCommerce n'existent pas si le plugin est inactif
    $is_wc_page = class_exists('WooCommerce') && (is_cart() || is_checkout() || is_account_page());
    if ($is_wc_page || is_page_template('page-reinscription.php')) {
        echo '<meta name="robots" content="noindex, nofollow">';
    }
});

// Exclure explicitement la page du sitemap Yoast SEO
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($excluded_ids) {
    // On cherche la page qui utilise le template de réinscription
    $pages = get_posts([
        'post_type' => 'page',
        'fields' => 'ids',
        'meta_query' => [
            [
                'key' => '_wp_page_template',
                'value' => 'page-reinscription.php'
            ]
        ]
    ]);
    if (!empty($pages)) {
        $excluded_ids = array_merge($excluded_ids, $pages);
    }
    return $excluded_ids;
});

// -------------------------------------------------------
// Configuration des icônes de catégories de cours
// -------------------------------------------------------
function wamv1_get_cat_cours_icons() {
    return [
        'cours-solo'      => 'dancer_courssolo.svg',
        'solo'            => 'dancer_courssolo.svg',
        'danse-solo'      => 'dancer_courssolo.svg',
        'danse-adeux'     => 'dancer_adeux.svg',
        'a-deux'          => 'dancer_adeux.svg',
        'danse-en-couple' => 'dancer_adeux.svg',
        'couple'          => 'dancer_adeux.svg',
        'enfants'         => 'dancer_warmup.svg',
        'danse-enfant'    => 'dancer_warmup.svg',
        'enfants-ados'    => 'dancer_warmup.svg',
        'ados'            => 'dancer_warmup.svg',
        'ados-adultes'    => 'dancer_courssolo.svg',
    ];
}

// -------------------------------------------------------
// Titre H1 des archives de styles de cours (taxonomie cat_cours)
// -------------------------------------------------------
/**
 * Le nom du terme est pensé pour les filtres et les en-têtes de section : court
 * (« Ados », « À deux (adultes) »). Il fait donc un H1 trop pauvre sur l'archive,
 * qui est indexée et se positionne sur des requêtes « cours de danse … ».
 *
 * Ces titres restent volontairement dans le code : ils se déploient par git,
 * survivent aux `ddev pull` et n'ont rien à ressaisir en prod — contrairement à
 * la description du terme, qui elle est en base.
 * Le <title> reste piloté par Yoast et n'est pas touché ici.
 *
 * Ajouter une entrée ici si un nouveau terme cat_cours est créé.
 */
function wamv1_cat_cours_h1($term) {
    if (!$term instanceof WP_Term) {
        return '';
    }

    $titres = [
        'enfants'    => 'Cours de danse enfants',
        'ados'       => 'Cours de danse ados',
        'a-deux'     => 'Cours de danse à deux',
        'danse-solo' => 'Cours de danse solo (adultes)',
        'troupe'     => 'Troupe de danse',
    ];

    return $titres[$term->slug] ?? 'Cours de danse ' . $term->name;
}

// -------------------------------------------------------
// Styles de display custom (Gutenberg Block Styles)
// régièrent les variantes typographiques WAM dans l'éditeur
// -------------------------------------------------------
function wamv1_register_text_styles()
{
    // Variantes typographiques uniquement sur core/heading (sémantique correcte)
    // → Title Norm (Outfit Bold) : styles natifs, pas de block_style nécessaire

    // Title Cool — WAM Font (police signature)
    register_block_style('core/heading', ['name' => 'title-cool-lg', 'label' => 'Title Cool LG']);
    register_block_style('core/heading', ['name' => 'title-cool-md', 'label' => 'Title Cool MD']);

    // Title Sign — Mallia
    register_block_style('core/heading', ['name' => 'title-sign-lg', 'label' => 'Title Sign LG']);
    register_block_style('core/heading', ['name' => 'title-sign-md', 'label' => 'Title Sign MD']);
    register_block_style('core/heading', ['name' => 'title-sign-sm', 'label' => 'Title Sign SM']);
}
add_action('init', 'wamv1_register_text_styles');

/**
 * Enregistrement des Blocs Gutenberg Natifs (Sans ACF Pro)
 */
add_action('init', 'wamv1_register_native_blocks');
function wamv1_register_native_blocks() {
    // 1. Déclaration du script JS pour l'éditeur
    wp_register_script(
        'wam-reviews-editor',
        get_template_directory_uri() . '/blocks/reviews/index.js',
        array('wp-blocks', 'wp-element', 'wp-server-side-render'),
        filemtime(get_template_directory() . '/blocks/reviews/index.js')
    );

    // 2. CSS de l'éditeur : prose-shared.css pour que les avis soient stylés dans Gutenberg
    wp_register_style(
        'wam-reviews-editor-style',
        get_template_directory_uri() . '/assets/css/prose-shared.css',
        array(),
        filemtime(get_template_directory() . '/assets/css/prose-shared.css')
    );

    // 3. Enregistrement du bloc conteneur
    register_block_type('wam/reviews', array(
        'editor_script'   => 'wam-reviews-editor',
        'editor_style'    => 'wam-reviews-editor-style',
        'render_callback' => 'wamv1_render_reviews_block'
    ));
}

function wamv1_render_reviews_block($attributes, $content) {
    ob_start();
    // On passe les attributs (comme l'ancre) et le contenu des InnerBlocks au template
    get_template_part('template-parts/section', 'reviews', array(
        'block_attributes' => $attributes,
        'content'          => $content
    ));
    return ob_get_clean();
}

// -------------------------------------------------------
function wamv1_scripts()
{
    if (is_admin())
        return;
    /**
     * Utilitaire interne pour récupérer la version d'un asset (filemtime)
     * Évite le cache stale quand un fichier individuel change.
     */
    $get_ver = function ($relative_path) {
        $full_path = get_template_directory() . '/' . ltrim($relative_path, '/');
        return file_exists($full_path) ? filemtime($full_path) : '1.0.0';
    };

    $ver = $get_ver('style.css');
    $css = get_template_directory_uri() . '/assets/css/';
    $js = get_template_directory_uri() . '/assets/js/';

    // -------------------------------------------------------
    // 1. style.css — requis WordPress (header thème)
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-style', get_stylesheet_uri(), array(), $ver);

    // -------------------------------------------------------
    // 2. tokens.css — variables CSS WP (--wp--preset--*)
    //    Nécessaire pour les composants PHP qui utilisent
    //    les CSS vars directement (bg-pattern, border, etc.)
    //    TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-tokens', $css . 'tokens.css', array('wamv1-style'), $get_ver('assets/css/tokens.css'));

    // -------------------------------------------------------
    // 2b. base.css — Typographie globale, has-*, is-style-*
    //     Doit être chargé après tokens (dépend des variables)
    //     et avant main.css pour que main puisse surcharger
    //     TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-base', $css . 'base.css', array('wamv1-tokens'), $get_ver('assets/css/base.css'));

    // -------------------------------------------------------
    // 4. components.css — Composants réutilisables vanilla CSS
    //    Boutons, header, footer, nav overlay, cards, etc.
    //    Chargé après base.css
    //    TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-components', $css . 'components.css', array('wamv1-base'), $get_ver('assets/css/components.css'));

    // -------------------------------------------------------
    // 5. layout.css — Structure globale vanilla CSS
    //    site-main, sections, grilles réutilisables
    //    TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-layout', $css . 'layout.css', array('wamv1-components'), $get_ver('assets/css/layout.css'));

    // -------------------------------------------------------
    // accessibility.css — module accessibilité global
    // TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-accessibility', $css . 'accessibility.css', array('wamv1-layout'), $get_ver('assets/css/accessibility.css'));

    // -------------------------------------------------------
    // forms.css — champs formulaires (Fluent Forms, MailPoet, natifs)
    // TOUTES LES PAGES (formulaires peuvent apparaître partout)
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-forms', $css . 'forms.css', array('wamv1-accessibility'), $get_ver('assets/css/forms.css'));

    // -------------------------------------------------------
    // overrides-light.css — Ajustements spécifiques thème clair
    // TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-overrides-light', $css . 'overrides-light.css', array('wamv1-forms'), $get_ver('assets/css/overrides-light.css'));

    // -------------------------------------------------------
    // prose-shared.css — Source unique des styles de contenu éditorial
    // Chargé après base.css, TOUTES LES PAGES
    // -------------------------------------------------------
    wp_enqueue_style('wamv1-prose', $css . 'prose-shared.css', array('wamv1-base'), $get_ver('assets/css/prose-shared.css'));

    // -------------------------------------------------------
    // Page d'accueil uniquement
    // -------------------------------------------------------
    if (is_front_page()) {
        wp_enqueue_style('wamv1-home', $css . 'home.css', array('wamv1-layout'), $get_ver('assets/css/home.css'));
    }

    // -------------------------------------------------------
    // Programme (cours, stages, events) — singles + pages listing + planning
    // -------------------------------------------------------
    if (
        is_singular('cours') ||
        is_singular('stages') ||
        is_singular('evenements') ||
        is_page_template('page-cours-collectifs.php') ||
        is_page_template('page-stages-tous.php') ||
        is_page_template('page-events-tous.php') ||
        is_page_template('page-prof-wam.php') ||
        is_page_template('page-planning-cours.php') ||
        is_page_template('page-reinscription.php') ||
        is_tax('cat_cours')
    ) {
        wp_enqueue_style('wamv1-programme', $css . 'programme.css', array('wamv1-accessibility'), $get_ver('assets/css/programme.css'));
    }

    // JS filtrage — pages listing (cours collectifs + stages) et archives de style.
    // Sur l'archive de taxonomie les chips sont des liens (sans data-filter) :
    // filter.js les ignore et seule la recherche reste active.
    if (
        is_page_template('page-cours-collectifs.php') ||
        is_page_template('page-stages-tous.php') ||
        is_page_template('page-reinscription.php') ||
        is_tax('cat_cours')
    ) {
        wp_enqueue_script('wamv1-filter', $js . 'filter.js', array(), $get_ver('assets/js/filter.js'), true);
    }

    // CSS + JS planning — page planning uniquement (dépend de programme.css)
    if (is_page_template('page-planning-cours.php')) {
        wp_enqueue_style('wamv1-planning', $css . 'planning.css', array('wamv1-programme'), $get_ver('assets/css/planning.css'));
        wp_enqueue_script('wamv1-planning', $js . 'planning.js', array(), $get_ver('assets/js/planning.js'), true);
    }

    // -------------------------------------------------------
    // Events — CSS spécifique (dépend de programme.css)
    // -------------------------------------------------------
    if (
        is_singular('evenements') ||
        is_page_template('page-events-tous.php')
    ) {
        wp_enqueue_style('wamv1-events', $css . 'events.css', array('wamv1-programme'), $get_ver('assets/css/events.css'));
    }

    // -------------------------------------------------------
    // Page Newsletter uniquement (Forçage MailPoet)
    // -------------------------------------------------------
    if (is_page('newsletter')) {
        wp_enqueue_style('wamv1-newsletter', $css . 'newsletter.css', array('wamv1-forms'), $get_ver('assets/css/newsletter.css'));
    }

    // -------------------------------------------------------
    // Cours & Stages single — JS add-to-cart AJAX (bouton simple + modale multi-tarifs)
    // -------------------------------------------------------
    if ((is_singular('cours') || is_singular('stages') || is_page_template('page-reinscription.php')) && class_exists('WooCommerce')) {
        wp_enqueue_script('wamv1-enroll', $js . 'enroll.js', array(), $get_ver('assets/js/enroll.js'), ['in_footer' => true, 'strategy' => 'defer']);
        wp_localize_script('wamv1-enroll', 'wamEnroll', [
            'ajaxurl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('wam_add_to_cart'),
            'icons_url' => get_template_directory_uri() . '/assets/images/'
        ]);
    }

    // -------------------------------------------------------
    // Façades vidéo YouTube (click-to-load) — TOUTES LES PAGES
    //
    // Chargé inconditionnellement, et non depuis wamv1_youtube_facade() :
    // les vidéos intégrées dans du contenu passent par WP_Embed::shortcode(),
    // qui met le HTML rendu en cache dans la postmeta `_oembed_*`. Sur ces
    // rendus-là le filtre `oembed_result` ne rejoue pas — une façade peut donc
    // s'afficher sans qu'aucun hook n'ait eu l'occasion d'enfiler le script.
    // 5 Ko en defer, contre jusqu'à 24 <script> inline sur un article de gala.
    // -------------------------------------------------------
    wp_enqueue_script('wamv1-video-facade', $js . 'video-facade.js', array(), $get_ver('assets/js/video-facade.js'), ['in_footer' => true, 'strategy' => 'defer']);

    // -------------------------------------------------------
    // Carrousel médias fiche cours
    // -------------------------------------------------------
    if (is_singular('cours')) {
        wp_enqueue_script('wamv1-cours-carousel', $js . 'cours-carousel.js', array('wamv1-video-facade'), $get_ver('assets/js/cours-carousel.js'), ['in_footer' => true, 'strategy' => 'defer']);
    }


    // NB : le CSS des tarifs est chargé par inc/tarifs-blocks.php, dès qu'un
    // bloc tarifs est présent dans le contenu — et non plus par slug de page.

    // -------------------------------------------------------
    // Galerie des fiches « Produits WAM »
    // -------------------------------------------------------
    if (function_exists('is_product') && is_product() && wamv1_is_wam_product(get_queried_object_id())) {
        wp_enqueue_script('wamv1-product-gallery', $js . 'product-gallery.js', array('jquery'), $get_ver('assets/js/product-gallery.js'), ['in_footer' => true]);
    }

    // -------------------------------------------------------
    // WooCommerce — shop.css
    // -------------------------------------------------------
    if (class_exists('WooCommerce') && (is_woocommerce() || is_cart() || is_checkout() || is_account_page() || is_singular('stages') || is_singular('cours') || is_page_template('page-reinscription.php') || is_page('produits-wam'))) {
        wp_enqueue_style('wamv1-shop', $css . 'shop.css', array('wamv1-layout'), $get_ver('assets/css/shop.css'));
    }

    // -------------------------------------------------------
    // Scripts JS (defer pour ne pas bloquer le rendu)
    // -------------------------------------------------------
    wp_enqueue_script('wamv1-main', $js . 'main.js', array(), $get_ver('assets/js/main.js'), ['in_footer' => true, 'strategy' => 'defer']);

    if (is_front_page()) {
        wp_enqueue_script(
            'wamv1-home',
            $js . 'home.js',
            array(),
            $get_ver('assets/js/home.js'),
            ['in_footer' => true, 'strategy' => 'defer']
        );
    }

    // -------------------------------------------------------
    // Scripts chargés à la demande
    $contact_ver = file_exists(get_template_directory() . '/assets/js/contact.js') ? filemtime(get_template_directory() . '/assets/js/contact.js') : $ver;
    wp_register_script('wamv1-contact', $js . 'contact.js', array(), $contact_ver, ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('wamv1-contact', 'wamParams', array(
        'ajaxurl' => admin_url('admin-ajax.php')
    ));
}
add_action('wp_enqueue_scripts', 'wamv1_scripts');

/**
 * Désactivation forcée de Google Fonts (bloquant LCP/FCP)
 * Toutes les polices sont désormais auto-hébergées dans /fonts/
 */
add_action('wp_print_styles', function () {
    wp_dequeue_style('wp-block-library-fonts');
    wp_dequeue_style('open-sans');
    wp_dequeue_style('twentytwentyone-style-fonts'); // Exemple si héritage
}, 11);


// -------------------------------------------------------
// Resource Hints — preload de la police Outfit (critique FCP)
// -------------------------------------------------------
function wamv1_preload_fonts()
{
    $font_dir = get_template_directory_uri() . '/fonts/';
    echo '<link rel="preload" href="' . esc_url($font_dir . 'Outfit-VariableFont_wght.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
}
add_action('wp_head', 'wamv1_preload_fonts', 1);

// -------------------------------------------------------
// Scripts & Styles Admin WP
// -------------------------------------------------------
function wamv1_admin_scripts()
{
    $ver = wp_get_theme()->get('Version');
    wp_enqueue_style('wamv1-admin', get_template_directory_uri() . '/assets/css/admin.css', array(), $ver);
}
add_action('admin_enqueue_scripts', 'wamv1_admin_scripts');



// -------------------------------------------------------
// Champ meta "Spécialité" pour les utilisateurs professeurs
// -------------------------------------------------------
function wamv1_add_user_specialty_field($user)
{
    if (!current_user_can('edit_user', $user->ID))
        return;
    $specialty = get_user_meta($user->ID, 'wam_specialite', true);
    ?>
    <h3><?php esc_html_e('Profil WAM', 'wamv1'); ?></h3>
    <table class="form-table">
        <tr>
            <th><label for="wam_specialite"><?php esc_html_e('Spécialité (style de danse)', 'wamv1'); ?></label></th>
            <td>
                <input type="text" name="wam_specialite" id="wam_specialite" value="<?php echo esc_attr($specialty); ?>"
                    class="regular-text">
                <p class="description"><?php esc_html_e('Ex : Moderne, Contemporain, Hip-Hop…', 'wamv1'); ?></p>
            </td>
        </tr>
    </table>
    <?php
    wp_nonce_field('wamv1_save_specialty_' . $user->ID, 'wamv1_specialty_nonce');
}
add_action('show_user_profile', 'wamv1_add_user_specialty_field');
add_action('edit_user_profile', 'wamv1_add_user_specialty_field');

function wamv1_save_user_specialty_field($user_id)
{
    if (!current_user_can('edit_user', $user_id))
        return;
    if (!isset($_POST['wamv1_specialty_nonce']) || !wp_verify_nonce($_POST['wamv1_specialty_nonce'], 'wamv1_save_specialty_' . $user_id))
        return;
    if (isset($_POST['wam_specialite'])) {
        update_user_meta($user_id, 'wam_specialite', sanitize_text_field(wp_unslash($_POST['wam_specialite'])));
    }
}
add_action('personal_options_update', 'wamv1_save_user_specialty_field');
add_action('edit_user_profile_update', 'wamv1_save_user_specialty_field');

// =============================================================================
// CPT : COURS
// =============================================================================

function wamv1_register_cpt_cours()
{
    $labels = array(
        'name' => __('Les cours', 'wamv1'),
        'singular_name' => __('Cours', 'wamv1'),
        'menu_name' => __('Les cours', 'wamv1'),
        'name_admin_bar' => __('Ajouter un cours', 'wamv1'),
        'all_items' => __('Voir tous les cours', 'wamv1'),
        'add_new' => __('Ajouter un cours', 'wamv1'),
        'add_new_item' => __('Ajouter un cours', 'wamv1'),
        'edit_item' => __('Modifier ce cours', 'wamv1'),
        'not_found' => __('Aucun cours trouvé', 'wamv1'),
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_in_rest' => true,
        'supports' => array('title', 'editor', 'thumbnail', 'revisions', 'author'),
        'hierarchical' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => true,
        'show_in_admin_bar' => true,
        'menu_position' => 5,
        'menu_icon' => 'dashicons-welcome-learn-more',
        'can_export' => true,
        'has_archive' => true,
        'exclude_from_search' => false,
        'publicly_queryable' => true,
        'capability_type' => 'page',
        'rewrite' => array('slug' => 'cours'),
    );

    register_post_type('cours', $args);
}
add_action('init', 'wamv1_register_cpt_cours');


// =============================================================================
// CPT : STAGES
// =============================================================================

function wamv1_register_cpt_stages()
{
    $labels = array(
        'name' => __('Les stages', 'wamv1'),
        'singular_name' => __('Stage', 'wamv1'),
        'menu_name' => __('Les stages', 'wamv1'),
        'name_admin_bar' => __('Ajouter un stage', 'wamv1'),
        'all_items' => __('Voir tous les stages', 'wamv1'),
        'add_new' => __('Ajouter un stage', 'wamv1'),
        'add_new_item' => __('Ajouter un stage', 'wamv1'),
        'edit_item' => __('Modifier ce stage', 'wamv1'),
        'not_found' => __('Aucun stage trouvé', 'wamv1'),
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_in_rest' => true,
        'supports' => array('title', 'thumbnail', 'author'),
        'hierarchical' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => true,
        'show_in_admin_bar' => true,
        'menu_position' => 6,
        'menu_icon' => 'dashicons-awards',
        'can_export' => true,
        'has_archive' => true,
        'exclude_from_search' => false,
        'publicly_queryable' => true,
        'capability_type' => 'page',
        'rewrite' => array('slug' => 'stages'),
    );

    register_post_type('stages', $args);
}
add_action('init', 'wamv1_register_cpt_stages');



// CPT events géré via ACF → Post Types (interface back-office)
// Ne pas déclarer ici pour éviter le conflit de double registration.

function wamv1_disable_gutenberg_cours($use_block_editor, $post_type)
{
    if (in_array($post_type, array('cours', 'stages', 'evenements'))) {
        return false;
    }
    return $use_block_editor;
}
add_filter('use_block_editor_for_post_type', 'wamv1_disable_gutenberg_cours', 10, 2);


// -------------------------------------------------------
// Performances - Génération d'images AVIF par défaut
// -------------------------------------------------------

function wamv1_register_cpt_membre()
{
    $labels = array(
        'name' => __('Profs', 'wamv1'),
        'singular_name' => __('Prof', 'wamv1'),
        'menu_name' => __('Équipe', 'wamv1'),
        'add_new' => __('Ajouter', 'wamv1'),
        'add_new_item' => __('Ajouter un.e prof', 'wamv1'),
        'edit_item' => __('Modifier le.a prof', 'wamv1'),
        'view_item' => __('Voir le.a prof', 'wamv1'),
        'all_items' => __('Tous les profs', 'wamv1'),
        'not_found' => __('Aucun.e prof trouvé.e', 'wamv1'),
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_in_rest' => true,
        'supports' => array(
            'title',
            'thumbnail',  // Photo de profil
            'author',     // <-- Indispensable pour modifier l'auteur
        ),
        'menu_icon' => 'dashicons-groups',
        'has_archive' => false,
        'rewrite' => array('slug' => 'equipe'),
        'capability_type' => 'post',
    );

    register_post_type('wam_membre', $args);
}
add_action('init', 'wamv1_register_cpt_membre');

// =============================================================================
// CPT : ÉVÈNEMENTS
// =============================================================================

function wamv1_register_cpt_evenements()
{
    $labels = array(
        'name' => __('Les évènements', 'wamv1'),
        'singular_name' => __('Évènement', 'wamv1'),
        'menu_name' => __('Évènements', 'wamv1'),
        'add_new' => __('Ajouter', 'wamv1'),
        'add_new_item' => __('Ajouter un évènement', 'wamv1'),
        'edit_item' => __('Modifier l\'évènement', 'wamv1'),
        'view_item' => __('Voir l\'évènement', 'wamv1'),
        'all_items' => __('Tous les évènements', 'wamv1'),
        'not_found' => __('Aucun évènement trouvé', 'wamv1'),
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_in_rest' => true, // Gutenberg active
        'supports' => array(
            'title',
            'editor',      // Texte libre
            'thumbnail',   // Image en avant
            'excerpt',     // Courte description
            'revisions',   // Historique
        ),
        'menu_icon' => 'dashicons-calendar-alt',
        'has_archive' => true,
        'rewrite' => array('slug' => 'evenements'),
        'capability_type' => 'post',
        // --- Modèle de blocs par défaut ---
        'template' => array(
            array(
                'core/paragraph',
                array(
                    'placeholder' => 'Commencez à rédiger la description détaillée de l\'événement ici...',
                )
            ),
        ),
        // Optionnel : on peut décommenter la ligne suivante pour verrouiller l'ordre
        // 'template_lock' => 'all',
    );

    register_post_type('evenements', $args);
}
add_action('init', 'wamv1_register_cpt_evenements');

// -------------------------------------------------------
// Performances - Génération d'images AVIF par défaut
// -------------------------------------------------------
function wamv1_output_image_formats($formats)
{
    // Si le serveur supporte la compression AVIF (PHP 8.1+, GD/Imagick récent)
    if (function_exists('wp_image_editor_supports') && wp_image_editor_supports(array('mime_type' => 'image/avif'))) {
        $formats['image/jpeg'] = 'image/avif';
        $formats['image/webp'] = 'image/avif';
        // On permet de garder la transparence PNG, mais on convertit aussi en AVIF.
        $formats['image/png'] = 'image/avif';
    }
    return $formats;
}
// Transforme les recadrages et miniatures générés par WordPress (ex: tailles par défaut)
add_filter('image_editor_output_format', 'wamv1_output_image_formats');

// -------------------------------------------------------
// Styles éditeur Gutenberg : titre selon post_type
// -------------------------------------------------------
function wamv1_block_editor_title_styles()
{
    global $post;
    if (!$post)
        return;

    if ($post->post_type === 'post') {
        // Articles : titre Outfit Bold (identique au front single.php)
        $css = '
            .editor-styles-wrapper h1,
            .editor-styles-wrapper .wp-block-post-title,
            .editor-post-title__input {
                font-family: var(--wp--preset--font-family--outfit) !important;
                font-weight: 700 !important;
                line-height: 1.1 !important;
            }
        ';
        wp_add_inline_style('wp-edit-blocks', $css);
    }
}
add_action('enqueue_block_editor_assets', 'wamv1_block_editor_title_styles');

/**
 * Marquage des Shorts dans la toile de l'éditeur.
 * Voir assets/js/editor-embeds.js : la toile rend `core/embed` côté client,
 * le filtre PHP `render_block` n'y passe donc jamais.
 */
add_action('enqueue_block_editor_assets', function () {
    $rel = 'assets/js/editor-embeds.js';
    wp_enqueue_script(
        'wamv1-editor-embeds',
        get_template_directory_uri() . '/' . $rel,
        array('wp-hooks', 'wp-element', 'wp-compose'),
        filemtime(get_template_directory() . '/' . $rel),
        true
    );
});

// -------------------------------------------------------
// Utilitaires de contenu
// -------------------------------------------------------

/**
 * Retourne le label français d'une valeur ACF "jour_de_cours" ("01day"…"07day").
 * Utilisé dans card-cours.php, single-cours.php, single-wam_membre.php,
 * page-planning-cours.php, card-article.php.
 *
 * @param string $value   Valeur ACF ("01day", "02day"…).
 * @param bool   $short   false = nom complet (Lundi), true = abrégé (Lun).
 * @return string
 */
if (!function_exists('wamv1_get_day_label')):
    function wamv1_get_day_label(?string $value, bool $short = false): string
    {
        $map_long = [
            '01day' => 'Lundi',
            '02day' => 'Mardi',
            '03day' => 'Mercredi',
            '04day' => 'Jeudi',
            '05day' => 'Vendredi',
            '06day' => 'Samedi',
            '07day' => 'Dimanche',
        ];
        $map_short = [
            '01day' => 'Lun',
            '02day' => 'Mar',
            '03day' => 'Mer',
            '04day' => 'Jeu',
            '05day' => 'Ven',
            '06day' => 'Sam',
            '07day' => 'Dim',
        ];
        $map = $short ? $map_short : $map_long;
        return $map[$value] ?? ($value ?? '');
    }
endif;

/**
 * Mois d'une date de stage : nom complet + abréviation, l'une ou l'autre
 * affichée selon l'écran (.mois-long / .mois-court, cf. programme.css).
 * Abréviation sur 3 lettres, sauf Juin et Juil. pour les distinguer.
 */
if (!function_exists('wamv1_stage_mois_html')):
    function wamv1_stage_mois_html(DateTimeInterface $date): string
    {
        $courts = [
            1 => 'Jan.', 2 => 'Fév.', 3 => 'Mar.', 4 => 'Avr.', 5 => 'Mai', 6 => 'Juin',
            7 => 'Juil.', 8 => 'Aoû.', 9 => 'Sep.', 10 => 'Oct.', 11 => 'Nov.', 12 => 'Déc.',
        ];
        return '<span class="mois-long">' . esc_html(date_i18n('F', $date->getTimestamp())) . '</span>'
            . '<span class="mois-court">' . esc_html($courts[(int) $date->format('n')]) . '</span>';
    }
endif;

/**
 * Horaire d'un stage : "15:30 - 17:30" sur une ligne en desktop, les deux
 * heures l'une sous l'autre sans tiret sur mobile (cf. .horaire-* dans programme.css).
 */
if (!function_exists('wamv1_stage_horaire_html')):
    function wamv1_stage_horaire_html(?string $debut, ?string $fin): string
    {
        if (!$debut) {
            return '';
        }
        $html = '<span class="horaire-heure">' . esc_html($debut) . '</span>';
        if ($fin) {
            $html .= '<span class="horaire-sep"> - </span><span class="horaire-heure">' . esc_html($fin) . '</span>';
        }
        return $html;
    }
endif;

/**
 * Vérifie si le post courant (ou $post_id) appartient à la variante "Enfant"
 * (terme slug "enfants" dans la taxonomie cat_cours).
 * Utilisé dans card-cours.php, card-stage.php, single-cours.php,
 * single-stages.php, page-planning-cours.php.
 *
 * @param int $post_id 0 = post courant de la boucle.
 * @return bool
 */
if (!function_exists('wamv1_is_enfant_variant')):
    function wamv1_is_enfant_variant(int $post_id = 0): bool
    {
        return has_term('enfants', 'cat_cours', $post_id ?: null);
    }
endif;

/**
 * Un stage est-il déjà passé ?
 *
 * Le champ ACF "date_stage" est stocké en base au format Ymd (date_picker),
 * et retourné en d/m/Y par ACF (return_format du groupe group_stages).
 * On lit donc la meta brute : comparable en chaîne, sans parsing.
 *
 * Le jour même n'est PAS considéré comme passé — un stage reste réservable
 * jusqu'à sa date incluse. Un stage sans date exploitable est considéré
 * comme à venir (cohérent avec le tri de page-stages-tous.php).
 *
 * Utilisé par single-stages.php (masquage du CTA), template-parts/related-content.php
 * (suggestions) et page-stages-tous.php (séparation futur / historique).
 *
 * @param int $post_id 0 = post courant de la boucle.
 * @return bool
 */
if (!function_exists('wamv1_stage_est_passe')):
    function wamv1_stage_est_passe(int $post_id = 0): bool
    {
        $post_id = $post_id ?: get_the_ID();
        if (!$post_id) {
            return false;
        }

        $date_ymd = get_post_meta($post_id, 'date_stage', true);
        if (!is_string($date_ymd) || !preg_match('/^\d{8}$/', $date_ymd)) {
            return false;
        }

        return $date_ymd < current_time('Ymd');
    }
endif;

/**
 * Visuels 1:1 des stages et événements — attribut "sizes".
 *
 * Deux tailles carrées recadrées (cf. add_image_size) : 'wam-square'
 * (1200, hero de la fiche) et 'wam-square-md' (600, card du listing).
 * Avec les carrés natifs de WP/WooCommerce (100, 150, 300), le srcset couvre
 * 100 → 1200 px et le navigateur choisit selon l'attribut "sizes".
 *
 * @param string $contexte 'hero' | 'card-stage' | 'card-event'
 */
if (!function_exists('wamv1_square_image_sizes_attr')):
    function wamv1_square_image_sizes_attr(string $contexte): string
    {
        switch ($contexte) {
            case 'hero':
                // Colonne pleine largeur sous 1024px, moitié du hero au-delà.
                return '(max-width: 1023px) 100vw, 50vw';
            case 'card-similaire':
                // .card-similaire : 320px max (components.css), pleine largeur sur petit mobile.
                return '(max-width: 640px) 100vw, 320px';
            case 'card-event':
                // .page-events__grid : 1 / 2 / 3 colonnes (events.css).
                return '(max-width: 639px) 100vw, (max-width: 1023px) 50vw, 33vw';
            default:
                // .card-stage : 1 / 2 / 4 par ligne (programme.css).
                return '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw';
        }
    }
endif;

/**
 * Génère à la volée les tailles carrées manquantes d'un visuel (stage, événement).
 *
 * add_image_size() ne s'applique qu'aux médias téléversés APRÈS son ajout :
 * les visuels déjà en ligne n'ont pas ces tailles, et WordPress servirait
 * alors l'original (plusieurs Mo, sans srcset carré). On les crée une seule
 * fois, à la première demande, puis elles sont lues depuis les métadonnées.
 * En cas d'échec de l'éditeur d'image, on ne retente pas avant 24 h.
 */
if (!function_exists('wamv1_square_image_ensure_sizes')):
    function wamv1_square_image_ensure_sizes(int $attachment_id): void
    {
        if (!$attachment_id) {
            return;
        }

        $meta = wp_get_attachment_metadata($attachment_id);
        if (!is_array($meta) || empty($meta['width']) || empty($meta['height'])) {
            return;
        }

        $tailles  = ['wam-square' => 1200, 'wam-square-md' => 600];
        $manquant = array_diff_key($tailles, $meta['sizes'] ?? []);
        if (!$manquant) {
            return;
        }

        $verrou = 'wamv1_square_fail_' . $attachment_id;
        if (get_transient($verrou)) {
            return;
        }

        $fichier = get_attached_file($attachment_id);
        if (!$fichier || !file_exists($fichier)) {
            return;
        }

        // Un original plus petit que la cible donnerait un recadrage non carré.
        $cote_max = min((int) $meta['width'], (int) $meta['height']);
        $modifie  = false;

        foreach ($manquant as $nom => $cote) {
            $cote   = min($cote, $cote_max);
            $taille = image_make_intermediate_size($fichier, $cote, $cote, true);
            if ($taille) {
                $meta['sizes'][$nom] = $taille;
                $modifie = true;
            }
        }

        if ($modifie) {
            wp_update_attachment_metadata($attachment_id, $meta);
        } else {
            set_transient($verrou, 1, DAY_IN_SECONDS);
        }
    }
endif;

// Pré-génère les carrés dès l'enregistrement d'un stage ou d'un événement dans l'admin.
function wamv1_square_image_on_save($post_id)
{
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    wamv1_square_image_ensure_sizes((int) get_post_thumbnail_id($post_id));
}
add_action('save_post_stages', 'wamv1_square_image_on_save');
add_action('save_post_evenements', 'wamv1_square_image_on_save');

if (!function_exists('wamv1_get_reading_time')):
    /**
     * Calcule le temps de lecture estimé d'un contenu.
     * Basé sur une moyenne de 250 mots par minute.
     *
     * @param string $post_content Le contenu de l'article ou de la page.
     * @return string Texte formaté avec le temps de lecture.
     */
    function wamv1_get_reading_time($post_content = '')
    {
        $word_count = str_word_count(strip_tags(strip_shortcodes($post_content)));

        // S'il n'y a littéralement aucun mot (page vide / cours expérimental vide)
        if ($word_count === 0) {
            return '';
        }

        $reading_time = ceil($word_count / 250);
        if ($reading_time < 1) {
            $reading_time = 1;
        }
        return $reading_time . ' min de lecture';
    }
endif;

// =============================================================================
// SYSTÈME IMAGES WAM
// =============================================================================

/**
 * Affiche l'overlay de blend "systématique" préconisé dans le README.
 * Utilise le mode mix-blend-mode: lighten pour uniformiser les visuels du site.
 * 
 * @param string $classes Classes CSS additionnelles pour l'overlay.
 * @return void
 */
if (!function_exists('wamv1_the_photo_overlay')):
    function wamv1_the_photo_overlay($classes = '')
    {
        echo '<div class="photo-overlay ' . esc_attr($classes) . '" aria-hidden="true"></div>';
    }
endif;

/**
 * Encapsule une image (via ID d'attachment) dans son wrapper avec l'overlay blend.
 * Utilise les préconisations du README (position:relative, mix-blend-mode:lighten).
 * 
 * @param int $attachment_id ID de l'image WordPress.
 * @param string $size Taille de l'image (par défaut 'large').
 * @param string $wrapper_classes Classes CSS pour le conteneur .photo-wrapper.
 * @param array $attr Attributs HTML pour la balise <img>.
 * @return string HTML complet : wrapper + image + overlay.
 */
if (!function_exists('wamv1_get_image_with_overlay')):
    function wamv1_get_image_with_overlay($attachment_id, $size = 'large', $wrapper_classes = '', $attr = [])
    {
        if (!$attachment_id)
            return '';

        // On ajoute un flag pour éviter que le filtre auto ne s'applique une deuxième fois
        $attr['data-has-overlay'] = 'true';

        $img_html = wp_get_attachment_image($attachment_id, $size, false, $attr);
        if (!$img_html)
            return '';

        $output = '<div class="photo-wrapper ' . esc_attr($wrapper_classes) . '">';
        $output .= $img_html;
        $output .= '<div class="photo-overlay" aria-hidden="true"></div>';
        $output .= '</div>';

        return $output;
    }
endif;

/**
 * Automatisation de l'overlay sur TOUTES les images issues de la librairie (hors SVG)
 * Cela couvre the_post_thumbnail(), wp_get_attachment_image(), etc.
 */
add_filter('wp_get_attachment_image', 'wamv1_auto_blend_overlay', 10, 5);
function wamv1_auto_blend_overlay($html, $attachment_id, $size, $icon, $attr)
{
    if (empty($html) || is_admin())
        return $html;

    // Skip SVG
    $mime = get_post_mime_type($attachment_id);
    if ($mime === 'image/svg+xml')
        return $html;

    // Skip si déjà traité ou si explicitement désactivé
    if (isset($attr['data-has-overlay']) || isset($attr['data-no-overlay']))
        return $html;
    if (strpos($html, 'photo-overlay') !== false)
        return $html;

    return '<div class="photo-wrapper">' . $html . '<div class="photo-overlay" aria-hidden="true"></div></div>';
}



/**
 * Masquer la barre d'administration pour les non-administrateurs sur le front-end.
 * Permet de garder un design épuré pour les clients et membres tout en laissant
 * l'accès rapide aux outils WP pour les admins.
 */
add_filter('show_admin_bar', function ($show) {
    return current_user_can('manage_options') ? $show : false;
});

// =============================================================================
// WOOCOMMERCE — Helpers & Intégration sécurisée
// =============================================================================

/**
 * Récupère l'ID du produit WooCommerce lié à un cours ou stage via ACF.
 * (Déplacé ici pour être accessible même si WooCommerce est désactivé)
 */
function wamv1_get_wc_product_id(int $post_id): int
{
    if (!function_exists('get_field')) {
        return 0;
    }

    $products = get_field('wc_product_id', $post_id);

    if (empty($products)) {
        return 0;
    }

    // Cas 1 : Tableau (Relationship field)
    if (is_array($products)) {
        $first = $products[0];
        return is_object($first) ? (int) $first->ID : (int) $first;
    }

    // Cas 2 : Valeur unique
    return (int) $products;
}

/**
 * Récupère la quantité d'un cours spécifique déjà présente dans le panier
 */
function wamv1_get_course_cart_qty($course_id) {
    if (!class_exists('WooCommerce') || !WC()->cart) return 0;
    
    $product_id = wamv1_get_wc_product_id($course_id);
    if (!$product_id) return 0;
    
    $qty = 0;
    foreach (WC()->cart->get_cart() as $cart_item) {
        if ((int)$cart_item['product_id'] === (int)$product_id) {
            $item_course_id = $cart_item['wam_course_id'] ?? 0;
            if ((int)$item_course_id === (int)$course_id) {
                $qty += $cart_item['quantity'];
            }
        }
    }
    return $qty;
}

if (class_exists('WooCommerce')) {
    require_once get_template_directory() . '/inc/woocommerce.php';
    require_once get_template_directory() . '/inc/account-inscriptions.php';
}

// =============================================================================
// YOAST SEO : CORRECTION DU FIL D'ARIANE DES CPTs
// =============================================================================

add_filter('wpseo_breadcrumb_links', 'wamv1_corriger_fil_ariane_yoast');
function wamv1_corriger_fil_ariane_yoast($links)
{
    // Règle pour les Cours
    if (is_singular('cours')) {
        $page = get_page_by_path('cours-collectifs');
        $links[1]['url']  = $page ? get_permalink($page) : home_url('/cours-collectifs/');
        $links[1]['text'] = 'Cours collectifs';
    }
    // Règle pour les Professeurs
    elseif (is_singular('wam_membre')) {
        $page = get_page_by_path('prof-wam');
        $breadcrumb_equipe = array(
            'url'  => $page ? get_permalink($page) : home_url('/prof-wam/'),
            'text' => 'Notre Équipe',
        );
        // Le CPT prof n'a pas d'archive → on insère la page équipe en position 1
        array_splice($links, 1, 0, array($breadcrumb_equipe));
    }
    // Règle pour les Stages
    elseif (is_singular('stages')) {
        $page = get_page_by_path('stages-workshop-ateliers');
        $links[1]['url']  = $page ? get_permalink($page) : home_url('/stages-workshop-ateliers/');
        $links[1]['text'] = 'Les stages';
    }
    // Règle pour les Évènements
    elseif (is_singular('evenements')) {
        $page = get_page_by_path('les-evenements-au-studio');
        $links[1]['url']  = $page ? get_permalink($page) : home_url('/les-evenements-au-studio/');
        $links[1]['text'] = 'Évènements';
    }
    return $links;
}

// =============================================================================
// ADMIN : Favicon spécifique pour le Back-Office
// =============================================================================

/**
 * Forcer un Favicon spécifique (favicon_bo.png) pour tout l'admin et login
 */
/**
 * Gestion des Favicons via le thème (Front vs Back)
 * Outrepasse les réglages "Identité du site" de WordPress
 */
function wamv1_custom_favicon_filter($url)
{
    if (is_admin() || is_network_admin() || $GLOBALS['pagenow'] === 'wp-login.php') {
        return get_template_directory_uri() . '/favicon_bo.png';
    }
    // Par défaut pour le front-office
    return get_template_directory_uri() . '/favicon.png';
}
add_filter('get_site_icon_url', 'wamv1_custom_favicon_filter', 99);

function wamv1_custom_favicon_output()
{
    $is_bo = is_admin() || is_network_admin() || $GLOBALS['pagenow'] === 'wp-login.php';
    $file = $is_bo ? '/favicon_bo.png' : '/favicon.png';
    $favicon_url = get_template_directory_uri() . $file;

    echo '<link rel="icon" href="' . esc_url($favicon_url) . '" type="image/png" />';
    echo '<link rel="shortcut icon" href="' . esc_url($favicon_url) . '" type="image/png" />';
}
// Injecter sur tout le site
add_action('wp_head', 'wamv1_custom_favicon_output', 1);
add_action('admin_head', 'wamv1_custom_favicon_output', 1);
add_action('login_head', 'wamv1_custom_favicon_output', 1);

// =============================================================================
// TRACKING : Microsoft Clarity
// =============================================================================
function wamv1_clarity_script()
{
    ?>
    <script type="text/javascript">
        (function (c, l, a, r, i, t, y) {
            c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments) };
            t = l.createElement(r); t.async = 1; t.src = "https://www.clarity.ms/tag/" + i;
            y = l.getElementsByTagName(r)[0]; y.parentNode.insertBefore(t, y);
        })(window, document, "clarity", "script", "wf22qdm90w");
    </script>
    <?php
}
add_action('wp_head', 'wamv1_clarity_script');
// -------------------------------------------------------
// ACF JSON — Synchronisation auto (Perf & Versioning)
// -------------------------------------------------------
add_filter('acf/settings/save_json', function ($path) {
    return get_template_directory() . '/acf-json';
});
add_filter('acf/settings/load_json', function ($paths) {
    // On filtre explicitement pour ne garder que le chemin du thème
    // (plus fiable que unset($paths[0]) si d'autres plugins ajoutent des chemins)
    $theme_path = get_template_directory() . '/acf-json';
    return array_values(array_filter($paths, function ($p) use ($theme_path) {
        return $p === $theme_path;
    }) ?: [$theme_path]);
});

// =============================================================================
// MENUS : MASQUER LES LIENS VERS LES BROUILLONS
// =============================================================================

add_filter('wp_get_nav_menu_items', 'wamv1_remove_draft_menu_items', 10, 3);
function wamv1_remove_draft_menu_items($items, $menu, $args)
{
    // Ne pas altérer le menu dans l'administration (Apparence > Menus)
    if (is_admin()) {
        return $items;
    }

    $hidden_ids = array();

    foreach ($items as $key => $item) {
        // Retirer les objets (pages, articles, cours...) qui ne sont pas "publish"
        if ($item->type === 'post_type' && !empty($item->object_id)) {
            $status = get_post_status($item->object_id);
            if ($status !== 'publish') {
                $hidden_ids[] = $item->ID; // On stocke l'ID de l'élément de menu
                unset($items[$key]);
                continue;
            }
        }

        // Si l'élément parent a été masqué, on masque aussi l'enfant
        if (in_array($item->menu_item_parent, $hidden_ids)) {
            $hidden_ids[] = $item->ID;
            unset($items[$key]);
        }
    }

    return $items;
}

/**
 * Adresse de la page d'inscription à la newsletter.
 * Lue dans WAMletter (page qui porte réellement le formulaire), pour qu'un
 * renommage de la page ne casse pas les liens ; repli sur /newsletter/.
 */
function wamv1_newsletter_url() {
	if ( class_exists( '\WamNewsletter\Form\Form' ) ) {
		return \WamNewsletter\Form\Form::page_url();
	}
	return home_url( '/newsletter/' );
}
