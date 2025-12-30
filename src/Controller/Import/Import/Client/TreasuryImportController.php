<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\SupplyManager;
use App\Manager\Client\TreasuryManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class TreasuryImportController extends AbstractController
{
    private $excelHelper;
    private $supplyManager;
    private $userRepository;
    private $treasuryManager;
    private $treasuryRepository;
    public function __construct(     
        ExcelHelper $excelHelper,
        SupplyManager $supplyManager,
        UserRepository $userRepository,
        TreasuryManager $treasuryManager,
        TreasuryRepository $treasuryRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->supplyManager = $supplyManager;
        $this->userRepository = $userRepository;
        $this->treasuryManager = $treasuryManager;
        $this->treasuryRepository = $treasuryRepository;
     }

    /**
     * @Route("/treasury", name="import_promotion", methods={"POST"},
     * options={"description"="Importer la liste des trésoreries"})
     */
    public function treasury()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());    
                $datas = $this->excelHelper->input($_FILES);
                $entete = [
                    'type',
                    'nom',
                    'seuilMin',
                    'seuilMax',
                    'gerant',
                    'validateur'
                ]; 
                $data = $this->excelHelper->upload($datas, $entete);
                foreach ($data as $key => $item) {
                    $gerant = $this->userRepository->findOneByNom($item['gerant']);
                    $validateur = $this->userRepository->findOneByNom($item['validateur']);
                    $data[$key]['gerant'] = $gerant ? $gerant->getUuid() : null;
                    $data[$key]['validateur'] = $validateur ? $validateur->getUuid() : null;
                }
                $contenue = \json_decode(json_encode($data));
                $import = $this->treasuryManager->import($contenue, $agency);              
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/supply", name="import_supply", methods={"POST"},
     * options={"description"="Importer la liste des approvissionnements"})
     */
    public function supply()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());    
                $datas = $this->excelHelper->input($_FILES);
                $entete = [
                    'emetteur',
                    'recepteur',
                    'libelle',
                    'motif',
                    'date',
                    'mode',
                    'montant',
                ]; 
                $data = $this->excelHelper->upload($datas, $entete);
                foreach ($data as $key => $item) {
                    $emetteur = $this->treasuryRepository->findOneByCode($item['emetteur']);
                    $recepteur = $this->treasuryRepository->findOneByCode($item['recepteur']);
                    $data[$key]['emetteur'] = $emetteur ? $emetteur->getUuid() : null;
                    $data[$key]['recepteur'] = $recepteur ? $recepteur->getUuid() : null;
                }
                $contenue = \json_decode(json_encode($data));
                $import = $this->supplyManager->import($contenue, $agency);              
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

}