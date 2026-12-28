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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\gameplay\rule;

use Closure;
use InvalidArgumentException;

/**
 * Something a host can change about a match, with the value it has now.
 *
 * @template T
 */
abstract class Rule{

	/** @var T */
	private mixed $value;

	/**
	 * @param non-empty-string $key          its name in a config
	 * @param T                $defaultValue
	 *
	 * @throws InvalidArgumentException if the default value is not allowed
	 */
	public function __construct(
		private readonly string $key,
		private readonly mixed $defaultValue
	){
		if($key === ""){
			throw new InvalidArgumentException("Rule key must not be empty");
		}

		$this->setValue($defaultValue);
	}

	/**
	 * @return non-empty-string
	 */
	public function getKey() : string{
		return $this->key;
	}

	/**
	 * @return T
	 */
	public function getDefaultValue() : mixed{
		return $this->defaultValue;
	}

	/**
	 * @return T
	 */
	public function getValue() : mixed{
		return $this->value;
	}

	/**
	 * @param T $value
	 *
	 * @throws InvalidArgumentException if the value is not allowed
	 */
	public function setValue(mixed $value) : void{
		$this->validate($value);

		$this->value = $value;
	}

	/**
	 * Sets the value from what was written in a config.
	 *
	 * @throws InvalidArgumentException if it is not a value of this rule
	 */
	public function readValue(mixed $rawValue) : void{
		$this->value = $this->parseValue($rawValue);
	}

	/**
	 * Returns the value for what was written in a config, without setting it.
	 *
	 * @return T
	 *
	 * @throws InvalidArgumentException if it is not a value of this rule
	 */
	private function parseValue(mixed $rawValue) : mixed{
		$value = $this->parse($rawValue);
		$this->validate($value);

		return $value;
	}

	/**
	 * Checks what was written in a config, and returns what sets it.
	 *
	 * @internal used by {@see RuleSet::readValues()}
	 *
	 * @return Closure() : void
	 *
	 * @throws InvalidArgumentException if it is not a value of this rule
	 */
	public function prepareValue(mixed $rawValue) : Closure{
		$value = $this->parseValue($rawValue);

		return function() use ($value) : void{
			$this->value = $value;
		};
	}

	public function resetValue() : void{
		$this->value = $this->defaultValue;
	}

	/**
	 * Throws an exception if the value is of another type or not allowed.
	 *
	 * @phpstan-assert T $value
	 *
	 * @throws InvalidArgumentException
	 */
	abstract protected function validate(mixed $value) : void;

	/**
	 * Turns what was written in a config into a value, if they are not the same. It is validated later.
	 *
	 * @throws InvalidArgumentException if it is not a value of this rule
	 */
	protected function parse(mixed $rawValue) : mixed{
		return $rawValue;
	}
}