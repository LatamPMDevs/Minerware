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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\KnockbackMicrogame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\block\VanillaBlocks;
use pocketmine\player\Player;
use function array_rand;

/**
 * Only some platforms, made of diamond, stay when the floor breaks.
 */
final class StandOnDiamond extends KnockbackMicrogame {

	private const DIAMOND_PLATFORMS = 4;
	private const FLOOR_BREAK_SECONDS = 3; //before the end

	/** @var array<int, true> keys of the mini platforms that stay */
	private array $diamondPlatforms = [];

	private bool $isFloorBroken = false;

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_STAND_ON_DIAMOND_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 16;
	}

	protected function getTopHitterMessageKey() : string {
		return TranslationKeys::MICROGAME_STAND_ON_DIAMOND_TOP_HITTER;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$miniPlatforms = $this->arena->getMap()->getMiniPlatforms();

		foreach (array_rand($miniPlatforms, self::DIAMOND_PLATFORMS) as $key) {
			$this->diamondPlatforms[$key] = true;
			foreach ($miniPlatforms[$key] as $position) {
				$stage->addBlock($position, VanillaBlocks::DIAMOND());
			}
		}
	}

	protected function preparePlayer(Player $player) : void {
		(new PlayerEquipment())->setItem(0, $this->createStick($player))->equip($player);
	}

	protected function update(int $elapsedTicks) : void {
		if (!$this->isFloorBroken && $this->getRemainingSeconds() <= self::FLOOR_BREAK_SECONDS) {
			$this->isFloorBroken = true;
			$this->breakFloor();
		}
	}

	private function breakFloor() : void {
		$map = $this->arena->getMap();
		$changes = new BlockChanges($this->arena->getWorld());

		$changes->addFill($map->getPlatformMinPos(), $map->getPlatformMaxPos(), VanillaBlocks::AIR());
		foreach ($map->getMiniPlatforms() as $key => $positions) {
			if (isset($this->diamondPlatforms[$key])) {
				continue;
			}
			foreach ($positions as $position) {
				$changes->addBlock($position, VanillaBlocks::AIR());
			}
		}

		$this->journal->build($changes);
	}

	protected function onTimeUp() : void {
		$this->finishWithSurvivors();
	}

	protected function sendSummary(Player $player) : void {
		parent::sendSummary($player);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_STAND_ON_DIAMOND_WON, TranslationKeys::MICROGAME_THREW_OFF_STAGE);
	}
}