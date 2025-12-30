<?php

namespace App\Manager\Client;

use App\Sms\OwnerSms;
use App\Entity\Admin\Agency;
use App\Entity\Client\House;
use App\Entity\Client\Owner;
use App\Entity\Client\Rental;
use App\Mailing\OwnerMailing;
use App\Entity\Client\Mandate;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\Terminate;
use App\Entity\Client\TerminateMandate;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\MandateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\TerminateMandateRepository;

class TerminateMandateManager
{
    private $em;
    private $user;
    private $ownerMailing;
    private $ownerSms;
    private $ownerRepository;
    private $terminateManager;
    private $mandateRepository;
    private $terminateMandateRepository;
    public function __construct(
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        OwnerMailing $ownerMailing,
        OwnerRepository $ownerRepository,
        TerminateManager $terminateManager,
        MandateRepository $mandateRepository,
        TerminateMandateRepository $terminateMandateRepository
    ) {
        $this->ownerSms = $ownerSms;
        $this->em = $em;
        $this->ownerMailing = $ownerMailing;
        $this->ownerRepository = $ownerRepository;
        $this->terminateManager = $terminateManager;
        $this->mandateRepository = $mandateRepository;
        $this->terminateMandateRepository = $terminateMandateRepository;
    }
    /**
     * @param object $data
     * @param Agency $agency
     * @return TerminateMandate
     */
    public function create(object $data, Agency $agency)
    {
        $this->checkRequirements($data, $agency);
        $terminate = new TerminateMandate();
        $this->add($data, $terminate, $agency);
        $this->em->flush();
        return $terminate;
    }
    /**
     * @param object $data
     * @param TerminateMandate $terminate
     * @param Agency $agency
     * @return void
     */
    public function add(object $data, TerminateMandate $terminate, Agency $agency)
    {
        /** @var Mandate $mandate */
        $mandate = $this->mandateRepository->findOneByUuid($data->mandate);
        /** @var Owner $owner */
        $owner = $this->ownerRepository->findOneByUuid($data->owner);
        $terminate
            ->setAgency($agency)
            ->setEtat(TerminateMandate::ETAT['INVALIDE'])
            ->setDate(new \DateTime($data->date))
            ->setMandate($mandate)
            ->setOwner($owner);
        $this->em->persist($terminate);
    }
    /**
     * @param object $data
     * @param string $uuid
     * @param Agency $agency
     * @return TerminateMandate
     */
    public function update(object $data, string $uuid, Agency $agency)
    {
        /** @var Mandate $mandate */
        $terminate = $this->terminateMandateRepository->findOneByUuid($uuid);
        if (!$terminate) {
            throw new ExceptionApi(
                'La résiliation est introuvable.',
                ['msg' => 'La résiliation est introuvable.'],
                Response::HTTP_FORBIDDEN
            );
        }
        $this->add($data, $terminate, $agency);
        $this->em->persist($terminate);
        $this->em->flush();
        return $terminate;
    }
    /**
     * @param string $uuid
     * @return TerminateMandate
     */
    public function validate(string $uuid)
    {
        /** @var TerminateMandate $terminate */
        $terminateM = $this->terminateMandateRepository->findOneByUuid($uuid);
        if (!$terminateM) {
            throw new ExceptionApi(
                'La résiliation est introuvable.',
                ['msg' => 'La résiliation est introuvable.'],
                Response::HTTP_FORBIDDEN
            );
        }
        if ($terminateM->getEtat() !== TerminateMandate::ETAT['INVALIDE']) {
            throw new ExceptionApi(
                'Impossible de valider un mandat valide ou résilié.',
                ['msg' => 'Impossible de valider un mandat valide ou résilié.'],
                Response::HTTP_FORBIDDEN
            );
        }
        if ($terminateM->getMandate()->getHouse() && $terminateM->getEtat() === TerminateMandate::ETAT['VALIDE']) {
            throw new ExceptionApi(
                'Le bien lié à ce mandat possède déjà un mandat valide.',
                ['msg' => 'Le bien lié à ce mandat possède déjà un mandat valide.'],
                Response::HTTP_FORBIDDEN
            );
        }
        $mandate = $terminateM->getMandate();
        $terminateM->setEtat(TerminateMandate::ETAT['VALIDE']);
        $this->em->persist($terminateM);
        $mandate->setEtat(Mandate::ETAT['RESILIE']);
        $this->em->persist($mandate);
        //Changer l'etat des biens a INDISPONIBLE
        $house = $terminateM->getMandate()->getHouse();
        $house->setResilie(true);
        $this->em->persist($house);
        //Si le bien est en location
        if ($house->getDisponible() === House::DISPONIBLE['LOCATION']) {
            //On verifie s'il y'a des locatives
            if ($house->getRentals()->count() > 0) {
                foreach ($house->getRentals() as $rental) {
                    /** @var Contract $contract */
                    $contract = $rental->getContracts()->last();
                    if ($contract && $contract->getEtat() === Contract::ETAT['ACTIF']) {
                        $data = [
                            'contract' => $contract->getUuid(),
                            'montant' => 0,
                            'montantHt' => 0,
                            'montantRemise' => 0,
                            'montantTva' => 0,
                            'montantRetour' => 0,
                            'montantDeduire' => 0,
                            'returns' => [],
                            'options' => [],
                            'deducts' => [],
                            'echeance' => (new \DateTime())->format('d-m-Y'),
                            'date' => (new \DateTime())->format('d-m-Y'),
                        ];
                        $terminate = $this->terminateManager->create(json_decode(json_encode($data)), $terminateM->getAgency(), false);
                        $terminate->setEtat(Terminate::ETAT['VALIDE']);
                        $contract->setEtat(Contract::ETAT['RESILIE']);
                        $contract->getRental()->setEtat(Rental::ETAT['INDISPONIBLE']);
                        $this->em->persist($contract);
                    }
                }
            }
        }
        $this->em->flush();
        $this->ownerMailing->terminate($terminateM);
        $this->ownerSms->terminate($terminateM);
        return $terminateM;
    }
    /**
     * @param string $uuid
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var TerminateMandate $terminate */
        $terminate = $this->terminateMandateRepository->findOneByUuid($uuid);
        if (!$terminate) {
            throw new ExceptionApi(
                'La résiliation est introuvable.',
                ['msg' => 'La résiliation est introuvable.'],
                Response::HTTP_FORBIDDEN
            );
        }
        $this->em->remove($terminate);
        $this->em->flush();
    }
    /**
     * @param Mandate $mandate
     * @return boolean
     */
    public function isUserAllowed(Mandate $mandate)
    {
        return $this->user->getAgency() === $mandate->getAgency();
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function checkRequirements(object $data, Agency $agency)
    {
        /** @var Owner $owner */
        $owner = $this->ownerRepository->findOneByUuid($data->owner);
        if (!$owner) {
            throw new ExceptionApi(
                'Le propriétaire est introuvable.',
                ['msg' => 'Le propriétaire est introuvable.'],
                Response::HTTP_FORBIDDEN
            );
        }
        /** @var Mandate $mandate */
        $mandate = $this->mandateRepository->findOneByUuid($data->mandate);
        if (!$mandate) {
            throw new ExceptionApi(
                'Le mandat est introuvable.',
                ['msg' => 'Le mandat est introuvable.'],
                Response::HTTP_FORBIDDEN
            );
        }
        $house = $mandate->getHouse();
        if ($house->getEtat() === House::DISPONIBLE['VENTE'] && $house->getEtat() !== House::ETAT['DISPONIBLE']) {
            throw new ExceptionApi(
                'Ce bien ne peut être résilié car il a été déjà vendu.',
                ['msg' => 'Ce bien ne peut être résilié car il a été déjà vendu.'],
                Response::HTTP_FORBIDDEN
            );
        }
        if ($mandate && $mandate->getEtat() === Mandate::ETAT['INVALIDE'] || $mandate->getEtat() === Mandate::ETAT['RESILIE']) {
            throw new ExceptionApi(
                'Le mandat sélectionné est soit inactif soit déjà résilié.',
                ['msg' => 'Le mandat sélectionné est soit inactif soit déjà résilié.'],
                Response::HTTP_FORBIDDEN
            );
        }
        /** @var TerminateMandate $check */
        $check = $this->terminateMandateRepository->findOneByMandate($mandate);
        if ($check) {
            throw new ExceptionApi(
                'Il existe déjà une c en rapport avec ce mandate.',
                ['msg' => 'Il existe déjà une résiliation en rapport avec ce mandate.'],
                Response::HTTP_FORBIDDEN
            );
        }
    }
}
