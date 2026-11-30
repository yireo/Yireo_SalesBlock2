<?php declare(strict_types=1);
/**
 * Yireo SalesBlock2 for Magento
 *
 * @package     Yireo_SalesBlock2
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2017 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

namespace Yireo\SalesBlock2\Helper;

use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\NotFoundException;
use Yireo\SalesBlock2\Api\Data\RuleInterface;
use Yireo\SalesBlock2\Configuration\Configuration;
use Yireo\SalesBlock2\Exception\NoMatchException;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Model\Rule\Service as RuleService;

/**
 * Class Rule
 *
 * @package Yireo\SalesBlock2\Helper
 * @todo Move this to dedicated class
 */
class Rule
{
    private RuleService $ruleService;
    private ManagerInterface $eventManager;
    
    private Configuration $configuration;
    private MatcherList $matcherList;
    
    /**
     * Rule constructor.
     *
     * @param MatcherList $matcherList
     * @param Configuration $configuration
     * @param RuleService $ruleService
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        MatcherList $matcherList,
        Configuration $configuration,
        RuleService $ruleService,
        ManagerInterface $eventManager
    ) {
        $this->matcherList = $matcherList;
        $this->configuration = $configuration;
        $this->ruleService = $ruleService;
        $this->eventManager = $eventManager;
    }

    /**
     * @return RuleInterface[]
     */
    public function getRules()
    {
        return $this->ruleService->getRules();
    }

    /**
     * Method to check whether the current visitor matches a SalesBlock rule
     *
     * @return RuleMatch
     * @throws NotFoundException
     */
    public function findMatch()
    {
        // Check whether the module is disabled
        if ($this->configuration->enabled() === false) {
            throw new NotFoundException(__('SalesBlock is not enabled'));
        }

        // Load all rules and exit if there are no rules
        $rules = $this->ruleService->getRules();
        if (empty($rules)) {
            throw new NotFoundException(__('No rules are found'));
        }

        // Loop through all rules
        foreach ($rules as $rule) {
            if ($match = $this->processRuleWithMatch($rule)) {
                return $match;
            }
        }

        throw new NotFoundException(__('No rule is applicable'));
    }

    /**
     * @param RuleInterface $rule
     * @return bool|RuleMatch
     */
    private function processRuleWithMatch(RuleInterface $rule)
    {
        try {
            if ($match = $this->getMatchFromRule($rule)) {
                $this->afterMatch($match);
                return $match;
            }
        } catch (NotFoundException|NoMatchException $exception) {
        }
        
        return false;
    }

    /**
     * Return the match of the first condition, but only when all conditions of the rule match
     *
     * @param RuleInterface $rule
     * @return RuleMatch
     * @throws NotFoundException
     */
    private function getMatchFromRule(RuleInterface $rule): RuleMatch
    {
        $conditions = $rule->getConditions();
        if (empty($conditions)) {
            throw new NotFoundException(__('This rule has no conditions'));
        }

        $firstMatch = null;
        foreach ($conditions as $condition) {
            $match = $this->findMatchFromCondition($condition);
            if ($match === false) {
                throw new NotFoundException(__('This rule is not applicable'));
            }

            $firstMatch = $firstMatch ?? $match;
        }

        $firstMatch->setRule($rule);
        return $firstMatch;
    }

    /**
     * @param array $condition
     * @return bool|RuleMatch
     * @throws NoMatchException
     */
    private function findMatchFromCondition(array $condition)
    {
        if (!isset($condition['name'], $condition['value'])
            || !is_string($condition['name'])
            || !is_scalar($condition['value'])) {
            return false;
        }

        try {
            $matcher = $this->matcherList->getMatcherByCode($condition['name']);
        } catch (NotFoundException $exception) {
            return false;
        }

        return $matcher->match((string)$condition['value']);
    }

    /**
     * Method to execute when a visitor is actually matched
     *
     * @param RuleMatch $match
     */
    private function afterMatch(RuleMatch $match)
    {
        $eventArguments = ['match' => $match];
        $this->eventManager->dispatch('salesblock_rule_match_after', $eventArguments);
    }
}
