<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
	{ ApiUnauthorized(); }

// ---- Vérifie les paramètres
	require_once (APP_ROOT."/class/manifestation.inc.php");

	$start=checkVar("start","date");
	$end=checkVar("end","date");

	// Short-circuit if the client did not give us a date range.
	if (($start=="0000-00-00") || ($end=="0000-00-00"))
	{
		ApiBadRequest("","Empty parameters");
	}


	$ii=0;
	
	// Affichage des manifestations
	$tmanip=GetManifestation($sql,$start,$end);
	$input_arrays=array();
	if (is_array($tmanip))
	{
		foreach($tmanip as $r)
		{
			$m=new manip_class($r,$sql);

			$input_arrays[$ii]["id"]=$m->id;
			$input_arrays[$ii]["eventId"]=$m->id;
			$input_arrays[$ii]["title"]=$m->val("titre");
			$input_arrays[$ii]["start"]=date("c",strtotime($m->val("dte_manip")));
			$input_arrays[$ii]["end"]=date("c",strtotime($m->val("dte_manip")));
			$input_arrays[$ii]["color"]='#38a9e3';
			$ii=$ii+1;
		}
	}

	// Send JSON to the client.
	echo json_encode($input_arrays);

?>