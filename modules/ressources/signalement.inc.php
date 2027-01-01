<?php
	if (!GetDroit("ressource.signalement.read")) 
	{ FatalError("Accès non autorisé (ressource.signalement.read)"); }

// ---- Affiche le menu
	$aff_menu="";
	require_once(APP_ROOT."/modules/".$mod."/menu.inc.php");
	$tmpl_x->assign("aff_menu",$aff_menu);

// ----
	$id=checkVar("id","numeric");
	$rid=checkVar("rid","numeric");
	$vid=checkVar("vid","numeric");

    $tmpl_x->assign("is_creator",(GetDroit("ressource.ressource.create")) ? 1 : 0);
    $tmpl_x->assign("is_editor",(GetDroit("ressource.ressource.update")) ? 1 : 0);
    $tmpl_x->assign("id",$id);
    $tmpl_x->assign("rid",$rid);
    $tmpl_x->assign("vid",$vid);
    $tmpl_x->assign("fonc",$fonc);


// ---- Affecte les variables d'affichage

	$tmpl_x->parse("icone");
	$icone=$tmpl_x->text("icone");
	$tmpl_x->parse("infos");
	$infos=$tmpl_x->text("infos");
	$tmpl_x->parse("corps");
	$corps=$tmpl_x->text("corps");

