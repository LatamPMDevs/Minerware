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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\rule;

use InvalidArgumentException;
use function get_debug_type;
use function is_bool;

/**
 * A rule that is on or off.
 *
 * @extends Rule<bool>
 */
final class BoolRule extends Rule{

	/**
	 * @param non-empty-string $key
	 */
	public function __construct(string $key, bool $default){
		parent::__construct($key, $default);
	}

	protected function validate(mixed $value) : void{
		if(!is_bool($value)){
			throw new InvalidArgumentException("Rule '{$this->getKey()}' must be true or false, got " . get_debug_type($value));
		}
	}
}