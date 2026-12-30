<?php

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
	if (!GetDroit("comptabilite.resultat.read"))
	{ ApiForbiden("","comptabilite.resultat.read"); }
  

// ---- Paramètres
    $data=checkVar("data","array");
    $dte=checkVar("dte","numeric");

    $result=array("status"=>500,"data"=>array());

// ---- Récupére les données
	$query = "SELECT num.description, num.type, cpt.compte, SUM(cpt.montant) AS total FROM ".PREFIX_TBL."_compte AS cpt ";
	$query.= "LEFT JOIN ".PREFIX_TBL."_numcompte AS num ON num.numcpt=cpt.compte ";
	$query.= "WHERE uid=".$MyOpt["uid_club"]." AND date_valeur>='".$sql->Esc($dte)."-01-01' AND date_valeur<'".$sql->Esc(($dte+1)."-01-01")."' GROUP BY compte ORDER BY compte";

	$sql->Query($query);
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);

		$result["data"][$i]=array(
            "compte"=>$sql->data["compte"],
            "type"=>$sql->data["type"],
            "description"=>$sql->data["description"],
            "total"=>$sql->data["total"],
        );
	}

    $result["status"]= 200;
// ---- Affiche le résultat
    echo json_encode($result);
