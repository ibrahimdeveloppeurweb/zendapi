<?php

namespace App\Controller\Web;

use App\Helpers\JsonHelper;
use App\Exception\ExceptionApi;
use App\Repository\Admin\SiteRepository;
use App\Repository\Client\ReservationRepository;
use App\Manager\Web\ReservationWebManager;
use App\Repository\Admin\AgencyRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/site")
 */
class ReservationWebController extends AbstractController
{
    private $siteRepository;
    private $agencyRepository;
    private $reservationManager;
    private $reservationRepository;
    public function __construct(
        SiteRepository $siteRepository,
        AgencyRepository $agencyRepository,
        ReservationRepository $reservationRepository,
        ReservationWebManager $reservationManager
    ) {
        $this->siteRepository = $siteRepository;
        $this->agencyRepository = $agencyRepository;
        $this->reservationRepository = $reservationRepository;
        $this->reservationManager = $reservationManager;
    }

    /**
     * @Route("/reservation", name="web_treservation_new", methods={"POST"},
     * options={"description"="Faire une reservation"})
     */
    public function reservation(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($content->agency);
            $reservation = $this->reservationManager->create($content, $agency);
            $response = (new JsonHelper($reservation, 'la reservation ' . $reservation->getNumero() . ' a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderR', 'reservation', 'prospectP']]);
        }
        return $this->json($response, 200, [], ['groups' => ['folderR', 'reservation', 'file', 'folder']]);
    }

    /**
     * @Route("/prereservation", name="prereservation_web_prospect", methods={"POST"}, 
     * options={"description"="Faire une pre-reservation"})
     */
    public function prereservation(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $data->mode = "WEB";
            $reservation = $this->reservationManager->prereservation($data);
            $response = (new JsonHelper($reservation, 'Votre pre-reservation a été ajouté avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['agency', 'folderR', 'file', 'folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['agency', 'folderR', 'file', 'folder']]);
    }

    /**
     * @Route("/profile", name="web_profile_edit", methods={"POST"},
     * options={"description"="Faire une reservation"})
     */
    public function profile(Request $request)
    {
        try {
            $content = json_decode($request->getContent());
            // dd($content);
            $agency = $this->agencyRepository->findOneByUuid($content->agency);
            $reservation = $this->reservationManager->addProspect($content, $agency);
            $response = (new JsonHelper($reservation, 'La reservation a été ajouté avec succès', 'success', 201, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['folderR', 'photo', 'prospect']]);
        }
        return $this->json($response, 200, [], ['groups' => ['folderR', 'file', 'folder', 'prospect']]);
    }

    /**
     * @Route("/pied_page", name="web_parametre_pied", methods={"POST"},
     * options={"description"="parametrage pied page"})
     */
    public function parametre_pied(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->pied($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * @Route("/service_client", name="web_parametre_service", methods={"POST"},
     * options={"description"="parametrage service client"})
     */
    public function parametre_service(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->service($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * @Route("/logo", name="web_parametre_logo", methods={"POST"},
     * options={"description"="parametrage logo"})
     */
    public function parametre_logo(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->logo($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * @Route("/partenaire", name="web_parametre_partenaire", methods={"POST"},
     * options={"description"="parametrage partenaire"})
     */
    public function parametre_partenaire(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->partenaire($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * @Route("/block", name="web_parametre_bloc", methods={"POST"},
     * options={"description"="parametrage block"})
     */
    public function parametre_block(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->block($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * @Route("/parametre/{agency}", name="web_get_parametre", methods={"GET"},
     * options={"description"="recuperer les paramettre"})
     */
    public function site(Request $request, $agency)
    {
        try {
            $agency = $this->agencyRepository->findOneByUuid($agency);
            $site = $this->siteRepository->findOneByAgency($agency);
            // dd($site);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'folder', 'file', 'photo', 'default']]);
        }
        return $this->json($site, 200, [], ['groups' => ['site', 'folder', 'file', 'photo', 'default']]);
    }

    /**
     * Justificatif d'identité en cours de validité
     * @Route("/identite", name="web_prospect_identité", methods={"POST"},
     * options={"description"="Justificatif d'identité en cours de validité"})
     */
    public function identite(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->identite($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * Justificatif de domicile de - 3 mois
     * @Route("/domicile", name="web_prospect_domicile", methods={"POST"},
     * options={"description"="Justificatif de domicile de - 3 mois"})
     */
    public function domicile(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->domicile($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * Justificatif de situation professionnelle
     * @Route("/situation", name="web_prospect_situation", methods={"POST"},
     * options={"description"="Justificatif de situation professionnelle"})
     */
    public function situation(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->situation($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }

    /**
     * Justificatif de revenus
     * @Route("/revenu", name="web_prospect_revenu", methods={"POST"},
     * options={"description"="Justificatif de revenus"})
     */
    public function revenu(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $block = $this->reservationManager->revenu($data, $agency);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($block, 200, [], ['groups' => ['site', 'default']]);
    }


    /**
     * @Route("/reservation/{reservation}/delete", name="delete_reservation_web", methods={"POST"}, 
     * options={"description"="Supprimer une preservation sur le site", "permission"="RESERVATION:DELETE"})
     */
    public function delete($reservation, Request $request)
    {
        try {
            $this->reservationManager->delete($reservation);
            $response = (new JsonHelper(null, "Votre pré-reservation à été suppirmé avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['site', 'default']]);
    }


    /**
     * @Route("/offre/{offre}/delete", name="delete_offre_reservation_web", methods={"POST"}, 
     * options={"description"="Supprimer une offre de la reservation sur le site", "permission"="RESERVATION:offre:DELETE"})
     */
    public function deleteOffre($offre, Request $request)
    {
        try {
            $this->reservationManager->deleteOffre($offre);
            $response = (new JsonHelper(null, "Offre réservé à été suppirmé avec succès", 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['site', 'default']]);
        }
        return $this->json($response, 200, [], ['groups' => ['site', 'default']]);
    }

}
