<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Matcher;

use Magento\Framework\Exception\NotFoundException;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Api\MatcherInterface;
use Yireo\SalesBlock2\Matcher\MatcherList;

class MatcherListTest extends TestCase
{
    public function testGetMatchers(): void
    {
        $this->assertSame([], (new MatcherList())->getMatchers());

        $matchers = ['ip' => $this->createMatcher('ip')];
        $this->assertSame($matchers, (new MatcherList($matchers))->getMatchers());
    }

    public function testGetMatcherByCode(): void
    {
        $ip = $this->createMatcher('ip');
        $email = $this->createMatcher('email');

        $this->assertSame($email, (new MatcherList([$ip, $email]))->getMatcherByCode('email'));
    }

    public function testUnknownMatcherThrowsException(): void
    {
        $this->expectException(NotFoundException::class);
        (new MatcherList([$this->createMatcher('ip')]))->getMatcherByCode('IP');
    }

    private function createMatcher(string $code): MatcherInterface
    {
        $matcher = $this->createMock(MatcherInterface::class);
        $matcher->method('getCode')->willReturn($code);

        return $matcher;
    }
}
