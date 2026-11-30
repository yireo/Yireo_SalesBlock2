<?php declare(strict_types=1);

namespace Yireo\SalesBlock2TestFixture\Matcher;

use Magento\Framework\Stdlib\CookieManagerInterface;
use Yireo\SalesBlock2\Api\MatcherInterface;
use Yireo\SalesBlock2\Exception\NoMatchException;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;

class CookieMatcher implements MatcherInterface
{
    public const COOKIE_NAME = 'salesblock_test';

    public function __construct(
        private readonly CookieManagerInterface $cookieManager
    ) {
    }

    public function getCode(): string
    {
        return 'test_cookie';
    }

    public function getName(): string
    {
        return 'Test cookie matcher';
    }

    public function getDescription(): string
    {
        return 'Matches when the cookie "' . self::COOKIE_NAME . '" equals the value (test fixture only)';
    }

    public function match(string $value): RuleMatch
    {
        $cookieValue = (string)$this->cookieManager->getCookie(self::COOKIE_NAME);
        if ($cookieValue === '' || $cookieValue !== $value) {
            throw new NoMatchException(__('No match found'));
        }

        $match = new RuleMatch('Blocked by %cookie%');
        $match->setVariables(['cookie' => $cookieValue]);

        return $match;
    }
}
