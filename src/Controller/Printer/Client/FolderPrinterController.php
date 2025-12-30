<?php

namespace App\Controller\Printer\Client;

use App\Utils\Printer;
use App\Utils\Convertir;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Extra\SettingRepository;
use App\Manager\Printer\Client\CheckManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\FolderCustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/printer/agency/folder/customer")
 */
class FolderPrinterController extends AbstractController
{
    private $printer;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $folderRepository;
    private $settingRepository;
    public function __construct(
        Printer $printer,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        SettingRepository $settingRepository,
        FolderCustomerRepository $folderRepository
    ) {
        $this->printer = $printer;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->folderRepository = $folderRepository;
        $this->agencyRepository = $agencyRepository;
        $this->settingRepository = $settingRepository;
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{designation}/{libelle}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="index_printers_folder", methods={"GET"}, 
     * options={"description"="Imprimer la liste des dossiers", "permission"="FOLDER:PRINTER:LIST"})
     */
    public function index(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $folders = $this->folderRepository->findFilter($data, null, $agency);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/folder/index.html.twig', [
                'title' => "LISTE DES DOSSIERS",
                'entete' => "LISTE DES DOSSIERS",
                'folders' => $folders,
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
     * @Route("/{agencyKey}/{userKey}/{uuid}", name="show_printer_folder", methods={"GET"}, 
     * options={"description"="Imprimer du détail de dossiers", "permission"="FOLDER:PRINTER:SHOW"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function show(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $folder = $this->folderRepository->findOneByUuid($data->uuid);
            $lettre = new Convertir();
            $paye = $lettre->ConvNumberLetter($folder->getInvoice()->getMontant(), 1, 0);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $qrcode = $folder && $folder->getQrCode() ? $folder->getQrCode()->getNom() : null;
            $signPath = $agency  && $agency->getSetting() && $agency->getSetting()->getSignature() ? $agency->getSetting()->getSignature()->getPhotoSrc() : null;
            $signcheck = $signPath && file_exists($this->getParameter('kernel.project_dir') . '/public/' . $signPath);
            $html = $this->renderView('printer/client/folder/find.html.twig', [
                'title' => "FICHE DE SOUSCRIPTION N° " . $folder->getCode(),
                'entete' => "FICHE DE SOUSCRIPTION N° " . $folder->getCode(),
                'folder' => $folder,
                'signPath' => $signPath,
                'signcheck' => $signcheck,
                'user' => $user,
                'qrcode' => $qrcode,
                'paye' => $paye,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }

    /**
     * @Route("/{agencyKey}/{userKey}/{uuid}/certificate", name="printer_folder_certificate", methods={"GET"}, 
     * options={"description"="Générer l'attestation de solde"},
     * defaults={"agencyKey"="", "userKey"="", "uuid"=""})
     */
    public function certificate(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $certificate = $this->folderRepository->findOneByUuid($data->uuid);
            $lettre = new Convertir();
            $paye = $lettre->ConvNumberLetter($certificate->getInvoice()->getMontant(), 1, 0);
            $setting = $this->settingRepository->findOneByAgency($agency);
            $html = $this->renderView('printer/client/folder/find-certificate.html.twig', [
                'title' => "ATTESTATION DE SOLDE DE LA " . $certificate->getInvoice()->getLibelle(),
                'certificate' => $certificate,
                'user' => $user,
                'paye' => $paye,
                'agency' => $agency,
                'setting' => $setting,
            ]);
            $this->printer->pageA4($html, false, null);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode());
        }
    }
}
