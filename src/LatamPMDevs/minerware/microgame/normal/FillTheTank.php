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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\fakeblocks\FakeBlockManager;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\element\Tank;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use pocketmine\block\VanillaBlocks;
use pocketmine\block\Water;
use pocketmine\event\player\PlayerBucketFillEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\LiquidBucket;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\world\Position;
use function mt_rand;

/**
 * Players carry water from a puddle to a tank, without seeing each other.
 */
final class FillTheTank extends Microgame {
	use LosesInVoid;

	private const POOL_SIZE = 3; //blocks per side

	private ?Tank $tank = null;

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_FILL_THE_TANK_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 20;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::USE_BLOCKS, PlayerAction::FILL_BUCKETS];
	}

	protected function getGameMode() : GameMode {
		return GameMode::SURVIVAL;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$minPos = $this->arena->getMap()->getPlatformMinPos();
		$maxPos = $this->arena->getMap()->getPlatformMaxPos();
		$poolMin = new Vector3(
			mt_rand($minPos->getFloorX() + 1, $maxPos->getFloorX() - (self::POOL_SIZE + 1)),
			$maxPos->y,
			mt_rand($minPos->getFloorZ() + 1, $maxPos->getFloorZ() - (self::POOL_SIZE + 1))
		);
		$poolMax = $poolMin->add(self::POOL_SIZE - 1, 0, self::POOL_SIZE - 1);

		$this->clearMiniPlatforms($stage);
		$stage->addFill($minPos->down(), $maxPos->down(), VanillaBlocks::STONE()); // holds the water
		$stage->addFill($poolMin, $poolMax, VanillaBlocks::WATER());

		$this->tank = new Tank($this->chooseTankPosition($poolMin, $poolMax), FakeBlockManager::getInstance());
		$this->tank->addTo($stage);
	}

	/**
	 * Anywhere on the platform but over the water.
	 */
	private function chooseTankPosition(Vector3 $poolMin, Vector3 $poolMax) : Position {
		$minPos = $this->arena->getMap()->getPlatformMinPos();
		$maxPos = $this->arena->getMap()->getPlatformMaxPos();

		do {
			$x = mt_rand($minPos->getFloorX(), $maxPos->getFloorX());
			$z = mt_rand($minPos->getFloorZ(), $maxPos->getFloorZ());
		} while ($x >= $poolMin->x && $x <= $poolMax->x && $z >= $poolMin->z && $z <= $poolMax->z);

		return new Position($x, $maxPos->getFloorY() + 1, $z, $this->arena->getWorld());
	}

	/**
	 * Players do not see each other until they win or lose.
	 */
	protected function preparePlayer(Player $player) : void {
		(new PlayerEquipment())->setItem(0, VanillaItems::BUCKET())->equip($player);
		foreach ($this->arena->getPlayers()->getActivePlayers() as $other) {
			$player->hidePlayer($other);
		}
		$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_FILL_THE_TANK_START);
	}

	private function showPlayers(Player $player) : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $other) {
			$player->showPlayer($other);
		}
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_FILL_THE_TANK_WON, TranslationKeys::MICROGAME_FILL_THE_TANK_LOST);
	}

	protected function cleanUp() : void {
		$world = $this->arena->getWorld();

		$this->tank?->destroy();
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$this->showPlayers($player);
			if ($world->getBlock($player->getPosition()) instanceof Water) {
				$player->teleport($player->getPosition()->up(2)); // the floor and the small platforms on it are about to come back
			}
		}
	}

	public function markAsWinner(Player $player) : void {
		parent::markAsWinner($player);
		$this->showPlayers($player);
	}

	public function markAsLoser(Player $player) : void {
		parent::markAsLoser($player);
		$this->showPlayers($player);
	}

	public function onPlayerLeave(Player $player) : void {
		parent::onPlayerLeave($player);
		$this->showPlayers($player);
		foreach ($this->arena->getPlayers()->getActivePlayers() as $other) {
			$other->showPlayer($player);
		}
	}

	/**
	 * @priority HIGH
	 */
	public function onInteract(PlayerInteractEvent $event) : void {
		$player = $event->getPlayer();
		if (!$this->isPlaying($player)) {
			return;
		}

		$item = $event->getItem();
		$hasWater = $item instanceof LiquidBucket && $item->getLiquid() instanceof Water;
		$isTank = $this->tank?->isAt($event->getBlock()->getPosition()) === true;

		if ($hasWater || $isTank) {
			$event->cancel();
		}
		if ($hasWater && $isTank) {
			$this->fillTank($player);
		}
	}

	private function fillTank(Player $player) : void {
		$buckets = $this->tank?->fill($player) ?? 0;

		$player->getInventory()->setItemInHand(VanillaItems::BUCKET());
		$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_FILL_THE_TANK_FILLED, [Placeholders::FILLED => $buckets, Placeholders::TANK_DEPTH => Tank::DEPTH]);
		if ($buckets >= Tank::DEPTH) {
			$this->cageAsWinner($player);
		}
	}

	public function onBucketFill(PlayerBucketFillEvent $event) : void {
		if (!$this->isPlaying($event->getPlayer())) {
			$event->cancel();
		}
	}
}