<?php
	define("APP_ROOT",__DIR__);

	$MyOpt=array();
	if (file_exists(APP_ROOT."/config/config.inc.php"))
	{
		require (APP_ROOT."/config/config.inc.php");
	}
	if (file_exists(APP_ROOT."/static/cache/config/variables.inc.php"))
	{
		require (APP_ROOT."/static/cache/config/variables.inc.php");
	}

	$corefolder="core";

	chdir($corefolder);
	require("api.php");
?>
