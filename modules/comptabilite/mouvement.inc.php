<?php
	if (!GetDroit("comptabilite.mouvement.read")) 
	{ FatalError("Accès non autorisé (comptabilite.mouvement.read)"); }

// ---- Affiche le menu
	$aff_menu="";
	require_once(APP_ROOT."/modules/".$mod."/menu.inc.php");
	$tmpl_x->assign("aff_menu",$aff_menu);

// ---- Parametre
    $tmpl_x->assign("banque_id",$MyOpt["uid_banque"]);
    $tmpl_x->assign("club_id",$MyOpt["uid_club"]);


// ---- Affecte les variables d'affichage

	$tmpl_x->parse("icone");
	$icone=$tmpl_x->text("icone");
	$tmpl_x->parse("infos");
	$infos=$tmpl_x->text("infos");
	$tmpl_x->parse("corps");
	$corps=$tmpl_x->text("corps");

