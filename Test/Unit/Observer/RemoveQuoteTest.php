<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Observer\RemoveQuote;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Utils\DestroyQuote;

class RemoveQuoteTest extends TestCase
{
    public function testNothingHappensWithoutQuote(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->expects($this->never())->method('findMatch');

        $this->createRemoveQuote($ruleHelper, $this->createDestroyQuote(false, 0))
            ->execute($this->createObserver(null));
    }

    public function testNothingHappensWhileDestroyingQuote(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->expects($this->never())->method('findMatch');

        $this->createRemoveQuote($ruleHelper, $this->createDestroyQuote(true, 0))
            ->execute($this->createObserver($this->createMock(Quote::class)));
    }

    public function testQuoteIsKeptWithoutMatch(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willThrowException(new NotFoundException(__('No rule is applicable')));

        $this->createRemoveQuote($ruleHelper, $this->createDestroyQuote(false, 0))
            ->execute($this->createObserver($this->createMock(Quote::class)));
    }

    public function testQuoteIsDestroyedWithMatch(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willReturn(new RuleMatch('Blocked'));

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->once())->method('addWarningMessage')->with('Blocked');

        $this->createRemoveQuote($ruleHelper, $this->createDestroyQuote(false, 1), $messageManager)
            ->execute($this->createObserver($this->createMock(Quote::class)));
    }

    private function createRemoveQuote(
        RuleHelper $ruleHelper,
        DestroyQuote $destroyQuote,
        ?ManagerInterface $messageManager = null
    ): RemoveQuote {
        return new RemoveQuote(
            $ruleHelper,
            $destroyQuote,
            $this->createMock(Debugger::class),
            $messageManager ?? $this->createMock(ManagerInterface::class)
        );
    }

    private function createDestroyQuote(bool $running, int $destroyCount): DestroyQuote
    {
        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->method('isRunning')->willReturn($running);
        $destroyQuote->expects($this->exactly($destroyCount))->method('destroy');

        return $destroyQuote;
    }

    private function createObserver(?Quote $quote): Observer
    {
        return new Observer(['event' => new Event(['quote' => $quote, 'name' => 'sales_quote_save_after'])]);
    }
}
