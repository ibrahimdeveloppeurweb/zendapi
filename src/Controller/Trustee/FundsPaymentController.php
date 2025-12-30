<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\FundsPaymentManager;
use App\Repository\Client\OwnerCoRepository;
use App\Repository\Trustee\TrusteeRepository;
use App\Repository\Trustee\HomeCoRepository;
use App\Repository\Client\OwnerRepository;

use App\Repository\Trustee\FundsApealRepository;
use App\Repository\Trustee\FundsInvoiceRepository;
use App\Repository\Trustee\FundsPaymentRepository;
use App\Repository\Client\TreasuryRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/fundspayment")
 */
class FundsPaymentController extends AbstractController
{
    private $em;
    private $fundsPaymentManager;
    private $trusteeRepository;
    private $treasuryRepository;
    private $ownerCoRepository;

    public function __construct(
        FundsPaymentManager $fundsPaymentManager,
        TrusteeRepository $trusteeRepository,
        TreasuryRepository $treasuryRepository,
        OwnerCoRepository $ownerCoRepository,
        EntityManagerInterface $em
    ) {
        $this->fundsPaymentManager = $fundsPaymentManager;
        $this->trusteeRepository = $trusteeRepository;
        $this->treasuryRepository = $treasuryRepository;
        $this->ownerCoRepository = $ownerCoRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_funds_payment", methods={"GET"},
     * options={"description"="Liste des reglements", "permission"="FUNDS:PAYMENT:LIST"},)
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustee = null;
        $owner = null;
        $treasury = null;
        $payments = [];

        if(isset($data->syndic) && TypeVariable::is_not_null($data->syndic)){
            $trustee = $this->trusteeRepository
                            ->findOneByUuid($data->syndic);
        }

        if(isset($trustee) && TypeVariable::is_not_null($trustee)){
            $payments = $this->fundsPaymentManager->read($trustee, null);
            return $this->json($payments, 200, [], ['groups' => ['default', 'funds-payment']]);
        }

        if(isset($data->owner) && $data->owner != '' && $data->owner != null && $data->owner != 'null'){
            $owner = $this->ownerCoRepository
                           ->findOneByUuid($data->owner);
        }

        if(isset($owner) && TypeVariable::is_not_null($owner)){
            $payments = $this->fundsPaymentManager->read(null, $owner);
            return $this->json($payments, 200, [], ['groups' => ['default', 'funds-payment']]);
        }

        if(isset($data->treasury) && $data->treasury != '' && $data->treasury != null && $data->treasury != 'null'){
            $treasury = $this->treasuryRepository
                             ->findOneByUuid($data->treasury);
        }

        if(isset($treasury) && TypeVariable::is_not_null($treasury)){
            $payments = $this->fundsPaymentManager->read(null, $owner);
            return $this->json($payments, 200, [], ['groups' => ['default', 'funds-payment']]);
        }
        
        $payments = $this->fundsPaymentManager->read(null, null);
        return $this->json($payments, 200, [], ['groups' => ['default', 'funds-payment']]);
    }



    /**
     * @Route("/{uuid}/show", name="show_funds_payment", methods={"GET"}, 
     * options={"description"="Détails d'un reglement", "permission"="FUNDS:PAYMENT:SHOW"})
     */
    public function show($uuid)
    {
        try {
            $fundsPayment = $this->fundsPaymentManager->readOne($uuid);
            $response = (new JsonHelper($fundsPayment, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funds-payment']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-payment', 'default']]);
    }

    /**
     * @Route("/new", name="new_funds_payment", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau reglement", "permission"="FUNDS:PAYMENT:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $fundsPayment = $this->fundsPaymentManager->create($data, null);
            $response = (new JsonHelper($fundsPayment, 'Le reglement ' . $fundsPayment->getCode() . ' a été réalisé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funds-payment', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-payment', 'default']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_funds_payment", methods={"POST"}, 
     * options={"description"="Modifier un reglement", "permission"="FUNDS:PAYMENT:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());

            $fundsPayment = $this->fundsPaymentManager->update($data, $uuid);
            $response = (new JsonHelper($fundsPayment, 'Le reglement ' . $fundsPayment->getCode() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funds-payment', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-payment', 'default']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_funds_payment", methods={"POST"}, 
     * options={"description"="Valider un reglement", "permission"="FUNDS:PAYMENT:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $fundsPayment = $this->fundsPaymentManager->validate($uuid);
            $response = (new JsonHelper($fundsPayment, 'Le reglement ' . $fundsPayment->getCode() . ' a été validé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['funds-payment', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['funds-payment', 'default']]);
    }



    /**
     * @Route("/{uuid}/delete", name="delete_funds_payment", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer un reglement", "permission"="FUNDS:PAYMENT:DELETE"})
     */
    public function delete($uuid)
    {
        try {
            $code = $this->fundsPaymentManager->delete($uuid);
            $response = (new JsonHelper(true, 'Le reglement N°' . $code . ' a été supprimée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['infrastructure', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['infrastructure', 'default']]);
    }
    
}