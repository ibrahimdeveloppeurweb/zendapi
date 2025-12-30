<?php

namespace App\Controller\Import\Model\Admin;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class AgencyModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }
    
    /**
     * @Route("/agency", name="model_agency", methods={"GET"}, 
     * options={"description"="Export modèle des clients"})
    */
    public function agency()
    {
        $entete = [
            'TYPE',
            'RESPONSABLE',
            'NOM ENTREPRISE',
            'AGREE',
            'CONTACT',
            'EMAIL',
            'DOMICILE',
            'ADRESSE POSTALE',
            'VILLE',
            'COMMUNE',
            'QUARTIER'
        ];
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['A' => '"ENTREPRISE,PARTICULIER"'];
        $titre = 'MODEL CLIENT ';
        $name = 'MODELE DES CLIENTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list );
    }
    
    /**
     * @Route("/payment", name="model_payment", methods={"GET"}, 
     * options={"description"="Export modèle des paiements"})
     */
    public function payment()
    {
        $entete = [
            'CLIENT',
            'TYPE FACTURE',
            'DATE DE PAIEMENT',
            'MODE DE PAYMENT',
            'EFFECTUE PAR',
            'MONTANT',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL PAIEMENT ';
        $name = 'MODELE DES PAIEMENTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
}