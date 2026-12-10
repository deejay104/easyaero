<?php
require_once (CORE_ROOT."/class/user.inc.php");

class mouvement_class{

	public $id=0;
	public $deb=0;
	public $cre=0;
	public $ventilation=array();
	public $montant=0;
	public $poste=0;
	public $commentaire="";
	public $date_valeur="";
	public $compte="";
	public $facture="NOFAC";
	public $rembfact="";
	public $status="brouillon";
	public $erreur="";
	public $mvt=array();
	public $date_creat="";
	public $tiers="";
	public $dte="";
	public $myuid=0;
	public $nbmvt=0;
	public $fitid="";

	public $uid_creat=0;
	public $dte_creat ="";
	public $uid_maj=0;
	public $dte_maj="";

	protected $tbl="";
	protected $sql="";

 	# Constructor
	function __construct($id=0,$sql="")
	{
		global $MyOpt;
		global $gl_uid;

		$this->sql=$sql;
		$this->tbl=$MyOpt["tbl"];
		$this->myuid=$gl_uid;

		$this->id=0;

		$this->deb=0;
		$this->cre=0;
		$this->ventilation=array();
		$this->montant=0;
		$this->poste=0;
		$this->commentaire="";
		$this->date_valeur=date("Y-m-d H:i:s");
		$this->compte="";
		$this->facture="NOFAC";
		$this->rembfact="";
		$this->status="brouillon";
		$this->uid_creat=$gl_uid;
		$this->date_creat=now();
		$this->erreur="";
		$this->mvt=array();
		
		if ($id>0)
		{
			$this->load($id);
		}
	}

	# Load document
	function load($id)
	{
		$this->id=$id;
		$sql=$this->sql;
		$query = "SELECT * FROM ".$this->tbl."_mouvement WHERE id='$id'";
		$res = $sql->QueryRow($query);

		$this->tiers=$res["tiers"];
		$this->poste=$res["poste"];
		$this->commentaire=$res["commentaire"];
		$this->montant=$res["montant"];
		$this->ventilation=$res["ventilation"];
		$this->date_valeur=$res["date_valeur"];
		$this->compte=$res["compte"];
		$this->facture=$res["facture"];
		$this->rembfact=$res["rembfact"];
		$this->dte=date("Ym",strtotime($this->date_valeur));
		$this->status=$res["status"];
		$this->fitid=$res["fitid"];

		$this->mvt=json_decode($this->ventilation,true);
	}

	function montantBanque($poste,$montant)
	{
		$sql=$this->sql;
		$query="SELECT * FROM ".$this->tbl."_poste WHERE id='".$poste."'";
		$res=$sql->QueryRow($query);

		if (!isset($res))
		{
			return $montant;
		}

		if ($res["crediteur"]=="B")
		{ 
			return -$montant;
		}
		
		return $montant;
	}	

	function generate($uid,$poste,$txt,$dte,$montant,$ventilation,$facture="NOFAC",$rembfact="",$fitid="")
	{
		global $MyOpt;

		$sql=$this->sql;
		$query="SELECT * FROM ".$this->tbl."_poste WHERE id='".$poste."'";
		$res=$sql->QueryRow($query);
		$compte=(isset($res["compte"])) ? $res["compte"] : 0;

		$this->tiers=$uid;
		$this->fitid=$fitid;
		
		if ($res["debiteur"]=="B")
		{
			$deb=$MyOpt["uid_banque"];
		}
		else if ($res["debiteur"]=="C")
		{
			$deb=$MyOpt["uid_club"];
		}
		else if ($res["debiteur"]>0)
		{
			$deb=$res["debiteur"];
		}
		else
		{
			$deb=$uid;
		}
		$this->deb=$deb;

		if ($res["crediteur"]=="B")
		{ 
			$cre=$MyOpt["uid_banque"];
		}
		else if ($res["crediteur"]=="C")
		{ 
			$cre=$MyOpt["uid_club"];
		}
		else if ($res["crediteur"]>0)
		{ 
			$cre=$res["crediteur"];
		}
		else
		{
			$cre=$uid;
		}
		$this->cre=$cre;

		$i=1;
		if (($cre>0) && ($deb>0) && ($dte!=""))
		{
			// Vérifie le montant
			if (!is_numeric($montant))
			{
				$montant=0;
			}
			preg_match("/^(-?[0-9]*)\.?,?([0-9]*)?$/",$montant,$t);
			$montant=$t[1].".".$t[2];

			// Parcours les ventilations
/*
			$tot=array(
				"debiteur"=>$montant,
				"crediteur"=>$montant,
			);
*/
			$tot=$montant;
			$i=0;
			if ((isset($ventilation)) && (is_array($ventilation)))
			{
				if ((isset($ventilation["data"])) && (is_array($ventilation["data"])))
				{
					$tot=0;
					foreach ($ventilation["data"] as $ii=>$v)
					{
						// Vérifie le montant
						preg_match("/^(-?[0-9]*)\.?,?([0-9]*)?$/",$v["montant"],$t);
						$m=$t[1].".".$t[2];
						$m=round(($ventilation["ventilation"]=="debiteur") ? -$m : $m,2);

						// Créé les lignes de mouvement
						$this->mvt[$i]["uid"]=$v["tiers"];
						$this->mvt[$i]["tiers"]=($ventilation["ventilation"]=="debiteur") ? $deb : $cre;
						$this->mvt[$i]["montant"]=$m;
						$this->mvt[$i]["poste"]=$v["poste"];
						$this->mvt[$i]["facture"]=$facture;
						$this->mvt[$i]["rembfact"]=$rembfact;
						$i=$i+1;
						$tot=round($tot+$m,2);
					}
				}
				else if ((isset($ventilation["lines"])) && (is_array($ventilation["lines"])))
				{
					$tot=0;
					foreach ($ventilation["lines"] as $ii=>$v)
					{
						$m=round($v["montant"],2);
						// Créé les lignes de mouvement
						$this->mvt[$i]["uid"]=$v["uid"];
						$this->mvt[$i]["tiers"]=$v["tiers"];
						$this->mvt[$i]["montant"]=$m;
						$this->mvt[$i]["poste"]=$v["poste"];
						$this->mvt[$i]["facture"]=$facture ?? "NOFAC";
						$this->mvt[$i]["rembfact"]=$rembfact ?? "";
						$i=$i+1;

						$tot=round($tot+$m,2);
					}
				}
			}

			// Complète s'il y a un reste
			if ($tot<>0)
			{
				$this->mvt[$i]["uid"]=$deb;
				$this->mvt[$i]["tiers"]=$cre;
				$this->mvt[$i]["montant"]=round(-$tot,2);
				$this->mvt[$i]["poste"]=$poste;
				$this->mvt[$i]["facture"]=$facture;
				$this->mvt[$i]["rembfact"]=$rembfact;

				// S'il n'y a qu'une transaction (pas de ventilation) on complète
				if ($i==0)
				{
					$i=$i+1;
					$this->mvt[$i]["uid"]=$cre;
					$this->mvt[$i]["tiers"]=$deb;
					$this->mvt[$i]["montant"]=round($tot,2);
					$this->mvt[$i]["poste"]=$poste;
					$this->mvt[$i]["facture"]=$facture;
					$this->mvt[$i]["rembfact"]=$rembfact;
					
				}
			}
/*
			if (round($tot["crediteur"],2)<>0)
			{
				$this->mvt[$i]["uid"]=$cre;
				$this->mvt[$i]["tiers"]=$deb;
				$this->mvt[$i]["montant"]=round($tot["crediteur"],2);
				$this->mvt[$i]["poste"]=$poste;
				$this->mvt[$i]["facture"]=$facture;
				$this->mvt[$i]["rembfact"]=$rembfact;
				$i=$i+1;
			}
*/

		}

		
		$this->poste=$poste;
		$this->commentaire=$txt;
		$this->compte=$compte;
		$this->montant=$montant;
		$this->date_valeur=$dte;
		$this->dte=date("Ym",strtotime($dte));
		$this->ventilation=json_encode($this->mvt);
	}

	function Save()
	{
		$sql=$this->sql;
		if ($this->id==0)
		{
			$query="INSERT INTO ".$this->tbl."_mouvement SET fitid='".$this->fitid."',deb='".$this->deb."', cre='".$this->cre."', tiers='".$this->tiers."', ventilation='".$this->ventilation."',montant='".$this->montant."', poste='".$this->poste."', commentaire='".addslashes($this->commentaire)."', date_valeur='".$this->date_valeur."', compte='".$this->compte."', facture='".$this->facture."', rembfact='".$this->rembfact."', status='".$this->status."', uid_creat='".$this->myuid."',date_creat='".now()."'";
			$this->id=$sql->Insert($query);
		}
		else
		{
			$query="UPDATE ".$this->tbl."_mouvement SET fitid='".$this->fitid."',deb='".$this->deb."', cre='".$this->cre."', tiers='".$this->tiers."', ventilation='".$this->ventilation."',montant='".$this->montant."', poste='".$this->poste."', commentaire='".addslashes($this->commentaire)."', date_valeur='".$this->date_valeur."', compte='".$this->compte."', facture='".$this->facture."', rembfact='".$this->rembfact."', status='".$this->status."', uid_creat='".$this->myuid."',date_creat='".now()."' WHERE id='".$this->id."'";
			$sql->Update($query);
		}
	}

	function Debite()
	{
		$this->erreur="";
		if ($this->status!="brouillon")
		{
			$this->erreur="Cette transaction a déjà été débitée<br>";
			return 0;
		}
		
		// Débite le mouvement sur les comptes
		$sql=$this->sql;

		$this->nbmvt=0;
		$totmnt=0;
		foreach($this->mvt as $i=>$m)
		{
			// Récupère la dernière transaction
			//$query="SELECT MAX(id) AS maxid FROM ".$this->tbl."_compte WHERE uid='".$m["uid"]."'";
			$query="SELECT mid,hash FROM ".$this->tbl."_compte ORDER BY id DESC LIMIT 1";
			$res_p=$sql->QueryRow($query);
			$prev_hash=(isset($res_p["hash"])) ? $res_p["hash"] : str_repeat('0', 64);;

			$montant=number_format($m["montant"],2,'.','');
			$dte_creat=now();

			$query="SELECT description FROM ".$this->tbl."_poste WHERE id='".$m["poste"]."'";
			$res=$sql->QueryRow($query);

			$payload = implode('|', [
				'mid='.$this->id,
				'uid='.$m["uid"],
				'tiers='.$m['tiers'],
				'montant='.$montant,
				'date_valeur='.$this->date_valeur,
			]);

			$hash=hash_hmac('sha256', $payload, HMAC_KEY);
			$current_hash = hash('sha256', $res_p["hash"].'|'.$res_p["mid"].'|'.$hash.'|'.$this->id);

			$query ="INSERT ".$this->tbl."_compte SET ";
			$query.="mid='".$this->id."', ";
			$query.="fitid='".$this->fitid."', ";
			$query.="uid='".$m["uid"]."', ";
			$query.="tiers='".$m["tiers"]."', ";
			$query.="montant='".$montant."', ";
			$query.="mouvement='".addslashes($res["description"])."', ";
			$query.="commentaire='".addslashes($this->commentaire)."', ";
			$query.="date_valeur='".$this->date_valeur."', ";
			$query.="dte='".date("Ym",strtotime($this->date_valeur))."', ";
			$query.="compte='".$this->compte."', ";
			$query.="facture='".$m["facture"]."', ";
			$query.="rembfact='".$m["rembfact"]."', ";
			$query.="hash='".$current_hash."', ";
			$query.="prevhash='".$prev_hash."', ";
			$query.="uid_creat=".$this->uid_creat.", date_creat='".$dte_creat."'";
			$id=$sql->Insert($query);

			$this->nbmvt++;
			$totmnt=$totmnt+$montant;

		}

		$this->status="debite";
	  	$query="UPDATE ".$this->tbl."_mouvement SET status='debite', uid_creat='".$this->myuid."',date_creat='".now()."' WHERE id='".$this->id."'";
		$sql->Update($query);
		
		if ($totmnt<>0)
		{
			$this->erreur="La somme totale des montants n'est pas nulle.<br />";
		}
		return $this->nbmvt;
	}

	function Annule()
	{
		$sql=$this->sql;
	  	$query="UPDATE ".$this->tbl."_mouvement SET status='annule', uid_creat='".$this->myuid."',date_creat='".now()."' WHERE id='".$this->id."'";
		$sql->Update($query);
	}
	
	function Affiche()
	{
		$sql=$this->sql;
		$txt ="<input type='hidden' name='form_mid[".$this->id."]' value='ok'>";
		$txt.="<table class='table table-hover datatable'>";

		$tabcol=array();
		$tabcol[0]="fafafa";
		$tabcol[1]="ffffff";
		$c=0;
		
		foreach ($this->mvt as $i=>$d)
		{
			$query="SELECT description FROM ".$this->tbl."_poste WHERE id='".$d["poste"]."'";
			$res=$sql->QueryRow($query);

			$deb = new user_class($d["uid"],$sql,false);

			// $txt.="<tr style='background-color: #fafafa;'>";
			$txt.="<tr>";
			$txt.="<td width='120'>".sql2date($this->date_valeur)."</td>";
			$txt.="<td width='350'>".$res["description"]."</td>";
			$txt.="<td width='350'>".$this->commentaire."</td>";
			$txt.="<td width='200'>".$deb->aff("fullname")."</td>";
			$txt.="<td width='100' class='bor-left dt-right'>".AffMontant($d["montant"])."</td>";
			$txt.="</tr>";
			$c=1-$c;
		// $txt.="<tr>";
		// $txt.="<td>".sql2date($this->date_valeur)."</td>";
		// $txt.="<td>".$res["description"]."</td>";
		// $txt.="<td>".$this->commentaire."</td>";
		// $txt.="<td>".$cre->fullname."</td>";
		// $txt.="<td style='border-left:1px solid black; text-align:right; padding-right:10px;'>".AffMontant($this->montant)."</td>";
		// $txt.="</tr>";
		}
		$txt.="</table>";

		return $txt;
	}

	
	function AfficheEntete()
	{
		$txt ="<table class='table table-hover datatable' style='margin-bottom:0px!important'>";
		$txt.="<tr class='t-header'>";
		$txt.="<th width=120>Date</th>";
		$txt.="<th width=350>Poste</th>";
		$txt.="<th width=350>Commentaire</th>";
		$txt.="<th width=200>Membre</th>";
		$txt.="<th width=100 class='bor-left'>Montant</th>";
		$txt.="</tr>";
		$txt.="</table>";

		return $txt;
	}

	function showLines()
	{
		$sql=$this->sql;

		$lines=array();
		
		foreach ($this->mvt as $i=>$d)
		{
			$query="SELECT description FROM ".$this->tbl."_poste WHERE id='".$d["poste"]."'";
			$res=$sql->QueryRow($query);

			$deb = new user_class($d["uid"],$sql,false);
			$cre = new user_class($d["tiers"],$sql,false);

			$lines[]=array(
				"date_valeur"=>$this->date_valeur,
				"commentaire"=>$this->commentaire,
				"debiteur"=>$deb->val("fullname"),
				"crediteur"=>$cre->val("fullname"),
				"deb"=>$d["uid"],
				"cre"=>$d["tiers"],
				"montant"=>$d["montant"],
				"poste"=>$res["description"],
				"poste_id"=>$d["poste"],
			);
		}

		return $lines;
	}
}

// Affiche le détail de toutes les lignes d'un mouvement
function AfficheDetailMouvement($id,$mid)
{ global $MyOpt,$sql;
	$txt="Mouvement : ".$mid."\n";
	$query = "SELECT * FROM ".$MyOpt["tbl"]."_compte WHERE mid=$mid AND mid>0 ORDER BY uid";
	$sql->Query($query);
	$t=array();
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$t[$i]=$sql->data;
	}
	foreach ($t as $i=>$d)
	{
		$usrc = new user_class($d["uid"],$sql);
		$usrd = new user_class($d["tiers"],$sql);

		$txt.=(($d["uid"]==$id) ? "* " : "").$usrc->fullname." (".$usrd->fullname.") : ".$d["mouvement"]." (".AffMontant($d["montant"]).")\n";
	}
	return $txt;
}

function AfficheSignatureCompte($lid)
{
	global $MyOpt,$sql;
	
	$ret=array();
	$ret["res"]="ok";
	$ret["hash"]="";
	$ret["total"]=0;
	$ret["previd"]=0;

	$query="SELECT * FROM ".$MyOpt["tbl"]."_compte WHERE id='".$lid."'";
	$res_l=$sql->QueryRow($query);

	if (!isset($res_l["id"]))
	{
		$ret["res"]="nok";
		return $ret;
	}

	if ($res_l["prevhash"]!=str_repeat('0', 64))
	{
		$query="SELECT id,mid,hash FROM ".$MyOpt["tbl"]."_compte WHERE hash='".$res_l["prevhash"]."'";
		$res_p=$sql->QueryRow($query);

		if (!isset($res_p["mid"]))
		{
			$ret["res"]="nok";
			return $ret;
		}
	}
	else
	{
		$res_p=array(
			"id"=>0,
			"mid"=>0,
			"hash"=>str_repeat('0', 64)
		);
	}

	$ret["res"]="ok";
	$ret["previd"]=$res_p["id"];

	if ($res_l["mid"]>0)
	{
		$query="SELECT SUM(montant) AS total FROM ".$MyOpt["tbl"]."_compte WHERE mid='".$res_l["mid"]."'";
		$res=$sql->QueryRow($query);

		if ($res["total"]<>0)
		{
			$ret["res"]="mvt";
			$ret["total"]=$res["total"];
		}
	}

	$payload = implode('|', [
		'mid='.$res_l["mid"],
		'uid='.$res_l["uid"],
		'tiers='.$res_l["tiers"],
		'montant='.$res_l["montant"],
		'date_valeur='.$res_l["date_valeur"],
	]);

	$hash=hash_hmac('sha256', $payload, HMAC_KEY);
	$current_hash = hash('sha256', $res_p["hash"].'|'.$res_p["mid"]. '|'.$hash.'|'.$res_l["mid"]);

	if ($current_hash==$res_l["hash"])
	{
		$ret["hash"]=$current_hash;
	}
	else
	{
		$ret["res"]="nok";
		$ret["hash"]=$current_hash;
	}

	return $ret;
}

function listCompteAttente($uid=0)
{
	global $MyOpt,$sql;
	$query = "SELECT id FROM ".$MyOpt["tbl"]."_mouvement WHERE status='brouillon' ".(($uid>0) ? "AND tiers='".$uid."'" : "")." ORDER BY date_valeur,id";
	$sql->Query($query);
	
	$tab=array();
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$tab[$sql->data["id"]]=$sql->data["id"];
	}
	return $tab;
}

?>