<?php

namespace App\Controller\Web;

use App\Entity\Client\Offre;
use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Helpers\AgencyHelper;
use App\Manager\Client\ActivityManager;
use App\Manager\Web\ProspectWebManager;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Admin\UserRepository;
use App\Repository\Client\OffreRepository;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\ProspectRepository;
use App\Repository\Client\SubdivisionRepository;
use App\Utils\TypeVariable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


/**
 * @Route(path="/prospect")
 */
class ProspectWebController extends AbstractController
{
    private $lotRepository;
    private $userRepository;
    private $offreRepository;
    private $activityManager;
    private $prospectManager;
    private $agencyRepository;
    private $prospectRepository;
    private $promotionRepository;
    private $subdivisionRepository;
    public function __construct(
        UserRepository $userRepository,
        ActivityManager $activityManager,
        OffreRepository $offreRepository,
        AgencyRepository $agencyRepository,
        ProspectWebManager $prospectManager,
        ProspectRepository $prospectRepository,
        PromotionRepository $promotionRepository,
        SubdivisionRepository $subdivisionRepository
        // OptionOffreRepository $lotRepository,
    ){
        // $this->lotRepository = $lotRepository;
        $this->userRepository = $userRepository;
        $this->offreRepository = $offreRepository;
        $this->activityManager = $activityManager;
        $this->prospectManager = $prospectManager;
        $this->agencyRepository = $agencyRepository;
        $this->prospectRepository = $prospectRepository;
        $this->promotionRepository = $promotionRepository;
        $this->subdivisionRepository = $subdivisionRepository;
    }

    /**
     * @Route("/register", name="new_web_prospect", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau prospect sur le web"})
     */
    public function register(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->prospectManager->register($data);
            $response = (new JsonHelper($agency, 'Votre compte Prospect ' . $agency->getNom() . ' a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }

    /**
     * @Route("/agency", name="show_prospect_web_agency", methods={"GET"},  
     * options={"description"="Détails d'une agence a partir de son identifiant sur le web"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $agency = $this->agencyRepository->findOneByUuid($data->uuid);
        $site = $agency && $agency->getSite() ? $agency->getSite() : null; 
        $partenaires = [];
        $missions = [];
        if($site && $site->getPartenaires()){
            foreach ($site->getPartenaires() as $key => $item) {
                array_push($partenaires, $item->getPhotoSrc());
            }
        }
        if($site && $site->getMissions()){
            foreach ($site->getMissions() as $key => $item) {
                $missions[$key]['path'] = $item->getPhotoSrc();
                $missions[$key]['libelle'] = $item->getLibelle();
                $missions[$key]['description'] = $item->getDescription();
            }
        }
        $logo = $site && $site->getLogo() ? $site->getLogo()->getPhotoSrc() : null;
        if(!$logo){
            if($agency && $agency->getSetting() ){
                $logo = $agency->getSetting()->getPhotoSrc();
            }
        }

        $array = [];
        $array['agencyKey'] = $agency ? $agency->getUuid() : null;    
        $array['nom'] = $agency ? $agency->getNom() : null;    
        $array['fraisLocation'] = $agency && $agency->getFraisLocation() ? $agency->getFraisLocation() : 0;    
        $array['fraisVente'] = $agency && $agency->getFraisVente() ? $agency->getFraisVente() : 0;    
        $array['isVente'] = $agency ? $agency->getVente() : null;    
        $array['nom'] = $agency ? $agency->getNom() : null;    
        $array['contact'] = $agency ? $agency->getContact() : null;    
        $array['email'] = $agency ? $agency->getEmail() : null;    
        $array['adresse'] = $agency ? $agency->getAdresse() : null;    
        $array['ville'] = $agency ? $agency->getVille() : null;    
        $array['commune'] = $agency ? $agency->getCommune() : null;    
        $array['quartier'] = $agency ? $agency->getQuartier() : null;    
        $array['templates'] = "corporate";    
        $array['site']['missions'] = $missions; 
        $array['site']['partenaires'] = $partenaires; 
        $array['site']['chef'] = $site && $site->getChef() ? $site->getChef() : null;
        $array['site']['logo'] = $logo; 
        $array['site']['firstColor'] = $site && $site->getFirstColor() ? $site->getFirstColor() : null; 
        $array['site']['secondColor'] = $site && $site->getSecondColor() ? $site->getSecondColor() : null; 
        $array['site']['background'] = $site && $site->getBackground() ? $site->getBackground()->getPhotoSrc() : null; 
        return $this->json($array, 200, [], ['groups' => ['agency', 'file', 'folder']]);
    }

    /**
     * @Route("/{uuid}/get_single", name="web_prospect_get_single", methods={"GET"},
     * options={"description"="Recupere un prospecat"})
     */
    public function showProspect(Request $request)
    {
        try {
            $content = \json_decode(json_encode($request->query->all()));
            $user = $this->userRepository->findOneByUuid($content->uuid);
            $prospect = $this->prospectRepository->findOneByUser($user);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderR', 'photo', 'prospect']]);
        }
        return $this->json($prospect, 200, [], ['groups' => ['folderR', 'file', 'folder', 'prospect']]);
    }

    /**
     * @Route("/{id}/user", name="show_prospect_user", methods={"GET"},  
     * options={"description"="Détails d'un prospect a partir de l identifiant son user sur le web"})
     */
    public function prospectUser(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $user = $this->userRepository->findOneByUuid($data->id);
        $prospect = $this->prospectRepository->findOneByUser($user);
        return $this->json($prospect, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/edit", name="show_prospect_web", methods={"POST"},  
     * options={"description"="Modifier les information d'un prospect sur le web"})
     */
    public function edit(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->prospectManager->edit($data);
            $response = (new JsonHelper($agency, 'La modification a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['prospect', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['prospect', 'file', 'folder']]);
    }

    /**
     * @Route("/offre", name="list_offre_web", methods={"GET"},  
     * options={"description"="Liste des offres a afficher sur le sites web"})
     */
    public function offre(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $offres = [];
        $offres = $this->offreRepository->findByWebMenu($data);
        return $this->json($offres, 200, [], ['groups' => ['offre:list', 'file', 'folder']]);
        
        // if (isset($data->type) && TypeVariable::is_not_null($data->type)) {
        //     $offres = $this->offreRepository->findAllByType($data->type);
        // } else {
        //     $offres = $this->offreRepository->findBy([], ['createdAt' => 'DESC']);
        // }
    }

    /**
     * @Route("/offre_filter", name="filter_offre_web", methods={"POST"},  
     * options={"description"="Filtrer la liste des offres a afficher sur le sites web"})
     */
    public function offre_filter(Request $request)
    {
        $data = \json_decode($request->getContent());
        $offres = [];
        $offres = $this->offreRepository->findAllByType($data->type, $data);
        return $this->json($offres, 200, [], ['groups' => ['offre:list', 'file', 'folder']]);
    }

    /**
     * @Route("/offre_show", name="show_offre_web", methods={"GET"},  
     * options={"description"="Details offre sur le sites web"})
     */
    public function offre_show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $offre = $this->offreRepository->findOneByUuid($data->id);
        return $this->json($offre, 200, [], ['groups' => ['offre:list', 'file', 'folder']]);
    }

    /**
     * @Route("/lots", name="list_lots_web", methods={"POST"},  
     * options={"description"="Liste des lots"})
     */
    public function lots(Request $request)
    {
        $params = $request->attributes->get('_route_params');
        $data = \json_decode(json_encode($params));
        $offres = $this->lotRepository->findBy([], ['createdAt' => 'DESC']);
        return $this->json($offres, 200, [], ['groups' => ['offre', 'file', 'folder']]);
    }

    /**
     * @Route("/programme", name="list_programme_web", methods={"GET"},  
     * options={"description"="Liste des programmes a afficher sur le site web"})
     */
    public function programme(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $promotion = $this->promotionRepository->findBy(["isOffre" => "OUI"]);
        $array = [];
        foreach ($promotion as $value) {
            $array["libelle"] = $value->getSearchableDetail();
            $array["value"] = $value->getUuid();
        }
        $programmes[] = $array;

        return $this->json($programmes, 200, [], ['groups' => ['offre:list', 'file', 'folder']]);
    }

    /**
     * @Route("/lotissement", name="list_lotissement_web", methods={"GET"},  
     * options={"description"="Liste des lotissement a afficher sur le site web"})
     */
    public function lotissement(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $lotissement = $this->subdivisionRepository->findBy(["isOffre" => "OUI"]);
        $array = [];
        foreach ($lotissement as $value) {
            $array["libelle"] = $value->getSearchableDetail();
            $array["value"] = $value->getUuid();
        }
        $lotissements[] = $array;

        return $this->json($lotissements, 200, [], ['groups' => ['offre:list', 'file', 'folder']]);
    }

    /**
     * @Route("/activity/new", name="new_web_activity", methods={"POST"}, 
     * options={"description"="Ajouter un nouveau activity", "permission"="ACTIVITY:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $user = $this->userRepository->findOneByUuid($content->user);
            $agency = $this->agencyRepository->findOneByUuid($content->agency);
            $activity = $this->activityManager->create($content, $agency, $user);
            $response = (new JsonHelper($activity, 'Activité '.$activity->getObjet().' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['activity', 'photo']]);
        }
        return $this->json($response, 200, [], ['groups' => ['activity','photo', 'file', 'folder', 'default']]);
    }
}