<?php
// ---------------------------------------------------------------------------------------------
//   Définitions des roles
// ---------------------------------------------------------------------------------------------

$tabRolesEA=array();

// ---- Liste des roles disponibles
$tabRolesEA["TypeMembre"]="type.membre";
$tabRolesEA["TypePilote"]="type.pilote";
$tabRolesEA["TypeInstructeur"]="type.instructeur";
$tabRolesEA["TypeFournisseur"]="type.fournisseur";

$tabRolesEA["AccesAbonnements"]="facturation.abonnement.read";
$tabRolesEA["AccesReservations"]="reservations.reservation.access";
$tabRolesEA["AccesMaintenances"]="ressources.maintenance.access";

$tabRolesEA["AccesSuivi"]="suivi.module.access";
$tabRolesEA["AccesSuiviEcheances"]="suivi.echeances.access";
$tabRolesEA["AccesSuiviEcheancesMembres"]="suivi.echeances.read";
$tabRolesEA["AccesSuiviListeComptes"]="suivi.comptes.access";
$tabRolesEA["AccesSuiviTableauBord"]="suivi.tableaubord.access";
$tabRolesEA["AccesSuiviVolsMembres"]="aviation.suivivols.access";
$tabRolesEA["AccesSuiviHorametre"]="ressources.horametre.access";
$tabRolesEA["AccesSuiviAnnuel"]="aviation.suiviannuel.access";
$tabRolesEA["AccesSuiviTaxeAT"]="suivi.taxeat.access";
$tabRolesEA["AccesComptabilite"]="comptabilite.module.access";
$tabRolesEA["AccesComptaMouvements"]="comptabilite.mouvement.read";
$tabRolesEA["AccesComptaExtrait"]="comptabilite.extrait.read";
$tabRolesEA["AccesComptaFactures"]="comptabilite.facture.read";
$tabRolesEA["AccesComptaResultat"]="comptabilite.resultat.read";
$tabRolesEA["AccesComptaBilan"]="comptabilite.bilan.read";

$tabRolesEA["AccesCompte"]="comptes.compte.read";
$tabRolesEA["AccesTransfert"]="comptes.transfert.read";
$tabRolesEA["AccesCredite"]="comptes.credite.read";
$tabRolesEA["AccesIndicateurs"]="indicateurs.indicateur.read";
$tabRolesEA["AccesVols"]="aviation.vols.read";
$tabRolesEA["AccesSuiviVols"]="suivi.vols.read";
$tabRolesEA["AccesDisponibilites"]="membre.disponibilite.read";



$tabRoles["type.membre"]="Membre";
$tabRoles["type.pilote"]="Pilote";
$tabRoles["type.instructeur"]="Instructeur";
$tabRoles["type.fournisseur"]="Fournisseur";

$tabRoles["facturation.abonnement.access"]="Accès à la liste des abonnements";
$tabRoles["reservations.reservation.access"]="Accès au calendrier de réservations";
$tabRoles["ressources.maintenance.access"]="Accès à la liste des maintenances";

$tabRoles["suivi.module.access"]="Accès au module de suivi du club";
$tabRoles["suivi.echeances.access"]="Accès à la page de suivi des échéances";
$tabRoles["suivi.echeances.read"]="Accès à la page de suivi des échéances pour les membres";
$tabRoles["suivi.comptes.access"]="Accès à la page de la liste des comptes";
$tabRoles["suivi.tableaubord.access"]="Accès à la page des tableau de bord";
$tabRoles["aviation.suivivols.access"]="Accès à la page de suivi des membres par les instructeur pour les vols";
$tabRoles["ressources.horametre.access"]="Accès à la page de suivi des horamètres";
$tabRoles["aviation.suiviannuel.access"]="Accès à la page de suivi annuel des vols pour tous les membres";
$tabRoles["suivi.taxeat.access"]="Accès à la page de saisie des taxes d'atterrissage";

$tabRoles["comptabilite.module.access"]="Accès au module de comptabilité";
$tabRoles["comptabilite.mouvement.read"]="Accès à la page de saisi d'un mouvement";
$tabRoles["comptabilite.extrait.read"]="Accès à la page de suivi des comptes";
$tabRoles["comptabilite.facture.read"]="Accès à la liste des factures";
$tabRoles["comptabilite.resultat.read"]="Accès au résultat comptable";
$tabRoles["comptabilite.bilan.read"]="Accès au bilan comptable";
$tabRoles["comptabilite.fournisseur.read"]="Accès à la liste des fournisseurs";
$tabRoles["comptabilite.fournisseur.update"]="Accès à la liste des fournisseurs";

$tabRoles["comptes.compte.read"]="Accès à la page d'affichage du compte";
$tabRoles["comptes.transfert.read"]="Accès à la page de transfert d'un compte à l'autre";
$tabRoles["comptes.credite.read"]="Accès à la page de crédit de son compte";
$tabRoles["indicateurs.indicateur.read"]="Accès à la page d'indicateurs";

$tabRoles["facturation.presence.read"]="Accès à la page des présences";
$tabRoles["facturation.presences.read"]="Accès au tableau des présences";
$tabRoles["facturation.ponctuelle.read"]="Accès à la page de saisie d'une présence ponctuelle";
$tabRoles["facturation.vacances.read"]="Accès à la page de saisie des vacances";
$tabRoles["facturation.plage.read"]="Accès à la page de configuration des plages horaires";

$tabRoles["aviation.vols.read"]="Accès au suivi des vols";
$tabRoles["suivi.vols.read"]="Accès au suivi des vols des membres";
$tabRoles["membre.disponibilite.read"]="Accès à la page de saisi des disponibilités";



$tabRolesEA["AccesConfigComptes"]="admin.compte.read";
$tabRolesEA["AccesConfigPostes"]="admin.poste.read";
$tabRolesEA["AccesConfigTarifs"]="admin.tarif.read";
$tabRolesEA["AccesConfigPrevisions"]="admin.prevision.read";
$tabRolesEA["AccesConfigNavigation"]="admin.navigation.read";
$tabRolesEA["AccesConfigInstruction"]="admin.formation.read";

$tabRoles["admin.compts.read"]="Accès à la page de modification des numéro de comptes";
$tabRoles["admin.poste.read"]="Accès à la page de modification des postes";
$tabRoles["admin.tarif.read"]="Accès à la page de configuration des tarifs";
$tabRoles["admin.prevision.read"]="Accès à la page de gestion des prévisions";
$tabRoles["admin.navigation.read"]="Accès à la page de configuration des points de navigation";
$tabRoles["admin.formation.read"]="Accès à la page de configuration de la progression en ligne";


$tabRolesEA["AccesConfigExercices"]="admin.exercice.read";
$tabRolesEA["AccesConfigReferences"]="admin.references.read";
$tabRolesEA["AccesConfigRefEnac"]="admin.refenac.read";
$tabRolesEA["ModifUserLache"]="membres.lache.update";
$tabRolesEA["ModifUserDecouvert"]="membres.decouvert.update";
$tabRolesEA["ModifUserTarif"]="membres.tarif.update";
$tabRolesEA["ModifUserIdCpt"]="membres.idcpt.update";
$tabRolesEA["ModifUserDisponibilite"]="membres.disponibilite.update";
$tabRolesEA["ModifUserDteInscription"]="membres.inscription.update";
$tabRolesEA["ModifReservations"]="reservations.reservation.update";
$tabRolesEA["ModifResaBlocker"]="reservations.blocker.update";


$tabRoles["admin.exercice.read"]="Accès à la page de configuration de la liste des exercices (Synthèse de vol)";
$tabRoles["admin.references.read"]="Accès à la page de configuration de la liste des références d'exercice (Synthèse de vol)";
$tabRoles["admin.refenac.read"]="Accès à la page de configuration de la liste des références ENAC (Synthèse de vol)";

//$tabRoles["AffUserComptes"]="Afficher le solde du compte sur la fiche du membre";
//$tabRoles["AffUserHeures"]="Afficher les heure de vol sur la fiche du membre";

$tabRoles["membres.lache.update"]="Lacher des membres sur les ressources (avions)";
$tabRoles["membres.decouvert.update"]="Modifier le découvert d'un membre";
$tabRoles["membres.tarif.update"]="Modifier le taux de remboursement horaire d'un instructeur";
$tabRoles["membres.idcpt.update"]="Modifier le compte de saisie";
$tabRoles["membres.disponibilite.read"]="Voir les disponibilités";
$tabRoles["membres.disponibilite.update"]="Modifier les disponibilités";
$tabRoles["membres.inscription.update"]="Modifier la date d'inscription";
$tabRoles["membres.membre.soi.read"]="Voir les informations sur soi même";

$tabRoles["reservations.reservation.update"]="Autorise la modification de toutes les réservations";
$tabRoles["reservations.blocker.update"]="Autorise à définir une réservation comme un bloqueur";


$tabRolesEA["CreeRessource"]="ressources.ressource.create";
$tabRolesEA["ModifRessourceSauve"]="ressources.ressource.update";
$tabRolesEA["ModifRessource"]="ressources.ressource.update";
$tabRolesEA["ModifRessourceParametres"]="ressources.parametre.update";
$tabRolesEA["DesactiveRessource"]="ressources.ressource.disable";
$tabRolesEA["SupprimeRessource"]="ressources.ressource.delete";
$tabRolesEA["ModifWaypoint"]="navigation.import.update";
$tabRolesEA["ModifNavigation"]="navigation.detail.update";

$tabRoles["ressources.ressource.read"]="Affiche les ressources (avion)";
$tabRoles["ressources.ressource.create"]="Créer une nouvelle ressource (avion)";
$tabRoles["ressources.ressource.update"]="Modifier les ressources (avion)";
$tabRoles["ressources.parametre.update"]="Modification des paramètres d'une ressource";
$tabRoles["ressources.ressource.disable"]="Désactive une ressource (avion)";
$tabRoles["ressources.ressource.delete"]="Supprimer une ressource (avion)";

$tabRoles["navigation.import.update"]="Import de waypoints";
$tabRoles["navigation.detail.update"]="Modification d'une navigation";


$tabRolesEA["AccesSecurite"]="securite.module.access";
$tabRolesEA["AccesRex"]="securite.rex.read";
$tabRolesEA["CreeRex"]="securite.rex.create";
$tabRolesEA["ModifRex"]="securite.rex.update";
$tabRolesEA["ModifRexSynthese"]="securite.rexsynthese.update";
$tabRolesEA["ModifRexStatus"]="securite.rexstatus.update";
$tabRolesEA["SupprimeRex"]="securite.rex.delete";
$tabRolesEA["AccesEvents"]="securite.event.read";
$tabRolesEA["CreeEvent"]="securite.event.create";
$tabRolesEA["ModifEvent"]="securite.event.update";
$tabRolesEA["ModifEventStatus"]="securite.event_status.update";
$tabRolesEA["OwnerEvent"]="type.event_owner";


$tabRoles["securite.module.access"]="Accès au menu sécurité";
$tabRoles["securite.rex.read"]="Accès à la liste des REX";
$tabRoles["securite.rex.create"]="Création d'un REX";
$tabRoles["securite.rex.update"]="Modification des REX";
$tabRoles["securite.rexsynthese.update"]="Modification de la synthèse d'un REX";
$tabRoles["securite.rexstatus.update"]="Modication du status d'un REX";
$tabRoles["securite.rex.delete"]="Suppression d'un REX";
$tabRoles["securite.event.read"]="Accès à la liste des évenements";
$tabRoles["securite.event.create"]="Création d'un évenement";
$tabRoles["securite.event.update"]="Modification d'un évenement";
$tabRoles["securite.event_status.update"]="Modification du status d'un évenement";
$tabRoles["type.event_owner"]="Autorisé à être responsable d'un event";




$tabRolesEA["AccesSynthese"]="aviation.synthese.read";
$tabRolesEA["CreeSynthese"]="aviation.synthese.create";
$tabRolesEA["ModifSynthese"]="aviation.synthese.update";
$tabRolesEA["SupprimeSynthese"]="aviation.synthese.delete";
$tabRolesEA["SignSynthese"]="aviation.synthese.sign";
$tabRolesEA["ModifExercice"]="admin.updexo.update";
$tabRolesEA["AccesConfigFormations"]="admin.formation.read";
$tabRolesEA["ModifFormation"]="admin.formation.update";
$tabRolesEA["ModifLivret"]="aviation.livret.update";
$tabRolesEA["SupprimeExercice"]="aviation.exercice.delete";
$tabRolesEA["SupprimeFormation"]="admin.formation.delete";
$tabRolesEA["AccesFormations"]="aviation.formation.access";
$tabRolesEA["CreeNavigation"]="navigation.navigation.create";
$tabRolesEA["ListeVols"]="aviation.vols.all.read";
$tabRolesEA["ListeTerrains"]="aviation.terrains.read";
$tabRolesEA["AccesAvions"]="ressource.suivi_avion.read";
$tabRolesEA["AccesFichesMaintenance"]="ressource.signalement.read";
$tabRolesEA["AccesFichesValidation"]="ressource.signalement.read";
$tabRolesEA["CreeMaintenance"]="ressources.maintenance.create";
$tabRolesEA["ModifMaintenance"]="ressources.maintenance.update";
$tabRolesEA["PlanifieMaintenance"]="ressources.maintenance.update";
$tabRolesEA["ValideFichesMaintenance"]="ressources.signalement.validate";
$tabRolesEA["RefuserFicheMaintenance"]="ressources.signalement.validate";
$tabRolesEA["SupprimeMaintenance"]="ressources.maintenance.delete";


$tabRoles["aviation.synthese.read"]="Accès à toutes les fiches de synthèse de vol";
$tabRoles["aviation.synthese.create"]="Création d'une fiche de synthèse de vol";
$tabRoles["aviation.synthese.update"]="Modification d'une fiche de synthèse de vol";
$tabRoles["aviation.synthese.delete"]="Suppression d'une fiche de synthèse de vol";
$tabRoles["aviation.synthese.sign"]="Signature Instructeur d'une fiche de synthèse de vol";
$tabRoles["admin.updexo.update"]="Modification des exercices dans la configuration des livrets de progression";
$tabRoles["admin.formation.read"]="Accès à la configuration des formations";
$tabRoles["admin.formation.update"]="Modification d'une formation pour les livret de progression";
$tabRoles["aviation.livret.update"]="Modification/Création d'un livret de progression";
// A crééer SupprimeExercice
$tabRoles["admin.exercice.delete"]="Suppression d'un exercice dans la configuration des livret de progression";
$tabRoles["aviation.exercice.delete"]="Suppression d'un exercice dans la configuration des livret de progression";
$tabRoles["admin.formation.delete"]="Suppression d'un livret de progression";
$tabRoles["aviation.formations.access"]="Accès à la page de suivi des formations";
$tabRoles["admin.formation.access"]="Accès à la page de suivi des formations";
$tabRoles["navigation.navigation.create"]="Créer une navigation";
$tabRoles["aviation.vols.all.read"]="Autorise l'affichage des vols des membres";
$tabRoles["aviation.terrains.read"]="Autorise l'affichage des terrains visités par les des membres";

$tabRoles["ressource.suivi_avion.read"]="Accès au suivi des avions";

$tabRoles["ressource.signalement.read"]="Accès à la page de saisi des signalements";
$tabRoles["ressource.signalement.validate"]="Autorise la validation des signalements";
$tabRoles["ressource.signalement.create"]="Autorise la création des signalements";
$tabRoles["ressource.signalement.update"]="Autorise la modification des signalements";
$tabRoles["ressource.signalement.delete"]="Autorise la suppression des signalements";

$tabRoles["ressources.maintenance.read"]="Lire les maintenances";
$tabRoles["ressources.maintenance.create"]="Création d'une maintenance";
$tabRoles["ressources.maintenance.update"]="Modification d'une maintenance";
$tabRoles["ressources.maintenance.delete"]="Suppression d'une maintenance";


$tabRolesEA["AccesManifestations"]="manifestations.module.access";
$tabRolesEA["CreeManifestation"]="manifestations.manifestation.create";
$tabRolesEA["ModifManifestation"]="manifestations.manifestation.update";
$tabRolesEA["ModifParticipant"]="manifestations.participants.update";
$tabRolesEA["SupprimeManifestation"]="manifestations.manifestation.delete";


$tabRoles["manifestations.module.access"]="Accès au calendrier des manifestations";
$tabRoles["manifestations.manifestation.create"]="Création d'une manifestation";
$tabRoles["manifestations.manifestation.update"]="Modification des manifestations";
$tabRoles["manifestations.participants.update"]="Ajout/Suppression de participants à une manifestation";
$tabRoles["manifestations.manifestation.delete"]="Suppression d'une manifestation";


// Comptabilité
$tabRolesEA["AfficheSignatureCompte"]="comptes.signature.read";
$tabRolesEA["AfficheDetailMouvement"]="comptes.detail.read";

$tabRoles["comptes.signature.read"]="Vérifie la signature des transactions";
$tabRoles["comptes.detail.read"]="Affiche le détail d'un mouvement";


// Facturation
$tabRolesEA["AccesFactures"]="facturation.facture.read";
$tabRolesEA["ListeFactures"]="facturation.facture.read";
$tabRolesEA["PayerFacture"]="facturation.facture.update";
$tabRolesEA["FactureManips"]="manifestations.facture.update";
$tabRolesEA["EnregistreFacture"]="facturation.facture.update";
$tabRolesEA["CreeMouvement"]="comptabilite.mouvement.create";
$tabRolesEA["CreeFacture"]="comptabilite.facture.create";
$tabRolesEA["CreeFournisseur"]="comptabilite.fournisseur.create";



$tabRoles["facturation.abonnement.read"]="Lister l'ensemble des factures";
$tabRoles["facturation.facture.read"]="Lister l'ensemble des factures";
$tabRoles["facturation.facture.update"]="Modifier des factures";
$tabRoles["manifestations.facture.update"]="Facture une manifestation";
$tabRoles["comptabilite.mouvement.create"]="Création d'un mouvement";
$tabRoles["comptabilite.facture.create"]="Créer une nouvelle facture";
$tabRoles["comptabilite.facture.update"]="Modifie une facture";
$tabRoles["comptabilite.facture.delete"]="Supprime une facture";
$tabRoles["comptabilite.fournisseur.create"]="Créer un fournisseur";


// Baptèmes
$tabRolesEA["CreeBapteme"]="aviation.bapteme.create";
$tabRolesEA["AccesBaptemes"]="aviation.bapteme.read";
$tabRolesEA["AccesBapteme"]="aviation.bapteme.read";
$tabRolesEA["ModifBapteme"]="aviation.bapteme.update";
$tabRolesEA["ModifBaptemePaye"]="aviation.paiement.update";
$tabRolesEA["SupprimeBapteme"]="aviation.bapteme.delete";
$tabRolesEA["AutoriseBapteme"]="type.pilote_bapteme";
$tabRolesEA["NotifBapteme"]="aviation.bapteme.notify";


$tabRoles["aviation.bapteme.create"]="Création d'un baptème";
$tabRoles["aviation.bapteme.read"]="Accès à la page des baptèmes";
$tabRoles["aviation.bapteme.update"]="Modifier un baptème";
$tabRoles["aviation.paiement.update"]="Modification de la date de paiement d'un baptème";
$tabRoles["aviation.bapteme.delete"]="Suppression d'un baptème";
$tabRoles["type.pilote_bapteme"]="Autorisé à effecturer des baptèmes";
$tabRoles["aviation.bapteme.notify"]="Notification en cas d'ajout ou de mise à jour d'un baptème via l'API";


$tabRolesEA["NotifDecouvert"]="suivi.decouvert.notify";
$tabRolesEA["NotifMaintenance"]="ressources.maintenance.notify";

$tabRoles["suivi.decouvert.notify"]="Personne à mettre en copie des notifications de découvert";
$tabRoles["ressources.maintenance.notify"]="Personne à mettre à notifier lorsqu'un avion est proche de la prochaine maintenance";



?>
