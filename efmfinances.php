<?php
/**
 * Plugin Name: EFM Finances - Accueil
 * Description: Ajoute le modèle de page « EFM Accueil ». Aucune page n'est modifiée tant que ce modèle n'est pas choisi.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) exit;

add_filter('theme_page_templates', function ($templates) {
    $templates['efm-accueil'] = 'EFM Accueil';
    return $templates;
});

add_filter('template_include', function ($template) {
    if (is_page() && get_page_template_slug(get_queried_object_id()) === 'efm-accueil') {
        return __DIR__ . '/templates/accueil.php';
    }
    return $template;
});
