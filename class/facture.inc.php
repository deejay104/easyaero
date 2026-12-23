<?php

// Class Facture
class facture_class extends objet_core
{
	protected $table="factures";
	protected $mod="comptabilite";
	protected $rub="factures";

	protected $droit=array();
	// protected $type=array("dte_deb"=>"date","dte_fin"=>"date","status"=>"enum","potentiel"=>"duration","commentaire"=>"text","cout"=>"price");
	protected $fields=array(
		"uid" => Array("type" => "number", "default" => "0", "index" => "1", ),
		"dte" => Array("type" => "varchar", "len"=>6, "Index" => "1", ),
		"date_facture" => Array("type" => "date"),
		"date_echeance" => Array("type" => "date"),
		"montant" => Array("type" => "price" ),
		"commentaire" => Array("type" => "text" ),
		"numero" => Array("type" => "varchar","len"=>20 ),
		"poste_id" => Array("type" => "numeric" ),
		"mouvement_id" => Array("type" => "numeric" ),
	);
	
    /*
	"factures" => Array
	(
		"id" => Array("Type" => "varchar(10)", "Index" => 1,"Default"=>"NULL" ),
		"uid" => Array("Type" => "int(10) unsigned", "Index" => "1", ),
		"dteid" => Array("Type" => "varchar(6)", "Index" => "1", ),
		"dte" => Array("Type" => "date", ),
		"total" => Array("Type" => "decimal(10,2)", "Default" => "0.00", ),
		"paid" => Array("Type" => "varchar(1)", ),
		"email" => Array("Type" => "char(1)", "Default" => "N", ),
		"comment" => Array("Type" => "varchar(200)", ),
	),
    */

	protected $tabList=array(
	);

	protected $color=array(
	);

	# Constructor
	// function __construct($id=0,$sql)
	// {
		// global $gl_uid;
		

		// parent::__construct($id,$sql);
	// }
}
