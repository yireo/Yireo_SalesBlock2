<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Observer\PreventSaveOrder;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Utils\CurrentEmail;
use Yireo\SalesBlock2\Utils\DestroyQuote;

class PreventSaveOrderTest extends TestCase
{
    public function testNothingHappensWithoutOrder(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->expects($this->never())->method('findMatch');

        $this->createObserverInstance($ruleHelper, $this->createMock(CurrentEmail::class), 0)
            ->execute($this->createObserver(null));
    }

    public function testExistingOrderIsSkipped(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->expects($this->never())->method('findMatch');

        $this->createObserverInstance($ruleHelper, $this->createMock(CurrentEmail::class), 0)
            ->execute($this->createObserver($this->createOrder(42)));
    }

    public function testNewOrderWithoutMatchIsSaved(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willThrowException(new NotFoundException(__('No rule is applicable')));

        $currentEmail = $this->createMock(CurrentEmail::class);
        $currentEmail->expects($this->once())->method('setValue')->with('john@example.com');

        $this->createObserverInstance($ruleHelper, $currentEmail, 0)
            ->execute($this->createObserver($this->createOrder(null)));
    }

    public function testNewOrderWithMatchIsBlocked(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willReturn(new RuleMatch('Blocked'));

        $observer = $this->createObserverInstance($ruleHelper, $this->createMock(CurrentEmail::class), 1);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Blocked');
        $observer->execute($this->createObserver($this->createOrder(null)));
    }

    private function createObserverInstance(
        RuleHelper $ruleHelper,
        CurrentEmail $currentEmail,
        int $destroyCount
    ): PreventSaveOrder {
        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->exactly($destroyCount))->method('destroy');

        return new PreventSaveOrder($ruleHelper, $destroyQuote, $currentEmail, $this->createMock(Debugger::class));
    }

    private function createOrder(?int $orderId): Order
    {
        $order = $this->createMock(Order::class);
        $order->method('getId')->willReturn($orderId);
        $order->method('getCustomerEmail')->willReturn('john@example.com');

        return $order;
    }

    private function createObserver(?Order $order): Observer
    {
        return new Observer(['event' => new Event(['order' => $order, 'name' => 'sales_order_save_before'])]);
    }
}
