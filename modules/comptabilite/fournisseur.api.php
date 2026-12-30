<?php
// ---- Refuse l'accès en direct
    if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("comptabilite.fournisseur.read")) 
    { ApiForbiden("Forbidden access","comptabilite.fournisseur.read");  }

// ---- Charge les librairies
    require_once (APP_ROOT."/class/user.inc.php");
	require_once (APP_ROOT."/class/compte.inc.php");


// ---- Paramètres
    $data=checkVar("data","array");
    $fonc=checkVar("fonc","varchar");

// ---- Créé les mouvements

    $result=array("status"=>500,"count"=>array(),"data"=>array());

    if ($_SERVER['REQUEST_METHOD']=="GET")
    {
       $result["status"]= 200;

    }
    else if ($_SERVER['REQUEST_METHOD']=="POST")
    {    
        $data=checkVar("data","array");

        if (count($data)>0)
        {
            $ii=0;
            foreach($data as $i=>$d)
            {
                $id=$d["id"] ?? 0;

                if (($id>0) && (!GetDroit("comptabilite.fournisseur.update"))) 
                { ApiForbiden("Forbidden access","comptabilite.fournisseur.update");  }
                if (($id==0) && (!GetDroit("comptabilite.fournisseur.create"))) 
                { ApiForbiden("Forbidden access","comptabilite.fournisseur.create");  }

                $usr = new user_class($id,$sql,false);

                foreach($d as $k=>$v)
                {
                   $usr->Valid($k,$v);
                }
                $usr->Valid("virtuel","oui");
                $usr->Valid("aff_mail","non");
                $usr->Valid("aff_infos","non");
                $usr->Valid("groupe",$MyOpt["grp_fournisseur"]);
                $usr->Save();

                $usr->Valid("idcpt",$usr->id);
                $usr->Save();

                $usr->AddGroupe($MyOpt["grp_fournisseur"]);

                $result["data"][$ii]["id"]=$usr->id;
                $result["data"][$ii]["action"]=($id>0) ? "updated" : "created";
            }
            if (count($data)==1)
            {
                $result["id"]=$usr->id;                
            }
        }

        $result["status"]= 200;

    }

// ---- Affiche le résultat
    echo json_encode($result);

