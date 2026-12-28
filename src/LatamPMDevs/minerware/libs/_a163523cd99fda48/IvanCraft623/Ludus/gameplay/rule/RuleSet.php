<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\gameplay\rule;

use InvalidArgumentException;
use function array_key_exists;
use function array_values;

/**
 * The rules of a match. Extend it with a property for each rule, so your game reads them by name and a menu can still list
 * them all.
 */
abstract class RuleSet{

	/** @var array<string, Rule<covariant mixed>> */
	private array $rules = [];

	/**
	 * Adds a rule and returns it, to keep it in a property.
	 *
	 * @template TRule of Rule<covariant mixed>
	 *
	 * @param TRule $rule
	 *
	 * @return TRule
	 */
	protected function registerRule(Rule $rule) : Rule{
		$key = $rule->getKey();
		if(isset($this->rules[$key])){
			throw new InvalidArgumentException("Duplicate rule '$key'");
		}

		$this->rules[$key] = $rule;

		return $rule;
	}

	/**
	 * @return list<Rule<covariant mixed>> in the order they were registered
	 */
	public function getRules() : array{
		return array_values($this->rules);
	}

	/**
	 * Sets the rules from a config. Those it does not have keep their value, and what is not a rule is ignored.
	 *
	 * @param array<mixed> $rawValues key => value
	 *
	 * @throws InvalidArgumentException if a value is not allowed, and then none changes
	 */
	public function readValues(array $rawValues) : void{
		$setters = [];
		foreach($this->rules as $key => $rule){
			if(array_key_exists($key, $rawValues)){
				$setters[] = $rule->prepareValue($rawValues[$key]);
			}
		}

		foreach($setters as $set){
			$set();
		}
	}

	public function resetValues() : void{
		foreach($this->rules as $rule){
			$rule->resetValue();
		}
	}
}