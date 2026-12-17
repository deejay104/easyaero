<?php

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
	$query = "SELECT num.description, num.type, cpt.compte, SUM(cpt.montant) AS total FROM ".$MyOpt["tbl"]."_compte AS cpt ";
	$query.= "LEFT JOIN ".$MyOpt["tbl"]."_numcompte AS num ON num.numcpt=cpt.compte ";
	$query.= "WHERE uid=".$MyOpt["uid_club"]." AND date_valeur>='".$dte."-01-01' AND date_valeur<'".($dte+1)."-01-01' GROUP BY compte ORDER BY compte";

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
