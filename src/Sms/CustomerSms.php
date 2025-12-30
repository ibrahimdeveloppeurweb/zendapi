<?php

namespace App\Sms;

use App\Utils\Fonctions;
use App\Services\SmsService;
use App\Entity\Client\Mutate;
use App\Entity\Client\Customer;
use App\Entity\Client\FolderCustomer;
use App\Entity\Client\FolderTerminate;
use App\Entity\Client\PaymentCustomer;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Extra\SettingSmsRepository;

class CustomerSms
{
    private $em;
    private $fonctions;
    private $smsService;
    private $settingSmsRepository;
    private $messageError = "Les notifications n'ont pas été envoyés";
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
     * Ajout d'un client
     * @param Customer $customer
     * @return void
     */
    public function create(Customer $customer)
    {
        try {
            $agency = $customer->getAgency();
            $sms = $this->settingSmsRepository->findBySetting($agency);
            $date = (new \DateTime('now'))->modify("+2 seconds");
            $telephone = $customer->getTelephone();
            $msgSMS = $sms->getAkwaba();
            $title = 'AKWABA';
            $tab = [
                'Z_NOM' => $customer->getNom(),
                'Z_MDP' => $telephone,
                'Z_LOGIN' => $customer->getEmail(),
            ];
            $contact[] = $this->fonctions->indecatif($agency).$telephone;
            $content = Fonctions::replace($tab, $msgSMS);
            $this->smsService->sms($agency, $title, $content, $contact, $date);
            $this->em->flush();
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Ajout d'un paiement
     * @param PaymentCustomer $payment
     * @return void
     */
    public function payment(PaymentCustomer $payment)
    {
        try {
            $agency = $payment->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $invoice = $payment->getInvoice();
                $country = $agency->getCountry();
                $customer = $payment->getInvoice()->getType() === "RESILIATION" ? $payment->getInvoice()->getTerminate()->getFolder()->getCustomer()
                    : $payment->getInvoice()->getFolder()->getCustomer();
                $sms = $this->settingSmsRepository->findBySetting($agency);
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $customer->getTelephone();
                $msgSMS = $sms->getPaiement();
                $title = 'Paiement: ' . $invoice->getLibelle();
                $tab = [
                    'Z_NOM' => $customer->getNom(),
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
            // return $this->messageError;
        }
    }

    /**
     * Création du dossier
     * @param FolderCustomer $folderCustomer
     * @return void
     */
    public function folder(FolderCustomer $folderCustomer)
    {
        try {
            $agency = $folderCustomer->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $customer = $folderCustomer->getCustomer();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $customer->getTelephone();
                $title = 'Création de votre dossier N°' . $folderCustomer->getCode();;
                $content = "Nous vous informons que votre dossier de souscription a été créé avec succès., 
                Référence du dossier :" . $folderCustomer->getCode() . "Date de création : " . $folderCustomer->getdate()
                    . "Frais de création : " . number_format($folderCustomer->getMontantFrais(0, ' ', ' ')) . $folderCustomer->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Mutation du dossier
     * @param Mutate $mutate
     * @return void
     */
    public function mutate(Mutate $mutate)
    {
        try {
            $agency = $mutate->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $customer = $mutate->getFolder()->getCustomer();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $customer->getTelephone();
                $title = 'Mutation de votre dossier: ' . $mutate->getCode();
                $content = "Nous vous informons que votre mutation de dossier de souscription a été effectuée avec succès., 
                Référence du dossier :" . $mutate->getCode() . "Date de mutation : " . $mutate->getCreatedAt() . "Montant de la mutation : " . number_format($mutate->getMontant(0, ' ', ' '))
                    . $mutate->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }

    /**
     * Résiliation du dossier
     * @param FolderTerminate $terminate
     * @return void
     */
    public function terminate(FolderTerminate $terminate)
    {
        try {
            $agency = $terminate->getAgency();
            if ($this->fonctions->checkNotif($agency)) {
                $customer = $terminate->getFolder()->getCustomer();
                $date = (new \DateTime('now'))->modify("+2 seconds");
                $telephone = $customer->getTelephone();
                $title = 'Résiliation de votre dossier: ' . $terminate->getCode();
                $content = "Nous vous informons que votre dossier de souscription a été résilié avec succès., 
                Référence du dossier :" . $terminate->getCode() . "Date de résiliation : " . $terminate->getdate() . "Montant de la facture de résiliation : " . number_format($terminate->getMontantAgence(0, ' ', ' '))
                    . $terminate->getAgency()->getCountry()->getMonnaieCode();
                $contact[] = $this->fonctions->indecatif($agency).$telephone;
                $this->smsService->sms($agency, $title, $content, $contact, $date);
                $this->em->flush();
            }
        } catch (\Exception $e) {
            // return $this->messageError;
        }
    }
}
