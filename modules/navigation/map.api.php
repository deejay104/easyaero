<?
// ---- Refuse l'acc�s en direct
if ((!isset($token)) || ($token==""))
{ ApiUnauthorized(); }

// ----
	$l=640;
	$h=480;

	$id=checkVar("id","numeric");


// ---- Load trace
	$query="SELECT rte.id,rte.nom,wpt.description,wpt.lon,wpt.lat FROM ".PREFIX_TBL."_navroute AS rte LEFT JOIN ".PREFIX_TBL."_navpoints AS wpt ON rte.nom=wpt.nom WHERE rte.idnav=? ORDER BY ordre";
	$sql->QueryPrep($query,array($id));

	error_log($query);		

	$tabPoints=array();
	$lastx=0;
	$lasty=0;


	for($i=0; $i<$sql->rows; $i++)
	{
		$sql->GetRow($i);
		
		$tabPoints["data"][$i]["nom"]=$sql->data["nom"];
		$tabPoints["data"][$i]["latitude"]=$sql->data["lat"];
		$tabPoints["data"][$i]["longitude"]=$sql->data["lon"];
	}


// ---- Show image	

	echo json_encode($tabPoints);
?>