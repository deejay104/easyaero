<?
// ---- Desktop
	$tabMenu["reservations"]=array(
		"icone"=>$MyOpt["host"]."/"."static/modules/reservations/img/icn32_titre.png",
		"icone"=>"mdi-calendar",
		"nom"=>$tabLang["lang_schedule"],
		"droit"=>"reservations.reservation.access",
		"url"=>geturl("reservations","index","start=today"),
		"submenu"=>array(
			array("nom"=>"Calendrier","url"=>geturl("reservations","index","start=today"),"droit"=>""),
			array("nom"=>"Journée","url"=>geturl("reservations","scheduler","start=today"),"droit"=>""),
		),
	);
	$tabMenu["bapteme"]=array(
		"icone"=>$MyOpt["host"]."/"."static/modules/aviation/img/icn32_baptemes.png",
		"icone"=>"mdi-wallet-giftcard",
		"nom"=>$tabLang["lang_bapteme"],
		"droit"=>"aviation.bapteme.read",
		"url"=>geturl("aviation","baptemes",""),
	);
	$tabMenu["manifestattions"]=array(
		"icone"=>$MyOpt["host"]."/"."static/modules/manifestations/img/icn32_titre.png",
		"icone"=>"mdi-calendar-text",
		"nom"=>$tabLang["lang_meeting"],
		"droit"=>"manifestations.module.access",
		"url"=>geturl("manifestations","index",""),
	);
	if ($MyOpt["module"]["comptes"]=="on")
	{
		$tabMenu["comptes"]=array(
			"icone"=>$MyOpt["host"]."/"."static/modules/comptes/img/icn32_titre.png",
			"icone"=>"mdi-wallet",
			"nom"=>$tabLang["lang_account"],
			"droit"=>"comptes.compte.read",
			"url"=>geturl("comptes","",""),
			"submenu"=>array(
				array("nom"=>$tabLang["lang_myaccount"],"url"=>geturl("comptes","index",""),"droit"=>""),
				array("nom"=>$tabLang["lang_transfer"],"url"=>geturl("comptes","transfert",""),"droit"=>"comptes.transfert.read"),
				array("nom"=>$tabLang["lang_credit"],"url"=>geturl("comptes","credite",""),"droit"=>"comptes.credite.read"),
			)
		);
	}
	if ($MyOpt["module"]["comptabilite"]=="on")
	{
		$tabMenu["comptabilite"]=array(
			"icone"=>"mdi-receipt",
			"nom"=>$tabLang["lang_comptabilite"],
			"droit"=>"comptabilite.module.access",
			"url"=>geturl("comptabilite","",""),
			"submenu"=>array(
				array("nom"=>"Mouvement","url"=>geturl("comptabilite","mouvement",""),"droit"=>"comptabilite.mouvement.read"),
				array("nom"=>"Extrait Comptes","url"=>geturl("comptabilite","extrait",""),"droit"=>"comptabilite.extrait.read"),
				array("nom"=>"Facturation","url"=>geturl("comptabilite","factures",""),"droit"=>"comptabilite.facture.read"),
				array("nom"=>"Résultat Comptable","url"=>geturl("comptabilite","resultat",""),"droit"=>"comptabilite.resultat.read"),
				array("nom"=>"Bilan Comptable","url"=>geturl("comptabilite","bilan",""),"droit"=>"comptabilite.bilan.read"),
			),
		);
	}


	$tabMenu["suivi"]=array(
		"icone"=>"mdi-book",
		"nom"=>$tabLang["lang_club"],
		"droit"=>"AccesSuivi",
		"url"=>geturl("suivi","index",""),
		"submenu"=>array(
			array("nom"=>"Echéances","url"=>geturl("suivi","echeances",""),"droit"=>"suivi.echeances.access"),
			array("nom"=>"Echéances membres","url"=>geturl("suivi","suiviecheances",""),"droit"=>"suivi.echeances.read"),
			array("nom"=>"Vols","url"=>geturl("suivi","vols",""),"droit"=>"suivi.vols.read"),
			array("nom"=>"Taxe AT","url"=>geturl("suivi","taxeat",""),"droit"=>"suivi.taxeat.access"),
			array("nom"=>"Comptes membres","url"=>geturl("suivi","liste",""),"droit"=>"suivi.comptes.access"),
			array("nom"=>"Tableau de bord","url"=>geturl("suivi","tableaubord",""),"droit"=>"suivi.tableaubord.access"),
			array("nom"=>"Rapport Annuel","url"=>geturl("suivi","rapport",""),"droit"=>"AccesSuiviRapportAnnuel"),
		)
	);
	if ($MyOpt["module"]["aviation"]=="on")
	{
		$tabMenu["aviation"]=array(
			"icone"=>"mdi-airplane-takeoff",
			"nom"=>$tabLang["lang_flight"],
			"droit"=>"aviation.vols.read",
			"url"=>geturl("aviation","vols",""),
			"submenu"=>array(
				array("nom"=>"Mes vols","url"=>geturl("aviation","vols",""),"droit"=>""),
				array("nom"=>"Suivi membres","url"=>geturl("aviation","suivivols",""),"droit"=>"aviation.suivivols.access"),
				array("nom"=>"Suivi annuel","url"=>geturl("aviation","suiviannuel",""),"droit"=>""),
				array("nom"=>"Livret de progression","url"=>geturl("aviation","syntheses",""),"droit"=>""),
				array("nom"=>"Suivi formations","url"=>geturl("aviation","formations",""),"droit"=>"aviation.formation.access"),
				array("nom"=>"Terrains","url"=>geturl("aviation","terrains",""),"droit"=>""),
			)
		);
		$tabMenu["suiviavions"]=array(
			"icone"=>$MyOpt["host"]."/"."static/modules/ressources/img/icn32_titre.png",
			"icone"=>"mdi-airplane",
			"nom"=>$tabLang["lang_plane"],
			"droit"=>"ressource.suivi_avion.read",
			"url"=>geturl("ressources","index",""),
			"submenu"=>array(
				array("nom"=>"Avions","url"=>geturl("ressources","index",""),"droit"=>"ressource.suivi_avion.read"),
				array("nom"=>"Carnet de route","url"=>geturl("ressources","carnet",""),"droit"=>""),
				array("nom"=>"Suivi Horamètres","url"=>geturl("ressources","horametre",""),"droit"=>"ressources.horametre.access"),
				array("nom"=>"Fiches de maintenance","url"=>geturl("ressources","fiche",""),"droit"=>"ressource.signalement.read"),
				array("nom"=>"Fiches à valider","url"=>geturl("ressources","validation",""),"droit"=>"ressource.signalement.read"),
				array("nom"=>"Maintenances","url"=>geturl("ressources","liste",""),"droit"=>"ressources.maintenance.access")
			)
		);
		$tabMenu["securite"]=array(
			"icone"=>"mdi-alert",
			"nom"=>$tabLang["lang_safety"],
			"droit"=>"securite.module.access",
			"url"=>geturl("securite","rex",""),
			"submenu"=>array(
				array("nom"=>"REX","url"=>geturl("securite","rex",""),"droit"=>"securite.rex.read"),
				array("nom"=>"Evénements","url"=>geturl("securite","events",""),"droit"=>"securite.event.read"),
			)
		);

		$tabMenu["indicateurs"]=array(
			"icone"=>$MyOpt["host"]."/"."static/modules/aviation/img/icn32_indicateurs.png",
			"icone"=>"mdi-trending-up",
			"nom"=>$tabLang["lang_followup"],
			"droit"=>"indicateurs.indicateur.read",
			"url"=>geturl("indicateurs","index",""),
		);
	}
// ---- Phone

	$tabMenuPhone["reservations"]=array(
		"icone"=>$MyOpt["host"]."/"."static/modules/reservations/img/icn48_titre.png",
		"icone"=>"mdi-calendar",
		"nom"=>$tabLang["lang_schedule"],
		"droit"=>"reservations.reservation.access",
		"url"=>geturl("reservations","","start=today"),
	);
	$tabMenuPhone["suivivols"]=array(
		"icone"=>$MyOpt["host"]."/"."static/modules/aviation/img/icn48_suivivols.png",
		"icone"=>"mdi-airplane-takeoff",
		"nom"=>$tabLang["lang_flight"],
		"droit"=>"aviation.vols.read",
		"url"=>geturl("aviation","vols",""),
	);
	$tabMenuPhone["comptes"]=array(
		"icone"=>$MyOpt["host"]."/"."static/modules/comptes/img/icn32_titre.png",
		"icone"=>"mdi-wallet",
		"nom"=>$tabLang["lang_account"],
		"droit"=>"comptes.compte.read",
		"url"=>geturl("comptes","",""),
	);

?>