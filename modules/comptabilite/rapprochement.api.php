<?php
    require_once (APP_ROOT."/class/user.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { header("HTTP/1.0 401 Unauthorized"); exit; }

// ---- Permissions d'accès
    if (!GetDroit("AccesComptaExtrait")) { FatalError("Accès non autorisé (AccesComptaExtrait)"); }

// ---- Solde au début

    $liste=array("status"=>500,"data"=>array());


	$query = "SELECT SUM(montant) AS nb FROM ".$MyOpt["tbl"]."_compte WHERE pointe='R' AND uid='".$MyOpt["uid_banque"]."'";
	$res=$sql->QueryRow($query);
	$soldeDebut=-$res["nb"];
    $liste["solde_debut"]=$soldeDebut;

// ---- Charge l'OFX
	$date_debut="";
    if ($_SERVER['REQUEST_METHOD']=="POST")
	{
		if (isset($_FILES['fichier']))
		{
			$releve = lireOfx($_FILES['fichier']['tmp_name']);
			$date_debut=$releve['date_debut'];
		}
	}

// ---- Liste des postes
	$tabMvt=array();
	$query = "SELECT * FROM ".$MyOpt["tbl"]."_poste WHERE actif='oui' ORDER BY ordre,description";
	$sql->Query($query);

	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$tabMvt[$sql->data["id"]]=$sql->data;
	}

// ---- Liste des mouvements  
	if ($date_debut!="")
	{
		$query = "SELECT * FROM ".$MyOpt["tbl"]."_compte WHERE (pointe IS NULL OR pointe='' OR pointe='P' OR date_valeur>='".$date_debut."') AND uid='".$MyOpt["uid_banque"]."' ORDER BY date_valeur,id";	
	}
	else
	{
		$query = "SELECT * FROM ".$MyOpt["tbl"]."_compte WHERE (pointe IS NULL OR pointe='' OR pointe='P') AND uid='".$MyOpt["uid_banque"]."' ORDER BY date_valeur,id";	
	}
	$sql->Query($query);

	$tabCompte=array();
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$tabCompte[$i]=$sql->data;
	}

	foreach($tabCompte as $id=>$d)
	{
        $line=array();
		$line["id"]=$d["id"];
		$line["date_mouvement"]=$d["date_valeur"];
		$line["poste"]=$d["poste"];
		$line["fitid"]=$d["fitid"];
		$line["commentaire"]=$d["commentaire"];
		$line["type"]="mouvement";

		$tier = new user_class($d["tiers"],$sql,false);
		$line["tiers"]=$tier->val("fullname");

		if ($d["montant"]<=0)
		{
			$line["credit"]=-$d["montant"];
			$line["debit"]="";
		}
		else
		{
			$line["credit"]="";
			$line["debit"]=-$d["montant"];
		}
        $line["montant"]=-$d["montant"];
        $line["pointe"]=$d["pointe"];

        $liste["data"][]=$line;
    }

// --- Liste des mouvements en attente
    $query = "SELECT * FROM ".$MyOpt["tbl"]."_mouvement WHERE status='brouillon' ORDER BY date_valeur,id";	
	$sql->Query($query);

	$tabCompte=array();
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$tabCompte[$i]=$sql->data;
	}

	foreach($tabCompte as $id=>$d)
	{
        if (($d["deb"]!=$MyOpt["uid_banque"]) && ($d["cre"]!=$MyOpt["uid_banque"]))
        {
            continue;
        }

        $v=json_decode($d["ventilation"],true);

        foreach($v as $l)
        {
            if ($l["uid"]==$MyOpt["uid_banque"])
            {

                $line=array();
                $line["id"]=0;
                $line["mouvement_id"]=$d["id"];
                $line["date_mouvement"]=$d["date_valeur"];
                $line["poste"]=$tabMvt[$d["poste"]]["description"];
                $line["fitid"]=$d["fitid"];
                $line["commentaire"]=$d["commentaire"];
                $line["type"]="temp";

                $tier = new user_class($l["uid"],$sql,false);
                $line["tiers"]=$tier->val("fullname");

                if ($l["montant"]<=0)
                {
                    $line["debit"]=$l["montant"];
                    $line["credit"]="";
                }
                else
                {
                    $line["debit"]="";
                    $line["credit"]=$l["montant"];
                }
                $line["montant"]=-$l["montant"];
                $line["pointe"]="";

                $liste["data"][]=$line;

            }
        }

    }

// ---- Rapprochement
    if ($_SERVER['REQUEST_METHOD']=="POST")
	{
		if (isset($_FILES['fichier']))
		{
			$rappro = rapprocherReleve($releve, ['solde_debut' => $soldeDebut, 'data' => $liste["data"]]);

			$result = [
				'status'         => 200,
				'solde_debut'    => $soldeDebut,
				'compte'         => $releve['compte'],
				'date_debut'     => $releve['date_debut'],
				'date_fin'       => $releve['date_fin'],
				'solde_releve'   => $releve['solde'],
				'date_releve'    => $releve['date_solde'],
				'avertissements' => $rappro['avertissements'],
				'data'           => $rappro['operations'],
			];			
		}
		
	}
	else
	{
		$result=$liste;
		$result["status"]=200;
	}

// ---- Affiche le résultat
    echo json_encode($result);






/**
 * Rapprochement bancaire : propose les correspondances entre les lignes du relevé
 * (résultat de lireOfx) et les lignes du site.
 *
 * Compatible PHP 7.1 et plus, aucune dépendance.
 *
 * Utilisation :
 *   require_once 'lire_ofx.php';
 *   require_once 'rapprochement.php';
 *   $releve = lireOfx($_FILES['fichier']['tmp_name']);
 *   $site   = [ 'solde_debut' => '…', 'solde_fin' => '…', 'operations' => [ … ] ];
 *   $rappro = rapprocherReleve($releve, $site);
 *
 * ---------------------------------------------------------------------------------------------
 * Lignes du site à envoyer
 * ---------------------------------------------------------------------------------------------
 * - toutes les lignes non pointées (pointe vide), quelle que soit leur date, y compris les
 *   temp et les factures : un chèque saisi il y a deux mois peut être encaissé ce mois-ci ;
 * - toutes les lignes P ;
 * - les lignes R dont date_mouvement est postérieure à (date_debut du relevé − jours_max),
 *   pour reconnaître les lignes bancaires déjà rapprochées et closes.
 *
 * solde_debut : somme des écritures closes (R), toutes dates confondues : l'« Ancien solde » de la
 *               page de rapprochement. Les lignes P n'y sont pas : elles sont dans le tableau et
 *               comptent dans le solde pointé tant qu'elles restent cochées.
 * solde_fin   : recopié tel quel, non utilisé ici.
 *
 * Montants du site dans le même sens que le relevé (crédit = argent qui entre).
 * Lignes dans $site['operations'] ou $site['data'] ; champs tier ou tiers, FITID ;
 * date_mouvement en AAAA-MM-JJ ou JJ/MM/AAAA. Les lignes du relevé ajoutées
 * prennent le même nom de champ tiers et le même format de date que les lignes du site.
 * Tous les champs fournis pour une ligne (id, etc.) sont conservés.
 *
 * ---------------------------------------------------------------------------------------------
 * Résultat
 * ---------------------------------------------------------------------------------------------
 *   [
 *     'solde_debut'  => '…', 'solde_fin' => '…',       // recopiés
 *     'solde_releve' => '12480.35',                   // solde du relevé (lireOfx)
 *     'date_releve'  => '2026-11-30',
 *     'solde_pointe' => '…',   // solde_debut + toutes les lignes en P (déjà pointées ou sûres)
 *     'ecart'        => '…',   // solde_releve − solde_pointe : 0 quand tout est rapproché
 *     'resume'       => ['sur' => 12, 'estime' => 3, 'nouveau' => 2, …],
 *     'operations'   => [
 *       [ …champs de la ligne du site…,
 *         'FITID'  => FITID de la ligne bancaire associée,
 *         'pointe' => 'P' si la correspondance est sûre,
 *         'status' => voir ci-dessous,
 *         'banque' => ['date', 'date_operation', 'memo', 'FITID', 'montant'] ou null ],
 *       …
 *       // puis une ligne par opération du relevé sans correspondance :
 *       [ 'date_mouvement', 'commentaire', 'FITID', 'credit', 'debit', 'montant',
 *         'type' => 'banque', 'poste' => '', 'pointe' => '', 'tier' => '',
 *         'status' => 'nouveau', 'banque' => [...] ],
 *     ],
 *     'avertissements' => [ … ],
 *   ]
 *
 * status :
 *   sur         correspondance certaine. Ligne vide → pointe = 'P' ; ligne P → reste P.
 *   estime      correspondance probable, proposée seulement : FITID rempli, pointe inchangé (vide).
 *   nouveau     opération du relevé sans correspondance sur le site (type = 'banque').
 *   non_trouve  ligne du site non pointée, absente du relevé.
 *   deja_pointe ligne P dont l'opération bancaire n'est pas dans ce relevé (pointée sur un précédent).
 *   clos        ligne R : jamais modifiée ; sert seulement à écarter sa ligne bancaire.
 *
 * Écarts de date : mesurés entre date_mouvement et la plus proche des deux dates bancaires
 * (date de passage en compte ou date d'opération).
 *
 * ---------------------------------------------------------------------------------------------
 * Règles, dans l'ordre
 * ---------------------------------------------------------------------------------------------
 * 1. Lignes P et R qui portent un FITID présent dans le relevé : liées à cette opération.
 *    Plusieurs lignes peuvent porter le même FITID (remise de chèques) : leur total est contrôlé.
 * 2. Lignes P et R sans FITID (pointages antérieurs à ce module) : même montant, date à
 *    jours_sur près ; la plus proche. Une ligne P reçoit alors le FITID, une ligne R reste intacte.
 * 3. Lignes non pointées, une pour une, même montant :
 *    - sûr si un même numéro d'au moins 5 chiffres (chèque…) figure des deux côtés, quelle que
 *      soit la date (jusqu'à jours_numero), sans autre candidat portant ce numéro ;
 *    - sûr si la date est à jours_sur près et qu'il n'y a pas d'autre candidat de même montant
 *      (à jours_max près), ou que le libellé bancaire désigne nettement cette ligne (tiers ou
 *      commentaire, par exemple « VIR DUPONT JEAN » ↔ « Dupont Jean ») ;
 *    - estimé sinon, jusqu'à jours_max d'écart.
 * 4. Une opération du relevé égale à la somme de 2 à max_groupe lignes non pointées de même
 *    sens, chacune à jours_max près (remise de chèques…) : estimé, même FITID sur chaque ligne.
 * 5. Restes : nouveau côté relevé, non_trouve côté site.
 *
 * Non traité : une ligne du site réglée en plusieurs opérations bancaires.
 */

/**
 * @param array $releve  Résultat de lireOfx()
 * @param array $site    ['solde_debut', 'solde_fin', 'operations' => [...]]
 * @param array $options jours_sur (3), jours_max (45), jours_numero (400), max_groupe (6)
 * @return array
 */
function rapprocherReleve(array $releve, array $site, array $options = []): array
{
    $options += [
        'jours_sur'    => 3,
        'jours_max'    => 45,
        'jours_numero' => 400,
        'max_groupe'   => 6,
    ];
    $avertissements = $releve['avertissements'] ?? [];

    // --- Opérations du relevé ----------------------------------------------------------------
    $banque   = [];
    $parFitid = [];
    foreach ($releve['operations'] ?? [] as $j => $b) {
        $dateOp = $b['date_operation'] ?? $b['date'];
        $banque[$j] = [
            'ligne'   => [
                'date'           => $b['date'],
                'date_operation' => $dateOp,
                'memo'           => $b['memo'],
                'fitid'          => (string) $b['fitid'],
                'montant'        => $b['montant'],
            ],
            'credit'  => $b['credit'] ?? null,
            'debit'   => $b['debit'] ?? null,
            'cts'     => rapCentimes($b['montant']),
            'jours'   => array_values(array_filter([rapJour($b['date']), rapJour($dateOp)], 'is_int')),
            'mots'    => rapMots((string) $b['memo']),
            'numeros' => rapNumeros((string) $b['memo']),
            'libre'   => true,
        ];
        $parFitid[(string) $b['fitid']] = $j;
    }

    // --- Lignes du site ----------------------------------------------------------------------
    // Noms de champs acceptés : tier ou tiers ; les lignes du relevé ajoutées
    // reprennent le nom du champ tiers et le format de date des lignes du site.
    $operationsSite = $site['operations'] ?? $site['data'] ?? [];
    $premiere   = $operationsSite ? reset($operationsSite) : [];
    $champTiers = array_key_exists('tiers', $premiere) ? 'tiers' : 'tier';
    $datesFr    = (bool) preg_match('#^\d{2}/\d{2}/\d{4}#', (string) ($premiere['date_mouvement'] ?? ''));

    $lignes = [];
    foreach ($operationsSite as $i => $op) {
        $tiers  = (string) ($op['tier'] ?? $op['tiers'] ?? '');
        $pointe = strtoupper(trim((string) ($op['pointe'] ?? '')));
        $cts    = rapCentimesLigne($op);
        $jour   = rapJour($op['date_mouvement'] ?? '');

        $op['status'] = $pointe === 'R' ? 'clos' : ($pointe === 'P' ? 'deja_pointe' : 'non_trouve');
        $op['banque'] = null;
        if ($pointe === '') {
            $op['fitid'] = '';      // une ligne non pointée n'a pas encore d'opération bancaire
        }
        if ($pointe === '' && ($cts === null || $jour === null)) {
            $avertissements[] = sprintf(
                'Ligne du site n° %d ignorée : date ou montant illisible (« %s », « %s »).',
                $i + 1, $op['date_mouvement'] ?? '', $op['montant'] ?? ''
            );
        }
        $lignes[$i] = [
            'op'       => $op,
            'pointe'   => $pointe,
            'cts'      => $cts,
            'jour'     => $jour,
            'motsTier' => rapMots($tiers),
            'motsCom'  => rapMots((string) ($op['commentaire'] ?? '')),
            'numeros'  => rapNumeros(($op['commentaire'] ?? '') . ' ' . $tiers),
            'libre'    => $pointe === '' && $cts !== null && $jour !== null,
        ];
    }

    // --- 1. Lignes P et R portant un FITID du relevé ----------------------------------------------
    $groupes = [];
    foreach (array_keys($lignes) as $i) {
        $fitid = trim((string) ($lignes[$i]['op']['fitid'] ?? ''));
        if ($lignes[$i]['pointe'] === '' || $fitid === '' || !isset($parFitid[$fitid])) {
            continue;
        }
        $j = $parFitid[$fitid];
        $lignes[$i]['op']['banque'] = $banque[$j]['ligne'];
        if ($lignes[$i]['pointe'] === 'P') {
            $lignes[$i]['op']['status'] = 'sur';
        }
        $banque[$j]['libre'] = false;
        $groupes[$j][] = $i;
    }
    foreach ($groupes as $j => $indices) {
        $total = 0;
        foreach ($indices as $i) {
            $total += (int) $lignes[$i]['cts'];
        }
        if ($total !== $banque[$j]['cts']) {
            $avertissements[] = sprintf(
                'FITID %s : lignes du site pointées pour %s, opération bancaire de %s.',
                $banque[$j]['ligne']['fitid'], rapMontant($total), $banque[$j]['ligne']['montant']
            );
        }
    }

    // --- 2. Lignes P et R sans FITID ------------------------------------------------------
    foreach (array_keys($lignes) as $i) {
        $l = $lignes[$i];
        if ($l['pointe'] === '' || trim((string) ($l['op']['fitid'] ?? '')) !== ''
            || $l['cts'] === null || $l['jour'] === null) {
            continue;
        }
        $choix = null;
        $ecartMin = PHP_INT_MAX;
        foreach ($banque as $j => $b) {
            if (!$b['libre'] || $b['cts'] !== $l['cts']) {
                continue;
            }
            $ecart = rapEcart($l['jour'], $b['jours']);
            if ($ecart <= $options['jours_sur'] && $ecart < $ecartMin) {
                $choix = $j;
                $ecartMin = $ecart;
            }
        }
        if ($choix === null) {
            continue;
        }
        $banque[$choix]['libre'] = false;
        $lignes[$i]['op']['banque'] = $banque[$choix]['ligne'];
        if ($l['pointe'] === 'P') {
            $lignes[$i]['op']['fitid']  = $banque[$choix]['ligne']['fitid'];
            $lignes[$i]['op']['status'] = 'sur';
        }
    }

    // --- 3. Lignes non pointées, une pour une ---------------------------------------------------
    $paires = [];
    $parLigne = [];
    $parOperation = [];
    foreach ($lignes as $i => $l) {
        if (!$l['libre']) {
            continue;
        }
        foreach ($banque as $j => $b) {
            if (!$b['libre'] || $b['cts'] !== $l['cts'] || !$b['jours']) {
                continue;
            }
            $ecart  = rapEcart($l['jour'], $b['jours']);
            $numero = (bool) array_intersect($l['numeros'], $b['numeros']);
            if ($ecart > $options['jours_max'] && !($numero && $ecart <= $options['jours_numero'])) {
                continue;
            }
            $sim = max(
                rapRecouvrement($l['motsTier'], $b['mots']),
                0.6 * rapRecouvrement($l['motsCom'], $b['mots'])
            );
            $k = count($paires);
            $paires[$k] = [
                'i' => $i, 'j' => $j, 'ecart' => $ecart, 'sim' => $sim, 'numero' => $numero,
                'score' => ($numero ? 2 : 0) + $sim + 1 - min($ecart, $options['jours_max']) / $options['jours_max'],
            ];
            $parLigne[$i][] = $k;
            $parOperation[$j][] = $k;
        }
    }
    $ordre = array_keys($paires);
    usort($ordre, function ($a, $b) use ($paires) {
        return [$paires[$b]['score'], $paires[$a]['ecart'], $a] <=> [$paires[$a]['score'], $paires[$b]['ecart'], $b];
    });

    foreach ($ordre as $k) {
        $p = $paires[$k];
        if (!$lignes[$p['i']]['libre'] || !$banque[$p['j']]['libre']) {
            continue;
        }
        // Concurrents encore disponibles : même ligne du site ou même opération bancaire.
        $concurrents = 0;
        $simConcurrente = 0.0;
        $numeroConcurrent = false;
        foreach (array_unique(array_merge($parLigne[$p['i']], $parOperation[$p['j']])) as $c) {
            $q = $paires[$c];
            if ($c === $k || !$lignes[$q['i']]['libre'] || !$banque[$q['j']]['libre']) {
                continue;
            }
            $concurrents++;
            $simConcurrente = max($simConcurrente, $q['sim']);
            $numeroConcurrent = $numeroConcurrent || $q['numero'];
        }
        $libelleNet = $p['sim'] >= 0.5 && $p['sim'] - $simConcurrente >= 0.3;
        $sur = ($p['numero'] && !$numeroConcurrent)
            || ($p['ecart'] <= $options['jours_sur'] && ($concurrents === 0 || $libelleNet));

        rapLier($lignes[$p['i']], $banque[$p['j']], $sur ? 'sur' : 'estime');
    }

    // --- 4. Une opération bancaire pour plusieurs lignes du site ----------------------------
    foreach ($banque as $j => $b) {
        if (!$b['libre'] || !$b['cts'] || !$b['jours']) {
            continue;
        }
        $candidats = [];
        foreach ($lignes as $i => $l) {
            if (!$l['libre'] || !$l['cts'] || ($l['cts'] > 0) !== ($b['cts'] > 0)
                || abs($l['cts']) >= abs($b['cts'])) {
                continue;
            }
            $ecart = rapEcart($l['jour'], $b['jours']);
            if ($ecart <= $options['jours_max']) {
                $candidats[] = ['i' => $i, 'cts' => abs($l['cts']), 'ecart' => $ecart];
            }
        }
        if (count($candidats) < 2) {
            continue;
        }
        usort($candidats, function ($a, $b) {
            return $a['ecart'] <=> $b['ecart'];
        });
        $groupe = rapChercherGroupe(array_slice($candidats, 0, 20), abs($b['cts']), $options['max_groupe']);
        if ($groupe === null) {
            continue;
        }
        foreach ($groupe as $i) {
            rapLier($lignes[$i], $banque[$j], 'estime');
        }
    }

    // --- 5. Résultat ------------------------------------------------------------------------
    $operations = [];
    $totalPointe = 0;
    foreach ($lignes as $l) {
        if (strtoupper((string) ($l['op']['pointe'] ?? '')) === 'P' && $l['cts'] !== null) {
            $totalPointe += $l['cts'];
        }
        $operations[] = $l['op'];
    }
    foreach ($banque as $b) {
        if (!$b['libre']) {
            continue;
        }
        $debit = $b['cts'] !== null && $b['cts'] < 0;
        $date  = $b['ligne']['date_operation'];
        if ($datesFr && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            $date = $m[3] . '/' . $m[2] . '/' . $m[1];
        }
        $operations[] = [
            'date_mouvement' => $date,
            'commentaire'    => $b['ligne']['memo'],
            'fitid'          => $b['ligne']['fitid'],
            'credit'         => $b['credit'] ?? ($debit ? '0.00' : $b['ligne']['montant']),
            'debit'          => $b['debit'] ?? ($debit ? ltrim($b['ligne']['montant'], '-') : '0.00'),
            'montant'        => $b['ligne']['montant'],
            'type'           => 'banque',
            'poste'          => '',
            'pointe'         => '',
            $champTiers      => '',
            'status'         => 'nouveau',
            'banque'         => $b['ligne'],
        ];
    }

    $resume = array_fill_keys(['sur', 'estime', 'nouveau', 'non_trouve', 'deja_pointe', 'clos'], 0);
    foreach ($operations as $op) {
        $resume[$op['status']]++;
    }

    $soldeDebut  = rapCentimes($site['solde_debut'] ?? null);
    $soldeReleve = rapCentimes($releve['solde'] ?? null);
    $soldePointe = $soldeDebut === null ? null : $soldeDebut + $totalPointe;

    return [
        'solde_debut'    => $site['solde_debut'] ?? null,
        'solde_fin'      => $site['solde_fin'] ?? null,
        'solde_releve'   => $releve['solde'] ?? null,
        'date_releve'    => $releve['date_solde'] ?? null,
        'solde_pointe'   => $soldePointe === null ? null : rapMontant($soldePointe),
        'ecart'          => ($soldePointe === null || $soldeReleve === null) ? null : rapMontant($soldeReleve - $soldePointe),
        'resume'         => $resume,
        'operations'     => $operations,
        'avertissements' => $avertissements,
    ];
}

/** Associe une ligne du site libre à une opération bancaire. */
function rapLier(array &$ligne, array &$operation, string $status)
{
    $ligne['op']['fitid']  = $operation['ligne']['fitid'];
    $ligne['op']['banque'] = $operation['ligne'];
    $ligne['op']['status'] = $status;
    if ($status === 'sur') {
        $ligne['op']['pointe'] = 'P';
    }
    $ligne['libre'] = false;
    $operation['libre'] = false;
}

/**
 * Sous-ensemble de 2 à $max candidats dont la somme vaut $cible (centimes, valeurs positives).
 * Parmi les solutions, garde celle dont les dates sont les plus proches. Recherche bornée.
 */
function rapChercherGroupe(array $candidats, int $cible, int $max): ?array
{
    usort($candidats, function ($a, $b) {
        return $b['cts'] <=> $a['cts'];
    });
    $n = count($candidats);
    $reste = array_fill(0, $n + 1, 0);
    for ($k = $n - 1; $k >= 0; $k--) {
        $reste[$k] = $reste[$k + 1] + $candidats[$k]['cts'];
    }

    $meilleur = null;
    $meilleurCout = PHP_INT_MAX;
    $noeuds = 0;
    $chercher = function ($k, $somme, array $choisis, $cout) use (&$chercher, &$meilleur, &$meilleurCout, &$noeuds, $candidats, $reste, $cible, $max, $n) {
        if (++$noeuds > 200000) {
            return;
        }
        if ($somme === $cible) {
            if (count($choisis) >= 2 && $cout < $meilleurCout) {
                $meilleur = $choisis;
                $meilleurCout = $cout;
            }
            return;
        }
        if ($k >= $n || count($choisis) >= $max || $somme + $reste[$k] < $cible) {
            return;
        }
        if ($somme + $candidats[$k]['cts'] <= $cible) {
            $chercher($k + 1, $somme + $candidats[$k]['cts'],
                array_merge($choisis, [$candidats[$k]['i']]), $cout + $candidats[$k]['ecart']);
        }
        $chercher($k + 1, $somme, $choisis, $cout);
    };
    $chercher(0, 0, [], 0);
    return $meilleur;
}

/** Montant d'une ligne du site en centimes : montant, sinon credit − debit. */
function rapCentimesLigne(array $op): ?int
{
    $montant = rapCentimes($op['montant'] ?? null);
    if ($montant !== null) {
        return $montant;
    }
    $credit = rapCentimes($op['credit'] ?? null);
    $debit  = rapCentimes($op['debit'] ?? null);
    if ($credit === null && $debit === null) {
        return null;
    }
    return (int) $credit - (int) $debit;
}

/** « -1234.50 », « 1 234,5 », 12.5, 150… → centimes, ou null. */
function rapCentimes($valeur): ?int
{
    if ($valeur === null || $valeur === '') {
        return null;
    }
    if (is_int($valeur)) {
        return $valeur * 100;
    }
    if (is_float($valeur)) {
        return (int) round($valeur * 100);
    }
    $v = str_replace([' ', "\xC2\xA0", "\t"], '', trim((string) $valeur));
    if (strpos($v, ',') !== false) {
        $v = str_replace(['.', ','], ['', '.'], $v);
    }
    if (!preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $v, $m) || ($m[2] === '' && ($m[3] ?? '') === '')) {
        return null;
    }
    $decimales = str_pad($m[3] ?? '', 3, '0');
    $cts = (int) $m[2] * 100 + (int) substr($decimales, 0, 2) + ((int) $decimales[2] >= 5 ? 1 : 0);
    return $m[1] === '-' ? -$cts : $cts;
}

function rapMontant(int $cts): string
{
    $a = abs($cts);
    return ($cts < 0 ? '-' : '') . intdiv($a, 100) . '.' . str_pad((string) ($a % 100), 2, '0', STR_PAD_LEFT);
}

/** AAAA-MM-JJ[…] ou JJ/MM/AAAA → numéro de jour, ou null. */
function rapJour($date): ?int
{
    $date = trim((string) $date);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m)) {
        $annee = (int) $m[1]; $mois = (int) $m[2]; $jour = (int) $m[3];
    } elseif (preg_match('#^(\d{2})/(\d{2})/(\d{4})#', $date, $m)) {
        $annee = (int) $m[3]; $mois = (int) $m[2]; $jour = (int) $m[1];
    } else {
        return null;
    }
    if (!checkdate($mois, $jour, $annee)) {
        return null;
    }
    return intdiv(gmmktime(0, 0, 0, $mois, $jour, $annee), 86400);
}

/** Écart en jours avec la plus proche des dates bancaires. */
function rapEcart(int $jour, array $joursBanque): int
{
    $ecart = PHP_INT_MAX;
    foreach ($joursBanque as $j) {
        $ecart = min($ecart, abs($jour - $j));
    }
    return $ecart;
}

/** Majuscules sans accents, ponctuation remplacée par des espaces. */
function rapNormaliser(string $texte): string
{
    static $accents = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Á' => 'A',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'Î' => 'I', 'Ï' => 'I', 'Í' => 'I',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'Ô' => 'O', 'Ö' => 'O', 'Ó' => 'O',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ú' => 'U',
        'ç' => 'c', 'Ç' => 'C', 'ÿ' => 'y', 'ñ' => 'n', 'Ñ' => 'N',
        'œ' => 'oe', 'Œ' => 'OE', 'æ' => 'ae', 'Æ' => 'AE',
    ];
    return strtoupper(preg_replace('/[^A-Za-z0-9]+/', ' ', strtr($texte, $accents)));
}

/** Mots significatifs : 3 lettres au moins, hors vocabulaire bancaire courant. */
function rapMots(string $texte): array
{
    static $ignores = [
        'VIR', 'VIREMENT', 'VIRT', 'SEPA', 'RECU', 'EMIS', 'INST', 'PRLV', 'PRELEVEMENT', 'PRELEV',
        'CARTE', 'PAIEMENT', 'PAIE', 'CHQ', 'CHEQUE', 'CHEQUES', 'REMISE', 'REM', 'RETRAIT', 'DAB',
        'FRAIS', 'COMMISSION', 'COMMISSIONS', 'REF', 'MOTIF', 'DATE', 'FACTURE', 'FACT', 'FAC',
        'DES', 'LES', 'AUX', 'POUR', 'PAR', 'SUR', 'AVEC', 'MME', 'MLLE', 'MONSIEUR', 'MADAME',
        'NUM', 'EUR', 'EUROS', 'COMPTE', 'CPT', 'ECH', 'ECHEANCE', 'ORDRE', 'DONNEUR', 'BENEF',
        'BENEFICIAIRE', 'MANDAT', 'ICS', 'RUM',
    ];
    $mots = [];
    foreach (explode(' ', rapNormaliser($texte)) as $mot) {
        if (strlen($mot) >= 3 && !ctype_digit($mot) && !in_array($mot, $ignores, true)) {
            $mots[$mot] = true;
        }
    }
    return array_keys($mots);
}

/** Numéros d'au moins 5 chiffres (chèque, facture…), sans les zéros de tête. */
function rapNumeros(string $texte): array
{
    preg_match_all('/\d{5,}/', $texte, $m);
    $numeros = [];
    foreach ($m[0] as $n) {
        $numeros[ltrim($n, '0')] = true;
    }
    unset($numeros['']);
    return array_map('strval', array_keys($numeros));
}

/**
 * Part des mots de $site retrouvés dans $banque : mot identique, ou dernier mot du libellé
 * bancaire (4 lettres au moins) qui commence un mot du site, car la banque coupe ses libellés.
 * « MARTIN » ne reconnaît donc pas « MARTINEZ ».
 */
function rapRecouvrement(array $site, array $banque): float
{
    if (!$site || !$banque) {
        return 0.0;
    }
    $dernier = end($banque);
    $trouves = 0;
    foreach ($site as $a) {
        if (in_array($a, $banque, true) || (strlen($dernier) >= 4 && strpos($a, $dernier) === 0)) {
            $trouves++;
        }
    }
    return $trouves / count($site);
}









/**
 * Lecture d'un relevé bancaire au format OFX (export « Money 2003 » des banques),
 * pour le rapprochement bancaire.
 *
 * - OFX 1.x en SGML (balises de valeur non fermées) et OFX 2.x en XML.
 * - Fichiers en Windows-1252 convertis en UTF-8.
 * - Aucune dépendance : mbstring ou iconv suffit.
 * - Compatible PHP 7.1 et plus.
 *
 * Utilisation :
 *   require_once 'lire_ofx.php';
 *   $releve = lireOfx($_FILES['fichier']['tmp_name']);
 *
 * Résultat :
 *   [
 *     'compte'     => '00012345601',   // ACCTID : à comparer au compte qu'on rapproche
 *     'date_debut' => '2026-11-01',    // période couverte par le fichier
 *     'date_fin'   => '2026-11-30',
 *     'solde'      => '12480.35',      // solde final du relevé (LEDGERBAL), ou null
 *     'date_solde' => '2026-11-30',
 *     'operations' => [
 *       [
 *         'date'           => '2026-11-03',  // date de comptabilisation par la banque (DTPOSTED)
 *         'date_operation' => '2026-11-02',  // date de l'opération (DTUSER), sinon = date
 *         'memo'           => 'PAIEMENT CB 0211 STATION TOTAL CARTE 4974XXXXXXXX1234',
 *         'FITID'          => '2026110300001',
 *         'credit'         => '0.00',
 *         'debit'          => '45.00',
 *         'montant'        => '-45.00',      // négatif = débit
 *       ],
 *     ],
 *     'avertissements' => [],      // opérations écartées, clés calculées, solde absent…
 *   ]
 *
 * Les deux dates :
 * - date : celle du relevé, sur laquelle repose le solde. À utiliser pour dire « pointé au
 *   relevé du … » et pour arrêter un rapprochement à une date donnée.
 * - date_operation : celle où l'opération a eu lieu (achat par carte, par exemple), souvent
 *   la plus proche de la date de l'écriture du club. À utiliser pour chercher les correspondances.
 *   Quand la banque ne la fournit pas, elle vaut date.
 *
 * memo : NAME et MEMO de l'OFX réunis, quel que soit le réglage « Tiers » de l'export.
 *
 * FITID : l'identifiant de la banque quand il est présent et unique dans le fichier, sinon
 * « H: » + empreinte du compte, de la date, du montant et du rang de l'opération parmi celles
 * de même date et même montant. Toujours rempli : un index unique (compte, FITID) suffit pour
 * ne jamais importer deux fois la même opération. Avec $ignorerFitid = true, la clé calculée
 * est toujours utilisée (si la banque change ses FITID d'un téléchargement à l'autre).
 *
 * Montants : chaînes avec point décimal, à enregistrer tels quels dans des colonnes
 * DECIMAL(12,2), sans passer par des nombres à virgule flottante.
 *
 * En ligne de commande, affiche le résultat en JSON (pratique pour comparer deux exports) :
 *   php lire_ofx.php releve.ofx [compte] [--sans-fitid]
 */

/**
 * @param string      $fichier       Chemin du fichier .ofx (par exemple $_FILES['fichier']['tmp_name'])
 * @param string|null $compte        Numéro de compte (ACCTID) à lire si le fichier en contient plusieurs
 * @param bool        $ignorerFitid  true pour ne pas se fier aux FITID de la banque
 * @return array
 * @throws InvalidArgumentException fichier illisible, pas un relevé OFX, compte absent ou à préciser
 */
function lireOfx(string $fichier, ?string $compte = null, bool $ignorerFitid = false): array
{
    if (!is_file($fichier) || !is_readable($fichier)) {
        throw new InvalidArgumentException('Fichier OFX introuvable ou illisible.');
    }
    $contenu = ofxVersUtf8((string) file_get_contents($fichier));

    $debut = stripos($contenu, '<OFX>');
    if ($debut === false) {
        throw new InvalidArgumentException("Ce fichier n'est pas un relevé OFX : balise <OFX> introuvable.");
    }

    // Un bloc par compte : relevé bancaire (STMTRS) ou relevé de carte (CCSTMTRS).
    if (!preg_match_all('#<(STMTRS|CCSTMTRS)>(.*?)</\1>#is', substr($contenu, $debut), $blocs, PREG_SET_ORDER)) {
        throw new InvalidArgumentException('Fichier OFX invalide : aucun relevé de compte trouvé.');
    }

    $releves = [];
    foreach ($blocs as $bloc) {
        $releves[] = ofxLireReleve($bloc[2], strtoupper($bloc[1]) === 'CCSTMTRS', $ignorerFitid);
    }

    if ($compte !== null) {
        $releves = array_values(array_filter($releves, function ($r) use ($compte) {
            return strcasecmp(ofxNumero($r['compte']), ofxNumero($compte)) === 0;
        }));
        if (!$releves) {
            throw new InvalidArgumentException("Le compte $compte n'est pas dans ce fichier OFX.");
        }
    }
    if (count($releves) > 1) {
        throw new InvalidArgumentException(
            'Ce fichier OFX contient plusieurs comptes (' . implode(', ', array_column($releves, 'compte'))
            . ') : préciser lequel importer.'
        );
    }
    return $releves[0];
}

function ofxLireReleve(string $bloc, bool $carte, bool $ignorerFitid): array
{
    $compte = ofxBloc($bloc, $carte ? 'CCACCTFROM' : 'BANKACCTFROM');
    $liste  = ofxBloc($bloc, 'BANKTRANLIST');
    $solde  = ofxBloc($bloc, 'LEDGERBAL');     // et non AVAILBAL (solde disponible)

    $releve = [
        'compte'         => ofxValeur($compte, 'ACCTID'),
        'date_debut'     => ofxDate(ofxValeur($liste, 'DTSTART')),
        'date_fin'       => ofxDate(ofxValeur($liste, 'DTEND')),
        'solde'          => ofxMontant(ofxValeur($solde, 'BALAMT')),
        'date_solde'     => ofxDate(ofxValeur($solde, 'DTASOF')),
        'operations'     => [],
        'avertissements' => [],
    ];
    if ($releve['solde'] === null) {
        $releve['avertissements'][] = 'Solde final absent du fichier (LEDGERBAL).';
    }

    preg_match_all('#<STMTTRN>(.*?)</STMTTRN>#is', $liste, $trns);

    $lues = [];
    foreach ($trns[1] as $i => $trn) {
        $v       = ofxValeurs($trn);
        $date    = ofxDate($v['DTPOSTED'] ?? '');
        $montant = ofxMontant($v['TRNAMT'] ?? '');
        if ($date === null || $montant === null) {
            $releve['avertissements'][] = sprintf(
                'Opération n° %d écartée : date ou montant illisible (DTPOSTED « %s », TRNAMT « %s »).',
                $i + 1, $v['DTPOSTED'] ?? '', $v['TRNAMT'] ?? ''
            );
            continue;
        }
        $lues[] = [
            'date'           => $date,
            'date_operation' => ofxDate($v['DTUSER'] ?? '') ?? $date,
            'memo'           => ofxLibelle($v['NAME'] ?? '', $v['MEMO'] ?? ''),   // NAME y compris <PAYEE><NAME>
            'fitid'          => $v['FITID'] ?? '',
            'montant'        => $montant,
        ];
    }

    // FITID présents plusieurs fois dans le fichier : inutilisables comme clé.
    $nbFitid = array_count_values(array_filter(array_column($lues, 'fitid'), 'strlen'));

    $rangs = [];
    $nbCalcules = 0;
    foreach ($lues as $op) {
        $base = $op['date'] . '|' . $op['montant'];
        $rang = $rangs[$base] = ($rangs[$base] ?? -1) + 1;
        if (!$ignorerFitid && $op['fitid'] !== '' && $nbFitid[$op['fitid']] === 1) {
            $fitid = $op['fitid'];
        } else {
            $fitid = 'H:' . sha1($releve['compte'] . '|' . $base . '|' . $rang);
            $nbCalcules++;
        }
        $debit = strpos($op['montant'], '-') === 0;
        $releve['operations'][] = [
            'date'           => $op['date'],
            'date_operation' => $op['date_operation'],
            'memo'           => $op['memo'],
            'fitid'          => $fitid,
            'credit'         => $debit ? '0.00' : $op['montant'],
            'debit'          => $debit ? substr($op['montant'], 1) : '0.00',
            'montant'        => $op['montant'],
        ];
    }

    if ($nbCalcules > 0 && !$ignorerFitid) {
        $releve['avertissements'][] = sprintf(
            '%d opération(s) sans FITID unique : clé calculée à partir de la date, du montant et du rang.',
            $nbCalcules
        );
    }
    return $releve;
}

/** Contenu d'un agrégat <TAG>…</TAG> (premier trouvé), ou chaîne vide. */
function ofxBloc(string $texte, string $tag): string
{
    return preg_match('#<' . $tag . '>(.*?)</' . $tag . '>#is', $texte, $m) ? $m[1] : '';
}

/** Valeur du premier élément <TAG> (fermé ou non), ou chaîne vide. */
function ofxValeur(string $texte, string $tag): string
{
    return preg_match('#<' . $tag . '>([^<\r\n]*)#i', $texte, $m) ? ofxTexte($m[1]) : '';
}

/** Toutes les valeurs d'un bloc : [TAG => première valeur non vide]. */
function ofxValeurs(string $texte): array
{
    $valeurs = [];
    if (preg_match_all('#<([A-Z0-9.]+)>([^<\r\n]*)#i', $texte, $m, PREG_SET_ORDER)) {
        foreach ($m as $element) {
            $tag = strtoupper($element[1]);
            $val = ofxTexte($element[2]);
            if ($val !== '' && !isset($valeurs[$tag])) {
                $valeurs[$tag] = $val;
            }
        }
    }
    return $valeurs;
}

function ofxTexte(string $s): string
{
    return trim(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/** Numéro de compte sans espaces ni ponctuation, pour comparer. */
function ofxNumero(string $numero): string
{
    return preg_replace('/[^0-9A-Z]/i', '', $numero);
}

/** AAAAMMJJ[HHMMSS[.XXX][[±h:TZ]]] → AAAA-MM-JJ, ou null. */
function ofxDate(string $valeur): ?string
{
    if (!preg_match('/^(\d{4})(\d{2})(\d{2})/', trim($valeur), $m)) {
        return null;
    }
    if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return $m[1] . '-' . $m[2] . '-' . $m[3];
}

/** « -1234.5 », « -1 234,50 », « +12 »… → « -1234.50 », ou null si illisible. */
function ofxMontant(string $valeur): ?string
{
    $v = str_replace([' ', "\xC2\xA0", "\t"], '', trim($valeur));
    if (strpos($v, ',') !== false) {
        // Virgule décimale (certaines banques) ; un point éventuel est alors un séparateur de milliers.
        $v = str_replace(['.', ','], ['', '.'], $v);
    }
    if (!preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $v, $m)) {
        return null;
    }
    $entier    = $m[2];
    $decimales = $m[3] ?? '';
    if ($entier === '' && $decimales === '') {
        return null;
    }
    $entier = ltrim($entier, '0');
    if ($entier === '') {
        $entier = '0';
    }
    $decimales = str_pad($decimales, 2, '0');
    if (strlen($decimales) > 2) {
        $decimales = substr($decimales, 0, 2) . rtrim(substr($decimales, 2), '0');
    }
    $nul = ($entier === '0' && trim($decimales, '0') === '');
    return ($m[1] === '-' && !$nul ? '-' : '') . $entier . '.' . $decimales;
}

/** Réunit NAME (souvent limité à 32 caractères) et MEMO sans répéter le texte. */
function ofxLibelle(string $name, string $memo): string
{
    $name = ofxEspaces($name);
    $memo = ofxEspaces($memo);
    if ($memo === '' || strcasecmp($memo, $name) === 0) {
        return $name;
    }
    if ($name === '') {
        return $memo;
    }
    if (stripos($memo, $name) === 0) {
        return $memo;          // MEMO reprend NAME en entier
    }
    if (stripos($name, $memo) !== false) {
        return $name;          // MEMO déjà contenu dans NAME
    }
    return $name . ' ' . $memo;
}

function ofxEspaces(string $s): string
{
    return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s));
}

function ofxVersUtf8(string $contenu): string
{
    if (strncmp($contenu, "\xEF\xBB\xBF", 3) === 0) {
        $contenu = substr($contenu, 3);    // BOM UTF-8
    }
    // Un fichier déjà valide en UTF-8 (ou en ASCII pur) est gardé tel quel,
    // même si l'en-tête annonce CHARSET:1252.
    $utf8 = function_exists('mb_check_encoding')
        ? mb_check_encoding($contenu, 'UTF-8')
        : preg_match('//u', $contenu) === 1;
    if ($utf8) {
        return $contenu;
    }
    if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
    }
    return iconv('Windows-1252', 'UTF-8//IGNORE', $contenu);
}

// Ligne de commande : php lire_ofx.php releve.ofx [compte] [--sans-fitid]
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $options   = array_filter(array_slice($argv, 1), function ($a) { return strpos($a, '--') === 0; });
    $arguments = array_values(array_diff(array_slice($argv, 1), $options));
    if (!isset($arguments[0])) {
        fwrite(STDERR, "Usage : php lire_ofx.php releve.ofx [compte] [--sans-fitid]\n");
        exit(1);
    }
    try {
        $releve = lireOfx($arguments[0], $arguments[1] ?? null, in_array('--sans-fitid', $options, true));
        echo json_encode($releve, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
    } catch (InvalidArgumentException $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
}
