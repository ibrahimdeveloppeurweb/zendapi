<?php

namespace App\Controller\Dashboard;

use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Dashboard\DashboardManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/dashboard")
 */
class DashboardController extends AbstractController
{
    private $dashboardManager;
    public function __construct(DashboardManager $dashboardManager)
    {
        $this->dashboardManager = $dashboardManager;
    }

    /**
     * @Route("/principal/{uuid}", name="dashboard_principal", methods={"GET","POST"}, 
     * options={"description"="tableau de bord viewer principal", "permission"="DASHBOARD:PRINCIPAL"})
     */
    public function principal(Request $request, $uuid)
    {
        $groups = 'owner';
        try {
            $group = [
                'DASH_OWNER-Tout' => 'owner',
                'DASH_OWNER-Actif' => 'owner',
                'DASH_OWNER-Inactif' => 'owner',

                'DASH_TENANT-Tout' => 'tenant',
                'DASH_TENANT-Actif' => 'tenant',
                'DASH_TENANT-Inactif' => 'tenant',

                'DASH_CONTRACT-Tout' => 'contract',
                'DASH_CONTRACT-Actif' => 'contract',
                'DASH_CONTRACT-Inactif' => 'contract',
                'DASH_CONTRACT-Resilié' => 'contract',

                'DASH_MANDAT-Tout' => 'mandate',
                'DASH_MANDAT-Valide' => 'mandate',
                'DASH_MANDAT-Invalide' => 'mandate',
                'DASH_MANDAT-Resilié' => 'mandate',

                'DASH_CUSTOMER-Tout' => 'customer',
                'DASH_CUSTOMER-Actif' => 'customer',
                'DASH_CUSTOMER-Inactif' => 'customer',

                'DASH_LOCATIVE-Tout' => 'rental',
                'DASH_LOCATIVE-Disponible' => 'rental',
                'DASH_LOCATIVE-Occupée' => 'rental',
                'DASH_LOCATIVE-Reservée' => 'rental',
                
                'DASH_TICKET-Tout' => 'ticket',

                'DASH_IMMOBILIER-Tout' => 'house',
                'DASH_IMMOBILIER-Vente' => 'house',
                'DASH_IMMOBILIER-Disponible' => 'house',
                'DASH_IMMOBILIER-Vendus' => 'house',
                'DASH_IMMOBILIER-Reserve' => 'house',

                'DASH_INTERVENTION-Tout' => 'construction',
                'DASH_FOURNISSEUR-Tout' => 'provider',

                'DASH_REPAYMENT-Tout' => 'repayment',
                'DASH_PAYMENT-Tout' => 'payment',
                'DASH_FACTURE-Tout' => 'invoice',
                'DASH_FACTURE-Attente' => 'invoice',
                'DASH_FACTURE-Impaye' => 'invoice',
                'DASH_FACTURE-En cours' => 'invoice',
                'DASH_FACTURE-solde' => 'invoice',

                'DASH_PROMOTION-Programme' => 'promotion',
                'DASH_PROMOTION-Montant' => 'promotion',
                
                'DASH_HOME-Occupes' => 'home',
                'DASH_HOME-Reserve' => 'home',
                'DASH_HOME-Disponible' => 'home',

                'DASH_LOT-Occupes' => 'lot',
                'DASH_LOT-Reserve' => 'lot',
                'DASH_LOT-Disponible' => 'lot',
                'DASH_LOT-Tout' => 'subdivision',

                'DASH_PROSPECT-Tout' => 'prospect',
                'DASH_PROSPECT-Achat' => 'prospect',
                'DASH_PROSPECT-Location' => 'prospect',

                'DASH_RESERVATION-Tout' => 'reservation',
                'DASH_RESERVATION-Achat' => 'reservation',
                'DASH_RESERVATION-Location' => 'reservation',

                'DASH_INVOCEPRE-Vente' => 'invoiceP',
                'DASH_INVOCEPRE-Achat' => 'invoiceP',
                'DASH_INVOCEPRE-Location' => 'invoiceP',

                
            ];
            
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $resultat = $this->dashboardManager->principal($data, $agency, $uuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($resultat, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
    }

    /**
     * @Route("/wallet/{uuid}", name="dashboard_wallet", methods={"GET","POST"}, 
     * options={"description"="tableau de bord portefeuille de gestion agence ou proprietaire", "permission"="DASHBOARD:WALLET"})
     */
    public function wallet(Request $request, $uuid)
    {
        $groups = 'rent';
        try {
            $group = [
                'AGENCY' => 'wallet',
                'OWNER' => 'wallet',

                'SOLDE_AGENCY' => 'wallet',
                'COMMISSION_LOYER' => 'wallet',
                'CAUTION_AGENCY' => 'wallet',
                'TVA_COMMISSION_AGENCY' => 'wallet',
                'DEPENSE_AGENCY' => 'wallet',
                'CIE_SODECI_AGENCY' => 'wallet',
                'HONORAIRE_AGENCE_AGENCY' => 'wallet',
                'TIMBRES_FISCAUX_AGENCY' => 'wallet',
                'DROIT_ENREGISTREMENT_AGENCY' => 'wallet',
                'FRAIS_DOSSIER_AGENCY' => 'wallet',
                'FRAIS_ASSURANCE_AGENCY' => 'wallet',
                'AUTRE_AGENCY' => 'wallet',

                'SOLDE_OWNER' => 'wallet',
                'LOYER' => 'wallet',
                'CAUTION_OWNER' => 'wallet',
                'COMMISSION_OWNER' => 'wallet'
            ];
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $resultat = $this->dashboardManager->wallet($data, $agency, $uuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($resultat, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'tenant', 'dashboard']]);
    }

    /**
     * @Route("/validation/{uuid}", name="dashboard_validation", methods={"GET","POST"}, 
     * options={"description"="widget de mes validation", "permission"="DASHBOARD:VALIDATION"})
     */
    public function validation(Request $request, $uuid)
    {
        $uuid= $uuid==='null'? null: $uuid;
        $groups = 'rent';
        try {
            $group = ['TOUT' => 'rent'];
            $data = json_decode($request->getContent());
          
            $data->type = $data->type === 'TOUT' ? $data->type : 'TOUT';
            $agency = AgencyHelper::agency($this->getUser());
            $resultat = $this->dashboardManager->validation($data, $agency, $uuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($resultat, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => []]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'tenant', 'dashboard']]);
    }

    /**
     * @Route("/default", name="dashboard_default", methods={"GET","POST"}, 
     * options={"description"="Tableau de bord Principal", "permission"="DASHBOARD:DEFAULT"})
     */
    public function default(Request $request)
    {
        $groups = 'rent';
        try {
            $group = ['TOUT' => 'rent'];
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $resultat = $this->dashboardManager->default($data, $agency);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($resultat, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'tenant', 'dashboard']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'tenant', 'dashboard']]);
    }

    /**
     * @Route("/owner", name="dashboard_owner", methods={"GET","POST"}, 
     * options={"description"="Tableau de bord propriétaire", "permission"="DASHBOARD:OWNER"})
     */
    public function owner(Request $request)
    {
        $groups = 'mandate';
        try {
            $group = [
                'TOUT' => 'mandate',
                'OWNER' => 'mandate',
            ];
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $owner = $this->dashboardManager->owner($data, $agency);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($owner, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'dashboard']]);
        }
        return $this->json($response, 200, [], [ 'groups' => [$groups, 'file', 'folder', 'dashboard']]);
    }

    /**
     * @Route("/tenant", name="dashboard_tenant", methods={"GET","POST"}, 
     * options={"description"="Tableau de bord Locataire", "permission"="DASHBOARD:TENANT"})
     */
    public function tenant(Request $request)
    {
        $groups = 'contract';
        try {
            $group = [
                'TOUT' => 'contract', 
                'LOYER' => 'dashboard', 
                'PENALITE' => 'dashboard',
                'AUTRE' => 'dashboard',
                'ENTREE' => 'dashboard',
                'RENOUVELLEMENT' => 'dashboard'
            ];
            $data = json_decode($request->getContent());
            $data->type = $data->type === 'LOCATION' ? 'TOUT' : $data->type;
            $agency = AgencyHelper::agency($this->getUser());
            $tenant = $this->dashboardManager->tenant($data, $agency);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($tenant, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'contract']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'contract']]);
    }

    /**
     * @Route("/treasury/{uuid}", name="dashboard_treasury", methods={"GET","POST"}, 
     * defaults={"uuid" =""}, options={"description"="Tableau d'une tresorerie", "permission"="DASHBOARD:TREASURY"})
     */
    public function treasury(Request $request, $uuid)
    {
        $groups = 'treasury';
        try {
            $group = ['TRESORERIE' => 'treasury'];
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $treasury = $this->dashboardManager->treasury($data, $agency, $uuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($treasury, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'contract']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'contract']]);
    }

    /**
     * @Route("/promotion/{uuid}", name="dashboard_promotion", methods={"GET","POST"}, 
     * defaults={"uuid" =""}, options={"description"="Tableau promotion", "permission"="DASHBOARD:PROMOTION"})
     */
    public function promotion(Request $request, $uuid)
    {
        $groups = 'promotion';
        try {
            $group = [
                'TOUT' => 'promotion',
                'PROMOTION' => 'promotion',
                'MAISON' => 'home'
            ];
            $data = json_decode($request->getContent());
            $data->type = $data->type === 'PROGRAMME' ? 'TOUT' : $data->type;
            $agency = AgencyHelper::agency($this->getUser());
            $promotion = $this->dashboardManager->promotion($data, $agency, $uuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($promotion, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
    }
    
    /**
     * @Route("/lotissement/{uuid}", name="dashboard_lotissement", methods={"GET","POST"}, 
     * defaults={"uuid" =""}, options={"description"="Tableau lotissement", "permission"="DASHBOARD:LOTISSEMENT"})
     */
    public function lotissement(Request $request, $uuid)
    {
        $groups = 'subdivision';
        try {
            $group = [
                'TOUT' => 'subdivision',
                'LOTISSEMENT' => 'subdivision',
                'ILOT' => 'islet',
                'LOT' => 'lot'
            ];
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $subdivision = $this->dashboardManager->lotissement($data, $agency, $uuid);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($subdivision, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder']]);
    }

    /**
     * @Route("/crm", name="dashboard_crm", methods={"GET","POST"}, 
     * options={"description"="Tableau de bord CRM", "permission"="DASHBOARD:CRM"})
     */
    public function crm(Request $request)
    {
        $groups = 'dashboard';
        try {
            $group = [
                'TOUT' => 'dashboard',
                'CRM' => 'dashboard'
            ];
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $crm = $this->dashboardManager->crm($data, $agency);
            $groups = isset($data->type) ? $group[$data->type] : $groups;
            $response = (new JsonHelper($crm, 'Résultats trouvés', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => [$groups, 'file', 'folder', 'contract']]);
        }
        return $this->json($response, 200, [], ['groups' => [$groups, 'file', 'folder', 'contract']]);
    }
}