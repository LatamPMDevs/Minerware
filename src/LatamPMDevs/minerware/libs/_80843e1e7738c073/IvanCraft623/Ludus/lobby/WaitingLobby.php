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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\lobby;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\world\ArenaWorldManager;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\world\template\WorldTemplateException;
use Logger;
use pocketmine\entity\Location;
use pocketmine\utils\Config;
use pocketmine\utils\ConfigLoadException;
use pocketmine\world\World;
use pocketmine\world\WorldException;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Filesystem\Path;
use function array_rand;
use function is_file;

/**
 * Where players wait for their match. It has a `.json` file with its details and a `.zip` file with its world, and each
 * match gets its own copy.
 */
final class WaitingLobby{

	public const DEFAULT_NAME = "WaitingLobby";

	private const TEMPLATE_PREFIX = "_waiting_lobby_";

	private ?WaitingLobbyData $data = null;

	/**
	 * @param ?Closure(World, WaitingLobbyData) : void $onWorldCreated places what each copy has, such as leaderboards
	 */
	public function __construct(
		private readonly string $lobbyDirectory,
		private readonly ArenaWorldManager $arenaWorldManager,
		private readonly Logger $logger,
		private readonly ?Closure $onWorldCreated = null,
		private readonly string $fileBaseName = self::DEFAULT_NAME
	){
	}

	/**
	 * Loads its files. Returns false if they are missing or wrong.
	 */
	public function load() : bool{
		$jsonPath = $this->getJsonPath();
		$zipPath = $this->getZipPath();
		if(!is_file($jsonPath) || !is_file($zipPath)){
			$this->data = null;
			return false;
		}

		try{
			$data = WaitingLobbyData::fromArray((new Config($jsonPath, Config::JSON))->getAll());
			$this->arenaWorldManager->getTemplateManager()->loadTemplate(self::TEMPLATE_PREFIX . $this->fileBaseName, $zipPath);
			$this->data = $data;
			return true;
		}catch(ConfigLoadException | InvalidArgumentException | WorldTemplateException $e){
			$this->data = null;
			$this->logger->warning("Could not load waiting lobby '{$this->fileBaseName}': " . $e->getMessage());
			return false;
		}
	}

	/**
	 * Returns null until a waiting lobby is loaded.
	 */
	public function getData() : ?WaitingLobbyData{
		return $this->data;
	}

	/**
	 * Creates the waiting lobby of a match, which goes away like any other of its worlds.
	 *
	 * @throws WaitingLobbyNotFoundException if no waiting lobby is loaded
	 * @throws WorldTemplateException
	 * @throws WorldException                if the world cannot be created
	 */
	public function createWorld(UuidInterface $arenaId) : World{
		$data = $this->requireData();

		$world = $this->arenaWorldManager->createWorld($arenaId, self::TEMPLATE_PREFIX . $this->fileBaseName);

		$world->setTime($data->timeTicks);
		$world->stopTime();

		if($this->onWorldCreated !== null){
			($this->onWorldCreated)($world, $data);
		}

		return $world;
	}

	/**
	 * @throws WaitingLobbyNotFoundException
	 */
	public function getRandomSpawn(World $world) : Location{
		$data = $this->requireData();
		$spawn = $data->spawns[array_rand($data->spawns)];
		return $spawn->toLocation($world);
	}

	public function getJsonPath() : string{
		return Path::join($this->lobbyDirectory, $this->fileBaseName . ".json");
	}

	public function getZipPath() : string{
		return Path::join($this->lobbyDirectory, $this->fileBaseName . ".zip");
	}

	private function requireData() : WaitingLobbyData{
		return $this->data ?? throw new WaitingLobbyNotFoundException("No waiting lobby is configured or loaded");
	}
}