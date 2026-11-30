<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Unit\Console\Command;

use PHPUnit\Framework\Attributes\DataProvider;
use InvalidArgumentException;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Api\RuleRepositoryInterface;
use Yireo\SalesBlock2\Console\Command\NewRuleCommand;
use Yireo\SalesBlock2\Model\Rule\ConditionsValidator;

class NewRuleCommandTest extends TestCase
{
    #[DataProvider('getMissingOptions')]
    public function testMissingOptionsAreRejected(array $options, string $message): void
    {
        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->never())->method('save');

        $command = new NewRuleCommand($ruleRepository, $this->createMock(ConditionsValidator::class));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new CommandTester($command))->execute($options);
    }

    public static function getMissingOptions(): array
    {
        return [
            [['--label' => ' ', '--conditions' => '[]'], 'Option "label" is missing'],
            [['--label' => 'Test', '--conditions' => ' '], 'Conditions are required'],
        ];
    }

    public function testInvalidConditionsAreRejected(): void
    {
        $conditionsValidator = $this->createMock(ConditionsValidator::class);
        $conditionsValidator->method('validate')->willThrowException(new LocalizedException(__('Conditions are invalid')));

        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->expects($this->never())->method('save');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Conditions are invalid');
        (new CommandTester(new NewRuleCommand($ruleRepository, $conditionsValidator)))
            ->execute(['--label' => 'Test', '--conditions' => 'foo']);
    }

    public function testRuleIsCreatedWithValidatedConditions(): void
    {
        $conditionsValidator = $this->createMock(ConditionsValidator::class);
        $conditionsValidator->expects($this->once())
            ->method('validate')
            ->with('[{"name":"ip","value":"127.0.0.1"}]')
            ->willReturn('[{"name":"ip","value":"127.0.0.1"}]');

        $rule = $this->createMock(RuleInterface::class);
        $rule->expects($this->once())->method('setLabel')->with('Test');
        $rule->expects($this->once())->method('setConditions')->with('[{"name":"ip","value":"127.0.0.1"}]');

        $ruleRepository = $this->createMock(RuleRepositoryInterface::class);
        $ruleRepository->method('create')->willReturn($rule);
        $ruleRepository->expects($this->once())->method('save')->with($rule);

        $commandTester = new CommandTester(new NewRuleCommand($ruleRepository, $conditionsValidator));
        $exitCode = $commandTester->execute([
            '--label' => ' Test ',
            '--conditions' => ' [{"name":"ip","value":"127.0.0.1"}] ',
        ]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString('Rule has been created', $commandTester->getDisplay());
    }
}
