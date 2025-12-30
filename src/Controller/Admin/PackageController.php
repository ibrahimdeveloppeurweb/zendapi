<?php

namespace App\Controller\Admin;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Entity\Admin\Package;
use App\Exception\ExceptionApi;
use App\Manager\Admin\PackageManager;
use App\Repository\Admin\PackageRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


class PackageController extends AbstractController
{
    private $packageManager;
    private $packageRepository;
    public function __construct(
        PackageManager $packageManager,
        PackageRepository $packageRepository
    )
    {
        $this->packageManager = $packageManager;
        $this->packageRepository = $packageRepository;
    }

    /**
     * @Route("/admin/package/", name="index_package", methods={"GET"}, 
     * options={"description"="Liste des formules", "permission"="PACKAGE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        if (
            isset($data->type) && TypeVariable::is_not_null($data->type) &&
            isset($data->etat) && TypeVariable::is_not_null($data->etat) &&
            isset($data->publier) && TypeVariable::is_not_null($data->publier)
        ) {
            $packages = $this->packageRepository->findBy([
                'type' => Package::TYPE[$data->type],
                'etat' => Package::ETAT[$data->etat],
                'publier' => Package::PUBLIER[$data->publier]
            ], ['createdAt' => 'DESC'], 20);
            return $this->json($packages, 200, [], ['groups' => ['package','photo','folder']]);
        }
        if (isset($data->type) && TypeVariable::is_not_null($data->type)) {
            $packages = $this->packageRepository->findBy(['type' => Package::TYPE[$data->type]], ['createdAt' => 'DESC'], 20);
            return $this->json($packages, 200, [], ['groups' => ['package','photo','folder']]);
        }
        if (isset($data->etat) && TypeVariable::is_not_null($data->etat)) {
            $packages = $this->packageRepository->findBy(['etat' => Package::ETAT[$data->etat]], ['createdAt' => 'DESC'], 20);
            return $this->json($packages, 200, [], ['groups' => ['package','photo','folder']]);
        }
        if (isset($data->publier) && TypeVariable::is_not_null($data->publier)) {
            $packages = $this->packageRepository->findBy(['publier' => Package::PUBLIER[$data->publier]], ['createdAt' => 'DESC'], 20);
            return $this->json($packages, 200, [], ['groups' => ['package','photo','folder']]);
        }
        $packages = $this->packageRepository->findBy([], ['createdAt' => 'DESC'], 20);
        return $this->json($packages, 200, [], ['groups' => ['package','photo','folder']]);
    }
    
    /**
     * @Route("/api/private/admin/package/show", name="show_package", methods={"GET"},
     * options={"description"="Details d'une formule", "permission"="PACKAGE:SHOW"})
     */
    public function show(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        try {
            $package = null;
            if (isset($data->uuid) && TypeVariable::is_not_null($data->uuid)){
                $package = $this->packageRepository->findOneByUuid($data->uuid);
            }
            if (!$package) {
                $response = (new JsonHelper($package, 'La formule est introuvable', 'success', 422, []))->serialize();
                return $this->json($response, Response::HTTP_UNPROCESSABLE_ENTITY, [], ['groups' => ['package','photo','folder']]);
            } else {
                $response = (new JsonHelper($package, null, 'success', 200, []))->serialize();
            }
            return $this->json($response, 200, [], ['groups' => ['package','photo','folder']]);
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['package']]);
        }
        return $this->json($package, 200, [], ['groups' => ['package','photo']]);
    }

    /**
     * @Route("/api/private/admin/package/new", name="new_package", methods={"POST"}, 
     * options={"description"="Ajouter une formule", "permission"="PACKAGE:NEW"})
     */
    public function new(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $package = $this->packageManager->create($data);
            $response = (new JsonHelper($package, 'La formule ' . $package->getLibelle() . ' a été ajouté avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) { 
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['package','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['package']]);
    }

    /**
     * @Route("/api/private/admin/package/{package}/edit", name="edit_package", methods={"POST"}, 
     * options={"description"="Modifier une formule", "permission"="PACKAGE:EDIT"})
     */
    public function edit(Request $request, $package)
    {
        try {
            $data = \json_decode($request->getContent());
            $package = $this->packageManager->update($data, $package);
            $response = (new JsonHelper($package, 'La formule ' . $package->getLibelle() . ' à été modifié avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['package','photo','folder']]);
        }
        return $this->json($response, 200, [], ['groups' => ['package']]);
    }

    /**
     * @Route("/api/private/admin/package/{package}/delete", name="delete_package", methods={"DELETE"},
     * options={"description"="Supprimer une formule", "permission"="PACKAGE:DELETE"})
     */
    public function delete(Request $request)
    {
        try {
            $params = $request->attributes->get('_route_params');
            $data = \json_decode(json_encode($params));
            $package = $this->packageManager->delete($data->package);
            $response = (new JsonHelper($package, 'La formule '. $package->getLibelle() .' a été supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['package']]);
        }
        return $this->json($response, 200, [], ['groups' => ['package']]);
    }
}