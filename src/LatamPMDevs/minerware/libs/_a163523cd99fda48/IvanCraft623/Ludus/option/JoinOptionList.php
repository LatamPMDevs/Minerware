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

use function count;
use function strtolower;

/**
 * Everything players can ask of a game.
 */
final readonly class JoinOptionList{

	/**
	 * @param list<JoinOption> $options
	 */
	public function __construct(private array $options){
	}

	/**
	 * @return list<JoinOption>
	 */
	public function getAll() : array{
		return $this->options;
	}

	/**
	 * Capitals of the name don't matter.
	 */
	public function findOption(string $typeId, string $name) : ?JoinOption{
		$name = strtolower($name);

		foreach($this->options as $option){
			if($option->getTypeId() === $typeId && strtolower($option->getName()) === $name){
				return $option;
			}
		}

		return null;
	}

	/**
	 * Changes the options that came from another server for those of this list. Those that are not here are left out.
	 *
	 * @return ?JoinPreferences null if none of the options they require is here
	 */
	public function resolvePreferences(JoinPreferences $preferences) : ?JoinPreferences{
		$resolved = new JoinPreferences();

		foreach($preferences->getAllRequired() as $options){
			$known = $this->findKnown($options);
			if(count($known) === 0){
				return null;
			}
			$resolved = $resolved->withRequired(...$known);
		}
		foreach($preferences->getAllPreferred() as $options){
			$known = $this->findKnown($options);
			if(count($known) !== 0){
				$resolved = $resolved->withPreferred(...$known);
			}
		}

		return $resolved;
	}

	/**
	 * @param non-empty-list<JoinOption> $options
	 *
	 * @return list<JoinOption>
	 */
	private function findKnown(array $options) : array{
		$known = [];

		foreach($options as $option){
			$found = $this->findOption($option->getTypeId(), $option->getName());
			if($found !== null){
				$known[] = $found;
			}
		}

		return $known;
	}
}