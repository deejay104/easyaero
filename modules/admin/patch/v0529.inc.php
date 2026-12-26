<?php

	$q=array();
	$query="SELECT id FROM ".PREFIX_TBL."_cron WHERE module='ressources' AND script='maintenance'";
	$res=$sql->QueryRow($query);
	if ($res["id"]==0)
	{		
		$q[]="INSERT INTO `".PREFIX_TBL."_cron` SET description='Notification de maintenance', module='ressources', script='maintenance', schedule='1440', actif='non'";
	}
	
  	foreach($q as $i=>$query)
	{
		$sql->Update($query);
	}

?>