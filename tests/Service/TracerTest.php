<?php

namespace App\Tests\Service;

use App\Entity\Rule;
use App\Entity\Server;
use App\Entity\Trace;
use App\Enums\RuleAction;
use App\Repository\TraceRepository;
use App\Service\Tracer;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class TracerTest extends TestCase
{
    public function testTracePersistsBlockTrace(): void
    {
        $rule = (new Rule())
            ->setServices(['facebook', 'youtube'])
            ->setClients(['laptop']);
        $rule->addServer((new Server())->setHost('adguard.local'));

        $savedTrace = null;
        $repo = $this->createMock(TraceRepository::class);
        $repo->expects($this->once())
            ->method('save')
            ->willReturnCallback(function (Trace $trace) use (&$savedTrace): void {
                $savedTrace = $trace;
            });

        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects($this->once())
            ->method('getRepository')
            ->with(Trace::class)
            ->willReturn($repo);

        (new Tracer($registry))->trace($rule, ['adguard.local' => true], RuleAction::ACTION_BLOCK);

        $this->assertInstanceOf(Trace::class, $savedTrace);
        $this->assertInstanceOf(\DateTimeImmutable::class, $savedTrace->getCreatedAt());
        $this->assertSame('block', $savedTrace->getAct());
        $this->assertSame($rule, $savedTrace->getRule());
        $this->assertSame(['facebook', 'youtube'], $savedTrace->getServices());
        $this->assertSame(['laptop'], $savedTrace->getClients());
        $this->assertSame(['adguard.local'], $savedTrace->getServers());
        $this->assertSame(['adguard.local' => true], $savedTrace->getResult());
        $this->assertFalse($savedTrace->isError());
    }

    public function testTracePersistsUnblockErrorAcrossServers(): void
    {
        $rule = (new Rule())
            ->setServices(['facebook'])
            ->setClients([]);
        $rule->addServer((new Server())->setHost('adguard.local'));
        $rule->addServer((new Server())->setHost('adguard.remote'));

        $savedTrace = null;
        $repo = $this->createMock(TraceRepository::class);
        $repo->expects($this->once())
            ->method('save')
            ->willReturnCallback(function (Trace $trace) use (&$savedTrace): void {
                $savedTrace = $trace;
            });

        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getRepository')->willReturn($repo);

        (new Tracer($registry))->trace($rule, ['error' => 'boom'], RuleAction::ACTION_UNBLOCK, true);

        $this->assertSame('unblock', $savedTrace->getAct());
        $this->assertSame(['adguard.local', 'adguard.remote'], $savedTrace->getServers());
        $this->assertSame(['error' => 'boom'], $savedTrace->getResult());
        $this->assertTrue($savedTrace->isError());
    }
}
