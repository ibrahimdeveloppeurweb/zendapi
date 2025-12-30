<?php

namespace App\Controller\Import\Import\Accounting;

use App\Helpers\JsonHelper;
use App\Helpers\ExcelHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Accounting\AccountManager;
use App\Repository\Accounting\AccountRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route(path="/api/private/import/accounting")
 */
class AccountImportController extends AbstractController
{
    private $excelHelper;
    private $accountRepository;
    private $accountManager;
    public function __construct(      
        ExcelHelper $excelHelper,
        AccountRepository $accountRepository,
        AccountManager $accountManager
    ){
        $this->excelHelper = $excelHelper;
        $this->accountRepository = $accountRepository;
        $this->accountManager = $accountManager;
    }

    /**
     * @Route("/account", name="import_account", methods={"POST"},
     * options={"description"="Importer la liste des comptes comptable SYSCOHADA-CI"})
     */
    public function account()
    {
        try {
            $datas = $this->excelHelper->input($_FILES);
            $entete = [
                'numero',
                'libelle',
                'libelle_court',
                'parent'
            ];  
            $data = $this->excelHelper->upload($datas, $entete);
            $entries = \json_decode(json_encode($data));
            foreach ($entries as $index => $entry) {
                if (!(isset($entry->numero))) {
                    throw new ExceptionApi(
                        'Le numéro du compte comptable est requis. Ligne ' . ($index + 1),
                        ['msg' => 'Le numéro du compte comptable est requis. Ligne ' . ($index + 1)],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }

                if (!(isset($entry->libelle))) {
                    throw new ExceptionApi(
                        'Le libéllé du compte comptable est requis. Ligne ' . ($index + 1),
                        ['msg' => 'Le libéllé du compte comptable est requis. Ligne ' . ($index + 1)],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }                  
            $import = $this->accountManager->import($entries); 
            $response = (new JsonHelper($import, 'Importation effectué avec succès', 'success', 200, []))->serialize();                
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['file']]);
        }            
        return $this->json($response, 200, [], ['groups' => ['file']]);
    }
}