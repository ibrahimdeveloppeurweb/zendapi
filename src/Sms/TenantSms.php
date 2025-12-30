<?php

namespace App\Sms;

use App\Utils\Fonctions;
use App\Entity\Extra\Send;
use App\Entity\Client\Rent;
use App\Services\SmsService;
use App\Entity\Client\Renew;
use App\Entity\Client\Notice;
use App\Entity\Client\Tenant;
use App\Entity\Client\Invoice;
use App\Entity\Client\Payment;
use App\Entity\Client\Contract;
use App\Entity\Client\Penality;
use App\Entity\Client\Inventory;
use App\Entity\Client\RenewPayment;
use App\Entity\Client\Terminate;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingSmsRepository;

class TenantSms
{
    public $em;
    public $fonctions;
    public $smsService;
    public $settingSmsRepository;
    private $msgError = "Les notifications n'ont pas été envoyés";
    public function __construct(
        Fonctions $fonctions,
        SmsService $smsService,
        EntityManagerInterface $em,
        SettingSmsRepository $settingSmsRepository
    ) {
        $this->em = $em;
        $this->fonctions = $fonctions;
        $this->smsService = $smsService;
        $this->settingSmsRepository = $settingSmsRepository;
    }

    /**
     * Ajout d'un locataire
     * @param Tenant $tenant
     * @return void
     */
    public function create(Tenant $tenant)
    {
        try {
            $agency = $tenant->getAgency();
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $tenant->getTelephone();
            $msgSMS = $sms->getAkwaba();
            $title = 'Cliquez ici pour accéder à notre application mobile . <a href=""></a>';
            $tab = [
                'Z_AGENCY' => $agency->getNom(),
                'Z_CIVILITE' => $tenant->getCivilite(),
                'Z_NOM' => $tenant->getNom(),
                'Z_MDP' => $telephone,
                'Z_LOGIN' => $tenant->getEmail(),
                'Z_TITRE' => $title,
            ];
            $content = Fonctions::replace($tab, $msgSMS);
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $this->smsService->sms(null, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Ajout d'un contrat
     * @param Contract $contract
     * @return void
     */
    public function contrat(Contract $contract)
    {
        try {
            $agency = $contract->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $sms = $this->settingSmsRepository->findBySetting($agency);
                $country = $agency->getCountry();
                $tenant = $contract->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $msgSMS = $sms->getContrat();
                $title = 'Création du ' . $contract->getLibelle();
                $tab = [
                    'Z_AGENCY' => $agency->getNom(),
                    'Z_CIVILITE' => $tenant->getCivilite(),
                    'Z_NOM' => $tenant->getNom(),
                    'Z_TITRE' => $title,
                    'Z_DEBUT_CONTRAT' => $contract->getDateEntr()->format('d-m-Y H:i'),
                    'Z_FIN_CONTRAT' => $contract->getDateFin()->format('d-m-Y H:i'),
                    'Z_LOYERS' => $contract->getLoyer(),
                    'Z_FACTURE_ENTRE' => $contract->getMontant() . ' ' . $country->getMonnaieCode(),
                ];
                $content = Fonctions::replace($tab, $msgSMS);
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Ajout d'une facture
     * @param Invoice $invoice
     * @return void
     */
    public function facture(Invoice $invoice)
    {
        try {
            $agency = $invoice->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $sms = $this->settingSmsRepository->findBySetting($agency);
                $contract = $invoice->getContract();
                $tenant = $contract->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $msgSMS = $sms->getContrat();
                $title = 'AJOUT DE FACTURE: ' . $invoice->getType() . $contract->getLibelle();
                $tab = [
                    'Z_AGENCY' => $agency->getNom(),
                    'Z_CIVILITE' => $tenant->getCivilite(),
                    'Z_NOM' => $tenant->getNom(),
                    'Z_TITRE' => $title,
                    'Z_MONTANT' => $contract->getMontant(),
                    'Z_DEBUT_CONTRAT' => $contract->getDateSign()->format('d-m-Y H:i'),
                    'Z_FIN_CONTRAT' => $contract->getDateFin()->format('d-m-Y H:i'),
                    'Z_REST' => $contract->getLoyer(),
                    'Z_FACTURE_ENTRE' => $contract->getMontant(),
                ];
                $content = Fonctions::replace($tab, $msgSMS);
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Ajout d'un paiement
     * @param Payment $payment
     * @return void
     */
    public function paiement(Payment $payment)
    {
        try {
            $agency = $payment->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $invoice = $payment->getInvoice();
                $country = $agency->getCountry();
                $sms = $this->settingSmsRepository->findBySetting($agency);
                $tenant = $invoice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $msgSMS = $sms->getPaiement();
                $details = "N/A";
                if ($invoice->getContract()) {
                    $contract = $invoice->getContract();
                    $details = $contract->getRental()->getType() . " - Nº" . $contract->getRental()->getPorte() . " - " . $contract->getRental()->getHouse()->getNom();
                }
                if ($invoice->getGroupedContract()) {
                    $contract = $invoice->getGroupedContract();
                    foreach ($contract->getRentals() as $rental) {
                        $details .= " " . $rental->getType() . " - Nº" . $rental->getPorte() . " - " . $rental->getHouse()->getNom();
                    }
                }
                $title = 'Paiement: ' . $invoice->getLibelle() . ' - ' . $details;
                $tab = [
                    'Z_AGENCY' => $agency->getNom(),
                    'Z_CIVILITE' => $tenant->getCivilite(),
                    'Z_NOM' => $tenant->getNom(),
                    'Z_TITRE' => $title,
                    'Z_MONTANT' => number_format($payment->getMontant(), 2, ',', ' ') . ' ' . $country->getMonnaieCode(),
                    'Z_RESTE' => number_format($invoice->getImpaye(), 2, ',', ' ') . ' ' . $country->getMonnaieCode(),
                    'Z_DATE' => $payment->getDate()->format('d-m-Y H:i'),
                ];
                $content = Fonctions::replace($tab, $msgSMS);
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }


    /**
     * Ajout d'un paiement
     * @param RenewPayment $payment
     * @return void
     */
    public function renewPaiement(RenewPayment $payment)
    {
        try {
            $agency = $payment->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $invoice = $payment->getInvoice();
                $country = $agency->getCountry();
                $sms = $this->settingSmsRepository->findBySetting($agency);
                $tenant = $invoice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $msgSMS = $sms->getPaiement();
                $title = 'Paiement: ' . $invoice->getLibelle();
                $tab = [
                    'Z_AGENCY' => $agency->getNom(),
                    'Z_CIVILITE' => $tenant->getCivilite(),
                    'Z_NOM' => $tenant->getNom(),
                    'Z_TITRE' => $title,
                    'Z_MONTANT' => number_format($payment->getMontant(), 2, ',', ' ') . ' ' . $country->getMonnaieCode(),
                    'Z_RESTE' => number_format($invoice->getImpaye(), 2, ',', ' ') . ' ' . $country->getMonnaieCode(),
                    'Z_DATE' => $payment->getDate()->format('d-m-Y H:i'),
                ];
                $content = Fonctions::replace($tab, $msgSMS);
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Ajout d'avis d'écheance
     * @param Notice $notice
     * @return void
     */
    public function notice(Notice $notice)
    {
        try {
            $agency = $notice->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $country = $agency->getCountry();
                $sms = $this->settingSmsRepository->findBySetting($agency);
                $tenant = $notice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $msgSMS = $sms->getAvis();
                $title = $notice->getLibelle();
                $tab = [
                    'Z_AGENCY' => $agency->getNom(),
                    'Z_CIVILITE' => $tenant->getCivilite(),
                    'Z_NOM' => $tenant->getNom(),
                    'Z_TITRE' => $title,
                    'Z_MONTANT' => number_format($notice->getMontant(), 2, ',', ' ') . ' ' . $country->getMonnaieCode()
                ];
                $content = Fonctions::replace($tab, $msgSMS);
                $contact[] = $this->fonctions->indecatif($agency).$telephone;

                // on verifie s'il rempli les conditions d'envoi de sms
                if ($this->fonctions->checkSmsCompte($agency)) {
                    $sms = new Send();
                    $sms->setTitre($title);
                    $sms->setMessage($content);
                    $sms->setDestinataire($contact);
                    $sms->setType(Send::TYPE['SMS']);
                    $sms->setEtat(Send::ETAT['ATTENTE']);
                    $sms->setDate($date);
                    $sms->setAgency($agency);
                    $this->em->persist($sms);
                }
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Alert d'avis pour loyer avant l'echeance de paiement
     * @param Rent $rent
     * @return void
     */
    public function oneDayBeForRent(Rent $rent)
    {
        try {
            $agency = $rent->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $invoice = $rent->getInvoice();
                $tenant = $invoice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Vous ne disposez que d\'un jour pour payer votre loyer' . $invoice->getLibelle();
                $content = "Nous vous envoyons ce rappel pour vous informer que le paiement de votre loyer est en attente., N° de contrat de bail : " . $invoice->getContract()->getCode() . "Période : " . $invoice->getRent()->getMois()
                    . "Montant du loyer en attente : " . number_format($invoice->getMontant(0, ' ', ' '))
                    . $invoice->getContract()->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Alert concernant le statut d'impaye d'une facture
     * @param Invoice $invoice
     * @return void
     */
    public function unPaidRent(Invoice $invoice)
    {
        try {
            $agency = $invoice->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $tenant = $invoice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Vous avez une facure impayé qui vous attend' . $invoice->getLibelle();

                if ($invoice->getRent()) {
                    $content = "Nous constatons que le paiement de votre loyer n'a pas été reçu à la date convenue., Nous vous prions de bien vouloir résoudre ce paiement en souffrance dans les meilleurs délais.,
                    N° de contrat de bail : " . $invoice->getRent()->getCode() . "Mois : " . $invoice->getRent()->getMois() . "Montant du loyer impayé : " . number_format($invoice->getImpaye(0, ' ', ' '))
                        . $invoice->getRent()->getAgency()->getCountry()->getMonnaieCode();

                    $contact[] = $this->fonctions->indecatif($agency).$telephone;
                    $this->smsService->sms($agency, $title, $content, $contact, $date);
                    $this->em->flush();
                }
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Ajout d'une penalite
     * @param Penality $penality
     * @return void
     */
    public function penality(Penality $penality)
    {
        try {
            $agency = $penality->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $invoice = $penality->getInvoice();
                $tenant = $invoice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Paiement : ' . $invoice->getLibelle();
                $content = "Nous vous informons que, en raison de votre non-respect des délais de paiement énoncés dans votre contrat de location, une pénalité sera appliquée.,
                N° de contrat de bail : " . $penality->getInvoice()->getcontract()->getCode() . "Libellé : " . $penality->getLibelle() . "Montant de la pénalité : " . number_format($penality->getMontant(0, ' ', ' '))
                    . $penality->getInvoice()->getContract()->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Renouvellement du contrat
     * @param Renew $renew
     * @return void
     */
    public function renew(Renew $renew)
    {
        try {
            $agency = $renew->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $tenant =  $renew->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Renouvellement de votre contrat' . $renew->getContract()->getLibelle();
                $content = "Nous vous avons le plaisir de vous annoncer que votre contrat de bail a été renouvelé avec succès.,
                N° de contrat de bail : " . $renew->getcontract()->getCode() . "Bien concerné : " . $renew->getContract()->getRental()->getHouse()->getNom() . "Pérodicité : " . $renew->getdate() - $renew->getDateFin()
                    . "Montant facture renouvellement: " . number_format($renew->getInvoice()->getMontant(0, ' ', ' ')) . $renew->getContract()->getAgency()->getCountry()->getMonnaieCode()
                    . "Montant du loyer: " . number_format($renew->getLoyer(0, ' ', ' ')) . $renew->getContract()->getAgency()->getCountry()->getMonnaieCode();
                $contact[] =  $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Résiliation du contrat
     * @param Terminate $terminate
     * @return void
     */
    public function terminate(Terminate $terminate)
    {
        try {
            $agency = $terminate->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $tenant = $terminate->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Résiliation de votre contrat' . $terminate->getContract()->getLibelle();
                $content = "Nous vous informons que votre contrat de bail a été résilié avec succès.,
                N° de contrat de bail : " . $terminate->getCode() . "Pérodicité : " . $terminate->getContract()->getPeriodicite() . "Date de Résiliation : " . $terminate->getdate()
                    . "Montant de la facture de résiliation : " . number_format($terminate->getMontant(0, ' ', ' ')) . $terminate->getContract()->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Etat des lieux
     * @param Inventory $inventory
     * @return void
     */
    public function inventory(Inventory $inventory)
    {
        try {
            $agency = $inventory->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $tenant = $inventory->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Résiliation de votre contrat' . $inventory->getContract()->getLibelle();
                $content = "Nous vous informons que votre état des lieux a été enregistrés avec succès pour un suivi des équipements de votre logement.,
                Contrat : " . $inventory->getContract()->getLibelle() . "Date : " . $inventory->getCreatedAt() . "locative concerné : Porte N° " . $inventory->getContract()->getRental()->getLibelle();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }

    /**
     * Quittance de loyer
     * @param Rent $rent
     * @return void
     */
    public function rent(Rent $rent)
    {
        try {
            $agency = $rent->getAgency();
            $invoice = $rent->getInvoice();
            if ($this->fonctions->checkNotif($agency)) {
                $tenant = $invoice->getContract()->getTenant();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $tenant->getTelephone();
                $title = 'Quittance de loyer' . $invoice->getContract()->getLibelle();
                $content = "Nous vous informons que, suite au paiement intégral de votre loyer, vous recevrez votre quittance.,
                N° de la quittance : " . $invoice->getRent()->getCode() . "Libellé : " . $invoice->getRent()->getMois() . "Date de paiement : " . $invoice->getPayments()->last()->getDate()->format('d-m-Y')
                    . "Montant du loyer : " . number_format($invoice->getRent()->getMontant(0, ' ', ' ')) . $invoice->getContract()->getAgency()->getCountry()->getMonnaieCode()
                    . "Effectué par : " . $invoice->getContract()->getTenant()->getNom();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            return $this->msgError;
        }
    }
}
