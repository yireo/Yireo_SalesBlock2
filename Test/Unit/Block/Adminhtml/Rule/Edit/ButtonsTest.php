<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Block\Adminhtml\Rule\Edit;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Block\Adminhtml\Rule\Edit\BackButton;
use Yireo\SalesBlock2\Block\Adminhtml\Rule\Edit\DeleteButton;
use Yireo\SalesBlock2\Block\Adminhtml\Rule\Edit\SaveButton;

class ButtonsTest extends TestCase
{
    public function testBackButtonLinksToGrid(): void
    {
        $buttonData = (new BackButton($this->createContext('*/*/', null, 'https://example.com/grid/')))
            ->getButtonData();

        $this->assertSame('Back', (string)$buttonData['label']);
        $this->assertSame("location.href = 'https://example.com/grid/';", $buttonData['on_click']);
    }

    public function testDeleteButtonPostsToDeleteUrl(): void
    {
        $context = $this->createContext('*/*/delete', ['id' => 7], 'https://example.com/delete/id/7/');
        $buttonData = (new DeleteButton($context))->getButtonData();

        $this->assertSame('Delete', (string)$buttonData['label']);
        $escaper = new Escaper();
        $expected = sprintf(
            "deleteConfirm('%s', '%s', {\"data\": {}})",
            $escaper->escapeJs('Are you sure you want to delete this rule?'),
            $escaper->escapeJs('https://example.com/delete/id/7/')
        );
        $this->assertSame($expected, $buttonData['on_click']);
    }

    public function testSaveButtonUrl(): void
    {
        $saveButton = new SaveButton($this->createContext('*/*/save', null, 'https://example.com/save/'));
        $this->assertSame('https://example.com/save/', $saveButton->getButtonUrl());
        $this->assertSame('save primary', $saveButton->getButtonData()['class']);
    }

    private function createContext(string $route, ?array $params, string $url): Context
    {
        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->expects($this->once())->method('getUrl')->with($route, $params)->willReturn($url);

        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->with('id')->willReturn($params['id'] ?? null);

        $context = $this->createMock(Context::class);
        $context->method('getUrlBuilder')->willReturn($urlBuilder);
        $context->method('getRequest')->willReturn($request);
        $context->method('getEscaper')->willReturn(new Escaper());

        return $context;
    }
}
