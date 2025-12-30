<?php

namespace App\Manager\Provider;

use App\Entity\Accounting\Operation;
use App\Entity\Admin\User;
use App\Entity\Provider\InvoicePayment;
use App\Exception\ExceptionApi;
use App\Entity\Provider\InvoiceCo;
use App\Entity\Provider\OptionInvoiceCo;
use App\Manager\Extra\UploaderManager;
use App\Repository\Budget\OptionBudgetRepository;
use App\Repository\Client\TreasuryRepository;
use App\Repository\Extra\FileRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\ProductRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Client\ProviderRepository;
use App\Repository\Trustee\HouseCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Provider\InvoiceCoRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ConstructionRepository;
use App\Repository\Budget\LoadCategoryRepository;
use App\Repository\Trustee\InfrastructureRepository;
use App\Repository\Provider\OptionInvoiceCoRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Repository\Client\QuoteRepository;


class InvoiceCoManager
{
    private $em;
    /** @var User */
    private $user;

    private $fileRepository;
    private $uploaderManager;
    private $optionBudgetRepository;
    private $invoiceCoRepository;
    private $homeCoRepository;
    private $productRepository;
    private $trusteeRepository;
    private $houseCoRepository;
    private $providerRepository;
    private $treasuryRepository;
    private $optionInvoiceCoRepository;
    private $constructionRepository;
    private $infrastructureRepository;
    public function __construct(
        EntityManagerInterface $em,
        FileRepository $fileRepository,
        UploaderManager $uploaderManager,
        OptionBudgetRepository $optionBudgetRepository,
        InvoiceCoRepository $invoiceCoRepository,
        HomeCoRepository $homeCoRepository,
        TokenStorageInterface $tokenStorage,
        ProductRepository $productRepository,
        HouseCoRepository $houseCoRepository,
        TrusteeRepository $trusteeRepository,
        ProviderRepository $providerRepository,
        TreasuryRepository $treasuryRepository,
        OptionInvoiceCoRepository $optionInvoiceCoRepository,
        ConstructionRepository $constructionRepository,
        InfrastructureRepository $infrastructureRepository,
        
    ) {
        $this->em = $em;
        $this->fileRepository = $fileRepository;
        $this->uploaderManager = $uploaderManager;
        $this->optionBudgetRepository = $optionBudgetRepository;
        $this->homeCoRepository = $homeCoRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->houseCoRepository = $houseCoRepository;
        $this->productRepository = $productRepository;
        $this->providerRepository = $providerRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->invoiceCoRepository = $invoiceCoRepository;
        $this->constructionRepository = $constructionRepository;
        $this->optionInvoiceCoRepository = $optionInvoiceCoRepository;
        $this->infrastructureRepository = $infrastructureRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, $agency)
    {
        $construction =  $this->constructionRepository->findOneByUuid($data->construction);
        $provider =  $this->providerRepository->findOneByUuid($data->provider);
        $trustee = $this->trusteeRepository->findOneByUuid($data->trustee);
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
        $infrastructure = $this->infrastructureRepository->findOneByUuid($data->infrastructure);
        $typeLoad = $this->optionBudgetRepository->findOneByUuid($data->ligneBudgetaire);

        $this->checkRequirements($agency, $data);
        $invoiceCo =  new InvoiceCo();
        $invoiceCo
            ->setProvider($provider)
            ->setAgency($agency)
            ->setLigneBudgetaire($typeLoad != null ? $typeLoad : $construction->getNature())
            ->setConstruction($construction)
            ->setTrustee($construction != null ? $construction->getTrustee() : $trustee)
            ->setHouse($construction != null ? $construction->getHouseCo() : $houseCo)
            ->setHome($construction != null ? $construction->getHomeCo() : $homeCo)
            ->setInfrastructure($construction != null ? $construction->getInfrastructure() : $infrastructure);
        $this->add($data, $invoiceCo);
        if (isset($data->isPaid) && $data->isPaid === "OUI") {
            $this->addPayment($data, $invoiceCo);
        }
        $myarr = [];
        $i = 0;
        foreach ($data->options as $item) {
            $j = 0;
            foreach ($data->options as $key) {
                if (($item->produit != null &&  $key->produit != null) && ($item->produit === $key->produit)) {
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
            $option = new OptionInvoiceCo();
            $this->addOptions($item, $option, $invoiceCo, $agency);
            $this->em->persist($option);
        }

        $this->em->persist($invoiceCo);
        $this->upload($data, $invoiceCo);
        $this->em->flush();
        return $invoiceCo;
    }

    public function validate($uuid)
    {
        $invoiceCo = $this->invoiceCoRepository->findOneByUuid($uuid);
        if ($invoiceCo->getEtat() !== InvoiceCo::ETAT['VALIDE']) {
            $invoiceCo
                ->setEtat(InvoiceCo::ETAT['VALIDE'])
                ->setDateValid(new \DateTime());
            $this->em->persist($invoiceCo);
            $this->em->flush();
            return $invoiceCo;
        } else {
            throw new ExceptionApi(
                "Cette facture a été déja validé.",
                ["msg" => "Cette facture a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function update($data, $invoiceCo, $agency)
    {
        $invoiceCo = $this->invoiceCoRepository->findOneByUuid($invoiceCo);
        $folderUuid = $invoiceCo->getFolder() ? $invoiceCo->getFolder()->getUuid() : null;
        if ($invoiceCo->getEtat() !== InvoiceCo::ETAT['VALIDE']) {
            $this->add($data, $invoiceCo);

            foreach ($invoiceCo->getOptions() as $key => $value) {
                $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
                if ($uuidO !== null) {
                    if (!in_array($value->getUuid(), $uuidO)) {
                        $this->em->remove($value);
                    }
                } else {
                    $this->em->remove($value);
                }
            }

            //OPTOPNS DE LA FACTURE
            if (!empty($data->options)) {
                foreach ($data->options as $item) {
                    $check = $this->optionInvoiceCoRepository->findOneByUuid($item->uuid);
                    $option = ($check !== null) ? $check : new OptionInvoiceCo();
                    $this->addOptions($item, $option, $invoiceCo, $agency);
                }
            }
            $this->upload($data, $invoiceCo);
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
            $this->em->flush();
            $this->em->persist($invoiceCo);
            return $invoiceCo;
        } else {
            throw new ExceptionApi(
                "Cette facture a été déja validé.",
                ["msg" => "Cette facture a été déja validé."],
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
                "Vous n'etes pas autorisé a supprimé cette facture.",
                ['msg' => "Vous n'etes pas autorisé a supprimé cette facture."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function add($data, $invoiceCo)
    {
        $invoiceCo
            ->setLibelle($data->libelle)
            ->setNumero($data->numero)
            ->setDate(new \DateTime($data->date))
            ->setEcheance(new \DateTime($data->echeance))
            ->setEtat(InvoiceCo::ETAT['INVALIDE'])
            ->setType(InvoiceCo::TYPE[$data->type])
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantTva($data->montantTva)
            ->setFolderUuid(isset($data->folderUuid) ? $data->folderUuid : null)
            ->setMontantRemise($data->montantRemise);

        $this->em->persist($invoiceCo);
    }

    public function addPayment($data, $invoiceCo)
    {
        $treasury = $this->treasuryRepository->findOneByUuid($data->treasuryPaiement);
        $invoicePayment = new InvoicePayment();
        $invoicePayment
            ->setAgency($invoiceCo->getAgency())
            ->setInvoice($invoiceCo)
            ->setProvider($invoiceCo->getProvider())
            ->setTreasury($treasury);
        $invoicePayment
            ->setMode(InvoicePayment::MODE[$data->modePaiement])
            ->setMontant($data->montantPaiement)
            ->setDate(new \DateTime($data->datePaiement))
            ->setEffectue(InvoicePayment::EFFECTUE[$data->effectuePaiement]);

        if (isset($data->tiersPaiement) && $data->tiersPaiement !== null) {
            $invoicePayment->setTiers($data->tiersPaiement);
        }

        if (isset($data->sourcePaiement) && $data->sourcePaiement !== null) {
            $invoicePayment->setSource($data->sourcePaiement);
        }

        if (isset($data->numeroPaiement) && $data->numeroPaiement !== null) {
            $invoicePayment->setNumero($data->numeroPaiement);
        }
        $invoiceCo->setEtat(InvoiceCo::ETAT['VALIDE']);
        $this->createAccountingOperation($invoicePayment, $invoicePayment->getAgency());
        $this->em->persist($invoiceCo);
        $this->em->persist($invoicePayment);
    }

    public function addOptions($item, $options, $invoice, $agency)
    {
        $product = $this->productRepository->findOneByUuid($item->produit);
        $options
            ->setAgency($agency)
            ->setInvoice($invoice)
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
        if (isset($data->files) && $data->files) {
            foreach ($data->files as $item) {
                $this->uploaderManager->create($item, $entity);
            }
        }
    }

    /**
     * Supprimer une fichier
     * @param InvoiceCo $qutoe
     * @param object $data
     * @param string $folderUuid
     * @return void
     */
    public function deleteFolder(InvoiceCo $invoiceCo, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $invoiceCo->setFolder(null);
        } else {
            $invoiceCo->setFolderUuid($folderUuid);
        }
    }

    public function createAccountingOperation($invoicePayment, $agency)
    {
        $provider = $invoicePayment->getProvider();
        $treasury = $invoicePayment->getTreasury();

        $creditedAccount = $provider->getAccount() ? $provider->getAccount() : null;
        $auxiliaryC = $provider->getAuxiliary() ? $provider->getAuxiliary() : null;
        $debitedAccount = $treasury->getAccount() ? $treasury->getAccount() : null;
        $auxiliaryD = $treasury->getAuxiliary() ? $treasury->getAuxiliary() : null;

        $log = $invoicePayment->getLog();

        // if ($creditedAccount && $debitedAccount && $log) {
        $operationC = new Operation();
        $operationD = new Operation();
        $operationC
            ->setCreditedAccount($creditedAccount)
            ->setCreditedAmount($invoicePayment->getMontant())
            ->setLog($log)
            ->setDateOp($invoicePayment->getDate())
            ->setLibelle($invoicePayment->getInvoice()->getLibelle())
            ->setMode($invoicePayment->getMode())
            ->setAuxiliaryC($auxiliaryC)
            ->setAgency($agency);
        $operationD
            ->setDebitedAccount($debitedAccount)
            ->setDebitedAmount($invoicePayment->getMontant())
            ->setLog($log)
            ->setDateOp($invoicePayment->getDate())
            ->setLibelle($invoicePayment->getInvoice()->getLibelle())
            ->setMode($invoicePayment->getMode())
            ->setAuxiliaryD($auxiliaryD)
            ->setAgency($agency);

        $this->em->persist($operationC);
        $this->em->persist($operationD);
        // }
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
        if (!empty($data->options)) {
            foreach ($data->options as $value) {
                if ($value->prix <= 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                    throw new ExceptionApi(
                        "Vous devez obligatoirement définir des libellés et des montants pour vos options de facture.",
                        ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de facture."],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }
            }
        }
    }
}
