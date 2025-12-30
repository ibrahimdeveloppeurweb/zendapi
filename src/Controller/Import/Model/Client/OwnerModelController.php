<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class OwnerModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }
    
    /**
     * @Route("/owner", name="model_owner", methods={"GET"}, 
     * options={"description"="Export modèle des propriétaires"})
     */
    public function owner()
    {
        $entete = [];
        $data = [];
        $titre = "MODEL PROPRIETAIRE";
        $types = ['PARTICULIER', 'ENTREPRISE'];
        foreach ($types as $type) {
            $entete = [
                $type === 'PARTICULIER' ? 'CIVILITE' : 'RAISON SOCIALE',
                $type === 'PARTICULIER' ? 'NOM & PRENOM' : 'TELEPHONE BUREAU',
                $type === 'PARTICULIER' ? 'SEXE' : 'EMAIL',
                $type === 'PARTICULIER' ? 'NATURE DE LA PIECE' : 'SIEGE SOCIAL',
                $type === 'PARTICULIER' ? 'NUMERO DE LA PIECE' : 'CIVILITE',
                $type === 'PARTICULIER' ? 'DATE D\'EMISSION' : 'NOM & PRENOM',
                $type === 'PARTICULIER' ? 'DATE D\'EXPIRATION' : 'SEXE',
                $type === 'PARTICULIER' ? 'CONTACT' : 'CONTACT',
                $type === 'PARTICULIER' ? 'EMAIL' : 'NATURE DE LA PIECE',
                $type === 'PARTICULIER' ? 'PERSONNE A CONTACTER' : 'NUMERO DE LA PIECE',
                $type === 'PARTICULIER' ? 'CONTACT PERSONNE A CONTACTER' : 'DATE D\'EMISSION'
            ];
            if ($type === 'PARTICULIER') {
                $list = [
                    'A' => '"Mr,Mme,Mlle"', 
                    'C' => '"Masculin,Féminin"', 
                    'D' => '"CNI,ONI,Carte Consulaire,Passeport,Permis de conduire,Autres"'
                ];
            } elseif($type === 'ENTREPRISE') {
                $list = [
                    'E' => '"Mr,Mme,Mlle"', 
                    'G' => '"Masculin,Féminin"', 
                    'I' => '"CNI,ONI,Carte Consulaire,Passeport,Permis de conduire,Autres"'
                ];
            }
            $data[$type]['colonne'] = $this->excelHelper->colonne(count($entete));
            $data[$type]['entete'] = $entete;
            $data[$type]['list'] = $list;
            $data[$type]['type'] = $type;
        }
        $data = json_decode(json_encode($data));
        return $this->excelHelper->modelType($data, $titre);
    }
      
    /**
     * @Route("/house", name="model_house", methods={"GET"}, 
     * options={"description"="Export modèle des biens"})
     */
    public function house()
    {
        $entete = [];
        $data = [];
        $titre = "MODEL BIEN";
        $types = ['VENTE','LOCATION',];
        foreach ($types as $type) {
            $entete = [
                $type === 'LOCATION' ? 'PROPRIETAIRE (CODE GENERER)' : 'PROPRIETAIRE (CODE GENERER)',
                $type === 'LOCATION' ? 'NOM DU BIEN' : 'NOM DU BIEN',
                $type === 'LOCATION' ? 'TYPE DE BIEN' : 'TYPE DE BIEN',
                $type === 'LOCATION' ? 'SUPERFICIE' : 'VALEUR VENALE',
                $type === 'LOCATION' ? 'VALEUR VENALE' : 'TYPE DE DOMAINE (URBAIN/RURAL)',
                $type === 'LOCATION' ? 'VILLE' : 'VILLE',
                $type === 'LOCATION' ? 'COMMUNE' : 'COMMUNE',
                $type === 'LOCATION' ? 'QUARTIER' : 'QUARTIER',
            ];
            if ($type === 'LOCATION') {
                $list = ['C' => '"RESIDENCE,ENTREPOT,ESPACE COMMERCIAL,AUTRES"'];
            } elseif($type === 'VENTE') {
                $list = ['C' => '"RESIDENCE,ENTREPOT,ESPACE COMMERCIAL,TERRAIN,AUTRES"', 'E' => '"URBAIN,RURAL"'];
            }
            $data[$type]['colonne'] = $this->excelHelper->colonne(count($entete));
            $data[$type]['entete'] = $entete;
            $data[$type]['list'] = $list;
            $data[$type]['type'] = $type;
        }
        $data = json_decode(json_encode($data));        
        return $this->excelHelper->modelType($data, $titre);
    }

    /**
     * @Route("/rental", name="model_rental", methods={"GET"}, 
     * options={"description"="Export modèle des locatives"})
     */
    public function rental()
    {
        $entete = [
            'BIEN CONSERNE (CODE GENERER)',
            'NUMERO DE PORTE',
            'TYPE DE LOCATIVE',
            'NOMBRE DE PIECE',
            'MONTANT DU LOYER',
            'MONTANT DES CHARGES',
        ];
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['C' => '"STUDIO,APPARTEMENT,PALIER,VILLA,MAGASIN,BUREAU,SURFACE,RESTAURANT,HALL,SALLE CONFERENCE,PARKING"'];
        $titre = 'MODEL LOCATIVE ';
        $name = 'MODELE DES LOCATIVES ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }

}