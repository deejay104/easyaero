<?php
	$q=array();
	$q[]="UPDATE ".$MyOpt["tbl"]."_compte SET poste=mouvement ";
  	foreach($q as $i=>$query)
	{
		$sql->Update($query);
	}

