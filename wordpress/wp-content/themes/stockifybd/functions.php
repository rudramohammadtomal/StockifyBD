<?php
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('woocommerce');
    add_theme_support('post-thumbnails');
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('stockifybd', get_stylesheet_uri(), [], filemtime(get_stylesheet_directory() . '/style.css'));
}, 20);

add_filter('template_include', function ($template) {
    if (function_exists('is_shop') && is_shop() && !is_search() && !is_paged() && empty($_GET['orderby']) && !is_filtered()) {
        return get_theme_file_path('storefront.php');
    }
    return $template;
}, 100);