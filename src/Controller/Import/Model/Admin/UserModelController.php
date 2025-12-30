<?php

namespace App\Controller\Import\Model\Admin;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class UserModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }
    
    /**
     * @Route("/user", name="model_user", methods={"GET"}, 
     * options={"description"="Export modèle des utilisateurs"})
     */
    public function user()
    {
        $entete = [
            'NOM & PRENOMS',
            'LOGIN UTILISATEUR',
            'MOT DE PASSE',
            'EMAIL',
            'CONTACT',
            'SERVICE',
        ];  
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL PAIEMENT ';
        $name = 'MODELE DES PAIEMENTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
}