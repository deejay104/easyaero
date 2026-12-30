<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("comptabilite.extrait.read")) 
    { ApiForbiden("Forbidden access","comptabilite.extrait.read");  }

// ---- Pointage
    $cloture=checkVar("cloture","varchar");
    $data=checkVar("data","array");
    $result=array("status"=>500,"count"=>0,"data"=>array());

    foreach($data as $i=>$d)
    {
        $query = "UPDATE ".PREFIX_TBL."_compte SET pointe=?,fitid=? WHERE id=?";
        $sql->UpdatePrep($query,array($d["pointe"],$d["fitid"],$d["id"]));
        $result["count"]=$result["count"]+1;
    }

// ---- Cloture

    if ($cloture=="1")
    {
        $result["cloture"]=true;
		$query="UPDATE ".PREFIX_TBL."_compte SET pointe='R' WHERE pointe='P' AND uid=?";
		$sql->UpdatePrep($query,array($MyOpt["uid_banque"]));
    }


    $result["status"]=200;
    echo json_encode($result);
