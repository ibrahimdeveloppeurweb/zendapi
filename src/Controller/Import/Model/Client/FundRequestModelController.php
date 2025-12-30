<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class FundRequestModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/fund/request", name="model_fund_request", methods={"GET"}, 
     * options={"description"="Export modèle des demandes des fonds"})
     */
    public function fundRequest()
    {
        $entete = [
            'TRESOREIRE (CODE GENERE)',
            'MOTIF',
            'DATE',
            'PRIORITE',
            'MONTANT'
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['D' => '"NON,MOYEN,URGENT"'];
        $titre = 'MODEL DEMANDE DE FOND ';
        $name = 'MODELE DES DEMANDES DES FONDS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }

}