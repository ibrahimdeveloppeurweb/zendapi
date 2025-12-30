<?php

namespace App\Controller\Printer\Client;

use App\Entity\Client\Tenant;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\TenantRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/tenant")
 */
class TenantPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $tenantRepository;
    private $agencyRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TenantRepository $tenantRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->tenantRepository = $tenantRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printer_tenant", methods={"GET"}, 
     * options={"description"="Imprimer la liste des locataires", "permission"="TENANT:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);

            $tenants = $this->tenantRepository->findFilter($data, $agency, $user);
            $contracts = [];
            foreach ($tenants as $key => $tenant) {
                foreach ($tenant->getContracts() as $key => $contract) {
                    if ($contract->getEtat() != 'RESILIE') {
                        array_push($contracts, $contract);
                    }
                }
            }
            $owners = $this->getFilterTenantForOwner($contracts);

            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/tenant/index.html.twig', [
                'title' => "LISTE DES LOCATAIRES",
                'entete' => "LISTE DES LOCATAIRES",
                'tenants' => $tenants,
                'owners' => $owners,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_tenant", methods={"GET"}, 
     * options={"description"="Imprimer du détail du locataire", "permission"="TENANT:PRINTER:SHOW"})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $tenant = $this->tenantRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $tenant && $tenant->getQrCode() ? $tenant->getQrCode()->getNom() : null;
            $html = $this->renderView('printer/client/tenant/find.html.twig', [
                'title' => "FICHE DU CLIENT " . strtoupper($tenant->getNom()),
                'tenant' => $tenant,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    public function getFilterTenantForOwner($contracts)
    {
        $owners = [];
       
        foreach ($contracts as $contract) {
            $owner = $contract->getRental()->getHouse()->getOwner();
            $ownerId = $owner->getId(); // Utiliser l'identifiant unique du propriétaire
            
            // Si le propriétaire existe déjà dans le tableau, ajouter le locataire
            if (isset($owners[$ownerId])) {
                $owners[$ownerId]->contracts[] = $contract; // Ajoute le locataire à la liste des locataires du propriétaire
            } else {
                // Sinon, créer l'entrée du propriétaire avec le premier locataire
                $owners[$ownerId] = (object) [
                    'id' => $ownerId,
                    'nom' => $owner->getNom(),
                    'email' => $owner->getEmail(),
                    'contact' => $owner->getTelephone(),
                    'contracts' => [$contract], // Initialiser la liste des locataires avec le premier locataire
                ];
            }
        }

        foreach ($owners as $owner) {
            $owner->nombre = count($owner->contracts); 
        }
            
        return $owners;
    }
}
