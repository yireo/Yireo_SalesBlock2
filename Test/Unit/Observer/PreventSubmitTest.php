<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Observer\PreventSubmit;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Utils\DestroyQuote;

class PreventSubmitTest extends TestCase
{
    public function testNothingHappensWithoutMatch(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willThrowException(new NotFoundException(__('No rule is applicable')));

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->never())->method('addWarningMessage');
        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->never())->method('destroy');

        $observer = new PreventSubmit($ruleHelper, $destroyQuote, $this->createMock(Debugger::class), $messageManager);
        $observer->execute($this->createObserver());
    }

    public function testMatchBlocksSubmit(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willReturn(new RuleMatch('Blocked'));

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->once())->method('addWarningMessage')->with('Blocked');
        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->once())->method('destroy');

        $observer = new PreventSubmit($ruleHelper, $destroyQuote, $this->createMock(Debugger::class), $messageManager);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Blocked');
        $observer->execute($this->createObserver());
    }

    private function createObserver(): Observer
    {
        return new Observer(['event' => new Event(['name' => 'checkout_submit_before'])]);
    }
}
