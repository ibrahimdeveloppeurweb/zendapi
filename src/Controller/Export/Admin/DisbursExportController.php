<?php

namespace App\Controller\Export\Admin;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Admin\DisbursRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export/admin")
 */
class DisbursExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $disbursRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        DisbursRepository $disbursRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->disbursRepository = $disbursRepository;
    }

    /**
     * @Route("/disburs/{userKey}/{type}/{categorie}/{name}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}",  
     * name="export_admin_disburs", methods={"GET"}, 
     * options={"description"="Exporter du détail de decaissement", "permission"="DISBURS:EXPORT:LIST"})
     */
    public function disburs(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $disbursies = $this->disbursRepository->findFilter($data);
            $excel = new Spreadsheet();
            $titre = "LISTE DES DÉCAISSEMENT";
            $entete = [
                'CODE',
                'LIBELLE',
                'DATE',
                'AGENCE',
                'MONTANT À DECAISSER',
                'MONTANT DECAISSÉ',
                'MODE DE PAIEMENT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($disbursies as $disburs) {
                $data = [
                    $disburs->getCode(),
                    $disburs->getLibelle(),
                    $disburs->getDate()->format('d-m-Y'),
                    $disburs->getAgency()->getNom(),
                    $disburs->getADecaisser(),
                    $disburs->getDecaisse(),
                    $disburs->getMode(),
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