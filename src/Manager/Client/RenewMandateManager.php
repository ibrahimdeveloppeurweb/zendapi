<?php

namespace App\Manager\Client;

use App\Sms\OwnerSms;
use App\Mailing\OwnerMailing;
use App\Entity\Client\Mandate;
use App\Exception\ExceptionApi;
use App\Entity\Client\RenewMandate;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\MandateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\RenewMandateRepository;

class RenewMandateManager
{
    /** @var EntityManagerInterface */
    private $em;
    private $ownerSms;
    private $ownerMailing;
    private $mandateRepository;
    private $renewMandateRepository;
    public function __construct(
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        OwnerMailing $ownerMailing,
        MandateRepository $mandateRepository,
        RenewMandateRepository $renewMandateRepository
    ) {
        $this->ownerSms = $ownerSms;
        $this->em = $em;
        $this->ownerMailing = $ownerMailing;
        $this->mandateRepository = $mandateRepository;
        $this->renewMandateRepository = $renewMandateRepository;
    }

    public function create($data, $agency)
    {
        
        $mandate = $this->mandateRepository->findOneByUuid($data->mandate);
        $this->checkRequirements($data, $mandate, $agency);
        $renewMandate = new renewMandate;
        $renewMandate
            ->setAgency($agency)
            ->setMandate($mandate);
        $this->add($data, $renewMandate);
        $this->em->persist($renewMandate);
        $this->em->flush();
        return $renewMandate;
    }

    public function add($data, $renewMandate)
    {
        
     
        $renewMandate
            ->setDate(new \DateTime($data->date))
            ->setDateF(new \DateTime($data->dateF))
            ->setDateD(new \DateTime($data->dateD))
            ->setPDateF(new \DateTime($data->pDateF))
            ->setPDateD(new \DateTime($data->pDateD))
            ->setEtat(RenewMandate::ETAT['INACTIF'])
            ->setFacturation(Mandate::FACTURATION[$data->facturation])
            ->setValeur($data->valeur)
            ->setPValeur($data->pValeur)
            ->setCommission($data->commission)
            ->setPCommission($data->pCommission)
            ->setTaxe($data->taxe ? $data->taxe : null)
            ->setPTaxe($data->pTaxe ? $data->pTaxe : null)
            ->setPTaxeCommission($data->pTaxeCommission ? Mandate::TAXE[$data->pTaxeCommission] : null)
            ->setTaxeCommission($data->taxeCommission ? Mandate::TAXE[$data->taxeCommission] : null)
            ->setMontantCom($data->montantCom)
            ->setPMontantCom($data->pMontantCom);
           
          
    }

    public function update($data, $renewMandate)
    {
        $renewMandate = $this->renewMandateRepository->findOneByUuid($renewMandate);
        if ($renewMandate->getEtat() !== RenewMandate::ETAT['ACTIF']) {
            $this->add($data, $renewMandate);
            $this->em->persist($renewMandate);
            $this->em->flush();
            return $renewMandate;
        } else {
            throw new ExceptionApi(
                "Cet renouvellement a été déja activé.",
                ["msg" => "Cet renouvellement a été déja activé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function activate($uuid)
    {
        $renewMandate = $this->renewMandateRepository->findOneByUuid($uuid);
        $renewMandateRow = $this->renewMandateRepository->findBy(["mandate" => $renewMandate->getMandate(), "etat" => "ACTIF"]);
        if (!empty($renewMandateRow) && $renewMandateRow) {
            foreach ($renewMandateRow as $val) {
                $renewMandatePrec = $val;
                $renewMandatePrec->setEtat(RenewMandate::ETAT['EXPIRER']);
                $this->em->persist($renewMandatePrec);
            }
        }
        if ($renewMandate->getEtat() !== RenewMandate::ETAT['ACTIF']) {
            $mandate = $renewMandate->getMandate();
            if ($mandate->getEtat() == Mandate::ETAT['VALIDE']) {
                $mandate
                    ->setCommission($renewMandate->getCommission())
                    ->setTaxe($renewMandate->getTaxe())
                    ->setValeur($renewMandate->getValeur())
                    ->setTaxeCommission($renewMandate->getTaxeCommission())
                    ->setMontantCom($renewMandate->getMontantCom())
                    ->setDateF($renewMandate->getDateF())
                    ->setDateD($renewMandate->getDateD());
                $this->em->persist($mandate);
            } else {
                throw new ExceptionApi(
                    "Le mandat du renouvellement n'est pas valide.",
                    ["msg" => "Le mandat du renouvellement n'est pas valide."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $renewMandate->setEtat(RenewMandate::ETAT['ACTIF']);
            $this->em->persist($renewMandate);
            $this->em->flush();
            $this->ownerMailing->renewMandate($renewMandate);
            $this->ownerSms->renewMandate($renewMandate);
            return $renewMandate;
        } else {
            throw new ExceptionApi(
                "Cet renouvellement a déja été activé.",
                ["msg" => "Cet renouvellement a déja été activé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function delete($uuid)
    {
        $renewMandate = $this->renewMandateRepository->findOneByUuid($uuid);
        if ($renewMandate) {
            $this->em->remove($renewMandate);
            $this->em->flush();
        } else {
            throw new ExceptionApi(
                "Cet renouvellement est introuvable.",
                ["msg" => "Cet renouvellement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    public function checkRequirements($data, $mandate, $agency)
    {
        $check = $this->renewMandateRepository->findOneBy(['etat' => RenewMandate::ETAT['ACTIF'], 'mandate' => $mandate,  'agency' => $agency]);
        if ($check) {
            throw new ExceptionApi(
                "Cet mandat à déja un renouvellement actif.",
                ["msg" => "Cet mandat à déja un renouvellement actif."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($data->type === 'VENTE') {
            if ($data->valeur <=  0) {
                throw new ExceptionApi(
                    "Veuillez renseignez le montant de vente.",
                    ["msg" => "Veuillez renseignez le montant de vente."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($data->montantCom <= 0) {
                throw new ExceptionApi(
                    "Veuillez renseignez le montant de la commission.",
                    ["msg" => "Veuillez renseignez le montant de la commission."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
        if ($data->type === 'LOCATION') {
            if ($data->taxe ===  null) {
                throw new ExceptionApi(
                    "Veuillez renseignez l'impot au charge.",
                    ["msg" => "Veuillez renseignez l'impot au charge."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            if ($data->taxeCommission === null) {
                throw new ExceptionApi(
                    "Veuillez renseignez le champ en deduire.",
                    ["msg" => "Veuillez renseignez le champ en deduire."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
