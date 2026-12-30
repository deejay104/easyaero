<?php

	if ((!isset($token)) || ($token==""))
    { ApiUnauthorized(); }

	if  (!GetDroit("securite.event.update"))
    { ApiForbiden("","securite.event.update"); }
      

// ----
   

    $id=checkVar("id", "numeric");
    $data=checkVar("data", "array");
    $comment=$data["comment"];

    require_once (APP_ROOT."/class/evenement.inc.php");
    require_once (APP_ROOT."/class/user.inc.php");
    require_once (CORE_ROOT."/class/document.inc.php");

    $evt = new event_class($id,$sql);
    if ($evt->id==0) {
        ApiError(404,"Not found","Event not found","");
    }

    $evt_note = new event_comment_class(0,$sql);
    $evt_note->Create();
    $evt_note->Valid("id_event",$evt->id);
    $evt_note->Valid("comment",$comment);
    $evt_note->Save();


// ---- Génère la réponse
    $usr=new user_core($evt_note->uid_creat,$sql);
    $author=$usr->Val("fullname");

    $lstdoc=ListDocument($sql,$evt_note->uid_creat,"avatar");

    if (count($lstdoc)>0)
    {
        $img=new document_core($lstdoc[0],$sql);
        $avatar=$img->GenerePath(64,64);
    }
    else
    {
        $avatar="static/images/icn64_membre.png";
    }

    $res=array(
        "status"=>200,
        "id"=>$evt_note->id,
        "author"=>$author,
        "avatar"=>$avatar,
        "dte_create"=> date("d/m/Y H:i",strtotime($evt_note->dte_creat)),
    );


    echo json_encode($res);
