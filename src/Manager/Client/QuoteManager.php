<?php

namespace App\Manager\Client;

use App\Entity\Admin\User;
use App\Entity\Client\Product;
use App\Entity\Client\Quote;
use App\Exception\ExceptionApi;
use App\Entity\Client\OptionQuote;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Client\Construction;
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
use App\Repository\Provider\InvoiceCoRepository;
use App\Repository\Trustee\InfrastructureRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class QuoteManager
{
    private $em;
    /** @var User */
    private $user;
    private $fileRepository;
    private $uploaderManager;
    private $quoteRepository;
    private $homeCoRepository;
    private $productRepository;
    private $trusteeRepository;
    private $houseCoRepository;
    private $providerRepository;
    private $optionQuoteRepository;
    private $constructionRepository;
    private $infrastructureRepository;
    private $ligneBudgetaireRepository;
    private $invoiceCoRepository;

    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        QuoteRepository $quoteRepository,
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
        InvoiceCoRepository $invoiceCoRepository,
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->quoteRepository = $quoteRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->productRepository = $productRepository;
        $this->providerRepository = $providerRepository;
        $this->optionQuoteRepository = $optionQuoteRepository;
        $this->constructionRepository = $constructionRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        $this->ligneBudgetaireRepository = $ligneBudgetaireRepository;
        $this->invoiceCoRepository = $invoiceCoRepository;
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
        $provider = isset ($data->provider) ? $this->providerRepository->findOneByUuid($data->provider) : null;
        $trustee = isset ($data->trustee) ? $this->trusteeRepository->findOneByUuid($data->trustee) : null;
        $infrastructure = isset ($data->infrastructure) ? $this->infrastructureRepository->findOneByUuid($data->infrastructure) : null;
        $ligneBudgetaire = isset ($data->ligneBudgetaire) ? $this->ligneBudgetaireRepository->findOneByUuid($data->ligneBudgetaire) : null;

        $houseCo = null;
        $homeCo = null;
        if (isset ($data->copropriete) && isset ($data->copropriete->type)) {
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
        $quote = new Quote();
        $quote
            ->setProvider($provider)
            ->setAgency($agency)
            ->setConstruction($construction)
            ->setLigneBudgetaire($ligneBudgetaire != null ? $ligneBudgetaire : $construction->getNature())
            ->setTrustee($construction != null ? $construction->getTrustee() : $trustee)
            ->setHouseCo($construction != null ? $construction->getHouseCo() : $houseCo)
            ->setHomeCo($construction != null ? $construction->getHomeCo() : $homeCo)
            ->setInfrastructure($construction != null ? $construction->getInfrastructure() : $infrastructure)
        ;
        $this->add($data, $quote);
        $myarr = [];
        $i = 0;
        foreach ($data->options as $item) {
            $j = 0;
            foreach ($data->options as $key) {
                if (($item->produit != null && $key->produit != null) && ($item->produit === $key->produit)) {
                    $j++;
                }
            }
            $myarr[$i] = $j;
            $i++;
        }
        foreach ($myarr as $val) {
            if ($val > 1) {
                throw new ExceptionApi(
                    "Vous ne pouvez pas selectionné le même produit plus deux fois.",
                    ['msg' => "Vous ne pouvez pas selectionné le même produit plus deux fois."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        foreach ($data->options as $item) {
            $option = new OptionQuote();
            $this->addOptions($item, $option, $quote, $agency);
            $this->em->persist($option);
        }
        $this->em->persist($quote);
        $this->em->flush();
        return $quote;
    }

    public function validate($uuid)
    {
        $quote = $this->quoteRepository->findOneByUuid($uuid);
        if ($quote->getEtat() !== Quote::ETAT['VALIDE']) {
            $quote
                ->setEtat(Quote::ETAT['VALIDE'])
                ->setDateValid(new \DateTime());
            $this->em->persist($quote);
            if ($quote->getIsBon()) {
                $this->addInvoiceCo($quote);
            } elseif (!$quote->getIsBon() && $quote->getType() == Quote::TYPE['FOURNITURE'] ) {
                $this->addBon($quote);
            } elseif (!$quote->getIsBon() && $quote->getType() != Quote::TYPE['FOURNITURE'] && count($quote->getOptions()) ) {
                $this->addBon($quote);
            } elseif (!$quote->getIsBon() && $quote->getType() != Quote::TYPE['FOURNITURE'] ) {
                $this->addInvoiceCo($quote);
            }
            $this->em->flush();
            return $quote;
        } else {
            throw new ExceptionApi(
                "Cet devis a été déja validé.",
                ["msg" => "Cet devis a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function update($data, $quote, $agency)
    {
        $quote = $this->quoteRepository->findOneByUuid($quote);
        $folderUuid = $quote->getFolder() ? $quote->getFolder()->getUuid() : null;
        if ($quote->getEtat() !== Quote::ETAT['VALIDE']) {
            $this->add($data, $quote);

            foreach ($quote->getOptions() as $key => $value) {
                $uuidO[] = !empty ($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
                if ($uuidO !== null) {
                    if (!in_array($value->getUuid(), $uuidO)) {
                        $this->em->remove($value);
                    }
                } else {
                    $this->em->remove($value);
                }
            }

            //OPTOPNS DU DEVIS
            if (!empty ($data->options)) {
                foreach ($data->options as $item) {
                    $check = $this->optionQuoteRepository->findOneByUuid($item->uuid);
                    $option = ($check !== null) ? $check : new OptionQuote();
                    $this->addOptions($item, $option, $quote, $agency);
                }
            }
            $this->upload($data, $quote);
            if (count($data->folders) > 0) {
                foreach ($data->folders as $item) {
                    $file = $this->fileRepository->findOneByUuid($item->uuid);
                    $this->uploaderManager->deleteFile($item->path);
                    $this->em->remove($file);
                }
            } else {
                if ($folderUuid) {
                    $this->deleteFolder($quote, $data, $folderUuid);
                } else {
                    if (isset ($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                        $quote->setFolderUuid($data->folderUuid);
                    }
                }
            }
            $this->em->persist($quote);
            $this->em->flush();
            return $quote;
        } else {
            throw new ExceptionApi(
                "Cet devis a été déja validé.",
                ["msg" => "Cet devis a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function delete($quote, $agency)
    {
        if ($quote && $quote->getAgency()->getUuid() === $agency->getUuid()) {
          $invoiceCo =  $this->invoiceCoRepository->findOneByQuote($quote);
            if ($invoiceCo) {
                $invoiceCo->setQuote(null);
            }
            $this->em->remove($quote);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                "Vous n'etes pas autorisé a supprimé cet devis.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cet devis."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function add($data, $quote)
    {
        $quote
            ->setLibelle($data->libelle)
            ->setIsBon($data->isBon)
            ->setDate(new \DateTime($data->date))
            ->setEcheance(new \DateTime($data->echeance))
            ->setEtat(Quote::ETAT['INVALIDE'])
            ->setType(Quote::TYPE[$data->type])
            ->setPrestation($data->type ? $data->prestation : 0)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setFolderUuid(isset ($data->folderUuid) ? $data->folderUuid : null)
            ->setMontantRemise($data->montantRemise)
        ;
        $this->em->persist($quote);
    }

    public function addInvoiceCo(Quote $quote)
    {
        $invoiceCo = new InvoiceCo();

        $invoiceCo
            ->setLibelle($quote->getLibelle())
            ->setDate(new \DateTime())
            ->setEcheance($quote->getEcheance())
            ->setEtat(Quote::ETAT['INVALIDE'])
            ->setType(Quote::TYPE[$quote->getType()])
            ->setMontant($quote->getMontant())
            ->setMontantHt($quote->getMontantHt())
            ->setMontantTva($quote->getMontantTva())
            ->setMontantRemise($quote->getMontantRemise())
            ->setQuote($quote)
            ->setProvider($quote->getProvider())
            ->setAgency($quote->getAgency())
            ->setTrustee($quote->getTrustee())
            ->setHouse($quote->getHouseCo())
            ->setHome($quote->getHomeCo())
            ->setConstruction($quote->getConstruction())
            ->setLigneBudgetaire($quote->getLigneBudgetaire())
            ->setInfrastructure($quote->getInfrastructure())
        ;
        $this->em->persist($invoiceCo);
        foreach ($quote->getOptions() as $item) {
            $option = new OptionInvoiceCo();
            $product = null;
            if ($item->getProduct()) {
                $product = $this->productRepository->findOneByUuid($item->getProduct()->getUuid());
            }
            $option
                ->setLibelle($product == null ? $item->getLibelle() : $product->getLibelle())
                ->setAgency($quote->getAgency())
                ->setInvoice($invoiceCo)
                ->setProduct($product)
                ->setQte($item->getQte())
                ->setTva($item->getTva())
                ->setRemise($item->getRemise())
                ->setPrix($item->getPrix())
                ->setTotal($item->getTotal());
            $this->em->persist($option);
        }
    }

    public function addBon(Quote $quote)
    {
        $bon = new Quote();

        $bon
            ->setLibelle($quote->getLibelle())
            ->setDate(new \DateTime())
            ->setEcheance($quote->getEcheance())
            ->setEtat(Quote::ETAT['INVALIDE'])
            ->setType(Quote::TYPE[$quote->getType()])
            ->setMontant($quote->getMontant())
            ->setMontantHt($quote->getMontantHt())
            ->setMontantTva($quote->getMontantTva())
            ->setMontantRemise($quote->getMontantRemise())
            ->setProvider($quote->getProvider())
            ->setAgency($quote->getAgency())
            ->setTrustee($quote->getTrustee())
            ->setHouseCo($quote->getHouseCo())
            ->setHomeCo($quote->getHomeCo())
            ->setIsBon(true)
            ->setConstruction($quote->getConstruction())
            ->setLigneBudgetaire($quote->getLigneBudgetaire())
            ->setInfrastructure($quote->getInfrastructure())
        ;
        $this->em->persist($bon);
        foreach ($quote->getOptions() as $item) {
            $option = new OptionQuote();
            $product = null;
            if ($item->getProduct()) {
                $product = $this->productRepository->findOneByUuid($item->getProduct()->getUuid());
            }
            $option
                ->setLibelle($product == null ? $item->getLibelle() : $product->getLibelle())
                ->setAgency($quote->getAgency())
                ->setQuote($bon)
                ->setProduct($product)
                ->setQte($item->getQte())
                ->setTva($item->getTva())
                ->setRemise($item->getRemise())
                ->setPrix($item->getPrix())
                ->setTotal($item->getTotal());
            $this->em->persist($option);
        }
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
    public function deleteFolder(Quote $quote, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $quote->setFolder(null);
        } else {
            $quote->setFolderUuid($folderUuid);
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