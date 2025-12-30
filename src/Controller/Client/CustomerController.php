<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\CustomerManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\CustomerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/customer")
 */
class CustomerController extends AbstractController
{
    private $userRepository;
    private $customerManager;
    private $contraintManager;
    private $customerRepository;
    public function __construct(
        UserRepository $userRepository,
        CustomerManager $customerManager,
        ContraintManager $contraintManager,
        CustomerRepository $customerRepository
    )
    {
        $this->userRepository = $userRepository;
        $this->customerManager = $customerManager;
        $this->contraintManager = $contraintManager;
        $this->customerRepository = $customerRepository;
    }

    /**
     * @Route("/", name="index_customer", methods={"GET"},
     * options={"description"="Liste des clients", "permission"="CUSTOMER:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $customers = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            if(isset($data->all) && TypeVariable::is_not_null($data->all) && $data->all === 'ALL'){
                $customers = $this->customerRepository->findBy(['agency' => $agency]);
                return $this->json($customers, 200, [], ['groups' => ['customer', 'file', 'folder']]);
            }
            $customers = $this->customerManager->customerList($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['customer']]);
        }
        return $this->json($customers, 200, [], ['groups' => ['customer','file','folder']]);   
    }

    /**
     * @Route("/new", name="new_customer_new_new", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau client", "permission"="CUSTOMER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $customer = $this->customerManager->create($content, $agency, null,false);
            $response = (new JsonHelper($customer, 'le client '.$customer->getNom().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['customer', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['customer', 'file', 'folder']]);
    }

    /**
     * @Route("/{customer}/edit", name="edit_customer", methods={"POST"}, 
     * options={"description"="Modifier un client", "permission"="CUSTOMER:EDIT"})
    */
    public function edit(Request $request, $customer)
    {  
        try {
            $data = \json_decode($request->getContent());
            $customer = $this->customerManager->update($customer, $data);
            $response = (new JsonHelper($customer, 'le client '.$customer->getNom().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['customer', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => 'default']);
    }

    /**
     * @Route("/dash/viewer", name="customer_dash_viewer", methods={"POST"},
     * options={"description"="Visualiser les donnees dans le tableau de bord widget Proprietaire", "permission"="CUSTOMER:DASH:VIEWER"})
     */
    public function viewer(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $customers = $this->customerRepository->findByDashViewer($agency, $content);
            $response = (new JsonHelper($customers, 'Requete effectuer avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['customer', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['customer', 'file', 'folder']]);
    }


    /**
     * @Route("/show", name="show_customer", methods={"GET"},
     * options={"description"="Détails d'un client", "permission"="CUSTOMER:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $customer = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $customer = $this->customerRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $customer = $user->getCustomer();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['customer']]);
        }
        return $this->json($customer, 200, [], ['groups' => ['customer', 'file', 'folder']]);
    }

    /**
     * @Route("/{customer}/delete", name="delete_customer", methods={"DELETE"}, 
     * options={"description"="Supprimer un client", "permission"="CUSTOMER:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->customerRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->customer]);
        try {
            $nom = $check ? $check->getNom() : '';
            $this->customerManager->delete($data->customer, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'Le client ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['customer', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }

}
