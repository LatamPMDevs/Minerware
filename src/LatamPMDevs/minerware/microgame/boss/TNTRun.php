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

namespace LatamPMDevs\minerware\microgame\boss;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\gameplay\Countdown;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\PlayableArea;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\entity\ArenaFallingBlock;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\block\Block;
use pocketmine\block\Sand;
use pocketmine\block\TNT;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\World;
use function count;
use function floor;
use function sqrt;

/**
 * Players run over floors of sand on TNT that fall behind them.
 *
 * @phpstan-import-type BlockPosHash from World
 */
final class TNTRun extends Microgame {
	use LosesInVoid;

	private const FLOORS = 4;
	private const FLOOR_RADIUS = 14.5; //blocks
	private const FLOOR_SPACING = 6; //blocks, from one floor to the next
	private const CAGES_HEIGHT = 16; //blocks above the players

	private const START_SECONDS = 11;

	private const TITLE_TICKS = 10; //to appear, to stay and to go

	private const FLOOR_CHECK_INTERVAL_TICKS = 3;
	private const FALL_DELAY_TICKS = 5;
	private const FALLING_BLOCK_TICKS = 5;
	private const SPEED_TICKS = 32000; //longer than the game

	private readonly Countdown $startCountdown;

	/** @var array<BlockPosHash, int> block hash of the sand that is about to fall => tick of the game when it does */
	private array $fallTicks = [];

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->startCountdown = (new Countdown())->start(self::START_SECONDS);
	}

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_TNT_RUN_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::BOSS;
	}

	public function getDurationSeconds() : int {
		return 100;
	}

	protected function createPlayableArea() : PlayableArea {
		$map = $this->arena->getMap();
		$minY = $map->getPlatformMinPos()->y;

		return PlayableArea::cylinder($map->getCenter(), self::FLOOR_RADIUS, $minY, $this->getStartY() + self::FLOOR_SPACING);
	}

	protected function buildStage(BlockChanges $stage) : void {
		$map = $this->arena->getMap();
		$radius = (int) self::FLOOR_RADIUS;

		$this->clearMiniPlatforms($stage);
		$stage->addFill($map->getPlatformMinPos(), $map->getPlatformMaxPos(), VanillaBlocks::AIR());

		for ($floor = 0; $floor < self::FLOORS; $floor++) {
			for ($x = -$radius; $x <= $radius; $x++) {
				$rowRadius = (int) floor(sqrt(self::FLOOR_RADIUS ** 2 - $x ** 2)); // the floors are round
				$rowStart = $map->getCenter()->add($x, $floor * self::FLOOR_SPACING, -$rowRadius);
				$rowEnd = $rowStart->add(0, 0, $rowRadius * 2);

				$stage->addFill($rowStart, $rowEnd, VanillaBlocks::TNT());
				$stage->addFill($rowStart->up(), $rowEnd->up(), VanillaBlocks::SAND());
			}
		}
	}

	/**
	 * Where players appear, above the last floor.
	 */
	private function getStartY() : float {
		return $this->arena->getMap()->getPlatformMinPos()->y + self::FLOORS * self::FLOOR_SPACING;
	}

	protected function onStageBuilt() : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$position = $this->arena->selectSpawn($player);
			$position->y = $this->getStartY();
			$player->teleport($position);
		}
	}

	protected function prepareSurroundings() : void {
		$this->arena->getCages()->raise($this->journal, $this->getStartY() + self::CAGES_HEIGHT); // the map may have them inside the floors
	}

	protected function update(int $elapsedTicks) : void {
		$remainingPlayers = $this->getRemainingPlayers();
		if (count($remainingPlayers) <= 1) {
			$this->finish(remainingWin: true);
			return;
		}

		if ($this->startCountdown->isRunning()) {
			$this->tickStart();
			return;
		}

		$this->dropLooseFloor($elapsedTicks);
		if ($elapsedTicks % self::FLOOR_CHECK_INTERVAL_TICKS === 0) {
			foreach ($remainingPlayers as $player) {
				$this->loosenFloorUnder($player, $elapsedTicks);
			}
		}
	}

	private function tickStart() : void {
		$players = $this->arena->getPlayers()->getActivePlayers();

		if ($this->startCountdown->tick()) {
			foreach ($players as $player) {
				$player->sendTitle(
					$this->messenger->render($player, TranslationKeys::MICROGAME_TNT_RUN_STARTED_TITLE),
					$this->messenger->render($player, TranslationKeys::MICROGAME_TNT_RUN_STARTED_SUBTITLE),
					self::TITLE_TICKS, self::TITLE_TICKS, self::TITLE_TICKS
				);
				$player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(), self::SPEED_TICKS));
			}
			return;
		}

		if ($this->startCountdown->isOnWholeSecond()) {
			$replacements = [Placeholders::SECONDS => $this->startCountdown->getRemainingSeconds()];
			foreach ($players as $player) {
				$player->sendTip($this->messenger->render($player, TranslationKeys::MICROGAME_TNT_RUN_STARTING, $replacements));
			}
		}
	}

	private function loosenFloorUnder(Player $player, int $elapsedTicks) : void {
		$position = $player->getPosition();
		$world = $this->arena->getWorld();
		$floor = $world->getCollisionBlocks(self::createFeetBox($position, 0.1));
		if (count($floor) === 0) {
			$floor = $world->getCollisionBlocks(self::createFeetBox($position, $player->getSize()->getWidth() / 2)); // standing on an edge
		}

		foreach ($floor as $sand) {
			$tnt = $world->getBlock($sand->getPosition()->down());
			$position = $sand->getPosition();
			$hash = World::blockHash($position->getFloorX(), $position->getFloorY(), $position->getFloorZ());
			if ($sand instanceof Sand && $tnt instanceof TNT) {
				$this->fallTicks[$hash] ??= $elapsedTicks + self::FALL_DELAY_TICKS;
			}
		}
	}

	/**
	 * Drops the sand someone stepped on, and the TNT under it.
	 */
	private function dropLooseFloor(int $elapsedTicks) : void {
		$world = $this->arena->getWorld();

		foreach ($this->fallTicks as $hash => $fallTick) {
			if ($elapsedTicks < $fallTick) {
				continue;
			}

			World::getBlockXYZ($hash, $x, $y, $z);
			$this->dropBlock($world->getBlockAt($x, $y, $z));
			$this->dropBlock($world->getBlockAt($x, $y - 1, $z));
			unset($this->fallTicks[$hash]);
		}
	}

	/**
	 * What is right under a player, up to this many blocks from their center.
	 */
	private static function createFeetBox(Vector3 $position, float $radius) : AxisAlignedBB {
		return new AxisAlignedBB(
			$position->x - $radius, $position->y - 0.25, $position->z - $radius,
			$position->x + $radius, $position->y, $position->z + $radius
		);
	}

	private function dropBlock(Block $block) : void {
		$position = $block->getPosition();
		$world = $this->arena->getWorld();

		$world->setBlockAt($position->getFloorX(), $position->getFloorY(), $position->getFloorZ(), VanillaBlocks::AIR(), false);
		ArenaFallingBlock::create($world, $position, $block, self::FALLING_BLOCK_TICKS)->spawnToAll();
	}

	protected function onTimeUp() : void {
		$this->finishWithSurvivors();
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_TNT_RUN_WON, TranslationKeys::MICROGAME_THREW_OFF_STAGE);
	}

	protected function getFallMessageKey() : null {
		return null;
	}
}