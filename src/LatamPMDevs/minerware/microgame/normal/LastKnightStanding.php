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

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\CombatMicrogame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * Players fight with swords until the time is over.
 */
final class LastKnightStanding extends CombatMicrogame {

	private const SHARPNESS_LEVEL = 4;

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_LAST_KNIGHT_STANDING_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 22;
	}

	protected function getKillMessageKey() : string {
		return TranslationKeys::MICROGAME_LAST_KNIGHT_STANDING_KILL;
	}

	protected function preparePlayer(Player $player) : void {
		(new PlayerEquipment())
			->setItem(0, SpecialItems::ETERNITY_SWORD($this->translator->getLanguageOf($player), self::SHARPNESS_LEVEL))
			->setArmor(VanillaItems::IRON_HELMET(), VanillaItems::IRON_CHESTPLATE(), VanillaItems::LEATHER_PANTS(), VanillaItems::LEATHER_BOOTS())
			->equip($player);
	}

	protected function onTimeUp() : void {
		$this->finishWithSurvivors();
	}

	protected function sendSummary(Player $player) : void {
		parent::sendSummary($player);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_LAST_KNIGHT_STANDING_WON, TranslationKeys::MICROGAME_FAILED_TO_SURVIVE);
	}
}