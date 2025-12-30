<?php

namespace App\Controller\Extra;

use App\Entity\Client\Offre;
use App\Entity\Client\Promotion;
use App\Entity\Client\Subdivision;
use App\Helpers\JsonHelper;
use App\Repository\Admin\AgencyRepository;
use App\Repository\Client\OffreParentRepository;
use App\Repository\Client\OffreRepository;
use App\Repository\Client\PromotionRepository;
use App\Repository\Client\SubdivisionRepository;
use App\Exception\ExceptionApi;
use App\Manager\Extra\FrontSettingsManager;
use App\Repository\Extra\FrontSettingsRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="")
 */
class FrontSettingsController extends AbstractController
{
    private $offreRepository;

    private $agencyRepository;
    private $programmeRepository;
    private $frontSettingsManager;
    private $subdivisionRepository;
    private $offreParentRepository;
    private $frontSettingsRepository;
    public function __construct(
        OffreRepository $offreRepository,
        AgencyRepository $agencyRepository,
        FrontSettingsManager $frontSettingsManager,
        PromotionRepository $programmeRepository,
        SubdivisionRepository $subdivisionRepository,
        OffreParentRepository $offreParentRepository,
        FrontSettingsRepository $frontSettingsRepository
    ) {
        $this->offreRepository = $offreRepository;
        $this->agencyRepository = $agencyRepository;
        $this->programmeRepository = $programmeRepository;
        $this->frontSettingsManager = $frontSettingsManager;
        $this->subdivisionRepository = $subdivisionRepository;
        $this->offreParentRepository = $offreParentRepository;
        $this->frontSettingsRepository = $frontSettingsRepository;
    }

    /**
     * @Route("/fronsettings/activemenus", name="active_menu", methods={"GET"},
     * options={"description"="Liste des menus actifs"})
     */
    public function getActiveMenus(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid(
                $requestData->agency
            );
            $frontSettingss = $this->frontSettingsRepository->findOneBy([
                "agency" => $agency,
            ]);
            $promotions = $this->programmeRepository->findBy([
                "agency" => $agency,
            ]);
            $lotissements = $this->subdivisionRepository->findBy([
                "agency" => $agency,
            ]);
            if ($agency && $frontSettingss) {
                $menuItems = $frontSettingss->getActiveMenus();
                if (key_exists("programme", $menuItems)) {
                    $menuItems["programme"]["children"] = array_map(function (
                        Promotion $promotion
                    ) {
                        if (count($promotion->getSousPromotions()) > 0) {
                            $data = [
                                "title" => $promotion->getLibelle(),
                                "icon" => "home",
                                "active" => false,
                                "right" => true,
                                "type" => "sub",
                                "level" => 2,
                                "order" => 3,
                                "children" => [],
                            ];
                            $data["children"] = array_map(function (
                                Promotion $sousPromotion
                            ) {
                                return [
                                    "title" => $sousPromotion->getLibelle(),
                                    "path" =>
                                        "/templates/corporate/programme/" .
                                        $sousPromotion->getId(),
                                    "type" => "link",
                                ];
                            }, $promotion->getSousPromotions()->toArray());

                            return $data;
                        }
                        return [
                            "title" => $promotion->getLibelle(),
                            "path" =>
                                "/templates/corporate/programme/" .
                                $promotion->getId(),
                            "type" => "link",
                        ];
                    }, $promotions);
                }

                if (key_exists("lotissement", $menuItems)) {
                    $menuItems["lotissement"]["children"] = array_map(function (
                        Subdivision $subdivision
                    ) {
                        return [
                            "title" => $subdivision->getNom(),
                            "path" =>
                                "/templates/corporate/lotissement/" .
                                $subdivision->getId(),
                            "type" => "link",
                        ];
                    }, $lotissements);
                }
                return $this->json(
                    $menuItems,
                    200,
                    [],
                    ["groups" => ["frontSettings"]]
                );
            }
        }
        return $this->json([], 200, [], ["groups" => ["frontSettings"]]);
    }

    /**
     * @Route("/fronsettings/inactivemenus", name="inactive_menu", methods={"GET"},
     * options={"description"="Liste des menus inactifs"})
     */
    public function getInActiveMenus(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid(
                $requestData->agency
            );
            $frontSettingss = $this->frontSettingsRepository->findOneBy([
                "agency" => $agency,
            ]);
            $promotions = $this->programmeRepository->findBy([
                "agency" => $agency,
            ]);
            if ($agency && $frontSettingss) {
                $menuItems = $frontSettingss->getInActiveMenus();
                if (key_exists("programme", $menuItems)) {
                    $menuItems["programme"]["children"] = array_map(function (
                        Promotion $promotion
                    ) {
                        if (count($promotion->getSousPromotions()) > 0) {
                            $data = [
                                "title" => $promotion->getLibelle(),
                                "icon" => "home",
                                "active" => false,
                                "right" => true,
                                "type" => "sub",
                                "level" => 2,
                                "order" => 3,
                                "children" => [],
                            ];
                            $data["children"] = array_map(function (
                                Promotion $sousPromotion
                            ) {
                                return [
                                    "title" => $sousPromotion->getLibelle(),
                                    "path" =>
                                        "/templates/corporate/offres/" .
                                        $sousPromotion->getId(),
                                    "type" => "link",
                                ];
                            }, $promotion->getSousPromotions()->toArray());

                            return $data;
                        }
                        return [
                            "title" => $promotion->getLibelle(),
                            "path" =>
                                "/templates/corporate/offres/" .
                                $promotion->getId(),
                            "type" => "link",
                        ];
                    }, $promotions);
                }
                return $this->json(
                    $menuItems,
                    200,
                    [],
                    ["groups" => ["frontSettings"]]
                );
            }
        }
        return $this->json([], 200, [], ["groups" => ["frontSettings"]]);
    }

    /**
     * @Route("/fronsettings/activeblocks", name="active_blocks", methods={"POST"},
     * options={"description"="Liste des blocs actifs"})
     */
    public function getActiveBlocks(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        $filterData = json_decode($request->getContent());
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid(
                $requestData->agency
            );
            $frontSettingss = $this->frontSettingsRepository->findOneBy([
                "agency" => $agency,
            ]);

            $ventes = $this->offreRepository->findAllByType(
                "VENTE",
                $filterData,
                10
            );
            $locations = $this->offreRepository->findAllByType(
                "LOCATION",
                $filterData,
                10
            );
            if ($agency && $frontSettingss) {
                $menuItems = $frontSettingss->getActiveBlocks();
                if (key_exists("programme", $menuItems)) {
                    $menuItems["programme"][
                        "data"
                    ] = $this->offreRepository->findAllByType(
                        "PROMOTION",
                        $filterData,
                        10
                    );
                }

                if (key_exists("vente", $menuItems)) {
                    $menuItems["vente"]["data"] = $ventes;
                }

                if (key_exists("location", $menuItems)) {
                    $menuItems["location"]["data"] = $locations;
                }

                if (key_exists("lotissement", $menuItems)) {
                    $menuItems["lotissement"][
                        "data"
                    ] = $this->offreRepository->findAllByType(
                        "LOTISSEMENT",
                        $filterData,
                        10
                    );
                }
                return $this->json(
                    $menuItems,
                    200,
                    [],
                    ["groups" => ["offreP:list", "offre:list", "offre"]]
                );
            }
        }
        return $this->json(
            [],
            200,
            [],
            ["groups" => ["offreP:list", "offre:list", "offre"]]
        );
    }

    /**
     * @Route("/fronsettings/inactiveblocks", name="inactive_blocks", methods={"GET"},
     * options={"description"="Liste des blocs inactifs"})
     */
    public function getInActiveBlocks(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid(
                $requestData->agency
            );
            $frontSettingss = $this->frontSettingsRepository->findOneBy([
                "agency" => $agency,
            ]);
            $programmes = $this->programmeRepository->findBy(
                ["agency" => $agency],
                null,
                10
            );
            $lotissements = $this->subdivisionRepository->findBy(
                ["agency" => $agency],
                null,
                10
            );
            $ventes = $this->offreRepository->findBy(
                ["agency" => $agency, "type" => Offre::TYPE["BIEN EN VENTE"]],
                null,
                10
            );
            $locations = $this->offreRepository->findBy(
                ["agency" => $agency, "type" => Offre::TYPE["LOCATIVE"]],
                null,
                10
            );
            if ($agency && $frontSettingss) {
                $menuItems = $frontSettingss->getInactiveBlocks() ?? [];
                if (key_exists("programme", $menuItems)) {
                    $menuItems["programme"]["data"] = $programmes;
                }

                if (key_exists("vente", $menuItems)) {
                    $menuItems["vente"]["data"] = $ventes;
                }

                if (key_exists("location", $menuItems)) {
                    $menuItems["location"]["data"] = $locations;
                }

                if (key_exists("lotissement", $menuItems)) {
                    $menuItems["lotissement"]["data"] = $lotissements;
                }
                return $this->json(
                    $menuItems,
                    200,
                    [],
                    ["groups" => ["frontSettings"]]
                );
            }
        }
        return $this->json([], 200, [], ["groups" => ["frontSettings"]]);
    }

    /**
     * @Route("/fronsettings/sliders", name="sliders", methods={"GET"},
     * options={"description"="Liste des slides"})
     */
    public function getSliders(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid(
                $requestData->agency
            );
            $frontSettings = $this->frontSettingsRepository->findOneBy([
                "agency" => $agency,
            ]);
            $offres = [];
            if ($agency && $frontSettings) {
                $offreUuids = $frontSettings->getSliderSettings();

                foreach ($offreUuids as $key => $uuid) {
                    $offre = $this->offreRepository->findOneByUuid($uuid);
                    if ($offre) {
                        $offres[] = $offre->getList();
                    }
                }
                return $this->json(
                    $offres,
                    200,
                    [],
                    ["groups" => ["offre", "offre:list"]]
                );
            }
        }
        return $this->json([], 200, [], ["groups" => ["offre", "offre:list"]]);
    }

    /**
     * @Route("/fronsettings/offres", name="offres", methods={"GET"},
     * options={"description"="Liste des offres pour les parametres slides"})
     */
    public function getOffres(Request $request)
    {
        $requestData = \json_decode(json_encode($request->query->all()));
        if (isset($requestData->agency)) {
            $agency = $this->agencyRepository->findOneByUuid(
                $requestData->agency
            );
            $frontSettings = $this->frontSettingsRepository->findOneBy([
                "agency" => $agency,
            ]);
            $offres = [];
            if ($agency && $frontSettings) {
                $offrers = $this->offreRepository->findBy([
                    "agency" => $agency,
                ]);
                foreach ($offrers as $key => $offre) {
                    $offres[] = $offre->getList();
                }
                return $this->json(
                    $offres,
                    200,
                    [],
                    ["groups" => ["offre", "offre:list"]]
                );
            }
        }
        return $this->json([], 200, [], ["groups" => ["offre", "offre:list"]]);
    }

    /**
     * @Route("/fronsettings/updatemenus", name="update_menus", methods={"POST"},
     * options={"description"="Mettre à jour le menu"})
     */
    public function updateMenu(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $settings = $this->frontSettingsManager->updateMenus(
                $data,
                $agency
            );
            $response = (new JsonHelper(
                $settings,
                "Menu modifié avec succès",
                "success",
                200,
                []
            ))->serialize();
            return $this->json($response, 200, [], ["groups" => ["city"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(
                null,
                $e->getMessage(),
                "bad_request",
                $e->getCode(),
                $e->getErrors()
            ))->serialize();
            return $this->json(
                $response,
                $e->getCode(),
                [],
                ["groups" => ["city"]]
            );
        }
    }

    /**
     * @Route("/fronsettings/updateblocks", name="update_blocks", methods={"POST"},
     * options={"description"="Mettre à jour les blocks page d'accueil"})
     */
    public function updateBlocks(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $settings = $this->frontSettingsManager->updateBlocks(
                $data,
                $agency
            );
            $response = (new JsonHelper(
                $settings,
                "Blocs modifié avec succès",
                "success",
                200,
                []
            ))->serialize();
            return $this->json($response, 200, [], ["groups" => ["city"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(
                null,
                $e->getMessage(),
                "bad_request",
                $e->getCode(),
                $e->getErrors()
            ))->serialize();
            return $this->json(
                $response,
                $e->getCode(),
                [],
                ["groups" => ["city"]]
            );
        }
    }

    /**
     * @Route("/fronsettings/updateslides", name="update_slides", methods={"POST"},
     * options={"description"="Mettre à jour le slider page d'accueil"})
     */
    public function updateSlides(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = $this->agencyRepository->findOneByUuid($data->agency);
            $settings = $this->frontSettingsManager->updateSlider(
                $data,
                $agency
            );
            $response = (new JsonHelper(
                $settings,
                "Slider modifié avec succès",
                "success",
                200,
                []
            ))->serialize();
            return $this->json($response, 200, [], ["groups" => ["city"]]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(
                null,
                $e->getMessage(),
                "bad_request",
                $e->getCode(),
                $e->getErrors()
            ))->serialize();
            return $this->json(
                $response,
                $e->getCode(),
                [],
                ["groups" => ["city"]]
            );
        }
    }
}
