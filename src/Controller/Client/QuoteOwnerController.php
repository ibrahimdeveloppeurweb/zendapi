<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\QuoteOwner;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\QuoteOwnerManager;
use App\Repository\Client\QuoteOwnerRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/quoteowner")
 */
class QuoteOwnerController extends AbstractController
{
    private $constructionRepository;
    private $trusteeRepository;
    private $quoteOwnerRepository;
    private $quoteOwnerManager;
    private $providerRepository;
    
    public function __construct(
        ConstructionRepository $constructionRepository,
        TrusteeRepository $trusteeRepository,
        QuoteOwnerRepository $quoteOwnerRepository,
        ProviderRepository $providerRepository,
        QuoteOwnerManager $quoteOwnerManager
    ) {
        $this->constructionRepository = $constructionRepository;
        $this->quoteOwnerRepository = $quoteOwnerRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->providerRepository = $providerRepository;
        $this->quoteOwnerManager = $quoteOwnerManager;
    }

    /**
     * @Route("/", name="index_quote_owner", methods={"GET"}, 
     * options={"description"="Liste des devis propriétaires", "permission"="QUOTE_OWNER:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = AgencyHelper::agency($this->getUser());
        $construction = null;
        $trustee = null;
        $provider = null;
    
        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && (isset($data->type) && TypeVariable::is_not_null($data->type)) && $data->type === "PRESTATION") {
            $construction = $this->constructionRepository->findOneByUuid($data->uuid);
        }

        if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid) && (isset($data->type) && TypeVariable::is_not_null($data->type)) && $data->type === "DEVIS") {
            $provider = $this->providerRepository->findOneByUuid($data->uuid);
        }

        if (isset($data->syndic) && $data->syndic != '' && $data->syndic != null && $data->syndic != 'null') {
            $trustee = $this->trusteeRepository->findOneByUuid($data->syndic);
        }
       
        // liste des devis d'un chantier      
        if ($construction) {
            $quotes = $this->quoteOwnerRepository->findBy(['agency' => $agency, 'construction' => $construction, 'isBon' => $data->isBon], ['id' => 'DESC']);
            return $this->json($quotes, 200, [], ['groups' => ['quote_owner', 'folder']]);
        }

        // liste des devis d'un prestataire (via QuoteProvider)
        if ($provider) {
            // Rechercher les QuoteOwner qui ont un QuoteProvider lié à ce provider
            $quotes = $this->quoteOwnerRepository->findByProvider($agency, $provider, $data->isBon);
            return $this->json($quotes, 200, [], ['groups' => ['quote_owner', 'folder']]);
        }
        
        // liste spéciale des devis de prestation dont le chantier a un financement
        if ($construction && $construction->getFunding() !== null && (isset($data->type) && TypeVariable::is_not_null($data->type))) {
            $quotes = $this->quoteOwnerRepository->findBy([
                'agency' => $agency,
                'construction' => $construction,
                'type' => $data->type,
                'isBon' => $data->isBon
            ], ['id' => 'DESC']);
            return $this->json($quotes, 200, [], ['groups' => ['quote_owner', 'folder']]);
        }

        // liste des devis d'un syndic
        if ($trustee) {
            $quotes = $this->quoteOwnerRepository->findBy([
                'agency' => $agency, 
                'trustee' => $trustee, 
                'isBon' => $data->isBon
            ], ['id' => 'DESC'], 10);
            return $this->json($quotes, 200, [], ['groups' => ['default', 'quote_owner', 'file', 'folder', 'photo']]);
        }

        $quotes = $this->quoteOwnerRepository->findList($data, $agency);
        return $this->json($quotes, 200, [], ['groups' => ['quote_owner', 'folder']]);
    }

    /**
     * @Route("/new", name="new_quote_owner", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau devis propriétaire", "permission"="QUOTE_OWNER:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
           
            $quote = $this->quoteOwnerManager->create($data, $agency);
            $response = (new JsonHelper($quote, 'Devis propriétaire ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote_owner']]);
        }
        return $this->json($response, 200, [], ['groups' => ['quote_owner', 'folder']]);
    }

    /**
     * @Route("/show", name="quote_owner_show", methods={"GET"}, 
     * options={"description"="Détail d'un devis propriétaire", "permission"="QUOTE_OWNER:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $quote = $this->quoteOwnerRepository->findOneByUuid($data->uuid);
            }
            
            if (!$quote) {
                $response = (new JsonHelper($quote, 'Devis propriétaire introuvable', 'error', Response::HTTP_NOT_FOUND, []))->serialize();
                return $this->json($response, Response::HTTP_NOT_FOUND, [], ['groups' => ['quote_owner', 'folder']]);
            } else {
                $response = (new JsonHelper($quote, null, 'success', 200, []))->serialize();
                return $this->json($response, 200, [], ['groups' => ['quote_owner', 'quote_provider', 'quote_option', 'folder']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote_owner', 'folder']]);
        }
    }

    /**
     * @Route("/{uuid}/validate", name="validate_quote_owner", methods={"POST"}, 
     * options={"description"="Validation d'un devis propriétaire", "permission"="QUOTE_OWNER:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $quote = $this->quoteOwnerManager->validate($uuid);
            $response = (new JsonHelper($quote, 'Devis propriétaire validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['quote_owner']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote_owner', 'folder']]);
        }
    }

    /**
     * @Route("/{uuid}/edit", name="edit_quote_owner", methods={"POST"},
     * options={"description"="Modifier un devis propriétaire", "permission"="QUOTE_OWNER:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $quote = $this->quoteOwnerManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($quote, 'Devis propriétaire modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote_owner']]);
        }
        return $this->json($response, 200, [], ['groups' => ['quote_owner', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_quote_owner", methods={"DELETE"},
     * options={"description"="Supprimer un devis propriétaire", "permission"="QUOTE_OWNER:DELETE"})
     */
    public function delete($uuid)
    {
        $quote = $this->quoteOwnerRepository->findOneByUuid($uuid);
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $quote = $this->quoteOwnerManager->delete($quote, $agency);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Devis propriétaire supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote_owner', 'folder']]);
        }
        return $this->json($response, 200, []);
    }
}