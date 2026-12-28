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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\world\provider;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\world\ArenaWorldManager;
use Logger;
use pocketmine\world\format\io\exception\CorruptedWorldException;
use pocketmine\world\format\io\WorldProviderManagerEntry;
use function basename;
use function rtrim;

/**
 * Lets PocketMine-MP open the world that {@see ArenaWorldManager} is creating, which has no folder in `worlds/`.
 *
 * @internal used by {@see ArenaWorldManager}
 */
final class ArenaWorldProviderEntry extends WorldProviderManagerEntry{

	public function __construct(
		private readonly ArenaWorldManager $arenaWorldManager
	){
		parent::__construct(static fn(string $path) : bool => $arenaWorldManager->getPendingProvider(self::extractFolderName($path)) !== null);
	}

	public function fromPath(string $path, Logger $logger) : ArenaWorldProvider{
		$folder = self::extractFolderName($path);

		return $this->arenaWorldManager->getPendingProvider($folder) ?? throw new CorruptedWorldException("Nobody is creating the arena world '$folder'");
	}

	private static function extractFolderName(string $path) : string{
		return basename(rtrim($path, "/\\"));
	}
}