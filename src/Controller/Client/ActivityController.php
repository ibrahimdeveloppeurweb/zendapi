<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\ActivityManager;
use App\Manager\Client\ContraintManager;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\ActivityRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route("/api/private/agency/activity")
 */
class ActivityController extends AbstractController
{
    private $activityManager;
    private $userRepository;
    private $contraintManager;
    private $activityRepository;
    public function __construct(
        UserRepository $userRepository,
        ActivityManager $activityManager,
        ContraintManager $contraintManager,
        ActivityRepository $activityRepository
    )  {
        $this->userRepository = $userRepository;
        $this->activityManager = $activityManager;
        $this->contraintManager = $contraintManager;
        $this->activityRepository = $activityRepository;
    }

    /**
     * @Route("/", name="index_activity", methods={"GET"},
     * options={"description"="Liste des activités", "permission"="ACTIVITY:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $activitys = [];
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $this->contraintManager->actif($agency);
            $activitys = $this->activityManager->activityList($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['activity','photo','file','folder', 'default']]);
        }
        return $this->json($activitys, 200, [], ['groups' => ['activity','photo','file','folder', 'default']]);   
    }

    /**
     * @Route("/new", name="new_activity", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau activity", "permission"="ACTIVITY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $agency = AgencyHelper::agency($this->getUser());
            $content = json_decode($request->getContent());
            $activity = $this->activityManager->create($content, $agency, null);
            $response = (new JsonHelper($activity, 'Activité '.$activity->getObjet().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['activity', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['activity','photo', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{activity}/edit", name="edit_activity", methods={"POST"}, 
     * options={"description"="Modifier un activité", "permission"="ACTIVITY:EDIT"})
    */
    public function edit(Request $request, $activity)
    {  
        try {
            $data = \json_decode($request->getContent());
            $activity = $this->activityManager->update($activity, $data);
            $response = (new JsonHelper($activity, 'Activité '.$activity->getObjet().' modifié avec succès','success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['activity', 'photo']]);
        }        
        return $this->json($response, 200, [], ['groups' => ['activity','photo', 'default']]);
    }

    /**
     * @Route("/show", name="show_activity", methods={"GET"},
     * options={"description"="Détails d'une activité", "permission"="ACTIVITY:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $activity = null;
        try {
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)) {
                $activity = $this->activityRepository->findOneByUuid($data->uuid);
            }
            if (isset($data->user) && TypeVariable::is_not_null($data->user)) {
                $user = $this->userRepository->findOneByUuid($data->user);
            }
            if (isset($user) && $user) {
                $activity = $user->getActivity();
            }
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['activity']]);
        }
        return $this->json($activity, 200, [], ['groups' => ['activity','photo', 'file', 'folder', 'default']]);
    }

    /**
     * @Route("/{activity}/delete", name="delete_activity", methods={"DELETE"}, 
     * options={"description"="Supprimer une activité", "permission"="ACTIVITY:DELETE"})
     */
    public function delete(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $check = $this->activityRepository->findOneBy(['agency' => $this->getUser()->getAgency(), 'uuid' => $data->activity]);
        try {
            $nom = $check ? $check->getObjet() : '';
            $this->activityManager->delete($data->activity, $this->getUser()->getAgency());
            $response = (new JsonHelper(null, 'activité ' . $nom . ' supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['activity', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['list']]);
    }
}
