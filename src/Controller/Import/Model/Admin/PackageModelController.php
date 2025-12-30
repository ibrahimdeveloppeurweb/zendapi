<?php

namespace App\Controller\Import\Model\Admin;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class PackageModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }
    
    /**
     * @Route("/package", name="model_package", methods={"GET"}, 
     * options={"description"="Export modèle des formules"})
     */
    public function package()
    {
        $entete = [
            'LIBELLE',
            'PACK',
            'ACTIVATION',
            'MONTANT',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL FORMULE ';
        $name = 'MODELE DES FORMULES ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }

}