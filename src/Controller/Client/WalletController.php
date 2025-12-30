<?php

namespace App\Controller\Client;

use App\Helpers\JsonHelper;
use App\Utils\TypeVariable;
use App\Helpers\AgencyHelper;
use App\Exception\ExceptionApi;
use App\Manager\Client\WalletManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * @Route(path="/api/private/agency/wallet")
 */
class WalletController extends AbstractController
{
    private $walletManager;
    public function __construct(
        WalletManager $walletManager
    ){
        $this->walletManager = $walletManager;
    }
    
    /**
     * @Route("/config", name="config_wallet", methods={"POST"}, 
     * options={"description"="Configuration portefeuille", "permission"="CONFIG:WALLET"})
     */
    public function config(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $agency = $this->walletManager->config($data, $agency);
            $response = (new JsonHelper($agency, 'Wallet configuré avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["agency", "file", "photo", "bb"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["agency", "file", "photo"]]);
    }
    
    /**
     * @Route("/items", name="item_wallet", methods={"POST"}, 
     * options={"description"="Filtre portefeuille", "permission"="ITEM:WALLET"})
     */
    public function items(Request $request)
    {
        try {
            $data = \json_decode($request->getContent());
            $agency = AgencyHelper::agency($this->getUser());
            $datas = $this->walletManager->items($data, $agency);
            $response = (new JsonHelper($datas, 'Wallet filtre avec succès','success', 200, []))->serialize();
        } catch (ExceptionApi $e) {
            $response = (new JsonHelper(null, $e->getMessage(),'bad_request', $e->getCode(), $e->getErrors()))->serialize();
            return $this->json($response, $e->getCode(), [], ['groups' => ["agency", "file", "photo", "opt"]]);
        }
        return $this->json($response, 200, [], ['groups' => ["agency", "file", "photo", "opt"]]);
    }
}
