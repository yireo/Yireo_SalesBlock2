<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Ui;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Ui\Component\Listing\Column\EditAction;

class EditActionTest extends TestCase
{
    public function testEditUrlIsAddedToRules(): void
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())
            ->method('getUrl')
            ->with('salesblock/rule/form', ['id' => 3])
            ->willReturn('https://example.com/admin/salesblock/rule/form/id/3/');

        $column = new EditAction(
            $this->createMock(ContextInterface::class),
            $this->createMock(UiComponentFactory::class),
            $urlBuilder,
            [],
            ['name' => 'actions', 'config' => ['editUrlPath' => 'salesblock/rule/form', 'urlEntityParamName' => 'id']]
        );

        $dataSource = $column->prepareDataSource(['data' => ['items' => [['rule_id' => 3], ['label' => 'No ID']]]]);
        $items = $dataSource['data']['items'];

        $this->assertSame('https://example.com/admin/salesblock/rule/form/id/3/', $items[0]['actions']['view']['href']);
        $this->assertSame('View', (string)$items[0]['actions']['view']['label']);
        $this->assertArrayNotHasKey('actions', $items[1]);
    }

    public function testDefaultsAreUsedWithoutConfig(): void
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())->method('getUrl')->with('#', ['rule_id' => 5])->willReturn('#');

        $column = new EditAction(
            $this->createMock(ContextInterface::class),
            $this->createMock(UiComponentFactory::class),
            $urlBuilder,
            [],
            ['name' => 'actions']
        );

        $column->prepareDataSource(['data' => ['items' => [['rule_id' => 5]]]]);
    }

    public function testEmptyDataSourceIsUntouched(): void
    {
        $column = new EditAction(
            $this->createMock(ContextInterface::class),
            $this->createMock(UiComponentFactory::class),
            $this->createMock(UrlInterface::class)
        );

        $this->assertSame(['data' => []], $column->prepareDataSource(['data' => []]));
    }
}
