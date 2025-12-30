<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Client\HomeRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\HomeTypeRepository;
use App\Repository\Client\PromotionRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class PromotionExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $homeRepository;
    private $agencyRepository;
    private $homeTypeRepository;
    private $promotionRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        HomeRepository $homeRepository,
        AgencyRepository $agencyRepository,
        HomeTypeRepository $homeTypeRepository,
        PromotionRepository $promotionRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->homeRepository = $homeRepository;
        $this->agencyRepository = $agencyRepository;
        $this->homeTypeRepository = $homeTypeRepository;
        $this->promotionRepository = $promotionRepository;
    }

    /**
     * @Route("/promotion/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_promotion", methods={"GET"}, 
     * options={"description"="Exporter du détail de promotion", "permission"="PROMOTION:EXPORT:LIST"})
     */
    public function promotion(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $promotions = $this->promotionRepository->findFilter($data,$agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES PROMOTIONS";
            $entete = [
                'CODE',
                'LIBELLE',
                'DATE',
                'SUPERFICIE',
                'NOMBRE DE MAISON',
                'VILLE',
                'COMMUNE',
                'QUARTIER',
                'ETAT',
                'LONGITUDE',
                'LATITUDE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($promotions as $promotion) {
                $data = [
                    $promotion->getCode(),
                    $promotion->getLibelle(),
                    $promotion->getDate()->format('d-m-Y'),
                    $promotion->getSuperficie(),
                    $promotion->getNbrMaison(),
                    $promotion->getVille(),
                    $promotion->getCommune(),
                    $promotion->getQuartier(),
                    $promotion->getEtat(),
                    $promotion->getLng(),
                    $promotion->getLat(),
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
     * @Route("/home/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_home", methods={"GET"}, 
     * options={"description"="Exporter du détail de maison", "permission"="HOME:EXPORT:LIST"})
     */
    public function home(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $homes = $this->homeRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES MAISONS";
            $entete = [
                'CODE',
                'TYPE MAISON',
                'PROMOTION',
                'SUPERFICIE',
                'MONTANT',
                'ACQUEREUR',
                'ETAT',
                'ILOT',
                'LOT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($homes as $home) {
                $data = [
                    $home->getCode(),
                    $home->getType()->getLibelle(),
                    $home->getPromotion()->getLibelle(),
                    $home->getSuperficie(),
                    number_format($home->getMontant(), 0, ' ', ' '),
                    $home->getAcquereur(),
                    $home->getEtat(),
                    $home->getIlot(),
                    $home->getLot(),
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
     * @Route("/home/type/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_home_type", methods={"GET"}, 
     * options={"description"="Exporter du détail de type de maison", "permission"="HOMETYPE:EXPORT:LIST"})
     */
    public function homeType(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $types = $this->homeTypeRepository->findFilter($data, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES TYPES DES MAISONS";
            $entete = [
                'LIBELLE',
                'DESCRIPTION',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($types as $type) {
                $data = [
                    $type->getLibelle(),
                    $type->getDescription(),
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