<?php

namespace App\Controller\Printer\Trustee;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Exception\ExceptionApi;
use App\Services\QrCodeService;
use App\Entity\Trustee\FundsApeal;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Trustee\FundsApealManager;
use App\Repository\Extra\SettingRepository;
use App\Repository\Client\OwnerCoRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Trustee\TantiemeRepository;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Trustee\MandateSyndicRepository;
use App\Repository\Trustee\OptionFundsApealRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/trustee/fundsapeal")
 */
class FundsApealPrinterController extends AbstractController
{
    /** @var TypeVariable $type */
    private $type;
    private $printer;
    private $checkManager;
    private $qrCodeService;
    private $userRepository;
    private $ownerRepository;
    private $agencyRepository;
    private $trusteeRepository;
    private $settingRepository;
    private $fundsApealManager;
    private $mandateRepository;
    private $fundsApealRepository;
    private $optionFundsApealRepository;
    public function __construct(
        Printer $printer,
        TypeVariable $type,
        CheckManager $checkManager,
        QrCodeService $qrCodeService,
        UserRepository $userRepository,
        OwnerCoRepository $ownerRepository,
        AgencyRepository $agencyRepository,
        HomeCoRepository $homeCoRepository,
        FundsApealManager $fundsApealManager,
        SettingRepository $settingRepository,
        TrusteeRepository $trusteeRepository,
        TantiemeRepository $tantiemeRepository,
        FundsApealRepository $fundsApealRepository,
        MandateSyndicRepository $mandateRepository,
        OptionFundsApealRepository $optionFundsApealRepository
    ) {
        $this->type = $type;
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->qrCodeService = $qrCodeService;
        $this->userRepository = $userRepository;
        $this->ownerRepository = $ownerRepository;
        $this->agencyRepository = $agencyRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->settingRepository = $settingRepository;
        $this->fundsApealManager = $fundsApealManager;
        $this->mandateRepository = $mandateRepository;
        $this->tantiemeRepository = $tantiemeRepository;
        $this->fundsApealRepository = $fundsApealRepository;
        $this->optionFundsApealRepository = $optionFundsApealRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{trustee}/{owner}/{type}/{trimestre}/{autre}/{bien}/{ordre}/{annee}/{min}/{max}/{create}/{code}/{count}/{user}",
     * name="index_printers_fundsapeal", methods={"GET"},
     * options={"description"="Imprimer la liste des appels de charges", "permission"="FUNDSAPEAL:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $owner = (TypeVariable::is_not_null($data->owner)) ? $this->ownerRepository->findOneByUuid($data->owner) : null;
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $dataArray = json_decode(json_encode($data), true);

            // on change lordre des elements
            $this->permuteValues($dataArray, 'autre', 'bien');
            $this->permuteValues($dataArray, 'count', 'trimestre');
            $this->permuteValues($dataArray, 'user', 'annee');
            $this->permuteValues($dataArray, 'autre', 'ordre');
            $this->permuteValues($dataArray, 'create', 'count');
            // $dataArray = \json_decode(json_encode($dataArray));


            // Vérifier et convertir "trimestre" en tableau si nécessaire
            if(isset($dataArray['trimestre']) && !empty($dataArray['trimestre']) && TypeVariable::is_not_null($dataArray['trimestre']) && $dataArray['trimestre'] != 'null'){

                if (isset($dataArray['trimestre']) && !is_array($dataArray['trimestre'])) {
                    $dataArray['trimestre'] = explode(',', $dataArray['trimestre']);
                }else {
                    $dataArray['trimestre'] = explode(',', $dataArray['trimestre']);
                }
            }

            $dataArray = \json_decode(json_encode($dataArray));

            $funds = $this->fundsApealRepository->findFilter($dataArray, $agency, $trustee, $owner);

            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/trustee/fundsapeal/index.html.twig', [
                'title' => "LISTE DES APPELS DE CHARGES",
                'entete' => "LISTE DES APPELS DE CHARGES",
                'funds' => $funds,
                'user' => $user,
                'agency' => $agency,
                'syndic' => $trustee,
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
     * @Route("/{agencyKey}/{userKey}/{trustee}/{uuid}", name="show_printer_fundsapeal", methods={"GET"},
     * options={"description"="Imprimer le détail d'un appel de charges", "permission"="FUNDSAPEAL:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"="", "trustee"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $fundsApeal = $this->fundsApealRepository->findOneByUuid($data->uuid);
            $trustee = (isset($data->trustee) && TypeVariable::is_not_null($data->trustee)) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
            $qrcode = $fundsApeal && $fundsApeal->getQrCode() ? $fundsApeal->getQrCode()->getNom() : null;
            $owner = $fundsApeal->getOwnerCo();
            $periode = $fundsApeal->getTrustee()->getCurrentMandate()->getPeriodicite();
            $annee = $fundsApeal->getAnnee();
            $periodeLibelle = "";
            if ($periode == 'ANNUEL') {
                $periodeLibelle = "l'année " . $fundsApeal->getPeriode();
            } else if ($periode == 'TRIMESTRIEL') {
                $periodeLibelle = "le " . $fundsApeal->getPeriode();
            } else if ($periode == 'MENSUEL') {
                $periodeLibelle = "le mois de " . $fundsApeal->getPeriode();
            }

            $prevu = $fundsApeal->getBudget()?$fundsApeal->getBudget()->getValide():0;

            $valeurBudgets = $fundsApeal ? $fundsApeal->getOptionFundsApeals() : [];

            $array_of_value_of_tantiemes = [];
            foreach ($valeurBudgets  as $type_of_tantiemes) {
                $array_of_value_of_tantiemes[] = [
                    'libelle' => $type_of_tantiemes->getLibelle(),
                    'montant' => $type_of_tantiemes->getMontant()
                ];
            }

            //$quotePart = 0;
            $montantImpayers = 0;
            $periodeImpayers = "";

            $montantTotal = 0;
            $impayers = [];
            $tantiemesArray = [];
            // $homes = $owner->getHomesCo();
            $fullowner = $this->ownerRepository->findOneByUuid($owner->getUuid());
            $owner = $fullowner;
            $homes = $this->homeCoRepository->findByOwnerCo($owner);

            $t = [];

            foreach ($homes as $k => $v) {
                // $tantiemes = $homes[$k]->getTantiemes();
                $tantiemes = $this->tantiemeRepository->findByHomeCo($homes[$k]);
                foreach ($tantiemes as $tantieme) {
                    if ($trustee->getNom() === $tantieme->getTrustee()->getNom()) {

                        if($fundsApeal->getNumReserve() == null){
                            $t[] = $tantieme;
                            // if($tantieme->getTypeTantieme()->getStatut() !== 'RESERVE') {
                            //     $t[] = $tantieme;
                            // }
                        } else {
                            $t[] = $tantieme;
                            // if($tantieme->getTypeTantieme()->getStatut() == 'RESERVE') {
                            //     $t[] = $tantieme;
                            // }
                        }
                    }
                }
            }
            $array_of_types_of_tantiemes = [];

            foreach ($trustee->getTypeTantiemes() as $k => $type_of_tantiemes) {
                $tantiemes = [];
                foreach ($type_of_tantiemes->getTantiemes() as $tantieme) {
                    if ($trustee->getNom() === $tantieme->getTrustee()->getNom()) {
                        $tantiemes[] = [
                            'valeur' => $tantieme->getValeur()
                        ];
                    }
                }

                $array_of_types_of_tantiemes[] = [
                    'libelle' => $type_of_tantiemes->getLibelle(),
                    'tantieme' => $t[$k],
                    'total' => array_sum(array_map(function ($tantieme) {
                        return $tantieme['valeur'];
                    }, $tantiemes))
                ];
            }

            // on verifie qu'il existe une ligne reserve financiere

            $libelleToFind = "RESERVE FINANCIERE";
            $exists = false;

            foreach ($array_of_types_of_tantiemes as $item) {
                if ($item['libelle'] === $libelleToFind) {
                    $exists = true;
                    break;
                }
            }


            if($exists) {
                $fun = $this->fundsApealRepository->findOneBy(['numLot' => $fundsApeal->getNumLot(), 'type'=>"RESERVE"]);
                $reserve = $this->optionFundsApealRepository->findOneByFundsApeal($fun);
                if($reserve) {
                    $data = ['libelle'=> $reserve->getLibelle(), 'montant' => $reserve->getMontant()];
                    $array_of_value_of_tantiemes = array_merge($array_of_value_of_tantiemes, [$data] );
                }

            }

            $homes = $fundsApeal->getOwnerCo()->getHomesCo();

            $setting = $this->settingRepository->findOneByAgency($agency);
            $now = new \DateTime('now');

            //Appels de fonds impayés
            $impayers = $this->fundsApealManager
                ->getImpayes($fundsApeal);

            $montantImpayers = $impayers['montant'];
            $periodeImpayers = $impayers['periode'];
            $montantTotal = $montantImpayers + $fundsApeal->getReste();

            // Etage
            $etages = [];
            $libelleEtage = "";

            $homes = $fundsApeal->getOwnerCo()->getHomesCo();
            foreach ($homes as $k => $v) {
                if ($homes[$k]->getEtage() !== null && $homes[$k]->getEtage() !== '' && $homes[$k]->getEtage() !== 0) $etages[] = $homes[$k]->getEtage();
            }

            $libelleEtage = implode(" & ", $etages);
            $etageSurfixe = (count($etages) > 1) ? "etages" : "etage";

            //Tantièmes
            $tantiemes = [];
            $milliemesValue = 0;
            /* foreach ($homes as $k => $v) {
                foreach ($homes[$k]->getTantiemes() as $k1 => $v1) {
                    $key = $homes[$k]->getTantiemes()[$k1]->getTypeTantieme()->getLibelle();
                    if (array_key_exists($key, $tantiemes)) {
                        $tantiemes[$key] += $homes[$k]->getTantiemes()[$k1]->getValeur();
                    } else {
                        $tantiemes[$key] = $homes[$k]->getTantiemes()[$k1]->getValeur();
                    }
                    $milliemesValue += $homes[$k]->getTantiemes()[$k1]->getValeur();
                }
            } */
            //Chèque
            $cheque = ($fundsApeal->getTrustee()->getCheque() == "") ? "AICI" : $fundsApeal->getTrustee()->getCheque();

            $html = $this->renderView('printer/trustee/fundsapeal/find.html.twig', [
                'title' => "FICHE DE L'APPEL DE CHARGES " . \strtoupper($this->parsedPeriod($fundsApeal)) . " DE " . $fundsApeal->getOwnerCo()->getNom(),
                //'entete' => "FICHE DE L'APPEL DE CHARGES " . \strtoupper($fundsApeal->getPeriode()) . " DE " . $fundsApeal->getOwner()->getNom(),
                'fundsApeal' => $fundsApeal,
                'qrcode' => $qrcode,
                'trustee' => $fundsApeal->getTrustee(),
                'anneeEx' => $annee,
                'prevu' => $prevu,
                'array_of_value_of_tantiemes' => $this->remove_duplicates_by_key($array_of_value_of_tantiemes, 'libelle'),
                //'montantImpayers' => $montantImpayers,
                //'periodeImpayers' => $periodeImpayers,
                'montantTotal' => $montantTotal,
                'tantiemesArray' => $tantiemesArray,
                'tantieme' => $tantieme,
                'periodeLibelle' => $periodeLibelle,
                'now' => $now,
                'etage' => $libelleEtage,
                'etages' => $etages,
                'etageSurfixe' => $etageSurfixe,
                'milliemesValue' => $milliemesValue,
                //'tantiemes' => $tantiemes,
                'cheque' => $cheque,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
                'trustee' => $trustee,
                'periode' => $this->parsedPeriod($fundsApeal),
                'array_of_types_of_tantiemes' => $array_of_types_of_tantiemes

            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    public function parsedPeriod($fundsApeal)
    {
        $libelle = $fundsApeal->getPeriode();

        $mandate = $this->mandateRepository
            ->findOneBy([
                'trustee' => $fundsApeal->getTrustee(),
                'anneeEx' => $fundsApeal->getAnnee()
            ]);
        if(isset($mandate)){
            if($mandate->getPeriodicite() === 'TRIMESTRIEL'){
                switch ($fundsApeal->getPeriode()) {
                    case 'Janvier, Février, Mars '.$fundsApeal->getAnnee():
                        $libelle = '1er trimestre '.$fundsApeal->getAnnee();
                        break;
                    case 'Avril, Mai, Juin '.$fundsApeal->getAnnee():
                        $libelle = '2eme trimestre '.$fundsApeal->getAnnee();
                        break;
                    case 'Juillet, Août, Septembre '.$fundsApeal->getAnnee():
                        $libelle = '3eme trimestre '.$fundsApeal->getAnnee();
                        break;
                    case 'Octobre, Novembre, Décembre '.$fundsApeal->getAnnee():
                        $libelle = '4eme trimestre '.$fundsApeal->getAnnee();
                        break;

                    default:
                        $libelle = $fundsApeal->getPeriode();
                        break;
                }
            }
        }
        return $libelle;
    }


    public function permuteValues(&$data, $key1, $key2) {
        if (isset($data[$key1]) && isset($data[$key2])) {
            $temp = $data[$key1];
            $data[$key1] = $data[$key2];
            $data[$key2] = $temp;
        }
    }

    public function  comparePeriods($a, $b) {
        $pattern = '/(\d+)\sTRIMESTRE\s(\d+)/';

        // Extract trimestre and year from the period
        preg_match($pattern, $a['periode'], $matchesA);
        preg_match($pattern, $b['periode'], $matchesB);

        if ($matchesA && $matchesB) {
            $trimesterA = (int)$matchesA[1];
            $yearA = (int)$matchesA[2];

            $trimesterB = (int)$matchesB[1];
            $yearB = (int)$matchesB[2];

            // Compare years first
            if ($yearA === $yearB) {
                return $trimesterA - $trimesterB;
            }

            return $yearA - $yearB;
        }

        return 0; // Fallback for non-matching pattern
    }

    public function remove_duplicates_by_key(array $array, string $key): array {
        $uniqueArray = [];
        $uniqueKeys = [];

        foreach ($array as $item) {
            if (!in_array($item[$key], $uniqueKeys)) {
                $uniqueKeys[] = $item[$key];
                $uniqueArray[] = $item;
            }
        }

        return $uniqueArray;
    }
}
