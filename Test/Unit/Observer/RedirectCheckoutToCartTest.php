<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Observer;

use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Logger\Debugger;
use Yireo\SalesBlock2\Observer\RedirectCheckoutToCart;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Utils\DestroyQuote;

class RedirectCheckoutToCartTest extends TestCase
{
    public function testMatchRedirectsToCart(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willReturn(new RuleMatch('Blocked'));

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->once())->method('addWarningMessage')->with('Blocked');

        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->once())->method('destroy');

        $actionFlag = $this->createMock(ActionFlag::class);
        $actionFlag->expects($this->once())->method('set')->with('', ActionInterface::FLAG_NO_DISPATCH, true);

        $url = $this->createMock(UrlInterface::class);
        $url->method('getUrl')->with('checkout/cart')->willReturn('https://example.com/checkout/cart/');

        $response = $this->createMock(HttpResponse::class);
        $response->expects($this->once())->method('setRedirect')->with('https://example.com/checkout/cart/');

        $observer = new RedirectCheckoutToCart(
            $ruleHelper,
            $messageManager,
            $destroyQuote,
            $actionFlag,
            $response,
            $url,
            $this->createMock(Debugger::class)
        );
        $observer->execute($this->createObserver());
    }

    public function testNoMatchLetsCheckoutContinue(): void
    {
        $ruleHelper = $this->createMock(RuleHelper::class);
        $ruleHelper->method('findMatch')->willThrowException(new NotFoundException(__('No rule is applicable')));

        $actionFlag = $this->createMock(ActionFlag::class);
        $actionFlag->expects($this->never())->method('set');

        $response = $this->createMock(HttpResponse::class);
        $response->expects($this->never())->method('setRedirect');

        $destroyQuote = $this->createMock(DestroyQuote::class);
        $destroyQuote->expects($this->never())->method('destroy');

        $observer = new RedirectCheckoutToCart(
            $ruleHelper,
            $this->createMock(ManagerInterface::class),
            $destroyQuote,
            $actionFlag,
            $response,
            $this->createMock(UrlInterface::class),
            $this->createMock(Debugger::class)
        );
        $observer->execute($this->createObserver());
    }

    private function createObserver(): Observer
    {
        return new Observer(['event' => new Event(['name' => 'controller_action_predispatch_checkout_index_index'])]);
    }
}
