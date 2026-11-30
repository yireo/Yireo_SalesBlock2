<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Helper;

use PHPUnit\Framework\Attributes\DataProvider;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Request\Http;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Data;

class DataTest extends TestCase
{
    public function testIsAjax(): void
    {
        $this->assertFalse($this->getHelper(false)->isAjax());
        $this->assertTrue($this->getHelper(true)->isAjax());
    }

    #[DataProvider('getStringToArrayData')]
    public function testStringToArray(string $string, array $expected): void
    {
        $this->assertSame($expected, $this->getHelper(false)->stringToArray($string));
    }

    public static function getStringToArrayData(): array
    {
        return [
            ['', []],
            ['foo', ['foo']],
            ["foo\nbar", ['foo', 'bar']],
            ['foo,bar;baz|qux', ['foo', 'bar', 'baz', 'qux']],
            [" foo ,\tbar\t,,\r\n", ['foo', 'bar']],
            ["\x00foo\x00", ['foo']],
        ];
    }

    private function getHelper(bool $isAjax): Data
    {
        $request = $this->createMock(Http::class);
        $request->method('isAjax')->willReturn($isAjax);

        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);

        return new Data($context);
    }
}
