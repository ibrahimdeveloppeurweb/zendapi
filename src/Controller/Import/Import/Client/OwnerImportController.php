<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\HouseManager;
use App\Manager\Client\OwnerManager;
use App\Manager\Client\RentalManager;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class OwnerImportController extends AbstractController
{
    private $excelHelper;
    private $ownerManager;
    private $houseManager;
    private $rentalManager;
    private $houseRepository;
    private $ownerRepository;
    public function __construct(      
        ExcelHelper $excelHelper,
        OwnerManager $ownerManager,
        HouseManager $houseManager,
        RentalManager $rentalManager,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->ownerManager = $ownerManager;
        $this->houseManager = $houseManager;
        $this->rentalManager = $rentalManager;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
    }

    /**
     * @Route("/owner", name="import_owner", methods={"POST"},
     * options={"description"="Importer la liste des propriétaires"})
     */
    public function owner()
    {
        try {        
            $agency = AgencyHelper::agency($this->getUser());
            for ($i = 0; $i <= 1; $i++) {
                $datas = $this->excelHelper->inputType($_FILES, $i);
                $entete = [];
                switch ($datas['type']) {
                    case'PARTICULIER':
                        $entete = [
                            'civilite',
                            'nom',
                            'sexe',
                            'naturePiece',
                            'numPiece',
                            'dateEmission',
                            'dateExpirePiece',
                            'telephone',
                            'email',
                            'nomUrgence',
                            'contactUrgence',
                            'type'
                        ];
                    break;
                    case 'ENTREPRISE':
                        $entete = [
                            'nom',
                            'telephone',
                            'email',
                            'siegeSocial',
                            'civilite',
                            'nomResponsable',
                            'sexe',
                            'telResponsable',
                            'naturePiece',
                            'numPiece',
                            'dateEmission',
                            'type'
                        ];
                    break;
                }   
                $data = $this->excelHelper->inputTypeData($datas, $entete);
                if ($data && count($data) > 0) {
                    $contenue = \json_decode(json_encode($data));
                    foreach($contenue as $item) {                    
                        $import = $this->ownerManager->create($item, $agency, 'IMPORT');
                    }   
                }                    
            }
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/house", name="import_house", methods={"POST"},
     * options={"description"="Importer la liste des biens"})
     */
    public function house()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());
            for ($i = 0; $i <= 1; $i++) {       
                $datas = $this->excelHelper->inputTypeHouse($_FILES, $i);
                $entete = [];
                switch ($datas['disponible']) {
                    case'LOCATION':
                        $entete = [
                            'owner',
                            'nom',
                            'type',
                            'superficie',
                            'valeur',
                            'ville',
                            'commune',
                            'quartier',
                            'disponible'
                        ];
                    break;
                    case 'VENTE':
                        $entete = [
                            'owner',
                            'nom',
                            'type',
                            'valeur',
                            'domaine',
                            'ville',
                            'commune',
                            'quartier',
                            'disponible'
                        ];
                    break;
                }   
                $data = $this->excelHelper->inputTypeDataHouse($datas, $entete);
                foreach ($data as $key => $item) {
                    $owner = $this->ownerRepository->findOneByCode($item['owner']);
                    $data[$key]['owner'] = $owner ? $owner->getUuid() : null;
                }
                $contenue = \json_decode(json_encode($data));
                $import = $this->houseManager->import($contenue, $agency);
            }         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/rental", name="import_rental", methods={"POST"},
     * options={"description"="Importer la liste des locatives"})
     */
    public function rental()
    {
        try {        
            $agency = AgencyHelper::agency($this->getUser());                  
                $datas = $this->excelHelper->input($_FILES);
                $entete = [
                    'house',
                    'porte',
                    'type',
                    'piece',
                    'montant',
                    'charge'
                ]; 
                $data = $this->excelHelper->upload($datas, $entete);  
                foreach ($data as $key => $item) {
                    $house = $this->houseRepository->findOneByCode($item['house']);
                    $data[$key]['house'] = $house ? $house->getUuid() : null;
                }
                $contenue = \json_decode(json_encode($data));
                $import = $this->rentalManager->import($contenue, $agency);                         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }
}