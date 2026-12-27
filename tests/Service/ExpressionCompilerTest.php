<?php

namespace App\Tests\Service;

use App\Entity\Rule;
use App\Enums\RuleAction;
use App\Service\ExpressionCompiler;
use PHPUnit\Framework\TestCase;

class ExpressionCompilerTest extends TestCase
{
    private function createRule(string $blockAt, string $unblockAt): Rule
    {
        return (new Rule())
            ->setBlockAt(new \DateTimeImmutable($blockAt))
            ->setUnblockAt(new \DateTimeImmutable($unblockAt));
    }

    public function testCompileBlockUsesBlockTimeAndSelectedDays(): void
    {
        $rule = $this->createRule('09:05', '17:30')
            ->setMonday(true)
            ->setWednesday(true)
            ->setFriday(true)
            ->setSunday(true);

        $expression = (new ExpressionCompiler())->compile($rule, RuleAction::ACTION_BLOCK);

        $this->assertSame('5 9 * * 1,3,5,7', $expression);
    }

    public function testCompileUnblockUsesUnblockTimeAndAllDays(): void
    {
        $rule = $this->createRule('09:05', '17:30')
            ->setMonday(true)
            ->setTuesday(true)
            ->setWednesday(true)
            ->setThursday(true)
            ->setFriday(true)
            ->setSaturday(true)
            ->setSunday(true);

        $expression = (new ExpressionCompiler())->compile($rule, RuleAction::ACTION_UNBLOCK);

        $this->assertSame('30 17 * * 1,2,3,4,5,6,7', $expression);
    }

    public function testCompileHandlesMidnightAndNoSelectedDays(): void
    {
        $rule = $this->createRule('00:00', '23:59');

        $expression = (new ExpressionCompiler())->compile($rule, RuleAction::ACTION_BLOCK);

        $this->assertSame('0 0 * * ', $expression);
    }
}
