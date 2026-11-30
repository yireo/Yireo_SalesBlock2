<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Frontend;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2\Test\Integration\Stub\AlwaysMatchMatcher;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 * @magentoDataFixture Magento/Catalog/_files/second_product_simple.php
 * @magentoConfigFixture current_store checkout/cart/redirect_to_cart 0
 */
class AddToCartBlockedTest extends AbstractController
{
    /**
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testMatchingRuleBlocksAddToCartWithOneMessage(): void
    {
        $this->createMatchingRule();
        $this->addToCart();

        $this->assertSessionMessages($this->equalTo(['Test match']), MessageInterface::TYPE_ERROR);
        $this->assertSame(0, (int)$this->getQuote()->getItemsQty());
    }

    /**
     * @magentoConfigFixture current_store salesblock/settings/enabled 0
     */
    public function testProductIsAddedWhenModuleIsDisabled(): void
    {
        $this->createMatchingRule();
        $this->addToCart();

        $this->assertSessionMessages($this->isEmpty(), MessageInterface::TYPE_ERROR);
        $this->assertSame(1, (int)$this->getQuote()->getItemsQty());
    }

    private function createMatchingRule(): void
    {
        $this->_objectManager->configure([
            MatcherList::class => [
                'arguments' => [
                    'matchers' => [
                        'test_always' => ['instance' => AlwaysMatchMatcher::class],
                    ],
                ],
            ],
        ]);

        $this->_objectManager->get(RuleProvider::class)->createRule(AlwaysMatchMatcher::CODE, '*', true);
    }

    private function addToCart(): void
    {
        $product = $this->_objectManager->get(ProductRepositoryInterface::class)->get('simple2');
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue([
            'qty' => '1',
            'product' => $product->getId(),
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
        ]);

        $this->dispatch('checkout/cart/add');
    }

    private function getQuote()
    {
        return $this->_objectManager->get(CheckoutSession::class)->getQuote();
    }
}
