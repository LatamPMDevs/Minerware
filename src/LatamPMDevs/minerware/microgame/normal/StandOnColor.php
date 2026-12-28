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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\element\FloorColor;
use LatamPMDevs\minerware\microgame\KnockbackMicrogame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\block\Block;
use pocketmine\player\Player;

/**
 * Whoever is on the right color at the end wins.
 */
final class StandOnColor extends KnockbackMicrogame {

	private readonly FloorColor $color;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->color = FloorColor::choose();
	}

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_STAND_ON_COLOR_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 8;
	}

	protected function getTopHitterMessageKey() : string {
		return TranslationKeys::MICROGAME_STAND_ON_COLOR_TOP_HITTER;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$map = $this->arena->getMap();

		$this->clearMiniPlatforms($stage);
		$stage->addGeneratedFill($map->getPlatformMinPos(), $map->getPlatformMaxPos(), static fn () : Block => FloorColor::choose()->getWool());
	}

	protected function preparePlayer(Player $player) : void {
		$this->sendStartTitle($player, TranslationKeys::MICROGAME_STAND_ON_COLOR_START, [Placeholders::COLOR => $this->getColorName($player)]);
		(new PlayerEquipment())
			->setItem(0, $this->createStick($player))
			->setItem(8, $this->color->getWool()->asItem())
			->equip($player);
	}

	protected function onTimeUp() : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$floor = $this->arena->getWorld()->getBlock($player->getLocation()->down());
			if ($floor->isSameState($this->color->getWool())) {
				$this->markAsWinner($player);
			}
		}
	}

	protected function sendSummary(Player $player) : void {
		parent::sendSummary($player);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_STAND_ON_COLOR_WON, TranslationKeys::MICROGAME_STAND_ON_COLOR_LOST, [
			Placeholders::COLOR => $this->getColorName($player)
		]);
	}

	private function getColorName(Player $viewer) : string {
		return $this->color->getStyleTag() . $this->translator->translate($viewer, $this->color->getNameKey());
	}
}