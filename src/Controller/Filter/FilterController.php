<?php

namespace App\Controller\Filter;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Filter\FilterManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/filter")
 */
class FilterController extends AbstractController
{
  private $filterManager;
  public function __construct(FilterManager $filterManager)
  {
    $this->filterManager = $filterManager;
  }

  /**
   * @Route("/validation/{uuid}", name="filter_validationr", methods={"POST"}, 
   * options={"description"="Filtre validation", "permission"="FILTER:VALIDATION"},
   * defaults={"uuid"=""})
   */
  public function validation($uuid, Request $request)
  {
    $groups = 'payment';
    try {
      $group = [
        'PAIEMENT' => 'payment',
        'PAIEMENT-VENTE' => 'paymentC',
        'CONTRAT' => 'contract',
        'FOLDER' => 'folderC',
        'REVERSEMENT' => 'repayment',
        'ETAT' => 'inventory',
        'RESILIATION' => 'terminate',
        'RESILIATION-DOSSIER' => 'terminateF',
        'RENOUVELLEMENT' => 'renew',
        'MUTATION' => 'mutation',
        'MANDAT' => 'mandate',
        'APPROVISIONNEMNT' => 'supply',
        'DEPENSE' => 'spent',
        'DEMANDE' => 'fund'
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      
      $datas = $this->filterManager->validation($data, $uuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/owner/{ownerUuid}", name="filter_owner", methods={"POST"}, 
   * options={"description"="Filtre propriétaire", "permission"="FILTER:OWNER"},
   * defaults={"ownerUuid"=""})
   */
  public function owner($ownerUuid, Request $request)
  {
    $groups = 'owner';
    try {
      $group = [
        'PROPRIETAIRE' => 'owner',
        'BIEN' => 'house',
        'LOCATIVE' => 'rental',
        'MANDAT' => 'mandate',
        'REVERSEMENT' => 'repayment',
        'RETRAIT' => 'withdrawll',
        'RENOUVELLEMENT_M' => 'renewMandate',
        'RESILIATION_M' => 'terminateM',
        'DASHBOARD' => 'owner',
        'LOT' => 'home_co'
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      
      $datas = $this->filterManager->owner($data, $ownerUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/tenant/{tenantUuid}", name="filter_tenant", methods={"POST"}, 
   * options={"description"="Filtre locataire", "permission"="FILTER:TENANT"},
   * defaults={"tenantUuid"=""})
   */
  public function tenant($tenantUuid, Request $request)
  {
    $groups = 'tenant';
    try {
      $group = [
        'LOCATAIRE' => 'tenant',
        'ARCHIVE' => 'tenant',
        'CONTRAT' => 'contract',
        'RESILIATION' => 'terminate',
        'ETAT' => 'inventory',
        'ENTREE' => 'invoice',
        'AUTRE' => 'invoice',
        'LOYER' => 'rent',
        'PENALITE' => 'penality',
        'FACTRESILIATION' => 'invoice',
        'RENEW' => 'renew',
        'AVIS' => 'notice',
        'PAIEMENT' => 'payment',
        'FILTRE_MOBILE' => 'invoice',
        'COURT-TERME' => 'invoice',
        'SHORT_CONTRACT' => 'short-contract',
        'ELECTRICITE' => 'electricite',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->tenant($data, $tenantUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'tenant', 'file', 'folder']]);
  }

  /**
   * @Route("/customer/{customerUuid}", name="filter_customer", methods={"POST"}, 
   * options={"description"="Filtre client", "permission"="FILTER:CUSTOMER"},
   * defaults={"customerUuid"=""})
   */
  public function customer($customerUuid, Request $request)
  {
    $groups = ['customer', 'file', 'folder'];
    try {
      $group = [
        'CLIENT' => ['customer', 'file', 'folder'],
        'DOSSIER' => ['folderC', 'file', 'folder'],
        'FACTURE' => ['invoiceF', 'file', 'folder'],
        'PAIEMENT' => ['paymentC', 'paymentC:inv', 'file', 'folder'],
        'MUTATION' => ['mutate', 'file', 'folder'],
        'RESILIATION' => ['terminateF', 'file', 'folder']
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->customer($data, $customerUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => $groups]);
    }

    return $this->json($response, 200, [], ['groups' => $groups]);
  }

  /**
   * @Route("/provider/{providerUuid}", name="filter_provider", methods={"POST"}, 
   * options={"description"="Filtre prestataire", "permission"="FILTER:PROVIDER"},
   * defaults={"providerUuid"=""})
   */
  public function provider($providerUuid, Request $request)
  {
    $groups = 'provider';
    try {
      $group = [
        'PRESTATAIRE' => 'provider',
        'DEVIS' => 'quote',
        'PRODUIT' => 'product',
        'CONTRAT' => 'providerC',
        'FAMILY' => 'family',
        'SUBFAMILY' => 'sub-family'
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->provider($data, $providerUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'default']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'default']]);
  }

  /**
   * @Route("/construction/{constructionUuid}", name="filter_construction", methods={"POST"}, 
   * options={"description"="Filtre Chantier", "permission"="FILTER:CONSTRUCTION"},
   * defaults={"constructionUuid"=""})
   */
  public function construction($constructionUuid, Request $request)
  {
    $groups = 'construction';
    try {
      $group = [
        'INTERVENTION' => 'construction',
        'DEVIS' => 'quote',
        'BON' => 'quote',
        'DEVIS_OWNER' => 'quote_owner',
        'BON_OWNER' => 'quote_owner',
        'FACTURE' => 'invoiceCo',
        'FACTURE_OWNER' => 'invoiceCo_owner',
        'FINANCEMENT' => 'funding',
        'REALISATION' => 'production',
        'PAIEMENT' => 'paymentF'
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->construction($data, $constructionUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'default']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'default']]);
  }

  /**
   * @Route("/promotion/{promotionUuid}", name="filter_promotion", methods={"POST"}, 
   * options={"description"="Filtre promotion", "permission"="FILTER:PROMOTION"},
   * defaults={"promotionUuid"=""})
   */
  public function promotion($promotionUuid, Request $request)
  {
    $groups = 'promotion';
    try {
      $group = [
        'MAISON' => 'home',
        'BUILDING' => 'building',
        'HOMETYPE' => 'homeType',
        'PROMOTION' => 'promotion',
        'SOUS_PROMOTION' => 'promotion',
        'TYPE_CHANTIER' => 'worksite'
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->promotion($data, $promotionUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/subdivision/{subdivisionUuid}", name="filter_subdivision", methods={"POST"}, 
   * options={"description"="Filtre lotissement", "permission"="FILTER:SUBDIVISION"},
   * defaults={"subdivisionUuid"=""})
   */
  public function subdivision($subdivisionUuid, Request $request)
  {
    $groups = 'subdivision';
    try {
      $group = [
        'LOTISSEMENT' => ['subdivision', 'file', 'folder'],
        'ILOT' => ['islet', 'islet:i', 'file', 'folder'],
        'LOT' => ['lot', 'lot:c', 'file', 'folder']
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->subdivision($data, $subdivisionUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => $groups]);
  }

  /**
   * @Route("/treasury/{treasuryUuid}", name="filter_treasury", methods={"POST"}, 
   * options={"description"="Filtre tresorerie", "permission"="FILTER:TREASURY"},
   * defaults={"treasuryUuid"=""})
   */
  public function treasury($treasuryUuid, Request $request)
  {
    $groups = 'treasury';
    try {
      $group = [
        'JOURNEE' => 'day',
        'DEMANDE' => 'fund',
        'DEPENSE' => 'spent',
        'CLIENT' => 'paymentC',
        'LOCATAIRE' => 'payment',
        'TRESORERIE' => 'treasury',
        'FINANCEMENT' => 'paymentF',
        'REVERSEMENT' => 'paymentR',
        'TRANSACTION' => 'transaction',
        'APPROVISIONNEMENT' => 'supply',
        'FUNDS_PAYMENT' => 'funds-payment',
        'TIERS' => 'invoiceP',
        'RESERVATION' => 'paymentP',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->treasury($data, $treasuryUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/demande/{fundUuid}", name="filter_fund_request", methods={"POST"}, 
   * options={"description"="Filtre Demande", "permission"="FILTER:FUNDREQUEST"},
   * defaults={"fundUuid"=""})
   */
  public function fundRequest($fundUuid, Request $request)
  {
    $groups = 'fund';
    try {
      $group = [
        'DEMANDE' => 'fund',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->fundRequest($data, $fundUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/ticket/{ticketUuid}", name="filter_ticket", methods={"POST"}, 
   * options={"description"="Filtre Ticket", "permission"="FILTER:TICKET"},
   * defaults={"ticketUuid"=""})
   */
  public function ticket($ticketUuid, Request $request)
  {
    $groups = 'ticket';
    try {
      $group = [
        'TICKET' => 'ticket',
        'CATEGORY' => 'category'
      ];
    
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->ticket($data, $ticketUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder','construction']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder','construction']]);
  }

  /**
   * @Route("/user/{userUuid}", name="user_filter", methods={"POST"}, 
   * defaults={"userUuid"=""}, 
   * options={"description"="Filtre user", "permission"="FILTER:USER"})
   */
  public function user($userUuid, Request $request)
  {
    $groups = 'user';
    try {
      $group = [
        'USER' => 'user',
        'PERMISSION' => 'role',
        'SERVICE' => 'service',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->user($data, $userUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/crm/{crmUuid}", name="crm_filter", methods={"POST"}, defaults={"crmUuid"=""}, 
   * options={"description"="Filtre CRM", "permission"="FILTER:CRM"})
   */
  public function crm($crmUuid, Request $request)
  {
    $groups = 'prospect';
    try {
      $group = [
        'PROSPECT' => 'prospect',
        'ARCHIVER' => 'prospect',
        'ARCHIVER_LOCATION' => 'prospect',
        'PROSPECT_LOCATION' => 'prospect',
        'OFFRE' => 'offre:list',
        'RESERVATION' => 'reservation',
        'PAIEMENT' => 'paiement',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->crm($data, $crmUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }


  /**
   * @Route("/maps/{mapsUuid}", name="filter_maps", methods={"POST"}, 
   * options={"description"="Filtre maps", "permission"="FILTER:MAPS"},
   * defaults={"mapsUuid"=""})
   */
  public function maps($mapsUuid, Request $request)
  {
    $groups = 'house';
    try {
      $group = [
        'BIEN' => 'house',
        'PROMOTION' => 'promotion',
        'LOTISSEMENT' => 'subdivision',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->maps($data, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/calendrier/{calendrierUuid}", name="filter_calendrier", methods={"POST"}, 
   * options={"description"="Filtre calendrier", "permission"="FILTER:CALENDRIER"},
   * defaults={"calendrierUuid"=""})
   */
  public function calendrier($calendrierUuid, Request $request)
  {
    $groups = 'house';
    try {
      $group = [
        'CONTRAT' => 'contract',
        'MANDAT' => 'mandate',
        'DOSSIER' => 'folder',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->calendrier($data, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
  }

  /**
   * @Route("/mailSms/{mailSmsUuid}", name="filter_mailSms", methods={"POST"}, 
   * options={"description"="Filtre mail & sms", "permission"="FILTER:MAILSMS"},
   * defaults={"mailSmsUuid"=""})
   */
  public function mailSms($mailSmsUuid, Request $request)
  {
    try {
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->mailSms($data, $agency);
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => ['mailSms', 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => ['mailSms', 'file', 'folder']]);
  }

  /**
   * @Route("/trustee/{trusteeUuid}", name="filter_trustee", methods={"POST"}, 
   * options={"description"="Filtre syndic", "permission"="FILTER:TRUSTEE"},
   * defaults={"trusteeUuid"=""})
   */
  public function trustee($trusteeUuid, Request $request)
  {
    $groups = 'trustee';
    try {
      $group = [
        'SYNDIC' => 'trustee',
        'MANDAT' => 'mandate',
        'LOT' => 'home_co',
        'HOUSE_CO' => 'home_co',
        'HOME_CO' => 'home_co',
        'INFRASTRUCTURE' => 'infrastructure',
        'APPEL' => 'funds-apeal',
        'PROVISION' => 'funds-payment',
        'CO-PROPRIETAIRE' => 'owner',
        'PROPRIETAIRE' => 'owner',
        'FACTURE' => 'invoiceCo',
        'DEVIS' => 'quote',
        'FOURNISSEUR' => 'provider',
        'INTERVENTION' => 'construction',
        'PROPRIETAIRE' => 'owner',
        'BIEN' => 'house',
        'LOCATIVE' => 'rental'
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->trustee($data, $trusteeUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      if (isset($data->type) && $data->type == 'VERTICAL') {
        $groups = 'houseco-lot';
      }
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'default', 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'default', 'file', 'folder']]);
  }

  /**
   * @Route("/budget/{budgetUuid}", name="filter_budget", methods={"POST"}, 
   * options={"description"="Filtre budget", "permission"="FILTER:BUDGET"},
   * defaults={"budgetUuid"=""})
   */
  public function budget($budgetUuid, Request $request)
  {
    $groups = 'budget';
    try {
      $group = [
        'BUDGET' => 'budget',
        'CATEGORY' => 'load-category',
        'TYPE_LOAD' => 'load',
        'ETAT_BUDGETAIRE' => 'budget',
        'ETAT_FINANCIER' => 'budget',
        'FINANCE' => 'budget',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->budget($data, $budgetUuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'default']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'default']]);
  }

  /**
   * @Route("/ressource/{uuid}", name="ressource_filter_ressource", methods={"POST"}, 
   * options={"description"="Filtre ressource", "permission"="FILTER:RESSOURCE"},
   * defaults={"uuid"=""})
   */
  public function ressource($uuid, Request $request)
  {
    $groups = 'budget';
    try {
      $group = [
        'RESSOURCE' => 'ressource',
      ];
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->ressource($data, $uuid, $agency);
      $groups = isset($data->type) ? $group[$data->type] : $groups;
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'default']]);
    }

    return $this->json($response, 200, [], ['groups' => [$groups, 'default']]);
  }

   /**
   * @Route("/equipement/{equipementUuid}", name="filter_equipement", methods={"POST"}, 
   * options={"description"="Filtre equipement", "permission"="FILTER:EQUIPEMENT"},
   * defaults={"equipementUuid"=""})
   */
  public function equipement($equipementUuid, Request $request)
  {
    try {
      $data = json_decode($request->getContent());
      $agency = AgencyHelper::agency($this->getUser());
      $datas = $this->filterManager->equipement($data, $agency);
      $msg = count($datas) > 0 ? "Votre recherche a renvoyé " . count($datas) . " résultats." : "Il n'y a aucun résultats disponible concernant votre recherche.";
      $response = (new JsonHelper($datas, $msg, 'success', 200, []))->serialize();
    } catch (ExceptionApi $e) {
      $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
      return $this->json($response, $e->getCode(), [], ['groups' => ['equipment', 'file', 'folder']]);
    }

    return $this->json($response, 200, [], ['groups' => ['equipment', 'file', 'folder']]);
  }


}
