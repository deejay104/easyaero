<?
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
	{ ApiUnauthorized(); }

// ----
  	$nid=checkVar("nid","numeric");

	if ($nid==0)
	{
	  	echo "ID not provided.";
		error_log("ID not provided.");
	  	exit;
	}

	$q="SELECT uid_creat FROM ".PREFIX_TBL."_navigation WHERE id=? LIMIT 1";
	$res=$sql->QueryRowPrep($q,array($nid));

	if (($res["uid_creat"]==$uid) || (GetDroit("navigation.detail.update")))
	  {

		if (is_array($_POST['id']))
		{
				$i = 1;
				foreach ($_POST['id'] as $wpid)
				{
					if (is_numeric($wpid))
					{
						$q="UPDATE ".PREFIX_TBL."_navroute SET ordre=? WHERE id=? AND idnav=?";
						$sql->Update($q,array($i,$wpid,$nid));
					}
	
					$i++;
				}
		}
		else
		{
			echo("No data provided.");
		}
	}
	else
	{
	  	echo("Access denied.");
	}
?>

