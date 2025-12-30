<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\FundRequestManager;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class FundRequestImportController extends AbstractController
{
    private $excelHelper;
    private $fundRequestManager;
    private $treasuryRepository;
    public function __construct(     
        ExcelHelper $excelHelper,
        FundRequestManager $fundRequestManager,
        TreasuryRepository $treasuryRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->fundRequestManager = $fundRequestManager;
        $this->treasuryRepository = $treasuryRepository;
      }

    /**
     * @Route("/fund/request", name="import_funs_request", methods={"POST"},
     * options={"description"="Importer la liste des maisons"})
     */
    public function fundRequest()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'treasury',
                'motif',
                'date',
                'priorite',
                'montant'
            ];
            $data = $this->excelHelper->upload($datas, $entete);
            foreach ($data as $key => $item) {
                $tresorerie = $this->treasuryRepository->findOneByCode($item['treasury']);
                $data[$key]['treasury'] = $tresorerie ? $tresorerie->getUuid() : null;
            }
            $contenu = \json_decode(json_encode($data));
            $import = $this->fundRequestManager->import($contenu, $agency);
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

}