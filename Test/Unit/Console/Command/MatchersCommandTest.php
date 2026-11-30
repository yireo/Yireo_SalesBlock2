<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\SalesBlock2\Api\MatcherInterface;
use Yireo\SalesBlock2\Console\Command\MatchersCommand;
use Yireo\SalesBlock2\Matcher\MatcherList;

class MatchersCommandTest extends TestCase
{
    public function testOutputsMessageWithoutMatchers(): void
    {
        $commandTester = new CommandTester(new MatchersCommand(new MatcherList([])));

        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));
        $this->assertStringContainsString('No matchers found', $commandTester->getDisplay());
    }

    public function testOutputsAllMatchers(): void
    {
        $matcher = $this->createMock(MatcherInterface::class);
        $matcher->method('getName')->willReturn('IP address');
        $matcher->method('getDescription')->willReturn('Match by IP address');

        $command = new MatchersCommand(new MatcherList([$matcher]));
        $this->assertSame('yireo_salesblock2:matchers', $command->getName());

        $commandTester = new CommandTester($command);
        $this->assertSame(Command::SUCCESS, $commandTester->execute([]));
        $this->assertStringContainsString('IP address: Match by IP address', $commandTester->getDisplay());
    }
}
