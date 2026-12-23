<?php
    require_once (APP_ROOT."/class/user.inc.php");
	require_once (APP_ROOT."/class/compte.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { header("HTTP/1.0 401 Unauthorized"); exit; }

// ---- Permissions d'accès
    if (!GetDroit("AccesComptaMouvements")) { FatalError("Accès non autorisé (AccesComptaMouvements)"); }

// ---- Paramètres
    $data=checkVar("data","array");
    $fonc=checkVar("fonc","varchar");

// ---- Liste des mouvements
    $tabMvt=array();
    $query = "SELECT * FROM ".$MyOpt["tbl"]."_poste WHERE actif='oui' ORDER BY ordre,description";
    $sql->Query($query);

    for($i=0; $i<$sql->rows; $i++)
    { 
        $sql->GetRow($i);
        $tabMvt[$sql->data["id"]]=$sql->data;
    }

// ---- Créé les mouvements

    $result=array("status"=>500,"count"=>array(),"data"=>array());

    if ($_SERVER['REQUEST_METHOD']=="GET")
    {
        $query = "SELECT * FROM ".$MyOpt["tbl"]."_mouvement WHERE status='brouillon' ORDER BY date_valeur,id";	
        $sql->Query($query);
    
        $tabCompte=array();
        for($i=0; $i<$sql->rows; $i++)
        { 
            $sql->GetRow($i);
            $tabCompte[$i]=$sql->data;
        }
    
        foreach($tabCompte as $id=>$d)
        {
            $line=array();
            $line["id"]=0;
            $line["mouvement_id"]=$d["id"];
            $line["date_mouvement"]=$d["date_valeur"];
            $line["poste"]=$tabMvt[$d["poste"]]["description"];
            $line["fitid"]="";
            $line["commentaire"]=$d["commentaire"];
            $line["type"]="temp";
    
            $deb = new user_class($d["deb"],$sql,false);
            $line["tiers"]=$deb->val("fullname");
            $line["debiteur"]=$deb->val("fullname");
            $cre = new user_class($d["cre"],$sql,false);
            $line["crediteur"]=$cre->val("fullname");


            if ($d["montant"]<=0)
            {
                $line["credit"]=$d["montant"];
                $line["debit"]="";
            }
            else
            {
                $line["credit"]="";
                $line["debit"]=$d["montant"];
            }
            $line["montant"]=$d["montant"];
            $line["pointe"]="";
    
            $result["data"][]=$line;
        }

        $result["status"]= 200;
    }
    else if ($_SERVER['REQUEST_METHOD']=="POST")
	{
        /*
        { "data": [
        { "date_mouvement": "08/11/2026", "poste": "Énergie/Électricité hangar", "tier": "8",
            "montant": "-96.40", "commentaire": "PRLV SEPA EDF SA HANGAR CONTRAT 4471",
            "FITID": "2026110800001", "pointe": "P" }
        ] }
            */  
        
        $result["count"]["temp"]=0;
        $result["count"]["mouvement"]=0;
        $result["count"]["annule"]=0;

        foreach($data as $i=>$d)
        {
            $status=$d["status"] ?? "";
            $mouvement_id=$d["mouvement_id"] ?? 0;

            $mvt = new mouvement_class($mouvement_id ?? 0,$sql);

            if (($mouvement_id>0) && ($status=="annule"))
            {
                $mvt->Annule();
                $result["count"]["annule"]+=1;
            }
            else
            {
                if (($mouvement_id==0) && (isset($d["poste_id"])) && (isset($d["montant"])))
                {
                    $ventilations=array();

                    if ((isset($d["ventilation"])) && (count($d["ventilation"])>0))
                    {
                        // Si ventilations
                        // ->> générer le tableau des ventilations
                        $ventilations["ventilation"]="debiteur";
                        foreach($d["ventilation"] as $ii=>$ventil)
                        {
                            $ventilations["lines"][$ii]["uid"]=$ventil["uid"];
                            $ventilations["lines"][$ii]["tiers"]=$ventil["tiers"];
                            $ventilations["lines"][$ii]["poste"]=$ventil["poste"];
                            $ventilations["lines"][$ii]["montant"]=$ventil["montant"];
                            $ventilations["lines"][$ii]["facture"]=$ventil["facture"] ?? "NOFAC";                            
                            $ventilations["lines"][$ii]["rembfact"]=$ventil["paiement"] ?? "";                            
                        }
                    }

                    if ((isset($d["type"])) && ($d["type"]=="extrait"))
                    {
                        $montant=$mvt->montantBanque($d["poste_id"],$d["montant"]);
                    }
                    else
                    {
                        $montant=$d["montant"];
                    }

                    $mvt->Generate($d["tier"] ?? 0,$d["poste_id"],$d["commentaire"],date2sql($d["date_mouvement"]),$montant,$ventilations,$d["facture"] ?? "NOFAC",$d["paiement"] ?? "",$d["fitid"] ?? '');        
                    $mvt->Save();
                    $result["count"]["temp"]+=1;
                }

                if (($fonc!="presaisi") && ($mvt->id>0))
                {
                    $result["count"]["mouvement"]=getInt($result["count"]["mouvement"])+getInt($mvt->Debite());
                }

                $result["data"]["mouvement_id"]=$mvt->id;
                $result["data"]["montant"]=$mvt->montant;
                $result["data"]["lines"][]=$mvt->showLines();              
            }

        }

        $result["status"]= 200;
    }

// ---- Affiche le résultat
    echo json_encode($result);

