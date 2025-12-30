<?php

namespace App\Manager\Client;

use App\Helpers\DateHelper;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Entity\Client\Invoice;
use App\Entity\Client\Contract;
use App\Exception\ExceptionApi;
use App\Entity\Client\Terminate;
use App\Entity\Client\Electricite;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\RentRepository;
use App\Repository\Client\RentalRepository;
use App\Entity\Client\OptionInvoiceRepayment;
use App\Repository\Client\ContractRepository;
use App\Repository\Client\PenalityRepository;
use App\Repository\Client\TerminateRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\ElectriciteRepository;
use App\Repository\Client\OptionInvoiceRepaymentRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ElectriciteManager
{
    /** @var EntityManagerInterface */
    private $em;
    /** @var User */
    private $user;
    /** @var ElectriciteRepository $electriciteRepository */
    private $electriciteRepository;
    private $rentRepository;
    private $rentalRepository;
    private $contractRepository;
    public function __construct(
        EntityManagerInterface $em,
        RentRepository $rentRepository,
        RentalRepository $rentalRepository,
        ElectriciteRepository $electriciteRepository,
        TokenStorageInterface $tokenStorage,
        ContractRepository $contractRepository
    ) {
        $this->em = $em;
        $this->rentRepository = $rentRepository;
        $this->rentalRepository = $rentalRepository;
        $this->electriciteRepository = $electriciteRepository;
        $this->contractRepository = $contractRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function create($data, Agency $agency)
    {
        $contract = null;
        $contracts = [];
        foreach ($data->options as $item) {
                $contract = $this->contractRepository->findOneByUuid($item->contract);
                if($contract){
                    $date = new \DateTime(01 . '-' . (new \DateTime($data->periode))->format('m-Y'));
                    $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'date' => $date]);
                    if($rent) {
                        $prix = $agency->getSetting()->getPuEnergie();
            
                        $elec = new Electricite();
                        $elec
                            ->setPrix($prix)
                            ->setRent($rent)
                            ->setFin($item->fin)
                            ->setAgency($agency)
                            ->setConso($item->conso)
                            ->setDebut($item->debut)
                            ->setMontant(round($item->conso * $prix, 0))
                            ->setDateP(new \DateTime($data->date));
                        $this->em->persist($elec);
            
                        $rent->setMontant($rent->getMontant() + $elec->getMontant());
                        $rent->getInvoice()->setMontant($rent->getMontant());
                        $rent->getInvoice()->setMontantHt($rent->getMontant());
                        $this->em->persist($rent);
                    }

                }
                $contracts[] = $contract;
        }
        $this->em->flush();

        return $contracts;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function update($data, Agency $agency)
    {
        $contract = null;
        $contracts = [];
        foreach ($data->options as $item) {
                $contract = $this->contractRepository->findOneByUuid($item->contract);
                if($contract){
                    $date = new \DateTime(01 . '-' . (new \DateTime($data->periode))->format('m-Y'));
                    $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'date' => $date]);
                    if($rent) {
                        $prix = $agency->getSetting()->getPuEnergie();
            
                        $check = $this->electriciteRepository->findOneByUuid($data->uuid);
                        $elec = $check ? $check : new Electricite();
                        $elec
                            ->setPrix($prix)
                            ->setFin($item->fin)
                            ->setAgency($agency)
                            ->setConso($item->conso)
                            ->setDebut($item->debut)
                            ->setMontant(round($item->conso * $prix, 0))
                            ->setDateP(new \DateTime($data->date));
                        $this->em->persist($elec);
            
                        $rent->setMontant($rent->getMontant() + $elec->getMontant());
                        $rent->getInvoice()->setMontant($rent->getMontant());
                        $rent->getInvoice()->setMontantHt($rent->getMontant());
                        $this->em->persist($rent);
                    }

                }
                $contracts[] = $contract;
        }
        $this->em->flush();

        return $contracts;
    }

    /**
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function import($data, Agency $agency, $periode)
    {
        $contract = null;
        $rentals = [];
        foreach ($data as $key => $item) {
            // $this->checkValidatorsElectricite($item, $agency, $key);
            $rental = $this->rentalRepository->findOneByPorte($item->porte);
            if($rental){
                // $contract = $this->contractRepository->findOneByUuid($item->contract);
                if(count($rental->getContracts()) > 0){
                    $contract = $rental->getContracts()[0];
                    $date = new \DateTime(01 . '-' . (new \DateTime($periode))->format('m-Y'));
                    $rent = $this->rentRepository->findOneBy(['contract' => $contract, 'date' => $date]);
                    if($rent) {
                        $prix = $agency->getSetting()->getPuEnergie();
                        $elec = new Electricite();
                        $elec
                            ->setPrix($prix)
                            ->setRent($rent)
                            ->setFin($item->fin)
                            ->setAgency($agency)
                            ->setConso($item->conso)
                            ->setDebut($item->debut)
                            ->setMontant(round($item->conso * $prix, 0))
                            ->setDateP(new \DateTime($item->date));
                        $this->em->persist($elec);
            
                        $rent->setMontant($rent->getMontant() + $elec->getMontant());
                        $rent->getInvoice()->setMontant($rent->getMontant());
                        $rent->getInvoice()->setMontantHt($rent->getMontant());
                        $this->em->persist($rent);
                    }

                }
                $rentals[] = $rental;

            }
        }
        $this->em->flush();

        return $rentals;
    }

    public function checkValidatorsElectricite($data, $agency, $i){
        $i++;
        $contract = $this->contractRepository->findOneByUuid($data->contract);
        if (!$contract) {
            throw new ExceptionApi(
                "Le contrat est introuvable, veuillez vérifier le code renseigner : Ligne".  $i,
                ["msg" => "Le contrat est introuvable, veuillez vérifier le code renseigner : Ligne".  $i,],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->debut) || (isset($data->debut) && !TypeVariable::is_not_null($data->debut))) {
            throw new ExceptionApi(
                "Veuillez renseigner l'index de départ : Ligne".  $i,
                ["msg" => "Veuillez renseigner l'index de départ : Ligne". $i],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->fin) || (isset($data->fin) && !TypeVariable::is_not_null($data->fin))) {
            throw new ExceptionApi(
                "Veuillez renseigner l'index de fin : Ligne".  $i,
                ["msg" => "Veuillez renseigner l'index de fin : Ligne". $i],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->conso) || (isset($data->conso) && !TypeVariable::is_not_null($data->conso))) {
            throw new ExceptionApi(
                "Veuillez renseigner la consommation : Ligne".  $i,
                ["msg" => "Veuillez renseigner consommation : Ligne". $i],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->date) || (isset($data->date) && !TypeVariable::is_not_null($data->date))) {
            throw new ExceptionApi(
                "Veuillez renseigner la date de prélèvement : Ligne".  $i,
                ["msg" => "Veuillez renseigner prélèvement : Ligne". $i],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }
}
