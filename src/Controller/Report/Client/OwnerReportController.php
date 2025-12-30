<?php

namespace App\Controller\Report\Client;

use App\Entity\Client\Invoice;
use App\Utils\Printer;
use App\Utils\Fonctions;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\DateHelper;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\RentalRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/report/agency/owner")
 */
class OwnerReportController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $houseRepository;
    private $ownerRepository;
    private $agencyRepository;
    private $settingRepository;
    private $paymentRepository;
    private $invoiceRepository;
    private $rentalRepository;
    private $repaymentRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        RentalRepository $rentalRepository,
        SettingRepository $settingRepository,
        PaymentRepository $paymentRepository,
        InvoiceRepository $invoiceRepository,
        RepaymentRepository $repaymentRepository
    ){
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->houseRepository = $houseRepository;
        $this->rentalRepository = $rentalRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->paymentRepository = $paymentRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->repaymentRepository = $repaymentRepository;
    }

    /**
     * @Route("/compte/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_compte", methods={"GET"},
     * options={"description"="Rapport compte propriétaire", "permission"="REPORT:OWNER:COMPTE"})
     */
    public function compte(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $counts = $this->houseRepository->findReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $title = "RELEVÉ DE COMPTE PROPRIÉTAIRE";
            $html = $this->renderView('report/client/owner/compte.html.twig', [
                'title' => $title,
                'entete' => $title,
                'counts' => $counts,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/paiement/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_paiement", methods={"GET"},
     * options={"description"="Rapport paiement propriétaire", "permission"="REPORT:OWNER:PAYMENT"})
     */
    public function paiement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $payments = $this->paymentRepository->findOwnerReport($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $title = "RELEVÉ DE PAIEMENT DU PROPRIÉTAIRE";
            $html = $this->renderView('report/client/owner/payment.html.twig', [
                'title' => $title,
                'entete' => $title,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'payments' => $payments,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/recouvrements/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_recouvrement", methods={"GET"},
     * options={"description"="Rapport recouvrement propriétaire", "permission"="REPORT:OWNER:RECOUVREMENTT"})
     */
    public function recouvrement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $owner = $this->ownerRepository->findLikeNom($data->name, $agency);
            $house = $this->houseRepository->findLikeNom($data->bien, $agency);
            $title = "TABLEAU RECAP SUIVI DES RECOUVREMENTS";
            $dateD = isset($data->dateD) && TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
            $dateF = isset($data->dateF) && TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-12-31'));
            $datas = [];
            $datas['invoices'] = [];

            $mois = Fonctions::month($dateD, $dateF);
            /** @var Rental[] */
            $rentals = $this->rentalRepository->findRecouvrement($data, $owner, $house, $agency);
            foreach ($mois as $list) {
                $tab = explode(",", $list);
                $month = DateHelper::MONTH_SM_FR[(new \DateTime($tab[0]))->format("F")];
                $datas['date'][] = $month;
            }
            foreach ($rentals as $rental) {
                $contracts = $rental->getContracts();
                $invoices = [];
                foreach ($contracts as $contract) {
                    $objet = [];
                    if ($contract && ($contract->getEtat() ===  Contract::ETAT['ACTIF'] || $contract->getEtat() ===  Contract::ETAT['RESILIE']))  {
                        $objet['current'] = $contract->getEtat() === Contract::ETAT['ACTIF'];
                        $objet['appartement'] = $rental->getPorte();
                        $objet['locataire'] = $contract->getTenant()->getNom();
                        $objet['loyer'] = $contract->getLoyer();
                        $invoices = $this->invoiceRepository->findRecouvrements($contract, $dateD, $dateF, $agency);
                        $totalMois = 0;
                        foreach ($mois as $list) {
                            $moisData = [];
                            $tab = explode(",", $list);
                            $month = DateHelper::MONTH_SM_FR[(new \DateTime($tab[0]))->format("F")];
                            $moisData['mois'] = $month;
                            $moisData['paye'] = 0;
                            $moisData['impaye'] = 0;
                            $moisData['total'] = 0;
                            $filtered = array_filter($invoices, function ($invoice) use ($month) {
                                return $month === DateHelper::MONTH_SM_FR[($invoice->getDate())->format("F")];
                            });
                            if (count($filtered) > 0) {
                                $firstElement = reset($filtered);
                                $moisData['paye'] = $firstElement->getPaye();
                                $moisData['impaye'] = $firstElement->getImpaye();
                            }
                            $objet['factures'][] = $moisData;
                        }
                        $datas['invoices'][] = $objet;
                    }
                }
            }
            foreach ($datas['invoices'] as $apartment) {
                foreach ($apartment['factures'] as $facture) {
                    $month = $facture['mois'];
                    $payment = $facture['paye'];
                    $impaye = $facture['impaye'];
                    if (!isset($monthlyTotals[$month])) {
                        $monthlyTotals[$month] = $payment;
                    } else {
                        $monthlyTotals[$month] += $payment;
                    }
                    if (!isset($monthlyImpayeTotals[$month])) {
                        $monthlyImpayeTotals[$month] = $impaye;
                    } else {
                        $monthlyImpayeTotals[$month] += $impaye;
                    }
                }
            }
            $monthlyImpayeTotals = [];
            foreach ($datas['invoices'] as $apartment) {
                foreach ($apartment['factures'] as $facture) {
                    $month = $facture['mois'];
                    $loyer = $apartment['loyer']; // Le loyer mensuel pour cet appartement
                    $payment = $facture['paye'];
                    
                    // Calcul de l'impayé pour cet appartement et ce mois
                    $impaye = $loyer - $payment;
                    if ($impaye < 0) $impaye = 0; // Éviter les impayés négatifs
                    
                    if (!isset($monthlyImpayeTotals[$month])) {
                        $monthlyImpayeTotals[$month] = $impaye;
                    } else {
                        $monthlyImpayeTotals[$month] += $impaye;
                    }
                }
            }
            $datas['total'] = $monthlyTotals;
            $datas['impayes'] = $monthlyImpayeTotals;
            $result = [];
            foreach ($datas['invoices'] as $entry) {
                $appartement = $entry['appartement'];

                if (!isset($result[$appartement])) {
                    // Initialise l'entrée pour l'appartement
                    $result[$appartement] = $entry;
                } else {
                    // Combine les factures
                    $result[$appartement]['factures'] = array_merge(
                        $entry['current'] ? $result[$appartement]['factures'] : $entry['factures'],
                        $entry['current'] ? $entry['factures'] : $result[$appartement]['factures']
                    );

                    // Conserve les données du tableau où "current" est true
                    if ($entry['current']) {
                        $result[$appartement]['locataire'] = $entry['locataire'];
                        $result[$appartement]['loyer'] = $entry['loyer'];
                        $result[$appartement]['current'] = $entry['current'];
                    }
                }
            }
            $result = array_values($result);
            $datas['invoices'] = $result;
            $html = $this->renderView('report/client/owner/recouvrement.html.twig', [
                'title' => $title,
                'entete' => $title,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'datas' => $datas,
                'house' => $house,
                'owner' => $owner,
                'dateD' => $dateD,
                'dateF' => $dateF
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/reversement/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_reversement", methods={"GET"},
     * options={"description"="Rapport reversement propriétaire", "permission"="REPORT:OWNER:REVERSEMENT"})
     */
    public function reversement(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $repayments = $this->repaymentRepository->findReport($data, $agency, false);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $title = "RELEVÉ DE REVERSEMENT PROPRIÉTAIRE";
            $html = $this->renderView('report/client/owner/repayment.html.twig', [
                'title' => $title,
                'entete' => $title,
                'repayments' => $repayments,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/commission/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_commission", methods={"GET"},
     * options={"description"="Rapport commission propriétaire", "permission"="REPORT:OWNER:COMMISSION"})
     */
    public function commission(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $owner = $agency->getOwners()->getOwner()->getNom();
            $repayments = $this->repaymentRepository->findReport($data, $agency, true);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $title = "RELEVÉ DES COMMISSIONS";
            $html = $this->renderView('report/client/owner/commission.html.twig', [
                'title' => $title,
                'entete' => $title,
                'repayments' => $repayments,
                'user' => $user,
                'agency' => $agency,
                'OwnerName'=> $owner,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/bien/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_situation_bien", methods={"GET"},
     * options={"description"="Rapport de la situation du bien propriétaire", "permission"="REPORT:OWNER:SITUATION:BIEN"})
     */
    public function bien(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $houses = $this->houseRepository->findReport($data, $agency, true);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $title = "SITUATION DES BIENS";
            $html = $this->renderView('report/client/owner/bien.html.twig', [
                'title' => $title,
                'entete' => $title,
                'houses' => $houses,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'dateD' => TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : null,
                'dateF' => TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : null
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/recouvrement/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{count}",
     * name="report_owner_recouvrements", methods={"GET"},
     * options={"description"="Rapport recouvrement propriétaire", "permission"="REPORT:OWNER:RECOUVREMENTT"})
     */
    public function recouvrements(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $owner = $this->ownerRepository->findLikeNom($data->name, $agency);
            $house = $this->houseRepository->findLikeNom($data->bien, $agency);
            $title = "TABLEAU RECAP SUIVI DES RECOUVREMENTS";
            $dateD = isset($data->dateD) && TypeVariable::is_not_null($data->dateD) ? new \DateTime($data->dateD) : new \DateTime((new \DateTime())->format('Y-01-01'));
            $dateF = isset($data->dateF) && TypeVariable::is_not_null($data->dateF) ? new \DateTime($data->dateF) : new \DateTime((new \DateTime())->format('Y-12-31'));
            $datas = [];
            $datas['invoices'] = [];

            $mois = Fonctions::month($dateD, $dateF);
            /** @var Rental[] */
            $rentals = $this->rentalRepository->findRecouvrement($data, $owner, $house, $agency);
            foreach ($mois as $list) {
                $tab = explode(",", $list);
                $month = DateHelper::MONTH_SM_FR[(new \DateTime($tab[0]))->format("F")];
                $datas['date'][] = $month;
            }
            foreach ($rentals as $rental) {
                // Initialiser les données de la locative
                $locativeData = [
                    'appartement' => $rental->getPorte(),
                    'locataire' => null,
                    'loyer' => null,
                    'factures' => []
                ];

                $contracts = $rental->getContracts();

                // Créer un tableau pour consolider les factures par mois
                $facturesParMois = [];

                // Initialiser tous les mois dans la période avec des valeurs par défaut
                foreach ($mois as $list) {
                    $tab = explode(",", $list);
                    $month = DateHelper::MONTH_SM_FR[(new \DateTime($tab[0]))->format("F")];

                    $facturesParMois[$month] = [
                        'mois' => $month,
                        'paye' => 0,
                        'impaye' => 0,
                        'total' => 0
                    ];
                }

                foreach ($contracts as $contract) {
                    // Vérifie si le contrat est actif ou résilié
                    if ($contract && in_array($contract->getEtat(), [Contract::ETAT['ACTIF'], Contract::ETAT['RESILIE']])) {
                        if ($contract->getEtat() === Contract::ETAT['ACTIF'] || $contract->getEtat() === Contract::ETAT['RESILIE']) {
                            // Locataire actuel et montant du loyer
                            $locativeData['locataire'] = $contract->getTenant()->getNom();
                            $locativeData['loyer'] = $contract->getLoyer();
                        }

                        // Récupérer les factures liées au contrat
                        $invoices = $this->invoiceRepository->findRecouvrements($contract, $dateD, $dateF, $agency);

                        // Parcourir les factures et les associer au mois correspondant
                        foreach ($invoices as $invoice) {
                            $month = DateHelper::MONTH_SM_FR[($invoice->getDate())->format("F")];

                            // Ajouter les données au mois correspondant
                            $facturesParMois[$month]['etat'] = $invoice->getContract()->getEtat();
                            $facturesParMois[$month]['paye'] = isset($facturesParMois[$month]['paye']) ? ($facturesParMois[$month]['paye'] + $invoice->getPaye()) : $invoice->getPaye();
                            $facturesParMois[$month]['impaye'] = isset($facturesParMois[$month]['impaye']) ? ($facturesParMois[$month]['impaye'] + $invoice->getImpaye()) : $invoice->getImpaye();
                            $facturesParMois[$month]['total'] = isset($facturesParMois[$month]['total']) ? ($facturesParMois[$month]['total'] + $invoice->getPaye() + $invoice->getImpaye()) : ($invoice->getPaye() + $invoice->getImpaye());
                        }
                    }
                }

                // Ajouter les données des factures par mois à la locative
                foreach ($mois as $list) {
                    $tab = explode(",", $list);
                    $month = DateHelper::MONTH_SM_FR[(new \DateTime($tab[0]))->format("F")];

                    $locativeData['factures'][] = $facturesParMois[$month];
                }

                // Ajouter les données de la locative au tableau principal
                $datas['invoices'][] = $locativeData;
            }
            foreach ($datas['invoices'] as $apartment) {
                foreach ($apartment['factures'] as $facture) {
                    $month = $facture['mois'];
                    $payment = $facture['paye'];
                    $impaye = 0;
                    if (isset($facture['etat'])) {
                        $impaye = $facture['etat'] != 'RESILIE' ? $facture['impaye'] : 0;
                    }
                    if (!isset($monthlyTotals[$month])) {
                        $monthlyTotals[$month] = $payment;
                    } else {
                        $monthlyTotals[$month] += $payment;
                    }
                    if (!isset($monthlyImpayeTotals[$month])) {
                        $monthlyImpayeTotals[$month] = $impaye;
                    } else {
                        $monthlyImpayeTotals[$month] += $impaye;
                    }
                }
            }
            $datas['total'] = $monthlyTotals;
            $datas['impayes'] = $monthlyImpayeTotals;
            $html = $this->renderView('report/client/owner/recouvrement.html.twig', [
                'title' => $title,
                'entete' => $title,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'datas' => $datas,
                'house' => $house,
                'owner' => $owner,
                'dateD' => $dateD,
                'dateF' => $dateF
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}