<?php

declare(strict_types=1);

namespace TntSearch\Tests\Integration\Controller;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Model\Admin;
use Thelia\Model\ModuleQuery;
use Thelia\Model\ProfileModule;
use Thelia\Test\FixtureFactory;
use Thelia\Test\WebIntegrationTestCase;
use Thelia\Tests\Support\BackOffice\AdminSessionInjector;

final class SearchLogPageTest extends WebIntegrationTestCase
{
    private ?AdminSessionInjector $injector = null;

    private FixtureFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();

        if (1 !== (int) ModuleQuery::create()->findOneByCode('TntSearch')?->getActivate()) {
            self::markTestSkipped('TntSearch is not active in the test shop: its search log page does not answer.');
        }

        $this->injector = new AdminSessionInjector();
        $this->getService(EventDispatcherInterface::class)->addSubscriber($this->injector);
        $this->factory = new FixtureFactory($this->getPropelConnection());
    }

    protected function tearDown(): void
    {
        if (null !== $this->injector) {
            $this->getService(EventDispatcherInterface::class)->removeSubscriber($this->injector);
            $this->injector->clear();
        }

        parent::tearDown();
    }

    public function testTheSearchLogIsRefusedToAnAdministratorWhoCannotSeeTheOrders(): void
    {
        $this->loginAs($this->adminWithAccessToTheModule([AdminResources::MODULE => [AccessManager::VIEW]]));

        $this->client->request('GET', '/admin/search_log');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheSearchLogIsRefusedToAnAdministratorWithoutAccessToTheModule(): void
    {
        $this->loginAs($this->factory->restrictedAdmin([
            AdminResources::MODULE => [AccessManager::VIEW],
            AdminResources::ORDER => [AccessManager::VIEW],
        ]));

        $this->client->request('GET', '/admin/search_log');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheSearchLogIsShownToAnAdministratorWhoCanSeeTheModuleAndTheOrders(): void
    {
        $this->loginAs($this->adminWithAccessToTheModule([
            AdminResources::MODULE => [AccessManager::VIEW],
            AdminResources::ORDER => [AccessManager::VIEW],
        ]));

        $this->client->request('GET', '/admin/search_log');

        self::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, list<string>> $grants
     */
    private function adminWithAccessToTheModule(array $grants): Admin
    {
        $admin = $this->factory->restrictedAdmin($grants);
        $access = new AccessManager(0);
        $access->build([AccessManager::VIEW]);

        (new ProfileModule())
            ->setProfileId($admin->getProfileId())
            ->setModuleId(ModuleQuery::create()->findOneByCode('TntSearch')->getId())
            ->setAccess($access->getAccessValue())
            ->save($this->getPropelConnection());

        return $admin;
    }

    private function loginAs(Admin $admin): void
    {
        $admin->eraseCredentials();
        $this->injector?->setAdmin($admin);
    }
}
