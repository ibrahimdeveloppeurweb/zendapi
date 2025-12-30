<?php

namespace App\Manager\Client;

use App\Sms\CustomerSms;
use App\Entity\Client\Mutate;
use App\Exception\ExceptionApi;
use App\Mailing\CustomerMailing;
use App\Entity\Client\OptionMutate;
use App\Entity\Client\InvoiceFolder;
use App\Entity\Client\FolderCustomer;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\LotRepository;
use App\Repository\Client\HomeRepository;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\MutateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\FolderCustomerRepository;

class MutateManager
{
    private $em;
    private $customerSms;
    private $lotRepository;
    private $homeRepository;
    private $houseRepository;
    private $customerMailing;
    private $mutateRepository;
    private $folderCustomerRepository;
    public function __construct(
        CustomerSms $customerSms,
        EntityManagerInterface $em,
        LotRepository $lotRepository,
        HomeRepository $homeRepository,
        HouseRepository $houseRepository,
        CustomerMailing $customerMailing,
        MutateRepository $mutateRepository,
        FolderCustomerRepository $folderCustomerRepository
    ) {
        $this->em = $em;
        $this->customerSms = $customerSms;
        $this->lotRepository = $lotRepository;
        $this->homeRepository = $homeRepository;
        $this->customerMailing = $customerMailing;
        $this->houseRepository = $houseRepository;
        $this->mutateRepository = $mutateRepository;
        $this->folderCustomerRepository = $folderCustomerRepository;
    }

    public function create($data, $agency)
    {
        $this->checkRequirements($data, $agency);
        $this->verif($data);
        $folder = $this->folderCustomerRepository->findOneByUuid($data->folder);
        $mutate = new Mutate();
        $mutate
            ->setFolder($folder)
            ->setAgency($agency)
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantBien($data->montantBien)
            ->setMontantRemise($data->remise)
            ->setMontantTva($data->montantTva);
        $folder
            ->setMontant($data->montant)
            ->setMontantHt($data->montantHt)
            ->setMontantBien($data->montantBien)
            ->setRemise($data->remise)
            ->setMontantTva($data->montantTva);
        foreach ($data->optionHouses as $item) {
            $this->addOptionMutate($item, $mutate, $agency);
        }
        $this->em->persist($mutate);
        $this->em->flush();
        return $mutate;
    }

    public function validate($uuid)
    {
        $mutate = $this->mutateRepository->findOneByUuid($uuid);
        if ($mutate->getEtat() !== Mutate::ETAT['VALIDE']) {
            $invoice = $mutate->getFolder()->getInvoice();
            if ($mutate->getMontant() > $invoice->getMontant()) {
                $montant =  $mutate->getMontant() - $invoice->getPaye();
                $invoice
                    ->setMontant($montant)
                    ->setMontantHt($montant);
                if ($invoice->getEtat() === InvoiceFolder::ETAT['SOLDE']) {
                    $invoice->setEtat(InvoiceFolder::ETAT['EN COURS']);
                }
                $this->em->persist($invoice);
            } else {
                $invoice = $mutate->getFolder()->getInvoice();
                if ($invoice->getPaye() > 0) {
                    if ($invoice->getPaye() === $mutate->getMontant()) {
                        $invoice->setEtat(InvoiceFolder::ETAT['SOLDE']);
                    } elseif ($invoice->getPaye() < $mutate->getMontant()) {
                        $invoice
                            ->setMontant($mutate->getMontant())
                            ->setEtat(InvoiceFolder::ETAT['EN COURS']);
                    } else {
                        $mtn = $invoice->getPaye() - $mutate->getMontant();
                        $invoice
                            ->setRembourser($mtn)
                            ->setMontant($mutate->getMontant())
                            ->setMontantHt($mutate->getMontant())
                            ->setEtat(InvoiceFolder::ETAT['EN COURS']);
                    }
                } else {
                    $invoice
                        ->setMontant($mutate->getMontant())
                        ->setEtat(InvoiceFolder::ETAT['IMPAYE']);
                }
                $this->em->persist($invoice);
            }

            // remettre l'etat des bien a disponible
            foreach ($mutate->getOptions() as $val) {
                $houseO = $val->getOld();
                $houseO->setEtat('DISPONIBLE');
                $this->em->persist($houseO);

                $houseN = $val->getNew();
                $houseN->setEtat('VENDU');
                $this->em->persist($houseN);
            }

            $mutate->setEtat(Mutate::ETAT['VALIDE']);
            $this->em->persist($mutate);
            $this->em->flush();
            //Envoi d'SMS & MAIL
            $this->customerSms->mutate($mutate);
            $this->customerMailing->mutate($mutate);
            return $mutate;
        } else {
            throw new ExceptionApi(
                "Cette mutation a déja été validé.",
                ['msg' => "Cette mutation a déja été validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function update($data, $uuid, $agency)
    {
        $mutate = $this->mutateRepository->findOneByUuid($uuid);
        if ($mutate->getEtat() !== Mutate::ETAT['VALIDE']) {
            $this->verif($data);
            $folder = $this->folderCustomerRepository->findOneByUuid($data->folder);
            $mutate
                ->setFolder($folder)
                ->setAgency($agency)
                ->setMontant($data->montant)
                ->setMontantHt($data->montantHt)
                ->setMontantBien($data->montantBien)
                ->setMontantRemise($data->remise)
                ->setMontantTva($data->montantTva);
            $folder
                ->setMontant($data->montant)
                ->setMontantHt($data->montantHt)
                ->setMontantBien($data->montantBien)
                ->setRemise($data->remise)
                ->setMontantTva($data->montantTva);
            foreach ($mutate->getOptions() as $key => $value) {
                $uuidO[] = !empty($data->optionHouses[$key]->newHouse) ? $data->optionHouses[$key]->newHouse : null;
                if ($uuidO !== null) {
                    if (!in_array($value->getNew()->getUuid(), $uuidO)) {
                        $this->em->remove($value);
                    }
                } else {
                    $this->em->remove($value);
                }
            }
            foreach ($data->optionHouses as $item) {
                $this->addOptionMutate($item, $mutate, $agency);
            }

            $this->em->persist($mutate);
            $this->em->flush();
            return $mutate;
        } else {
            throw new ExceptionApi(
                "Cette mutation a été déja validé.",
                ["msg" => "Cette mutation a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function delete($uuid)
    {
    }

    public function addOptionMutate($opt, $mutate, $agency)
    {
        foreach ($mutate->getFolder()->getHouses() as $item) {
            if ($opt->houseUuid === $item->getBien()->getUuid()) {

                $option = new OptionMutate();
                $option
                    ->setAgency($agency)
                    ->setMutate($mutate)
                    ->setPrix($opt->prix)
                    ->setTva($opt->tva)
                    ->setRemise($opt->remise)
                    ->setTotal($opt->total)
                    ->setOldPrix($item->getPrix())
                    ->setOldTva($item->getTva())
                    ->setOldRemise($item->getRemise())
                    ->setOldTotal($item->getTotal())
                    ->setQte($item->getQte());

                $item
                    ->setPrix($opt->prix)
                    ->setTva($opt->tva)
                    ->setRemise($opt->remise)
                    ->setTotal($opt->total)
                    ->setQte(1);

                if ($mutate->getFolder()->getMotif() === FolderCustomer::MOTIF['PROPRIETAIRE']) {
                    $Ohouse = $this->houseRepository->findOneByUuid($opt->houseUuid);
                    $Nhouse = $this->houseRepository->findOneByUuid($opt->newHouse);
                    $option
                        ->setOldHouse($Ohouse)
                        ->setNewHouse($Nhouse);
                    $item->setHouse($Nhouse);
                } elseif ($mutate->getFolder()->getMotif() === FolderCustomer::MOTIF['LOT']) {
                    $Ohouse = $this->lotRepository->findOneByUuid($opt->houseUuid);
                    $Nhouse = $this->lotRepository->findOneByUuid($opt->newHouse);
                    $option
                        ->setOldLot($Ohouse)
                        ->setNewLot($Nhouse);
                    $item->setLot($Nhouse);
                } elseif ($mutate->getFolder()->getMotif() === FolderCustomer::MOTIF['MAISON']) {
                    $Ohouse = $this->homeRepository->findOneByUuid($opt->houseUuid);
                    $Nhouse = $this->homeRepository->findOneByUuid($opt->newHouse);
                    $option
                        ->setOldHome($Ohouse)
                        ->setNewHome($Nhouse);
                    $item->setHome($Nhouse);
                }

                $this->em->persist($item);
                $this->em->persist($option);
            }
        }
    }

    public function verif($data)
    {
        $myarr = [];
        $i = 0;
        foreach ($data->optionHouses as $item) {
            $j = 0;
            foreach ($data->optionHouses as $key) {
                if ($item->newHouse === $key->newHouse) {
                    $j++;
                }
            }
            $myarr[$i] = $j;
            $i++;
        }
        foreach ($myarr as $val) {
            if ($val > 1) {
                throw new ExceptionApi(
                    "Vous ne pouvez pas selectionné le même bien plus deux fois.",
                    ['msg' => "Vous ne pouvez pas selectionné le même bien plus deux fois."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }

    public function checkRequirements($data, $agency)
    {
    }
}
