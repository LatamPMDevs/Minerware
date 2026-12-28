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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\option;

use InvalidArgumentException;
use function array_filter;
use function array_merge;
use function array_values;
use function count;
use function strtolower;

/**
 * What a group wants from a match. Several options in one call mean "any of these"; separate calls, "all of these".
 * It never changes: each method returns another one.
 */
final class JoinPreferences{

	/** @var array<string, non-empty-list<JoinOption>> type ID => alternatives */
	private array $required = [];

	/** @var array<string, non-empty-list<JoinOption>> type ID => alternatives */
	private array $preferred = [];

	/**
	 * Only matches with one of these options will do. If there are none, a new one is created.
	 * Pass all the alternatives at once: calling it again with the same type of option replaces them.
	 *
	 * @no-named-arguments
	 */
	public function withRequired(JoinOption $option, JoinOption ...$alternatives) : self{
		$preferences = clone $this;
		$preferences->required[$option->getTypeId()] = self::checkSameType($option, $alternatives);

		return $preferences;
	}

	/**
	 * Among the matches that will do, those with one of these options go first.
	 *
	 * @no-named-arguments
	 */
	public function withPreferred(JoinOption $option, JoinOption ...$alternatives) : self{
		$preferences = clone $this;
		$preferences->preferred[$option->getTypeId()] = self::checkSameType($option, $alternatives);

		return $preferences;
	}

	/**
	 * @template TOption of JoinOption
	 *
	 * @param class-string<TOption> $class
	 *
	 * @return list<TOption> empty if any will do
	 */
	public function getRequired(string $class) : array{
		return self::filterByClass($this->required, $class);
	}

	/**
	 * @template TOption of JoinOption
	 *
	 * @param class-string<TOption> $class
	 *
	 * @return list<TOption>
	 */
	public function getPreferred(string $class) : array{
		return self::filterByClass($this->preferred, $class);
	}

	/**
	 * @return array<string, non-empty-list<JoinOption>> type ID => alternatives
	 */
	public function getAllRequired() : array{
		return $this->required;
	}

	/**
	 * @return array<string, non-empty-list<JoinOption>> type ID => alternatives
	 */
	public function getAllPreferred() : array{
		return $this->preferred;
	}

	/**
	 * Whether an arena with these properties has everything that is required.
	 */
	public function isMetBy(JoinProperties $properties) : bool{
		return count($this->getMissingTypeIds($properties)) === 0;
	}

	/**
	 * @return list<string> types of the required options that a match does not have, or does not say it has
	 */
	public function getMissingTypeIds(JoinProperties $properties) : array{
		$missing = [];

		foreach($this->required as $typeId => $options){
			if(!self::isAnyMet($options, $properties)){
				$missing[] = $typeId;
			}
		}

		return $missing;
	}

	/**
	 * Returns how many of the preferred options a match has.
	 */
	public function countPreferredMet(JoinProperties $properties) : int{
		return count(array_filter($this->preferred, static fn(array $options) : bool => self::isAnyMet($options, $properties)));
	}

	/**
	 * @param list<JoinOption> $alternatives
	 *
	 * @return non-empty-list<JoinOption>
	 */
	private static function checkSameType(JoinOption $option, array $alternatives) : array{
		foreach($alternatives as $alternative){
			if($alternative->getTypeId() !== $option->getTypeId()){
				throw new InvalidArgumentException("Expected another \"{$option->getTypeId()}\", got a \"{$alternative->getTypeId()}\"");
			}
		}

		return [$option, ...$alternatives];
	}

	/**
	 * @template TOption of JoinOption
	 *
	 * @param array<string, non-empty-list<JoinOption>> $options
	 * @param class-string<TOption>                     $class
	 *
	 * @return list<TOption>
	 */
	private static function filterByClass(array $options, string $class) : array{
		return array_values(array_filter(array_merge(...array_values($options)), static fn(JoinOption $option) : bool => $option instanceof $class));
	}

	/**
	 * @param non-empty-list<JoinOption> $options
	 */
	private static function isAnyMet(array $options, JoinProperties $properties) : bool{
		$offered = $properties->getOptions()[$options[0]->getTypeId()] ?? null;
		if($offered === null){
			return false;
		}

		$name = strtolower($offered->getName());
		foreach($options as $option){
			if(strtolower($option->getName()) === $name){
				return true;
			}
		}

		return false;
	}
}