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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\lobby;

use Closure;
use pocketmine\player\Player;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Utils;
use pocketmine\world\World;
use pocketmine\world\WorldManager;

/**
 * Where players go when they leave a match: what the handler does if there is one, or else the lobby world, which is the
 * default one unless you choose another.
 */
final class ServerLobby{

	/** @var ?Closure(Player) : void */
	private ?Closure $handler = null;

	/**
	 * @param ?string $worldName the lobby world, or null for the default one of the server
	 */
	public function __construct(
		private readonly WorldManager $worldManager,
		private readonly ?string $worldName = null
	){
	}

	/**
	 * Changes how players are taken to the lobby, for example with the method of another plugin.
	 *
	 * @param ?Closure(Player) : void $handler
	 */
	public function setHandler(?Closure $handler) : self{
		if($handler !== null){
			Utils::validateCallableSignature(static function(Player $player) : void{
			}, $handler);
		}

		$this->handler = $handler;

		return $this;
	}

	/**
	 * Takes a player to the lobby, with the handler if there is one.
	 */
	public function send(Player $player) : void{
		if($this->handler !== null){
			($this->handler)($player);
			return;
		}

		$player->teleport($this->getWorld()->getSafeSpawn());
	}

	private function getWorld() : World{
		if($this->worldName !== null){
			$this->worldManager->loadWorld($this->worldName); // PocketMine-MP only loads the default one by itself
			$world = $this->worldManager->getWorldByName($this->worldName);
			if($world !== null){
				return $world;
			}
		}

		return $this->worldManager->getDefaultWorld()
			?? throw new AssumptionFailedError("Server has no default world to return players to");
	}
}