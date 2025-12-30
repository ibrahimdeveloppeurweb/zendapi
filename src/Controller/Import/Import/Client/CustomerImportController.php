<?php

namespace App\Controller\Import\Import\Client;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\CustomerManager;
use App\Manager\Client\PaymentCustomerManager;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\InvoiceFolderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/import/agency")
 */
class CustomerImportController extends AbstractController
{
    private $excelHelper;
    private $customerManager;
    private $paymentManager;
    private $invoiceFolderRepository;
    public function __construct(      
        ExcelHelper $excelHelper,
        CustomerManager $customerManager,
        PaymentCustomerManager $paymentManager,
        InvoiceFolderRepository $invoiceFolderRepository
    ){
        $this->excelHelper = $excelHelper;
        $this->customerManager = $customerManager;
        $this->paymentManager = $paymentManager;
        $this->invoiceFolderRepository = $invoiceFolderRepository;
      }

    /**
     * @Route("/customer", name="import_customer", methods={"POST"},
     * options={"description"="Importer la liste des clients"})
     */
    public function customer()
    {  
        try {        
            $agency = AgencyHelper::agency($this->getUser());     
            for ($i = 0; $i <= 1; $i++) {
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
                            'naturePiece',
                            'numPiece',
                            'dateEmission',
                            'telResponsable',
                            'type'
                        ];
                    break;
                }   
                $data = $this->excelHelper->inputTypeData($datas, $entete);                  
                $contenu = \json_decode(json_encode($data));
                foreach($contenu as $item) {                    
                    $import = $this->customerManager->create($item, $agency, 'IMPORT',false);
                }                     
            }         
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }

    /**
     * @Route("/payment/customer", name="import_payment_customer", methods={"POST"},
     * options={"description"="Importer la liste des paiemnts client"})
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
                $invoice = $this->invoiceFolderRepository->findOneByCode($item['invoice']);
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

}