<?php
if (!defined('ABSPATH')) exit;

const EFM_TAILLE_MAX = 20971520; // 20 Mo par fichier
const EFM_ALERTE = 'demande@efmfinances.com';

function efm_statuts() {
    return ['nouveau' => 'Nouveau', 'en-cours' => 'En cours', 'traite' => 'Traité'];
}

function efm_types_fichiers() {
    return [
        'pdf' => 'application/pdf',
        'jpg|jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];
}

add_action('init', function () {
    $droit = 'manage_options';
    register_post_type('efm_demande', [
        'labels' => ['name' => 'Demandes', 'singular_name' => 'Demande', 'menu_name' => 'Demandes', 'edit_item' => 'Dossier', 'search_items' => 'Rechercher', 'not_found' => 'Aucune demande'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-portfolio',
        'menu_position' => 3,
        'supports' => ['title'],
        'map_meta_cap' => false,
        'capabilities' => [
            'edit_post' => $droit, 'read_post' => $droit, 'delete_post' => $droit,
            'edit_posts' => $droit, 'edit_others_posts' => $droit, 'publish_posts' => $droit,
            'read_private_posts' => $droit, 'delete_posts' => $droit, 'create_posts' => 'do_not_allow',
        ],
    ]);
});

/* ---------- Stockage privé ---------- */

function efm_racine() {
    $u = wp_upload_dir();
    $racine = $u['basedir'] . '/efm-prive';
    if (!is_dir($racine)) wp_mkdir_p($racine);
    if (!file_exists($racine . '/.htaccess')) {
        file_put_contents($racine . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    if (!file_exists($racine . '/index.php')) file_put_contents($racine . '/index.php', "<?php\n");
    return $racine;
}

function efm_dossier($id) {
    $nom = get_post_meta($id, '_efm_dossier', true);
    return preg_match('/^[a-zA-Z0-9]{32}$/', (string) $nom) ? efm_racine() . '/' . $nom : '';
}

function efm_effacer_fichiers($id) {
    $dossier = efm_dossier($id);
    if (!$dossier || !is_dir($dossier)) return;
    foreach ((array) glob($dossier . '/*') as $f) if (is_file($f)) unlink($f);
    rmdir($dossier);
}

add_action('before_delete_post', function ($id) {
    if (get_post_type($id) === 'efm_demande') efm_effacer_fichiers($id);
});

/* ---------- Réception ---------- */

add_action('rest_api_init', function () {
    $public = '__return_true';
    register_rest_route('efm/v1', '/demande', ['methods' => 'POST', 'callback' => 'efm_creer', 'permission_callback' => $public]);
    register_rest_route('efm/v1', '/fichier', ['methods' => 'POST', 'callback' => 'efm_recevoir_fichier', 'permission_callback' => $public]);
    register_rest_route('efm/v1', '/valider', ['methods' => 'POST', 'callback' => 'efm_valider', 'permission_callback' => $public]);
});

function efm_erreur($message, $code = 400) {
    return new WP_Error('efm', $message, ['status' => $code]);
}

function efm_creer(WP_REST_Request $r) {
    if ($r->get_param('site_web')) return efm_erreur('Envoi refusé.');
    $cle = 'efm_ip_' . md5(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
    $essais = (int) get_transient($cle);
    if ($essais >= 30) return efm_erreur('Trop d’envois. Réessayez dans une heure.', 429);

    $type = sanitize_key($r->get_param('type'));
    $champs = efm_champs($type);
    if (!$champs) return efm_erreur('Formulaire inconnu.');

    if ($r->get_param('accepte') !== true) return efm_erreur('Veuillez accepter les conditions pour continuer.');

    $recus = (array) $r->get_param('champs');
    $donnees = [];
    foreach ($champs as $nom => $c) {
        if ($c[0] === 'file') continue;
        $brut = isset($recus[$nom]) && is_scalar($recus[$nom]) ? (string) $recus[$nom] : '';
        $valeur = $c[0] === 'textarea' ? sanitize_textarea_field($brut) : sanitize_text_field($brut);
        $valeur = function_exists('mb_substr') ? mb_substr($valeur, 0, 2000) : substr($valeur, 0, 2000);
        if ($c[2] && $valeur === '') return efm_erreur('Champ obligatoire : ' . $c[1]);
        if ($c[0] === 'email' && $valeur !== '' && !is_email($valeur)) return efm_erreur('Adresse e-mail invalide.');
        $donnees[$nom] = $valeur;
    }

    efm_nettoyer_incomplets();
    $id = wp_insert_post(['post_type' => 'efm_demande', 'post_status' => 'draft', 'post_title' => wp_slash($donnees['nom'])], true);
    if (is_wp_error($id)) return efm_erreur('Enregistrement impossible.', 500);
    $jeton = wp_generate_password(40, false);
    update_post_meta($id, '_efm_type', $type);
    update_post_meta($id, '_efm_donnees', wp_slash($donnees));
    update_post_meta($id, '_efm_jeton', wp_hash_password($jeton));
    update_post_meta($id, '_efm_dossier', wp_generate_password(32, false));
    update_post_meta($id, '_efm_fichiers', []);
    update_post_meta($id, '_efm_accord', current_time('mysql'));
    set_transient($cle, $essais + 1, HOUR_IN_SECONDS);
    return ['id' => $id, 'jeton' => $jeton];
}

/* Les envois abandonnés sont effacés après 48 h. */
function efm_nettoyer_incomplets() {
    $vieux = get_posts(['post_type' => 'efm_demande', 'post_status' => 'draft', 'fields' => 'ids', 'numberposts' => 20, 'date_query' => [['before' => '48 hours ago']]]);
    foreach ($vieux as $id) {
        if (get_post_meta($id, '_efm_jeton', true)) wp_delete_post($id, true);
    }
}

function efm_ouvrir(WP_REST_Request $r) {
    $id = absint($r->get_param('id'));
    $post = $id ? get_post($id) : null;
    if (!$post || $post->post_type !== 'efm_demande' || $post->post_status !== 'draft') return efm_erreur('Dossier introuvable.', 404);
    $hash = get_post_meta($id, '_efm_jeton', true);
    if (!$hash || !wp_check_password((string) $r->get_param('jeton'), $hash)) return efm_erreur('Accès refusé.', 403);
    return $post;
}

function efm_recevoir_fichier(WP_REST_Request $r) {
    $post = efm_ouvrir($r);
    if (is_wp_error($post)) return $post;
    $champs = efm_champs(get_post_meta($post->ID, '_efm_type', true));
    $champ = sanitize_key($r->get_param('champ'));
    if (!isset($champs[$champ]) || $champs[$champ][0] !== 'file') return efm_erreur('Document inconnu.');

    $fichiers = $r->get_file_params();
    $f = isset($fichiers['fichier']) ? $fichiers['fichier'] : null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return efm_erreur('Le fichier n’a pas été reçu.');
    if ($f['size'] > EFM_TAILLE_MAX) return efm_erreur('Fichier trop lourd (20 Mo maximum).', 413);
    $verif = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], efm_types_fichiers());
    if (empty($verif['ext'])) return efm_erreur('Format refusé : PDF, image, Word ou Excel uniquement.', 415);

    $dossier = efm_dossier($post->ID);
    if (!$dossier || !wp_mkdir_p($dossier)) return efm_erreur('Enregistrement impossible.', 500);
    $stocke = wp_generate_password(24, false) . '.' . $verif['ext'];
    if (!move_uploaded_file($f['tmp_name'], $dossier . '/' . $stocke)) return efm_erreur('Enregistrement impossible.', 500);

    $liste = (array) get_post_meta($post->ID, '_efm_fichiers', true);
    if (isset($liste[$champ]) && is_file($dossier . '/' . $liste[$champ]['stocke'])) unlink($dossier . '/' . $liste[$champ]['stocke']);
    $liste[$champ] = ['stocke' => $stocke, 'nom' => sanitize_file_name($f['name']), 'taille' => (int) $f['size']];
    update_post_meta($post->ID, '_efm_fichiers', wp_slash($liste));
    return ['ok' => true];
}

function efm_valider(WP_REST_Request $r) {
    $post = efm_ouvrir($r);
    if (is_wp_error($post)) return $post;
    $liste = (array) get_post_meta($post->ID, '_efm_fichiers', true);
    foreach (efm_champs(get_post_meta($post->ID, '_efm_type', true)) as $nom => $c) {
        if ($c[0] === 'file' && $c[2] && empty($liste[$nom])) return efm_erreur('Document manquant : ' . $c[1]);
    }
    $ref = 'EFM-' . gmdate('Y') . '-' . $post->ID;
    wp_update_post(['ID' => $post->ID, 'post_status' => 'private', 'post_title' => wp_slash($ref . ' - ' . $post->post_title)]);
    update_post_meta($post->ID, '_efm_ref', $ref);
    update_post_meta($post->ID, '_efm_statut', 'nouveau');
    delete_post_meta($post->ID, '_efm_jeton');
    efm_alerter($post->ID, $ref);
    return ['reference' => $ref];
}

/* Alerte à l'équipe. Les documents ne sont jamais joints. */
function efm_alerter($id, $ref) {
    $forms = efm_formulaires();
    $type = get_post_meta($id, '_efm_type', true);
    $d = (array) get_post_meta($id, '_efm_donnees', true);
    $texte = "Nouvelle demande reçue sur le site.\n\n"
        . 'Dossier : ' . $ref . "\n"
        . 'Formulaire : ' . $forms[$type]['titre'] . "\n"
        . 'Nom : ' . $d['nom'] . "\n"
        . 'Téléphone : ' . $d['telephone'] . "\n"
        . 'E-mail : ' . $d['email'] . "\n\n"
        . "Connectez-vous à l'administration, puis ouvrez le menu « Demandes ».\n";
    $envoye = wp_mail(EFM_ALERTE, 'Nouvelle demande ' . $ref, $texte);
    update_post_meta($id, '_efm_alerte', $envoye ? 'envoyee' : 'echec');
}

/* ---------- Administration ---------- */

add_filter('manage_efm_demande_posts_columns', function ($c) {
    return ['cb' => $c['cb'], 'title' => 'Dossier', 'efm_type' => 'Formulaire', 'efm_tel' => 'Téléphone', 'efm_statut' => 'Statut', 'date' => 'Date'];
});

add_action('manage_efm_demande_posts_custom_column', function ($colonne, $id) {
    $forms = efm_formulaires();
    $d = (array) get_post_meta($id, '_efm_donnees', true);
    if ($colonne === 'efm_type') {
        $t = get_post_meta($id, '_efm_type', true);
        echo esc_html(isset($forms[$t]) ? $forms[$t]['titre'] : '');
    }
    if ($colonne === 'efm_tel') echo esc_html(isset($d['telephone']) ? $d['telephone'] : '');
    if ($colonne === 'efm_statut') {
        $s = get_post_meta($id, '_efm_statut', true);
        $noms = efm_statuts();
        echo esc_html(isset($noms[$s]) ? $noms[$s] : 'Envoi incomplet');
    }
}, 10, 2);

add_action('add_meta_boxes_efm_demande', function () {
    add_meta_box('efm_dossier', 'Contenu du dossier', 'efm_boite_dossier', 'efm_demande', 'normal', 'high');
    add_meta_box('efm_statut', 'Statut', 'efm_boite_statut', 'efm_demande', 'side', 'high');
});

function efm_boite_dossier($post) {
    $d = (array) get_post_meta($post->ID, '_efm_donnees', true);
    $liste = (array) get_post_meta($post->ID, '_efm_fichiers', true);
    $accord = get_post_meta($post->ID, '_efm_accord', true);
    $alerte = get_post_meta($post->ID, '_efm_alerte', true);
    if ($accord) echo '<p>Conditions acceptées le ' . esc_html($accord) . '.</p>';
    if ($alerte === 'echec') echo '<p><strong>L’alerte e-mail n’a pas pu être envoyée.</strong></p>';
    echo '<table class="widefat striped">';
    foreach (efm_champs(get_post_meta($post->ID, '_efm_type', true)) as $nom => $c) {
        echo '<tr><th style="width:45%">' . esc_html($c[1]) . '</th><td>';
        if ($c[0] === 'file') {
            if (!empty($liste[$nom])) {
                $url = wp_nonce_url(admin_url('admin-post.php?action=efm_fichier&id=' . $post->ID . '&champ=' . $nom), 'efm_fichier_' . $post->ID);
                echo '<a href="' . esc_url($url) . '">' . esc_html($liste[$nom]['nom']) . '</a> (' . esc_html(size_format($liste[$nom]['taille'])) . ')';
            } else {
                echo '—';
            }
        } else {
            echo isset($d[$nom]) && $d[$nom] !== '' ? nl2br(esc_html($d[$nom])) : '—';
        }
        echo '</td></tr>';
    }
    echo '</table>';
}

function efm_boite_statut($post) {
    $actuel = get_post_meta($post->ID, '_efm_statut', true);
    wp_nonce_field('efm_statut', 'efm_statut_nonce');
    echo '<select name="efm_statut" style="width:100%">';
    foreach (efm_statuts() as $v => $n) echo '<option value="' . esc_attr($v) . '"' . selected($actuel, $v, false) . '>' . esc_html($n) . '</option>';
    echo '</select><p>Cliquez sur « Mettre à jour » pour enregistrer.</p>';
}

add_action('save_post_efm_demande', function ($id) {
    if (!isset($_POST['efm_statut_nonce'], $_POST['efm_statut']) || !current_user_can('manage_options')) return;
    if (!wp_verify_nonce($_POST['efm_statut_nonce'], 'efm_statut')) return;
    $s = sanitize_key($_POST['efm_statut']);
    if (array_key_exists($s, efm_statuts())) update_post_meta($id, '_efm_statut', $s);
});

add_action('admin_post_efm_fichier', function () {
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    if (!current_user_can('manage_options')) wp_die('Accès refusé.', '', ['response' => 403]);
    check_admin_referer('efm_fichier_' . $id);
    $champ = isset($_GET['champ']) ? sanitize_key($_GET['champ']) : '';
    $liste = (array) get_post_meta($id, '_efm_fichiers', true);
    $dossier = efm_dossier($id);
    $chemin = $dossier && isset($liste[$champ]) ? $dossier . '/' . basename($liste[$champ]['stocke']) : '';
    if (!$chemin || !is_file($chemin)) wp_die('Fichier introuvable.', '', ['response' => 404]);
    nocache_headers();
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $liste[$champ]['nom']) . '"');
    header('Content-Length: ' . filesize($chemin));
    while (ob_get_level()) ob_end_clean();
    readfile($chemin);
    exit;
});
