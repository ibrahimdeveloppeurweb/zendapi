<?php

namespace App\Manager\Client;

use App\Entity\Client\Funding;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionFunding;
use App\Entity\Client\InvoiceFunding;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\QuoteRepository;
use App\Repository\Client\FundingRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\OptionFundingRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FundingManager
{
    private $em;
    /** @var User */
    private $user;
    private $quoteRepository;
    private $fundingRepository;
    private $constructionRepository;
    private $optionFundingRepository;
    public function __construct(
        EntityManagerInterface $em,
        QuoteRepository $quoteRepository,
        TokenStorageInterface $tokenStorage,
        FundingRepository $fundingRepository,
        ConstructionRepository $constructionRepository,
        OptionFundingRepository $optionFundingRepository
    )
    {
        $this->em = $em;
        $this->quoteRepository = $quoteRepository;
        $this->fundingRepository = $fundingRepository;
        $this->constructionRepository = $constructionRepository;
        $this->optionFundingRepository = $optionFundingRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
       
        $construction =  $this->constructionRepository->findOneByUuid($data->construction);
        $this->checkRequirements($agency, $data, null);

        if ($construction  &&  $construction->getFunding() ) {
            throw new ExceptionApi("Cette intervention dispose  déjà d'un financement.", 
            ["msg" => "Cette intervention dispose  déjà d'un financement."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $funding =  new Funding(); 
        $funding     
            ->setAgency($agency) 
            ->setConstruction($construction)      
        ;
     
        $this->add($data, $funding);
        foreach ($data->options as $item) {
            $option = new OptionFunding();
            $this->addOptions($item, $option, $funding, $agency);
            $this->em->persist($option);
        }
        
        $this->em->persist($funding);
        $construction->setFunding($funding);
        $this->em->persist($construction);
        $this->em->flush();
        return $funding;
    }

    public function import($data, $agency) 
    {
        foreach($data as $item) {
            $construction =  $this->constructionRepository->findOneByUuid($item->construction);
            $funding =  new Funding(); 
            $funding     
                ->setAgency($agency) 
                ->setConstruction($construction)      
            ;
           
            $this->add($item, $funding);
            $this->em->persist($funding);
          
        }
        $this->em->flush();

    }

    public function validate($uuid)
    {        
        $funding = $this->fundingRepository->findOneByUuid($uuid);
        if ($funding->getEtat() !== Funding::ETAT['VALIDE']) {
            
            $this->checkRequirements(null, null, $funding);
            $funding->setEtat(Funding::ETAT['VALIDE']);

            // FACTURE FINANCEMENT
            $invoice = new InvoiceFunding();
            $invoice
                ->setAgency($funding->getAgency())
                ->setFunding($funding)
                ->setEtat(InvoiceFunding::ETAT['ATTENTE'])
                ->setDate(new \DateTime('now'))
                ->setMontant($funding->getMontantA())
                ->setMontantHt(0)
                ->setMontantTva(0)
                ->setMontantRemise(0)
                ->setLibelle("Facture du financement du chantier ".$funding->getConstruction()->getNom())
            ;
            $this->em->persist($invoice);

            $this->em->persist($funding);
            $this->em->flush();
            return $funding;
        }else {
            throw new ExceptionApi("Cet financemant a été déja validé.", 
            ["msg" => "Cet financemant a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update($data, $funding, $agency)
    {
        $funding = $this->fundingRepository->findOneByUuid($funding);
        if ($funding->getEtat() !== Funding::ETAT['VALIDE']) {
            $this->add($data, $funding);

            //OPTOPNS DE LA FACTURE
            if(!empty($data->options)){
                foreach ($data->options as $item) {
                    $check = $this->optionFundingRepository->findOneByUuid($item->uuid);
                    $option = ($check !== null) ? $check: new OptionFunding();
                    $this->addOptions($item, $option, $funding, $agency);
                }
            }
            $this->em->flush();
            return $funding;
        }else {
            throw new ExceptionApi("Cet financement a été déja validé.", 
            ["msg" => "Cet financement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function delete($funding, $agency)
    {
        if ($funding && $funding->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($funding);
            $this->em->flush();
        } else {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimé cet financement.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cet financement."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
    public function add($data, $funding)
    {
        $funding
            ->setDate(new \DateTime($data->date))
            ->setEtat(Funding::ETAT['INVALIDE'])     
            ->setFinanceur(Funding::FINANCEUR[$data->financeur])     
            ->setMontantA($data->montantA)  
            ->setMontantP($data->montantP)     
            ->setMois(isset($data->mois) ? $data->mois : null)     
            ->setInteret($data->interet)
        ;
        $this->em->persist($funding);
    }

    public function addOptions($item, $options, $funding, $agency)
    {
        
        $options
            ->setAgency($agency)
            ->setFunding($funding)
            ->setPeriode($item->periode)
            ->setCapital($item->capital)
            ->setInteret($item->interet)
            ->setAmortissement(isset($item->ammortissement) && $item->ammortissement ? $item->ammortissement : 0 )
            ->setMensualite($item->mensualite)
            ->setCapitalF($item->valeur)
        ;
        $this->em->persist($options);
    }

    public function checkRequirements($agency, $data, $funding)
    {
        if ($agency && $agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.", 
                ["msg" => "Vous n'avez pas accès à cette ressource."],
            Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($data && !empty($data->options)) {
            foreach ($data->options as $value) {
                if (!$value->periode || $value->interet < 0 || $value->ammortissement < 0 || $value->capital < 0 || $value->mensualite < 0) {
                    throw new ExceptionApi("Les lignes de l'option ne doivent pas etre vide ou inferieur a 0.", 
                    ["msg" => "Les lignes de l'option ne doivent pas etre vide ou inferieur a 0."],
                        Response::HTTP_UNPROCESSABLE_ENTITY);
                }
            }
        }
        if ($funding) {
            $check = $this->quoteRepository->findByMontantQuote($funding);
            if ($check && $check > ($funding->getMontantA() + $funding->getMontantP())) {
                throw new ExceptionApi("Veuillez rafraichir le financemant car il ya des devis non pris en charge.", 
                    ["msg" => "Veuillez rafraichir le financemant car il ya des devis non pris en charge."],
                Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }
    }
}
