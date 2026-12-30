<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
	{ ApiUnauthorized(); }

	if (!GetDroit("aviation.synthese.update"))
	{ ApiForbiden("","aviation.synthese.update"); }
  

// ----
	require_once (APP_ROOT."/class/synthese.inc.php");

	$id=checkVar("id","numeric");
	$idformation=checkVar("idformation","numeric");
	$ref=checkVar("ref","varchar");
	$term=checkVar("term","varchar");
	$fonc=checkVar("fonc","varchar",10);
	$ret=array();

	if ($fonc=="delete")
	{
		$exo=new exercice_class($id,$sql);
		$exo->Delete();
		$ret["status"]="deleted";
		error_log("exo $id deleted");
	}
	else
	{
		if ($idformation==0)
		{ ApiBadRequest("","Missing parameter"); }
		if (($ref=="") && ($term==""))
		{ ApiBadRequest("","Missing parameter"); }



		$type="";
		if ($fonc=="peda")
		{
			$type="peda";
		}
		else if ($fonc=="exercice")
		{
			$type="exercice";
		}
		else if ($fonc=="panne")
		{
			$type="panne";
		}
		
		$query ="SELECT prog.id,prog.refffa, exo.description,exo.module,progression, exo.type FROM ".PREFIX_TBL."_exercice_conf AS exo ";
		$query.="LEFT JOIN ".PREFIX_TBL."_exercice_prog AS prog ON exo.id=prog.idexercice ";

		if ($term!="")
		{
			$query.="WHERE ".(($idformation>0) ? "exo.idformation='".$sql->Esc($idformation)."' AND" : "")." (exo.description LIKE '%".$sql->Esc($term)."%' OR prog.refffa LIKE '%".$sql->Esc($term)."%') AND exo.actif='oui' ".(($type!="") ? "AND type='".$sql->Esc($type)."'" : "");
		}
		else
		{
			$query.="WHERE ".(($idformation>0) ? "exo.idformation='".$sql->Esc($idformation)."' AND" : "")." prog.refffa='".$sql->Esc($ref)."' AND exo.actif='oui' ".(($type!="") ? "AND type='".$sql->Esc($type)."'" : "");
		}
		$query.="ORDER BY prog.progression DESC, prog.id";

		$sql->Query($query);

		$ret["data"]=array();

		for($i=0; $i<$sql->rows; $i++)
		{ 
			$sql->GetRow($i);
			$r=array();
			$r["value"]=$sql->data["id"];
			$r["label"]=$sql->data["description"]." (".$sql->data["type"].(($sql->data["refffa"]!="") ? "/" : "").$sql->data["progression"].")";
			$r["id"]=$sql->data["id"];
			$r["description"]=htmlentities($sql->data["description"],ENT_HTML5,"UTF-8");
			$r["type"]=htmlentities($sql->data["type"],ENT_HTML5,"UTF-8");
			$r["module"]=htmlentities($sql->data["module"],ENT_HTML5,"UTF-8");
			$r["progression"]=$sql->data["progression"];

			$ret["data"][]=$r;
		}

		if ($ref!="")
		{
			$query="SELECT * FROM ".PREFIX_TBL."_reference AS ref ";
			$query.="WHERE refffa='".$ref."' AND idformation='".$idformation."' AND actif='oui' ";

			$res=$sql->QueryRow($query);
			$ret["refffa"]=$res["refffa"];
			$ret["theme"]=$res["theme"];

		}

	}

	// Send JSON to the client.
	echo json_encode($ret);

?>