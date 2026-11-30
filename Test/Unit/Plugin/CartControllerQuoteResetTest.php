<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Plugin;

use Magento\Checkout\Controller\Cart\Index as CartController;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Plugin\CartControllerQuoteReset;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Utils\DestroyQuote;

class CartControllerQuoteResetTest extends TestCase
{
    public function testMatchDestroysQuote(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willReturn(new RuleMatch('Blocked'));

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->once())->method('addWarningMessage')->with('Blocked');

        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->once())->method('destroy');

        $plugin = new CartControllerQuoteReset(
            $ruleHelper,
            $messageManager,
            $destroyQuote,
            $this->createMock(Debugger::class)
        );
        $this->assertNull($plugin->beforeExecute($this->createMock(CartController::class)));
    }

    public function testNoMatchKeepsQuote(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willThrowException(new NotFoundException(__('No rule is applicable')));

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->never())->method('addWarningMessage');

        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->never())->method('destroy');

        $debugger = $this->createMock(Debugger::class);
        $debugger->expects($this->once())->method('debug');

        $plugin = new CartControllerQuoteReset($ruleHelper, $messageManager, $destroyQuote, $debugger);
        $this->assertNull($plugin->beforeExecute($this->createMock(CartController::class)));
    }
}
