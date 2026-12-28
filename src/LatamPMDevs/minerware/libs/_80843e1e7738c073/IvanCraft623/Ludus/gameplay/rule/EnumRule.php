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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\gameplay\rule;

use InvalidArgumentException;
use UnitEnum;
use function array_map;
use function get_debug_type;
use function implode;
use function is_string;
use function strtolower;

/**
 * A rule that is one of the cases of an enum. A config has the name of the case, and capitals don't matter.
 *
 * @template T of UnitEnum
 * @extends Rule<T>
 */
final class EnumRule extends Rule{

	/**
	 * @param non-empty-string $key
	 * @param class-string<T>  $enumClass
	 * @param T                $default
	 */
	public function __construct(
		string $key,
		private readonly string $enumClass,
		UnitEnum $default
	){
		parent::__construct($key, $default);
	}

	/**
	 * @return list<T>
	 */
	public function getChoices() : array{
		return $this->enumClass::cases();
	}

	protected function validate(mixed $value) : void{
		if(!$value instanceof $this->enumClass){
			throw new InvalidArgumentException("Rule '{$this->getKey()}' must be a case of {$this->enumClass}, got " . get_debug_type($value));
		}
	}

	protected function parse(mixed $rawValue) : UnitEnum{
		if(!is_string($rawValue)){
			throw new InvalidArgumentException("Rule '{$this->getKey()}' must be text, got " . get_debug_type($rawValue));
		}

		foreach($this->getChoices() as $choice){
			if(strtolower($choice->name) === strtolower($rawValue)){
				return $choice;
			}
		}

		$names = implode(", ", array_map(static fn(UnitEnum $choice) : string => strtolower($choice->name), $this->getChoices()));
		throw new InvalidArgumentException("Rule '{$this->getKey()}' must be one of $names, got '$rawValue'");
	}
}