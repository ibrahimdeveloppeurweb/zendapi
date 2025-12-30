<?php

namespace App\Manager\Admin;

use App\Entity\Admin\Bill;
use App\Entity\Admin\Agency;
use App\Entity\Admin\Package;
use App\Entity\Extra\Setting;
use App\Exception\ExceptionApi;
use App\Entity\Admin\OptionBill;
use App\Entity\Admin\Subscription;
use App\Manager\Admin\PaymentManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\PackageRepository;
use App\Repository\Extra\SettingRepository;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\Admin\SubscriptionRepository;

class SubscriptionManager
{
    private $em;
    private $paymentManager;
    private $agencyRepository;
    private $settingRepository;
    private $packageRepository;
    private $subscriptionRepository;
    public function __construct(
        EntityManagerInterface $em,
        PaymentManager $paymentManager,
        AgencyRepository $agencyRepository,
        PackageRepository $packageRepository,
        SettingRepository $settingRepository,
        SubscriptionRepository $subscriptionRepository
    ) {
        $this->em = $em;
        $this->paymentManager = $paymentManager;
        $this->agencyRepository = $agencyRepository;
        $this->packageRepository = $packageRepository;
        $this->settingRepository = $settingRepository;
        $this->subscriptionRepository = $subscriptionRepository;
    }

    public function create(object $data)
    {
        try {
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $subscription = $this->add($data, $agency, $data->type);
            $this->em->flush();
            return $subscription;
        } catch (ExceptionApi $e) {
            throw new ExceptionApi(
                $e->getMessage(),
                ['msg' => $e->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Ajout de la premiere souscription agence
     * @param Agency $agency
     * @param object $data
     * @throws ExceptionApi
     * @return Subscription
     */
    public function firstSubscription(Agency $agency, object $data)
    {
        try {
            $this->add($data, $agency, 'ABONNEMENT');
        } catch (ExceptionApi $e) {
            throw new ExceptionApi(
                $e->getMessage(),
                ['msg' => $e->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
    }

    /**
     * Modification d'une souscription
     * @param Subscription $subscription
     * @param object $data
     * @throws ExceptionApi
     * @return Subscription
     */
    public function update(Subscription $subscription, object $data): Subscription
    {
        $subscription = $this->subscriptionRepository->findOneByUuid($subscription);
        if (!$subscription) {
            throw new ExceptionApi(
                "Cet abonnement est introuvable.",
                ["msg" => "Cet abonnement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($subscription->getEtat() === Subscription::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Cet reabonnement a été déja validé.",
                ["msg" => "Ce reabonnement a été déja validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        /** @var Package $package */
        $package = $this->packageRepository->findOneByUuid($data->package);
        if (!$package) {
            throw new ExceptionApi("Cette formule introuvable.", ["msg" => "Cette formule introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $mois = $package->getMois();
        $echeance = date("Y-m-d", strtotime($subscription->getDate()->format('Y-m-d') . "+ $mois month"));

        $subscription
            ->setEcheance(new \DateTime($echeance))
            ->setMontant($data->montant)
            ->setPackage($package);
        $this->em->persist($subscription);

        $bill = $subscription->getBill();
        $bill
            ->setEcheance(new \DateTime($echeance))
            ->setMontant($data->montant)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva)
            ->setMontantHt($data->montantHt);
        $this->em->persist($bill);

        $this->em->flush();
        return $subscription;
    }

    /**
     * Ajout de la premiere facture d'agence
     * @param Subscription $subscription
     * @param Agency $agency
     * @param object $data
     * @param string $echeance
     * @param string $date
     * @param string $type
     * @return Bill
     */
    public function firstBill(Subscription $subscription, Agency $agency, object $data, string $echeance, string $date, string $type): Bill
    {
        $bill = new Bill();
        $bill
            ->setDate(new \DateTime($date))
            ->setEcheance(new \DateTime($echeance))
            ->setMontant($data->montant)
            ->setMontantRemise($data->montantRemise)
            ->setMontantTva($data->montantTva)
            ->setMontantHt($data->montantHt)
            ->setEtat(Bill::ETAT['ATTENTE'])
            ->setType(Bill::TYPE[$type])
            ->setAgency($agency)
            ->setSubscription($subscription);
        $this->em->persist($bill);
        if ($data->options && !empty($data->options)) {
            foreach ($data->options as $item) {
                $option = new OptionBill();
                $option
                    ->setLibelle($item->libelle)
                    ->setPrix($item->prix)
                    ->setStatut(OptionBill::STATUT[$item->statut])
                    ->setQte($item->qte)
                    ->setTva($item->tva)
                    ->setTotal($item->total)
                    ->setBill($bill);
                $this->em->persist($option);
            }
        }
        return $bill;
    }

    /**
     * Add function
     * @param object $data
     * @param Agency $agency
     * @param string $type
     * @throws ExceptionApi
     * @return Subscription
     */
    public function add(object $data, Agency $agency, string $type): Subscription
    {
        $this->checkRequirements($data, null);
        /** @var Package $package */
        $package = $this->packageRepository->findOneByUuid($data->package);
        $autrePackage = $this->packageRepository->findOneByUuid($data->autrePackage);
        $setting = $this->settingRepository->findOneBy(['agency' => null]);
        if (!$package) {
            throw new ExceptionApi("Formule introuvable.", ["msg" => "Formule introuvable."], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $mois = $data->mois;
        $day = $setting && $setting->getGrace() ? $setting->getGrace() : 0;
        $date = $type === "REABONNEMENT" ? date("Y-m-d") : (isset($data->date) ? $data->date : (new \DateTime())->format('Y-m-d'));
        $echeance = date("Y-m-d", strtotime($date  . "+ $mois month"));
        $echeanceSub = ($package->getPack() === Package::PACK['FACTURATION']) ? date("Y-m-d", strtotime($echeance  . "+ $day day")) : $echeance;
        $libelle = $type === "REABONNEMENT" ? "Réabonnement" : "Abonnement" . " à la formule " . $package->getLibelle();
        $subscription = new Subscription();
        $subscription
            ->setType($type)
            ->setLibelle($libelle)
            ->setDate(new \DateTime($date))
            ->setEcheance(new \DateTime($echeanceSub))
            ->setMontant($data->montant)
            ->setPackage($package)
            ->setAutre($autrePackage)
            ->setAgency($agency);
        $this->em->persist($subscription);
        $this->firstBill($subscription, $agency, $data, $echeance, $date, $type);
        return $subscription;
    }

    /**
     * Valider une souscription
     * @param string $uuid
     * @throws ExceptionApi
     * @return Subscription
     */
    public function validate(string $uuid): Subscription
    {
        /** @var Subscription $subscription */
        $subscription = $this->subscriptionRepository->findOneByUuid($uuid);
        $this->checkRequirements(null, $subscription);
        $agency = $subscription->getAgency();
        $subscription->setEtat(Subscription::ETAT['VALIDE']);
        $this->em->persist($subscription);
        if ($subscription->getAutre() && $subscription->getAutre()->getType() === Package::TYPE['AUTRE']) {
            if ($subscription->getAutre()->getOptions()) {
                $nbr = 0;
                foreach ($subscription->getAutre()->getOptions() as $pack) {
                    if ($pack->getLibelle() === "SMS") {
                        $nbr = $pack->getNbr();
                    }
                }
                /** @var Setting $settingAgency */
                $setting = $agency->getSetting();
                $setting->setNbrSms($nbr);
                $this->em->persist($setting);
            }
        }
        $agency->setEtat(Agency::ETAT['ACTIF']);
        $this->em->persist($agency);
        $this->em->flush();

        //Envoi de Mail et SMS
        return $subscription;
    }

    /**
     * Supprimer une souscription
     * @param string $uuid
     * @throws ExceptionApi
     * @return void
     */
    public function delete(string $uuid)
    {
        /** @var Subscription $subscription */
        $subscription = $this->subscriptionRepository->findOneByUuid($uuid);
        if (!$subscription) {
            throw new ExceptionApi(
                "Cet abonnement est introuvable.",
                ["msg" => "Cet abonnement est introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        $this->em->remove($subscription);
        $this->em->flush();
    }

    /**
     * Validation
     * @param object|null $data
     * @param Subscription|null $subscription
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(?object $data, ?Subscription $subscription)
    {
        if ($subscription !== null && !empty($subscription) && !$subscription) {
            throw new ExceptionApi(
                "Enregistrememnt introuvable.",
                ["msg" => "Enregistrememnt introuvable."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($subscription !== null && !empty($subscription) && $subscription->getEtat() === Subscription::ETAT['VALIDE']) {
            throw new ExceptionApi(
                "Ce réabonnement a déjà été validé.",
                ["msg" => "Ce réabonnement a déjà été validé."],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if ($data !== null && !empty($data) && !empty($data->options)) {
            $package = $this->packageRepository->findOneByUuid($data->package);
            foreach ($data->options as $value) {
                if ($package->getPack() === Package::PACK['FACTURATION']) {
                    if (!$value->libelle || $value->prix < 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                        throw new ExceptionApi(
                            "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures.",
                            ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
                if ($package->getPack() === Package::PACK['ABONNEMENT']) {
                    if (!$value->libelle || $value->prix <= 0 || $value->qte <= 0 || $value->tva < 0 || $value->remise < 0) {
                        throw new ExceptionApi(
                            "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures.",
                            ["msg" => "Vous devez obligatoirement définir des libellés et des montants pour vos options de factures."],
                            Response::HTTP_UNPROCESSABLE_ENTITY
                        );
                    }
                }
            }
        }
    }
}
