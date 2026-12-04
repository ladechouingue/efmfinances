<?php
/**
 * Plugin Name: EFM Finances - Accueil
 * Description: Accueil, formulaires de demande et menu « Demandes ». Aucune page n'est modifiée tant qu'un modèle EFM n'est pas choisi.
 * Version: 1.5.0
 */
if (!defined('ABSPATH')) exit;

require __DIR__ . '/includes/formulaires.php';
require __DIR__ . '/includes/demandes.php';

add_filter('theme_page_templates', function ($templates) {
    $templates['efm-accueil'] = 'EFM Accueil';
    foreach (efm_formulaires() as $type => $form) {
        if ($type === 'contact') continue; // formulaire intégré à l'accueil
        $templates['efm-form-' . $type] = 'EFM Formulaire : ' . $form['titre'];
    }
    return $templates;
});

add_filter('template_include', function ($template) {
    if (is_page() && get_page_template_slug(get_queried_object_id()) === 'efm-accueil') {
        return __DIR__ . '/templates/accueil.php';
    }
    if (is_page()) {
        $slug = (string) get_page_template_slug(get_queried_object_id());
        if (strpos($slug, 'efm-form-') === 0 && array_key_exists(substr($slug, 9), efm_formulaires())) {
            return __DIR__ . '/templates/formulaire.php';
        }
    }
    return $template;
});
