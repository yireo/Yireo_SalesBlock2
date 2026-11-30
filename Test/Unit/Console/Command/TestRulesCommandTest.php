<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Console\Command\TestRulesCommand;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;

class TestRulesCommandTest extends TestCase
{
    public function testFailsWithoutRules(): void
    {
        $commandTester = new CommandTester(new TestRulesCommand($this->createRuleHelper([])));

        $this->assertSame(Command::FAILURE, $commandTester->execute([]));
        $this->assertStringContainsString('No rules found', $commandTester->getDisplay());
    }

    public function testSucceedsWithRules(): void
    {
        $ruleHelper = $this->createRuleHelper([$this->createMock(RuleInterface::class)]);
        $commandTester = new CommandTester(new TestRulesCommand($ruleHelper));

        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));
    }

    private function createRuleHelper(array $rules): RuleHelper
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('getRules')->willReturn($rules);

        return $ruleHelper;
    }
}
