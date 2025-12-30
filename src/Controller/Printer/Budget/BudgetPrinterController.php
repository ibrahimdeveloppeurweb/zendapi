<?php

namespace App\Controller\Printer\Budget;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Manager\Budget\BudgetManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Budget\BudgetRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Budget\TypeLoadRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Budget\OptionBudgetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/budget")
 */
class BudgetPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $budgetManager;
    private $qrCodeService;
    private $userRepository;
    private $agencyRepository;
    private $budgetRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $typeLoadRepository;
    private $optionBudgetRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        BudgetManager $budgetManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        BudgetRepository $budgetRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        TypeLoadRepository $typeLoadRepository,
        OptionBudgetRepository $optionBudgetRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->budgetManager = $budgetManager;
        $this->userRepository = $userRepository;
        $this->budgetRepository = $budgetRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->typeLoadRepository = $typeLoadRepository;
        $this->optionBudgetRepository = $optionBudgetRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{autre}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}",
     * name="index_printers_budget", methods={"GET"},
     * options={"description"="Imprimer la liste des budgets", "permission"="BUDGET:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $budget = $this->budgetRepository->findFilter($data, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $html = $this->renderView('printer/budget/budget/index.html.twig', [
                'title' => "LISTE DES BUDGETS",
                'entete' => "LISTE DES BUDGETS",
                'budget' => $budget,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'trustee' => $trustee,

            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_budget", methods={"GET"},
     * options={"description"="Imprimer le détail du budget", "permission"="BUDGET:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $budget = $this->budgetRepository->findOneByUuid($data->uuid);            
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;                         
            $qrcode = $budget && $budget->getQrCode() ? $budget->getQrCode()->getNom() : null;
            $setting = $this->settingRepository->findOneByAgency($agency);
            $resultat = $this->ligneBudgetaire($budget);
            $type = $request->query->get('type');
            $etatB = [];
            $etatF = [];
            if ($type == 'ETAT_BUDGETAIRE') {
                $budget = $this->budgetRepository->findOneByUuid($data->uuid);
                $typeLoads = $this->budgetRepository->findEtatBugetaire($budget, null);
                $etatB = $this->etatBudgetaire($typeLoads, $budget);
            }
            if ($type == 'ETAT_FINANCIER') {
                $budget = $this->budgetRepository->findOneByUuid($data->uuid);
                $typeLoads = $this->budgetRepository->findEtatFinancier($budget, null);
                $etatF = $this->etatFinancier($typeLoads, $budget);
            }
            $title = $type == 'ELABORETED' ? "ÉLABORATION DU BUDGET " . $budget->getLibelle() : "DÉTAILS DU " . $budget->getLibelle();
            $entete = $type == 'ELABORETED' ? "ÉLABORATION DU BUDGET " . $budget->getLibelle() : "DÉTAILS DU " . $budget->getLibelle();
            if ($type === "ETAT_BUDGETAIRE") {
                $title = "ÉTATS BUDGÉTAIRES DU " . $budget->getLibelle();
                $entete = "ÉTATS BUDGÉTAIRES DU " . $budget->getLibelle();
                $html = $this->renderView('printer/budget/budget/budgetStatement.html.twig', [
                    'title' => $title,
                    'entete' => $entete,
                    'budget' => $budget,
                    'qrcode' => $qrcode,
                    'user' => $user,
                    'type' => $type,
                    'agency' => $agency,
                    'setting' => $setting,
                    'resultat' => $resultat,
                    'etatB' => $etatB,
                    'trustee' => $trustee,

                ]);
            } elseif ($type == 'ETAT_FINANCIER') {
                $title = "ÉTATS FINANCIERS DU " . $budget->getLibelle();
                $entete = "ÉTATS FINANCIERS DU " . $budget->getLibelle();
                $html = $this->renderView('printer/budget/budget/financialStatement.html.twig', [
                    'title' => $title,
                    'entete' => $entete,
                    'budget' => $budget,
                    'qrcode' => $qrcode,
                    'user' => $user,
                    'type' => $type,
                    'agency' => $agency,
                    'setting' => $setting,
                    'resultat' => $resultat,
                    'etatF' => $etatF,
                    'trustee' => $trustee,

                ]);
            } else {
                $entete = $budget->getsearchableTitle();
                $html = $this->renderView('printer/budget/budget/find.html.twig', [
                    'title' => $title,
                    'entete' => $entete,
                    'budget' => $budget,
                    'user' => $user,
                    'qrcode' => $qrcode,
                    'type' => $type,
                    'agency' => $agency,
                    'setting' => $setting,
                    'resultat' => $resultat,
                    'trustee' => $trustee,

                ]);
            }
            if ($type == 'ETAT_FINANCIER') {
                $this->printer->pageA4($html, false, null, 'landscape');
            } else {
                $this->printer->pageA4($html, false, null);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{autre}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}",
     * options={"description"="Imprimer les détails des états", "permission"="BUDGET:PRINTER:ETAT:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    // public function EtatShow(Request $request)
    // {
    //     try {
    //         $params = $request->attributes->get('_route_params');
    //         $data = \json_decode(json_encode($params));
    //         $this->checkManager->checkRequirements($data->userKey);
    //         $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
    //         $user = $this->userRepository->findOneByUuid($data->userKey);
    //         $budget = $this->budgetRepository->findFilter($data, $agency);
    //         $setting = $this->settingRepository->findOneByAgency($agency);
    //         $type = $request->query->get('type');
    //         if ($type == 'BUDGETAIRE_SHOW') {
    //             $title = $type == 'BUDGETAIRE_SHOW' ? "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle() : "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle();
    //             $entete = $type == 'BUDGETAIRE_SHOW' ? "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle() : "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle();
    //             $html = $this->renderView('printer/budget/budget/detailsBudgetStatement.html.twig', [
    //                 'title' => $title,
    //                 'entete' => $title,
    //                 'budget' => $budget,
    //                 'user' => $user,
    //                 'agency' => $agency,
    //                 'setting' => $setting,
    //             ]);
    //         } else {
    //             $title = $type == 'FINANCE_SHOW ' ? "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle() : "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle();
    //             $entete = $type == 'FINANCE_SHOW ' ? "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle() : "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle();
    //             $html = $this->renderView('printer/budget/budget/detailsFinancialStatement.html.twig', [
    //                 'title' => $title,
    //                 'entete' => $entete,
    //                 'budget' => $budget,
    //                 'user' => $user,
    //                 'agency' => $agency,
    //                 'setting' => $setting,
    //             ]);
    //         }
    //         $this->printer->pageA4($html, false, null, 'landscape');
    //     } catch (ExceptionApi $e) {
    //         $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
    //         return $this->json($response, $e->getCode());
    //     }
    // }


    /**
     * @Route("/etat/{agencyKey}/{userKey}/{uuid}", name="show_etat_printer_budget", methods={"GET"},
     * options={"description"="Imprimer le détail des états du budget", "permission"="BUDGET:ETAT:PRINTER"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function etatBudgetShow(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            // dd('oui');
            // $this->checkManager->checkRequirements($data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $budget = $this->budgetRepository->findOneByUuid($data->uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $mandat = $budget->getTrustee()->getCurrentMandate();
            $typeLoads = $this->typeLoadRepository->findFinances($budget, null, null, $mandat);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrcode = $budget && $budget->getQrCode() ? $budget->getQrCode()->getNom() : null;
            $resultat = $this->ligneBudgetaire($budget);
            $etatF = $this->etatFinancier($typeLoads);
            $type = $request->query->get('type');
            $etatB = [];
            $etatF = [];
            // $title = $type == 'ELABORETED' ? "ÉLABORATION DU BUDGET " . $budget->getLibelle() : "DÉTAILS DU BUDGET " . $budget->getLibelle();
            // $entete = $type == 'ELABORETED' ? "ÉLABORATION DU BUDGET " . $budget->getLibelle() : "DÉTAILS DU BUDGET " . $budget->getLibelle();
            if ($type === "ETAT_BUDGETAIRE") {
                $title = $type == "BUDGETAIRE_SHOW" ? "DÉTAILS DE L'ETAT BUDGÉTAIRE DE  " . $budget->getLibelle() : "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle();
                $entete = $type == "BUDGETAIRE_SHOW" ? "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle() : "DÉTAILS DE L'ETAT BUDGÉTAIRE DE " . $budget->getLibelle();
                $html = $this->renderView('printer/budget/budget/detailsBudgetStatement.html.twig', [
                    'title' => $title,
                    'entete' => $entete,
                    'budget' => $budget,
                    'qrcode' => $qrcode,
                    'user' => $user,
                    'type' => $type,
                    'agency' => $agency,
                    'setting' => $setting,
                    'resultat' => $resultat,
                    'etatB' => $etatB,
                    'trustee' => $trustee,


                ]);
            } else {
                $title = $type == "FINANCE_SHOW" ? "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle() : "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle();
                $entete = $type == "FINANCE_SHOW" ? "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle() : "DÉTAILS DE L'ÉTAT FINANCIER DE " . $budget->getLibelle();
                $html = $this->renderView('printer/budget/budget/detailsFinancialStatement.html.twig', [
                    'title' => $title,
                    'entete' => $entete,
                    'budget' => $budget,
                    'qrcode' => $qrcode,
                    'user' => $user,
                    'type' => $type,
                    'agency' => $agency,
                    'setting' => $setting,
                    'resultat' => $resultat,
                    'etatF' => $etatF,
                    'trustee' => $trustee,

                ]);
            }
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    // Fonction de recuperation de ligne budgétaire
    public function ligneBudgetaire($budget)
    {

        $groupedOptions = [];
        $options = [];
        $totalMontantP = 0;
        $totalMontantV = 0;
        $totalCharges = 0;
        foreach ($budget->getOptionBudgets() as $option) {
            $loadCategoryLibelle = $option->getTypeLoad()->getLoadCategory()->getLibelle();
            $loadCategoryCode = $option->getTypeLoad()->getLoadCategory()->getCode();
            $typeLoadLibelle = $option->getTypeLoad()->getLibelle();
            $loadCharge = $option->getCharges();

            $code = $option->getTypeLoad()->getCode();
            $montantP = $option->getMontantP() > 0 ? $option->getMontantP() : 0;
            $montantV = $option->getMontantV() > 0 ? $option->getMontantV() : 0;

            $charges = $option->getCharges();

            $newGroup = [
                'loadCategoryLibelle' => $loadCategoryLibelle,
                'loadCategoryCode' => $loadCategoryCode,
                'typeLoadLibelles' => [
                    [
                        'code' => $code,
                        'libelle' => $typeLoadLibelle,
                        'montantP' => $montantP,
                        'montantV' => $montantV,
                        'charges' => $loadCharge,
                    ],
                ],
                'totalMontantP' => $montantP,
                'totalMontantV' => $montantV,
                'totalCharges' => $charges,
            ];
            $groupedOptions[] = $newGroup;
        }
        foreach ($groupedOptions as $item) {
            $loadCategoryLibelle = $item["loadCategoryLibelle"];
            $typeLoadLibelles = $item["typeLoadLibelles"];
            if (!isset($resul[$loadCategoryLibelle])) {
                $resul[$loadCategoryLibelle] = [
                    "loadCategoryLibelle" => $loadCategoryLibelle,
                    "loadCategoryCode" => $item["loadCategoryCode"],
                    "typeLoadLibelles" => [],
                    "totalMontantP" => $item['totalMontantP'],
                    "totalMontantV" => $item['totalMontantV'],
                    "totalCharges" => $item['totalCharges'],
                ];
            }
            $resul[$loadCategoryLibelle]["typeLoadLibelles"] = array_merge($resul[$loadCategoryLibelle]["typeLoadLibelles"], $typeLoadLibelles);
        }
        $options = array_values($resul);

        $totalMontantP = 0;
        $totalMontantV = 0;
        $totalCharges = 0;
        foreach ($options as &$element) {
            foreach ($element['typeLoadLibelles'] as $value) {
                $totalMontantP += $value['montantP']; // Modifier 'montantP' en fonction de votre structure réelle
                $totalMontantV += $value['montantV']; // Modifier 'montantV' en fonction de votre structure réelle
                $totalCharges += $value['charges']; // Modifier 'montantV' en fonction de votre structure réelle
            }
            $element['totalMontantP'] = $totalMontantP;
            $element['totalMontantV'] = $totalMontantV;
            $element['totalCharges'] = $totalCharges;
        }

        $result['groupedOptions'] = $options;
        $result['totalMontantP'] = $totalMontantP;
        $result['totalMontantV'] = $totalMontantV;
        $result['totalCharges'] = $totalCharges;
        return $result;
    }

    // Fonction de recuperation de l'etat budgétaire
    public function etatBudgetaire($data, $budget = null)
    {
        $groupedEtatBugets = [];
        if (count($data) > 0) {
            foreach ($data[0]->getOptionBudgets() as $option) {
                $loadCategoryLibelle = $option->getTypeLoad()->getLoadCategory()->getLibelle();
                $loadCategoryCode = '';
                // on recupere le montant balider pour cette categorie de charge
                $budgetValide = $this->optionBudgetRepository->findTotalBudgetCategory($option->getTypeLoad()->getLoadCategory(), $budget);
                $charges =  $this->optionBudgetRepository->findTotalChargesCategory($option->getTypeLoad()->getLoadCategory(), $budget);

                $codeType = $option->getCode();
                $libelleType = $option->getTypeLoad()->getLibelle();
                $montantV = $option->getMontantV() ?? 0;
                $totalDepense = $option->getCharges() ?? 0;

                if ($option->getCharges() > 0) {
                    $tresorerie = '';
                    $despense = [];

                    foreach ($option->getSpents() as $element) {
                        $reference = $element->getCode();
                        $houseCo = $element->getHouseCo() ? $element->getHouseCo()->getNom() : 'N/A';
                        $homeCo = $element->getHomeCo() ? $element->getHomeCo()->getNom() : 'N/A';
                        $infrastructure = $element->getInfrastructure() ? $element->getInfrastructure()->getNom() : 'N/A';
                        $createdAt = $element->getCreatedAt() ?? 'N/A';
                        $tresorerie = $element->getTreasury() ? $element->getTreasury()->getNom() : 'N/A';
                        $despense[] = [
                            'reference' => $reference,
                            'createdAt' => $createdAt,
                            'houseCo' => $houseCo,
                            'homeCo' => $homeCo,
                            'infrastructure' => $infrastructure,
                            'code' => $option->getCode(),
                            'budgetV' => $option->getMontantV(),
                            'libelle' => '',
                            'motif' => $element->getMotif(),
                            'montant' => $element->getMontant(),
                            'date' => $element->getDate(),
                        ];
                    }

                    $totalP = 0;
                    $totalM = 0;
                    $totalIm = 0;
                    foreach ($option->getInvoiceCos() as $element) {
                        $totalP += $element->getPaye();
                        $totalM += $element->getMontant();
                        $totalIm += $element->getImpaye();
                        $reference = $element->getCode();
                        $libelle = $element->getLibelle() ?? 'N/A';
                        $createdAt = $element->getCreatedAt() ?? 'N/A';
                        $despense[] = [
                            'reference' => $reference,
                            'createdAt' => $createdAt,
                            'code' => $codeType,
                            'budgetV' => $option->getMontantV(),
                            'libelle' => $libelle,
                            'montant' => $element->getMontant(),
                            'date' => $element->getdate(),
                        ];
                    }

                    $existingGroup = null;
                    foreach ($groupedEtatBugets as $group) {
                        if ($group['loadCategoryLibelle'] === $loadCategoryLibelle) {
                            $existingGroup = $group;
                            break;
                        }
                    }
                    if ($existingGroup) {
                        $existingGroup['typeLoadLibelles'][] = [
                            'code' => $codeType,
                            'libelle' => $libelleType,
                            'montantV' => $montantV,
                            'charges' => $totalDepense,
                            'spents' => $despense,
                        ];
                        // Réaffecter la valeur modifiée à l'emplacement correspondant dans $groupedEtatBugets
                        $groupedEtatBugets[array_search($existingGroup, $groupedEtatBugets)] = $existingGroup;
                    } else {
                        $newGroup = [
                            'loadCategoryLibelle' => $loadCategoryLibelle,
                            'loadCategoryCode' => $loadCategoryCode,
                            'budgetValide' => $budgetValide,
                            'charges' => $charges,
                            'tresorerie' => $tresorerie,
                            'typeLoadLibelles' => [
                                [
                                    'code' => $codeType,
                                    'libelle' => $libelleType,
                                    'montantV' => $montantV,
                                    'charges' => $totalDepense,
                                    'spents' => $despense,
                                ],
                            ],
                        ];
                        $groupedEtatBugets[] = $newGroup;
                    }
                }
            }
        }
        $totalMontantV = 0;
        $totalCharges = 0;
        foreach ($groupedEtatBugets as $element) {
            foreach ($element['typeLoadLibelles'] as $item) {
                $totalMontantV += $item['montantV'];
                $totalCharges += $item['charges'];
            }
        }

        $totalMontantV = $totalMontantV;
        $totalCharges = $totalCharges;

        return [
            'groupedEtatBugets' => $groupedEtatBugets,
            'totalMontantV' => $totalMontantV,
            'totalCharges' => $totalCharges
        ];
    }

    public function etatFinancier($data, $budget = null)
    {
        $groupedEtatFinancier = [];
        $totalMontantV = 0;
        $totalMontant = 0;
        $totalPaye = 0;
        $totalImPaye = 0;

        // dd($data);
        if (count($data) > 0) {
            foreach ($data[0]->getOptionBudgets() as $option) {
                $loadCategoryLibelle = $option->getTypeLoad()->getLoadCategory()->getLibelle();
                $loadCategoryCode = $option->getTypeLoad()->getLoadCategory()->getCode();
                $codeType = $option->getCode();
                $libelleType = $option->getTypeLoad()->getLibelle();
                $montantV = $option->getMontantV() ?? 0;

                // $montantV = $this->optionBudgetRepository->findTotalBudgetCategory($option->getTypeLoad()->getLoadCategory(), $budget);
                // $montantV = $option->getOptionBudgets()[0]->getMontantV() ?? 0;
                // $budgetValide = $option->getLoadCategory()->getBudgetV();
                $budgetValide = $this->optionBudgetRepository->findTotalBudgetCategory($option->getTypeLoad()->getLoadCategory(), $budget);
                $tresorerie = '';
                $despense = [];
                $totalP = 0;
                $totalM = 0;
                $totalIm = 0;
                $invoiceDetails = $option->getInvoiceCos();
                $provider = null;
                $infrastructure = null;
                $house = null;
                $type = null;
                foreach ($option->getInvoiceCos() as $element) {

                    $provider = $element->getProvider() ? $element->getProvider()->getNom() : null;
                    $infrastructure = $element->getInfrastructure() ? $element->getInfrastructure()->getNom() : null;
                    $house = $element->getHouse() ? $element->getHouse()->getNom() : null;
                    $type =  $element->getType();
                    $date =  $element->getDate();
                    $code = $element->getCode();
                    $totalP += $element->getMontantPaye();
                    $totalM += $element->getMontant();
                    $totalIm += $element->getImpaye();
                    $reference = $element->getCode();
                    $libelle = $element->getLibelle() ?? 'N/A';
                    $createdAt = $element->getCreatedAt() ?? 'N/A';
                    $despense[] = [
                        'reference' => $reference,
                        'createdAt' => $createdAt,
                        'code' => $code,
                        'budgetV' => $montantV,
                        'libelle' => $libelle,
                        'montant' => $element->getMontant(),
                        'date' => $element->getdate(),
                        'type' => $element->getType(),
                        'provider' => $element->getProvider() ? $element->getProvider()->getNom() : null,
                        'infrastructure' => $element->getInfrastructure() ? $element->getInfrastructure()->getNom() : null,
                        'house' => $element->getHouse() ? $element->getHouse()->getNom() : null,
                    ];
                }
                $impaye = $totalIm;
                $montant = $totalM;
                $paye = $totalP;

                $existingGroup = null;

                foreach ($groupedEtatFinancier as $group) {
                    if ($group['loadCategoryLibelle'] === $loadCategoryLibelle) {
                        $existingGroup = $group;
                        break;
                    }
                }
                if (count($invoiceDetails) > 0) {
                    if ($existingGroup) {
                        $existingGroup['typeLoadLibelles'][] = [
                            'code' => $code,
                            'libelle' => $libelle,
                            'montantV' => $montantV,
                            'montant' => $montant,
                            'paye' => $paye,
                            'impaye' => $impaye,
                            'invoiceCos' => $despense,
                            'date' => $date,
                            'invoiceDetails' => $invoiceDetails,
                            'type' => $element->getType(),
                            'provider' => $element->getProvider() ? $element->getProvider()->getNom() : null,
                            'infrastructure' => $element->getInfrastructure() ? $element->getInfrastructure()->getNom() : null,
                            'house' => $element->getHouse() ? $element->getHouse()->getNom() : null,
                        ];
                        // Réaffecter la valeur modifiée à l'emplacement correspondant dans $groupedEtatBugets
                        $groupedEtatFinancier[array_search($existingGroup, $groupedEtatFinancier)] = $existingGroup;
                    } else {
                        $newGroup = [
                            'loadCategoryLibelle' => $loadCategoryLibelle,
                            'loadCategoryCode' => $loadCategoryCode,
                            'budgetValide' => $budgetValide,
                            'montant' => $montant,
                            'paye' => $paye,
                            'impaye' => $impaye,
                            'typeLoadLibelles' => [
                                [
                                    'code' => $code,
                                    'libelle' => $libelle,
                                    'montantV' => $montantV,
                                    'montant' => $montant,
                                    'paye' => $paye,
                                    'impaye' => $impaye,
                                    'invoiceCos' => $despense,
                                    'invoiceDetails' => $invoiceDetails,
                                    'type' => $type,
                                    'date' => $date,
                                    'provider' => $provider,
                                    'house' => $house,
                                    'infrastructure' => $infrastructure,

                                ],
                            ],
                        ];
                        $groupedEtatFinancier[] = $newGroup;
                    }
                }
                $totalMontantV += $budgetValide;
                $totalMontant += $montant;
                $totalPaye += $paye;
                $totalImPaye += $impaye;
            }
        }

        $result = [
            'groupedEtatFinancier' => $groupedEtatFinancier,
            'totalMontantV' => $totalMontantV,
            'totalMontant' => $totalMontant,
            'totalPaye' => $totalPaye,
            'totalImPaye' => $totalImPaye,
        ];

        return $result;
    }
}
