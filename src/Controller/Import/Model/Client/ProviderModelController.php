<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class ProviderModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/provider", name="model_provider", methods={"GET"}, 
     * options={"description"="Export modèle des prestataires"})
     */
    public function provider()
    {
        $entete = [
            'TYPE',
            'NOM',
            'SERVICE FOURNIT',
            'CONTACT'
        ];
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['A' => '"ENTREPRISE,PARTICULIER"'];
        $titre = 'MODEL PRESTATAIRE ';
        $name = 'MODELE PRESTATAIRES ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }
    /**
     * @Route("/product", name="model_product", methods={"GET"}, 
     * options={"description"="Export modèle des produits"})
     */
    public function product()
    {
        $entete = [
            'LIBELLE',
            'PRIX UNITAIRE',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL PRODUIT ';
        $name = 'MODELE DES PRODUITS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
}