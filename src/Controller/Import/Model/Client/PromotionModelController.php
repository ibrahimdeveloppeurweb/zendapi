<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class PromotionModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/promotion", name="model_promotion", methods={"GET"}, 
     * options={"description"="Export modèle des promotions"})
     */
    public function promotion()
    {
        $entete = [
            'LIBELLE',
            'SUPERFICIRE (m²)',
            'SUPERFICIE BATIMENT',
            'COÜT DE REVIENT',
            'COÜT DE CONSTRUCTION',
            'COÜT DE CONSTRUCTION VRD',
            'COÜT ADMINISTRATIF',
            'DATE',
            'VILLE',
            'COMMUNE',
            'QUARTIER',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL PROMOTION ';
        $name = 'MODELE DES PROMOTIONS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
    
    /**
     * @Route("/home", name="model_home", methods={"GET"}, 
     * options={"description"="Export modèle des maisons"})
     */
    public function home()
    {
        $entete = [
            'PROMOTION (CODE GENERE)',
            'TYPE DE MAISON',
            'ILOT N°',
            'LOT',
            'MONTANT',
            'SUPERFICIE',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL MAISON ';
        $name = 'MODELE DES MAISONS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
    
    /**
     * @Route("/home/type", name="model_home_type", methods={"GET"}, 
     * options={"description"="Export modèle des types de maisons"})
     */
    public function homeType()
    {
        $entete = [
            'LIBELLE',
            'DESCRIPTION'
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL TYPE MAISON ';
        $name = 'MODELE DES TYPES DES MAISONS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
}