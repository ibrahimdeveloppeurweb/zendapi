<?php

namespace App\Controller\Client;

use App\Entity\Client\Notice;
use App\Utils\TypeVariable;
use App\Helpers\JsonHelper;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\NoticeManager;
use App\Repository\Client\NoticeRepository;
use App\Repository\Client\TenantRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/notice")
 */
class NoticeController extends AbstractController
{
    private $noticeManager;
    private $noticeRepository;
    private $tenantRepository;
    public function __construct(
        NoticeManager $noticeManager,
        NoticeRepository $noticeRepository,
        TenantRepository $tenantRepository
    ) {
        $this->noticeManager = $noticeManager;
        $this->noticeRepository = $noticeRepository;
        $this->tenantRepository = $tenantRepository;
    }

    /**
     * @Route("/", name="index_notice", methods={"GET"},
     * options={"description"="Liste des avis echeances", "permission"="NOTICE:LIST"})
     */
    public function index(Request $request)
    {
        $data = \json_decode(json_encode($request->query->all()));
        $tenant = null;
        $agency = AgencyHelper::agency($this->getUser());
        if (isset($data->tenant) && TypeVariable::is_not_null($data->tenant)) {
            $tenant = $this->tenantRepository->findOneByUuid($data->tenant);
        }
        if ($tenant) {
            $notices = $this->noticeRepository->findByTenantC($agency, $tenant,$this->getUser());
            return $this->json($notices, 200, [], ['groups' => ['notice']]);
        }
        // $notices = $this->noticeRepository->findBy(['agency' => $agency], ['createdAt' => 'DESC'], 10);
        $notices = $this->noticeRepository->findByAttribution($this->getUser(), $data, $agency, $tenant);
        return $this->json($notices, 200, [], ['groups' => ['notice']]);
    }

    /**
     * @Route("/{uuid}/delete", name="delete_notice", methods={"DELETE"},
     * options={"description"="Supprimer un avis d'echéance", "permission"="NOTICE:DELETE"})
     */
    public function delete(string $uuid)
    {
        try {
            $this->noticeManager->delete($uuid);
            $response = (new JsonHelper(null, 'Supprimé avec succès', 'success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(), 'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ['notice']]);
        }
        return $this->json($response, 200, [], ['groups' => ['notice']]);
    }
}
