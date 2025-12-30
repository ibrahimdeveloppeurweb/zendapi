<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\RentManager;
use App\Manager\Client\TenantManager;
use App\Manager\Client\PaymentManager;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\TenantRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class TenantImportController extends AbstractController
{
    private $excelHelper;
    private $rentManager;
    private $tenantManager;
    private $paymentManager;
    private $invoiceRepository;
    private $contractRepository;
    private $tenantRepository;
    public function __construct(
        ExcelHelper $excelHelper,
        RentManager $rentManager,
        TenantManager $tenantManager,
        PaymentManager $paymentManager,
        InvoiceRepository $invoiceRepository,
        ContractRepository $contractRepository,
        TenantRepository $tenantRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->rentManager = $rentManager;
        $this->tenantManager = $tenantManager;
        $this->paymentManager = $paymentManager;
        $this->invoiceRepository = $invoiceRepository;
        $this->contractRepository = $contractRepository;
        $this->tenantRepository = $tenantRepository;
      }

    /**
     * @Route("/tenant", name="import_tenant", methods={"POST"},
     * options={"description"="Importer la liste des locataires"})
     */
    public function tenant()
    {
        try {        
            $agency = AgencyHelper::agency($this->getUser());     
            for ($i=0; $i <= 1; $i++) {                
                $datas = $this->excelHelper->inputType($_FILES, $i);
                $entete = [];
                switch ($datas['type']) {
                    case'PARTICULIER':
                        $entete = [
                            'civilite',
                            'nom',
                            'sexe',
                            'naturePiece',
                            'numPiece',
                            'dateEmission',
                            'dateExpirePiece',
                            'telephone',
                            'email',
                            'nomUrgence',
                            'contactUrgence',
                            'type'
                        ];
                    break;
                    case 'ENTREPRISE':
                        $entete = [
                            'nom',
                            'telephone',
                            'email',
                            'siegeSocial',
                            'civilite',
                            'nomResponsable',
                            'sexe',
                            'telResponsable',
                            'naturePiece',
                            'numPiece',
                            'dateEmission',
                            'type'
                        ];
                    break;
                }   
                $data = $this->excelHelper->inputTypeData($datas, $entete);   
                // $contenue = \json_decode(json_encode($data));
                // foreach($contenue as $item) {            
                //     $import = $this->tenantManager->create($item, $agency, 'IMPORT');
                //     $imports[] = $import;
                // }
                $imports = [];
                for ($i=0; $i <= (count($data) - 1); $i++) {
                    $tenantData = json_decode(json_encode($data[$i]));
                    $exists = $this->tenantRepository->findOneBy([
                        'nom' => $tenantData->nom,
                        'telephone' => $tenantData->telephone,
                        'agency' => $agency
                    ]);
                    if (!$exists) {
                        $import = $this->tenantManager->create($tenantData, $agency, 'IMPORT');
                        $imports[] = $import;
                    }
                }                   
            }
            $response = (new JsonHelper($imports, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/payment", name="import_payment", methods={"POST"},
     * options={"description"="Importer la liste des paiemnts locataires"})
     */
    public function payment()
    {
        try {        
            $agency = AgencyHelper::agency($this->getUser());                  
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'invoice',
                'date',
                'mode',
                'effectue',
                'source',
                'numero',
                'montant'
            ]; 
            $data = $this->excelHelper->upload($datas, $entete); 
            foreach ($data as $key => $item) {
                $invoice = $this->invoiceRepository->findOneByCode($item['invoice']);
                $data[$key]['invoice'] = $invoice ? $invoice->getUuid() : null;
            }
            $contenu = \json_decode(json_encode($data)); 
            $import = $this->paymentManager->import($contenu, $agency);                   
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['promotion']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['promotion']]);
    }

    /**
     * @Route("/rent", name="import_rent", methods={"POST"},
     * options={"description"="Importer la liste des loyers"})
     */
    public function rent()
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());                  
            $datas = $this->excelHelper->input($_FILES);
            $entete = ['contract', 'mois'];
            $data = $this->excelHelper->upload($datas, $entete);
            foreach ($data as $key => $item) {
                $contract = $this->contractRepository->findOneByCode($item['contract']);
                $data[$key]['contract'] = $contract ? $contract->getUuid() : null;
                $data[$key]['loyer'] = $contract ? $contract->getLoyer() : 0;
                $data[$key]['charge'] = $contract ? $contract->getCharge() : 0;
                $data[$key]['total'] = $contract ? $contract->getLoyerCharge() : 0;
            }
            $contenu = \json_decode(json_encode($data)); 
            $import = $this->rentManager->import($contenu, $agency);                         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

}