<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Repository\Client\HouseRepository;
use App\Manager\Client\ConstructionManager;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class ConstructionImportController extends AbstractController
{
    private $excelHelper;
    private $houseRepository;
    private $constructionManager;
    public function __construct(    
        ExcelHelper $excelHelper,
        HouseRepository $houseRepository,
        ConstructionManager $constructionManager
    ){
        $this->excelHelper = $excelHelper;
        $this->houseRepository = $houseRepository;
        $this->constructionManager = $constructionManager;
      }

    /**
     * @Route("/construction", name="import_construction", methods={"POST"},
     * options={"description"="Importer la liste des interventions"})
     */
    public function construction()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());                  
                $datas = $this->excelHelper->input($_FILES);
                $entete = [
                    'house',
                    'nom',
                    'dateD',
                    'dateF',
                    'montant'
                ]; 
                $data = $this->excelHelper->upload($datas, $entete);
                foreach ($data as $key => $item) {
                    $house = $this->houseRepository->findOneByCode($item['house']);
                    $data[$key]['house'] = $house ? $house->getUuid() : null;
                }
                $contenue = \json_decode(json_encode($data));             
                $import = $this->constructionManager->import($contenue, $agency);
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }
}