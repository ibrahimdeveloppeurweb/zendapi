<?php

namespace App\Controller\Export\Admin;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Admin\PackageRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export/admin")
 */
class PackageExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $packageRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        PackageRepository $packageRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->packageRepository = $packageRepository;
    }

    /**
     * @Route("/package/{userKey}/{categorie}/{name}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="export_admin_package", methods={"GET"}, 
     * options={"description"="Exporter du détail de formule", "permission"="PACKAGE:EXPORT:LIST"})
     */
    public function package(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $packages = $this->packageRepository->findFilter($data);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES FORMULES";
            $entete = [
                'CODE',
                'LIBELLE',
                'PACK',
                'ETAT',
                'MONTANT',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($packages as $package) {
                $data = [
                    $package->getCode(),
                    $package->getLibelle(),
                    $package->getPack(),
                    $package->getEtat(),
                    number_format($package->getMontant(), 0, ' ', ' '),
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