<?php
	$q=array();
	$q[]="RENAME TABLE ".PREFIX_TBL."_mouvement TO ".PREFIX_TBL."_poste, ".PREFIX_TBL."_comptetemp TO ".PREFIX_TBL."_mouvement ";
  	foreach($q as $i=>$query)
	{
		$sql->Update($query);
	}
