<?php

namespace App\Controller\Import\Model\Client;

use App\Helpers\ExcelHelper;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="import/agency/model")
 */
class CustomerModelController extends AbstractController
{
    private $excelHelper;
    public function __construct(
        ExcelHelper $ExcelHelper
    ){
        $this->excelHelper = $ExcelHelper;
    }

    /**
     * @Route("/customer", name="model_customer", methods={"GET"}, 
     * options={"description"="Export modèle des clients"})
     */
    public function customer()
    {
        $entete = [];
        $data = [];
        $titre = "MODEL CLIENT";
        $types = ['ENTREPRISE', 'PARTICULIER'];
        foreach ($types as $type) {
            $list = null;
            $entete = [
                $type === 'PARTICULIER' ? 'CIVILITE' : 'RAISON SOCIALE',
                $type === 'PARTICULIER' ? 'NOM & PRENOM' : 'TELPHONE BUREAU',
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
     * @Route("/payment/customer", name="model_payment_customer", methods={"GET"}, 
     * options={"description"="Export modèle des paiements des dossiers"})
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
        $list = ['C' => '"ESPECE,CHEQUE,VIREMENT,VERSEMENT,MOBILE MONEY"', 'D' => '"LUI MEME,AUTRE"'];
        $titre = 'MODEL PAIEMENT DOSSIER ';
        $name = 'MODELE DES PAIEMENTS DOSSIERS ';
        return $this->excelHelper->model($entete, $colonne, $titre, $name, $list);
    }
}