<!doctype html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?>
</head>

<body <?php body_class(); ?>><?php wp_body_open(); ?>
    <div class="announcement"><span>Small batch, big amore.</span><a href="<?php echo esc_url(home_url('/products/')); ?>">Order a little happiness <span aria-hidden="true">↗</span></a></div>
    <header class="site-header">
        <div class="header-inner wrap">
            <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Dolce Casa home"><span class="brand-mark">d<span>·</span>c</span><span class="brand-copy"><strong>dolce casa</strong><small>made with amore</small></span></a>
            <button class="menu-toggle" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span class="screen-reader-text">Menu</span></button>
            <nav id="main-nav" class="main-nav" aria-label="Main navigation"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
                <div class="nav-item nav-item-has-children"><a href="<?php echo esc_url(home_url('/about-us/')); ?>">About us</a><button class="submenu-toggle" type="button" aria-expanded="false" aria-controls="about-submenu" aria-label="Open About us submenu"><span aria-hidden="true"></span></button>
                    <ul id="about-submenu" class="sub-menu">
                        <li><a href="<?php echo esc_url(home_url('/about-us/our-history/')); ?>">Our History</a></li>
                        <li><a href="<?php echo esc_url(home_url('/about-us/our-vision/')); ?>">Our Vision</a></li>
                    </ul>
                </div><a href="<?php echo esc_url(home_url('/products/')); ?>">Products</a><a href="<?php echo esc_url(home_url('/news/')); ?>">News</a>
            </nav>
            <a class="header-order" href="<?php echo esc_url(home_url('/products/')); ?>">Order dessert <span aria-hidden="true">↗</span></a>
        </div>
    </header>