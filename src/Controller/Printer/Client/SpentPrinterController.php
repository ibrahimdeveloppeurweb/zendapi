<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/printer/agency/spent")
 */
class SpentPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $spentRepository;
    private $agencyRepository;
    private $settingRepository;
    private $treasuryRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        SpentRepository $spentRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        TreasuryRepository $treasuryRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->spentRepository = $spentRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
        $this->treasuryRepository = $treasuryRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{treasuryKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_spent", methods={"GET"}, 
     * options={"description"="Imprimer la liste des dépenses", "permission"="SPENT:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $treasury = null;
            if(isset($data->treasuryKey) && $data->treasuryKey){
                $treasury = $this->treasuryRepository->findOneByUuid($data->treasuryKey);
            }
            $spents = $this->spentRepository->findFilter($data, $treasury, $agency);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/spent/index.html.twig', [
                'title' => "LISTE DES DÉPENSES",
                'entete' => "LISTE DES DÉPENSES",
                'spents' => $spents,
                'user' => $user,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null, 'landscape');
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
    

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_spent", methods={"GET"}, 
     * options={"description"="Imprimer du détail de depenses", "permission"="SPENT:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(string $agencyKey, string $userKey, string $uuid)
    {
        $this->checkManager->checkRequirements($agencyKey, $userKey);
        try {
            $agency = $this->agencyRepository->findOneByUuid($agencyKey);
            $user = $this->userRepository->findOneByUuid($userKey);
            $spent = $this->spentRepository->findOneByUuid($uuid);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $spent && $spent->getQrCode() ? $spent->getQrCode()->getNom() : null;
            $createdBy = $spent ? $spent->getCreateBy() : null;
            $validatedBy = ($spent && $spent->getEtat() === 'VALIDE') ? $spent->getValidateBy() : null;
            $html = $this->renderView('printer/client/spent/find.html.twig', [
                'title' => "DÉPENSE N° " . $spent->getCode(),
                'entete' => "DÉPENSE N° " . $spent->getCode(),
                'spent' => $spent,
                'user' => $user,
                'qrcode' => $qrcode,
                'agency' => $agency,
                'setting' => $setting,
                'createdBy' => $createdBy,
                'validatedBy' => $validatedBy,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
