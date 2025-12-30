<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class TreasuryModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/treasury", name="model_treasury", methods={"GET"}, 
     * options={"description"="Export modèle des trésoreries"})
     */
    public function treasury()
    {
        $entete = [
            'TYPE',
            'LIBELLE',
            'SEUIL MINIMUM',
            'SEUIL MAXIMUM',
            'NOM GERANT',
            'NOM VALIDATEUR'
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['A' => '"CAISSE,BANQUE"'];
        $titre = 'MODEL TRESORERIE ';
        $name = 'MODELE DES TRESORERIES ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }

    /**
     * @Route("/supply", name="model_supply", methods={"GET"}, 
     * options={"description"="Export modèle des approvissonnements"})
     */
    public function supply()
    {
        $entete = [
            'TRESORERIE EMETTRICE (CODE GENERE)',
            'TRESORERIE RECEPTRICE (CODE GENERE)',
            'LIBELLE',
            'MOTIF',
            'DATE',
            'MODE DE PAIEMENT',
            'MONTANT',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['F' => '"ESPECE,CHEQUE,MOBILE MONEY,VIREMENT"'];
        $titre = 'MODEL APPROVISSIONNEMENT ';
        $name = 'MODELE DES APPROVISSIONNEMENTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }
}