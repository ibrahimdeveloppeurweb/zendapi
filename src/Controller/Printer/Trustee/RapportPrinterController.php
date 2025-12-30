<?php

namespace App\Controller\Printer\Trustee;

use Carbon\Carbon;
use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Entity\Trustee\FundsApeal;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Extra\SettingRepository;
use App\Repository\Budget\BudgetRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Manager\Trustee\TypeTantiemeManager;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Provider\InvoiceCoRepository;
use App\Repository\Trustee\TypeTantiemeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/rapport")
 */
class RapportPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $ownerRepository;
    private $agencyRepository;
    private $budgetRepository;
    private $settingRepository;
    private $trusteeRepository;
    private $invoiceCoRepository;
    private $typeTantiemeManager;
    private $typeTantiemeRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        OwnerRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        BudgetRepository $budgetRepository,
        TrusteeRepository $trusteeRepository,
        SettingRepository $settingRepository,
        InvoiceCoRepository $invoiceCoRepository,
        TypeTantiemeManager $typeTantiemeManager,
        TypeTantiemeRepository $typeTantiemeRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->budgetRepository = $budgetRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->invoiceCoRepository = $invoiceCoRepository;
        $this->typeTantiemeManager = $typeTantiemeManager;
        $this->typeTantiemeRepository = $typeTantiemeRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{annee}/{uuid}", name="printer_rapport_trustee", methods={"GET"}, 
     * options={"description"="Imprimer un rapport du syndic", "permission"="TRUSTEE:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "type"="", "annee"="", "uuid"=""})
     */
    public function print(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $trustee = $this->trusteeRepository->findOneByUuid($data->uuid);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $setting = $this->settingRepository->findOneByAgency($agency);

            $title = "";
            $syndic_data = null;
            $syndic_types = null;
            $detail_data = null;
            $charges_data = null;
            $af_data = null;
            $cbrcr_data = null;
            $ccrea_data = null;
            $crrnc_data = null;
            $sc_data = null;
            $scrf_data = null;

            if (isset($data->type) && $data->type === "SYNDIC") {
                $title = "MILLIEME REPARTITION DES CHARGES";
                $syndic_data = [];
                $owners = $this->ownerRepository->findByTrustee($trustee);
                // $typeTantiemes = $this->typeTantiemeRepository->findByTrustee($trustee);
                $typeTantiemes = $this->typeTantiemeManager->read($trustee);
                $data = [];

                foreach ($owners as $owner) {
                    $ownerData = [
                        "nom" => $owner->getNom(),
                        "data" => []
                    ];

                    foreach ($typeTantiemes as $type) {
                        $total = 0;
                        foreach ($type->getTantiemes() as $tantieme) {
                            $home = $tantieme->getHomeCo();
                            if ($home && $home->getOwner() && $home->getOwner()->getNom() === $owner->getNom()) {
                                $total += $tantieme->getValeur();
                            }
                        }
                        $ownerData['data'][] = $total;
                    }
                    $data[] = $ownerData;
                }

                $syndic_data = $data;
                $syndic_types = $typeTantiemes;
                
            } else if (isset($data->type) && $data->type === "DETAIL") {
                $title = "DÉTAIL DU POSTE TRAVAUX IMMEUBLE ET DIVERS ALÉAS SUR " . $data->annee;
                $detail_data = [];
                $invoices = $this->invoiceCoRepository->findBy([
                    'trustee' => $trustee,
                    'etat' => "VALIDE"
                ]);

                if ($invoices) {
                    $datas = [];
                    foreach ($invoices as $invoice) {
                        if ($invoice->getLigneBudgetaire()->getTypeLoad()->getLibelle() === "Tranvaux immeuble et divers aléas") {
                            $month = $invoice->getDate()->format('m');
                            $year = $invoice->getDate()->format('Y');
                            if ($year === $data->annee) {
                                $array = [
                                    "prestation" => $invoice->getProvider()->getNom() . ' (' . $invoice->getLibelle() . ')',
                                    "janvier" => ($month === 1) ? $invoice->getMontant() : '',
                                    "fevrier" => ($month === 2) ? $invoice->getMontant() : '',
                                    "mars" => ($month === 3) ? $invoice->getMontant() : '',
                                    "avril" => ($month === 4) ? $invoice->getMontant() : '',
                                    "mai" => ($month === 5) ? $invoice->getMontant() : '',
                                    "juin" => ($month === 6) ? $invoice->getMontant() : '',
                                    "juillet" => ($month === 7) ? $invoice->getMontant() : '',
                                    "aout" => ($month === 8) ? $invoice->getMontant() : '',
                                    "septembre" => ($month === 9) ? $invoice->getMontant() : '',
                                    "octobre" => ($month === 10) ? $invoice->getMontant() : '',
                                    "novembre" => ($month === 11) ? $invoice->getMontant() : '',
                                    "decembre" => ($month === 12) ? $invoice->getMontant() : '',
                                    "total" => 0
                                ];

                                $total = 0;

                                for ($i = 1; $i <= 12; $i++) {
                                    if ($month === $i) {
                                        $total += is_string($array[$this->getMonthName($i)]) ? $array[$this->getMonthName($i)] : 0;
                                    }
                                }

                                $array['total'] = $total;

                                $datas[] = $array;
                            }
                        }
                    }
          
                    $total_janvier = 0;
                    $total_fevrier = 0;
                    $total_mars = 0;
                    $total_avril = 0;
                    $total_mai = 0;
                    $total_juin = 0;
                    $total_juillet = 0;
                    $total_aout = 0;
                    $total_septembre = 0;
                    $total_octobre = 0;
                    $total_novembre = 0;
                    $total_decembre = 0;
                    foreach ($datas as $data) {
                        $total_janvier += $data['janvier'];
                        $total_fevrier += $data['fevrier'];
                        $total_mars += $data['mars'];
                        $total_avril += $data['avril'];
                        $total_mai += $data['mai'];
                        $total_juin += $data['juin'];
                        $total_juillet += $data['juillet'];
                        $total_aout += $data['aout'];
                        $total_septembre += $data['septembre'];
                        $total_octobre += $data['octobre'];
                        $total_novembre += $data['novembre'];
                        $total_decembre += $data['decembre'];
                    }

                    $totals = [
                        $total_janvier,
                        $total_fevrier,
                        $total_mars,
                        $total_avril,
                        $total_mai,
                        $total_juin,
                        $total_juillet,
                        $total_aout,
                        $total_septembre,
                        $total_octobre,
                        $total_novembre,
                        $total_decembre
                    ];

                    $detail_total = 0;
                    foreach ($totals as $total) {
                        $detail_total += $total;
                    }

                    $detail_data = [
                        "data" => $datas,
                        "total_janvier" => $total_janvier,
                        "total_fevrier" => $total_fevrier,
                        "total_mars" => $total_mars,
                        "total_avril" => $total_avril,
                        "total_mai" => $total_mai,
                        "total_juin" => $total_juin,
                        "total_juillet" => $total_juillet,
                        "total_aout" => $total_aout,
                        "total_septembre" => $total_septembre,
                        "total_octobre" => $total_octobre,
                        "total_novembre" => $total_novembre,
                        "total_decembre" => $total_decembre,
                        "total" => $detail_total,
                        "annee" => $data->annee
                    ];
                }
            } else if (isset($data->type) && $data->type === "CHARGES") {
                $title = "CHARGES SUR " . $data->annee;
                $charges_data = [];
                $budget = null;

                $budgets = $this->budgetRepository->findByTrustee($trustee);
                if ($budgets) {
                    foreach ($budgets as $budget) {
                        if ($budget->getAnneeEx() ===  $data->annee) {
                            $budget = $budget;
                        }
                    }
                }

                if ($budget) {
                    $datas = [];
                    foreach ($budget->getOptionBudgets() as $option) {
                        $invoices = $option->getInvoiceCos();
                        $spents = $option->getSpents();
                        $total_janvier = 0;
                        $total_fevrier = 0;
                        $total_mars = 0;
                        $total_avril = 0;
                        $total_mai = 0;
                        $total_juin = 0;
                        $total_juillet = 0;
                        $total_aout = 0;
                        $total_septembre = 0;
                        $total_octobre = 0;
                        $total_novembre = 0;
                        $total_decembre = 0;
                        foreach ($invoices as $invoice) {
                            $month = $invoice->getDate()->format('m');
                            $year = $invoice->getDate()->format('Y');
                            $month = intval($month);
                            if ($year === $data->annee) {
                                $total_janvier += ($month === 1) ? $invoice->getMontant() : 0;
                                $total_fevrier += ($month === 2) ? $invoice->getMontant() : 0;
                                $total_mars += ($month === 3) ? $invoice->getMontant() : 0;
                                $total_avril += ($month === 4) ? $invoice->getMontant() : 0;
                                $total_mai += ($month === 5) ? $invoice->getMontant() : 0;
                                $total_juin += ($month === 6) ? $invoice->getMontant() : 0;
                                $total_juillet += ($month === 7) ? $invoice->getMontant() : 0;
                                $total_aout += ($month === 8) ? $invoice->getMontant() : 0;
                                $total_septembre += ($month === 9) ? $invoice->getMontant() : 0;
                                $total_octobre += ($month === 10) ? $invoice->getMontant() : 0;
                                $total_novembre += ($month === 11) ? $invoice->getMontant() : 0;
                                $total_decembre += ($month === 12) ? $invoice->getMontant() : 0;
                            }
                        }
                        foreach ($spents as $spent) {
                            $month = $spent->getDate()->format('m');
                            $year = $spent->getDate()->format('Y');
                            $month = intval($month);
                            if ($year === $data->annee) {
                                $total_janvier += ($month === 1) ? $spent->getMontant() : 0;
                                $total_fevrier += ($month === 2) ? $spent->getMontant() : 0;
                                $total_mars += ($month === 3) ? $spent->getMontant() : 0;
                                $total_avril += ($month === 4) ? $spent->getMontant() : 0;
                                $total_mai += ($month === 5) ? $spent->getMontant() : 0;
                                $total_juin += ($month === 6) ? $spent->getMontant() : 0;
                                $total_juillet += ($month === 7) ? $spent->getMontant() : 0;
                                $total_aout += ($month === 8) ? $spent->getMontant() : 0;
                                $total_septembre += ($month === 9) ? $spent->getMontant() : 0;
                                $total_octobre += ($month === 10) ? $spent->getMontant() : 0;
                                $total_novembre += ($month === 11) ? $spent->getMontant() : 0;
                                $total_decembre += ($month === 12) ? $spent->getMontant() : 0;
                            }
                        }
                        $array = [
                            "prestation" => $option->getTypeLoad()->getLibelle(),
                            "janvier" => $total_janvier,
                            "fevrier" => $total_fevrier,
                            "mars" => $total_mars,
                            "avril" => $total_avril,
                            "mai" => $total_mai,
                            "juin" => $total_juin,
                            "juillet" => $total_juillet,
                            "aout" => $total_aout,
                            "septembre" => $total_septembre,
                            "octobre" => $total_octobre,
                            "novembre" => $total_novembre,
                            "decembre" => $total_decembre,
                            "total" => 0
                        ];

                        $total = 0;

                        for ($i = 1; $i <= 12; $i++) {
                            $total += is_string($array[$this->getMonthName($i)]) ? $array[$this->getMonthName($i)] : 0;
                        }

                        $array['total'] = $total;

                        $datas[] = $array;
                    }
          
                    $total_janvier = 0;
                    $total_fevrier = 0;
                    $total_mars = 0;
                    $total_avril = 0;
                    $total_mai = 0;
                    $total_juin = 0;
                    $total_juillet = 0;
                    $total_aout = 0;
                    $total_septembre = 0;
                    $total_octobre = 0;
                    $total_novembre = 0;
                    $total_decembre = 0;
                    foreach ($datas as $dt) {
                        $total_janvier += $dt['janvier'];
                        $total_fevrier += $dt['fevrier'];
                        $total_mars += $dt['mars'];
                        $total_avril += $dt['avril'];
                        $total_mai += $dt['mai'];
                        $total_juin += $dt['juin'];
                        $total_juillet += $dt['juillet'];
                        $total_aout += $dt['aout'];
                        $total_septembre += $dt['septembre'];
                        $total_octobre += $dt['octobre'];
                        $total_novembre += $dt['novembre'];
                        $total_decembre += $dt['decembre'];
                    }

                    $totals = [
                        $total_janvier,
                        $total_fevrier,
                        $total_mars,
                        $total_avril,
                        $total_mai,
                        $total_juin,
                        $total_juillet,
                        $total_aout,
                        $total_septembre,
                        $total_octobre,
                        $total_novembre,
                        $total_decembre
                    ];

                    $charges_total = 0;
                    foreach ($totals as $total) {
                        $charges_total += $total;
                    }

                    $charges_data = [
                        "data" => $datas,
                        "total_janvier" => $total_janvier,
                        "total_fevrier" => $total_fevrier,
                        "total_mars" => $total_mars,
                        "total_avril" => $total_avril,
                        "total_mai" => $total_mai,
                        "total_juin" => $total_juin,
                        "total_juillet" => $total_juillet,
                        "total_aout" => $total_aout,
                        "total_septembre" => $total_septembre,
                        "total_octobre" => $total_octobre,
                        "total_novembre" => $total_novembre,
                        "total_decembre" => $total_decembre,
                        "total" => $charges_total,
                        "annee" => $data->annee
                    ];
                }

            } else if (isset($data->type) && $data->type === "AF_EMIS") {
                $title = "APPELS DE FONDS ÉMIS & ENCAISSÉS";
                $af_data = [];
                $owners = $this->ownerRepository->findByTrustee($trustee);
                if ($owners) {
                    $datas = [];
                    foreach ($owners as $owner) {
                        $fundsapeals = $owner->getFundsApeals();
                        if ($fundsapeals) {
                            $totalE = 0;
                            $totalEnc = 0;
                            $totalE_t1 = 0;
                            $totalE_t2 = 0;
                            $totalE_t3 = 0;
                            $totalE_t4 = 0;
                            $totalEnc_t1 = 0;
                            $totalEnc_t2 = 0;
                            $totalEnc_t3 = 0;
                            $totalEnc_t4 = 0;
                            foreach ($fundsapeals as $fund) {
                                if ($fund->getAnnee() === intval($data->annee)) {
                                    $totalE += $fund->getMontant();
                                    $month = $fund->getCreatedAt()->format('m');
                                    if( $month >= 1 && $month <= 2) {
                                        $totalE_t1 += $fund->getMontant();
                                    } else if ($month >= 3 && $month <= 5) {
                                        $totalE_t2 += $fund->getMontant();
                                    } else if ($month >= 6 && $month <= 8) {
                                        $totalE_t3 += $fund->getMontant();
                                    } else if ($month >= 9 && $month <= 11) {
                                        $totalE_t4 += $fund->getMontant();
                                    }

                                    if ($fund->getEtat() === "PAYER") {
                                        $totalEnc += $fund->getMontant();

                                        $payments = $fund->getFundsPayments();
                                        foreach ($payments as $payment) {
                                            $month = $payment->getCreatedAt()->format('m');
                                            if( $month >= 1 && $month <= 2) {
                                                $totalEnc_t1 += $payment->getMontant();
                                            } else if ($month >= 3 && $month <= 5) {
                                                $totalEnc_t2 += $payment->getMontant();
                                            } else if ($month >= 6 && $month <= 8) {
                                                $totalEnc_t3 += $payment->getMontant();
                                            } else if ($month >= 9 && $month <= 11) {
                                                $totalEnc_t4 += $payment->getMontant();
                                            }
                                        }
                                    }
                                }
                            }

                            $datas[] = [
                                "owner" =>  $owner->getNom(),
                                "totalE" =>  $totalE,
                                "totalEnc" =>  $totalEnc,
                                "totalE_t1" =>  $totalE_t1,
                                "totalE_t2" =>  $totalE_t2,
                                "totalE_t3" =>  $totalE_t3,
                                "totalE_t4" =>  $totalE_t4,
                                "totalEnc_t1" =>  $totalEnc_t1,
                                "totalEnc_t2" =>  $totalEnc_t2,
                                "totalEnc_t3" =>  $totalEnc_t3,
                                "totalEnc_t4" =>  $totalEnc_t4
                            ];
                        }
                    }

                    $totalE = 0;
                    $totalEnc = 0;
                    $totalE_t1 = 0;
                    $totalEnc_t1 = 0;
                    $totalE_t2 = 0;
                    $totalEnc_t2 = 0;
                    $totalE_t3 = 0;
                    $totalEnc_t3 = 0;
                    $totalE_t4 = 0;
                    $totalEnc_t4 = 0;

                    foreach ($datas as $data) {
                        $totalE += $data['totalE'];
                        $totalEnc += $data['totalEnc'];
                        $totalE_t1 += $data['totalE_t1'];
                        $totalEnc_t1 += $data['totalEnc_t1'];
                        $totalE_t2 += $data['totalE_t2'];
                        $totalEnc_t2 += $data['totalEnc_t2'];
                        $totalE_t3 += $data['totalE_t3'];
                        $totalEnc_t3 += $data['totalEnc_t3'];
                        $totalE_t4 += $data['totalE_t4'];
                        $totalEnc_t4 += $data['totalEnc_t4'];
                    }

                    $af_data = [
                        "data" => $datas,
                        "totalE" => $totalE,
                        "totalEnc" => $totalEnc,
                        "totalE_t1" => $totalE_t1,
                        "totalEnc_t1" => $totalEnc_t1,
                        "totalE_t2" => $totalE_t2,
                        "totalEnc_t2" => $totalEnc_t2,
                        "totalE_t3" => $totalE_t3,
                        "totalEnc_t3" => $totalEnc_t3,
                        "totalE_t4" => $totalE_t4,
                        "totalEnc_t4" => $totalEnc_t4,
                    ];
                }
            } else if (isset($data->type) && $data->type === "CBRCR") {
                $title = "COMPARATIF DU BUDGET PAR RAPPORT AUX CHARGES RÉELLES";
                $cbrcr_data = [];
                $budget = null;

                $budgets = $this->budgetRepository->findByTrustee($trustee);
                if ($budgets) {
                    foreach ($budgets as $budget) {
                        if ($budget->getAnneeEx() ===  $data->annee) {
                            $budget = $budget;
                        }
                    }
                }

                if ($budget) {
                    $datas = [];
                    $cbrcr_totalBudget = 0;
                    $cbrcr_totalCR = 0;
                    $cbrcr_totalEcart = 0;
                    foreach ($budget->getOptionBudgets() as $option) {
                        $cbrcr_totalBudget += $option->getMontantV();
                        $spents = $option->getSpents();
                        $chargesR = 0;
                        if ($spents && count($spents) > 0) {
                          foreach ($spents as $spent) {
                            $year = $spent->getDate()->format('Y');
                            if ($year === $data->annee) {
                                $chargesR += $spent->getMontant();
                            }
                          }
                        }
                        $cbrcr_totalCR += $chargesR;
                        $datas[] = [
                            "montantP" => $option->getMontantP(),
                            "montantV" => $option->getMontantV(),
                            "chargesR" => $chargesR,
                            "typeLoad" => [
                            //   "charges" => $option->getTypeLoad()->getCharges(),
                              "code" => $option->getTypeLoad()->getCode(),
                              "invoiceCos" => $option->getInvoiceCos(),
                              "libelle" => $option->getTypeLoad()->getLibelle(),
                              "loadCategoryLibelle" => $option->getTypeLoad()->getLoadCategory()->getLibelle(),
                              "loadCategoryCode" => $option->getTypeLoad()->getLoadCategory()->getCode(),
                            //   "quotes" => $option->getQuotes(),
                              "spents" => $option->getSpents(),
                            //   "totalInvoice" => $option->getTypeLoad()->getTotalInvoice(),
                            ]            
                        ];
                    }

                    $groupedData = $this->groupBy($datas, 'typeLoad', 'loadCategoryLibelle');
                    $cbrcr_totalEcart = $cbrcr_totalBudget - $cbrcr_totalCR;

                    $cbrcr_data = [
                        "data" => $groupedData,
                        "total_ecart" => $cbrcr_totalEcart,
                        "total_budget" => $cbrcr_totalBudget,
                        "total_cr" => $cbrcr_totalCR,
                        "annee" => $data->annee
                    ];
                }
            } else if (isset($data->type) && $data->type === "CCREA") {
                $title = "COMPARATIF DES CHARGES RÉELLES D'UN EXERCICE A L'AUTRE";
                $ccrea_annees = [
                    "".(intval($data->annee) - 1)."",
                    $data->annee
                ];
                $ccrea_data = [];
                $ccrea_total_chargesR_n = 0;
                $ccrea_total_chargesR_n_1 = 0;
                $ccrea_total_ecart = 0;
                $groupedData_n = [];
                $groupedData_n_1 = [];
                $budgets = $this->budgetRepository->findByTrustee($trustee);
                if ($budgets) {
                    $budget_n = null;
                    $budget_n_1 = null;
                    foreach ($budgets as $budget) {
                        if ($budget->getAnneeEx() === intval($data->annee)) {
                            $budget_n = $budget;
                        }

                        if ($budget->getAnneeEx() === (intval($data->annee ) - 1)) {
                            $budget_n_1 = $budget;
                        }
                    }

                    if ($budget_n) {
                        $datas = [];
                        $ccrea_total_chargesR_n = 0;
                        foreach ($budget_n->getOptionBudgets() as $option) {
                            $spents = $option->getSpents();
                            $chargesR = 0;
                            foreach ($spents as $spent) {
                                $year = $spent->getDate()->format('Y');
                                if ($year === $data->annee) {
                                    $chargesR += $spent->getMontant();
                                }
                            }
                            $ccrea_total_chargesR_n += $chargesR;
                            $datas[] = [
                                "montantP" => $option->getMontantP(),
                                "montantV" => $option->getMontantV(),
                                "chargesR" => $chargesR,
                                "typeLoad" => [
                                    // "charges" => $option->getTypeLoad()->getCharges(),
                                    "code" => $option->getTypeLoad()->getCode(),
                                    "invoiceCos" => $option->getInvoiceCos(),
                                    "libelle" => $option->getTypeLoad()->getLibelle(),
                                    "loadCategoryLibelle" => $option->getTypeLoad()->getLoadCategory()->getLibelle(),
                                    "loadCategoryCode" => $option->getTypeLoad()->getLoadCategory()->getCode(),
                                    "quotes" => $option->getQuotes(),
                                    "spents" => $option->getSpents(),
                                    // "totalInvoice" => $option->getTypeLoad()->getTotalInvoice(),
                                ]
                            ];
                        }
                        $groupedData_n = $this->groupBy($datas, 'typeLoad', 'loadCategoryLibelle');
                    }

                    if ($budget_n_1) {
                        $datas = [];
                        $ccrea_total_chargesR_n_1 = 0;
                        foreach ($budget_n->getOptionBudgets() as $option) {
                            $spents = $option->getSpents();
                            $chargesR = 0;
                            foreach ($spents as $spent) {
                                $year = $spent->getDate()->format('Y');
                                if ($year === ("".intval($data->annee - 1)."")) {
                                    $chargesR += $spent->getMontant();
                                }
                            }
                            $ccrea_total_chargesR_n_1 += $chargesR;
                            $datas[] = [
                                "montantP" => $option->getMontantP(),
                                "montantV" => $option->getMontantV(),
                                "chargesR" => $chargesR,
                                "typeLoad" => [
                                    // "charges" => $option->getTypeLoad()->getCharges(),
                                    "code" => $option->getTypeLoad()->getCode(),
                                    "invoiceCos" => $option->getInvoiceCos(),
                                    "libelle" => $option->getTypeLoad()->getLibelle(),
                                    "loadCategoryLibelle" => $option->getTypeLoad()->getLoadCategory()->getLibelle(),
                                    "loadCategoryCode" => $option->getTypeLoad()->getLoadCategory()->getCode(),
                                    // "quotes" => $option->getQuotes(),
                                    "spents" => $option->getSpents(),
                                    // "totalInvoice" => $option->getTypeLoad()->getTotalInvoice(),
                                ]
                            ];
                        }
                        $groupedData_n_1 = $this->groupBy($datas, 'typeLoad', 'loadCategoryLibelle');
                    }

                    $ccrea_total_ecart = $ccrea_total_chargesR_n - $ccrea_total_chargesR_n_1;

                    $all_data = [];
                    $concatedData = array_merge($groupedData_n, $groupedData_n_1);
                    foreach ($concatedData as $data) {
                        foreach ($data['items'] as $item) {
                            $all_data[] = [
                                "category" => $item['typeLoad']['loadCategoryLibelle'],
                                "libelle" => $item['typeLoad']['libelle'],
                                "montantV" => $item['montantV'],
                                "chargesR" => $item['chargesR']
                            ];
                        }
                    }
                    $all_data = $this->processArray($all_data);
                    $ccrea_data = [
                        "data" => $this->groupByAttribute($all_data, 'category'),
                        "ccrea_total_ecart" => $ccrea_total_ecart,
                        "ccrea_total_chargesR_n" => $ccrea_total_chargesR_n,
                        "ccrea_total_chargesR_n_1" => $ccrea_total_chargesR_n_1,
                        "ccrea_annees" => $ccrea_annees
                    ];
                }
            } else if (isset($data->type) && $data->type === "CRRNC") {
                $title = "CHARGES RÉELLES RÉPARTIES PAR NATURE AUX COPROPRIÉTAIRES";
                $crrnc_owners = [];
                $crrnc_total_tantieme = 0;
                $crrnc_total_chargesR = 0;
                $crrnc_data = [];
                $budget = null;
                $owners = $this->ownerRepository->findByTrustee($trustee);
                if ($owners) {
                    foreach ($owners as $owner) {
                        $tantieme = 0;
                        $homes = $owner->getHomesCo();
                        foreach ($homes as $home) {
                            $tantiemes = $home->getTantiemes();
                            foreach ($tantiemes as $t) {
                                $tantieme += $t->getValeur();
                            }
                        }
                        $crrnc_owners[] = [
                            "nom" => $owner->getNom(),
                            "tantieme" => $tantieme
                        ];
                        $crrnc_total_tantieme += $tantieme;
                    }
                }
                $budgets = $this->budgetRepository->findByTrustee($trustee);
                if ($budgets) {
                    foreach ($budgets as $budget) {
                        if ($budget->getAnneeEx() === intval($data->annee)) {
                            $budget = $budget;
                        }
                    }
                }

                if ($budget) {
                    $datas = [];
                    foreach ($budget->getOptionBudgets() as $option) {
                        $spents = $option->getSpents();
                        $chargesR = 0;
                        foreach ($spents as $spent) {
                            $year = $spent->getDate()->format('Y');
                            if ($year === $data->annee) {
                                $chargesR += $spent->getMontant();
                            }
                        }
                        $datas[] = [
                            "chargeR" => $chargesR,
                            "typeLoad" => [
                                "code" => $option->getTypeLoad()->getCode(),
                                "libelle" => $option->getTypeLoad()->getLibelle(),
                                "loadCategoryLibelle" => $option->getTypeLoad()->getLoadCategory()->getLibelle(),
                            ]
                        ];
                        $crrnc_total_chargesR += $chargesR;
                    }
                    $groupedData = $this->groupBy($datas, 'typeLoad', 'loadCategoryLibelle');

                    $crrnc_data = [
                        "data" => $groupedData,
                        "crrnc_owners" => $crrnc_owners,
                        "crrnc_total_tantieme" => $crrnc_total_tantieme,
                        "crrnc_total_chargesR" => $crrnc_total_chargesR
                    ];
                }
            } else if (isset($data->type) && $data->type === "PRODUIT_CHARGE_EXEP") {
                $title = " ";
            } else if (isset($data->type) && $data->type === "SITUATION_COPROPRIETAIRE") {
                $title = "SITUATION DES COPROPRIÉTAIRES AU " . strtoupper(date("d M Y"));
                $sc_data = [];
                $sc_total_fundsapeals = 0;
                $sc_total_chargesR = 0;
                $sc_total_payments = 0;
                $sc_total_chargesI = 0;
                $sc_total_solde = 0;
                $owners = $this->ownerRepository->findByTrustee($trustee);
                if ($owners) {
                    $datas = [];
                    foreach ($owners as $owner) {
                        $total_fundsapeals = 0;
                        $total_chargesR = 0;
                        $fundsapeals = $owner->getFundsApeals();
                        $homes = $owner->getHomesCo();
                        foreach ($fundsapeals as $funds) {
                            if ($funds->getAnnee() === intval($data->annee)) {
                                $total_fundsapeals += $funds->getMontant();
                            }
                        }
                        foreach ($homes as $home) {
                            $spents = $home->getSpents();
                            foreach ($spents as $spent) {
                                $year = $spent->getDate()->format('Y');
                                if ($year === $data->annee) {
                                    $total_chargesR += $spent->getMontant();
                                }
                            }
                        }

                        $datas[] = [
                            "owner" => $owner->getNom(),
                            "fundsapeals" => $total_fundsapeals,
                            "chargesR" => $total_chargesR,
                            "payments" => 0,
                            "chargesI" => 0,
                            "solde" => 0
                        ];
                    }

                    foreach ($datas as $data) {
                        $sc_total_fundsapeals += $data['fundsapeals'];
                        $sc_total_chargesR += $data['chargesR'];
                        $sc_total_payments += $data['payments'];
                        $sc_total_chargesI += $data['chargesI'];
                        $sc_total_solde += $data['solde'];
                    }

                    $sc_data = [
                        "data" => $datas,
                        "sc_total_fundsapeals" => $sc_total_fundsapeals,
                        "sc_total_chargesR" => $sc_total_chargesR,
                        "sc_total_payments" => $sc_total_payments,
                        "sc_total_chargesI" => $sc_total_chargesI,
                        "sc_total_solde" => $sc_total_solde,
                    ];
                }
            } else if (isset($data->type) && $data->type === "SITUATION_CO_RESERVE_FINAN") {
                $title = "SITUATION DES COPROPRIÉTAIRES RÉSERVE FINANCIÈRE";
                $scrf_data = [];
                $scrf_total_fundsapeals = 0;
                $scrf_total_fundsapeals_n_1 = 0;
                $scrf_total_payments = 0;
                $scrf_total_payments_n_1 = 0;
                $scrf_total_soldes = 0;
                $owners =  $this->ownerRepository->findByTrustee($trustee);
                if ($owners) {
                    $date_n = Carbon::now()->year(intval($data->annee));
                    $date_n_1 = Carbon::now()->year((intval($data->annee)) - 1)->endOfYear();
                    $current_year = Carbon::now()->year;
                    $scrf_date_n = ($data->annee > $current_year) ? Carbon::now()->year(intval($data->annee))->endOfYear() : $date_n;
                    $scrf_date_n_1 = $date_n_1;
                    $datas = [];
                    foreach ($owners as $owner) {
                        $total_fundsapeals = 0;
                        $total_fundsapeals_n_1 = 0;
                        $total_payments = 0;
                        $total_payments_n_1 = 0;
                        $fundsapeals = $owner->getFundsApeals();
                        $fundsPayments = $owner->getFundsPayments();
                        foreach ($fundsapeals as $funds) {
                            if ($funds->getAnnee() === intval($data->annee)) {
                                if ($funds->getType() === FundsApeal::TYPE['RESERVE']) {
                                    $total_fundsapeals += $funds->getMontant();
                                }
                            }

                            if ($funds->getAnnee() === (intval($data->annee) - 1)) {
                                if ($funds->getType() === FundsApeal::TYPE['RESERVE']) {
                                    $total_fundsapeals_n_1 += $funds->getMontant();
                                }
                            }
                        }

                        foreach ($fundsPayments as $payment)  {
                            if ($payment->getAnnee() === intval($data->annee)) {
                                if ($payment->getType() === FundsApeal::TYPE['RESERVE']) {
                                    $total_payments += $payment->getMontant();
                                }
                            }

                            if ($payment->getAnnee() === (intval($data->annee) - 1)) {
                                if ($payment->getType() === FundsApeal::TYPE['RESERVE']) {
                                    $total_payments_n_1 += $payment->getMontant();
                                }
                            }
                        }

                        $datas[] = [
                            "owner" => $owner->getNom(),
                            "fundsapeals" => $total_fundsapeals,
                            "fundsapeals_n_1" => $total_fundsapeals_n_1,
                            "payments" => $total_payments,
                            "payments_n_1" => $total_payments_n_1,
                            "solde" => ($total_fundsapeals_n_1 - $total_payments_n_1)
                        ];
                    }

                    foreach ($datas as $data) {
                        $scrf_total_fundsapeals += $data['fundsapeals'];
                        $scrf_total_fundsapeals_n_1 += $data['fundsapeals_n_1'];
                        $scrf_total_payments += $data['payments'];
                        $scrf_total_payments_n_1 += $data['payments_n_1'];
                        $scrf_total_soldes += $data['solde'];
                    }

                    $scrf_data = [
                        "data" => $datas,
                        "scrf_total_fundsapeals" => $scrf_total_fundsapeals,
                        "scrf_total_payments" => $scrf_total_payments,
                        "scrf_total_soldes" => $scrf_total_soldes,
                        "scrf_date_n" => $scrf_date_n->format('d/m/Y'),
                        "scrf_date_n_1" => $scrf_date_n_1->format('d/m/Y')
                    ];
                }
            } else if (isset($data->type) && $data->type === "FOND_RESERVE_FINANIERE") {

            }

            $html = $this->renderView('printer/trustee/rapport/find.html.twig', [
                'title' => $title,
                'entete' => $trustee->getNom(),
                'trustee' => $trustee,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'syndic_data' => $syndic_data,
                'syndic_types' => $syndic_types,
                'detail_data' => $detail_data,
                'charges_data' => $charges_data,
                'af_data' => $af_data,
                'cbrcr_data' => $cbrcr_data,
                'ccrea_data' => $ccrea_data,
                'crrnc_data' => $crrnc_data,
                'sc_data' => $sc_data,
                'scrf_data' => $scrf_data
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    public function groupBy($array, $subAttribute, $subAttributeName) {
        $groupedArray = array();
        
        foreach ($array as $subArray) {
            $subAttributeValue = $subArray[$subAttribute][$subAttributeName];
            
            if (!isset($groupedArray[$subAttributeValue])) {
                $groupedArray[$subAttributeValue] = array(
                    "loadCategoryLibelle" => $subAttributeValue,
                    "items" => array()
                );
            }
            
            $groupedArray[$subAttributeValue]["items"][] = $subArray;
        }
        
        return array_values($groupedArray);
    }

    public function getMonthName($monthNumber) {
        $months = [
            'janvier', 'fevrier', 'mars', 'avril', 'mai', 'juin',
            'juillet', 'aout', 'septembre', 'octobre', 'novembre', 'decembre'
        ];
        return $months[$monthNumber - 1];
    }

    public function processArray($arr) {
        $resultMap = [];
        $resultArray = [];
    
        foreach ($arr as $obj) {
            $libelle = $obj['libelle'];
            $category = $obj['category'];
            $montantV = $obj['montantV'];
            $chargesR = $obj['chargesR'];
    
            if (isset($resultMap[$libelle])) {
                $existingObj = $resultMap[$libelle];
    
                $existingObj['montantV_2'] = $montantV;
                $existingObj['chargesR_2'] = $chargesR;
            } else {
                $newObj = [
                    'category' => $category,
                    'libelle' => $libelle,
                    'montantV_1' => $montantV,
                    'chargesR_1' => $chargesR
                ];
    
                $resultMap[$libelle] = $newObj;
                $resultArray[] = $newObj;
            }
        }
    
        return $resultArray;
    }

    public function groupByAttribute($array, $attribute) {
        $groupedArray = [];
        $groups = [];
    
        foreach ($array as $obj) {
            $key = $obj[$attribute];
    
            if (!array_key_exists($key, $groups)) {
                $groups[$key] = [];
                $groupedArray[] = [
                    'groupName' => $key,
                    'data' => &$groups[$key]
                ];
            }
    
            $groups[$key][] = $obj;
        }
    
        return $groupedArray;
    }
}
