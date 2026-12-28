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
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use pocketmine\block\TNT;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\FlintSteel;
use pocketmine\item\VanillaItems;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use function array_rand;

/**
 * Whoever lights a TNT wins, even if they fall afterwards.
 */
final class IgniteTNT extends Microgame {
	use LosesInVoid;

	private int $ignitedCount = 0;

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_IGNITE_TNT_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 15;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::USE_BLOCKS, PlayerAction::PLACE_BLOCKS];
	}

	protected function getGameMode() : GameMode {
		return GameMode::SURVIVAL;
	}

	protected function buildStage(BlockChanges $stage) : void {
		foreach ($this->arena->getMap()->getMiniPlatforms() as $positions) {
			$stage->addBlock($positions[array_rand($positions)], VanillaBlocks::TNT());
		}
	}

	protected function preparePlayer(Player $player) : void {
		(new PlayerEquipment())->setItem(0, VanillaItems::FLINT_AND_STEEL())->equip($player);
	}

	protected function sendSummary(Player $player) : void {
		$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_IGNITE_TNT_TOTAL, [Placeholders::COUNT => $this->ignitedCount]);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_IGNITE_TNT_WON, TranslationKeys::MICROGAME_IGNITE_TNT_LOST);
	}

	/**
	 * @priority HIGH
	 */
	public function onInteract(PlayerInteractEvent $event) : void {
		$player = $event->getPlayer();
		if ($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK || !$event->getItem() instanceof FlintSteel) {
			return;
		}
		if ($player->isSneaking() || !$event->getBlock() instanceof TNT) {
			$event->cancel();
			return;
		}

		$this->ignitedCount++;
		$this->markAsWinner($player);
	}
}