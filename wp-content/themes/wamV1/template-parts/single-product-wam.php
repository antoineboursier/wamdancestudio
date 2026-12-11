<?php
/**
 * Fiche produit de la catégorie « Produits WAM » (totebags…).
 *
 * Disposition : visuel en haut à gauche (ratio natif, plafonné), puis à droite
 * catégorie (discrète), titre en Outfit, description et encart d'achat.
 * Sous 1024px tout s'empile, visuel d'abord. Réutilise la structure .page-hero
 * avec l'image placée avant le contenu.
 *
 * Appelé par woocommerce.php. Les autres produits restent sur single-product.php.
 *
 * @package wamv1
 */

while (have_posts()) :
    the_post();

    $categories    = wc_get_product_terms(get_the_ID(), 'product_cat', ['fields' => 'names']);
    $category_name = !empty($categories) ? $categories[0] : '';
    $content       = get_the_content();

    // Photo principale d'abord, puis la galerie du produit.
    $product     = wc_get_product(get_the_ID());
    $gallery_ids = $product->get_gallery_image_ids();
    // Produit variable : le prix affiché avant le choix est une plage (« 15 - 35 »).
    // Produit variable dont les prix varient seulement : sinon c'est un prix fixe
    // (même style que les produits simples).
    $is_price_range = $product->is_type('variable')
        && (float) $product->get_variation_price('min') !== (float) $product->get_variation_price('max');
    $buy_class      = $is_price_range ? ' product-buy-card--variable' : '';
    $image_ids   = array_values(array_unique(array_filter(array_merge([get_post_thumbnail_id()], $gallery_ids))));
    ?>

    <?php get_template_part('template-parts/breadcrumb', null, [
        'id'   => 'breadcrumb-product',
        'full' => true,
    ]); ?>

    <div id="section-product-header" class="page-hero page-hero--product-wam">

        <?php if ($image_ids) : ?>
            <div class="product-wam__media">
                <!-- Visuel : ratio natif, jamais recadré, plafonné (tokens.css) -->
                <div class="page-hero__image page-hero__image--native">
                    <?php echo wp_get_attachment_image($image_ids[0], 'large', false, [
                        'class'         => 'page-hero__image-img',
                        'sizes'         => '(max-width: 1023px) 100vw, 560px',
                        'fetchpriority' => 'high',
                        'loading'       => 'eager',
                    ]); ?>
                    <div class="page-hero__image-overlay"></div>
                </div>

                <?php if (count($image_ids) > 1) : ?>
                    <!-- Galerie : sans JS, chaque vignette ouvre la photo en grand -->
                    <ul class="product-wam__thumbs">
                        <?php foreach ($image_ids as $index => $image_id) :
                            $large = wp_get_attachment_image_src($image_id, 'large');
                            if (!$large) {
                                continue;
                            }
                            ?>
                            <li>
                                <a class="product-wam__thumb" href="<?php echo esc_url($large[0]); ?>"
                                    data-id="<?php echo esc_attr($image_id); ?>"
                                    data-srcset="<?php echo esc_attr((string) wp_get_attachment_image_srcset($image_id, 'large')); ?>"
                                    data-width="<?php echo esc_attr($large[1]); ?>"
                                    data-height="<?php echo esc_attr($large[2]); ?>"
                                    data-alt="<?php echo esc_attr(get_post_meta($image_id, '_wp_attachment_image_alt', true)); ?>"
                                    aria-label="<?php echo esc_attr(sprintf('Voir la photo %1$d sur %2$d', $index + 1, count($image_ids))); ?>"
                                    <?php echo $index === 0 ? 'aria-current="true"' : ''; ?>>
                                    <?php echo wp_get_attachment_image($image_id, 'thumbnail', false, [
                                        'alt'             => '',
                                        'data-no-overlay' => 'true',
                                    ]); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="page-hero__content product-wam__content">

            <?php woocommerce_output_all_notices(); ?>

            <?php if ($category_name) : ?>
                <p class="product-wam__category color-subtext text-sm"><?php echo esc_html($category_name); ?></p>
            <?php endif; ?>

            <h1 class="page-hero__title is-style-title-norm-lg"><?php the_title(); ?></h1>

            <?php if (!empty(trim($content))) : ?>
                <div class="product-wam__description wam-prose">
                    <?php echo apply_filters('the_content', $content); ?>
                </div>
            <?php endif; ?>

            <!-- Encart d'achat : prix, description courte, ajout au panier (sans catégorie ni UGS) -->
            <div class="product-buy-card<?php echo esc_attr($buy_class); ?>">
                <?php
                woocommerce_template_single_price();
                woocommerce_template_single_excerpt();
                woocommerce_template_single_add_to_cart();
                ?>
            </div>

        </div>

    </div><!-- .page-hero -->

<?php endwhile; ?>
