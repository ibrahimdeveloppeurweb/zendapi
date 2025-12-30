<?php

namespace App\Manager\Client;

use App\Sms\CustomerSms;
use App\Entity\Admin\Agency;
use App\Exception\ExceptionApi;
use App\Mailing\CustomerMailing;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\FolderTerminate;
use Doctrine\ORM\EntityManagerInterface;
use App\Manager\Client\ContraintManager;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\FolderTerminateRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class FolderTerminateManager
{
    private $em;
    /** @var User */
    private $user;
    private $customerSms;
    private $customerMailing;
    private $contraintManager;
    private $terminateRepository;
    private $folderCustomerRepository;
    public function __construct(
        CustomerSms $customerSms,
        EntityManagerInterface $em,
        CustomerMailing $customerMailing,
        ContraintManager $contraintManager,
        TokenStorageInterface $tokenStorage,
        FolderTerminateRepository $terminateRepository,
        FolderCustomerRepository $folderCustomerRepository
    ) {
        $this->em = $em;
        $this->customerSms = $customerSms;
        $this->customerMailing = $customerMailing;
        $this->contraintManager = $contraintManager;
        $this->terminateRepository = $terminateRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    public function create($data, Agency $agency)
    {
        $this->contraintManager->folder($agency);
        $folder = $this->folderCustomerRepository->findOneByUuid($data->folder);
        $this->checkRequirements($data, $agency, $folder, true);
        $terminate = new FolderTerminate();
        $this->add($terminate, $agency, $folder, $data);
        $invoice = new InvoiceFolder();
        $invoice
            ->setLibelle('Facture de résiliation du dossier N°' . $folder->getCode())
            ->setAgency($agency)
            ->setTerminate($terminate)
            ->setType(InvoiceFolder::TYPE['RESILIATION'])
            ->setDate(new \DateTime($data->date))
            ->setMontant($data->montantRendre)
            ->setMontantHt($data->montantHt)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva);
        $this->em->persist($invoice);
        $this->em->persist($terminate);
        $this->em->flush();
        return $terminate;
    }

    public function update($data, string $terminate, Agency $agency)
    {
        $terminate = $this->terminateRepository->findOneByUuid($terminate);
        if (!$terminate) {
            throw new ExceptionApi(
                "Résiliation introuvable.",
                ["msg" => "Résiliation introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $folder = $this->folderCustomerRepository->findOneByUuid($data->folder);
        if (!$folder) {
            throw new ExceptionApi(
                "Dossier introuvable.",
                ["msg" => "Dossier introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->add($terminate, $agency, $folder, $data);
        $invoice = $terminate->getInvoice();
        $invoice
            ->setDate(new \DateTime($data->date))
            ->setMontant($data->montantRendre)
            ->setMontantHt($data->montantHt)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva);
        $this->em->persist($invoice);
        $this->em->persist($terminate);
        $this->em->flush();
        return $terminate;
    }

    public function validate( $data, Agency $agency):array
    {
        $row = [];
        foreach ($data->checkedAll as  $item) {            
            $terminate = $this->terminateRepository->findOneByUuid($item->uuid);
            $folder = $terminate->getFolder();
            $this->checkRequirements($terminate, $agency, $folder, false);
    
            $terminate->setEtat(FolderTerminate::ETAT['VALIDE']);
            $folder->setEtat(FolderCustomer::ETAT['RESILIE']);
            foreach ($folder->getHouses() as $item) {
                $item->getBien()->setEtat('DISPONIBLE');
            }
            $this->em->persist($terminate);
            $row[] = $terminate;
        }
      
        $this->em->flush();
        //Envoi d'SMS & MAIL
        foreach ($row as $terminate) {
            $this->customerSms->terminate($terminate);
            $this->customerMailing->terminate($terminate);
        }
       
        return $row;
    }

    public function delete(string $uuid)
    {
        /** @var FolderTerminate $terminate */
        $terminate = $this->terminateRepository->findOneByUuid($uuid);
        if (!$terminate) {
            throw new ExceptionApi(
                "Résiliation introuvable.",
                ["msg" => "Résiliation introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($terminate && $terminate->getEtat() === FolderTerminate::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cette résiliation ne peut être supprimé.",
                ["msg" => "Cette résiliation ne peut être supprimé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->em->remove($terminate->getInvoice());

        $this->em->remove($terminate);
        $this->em->flush();
        return $terminate;
    }

    public function add(FolderTerminate $terminate, Agency $agency, FolderCustomer $folder, $data)
    {
        $terminate
            ->setAgency($agency)
            ->setFolder($folder)
            ->setDate(new \DateTime($data->date))
            ->setSigne(FolderTerminate::SIGNE[$data->signe])
            ->setMontant($data->montantRendre)
            ->setMontantAgence($data->montantDeduire)
            ->setMontantRemise($data->montantRemise)
            ->setMontantHt($data->montantHt)
            ->setMontantTtc($data->montantTtc)
            ->setMontantTva($data->montantTva)
            ->setPenalite($data->penalite);
    }

    public function checkRequirements($data, Agency $agency, FolderCustomer $folder, bool $verif)
    {
        if ($verif) {
            if ($folder->getTerminate()) {
                throw new ExceptionApi(
                    "Cet dossier a déja été résilié.",
                    ["msg" => "Cet dossier a déja été résilié."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($folder->getAgency() !== $agency) {
                throw new ExceptionApi(
                    "Vous ne pouvez pas avoir accès aux données de ce client.",
                    ["msg" => "Vous ne pouvez pas avoir accès aux données de ce client."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if (!$verif) {
            if (!$data) {
                throw new ExceptionApi(
                    'Résiliation de dossier introuvable',
                    ['msg' => 'Résiliation de dossier introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($data->getEtat() === FolderTerminate::ETAT['VALIDE']) {
                throw new ExceptionApi(
                    'Cette resiliation de dossier a déja été validé.',
                    ['msg' => 'Cette resiliation de dossier a déja été validé.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if (!$folder) {
                throw new ExceptionApi(
                    'Le dossier concernant la résilition est introuvable',
                    ['msg' => 'Le dossier concernant la résilition est introuvable.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($data->getAgency() !== $this->user->getAgency()) {
                throw new ExceptionApi(
                    'Vous n\'avez pas accès à cette ressource',
                    ['msg' => 'Vous n\'avez pas accès à cette ressource'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
