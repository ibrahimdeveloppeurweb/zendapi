<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\ProductManager;
use App\Manager\Client\ProviderManager;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class ProviderImportController extends AbstractController
{
    private $excelHelper;
    private $productManager;
    private $providerManager;
    public function __construct(      
        ExcelHelper $excelHelper,
        ProductManager $productManager,
        ProviderManager $providerManager
    ){
        $this->excelHelper = $excelHelper;
        $this->productManager = $productManager;
        $this->providerManager = $providerManager;
      }

    /**
     * @Route("/provider", name="import_provider", methods={"POST"},
     * options={"description"="Importer la liste des prestataires"})
     */
    public function provider()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());    
                $datas = $this->excelHelper->input($_FILES);
                $entete = [
                    'type',
                    'nom',
                    'service',
                    'telephone',
                ]; 
                $data = $this->excelHelper->upload($datas, $entete);
                $contenu = \json_decode(json_encode($data));
                foreach($contenu as $item){
                    $import = $this->providerManager->create($item, $agency);
                }           
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/product", name="import_product", methods={"POST"},
     * options={"description"="Importer la liste des produits"})
     */
    public function product()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());    
                $datas = $this->excelHelper->input($_FILES);
                $entete = [
                    'libelle',
                    'prix'
                ]; 
                $data = $this->excelHelper->upload($datas, $entete);
                $contenue = \json_decode(json_encode($data));
                $import = $this->productManager->import($contenue, $agency);              
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

}