<?php

declare(strict_types=1);

namespace TntSearch\Tests\Unit\Hook;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Core\Event\Hook\HookRenderBlockEvent;
use Thelia\Core\Security\SecurityContext;
use TntSearch\Hook\BackHook;

/**
 * The menu link of the module only shows to an administrator who may see the module.
 */
final class BackHookTest extends TestCase
{
    public function testTheMenuLinkIsHiddenWithoutTheRightToSeeTheModule(): void
    {
        // No administrator in the session: the context refuses every right.
        $securityContext = new SecurityContext(new RequestStack());

        $hook = (new \ReflectionClass(BackHook::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(BackHook::class, 'securityContext'))->setValue($hook, $securityContext);

        $reports = new HookRenderBlockEvent('main.top-menu-reports');

        $hook->onMainTopMenuReports($reports);

        self::assertCount(0, $reports->get());
    }
}
