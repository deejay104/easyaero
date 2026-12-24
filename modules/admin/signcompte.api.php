<?
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("SYS")) 
    { ApiForbiden("Forbidden access","SYS");  }

// ---- 
	set_time_limit(0);
	
	error_reporting(E_ALL);
	ini_set("display_errors", 1);

// ----
	
	$q="DELETE FROM ".$MyOpt["tbl"]."_compte WHERE uid=0";
	$sql->Delete($q);
			
	$id=checkVar("id","numeric");
	
	$sql_upd = new mysql_core($mysqluser, $mysqlpassword, $hostname, $db, $port);

	// Récupère la liste des utilisateurs
	$query = "SELECT * FROM ".$MyOpt["tbl"]."_compte ORDER BY id";
	$sql->Query($query);

	$result=array("count"=>0,"data"=>array());

	$prev_hash=str_repeat('0', 64);
	$prev_mid=0;

	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);

		$payload = implode('|', [
			'mid='.$sql->data["mid"],
			'uid='.$sql->data["uid"],
			'tiers='.$sql->data['tiers'],
			'montant='.$sql->data["montant"],
			'date_valeur='.$sql->data["date_valeur"],
		]);

		$hash=hash_hmac('sha256', $payload, HMAC_KEY);
		$current_mid=$sql->data["mid"];
		$current_hash = hash('sha256', $prev_hash.'|'.$prev_mid.'|'.$hash.'|'.$current_mid);

		$result["data"][]=array("id"=>$sql->data["id"],"hash:"=>$current_hash);

		$q="UPDATE ".$MyOpt["tbl"]."_compte SET prevhash='".$prev_hash."',hash='".$current_hash."' WHERE id=".$sql->data["id"];
		$sql_upd->Update($q);


		$prev_hash=$current_hash;
		$prev_mid=$current_mid;
		$result["count"]++;
	}

	echo json_encode($result);

?>