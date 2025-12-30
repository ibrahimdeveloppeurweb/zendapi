<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\LotRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Client\IsletRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class SubdivisionExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $lotRepository;
    private $userRepository;
    private $isletRepository;
    private $agencyRepository;
    private $subdivisionRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        LotRepository $lotRepository,
        UserRepository $userRepository,
        IsletRepository $isletRepository,
        AgencyRepository $agencyRepository,
        SubdivisionRepository $subdivisionRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->lotRepository = $lotRepository;
        $this->userRepository = $userRepository;
        $this->isletRepository = $isletRepository;
        $this->agencyRepository = $agencyRepository;
        $this->subdivisionRepository = $subdivisionRepository;
    }

    /**
     * @Route("/subdivision/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_subdivision", methods={"GET"}, 
     * options={"description"="Exporter du détail de lotissement", "permission"="SUBDIVISION:EXPORT:LIST"})
     */
    public function subdivision(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $subdivisions = $this->subdivisionRepository->findFilter($data, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES LOTISSEMENTS";
            $entete = [
                'CODE',
                'NOM',
                'DATE',
                'SUPERFICIE HECTARE',
                'SUPERFICIE ARE',
                'SUPERFICIE CENTIARE',
                'TYPE DE MAISON',
                'VILLE',
                'COMMUNE',
                'QUARTIER',
                'ETAT',
                'NOMBRE ILOT',
                'NOMBRE LOT',
                'LONGITUDE',
                'LATITUDE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($subdivisions as $subdivision) {
                $data = [
                    $subdivision->getCode(),
                    $subdivision->getNom(),
                    $subdivision->getDate()->format('d-m-Y'),
                    $subdivision->getHectare().'H',
                    $subdivision->getAre().'A',
                    $subdivision->getCentiare().'CA',
                    $subdivision->gettype(),
                    $subdivision->getVille(),
                    $subdivision->getCommune(),
                    $subdivision->getQuartier(),
                    $subdivision->getEtat(),
                    $subdivision->getNbrIlot(),
                    $subdivision->getNbrLot(),
                    $subdivision->getLng(),
                    $subdivision->getLat(),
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

    /**
     * @Route("/islet/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_islet", methods={"GET"}, 
     * options={"description"="Exporter du détail de ilot", "permission"="ISLET:EXPORT:LIST"})
     */
    public function islet(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $islets = $this->isletRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES ILOTS";
            $entete = [
                'CODE',
                'NUMERO',
                'LOTISSEMENT',
                'SUPERFICIE',
                'NOMBRE DES LOTS',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($islets as $islet) {
                $data = [
                    $islet->getCode(),
                    $islet->getNumero(),
                    $islet->getSubdivision()->getNom(),
                    $islet->getSuperficie(),
                    $islet->getNbrLot(),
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

    /**
     * @Route("/lot/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_lot", methods={"GET"}, 
     * options={"description"="Exporter du détail de lot", "permission"="LOT:EXPORT:LIST"})
     */
    public function lot(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $lots = $this->lotRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES LOTS";
            $entete = [
                'CODE',
                'NUMERO',
                'LOTISSEMENT',
                'SUPERFICIE',
                'ILOT',
                'MONTANT',
                'ACQUEREUR',
                'ETAT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($lots as $lot) {
                $data = [
                    $lot->getCode(),
                    $lot->getNumero(),
                    $lot->getIslet()->getSubdivision()->getNom(),
                    $lot->getSuperficie(),
                    $lot->getIslet()->getNumero(),
                    number_format($lot->getMontant(), 0, ' ', ' '),
                    $lot->getAcquereur(),
                    $lot->getEtat(),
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