<?php
	require_once (APP_ROOT."/class/compte.inc.php");
	require_once (APP_ROOT."/class/user.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
	{ ApiUnauthorized(); }

// ---- Permissions d'accès
	if (!GetDroit("comptes.compte.read")) 
	{ ApiForbiden("Forbidden access","comptes.compte.read");  }


// ---- Récupère les variables
	$id=checkVar("id","numeric");
	$c=checkVar("columns","array");
	$s=checkVar("order","array");
	$draw=checkVar("draw","numeric");
	$ts=checkVar("start","numeric");
	$tl=checkVar("length","numeric");
	$theme=checkVar("theme","varchar",20);
	$search=checkVar("search","array");

	// error_log(print_r($_REQUEST,true));

	$col=array();
	$qs="";
	foreach($c as $i=>$d)
	{
		$col[$d["name"]]=$d["data"];
	}
	if ($search["value"]!="")
	{
		$qs="AND (";
		$qs.="date_valeur LIKE '%".$sql->Esc($search["value"])."%' OR ";
		$qs.="poste LIKE '%".$sql->Esc($search["value"])."%' OR ";
		$qs.="commentaire LIKE '%".$sql->Esc($search["value"])."%' OR ";
		$qs.="montant LIKE '%".$sql->Esc($search["value"])."%' OR ";
		$qs.="hash LIKE '%".$sql->Esc($search["value"])."%'";
		$qs.=")";

	}
	// error_log(print_r($col,true));
	$order="date_valeur";
	$trie="desc";
	if ((isset($s[0]["column"])))
	{
		$order=$c[$s[0]["column"]]["data"];
	}
	if (isset($s[0]["dir"]))
	{
		$trie=($s[0]["dir"]=="asc") ? "asc" : "desc";
	}


// ---- Liste des mouvements
	$ret=array();

	// Calcul le nombre ligne totale
	$query = "SELECT COUNT(*) AS nb FROM ".PREFIX_TBL."_compte WHERE ".PREFIX_TBL."_compte.uid='".$sql->Esc($id)."' ".$qs;
	$res=$sql->QueryRow($query);
	$totligne=$res["nb"];

	// Calcul le solde du compte au début de l'affichage
	$query = "SELECT SUM(lignes.montant) AS solde FROM (SELECT montant FROM ".PREFIX_TBL."_compte WHERE ".PREFIX_TBL."_compte.uid='".$sql->Esc($id)."' ORDER BY date_valeur DESC, id DESC LIMIT ".$sql->Esc($ts).",".$sql->Esc($totligne).") AS lignes";
	$res=$sql->QueryRow($query);
	$solde=$res["solde"];
//$solde=0;
	
	// Affiche les lignes
	$query = "SELECT id,mid,uid,date_valeur,date_creat,poste,commentaire,montant,hash,pointe FROM ".PREFIX_TBL."_compte WHERE ".PREFIX_TBL."_compte.uid='".$sql->Esc($id)."' ".$qs." ORDER BY ".$sql->Esc($order)." ".$sql->Esc($trie).", id DESC LIMIT ".$sql->Esc($ts).",".$sql->Esc($tl);
	$sql->Query($query);

// error_log($query);

	$ret["draw"]=$draw;
	$ret["recordsTotal"]=$totligne;
	$ret["recordsFiltered"]=$totligne;
	$ret["data"]=array();

	$tabValeur=array();
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);

		$tabValeur[$i]["lid"]["val"]=$sql->data["id"];
		$tabValeur[$i]["date_valeur"]["val"]=CompleteTxt($i,"20","0");
		$tabValeur[$i]["date_valeur"]["aff"]=date("d/m/Y",strtotime($sql->data["date_valeur"]));
		$tabValeur[$i]["mid"]["val"]=$sql->data["mid"];
		//$tabValeur[$i]["precedent"]["val"]=$sql->data["precedent"];
		$tabValeur[$i]["date_creat"]["val"]=$sql->data["date_creat"];
		$tabValeur[$i]["poste"]["val"]=$sql->data["poste"];
		$tabValeur[$i]["commentaire"]["val"]=$sql->data["commentaire"];
		$tabValeur[$i]["commentaire"]["aff"]=$sql->data["commentaire"];
		$tabValeur[$i]["line"]["val"]="<line>";
		$tabValeur[$i]["montant"]["val"]=$sql->data["montant"];
		$tabValeur[$i]["montant"]["align"]="right";
		$tabValeur[$i]["montant"]["aff"]=AffMontant($sql->data["montant"])."&nbsp;&nbsp;";

		if (($order=="date_valeur") && ($trie=="desc"))
		{
			$afftotal=round($solde,2);
			$tabValeur[$i]["solde"]["val"]=(($afftotal==0) ? "0" : $afftotal);
			$tabValeur[$i]["solde"]["aff"]=(($afftotal==0) ? "0,00 ".$MyOpt["devise"] : AffMontant($afftotal))."&nbsp;&nbsp;";
			$tabValeur[$i]["solde"]["align"]="right";
			$solde=$solde-$sql->data["montant"];
		}
		else
		{
			$tabValeur[$i]["solde"]["val"]="NA";
			$tabValeur[$i]["solde"]["aff"]="NA&nbsp;&nbsp;";
		}
		
		$tabValeur[$i]["releve"]["val"]=$sql->data["pointe"];
		$tabValeur[$i]["releve"]["aff"]=$sql->data["pointe"];
		if (GetDroit("comptes.signature.read"))
		{
			$tabValeur[$i]["hash"]["val"]=$sql->data["hash"];
			$tabValeur[$i]["hash"]["aff"]=$sql->data["hash"];
		}
		else
		{
			$tabValeur[$i]["hash"]["val"]="";
			$tabValeur[$i]["hash"]["aff"]="";
		}
	}

	if (GetDroit("comptes.detail.read"))
	{
		foreach($tabValeur as $i=>$d)
		{
			$tabValeur[$i]["date_valeur"]["aff"]="<span title='Créé le ".sql2date($tabValeur[$i]["date_creat"]["val"])."'>".$tabValeur[$i]["date_valeur"]["aff"]."</span>";
			$tabValeur[$i]["poste"]["aff"]="<span title='".AfficheDetailMouvement($id,$d["mid"]["val"])."'>".$tabValeur[$i]["poste"]["val"]."</span>";
		}
	}
	else
	{
		foreach($tabValeur as $i=>$d)
		{
			$tabValeur[$i]["date_valeur"]["aff"]=$tabValeur[$i]["date_valeur"]["aff"];
			$tabValeur[$i]["poste"]["aff"]=$tabValeur[$i]["poste"]["val"];
		}
	}

	if ((GetDroit("comptes.signature.read")) && ($theme!="phone"))
	{
		foreach($tabValeur as $i=>$d)
		{
			$confirm=AfficheSignatureCompte($d["lid"]["val"]);
			$aff="";
			if ($confirm["res"]=="ok")
			{
				$aff="<i class='mdi mdi-lock-outline' title='Signature de la transaction confirmée' /></i>";
				if ($fonc!="showhash")
				{
					$tabValeur[$i]["hash"]["val"]="";
					$tabValeur[$i]["hash"]["aff"]="";
				}
			}
			else if ($confirm["res"]=="nok")
			{
				$aff="<i class='mdi mdi-lock-alert' style='color:red;' title='Cette transaction ou la précédente sont altérées. ID courant:".$d["lid"]["val"]." ID précédent:".$confirm["previd"]."' /></i>";
				//$tabValeur[$i]["hash"]["aff"]="<s>".$tabValeur[$i]["hash"]["val"]."</s><br />".$confirm["hash"];
			}
			else if ($confirm["res"]=="mvt")
			{
				$aff="<i class='mdi mdi-alert' style='color:red;' title='Le mouvement n a pas un total nul. Une des transaction a pu être altérée. Mouvement ID:".$d["mid"]["val"]." Total:".$confirm["total"]."' /></i>";
				$tabValeur[$i]["hash"]["val"]="";
				$tabValeur[$i]["hash"]["aff"]="";
		}
			
			$tabValeur[$i]["signature"]["val"]=$confirm;
			$tabValeur[$i]["signature"]["aff"]=$aff;
		}
	}

	foreach($tabValeur as $i=>$d)
	{
		$ret["data"][$i]=array();
		$ret["data"][$i]["id"]=$i;
		$ret["data"][$i]["date_valeur"]=$d["date_valeur"]["aff"];
		$ret["data"][$i]["poste"]=$d["poste"]["aff"];
		$ret["data"][$i]["commentaire"]=$d["commentaire"]["aff"];
		$ret["data"][$i]["montant"]=$d["montant"]["aff"];
		$ret["data"][$i]["solde"]=($search["value"]=="") ? $d["solde"]["aff"] : "NA";
		$ret["data"][$i]["releve"]=$d["releve"]["aff"];
		$ret["data"][$i]["hash"]=$d["hash"]["aff"];
		if (GetDroit("comptes.signature.read"))
		{
			$ret["data"][$i]["signature"]=(isset($d["signature"]["aff"])) ? $d["signature"]["aff"] : "";
		}
	}

	echo json_encode($ret);
	
?>