<?php

namespace TntSearch\Hook;

use Thelia\Core\Event\Hook\HookRenderBlockEvent;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Hook\BaseHook;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Security\SecurityContext;
use Thelia\Core\Template\Parser\ParserResolver;
use Thelia\Tools\URL;
use TntSearch\TntSearch;

class BackHook extends BaseHook
{
    public function __construct(
        private readonly SecurityContext $securityContext,
        ?EventDispatcherInterface $dispatcher = null,
        ?ParserResolver $parserResolver = null,
    ) {
        parent::__construct($dispatcher, $parserResolver);
    }

    public static function getSubscribedHooks(): array
    {
        return [
            'module.configuration' => [
                ['type' => 'back', 'method' => 'onModuleConfig'],
            ],
            'main.top-menu-reports' => [
                ['type' => 'back', 'method' => 'onMainTopMenuReports'],
            ],
        ];
    }

    public function onModuleConfig(HookRenderEvent $event): void
    {
        $event->add(
            $this->render(
                'TntSearch/module-configuration.html.twig',
                [
                    'on_the_fly_update' => TntSearch::getConfigValue(TntSearch::ON_THE_FLY_UPDATE, true),
                ]
            )
        );
    }

    /**
     * The log of the searches the TntSearch engine served: data of the module, not the "Searched terms" statistics
     * of the core, hence a label that tells them apart.
     */
    public function onMainTopMenuReports(HookRenderBlockEvent $event): void
    {
        if (!$this->canViewSearchLog()) {
            return;
        }

        $event->add(
            [
                'id' => 'search_log_menu_tags',
                'class' => '',
                'url' => URL::getInstance()->absoluteUrl('/admin/search_log'),
                'title' => $this->trans('Searches (TntSearch engine)', [], TntSearch::DOMAIN_NAME),
            ]
        );
    }

    private function canViewSearchLog(): bool
    {
        return $this->securityContext->isGranted(['ADMIN'], [AdminResources::MODULE], ['TntSearch'], [AccessManager::VIEW])
            && $this->securityContext->isGranted(['ADMIN'], [AdminResources::ORDER], [], [AccessManager::VIEW]);
    }
}
