<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Client\QuoteRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\FundingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ProductionRepository;
use App\Repository\Client\ConstructionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class ConstructionExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $quoteRepository;
    private $agencyRepository;
    private $fundingRepository;
    private $productionRepository;
    private $constructionRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        QuoteRepository $quoteRepository,
        AgencyRepository $agencyRepository,
        FundingRepository $fundingRepository,
        ProductionRepository $productionRepository,
        ConstructionRepository $constructionRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->quoteRepository = $quoteRepository;
        $this->agencyRepository = $agencyRepository;
        $this->fundingRepository = $fundingRepository;
        $this->productionRepository = $productionRepository;
        $this->constructionRepository = $constructionRepository;
    }

    /**
     * @Route("/construction/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_construction", methods={"GET"}, 
     * options={"description"="Exporter du détail de intervention", "permission"="CONSTRUCTION:EXPORT:LIST"})
     */
    public function construction(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $constructions = $this->constructionRepository->findFilter($data, $agency);  
            $excel = new Spreadsheet();
            $titre = "LISTE DES INTERVENTIONS";
            $entete = [
                'CODE',
                'LIBELLE',
                'PROPRIETAIRE',
                'TYPE INTERVENTION',
                'BIEN CONSERNER',
                'BUDGET ESTIME',
                'BUDGET REEL',
                'ETAT',
                'DATE DEBUT',
                'DATE FIN',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($constructions as $construction) {
                $data = [
                    $construction->getCode(),
                    $construction->getNom(),
                    $construction->getOwner()->getNom(),
                    $construction->getType(),
                    $construction->getHouse()->getNom(),
                    number_format($construction->getMontant(), 0, ' ', ' '),
                    number_format($construction->getBudget(), 0, ' ', ' '),
                    $construction->getEtat(),
                    $construction->getDateD()->format('d-m-Y'),
                    $construction->getDateF()->format('d-m-Y'),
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
     * @Route("/funding/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_funding", methods={"GET"}, 
     * options={"description"="Exporter du détail de financement", "permission"="FUNDING:EXPORT:LIST"})
     */
    public function funding(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $fundings = $this->fundingRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES FINANCEMENTS";
            $entete = [
                'CODE',
                'INTERVENTION',
                'BIEN',
                'FINANCER PAR',
                'MONTANT PROPRIETAIRE',
                'MONTANT AGENCE',
                'NOMBRE DE MOIS',
                'TAUX INTERET',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($fundings as $funding) {
                $data = [
                    $funding->getCode(),
                    $funding->getConstruction()->getNom(),
                    $funding->getConstruction()->getHouse()->getNom(),
                    $funding->getFinanceur(),
                    number_format($funding->getMontantP(), 0, ' ', ' '),
                    number_format($funding->getMontantA(), 0, ' ', ' '),
                    $funding->getMois(),
                    $funding->getInteret(),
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
     * @Route("/production/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_production", methods={"GET"}, 
     * options={"description"="Exporter du détail de réalisation", "permission"="PRODUCTION:EXPORT:LIST"})
     */
    public function production(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $productions = $this->productionRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES REALISATIONS";
            $entete = [
                'CODE',
                'INTERVENTION',
                'BIEN',
                'PROPRIETAIRE',
                'BUDGET',
                'ETAT INTERVENTION',
                'ETAT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($productions as $production) {
                $data = [
                    $production->getCode(),
                    $production->getConstruction()->getNom(),
                    $production->getConstruction()->getHouse()->getNom(),
                    $production->getConstruction()->getHouse()->getOwner()->getSearchableTitle(),
                    number_format($production->getConstruction()->getBudget(), 0, ' ', ' '),
                    $production->getConstruction()->getEtat(),
                    $production->getEtat(),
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
     * @Route("/quote/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_quote", methods={"GET"}, 
     * options={"description"="Exporter du détail de devis", "permission"="QUOTE:EXPORT:LIST"})
     */
    public function quote(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $quotes = $this->quoteRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES DEVIS";
            $entete = [
                'CODE',
                'LIBELLE',
                'MONTANT',
                'INTERVENTION',
                'PRESTATAIRE',
                'TYPE',
                'ECHEANCE',
                'DATE',
                'ETAT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($quotes as $quote) {
                $data = [
                    $quote->getCode(),
                    $quote->getLibelle(),
                    number_format($quote->getMontant(), 0, ' ', ' '),
                    $quote->getConstruction()->getNom(),
                    $quote->getProvider()->getNom(),
                    $quote->getType(),
                    $quote->getEcheance()->format('d-m-Y'),
                    $quote->getDate()->format('d-m-Y'),
                    $quote->getEtat(),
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