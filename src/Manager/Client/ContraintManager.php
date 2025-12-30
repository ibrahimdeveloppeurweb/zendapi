<?php

namespace App\Manager\Client;

use App\Entity\Admin\Agency;
use App\Entity\Admin\Package;
use App\Exception\ExceptionApi;
use App\Entity\Admin\Subscription;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\ContractRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\FolderCustomerRepository;

class ContraintManager
{
    private $contractRepository;
    private $userRepository;
    private $folderRepository;
    public function __construct(
        ContractRepository $contractRepository,
        UserRepository $userRepository,
        FolderCustomerRepository $folderRepository
        )
    {
        $this->contractRepository = $contractRepository;
        $this->userRepository = $userRepository;
        $this->folderRepository = $folderRepository;
    }

    public function actif(Agency $agency) {
        //Si l'agence est actif
        if ($agency->getId() && $agency->getEtat() === Agency::ETAT['INACTIF']) {
            throw new ExceptionApi("Votre compte client est inactif. Veuillez vous rapprochez du service client pour plus d'informations.",
            ['msg' => "Votre compte client est inactif. Veuillez vous rapprochez du service client pour plus d'informations."], Response::HTTP_PAYMENT_REQUIRED);
        }

        //Si l'agence est suspendu
        if ($agency->getEtat() === Agency::ETAT['SUSPENDU']) {
            throw new ExceptionApi("Votre compte client a été suspendu. Veuillez vous rapprochez du service client pour plus d'informations.",
            ['msg' => "Votre compte client a été suspendu. Veuillez vous rapprochez du service client pour plus d'informations."], Response::HTTP_PAYMENT_REQUIRED);
        }

        //Si son abonnement est actif
        if ($agency->getId() && !$agency->getFormule()) {
            throw new ExceptionApi("Vous n'avez souscrire à aucune formule.",
            ['msg' => "Vous n'avez souscrire à aucune formule."], Response::HTTP_PAYMENT_REQUIRED);
        }
        if ($agency->getFormule()) {
            if ($agency->getFormule()->getEtat() === Subscription::ETAT['INVALIDE']) {
                throw new ExceptionApi("Votre ".strtolower($agency->getFormule()->getType())." n'est pas encore validé. Veuillez vous rapprochez du service client pour plus d'informations",
                ['msg' => "Votre ".strtolower($agency->getFormule()->getType())." n'est pas encore validé. Veuillez vous rapprochez du service client pour plus d'informations"], Response::HTTP_PAYMENT_REQUIRED);
            }
            if ($agency->getFormule()->getEtat() === Subscription::ETAT['EXPIRE']) {
                throw new ExceptionApi("Votre dernier ".strtolower($agency->getFormule()->getType())." a expiré. Veuillez refaire votre réabonnement.",
                ['msg' => "Votre dernier ".strtolower($agency->getFormule()->getType())." a expiré. Veuillez refaire votre réabonnement."], Response::HTTP_PAYMENT_REQUIRED);
            }
        }
    }

    public function contract(Agency $agency) {
        $this->actif($agency);
        $autorisations = $agency->getAutorisation();
        $package = $agency->getFormule()->getPackage();
        
        if($package->getPack() === Package::PACK['ABONNEMENT'] && isset($autorisations['CONTRAT']) && $autorisations['CONTRAT'] > 0){
            $count = $this->contractRepository->findCount($agency);
            if ($count === $autorisations['CONTRAT']) {
                throw new ExceptionApi("Votre formule ne vous permet pas d'enregistrer un nouveau contrat.",
                ['msg' => "Votre formule ne vous permet pas d'enregistrer un nouveau contrat."], Response::HTTP_PAYMENT_REQUIRED);
            }
        } elseif ($package->getPack() === Package::PACK['ABONNEMENT']) {
            throw new ExceptionApi("La formule souscrite ne vous donne pas droit à cet enregistrement.",
            ['msg' => "La formule souscrite ne vous donne pas droit à cet enregistrement."], Response::HTTP_PAYMENT_REQUIRED);
            # code...
        }
    }

    public function user(Agency $agency) {
        $this->actif($agency);
        $autorisations = $agency->getAutorisation();        
        if($agency->getId() && isset($autorisations['USER']) && $autorisations['USER'] > 0){
            $count = $this->userRepository->findCount($agency);
            if ($count === $autorisations['USER']) {
                throw new ExceptionApi("Votre formule ne vous permet pas d'enregistrer un nouvel utilisateur.",
                ['msg' => "Votre formule ne vous permet pas d'enregistrer un nouvel utilisateur."], Response::HTTP_PAYMENT_REQUIRED);
            }
        } elseif($agency->getId()) {
            throw new ExceptionApi("La formule souscrite ne vous donne pas droit à cet enregistrement.",
            ['msg' => "La formule souscrite ne vous donne pas droit à cet enregistrement."], Response::HTTP_PAYMENT_REQUIRED);
        }
    }

    public function folder(Agency $agency) {
        $this->actif($agency);
        $autorisations = $agency->getAutorisation();
        
        if(isset($autorisations['DOSSIER']) && $autorisations['DOSSIER'] > 0){
            $count = $this->folderRepository->findCount($agency);
            if ($count === $autorisations['DOSSIER']) {
                throw new ExceptionApi("Votre formule ne vous permet pas d'enregistrer un nouveau dossier.",
                ['msg' => "Votre formule ne vous permet pas d'enregistrer un nouveau dossier."], Response::HTTP_PAYMENT_REQUIRED);
            }
        } else {
            throw new ExceptionApi("La formule souscrite ne vous donne pas droit à cet enregistrement.",
            ['msg' => "La formule souscrite ne vous donne pas droit à cet enregistrement."], Response::HTTP_PAYMENT_REQUIRED);
        }
    }

    public function stockage(Agency $agency) {
        $this->actif($agency);
        $autorisations = $agency->getAutorisation();
        
        if(isset($autorisations['CONTRAT']) && $autorisations['CONTRAT'] > 0){
            $count = $this->contractRepository->findCount($agency);
            if ($count === $autorisations['CONTRAT']) {
                throw new ExceptionApi("Votre formule ne vous permet pas d'enregistrer un nouveau contrat.",
                ['msg' => "Votre formule ne vous permet pas d'enregistrer un nouveau contrat."], Response::HTTP_PAYMENT_REQUIRED);
            }
        } else {
            throw new ExceptionApi("La formule souscrite ne vous donne pas droit à cet enregistrement.",
            ['msg' => "La formule souscrite ne vous donne pas droit à cet enregistrement."], Response::HTTP_PAYMENT_REQUIRED);
        }
    }
}
