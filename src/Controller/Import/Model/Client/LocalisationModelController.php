<?php

namespace App\Controller\Import\Model\Client;

use App\Exception\ExceptionApi;
use App\Helpers\ExcelHelper;
use App\Repository\Client\SubdivisionRepository;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Route(path="import/agency/model")
 */
class LocalisationModelController extends AbstractController
{
    private $excelHelper;
    private $entityRepository;
    public function __construct(
        ExcelHelper $ExcelHelper,
        SubdivisionRepository $entityRepository
    ){
        $this->excelHelper = $ExcelHelper;
        $this->entityRepository = $entityRepository;
    }

    /**
     * @Route("/localisation", name="model_localisation", methods={"GET"}, 
     * options={"description"="Export modèle de coordonnees"})
     */
    public function localisation(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        if(!isset($data->type)) {   
            throw new ExceptionApi("Veuillez obligatoirement envoyer le type.", 
            ["msg" => "Veuillez obligatoirement envoyer le type."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (isset($data->type) && $data->type === 'ONE') {
            $entete = [
                'NUMERO',
                'LATITUDE',
                'LONGITUDE',
            ];
            $titre = "MDL COORDONNEES GEOTECHNIQUES";
            $name = "MDL COORDONNEES GEOTECHNIQUES";
            $colonne = $this->excelHelper->colonne(count($entete));
            return $this->excelHelper->model($entete, $colonne, $titre, $name);
        }else{
            $row = $this->entityRepository->findByUuid($data->agency);
            if (empty($lots) && count($row) === 0) {
                throw new ExceptionApi("Le lot sélectionné est introuvable.", 
                ["msg" => "Le lot sélectionné est introuvable."],
                    Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $entete = [
                $data->type,
                'NUMERO',
                'LATITUDE',
                'LONGITUDE',
            ];
            $list = [
                'A' => '"'.$this->excelHelper->inputSelectNum($row, 'LOCALISATION').'"'
            ];
            $colonne = $this->excelHelper->colonne(count($entete));
            $titre = "MDL COORDONNEES GEOTECHNIQUES";
            $name = "MDL COORDONNEES GEOTECHNIQUES";
            return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
        }
    }
}