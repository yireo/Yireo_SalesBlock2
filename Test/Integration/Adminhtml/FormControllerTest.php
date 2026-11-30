<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Adminhtml;

use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class FormControllerTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_SalesBlock2::rules';
        $this->uri = 'backend/salesblock/rule/form';
    }

    public function testNewRuleFormIsRendered(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('SalesBlock Edit Form', $this->getResponse()->getBody());
        $this->assertStringContainsString('salesblock_rule_form', $this->getResponse()->getBody());
    }

    public function testExistingRuleIsLoadedInForm(): void
    {
        $rule = $this->_objectManager->get(RuleProvider::class)->createRule('test_always', 'foobar', true);
        $this->dispatch($this->uri . '/id/' . $rule->getId());

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('foobar', $this->getResponse()->getBody());
    }
}
