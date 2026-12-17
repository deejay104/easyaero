<?php
    require_once (APP_ROOT."/class/user.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { header("HTTP/1.0 401 Unauthorized"); exit; }

// ---- Permissions d'accès
    if (!GetDroit("AccesComptaMouvements")) { FatalError("Accès non autorisé (AccesComptaMouvements)"); }

// ---- Paramètres
    $data=checkVar("data","array");
    $dte=checkVar("dte","numeric");

    $result=array("status"=>500,"data"=>array());


// ---- Récupére les données

/*
{
  "status": 200,
  "date_arrete": "17/12/2026",
  "provisoire": true,
  "rubriques": [
    { "code": "immobilisation",    "libelle": "Immobilisations",             "cote": "actif",  "section": "Immobilisations", "ordre": 10 },
    { "code": "stock",             "libelle": "Stocks",                      "cote": "actif",  "section": "Stocks",          "ordre": 20 },
    { "code": "creance",           "libelle": "Créances",                    "cote": "actif",  "section": "Créances",        "ordre": 30 },
    { "code": "disponibilite",     "libelle": "Disponibilités",              "cote": "actif",  "section": "Disponibilités",  "ordre": 40 },
    { "code": "fonds_associatifs", "libelle": "Fonds associatifs",           "cote": "passif", "section": "Fonds propres",   "ordre": 50 },
    { "code": "reserve",           "libelle": "Réserves",                    "cote": "passif", "section": "Fonds propres",   "ordre": 51 },
    { "code": "report",            "libelle": "Report à nouveau",            "cote": "passif", "section": "Fonds propres",   "ordre": 52 },
    { "code": "resultat",          "libelle": "Résultat de l'exercice",      "cote": "passif", "section": "Fonds propres",   "ordre": 53 },
    { "code": "provision",         "libelle": "Provisions",                  "cote": "passif", "section": "Provisions",      "ordre": 60 },
    { "code": "emprunt",           "libelle": "Emprunts",                    "cote": "passif", "section": "Dettes",          "ordre": 70 },
    { "code": "dette",             "libelle": "Autres dettes",               "cote": "passif", "section": "Dettes",          "ordre": 71 },
    { "code": "produit_avance",    "libelle": "Produits constatés d'avance", "cote": "passif", "section": "Dettes",          "ordre": 72 },
    { "code": "tiers",             "libelle": "Selon le solde",              "cote": "signe",  "section": "",                "ordre": 90 }
  ],
  "data": [
    { "id": 45,  "libelle": "F-GKQA · Robin DR400-120",  "rubrique": "immobilisation", "solde": "-32600.00", "brut": "85000.00", "amortissements": "52400.00" },
    { "id": 46,  "libelle": "F-HBXY · Robin DR400-140B", "rubrique": "immobilisation", "solde": "-88500.00", "brut": "120000.00", "amortissements": "31500.00" },
    { "id": 1,   "libelle": "BANQUE", "detail": "Compte courant", "rubrique": "disponibilite", "solde": "-24418.39" },
    { "id": 3,   "libelle": "LIVRET", "detail": "Épargne",        "rubrique": "disponibilite", "solde": "-25210.00" },
    { "id": 9,   "libelle": "CAISSE", "rubrique": "",              "solde": "-120.00" },
    { "id": 60,  "libelle": "FONDS ASSOCIATIFS", "rubrique": "fonds_associatifs", "solde": "85000.00" },
    { "id": 2,   "libelle": "CLUB", "detail": "Résultats des exercices précédents", "rubrique": "report", "solde": "22812.74", "resultat": "7747.54" },
    { "id": 50,  "libelle": "EMPRUNT F-HBXY", "detail": "Capital restant dû", "rubrique": "emprunt", "solde": "48600.00" },
    { "id": 8,   "libelle": "BAPTÊME", "detail": "Bons vendus, pas encore volés", "rubrique": "produit_avance", "solde": "2160.00" },
    { "id": 101, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "-1020.50" },
    { "id": 102, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "-612.80" },
    { "id": 103, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "-212.00" },
    { "id": 113, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "6150.00" },
    { "id": 114, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "4230.60" },
    { "id": 115, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "2700.00" },
    { "id": 116, "libelle": "", "rubrique": "tiers", "groupe": "membres", "solde": "1300.00" },
    { "id": 701, "libelle": "Atelier de maintenance", "rubrique": "tiers", "groupe": "fournisseurs", "solde": "-1500.00" },
    { "id": 702, "libelle": "Fournisseur carburant",  "rubrique": "tiers", "groupe": "fournisseurs", "solde": "840.35" },
    { "id": 703, "libelle": "Loueur du hangar",       "rubrique": "tiers", "groupe": "fournisseurs", "solde": "400.00" }
  ]
}
*/

    $result["rubriques"]=RUBRIQUES_BILAN;

	$query = "SELECT SUM(cpt.montant) AS solde FROM ".$MyOpt["tbl"]."_compte AS cpt WHERE uid=".$MyOpt["uid_club"]." AND date_valeur>='".$dte."-01-01' AND date_valeur<'".($dte+1)."-01-01'";
    $resClub=$sql->QueryRow($query);
    
	$query = "SELECT cpt.uid AS id,usr.prenom,usr.nom,usr.rubrique, usr.virtuel, SUM(cpt.montant) AS solde FROM ".$MyOpt["tbl"]."_compte AS cpt ";
	$query.= "LEFT JOIN ".$MyOpt["tbl"]."_utilisateurs AS usr ON usr.idcpt=cpt.uid ";
	$query.= "WHERE date_valeur<'".($dte+1)."-01-01' GROUP BY cpt.uid ORDER BY cpt.uid";

    $sql->Query($query);
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);

        if ($sql->data["virtuel"]=="non")
        {
            $result["data"][$i]=array(
                "id"=>$sql->data["id"],
                "libelle"=>"",
                "rubrique"=>$sql->data["rubrique"],
                "solde"=>$sql->data["solde"],
                "groupe"=>"membres",
            );            
        }
        else
        {
            $result["data"][$i]=array(
                "id"=>$sql->data["id"],
                "libelle"=>ucwords($sql->data["nom"]),
                "rubrique"=>$sql->data["rubrique"],
                "solde"=>$sql->data["solde"],
            );  
            
            if($sql->data["id"]==$MyOpt["uid_club"])
            {
                $result["data"][$i]["resultat"]=$resClub["solde"];
            }
        }

	}


    $result["status"]= 200;
    $result["date_arrete"]= now();
    $result["provisoire"]= true;


// ---- Affiche le résultat
    echo json_encode($result);
