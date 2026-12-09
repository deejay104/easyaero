<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { header("HTTP/1.0 401 Unauthorized"); exit; }

// ---- Permissions d'accès
    if (!GetDroit("AccesComptaExtrait")) { FatalError("Accès non autorisé (AccesComptaExtrait)"); }

// ---- Pointage
    $cloture=checkVar("cloture","varchar");
    $data=checkVar("data","array");
    $result=array("status"=>500,"count"=>0,"data"=>array());

    foreach($data as $i=>$d)
    {
        $query = "UPDATE ".$MyOpt["tbl"]."_compte SET pointe='".$d["pointe"]."',fitid='".$d["fitid"]."' WHERE id='".$d["id"]."'";
        $sql->Update($query);
        $result["count"]=$result["count"]+1;
    }

// ---- Cloture

    if ($cloture=="1")
    {
        $result["cloture"]=true;
		$query="UPDATE ".$MyOpt["tbl"]."_compte SET pointe='R' WHERE pointe='P' AND uid='".$MyOpt["uid_banque"]."'";
		$sql->Update($query);
    }


    $result["status"]=200;
    echo json_encode($result);
