<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class SubdivisionModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/subdivision", name="model_subdivision", methods={"GET"}, 
     * options={"description"="Export modèle des lotissements"})
     */
    public function subdivision()
    {
        $entete = [
            'TYPE',
            'NOM',
            'DATE',
            'VILLE',
            'COMMUNE',
            'QUARTIER/VILLAGE',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['A' => '"RURAL,URBAIN"'];
        $titre = 'MODEL LOTISSEMENT';
        $name = 'MODELE DES LOTISSEMENTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }

    /**
     * @Route("/islet", name="model_islet", methods={"GET"}, 
     * options={"description"="Export modèle des ilots"})
     */
    public function islet()
    {
        $entete = [
            'LOTISSEMENT (CODE GENERE)',
            'NUMERO',
            'SUPERFICIE (m²)'
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL ILOT';
        $name = 'MODELE DES ILOTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
    
    /**
     * @Route("/lot", name="model_lot", methods={"GET"}, 
     * options={"description"="Export modèle des lots"})
     */
    public function lot()
    {
        $entete = [
            'ILOT (CODE GENERE)',
            'NUMERO',
            'MONTANT',
            'SUPERFICIE (m²)',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL LOT';
        $name = 'MODELE DES LOTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }

}