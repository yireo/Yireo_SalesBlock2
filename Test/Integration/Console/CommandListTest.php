<?php declare(strict_types=1);

namespace Yireo\SalesBlock2\Test\Integration\Console;

use Magento\Framework\Console\CommandListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\SalesBlock2\Api\RuleRepositoryInterface;
use Yireo\SalesBlock2\Console\Command\DeleteRuleCommand;
use Yireo\SalesBlock2\Console\Command\NewRuleCommand;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Test\Integration\Stub\AlwaysMatchMatcher;

class CommandListTest extends TestCase
{
    public function testCommandsAreRegistered(): void
    {
        $commandNames = array_map(
            fn (Command $command) => $command->getName(),
            Bootstrap::getObjectManager()->get(CommandListInterface::class)->getCommands()
        );

        foreach ([
            'yireo_salesblock2:matchers',
            'yireo_salesblock2:rules',
            'yireo_salesblock2:rule:new',
            'yireo_salesblock2:rule:delete',
            'yireo_salesblock2:test',
        ] as $commandName) {
            $this->assertContains($commandName, $commandNames);
        }
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testRuleIsCreatedAndDeleted(): void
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

        $tester = new CommandTester($objectManager->create(NewRuleCommand::class));
        $tester->execute(['--label' => 'CLI rule', '--conditions' => '[{"name":"test_always","value":"*"}]']);
        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());

        $rules = $objectManager->create(RuleRepositoryInterface::class)->getAll();
        $this->assertCount(1, $rules);
        $rule = array_values($rules)[0];
        $this->assertSame('CLI rule', $rule->getLabel());
        $this->assertSame([['name' => 'test_always', 'value' => '*']], $rule->getConditions());

        $tester = new CommandTester($objectManager->create(DeleteRuleCommand::class));
        $tester->execute(['--id' => (string)$rule->getId()]);
        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertEmpty($objectManager->create(RuleRepositoryInterface::class)->getAll());
    }
}
