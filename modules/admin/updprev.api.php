<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("AccesConfigPrevisions")) 
    { ApiForbiden("Forbidden access","AccesConfigPrevisions");  }

// ---- Vérifie les paramètres
	$mois=checkVar("mois","numeric");
	$dte=checkVar("dte","numeric");
	$ress=checkVar("ress","numeric");
	$var=checkVar("var","numeric");

	if (($mois<1) || ($mois>12))
	{
		ApiBadRequest("Bad Request","mois is not a valid month");
	}
	if ($dte==0)
	{
		ApiBadRequest("Bad Request","dte is not a year");
	}
	if ($ress==0)
	{
		ApiBadRequest("Bad Request","invalid ressource");
	}

	
// ---- Update la valeur
	$sql->show=false;

	$q="SELECT id FROM ".$MyOpt["tbl"]."_prevision WHERE annee='".$dte."' AND mois='".$mois."' AND avion='".$ress."'";
	$res=$sql->QueryRow($q);

	$r="NOK";

	if ((isset($res["id"])) && ($res["id"]>0))
	{
		$r=$sql->EditPrep("prevision",$MyOpt["tbl"]."_prevision",$res["id"],array("heures"=>$var));
	}
	else
	{
		$r=$sql->EditPrep("prevision",$MyOpt["tbl"]."_prevision",0,array("annee"=>$dte,"mois"=>$mois,"avion"=>$ress,"heures"=>$var));
	}

	if ($r=="NOK")
	{
		$ret["result"]="NOK";
	}
	else
	{
		$ret["result"]="OK";
	}
	
	echo json_encode($ret);

?>