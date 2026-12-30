<?
// ---------------------------------------------------------------------------------------------
//   Facturation
//     (@Revision: $usr$ )
// ---------------------------------------------------------------------------------------------
//   Variables  :
//	$uid - id user
//	$facid - id facture	
// ---------------------------------------------------------------------------------------------
/*
    SoceIt v2.2
    Copyright (C) 2012 Matthieu Isorez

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
	if ((!GetDroit("facturation.facture.read")) && (!GetMyId($fac->uid)))
	  { FatalError("Accès non autorisé (AccesFactures)"); }


  	require_once (APP_ROOT."/class/facture.inc.php");
	require_once (APP_ROOT."/class/compte.inc.php");
	require_once (APP_ROOT."/class/user.inc.php");

// ---- Initialise les variables


	$uid=checkVar("uid","numeric");
	$hideline=checkVar("hideline","numeric");
	$facid=checkVar("facid","numeric");
	$texte_paiement=checkVar("texte_paiement","varchar");
	$form_facture=checkVar("form_facture","array");


// ---- Création d'une facture
	if (($fonc=="Enregistrer") && GetDroit("facturation.facture.update"))
	{
		$fac = new facture_class(0,$sql);
		// Enregistre les valeurs
		$fac->uid=$uid;

		// Enregistre les lignes
		$i=0;
		$total=0;
	  	if (is_array($form_facture))
		{
			foreach($form_facture as $idcpt=>$val)
			{
				$fac->lignes[$i]["id"]=$idcpt;
				$fac->lignes[$i]["montant"]=$val;
		  	  	$total=$total+$val*1;
		  	  	$i=$i+1;
			}
		}

		// Sauvegarde la facture  
		$fac->Save();
		$facid=$fac->id;

		header('Location: /facturation', true, 303);
    	exit;
	}

// ---- Masque une ligne
	if (($hideline>0) && GetDroit("facturation.facture.update"))
	{
		$query="UPDATE ".PREFIX_TBL."_compte SET facture='NOFAC' WHERE id='".$hideline."'";
		$sql->Update($query);
	}

// ---- Relance une facture
	if (($fonc=="relance") && ($facid>0) && (GetDroit("facturation.facture.update")))
	{
		// $query ="SELECT factures.*, utilisateurs.id AS myid, utilisateurs.prenom, utilisateurs.nom, utilisateurs.mail FROM ".PREFIX_TBL."_factures AS factures LEFT JOIN ".PREFIX_TBL."_utilisateurs AS utilisateurs ON factures.uid=utilisateurs.id WHERE factures.id='$facid' ";
		//$query.=" AND utilisateurs.id=162 ";
		// $val=$sql->QueryRow($query);

		$tmail=file("config/mail.relance.txt");

		$mail = '';
		foreach($tmail as $ligne)
		  { $mail.=$ligne; }

		$mail=str_replace("{facnum}",$facid,nl2br($mail));
		$mail=str_replace("{facdate}",$tabMois[date("n",strtotime($fac->dte))]." ".date("Y",strtotime($fac->dte)),$mail);

		// Charge la facture en PDF
		$fac = new facture_class($facid,$sql);
		$fac->ChargeLignes();
		$fac->ChargeReglements();
		$attach[0]["nom"]="facture.pdf";
		$attach[0]["type"]="text";
		$attach[0]["mime"]="text/plain";
		$attach[0]["data"]=$fac->FacturePDF("S");

		$usr = new user_class($fac->uid,$sql);

		MyMail($from,$usr->mail,"","[".$MyOpt["site_title"]."] : Relance facture ".$facid." pour ".$tabMois[date("n",strtotime($fac->dte))]." ".date("Y",strtotime($fac->dte)),$mail,"",$attach);

		$tmpl_x->parse("corps.msgok");
	}

// ---- Charge la facture
	$fac=new facture_class($facid,$sql);

	if ($facid=="")
	{
		$fac->uid=$uid;
	}



	$fac->ChargeLignes();
	$fac->ChargeReglements();

// ---- Paiement d'une facture
	if ((($fonc=="Chèque") || ($fonc=="Virement") || ($fonc=="Prélèvement") || ($fonc=="Compte")) && ($facid!="") && GetDroit("facturation.facture.update") )
	{
		$restant=$fac->Restant();

		$montant=checkVar("montant","varchar",10);
		$montantcpt=checkVar("montantcpt","varchar",10);

		if ($fonc=="Compte")
		{
		  	$montant=$montantcpt;
		}

		if (abs($montant)<=abs($restant))
		{

// Utiliser la classe de compte
// Charger $usr par la valeur présente dans la facture
			
			// Rembourse le compte membre
			if ($fonc=="Compte")
			{
				// $query="SELECT description FROM ".PREFIX_TBL."_poste WHERE id='".$MyOpt["id_PosteFacture"]."'";
				// $res2=$sql->QueryRow($query);
		 	  	// $query="INSERT INTO ".PREFIX_TBL."_compte SET uid='".$usr."', tiers='".$usr."', montant='-".$montant."', poste='".$res2["description"]."', commentaire='Prélèvement compte pour facture $facid', date_valeur='".now()."', facture='NOFAC', rembfact='', uid_creat='$uid', date_creat='".now()."'";
				// $sql->Insert($query);
		 	  	// $query="INSERT INTO ".PREFIX_TBL."_compte SET uid='".$usr."', tiers='".$usr."', montant='".$montant."', poste='".$res2["description"]."', commentaire='Règlement facture $facid (".$fonc.")', date_valeur='".now()."', facture='NOFAC', rembfact='$facid', uid_creat='$gl_uid', date_creat='".now()."'";
				// $sql->Insert($query);

// La classe facture initialise le champ rembfact pour les 2 lignes
// A voir si on fait 2 mouvements en passant par le compte banque ou club ?
// Ca marche mais ca ajoute de fausses lignes 
				$usrfac = new user_class($fac->uid,$sql,false);
				$mvt = new compte_class(0,$sql);
			/*
				$ventilations=array();
				$ventilations["ventilation"]="debiteur";
				$ventilations["lines"][0]["uid"]=$ventil["uid"];
				$ventilations["lines"][0]["tiers"]=$ventil["tiers"];
				$ventilations["lines"][0]["poste"]=$ventil["poste"];
				$ventilations["lines"][0]["montant"]=$ventil["montant"];
			*/	

				$mvt->Generate($usrfac->idcpt,$MyOpt["id_PosteFacture"],"Règlement facture ".$facid." (".$fonc.")",date("Y-m-d"),$montant,$ventilations,'NOFAC',$facid);
				$mvt->mvt=array();
				$mvt->mvt[0]["uid"]=$usrfac->idcpt;
				$mvt->mvt[0]["tiers"]=$usrfac->idcpt;
				$mvt->mvt[0]["montant"]=-$montant;
				$mvt->mvt[0]["poste"]=$MyOpt["id_PosteFacture"];
				$mvt->mvt[0]["facture"]="NOFAC";
				$mvt->mvt[0]["rembfact"]="";

				$mvt->mvt[1]["uid"]=$usrfac->idcpt;
				$mvt->mvt[1]["tiers"]=$usrfac->idcpt;
				$mvt->mvt[1]["montant"]=$montant;
				$mvt->mvt[1]["poste"]=$MyOpt["id_PosteFacture"];
				$mvt->mvt[1]["facture"]="NOFAC";
				$mvt->mvt[1]["rembfact"]=$facid;
				$mvt->ventilation=json_encode($mvt->mvt);

				$mvt->Save();
				$mvt->Debite();
				
			}
			else
			{
				$usrfac = new user_class($fac->uid,$sql,false);
				$mvt = new compte_class(0,$sql);

				$mvt->Generate($usrfac->idcpt,$MyOpt["id_PosteFacture"],"Règlement facture ".$facid." (".$fonc.")",date("Y-m-d"),$montant,array(),'NOFAC',$facid);
				$mvt->Save();
				$mvt->Debite();

				// $query="INSERT INTO ".PREFIX_TBL."_compte SET uid='$usr', tiers='".$MyOpt["uid_banque"]."', montant='".$montant."', poste='".$res2["description"]."', commentaire='Règlement facture $facid (".$fonc.")', date_valeur='".now()."', facture='NOFAC', rembfact='$facid', uid_creat='$uid', date_creat='".now()."'";
				// $sql->Insert($query);
		 	  	// $query="INSERT INTO ".PREFIX_TBL."_compte SET uid='".$MyOpt["uid_banque"]."', tiers='$usr', montant='-".$montant."', poste='".$res2["description"]."', commentaire='Règlement facture $facid (".$fonc.")', date_valeur='".now()."', facture='NOFAC', rembfact='$facid', uid_creat='$gl_uid', date_creat='".now()."'";
				// $sql->Insert($query);

				if ($MyOpt["CompenseClub"]=="on")
				  {
				  	$facusr=new user_class($fac->uid,$sql);
				  	
					// Compte le compte du club
			 	  	$query="INSERT INTO ".PREFIX_TBL."_compte SET uid='".$MyOpt["uid_club"]."', tiers='".$MyOpt["uid_banque"]."', montant='-".$montant."', poste='".$res2["description"]."', commentaire='Facture $facid (".$facusr->fullname.")', date_valeur='".now()."', facture='$facid', uid_creat='$gl_uid', date_creat='".now()."'";
					$sql->Insert($query);
			 	  	$query="INSERT INTO ".PREFIX_TBL."_compte SET uid='".$MyOpt["uid_banque"]."', tiers='".$MyOpt["uid_club"]."', montant='".$montant."', poste='".$res2["description"]."', commentaire='Facture $facid (".$facusr->fullname.")', date_valeur='".now()."', facture='$facid', uid_creat='$uid', date_creat='".now()."'";
					$sql->Insert($query);
				  }
			}


			header('Location: /facturation', true, 303);
			exit;
		}
		else
		{
		  	echo "Le montant dépasse le restant à payer";
		}
	}

// ---- Liste des comptes
	if (GetDroit("facturation.facture.read"))
	{
		if (!isset($uid))
		{
			$uid=$gl_uid;
		}

		$lst=ListActiveUsers($sql,"std",$MyOpt["restrict"]["facturation"],"");
	
		foreach($lst as $i=>$tmpuid)
		  {
		  	$resusr=new user_class($tmpuid,$sql);
			$tmpl_x->assign("id_compte", $resusr->id);
			$tmpl_x->assign("chk_compte", ($resusr->id==$uid) ? "selected" : "") ;
			$tmpl_x->assign("nom_compte", $resusr->fullname);
			$tmpl_x->parse("corps.aff_compte.lst_compte");
		}
		$tmpl_x->parse("corps.aff_compte");
	}
	else
	{
	  	$uid=$gl_uid;
	}


// ---- Affiche la facture demandée
	$tmpl_x->assign("id_facture",$facid);

	// Nom de l'utilisateur
	$cptusr=new user_class($uid,$sql);
	$tmpl_x->assign("nom_compte", $cptusr->Aff("prenom")." ".$cptusr->Aff("nom"));
	$tmpl_x->assign("id_user",$uid);

	// Définition des variables
	$myColor[0]="F0F0F0";
	$myColor[1]="F7F7F7";
	// if (!is_numeric($start))
	  // { $start = 0; }

	$tmpl_x->assign("titre_facture",$fac->comment);

// ---- Affiche les lignes de factures
	$col=1;
	$nb=0;
	$tot=0;
	if (is_array($fac->lignes))
	{
		foreach($fac->lignes as $i=>$v)
		{
			$tmpl_x->assign("ligne_color", $myColor[$col]);
			$col=1-$col;
			$tmpl_x->assign("id_ligne", $v["id"]);
			$tmpl_x->assign("designation_ligne", htmlentities($v["mouvement"],ENT_HTML5,"UTF-8"));
			$tmpl_x->assign("comment_ligne", htmlentities($v["commentaire"],ENT_HTML5,"UTF-8"));
			$tmpl_x->assign("date_ligne", date("d/m/Y",strtotime($v["date_valeur"])));
			$tmpl_x->assign("aff_montant_ligne", htmlentities(AffMontant(round(-$v["montant"],2)),ENT_HTML5,"UTF-8"));
			$tmpl_x->assign("montant_ligne", htmlentities(round(-$v["montant"],2),ENT_HTML5,"UTF-8"));
	
			if ($facid=="")
			{
				$tmpl_x->assign("chk_ligne", "checked");
				$tmpl_x->parse("corps.lst_ligne.edit_ligne");
			}
	
			$tmpl_x->parse("corps.lst_ligne");
			$nb=$nb+1;
			$tot=$tot+round(-$v["montant"],2);
		}
	}

	$r=$fac->restant();
	$c=$cptusr->CalcSolde();
	$tmpl_x->assign("texte_paiement",$texte_paiement);
	$tmpl_x->assign("total_facture",AffMontant(round($fac->total,2)));
	$tmpl_x->assign("reste_facture",AffMontant(($facid=="") ? $tot : $r));
	$tmpl_x->assign("reste_facture1",$r);
	$tmpl_x->assign("reste_facture2",($r>$c) ? $c : $r);
	$tmpl_x->assign("reste_compte",AffMontant($c));

	$fac->updateTotal();

	if ($fac->restant()==0)
	  {
		$fac->Paye();
	  }
	else
	  {
		$fac->NonPaye();
	  }

// ---- Affiche les reglements
	$col=1;
	$fac->ChargeReglements();
	if (is_array($fac->reglements))
	{
		foreach($fac->reglements as $i=>$v)
		{
			$tmpl_x->assign("ligne_color", $myColor[$col]);
			$col=1-$col;
			$tmpl_x->assign("id_ligne", $v["id"]);
			$tmpl_x->assign("designation_ligne", htmlentities($v["mouvement"]));
			$tmpl_x->assign("comment_ligne", htmlentities($v["commentaire"]));
			$tmpl_x->assign("date_ligne", date("d/m/Y",strtotime($v["date_valeur"])));
			$tmpl_x->assign("montant_ligne", AffMontant(htmlentities(round($v["montant"],2))));

			$tmpl_x->parse("corps.show_facture.lst_reglement");
		}
	}

// ---- Affiche les blocs de la page
	if (($facid=="") && ($uid>0) && ($nb>0))
	  { 
		if (!GetDroit("CreeFacture"))
		  { FatalError("Accès non autorisé à cette facture (CreerFacture)"); }
		if  ($nb>0)
		  {
		  	$tmpl_x->parse("corps.edit_facture");
			$tmpl_x->parse("corps.show_total");
		  }

	  }
	else if ($facid>0)
	  {
		$tmpl_x->parse("corps.show_facture");
		$tmpl_x->parse("corps.aff_pdf");
	  }

	if (($fac->paid!="Y") && ($facid>0) && (GetDroit("facturation.facture.update")))
	  {
		$tmpl_x->parse("corps.aff_payer");
		$tmpl_x->parse("corps.aff_relance");
	  }

// ---- Affiche la page
	$tmpl_x->parse("icone");
	$icone=$tmpl_x->text("icone");
	$tmpl_x->parse("infos");
	$infos=$tmpl_x->text("infos");
	$tmpl_x->parse("corps");
	$corps=$tmpl_x->text("corps");


?>
