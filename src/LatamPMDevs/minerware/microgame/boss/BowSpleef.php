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

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\block\TNT;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\ProjectileHitBlockEvent;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;

/**
 * The floor is TNT, and arrows on fire light it. Whoever hasn't reached the void when the time is over wins.
 */
final class BowSpleef extends Microgame {
	use LosesInVoid;

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_BOW_SPLEEF_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::BOSS;
	}

	public function getDurationSeconds() : int {
		return 120;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$map = $this->arena->getMap();

		$this->clearMiniPlatforms($stage);
		$stage->addFill($map->getPlatformMinPos(), $map->getPlatformMaxPos(), VanillaBlocks::TNT());
	}

	protected function preparePlayer(Player $player) : void {
		$bow = VanillaItems::BOW()
			->addEnchantment(new EnchantmentInstance(VanillaEnchantments::FLAME(), 1))
			->addEnchantment(new EnchantmentInstance(VanillaEnchantments::INFINITY(), 1));

		(new PlayerEquipment())
			->setItem(0, $bow)
			->setItem(1, VanillaItems::ARROW())
			->equip($player);
	}

	protected function onTimeUp() : void {
		$this->finish(remainingWin: true); // also those who are falling
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_BOW_SPLEEF_WON, TranslationKeys::MICROGAME_BOW_SPLEEF_LOST);
	}

	protected function getFallMessageKey() : null {
		return null;
	}

	/**
	 * @priority HIGH
	 */
	public function onProjectileHitBlock(ProjectileHitBlockEvent $event) : void {
		$projectile = $event->getEntity();
		if (!$projectile instanceof Arrow || !$projectile->isOnFire() || $this->arena->getBuildTracker()->isBuilding()) {
			return;
		}

		$hitPosition = $event->getBlockHit()->getPosition(); // PocketMine-MP lights this one
		foreach ($this->arena->getWorld()->getCollisionBlocks($projectile->getBoundingBox()->expandedCopy(0.25, 0.25, 0.25)) as $block) {
			if ($block instanceof TNT && !$block->getPosition()->equals($hitPosition)) {
				$block->ignite();
			}
		}
	}
}