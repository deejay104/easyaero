<?php
/*
    Easy-Aero v3.0
    Copyright (C) 2018 Matthieu Isorez

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, write to the Free Software
    Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/

class bapteme_class extends objet_core
{
	protected $table="bapteme";
	protected $mod="aviation";
	protected $rub="bapteme";

	protected $droit=array("paye"=>"aviation.paiement.update","dte_paye"=>"aviation.paiement.update");
	// protected $type=array("nom"=>"varchar","telephone"=>"tel","mail"=>"email","dte"=>"datetime","nb"=>"enum","type"=>"enum","status"=>"enum","paye"=>"bool","dte_paye"=>"date","description"=>"text");

	protected $fields=array(
		"num" => Array("type" => "varchar", "len"=>20,"readonly"=>1,"default"=>"000000" ),
		"nom" => Array("type" => "varchar", "len"=>50 ),
		"passager" => Array("type" => "varchar", "len"=>50 ),
		"telephone" => Array("type" => "tel" ),
		"mail" => Array("type" => "email" ),
		"nb" => Array("type" => "radio", "default"=>1),
		"dte" => Array("type" => "datetime"),
		"actif" => Array("type" => "bool", "default" => "oui", "index"=>1),
		"status" => Array("type" => "enum", "default"=>"0", "index"=>1, "show"=>"tag" ),
		"type" => Array("type" => "enum", "default" => "btm", ),
		"bonkdo" => Array("type" => "bool", "default" => "non", ),
		"paye" => Array("type" => "bool", "default" => "non", ),
		"dte_paye" => Array("type" => "date" ),
		"montant" => Array("type" => "numeric" ),
		"id_pilote" => Array("type" => "number", "index" => "1", ),
		"id_avion" => Array("type" => "number", "index" => "1", ),
		"id_resa" => Array("type" => "number", "index"=>1),
		"description" => Array("type" => "text" ),
		"passagers" => Array("type" => "text" ),
		"uuid" => Array("type" => "uuid" ),
		"stripe_id" => Array("type" => "text" ),   // pi_3TVxtsHECzBV3f1y1FaFaLUM
	);

	
	protected $tabList=array(
		"status"=>array("0"=>"Nouveau","1"=>"Contacté","2"=>"A affecter","3"=>"Affecté","4"=>"Planifié","5"=>"Effectué","6"=>"Annulé","7"=>"Bon envoyé","8"=>"Attente","9"=>"Erreur"),
		"type"=>array("btm"=>"Baptème","vi"=>"VI"),
		"nb"=>array(
			"fr"=>array("1"=>"1","2"=>"2","3"=>"3"),
			"en"=>array("1"=>"1","2"=>"2","3"=>"3"),
			"ca"=>array("1"=>"1","2"=>"2","3"=>"3"),
		)
	);

	protected $color=array(
		"status"=>array("0"=>"red","1"=>"orange","2"=>"purple","3"=>"teal","4"=>"green","5"=>"gray","6"=>"gray-light","7"=>"blue","8"=>"gray-light","9"=>"red"),
	);

	# Constructor
	function __construct($id=0,$sql=""){
		global $MyOpt;
		global $gl_uid;

		parent::__construct($id,$sql);
	}

	function Create()
	{
		global $MyOpt;
		$id=parent::Create();

		if (($this->data["num"]=="") || ($this->data["num"]=="000000"))
		{
			$sql=$this->sql;
			$res=array("num"=>"000000");
			while((isset($res["num"])) && ($res["num"]!=""))
			{
				$this->data["num"]=mt_rand(100000, 999999);
			
				$query="SELECT num FROM ".PREFIX_TBL."_bapteme WHERE num='".$this->data["num"]."'";
				$res=$sql->QueryRow($query);
			}
		}

	}


	function getid($num)
	{
		global $MyOpt;
		$sql=$this->sql;
		$query="SELECT id FROM ".PREFIX_TBL."_bapteme WHERE num='".$num."'";
		$res=$sql->QueryRow($query);
		return $res["id"];
	}

	function ListeStatus()
	{
		return $this->tabList["status"];
	}
}



function ListeBaptemes($sql,$actif=array("oui"),$status=-2,$type="",$search="",$order=array(),$ts=0,$tl=0)
{ global $MyOpt;
	$txt="1=0";
	foreach($actif as $a)
	{
	  	$txt.=" OR actif='$a'";
	}

	if (!is_numeric($status))
	{
		$status=-2;
	}

	if (($status==-2) && (GetDroit("aviation.bapteme.update")))
	{
	  	$st="status<>'5' AND status<>'6' ";
	}
	else if ($status==-2)
	{
	  	$st="status<>'0' AND status<>'1' AND status<>'5' AND status<>'6' ";
	}
	else if ($status==-1)
	{
	  	$st="1=1 ";
	}
	else
	{
	  	$st="status='".$status."' ";
	}

	if ($type!="")
	{
		$st.="AND type='".$type."' ";
	}

	$c="";
	if ($search!="")
	{
		$c.="AND (";
		$c.="num LIKE '%".$search."%'";
		$c.="OR nom LIKE '%".$search."%'";
		$c.="OR passager LIKE '%".$search."%'";
		$c.="OR telephone LIKE '%".$search."%'";
		$c.="OR mail LIKE '%".$search."%'";
		$c.="OR dte LIKE '%".$search."%'";
		$c.="OR mail LIKE '%".$search."%'";
		$c.="OR status LIKE '%".$search."%'";
		$c.="OR description LIKE '%".$search."%'";
		$c.=")";
	}

	$query = "SELECT id, id_pilote AS pilote, id_resa AS resa, dte AS date FROM ".PREFIX_TBL."_bapteme WHERE ($txt) AND ($st) ".$c;

	if ((isset($order)) && (count($order)>0))
	{
		$query.=" ORDER BY ".(($order["name"]!="") ? $order["name"]." ".$order["dir"]."," : "")."id";
	}

	if (($ts>0) || ($tl>0))
	{
		$query.=" LIMIT ".$ts.",".$tl;
	}
//echo $query;

	$sql->Query($query);
 
	$res=array();
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$res[$i]=$sql->data["id"];
	}

	return $res;
}

function TotalBaptemes($sql,$actif=array("oui"),$status=-2,$type="",$crit="")
{ global $MyOpt;
	$txt="1=0";
	foreach($actif as $a)
	{
	  	$txt.=" OR actif='$a'";
	}

	if (!is_numeric($status))
	{
		$status=-2;
	}

	if (($status==-2) && (GetDroit("aviation.bapteme.update")))
	{
	  	$st="status<>'5' AND status<>'6'";
	}
	else if ($status==-2)
	{
	  	$st="status<>'0' AND status<>'1' AND status<>'5' AND status<>'6'";
	}
	else if ($status==-1)
	{
	  	$st="1=1";
	}
	else
	{
	  	$st="status='".$status."'";
	}

	if ($type!="")
	{
		$st.=" AND type='".$type."' ";
	}
	
	$c="";
	if ($crit!="")
	{
		$c.="AND (";
		$c.="num LIKE '%".$crit."%'";
		$c.="OR nom LIKE '%".$crit."%'";
		$c.="OR passager LIKE '%".$crit."%'";
		$c.="OR telephone LIKE '%".$crit."%'";
		$c.="OR mail LIKE '%".$crit."%'";
		$c.="OR dte LIKE '%".$crit."%'";
		$c.="OR mail LIKE '%".$crit."%'";
		$c.="OR status LIKE '%".$crit."%'";
		$c.="OR description LIKE '%".$crit."%'";
		$c.=")";
	}

	$query = "SELECT COUNT(*) AS nb FROM ".PREFIX_TBL."_bapteme WHERE ($txt) AND ($st) ".$c;
	$res=$sql->QueryRow($query);

	return $res["nb"];

}

// Commentaires baptèmes
class bapteme_comment_class extends objet_core
{
	protected $table="bapteme_comment";
	protected $mod="aviation";
	protected $rub="baptemes";

	protected $fields = Array(
		"id_btm" => Array("type" => "numeric" ),
		"comment" => Array("type" => "text" ),
	);
}

function ListBaptemeComment($sql,$id_btm)
{
	return ListeObjets($sql,"bapteme_comment",array("id"),array("actif"=>"oui","id_btm"=>$id_btm));
}

?>
