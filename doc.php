<?
	define("APP_ROOT",__DIR__);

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
	require("doc.php");
?>
