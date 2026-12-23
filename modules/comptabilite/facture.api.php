<?php
    require_once (APP_ROOT."/class/user.inc.php");
	require_once (APP_ROOT."/class/compte.inc.php");
	require_once (APP_ROOT."/class/facture.inc.php");
	require_once (CORE_ROOT."/class/document.inc.php");

// ---- Refuse l'accès en direct
	if ((!isset($token)) || ($token==""))
    { header("HTTP/1.0 401 Unauthorized"); exit; }

// ---- Permissions d'accès
    if (!GetDroit("AccesComptaFactures")) { FatalError("Accès non autorisé (AccesComptaFactures)"); }

// ---- Paramètres
    $data=checkVar("data","array");
    $fonc=checkVar("fonc","varchar");
    $id=checkVar("id","numeric");
    $doc=checkVar("doc","numeric");

// ---- Créé les mouvements
    $c=preg_split("/;/",isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : 'application/json');
    $content=$c[0];

    $result=array("status"=>500,"count"=>0,"data"=>array());

    if (($_SERVER['REQUEST_METHOD']=="GET") && ($id>0))
    {

        $fac=getFacture($id);
        $result["data"]=$fac["data"];    
        $result["lines"]=$fac["lines"];
        $result["reglements"]=$fac["reglements"];

		$lstdoc=ListDocument($sql,$id,"facture");
		if (is_array($lstdoc))
		{
			foreach($lstdoc as $i=>$did)
			{
				$doc = new document_core($did,$sql);
				$doc->editmode="read";
                $attr=$doc->getAttributes();

                $result["data"]["piece_jointe"][]=array(
                    "id"=>$doc->id,
                    "url"=>$doc->Path(),
                    "fullpath"=>$doc->Affiche(),
                    "name"=>$doc->originalname,
                    "ext"=>$attr["ext"],
                    "icon"=>$attr["icon"],
                    "color"=>$attr["color"],
                );
            }
		}


        $result["status"]=200;
    }
    else if ($_SERVER['REQUEST_METHOD']=="GET")
    {
        $fournisseur=checkVar("fournisseur","numeric");
        $annee=checkVar("annee","numeric");
        $ouvert=checkVar("ouvert","numeric");

    	$query = "SELECT id FROM ".$MyOpt["tbl"]."_factures AS factures  WHERE actif='oui'";
        if ($fournisseur>0)
        {
            $query .= " AND uid=".$fournisseur;
        }
        if ($annee>0)
        {
            $query .= " AND date_facture>='".$annee."-01-01' AND date_facture<'".($annee+1)."-01-01'";
        }
        $query .= " ORDER BY date_facture";

        $sql->Query($query);
        $lst=array();
        for($i=0; $i<$sql->rows; $i++)
        { 
            $sql->GetRow($i);
            $lst[$i]=$sql->data["id"];
        }

        $ii=0;
        foreach($lst as $i=>$id)
        {
            $fac=getFacture($id);
            if ( (($ouvert==1) && ($fac["data"]["statut"]!="payee")) || ($ouvert==0) )
            {
                $result["data"][$ii]=$fac["data"];      
                $result["lines"][$ii]=$fac["lines"];
                $result["reglements"][$ii]=$fac["reglements"];
                $ii++;             
            }
        }
       $result["status"]= 200;

    }
    else if ($content=="multipart/form-data")
    {
        $result["type"]="file";

        if ($id>0)
        {
            $doc = new document_core(0,$sql,"facture");
            $r=$doc->Save($id,$_FILES["fichier"]["name"],$_FILES["fichier"]["tmp_name"],$_FILES["fichier"]["size"]);

            if ($r!="")
            {
                $result["error"]=$r;
            }
            else
            {
                $result["status"]=200;
            }
            
        }
    }
    else if (($_SERVER['REQUEST_METHOD']=="DELETE") && ($id>0))
    {
        $fac=new facture_class($id,$sql);
        $fac->Delete();
        $result["status"]= 200;
    }
    else if (($_SERVER['REQUEST_METHOD']=="DELETE") && ($doc>0))
    {
        $doc = new document_core($doc,$sql);
        $doc->Delete();
        $result["status"]= 200;
    }
    else if (($_SERVER['REQUEST_METHOD']=="POST") && ($id==0))
    {

        /*
        data	(1)[…]
        0	{…}
        avoir_de	null
        commentaire	""
        date_echeance	"20/01/2027"
        date_facture	"21/12/2026"
        fournisseur	"41"
        lettrer	[]
        montant	"502.20"
        numero	"1818"
        poste	"Avions/XX/Entretien (sans tiers)"
        poste_id	"24"
        reglement	null
        ventilation	null
        */
        $data=checkVar("data","array");

        if (count($data)>0)
        {
            foreach($data as $i=>$d)
            {
                $montant=$d["montant"];
                $mouvement_id=$d["mouvement_id"] ?? 0;

                $fac=new facture_class($d["id"] ?? 0,$sql);
                $fac->Valid("uid",$d["fournisseur"]);
                $fac->Valid("dte",date("YYYYMM"));
                $fac->Valid("date_facture",$d["date_facture"]);
                $fac->Valid("date_echeance",$d["date_echeance"]);
                $fac->Valid("montant",$d["montant"]);
                $fac->Valid("numero",$d["numero"]);
                $fac->Valid("commentaire",$d["commentaire"]);
                $fac->Valid("poste_id",$d["poste_id"]);
                $id=$fac->Save();

                $result["data"]["id"]=$fac->id;                
            }
        }
       $result["status"]= 200;

    }

// ---- Affiche le résultat
    echo json_encode($result);

function getFacture($id)
{
    global $MyOpt,$sql;
    $fac=array("data"=>array(),"lines"=>array(),"reglements"=>array());

/*
    $query = "SELECT *,(SELECT SUM(montant) AS nb FROM ".$MyOpt["tbl"]."_compte WHERE rembfact=factures.id) AS payee FROM ".$MyOpt["tbl"]."_factures AS factures ";
    $query.= "WHERE actif='oui' AND id=".$id;
    $res=$sql->QueryRow($query);
*/

    $query = "SELECT *,";
    $query.="(SELECT SUM(montant) AS nb FROM ".$MyOpt["tbl"]."_compte WHERE rembfact=factures.id) AS payee,";
    $query.="(SELECT SUM(montant) AS nb FROM ".$MyOpt["tbl"]."_mouvement WHERE status='brouillon' AND deb=factures.uid AND rembfact=factures.id) AS attente ";
    $query.="FROM ".$MyOpt["tbl"]."_factures AS factures  WHERE id=".$id;
    $res=$sql->QueryRow($query);


    $montant=$res["montant"];
    $reste=$res["montant"]+$res["payee"];
    if ($res["montant"]==$reste)
    {
        $status="a_payer";
    }
    else if ($reste==0)
    {
        $status="payee";
    }
    else if (($reste>0) && ($reste<$montant))
    {
        $status="partielle";
    }
    else if ($reste<0)
    {
        $status="trop_paye";
    }
    else
    {
        $status="brouillon";
    }

    $fac["data"]=array(
        "id"=>$res["id"],
        "fournisseur"=>$res["uid"],
        "numero"=>$res["numero"],
        "date_facture"=>$res["date_facture"],
        "date_echeance"=>$res["date_echeance"],
        "poste_id"=>$res["poste_id"],
        "commentaire"=>$res["commentaire"],
        "montant"=>$montant,
        "reste_a_payer"=>$reste,
        "en_attente"=>$res["attente"],
        "statut"=>$status,
    );

    $query = "SELECT id,status FROM ".$MyOpt["tbl"]."_mouvement WHERE (status='brouillon' OR status='debite') AND facture=".$id;
    $res=$sql->QueryRow($query);

    if (is_array($res))
    {
        $fac["data"]["mouvement_id"]=$res["id"];
        if ($res["status"]=="brouillon")
        {
            $fac["data"]["statut"]="brouillon";
        }

        $mvt = new mouvement_class($res["id"],$sql);
        $fac["lines"]=$mvt->showLines();      
    }

    $query = "SELECT * FROM ".$MyOpt["tbl"]."_compte WHERE rembfact=".$id;
    $sql->Query($query);

    for($i=0; $i<$sql->rows; $i++)
    { 
        $sql->GetRow($i);

        $fac["reglements"][]=array(
            "id"=>$sql->data["id"],
            "debiteur"=>$sql->data["uid"],
            "crediteur"=>$sql->data["tiers"],
            "montant"=>$sql->data["montant"],
            "poste"=>$sql->data["poste"],
            "date_valeur"=>$sql->data["date_valeur"],
            "pointe"=>$sql->data["pointe"],
        );
    }

    return $fac;
}