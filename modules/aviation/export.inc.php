
<?php

    require_once  CORE_ROOT.'/lib/pdf.inc.php';
    
    require_once (APP_ROOT."/class/user.inc.php");
    require_once (APP_ROOT."/class/synthese.inc.php");
    require_once (APP_ROOT."/class/reservation.inc.php");
    require_once (APP_ROOT."/class/ressources.inc.php");
	require_once (APP_ROOT."/class/navigation.inc.php");

    // ---- Initialise les variables
    $id=checkVar("id","numeric");
    $uid=checkVar("uid","numeric");
    $lid=checkVar("lid","numeric");

    if ($uid==0)
    {
        $uid=$gl_uid;
    }
    if ((!GetDroit("aviation.synthese.read")) && ($uid!=$gl_uid))
    {
        $uid=$gl_uid;
    }

    if ((GetDroit("aviation.synthese.read")) && ($id>0) && ($lid==0))
    {
        $lid=$id;
        $livret=new livret_class($lid,$sql);
        $uid=$livret->val("iduser");
    }


    /**
     * Conventions :
     *   - dates au format de la base : '2026-03-26' ou '2026-03-26 09:00:00' (null ou '' si absente) ;
     *   - durées en minutes (entiers) : 1402 s'affiche 23h22 ;
     *   - libellés (statut, niveau, conclusion…) tels qu'affichés : pdfTagCell() les colore.
     *
     * Toutes les clés sont facultatives sauf 'student' et, pour chaque vol, 'dte_flight'.
     * Un texte vide n'est pas imprimé ; une section d'évaluation vide affiche « Aucun item évalué ».
     */


    $livret=new livret_class($lid,$sql); 
    $pil=new user_class($livret->val("iduser"),$sql);
    $ins=new user_class($livret->val("idinstructeur"),$sql);

    $render="";

    $record = [
        'club'     => $MyOpt["site_title"],          // à gauche de l'en-tête de chaque page
        'logo'     => ($MyOpt["site_logo"]!="") ? APP_ROOT."/custom/".$MyOpt["site_logo"] : null,  // chemin d'un PNG ou JPG, à gauche de l'en-tête (facultatif)
        'student'  => $pil->aff("fullname","","",$render,"",false),
        'training' => $livret->displayDescription(),
    
        // Livret de progression
        'instructor'         => $ins->aff("fullname","","",$render,"",false),
        'status'             => $livret->aff("status","","",$render,"",false),
        'phase'              => $livret->aff("phase","","",$render,"",false),
        'theory'             => $livret->aff("theory","","",$render,"",false),
        'dte_start'          => $livret->aff("dte_deb","","",$render,"",false),
        'dte_end'            => $livret->aff("dte_fin","","",$render,"",false),
        'dte_practical_test' => $livret->aff("dte_test_practice","","",$render,"",false),
        'dte_theory_test'    => $livret->aff("dte_test_theory","","",$render,"",false),
        'comments'           => $livret->val("cr"),
    
        'totals' => [
            'dual' => ['minutes' => $livret->NbHeures("now","dc"), 'landings' => $livret->NbAtt("now","dc"), 'go_arounds' => $livret->NbRmg("now","dc")],
            'solo' => ['minutes' => $livret->NbHeures("now","solo"), 'landings' => $livret->NbAtt("now","solo"),  'go_arounds' => $livret->NbRmg("now","solo")],
        ],
    
        'exercises' => [],
    
        // Un élément par vol, dans n'importe quel ordre : le PDF les trie par date.
        // Sert à la fois à la liste des séances et aux fiches de synthèse.
        'flights' => [],
    ];

    $lst=ListeExercicesProg($sql,$lid,$uid,"peda","oui");

    // Suivi de progression : 'dte_reached' vide = exercice pas encore atteint
    /*
        ['item' => 'Réalisation visite prévol autonome',           'required' => 'Acquis', 'dte_reached' => '2026-03-26'],
        ['item' => 'Avitaillement : effectuer le plein carburant', 'required' => 'Etude',  'dte_reached' => null],
    */
    foreach($lst as $fid=>$d)
    {	
        $exo = new exercice_conf_class($fid,$sql);

        $record["exercises"][]=array(
            'item' => $exo->aff("description","","",$render,"",false),
            'required' => ($d["progression"]=="A") ? "Acquis" : "Etude",
            'dte_reached' => $d["dte_acquis"],
        );
    }


	$lst=ListeMySynthese($sql,$uid,$lid);

	$tabValeur=array();
	foreach($lst as $fid=>$d)
	{
		$fiche = new synthese_class($fid,$sql);
		$resa=new resa_class($fiche->val("idvol"),$sql);
		$inst=new user_class($fiche->val("uid_instructeur"),$sql);
		if ($fiche->val("uid_avion")>0)
		{
			$ress=new ress_class($fiche->val("uid_avion"),$sql);
        }
        $usrmaj = new user_core($fiche->uid_maj,$sql);

        $sign_inst_fullname=null;
        $sign_inst_date=null;

        if ($fiche->val("skey_instructeur")!="") 
        {          
            $sign_inst=new user_class($fiche->data["sid_instructeur"],$sql);

            $sign_inst_fullname=$sign_inst->aff("fullname","","",$render,"",false);
            $sign_inst_date=$fiche->aff("sdte_instructeur","","",$render,"",false);

            $t=array("idvol","uid_pilote","uid_instructeur","uid_avion","status","type","dte_vol","module","nb_att","nb_rmg","tps_theo","sid_instructeur","sdte_instructeur","sip_instructeur","nonce_instructeur");
            $hash=$fiche->sign($t);

            if ($hash!=$fiche->val("skey_instructeur"))
            {
                $sign_inst_date="<Signature non conforme>";
            } 
        }
        if ($fiche->val("skey_pilote")!="") 
        {          
            $sign_pil=new user_class($fiche->data["sid_pilote"],$sql);

            $sign_pil_fullname=$sign_pil->aff("fullname","","",$render,"",false);
            $sign_pil_date=$fiche->aff("sdte_instructeur","","",$render,"",false);

            $t=array("idvol","uid_pilote","uid_instructeur","uid_avion","status","type","dte_vol","module","nb_att","nb_rmg","tps_theo","sid_instructeur","sdte_instructeur","sip_instructeur","nonce_instructeur");
            $hash=$fiche->sign($t);

            if ($hash!=$fiche->val("skey_pilote"))
            {
                $sign_inst_date="<Signature non conforme>";
            } 
        }

       $flight=array(
            'dte_flight'   => $fiche->val("dte_vol"),
            'aircraft'     => ($fiche->val("uid_avion")>0) ? $ress->val("immatriculation") : "Briefing",
            'instructor'   => $inst->aff("fullname","","",$render,"",false),
            'module'       => $fiche->aff("module","","",$render,"",false),
            'reference'    => $fiche->aff("refffa","","",$render,"",false),
            'session_type' => $fiche->aff("type","","",$render,"",false),
            'solo'         => ($fiche->val("type")=="solo") ? true : false,          // true : la durée compte en solo dans le résumé
            'minutes'      => ($fiche->val("uid_avion")>0) ? $fiche->temps() : $fiche->val("tps_theo"),
            'conclusion'   => 'Validé',
            'landings'     => $fiche->val("nb_att"),
            'go_arounds'   => $fiche->val("nb_rmg"),
            'theory_minutes' => $livret->val("tps_theo"),
            'status'       => $fiche->aff("status","","",$render,"",false),
 
            'themes'       => $fiche->val("themes"),
            'assessment'   => $fiche->val("conclusion"),
            'weather'      => $fiche->val("mto"),
            'airfields'    => $fiche->listeTerrain(),
 
            // Sections dans l'ordre d'affichage. 'highlight' => true : ligne sur fond rouge pâle,
            // comme les items en rouge d'Easy-Aero.
            'evaluations'  => [
                'Briefing' => [],
                'Exercices spécifiques' => [],
                'Pannes' => [],
                'Non technique / Menace, erreurs, situations non désirées' => [
                    ['item' => 'Gestion de la charge de travail',        'level' => $fiche->aff("info_1","","",$render,"",false)],
                    ['item' => 'Gestion des automatismes',               'level' => $fiche->aff("info_2","","",$render,"",false)],
                    ['item' => 'Gestion des risques - Prise de décisions', 'level' => $fiche->aff("info_3","","",$render,"",false)],
                    ['item' => 'Conscience de la situation',             'level' => $fiche->aff("info_4","","",$render,"",false)],
                    ['item' => "Conscience de l'environnement en vol",   'level' => $fiche->aff("info_5","","",$render,"",false)],
                ],
            ],
 
            // Résumé : ce vol, puis cumul de l'élève à l'issue du vol
            'cumulative'     => [],
 
            'usr_instructor_signed' => $sign_inst_fullname,
            'dte_instructor_signed' => $sign_inst_date,
            'usr_student_signed'    => $sign_pil_fullname,
            'dte_student_signed'    => $sign_pil_date,
            'updated_by'            => $usrmaj->aff("fullname","","",$render,"",false),
            'dte_updated'           => $fiche->dte_maj,
        );

        $lstexo=ListeExercices($sql,$fid);

        foreach($lstexo as $i=>$dd)
        {

            $c_conf=new exercice_conf_class($dd["idexercice"],$sql);
            $c_line=new exercice_class($dd["id"],$sql);

            $item=array(
                "item"=>$c_conf->Aff("description"),
                "level"=>$c_line->Aff("progression","","",$render,"",false),
                "highlight"=>false,
            );

            if (($c_line->val("progref")!=$c_line->val("progression")) && ($c_line->val("progref")=="A"))
            {
                $item["highlight"]=true;
            }
            else if (($c_line->val("progression")=="V") && ($c_line->val("progref")=="E"))
            {
                $item["highlight"]=true;
            }

            if ($c_conf->val("type")=="panne")
            {
                $flight["evaluations"]["Pannes"][]=$item;
            }
            else if ($c_conf->val("type")=="exercice")
            {
                $flight["evaluations"]["Exercices spécifiques"][]=$item;
            }
            else
            {
                $flight["evaluations"]["Briefing"][]=$item;
            }
        }

        $record["flights"][]=$flight;
    }

    pdfServeTrainingRecord($record);
    exit;


/**
 * Export PDF du dossier de formation d'un élève.
 *
 *   pdfServeTrainingRecord($record)   à appeler depuis la route : envoie le PDF au navigateur
 *   pdfBuildTrainingRecord($record)   renvoie le PDF sous forme de chaîne (pour l'archiver ou l'envoyer par mail)
 *
 * Le document :
 *   1. Livret de progression : informations, commentaires, totaux, suivi des exercices, liste des séances
 *   2. Une fiche de synthèse par vol, chacune sur une nouvelle page, du vol le plus ancien au plus récent
 *
 * Le PDF s'ouvre avec le panneau des signets (livret, liste des séances, une entrée par fiche).
 * Dans la liste des séances, la référence du vol (MNA15…) renvoie à sa fiche.
 *
 * Le contenu de $record est décrit dans exemple_dossier_formation.php.
 */
 

/* ======================================================================
 * Utilisation dans la route
 * ====================================================================== */
 
function pdfServeTrainingRecord(array $record): void
{
    $content  = pdfBuildTrainingRecord($record);   // avant tout header() : en cas d'exception, la route peut répondre 500
    $fileName = 'Dossier de formation - ' . ($record['student'] ?? '') . '.pdf';
    $ascii    = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) iconv('UTF-8', 'ASCII//TRANSLIT', $fileName));
 
    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($content));
    header('Content-Disposition: inline; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($fileName));
    header('Cache-Control: private, no-store');
    echo $content;
}
 
function pdfBuildTrainingRecord(array $record): string
{
    // Du plus ancien au plus récent : le n° de fiche suit la progression de l'élève
    $flights = array_values($record['flights'] ?? []);
    usort($flights, function ($a, $b) { return strcmp((string) $a['dte_flight'], (string) $b['dte_flight']); });
 
    $title = 'Dossier de formation – ' . $record['student'];
    $pdf = new EaPdf($record['club'] ?? '', $title);
    $pdf->SetTitle($title);
    $pdf->headerLogo = $record['logo'] ?? null;
    $pdf->SetDisplayMode('default', 'OneColumn', 'UseOutlines');   // ouvre le PDF avec les signets affichés
 
    // Une cible de lien par vol, posée plus bas en haut de sa fiche
    $links = [];
    foreach ($flights as $i => $flight) {
        $links[$i] = $pdf->AddLink();
    }
 
    // 1. Livret de progression
    $pdf->AddPage();
    $pdf->Bookmark('Livret de progression', 0);
    pdfTrainingOverview($pdf, $record);
    pdfTrainingFlightList($pdf, $flights, $links);
 
    // 2. Fiches de synthèse
    foreach ($flights as $i => $flight) {
        $pdf->AddPage();
        $pdf->SetLink($links[$i], 0, -1);
        if ($i === 0) {
            $pdf->Bookmark('Fiches de synthèse', 0);
        }
        $pdf->Bookmark(sprintf('N° %d – %s – %s', $i + 1, pdfDate($flight['dte_flight']), $flight['reference'] ?? ''), 1);
        pdfFlightSheet($pdf, $record, $flight, $i + 1);
    }
 
    return $pdf->Output('', 'S');
}
 
 
/* ======================================================================
 * Livret de progression
 * ====================================================================== */
 
/** Identité, informations de la formation, commentaires, totaux, suivi des exercices. */
function pdfTrainingOverview(TCPDF $pdf, array $record): void
{
    $width = pdfContentWidth($pdf);
 
    pdfParagraph($pdf, 'Dossier de formation', 'B', 16);
    pdfParagraph($pdf, $record['student'], 'B', 12);
    pdfParagraph($pdf, $record['training'] ?? '', '', 10, [75, 85, 99]);
    $pdf->Ln(6);
 
    pdfSectionTitle($pdf, 'Livret de progression');
    pdfInfoGrid($pdf, [
        'Instructeur'           => $record['instructor'] ?? '',
        'Statut'                => pdfTagCell($record['status'] ?? ''),
        'Début de la formation' => pdfDate($record['dte_start'] ?? null),
        'Fin de la formation'   => pdfDate($record['dte_end'] ?? null),
        'Test pratique'         => pdfDate($record['dte_practical_test'] ?? null),
        'Test théorique'        => pdfDate($record['dte_theory_test'] ?? null),
        'Phase'                 => $record['phase'] ?? '',
        'Théorique'             => pdfTagCell($record['theory'] ?? ''),
    ]);
    $pdf->Ln(5);
 
    pdfTextSection($pdf, 'Commentaires', $record['comments'] ?? '');
 
    // Totaux
    $empty = ['minutes' => 0, 'landings' => 0, 'go_arounds' => 0];
    $dual  = ($record['totals']['dual'] ?? []) + $empty;
    $solo  = ($record['totals']['solo'] ?? []) + $empty;
    pdfSectionTitle($pdf, 'Totaux');
    $widths = pdfScaleWidths([31, 23, 23, 23], $width);
    pdfTableRow($pdf, $widths, ['', pdfRight('Heures de vol'), pdfRight('Atterrissages'), pdfRight('Remises de gaz')], 'header');
    pdfTableRow($pdf, $widths, ['Double commande', pdfRight(pdfDuration($dual['minutes'])),
                                pdfRight($dual['landings']), pdfRight($dual['go_arounds'])]);
    pdfTableRow($pdf, $widths, ['Solo', pdfRight(pdfDuration($solo['minutes'])),
                                pdfRight($solo['landings']), pdfRight($solo['go_arounds'])]);
    pdfTableRow($pdf, $widths, ['Total', pdfRight(pdfDuration($dual['minutes'] + $solo['minutes'])),
                                pdfRight($dual['landings'] + $solo['landings']),
                                pdfRight($dual['go_arounds'] + $solo['go_arounds'])], 'header');
    $pdf->Ln(5);
 
    // Suivi des exercices
    if (!empty($record['exercises'])) {
        pdfSectionTitle($pdf, 'Suivi de progression');
        $widths = pdfScaleWidths([64, 18, 18], $width);
        $header = function () use ($pdf, $widths) {
            pdfTableRow($pdf, $widths, ['Exercice', 'Progression', 'Atteint le'], 'header');
        };
        $header();
        foreach ($record['exercises'] as $exercise) {
            $reached = pdfDate($exercise['dte_reached'] ?? null);
            pdfTableRow($pdf, $widths, [
                $exercise['item'],
                $exercise['required'] ?? '',
                $reached === '' ? ['text' => 'Non atteint', 'color' => [110, 117, 125], 'font' => 'I']
                                : ['text' => $reached, 'color' => [30, 130, 76], 'font' => 'B'],
            ], 'normal', $header);
        }
        $pdf->Ln(5);
    }
}
 
/** Une ligne par vol. La référence renvoie à la fiche de synthèse du vol. */
function pdfTrainingFlightList(TCPDF $pdf, array $flights, array $links): void
{
    $grey = [110, 117, 125];
 
    pdfSectionTitle($pdf, 'Liste des séances', 40);
    $pdf->Bookmark('Liste des séances', 0);
    if (!$flights) {
        pdfParagraph($pdf, 'Aucune séance enregistrée.', 'I', 9, $grey);
        return;
    }
 
    $widths = pdfScaleWidths([7, 14, 12, 20, 16, 15, 9, 13, 13], pdfContentWidth($pdf));
    $header = function () use ($pdf, $widths) {
        pdfTableRow($pdf, $widths, ['N°', 'Date', 'Avion', 'Instructeur', 'Module', 'Référence',
                                    pdfRight('Durée'), 'Conclusion', 'Statut'], 'header');
    };
    $header();
 
    $totalMinutes = 0;
    foreach ($flights as $i => $flight) {
        pdfTableRow($pdf, $widths, [
            $i + 1,
            pdfDate($flight['dte_flight']),
            $flight['aircraft'] ?? '',
            $flight['instructor'] ?? '',
            $flight['module'] ?? '',
            ['text' => $flight['reference'] ?? '', 'color' => [37, 99, 175], 'link' => $links[$i]],
            pdfRight(pdfDuration($flight['minutes'] ?? null)),
            pdfTagCell($flight['conclusion'] ?? ''),
            pdfTagCell($flight['status'] ?? ''),
        ], 'normal', $header);
        $totalMinutes += (int) ($flight['minutes'] ?? 0);
    }
 
    $pdf->Ln(1.5);
    pdfParagraph($pdf, count($flights) . ' séance(s), ' . pdfDuration($totalMinutes) . ' de vol. '
        . 'Cliquer sur une référence pour ouvrir la fiche de synthèse du vol.', 'I', 7.5, $grey);
}
 
 
/* ======================================================================
 * Fiche de synthèse d'un vol
 * ====================================================================== */
 
function pdfFlightSheet(TCPDF $pdf, array $record, array $flight, int $number): void
{
    $width = pdfContentWidth($pdf);
    $grey  = [110, 117, 125];
 
    // Titre
    pdfParagraph($pdf, "Fiche de synthèse de vol n° $number", 'B', 14);
    pdfParagraph($pdf, implode(' – ', array_filter([
        pdfDate($flight['dte_flight']), $flight['module'] ?? '', $flight['reference'] ?? '',
    ])), '', 10, [75, 85, 99]);
    if (!empty($flight['updated_by'])) {
        pdfParagraph($pdf, 'Dernière mise à jour : ' . $flight['updated_by'] . ' le '
            . pdfDate($flight['dte_updated'] ?? null, true), 'I', 7.5, $grey);
    }
    $pdf->Ln(5);
 
    pdfInfoGrid($pdf, [
        'Élève'          => $record['student'],
        'Formation'      => $record['training'] ?? '',
        'Instructeur'    => $flight['instructor'] ?? '',
        'Type de séance' => $flight['session_type'] ?? '',
        'Date du vol'    => pdfDate($flight['dte_flight'], true),
        'Durée'          => pdfDuration($flight['minutes'] ?? null),
        'Avion'          => $flight['aircraft'] ?? '',
        'Terrain(s)'     => implode(', ', $flight['airfields'] ?? []),
        'Nb atterrissage' => $flight['landings'] ?? '',
        'Remise(s) des Gaz' => $flight['go_around'] ?? '',
        'Module'         => $flight['module'] ?? '',
        'Référence'      => $flight['reference'] ?? '',
        'Conclusion'     => pdfTagCell($flight['conclusion'] ?? ''),
        'Statut'         => pdfTagCell($flight['status'] ?? ''),
    ]);
    $pdf->Ln(5);
 
    // Informations de la séance
    pdfTextSection($pdf, 'Thèmes', $flight['themes'] ?? '');
    pdfTextSection($pdf, 'Appréciation générale de la séance', $flight['assessment'] ?? '');
    if (trim($flight['weather'] ?? '') !== '') {
        pdfSectionTitle($pdf, 'Météo du jour');
        $pdf->setCellPaddings(0, 0, 0, 0);
        $pdf->SetFont('courier', '', 8);   // METAR, TAF : police à chasse fixe
        $pdf->SetTextColor(31, 41, 51);
        $pdf->MultiCell(0, 0, trim($flight['weather']), 0, 'L', false, 1);
        $pdf->Ln(4);
    }
 
    // Items évalués, par section (Briefing, Exercices spécifiques, Pannes…)
    $widths = pdfScaleWidths([78, 22], $width);
    foreach ($flight['evaluations'] ?? [] as $section => $items) {
        pdfSectionTitle($pdf, $section);
        if (!$items) {
            pdfParagraph($pdf, 'Aucun item évalué.', 'I', 8.5, $grey);
        }
        foreach ($items as $item) {
            pdfTableRow($pdf, $widths, [$item['item'], pdfTagCell($item['level'] ?? '')],
                        empty($item['highlight']) ? 'normal' : 'highlight');
        }
        $pdf->Ln(4);
    }
 
    // Résumé : ce vol, et cumul de l'élève à l'issue du vol
/*
    $cumulative = $flight['cumulative'] ?? [];
    $duration   = pdfDuration($flight['minutes'] ?? null);
    $solo       = !empty($flight['solo']);
    pdfSectionTitle($pdf, 'Résumé', 45);
    $widths = pdfScaleWidths([50, 25, 25], $width);
    pdfTableRow($pdf, $widths, ['', pdfRight('Ce vol'), pdfRight('Cumul')], 'header');
    pdfTableRow($pdf, $widths, ['Temps de vol en double commande', pdfRight($solo ? '' : $duration),
                                pdfRight(pdfDuration($cumulative['dual_minutes'] ?? null))]);
    pdfTableRow($pdf, $widths, ['Temps de vol en solo', pdfRight($solo ? $duration : ''),
                                pdfRight(pdfDuration($cumulative['solo_minutes'] ?? null))]);
    pdfTableRow($pdf, $widths, ['Atterrissages', pdfRight($flight['landings'] ?? ''),
                                pdfRight($cumulative['landings'] ?? '')]);
    pdfTableRow($pdf, $widths, ['Remises de gaz', pdfRight($flight['go_arounds'] ?? ''),
                                pdfRight($cumulative['go_arounds'] ?? '')]);
    pdfTableRow($pdf, $widths, ['Formation théorique', pdfRight(pdfDuration($flight['theory_minutes'] ?? null)),
                                pdfRight(pdfDuration($cumulative['theory_minutes'] ?? null))]);
    $pdf->Ln(5);
*/ 
    // Signatures
    pdfSectionTitle($pdf, 'Signatures', 35);
    $widths = pdfScaleWidths([20, 35, 45], $width);
    pdfTableRow($pdf, $widths, ['Rôle', 'Nom', 'Signature'], 'header');
    pdfTableRow($pdf, $widths, ['Instructeur', $flight['usr_instructor_signed'] ?? '', pdfSignatureCell($flight['dte_instructor_signed']) ?? null]);
    pdfTableRow($pdf, $widths, ['Élève', $flight['usr_student_signed'] ?? '', pdfSignatureCell($flight['dte_student_signed'] ?? null)]);
    $pdf->Ln(1.5);
    pdfParagraph($pdf, 'Signatures électroniques enregistrées par des comptes authentifiés, avec horodatage du serveur.', 'I', 7.5, $grey);
}

/** « Signée le 09/09/2026 à 23:13 », ou « Non signée » en gris. */
function pdfSignatureCell(?string $date): array
{
    $date = pdfDate($date, true);
    return $date === ''
        ? ['text' => 'Non signée', 'color' => [110, 117, 125], 'font' => 'I']
        : ['text' => "Signée le $date"];
}
 

