<?php get_header();
$slides = dolce_casa_get_slides(); ?>
<main id="main">
    <section class="hero" aria-label="Featured desserts">
        <div class="hero-slides">
            <?php foreach ($slides as $i => $slide): $img = isset($slide['image']) ? $slide['image'] : array();
                $image_url = is_array($img) ? ($img['url'] ?? '') : (is_numeric($img) && $img ? wp_get_attachment_image_url($img, 'full') : '');
                $image_alt = is_array($img) ? ($img['alt'] ?? '') : '';
                if (!$image_url) {
                    $image_url = dolce_casa_image($i ? 'tiramisu-strawberry.jpg' : 'tiramisu.jpg');
                } ?>
                <article class="hero-slide <?php echo $i === 0 ? 'is-active' : ''; ?>" data-slide="<?php echo esc_attr($i); ?>" aria-hidden="<?php echo $i === 0 ? 'false' : 'true'; ?>" style="--hero-image:url('<?php echo esc_url($image_url); ?>')">
                    <div class="hero-wash"></div>
                    <div class="hero-copy wrap">
                        <div class="hero-copy-inner">
                            <p class="eyebrow hero-eyebrow"><span></span> A taste of home, a little bit of Italy</p>
                            <h1><?php echo esc_html($slide['headline'] ?? 'A little slice of la dolce vita.'); ?></h1>
                            <p class="hero-text"><?php echo esc_html($slide['subtext'] ?? ''); ?></p><a class="button button-cream" href="<?php echo esc_url(dolce_casa_slide_url($slide)); ?>"><?php echo esc_html($slide['cta_label'] ?? 'Discover more'); ?><span aria-hidden="true">↗</span></a>
                        </div>
                    </div><span class="hero-vertical">HANDCRAFTED WITH AMORE</span>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (count($slides) > 1): ?><div class="hero-controls wrap">
                <div class="hero-dots" aria-label="Choose a slide"><?php foreach ($slides as $i => $slide): ?><button class="hero-dot <?php echo $i === 0 ? 'is-active' : ''; ?>" data-go-slide="<?php echo esc_attr($i); ?>" aria-label="Show slide <?php echo esc_attr($i + 1); ?>" aria-pressed="<?php echo $i === 0 ? 'true' : 'false'; ?>"><span></span></button><?php endforeach; ?></div><span class="hero-counter"><strong>01</strong> / <?php echo esc_html(str_pad((string)count($slides), 2, '0', STR_PAD_LEFT)); ?></span>
            </div><?php endif; ?><div class="hero-stamp" aria-hidden="true"><span>handmade</span><strong>with</strong><span>love</span><i>✳</i></div>
    </section>
    <section class="intro wrap reveal">
        <p class="eyebrow"><span class="eyebrow-line"></span> A little sweetness goes a long way</p>
        <div class="intro-row">
            <h2>For the moments<br>worth <em>savouring.</em></h2>
            <p>Good things take a little time. We layer, dust and make every tiramisu by hand—so you can slow down, share a spoon and taste a little bit of Italy at home.</p>
        </div>
    </section>
    <section class="home-columns wrap">
        <div class="journal-panel reveal">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Fresh from the kitchen</p>
                    <h2>Notes &amp; <em>crumbs</em></h2>
                </div><a class="text-link" href="<?php echo esc_url(home_url('/news/')); ?>">All our stories <span>↗</span></a>
            </div><?php $latest = new WP_Query(array('post_type' => 'post', 'posts_per_page' => 1, 'post_status' => 'publish'));
                    if ($latest->have_posts()): while ($latest->have_posts()): $latest->the_post(); ?><a class="journal-card" href="<?php the_permalink(); ?>">
                        <div class="journal-image"><?php if (has_post_thumbnail()) {
                                                        the_post_thumbnail('dolce-card');
                                                    } else { ?><img src="<?php echo esc_url(dolce_casa_image('hero-recipe.png')); ?>" alt="Freshly made dessert ingredients" loading="lazy"><?php } ?><span class="image-arrow">↗</span></div>
                        <p class="journal-date"><?php echo esc_html(get_the_date('F j, Y')); ?> <span>·</span> From our kitchen</p>
                        <h3><?php the_title(); ?></h3>
                        <p class="journal-excerpt"><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: get_the_content(), 22)); ?></p>
                    </a><?php endwhile;
                        wp_reset_postdata();
                    else: ?><a class="journal-card" href="<?php echo esc_url(home_url('/news/')); ?>">
                    <div class="journal-image"><img src="<?php echo esc_url(dolce_casa_image('hero-recipe.png')); ?>" alt="Fresh ingredients ready for the kitchen" loading="lazy"><span class="image-arrow">↗</span></div>
                    <p class="journal-date">A note from our kitchen</p>
                    <h3>Good things begin at home</h3>
                    <p class="journal-excerpt">Little rituals, favourite flavours and the sweet moments in between.</p>
                </a><?php endif; ?>
        </div>
        <div class="special-panel reveal">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">A little something special</p>
                    <h2>On the <em>menu</em></h2>
                </div><span class="hand-note">made fresh ✳</span>
            </div><?php $featured_query = new WP_Query(array('post_type' => 'dolce_product', 'posts_per_page' => 1, 'post_status' => 'publish', 'meta_key' => 'featured_product', 'meta_value' => '1'));
                    if ($featured_query instanceof WP_Query && $featured_query->have_posts()): while ($featured_query->have_posts()): $featured_query->the_post();
                            $price = function_exists('get_field') ? get_field('price') : get_post_meta(get_the_ID(), 'price', true);
                            $tag = function_exists('get_field') ? get_field('product_tag') : '';
                            $until = function_exists('get_field') ? get_field('available_until') : ''; ?><a class="special-card" href="<?php the_permalink(); ?>">
                        <div class="special-image"><?php if (has_post_thumbnail()) {
                                                        the_post_thumbnail('dolce-card');
                                                    } else { ?><img src="<?php echo esc_url(dolce_casa_image('gulab-jamun-tiramisu.png')); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy"><?php } ?><span class="special-ribbon"><?php echo esc_html($tag ?: 'A sweet little special'); ?></span><span class="image-arrow">↗</span></div>
                        <div class="special-meta">
                            <h3><?php the_title(); ?></h3><?php if ($price): ?><span class="product-price">$<?php echo esc_html($price); ?></span><?php endif; ?>
                        </div>
                        <p class="journal-excerpt"><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: get_the_content(), 18)); ?></p><?php if ($until && strtotime($until)): ?><p class="availability">A little treat, until <?php echo esc_html(date_i18n('F j', strtotime($until))); ?>.</p><?php endif; ?>
                    </a><?php endwhile;
                        wp_reset_postdata();
                    else: ?><a class="special-card" href="<?php echo esc_url(home_url('/products/')); ?>">
                    <div class="special-image"><img src="<?php echo esc_url(dolce_casa_image('gulab-jamun-tiramisu.png')); ?>" alt="Our Gulab jamun tiramisu special" loading="lazy"><span class="special-ribbon">A little East-meets-Italy magic</span><span class="image-arrow">↗</span></div>
                    <div class="special-meta">
                        <h3>Something sweet is coming</h3><span class="product-price">✳</span>
                    </div>
                    <p class="journal-excerpt">Meet the flavours we’re dreaming up in our home kitchen. Discover what’s on the menu.</p>
                </a><?php endif; ?>
        </div>
    </section>
    <section class="promise-band">
        <div class="wrap promise-inner"><span class="promise-spark">✳</span>
            <p>Good ingredients. Patient layers.<br><em>Always a little amore.</em></p><a class="button button-outline" href="<?php echo esc_url(home_url('/about-us/')); ?>">A little about us <span>↗</span></a>
        </div>
    </section>
    <section class="closing-cta wrap reveal">
        <div class="cta-image"><img src="<?php echo esc_url(dolce_casa_image('tiramisu-strawberry.jpg')); ?>" alt="Strawberry tiramisu made by hand" loading="lazy"></div>
        <div class="cta-copy">
            <p class="eyebrow">A spoonful of happiness</p>
            <h2>Make room<br>for <em>dolce.</em></h2>
            <p>Find your new favourite, or bring something lovely to the table.</p><a class="button button-dark" href="<?php echo esc_url(home_url('/products/')); ?>">See what’s sweet <span>↗</span></a>
        </div><span class="cta-spark" aria-hidden="true">✳</span>
    </section>
</main><?php get_footer(); ?>
