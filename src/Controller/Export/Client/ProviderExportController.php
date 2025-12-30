<?php

namespace App\Controller\Export\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Entity\Client\Provider;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use App\Repository\Admin\AgencyRepository;
use App\Manager\Printer\Client\CheckManager;
use App\Repository\Client\ProductRepository;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="export")
 */
class ProviderExportController extends AbstractController
{
    private $excelHelper;
    private $checkManager;
    private $userRepository;
    private $agencyRepository;
    private $productRepository;
    private $providerRepository;

    public function __construct(
        ExcelHelper $excelHelper,
        CheckManager $checkManager,
        UserRepository $userRepository,
        AgencyRepository $agencyRepository,
        ProductRepository $productRepository,
        ProviderRepository $providerRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->checkManager = $checkManager;
        $this->userRepository = $userRepository;
        $this->agencyRepository = $agencyRepository;
        $this->productRepository = $productRepository;
        $this->providerRepository = $providerRepository;
    }

    /**
     * @Route("/provider/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_provider", methods={"GET"}, 
     * options={"description"="Exporter du détail de prestataire", "permission"="PROVIDER:EXPORT:LIST"})
     */
    public function provider(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $providers = $this->providerRepository->findFilter($data, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES PRESTATAIRES";
            $entete = [
                'CODE',
                'TYPE',
                'NOM',
                'SERVICE',
                'EMAIL',
                'CONTACT'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($providers as $provider) {
                $data = [
                    $provider->getCode(),
                    $provider->getType(),
                    $provider->getNom(),
                    $provider->getService(),
                    $provider->getEmail(),
                    $provider->getTelephone(),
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
     * @Route("/product/{agencyKey}/{userKey}/{type}/{categorie}/{name}/{autre}/{bien}/{etat}/{dateD}/{dateF}/{ordre}/{min}/{max}/{create}/{code}/{count}/{user}", 
     * name="export_product", methods={"GET"}, 
     * options={"description"="Exporter du détail de produit", "permission"="PRODUCT:EXPORT:LIST"})
     */
    public function product(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $this->checkManager->checkRequirements($data->agencyKey, $data->userKey);
            $agency = $this->agencyRepository->findOneByUuid($data->agencyKey);
            $user = $this->userRepository->findOneByUuid($data->userKey);
            $products = $this->productRepository->findFilter($data, $agency);
            
            $excel = new Spreadsheet();
            $titre = "LISTE DES PRODUITS";
            $entete = [
                'CODE',
                'LIBELLE',
                'PRIX',
                'CONDITIONNEMENT'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $this->excelHelper->entete($entete, $excel, $titre);

            $j = 2;
            foreach ($products as $product) {
                $data = [
                    $product->getCode(),
                    $product->getLibelle(),
                    number_format($product->getPrix(), 0, ' ', ' '),
                    $product->getConditionnement(),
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