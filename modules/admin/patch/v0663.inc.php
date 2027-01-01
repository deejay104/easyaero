<?php
    $q=array();

    $query="SELECT * FROM ".PREFIX_TBL."_maintfiche";
    $sql->Query($query);

    for($i=0; $i<$sql->rows; $i++)
    { 
        $sql->GetRow($i);

        $status="new";
        if ($sql->data["traite"]=="ref")
        {
            $status="cancelled";
        }
        else if ($sql->data["traite"]=="ann")
        {
            $status="cancelled";
        }
        else if ($sql->data["traite"]=="non")
        {
            $status="wait";
        }
        else if ($sql->data["traite"]=="oui")
        {
            $status="closed";
        }

        $q[]="UPDATE ".PREFIX_TBL."_maintfiche SET status='".$status."' WHERE id=".$sql->data["id"];

    }


    foreach($q as $i=>$query)
    {
        $sql->Update($query);
    }
