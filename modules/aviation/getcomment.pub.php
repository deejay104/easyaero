<?php

define('API_SHARED_SECRET',  getenv('API_SHARED_SECRET')  ?: $MyOpt["btm_apiSecret"]);

// ── Authentification ──────────────────────────────────────────────────────
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}


if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ApiError(405,"Unauthorized method","","");
}

// ──────────────────────────────────────────────────────────────────────────
require_once (APP_ROOT."/class/bapteme.inc.php");
require_once (APP_ROOT."/class/user.inc.php");

$uuid=checkVar("uuid", "uuid");

$btm = new bapteme_class(0,$sql);
$btm->loadFromField(array("uuid"=>$uuid));

if ($btm->val("paye")=="non") {
    ApiError(404,"Not found","Flight not found","");
}

$res=array(
    "status"=>200,
    "data"=>array()
);

$lst=ListBaptemeComment($sql,$btm->id);

foreach($lst as $item)
{
    $comment=new bapteme_comment_class($item["id"],$sql);

    if ($comment->uid_creat>0)
    {
        $usr=new user_core($comment->uid_creat,$sql);
        $author=$usr->val("prenom");
    }
    else
    {
        $author="Passager";
    }
    $res["data"][]=array(
        "comment"=>$comment->val("comment"),
        "date"=>$comment->dte_creat,
        "author"=>$author,
    );
}



echo json_encode($res);

?>