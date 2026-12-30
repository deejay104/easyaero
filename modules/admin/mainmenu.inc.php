<?php

	$tabMenu["configuration"]["submenu"][]=array("nom"=>"Comptes","url"=>geturl("admin","comptes",""),"droit"=>"admin.compte.read");
	$tabMenu["configuration"]["submenu"][]=array("nom"=>"Comptabilité","url"=>geturl("admin","postes",""),"droit"=>"admin.poste.read");
	$tabMenu["configuration"]["submenu"][]=array("nom"=>"Tarifs","url"=>geturl("admin","tarifs",""),"droit"=>"admin.tarif.read");
	$tabMenu["configuration"]["submenu"][]=array("nom"=>"Prévisions","url"=>geturl("admin","previsions",""),"droit"=>"admin.prevision.read");
	$tabMenu["configuration"]["submenu"][]=array("nom"=>"Navigation","url"=>geturl("admin","navigation",""),"droit"=>"admin.navigation.read");
	$tabMenu["configuration"]["submenu"][]=array("nom"=>"Formations","url"=>geturl("admin","formations","page=formationslst"),"droit"=>"admin.formation.read");
	
	