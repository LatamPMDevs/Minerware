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

namespace LatamPMDevs\minerware\microgame\normal;

use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\entity\ArenaFallingBlock;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\microgame\element\TileWear;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use function array_rand;
use function count;
use function intdiv;
use function min;

/**
 * The floor wears out and falls tile by tile.
 */
final class PlatformPlummet extends Microgame {
	use LosesInVoid;

	private const TILE_SIZE = 2; //blocks per side
	private const TILES_PER_SIDE = MinerwareMap::PLATFORM_SIZE / self::TILE_SIZE;
	private const UNBREAKABLE_TILES = 8;
	private const TILES_WORN_AT_ONCE = 4;
	private const WEAR_INTERVAL_TICKS = 3;

	private const FALLING_BLOCK_TICKS = 30;

	/** @var array<int, TileWear> the tiles that can still fall */
	private array $breakableTiles = [];

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_PLATFORM_PLUMMET_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 20;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$this->clearMiniPlatforms($stage);

		for ($tile = 0; $tile < self::TILES_PER_SIDE ** 2; $tile++) {
			$isLight = (intdiv($tile, self::TILES_PER_SIDE) + $tile % self::TILES_PER_SIDE) % 2 === 0;
			$wear = $isLight ? TileWear::QUARTZ : TileWear::POLISHED_ANDESITE;

			$this->breakableTiles[$tile] = $wear;
			foreach ($this->getTilePositions($tile) as $position) {
				$stage->addBlock($position, $wear->getBlock());
			}
		}

		foreach (array_rand($this->breakableTiles, self::UNBREAKABLE_TILES) as $tile) {
			unset($this->breakableTiles[$tile]);
		}
	}

	/**
	 * @return list<Vector3>
	 */
	private function getTilePositions(int $tile) : array {
		$corner = $this->arena->getMap()->getPlatformMinPos()->add(
			intdiv($tile, self::TILES_PER_SIDE) * self::TILE_SIZE,
			0,
			$tile % self::TILES_PER_SIDE * self::TILE_SIZE
		);
		$positions = [];

		for ($x = 0; $x < self::TILE_SIZE; $x++) {
			for ($z = 0; $z < self::TILE_SIZE; $z++) {
				$positions[] = $corner->add($x, 0, $z);
			}
		}

		return $positions;
	}

	protected function update(int $elapsedTicks) : void {
		$tileCount = count($this->breakableTiles);
		if ($tileCount === 0 || $elapsedTicks % self::WEAR_INTERVAL_TICKS !== 0) {
			return;
		}

		foreach ((array) array_rand($this->breakableTiles, min(self::TILES_WORN_AT_ONCE, $tileCount)) as $tile) {
			$this->wearTile($tile);
		}
	}

	private function wearTile(int $tile) : void {
		$world = $this->arena->getWorld();
		$wear = $this->breakableTiles[$tile];
		$next = $wear->getNext();

		foreach ($this->getTilePositions($tile) as $position) {
			$world->setBlock($position, $next?->getBlock() ?? VanillaBlocks::AIR());
			if ($next === null) {
				ArenaFallingBlock::create($world, $position, $wear->getBlock(), self::FALLING_BLOCK_TICKS)->spawnToAll();
			}
		}

		if ($next === null) {
			unset($this->breakableTiles[$tile]);
		} else {
			$this->breakableTiles[$tile] = $next;
		}
	}

	protected function onTimeUp() : void {
		$this->finishWithSurvivors();
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_PLATFORM_PLUMMET_WON, TranslationKeys::MICROGAME_PLATFORM_PLUMMET_LOST);
	}

	protected function getFallMessageKey() : string {
		return TranslationKeys::MICROGAME_PLATFORM_PLUMMET_CRUMBLE;
	}
}
