<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FundRequestRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class FundRequestExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $fundRequestRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        FundRequestRepository $fundRequestRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->fundRequestRepository = $fundRequestRepository;
    }

    /**
     * @Route("/fund/request/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_fund", methods={"GET"}, 
     * options={"description"="Exporter du détail de demande de fond", "permission"="FUNDREQUEST:EXPORT:LIST"})
     */
    public function fundRequest(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $funds = $this->fundRequestRepository->findFilter($data, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES DEMANDES DES FONDS";
            $entete = [
                'CODE',
                'TRÉSORERIE',
                'DATE' ,
                'ETAT' ,
                'STATUS' ,
                'MOTIF' ,
                'MONTANT',
                'DECAISSÉ',
            
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($funds as $fund) {
                $data = [
                    $fund->getCode(),
                    $fund->getTreasury()->getNom(),
                    $fund->getDate()->format('d-m-Y'),
                    $fund->getEtat(),
                    $fund->getStatus(),
                    $fund->getMotif(),
                    number_format($fund->getMontant(), 0, ' ', ' '),
                    number_format($fund->getMontantD(), 0, ' ', ' '),
                ];
                $k = 0;
                foreach ($colonne as $item) {
                    $excel->setActiveSheetIndex(0)->setCellValue($item . $j, $data[$k]);
                    $k++;
                }
                $j++;
            }
            return $this->excelHelper->output($excel, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

}