<?php

namespace App\Controller\Export\Trustee;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\MandateSyndicRepository;
use App\Repository\Trustee\TantiemeRepository;
use App\Repository\Trustee\InfrastructureRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\ServiceRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class TrusteeExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $serviceRepository;
    private $trusteeRepository;
    private $mandateRepository;
    private $tantiemeRepository;
    private $infrastructureRepository;
    private $houseCoRepository;
    private $homeCoRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        ServiceRepository $serviceRepository,
        TrusteeRepository $trusteeRepository,
        MandateSyndicRepository $mandateRepository,
        TantiemeRepository $tantiemeRepository,
        InfrastructureRepository $infrastructureRepository,
        HouseCoRepository $houseCoRepository,
        HomeCoRepository $homeCoRepository
    ) {
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->serviceRepository = $serviceRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->mandateRepository = $mandateRepository;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->homeCoRepository = $homeCoRepository;
    }

    /**
     * @Route("/trustee/{agencyKey}/{userKey}/{type}/{name}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_syndic", methods={"GET"}, 
     * options={"description"="Exporter la liste des syndics", "permission"="TRUSTEE:EXPORT:LIST"})
     */
    public function trustee(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $trustees = $this->trusteeRepository->findFilter($data, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES SYNDICS";
            $entete = [
                'CODE',
                'AGENCE',
                'NOM',
                'PAYS',
                'VILLE',
                'QUARTIER',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($trustees as $trustee) {
                $data = [
                    $trustee->getCode(),
                    $trustee->getAgency()->getNom(),
                    $trustee->getNom(),
                    $trustee->getPays()->getNom(),
                    $trustee->getVille(),
                    $trustee->getQuartier()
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
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/mandate-co/{agencyKey}/{userKey}/{type}/{name}/{etat}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_mandate_syndic", methods={"GET"}, 
     * options={"description"="Exporter la liste des mandats", "permission"="TRUSTEE:MANDATE:EXPORT:LIST"})
     */
    public function mandate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $mandates = $this->mandateRepository->findFilter($data, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES MANDATS DES SYNDICS";
            $entete = [
                'CODE',
                'SYNDIC',
                'INTERMEDIAIRE',
                'ETAT',
                'DATE',
                'DATE DE DEBUT',
                'DATE DE FIN',
                'ANNEE',
                'TYPE DE TANTIEME',
                'VALEUR DU TANTIEME',
                'HONORAIRES',
                'PERIODICITE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($mandates as $mandate) {
                $data = [
                    $mandate->getCode(),
                    $mandate->getTrustee()->getNom(),
                    $mandate->getEtat(),
                    $mandate->getDate(),
                    $mandate->getDateD(),
                    $mandate->getDateF(),
                    $mandate->getAnneeEx(),
                    $mandate->getHonoraires(),
                    $mandate->getPeriodicite(),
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
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/tantieme/{agencyKey}/{userKey}/{type}/{trustee}/{owner}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_tantieme", methods={"GET"}, 
     * options={"description"="Exporter la liste des tantiemes", "permission"="TRUSTEE:TANTIEME:EXPORT:LIST"})
     */
    public function tantieme(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $tantiemes = $this->tantiemeRepository->findFilter($data, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES TANTIEMES";
            $entete = [
                'CODE',
                'SYNDIC',
                'PROPRIETAIRE',
                'TANTIEME PARTICULIER',
                'DATE',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($tantiemes as $tantieme) {
                $data = [
                    $tantieme->getCode(),
                    $tantieme->getTrustee()->getNom(),
                    $tantieme->getCreatedAt(),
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
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/infrastructure/{agencyKey}/{userKey}/{type}/{name}/{etat}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_infrastructure", methods={"GET"}, 
     * options={"description"="Exporter la liste des infrastructures", "permission"="TRUSTEE:INFRASTRUCTURE:EXPORT:LIST"})
     */
    public function infrastructure(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $infrastructures = $this->infrastructureRepository->findFilter($data, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES INFRASTRUCTURES";
            $entete = [
                'CODE',
                'NOM',
                'SYNDIC',
                'ETAT',
                'LOCALISATION',
                'SUPERFICIE',
                'HAUTEUR',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($infrastructures as $infrastructure) {
                $data = [
                    $infrastructure->getCode(),
                    $infrastructure->getNom(),
                    $infrastructure->getTrustee()->getNom(),
                    $infrastructure->getEtat(),
                    $infrastructure->getTrustee()->getQuartier() . " " . $infrastructure->getTrustee()->getCommune() . " " . $infrastructure->getTrustee()->getVille(),
                    $infrastructure->getSuperficie(),
                    $infrastructure->getHauteur(),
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
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/houseco/{agencyKey}/{userKey}/{type}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_houseco", methods={"GET"}, 
     * options={"description"="Exporter la liste des immeubles", "permission"="TRUSTEE:HOUSECO:EXPORT:LIST"})
     */
    public function houseCo(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $housesCo = $this->houseCoRepository->findFilter($data, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES IMMEUBLES";
            $entete = [
                'CODE',
                'NOM',
                'SYNDIC',
                'LOCALISATION',
                'ILOT',
                'LOT',
                'SUPERFICIE',
                'HAUTEUR',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($housesCo as $houseCo) {
                $data = [
                    $houseCo->getCode(),
                    $houseCo->getNom(),
                    $houseCo->getTrustee()->getNom(),
                    $houseCo->getTrustee()->getQuartier() . " " . $houseCo->getTrustee()->getCommune() . " " . $houseCo->getTrustee()->getVille(),
                    $houseCo->getSuperficie(),
                    $houseCo->getHauteur(),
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
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/homeco/{agencyKey}/{userKey}/{type}/{bien}/{categorie}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_houseco", methods={"GET"}, 
     * options={"description"="Exporter la liste des maisons et des appartements", "permission"="TRUSTEE:HOMECO:EXPORT:LIST"})
     */
    public function homeCo(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $homesCo = $this->homeCoRepository->findFilter($data, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES BIENS";
            $entete = [
                'CODE',
                'NOM',
                'SYNDIC',
                'TYPE',
                'ILOT',
                'LOT',
                'PROPRIETAIRE',
                'NBRE NIVEAUX',
                'SUPERFICIE',
                'HAUTEUR',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($homesCo as $homeCo) {
                $data = [
                    $homeCo->getCode(),
                    $homeCo->getNom(),
                    $homeCo->getTrustee()->getNom(),
                    $homeCo->getType(),
                    $homeCo->getOwner()->getNom(),
                    $homeCo->getNbrNiveau(),
                    $homeCo->getSuperficie(),
                    $homeCo->getHauteur(),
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
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
