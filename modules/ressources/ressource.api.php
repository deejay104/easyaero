<?php
    require_once (APP_ROOT."/class/user.inc.php");
	require_once (APP_ROOT."/class/maintenance.inc.php");
	require_once (APP_ROOT."/class/ressources.inc.php");
	require_once (CORE_ROOT."/class/echeance.inc.php");
	require_once (APP_ROOT."/class/echeance.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("ressources.ressource.read")) 
    { ApiForbiden("Forbidden access","ressources.ressource.read");  }

// ---- Paramètres
    $data=checkVar("data","array");
    $id=checkVar("id","numeric");
    $rid=checkVar("rid","numeric");

// ---- Créé les mouvements
    $c=preg_split("/;/",isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : 'application/json');
    $content=$c[0];

    $result=array("status"=>500,"count"=>0,"data"=>array());

    if (($_SERVER['REQUEST_METHOD']=="GET") && ($id>0))
    {

        $sig=new ress_class($id,$sql);
        $result=$sig->export();

        $result["status"]=200;
    }
    else if ($_SERVER['REQUEST_METHOD']=="GET")
    {

        $lstusr=ListeRessources($sql);
        $ii=0;
        foreach($lstusr as $i=>$id)
        {
            $tabValeur=array();

            $usr = new ress_class($id,$sql,false);
            $tabValeur["id"]=$id;
            $tabValeur["immatriculation"]=$usr->val("immatriculation");
            $tabValeur["nom"]=$usr->val("nom");    
            $tv=$usr->TempsVols();
            $tabValeur["hora"]=(($tv>0) ? $tv : "0");
    
            $tp=$usr->Potentiel();
            $tabValeur["potentiel"]=(($tp>0) ? $tp : "0");
    
            $t=$usr->EstimeMaintenance();		
            if (strtotime($t)<time())
            {
                // $t=date("Y-m-d",$t);
            }
            $tabValeur["estimemaint"]=$t;
            
            $lstdte=VerifEcheance($sql,$id,"ressources",true);
            $nb=0;
            if (count($lstdte)>0)
            {
                $tabValeur["echeance"]=array();
                foreach($lstdte as $ii=>$d)
                {
                    if ($d["id"]>0)
                    {
                        $dte=new echeance_class($d["id"],$sql);
                        $tabValeur["echeance"][]=$dte->Affiche();
                        $nb++;
                    }
                    else
                    {
                        if ($d["resa"]=="obligatoire")
                        {
                            $dte=new echeance_class(0,$sql);
                            //$d["description"]
                            $tabValeur["echeance"][]=$dte->Affiche("",$d["description"]);
                            $nb++;
                        }
                    }
                }
            }
            $result["data"][]=$tabValeur;
        }
    
        $result["status"]= 200;

    }
    else if ($content=="multipart/form-data")
    {
    }
    else if (($_SERVER['REQUEST_METHOD']=="DELETE") && ($id>0))
    {
        if (!GetDroit("ressource.ressource.delete")) 
        { ApiForbiden("Forbidden access","ressource.ressource.delete");  }

        $res=new ress_class($id,$sql);
        $res->Delete();
        $result["status"]= 200;
    }
    else if ($_SERVER['REQUEST_METHOD']=="POST")
    {
        $data=checkVar("data","array");

        if (count($data)>0)
        {
            foreach($data as $i=>$d)
            {
                if (($d["id"]==0) && (!GetDroit("ressource.ressource.create")))
                { ApiForbiden("Forbidden access","ressource.ressource.create");  }
                if (($d["id"]>0) && (!GetDroit("ressource.ressource.update")))
                { ApiForbiden("Forbidden access","ressource.ressource.update");  }
        
                $res=new ress_class($d["id"] ?? 0,$sql);
                foreach($d as $k=>$v)
                {
                    $res->Valid($k,$v);
                }
                $id=$res->Save();

                $result["data"]["id"]=$res->id;                
            }
        }
       $result["status"]= 200;

    }

// ---- Affiche le résultat
    echo json_encode($result);
