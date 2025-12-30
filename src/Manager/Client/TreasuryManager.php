<?php

namespace App\Manager\Client;

use DateTime;
use App\Entity\Admin\User;
use App\Entity\Admin\Agency;
use App\Entity\Client\Deposit;
use App\Entity\Client\Spent;
use App\Entity\Client\Supply;
use App\Entity\Client\Payment;
use App\Entity\Client\Treasury;
use App\Entity\Client\Withdrawll;
use App\Exception\ExceptionApi;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\SupplyRepository;
use App\Repository\Client\DepositRepository;
use App\Repository\Client\PaymentRepository;
use App\Repository\Client\TreasuryRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Client\PaymentRepaymentRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TreasuryManager
{
    private $em;
    /** @var User */
    private $user;
    private $userRepository;
    private $treasuryRepository;
    private $paymentRepository;
    private $paymentRepaymentRepository;
    private $spentRepository;
    private $supplyRepository;
    private $depositRepository;
    private $withdrawllRepository;
    public function __construct(
        EntityManagerInterface $em,
        UserRepository $userRepository,
        TokenStorageInterface $tokenStorage,
        TreasuryRepository $treasuryRepository,
        PaymentRepository $paymentRepository,
        PaymentRepaymentRepository $paymentRepaymentRepository,
        SpentRepository $spentRepository,
        SupplyRepository $supplyRepository,
        DepositRepository $depositRepository,
        WithdrawllRepository $withdrawllRepository
    )
    {
        $this->em = $em;
        $this->userRepository = $userRepository;
        $this->treasuryRepository = $treasuryRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
        $this->paymentRepository = $paymentRepository;
        $this->paymentRepaymentRepository = $paymentRepaymentRepository;
        $this->spentRepository = $spentRepository;
        $this->supplyRepository = $supplyRepository;
        $this->depositRepository = $depositRepository;
        $this->withdrawllRepository = $withdrawllRepository;
    }

    /**
     * Ajouter une tresorerie
     * @param object $data
     * @param Agency $agency
     * @throws ExceptionApi
     * @return Treasury
     */
    public function create(object $data, Agency $agency): Treasury
    { 
        $this->checkRequirements($agency, $data);
        $treasury = new Treasury();
        $treasury = $this->add($data, $treasury, $agency);
        foreach ($data->validateurs as $item) {
            $validateur = $this->userRepository->findOneByUuid($item->uuid);
            $treasury->addValidateur($validateur);
        }
        
        $this->em->persist($treasury);
        $this->em->flush();
        return $treasury;
    }

    /**
     * Importation des donnees d'une tresorerie
     * @param object $data
     * @param Agency $agency
     * @return void
     */
    public function import(object $data, Agency $agency)
    { 
        foreach ($data as $item) {
            $treasury = new Treasury();
            $this->add($item, $treasury, $agency);
        }
        $this->em->flush();
    }

    /**
     * Modifier une tresorerie
     * @param object $data
     * @param string $uuid
     * @throws ExceptionApi
     * @return Treasury
     */
    public function update(object $data, string $uuid): Treasury
    {
        /** @var Treasury $treasury */
        $treasury = $this->treasuryRepository->findOneByUuid($uuid);
        if (!$treasury) {
            throw new ExceptionApi('La tresorerie est introuvable.',
                ['msg' => 'La tresorerie est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $treasury = $this->add($data, $treasury, $treasury->getAgency());
        foreach ($treasury->getValidateurs() as $value) {
            $treasury->removeValidateur($value); 
        } 

        foreach ($data->validateurs as $item) {
            /** @var User $validateur */
            $validateur =  $this->userRepository->findOneByUuid($item->uuid); 
            $treasury->addValidateur($validateur);
        } 

        $this->em->persist($treasury);
        $this->em->flush();
        return $treasury;
    }

    /**
     * Add function
     * @param object $data
     * @param Treasury $treasury
     * @throws ExceptionApi
     * @return Treasury
     */
    public function add(object $data, Treasury $treasury, Agency $agency): Treasury
    {
        $gerant = $this->userRepository->findOneByUuid($data->gerant);
        $treasury
            ->setGerant(isset($gerant) ? $gerant : null)
            ->setNom($data ? $data->nom : null)
            ->setCommentaire(isset($data->commentaire) ? $data->commentaire : null)
            ->setCompte(isset($data->compte) ? $data->compte : null)
            ->setSeuilMax(isset($data->seuilMax) ? $data->seuilMax : null)
            ->setSeuilMin($data->seuilMin)
            ->setType(Treasury::TYPE[$data->type])
            ->setAgency($agency)
        ;
        $this->em->persist($treasury);
        return $treasury;
    }

    /**
     * Supprimer une tresorerie
     * @param string $uuid
     * @param Agency $agency
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid, Agency $agency)
    {
        $treasury = $this->treasuryRepository->findOneByUuid($uuid);
        if (!$treasury) {
            throw new ExceptionApi('La trésosrerie est introuvable.',
                ['msg' => 'La trésosrerie est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($treasury && $treasury->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'etes pas autorisé a supprimer cette trésorerie.",
                ['msg' => "Vous n'etes pas autorisé a supprimer cette trésorerie."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($treasury);
        $this->em->flush();
    }

    /**
     * Validation
     * @param Agency $agency
     * @param object $data
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(Agency $agency, object $data)
    {
        $check = $this->treasuryRepository->findOneBy(['agency' => $agency,'nom' => $data->nom]);
        if ($check) {
            throw new ExceptionApi('Une tresosrerie avec cet nom existe déjà.',
                ['msg' => 'Une tresosrerie avec cet nom existe déjà.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $gerant = $this->userRepository->findOneByUuid($data->gerant);
        if (!$gerant) {
            throw new ExceptionApi('Le gérant est introuvable.',
                ['msg' => 'Le gérant est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi("Vous n'avez pas accès à cette ressource.",
                ['msg' => "Vous n'avez pas accès à cette ressource."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function getAccountStatements($data) {
        $statements = [];
        $treasury =  $this->treasuryRepository->findOneByUuid($data->treasuryUuid);
        if (!$treasury) {
            throw new ExceptionApi(
                'Trésorerie introuvable.',
                ['msg' => 'Trésorerie introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        // Paiements de loyers
        $payments = $this->paymentRepository->findBy(["treasury" => $treasury], ['createdAt' => 'DESC']); 
        if ($payments && count($payments) > 0) {
            foreach ($payments as $payment) {
                if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getStatus() === Payment::STATUS['CONFIRMER']) {
                // if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if ($payment->getDate() >= $dateD && $payment->getDate() <= $dateF->setTime(23, 59, 59)) {
                        $statements[] = [
                            'type' => $payment->getCompte(),
                            'libelle' => $payment->getInvoice()->getContract()->getTenant()->getNom() . ' - ' . $payment->getInvoice()->getContract()->getRental()->getHouse()->getNom() . ' - ' . $payment->getInvoice()->getLibelle(),
                            'montant' => $payment->getMontant(),
                            'date' => $payment->getDate()
                        ];
                    }
                }
            }
        }

        // Paiements de reversements
        $payments = $this->paymentRepaymentRepository->findBy(["treasury" => $treasury], ['createdAt' => 'DESC']); 
        if ($payments && count($payments) > 0) {
            foreach ($payments as $payment) {
                if ($payment->getEtat() === Payment::ETAT['VALIDE'] && $payment->getStatus() === Payment::STATUS['CONFIRMER']) {
                // if ($payment->getEtat() === Payment::ETAT['VALIDE']) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if ($payment->getDate() >= $dateD && $payment->getDate() <= $dateF) {
                        $statements[] = [
                            'type' => $payment->getCompte(),
                            'libelle' => $payment->getInvoice()->getRepayment()->getHouse()->getNom() . ' - ' . $payment->getInvoice()->getLibelle() . ' | ' . $payment->getInvoice()->getRepayment()->getDateD()->format('d/m/Y') . ' - ' . $payment->getInvoice()->getRepayment()->getDateF()->format('d/m/Y'),
                            'montant' => $payment->getMontant(),
                            'date' => $payment->getDate()
                        ];
                    }
                }
            }
        }

        $spents = $this->spentRepository->findBy(["treasury" => $treasury], ['createdAt' => 'DESC']); 
        if ($spents && count($spents) > 0) {
            foreach ($spents as $spent) {
                if ($spent->getEtat() === Spent::ETAT['VALIDE'] && $spent->getStatus() === Spent::STATUS['CONFIRMER']) {
                // if ($spent->getEtat() === Spent::ETAT['VALIDE']) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if ($spent->getDate() >= $dateD && $spent->getDate() <= $dateF) {
                        $statements[] = [
                            'type' => 'DEBIT',
                            'libelle' => $spent->getHouse() ? $spent->getHouse()->getNom().' - '. $spent->getMotif() : $spent->getMotif(),
                            'montant' => $spent->getMontant(),
                            'date' => $spent->getDate()
                        ];
                    }
                }
            }
        }

        $deposits = $this->depositRepository->findBy(["treasury" => $treasury], ['createdAt' => 'DESC']); 
        if ($deposits && count($deposits) > 0) {
            foreach ($deposits as $deposit) {
                if ($deposit->getEtat() === Deposit::ETAT['VALIDE']) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if ($deposit->getDate() >= $dateD && $deposit->getDate() <= $dateF) {
                        $libelle = $deposit->getOwner()->getSearchableTitle() .' - '.($deposit->getHouse() ? $deposit->getHouse()->getNom() : '').' - '.$deposit->getLibelle();
                        $statements[] = [
                            'type' => 'CREDIT',
                            'libelle' => $libelle,
                            'montant' => $deposit->getMontant(),
                            'date' => $deposit->getDate()
                        ];
                    }
                }
            }
        }
        $withdraws = $this->withdrawllRepository->findBy(["treasury" => $treasury], ['createdAt' => 'DESC']); 
        if ($withdraws && count($withdraws) > 0) {
            foreach ($withdraws as $withdraw) {
                if ($withdraw->getEtat() === Withdrawll::ETAT['VALIDE']) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if ($withdraw->getDate() >= $dateD && $withdraw->getDate() <= $dateF) {
                        $libelle = $withdraw->getOwner()->getSearchableTitle() .' - '.($withdraw->getHouse() ? $withdraw->getHouse()->getNom() : '').' - '.$withdraw->getLibelle();
                        $statements[] = [
                            'type' => 'DEBIT',
                            'libelle' => $libelle,
                            'montant' => $withdraw->getMontant(),
                            'date' => $withdraw->getDate()
                        ];
                    }
                }
            }
        }

        // Appro entrantes et sortantes
        $supplies = $this->supplyRepository->findByEmetteurRecepteur($treasury, $treasury->getAgency());
        if ($supplies && count($supplies) > 0) {
            foreach ($supplies as $supply) {
                if ($supply->getEtat() === Supply::ETAT['VALIDE']) {
                    $dateD = new DateTime($data->dateD);
                    $dateF = new DateTime($data->dateF);
                    if ($supply->getDate() >= $dateD && $supply->getDate() <= $dateF) {
                        $statements[] = [
                            'type' => $supply->getRecepteur() === $treasury ? 'CREDIT' : 'DEBIT',
                            'libelle' => $supply->getLibelle(),
                            'montant' => $supply->getMontant(),
                            'date' => $supply->getDate()
                        ];
                    }
                }
            }
        }
        usort($statements, function ($a, $b) {
            return $a['date'] <=> $b['date']; // Tri croissant par la date
        });
        return $statements;
    }

    public function reinitializeTreasury(string $uuid, Agency $agency)
    {
        $treasury = $this->treasuryRepository->findOneByUuid($uuid);
        if (!$treasury) {
            throw new ExceptionApi('La trésosrerie est introuvable.',
                ['msg' => 'La trésosrerie est introuvable.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($treasury && $treasury->getAgency()->getUuid() !== $agency->getUuid()) {
            throw new ExceptionApi("Vous n'êtes pas autorisé a réinitialiser cette trésorerie.",
                ['msg' => "Vous n'êtes pas autorisé a réinitialiser cette trésorerie."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }


        $payments = $treasury->getPayments();
        if ($payments && count($payments) > 0) {
            foreach ($payments as $pay) {
                $pay->setSkipped(true);
                $this->em->persist($pay);
            }
        }


        $payments = $treasury->getPaymentRepayments();
        if ($payments && count($payments) > 0) {
            foreach ($payments as $pay) {
                $pay->setSkipped(true);
                $this->em->persist($pay);
            }
        }


        $payments = $treasury->getPaymentCustomers();
        if ($payments && count($payments) > 0) {
            foreach ($payments as $pay) {
                $pay->setSkipped(true);
                $this->em->persist($pay);
            }
        }


        $payments = $treasury->getPaymentFundings();
        if ($payments && count($payments) > 0) {
            foreach ($payments as $pay) {
                $pay->setSkipped(true);
                $this->em->persist($pay);
            }
        }


        $supplies = $treasury->getSuppliesE();
        if ($supplies && count($supplies) > 0) {
            foreach ($supplies as $supp) {
                $supp->setSkipped(true);
                $this->em->persist($supp);
            }
        }


        $supplies = $treasury->getSuppliesR();
        if ($supplies && count($supplies) > 0) {
            foreach ($supplies as $supp) {
                $supp->setSkipped(true);
                $this->em->persist($supp);
            }
        }


        $fundRequests = $treasury->getFundRequests();
        if ($fundRequests && count($fundRequests) > 0) {
            foreach ($fundRequests as $fun) {
                $fun->setSkipped(true);
                $this->em->persist($fun);
            }
        }


        $spents = $treasury->getSpents();
        if ($spents && count($spents) > 0) {
            foreach ($spents as $spen) {
                $spen->setSkipped(true);
                $this->em->persist($spen);
            }
        }


        $deposits = $treasury->getDeposits();
        if ($deposits && count($deposits) > 0) {
            foreach ($deposits as $dep) {
                $dep->setSkipped(true);
                $this->em->persist($dep);
            }
        }


        $withdrawlls = $treasury->getWithdrawlls();
        if ($withdrawlls && count($withdrawlls) > 0) {
            foreach ($withdrawlls as $with) {
                $with->setSkipped(true);
                $this->em->persist($with);
            }
        }


        $this->em->flush();
        return $treasury;
    }

}
