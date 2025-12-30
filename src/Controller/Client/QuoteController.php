<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Client\Quote;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\QuoteManager;
use App\Repository\Client\QuoteRepository;
use App\Repository\Trustee\TrusteeRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\Client\ProviderRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\Client\ConstructionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/quote")
 */
class QuoteController extends AbstractController
{
    private $constructionRepository;
    private $trusteeRepository;
    private $quoteRepository;
    private $quoteManager;
    private $providerRepository;
    public function __construct(
        ConstructionRepository $constructionRepository,
        TrusteeRepository $trusteeRepository,
        QuoteRepository $quoteRepository,
        ProviderRepository $providerRepository,
        QuoteManager $quoteManager
    ) {
        $this->constructionRepository = $constructionRepository;
        $this->quoteRepository = $quoteRepository;
        $this->trusteeRepository = $trusteeRepository;
        $this->providerRepository = $providerRepository;
        $this->quoteManager = $quoteManager;
    }

    /**
     * @Route("/", name="index_quote", methods={"GET"}, 
     * options={"description"="Liste des devis", "permission"="QUOTE:LIST"})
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
            $trustee = $this->trusteeRepository
                ->findOneByUuid($data->syndic);
        }
        // liste des devis d'un chantier      
        if ($construction) {
            $quotes = $this->quoteRepository->findBy(['agency' => $agency, 'construction' => $construction, 'isBon' => $data->isBon], ['id' => 'DESC']);
            return $this->json($quotes, 200, [], ['groups' => ['quote', 'folder']]);
        }

        // liste des devis d'un prestatiaire
        if ($provider) {
            $quotes = $this->quoteRepository->findBy(['agency' => $agency, 'provider' => $provider, 'isBon' => $data->isBon], ['id' => 'DESC']);
            return $this->json($quotes, 200, [], ['groups' => ['quote', 'folder']]);
        }
        
        // liste speciale des devis de prestation dont le chantier a un financement
        if ($construction && $construction->getFunding() !== null && (isset($data->type) && TypeVariable::is_not_null($data->type))) {
            $quotes = $this->quoteRepository->findBy([
                'agency' => $agency,
                'construction' => $construction,
                'type' => Quote::TYPE[$data->type],
                'isBon' => $data->isBon
            ], ['id' => 'DESC']);
            return $this->json($quotes, 200, [], ['groups' => ['quote', 'folder']]);
        }

        // liste des devis d'un syndic
        if ($trustee) {
            $quotes = $this->quoteRepository->findBy(['agency' => $agency, 'trustee' => $trustee, 'isBon' => $data->isBon], ['id' => 'DESC'], 10);
            return $this->json($quotes, 200, [], ['groups' => ['default', 'quote', 'file', 'folder', 'photo']]);
        }

        $quotes = $this->quoteRepository->findList($data, $agency);
        return $this->json($quotes, 200, [], ['groups' => ['quote', 'folder']]);
    }

    /**
     * @Route("/new", name="new_quote", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau devis", "permission"="QUOTE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $quote = $this->quoteManager->create($data, $agency);
            $response = (new JsonHelper($quote, 'Devis ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote']]);
        }
        return $this->json($response, 200, [], ['groups' => ['quote','folder']]);
    }

    /**
     * @Route("/show", name="quote_show", methods={"GET"}, 
     * options={"description"="Detail d'un devis", "permission"="QUOTE:SHOW"})
     */
    public function show(Request $request)
    {

        $data = \json_decode(json_encode($request->query->all()));
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid))
                $quote = $this->quoteRepository->findOneByUuid($data->uuid);
            if (!$quote) {
                $response = (new JsonHelper($quote, 'Devis introuvable', 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['quote', 'folder']]);
            } else {
                $response = (new JsonHelper($quote, null, 'success', 200, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['quote']]);
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote', 'folder']]);
        }
        return $this->json($quote, 200, [], ['groups' => ['quote', 'photo']]);
    }

    /**
     * @Route("/{uuid}/validate", name="validate_quote", methods={"POST"}, 
     * options={"description"="Validation d'un devis", "permission"="QUOTE:VALIDATE"})
     */
    public function validate($uuid)
    {
        try {
            $quote = $this->quoteManager->validate($uuid);
            $response = (new JsonHelper($quote, 'Devis validé avec succès', 'success', 200, []))->serialize();
            return $this->json($response, 200, [], ['groups' => ['quote']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['quote']]);
    }

    /**
     * @Route("/{uuid}/edit", name="edit_quote", methods={"POST"},
     * options={"description"="Modifier un devis", "permission"="QUOTE:EDIT"})
     */
    public function edit(Request $request, $uuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $quote = $this->quoteManager->update($data, $uuid, $agency);
            $response = (new JsonHelper($quote, 'Modifier avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote']]);
        }
        return $this->json($response, 200, [], ['groups' => ['quote', 'folder']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_quote", methods={"DELETE"},
     * options={"description"="Supprimer un devis", "permission"="QUOTE:DELETE"})
     */
    public function delete($uuid)
    {
        $quote = $this->quoteRepository->findOneByUuid($uuid);
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $quote = $this->quoteManager->delete($quote, $agency);
            $this->getDoctrine()->getManager()->flush();
            $response = (new JsonHelper(null, 'Devis supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['quote','folder']]);
        }
        return $this->json($response, 200, []);
    }

}