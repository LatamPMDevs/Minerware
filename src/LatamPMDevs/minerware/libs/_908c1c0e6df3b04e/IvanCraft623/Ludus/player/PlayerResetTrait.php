<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\player;

use pocketmine\player\GameMode;
use pocketmine\player\Player;

/**
 * Clears what a match or an editor leaves in a player.
 */
trait PlayerResetTrait{

	/**
	 * Leaves a player as if they had just appeared: no items, effects or experience, and with full health and hunger.
	 * In an arena, override it to clear also what your game adds to them, and call the parent when you do.
	 *
	 * @param ?GameMode $gameMode null to keep the one they have
	 */
	public function resetPlayer(Player $player, ?GameMode $gameMode = null) : void{
		// Both change what is reset below: a window gives its items back, and Health Boost takes its hearts away.
		$player->removeCurrentWindow();
		$player->getEffects()->clear();

		$player->extinguish();
		$player->setNoClientPredictions(false);
		$player->setInvisible(false);
		$player->setSilent(false);
		$player->setScale(1.0);
		$player->setAbsorption(0.0);
		$player->setAirSupplyTicks($player->getMaxAirSupplyTicks());
		$player->setMaxHealth(20);
		$player->setHealth(20);
		$player->getHungerManager()->setFood(20);
		$player->getHungerManager()->setSaturation(20.0);
		$player->getXpManager()->setXpAndProgress(0, 0.0);

		$player->getInventory()->clearAll();
		$player->getInventory()->setHeldItemIndex(0);
		$player->getArmorInventory()->clearAll();
		$player->getCursorInventory()->clearAll();
		$player->getOffHandInventory()->clearAll();

		if($gameMode !== null){
			$player->setGamemode($gameMode);
		}
		$player->setAllowFlight($player->isCreative(true));
		$player->setFlying($player->isSpectator());
	}
}