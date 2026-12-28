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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\map;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\config\InvalidConfigException;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\template\WorldTemplateException;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\template\WorldTemplateManager;
use Logger;
use pocketmine\utils\Config;
use pocketmine\utils\ConfigLoadException;
use SplFileInfo;
use Symfony\Component\Filesystem\Path;
use function array_rand;
use function basename;
use function copy;
use function count;
use function file_exists;
use function is_dir;
use function mkdir;
use function scandir;
use function str_ends_with;
use function str_starts_with;
use function strtolower;

/**
 * The maps of a game. Each one has a `.json` file with its details and a `.zip` file with its world.
 *
 * @template TMap of Map
 */
final class MapManager{

	private const RESOURCES_FOLDER = "maps/";
	private const DETAILS_EXTENSION = ".json";
	private const WORLD_EXTENSION = ".zip";

	/** @var array<string, TMap> name => map */
	private array $maps = [];

	/** @var array<string, string> name in lowercase => name */
	private array $namesByLowercase = [];

	/**
	 * @param string                       $mapsPath   folder of the `.json` files
	 * @param string                       $worldsPath folder of the `.zip` files, which can be the same
	 * @param Closure(array<mixed>) : TMap $parseMap   throws an {@see InvalidArgumentException} or an {@see InvalidConfigException} if the details are wrong
	 */
	public function __construct(
		private readonly string $mapsPath,
		private readonly string $worldsPath,
		private readonly WorldTemplateManager $templateManager,
		private readonly Logger $logger,
		private readonly Closure $parseMap
	){
		foreach([$mapsPath, $worldsPath] as $path){
			if(!is_dir($path)){
				mkdir($path, 0777, true);
			}
		}
	}

	/**
	 * Copies the maps that come with a plugin, in its `resources/maps` folder. It skips the files the server already has.
	 *
	 * @param array<SplFileInfo> $resources what `PluginBase::getResources()` returns
	 */
	public function saveDefaultMaps(array $resources) : void{
		foreach($resources as $path => $file){
			$path = (string) $path;
			if(!str_starts_with($path, self::RESOURCES_FOLDER) || !str_ends_with($path, self::DETAILS_EXTENSION)){
				continue;
			}

			$name = basename($path, self::DETAILS_EXTENSION);
			$world = $resources[self::RESOURCES_FOLDER . $name . self::WORLD_EXTENSION] ?? null;
			if($world !== null){
				self::copyIfMissing($file, $this->getMapPath($name));
				self::copyIfMissing($world, $this->getWorldPath($name));
			}
		}
	}

	private static function copyIfMissing(SplFileInfo $file, string $targetPath) : void{
		if(!file_exists($targetPath)){
			copy($file->getPathname(), $targetPath);
		}
	}

	/**
	 * Loads every map of the folder. Those that are wrong are skipped with a warning.
	 */
	public function loadMaps() : void{
		// Not glob(), because the path of the server can have characters that mean something to it.
		foreach(scandir($this->mapsPath) ?: [] as $fileName){
			if(!str_ends_with($fileName, self::DETAILS_EXTENSION)){
				continue;
			}

			try{
				$map = ($this->parseMap)((new Config(Path::join($this->mapsPath, $fileName), Config::JSON))->getAll());
				if($map->getName() . self::DETAILS_EXTENSION !== $fileName){
					throw new InvalidArgumentException("The file must be called like the map, '" . $map->getName() . "'");
				}
				$this->addMap($map);
			}catch(ConfigLoadException | InvalidArgumentException | InvalidConfigException | WorldTemplateException $e){
				$this->logger->warning("Skipping map '$fileName': " . $e->getMessage());
			}
		}
	}

	/**
	 * Adds a map, or replaces the one with its name. Its world must already be at {@see self::getWorldPath()}.
	 *
	 * @param TMap $map
	 * @throws WorldTemplateException
	 */
	public function saveMap(Map $map) : void{
		$this->addMap($map);
		(new Config($this->getMapPath($map->getName()), Config::JSON, $map->toArray()))->save();
	}

	/**
	 * @param TMap $map
	 * @throws WorldTemplateException
	 */
	private function addMap(Map $map) : void{
		$name = $map->getName();
		$this->validateName($name);

		$this->templateManager->loadTemplate($name, $this->getWorldPath($name));
		$this->maps[$name] = $map;
		$this->namesByLowercase[strtolower($name)] = $name;
	}

	/**
	 * Checks that a map can have this name, for example before closing its editor.
	 *
	 * @throws WorldTemplateException
	 */
	public function validateName(string $name) : void{
		WorldTemplateManager::validateName($name);

		$existingName = $this->namesByLowercase[strtolower($name)] ?? $name;
		if($existingName !== $name){
			throw new WorldTemplateException("There is already a map called '$existingName', and capitals are not enough to tell them apart");
		}
	}

	/**
	 * @return array<string, TMap> name => map
	 */
	public function getMaps() : array{
		return $this->maps;
	}

	/**
	 * @param string $name capitals don't matter
	 *
	 * @return ?TMap
	 */
	public function getMap(string $name) : ?Map{
		return $this->maps[$this->namesByLowercase[strtolower($name)] ?? ""] ?? null;
	}

	/**
	 * @return ?TMap null if there are no maps
	 */
	public function getRandomMap() : ?Map{
		return count($this->maps) === 0 ? null : $this->maps[array_rand($this->maps)];
	}

	/**
	 * Where the details of a map are, or would be if it does not exist yet.
	 */
	public function getMapPath(string $name) : string{
		return Path::join($this->mapsPath, $name . self::DETAILS_EXTENSION);
	}

	/**
	 * Where the world of a map is, or would be if it does not exist yet.
	 */
	public function getWorldPath(string $name) : string{
		return Path::join($this->worldsPath, $name . self::WORLD_EXTENSION);
	}
}