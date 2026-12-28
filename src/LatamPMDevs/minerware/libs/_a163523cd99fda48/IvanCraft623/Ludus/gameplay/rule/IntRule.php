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
use function get_debug_type;
use function is_int;

/**
 * A rule that is a whole number between two limits.
 *
 * @extends Rule<int>
 */
final class IntRule extends Rule{

	/**
	 * @param non-empty-string $key
	 * @param int              $step how much a menu changes it each time; any value between the limits is allowed
	 */
	public function __construct(
		string $key,
		int $default,
		private readonly int $min,
		private readonly int $max,
		private readonly int $step = 1
	){
		if($min > $max){
			throw new InvalidArgumentException("Rule '$key' min ($min) cannot exceed max ($max)");
		}
		if($step < 1){
			throw new InvalidArgumentException("Rule '$key' step must be >= 1, got $step");
		}

		parent::__construct($key, $default);
	}

	public function getMinValue() : int{
		return $this->min;
	}

	public function getMaxValue() : int{
		return $this->max;
	}

	public function getStep() : int{
		return $this->step;
	}

	protected function validate(mixed $value) : void{
		if(!is_int($value)){
			throw new InvalidArgumentException("Rule '{$this->getKey()}' must be a whole number, got " . get_debug_type($value));
		}
		if($value < $this->min || $value > $this->max){
			throw new InvalidArgumentException("Rule '{$this->getKey()}' must be from {$this->min} to {$this->max}, got $value");
		}
	}
}