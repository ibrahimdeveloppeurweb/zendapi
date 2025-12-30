<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\RentalRepository;
use App\Repository\Client\MandateRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\RenewMandateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class OwnerExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $ownerRepository;
    private $houseRepository;
    private $agencyRepository;
    private $rentalRepository;
    private $mandateRepository;
    private $repaymentRepository;
    private $renewMandateRepository;
    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        RentalRepository $rentalRepository,
        AgencyRepository $agencyRepository,
        MandateRepository $mandateRepository,
        RepaymentRepository $repaymentRepository,
        RenewMandateRepository $renewMandateRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->agencyRepository = $agencyRepository;
        $this->mandateRepository = $mandateRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->renewMandateRepository = $renewMandateRepository;
    }

    /**
     * @Route("/owner/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_owner", methods={"GET"}, 
     * options={"description"="Exporter du détail de propriétaire", "permission"="OWNER:EXPORT:LIST"})
     */
    public function owner(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $owners = $this->ownerRepository->findFilter($data, $agency);
            $datas = [];
            $entete = [];
            $titre = "LISTE DES PROPRIETAIRES";
            $types = ['PARTICULIER', 'ENTREPRISE'];
            foreach ($types as $type) {
                $donnees = [];
                $entete = [
                    $type === 'PARTICULIER' ? 'CIVILITE' : 'RAISON SOCIALE',
                    $type === 'PARTICULIER' ? 'NOM & PRENOM' : 'TELEPHONE BUREAU',
                    $type === 'PARTICULIER' ? 'SEXE' : 'EMAIL',
                    $type === 'PARTICULIER' ? 'NATURE DE LA PIECE' : 'SIEGE SOCIAL',
                    $type === 'PARTICULIER' ? 'NUMERO DE LA PIECE' : 'CIVILITE',
                    $type === 'PARTICULIER' ? 'DATE D\'EMISSION' : 'NOM & PRENOM',
                    $type === 'PARTICULIER' ? 'DATE D\'EXPIRATION' : 'SEXE',
                    $type === 'PARTICULIER' ? 'CONTACT' : 'CONTACT',
                    $type === 'PARTICULIER' ? 'EMAIL' : 'NATURE DE LA PIECE',
                    $type === 'PARTICULIER' ? 'PERSONNE A CONTACTER' : 'NUMERO DE LA PIECE',
                    $type === 'PARTICULIER' ? 'CONTACT PERSONNE A CONTACTER' : 'DATE D\'EMISSION',
                    'TYPE'
                ];
                $datas[$type]['data'] = [];
                foreach ($owners as $owner) {
                    if ($owner->getType() === Owner::TYPE[$type]) {
                        $donnees = [
                            $type === 'PARTICULIER' ? $owner->getCivilite() : $owner->getNom(),
                            $type === 'PARTICULIER' ? $owner->getNom() : $owner->getTelephone(),
                            $type === 'PARTICULIER' ? $owner->getSexe() : $owner->getEmail(),
                            $type === 'PARTICULIER' ? $owner->getNaturePiece() : $owner->getSiegeSocial(),
                            $type === 'PARTICULIER' ? $owner->getNumPiece() : $owner->getCivilite(),
                            ($type === 'PARTICULIER' && $owner->getDateEmission()) ? $owner->getDateEmission()->format('d-m-Y') : $owner->getNomResponsable(),
                            ($type === 'PARTICULIER' && $owner->getDateExpirePiece()) ? $owner->getDateExpirePiece()->format('d-m-Y') : $owner->getSexe(),
                            $type === 'PARTICULIER' ? $owner->getTelephone() : $owner->getTelephone(),
                            $type === 'PARTICULIER' ? $owner->getEmail() : $owner->getNumPiece(),
                            $type === 'PARTICULIER' ? $owner->getNomUrgence() : $owner->getNumPiece(),
                            $type === 'PARTICULIER' ? $owner->getContactUrgence() : $owner->getDateEmission()->format('d-m-Y'),
                            $owner->getType()
                        ];
                        $datas[$type]['data'][] = $donnees;
                    }
                }
                $datas[$type]['colonne'] = $this->excelHelper->colonne(count($entete));
                $datas[$type]['entete'] = $entete;
                $datas[$type]['type'] = $type;
            }

            $datas = json_decode(json_encode($datas));
            return $this->excelHelper->exportType($datas, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/house/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_house", methods={"GET"}, 
     * options={"description"="Exporter du détail de bien", "permission"="HOUSE:EXPORT:LIST"})
     */
    public function house(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $houses = $this->houseRepository->findFilter($data, null, $agency);
            $datas = [];
            $entete = [];
            $titre = "LISTE DES BIENS";
            $types = ['LOCATION', 'VENTE'];
            foreach ($types as $type) {
                $donnees = [];
                $entete = [
                    'PROPRIETAIRE',
                    'NOM DU BIEN',
                    'TYPE',
                    $type === 'LOCATION' ? 'SUPERFICIE' : 'VALEUR VENALE',
                    $type === 'LOCATION' ? 'VALEUR' : 'DOMAINE',
                    $type === 'LOCATION' ? 'VILLE' : 'VILLE',
                    $type === 'LOCATION' ? 'COMMUNE' : 'COMMUNE',
                    $type === 'LOCATION' ? 'QUARTIER' : 'QUARTIER',
                    'DISPONIBLE'
                ];
                $datas[$type]['data'] = [];
                foreach ($houses as $house) {
                    if (House::DISPONIBLE[$house->getDisponible()] === House::DISPONIBLE[$type]) {
                        $donnees = [
                            $house->getOwner()->getSearchableTitle(),
                            $house->getNom(),
                            $house->getType(),
                            $type === House::DISPONIBLE[$house->getDisponible()] ? $house->getSuperficie() : $house->getValeur(),
                            $type === House::DISPONIBLE[$house->getDisponible()] ? $house->getValeur() : $house->getDomaine(),
                            $type === House::DISPONIBLE[$house->getDisponible()] ? $house->getVille() : $house->getVille(),
                            $type === House::DISPONIBLE[$house->getDisponible()] ? $house->getCommune() : $house->getCommune(),
                            $type === House::DISPONIBLE[$house->getDisponible()] ? $house->getQuartier() : $house->getQuartier(),
                            $house->getDisponible()
                        ];
                        $datas[$type]['data'][] = $donnees;
                    }
                }
                $datas[$type]['colonne'] = $this->excelHelper->colonne(count($entete));
                $datas[$type]['entete'] = $entete;
                $datas[$type]['type'] = $type;
            }

            $datas = json_decode(json_encode($datas));
            return $this->excelHelper->exportType($datas, $titre, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/rental/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_rental", methods={"GET"}, 
     * options={"description"="Exporter du détail de locative", "permission"="RENTAL:EXPORT:LIST"})
     */
    public function rental(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $rentals = $this->rentalRepository->findFilter($data, null, $agency);
            $excel = new Spreadsheet();
            $titre = "LISTE DES LOCATIVES";
            $entete = [
                'BIEN CONCERNE',
                'NUMERO PORTE',
                'TYPE LOCATIVE',
                'NOMBRE PIECE',
                'LOYER',
                'CHARGE'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($rentals as $rental) {
                $data = [
                    $rental->getHouse()->getNom(),
                    $rental->getPorte(),
                    $rental->getType(),
                    $rental->getPiece(),
                    $rental->getMontant(),
                    $rental->getCharge()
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
     * @Route("/mandate/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_mandate", methods={"GET"}, 
     * options={"description"="Exporter du détail de mandate", "permission"="MANDATE:EXPORT:LIST"})
     */
    public function mandate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $mandates = $this->mandateRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES MANDATES";
            $entete = [
                'CODE',
                'NOM & PRENOMS',
                'TYPE PIECE',
                'REFERENCE PIECE',
                'DOMICILE',
                'TELEPHONE',
                'EMAIL',
                'NUMERO COMPTE COMTRI',
                'IDENTITE',
                'SECTEUR ACTIVITE',
                'GERANT'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($mandates as $mandate) {
                $data = [
                    $mandate->getCode(),
                    $mandate->getHouse()->getOwner()->getNom(),
                    $mandate->getHouse()->getOwner()->getNaturePiece(),
                    $mandate->getHouse()->getOwner()->getNumPiece(),
                    $mandate->getHouse()->getOwner()->getDomicile(),
                    $mandate->getHouse()->getOwner()->getTelephone(),
                    $mandate->getHouse()->getOwner()->getEmail(),
                    $mandate->getHouse()->getOwner()->getNcc(),
                    $mandate->getAgency()->getNom(),
                    $mandate->getHouse()->getOwner()->getProfession(),
                    $mandate->getAgency()->getResponsable(),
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
     * @Route("/repayment/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_repayment", methods={"GET"}, 
     * options={"description"="Exporter du détail de reversement", "permission"="REPAYMENT:EXPORT:LIST"})
     */
    public function repayment(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $repayments = $this->repaymentRepository->findFilter($data, null, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES REVERSEMENTS";
            $entete = [
                'CODE',
                'CONTRAT',
                'PROPRIETAIRE',
                'ETAT',
                'MONTANT',
                'COMMISSION',
                'A VERSER'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($repayments as $repayment) {
                $data = [
                    $repayment->getCode(),
                    $repayment->getType(),
                    $repayment->getOwner()->getType(),
                    $repayment->getEtat(),
                    number_format($repayment->getMontant(), 0, ' ', ' '),
                    number_format($repayment->getCommission(), 0, ' ', ' '),
                    number_format($repayment->getAReverser(), 0, ' ', ' '),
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
     * @Route("/renew/mandate/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_renew_mandate", methods={"GET"}, 
     * options={"description"="Exporter du détail de renouvellement", "permission"="RENEWMANDATE:EXPORT:LIST"})
     */
    public function renewMandate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $renews = $this->renewMandateRepository->findFilter($data, null, $agency);
            
            // EXISTE UN TYPE
            $excel = new Spreadsheet();
            $titre = "LISTE DES RENOUVELLEMENTS";
            $entete = [
                'CODE',
                'BIEN',
                'TYPE MANDAT',
                'PROPRIETAIRE',
                'ETAT',
                'DATE',
                'COMMISSION',
                'COMMISSION PRECEDNTE',
                'MONTANT COMMISSION',
                'MONTANT COMMISSION PRE',
                'MONTANT VENTE',
                'MONTANT VENTE PRE',
                'TAXE IMPOT',
                'TAXE IMPOT PRE',
                'DEDUIRE DE',
                'DEDUIRE DE PRE',
                'DATE DEBUT',
                'DATE DEBUT PRE',
                'DATE FIN',
                'DATE FIN PRE'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($renews as $renew) {
                $data = [
                    $renew->getCode(),
                    $renew->getMandate()->getHouse()->getNom(),
                    $renew->getMandate()->getType(),
                    $renew->getMandate()->getHouse()->getOwner()->getSearchableTitle(),
                    $renew->getEtat(),
                    $renew->getDate()->format('d-m-Y'),
                    number_format($renew->getCommission(), 0, ' ', ' '),
                    number_format($renew->getMontantCom(), 0, ' ', ' '),
                    number_format($renew->getPMontantCom(), 0, ' ', ' '),
                    number_format($renew->getValeur(), 0, ' ', ' '),
                    number_format($renew->getPValeur(), 0, ' ', ' '),
                    $renew->getTaxe(),
                    $renew->getPTaxe(),
                    $renew->getTaxeCommission(),
                    $renew->getPTaxeCommission(),
                    $renew->getDateD()->format('d-m-Y'),
                    $renew->getPDateD()->format('d-m-Y'),
                    $renew->getDateF()->format('d-m-Y'),
                    $renew->getPDateF()->format('d-m-Y'),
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