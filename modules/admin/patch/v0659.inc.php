<?php
	$q=array();
	$q[]="UPDATE ".PREFIX_TBL."_compte SET poste=mouvement ";
  	foreach($q as $i=>$query)
	{
		$sql->Update($query);
	}

