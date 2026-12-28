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
use LatamPMDevs\minerware\microgame\CombatMicrogame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * An arrow always kills, and each kill gives another one.
 */
final class OneInTheChamber extends CombatMicrogame {

	private const ARROW_SLOT = 8; //hotbar

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_ONE_IN_THE_CHAMBER_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 20;
	}

	protected function getKillMessageKey() : string {
		return TranslationKeys::MICROGAME_ONE_IN_THE_CHAMBER_KILL;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$this->clearMiniPlatforms($stage);
	}

	protected function preparePlayer(Player $player) : void {
		(new PlayerEquipment())
			->setItem(0, VanillaItems::BOW())
			->setItem(1, VanillaItems::WOODEN_SWORD())
			->setItem(self::ARROW_SLOT, VanillaItems::ARROW())
			->equip($player);
	}

	protected function prepareSurroundings() : void {
		parent::prepareSurroundings();
		$this->arena->getWalls()->raise($this->journal);
	}

	protected function onTimeUp() : void {
		$this->finishWithSurvivors();
	}

	protected function sendSummary(Player $player) : void {
		parent::sendSummary($player);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_ONE_IN_THE_CHAMBER_WON, TranslationKeys::MICROGAME_FAILED_TO_SURVIVE);
	}

	protected function creditKill(Player $killer, Player $victim) : void {
		parent::creditKill($killer, $victim);

		$arrow = VanillaItems::ARROW();
		if (!$killer->getInventory()->contains($arrow)) {
			$killer->getInventory()->setItem(self::ARROW_SLOT, $arrow);
		} else {
			$killer->getInventory()->addItem($arrow);
		}
	}

	protected function onDeathWithoutKiller(Player $victim) : void {
		$this->messenger->sendPlain($victim, TranslationKeys::MICROGAME_ONE_IN_THE_CHAMBER_DIED_IN_COMBAT);
	}

	public function onArrowHit(EntityDamageByChildEntityEvent $event) : void {
		$victim = $event->getEntity();
		if ($victim instanceof Player && $event->getChild() instanceof Arrow) {
			$event->setBaseDamage($victim->getMaxHealth() * 2);
		}
	}
}