<?php

namespace App\Tests\Service;

use App\ApiClient\MultiClient;
use App\Entity\Rule;
use App\Entity\Server;
use App\Enums\RuleAction;
use App\Repository\RuleRepository;
use App\Service\ExpressionCompiler;
use App\Service\ScheduleRunner;
use App\Service\Tracer;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[AllowMockObjectsWithoutExpectations]
class ScheduleRunnerTest extends TestCase
{
    private function createServer(string $host = 'adguard.local'): Server
    {
        return (new Server())
            ->setName('AdGuard')
            ->setSchema('http')
            ->setHost($host)
            ->setUsername('admin')
            ->setPassword('password');
    }

    private function createRule(array $services, array $clients = [], ?Server $server = null): Rule
    {
        $today = strtolower((new \DateTimeImmutable())->format('l'));
        $otherDay = $today === 'monday' ? 'tuesday' : 'monday';

        $rule = (new Rule())
            ->setServices($services)
            ->setClients($clients)
            ->setEnabled(true)
            ->setBlockAt(new \DateTimeImmutable('00:00'))
            ->setUnblockAt(new \DateTimeImmutable('00:00'));
        $rule->{'set' . ucfirst($otherDay)}(true);

        if ($server !== null) {
            $rule->addServer($server);
        }

        return $rule;
    }

    /**
     * @return array{0: ManagerRegistry, 1: ObjectManager}
     */
    private function createRegistry(RuleRepository $repo): array
    {
        $manager = $this->createMock(ObjectManager::class);
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getRepository')->willReturn($repo);
        $registry->method('getManager')->willReturn($manager);

        return [$registry, $manager];
    }

    private function createHttpClient(array &$requests, \Closure $respond): MockHttpClient
    {
        return new MockHttpClient(function (string $method, string $url, array $options = []) use (&$requests, $respond) {
            $requests[] = [
                'method' => $method,
                'url' => $url,
                'authorization' => $options['normalized_headers']['authorization'][0] ?? null,
                'body' => isset($options['body']) ? json_decode($options['body'], true) : null,
            ];

            return $respond($url);
        });
    }

    public function testRunWithoutActiveRulesDoesNothing(): void
    {
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->once())->method('findActiveRules')->willReturn([]);
        $repo->expects($this->never())->method('save');
        [$registry] = $this->createRegistry($repo);

        $requests = [];
        $http = $this->createHttpClient($requests, fn () => $this->fail('No HTTP requests expected'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('info')->with('No Rules to be executed!');

        $runner = new ScheduleRunner(
            new ExpressionCompiler(),
            $registry,
            new MultiClient($http),
            $this->createMock(Tracer::class),
            $logger
        );

        $runner->run();

        $this->assertSame([], $requests);
    }

    public function testRunBlocksServicesGloballyWhenForced(): void
    {
        $rule = $this->createRule(['facebook'], [], $this->createServer());
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->once())->method('findActiveRules')->willReturn([$rule]);
        $repo->expects($this->once())->method('save')->with($rule);
        [$registry, $manager] = $this->createRegistry($repo);
        $manager->expects($this->exactly(2))->method('flush');

        $requests = [];
        $http = $this->createHttpClient($requests, function (string $url) {
            if (str_ends_with($url, '/control/blocked_services/list')) {
                return new MockResponse(json_encode(['youtube', 'facebook']));
            }
            if (str_ends_with($url, '/control/blocked_services/set')) {
                return new MockResponse('', ['http_code' => 200]);
            }

            $this->fail('Unexpected request: ' . $url);
        });

        $tracer = $this->createMock(Tracer::class);
        $tracer->expects($this->once())->method('trace')
            ->with($rule, ['adguard.local' => true], RuleAction::ACTION_BLOCK);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('info')->with('Executing rule ID:');

        $runner = new ScheduleRunner(new ExpressionCompiler(), $registry, new MultiClient($http), $tracer, $logger);
        $runner->run(true, false);

        $this->assertCount(2, $requests);
        $this->assertSame('GET', $requests[0]['method']);
        $this->assertSame('http://adguard.local/control/blocked_services/list', $requests[0]['url']);
        $this->assertSame('Authorization: Basic ' . base64_encode('admin:password'), $requests[0]['authorization']);
        $this->assertSame('POST', $requests[1]['method']);
        $this->assertSame('http://adguard.local/control/blocked_services/set', $requests[1]['url']);
        $this->assertSame(['youtube', 'facebook'], $requests[1]['body']);
        $this->assertSame('Authorization: Basic ' . base64_encode('admin:password'), $requests[1]['authorization']);
        $this->assertInstanceOf(\DateTimeImmutable::class, $rule->getAppliedAt());
    }

    public function testRunUnblocksServicesGloballyWhenForced(): void
    {
        $rule = $this->createRule(['facebook', 'twitter'], [], $this->createServer());
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->once())->method('findActiveRules')->willReturn([$rule]);
        $repo->expects($this->once())->method('save')->with($rule);
        [$registry, $manager] = $this->createRegistry($repo);
        $manager->expects($this->exactly(2))->method('flush');

        $requests = [];
        $http = $this->createHttpClient($requests, function (string $url) {
            if (str_ends_with($url, '/control/blocked_services/list')) {
                return new MockResponse(json_encode(['youtube', 'facebook', 'twitter']));
            }
            if (str_ends_with($url, '/control/blocked_services/set')) {
                return new MockResponse('', ['http_code' => 200]);
            }

            $this->fail('Unexpected request: ' . $url);
        });

        $tracer = $this->createMock(Tracer::class);
        $tracer->expects($this->once())->method('trace')
            ->with($rule, ['adguard.local' => true], RuleAction::ACTION_UNBLOCK);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('info');

        $runner = new ScheduleRunner(new ExpressionCompiler(), $registry, new MultiClient($http), $tracer, $logger);
        $runner->run(false, true);

        $this->assertCount(2, $requests);
        $this->assertSame(['youtube'], $requests[1]['body']);
        $this->assertInstanceOf(\DateTimeImmutable::class, $rule->getAppliedAt());
    }

    public function testRunBlocksServicesForClientsWhenForced(): void
    {
        $rule = $this->createRule(['facebook'], ['laptop'], $this->createServer());
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->never())->method('findActiveRules');
        $repo->expects($this->once())->method('save')->with($rule);
        [$registry, $manager] = $this->createRegistry($repo);
        $manager->expects($this->exactly(2))->method('flush');

        $client = [
            'name' => 'laptop',
            'ids' => ['192.168.1.10'],
            'blocked_services' => ['youtube'],
            'use_global_blocked_services' => false,
        ];
        $requests = [];
        $http = $this->createHttpClient($requests, function (string $url) use ($client) {
            if (str_ends_with($url, '/control/clients')) {
                return new MockResponse(json_encode(['clients' => [$client]]));
            }
            if (str_ends_with($url, '/control/clients/update')) {
                return new MockResponse('', ['http_code' => 200]);
            }

            $this->fail('Unexpected request: ' . $url);
        });

        $tracer = $this->createMock(Tracer::class);
        $tracer->expects($this->once())->method('trace')
            ->with($rule, ['laptop' => ['adguard.local' => true]], RuleAction::ACTION_BLOCK);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('info');

        $runner = new ScheduleRunner(new ExpressionCompiler(), $registry, new MultiClient($http), $tracer, $logger);
        $runner->run(true, false, $rule);

        $this->assertCount(2, $requests);
        $this->assertSame('GET', $requests[0]['method']);
        $this->assertSame('http://adguard.local/control/clients', $requests[0]['url']);
        $this->assertSame('POST', $requests[1]['method']);
        $this->assertSame('http://adguard.local/control/clients/update', $requests[1]['url']);
        $this->assertSame([
            'name' => 'laptop',
            'data' => [
                'name' => 'laptop',
                'ids' => ['192.168.1.10'],
                'blocked_services' => ['youtube', 'facebook'],
                'use_global_blocked_services' => false,
            ],
        ], $requests[1]['body']);
    }

    public function testRunUnblocksServicesForClientsAndFallsBackToGlobalWhenForced(): void
    {
        $rule = $this->createRule(['facebook'], ['laptop'], $this->createServer());
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->once())->method('findActiveRules')->willReturn([$rule]);
        $repo->expects($this->once())->method('save')->with($rule);
        [$registry, $manager] = $this->createRegistry($repo);
        $manager->expects($this->exactly(2))->method('flush');

        $client = [
            'name' => 'laptop',
            'ids' => ['192.168.1.10'],
            'blocked_services' => ['facebook'],
            'use_global_blocked_services' => false,
        ];
        $requests = [];
        $http = $this->createHttpClient($requests, function (string $url) use ($client) {
            if (str_ends_with($url, '/control/clients')) {
                return new MockResponse(json_encode(['clients' => [$client]]));
            }
            if (str_ends_with($url, '/control/clients/update')) {
                return new MockResponse('', ['http_code' => 200]);
            }

            $this->fail('Unexpected request: ' . $url);
        });

        $tracer = $this->createMock(Tracer::class);
        $tracer->expects($this->once())->method('trace')
            ->with($rule, ['laptop' => ['adguard.local' => true]], RuleAction::ACTION_UNBLOCK);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('info');

        $runner = new ScheduleRunner(new ExpressionCompiler(), $registry, new MultiClient($http), $tracer, $logger);
        $runner->run(false, true);

        $this->assertCount(2, $requests);
        $this->assertSame('POST', $requests[1]['method']);
        $this->assertSame([], $requests[1]['body']['data']['blocked_services']);
        $this->assertTrue($requests[1]['body']['data']['use_global_blocked_services']);
    }

    public function testRunExecutesRuleWhenCronExpressionIsDue(): void
    {
        $rule = $this->createRule(['facebook'], [], $this->createServer());
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->once())->method('findActiveRules')->willReturn([$rule]);
        $repo->expects($this->once())->method('save')->with($rule);
        [$registry, $manager] = $this->createRegistry($repo);
        $manager->expects($this->exactly(2))->method('flush');

        $compiler = $this->createMock(ExpressionCompiler::class);
        $compiler->expects($this->exactly(2))->method('compile')
            ->willReturnCallback(
                fn (Rule $r, RuleAction $action) => $action === RuleAction::ACTION_BLOCK ? '* * * * *' : '0 0 31 2 *'
            );

        $requests = [];
        $http = $this->createHttpClient($requests, function (string $url) {
            if (str_ends_with($url, '/control/blocked_services/list')) {
                return new MockResponse(json_encode([]));
            }
            if (str_ends_with($url, '/control/blocked_services/set')) {
                return new MockResponse('', ['http_code' => 200]);
            }

            $this->fail('Unexpected request: ' . $url);
        });

        $tracer = $this->createMock(Tracer::class);
        $tracer->expects($this->once())->method('trace')
            ->with($rule, ['adguard.local' => true], RuleAction::ACTION_BLOCK);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('info');

        $runner = new ScheduleRunner($compiler, $registry, new MultiClient($http), $tracer, $logger);
        $runner->run();

        $this->assertCount(2, $requests);
        $this->assertSame(['facebook'], $requests[1]['body']);
    }

    public function testRunTracesAndLogsClientErrors(): void
    {
        $rule = $this->createRule(['facebook'], [], $this->createServer());
        $repo = $this->createMock(RuleRepository::class);
        $repo->expects($this->once())->method('findActiveRules')->willReturn([$rule]);
        $repo->expects($this->once())->method('save')->with($rule);
        [$registry, $manager] = $this->createRegistry($repo);
        $manager->expects($this->exactly(2))->method('flush');

        $requests = [];
        $http = $this->createHttpClient($requests, fn () => throw new \RuntimeException('boom'));

        $tracer = $this->createMock(Tracer::class);
        $tracer->expects($this->once())->method('trace')
            ->with($rule, ['error' => 'boom'], RuleAction::ACTION_BLOCK, true);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('info')->with('Executing rule ID:');
        $logger->expects($this->once())->method('error')
            ->with('Executing rule ID:', $this->callback(fn ($context) => is_array($context)));

        $runner = new ScheduleRunner(new ExpressionCompiler(), $registry, new MultiClient($http), $tracer, $logger);
        $runner->run(true, false);

        $this->assertInstanceOf(\DateTimeImmutable::class, $rule->getAppliedAt());
    }
}
