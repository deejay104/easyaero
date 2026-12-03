<?php
	set_time_limit(0);


// ---- Dossier framework
	$corefolder="core";

	define("APP_ROOT",__DIR__."/..");
	define("CORE_ROOT",APP_ROOT."/core");
	chdir("../".$corefolder);

// ---- Charge la config  
  	require (APP_ROOT."/config/config.inc.php");
	require (APP_ROOT."/config/variables.inc.php");

// ---- Défini les variables globales
	$prof="";
	$gl_mode="batch";
	
	require (CORE_ROOT."/lib/fonctions.inc.php");


// ---- Charge le numéro de version
	require (CORE_ROOT."/version.php");

// ---- Se connecte à la base MySQL
	require (CORE_ROOT."/class/objet.inc.php");
	require (CORE_ROOT."/class/mysql.inc.php");
	require (CORE_ROOT."/class/user.inc.php");
	require (APP_ROOT."/class/user.inc.php");

	$sql = new mysql_core($mysqluser, $mysqlpassword, $hostname, $db);
	$sql_cron = new mysql_core($mysqluser, $mysqlpassword, $hostname, $db);

// ---- Défini l'utilisateur d'execution du batch
	if ((!is_numeric($MyOpt["uid_system"])) || ($MyOpt["uid_system"]==0))
	  { echo("Compte systeme introuvable"); exit; }

	$gl_uid=$MyOpt["uid_system"];
	$token=md5($gl_uid);

	if ($gl_uid>0)
	{
		$myuser = new user_core($gl_uid,$sql,true);
	}

// ---- Timezone d'exécution
	if ($MyOpt["timezone"]!="")
	  { date_default_timezone_set($MyOpt["timezone"]); }
	
// ---- Fonction des informations de l'utilisateur
	$module="modules";
	$mod="admin";
	require(APP_ROOT."/modules/admin/signcompte.api.php");

// ---- Ferme la connexion à la base de donn�es	
 	$sql->closedb();

?>
