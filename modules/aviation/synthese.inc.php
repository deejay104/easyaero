<?
/*
	Easy Aero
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

<?
	require_once (APP_ROOT."/class/synthese.inc.php");
	require_once (APP_ROOT."/class/navigation.inc.php");
	require_once (APP_ROOT."/class/reservation.inc.php");
	require_once (APP_ROOT."/class/ressources.inc.php");
	require_once (APP_ROOT."/class/user.inc.php");

// ---- Initialise les variables
	$id=checkVar("id","numeric");
	$uid=checkVar("uid","numeric");
	$lid=checkVar("lid","numeric");
	$idvol=checkVar("idvol","numeric");
	$update=checkVar("update","numeric");

// ---- Annuler
	if ($fonc=="Annuler")
	{
		if ($idvol>0)
		{
			header('Location: /reservations/reservation?id='.$idvol, true, 303);
	    	exit;
		}
		$fiche=new synthese_class($id,$sql);
		header('Location: /aviation/syntheses?uid='.$fiche->val("uid_pilote"), true, 303);
		exit;
	}

// ---- Enregistrer
	$msg_erreur="";
	$msg_confirmation="";
	if (($fonc=="Enregistrer") && (GetDroit("aviation.synthese.update")))
	{
		$form_data=checkVar("form_data","array");
		$form_comp=checkVar("form_comp","array");
		$form_compec=checkVar("form_compec","array");
		$form_compold=checkVar("form_compold","array");
		$form_terrain=checkVar("form_terrain","array");
		$form_token=checkVar("token","varchar");

		// Vérifie le token
		$check_token=0;
		if ($form_token!="")
		{
			$check_token=verifyToken($form_token,"token_post",true);
			if ($check_token<1)
			{
				$fonc="";
			}
		}

		// Charge la fiche et met à jour les données
		$fiche=new synthese_class($id,$sql);
		if (count($form_data)>0)
		{
			foreach($form_data as $k=>$v)
		  	{
				$msg_erreur=$fiche->Valid($k,$v);
				
				affInformation($msg_erreur,"error");
		  	}
		}

		$n=$fiche->Save();
		if ($id==0)
		{
			$id=$fiche->id;
		}

		$tabok=array();
		if (is_array($form_compold))
		{
			foreach($form_compold as $i=>$s)
			{
				$exo=new exercice_class(0,$sql);
				$exo->Valid("idsynthese",$id);
				$exo->Valid("idexercice",$i);
				$exo->Valid("uid",$fiche->val("uid_pilote"));
				$exo->Valid("progression",$s["progression"]);
				$exo->Valid("progref","A");
				$exo->Save();
				$tabok[$i]="ok";
			}
		}
		if (is_array($form_comp))
		{
			foreach($form_comp as $i=>$s)
			{
				$prog=new exercice_prog_class($i,$sql);
				$exo=new exercice_class(0,$sql);
				
				if (!isset($tabok[$prog->val("idexercice")]))
				{
					$exo->Valid("idsynthese",$id);
					$exo->Valid("idexercice",$prog->val("idexercice"));
					$exo->Valid("uid",$fiche->val("uid_pilote"));
					$exo->Valid("progression",$s["progression"]);
					$exo->Valid("progref",$prog->val("progression"));
					$exo->Save();
					$tabok[$i]="ok";
				}
			}
		}
		if (is_array($form_compec))
		{
			foreach($form_compec as $i=>$s)
			{
				$exo=new exercice_class($i,$sql);
				$exo->Valid("progression",$s["progression"]);
				$exo->Save();
			}
		}

		if (is_array($form_terrain))
		{
			$lst_terrain=$fiche->listeTerrain();
			$tab_terrain=array();
			foreach($lst_terrain as $i=>$t)
			{
				$tab_terrain[$t]["id"]=$i;
				$tab_terrain[$t]["old"]=1;
				$tab_terrain[$t]["new"]=0;
			}

			foreach($form_terrain as $t=>$d)
			{
				$tab_terrain[$t]["new"]=$d;
				if (!isset($tab_terrain[$t]["id"]))
				{
					$tab_terrain[$t]["id"]=0;
				}
				if (!isset($tab_terrain[$t]["old"]))
				{
					$tab_terrain[$t]["old"]=0;
				}
			}

			foreach($tab_terrain as $t=>$d)
			{
				if ($d["old"]==$d["new"])
				{
					// do nothing - ";
				}
				else if (($d["old"]==1) && ($d["new"]==0))
				{
					// delete - ";
					$terrain=new terrain_class($d["id"],$sql);
					$terrain->Delete();
				}
				else if (($d["old"]==0) && ($d["new"]==1))
				{
					// : create - ";
					$terrain=new terrain_class(0,$sql);
					$terrain->Valid("nom",$t);
					$terrain->Valid("idresa",$fiche->val("idvol"));
					$terrain->Valid("idsynthese",$fiche->id);
					$terrain->Save();
				}
			}
		}

		header('Location: /aviation/synthese?id='.$id.'&uid='.$fiche->val("uid_pilote").'&update=1', true, 303);
    	exit;
	}

	if ($update>0)
	{
		affInformation("Vos données ont été enregistrées.","ok");
	}

// ---- Charge la fiche de synthèse
	$fiche=new synthese_class($id,$sql);

	if ((!GetDroit("aviation.synthese.read")) && ($fiche->val("uid_pilote")!=$gl_uid))
	{
		FatalError("Accès non autorisé (aviation.synthese.read)");
	}

// ---- Supprimer
	if ( ($fonc=="supprimer") && ($id>0)  && (GetDroit("aviation.synthese.delete")) )
	{
		$fiche->Delete();
		// Supprime les exercices
		$lst=ListeExercices($sql,$id);
		foreach($lst as $i=>$v)
		{
			$c_line=new exercice_class($v["id"],$sql);
			$c_line->Delete();
		}
		header('Location: /aviation/syntheses?uid='.$fiche->val("uid_pilote"), true, 303);
		exit;
	}


// ---- Affiche le menu
	$aff_menu="";
	require(APP_ROOT."/modules/".$mod."/menu.inc.php");
	$tmpl_x->assign("aff_menu",$aff_menu);


// ---- Affiche le sous-menu

	if ($idvol>0)
	{
		addPageMenu("","aviation","Retour",geturl("reservations","reservation","id=".$idvol),"mdi-keyboard-backspace",false);

	}
	else if ($uid>0)
	{
		addPageMenu("","aviation","Retour",geturl("aviation","syntheses","uid=".$uid."&lid=".$lid),"mdi-keyboard-backspace",false);
	}
	else
	{
		addPageMenu("","aviation","Retour",geturl("aviation","syntheses",""),"mdi-keyboard-backspace",false);
	}

// ---- Informations Users

	if (($fiche->val("idvol")==0) && ($idvol>0))
	{
		$fiche->Valid("idvol",$idvol);
	}

	if ($fiche->val("idvol")>0)
	{
		$resa=new resa_class($fiche->val("idvol"),$sql);

		if ($fiche->val("uid_pilote")==0)
		{
			$fiche->valid("uid_pilote",$resa->uid_pilote);
		}
		if ($fiche->val("uid_instructeur")==0)
		{
			$fiche->valid("uid_instructeur",$resa->uid_instructeur);
		}
		if ($fiche->val("uid_avion")==0)
		{
			$fiche->valid("uid_avion",$resa->uid_ressource);
		}
		if ($fiche->val("dte_vol")=="0000-00-00 00:00:00")
		{
			$fiche->valid("dte_vol",$resa->dte_deb);
		}	
	}
	else
	{
		$fiche->valid("uid_avion",0);
		if ($fiche->val("uid_pilote")==0)
		{
			$fiche->valid("uid_pilote",$uid);
		}
		if ($fiche->val("dte_vol")=="0000-00-00 00:00:00")
		{
			$fiche->valid("dte_vol",now());
		}
	}

	if ($uid==0)
	{
		$uid=$fiche->val("uid_pilote");
	}

	if ($fiche->val("idlivret")==0)
	{
		if ($lid==0)
		{
			$lst=ListeLivret($sql,$fiche->val("uid_pilote"));
			foreach($lst as $i=>$tmp)
			{
				$lid=$tmp["id"];
				break;				
			}
		}
		$fiche->valid("idlivret",$lid);
	}	


	$pil=new user_class($fiche->val("uid_pilote"),$sql);
	$ins=new user_class($fiche->val("uid_instructeur"),$sql);
	$livret=new livret_class($fiche->val("idlivret"),$sql);


	$tmpl_x->assign("form_id",$id);
	$tmpl_x->assign("prev_uid",$uid);
	$tmpl_x->assign("prev_idvol",$fiche->val("idvol"));

// ---- Signature de la synthèse
	$nonce=checkVar("nonce","varchar");

	if (($fonc=="Signature Instructeur") && ($fiche->val("nonce_instructeur")=="") )
	{

		$fiche->Valid("status","signed");
		$fiche->Valid("nonce_instructeur",$nonce);
		$fiche->Valid("sid_instructeur",$gl_uid);
		$fiche->Valid("sip_instructeur",$_SERVER[$MyOpt["ipfield"]]);
		$fiche->Valid("sdte_instructeur",now());

		$t=array("idvol","uid_pilote","uid_instructeur","uid_avion","status","type","dte_vol","module","nb_att","nb_rmg","tps_theo","sid_instructeur","sdte_instructeur","sip_instructeur","nonce_instructeur");
		$s=$fiche->sign($t);
		$fiche->Valid("skey_instructeur",$s);
		
		$n=$fiche->Save();

		header('Location: /aviation/synthese?id='.$id.'&uid='.$uid.'&update=1', true, 303);
    	exit;
	}
	
	if ( ($fonc=="Signature Elève")  && ($fiche->val("nonce_pilote")!=$nonce) )
	{
		$fiche->Valid("status","signed");
		$fiche->Valid("nonce_pilote",$nonce);
		$fiche->Valid("sid_pilote",$gl_uid);
		$fiche->Valid("sdte_pilote",now());
		$fiche->Valid("sip_pilote",$_SERVER[$MyOpt["ipfield"]]);
		$fiche->Valid("skey_pilote",$s);

		$t=array("idvol","uid_pilote","uid_instructeur","uid_avion","status","type","dte_vol","module","nb_att","nb_rmg","tps_theo","sid_pilote","sdte_pilote","sip_pilote","nonce_pilote");
		$s=$fiche->sign($t);
		$fiche->Valid("skey_pilote",$s);

		$n=$fiche->Save();

		header('Location: /aviation/synthese?id='.$id.'&uid='.$uid.'&update=1', true, 303);
    	exit;
	}


	$signed=false;
	if ($fiche->val("skey_instructeur")!="")
	{
		$signed=true;
	}
	if ($fiche->val("skey_pilote")!="")
	{
		$signed=true;
	}


	$ok=false;
	if (GetDroit("aviation.synthese.delete"))
	{
		$ok=true;
	}

	if ((GetDroit("aviation.synthese.sign")) && (!$signed))
	{
		$ok=true;
	}
	if (($fiche->val("uid_pilote")==$gl_uid) && (!$signed))
	{
		$ok=true;
	}

	if ($ok)
	{
		addPageMenu("","aviation","Supprimer",geturl("aviation","synthese","fonc=supprimer&id=".$id."&uid=".$uid."&idvol=".$idvol),"mdi-delete",false,"","","outline-danger");
	}

// ---- Affiche la fiche
	
	$typeaff="form";
	if ($signed)
	{
		$typeaff="html";
	}
	else
	{
		$tmpl_x->parse("corps.add_exercicepeda");
		$tmpl_x->parse("corps.add_exercice");
		$tmpl_x->parse("corps.add_panne");
	}

	$fiche->Render("form",$typeaff);

// ---- Affiche les terrains visités
	$lst_terrain=$fiche->listeTerrain();
	foreach($lst_terrain as $i=>$t)
	{
		$tmpl_x->assign("terrain",$t);
		$tmpl_x->parse("corps.lst_terrain");
	}


// ---- Charge les exercices non acquis

    if (($id==0) && ($fiche->val("idvol")>0))
	{
		$lst=ListeExercicesNonAcquis($sql,$id,$fiche->val("uid_pilote"));

		foreach($lst as $i=>$v)
		{
			$c_conf=new exercice_conf_class($v["idexercice"],$sql);
			$c_line=new exercice_class(0,$sql);

			$tmpl_x->assign("aff_exo_description",$c_conf->Aff("description"));
			$tmpl_x->assign("form_progression",$c_line->Aff("progression",$typeaff,"form_compold[".$v["idexercice"]."]"));

			if ($v["progref"]!=$v["progression"])
			{
				$tmpl_x->assign("form_progref", "<div>(<i class='mdi mdi-alert-circle-outline' style='font-size:16px;'></i> aurait déjà du être Acquis)</div>");
				$tmpl_x->assign("form_color", "background-color:#".$MyOpt["styleColor"]["msgboxBackgroundError"]);
			}
			else
			{
				$tmpl_x->assign("form_progref", "");
				$tmpl_x->assign("form_color", "");
			}

			if ($c_conf->val("type")=="panne")
			{
				$tmpl_x->parse("corps.lst_panne");
			}
			else if ($c_conf->val("type")=="exercice")
			{
				$tmpl_x->parse("corps.lst_exercice");
			}
			else
			{
				$tmpl_x->parse("corps.lst_pedagogique");
			}
		}
	}


// ---- Charge les exercices de la fiche de synthèse
	$lst=ListeExercices($sql,$id);

	foreach($lst as $i=>$v)
	{

		$c_conf=new exercice_conf_class($v["idexercice"],$sql);
		$c_line=new exercice_class($v["id"],$sql);

		$render=$typeaff;
		$tmpl_x->assign("aff_id",$v["id"]);
		$tmpl_x->assign("aff_exo_description",$c_conf->Aff("description"));
		$tmpl_x->assign("form_progression",$c_line->Aff("progression",$typeaff,"form_compec[".$v["id"]."]",$render,$v["id"]."_"));

		if (($c_line->val("progref")!=$c_line->val("progression")) && ($c_line->val("progref")=="A"))
		{
			$tmpl_x->assign("form_progref", "<div>(<i class='mdi mdi-alert-circle-outline' style='font-size:16px;'></i> devrait être ".$c_line->aff("progref").")</div>");
			$tmpl_x->assign("form_color", "background-color:#".$MyOpt["styleColor"]["msgboxBackgroundError"]);
		}
		else if (($c_line->val("progression")=="V") && ($c_line->val("progref")=="E"))
		{
			$tmpl_x->assign("form_progref", "<div>(<i class='mdi mdi-alert-circle-outline' style='font-size:16px;'></i> devrait être ".$c_line->aff("progref").")</div>");
			$tmpl_x->assign("form_color", "background-color:#".$MyOpt["styleColor"]["msgboxBackgroundError"]);
		}
		else
		{
			$tmpl_x->assign("form_progref", "");
			$tmpl_x->assign("form_color", "");
		}

		if ($c_conf->val("type")=="panne")
		{
			if ((GetDroit("aviation.exercice.delete")) && (!$signed))
			{
				$tmpl_x->parse("corps.lst_panne.lst_panne_delete");
			}
			$tmpl_x->parse("corps.lst_panne");
		}
		else if ($c_conf->val("type")=="exercice")
		{
			if ((GetDroit("aviation.exercice.delete")) && (!$signed))
			{
				$tmpl_x->parse("corps.lst_exercice.lst_exercice_delete");
			}
			$tmpl_x->parse("corps.lst_exercice");
		}
		else
		{
			if ((GetDroit("aviation.exercice.delete")) && (!$signed))
			{
				$tmpl_x->parse("corps.lst_pedagogique.lst_delete");
			}
			$tmpl_x->parse("corps.lst_pedagogique");
		}
	}




// ---- Calcul totaux
	$tmpl_x->assign("form_total_att",$fiche->NbAtt($fiche->val("dte_vol")));
	$tmpl_x->assign("form_total_rmg",$fiche->NbRmg($fiche->val("dte_vol")));
	$tmpl_x->assign("form_total_theo",AffTemps($fiche->TotalTheorie($fiche->val("dte_vol"))));
	$tmpl_x->assign("form_cumuldc",$livret->AffNbHeures($fiche->val("dte_vol"),"dc"));
	$tmpl_x->assign("form_cumulsolo",$livret->AffNbHeures($fiche->val("dte_vol"),"solo"));

// ---- Affiche les paramètres
	$tmpl_x->assign("form_idformation",$livret->val("idformation"));

	$tmpl_x->assign("form_nonce",bin2hex(random_bytes(16)));
	$tmpl_x->assign("form_idvol",$fiche->val("idvol"));
	$tmpl_x->assign("form_id_pilote",$fiche->val("uid_pilote"));
	$tmpl_x->assign("form_id_instructeur",$fiche->val("uid_instructeur"));
	$tmpl_x->assign("form_id_avion",$fiche->val("uid_avion"));
	$tmpl_x->assign("form_dte_vol",$fiche->val("dte_vol"));
	
	$tmpl_x->assign("form_eleve",$pil->aff("fullname"));
	$tmpl_x->assign("form_instructeur",$ins->aff("fullname"));
	$tmpl_x->assign("form_dtevol",$fiche->aff("dte_vol"));
	$tmpl_x->assign("form_duree",AffTemps($fiche->temps()));

	$ress=new ress_class($fiche->val("uid_avion"),$sql);
	$tmpl_x->assign("form_immat",$ress->Aff("immatriculation"));
	
	$tmpl_x->assign("post_token", generateToken($gl_uid,5,$base="token_post"));
	
	if ($typeaff=="form")
	{
		$tmpl_x->parse("corps.aff_addcomp");
		$tmpl_x->parse("corps.submit");
	}

// ---- Signature

	if ((GetDroit("aviation.synthese.sign")) && ($fiche->val("skey_instructeur")=="") && ($id>0))
	{
		$tmpl_x->parse("corps.signinst"); 
	}
	else if ($fiche->val("skey_instructeur")!="") 
	{
		$usr=new user_class($fiche->data["sid_instructeur"],$sql);

		$tmpl_x->assign("form_signinst_name",$usr->aff("fullname"));
		$tmpl_x->assign("form_signinst_dte",$fiche->aff("sdte_instructeur"));

		$t=array("idvol","uid_pilote","uid_instructeur","uid_avion","status","type","dte_vol","module","nb_att","nb_rmg","tps_theo","sid_instructeur","sdte_instructeur","sip_instructeur","nonce_instructeur");
		$hash=$fiche->sign($t);

		$tmpl_x->assign("form_signinst_key",($hash==$fiche->val("skey_instructeur")) ? "mdi-lock-outline" : "mdi-alert-circle-outline");
		$tmpl_x->assign("form_signinst_style",($hash==$fiche->val("skey_instructeur")) ? "" : "style='color:red;'");
		
		$tmpl_x->parse("corps.signedinst"); 
	}
	
	if ((GetDroit("aviation.synthese.sign") || ($fiche->val("uid_pilote")==$gl_uid)) && ($fiche->val("skey_pilote")=="") && ($id>0) && ($fiche->val("skey_instructeur")!="") )
	{
		$tmpl_x->parse("corps.signeleve"); 
	}
	else if ($fiche->val("skey_pilote")!="") 
	{
		$usr=new user_class($fiche->data["sid_pilote"],$sql);

		$tmpl_x->assign("form_signeleve_name",$usr->aff("fullname"));
		$tmpl_x->assign("form_signeleve_dte",$fiche->aff("sdte_pilote"));

		$t=array("idvol","uid_pilote","uid_instructeur","uid_avion","status","type","dte_vol","module","nb_att","nb_rmg","tps_theo","sid_pilote","sdte_pilote","sip_pilote","nonce_pilote");
		$hash=$fiche->sign($t);

		$tmpl_x->assign("form_signeleve_key",($hash==$fiche->val("skey_pilote")) ? "mdi-lock-outline" : "mdi-alert-circle-outline");
		$tmpl_x->assign("form_signeleve_style",($hash==$fiche->val("skey_pilote")) ? "" : "style='color:red;'");

		$tmpl_x->parse("corps.signedeleve"); 
	}
	
// ---- Affecte les variables d'affichage
	$tmpl_x->parse("icone");
	$icone=$tmpl_x->text("icone");
	$tmpl_x->parse("infos");
	$infos=$tmpl_x->text("infos");
	$tmpl_x->parse("corps");
	$corps=$tmpl_x->text("corps");

?>