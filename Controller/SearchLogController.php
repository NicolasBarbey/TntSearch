<?php

namespace TntSearch\Controller;

use Propel\Runtime\ActiveQuery\Criteria;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Thelia\Controller\Admin\BaseAdminController;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Twig\Environment;
use TntSearch\Model\Map\TntSearchLogTableMap;
use TntSearch\Model\TntSearchLogQuery;

#[Route("/admin/search_log", name: "front_search_log_")]
class SearchLogController extends BaseAdminController
{
    public function __construct(private readonly Environment $twig)
    {
    }

    #[Route("", name: "front_search_log_loop", methods: ["GET"])]
    public function searchLogAdminAction(): Response
    {
        if (null !== $response = $this->checkAuth(AdminResources::MODULE, 'TntSearch', AccessManager::VIEW)) {
            return $response;
        }

        // The module also logs the searches made on customers and orders.
        if (null !== $response = $this->checkAuth(AdminResources::ORDER, [], AccessManager::VIEW)) {
            return $response;
        }

        $searchLogs = TntSearchLogQuery::create()
            ->orderBy(TntSearchLogTableMap::COL_SEARCH_COUNT, Criteria::DESC)
            ->orderBy(TntSearchLogTableMap::COL_NUM_HITS, Criteria::DESC)
            ->find()
            ->toArray();

        return new Response(
            $this->twig->render(
                '@TntSearchModule/backOffice/default-twig/TntSearch/search_log.html.twig',
                ['searchLogs' => $searchLogs]
            )
        );
    }
}
