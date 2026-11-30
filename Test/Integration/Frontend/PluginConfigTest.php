<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Frontend;

use Magento\Checkout\Controller\Cart\Index as CartController;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Plugin\CartControllerQuoteReset;
use Yireo\SalesBlock2\Plugin\PreventAddToQuote;

class PluginConfigTest extends TestCase
{
    /**
     * @magentoAppArea frontend
     */
    public function testPreventAddToQuoteTargetsQuoteModel(): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginList::class);
        $plugins = $pluginList->get(Quote::class, []);
        $this->assertArrayHasKey('salesblock_prevent_add_quote', $plugins);
        $this->assertSame(PreventAddToQuote::class, $plugins['salesblock_prevent_add_quote']['instance']);

        $interfacePlugins = $pluginList->get(CartInterface::class, []);
        $this->assertArrayNotHasKey('salesblock_prevent_add_quote', $interfacePlugins);
    }

    /**
     * @magentoAppArea frontend
     */
    public function testCartControllerPluginIsActiveInFrontend(): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginList::class);

        $cartPlugins = $pluginList->get(CartController::class, []);
        $this->assertSame(
            CartControllerQuoteReset::class,
            $cartPlugins['salesblock_cart_controller_quote_reset']['instance'] ?? null
        );
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testPluginsAreNotActiveInAdmin(): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginList::class);

        $this->assertArrayNotHasKey('salesblock_prevent_add_quote', $pluginList->get(Quote::class, []));
        $this->assertArrayNotHasKey(
            'salesblock_cart_controller_quote_reset',
            $pluginList->get(CartController::class, [])
        );
    }
}
