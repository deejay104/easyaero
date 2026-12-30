<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

	if (!GetDroit("manifestations.manifestation.create"))
    { ApiForbiden("Forbidden access","manifestations.manifestation.create");  }

// ---- Vérifie les paramètres
	$id=checkVar("id","numeric");
	$jstart=checkVar('jstart','numeric');

	if ($id==0) {
		ApiError(400,"","","Missing event ID");
	}


// ---- Update
	$query="UPDATE ".PREFIX_TBL."_manips SET dte_manip=? WHERE id=?";
	$sql->UpdatePrep($query,array(date("Y-m-d H:i:s",$jstart),$id));

// ---- Return
	$r=array();
	$r["status"]=200;
	$r["tz"]=date_default_timezone_get();
	$r["start"]=date("Y-m-d H:i:s",$jstart);

	echo json_encode($r);

?>