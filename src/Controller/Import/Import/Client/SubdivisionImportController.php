<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\LotManager;
use App\Manager\Client\IsletManager;
use App\Manager\Client\SubdivisionManager;
use App\Repository\Client\IsletRepository;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class SubdivisionImportController extends AbstractController
{
    private $lotManager;
    private $excelHelper;
    private $isletManager;
    private $isletRepository;
    private $subdivisionManager;
    private $subdivisionRepository;
    public function __construct(    
        LotManager $lotManager, 
        ExcelHelper $excelHelper,
        SubdivisionManager $subdivisionManager,
        SubdivisionRepository $subdivisionRepository,
        IsletRepository $isletRepository,
        IsletManager $isletManager
    ){
        $this->lotManager = $lotManager;
        $this->excelHelper = $excelHelper;
        $this->lotManager = $lotManager;
        $this->isletManager = $isletManager;
        $this->isletRepository = $isletRepository;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->subdivisionManager = $subdivisionManager;
    }

    /**
     * @Route("/subdivision", name="import_subdivision", methods={"POST"},
     * options={"description"="Importer la liste des promotions"})
     */
    public function subdivision()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());                  
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'type',
                'nom',
                'date',
                'ville',
                'commune',
                'quartier',
            ]; 
            $data = $this->excelHelper->upload($datas, $entete); 
            $contenu = \json_decode(json_encode($data)); 
            $import = $this->subdivisionManager->import($contenu, $agency);                         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/islet", name="import_islet", methods={"POST"},
     * options={"description"="Importer la liste des ilots"})
     */
    public function islet()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());                  
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'subdivision',
                'numero',
                'superficie'
            ]; 
            $data = $this->excelHelper->upload($datas, $entete);
            foreach ($data as $key => $item) {
                $subdivision = $this->subdivisionRepository->findOneByCode($item['subdivision']);
                $data[$key]['subdivision'] = $subdivision ? $subdivision->getUuid() : null;
            }
            $contenu = \json_decode(json_encode($data)); 
            $import = $this->isletManager->import($contenu, $agency);                         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/lot", name="import_lot", methods={"POST"},
     * options={"description"="Importer la liste des lots"})
     */
    public function lot()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());                  
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'islet',
                'numero',
                'montant',
                'superficie'
            ]; 
            $data = $this->excelHelper->upload($datas, $entete);
            foreach ($data as $key => $item) {
                $islet = $this->isletRepository->findOneByCode($item['islet']);
                $data[$key]['islet'] = $islet ? $islet->getUuid() : null;
            }
            $contenu = \json_decode(json_encode($data)); 
            $import = $this->lotManager->import($contenu, $agency);                         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }
}