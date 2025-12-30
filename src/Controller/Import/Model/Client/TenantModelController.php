<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class TenantModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $excelHelper
    ){
        $this->excelHelper = $excelHelper;
    }

    /**
     * @Route("/tenant", name="model_tenant", methods={"GET"}, 
     * options={"description"="Export modèle des locataires"})
     */
    public function tenant()
    {
        $entete = [];
        $data = [];
        $titre = "MODEL LOCATAIRE";
        $types = ['ENTREPRISE', 'PARTICULIER'];
        foreach ($types as $type) {
            $list = null;
            $entete = [
                $type === 'PARTICULIER' ? 'CIVILITE' : 'RAISON SOCIALE',
                $type === 'PARTICULIER' ? 'NOM & PRENOM' : 'TELEPHONE BUREAU',
                $type === 'PARTICULIER' ? 'SEXE' : 'EMAIL',
                $type === 'PARTICULIER' ? 'NATURE DE LA PIECE' : 'SIEGE SOCIAL',
                $type === 'PARTICULIER' ? 'NUMERO DE LA PIECE' : 'CIVILITE',
                $type === 'PARTICULIER' ? 'DATE D\'EMISSION' : 'NOM & PRENOM',
                $type === 'PARTICULIER' ? 'DATE D\'EXPIRATION' : 'SEXE',
                $type === 'PARTICULIER' ? 'CONTACT' : 'NATURE DE LA PIECE',
                $type === 'PARTICULIER' ? 'EMAIL' : 'NUMERO DE LA PIECE',
                $type === 'PARTICULIER' ? 'PERSONNE A CONTACTER' : 'DATE D\'EMISSION',
                $type === 'PARTICULIER' ? 'CONTACT PERSONNE A CONTACTER' : 'CONTACT'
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
                    'H' => '"CNI,ONI,Carte Consulaire,Passeport,Permis de conduire,Autres"'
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
     * @Route("/payment", name="model_payment", methods={"GET"}, 
     * options={"description"="Export modèle des paiments"})
     */
    public function payment()
    {
        $entete = [
            'N° FACTURE (CODE GENERE)',
            'DATE',
            'MODE DE PAIEMENT',
            'EFFECTUE PAR',
            'SOURCE',
            'NUMERO',
            'MONTANT VERSE'
        ];
        $colonne = $this->excelHelper->colonne(count($entete));
        $list = ['C' => '"ESPECE,CHEQUE,MOBILE MONEY,VERSEMENT,VIREMENT"', 'D' => '"LUI MEME,AUTRE"'];
        $titre = 'MODEL PAIEMENT ';
        $name = 'MODELE DES PAIEMENTS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }

    /**
     * @Route("/rent", name="model_rent", methods={"GET"}, 
     * options={"description"="Export modèle des loyers"})
     */
    public function rent()
    {
        $entete = [
            'CONTRAT (CODE GENERE)',
            'MOIS'
        ];
        $colonne = $this->excelHelper->colonne(count($entete));
        $titre = 'MODEL LOYER ';
        $name = 'MODELE DES LOYERS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name);
    }
}