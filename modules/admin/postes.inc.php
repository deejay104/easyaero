<?php
/*
    Easy-Aero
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
?>

<?php
	if (!GetDroit("AccesConfigPostes")) { FatalError("Accès non autorisé (AccesConfigPostes)"); }


// ---- Affiche le menu
	$aff_menu="";
	require_once(CORE_ROOT."/modules/".$mod."/menu.inc.php");
	$tmpl_x->assign("aff_menu",$aff_menu);

	$form_poste=checkVar("form_poste","array");

// ---- Enregistre les modifications
	if ( ($fonc=="Enregistrer") && (is_array($form_poste)) )
	{
		$form_poste=checkVar("form_poste","array");
		$form_ordre=checkVar("form_ordre","array");
		$form_compte=checkVar("form_compte","array");
		$form_debiteur=checkVar("form_debiteur","array");
		$form_crediteur=checkVar("form_crediteur","array");
		$form_montant=checkVar("form_montant","array");
		
	  	foreach($form_poste as $id=>$description)
	  	{
			if (trim($description)!="")
			{
				$t=array(
					"ordre"=>substr(trim($form_ordre[$id]),0,4),
					"description"=>addslashes(trim($description)),
					"compte"=>$form_compte[$id],
					"debiteur"=>$form_debiteur[$id],
					"crediteur"=>$form_crediteur[$id],
					"montant"=>$form_montant[$id]
				);
				$sql->Edit("poste",$MyOpt["tbl"]."_poste",$id,$t);
			}
	  	}
		header('Location: /admin/postes', true, 303);
    	exit;
	}

// ---- Supprime un poste
	if ($fonc=="delete")
	{
		$id=checkVar("id","numeric");
		if ($id>0)
		{
			$sql->Edit("poste",$MyOpt["tbl"]."_poste",$id,array("actif"=>"non"));		
		}
		header('Location: /admin/postes', true, 303);
    	exit;			
	}

// ---- Affiche la page demandée
	$lstcompte=array();
	$query = "SELECT * FROM ".$MyOpt["tbl"]."_numcompte WHERE actif='oui' ORDER BY numcpt";
	$sql->Query($query);
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$lstcompte[$sql->data["numcpt"]]=$sql->data["description"];
	}

	$lstusr=array();
	$query = "SELECT * FROM ".$MyOpt["tbl"]."_utilisateurs AS usr WHERE actif='oui' AND virtuel='oui' ORDER BY prenom,nom";
	$sql->Query($query);
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);
		$lstusr[$sql->data["id"]]=$sql->data["nom"];
	}



	// Liste des postes
	$query = "SELECT * FROM ".$MyOpt["tbl"]."_poste WHERE actif='oui' ORDER BY ordre,description";
	$sql->Query($query);
	for($i=0; $i<$sql->rows; $i++)
	{ 
		$sql->GetRow($i);

		$tmpl_x->assign("form_id", $sql->data["id"]);
		$tmpl_x->assign("ordre_poste", $sql->data["ordre"]);
		$tmpl_x->assign("nom_poste", $sql->data["description"]);

		$tmpl_x->assign("chk_debiteur_0", "");
		$tmpl_x->assign("chk_debiteur_B", "");
		$tmpl_x->assign("chk_debiteur_C", "");
		$tmpl_x->assign("chk_debiteur_".$sql->data["debiteur"], "selected");

		$tmpl_x->assign("chk_crediteur_0", "");
		$tmpl_x->assign("chk_crediteur_B", "");
		$tmpl_x->assign("chk_crediteur_C", "");
		$tmpl_x->assign("chk_crediteur_".$sql->data["crediteur"], "selected");

		$tmpl_x->assign("montant_poste", $sql->data["montant"]);

		foreach($lstcompte as $numcpt=>$desc)
		{
			$tmpl_x->assign("form_numcpt", $numcpt);
			$tmpl_x->assign("form_compte", $numcpt."-".$desc);
			$tmpl_x->assign("chk_compte", "");
			if ($sql->data["compte"]==$numcpt)
			{
				$tmpl_x->assign("chk_compte", "selected");
			}
			$tmpl_x->parse("corps.lst_poste.lst_compte");
		}

		foreach($lstusr as $id=>$name)
		{
			$tmpl_x->assign("form_virtual_id", $id);
			$tmpl_x->assign("form_virtual_name", strtoupper($name));

			if ($sql->data["debiteur"]==$id)
			{
				$tmpl_x->assign("chk_debiteur_id", "selected");
			}
			else
			{
				$tmpl_x->assign("chk_debiteur_id", "");
			}

			if ($sql->data["crediteur"]==$id)
			{
				$tmpl_x->assign("chk_crediteur_id", "selected");
			}
			else
			{
				$tmpl_x->assign("chk_crediteur_id", "");
			}

			$tmpl_x->parse("corps.lst_poste.lst_virtuel_debiteur");
			$tmpl_x->parse("corps.lst_poste.lst_virtuel_crediteur");
		}


		$tmpl_x->parse("corps.lst_poste");
	}

	// Ligne vide

	$tmpl_x->assign("form_id", "0");
	$tmpl_x->assign("ordre_poste", "");
	$tmpl_x->assign("nom_poste", "");
	$tmpl_x->assign("nom_compte", "");

	$tmpl_x->assign("chk_debiteur_0", "");
	$tmpl_x->assign("chk_debiteur_B", "");
	$tmpl_x->assign("chk_debiteur_C", "");

	$tmpl_x->assign("chk_crediteur_0", "");
	$tmpl_x->assign("chk_crediteur_B", "");
	$tmpl_x->assign("chk_crediteur_C", "");

	$tmpl_x->assign("montant_poste", "0");

	$tmpl_x->parse("corps.lst_poste");


// ---- Affecte les variables d'affichage
	$tmpl_x->parse("icone");
	$icone=$tmpl_x->text("icone");
	$tmpl_x->parse("infos");
	$infos=$tmpl_x->text("infos");
	$tmpl_x->parse("corps");
	$corps=$tmpl_x->text("corps");

?>
