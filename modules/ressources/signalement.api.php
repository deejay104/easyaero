<?php
    require_once (APP_ROOT."/class/user.inc.php");
	require_once (APP_ROOT."/class/maintenance.inc.php");
	require_once (APP_ROOT."/class/ressources.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

// ---- Permissions d'accès
    if (!GetDroit("ressource.signalement.read")) 
    { ApiForbiden("Forbidden access","ressource.signalement.read");  }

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

        $sig=new fichemaint_class($id,$sql);
        $result=$sig->export();

        if ($sig->uid_creat>0)
        {
            $usr=new user_core($sig->uid_creat,$sql);
            $result["data"]["auteur_nom"]=$usr->fullname;
        }
        else
        {
            $result["data"]["auteur_nom"]="NA";
        }
        if ($sig->val("uid_valid")>0)
        {
            $usr=new user_core($sig->val("uid_valid"),$sql);
            $result["data"]["valid_nom"]=$usr->fullname;
        }
        else
        {
            $result["data"]["valid_nom"]="NA";
        }
        if ($sig->val("uid_clos")>0)
        {
            $usr=new user_core($sig->val("uid_clos"),$sql);
            $result["data"]["clos_nom"]=$usr->fullname;
        }
        else
        {
            $result["data"]["clos_nom"]="NA";
        }
        if ($sig->val("uid_avion")>0)
        {
            $res=new ress_class($sig->val("uid_avion"),$sql);
            $result["data"]["immatriculation"]=$res->val("immatriculation");
        }
        else
        {
            $result["data"]["immatriculation"]="";
        }
        if ($sig->val("uid_planif")>0)
        {
            $res=new maint_class($sig->val("uid_planif"),$sql);
            $result["data"]["planif_date"]=$res->val("dte_deb");
        }
        else
        {
            $result["data"]["planif_date"]="";
        }

        $result["status"]=200;
    }
    else if ($_SERVER['REQUEST_METHOD']=="GET")
    {
        $status=checkVar("status","varchar",10);

        $lstFiche=GetActiveFiche($sql,$rid);
        if (count($lstFiche)>0)
        {
            foreach($lstFiche as $i=>$id)
            {
                $fiche = new fichemaint_class($id,$sql);
                $tabValeur=$fiche->Export("");
                $ress = new ress_class($fiche->data["uid_avion"],$sql,false);
                $tabValeur["immatriculation"]=strtoupper($ress->data["immatriculation"]);
                
                $usr = new user_core($fiche->uid_creat,$sql,false);
                $tabValeur["auteur_nom"]=$usr->Aff("fullname","val");
        
                if ($fiche->data["uid_planif"]>0)
                {
                    $maint = new maint_class($fiche->data["uid_planif"],$sql);
                    $tabValeur["planif_date"]=sql2date($maint->data["dte_deb"],"jour");
                }
                else
                {
                    $tabValeur["planif_date"]="";
                }

                if ($status!="")
                {
                    if ( ($status==$fiche->val("status")) || (($status=="open") && (in_array($fiche->val("status"),array("new","confirmed","wait","assigned"),true))) )
                    $result["data"][]=$tabValeur; 
                }
                else
                {
                    $result["data"][]=$tabValeur; 
                }
            }
        }
        $result["status"]= 200;

    }
    else if ($content=="multipart/form-data")
    {
        if (!GetDroit("ressource.signalement.update")) 
        { ApiForbiden("Forbidden access","essource.signalement.update"); }
        $result["type"]="file";
    }
    else if (($_SERVER['REQUEST_METHOD']=="DELETE") && ($id>0))
    {
        if (!GetDroit("ressource.signalement.delete")) 
        { ApiForbiden("Forbidden access","ressource.signalement.delete");  }

        $sig=new fichemaint_class($id,$sql);
        $sig->Valid("status","cancelled");
        $sig->Valid("uid_clos",$gl_uid);
        $sig->Valid("dte_clos",now());
        $sig->Save();
        $result["status"]= 200;
    }
    else if ($_SERVER['REQUEST_METHOD']=="POST")
    {
        $data=checkVar("data","array");

        if (count($data)>0)
        {
            foreach($data as $i=>$d)
            {
                if (($d["id"]==0) && (!GetDroit("ressource.signalement.create")))
                { ApiForbiden("Forbidden access","ressource.signalement.create");  }
                if (($d["id"]>0) && (!GetDroit("ressource.signalement.update")))
                { ApiForbiden("Forbidden access","ressource.signalement.update");  }
        
                $sig=new fichemaint_class($d["id"] ?? 0,$sql);
                $oldstatus=$sig->val("status");
                foreach($d as $k=>$v)
                {
                    $sig->Valid($k,$v);
                }

                // Défini la date de validation
                if (($oldstatus=="new") && ($sig->val("status")!="cancelled"))
                {
                    $sig->Valid("uid_valid",$gl_uid);
                    $sig->Valid("dte_valid",now());
                }
                // Défini la date de cloture
                if (($oldstatus!="closed") && ($sig->val("status")!="closed"))
                {
                    $sig->Valid("uid_clos",$gl_uid);
                    $sig->Valid("dte_clos",now());
                }

                $id=$sig->Save();

                $result["data"]["id"]=$sig->id;                
            }
        }
       $result["status"]= 200;

    }

// ---- Affiche le résultat
    echo json_encode($result);
