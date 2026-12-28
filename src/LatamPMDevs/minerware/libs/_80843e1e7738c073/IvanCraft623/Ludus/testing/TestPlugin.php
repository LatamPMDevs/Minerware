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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\testing;

use pocketmine\plugin\DiskResourceProvider;
use pocketmine\plugin\PharPluginLoader;
use pocketmine\plugin\PluginBase;
use pocketmine\plugin\PluginDescription;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use pocketmine\thread\ThreadSafeClassLoader;
use Symfony\Component\Filesystem\Path;
use function is_dir;
use function mkdir;

/**
 * A plugin that is already enabled, with its data folder inside the one of its server. Its tasks run with {@see TaskScheduler::mainThreadHeartbeat()}.
 */
final class TestPlugin extends PluginBase{

	public static function create(Server $server) : self{
		$dataFolder = Path::join($server->getDataPath(), "plugin_data", "Test");
		if(is_dir($server->getDataPath()) && !is_dir($dataFolder)){
			mkdir($dataFolder, 0777, true);
		}

		$plugin = new self(
			new PharPluginLoader(new ThreadSafeClassLoader()),
			$server,
			new PluginDescription(["name" => "Test", "main" => "Test", "version" => "1.0.0", "api" => "5.0.0"]),
			$dataFolder,
			"",
			new DiskResourceProvider("")
		);
		$plugin->onEnableStateChange(true);

		return $plugin;
	}
}