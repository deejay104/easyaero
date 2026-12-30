<?php
    require_once (APP_ROOT."/class/user.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("comptabilite.module.access")) 
    { ApiForbiden("Forbidden access","comptabilite.module.access");  }

// ---- Paramètres
    $tier=checkVar("tier","varchar",1);

// ---- Pointe les mouvements
    $result=array("status"=>500,"data"=>array());

    $result["tier"]=$tier;

    $query = "SELECT * FROM ".PREFIX_TBL."_poste WHERE actif='oui' ".(($tier=="B") ? " AND (debiteur='B' OR crediteur='B') " : "")." ORDER BY ordre,description";	
	$sql->Query($query);

	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$result["data"][]=array(
            "id"=>$sql->data["id"],
            "name"=>$sql->data["description"].((($sql->data["debiteur"]=="0") || ($sql->data["crediteur"]=="0")) ? "" : " (sans tiers)"),
            "crediteur"=>$sql->data["crediteur"],
            "debiteur"=>$sql->data["debiteur"],
            "montant"=>$sql->data["montant"],
        );
	}

    $result["status"]=200;

    echo json_encode($result);
