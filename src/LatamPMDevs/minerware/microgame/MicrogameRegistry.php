<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\microgame;

use InvalidArgumentException;
use LatamPMDevs\minerware\microgame\boss\BowSpleef;
use LatamPMDevs\minerware\microgame\boss\ColorFloor;
use LatamPMDevs\minerware\microgame\boss\TNTRun;
use LatamPMDevs\minerware\microgame\normal\FillTheTank;
use LatamPMDevs\minerware\microgame\normal\IgniteTNT;
use LatamPMDevs\minerware\microgame\normal\LastKnightStanding;
use LatamPMDevs\minerware\microgame\normal\MineOre;
use LatamPMDevs\minerware\microgame\normal\NerdPole;
use LatamPMDevs\minerware\microgame\normal\OneInTheChamber;
use LatamPMDevs\minerware\microgame\normal\PlatformPlummet;
use LatamPMDevs\minerware\microgame\normal\Sneaking;
use LatamPMDevs\minerware\microgame\normal\StackBlocks;
use LatamPMDevs\minerware\microgame\normal\StandOnColor;
use LatamPMDevs\minerware\microgame\normal\StandOnDiamond;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\Utils;
use function array_filter;
use function array_values;
use function count;

/**
 * The microgames that can be played.
 */
final class MicrogameRegistry {
	use SingletonTrait;

	/** @var array<class-string<Microgame>, class-string<Microgame>> */
	private array $microgames = [];

	public function __construct() {
		$this->register(FillTheTank::class);
		$this->register(IgniteTNT::class);
		$this->register(LastKnightStanding::class);
		$this->register(MineOre::class);
		$this->register(NerdPole::class);
		$this->register(OneInTheChamber::class);
		$this->register(PlatformPlummet::class);
		$this->register(Sneaking::class);
		$this->register(StackBlocks::class);
		$this->register(StandOnColor::class);
		$this->register(StandOnDiamond::class);

		$this->register(BowSpleef::class);
		$this->register(ColorFloor::class);
		$this->register(TNTRun::class);
	}

	/**
	 * @param class-string<Microgame> $class
	 * @throws InvalidArgumentException if it is already registered
	 */
	public function register(string $class) : void {
		Utils::testValidInstance($class, Microgame::class);
		if (isset($this->microgames[$class])) {
			throw new InvalidArgumentException("Microgame $class is already registered");
		}

		$this->microgames[$class] = $class;
	}

	/**
	 * Matches that have already been created keep it.
	 *
	 * @param class-string<Microgame> $class
	 * @throws InvalidArgumentException if it is not registered, or it is the last one of its type: matches need both
	 */
	public function unregister(string $class) : void {
		if (!isset($this->microgames[$class])) {
			throw new InvalidArgumentException("Microgame $class is not registered");
		}
		if (count($this->getByType($class::getType())) === 1) {
			throw new InvalidArgumentException("Microgame $class is the last one of its type");
		}

		unset($this->microgames[$class]);
	}

	/**
	 * @return list<class-string<Microgame>>
	 */
	public function getAll() : array {
		return array_values($this->microgames);
	}

	/**
	 * @return list<class-string<Microgame>>
	 */
	public function getByType(MicrogameType $type) : array {
		return array_values(array_filter($this->microgames, static fn (string $class) : bool => $class::getType() === $type));
	}
}
