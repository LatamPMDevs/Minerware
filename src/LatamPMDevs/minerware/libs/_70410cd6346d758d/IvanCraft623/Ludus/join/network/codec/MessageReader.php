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
use JsonException;
use function count;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;
use function json_decode;
use const JSON_THROW_ON_ERROR;

/**
 * Reads the fields of a message.
 */
final readonly class MessageReader{

	/** A longer list is not valid, so a wrong message can't use all the memory. */
	public const MAX_LIST_SIZE = 1000;

	/**
	 * @param array<mixed> $fields
	 */
	private function __construct(private array $fields){
	}

	/**
	 * @throws MessageDecodeException
	 */
	public static function fromJson(string $json) : self{
		try{
			$fields = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
		}catch(JsonException $e){
			throw new MessageDecodeException("Invalid JSON: " . $e->getMessage(), previous: $e);
		}

		return new self(is_array($fields) ? $fields : throw new MessageDecodeException("Expected a JSON object"));
	}

	/**
	 * Whether a field was written. Ask it for the ones added later, which a server of a previous version doesn't send.
	 */
	public function hasField(string $name) : bool{
		return isset($this->fields[$name]);
	}

	/**
	 * @throws MessageDecodeException
	 */
	public function readString(string $name) : string{
		$value = $this->fields[$name] ?? null;

		return is_string($value) ? $value : throw new MessageDecodeException("$name must be a string");
	}

	/**
	 * @throws MessageDecodeException
	 */
	public function readInt(string $name) : int{
		$value = $this->fields[$name] ?? null;

		return is_int($value) ? $value : throw new MessageDecodeException("$name must be an integer");
	}

	/**
	 * @throws MessageDecodeException
	 */
	public function readBool(string $name) : bool{
		$value = $this->fields[$name] ?? null;

		return is_bool($value) ? $value : throw new MessageDecodeException("$name must be true or false");
	}

	/**
	 * @return list<string>
	 * @throws MessageDecodeException
	 */
	public function readStringList(string $name) : array{
		$values = [];

		foreach($this->getList($name) as $value){
			$values[] = is_string($value) ? $value : throw new MessageDecodeException("$name must have only strings");
		}

		return $values;
	}

	/**
	 * @return array<string>
	 * @throws MessageDecodeException
	 */
	public function readStringMap(string $name) : array{
		$values = [];

		foreach($this->getList($name) as $key => $value){
			$values[$key] = is_string($value) ? $value : throw new MessageDecodeException("$name must have only strings");
		}

		return $values;
	}

	/**
	 * @template TValue
	 *
	 * @param Closure(MessageReader) : TValue $readValue reads the fields of each one
	 *
	 * @return list<TValue>
	 * @throws MessageDecodeException
	 */
	public function readList(string $name, Closure $readValue) : array{
		$values = [];

		foreach($this->getList($name) as $value){
			$values[] = $readValue(new self(is_array($value) ? $value : throw new MessageDecodeException("$name must have only objects")));
		}

		return $values;
	}

	/**
	 * @return array<mixed>
	 */
	private function getList(string $name) : array{
		$list = $this->fields[$name] ?? null;
		if(!is_array($list)){
			throw new MessageDecodeException("$name must be a list");
		}
		if(count($list) > self::MAX_LIST_SIZE){
			throw new MessageDecodeException("$name has more than " . self::MAX_LIST_SIZE . " elements");
		}

		return $list;
	}
}