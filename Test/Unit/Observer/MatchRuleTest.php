<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Observer\MatchRule;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;

class MatchRuleTest extends TestCase
{
    public function testMatchIsLogged(): void
    {
        $rule = $this->createMock(RuleInterface::class);
        $rule->method('getId')->willReturn(42);
        $rule->method('getFrontendLabel')->willReturn('');

        $match = new RuleMatch('Matched');
        $match->setRule($rule);

        $this->assertLogged('RuleMatch 42 = Matched', $match);
    }

    public function testMatchWithoutRuleIsLogged(): void
    {
        $this->assertLogged('RuleMatch  = Matched', new RuleMatch('Matched'));
    }

    private function assertLogged(string $expectedMessage, RuleMatch $match): void
    {
        $debugger = $this->createMock(Debugger::class);
        $debugger->expects($this->once())->method('debug')->with($expectedMessage);

        $observer = new Observer(['event' => new Event(['match' => $match])]);
        (new MatchRule($debugger))->execute($observer);
    }
}
