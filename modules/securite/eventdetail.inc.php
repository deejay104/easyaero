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
	require_once (APP_ROOT."/class/evenement.inc.php");
	require_once (APP_ROOT."/class/rex.inc.php");
	require_once (APP_ROOT."/class/user.inc.php");

	require_once (CORE_ROOT."/class/document.inc.php");

// ---- Vérifie le droit d'accès
	if (!GetDroit("securite.event.read")) 
	{ FatalError("Accès non autorisé (securite.event.read)"); }

// ---- Vérifie les variables
	$id=checkVar("id","numeric");
	$idrex=checkVar("idrex","numeric");
	$form_data=checkVar("form_data","array");

	$msg_erreur="";
	$msg_confirmation="";

// ---- Sauvegarde
	if ($fonc=="Enregistrer")
	{
		if ( ($id==0) && (!GetDroit("securite.event.create")) )
		{ FatalError("Accès non autorisé (securite.rex.create)"); }

		if ( ($id>0) && (!GetDroit("securite.event.update")) )
		{ FatalError("Accès non autorisé (securite.rex.update)"); }

		$event=new event_class($id,$sql);
		if (count($form_data)>0)
		{
			foreach($form_data as $k=>$v)
		  	{
		  		$msg_erreur.=$event->Valid($k,$v);
		  	}
			$msg_confirmation.="Vos données ont été enregistrées.<BR>";
		}
        $event->Save();
		header('Location: /securite/eventdetail?id='.$event->id, true, 303);
    	exit;
	}
// ---- Annuler
	if ($fonc=="Annuler")
	{
		header('Location: /securite/eventdetail?id='.$id, true, 303);
		exit;
	}

// ---- Notifier
/*
    if ($fonc=="notifier")
	{
		$event=new rex_class($id,$sql);
		$tabvar=array(
			"url"=>$event->url(),
		);

		SendMailFromFile("","",array(),$event->val("titre"),$tabvar,"rex","","actualite");
		$msg_confirmation.="Les membres vont être notifiés de ce REX";
	}
*/

// ---- Suppression
	/*
	if ($fonc=="supprimer")
	{
		$event=new event_class($id,$sql);
		$event->Delete();
		header('Location: /securite/events', true, 303);
    	exit;
	}
	*/
// ---- Affiche le menu
	$aff_menu="";
	require_once(APP_ROOT."/modules/".$mod."/menu.inc.php");
	$tmpl_x->assign("aff_menu",$aff_menu);
	

// ---- Type d'affichage

	$typeaff="aff";
	if ( (($id==0) || ($fonc=="editer")) && ((GetDroit("securite.event.create")) || (GetDroit("securite.event.update"))) )
	{
		$typeaff="form";
		$tmpl_x->parse("corps.form_submit");
	}

// ---- Affiche les informations
	$event=new event_class($id,$sql);
	$tmpl_x->assign("id",$id);

	if ($idrex>0)
	{
		$event->valid("rex_id",$idrex);
	}

	foreach($event->data as $k=>$v)
	{
		$tmpl_x->assign("form_".$k,$event->Aff($k,$typeaff));
	}
	$tmpl_x->assign("form_ref",$event->ref());


	// Dernière mise à jour
	$maj=new user_class($event->uid_maj,$sql);
	$tmpl_x->assign("info_maj", $maj->aff("fullname")." le ".sql2date($event->dte_maj));

// ---- Messages
	if ($msg_erreur!="")
	{
		affInformation($msg_erreur,"error");
	}		

	if ($msg_confirmation!="")
	{
		affInformation($msg_confirmation,"ok");
	}

// ---- Menus
	addPageMenu("","securite","Liste",geturl("securite","events",""),"mdi-keyboard-backspace",false);

	if (GetDroit("securite.event.update"))
	{
		addPageMenu("","securite","Modifier",geturl("securite","eventdetail","fonc=editer&id=".$id),"",($fonc=="editer") ? true : false);
	}
	/*
	if (GetDroit("securite.event.delete"))
	{
		addPageMenu("","securite","Supprimer",geturl("securite","eventdetail","fonc=supprimer&id=".$id),"",false,"","","outline-danger");
	}	
	*/
	if (GetDroit("securite.event.update"))
	{
		addPageMenu("",$mod,"Commentaire","","",false,"","addComment()");
	}

// ---- Infos de dernières maj
	$usrmaj = new user_class($event->uid_maj,$sql);
	$tmpl_x->assign("form_dte_maj", sql2date($event->dte_maj,"jour"));



// ---- Commentaires
	if ($id>0)
	{
		$lst=ListEvenementComment($sql,$event->id);
		foreach($lst as $item)
		{
			$comment=new event_comment_class($item["id"],$sql);

			$usr=new user_core($comment->uid_creat,$sql);
			$author=$usr->Val("fullname");

			$lstdoc=ListDocument($sql,$comment->uid_creat,"avatar");

			if (count($lstdoc)>0)
			{
				$img=new document_core($lstdoc[0],$sql);
				$avatar=$img->GenerePath(64,64);
			}
			else
			{
				$avatar="static/images/icn64_membre.png";
			}

			$tmpl_x->assign("comment_author", $author);
			$tmpl_x->assign("comment_date", date("d/m/Y H:i",strtotime($comment->dte_creat)));
			$tmpl_x->assign("comment_text", nl2br($comment->val("comment")));
			$tmpl_x->assign("comment_avatar", $avatar);
			$tmpl_x->parse("corps.lst_comment");
		}
	}

// ---- Affecte les variables d'affichage
	$tmpl_x->parse("icone");
	$icone=$tmpl_x->text("icone");
	$tmpl_x->parse("infos");
	$infos=$tmpl_x->text("infos");
	$tmpl_x->parse("corps");
	$corps=$tmpl_x->text("corps");


?>