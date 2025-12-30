<?php

namespace App\Manager\Web;

use App\Entity\Admin\User;
use App\Entity\Admin\Bill;
use App\Utils\TypeVariable;
use App\Entity\Admin\Agency;
use App\Mailing\AgencyMailing;
use App\Billing\AgencyBilling;
use App\Exception\ExceptionApi;
use App\Entity\Admin\Subscription;
use App\Repository\Admin\BillRepository;
use App\Repository\Admin\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Manager\Admin\SubscriptionManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\ContainerInterface;

class SubscriptionWebManager
{
    private $em;
    private $container;
    private $agencyMailing;
    private $agencyBilling;
    private $billRepository;
    private $userRepository;
    private $subscriptionManager;
    public function __construct(
        EntityManagerInterface $em,
        AgencyBilling $agencyBilling,
        ContainerInterface $container,
        BillRepository $billRepository,
        AgencyMailing $agencyMailing,
        UserRepository $userRepository,
        SubscriptionManager $subscriptionManager
    ) {
        $this->em = $em;
        $this->container = $container;
        $this->agencyMailing = $agencyMailing;
        $this->agencyBilling = $agencyBilling;
        $this->billRepository = $billRepository;
        $this->userRepository = $userRepository;
        $this->subscriptionManager = $subscriptionManager;
    }

    /**
     * Ajouter une souscription
     * @param object $data
     * @return mixed
     */
    public function create(object $data)
    {
        $this->checkRequirements($data, 'SUBSCRIPTION');
        /** @var User $user */
        $user = $this->userRepository->findOneByUuid($data->user);
        /** @var Agency $agency */
        $agency = $user->getAgency();
        /** @var Subscription $subscription */
        $subscription = $this->subscriptionManager->add($data, $agency, $data->type);
        $subscription->setEtat(Subscription::ETAT['VALIDE']);
        $this->em->persist($subscription);
        $this->em->flush();

        //Envoi de Mail/SMS afin de poursuivre l'activation du compte de l'agence.
        $this->agencyMailing->beginnigOfCreate($agency);

        if ($data->mode !== "ESPECE") {
            //Création d'une transaction
            $data->amount = $data->montant;
            $data->operator = $data->mode;
            $data->mobile = $data->contact;
            $data->successUrl = $this->container->getParameter('url_success');
            $data->errorUrl = $this->container->getParameter('url_error');
            $transaction = $this->agencyBilling->transaction($data, $subscription->getBill());

            return $transaction;
        }
        return $subscription;
    }

    /**
     * Ajouter un paiement
     * @param object $data
     * @return array
     */
    public function payment(object $data)
    {
        $this->checkRequirements($data, 'PAYMENT');
        /** @var Bill $bill */
        $bill = $this->billRepository->findOneByUuid($data->bill);
        if (!$bill) {
            throw new ExceptionApi(
                'La facture est introuvable.',
                ['msg' => 'La facture est introuvable.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        //Création d'une transaction
        $data->amount = $data->montant;
        $data->operator = $data->mode;
        $data->mobile = $data->contact;
        $data->successUrl = $this->container->getParameter('url_success') . '' . $data->successUrl;
        $data->errorUrl = $this->container->getParameter('url_success') . '' . $data->errorUrl;

        $transaction = $this->agencyBilling->transaction($data, $bill);
        $this->em->flush();
        return $transaction;
    }

    /**
     * Vaidation
     * @param object $data
     * @param string|null $type
     * @throws ExceptionApi
     * @return void
     */
    public function checkRequirements(object $data, ?string $type)
    {
        if (!isset($data->contact)) {
            throw new ExceptionApi(
                'Le contact est obligatoire.',
                ['msg' => 'Le contact est obligatoire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->montant)) {
            throw new ExceptionApi(
                'Le montant est obligatoire.',
                ['msg' => 'Le montant est obligatoire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (!isset($data->mode)) {
            throw new ExceptionApi(
                'Le mode de paiement est obligatoire.',
                ['msg' => 'Le mode de paiement est obligatoire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (isset($data->montant) && $data->montant < 0) {
            throw new ExceptionApi(
                'Le montant ne peut être inférieur à 0.',
                ['msg' => 'Le montant ne peut être inférieur à 0.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }
        if (isset($type) && TypeVariable::is_not_null($type)) {
            if ($type === 'PAYMENT' && $data->mode === "ESPECE") {
                throw new ExceptionApi(
                    'Vous ne pouvez effectuer un paiement en espèse depuis votre interface.',
                    ['msg' => 'Vous ne pouvez effectuer un paiement en espèse depuis votre interface.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }
    }
}
