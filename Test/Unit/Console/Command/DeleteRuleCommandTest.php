<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Console\Command;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Api\RuleRepositoryInterface;
use Yireo\SalesBlock2\Console\Command\DeleteRuleCommand;

class DeleteRuleCommandTest extends TestCase
{
    public function testMissingIdIsRejected(): void
    {
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->never())->method('delete');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Option "id" is missing');
        (new CommandTester(new DeleteRuleCommand($ruleRepository)))->execute([]);
    }

    public function testRuleIsDeleted(): void
    {
        $rule = $this->createMock(RuleInterface::class);
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->once())->method('get')->with(12)->willReturn($rule);
        $ruleRepository->expects($this->once())->method('delete')->with($rule)->willReturn(true);

        $commandTester = new CommandTester(new DeleteRuleCommand($ruleRepository));

        $this->assertSame(Command::SUCCESS, $commandTester->execute(['--id' => '12']));
        $this->assertStringContainsString('Rule has been deleted', $commandTester->getDisplay());
    }
}
