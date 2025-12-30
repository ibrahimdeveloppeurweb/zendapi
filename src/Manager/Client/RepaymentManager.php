<?php

namespace App\Manager\Client;

use App\Sms\OwnerSms;
use App\Entity\Client\Rent;
use App\Entity\Admin\Agency;
use App\Entity\Client\Contract;
use App\Entity\Client\Owner;
use App\Entity\Client\Spent;
use App\Entity\Client\Withdrawll;
use App\Mailing\OwnerMailing;
use App\Entity\Client\Invoice;
use App\Entity\Client\Mandate;
use App\Entity\Client\Payment;
use App\Exception\ExceptionApi;
use App\Entity\Client\Repayment;
use App\Entity\Client\OptionFunding;
use App\Entity\Client\OptionRepayment;
use App\Entity\Client\PaymentCustomer;
use App\Entity\Client\InvoiceRepayment;
use App\Entity\Client\ImpotFoncierRepayment;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Client\HouseRepository;
use App\Repository\Client\OwnerRepository;
use App\Repository\Client\SpentRepository;
use App\Repository\Client\WithdrawllRepository;
use App\Repository\Client\InvoiceRepository;
use App\Repository\Client\PaymentRepository;
use App\Entity\Client\InvoiceOptionRepayment;
use App\Entity\Client\OptionInvoiceRepayment;
use App\Repository\Client\RepaymentRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Client\OptionFundingRepository;
use App\Repository\Client\FolderCustomerRepository;
use App\Repository\Client\OptionRepaymentRepository;
use App\Repository\Client\ImpotFoncierRepaymentRepository;
use App\Repository\Client\OptionInvoiceRepaymentRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * RepaymentManager - Gestionnaire complet des réversements
 *
 * FORMULES DE CALCUL:
 * ===================
 *
 * 1. MODE PRC (Pourcentage):
 *    BaseCalcul = LoyerNetPayéNonReversé - ChargesAvancées - Caution
 *    Commission = BaseCalcul × %Commission / 100 (PAS de commission sur la caution)
 *    TVA = Commission × 18% (si taxeCommission = OUI)
 *    À reverser = BaseCalcul - Commission - TVA(si proprio) + Charges(si proprio) + Caution
 *
 * 2. MODE MTN (Montant fixe):
 *    Commission = Montant fixe (proratisé si partiel, basé sur loyer hors caution)
 *
 * 3. MODE GRT_LOYER (Garantie):
 *    À reverser = MontantGarantiGlobal (FIXE, peu importe les encaissements)
 *
 * 4. IMPÔT FONCIER (si taxe = AGENCE):
 *    ImpôtAnnuel = LoyerAnnuelImmeuble × 12%
 *    ImpôtPériodique = ImpôtAnnuel / NbPériodes
 */
class RepaymentManager
{
    private const TVA_RATE = 18;
    private const IMPOT_FONCIER_RATE = 12;
    private const PRECISION = 2;

    private $em;
    private $user;
    private $ownerSms;
    private $ownerMailing;
    private $spentRepository;
    private $houseRepository;
    private $ownerRepository;
    private $folderRepository;
    private $optionRepository;
    private $invoiceRepository;
    private $repaymentRepository;
    private $paymentRepository;
    private $optionFundingRepository;
    private $impotFoncierRepository;
    private $withdrawllRepository;
    private $optionInvoiceRepaymentRepository;

    public function __construct(
        OwnerSms $ownerSms,
        EntityManagerInterface $em,
        OwnerMailing $ownerMailing,
        SpentRepository $spentRepository,
        HouseRepository $houseRepository,
        OwnerRepository $ownerRepository,
        TokenStorageInterface $tokenStorage,
        InvoiceRepository $invoiceRepository,
        PaymentRepository $paymentRepository,
        RepaymentRepository $repaymentRepository,
        FolderCustomerRepository $folderRepository,
        OptionRepaymentRepository $optionRepository,
        OptionFundingRepository $optionFundingRepository,
        ImpotFoncierRepaymentRepository $impotFoncierRepository,
        OptionInvoiceRepaymentRepository $optionInvoiceRepaymentRepository,
        WithdrawllRepository $withdrawllRepository
    ) {
        $this->em = $em;
        $this->ownerSms = $ownerSms;
        $this->ownerMailing = $ownerMailing;
        $this->spentRepository = $spentRepository;
        $this->houseRepository = $houseRepository;
        $this->ownerRepository = $ownerRepository;
        $this->folderRepository = $folderRepository;
        $this->optionRepository = $optionRepository;
        $this->invoiceRepository = $invoiceRepository;
        $this->paymentRepository = $paymentRepository;
        $this->repaymentRepository = $repaymentRepository;
        $this->optionFundingRepository = $optionFundingRepository;
        $this->impotFoncierRepository = $impotFoncierRepository;
        $this->withdrawllRepository = $withdrawllRepository;
        $this->optionInvoiceRepaymentRepository = $optionInvoiceRepaymentRepository;
        if ($tokenStorage->getToken()) {
            $this->user = $tokenStorage->getToken()->getUser();
        }
    }

    // ========================================================================
    // MÉTHODES UTILITAIRES DE CALCUL
    // ========================================================================

    /**
     * Arrondi monétaire sécurisé
     */
    private function round(float $value): float
    {
        return round($value, self::PRECISION);
    }

    /**
     * Valeur sécurisée (évite null, NaN, Infinity)
     */
    private function safe($value, float $default = 0): float
    {
        if ($value === null || !is_numeric($value) || !is_finite($value)) {
            return $default;
        }
        return (float) $value;
    }

    /**
     * Maximum entre 0 et une valeur (pas de négatif)
     */
    private function positive(float $value): float
    {
        return max(0, $value);
    }

    // ========================================================================
    // CRÉATION D'UN REVERSEMENT
    // ========================================================================

    public function create(object $data, Agency $agency): Repayment
    {
        $owner = $this->ownerRepository->findOneByUuid($data->owner);
        $this->checkRequirements($data, $agency, $owner);
        
        $repayment = new Repayment();
        
        if ($data->type === Repayment::TYPE['VENTE']) {
            $folder = $this->folderRepository->findOneByUuid($data->folder);
            $repayment->setFolder($folder);
        } else {
            $house = $this->houseRepository->findOneByUuid($data->house);
            $repayment->setHouse($house);
        }
        
        $repayment->setAgency($agency)->setOwner($owner);
        $this->add($repayment, $data);

        // Options du reversement
        foreach ($data->options as $item) {
            $option = new OptionRepayment();
            $this->addOptions($option, $item, $repayment, $agency);
        }

        if ($data->type === Repayment::TYPE['VENTE']) {
            $folder = $this->folderRepository->findOneByUuid($data->folder);
            $repayment->setFolder($folder);
            $payments = $folder->getInvoice()->getPayments();
            foreach ($payments as $item) {
                $item->setRepayment($repayment);
            }
        }

        if ($data->type === Repayment::TYPE['LOCATION']) {
            // Factures
            foreach ($data->optionsPayment as $item) {
                if ($item->checked) {
                    $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);
                    $opt = new OptionInvoiceRepayment();
                    $this->addOptionsPayment($opt, $item, $repayment, $invoice, $agency);
                    $this->em->persist($opt);
                }
            }

            // Impôts fonciers
            if (isset($data->optionsImpots) && count($data->optionsImpots) > 0) {
                foreach ($data->optionsImpots as $item) {
                    if ($item->checked) {
                        $impot = $this->findOrCreateImpot($item, $repayment, $agency);
                        
                        // Vérification doublon
                        if ($impot->getRepayment() && 
                            $impot->getRepayment()->getEtat() === Repayment::ETAT['VALIDE']) {
                            throw new ExceptionApi(
                                "L'impôt {$impot->getLibelle()} est déjà payé dans le reversement N°{$impot->getRepayment()->getCode()}",
                                ['msg' => "Impôt déjà utilisé"],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }

                        $impot->setRepayment($repayment);
                        $impot->setEtat(ImpotFoncierRepayment::ETAT['PAYE']);
                        $this->em->persist($impot);
                    }
                }
            }
        }

        // Financements
        foreach ($data->optionsFunding as $item) {
            if ($item->checked) {
                $opt = $this->optionFundingRepository->findOneByUuid($item->uuid);
                $opt->setRepayment($repayment);
                $this->em->persist($opt);
            }
        }

        // Dépenses (Spent - ancienne logique)
        foreach ($data->optionsSpent as $row) {
            if ($row->checked) {
                // D'abord essayer de trouver un Withdrawll
                $withdrawll = $this->withdrawllRepository->findOneByUuid($row->uuid);
                if ($withdrawll) {
                    $withdrawll->setRepayment($repayment);
                    $this->em->persist($withdrawll);
                } else {
                    // Sinon, chercher un Spent (compatibilité)
                    $spent = $this->spentRepository->findOneByUuid($row->uuid);
                    if ($spent) {
                        $spent->setRepayment($repayment);
                        $this->em->persist($spent);
                    }
                }
            }
        }

        $this->em->persist($repayment);
        $this->em->flush();
        return $repayment;
    }

    /**
     * Trouve ou crée un impôt foncier
     */
    private function findOrCreateImpot($item, Repayment $repayment, Agency $agency): ImpotFoncierRepayment
    {
        $impot = null;
        
        if (isset($item->id) && $item->id) {
            $impot = $this->impotFoncierRepository->find($item->id);
        } elseif (isset($item->uuid) && $item->uuid && strpos($item->uuid, 'impot_') !== 0) {
            $impot = $this->impotFoncierRepository->findOneByUuid($item->uuid);
        }

        if (!$impot) {
            $impot = new ImpotFoncierRepayment();
            $impot->setHouse($repayment->getHouse())
                ->setAgency($agency)
                ->setPeriode(new \DateTime($item->periode))
                ->setPeriodicite($item->periodicite)
                ->setMontant($this->safe($item->montant))
                ->setPrcImpot($this->safe($item->prcImpot, self::IMPOT_FONCIER_RATE))
                ->setLoyerAnnuelTotal($this->safe($item->loyerAnnuelTotal ?? 0))
                ->setLibelle($item->libelle);
        }

        return $impot;
    }

    // ========================================================================
    // VALIDATION D'UN REVERSEMENT
    // ========================================================================

    public function validate($data, Agency $agency): array
    {
        $row = [];
        
        foreach ($data->checkedAll as $item) {
            /** @var Repayment $repayment */
            $repayment = $this->repaymentRepository->findOneByUuid($item->uuid);

            if (!$repayment) {
                throw new ExceptionApi(
                    "Le reversement est introuvable.",
                    ['msg' => "Le reversement est introuvable."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            if ($repayment->getEtat() === Repayment::ETAT['VALIDE']) {
                throw new ExceptionApi(
                    "Ce reversement a déjà été validé.",
                    ['msg' => "Ce reversement a déjà été validé."],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            // Marquer les paiements comme reversés et mettre à jour les montants
            if ($repayment->getType() == Repayment::TYPE['VENTE']) {
                $this->validateVentePayments($repayment);
            } else {
                $this->validateLocationPayments($repayment);
            }

            // Financements
            foreach ($repayment->getOptionFundings() as $funding) {
                $funding->setReverse(OptionFunding::REVERSE['OUI']);
                $this->em->persist($funding);
            }

            // Dépenses (Spent)
            foreach ($repayment->getSpents() as $spent) {
                $spent->setReverse(Spent::REVERSE['OUI']);
                $this->em->persist($spent);
            }

            // Dépenses propriétaire (Withdrawll)
            foreach ($repayment->getWithdrawlls() as $withdrawll) {
                $withdrawll->setReverse(Withdrawll::REVERSE['OUI']);
                $this->em->persist($withdrawll);
            }

            // Impôts fonciers
            foreach ($repayment->getImpotsFonciers() as $impot) {
                $impot->setEtat(ImpotFoncierRepayment::ETAT['PAYE']);
                $this->em->persist($impot);
            }

            // Créer la facture de reversement
            $this->addInvoice($repayment, $agency);

            $repayment->setEtat(Repayment::ETAT['VALIDE']);
            $this->em->persist($repayment);

            $row[] = $repayment;
        }

        $this->em->flush();

        // Envoi des notifications
        foreach ($row as $repayment) {
            $this->ownerMailing->repayment($repayment);
        }

        return $row;
    }

    /**
     * Valide les paiements pour une vente
     */
    private function validateVentePayments(Repayment $repayment): void
    {
        foreach ($repayment->getPaymentCustomers() as $payment) {
            if ($payment->getEtat() === PaymentCustomer::ETAT['VALIDE']) {
                $payment->setReverse(PaymentCustomer::REVERSE['OUI']);
                $this->em->persist($payment);
            }
        }
    }

    /**
     * Valide les paiements pour une location et met à jour les montants reversés
     */
    private function validateLocationPayments(Repayment $repayment): void
    {
        foreach ($repayment->getOptionInvoiceRepayments() as $optionInvoice) {
            $invoice = $optionInvoice->getInvoice();
            $montantReverse = $this->safe($optionInvoice->getMontant());
            $loyerReverse = $this->safe($optionInvoice->getLoyer());
            $cautionReverse = $this->safe($optionInvoice->getCaution());

            // Mettre à jour les montants reversés sur la facture
            $invoice->setMontantReverseLoyerNet(
                $this->safe($invoice->getMontantReverseLoyerNet()) + $loyerReverse
            );
            
            // Si charges reversées au propriétaire
            $contract = $invoice->getContract();
            if ($contract) {
                $mandate = $contract->getRental()->getHouse()->getMandate();
                if ($mandate && $mandate->getCharge() === 'PROPRIETAIRE') {
                    $chargeReverse = $this->safe($contract->getCharge());
                    $invoice->setMontantReverseCharges(
                        $this->safe($invoice->getMontantReverseCharges()) + $chargeReverse
                    );
                }
            }

            // Mettre à jour la caution reversée
            if ($cautionReverse > 0) {
                $invoice->setMontantReverseCaution(
                    $this->safe($invoice->getMontantReverseCaution()) + $cautionReverse
                );
            }

            $this->em->persist($invoice);

            // Marquer les paiements comme reversés
            if ($montantReverse > 0) {
                $payments = $invoice->getPayments();
                foreach ($payments as $payment) {
                    if ($payment->getEtat() === Payment::ETAT['VALIDE'] &&
                        $payment->getAnnuler() === Payment::ANNULER['NON']) {
                        $payment->setReverse(Payment::REVERSE['OUI']);
                        $this->em->persist($payment);
                    }
                }
            }
        }
    }

    // ========================================================================
    // MODIFICATION D'UN REVERSEMENT
    // ========================================================================

    public function update(object $data, string $uuid, Agency $agency): Repayment
    {
        $repayment = $this->repaymentRepository->findOneByUuid($uuid);
        
        if (!$repayment) {
            throw new ExceptionApi(
                "Le reversement est introuvable.",
                ['msg' => "Le reversement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        
        if ($repayment->getEtat() === Repayment::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Ce reversement a déjà été validé.",
                ['msg' => "Ce reversement a déjà été validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        
        $this->add($repayment, $data);

        // Mise à jour des options
        $this->updateOptions($repayment, $data, $agency);

        // Mise à jour des financements
        foreach ($data->optionsFunding as $item) {
            if (!$item->checked) {
                $opt = $this->optionFundingRepository->findOneByUuid($item->uuid);
                $opt->setRepayment(null);
                $this->em->persist($opt);
            }
        }

        // Mise à jour des dépenses
        foreach ($data->optionsSpent as $item) {
            if (!$item->checked) {
                $spent = $this->spentRepository->findOneByUuid($item->uuid);
                $spent->setRepayment(null);
                $this->em->persist($spent);
            }
        }

        // Mise à jour des factures
        if (!empty($data->optionsPayment)) {
            $this->updatePaymentOptions($repayment, $data, $uuid, $agency);
        }

        // Mise à jour des impôts
        if (!empty($data->optionsImpots)) {
            $this->updateImpotOptions($repayment, $data, $uuid, $agency);
        }

        $this->em->persist($repayment);
        $this->em->flush();
        return $repayment;
    }

    private function updateOptions(Repayment $repayment, object $data, Agency $agency): void
    {
        foreach ($repayment->getOptions() as $key => $value) {
            $uuidO[] = !empty($data->options[$key]->uuid) ? $data->options[$key]->uuid : null;
            if ($uuidO !== null) {
                if (!in_array($value->getUuid(), $uuidO)) {
                    $this->em->remove($value);
                }
            } else {
                $this->em->remove($value);
            }
        }

        if (!empty($data->options)) {
            foreach ($data->options as $item) {
                $check = $this->optionRepository->findOneByUuid($item->uuid);
                $option = ($check !== null) ? $check : new OptionRepayment();
                $this->addOptions($option, $item, $repayment, $agency);
            }
        }
    }

    private function updatePaymentOptions(Repayment $repayment, object $data, string $uuid, Agency $agency): void
    {
        foreach ($data->optionsPayment as $item) {
            if (!$item->checked) {
                $option = $this->optionInvoiceRepaymentRepository->findOneByUuid($item->uuid);
                if ($option) {
                    $repayment->removeOptionInvoiceRepayment($option);
                    $this->em->remove($option);
                }
            } else {
                $existingOption = null;
                foreach ($repayment->getOptionInvoiceRepayments() as $opt) {
                    if ($opt->getInvoice()->getUuid() === $item->uuid) {
                        $existingOption = $opt;
                        break;
                    }
                }

                if (!$existingOption) {
                    $invoice = $this->invoiceRepository->findOneByUuid($item->uuid);

                    // Vérifier si pas dans un autre reversement
                    foreach ($invoice->getOptionInvoiceRepayments() as $optionInvoice) {
                        $otherRepayment = $optionInvoice->getRepayment();
                        if ($otherRepayment && $otherRepayment->getUuid() !== $uuid) {
                            throw new ExceptionApi(
                                "La facture {$invoice->getLibelle()} est déjà dans le reversement N°{$otherRepayment->getCode()}",
                                ['msg' => "Facture déjà utilisée"],
                                Response::HTTP_UNPROCESSABLE_ENTITY
                            );
                        }
                    }

                    $opt = new OptionInvoiceRepayment();
                    $this->addOptionsPayment($opt, $item, $repayment, $invoice, $agency);
                    $this->em->persist($opt);
                }
            }
        }
    }

    private function updateImpotOptions(Repayment $repayment, object $data, string $uuid, Agency $agency): void
    {
        // Décrocher les impôts non sélectionnés
        foreach ($repayment->getImpotsFonciers() as $impot) {
            $found = false;
            foreach ($data->optionsImpots as $item) {
                if ($item->checked && (
                    (isset($item->id) && $item->id == $impot->getId()) ||
                    (isset($item->uuid) && $item->uuid == $impot->getUuid())
                )) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $impot->setRepayment(null);
                $impot->setEtat(ImpotFoncierRepayment::ETAT['ATTENTE']);
                $this->em->persist($impot);
            }
        }

        // Ajouter les nouveaux impôts
        foreach ($data->optionsImpots as $item) {
            if ($item->checked) {
                $impot = $this->findOrCreateImpot($item, $repayment, $agency);

                if ($impot->getRepayment() &&
                    $impot->getRepayment()->getUuid() !== $uuid &&
                    $impot->getRepayment()->getEtat() === Repayment::ETAT['VALIDE']) {
                    throw new ExceptionApi(
                        "L'impôt {$impot->getLibelle()} est déjà payé",
                        ['msg' => "Impôt déjà utilisé"],
                        Response::HTTP_UNPROCESSABLE_ENTITY
                    );
                }

                $impot->setRepayment($repayment);
                $impot->setEtat(ImpotFoncierRepayment::ETAT['PAYE']);
                $this->em->persist($impot);
            }
        }
    }

    // ========================================================================
    // SUPPRESSION D'UN REVERSEMENT
    // ========================================================================

    public function delete(string $uuid, Agency $agency)
    {
        if ($this->user->getAgency() !== $agency) {
            throw new ExceptionApi(
                "Vous n'êtes pas autorisé à supprimer ce reversement.",
                ['msg' => "Non autorisé"],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        /** @var Repayment $repayment */
        $repayment = $this->repaymentRepository->findOneByUuid($uuid);

        if (!$repayment) {
            throw new ExceptionApi(
                "Le reversement est introuvable.",
                ['msg' => "Reversement introuvable"],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        // Annuler les marquages de reversement
        if ($repayment->getType() == Repayment::TYPE['VENTE']) {
            foreach ($repayment->getPaymentCustomers() as $payment) {
                if ($payment->getEtat() === PaymentCustomer::ETAT['VALIDE']) {
                    $payment->setReverse(PaymentCustomer::REVERSE['NON']);
                    $this->em->persist($payment);
                }
            }
        } else {
            foreach ($repayment->getOptionInvoiceRepayments() as $optionInvoice) {
                $invoice = $optionInvoice->getInvoice();

                // Les montants reversés sont maintenant calculés dynamiquement
                // à partir des OptionInvoiceRepayment, donc pas besoin de les mettre à jour

                if ($optionInvoice->getMontant() > 0) {
                    foreach ($invoice->getPayments() as $payment) {
                        if ($payment->getEtat() === Payment::ETAT['VALIDE'] &&
                            $payment->getAnnuler() === Payment::ANNULER['NON']) {
                            $payment->setReverse(Payment::REVERSE['NON']);
                            $this->em->persist($payment);
                        }
                    }
                }

                // Supprimer le lien OptionInvoiceRepayment
                $this->em->remove($optionInvoice);
            }
        }

        // Libérer les financements
        foreach ($repayment->getOptionFundings() as $funding) {
            $funding->setRepayment(null);
            $funding->setReverse(OptionFunding::REVERSE['NON']);
            $this->em->persist($funding);
        }

        // Libérer les dépenses (Spent)
        foreach ($repayment->getSpents() as $spent) {
            $spent->setRepayment(null);
            $spent->setReverse(Spent::REVERSE['NON']);
            $this->em->persist($spent);
        }

        // Libérer les dépenses propriétaire (Withdrawll)
        foreach ($repayment->getWithdrawlls() as $withdrawll) {
            $withdrawll->setRepayment(null);
            $withdrawll->setReverse(Withdrawll::REVERSE['NON']);
            $this->em->persist($withdrawll);
        }

        // Libérer les impôts
        foreach ($repayment->getImpotsFonciers() as $impot) {
            $impot->setRepayment(null);
            $impot->setEtat(ImpotFoncierRepayment::ETAT['ATTENTE']);
            $this->em->persist($impot);
        }

        $this->em->remove($repayment);
        $this->em->flush();
    }

    // ========================================================================
    // MÉTHODES D'AJOUT (HELPERS)
    // ========================================================================

    public function add(Repayment $repayment, object $data)
    {
        if ($data->type === Repayment::TYPE['VENTE']) {
            $repayment
                ->setPrcCom($this->safe($data->prcCom))
                ->setAReverser($this->safe($data->montantRCal));
        }
        
        if ($data->type === Repayment::TYPE['LOCATION']) {
            $repayment
                ->setVerse($this->safe($data->verse))
                ->setLoyer($this->safe($data->loyer))
                ->setImpot($this->safe($data->impot))
                ->setPrcImpot($this->safe($data->prcImpot ?? 0))
                ->setPrcTva($this->safe($data->prcTva))
                ->setFiltre(Repayment::FILTRE[$data->typeFiltre])
                ->setDateD(new \DateTime($data->dateD))
                ->setDateF(new \DateTime($data->dateF));
        }
        
        $repayment
            ->setMontant($this->safe($data->montant))
            ->setMontantHt($this->safe($data->montantHt))
            ->setMontantFunding($this->safe($data->montantFunding))
            ->setMontantSpent($this->safe($data->montantSpent))
            ->setMontantTva($this->safe($data->montantTva))
            ->setCommission($this->safe($data->commission))
            ->setType(Repayment::TYPE[$data->type])
            ->setMontantRemise($this->safe($data->montantRemise))
            ->setComment(isset($data->comment) ? $data->comment : null);
            
        $this->em->persist($repayment);
    }

    public function addInvoice(Repayment $repayment, Agency $agency)
    {
        $invoice = new InvoiceRepayment();
        // Formater la période pour le libellé
        $periodeLibelle = "";
        if ($repayment->getDateD() && $repayment->getDateF()) {
            $moisFr = [
                1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
            ];
            $dateD = $repayment->getDateD();
            $dateF = $repayment->getDateF();
            $periodeLibelle = " - Période du " . $dateD->format('d') . " " . $moisFr[(int)$dateD->format('n')] . " " . $dateD->format('Y')
                            . " au " . $dateF->format('d') . " " . $moisFr[(int)$dateF->format('n')] . " " . $dateF->format('Y');
        }

        $invoice
            ->setRepayment($repayment)
            ->setAgency($agency)
            ->setLibelle("Facture du reversement N° " . $repayment->getCode() . $periodeLibelle)
            ->setDate(new \DateTime())
            ->setEtat(InvoiceRepayment::ETAT['ATTENTE'])
            ->setMontant($repayment->getMontant())
            ->setMontantHt($repayment->getMontantHt())
            ->setMontantTva($repayment->getMontantTva());
        $this->em->persist($invoice);

        foreach ($repayment->getOptions() as $item) {
            $option = new InvoiceOptionRepayment();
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
    }

    public function addOptions(OptionRepayment $option, object $item, Repayment $repayment, Agency $agency)
    {
        $option
            ->setAgency($agency)
            ->setQte($item->qte)
            ->setTva($this->safe($item->tva))
            ->setPrix($this->safe($item->prix))
            ->setTotal($this->safe($item->total))
            ->setRemise($this->safe($item->remise))
            ->setRepayment($repayment)
            ->setLibelle($item->libelle);
        $this->em->persist($option);
    }

    public function addOptionsPayment(
        OptionInvoiceRepayment $option, 
        object $item, 
        Repayment $repayment, 
        Invoice $invoice, 
        Agency $agency
    ) {
        $option
            ->setAgency($agency)
            ->setInvoice($invoice)
            ->setTva($this->safe($item->tvaCom))
            ->setImpot(0) // L'impôt est géré séparément
            ->setVerse($this->safe($item->verse))
            ->setLoyer($this->safe($item->loyer))
            ->setCaution($this->safe($item->caution))
            ->setCautionDejaRverser($this->safe($item->cautionDejaRverser))
            ->setRepayment($repayment)
            ->setMontant($this->safe($item->montantAReverser))
            ->setPaye($invoice->getType() === Invoice::TYPE['ENTREE'] 
                ? $this->safe($item->loyer) 
                : $invoice->getPaye())
            ->setImpaye($invoice->getType() === Invoice::TYPE['ENTREE'] 
                ? 0 
                : $invoice->getImpaye())
            ->setCommission($this->safe($item->commission));
        $this->em->persist($option);
    }

    // ========================================================================
    // FILTRAGE ET CALCUL DES FACTURES À REVERSER
    // ========================================================================

    /**
     * Filtre les factures à reverser avec calcul des montants
     * 
     * @param array $invoices Liste des factures
     * @param Agency $agency Agence
     * @return array ['factures' => [...], 'impots' => [...]]
     */
    public function filtre(array $invoices, Agency $agency): array
    {
        // Filtrage initial des factures
        $invoices = $this->filterExcludedInvoices($invoices);

        $data = [];
        $impotsData = [];
        $impotsMap = []; // Éviter les doublons d'impôts
        
        $house = null;
        $mandate = null;

        if (count($invoices) > 0) {
            $firstInvoice = reset($invoices);
            $house = $firstInvoice->getContract()->getRental()->getHouse();
            $mandate = $house->getMandate();
        }

        foreach ($invoices as $item) {
            /** @var Contract $contract */
            $contract = $item->getContract();
            /** @var Mandate $mandate */
            $mandate = $contract->getRental()->getHouse()->getMandate();
            
            // Vérification du mandat
            $this->validateMandate($mandate, $contract->getRental()->getHouse()->getNom());

            // Calcul selon le mode de facturation
            $result = $this->calculateRepayment($item, $contract, $mandate);

            // Gestion des impôts séparés
            if ($result['impotApplique'] && $result['impot'] > 0) {
                $impotLine = $this->createImpotLine($item, $result, $house, $agency, $impotsMap);
                if ($impotLine) {
                    $impotsData[] = $impotLine;
                }
                // Retirer l'impôt de la facture
                $result['impot'] = 0;
                $result['impotApplique'] = false;
            }

            $data[] = $result;
        }

        // Ajouter les impôts non payés en retard
        if ($house && $mandate && $mandate->getTaxe() === 'AGENCE') {
            $impotsRetard = $this->getImpotsEnRetard($house, $mandate, $impotsMap);
            $impotsData = array_merge($impotsData, $impotsRetard);
        }

        return [
            'factures' => $data,
            'impots' => $impotsData
        ];
    }

    /**
     * Filtre pour l'édition (inclut les factures du reversement en cours)
     */
    public function filtreForEdit(array $invoices, Agency $agency, string $repaymentUuid): array
    {
        foreach ($invoices as $key => $item) {
            if ($item->getType() === Invoice::TYPE['LOYER']) {
                if ($item->getRent() && $item->getRent()->getType() === Rent::TYPE['AVANCE']) {
                    unset($invoices[$key]);
                    continue;
                }
            }

            foreach ($item->getOptionInvoiceRepayments() as $optionInvoice) {
                $repayment = $optionInvoice->getRepayment();
                if ($repayment && $repayment->getUuid() !== $repaymentUuid) {
                    unset($invoices[$key]);
                    break;
                }
            }
        }

        return $this->filtre($invoices, $agency);
    }

    /**
     * Exclut les factures non éligibles
     */
    private function filterExcludedInvoices(array $invoices): array
    {
        foreach ($invoices as $key => $item) {
            // Exclure les loyers avancés
            if ($item->getType() === Invoice::TYPE['LOYER']) {
                if ($item->getRent() && $item->getRent()->getType() === Rent::TYPE['AVANCE']) {
                    unset($invoices[$key]);
                    continue;
                }
            }

            // Exclure les factures déjà complètement reversées
            $isInValidatedRepayment = false;
            foreach ($item->getOptionInvoiceRepayments() as $optionInvoice) {
                $repayment = $optionInvoice->getRepayment();
                if ($repayment && $repayment->getEtat() === Repayment::ETAT['VALIDE']) {
                    $isInValidatedRepayment = true;
                    break;
                }
            }

            if ($isInValidatedRepayment && $item->getEtat() === Invoice::ETAT['SOLDE']) {
                $restantLoyerNet = $item->getMontantRestantReverserLoyerNet();
                $restantCharges = $item->getMontantRestantReverserCharges();
                if ($restantLoyerNet <= 0 && $restantCharges <= 0) {
                    unset($invoices[$key]);
                }
            }
        }

        return $invoices;
    }

    /**
     * Valide l'existence et l'état du mandat
     */
    private function validateMandate(?Mandate $mandate, string $houseName): void
    {
        if (!$mandate) {
            throw new ExceptionApi(
                "Il n'existe pas de mandat pour le bien {$houseName}",
                ['msg' => "Mandat inexistant"],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($mandate->getEtat() !== Mandate::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Le mandat du bien {$houseName} n'a pas été validé.",
                ['msg' => "Mandat non validé"],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Router vers le bon calcul selon le mode de facturation
     */
    private function calculateRepayment(Invoice $item, Contract $contract, Mandate $mandate): array
    {
        $prcTva = self::TVA_RATE;
        $prcImpot = self::IMPOT_FONCIER_RATE;

        switch ($mandate->getFacturation()) {
            case 'GRT_LOYER':
                return $this->calculateGarantieLoyerRepayment($item, $contract, $mandate, $prcTva, $prcImpot);
            case 'MTN':
                return $this->calculateMontantFixeRepayment($item, $contract, $mandate, $prcTva, $prcImpot);
            case 'PRC':
            default:
                return $this->calculatePourcentageRepayment($item, $contract, $mandate, $prcTva, $prcImpot);
        }
    }

    // ========================================================================
    // CALCUL MODE POURCENTAGE (PRC)
    // ========================================================================

    /**
     * Calcul pour le mode Pourcentage
     * 
     * FORMULE:
     * Commission = LoyerNetPayéNonReversé × %Commission / 100
     * TVA = Commission × 18% (si applicable)
     * À reverser = LoyerNet - Commission - TVA(si proprio) + Charges(si proprio) + Caution
     */
    private function calculatePourcentageRepayment(
        Invoice $item,
        Contract $contract,
        Mandate $mandate,
        float $prcTva,
        float $prcImpot
    ): array {
        // 1. Déterminer les montants de base
        $baseAmounts = $this->getBaseAmounts($item, $contract);
        $loyerNet = $baseAmounts['loyerNet'];
        $loyerBrut = $baseAmounts['loyerBrut'];
        $chargeLocataire = $baseAmounts['charge'];
        $chargesAvancees = $baseAmounts['chargesAvancees'];

        // 2. Calculer le montant payé non reversé
        $paymentInfo = $this->getPaymentInfo($item, $mandate, $loyerNet);
        $montantPayeNonReverse = $paymentInfo['montantPayeNonReverse'];
        $montantRestantLoyerNet = $paymentInfo['montantRestantLoyerNet'];
        $montantRestantCharges = $paymentInfo['montantRestantCharges'];

        // 3. Si rien à reverser, retourner structure vide
        if ($montantPayeNonReverse <= 0) {
            return $this->createEmptyResult($item, $contract, $mandate, $loyerNet, $loyerBrut, 
                $chargeLocataire, $montantRestantLoyerNet, $montantRestantCharges, $prcTva, $prcImpot);
        }

        // 4. Calcul de la caution
        $cautionResult = $this->calculateCaution($item, $contract);
        $montantCautionAReverse = $cautionResult['montantCaution'];
        $cautionDejaReversee = $cautionResult['cautionDejaReversee'];

        // 5. Base de calcul pour la commission
        // Note: loyerNet exclut déjà la caution (via getBaseAmounts), donc on ne la soustrait PAS ici
        // On soustrait seulement les charges avancées pour garder la compatibilité
        $baseCalcul = $montantPayeNonReverse - $chargesAvancees;

        // 6. Calcul de la commission (la caution est exclue)
        $commission = $this->round(($baseCalcul * $mandate->getCommission()) / 100);

        // 7. Calcul TVA sur commission
        $tvaResult = $this->calculateTvaCommission($commission, $mandate, $prcTva);
        $tvaCom = $tvaResult['tvaCom'];
        $commissionTtc = $tvaResult['commissionTtc'];
        $commissionAffichee = $tvaResult['commissionAffichee'];

        // 8. Calcul de l'impôt foncier
        $impotResult = $this->calculateImpotFoncierForInvoice($item, $contract, $mandate, $prcImpot, $loyerNet);

        // 9. Calcul du montant final
        $montantFinal = $baseCalcul - $commissionTtc;

        // Ajouter les charges si reversées au propriétaire
        if ($mandate->getCharge() === 'PROPRIETAIRE') {
            $montantFinal += $chargeLocataire;
        }

        $montantTotal = $this->positive($montantFinal + $montantCautionAReverse);

        return $this->createResult(
            $item, $contract, $mandate,
            $loyerNet, $loyerBrut, $chargeLocataire,
            $montantPayeNonReverse, $montantTotal, $this->positive($montantFinal),
            $montantCautionAReverse, $cautionDejaReversee,
            $commissionAffichee, $tvaCom, $commissionTtc,
            $impotResult, $montantRestantLoyerNet, $montantRestantCharges,
            $prcTva, $prcImpot
        );
    }

    // ========================================================================
    // CALCUL MODE MONTANT FIXE (MTN)
    // ========================================================================

    /**
     * Calcul pour le mode Montant Fixe
     * 
     * FORMULE:
     * Commission = Montant fixe du mandat (proratisé si paiement partiel)
     */
    private function calculateMontantFixeRepayment(
        Invoice $item,
        Contract $contract,
        Mandate $mandate,
        float $prcTva,
        float $prcImpot
    ): array {
        $baseAmounts = $this->getBaseAmounts($item, $contract);
        $loyerNet = $baseAmounts['loyerNet'];
        $loyerBrut = $baseAmounts['loyerBrut'];
        $chargeLocataire = $baseAmounts['charge'];
        $chargesAvancees = $baseAmounts['chargesAvancees'];

        $paymentInfo = $this->getPaymentInfo($item, $mandate, $loyerNet);
        $montantPayeNonReverse = $paymentInfo['montantPayeNonReverse'];
        $montantRestantLoyerNet = $paymentInfo['montantRestantLoyerNet'];
        $montantRestantCharges = $paymentInfo['montantRestantCharges'];

        if ($montantPayeNonReverse <= 0) {
            return $this->createEmptyResult($item, $contract, $mandate, $loyerNet, $loyerBrut,
                $chargeLocataire, $montantRestantLoyerNet, $montantRestantCharges, $prcTva, $prcImpot);
        }

        // Calcul de la caution
        $cautionResult = $this->calculateCaution($item, $contract);
        $montantCautionAReverse = $cautionResult['montantCaution'];
        $cautionDejaReversee = $cautionResult['cautionDejaReversee'];

        // Base de calcul pour le montant à reverser
        // Note: loyerNet exclut déjà la caution (via getBaseAmounts), donc on ne la soustrait PAS ici
        $baseCalcul = $montantPayeNonReverse - $chargesAvancees;

        // Commission fixe (proratisée si paiement partiel)
        $commissionFixe = $this->safe($mandate->getCommission());
        if ($item->getEtat() === Invoice::ETAT['EN COURS'] && $loyerNet > 0) {
            // Proratiser sur le montant payé (baseCalcul exclut déjà caution et charges)
            $commission = $this->round(($commissionFixe * $baseCalcul) / $loyerNet);
        } else {
            $commission = $commissionFixe;
        }

        $tvaResult = $this->calculateTvaCommission($commission, $mandate, $prcTva);
        $tvaCom = $tvaResult['tvaCom'];
        $commissionTtc = $tvaResult['commissionTtc'];
        $commissionAffichee = $tvaResult['commissionAffichee'];

        $impotResult = $this->calculateImpotFoncierForInvoice($item, $contract, $mandate, $prcImpot, $loyerNet);

        $montantFinal = $baseCalcul - $commissionTtc;

        if ($mandate->getCharge() === 'PROPRIETAIRE') {
            $montantFinal += $chargeLocataire;
        }

        $montantTotal = $this->positive($montantFinal + $montantCautionAReverse);

        return $this->createResult(
            $item, $contract, $mandate,
            $loyerNet, $loyerBrut, $chargeLocataire,
            $montantPayeNonReverse, $montantTotal, $this->positive($montantFinal),
            $montantCautionAReverse, $cautionDejaReversee,
            $commissionAffichee, $tvaCom, $commissionTtc,
            $impotResult, $montantRestantLoyerNet, $montantRestantCharges,
            $prcTva, $prcImpot
        );
    }

    // ========================================================================
    // CALCUL MODE GARANTIE LOYER (GRT_LOYER)
    // ========================================================================

    /**
     * Calcul pour le mode Garantie Loyer
     * 
     * FORMULE:
     * À reverser = MontantGarantiGlobal (FIXE, indépendant des encaissements)
     * L'agence assume 100% du risque
     */
    private function calculateGarantieLoyerRepayment(
        Invoice $item,
        Contract $contract,
        Mandate $mandate,
        float $prcTva,
        float $prcImpot
    ): array {
        $baseAmounts = $this->getBaseAmounts($item, $contract);
        $loyerNet = $baseAmounts['loyerNet'];
        $loyerBrut = $baseAmounts['loyerBrut'];
        $chargeLocataire = $baseAmounts['charge'];

        // Montants FIXES du mandat global
        $montantGarantieGlobal = $this->safe($mandate->getMontantGarantie());
        $commissionGlobale = $this->safe($mandate->getCommission());

        // PAS DE CONDITION sur l'état - la garantie est TOUJOURS versée
        $montantGarantiAReverser = $montantGarantieGlobal;
        $commissionAReverser = $commissionGlobale;

        $tvaResult = $this->calculateTvaCommission($commissionAReverser, $mandate, $prcTva);
        $tvaCom = $tvaResult['tvaCom'];
        $commissionTtc = $tvaResult['commissionTtc'];
        $commissionAffichee = $tvaResult['commissionAffichee'];

        $cautionResult = $this->calculateCaution($item, $contract);
        $montantCautionAReverse = $cautionResult['montantCaution'];
        $cautionDejaReversee = $cautionResult['cautionDejaReversee'];

        $impotResult = $this->calculateImpotFoncierForInvoice($item, $contract, $mandate, $prcImpot, $loyerNet);

        $montantFinal = $montantGarantiAReverser;
        $montantTotal = $this->positive($montantFinal + $montantCautionAReverse);

        return [
            'facture' => $item->getUuid(),
            'etat' => $item->getEtat(),
            'locataire' => $contract->getTenant()->getSearchableTitle(),
            'libelle' => $item->getLibelle(),
            'locative' => $contract->getRental()->getLibelle(),
            'loyerNet' => $loyerNet,
            'loyerBrut' => $loyerBrut,
            'loyer' => $loyerNet,
            'montant' => $this->round($montantTotal),
            'montantAReverser' => $this->round($montantFinal),
            'caution' => $montantCautionAReverse,
            'cautionDejaRverser' => $cautionDejaReversee,
            'commission' => $commissionAffichee,
            'tvaCom' => $tvaCom,
            'commissionTtc' => $commissionTtc,
            'impot' => $impotResult['montant'],
            'impotPeriode' => $impotResult['periodicite'],
            'impotApplique' => $impotResult['shouldApply'],
            'prcImpot' => $prcImpot,
            'prcTva' => $prcTva,
            'verse' => $item->getMontantReverseLoyerNet() + $item->getMontantReverseCharges(),
            'charge' => $chargeLocataire,
            'mandate' => [
                'commission' => $commissionAffichee,
                'montantGarantie' => $montantGarantiAReverser,
                'montantGarantieGlobal' => $montantGarantieGlobal,
                'partCharge' => $this->safe($mandate->getPartCharge()),
                'taxeCommission' => $mandate->getTaxeCommission(),
                'tvaCommissionCharge' => $mandate->getTvaCommissionCharge(),
                'taxe' => $mandate->getTaxe(),
                'charge' => $mandate->getCharge(),
                'facturation' => 'GRT_LOYER',
                'verseCom' => $mandate->getVerseCom(),
                'periodicite' => $mandate->getPeriodicite(),
            ]
        ];
    }

    // ========================================================================
    // MÉTHODES HELPERS POUR LES CALCULS
    // ========================================================================

    /**
     * Récupère les montants de base d'une facture
     *
     * Note: loyerNet est le montant hors charges avancées
     * La caution est gérée séparément dans calculateCaution()
     */
    private function getBaseAmounts(Invoice $item, Contract $contract): array
    {
        $chargeLocataire = $this->safe($contract->getCharge());

        if ($item->getType() === Invoice::TYPE['LOYER']) {
            $loyerNet = $this->safe($contract->getLoyer());
            $chargesAvancees = 0;
            $loyerBrut = $loyerNet + $chargeLocataire;
        } else {
            // Facture d'entrée avec avance de loyer
            // Utiliser le montant de la facture plutôt que l'avance du contrat
            $moisAvance = max(1, $contract->getMoisAvance());
            $chargesAvancees = $chargeLocataire * $moisAvance;

            // La caution TOTALE doit TOUJOURS être exclue du calcul de commission
            // (peu importe si elle a déjà été reversée ou non)
            $caution = 0;
            if ($contract->getCautionReverser() !== Contract::CAUTION['AGENCE']) {
                $caution = $this->safe($contract->getCaution());
            }

            // loyerNet = montant total - charges avancées - caution TOTALE
            // La caution est TOUJOURS exclue car elle n'est JAMAIS soumise à commission
            $loyerNet = $this->safe($item->getMontant()) - $chargesAvancees - $caution;
            $loyerBrut = $this->safe($item->getMontant()) - $caution;
        }

        return [
            'loyerNet' => $loyerNet,
            'loyerBrut' => $loyerBrut,
            'charge' => $chargeLocataire,
            'chargesAvancees' => $chargesAvancees
        ];
    }

    /**
     * Récupère les informations de paiement
     *
     * Note: montantPayeNonReverse retourne le montant du loyer net (hors charges avancées)
     * Les charges avancées seront soustraites séparément dans le calcul de la commission
     */
    private function getPaymentInfo(Invoice $item, Mandate $mandate, float $loyerNet): array
    {
        $montantPayeNonReverse = 0;
        $montantRestantLoyerNet = $loyerNet;
        $montantRestantCharges = 0;

        if ($mandate->getCharge() === 'PROPRIETAIRE') {
            $montantRestantCharges = $item->getMontantRestantReverserCharges();
        }

        switch ($item->getEtat()) {
            case Invoice::ETAT['SOLDE']:
                // Pour les factures soldées, on utilise le loyer net + charges à reverser
                $montantPayeNonReverse = $montantRestantLoyerNet + $montantRestantCharges;
                break;

            case Invoice::ETAT['EN COURS']:
                $montantPayeNonReverse = $item->getPayeNonReverse();
                break;

            case Invoice::ETAT['IMPAYE']:
            case Invoice::ETAT['ATTENTE']:
                $montantPayeNonReverse = 0;
                break;
        }

        return [
            'montantPayeNonReverse' => $montantPayeNonReverse,
            'montantRestantLoyerNet' => $montantRestantLoyerNet,
            'montantRestantCharges' => $montantRestantCharges
        ];
    }

    /**
     * Calcule la TVA sur commission
     * 
     * CAS 1: TVA à charge de l'AGENCE
     *   - L'agence déduit la TVA de sa commission
     *   - commissionTtc = commission (montant déduit du propriétaire)
     *   - commissionAffichee = commission - TVA (ce que l'agence garde vraiment)
     * 
     * CAS 2: TVA à charge du PROPRIÉTAIRE
     *   - La TVA s'ajoute à la commission
     *   - commissionTtc = commission + TVA (montant déduit du propriétaire)
     *   - commissionAffichee = commission (commission HT affichée)
     */
    private function calculateTvaCommission(float $commission, Mandate $mandate, float $prcTva): array
    {
        $tvaCom = 0;
        $commissionTtc = $commission;
        $commissionAffichee = $commission;

        if ($mandate->getTaxeCommission() === 'OUI') {
            $tvaCom = $this->round(($commission * $prcTva) / 100);

            if ($mandate->getTvaCommissionCharge() === 'AGENCE') {
                // L'agence supporte la TVA (incluse dans la commission)
                $commissionTtc = $commission;
                $commissionAffichee = $commission - $tvaCom; // Commission HT réelle
            } else {
                // Le propriétaire supporte la TVA (ajoutée)
                $commissionTtc = $commission + $tvaCom;
                $commissionAffichee = $commission; // Commission HT affichée
            }
        }

        return [
            'tvaCom' => $tvaCom,
            'commissionTtc' => $commissionTtc,
            'commissionAffichee' => $this->round($commissionAffichee)
        ];
    }

    /**
     * Calcule la caution à reverser
     */
    private function calculateCaution(Invoice $item, Contract $contract): array
    {
        $montantCautionAReverse = 0;
        $cautionDejaReversee = $this->safe($item->getMontantReverseCaution());

        // Caution uniquement pour factures d'entrée si pas à l'agence
        if ($item->getType() === Invoice::TYPE['ENTREE'] &&
            $contract->getCautionReverser() !== Contract::CAUTION['AGENCE']) {
            
            $cautionTotale = $this->safe($contract->getCaution());
            $montantPaye = $item->getPaye();

            if ($cautionDejaReversee < $cautionTotale) {
                $cautionRestante = $cautionTotale - $cautionDejaReversee;
                $montantCautionAReverse = min($cautionRestante, $montantPaye);
            }
        }

        return [
            'montantCaution' => $this->round($montantCautionAReverse),
            'cautionDejaReversee' => $cautionDejaReversee
        ];
    }

    /**
     * Calcule l'impôt foncier pour une facture
     */
    private function calculateImpotFoncierForInvoice(
        Invoice $item,
        Contract $contract,
        Mandate $mandate,
        float $prcImpot,
        float $loyerNet
    ): array {
        $impot = 0;
        $shouldApply = false;
        $periodicite = null;

        if ($mandate->getTaxe() === 'AGENCE') {
            $house = $contract->getRental()->getHouse();
            $dateFacture = $item->getDate();

            $impotDetails = $this->calculateImpotFoncier($house, $mandate, $dateFacture, $prcImpot);

            $impot = $impotDetails['montant'];
            $shouldApply = $impotDetails['shouldApply'];
            $periodicite = $impotDetails['periodicite'];

            // Proratiser si paiement partiel
            if ($item->getEtat() === Invoice::ETAT['EN COURS'] && $loyerNet > 0) {
                $montantPaye = $item->getPayeNonReverse();
                $impot = $this->round(($impot * $montantPaye) / $loyerNet);
            }
        }

        return [
            'montant' => $impot,
            'shouldApply' => $shouldApply,
            'periodicite' => $periodicite
        ];
    }

    /**
     * Calcule l'impôt foncier selon la périodicité
     * 
     * FORMULE:
     * ImpôtAnnuel = LoyerAnnuelTotal × 12%
     * ImpôtPériodique = ImpôtAnnuel / NbPériodes
     * 
     * PÉRIODICITÉS:
     * - MENSUEL: 12 prélèvements/an
     * - TRIMESTRIEL: 4 prélèvements/an
     * - SEMESTRIEL: 2 prélèvements/an
     * - ANNUEL: 1 prélèvement/an
     */
    private function calculateImpotFoncier($house, Mandate $mandate, \DateTime $dateFacture, float $prcImpot): array
    {
        $loyerTotalMensuel = $this->safe($house->getLoyer());
        $loyerAnnuelTotal = $loyerTotalMensuel * 12;
        $impotAnnuel = $this->round(($loyerAnnuelTotal * $prcImpot) / 100);

        $periodicite = $mandate->getPeriodicite() ?: 'MENSUEL';

        // Calcul selon périodicité
        $diviseurs = [
            'MENSUEL' => 12,
            'TRIMESTRIEL' => 4,
            'SEMESTRIEL' => 2,
            'ANNUEL' => 1
        ];
        
        $diviseur = $diviseurs[$periodicite] ?? 12;
        $montantImpot = $this->round($impotAnnuel / $diviseur);

        // Vérifier si on doit appliquer pour cette période
        $shouldApply = $this->shouldApplyImpotForPeriod($mandate, $dateFacture, $periodicite);

        return [
            'montant' => $montantImpot,
            'shouldApply' => $shouldApply,
            'periodicite' => $periodicite,
            'loyerAnnuelTotal' => $loyerAnnuelTotal,
            'impotAnnuel' => $impotAnnuel
        ];
    }

    /**
     * Détermine si l'impôt doit être prélevé ce mois
     */
    private function shouldApplyImpotForPeriod(Mandate $mandate, \DateTime $dateFacture, string $periodicite): bool
    {
        $dateDebut = $mandate->getDateD();
        if (!$dateDebut) {
            return false;
        }

        $moisFacture = (int)$dateFacture->format('n');
        $moisDebut = (int)$dateDebut->format('n');

        switch ($periodicite) {
            case 'MENSUEL':
                return true;

            case 'TRIMESTRIEL':
                // Mois de prélèvement: début, début+3, début+6, début+9
                $moisPrelevement = [];
                for ($i = 0; $i < 12; $i += 3) {
                    $mois = (($moisDebut - 1 + $i) % 12) + 1;
                    $moisPrelevement[] = $mois;
                }
                return in_array($moisFacture, $moisPrelevement);

            case 'SEMESTRIEL':
                $moisPrelevement = [
                    $moisDebut,
                    (($moisDebut + 5) % 12) + 1
                ];
                return in_array($moisFacture, $moisPrelevement);

            case 'ANNUEL':
                return $moisFacture === $moisDebut;

            default:
                return true;
        }
    }

    /**
     * Crée une ligne d'impôt séparée
     */
    private function createImpotLine(
        Invoice $item,
        array $result,
        $house,
        Agency $agency,
        array &$impotsMap
    ): ?array {
        $dateFacture = $item->getDate();
        $debutMois = new \DateTime($dateFacture->format('Y-m-01 00:00:00'));
        $finMois = new \DateTime($dateFacture->format('Y-m-t 23:59:59'));

        $moisFrancais = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];

        $mois = (int)$dateFacture->format('n');
        $annee = $dateFacture->format('Y');
        $libelleMois = $moisFrancais[$mois] . ' ' . $annee;
        $periodeKey = $dateFacture->format('Y-m');

        // Éviter les doublons
        if (isset($impotsMap[$periodeKey])) {
            return null;
        }

        // Chercher ou créer l'impôt
        $impotExistant = $this->impotFoncierRepository->createQueryBuilder('i')
            ->where('i.house = :house')
            ->andWhere('i.periode >= :debut')
            ->andWhere('i.periode <= :fin')
            ->setParameter('house', $house->getId())
            ->setParameter('debut', $debutMois)
            ->setParameter('fin', $finMois)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$impotExistant) {
            $impotExistant = new ImpotFoncierRepayment();
            $impotExistant->setHouse($house)
                ->setAgency($agency)
                ->setPeriode($debutMois)
                ->setPeriodicite($result['impotPeriode'])
                ->setMontant($result['impot'])
                ->setPrcImpot($result['prcImpot'])
                ->setLoyerAnnuelTotal($house->getLoyer() * 12)
                ->setLibelle('🏛️ Impôt Foncier - ' . $libelleMois)
                ->setEtat(ImpotFoncierRepayment::ETAT['ATTENTE']);

            $this->em->persist($impotExistant);
            $this->em->flush();
        }

        $impotsMap[$periodeKey] = true;

        return [
            'type' => 'IMPOT',
            'id' => $impotExistant->getId(),
            'uuid' => $impotExistant->getUuid(),
            'factureOriginale' => $item->getUuid(),
            'etat' => $impotExistant->getEtat(),
            'locataire' => $result['locataire'],
            'libelle' => $impotExistant->getLibelle(),
            'locative' => $result['locative'],
            'periodicite' => $result['impotPeriode'],
            'periode' => $impotExistant->getPeriode()->format('Y-m-d'),
            'montant' => $result['impot'],
            'prcImpot' => $result['prcImpot'],
            'loyerAnnuelTotal' => $house->getLoyer() * 12,
            'mandate' => $result['mandate']
        ];
    }

    /**
     * Récupère les impôts en retard (non payés)
     */
    private function getImpotsEnRetard($house, Mandate $mandate, array &$impotsMap): array
    {
        $impotsData = [];

        $impotsNonPayes = $this->impotFoncierRepository->createQueryBuilder('i')
            ->where('i.house = :house')
            ->andWhere('i.etat = :etat')
            ->setParameter('house', $house->getId())
            ->setParameter('etat', ImpotFoncierRepayment::ETAT['ATTENTE'])
            ->orderBy('i.periode', 'ASC')
            ->getQuery()
            ->getResult();

        foreach ($impotsNonPayes as $impot) {
            $periodeKey = $impot->getPeriode()->format('Y-m');

            if (!isset($impotsMap[$periodeKey])) {
                $impotsData[] = [
                    'type' => 'IMPOT',
                    'id' => $impot->getId(),
                    'uuid' => $impot->getUuid(),
                    'factureOriginale' => null,
                    'etat' => $impot->getEtat(),
                    'locataire' => null,
                    'libelle' => $impot->getLibelle() . ' ⚠️ (En retard)',
                    'locative' => $house->getNom(),
                    'periodicite' => $impot->getPeriodicite(),
                    'periode' => $impot->getPeriode()->format('Y-m-d'),
                    'montant' => $impot->getMontant(),
                    'prcImpot' => $impot->getPrcImpot(),
                    'loyerAnnuelTotal' => $impot->getLoyerAnnuelTotal(),
                    'mandate' => [
                        'commission' => $mandate->getCommission(),
                        'taxeCommission' => $mandate->getTaxeCommission(),
                        'tvaCommissionCharge' => $mandate->getTvaCommissionCharge(),
                        'taxe' => $mandate->getTaxe(),
                        'charge' => $mandate->getCharge(),
                        'facturation' => $mandate->getFacturation(),
                        'verseCom' => $mandate->getVerseCom(),
                        'periodicite' => $mandate->getPeriodicite(),
                    ]
                ];

                $impotsMap[$periodeKey] = true;
            }
        }

        return $impotsData;
    }

    // ========================================================================
    // CRÉATION DES RÉSULTATS
    // ========================================================================

    /**
     * Crée un résultat vide (rien à reverser)
     */
    private function createEmptyResult(
        Invoice $item,
        Contract $contract,
        Mandate $mandate,
        float $loyerNet,
        float $loyerBrut,
        float $chargeLocataire,
        float $montantRestantLoyerNet,
        float $montantRestantCharges,
        float $prcTva,
        float $prcImpot
    ): array {
        return [
            'facture' => $item->getUuid(),
            'etat' => $item->getEtat(),
            'locataire' => $contract->getTenant()->getSearchableTitle(),
            'libelle' => $item->getLibelle(),
            'locative' => $contract->getRental()->getLibelle(),
            'loyerNet' => $loyerNet,
            'loyerBrut' => $loyerBrut,
            'loyer' => $loyerNet,
            'montant' => 0,
            'montantAReverser' => 0,
            'montantPayeNonReverse' => 0,
            'caution' => 0,
            'cautionDejaRverser' => $this->safe($item->getMontantReverseCaution()),
            'commission' => 0,
            'tvaCom' => 0,
            'commissionTtc' => 0,
            'impot' => 0,
            'impotPeriode' => null,
            'impotApplique' => false,
            'prcImpot' => $prcImpot,
            'prcTva' => $prcTva,
            'verse' => $item->getMontantReverseLoyerNet() + $item->getMontantReverseCharges(),
            'charge' => $chargeLocataire,
            'montantRestantLoyerNet' => $montantRestantLoyerNet,
            'montantRestantCharges' => $montantRestantCharges,
            'message' => 'Aucun montant à reverser pour cette facture',
            'mandate' => $this->getMandateInfo($mandate)
        ];
    }

    /**
     * Crée un résultat complet
     */
    private function createResult(
        Invoice $item,
        Contract $contract,
        Mandate $mandate,
        float $loyerNet,
        float $loyerBrut,
        float $chargeLocataire,
        float $montantPayeNonReverse,
        float $montantTotal,
        float $montantFinal,
        float $montantCaution,
        float $cautionDejaReversee,
        float $commissionAffichee,
        float $tvaCom,
        float $commissionTtc,
        array $impotResult,
        float $montantRestantLoyerNet,
        float $montantRestantCharges,
        float $prcTva,
        float $prcImpot
    ): array {
        return [
            'facture' => $item->getUuid(),
            'etat' => $item->getEtat(),
            'locataire' => $contract->getTenant()->getSearchableTitle(),
            'libelle' => $item->getLibelle(),
            'locative' => $contract->getRental()->getLibelle(),
            'loyerNet' => $loyerNet,
            'loyerBrut' => $loyerBrut,
            'loyer' => $loyerNet,
            'montant' => $this->round($montantTotal),
            'montantAReverser' => $this->round($montantFinal),
            'montantPayeNonReverse' => $montantPayeNonReverse,
            'caution' => $montantCaution,
            'cautionDejaRverser' => $cautionDejaReversee,
            'commission' => $commissionAffichee,
            'tvaCom' => $tvaCom,
            'commissionTtc' => $commissionTtc,
            'impot' => $impotResult['montant'],
            'impotPeriode' => $impotResult['periodicite'],
            'impotApplique' => $impotResult['shouldApply'],
            'prcImpot' => $prcImpot,
            'prcTva' => $prcTva,
            'verse' => $item->getMontantReverseLoyerNet() + $item->getMontantReverseCharges(),
            'charge' => $chargeLocataire,
            'montantRestantLoyerNet' => $montantRestantLoyerNet,
            'montantRestantCharges' => $montantRestantCharges,
            'mandate' => $this->getMandateInfo($mandate)
        ];
    }

    /**
     * Retourne les infos du mandat pour le frontend
     */
    private function getMandateInfo(Mandate $mandate): array
    {
        return [
            'commission' => $mandate->getCommission(),
            'taxeCommission' => $mandate->getTaxeCommission(),
            'tvaCommissionCharge' => $mandate->getTvaCommissionCharge(),
            'taxe' => $mandate->getTaxe(),
            'charge' => $mandate->getCharge(),
            'facturation' => $mandate->getFacturation(),
            'verseCom' => $mandate->getVerseCom(),
            'periodicite' => $mandate->getPeriodicite(),
        ];
    }

    // ========================================================================
    // VÉRIFICATIONS
    // ========================================================================

    public function checkRequirements(object $data, Agency $agency, Owner $owner)
    {
        // Vérifier qu'il n'y a pas de reversement non validé pour ce propriétaire
        $check = $this->repaymentRepository->findBy([
            'owner' => $owner, 
            'etat' => Repayment::ETAT['INVALIDE']
        ]);
        
        if ($check) {
            throw new ExceptionApi(
                "Ce propriétaire a un reversement non validé.",
                ['msg' => "Reversement en attente de validation"],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        
        if ($agency !== $this->user->getAgency()) {
            throw new ExceptionApi(
                "Vous n'avez pas accès à cette ressource.",
                ['msg' => "Accès refusé"],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }


}