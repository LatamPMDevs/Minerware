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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\world\provider;

use InvalidArgumentException;
use pocketmine\math\Vector3;
use pocketmine\world\format\io\WorldData;
use pocketmine\world\generator\Flat;
use pocketmine\world\generator\GeneratorManager;
use pocketmine\world\WorldCreationOptions;

/**
 * The {@see WorldData} of an arena world. It lives in memory and is never saved.
 *
 * @internal used by {@see ArenaWorldProvider}
 */
final class ArenaWorldData implements WorldData{

	private int $timeTicks = 0;
	private int $rainTimeTicks = 0;
	private float $rainLevel = 0.0;
	private int $lightningTimeTicks = 0;
	private float $lightningLevel = 0.0;

	private function __construct(
		private string $name,
		private readonly string $generator,
		private readonly string $generatorOptions,
		private readonly int $seed,
		private Vector3 $spawn,
		private int $difficulty
	){
	}

	/**
	 * Copies the data of a map. Its generator is not copied: it is never used, and the server may not have it.
	 */
	public static function copy(string $name, WorldData $source) : self{
		$generatorName = GeneratorManager::getInstance()->getGeneratorName(Flat::class);
		$data = new self($name, $generatorName, "", $source->getSeed(), $source->getSpawn(), $source->getDifficulty());
		$data->timeTicks = $source->getTime();
		$data->rainTimeTicks = $source->getRainTime();
		$data->rainLevel = $source->getRainLevel();
		$data->lightningTimeTicks = $source->getLightningTime();
		$data->lightningLevel = $source->getLightningLevel();

		return $data;
	}

	/**
	 * @throws InvalidArgumentException if the generator is not registered
	 */
	public static function fromOptions(string $name, WorldCreationOptions $options) : self{
		return new self(
			$name,
			GeneratorManager::getInstance()->getGeneratorName($options->getGeneratorClass()),
			$options->getGeneratorOptions(),
			$options->getSeed(),
			$options->getSpawnPosition(),
			$options->getDifficulty()
		);
	}

	public function save() : void{
		// Arena worlds are never written to disk.
	}

	public function getName() : string{
		return $this->name;
	}

	public function setName(string $value) : void{
		$this->name = $value;
	}

	public function getGenerator() : string{
		return $this->generator;
	}

	public function getGeneratorOptions() : string{
		return $this->generatorOptions;
	}

	public function getSeed() : int{
		return $this->seed;
	}

	public function getTime() : int{
		return $this->timeTicks;
	}

	public function setTime(int $value) : void{
		$this->timeTicks = $value;
	}

	public function getSpawn() : Vector3{
		return $this->spawn;
	}

	public function setSpawn(Vector3 $pos) : void{
		$this->spawn = $pos;
	}

	public function getDifficulty() : int{
		return $this->difficulty;
	}

	public function setDifficulty(int $difficulty) : void{
		$this->difficulty = $difficulty;
	}

	public function getRainTime() : int{
		return $this->rainTimeTicks;
	}

	public function setRainTime(int $ticks) : void{
		$this->rainTimeTicks = $ticks;
	}

	public function getRainLevel() : float{
		return $this->rainLevel;
	}

	public function setRainLevel(float $level) : void{
		$this->rainLevel = $level;
	}

	public function getLightningTime() : int{
		return $this->lightningTimeTicks;
	}

	public function setLightningTime(int $ticks) : void{
		$this->lightningTimeTicks = $ticks;
	}

	public function getLightningLevel() : float{
		return $this->lightningLevel;
	}

	public function setLightningLevel(float $level) : void{
		$this->lightningLevel = $level;
	}
}