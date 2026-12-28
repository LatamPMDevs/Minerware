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

/**
 * What a match is, to compare it with the {@see JoinPreferences} of whoever wants to join. It has one option of each type.
 */
final class JoinProperties{

	/** @var array<string, JoinOption> type ID => option */
	private array $options = [];

	/**
	 * @return $this
	 */
	public function setOption(JoinOption $option) : self{
		$this->options[$option->getTypeId()] = $option;

		return $this;
	}

	/**
	 * @template TOption of JoinOption
	 *
	 * @param class-string<TOption> $class
	 *
	 * @return ?TOption null if the match does not say
	 */
	public function getOption(string $class) : ?JoinOption{
		foreach($this->options as $option){
			if($option instanceof $class){
				return $option;
			}
		}

		return null;
	}

	/**
	 * @return array<string, JoinOption> type ID => option
	 */
	public function getOptions() : array{
		return $this->options;
	}
}