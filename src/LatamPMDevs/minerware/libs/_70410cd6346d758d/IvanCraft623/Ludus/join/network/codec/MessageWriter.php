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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network\codec;

use Closure;
use function json_encode;
use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;

/**
 * Writes the fields of a message. The result is JSON, which a service in any language can read.
 */
final class MessageWriter{

	/** @var array<string, mixed> */
	private array $fields = [];

	public function writeString(string $name, string $value) : void{
		$this->fields[$name] = $value;
	}

	public function writeInt(string $name, int $value) : void{
		$this->fields[$name] = $value;
	}

	public function writeBool(string $name, bool $value) : void{
		$this->fields[$name] = $value;
	}

	/**
	 * @param list<string> $values
	 */
	public function writeStringList(string $name, array $values) : void{
		$this->fields[$name] = $values;
	}

	/**
	 * @param array<string> $values
	 */
	public function writeStringMap(string $name, array $values) : void{
		$this->fields[$name] = (object) $values;
	}

	/**
	 * @template TValue
	 *
	 * @param list<TValue>                          $values
	 * @param Closure(MessageWriter, TValue) : void $writeValue writes the fields of each one
	 */
	public function writeList(string $name, array $values, Closure $writeValue) : void{
		$list = [];
		foreach($values as $value){
			$writer = new self();
			$writeValue($writer, $value);
			$list[] = $writer->fields;
		}
		$this->fields[$name] = $list;
	}

	public function toJson() : string{
		return json_encode($this->fields, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
	}
}