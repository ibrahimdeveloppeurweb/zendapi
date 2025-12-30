<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\HomeManager;
use App\Manager\Client\HomeTypeManager;
use App\Manager\Client\PromotionManager;
use App\Repository\Client\HomeTypeRepository;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class PromotionImportController extends AbstractController
{
    private $excelHelper;
    private $homeManager;
    private $homeTypeManager;
    private $promotionManager;
    private $promotionRepository;
    private $homeTypeRepository;
    public function __construct(     
        ExcelHelper $excelHelper,
        HomeManager $homeManager,
        HomeTypeManager $homeTypeManager,
        PromotionManager $promotionManager,   
        PromotionRepository $promotionRepository,
        HomeTypeRepository $homeTypeRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->homeManager = $homeManager;
        $this->homeTypeManager = $homeTypeManager;
        $this->promotionManager = $promotionManager;
        $this->promotionRepository = $promotionRepository;
        $this->homeTypeRepository = $homeTypeRepository;
    }

    /**
     * @Route("/promotion", name="import_promotionnnnnnnnnnnnnnnnnnnn", methods={"POST"},
     * options={"description"="Importer la liste des promotions"})
     */
    public function promotion()
    {
        try {        
            $agency = AgencyHelper::agency($this->getUser());
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'libelle',
                'superficie',
                'surfaceBati',
                'montantCr',
                'montantCc',
                'montantVrd',
                'montantAdmin',
                'date',
                'ville',
                'commune',
                'quartier',
            ]; 
            $data = $this->excelHelper->upload($datas, $entete); 
            $contenu = \json_decode(json_encode($data)); 
            $import = $this->promotionManager->import($contenu, $agency);                         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['promotion']]);
    }

    /**
     * @Route("/home", name="import_home", methods={"POST"},
     * options={"description"="Importer la liste des maisons"})
     */
    public function home()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'promotion',
                'type',
                'ilot',
                'lot',
                'montant',
                'superficie'
            ];
            $data = $this->excelHelper->upload($datas, $entete);
            foreach ($data as $key => $item) {
                $promotion = $this->promotionRepository->findOneByCode($item['promotion']);
                $type = $this->homeTypeRepository->findOneByLibelle($item['type']);
                $data[$key]['promotion'] = $promotion ? $promotion->getUuid() : null;
                $data[$key]['type'] = $type ? $type->getUuid() : null;
            }
            $contenu = \json_decode(json_encode($data));
            $import = $this->homeManager->import($contenu, $agency);
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['home']]);
        }   
        return $this->json($response, 200, [], ['groups' => ['home']]);
    }

    /**
     * @Route("/home/type", name="import_home_type", methods={"POST"},
     * options={"description"="Importer la liste des types des maisons"})
     */
    public function hometype()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());                  
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'libelle',
                'description'
            ]; 
            $data = $this->excelHelper->upload($datas, $entete);                  
            $contenu = \json_decode(json_encode($data));                   
            foreach($contenu as $item) {                    
                $import = $this->homeTypeManager->create($item, $agency);
            }
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['homeType']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['homeType']]);
    }

}