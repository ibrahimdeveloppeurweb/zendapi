<?php

namespace App\Controller\Trustee;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;

use App\Manager\Trustee\TrusteeManager;
use App\Repository\Admin\AgencyRepository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/trustee/trustee")
 */
class TrusteeController extends AbstractController
{
    private $em;
    private $trusteeManager;
    private $agencyRepository;

    public function __construct(
        TrusteeManager $trusteeManager,
        AgencyRepository $agencyRepository,
        EntityManagerInterface $em
    ) {
        $this->trusteeManager = $trusteeManager;
        $this->agencyRepository = $agencyRepository;
        $this->em = $em;
    }

    /**
     * @Route("/", name="index_trustee", methods={"GET"},
     * options={"description"="Liste des syndics", "permission"="TRUSTEE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $trustees = [];
        $agency = null;
        $agency = (isset($data->agency) && TypeVariable::is_not_null($data->agency))?
                            $this->agencyRepository->findOneByUuid($data->agency):
                            AgencyHelper::agency($this->getUser());

        $trustees = $this->trusteeManager->readAll($agency);
        return $this->json($trustees, 200, [], ['groups' => ['trustee',  'photo' ,'file', 'folder', 'default']]);
    }



    /**
     * @Route("/{trusteeUuid}/show", name="show_trustee", methods={"GET"}, 
     * options={"description"="Détails d'un syndic", "permission"="TRUSTEE:SHOW"})
     */
    public function show($trusteeUuid)
    {
        try {
            $trustee = $this->trusteeManager->read($trusteeUuid);
            $response = (new JsonHelper($trustee, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['trustee', 'photo' ,'file', 'folder', 'default']]);
    }

    /**
     * @Route("/new", name="new_trustee", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau syndic", "permission"="TRUSTEE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $trustee = $this->trusteeManager->create($data, $agency);
            $response = (new JsonHelper($trustee, 'Le syndic N°' . $trustee->getCode() . ' a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['trustee', 'default', 'photo' ,'file', 'folder',]]);
    }

    /**
     * @Route("/{trusteeUuid}/edit", name="edit_trustee", methods={"POST"}, 
     * options={"description"="Modifier un syndic", "permission"="TRUSTEE:EDIT"})
     */
    public function edit(Request $request, $trusteeUuid)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $trustee = $this->trusteeManager->update($data, $trusteeUuid, $agency);
            $response = (new JsonHelper($trustee, 'Le syndic N°' . $trustee->getCode() . ' a été modifié avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['trustee', 'default', 'photo' ,'file', 'folder',]]);
    }

    /**
     * @Route("/{trusteeUuid}/delete", name="delete_trustee", methods={"POST","DELETE"}, 
     * options={"description"="Supprimer un syndic", "permission"="TRUSTEE:DELETE"})
     */
    public function delete($trusteeUuid)
    {
        try {
            $code = $this->trusteeManager->delete($trusteeUuid);
            $response = (new JsonHelper(true, 'Le syndic N°' . $code . ' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['trustee', 'default']]);
    }

    /**
     * @Route("/{trusteeUuid}/{year}/stats", name="show_stats_trustee", methods={"GET"}, 
     * options={"description"="Statistiques des appels de charges d'un syndic", "permission"="TRUSTEE:SHOW:STATS"})
     */
    public function fundsApealsStats($trusteeUuid, $year)
    {
        try {
            $data = $this->trusteeManager->fundsApealsStats($trusteeUuid, $year);
            $response = (new JsonHelper($data, 'Requête effectuée avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['trustee', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['trustee', 'funds-apeal', 'default']]);
    }
    
}