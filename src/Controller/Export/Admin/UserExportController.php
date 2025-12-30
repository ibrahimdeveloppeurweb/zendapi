<?php

namespace App\Controller\Export\Admin;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Manager\Printer\Admin\CheckManager;
use App\Repository\Admin\ServiceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export/admin")
 */
class UserExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $serviceRepository;
    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        ServiceRepository $serviceRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->serviceRepository = $serviceRepository;
    }

    /**
     * @Route("/user/{userKey}/{categorie}/{name}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="export_admin_user", methods={"GET"}, 
     * options={"description"="Exporter du détail d'utilisateur", "permission"="USER:EXPORT:LIST"})
     */
    public function user(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $users = $this->userRepository->findFilter($data, null);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES UTILISATEURS";
            $entete = [
                'NOM',
                'NOM UTULISATEUR',
                'TELEPHONE',
                'SERVICE'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($users as $user) {
                $data = [
                    $user->getNom(),
                    $user->getUsername(),
                    $user->getTelephone(),
                    $user->getService()->getNom(),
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
     * @Route("/service/{userKey}/{categorie}/{name}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}", 
     * name="export_admin_service", methods={"GET"}, 
     * options={"description"="Exporter du détail d'utilisateur", "permission"="USER:EXPORT:LIST"})
     */
    public function service(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->userKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $users = $this->userRepository->findFilter($data, $user);
            $services = $this->serviceRepository->findFilter($data, null, null);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES SERVICES";
            $entete = [
                'RESPONSABLE',
                'NOM',
                'DIRECTION',
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($services as $service) {
                $data = [
                    $service->getResponsable()->getNom(),
                    $service->getNom(),
                    $service->getDirection(),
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