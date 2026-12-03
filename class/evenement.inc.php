<?php
/*
    Easy Aero v2.4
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

    ($Author: miniroot $)
    ($Date: 2016-04-22 22:08:32 +0200 (ven., 22 avr. 2016) $)
    ($Revision: 460 $)
*/

$tabValeurConstat=array();
$tabValeurConstat["new"]="Nouveau";
$tabValeurConstat["inprg"]="En cours";
$tabValeurConstat["close"]="Cloturé";
$tabValeurConstat["cancel"]="Annulé";

require_once (CORE_ROOT."/class/folder.inc.php");
require_once (APP_ROOT."/class/rex.inc.php");

// Class Utilisateur
class event_class extends objet_core
{
	protected $table="evenement";
	protected $mod="securite";
	protected $rub="eventdetail";

	protected $droit=array("status"=>"ModifRexStatus","planaction"=>"ModifRexSynthese","synthese"=>"ModifRexSynthese");
	// protected $type=array("titre"=>"varchar","status"=>"enum","description"=>"text","commentaire"=>"text","synthese"=>"text","planaction"=>"text","dte_rex"=>"date");
	protected $fields=array(
		"title" => Array("type" => "varchar", "len"=>100 ),
		"status" => Array("type" => "enum","default"=>"new","index"=>1, "show"=>"tag" ),
		"description" => Array("type" => "text" ),
		"owner" => Array("type" => "number", "index"=>1 ),
		"probability" => Array("type" => "enum","default"=>"0"),
		"gravity" => Array("type" => "enum","default"=>"0"),
		"risk" => Array("type" => "number"),
		"dte_event" => Array("type" => "date", "default" => "now", "readonly"=>1 ),
		"dte_due" => Array("type" => "date", "readonly"=>1 ),
		"dte_close" => Array("type" => "date", "readonly"=>1 ),
		"action" => Array("type" => "text" ),
		"rex_id" => Array("type" => "number"),
		"paper_id" => Array("type" => "number"),
	);

	protected $tabList=array(
		"status"=>array('new'=>'Nouveau','inprg'=>'En cours','close'=>'Cloturé','cancel'=>'Annulé'),
		"probability"=>array(0=>'Non défini',1=>'Faible',2=>'Moyenne',3=>'Elevée'),
		"gravity"=>array(0=>'Non défini',1=>'Faible',2=>'Moyenne',3=>'Elevée'),
	);

	protected $color=array(
		"status"=>array("new"=>"red","inprg"=>"orange","close"=>"green","cancel"=>"gray-light"),
		"risk"=>array("0"=>"gray-light","1"=>"green","2"=>"green","3"=>"orange","4"=>"orange","6"=>"red","9"=>"red"),
	);

	function save()
	{
		$this->data["risk"]=$this->data["gravity"]*$this->data["probability"];

		// Calcul de la date d'attendu
		$tabDelay["0"]=365;
		$tabDelay["1"]=180; $tabDelay["2"]=180; $tabDelay["3"]=90;
		$tabDelay["2"]=180; $tabDelay["4"]=90; $tabDelay["6"]=30;
		$tabDelay["3"]=90; $tabDelay["6"]=30; $tabDelay["9"]=30;

		$date = strtotime($this->data["dte_event"]);
		$date = $date+3600*24*$tabDelay[$this->data["risk"]];  // gère aussi les valeurs négatives
		$this->data["dte_due"]=date("Y-m-d",$date);

		if (($this->data["status"]=="close") && ($this->data["dte_close"]=="0000-00-00"))
		{
			$this->data["dte_close"]=now();
		}

		return parent::save();
	}

	function aff($key,$typeaff="html",$formname="form_data",&$render="",$formid="",$link=true)
	{
		$ret=parent::aff($key,$typeaff,$formname,$render,$formid,$link);
		$sql=$this->sql;

		if ($key=="risk")
		{
			// Variables
			$tabProb=array();
			$tabGrav=array();
			$tabBg=array();

			$tabProb[1]="Faible";
			$tabProb[2]="Moyenne";
			$tabProb[3]="Elevé";

			$tabGrav[1]="Faible";
			$tabGrav[2]="Moyenne";
			$tabGrav[3]="Elevée";

			$tabBg["0"]="#888888";
			$tabBg["1"]="#00ff00"; $tabBg["2"]="#00ff00"; $tabBg["3"]="#ffc529";
			$tabBg["2"]="#00ff00"; $tabBg["4"]="#ffc529"; $tabBg["6"]="#ff0000";
			$tabBg["3"]="#ffc529"; $tabBg["6"]="#ff0000"; $tabBg["9"]="#ff0000";

			if ($render=="form")
			{
				$render="html";
			}
		}

		if ($render=="form")
		{
			if ($key=="owner")
			{
				$ret=AffListeMembres($sql,$this->val("owner"),"form_data[owner]","","","std","non",array("OwnerEvent"));
			}
			else if ($key=="rex_id")
			{
				$ret="<select id='".$key."' class='form-control' name=\"".$formname."[$key]\">";
				$ret.="<option value='0' ".(($this->data["rex_id"]==0) ? "selected" : "").">Aucun</option>";
				$lstress=ListRex($this->sql);
				foreach($lstress as $i=>$d)
				{
					$rex=new rex_class($d["id"],$this->sql);
					$ret.="<option value='".$d["id"]."' ".(($this->data["rex_id"]==$d["id"]) ? "selected" : "").">".$rex->val("titre")."</option>";
				}
				$ret.="</select>";
			}
			else if ($key=="paper_id")
			{
				$paper=new paper_core($this->data["paper_id"],$sql);
				$ret ="<input id='paper_id' type='hidden' name='form_data[paper_id]' value='".$this->data["paper_id"]."'>";
				$ret.="<input id='paper' class='form-control form-input' value='".$paper->val("title")."' placeholder='Fiche document à associer' onkeyup='searchkey(event);'  autocomplete='off'>";
				$ret.="<div id='paperlst' class='paper-menu'></div>";
			}
		}
		else if ($render=="list")
		{
			$txt=$this->val($key);
			if ($key=="risk")
			{
				$risk=$this->data["probability"]*$this->data["gravity"];
				$ret="<div class='tagsinput'><span class='tag ".((isset($this->color[$key][$risk])) ? "bg-".$this->color[$key][$risk] : "")."'>".$risk."</span></div>";
			}
			else if ($key=="dte_due")
			{
				$tabIcon=array(
					"none"=>array(
						"icon"=>"mdi-checkbox-blank-circle-outline",
						"color"=>"warning",
						"background"=>"warning-bg",
					),
					0=>array(
						"icon"=>"mdi-checkbox-marked-circle",
						"color"=>"green",
						"background"=>"success-bg",
					),
					1=>array(
						"icon"=>"mdi-check-decagram",
						"color"=>"orange",
						"background"=>"warning-bg",
					),
					2=>array(
						"icon"=>"mdi-alert-circle",
						"color"=>"red",
						"background"=>"danger-bg",
					)
				);
	
				$chkDate=TestDate($this->data["dte_due"]);

				if ($this->data["dte_due"]!="0000-00-00")
				{
					$chkDate=0;
				}

				$ret="<div class='tagsinput'><span class='tag ".((isset($tabIcon[$chkDate])) ? "bg-".$tabIcon[$chkDate]["color"] : "")."'><i class='mdi ".((isset($tabIcon[$chkDate])) ? $tabIcon[$chkDate]["icon"] : "")."'></i> ".sql2date($txt,"jour")."</span></div>";
			
			}
		}
		else
		{
			if ($key=="risk")
			{
				$ret ="<style>.risqueREX th { width:140px; } td { width:140px; text-align: center; border: 1px solid #000000; font-weight: bold; }</style>";

				$ret.="<table class='risqueREX' style='margin-top:5px;'>";
				$ret.="<tr><th></th>";
				foreach($tabGrav as $i=>$d)
				{
					$ret.="<th>".$d."</th>";
				}
				$ret.="</tr>";

				$risk=$this->data["probability"].$this->data["gravity"];

				foreach($tabProb as $l=>$ln)
				{
					$ret.="<tr><th>".$ln."</th>";
					foreach($tabGrav as $c=>$cn)
					{
						$ret.="<td style='background-color:".$tabBg[$l*$c].";'><div id='risk_".$l.$c."' class='riskgrid'>".(($risk==$l.$c) ? "<i class='mdi mdi-checkbox-blank-circle'></i>" : "")."</div></td>";
					}
					$ret.="</tr>";
				}

				$ret.="</table>";
			}
			else if ($key=="owner")
			{
				$txt=$this->val($key);
				$res=new user_class($txt,$this->sql);
				$ret="<div>".$res->aff("fullname")."</div>";
			}
			else if ($key=="rex_id")
			{
				$rex=new rex_class($this->data["rex_id"],$sql);
				$ret=$rex->Aff("titre");

			}
			else if ($key=="paper_id")
			{
				$paper=new paper_core($this->data["paper_id"],$sql);
				$ret =($paper->val("controlled")=='oui') ? '<span class="paper-ref" title="Document contrôlé"><i class="mdi mdi-shield-check-outline"></i>'.$paper->ref()."</span> (v".$paper->val("version").") " : "";
				$ret.="<a href='/docs/folder?id=".$paper->val("id_folder")."&paper=".$paper->id."'>".$paper->val("title")."</a>";
				$ret.=(($paper->val("controlled")=='oui') && ($paper->val("status")=='draft')) ? ' <span class="paper-draft">Brouillon</span>' : "";

				/*
txtFiles=txtFiles+"<div class='doc-list-item paper-option link' onclick='selectPaper("+data.data[key].id+");return false;'>";
if (data.data[key].controlled=='oui')
{	
	txtFiles+='<span class="paper-ref" title="Document contrôlé"><i class="mdi mdi-shield-check-outline"></i>'+data.data[key].reference+'</span>';
	txtFiles+=' (v'+data.data[key].version+') '+data.data[key].status+' ';	
}
txtFiles=txtFiles+data.data[key].title;

if ((data.data[key].controlled=='oui') && (data.data[key].status=='draft'))
{	
	txtFiles+='<span class="paper-draft">Brouillon</span>';
}
*/
	
			}
			else if ($key=="ref")
			{
				$ret ="<a href='/securite/eventdetail?id=".$this->id."'>".$this->ref()."</a>";
			}
		}


		return $ret;
	}

	function ref()
	{
		return "E".CompleteTxt($this->id,3,"0");
	}
}


function ListEvents($sql,$fields=array())
{ global $MyOpt;

	$f=implode(",",$fields);
	$lst=array();
 
	$query="SELECT id".((count($fields)>0) ? ",".$f : "")." FROM ".$MyOpt["tbl"]."_evenement WHERE actif='oui'";
	$sql->Query($query);
	for($i=0; $i<$sql->rows; $i++)
	  { 
		$sql->GetRow($i);
		$lst[$i]["id"]=$sql->data["id"];
		if (count($fields)>0)
		{
			foreach ($fields as $f)
			{
				$lst[$i][$f]=$sql->data[$f];
			}
		}
	  }
	return $lst;
}




// Commentaires événements
class event_comment_class extends objet_core
{
	protected $table="evenement_comment";
	protected $mod="securite";
	protected $rub="eventdetail";

	protected $fields = Array(
		"id_event" => Array("type" => "numeric" ),
		"comment" => Array("type" => "text" ),
	);
}

function ListEvenementComment($sql,$id_event)
{
	return ListeObjets($sql,"evenement_comment",array("id"),array("actif"=>"oui","id_event"=>$id_event));
}

  
?>