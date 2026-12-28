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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\config;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\world\SpawnPoint;
use pocketmine\math\Vector3;
use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_merge;
use function array_values;
use function count;
use function get_debug_type;
use function implode;
use function is_array;
use function is_bool;
use function is_finite;
use function is_float;
use function is_int;
use function is_string;

/**
 * Reads a config, and says what is wrong when a value has another type, is out of range or is not a known option.
 */
final class ConfigReader{

	/** @var array<string, true> */
	private array $readKeys = [];

	/** @var array<string, self> */
	private array $sections = [];

	/**
	 * @param array<mixed> $data
	 */
	public function __construct(
		private readonly array $data,
		private readonly string $prefix = ""
	){
	}

	public function readInt(string $key, ?int $default = null, ?int $min = null, ?int $max = null) : int{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			return $default ?? throw new InvalidConfigException($this->path($key), "missing required integer");
		}

		$value = $this->data[$key];
		if(!is_int($value)){
			throw new InvalidConfigException($this->path($key), "expected int, got " . get_debug_type($value));
		}
		if($min !== null && $value < $min){
			throw new InvalidConfigException($this->path($key), "must be >= $min, got $value");
		}
		if($max !== null && $value > $max){
			throw new InvalidConfigException($this->path($key), "must be <= $max, got $value");
		}

		return $value;
	}

	public function readFloat(string $key, ?float $default = null, ?float $min = null, ?float $max = null) : float{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			return $default ?? throw new InvalidConfigException($this->path($key), "missing required number");
		}

		$value = $this->data[$key];
		if(!is_int($value) && !is_float($value)){
			throw new InvalidConfigException($this->path($key), "expected number, got " . get_debug_type($value));
		}

		$float = (float) $value;
		if(!is_finite($float)){
			throw new InvalidConfigException($this->path($key), "must be a finite number");
		}
		if($min !== null && $float < $min){
			throw new InvalidConfigException($this->path($key), "must be >= $min, got $float");
		}
		if($max !== null && $float > $max){
			throw new InvalidConfigException($this->path($key), "must be <= $max, got $float");
		}

		return $float;
	}

	public function readBool(string $key, ?bool $default = null) : bool{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			return $default ?? throw new InvalidConfigException($this->path($key), "missing required bool");
		}

		$value = $this->data[$key];
		if(!is_bool($value)){
			throw new InvalidConfigException($this->path($key), "expected bool, got " . get_debug_type($value));
		}

		return $value;
	}

	public function readString(string $key, ?string $default = null, bool $allowEmpty = false) : string{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			return $default ?? throw new InvalidConfigException($this->path($key), "missing required string");
		}

		$value = $this->data[$key];
		if(!is_string($value)){
			throw new InvalidConfigException($this->path($key), "expected string, got " . get_debug_type($value));
		}
		if(!$allowEmpty && $value === ""){
			throw new InvalidConfigException($this->path($key), "must not be empty");
		}

		return $value;
	}

	/**
	 * @param ?list<string> $default
	 * @return list<string>
	 */
	public function readStringList(string $key, ?array $default = null, bool $allowEmptyStrings = false) : array{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			return $default ?? throw new InvalidConfigException($this->path($key), "missing required string list");
		}

		$raw = $this->data[$key];
		if(!is_array($raw)){
			throw new InvalidConfigException($this->path($key), "expected list, got " . get_debug_type($raw));
		}

		$result = [];

		foreach($raw as $index => $item){
			if(!is_string($item)){
				throw new InvalidConfigException($this->path($key) . "[$index]", "expected string, got " . get_debug_type($item));
			}
			if(!$allowEmptyStrings && $item === ""){
				throw new InvalidConfigException($this->path($key) . "[$index]", "must not be empty");
			}
			$result[] = $item;
		}

		return $result;
	}

	/**
	 * Reads a nested mapping as it is, without checking what it has. For those that belong to another library, such as the
	 * database settings of libasynql.
	 *
	 * @param ?array<mixed> $default
	 *
	 * @return array<mixed>
	 */
	public function readArray(string $key, ?array $default = null) : array{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			return $default ?? throw new InvalidConfigException($this->path($key), "missing required mapping");
		}

		$value = $this->data[$key];
		if(!is_array($value)){
			throw new InvalidConfigException($this->path($key), "expected mapping, got " . get_debug_type($value));
		}

		return $value;
	}

	/**
	 * Returns the reader of a nested mapping, which is the same one every time.
	 */
	public function readSection(string $key, bool $required = false) : self{
		$this->readKeys[$key] = true;
		if(!array_key_exists($key, $this->data)){
			if($required){
				throw new InvalidConfigException($this->path($key), "missing required section");
			}
			return $this->sections[$key] ??= new self([], $this->path($key));
		}

		$value = $this->data[$key];
		if(!is_array($value)){
			throw new InvalidConfigException($this->path($key), "expected mapping, got " . get_debug_type($value));
		}

		return $this->sections[$key] ??= new self($value, $this->path($key));
	}

	/**
	 * Reads a position: a mapping with `x`, `y` and `z`. For where players appear, see {@see SpawnPoint::fromArray()}.
	 */
	public function readVector3(string $key) : Vector3{
		$position = $this->readSection($key, true);

		return new Vector3($position->readFloat("x"), $position->readFloat("y"), $position->readFloat("z"));
	}

	/**
	 * Throws {@see InvalidConfigException} if any key was not read, also inside the sections that were.
	 *
	 * @param list<string> $ignoredKeys optional keys, not of a section, allowed without being read (e.g. "config-version")
	 */
	public function assertNoUnknownKeys(array $ignoredKeys = []) : void{
		$ignored = [];

		foreach($ignoredKeys as $key){
			$ignored[$this->path($key)] = true;
		}

		$unknown = array_values(array_filter($this->getUnknownKeys(), static fn(string $path) : bool => !isset($ignored[$path])));
		if(count($unknown) !== 0){
			throw new InvalidConfigException($unknown[0], "unknown config key(s): " . implode(", ", $unknown));
		}
	}

	/**
	 * @return list<string> full paths
	 */
	private function getUnknownKeys() : array{
		$unknown = [];

		foreach(array_keys($this->data) as $key){
			$name = (string) $key;
			if(!isset($this->readKeys[$name])){
				$unknown[] = $this->path($name);
			}
		}
		foreach($this->sections as $section){
			$unknown = array_merge($unknown, $section->getUnknownKeys());
		}

		return $unknown;
	}

	private function path(string $key) : string{
		return $this->prefix === "" ? $key : $this->prefix . "." . $key;
	}
}