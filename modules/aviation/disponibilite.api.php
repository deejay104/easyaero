<?php
// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
	{ ApiUnauthorized(); }

  

// ---- Récupère les paramètres

	$id=checkVar("id","numeric");
	$deb=checkVar("deb","numeric");
	$fin=checkVar("fin","numeric");
	$resa=checkVar("resa","numeric");

// ---- Charge les informations sur le chargement
	$ret=array();
	$ret["status"]=200;
	$ret["idavion"]=$id;
	$ret["availability"]="";
	$ret["icon"]="mdi-checkbox-blank-outline";
	$ret["message"]="";

	if (($id>0) && ($deb>0) && ($fin>0))
	{
		$query="SELECT id FROM ".PREFIX_TBL."_calendrier AS cal WHERE uid_avion='".$sql->Esc($id)."' AND dte_deb<'".date("Y-m-d H:i:s",$fin)."' AND dte_fin>'".date("Y-m-d H:i:s",$deb)."' AND actif='oui'";
		$sql->Query($query);

		if ($sql->rows>0)
		  {
			$ok="nok";
			$txt="Occupé";
			$ret["availability"]="";
			$ret["icon"]="mdi-checkbox-blank-outline";
			$ret["message"]="";

			$ret["availability"]="nok";
			$ret["icon"]="mdi-close-box-outline";
			$ret["message"]="Occupé";

			for($i=0; $i<$sql->rows; $i++)
			  { 
				$sql->GetRow($i);
				if ($sql->data["id"]==$resa)
				{

					$ret["availability"]="ok";
					$ret["icon"]="mdi-checkbox-marked-outline";
					$ret["message"]="Réservé";
				}
			}
		}
		else
		{
			$ret["availability"]="nc";
			$ret["icon"]="mdi-checkbox-blank-outline";
			$ret["message"]="Disponible";
		}
	}
	else
	{
		if (($deb>0) && ($deb>0))
		{
			$ret["status"]=500;
			$ret["availability"]="error";
			$ret["icon"]="mdi-alert";
			$ret["message"]="Les paramètres sont incorrects";
		}
		else
		{
			// $ret["status"]=500;
			$ret["availability"]="error";
			// $ret["icon"]="mdi-alert";
			$ret["message"]="";
		}
	}

	echo json_encode($ret);

