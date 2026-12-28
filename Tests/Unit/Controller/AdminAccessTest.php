<?php

declare(strict_types=1);

namespace TntSearch\Tests\Unit\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Thelia\Core\HttpFoundation\Request;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Tools\TokenProvider;
use Twig\Environment;
use TntSearch\Controller\ConfigurationController;
use TntSearch\Controller\IndexationController;
use TntSearch\Controller\SearchLogController;
use TntSearch\Search\CatalogueReindexer;
use TntSearch\Service\Provider\IndexationProvider;

/**
 * Every back-office action asks the right before doing anything: an administrator whose profile has no access to the
 * module gets the refusal of checkAuth, and no service is reached.
 */
final class AdminAccessTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string, string, string|null, string, list<mixed>}>
     */
    public static function actions(): iterable
    {
        yield 'search log' => [SearchLogController::class, 'searchLogAdminAction', AdminResources::MODULE, AccessManager::VIEW, []];
        yield 'configuration' => [ConfigurationController::class, 'configuration', AdminResources::MODULE, AccessManager::UPDATE, ['request', 'token']];
        yield 'index generation' => [IndexationController::class, 'generateIndexesAction', AdminResources::MODULE, AccessManager::UPDATE, ['request', 'token', 'indexation', 'reindexer']];
    }

    /**
     * @param class-string $controllerClass
     * @param list<string> $arguments
     */
    #[DataProvider('actions')]
    public function testAnActionIsRefusedWithoutTheRight(string $controllerClass, string $method, string $resource, string $access, array $arguments): void
    {
        $refusal = new Response('forbidden', 403);

        $controller = $this->getMockBuilder($controllerClass)
            ->disableOriginalConstructor()
            ->onlyMethods(['checkAuth'])
            ->getMock();
        $controller->expects(self::once())
            ->method('checkAuth')
            ->with($resource, $resource === AdminResources::MODULE ? 'TntSearch' : [], $access)
            ->willReturn($refusal);

        $services = [
            'request' => new Request(),
            'token' => $this->createMock(TokenProvider::class),
            'indexation' => $this->createMock(IndexationProvider::class),
            'reindexer' => (new \ReflectionClass(CatalogueReindexer::class))->newInstanceWithoutConstructor(),
        ];

        // The twig environment is not reached either: leaving it uninitialised would fail on a render.
        $twig = (new \ReflectionClass(Environment::class))->newInstanceWithoutConstructor();
        $property = (new \ReflectionClass($controllerClass))->hasProperty('twig')
            ? (new \ReflectionClass($controllerClass))->getProperty('twig')
            : null;
        $property?->setValue($controller, $twig);

        $response = $controller->$method(...array_map(static fn (string $name) => $services[$name], $arguments));

        self::assertSame($refusal, $response);
    }
}
