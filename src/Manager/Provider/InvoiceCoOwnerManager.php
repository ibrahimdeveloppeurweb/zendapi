<?php

namespace App\Manager\Provider;

use App\Entity\Admin\User;
use App\Entity\Client\Product;
use App\Entity\Client\Quote;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionQuote;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Client\Construction;
use App\Entity\Client\OptionQuoteOwner;
use App\Entity\Client\QuoteOwner;
use App\Entity\Client\QuoteProvider;
use App\Entity\Provider\InvoiceCoOwner;
use App\Manager\Extra\UploaderManager;
use App\Entity\Provider\OptionInvoiceCo;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\QuoteRepository;
use App\Repository\Client\ProductRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Budget\OptionBudgetRepository;
use App\Repository\Client\ProviderRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionQuoteRepository;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Client\QuoteOwnerRepository;
use App\Repository\Client\QuoteProviderRepository;
use App\Repository\Provider\InvoiceCoOwnerRepository;
use App\Repository\Trustee\InfrastructureRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class InvoiceCoOwnerManager
{
    private $em;
    /** @var User */
    private $user;
    private $fileRepository;
    private $uploaderManager;
    private $invoiceCoOwnerRepository;
    private $homeCoRepository;
    private $productRepository;
    private $trusteeRepository;
    private $houseCoRepository;
    private $providerRepository;
    private $optionQuoteRepository;
    private $constructionRepository;
    private $infrastructureRepository;
    private $ligneBudgetaireRepository;
    private $quoteProviderRepository;

    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        InvoiceCoOwnerRepository $invoiceCoOwnerRepository,
        HomeCoRepository $homeCoRepository,
        TokenStorageInterface $tokenStorage,
        ProductRepository $productRepository,
        HouseCoRepository $houseCoRepository,
        TrusteeRepository $trusteeRepository,
        ProviderRepository $providerRepository,
        OptionQuoteRepository $optionQuoteRepository,
        ConstructionRepository $constructionRepository,
        OptionBudgetRepository $ligneBudgetaireRepository,
        InfrastructureRepository $infrastructureRepository,
        QuoteProviderRepository $quoteProviderRepository
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->invoiceCoOwnerRepository = $invoiceCoOwnerRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->productRepository = $productRepository;
        $this->providerRepository = $providerRepository;
        $this->optionQuoteRepository = $optionQuoteRepository;
        $this->constructionRepository = $constructionRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        $this->ligneBudgetaireRepository = $ligneBudgetaireRepository;
        $this->quoteProviderRepository = $quoteProviderRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

  public function create($data, $agency)
    {
        /**
         * @var Construction
         */
        $construction = $this->constructionRepository->findOneByUuid($data->construction);
        $trustee = isset($data->trustee) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
        $infrastructure = isset($data->infrastructure) ? $this->infrastructureRepository->findOneByUuid($data->infrastructure) : null;
        $ligneBudgetaire = isset($data->ligneBudgetaire) ? $this->ligneBudgetaireRepository->findOneByUuid($data->ligneBudgetaire) : null;

        $houseCo = null;
        $homeCo = null;
        if (isset($data->copropriete) && isset($data->copropriete->type)) {
            if ($data->copropriete->type === 'VERTICAL') {
                $houseCo = $this->houseCoRepository->findOneByUuid($data->copropriete->uuid);
            } else {
                $homeCo = $this->homeCoRepository->findOneByUuid($data->copropriete->uuid);
                if ($data->copropriete->houseCo) {
                    $houseCo = $this->houseCoRepository->findOneByUuid($data->copropriete->houseCo->uuid);
                }
            }
        }
        $this->checkRequirements($agency, $data);
        $invoiceCoOwner = new InvoiceCoOwner();
        $invoiceCoOwner
            ->setAgency($agency)
            ->setConstruction($construction)
            ->setTrustee($construction != null ? $construction->getTrustee() : $trustee)
             ->setHouse($construction != null ? $construction->getHouse() : null)
            ->setHouseCo($construction != null ? $construction->getHouseCo() : $houseCo)
            ->setHome($construction != null ? $construction->getHomeCo() : $homeCo)
            ->setInfrastructure($construction != null ? $construction->getInfrastructure() : $infrastructure)
        ;
        
    
        $this->add($data, $invoiceCoOwner);
        // Traiter les prestataires et leurs options
        foreach ($data->quotesPrestataires as $prestataireData) {
                 $quoteProvider = new QuoteProvider();
                $this->addQuoteProvider($prestataireData, $invoiceCoOwner, $quoteProvider, $agency);
            }

        $this->em->persist($invoiceCoOwner);
        $this->em->flush();
        
        return $invoiceCoOwner;
    }

    public function validate($uuid)
    {
        $invoiceCoOwner = $this->invoiceCoOwnerRepository->findOneByUuid($uuid);
        if ($invoiceCoOwner->getEtat() !== QuoteOwner::ETAT['VALIDE']) {
            $invoiceCoOwner
                ->setEtat(QuoteOwner::ETAT['VALIDE'])
                ->setDateValid(new \DateTime());
            $this->em->persist($invoiceCoOwner);
         
         
            $this->em->flush();
            return $invoiceCoOwner;
        } else {
            throw new ExceptionApi(
                "Cet devis a été déja validé.",
                ["msg" => "Cet devis a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function update($data, $uuid, $agency)
    {
        $invoiceCo = $this->invoiceCoOwnerRepository->findOneByUuid($uuid);
        $folderUuid = $invoiceCo->getFolder() ? $invoiceCo->getFolder()->getUuid() : null;
        
        if ($invoiceCo->getEtat() !== QuoteOwner::ETAT['VALIDE']) {
        
            // Gestion de la suppression des prestataires et options
            $prestataireUuids = [];
            
            // D'abord, collecter tous les UUID des prestataires depuis les données
            if (!empty($data->quotesPrestataires)) {
                foreach ($data->quotesPrestataires as $key => $prestataireData) {
                    if (!empty($prestataireData->uuid)) {
                        $prestataireUuids[] = $prestataireData->uuid;
                    }
                }
            }
            
            // Parcourir les prestataires existants et supprimer ceux absents des données
            foreach ($invoiceCo->getQuoteProviders() as $prestataire) {
                $prestataireUuid = $prestataire->getUuid();
               
                // Si le prestataire n'est pas dans les nouvelles données, le supprimer
                if (!in_array($prestataireUuid, $prestataireUuids)) {
                   
                    // Supprimer d'abord toutes ses options
                    foreach ($prestataire->getOptions() as $option) {
                      
                        $this->em->remove($option);
                    }
                    $this->em->remove($prestataire);
                } else {
                    // Le prestataire existe toujours, gérer ses options
                    $optionUuids = [];
                    
                    // Trouver les données correspondantes pour ce prestataire
                    foreach ($data->quotesPrestataires as $prestataireData) {
                        if ($prestataireData->uuid === $prestataireUuid && !empty($prestataireData->options)) {
                            foreach ($prestataireData->options as $optionData) {
                                if (!empty($optionData->uuid)) {
                                    $optionUuids[] = $optionData->uuid;
                                }
                            }
                            break;
                        }
                    }
                    
                    // Supprimer les options absentes des nouvelles données
                    foreach ($prestataire->getOptions() as $option) {
                       $this->em->remove($option);
                    }
                }
            }
            
               
            
            // Flush les suppressions avant d'ajouter de nouveaux éléments
            $this->em->flush();
        
            $this->add($data, $invoiceCo);
            
            // Gestion des prestataires (création et mise à jour)
            if (!empty($data->quotesPrestataires)) {
                foreach ($data->quotesPrestataires as $prestataireData) {
                    $check = $this->quoteProviderRepository->findOneByUuid($prestataireData->uuid);
                    $quoteProvider = ($check !== null) ? $check : new QuoteProvider();
                    $this->addQuoteProvider($prestataireData, $invoiceCo, $quoteProvider, $agency);
                }
            }
            
            $this->upload($data, $invoiceCo);
            
            // Gestion des dossiers/fichiers
            if (count($data->folders) > 0) {
                foreach ($data->folders as $item) {
                    $file = $this->fileRepository->findOneByUuid($item->uuid);
                    $this->uploaderManager->deleteFile($item->path);
                    $this->em->remove($file);
                }
            } else {
                if ($folderUuid) {
                    $this->deleteFolder($invoiceCo, $data, $folderUuid);
                } else {
                    if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                        $invoiceCo->setFolderUuid($data->folderUuid);
                    }
                }
            }
            
            $this->em->persist($invoiceCo);
            $this->em->flush();
            return $invoiceCo;
        } else {
            throw new ExceptionApi(
                "Ce devis a déjà été validé.",
                ["msg" => "Ce devis a déjà été validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function delete($invoiceCo, $agency)
    {
        if ($invoiceCo && $invoiceCo->getAgency()->getUuid() === $agency->getUuid()) {
            $this->em->remove($invoiceCo);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                "Vous n'etes pas autorisé a supprimé cet devis.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cet devis."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

     public function add($data, InvoiceCoOwner $invoiceCo)
    {
        $invoiceCo
            ->setLibelle($data->libelle)
            ->setEtat(InvoiceCoOwner::ETAT['INVALIDE'])
            ->setNumero($data->numero)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setMontantRemise($data->montantRemise)
            ->setFolderUuid(isset ($data->folderUuid) ? $data->folderUuid : null)
           
        ;
        $this->em->persist($invoiceCo);
    }

    private function addQuoteProvider($prestataireData, InvoiceCoOwner $invoiceCo ,QuoteProvider $quoteProvider ,$agency): void
    {
               
                
                // Récupérer le provider si spécifié
                $provider = null;
                if (isset($prestataireData->providerUuid)) {
                    $provider = $this->providerRepository->findOneByUuid($prestataireData->providerUuid);
                }
               
                $quoteProvider
                        ->setInvoiceCoOwner($invoiceCo)
                        ->setProvider($provider)
                        ->setLibelle($prestataireData->libelle)
                        ->setDate(new \DateTime($prestataireData->date))
                        ->setEcheance(new \DateTime($prestataireData->echeance))
                        ->setType(InvoiceCoOwner::TYPE[$prestataireData->type])
                        // ->setPrestation($prestataireData->type ? $prestataireData->prestation : 0)
                        ->setMontant($prestataireData->montant)
                        ->setMontantHt($prestataireData->montantHt)
                        ->setMontantTva($prestataireData->montantTva)
                ;

                // Vérifier les doublons de produits pour ce prestataire
                if (isset($prestataireData->options) && is_array($prestataireData->options)) {
                    // Ajouter les options de ce prestataire
                    foreach ($prestataireData->options as $optionData) {
                        $option = new OptionQuoteOwner();
                        $this->addOption($optionData, $option,$invoiceCo, $quoteProvider, $agency);
                        $this->em->persist($option);
                    }
                }
                $invoiceCo->addQuoteProvider($quoteProvider);
                $this->em->persist($quoteProvider);
    }

     /**
     * Ajouter une option à un QuoteProvider
     */
    private function addOption($optionData, OptionQuoteOwner $option, InvoiceCoOwner $invoiceCoOwner, QuoteProvider $quoteProvider, $agency): void
    {
        $product = null;
        if (isset($optionData->produit) && $optionData->produit != null) {
            $product = $this->productRepository->findOneByUuid($optionData->produit);
        }

        $option
            ->setAgency($agency)
            ->setQuoteProvider($quoteProvider)
            ->setProduct($product)
            ->setInvoiceCoOwner($invoiceCoOwner)
            ->setPrix($optionData->prix ?? 0)
            ->setPrixMajore($optionData->prixMajore ?? 0)
            ->setQte($optionData->qte ?? 1)
            ->setTva($optionData->tva ?? 0)
            ->setRemise($optionData->remise ?? 0)
            ->setTotal($optionData->total ?? 0)
        ;

       

        $quoteProvider->addOption($option);
    }

 

  
    public function addOptions($item, $options, $quote, $agency)
    {
        $product = $this->productRepository->findOneByUuid($item->produit) ?? new Product();
        $product
            ->setAgency($agency)
            ->setLibelle($item->libelle)
            ->setPrix($item->prix)
            ->setUnite("")
        ;
        $this->em->persist($product);
        $options
            ->setAgency($agency)
            ->setQuote($quote)
            ->setProduct($product)
            ->setLibelle($item->libelle)
            ->setQte($item->qte)
            ->setTva($item->tva)
            ->setRemise($item->remise)
            ->setPrix($item->prix)
            ->setTotal($item->total);
        $this->em->persist($options);
    }

    /**
     * Upload d'image et de fichiers
     * @param object $data
     * @param mixed $entity
     * @return void
     */
    public function upload(object $data, $entity)
    {
        if (isset ($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Supprimer une fichier
     * @param Quote $qutoe
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(InvoiceCoOwner $invoiceCo, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $invoiceCo->setFolder(null);
        } else {
            $invoiceCo->setFolderUuid($folderUuid);
        }
    }

    public function checkRequirements($agency, $data)
    {
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ["msg" => "Vous n'avez pas accès à cette ressource."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!empty ($data->options)) {
            foreach ($data->options as $value) {
                if ($value->prix <= 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des libellés et des montants pour vos options de devis.",
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de devis."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }
}