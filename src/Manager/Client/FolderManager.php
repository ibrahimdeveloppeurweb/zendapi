<?php

namespace App\Manager\Client;

use App\Sms\CustomerSms;
use App\Entity\Client\Lot;
use App\Entity\Client\Home;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Exception\ExceptionApi;
use App\Entity\Client\Customer;
use App\Mailing\CustomerMailing;
use App\Entity\Client\OptionHouse;
use App\Entity\Client\OptionFolder;
use App\Entity\Client\AdvanceFolder;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\EcheanceFolder;
use App\Manager\Extra\UploaderManager;
use App\Manager\Client\ContraintManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\LotRepository;
use App\Repository\Extra\FileRepository;
use App\Repository\Client\HomeRepository;
use App\Entity\Client\OptionInvoiceFolder;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionHouseRepository;
use App\Repository\Client\OptionFolderRepository;
use App\Repository\Client\AdvanceFolderRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\EcheanceFolderRepository;

class FolderManager
{
    private $em;
    private $type;
    private $customerSms;
    private $lotRepository;
    private $homeRepository;
    private $userRepository;
    private $fileRepository;
    private $houseRepository;
    private $uploaderManager;
    private $customerMailing;
    private $contraintManager;
    private $customerRepository;
    private $optionHouseRepository;
    private $optionFolderRepository;
    private $advanceFolderRepository;
    private $folderCustomerRepository;
    private $echeanceFolderRepository;
    public function __construct(
        TypeVariable $type,
        CustomerSms $customerSms,
        EntityManagerInterface $em,
        LotRepository $lotRepository,
        UserRepository $userRepository,
        FileRepository $fileRepository,
        HomeRepository $homeRepository,
        HouseRepository $houseRepository,
        CustomerMailing $customerMailing,
        UploaderManager $uploaderManager,
        ContraintManager $contraintManager,
        CustomerRepository $customerRepository,
        OptionHouseRepository $optionHouseRepository,
        OptionFolderRepository $optionFolderRepository,
        AdvanceFolderRepository $advanceFolderRepository,
        FolderCustomerRepository $folderCustomerRepository,
        EcheanceFolderRepository $echeanceFolderRepository
    ) {
        $this->em = $em;
        $this->type = $type;
        $this->customerSms = $customerSms;
        $this->lotRepository = $lotRepository;
        $this->fileRepository = $fileRepository;
        $this->userRepository = $userRepository;
        $this->homeRepository = $homeRepository;
        $this->houseRepository = $houseRepository;
        $this->customerMailing = $customerMailing;
        $this->uploaderManager = $uploaderManager;
        $this->contraintManager = $contraintManager;
        $this->customerRepository = $customerRepository;
        $this->optionHouseRepository = $optionHouseRepository;
        $this->optionFolderRepository = $optionFolderRepository;
        $this->advanceFolderRepository = $advanceFolderRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
        $this->echeanceFolderRepository = $echeanceFolderRepository;
    }

    /**
     * Ajouter un dossier
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return FolderCustomer
     */
    public function create(object $data, Agency $agency): FolderCustomer
    {
        $this->checkRequirements($data, $agency);
        $folder = new FolderCustomer();
        $folder->setFolderUuid($data->folderUuid);
        $folder = $this->addFolder($data, $folder, $agency);
        $this->em->persist($folder);

        foreach ($data->optionHouses as $item) {
            $house = $this->houseCheck($data->motif, $item->house);
            if ($data->motif === 'PROPRIETAIRE' && count($data->optionHouses) > 1) {
                foreach ($data->optionHouses as $val) {
                    $houseV = $this->houseCheck($data->motif, $item->house);
                    if ($house->getOwner() !== $houseV->getOwner()) {
                        throw new ExceptionApi(
                            "Les biens selectionné n'appartiennent pas au meme propriétaire.",
                            ["msg" => "Les biens selectionné n'appartiennent pas au meme propriétaire."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
            }

            $optionH = new OptionHouse();
            $this->addHouseFolder($optionH, $house, $item, $data->motif, $folder, $agency);

            $house->setEtat(House::ETAT['RESERVE']);
            $this->em->persist($house);
        }

        foreach ($data->optionFolders as $item) {
            $optionF = new OptionFolder();
            $this->addOptionFolder($optionF, $item, $folder, $agency);
        }

        foreach ($data->echeanceFolders as $item) {
            $echeance = new EcheanceFolder();
            $this->addEcheanceFolder($echeance, $item, $folder, $agency);
        }

        foreach ($data->avanceFolders as $item) {
            $avance = new AdvanceFolder();
            $this->addAvanceFolder($avance, $item, $folder, $agency);
        }
        $this->em->flush();
        return $folder;
    }

    /**
     * Modifier un dossier
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return FolderCustomer
     */
    public function update(object $data, string $uuid, Agency $agency): FolderCustomer
    {
        $folder = $this->folderCustomerRepository->findOneByUuid($uuid);
        if (!$folder) {
            throw new ExceptionApi(
                "Ce client n'existe pas.",
                ["msg" => "Ce client n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $folderUuid = $folder->getFolder() ? $folder->getFolder()->getUuid() : null;
        $folder = $this->addFolder($data, $folder, $agency);
        $this->em->persist($folder);
        foreach ($folder->getOptions() as $key => $value) {
            $uuidO[] = !empty($data->optionFolders[$key]->uuid) ? $data->optionFolders[$key]->uuid : null;
            if ($uuidO !== null) {
                if (!in_array($value->getUuid(), $uuidO)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        foreach ($folder->getEcheances() as $key => $value) {
            $uuidE[] = !empty($data->echeanceFolders[$key]->uuid) ? $data->echeanceFolders[$key]->uuid : null;
            if ($uuidE !== null) {
                if (!in_array($value->getUuid(), $uuidE)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        //OPTIONS DU BIEN DU DOSSIER
        if (!empty($data->optionHouses)) {
            foreach ($data->optionHouses as $item) {
                $house = $this->houseCheck($data->motif, $item->house);
                $optionH = $this->optionHouseRepository->findOneByUuid($item->uuid);
                $this->addHouseFolder($optionH, $house, $item, $data->motif, $folder, $agency);
            }
        }

        //OPTIONS DU DOSSIER
        if (!empty($data->optionFolders)) {
            foreach ($data->optionFolders as $item) {
                $check = $this->optionFolderRepository->findOneByUuid($item->uuid);
                $optionF = ($check !== null) ? $check : new OptionFolder();
                $this->addOptionFolder($optionF, $item, $folder, $agency);
            }
        }

        //OPTIONS ECHEANCE DU DOSSIER
        if (!empty($data->echeanceFolders)) {
            foreach ($data->echeanceFolders as $item) {
                $check = $this->echeanceFolderRepository->findOneByUuid($item->uuid);
                $echeance = ($check !== null) ? $check : new EcheanceFolder();
                $this->addEcheanceFolder($echeance, $item, $folder, $agency);
            }
        }

        //OPTIONS AVANCE DU DOSSIER
        if (!empty($data->avanceFolders)) {
            foreach ($data->avanceFolders as $item) {
                $check = $this->advanceFolderRepository->findOneByUuid($item->uuid);
                $avance = ($check !== null) ? $check : new AdvanceFolder();
                $this->addAvanceFolder($avance, $item, $folder, $agency);
            }
        }

        if (count($data->folders) > 0) {
            // supprimer des fichiers dans le dossier du client
            foreach ($data->folders as $item) {
                $file = $this->fileRepository->findOneByUuid($item->uuid);
                $this->uploaderManager->deleteFile($item->path);
                $this->em->remove($file);
            }
        } else {
            if ($folderUuid) {
                // suppression complet du dossier du client
                $this->deleteFolder($folder, $data, $folderUuid);
            } else {
                // pas de suppression donc liaison du dossier au client
                if (isset($data->folderUuid) && $data->folderUuid !== null && $data->folderUuid !== "DELETE") {
                    $folder->setFolderUuid($data->folderUuid);
                }
            }
        }
        $this->em->persist($folder);
        $this->em->flush();
        return $folder;
    }

    /**
     * Valider un dossier
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return FolderCustomer
     */
    public function activate(string $uuid, Agency $agency): FolderCustomer
    {
        /** @var FolderCustomer $folder */
        $folder = $this->folderCustomerRepository->findOneByUuid($uuid);
        if (!$folder) {
            throw new ExceptionApi('Dossier introuvable', ["msg" => "Dossier introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($folder->getEtat() === FolderCustomer::ETAT['VALIDE']) {
            throw new ExceptionApi('Dossier a déjà été validé.', ["msg" => "Dossier a déjà été validé."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $etat = $this->etat($folder->getDate());

        $folder->setEtat(FolderCustomer::ETAT['VALIDE']);
        $this->em->persist($folder);

        $invoice = new InvoiceFolder();
        $invoice
            ->setFolder($folder)
            ->setAgency($agency)
            ->setLibelle("Facture du dossier N° " . $folder->getCode())
            ->setDate($folder->getDate())
            ->setEtat($etat)
            ->setMontant($folder->getMontant())
            ->setMontantHt($folder->getMontantHt())
            ->setMontantTva($folder->getMontantTva())
            ->setMontantRemise($folder->getRemise());
        $this->em->persist($invoice);

        foreach ($folder->getOptions() as $item) {
            $option = new OptionInvoiceFolder();
            $option
                ->setInvoice($invoice)
                ->setAgency($agency)
                ->setLibelle($item->getLibelle())
                ->setPrix($item->getPrix())
                ->setQte($item->getQte())
                ->setTva($item->getTva())
                ->setRemise($item->getRemise())
                ->setTotal($item->getTotal());
            $this->em->persist($option);
        }

        foreach ($folder->getHouses() as $item) {
            $house = $this->houseCheck($folder->getMotif(), $item->getBien()->getUuid());
            $house->setEtat($house::ETAT['VENDU']);
            $this->em->persist($house);
        }
        $this->em->flush();
        //Envoi d'SMS & MAIL
        $this->customerSms->folder($folder);
        $this->customerMailing->folder($folder);
        return $folder;
    }

    public function deleteFolder(FolderCustomer $folder, object $data, string $folderUuid)
    {
        if ($data->folderUuid === "DELETE") {
            $this->uploaderManager->deleteFolder($folderUuid, null, null);
            $folder->setFolder(null);
        } else {
            $folder->setFolderUuid($folderUuid);
        }
    }

    /**
     * Supprimer un dossier
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var FolderCustomer $folder */
        $folder = $this->folderCustomerRepository->findOneByUuid($uuid);
        if (!$folder) {
            throw new ExceptionApi(
                'Dossier introuvable',
                ["msg" => "Dossier introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        foreach ($folder->getHouses() as $item) {
            $house = $this->houseCheck($folder->getMotif(), $item->getBien()->getUuid());
            $house->setEtat($house::ETAT['DISPONIBLE']);
            $this->em->persist($house);
        }

        $this->em->remove($folder);
        $this->em->flush();
        return $folder;
    }

    /**
     * Function Add
     * @param object $data
     * @param FolderCustomer $folder
     * @param Agency $agency
     * @return FolderCustomer
     */
    public function addFolder(object $data, FolderCustomer $folder, Agency $agency): FolderCustomer
    {
        /** @var Customer $customer */
        $customer = $this->customerRepository->findOneByUuid($data->customer);
        $folder
            ->setIsSigned(isset($data->isSigned) && TypeVariable::is_not_null($data->isSigned) ? $data->isSigned : false)
            ->setCustomer($customer)
            ->setDate($this->type->date($data->date))
            ->setMotif($this->type->text($data->motif))
            ->setMontantHt($this->type->float($data->montantHt))
            ->setMontantTva($this->type->float($data->montantTva))
            ->setRemise($this->type->float($data->remise))
            ->setMontantAvance($this->type->float($data->montantAvance))
            ->setModalite($this->type->text($data->modalite))
            ->setMontantFrais($this->type->float($data->montantFrais))
            ->setNbrMois($data->modalite === 'ECHEANCE' ? $this->type->integer($data->nbrMois) : null)
            ->setMontantBien($this->type->float($data->montantBien))
            ->setMontant($this->type->float($data->montant))
            ->setAgency($agency);
        return $folder;
    }

    /**
     * Ajouter des options house
     * @param OptionHouse $option
     * @param [type] $house
     * @param object $data
     * @param string $motif
     * @param FolderCustomer $folder
     * @param Agency $agency
     * @return void
     */
    public function addHouseFolder(OptionHouse $option, $house, object $data, string $motif, FolderCustomer $folder, Agency $agency)
    {
        $option
            ->setAgency($agency)
            ->setFolder($folder)
            ->setHouse($motif === FolderCustomer::MOTIF['PROPRIETAIRE'] ? $house : null)
            ->setLot($motif === FolderCustomer::MOTIF['LOT'] ? $house : null)
            ->setHome($motif === FolderCustomer::MOTIF['MAISON'] ? $house : null)
            ->setPrix($this->type->float($data->prix))
            ->setQte($this->type->integer($data->qte))
            ->setTva($this->type->integer($data->tva))
            ->setRemise($this->type->float($data->remise))
            ->setTotal($this->type->float($data->total));
        $this->em->persist($option);
    }

    /**
     * Ajouter des options de dossier
     * @param OptionFolder $option
     * @param object $data
     * @param FolderCustomer $folder
     * @param Agency $agency
     * @return void
     */
    public function addOptionFolder(OptionFolder $option, object $data, FolderCustomer $folder, Agency $agency)
    {
        $option
            ->setAgency($agency)
            ->setLibelle($this->type->text($data->libelle))
            ->setPrix($this->type->float($data->prix))
            ->setQte($this->type->integer($data->qte))
            ->setTva($this->type->integer($data->tva))
            ->setRemise($this->type->float($data->remise))
            ->setTotal($this->type->float($data->total))
            ->setFolder($folder);
        $this->em->persist($option);
    }

    /**
     * Ajout d'echeancier
     * @param EcheanceFolder $echeance
     * @param object $data
     * @param FolderCustomer $folder
     * @param Agency $agency
     * @return void
     */
    public function addEcheanceFolder(EcheanceFolder $echeance, object $data, FolderCustomer $folder, Agency $agency)
    {
        $echeance
            ->setAgency($agency)
            ->setFolder($folder)
            ->setDescription($this->type->text($data->description))
            ->setMontant($this->type->float($data->montant))
            ->setDate($this->type->date($data->date));
        $this->em->persist($echeance);
    }

    /**
     * Ajouter des option d'etat d'avancement
     * @param AdvanceFolder $avance
     * @param object $data
     * @param FolderCustomer $folder
     * @param Agency $agency
     * @return void
     */
    public function addAvanceFolder(AdvanceFolder $avance, object $data, FolderCustomer $folder, Agency $agency)
    {
        $avance
            ->setAgency($agency)
            ->setFolder($folder)
            ->setLibelle($data->libelle)
            ->setPrc($data->prc)
            ->setMontant($data->montant);
        $this->em->persist($avance);
    }

    /**
     * Etat a l'instant T
     * @param \DateTime $echeance
     * @return string
     */
    public function etat(\DateTime $echeance): string
    {
        $etat = 'ATTENTE';
        $date = new \DateTime('now');
        if ($echeance > $date) {
            $etat = 'IMPAYE';
        }
        return $etat;
    }

    /**
     * @return House|Lot|Home
     */
    public function houseCheck(string $motif, string $uuid)
    {
        if ($motif === FolderCustomer::MOTIF['PROPRIETAIRE']) {
            /** @var House $bien */
            $bien = $this->houseRepository->findOneByUuid($uuid);
        } elseif ($motif === FolderCustomer::MOTIF['LOT']) {
            /** @var Lot $bien */
            $bien = $this->lotRepository->findOneByUuid($uuid);
        } elseif ($motif === FolderCustomer::MOTIF['MAISON']) {
            /** @var Home $bien */
            $bien = $this->homeRepository->findOneByUuid($uuid);
        }

        return $bien;
    }

    /**
     * Validation
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        $this->contraintManager->folder($agency);
        $customer = $this->customerRepository->findOneByUuid($data->customer);
        if (!$customer) {
            throw new ExceptionApi(
                "Ce client n'existe pas.",
                ["msg" => "Ce client n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($customer->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de ce client.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de ce client."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $charge = $this->userRepository->findOneByUuid($data->charge);
        if (isset($data->charge) && !$charge) {
            throw new ExceptionApi(
                "Cet utilisateur n'existe pas.",
                ["msg" => "Cet utilisateur n'existe pas."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (isset($data->charge) && $charge->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous ne pouvez pas avoir accès aux données de cet utilisateur.",
                ["msg" => "Vous ne pouvez pas avoir accès aux données de cet utilisateur."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (empty($data->optionHouses)) {
            throw new ExceptionApi(
                "Vous ne pouvez effectuer d'ouverture de dossier sans préciser le bien concerné.",
                ["msg" => "Vous ne pouvez effectuer d'ouverture de dossier sans préciser le bien concerné."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        foreach ($data->optionHouses as $value) {
            /** @var House|Lot|Home */
            $house = $this->houseCheck($data->motif, $value->house);
            if (!$house) {
                throw new ExceptionApi(
                    "Ce bien n'existe pas.",
                    ["msg" => "Ce bien n'existe pas."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($house && $house->getEtat() !== House::ETAT['DISPONIBLE']) {
                throw new ExceptionApi(
                    "Le bien " . $house->getSearchableTitle() . " n'est pas disponible à la vente.",
                    ["msg" => "Ce bien n'est pas disponible à la vente."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($house instanceof House && $house->getEtat() === House::ETAT['DISPONIBLE'] && $house->getResilie() === true) {
                throw new ExceptionApi(
                    "Le bien " . $house->getSearchableTitle() . " n'est pas disponible à la vente, cas le mandat de gestion a été résilié.",
                    ["msg" => "Le bien " . $house->getSearchableTitle() . " n'est pas disponible à la vente, cas le mandat de gestion a été résilié."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
