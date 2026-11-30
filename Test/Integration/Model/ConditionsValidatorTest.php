<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Model\Rule\ConditionsValidator;
use Yireo\SalesBlock2\Test\Integration\Stub\AlwaysMatchMatcher;

/**
 * @magentoAppIsolation enabled
 */
class ConditionsValidatorTest extends TestCase
{
    public function testMatchersFromDiAreAccepted(): void
    {
        $this->assertSame(
            '[{"name":"test_always","value":"*"}]',
            $this->createValidator()->validate('[{"name":"test_always","value":"*"}]')
        );
    }

    public function testUnknownMatcherIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unknown matcher "does_not_exist"');
        $this->createValidator()->validate('[{"name":"does_not_exist","value":"*"}]');
    }

    private function createValidator(): ConditionsValidator
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->configure([
            MatcherList::class => [
                'arguments' => [
                    'matchers' => [
                        'test_always' => ['instance' => AlwaysMatchMatcher::class],
                    ],
                ],
            ],
        ]);

        return $objectManager->create(ConditionsValidator::class, [
            'matcherList' => $objectManager->create(MatcherList::class),
        ]);
    }
}
