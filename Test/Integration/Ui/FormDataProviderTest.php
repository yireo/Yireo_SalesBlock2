<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Ui;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;
use Yireo\SalesBlock2\Ui\Component\Form\DataProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class FormDataProviderTest extends TestCase
{
    public function testRulesAreKeyedByRuleId(): void
    {
        $rule = Bootstrap::getObjectManager()->get(RuleProvider::class)->createRule('ip', '127.0.0.1', true);

        $data = $this->createDataProvider()->getData();

        $this->assertSame('Test', $data[$rule->getId()]['label']);
        $this->assertSame('[{"name":"ip","value":"127.0.0.1"}]', $data[$rule->getId()]['conditions']);
    }

    public function testPersistedDataIsUsedOnceForNewRule(): void
    {
        $dataPersistor = Bootstrap::getObjectManager()->get(DataPersistorInterface::class);
        $dataPersistor->set('salesblock_rule', ['label' => 'Unsaved', 'conditions' => '{"broken"']);

        $data = $this->createDataProvider()->getData();

        $this->assertSame('Unsaved', $data['']['label']);
        $this->assertNull($dataPersistor->get('salesblock_rule'));
    }

    public function testPersistedDataOverridesExistingRule(): void
    {
        $rule = Bootstrap::getObjectManager()->get(RuleProvider::class)->createRule('ip', '127.0.0.1', true);
        Bootstrap::getObjectManager()->get(DataPersistorInterface::class)
            ->set('salesblock_rule', ['rule_id' => $rule->getId(), 'label' => 'Changed']);

        $data = $this->createDataProvider()->getData();

        $this->assertSame('Changed', $data[$rule->getId()]['label']);
    }

    private function createDataProvider(): DataProvider
    {
        return Bootstrap::getObjectManager()->create(DataProvider::class, [
            'name' => 'salesblock_rule_grid_data_source',
            'primaryFieldName' => 'rule_id',
            'requestFieldName' => 'id',
        ]);
    }
}
