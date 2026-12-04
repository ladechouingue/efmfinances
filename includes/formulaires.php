<?php
if (!defined('ABSPATH')) exit;

/* Champs repris des trois formulaires d'origine. Format : clé => [type, libellé, obligatoire]. */
function efm_formulaires() {
    $contact = [
        'telephone' => ['tel', 'Numéro téléphonique', true],
        'email' => ['email', 'Adresse e-mail', true],
    ];
    $lignes = [
        'lignes' => ['ouinon', 'Disposez-vous de lignes de crédit dans des banques ou établissements financiers ?', false],
        'lignes_detail' => ['textarea', 'Si oui, les montants des lignes, les encours et les garanties adossées à ces lignes', false],
    ];
    $projet_1 = [
        'presentation' => ['file', 'Présentation du projet avec les plans et étude architecturale', true],
    ];
    $projet_2 = [
        'planning' => ['file', 'Planning de réalisation des travaux', true],
        'decaissement' => ['file', 'Calendrier de décaissement souhaité', true],
        'expertise' => ['file', 'Rapport d’expertise du terrain', true],
        'acd' => ['file', 'ACD du terrain à construire', true],
        'permis' => ['file', 'Permis de construire', true],
        'urbanisme' => ['file', 'Certificat d’urbanisme', true],
        'topo' => ['file', 'Extrait topographique', true],
        'foncier' => ['file', 'État foncier de moins de trois (3) mois, délivré par le cadastre', true],
        'plan_financement' => ['file', 'Plan de financement', true],
        'prestataires' => ['file', 'Présentation des prestataires (architecte, bureau d’étude et de contrôle, maître d’œuvre, etc.)', true],
    ];
    $revenus = [
        'duree' => ['number', 'Durée de remboursement souhaitée', true],
        'revenus_attendus' => ['file', 'Revenus locatifs attendus sur la durée de remboursement, charges de gestion et d’entretien déduites', true],
        'revenus_existants' => ['file', 'Point des revenus locatifs existants et copies des baux (si vous louez déjà des biens)', false],
        'bail' => ['file', 'Copie du contrat de bail à construction (si bail à construction)', false],
    ];

    $credits = [];
    $groupes = [
        'Crédit d’exploitation' => ['decouvert' => 'Découvert', 'spot' => 'Crédit spot', 'facture' => 'Avance sur facture', 'commande' => 'Avance sur bon de commande', 'escompte' => 'Escompte commercial', 'court_terme' => 'Prêt à court terme'],
        'Crédit d’investissement' => ['leasing' => 'Crédit-bail / leasing (engins neufs uniquement)', 'moyen_terme' => 'Prêt à moyen terme'],
        'Crédit par signature' => ['caution' => 'Caution bancaire', 'enlevement' => 'Crédit d’enlèvement', 'documentaire' => 'Crédit documentaire'],
    ];
    foreach ($groupes as $groupe => $liste) {
        foreach ($liste as $cle => $nom) {
            $credits['montant_' . $cle] = ['number', $groupe . ' : ' . $nom, false];
        }
    }
    $credits['autre_credit'] = ['textarea', 'Autre crédit (précisez la nature et le montant)', false];

    return [
        'contact' => [
            'titre' => 'Message de contact',
            'sections' => [
                'Message' => ['nom' => ['text', 'Nom', true]] + $contact + [
                    'besoin' => ['text', 'Besoin', false],
                    'projet' => ['textarea', 'Votre projet', false],
                ],
            ],
        ],
        'particulier' => [
            'titre' => 'Projet commercial particulier',
            'sections' => [
                'Vos coordonnées' => ['nom' => ['text', 'Nom complet', true]] + $contact,
                'Vos documents' => ['identite' => ['file', 'Copie de la pièce d’identité', true]] + $projet_1
                    + ['devis' => ['file', 'Devis quantitatif estimatif du projet', true]] + $projet_2,
                'Remboursement et revenus' => $revenus,
                'Lignes de crédit' => $lignes,
            ],
        ],
        'projet-entreprise' => [
            'titre' => 'Projet commercial entreprise',
            'sections' => [
                'Votre entreprise' => ['nom' => ['text', 'Entreprise', true]] + $contact,
                'Vos documents' => [
                    'registre' => ['file', 'Copie du registre de commerce', true],
                    'fiscale' => ['file', 'Attestation de régularité fiscale', true],
                ] + $projet_1 + ['devis' => ['file', 'Devis quantitatif estimatif du projet', false]] + $projet_2
                    + ['etats' => ['file', 'États financiers des trois (3) dernières années', true]],
                'Remboursement et revenus' => $revenus,
                'Lignes de crédit' => $lignes,
            ],
        ],
        'entreprise' => [
            'titre' => 'Demande de financement entreprise',
            'sections' => [
                'Votre entreprise' => ['nom' => ['text', 'Entreprise', true]] + $contact,
                'Montants souhaités (F), remplissez ceux qui vous concernent' => $credits,
                'Présentation de l’entreprise' => [
                    'presentation_generale' => ['file', 'Présentation générale (pôles d’activités, produits et services, flotte…)', true],
                    'poles' => ['file', 'Pôles d’activité et leur contribution au chiffre d’affaires', true],
                    'cv' => ['file', 'CV et présentation des principaux dirigeants', true],
                    'clients' => ['file', 'Principaux clients des 3 dernières années : contributions, délais de paiement, contrats ou agréments', true],
                    'domiciliation' => ['select', 'Vos clients acceptent-ils de domicilier leurs règlements ?', true, ['Oui, ils s’engageront à domicilier les règlements sur le compte ouvert dans les livres de la banque.', 'Non, ils ne s’engageront pas.']],
                    'fournisseurs' => ['file', 'Principaux fournisseurs : délais et conditions de règlement', true],
                    'approvisionnement' => ['file', 'Politique d’approvisionnement', true],
                    'distribution' => ['file', 'Politique de distribution', true],
                    'concurrents' => ['text', 'Principaux concurrents', true],
                ],
                'Vos documents financiers' => [
                    'projet' => ['file', 'Présentation du projet et durée de financement souhaitée', true],
                    'registre' => ['file', 'Copie du registre de commerce', true],
                    'etats' => ['file', 'États financiers des 3 derniers exercices et rapports des commissaires aux comptes', true],
                    'ca' => ['file', 'Chiffre d’affaires intermédiaire de l’année en cours', true],
                    'balance' => ['file', 'Balance âgée du compte client à date', true],
                    'previsionnel' => ['file', 'Compte d’exploitation prévisionnel sur la durée du crédit', true],
                    'tresorerie' => ['file', 'Plan de trésorerie sur la durée du crédit', true],
                    'releves' => ['file', 'Relevés bancaires de l’année précédente et de l’année en cours', true],
                    'garanties' => ['file', 'Garanties proposées', true],
                ],
                'Lignes de crédit' => $lignes,
            ],
        ],
    ];
}

function efm_champs($type) {
    $tous = efm_formulaires();
    $champs = [];
    if (isset($tous[$type])) {
        foreach ($tous[$type]['sections'] as $section) $champs += $section;
    }
    return $champs;
}
