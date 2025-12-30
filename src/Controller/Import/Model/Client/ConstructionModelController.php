<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class ConstructionModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/construction", name="model_construction", methods={"GET"}, 
     * options={"description"="Export modèle des interventions"})
     */
    public function construction()
    {
        $entete = [
            'BIEN (CODE GENERER)',
            'LIBELLE',
            'DATE DEBUT',
            'DATE FIN',
            'BUDGET ESTIMATIVE'
        ];
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL INTERVENTION ';
        $name = 'MODELE DES INTERVENTIONS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
}