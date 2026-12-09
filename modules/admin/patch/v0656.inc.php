<?php
	$q=array();
//	$q[]="RENAME TABLE ".$MyOpt["tbl"]."_mouvement TO ".$MyOpt["tbl"]."_poste, ".$MyOpt["tbl"]."_comptetemp TO ".$MyOpt["tbl"]."_mouvement ";
//	$q[]="RENAME TABLE  ".$MyOpt["tbl"]."_comptetemp TO ".$MyOpt["tbl"]."_mouvement ";
	
  	foreach($q as $i=>$query)
	{
		$sql->Update($query);
	}
