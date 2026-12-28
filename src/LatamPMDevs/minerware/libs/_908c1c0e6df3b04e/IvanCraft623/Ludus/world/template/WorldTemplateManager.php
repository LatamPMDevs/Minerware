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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\template;

use Closure;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\ArenaWorldManager;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider\ArenaWorldData;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\WorldArchive;
use Logger;
use pocketmine\nbt\NbtException;
use pocketmine\utils\Filesystem;
use pocketmine\world\format\io\exception\CorruptedWorldException;
use pocketmine\world\format\io\exception\UnsupportedWorldFormatException;
use pocketmine\world\format\io\WorldProviderManager;
use Symfony\Component\Filesystem\Path;
use function array_diff;
use function array_filter;
use function array_map;
use function array_values;
use function basename;
use function clearstatcache;
use function count;
use function filemtime;
use function filesize;
use function hash;
use function is_dir;
use function is_file;
use function preg_match;
use function realpath;
use function scandir;
use function str_contains;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * The map files that matches are copied from. Each one is extracted and opened once, however many matches use it.
 */
final class WorldTemplateManager{

	/** @var array<string, WorldTemplate> template name => template */
	private array $templates = [];

	/** @var array<string, string> template name => file or folder it was loaded from */
	private array $sourcePaths = [];

	/**
	 * @param string $directory folder where the `.zip` files are extracted. Only one server can use it at a time
	 */
	public function __construct(
		private readonly WorldProviderManager $providerManager,
		private readonly Logger $logger,
		private readonly string $directory
	){
	}

	/**
	 * Loads a map from a `.zip` file or a world folder. It does nothing if it is already loaded and has not changed.
	 * A folder is never loaded again, even if it changes.
	 *
	 * A `.zip` file is only extracted again when it changes, also after a restart.
	 *
	 * @throws WorldTemplateException
	 */
	public function loadTemplate(string $name, string $sourcePath) : void{
		self::validateName($name);

		$realPath = realpath($sourcePath);
		if($realPath === false){
			throw new WorldTemplateException("Missing world template source '$sourcePath'");
		}

		$previousPath = $this->sourcePaths[$name] ?? $realPath;
		if($previousPath !== $realPath){
			throw new WorldTemplateException("There is already a map called '$name', from '$previousPath'");
		}

		if(is_dir($sourcePath)){
			$sourceKey = "dir:" . $realPath;
			if($this->getTemplate($name)?->getSourceKey() === $sourceKey){
				return;
			}

			$this->openTemplateFromDirectory($name, $sourcePath, $sourceKey, null);
			$this->sourcePaths[$name] = $realPath;
			return;
		}
		clearstatcache(true, $sourcePath);
		$size = filesize($sourcePath);
		$mtime = filemtime($sourcePath);
		$stampHash = hash("xxh3", ($size === false ? "0" : (string) $size) . ":" . ($mtime === false ? "0" : (string) $mtime));
		$sourceKey = "zip:" . $stampHash;
		if($this->getTemplate($name)?->getSourceKey() === $sourceKey){
			return;
		}

		$folderName = $name . "-" . $stampHash;
		$extractDir = Path::join($this->directory, $folderName);
		$hadPrevious = isset($this->templates[$name]);
		$cleanup = static function() use ($extractDir) : void{
			if(is_dir($extractDir)){
				Filesystem::recursiveUnlink($extractDir);
			}
		};

		$isCached = is_dir($extractDir);
		if(!$isCached){
			WorldArchive::extract($sourcePath, $extractDir);
		}

		try{
			$this->openTemplateFromDirectory($name, $extractDir, $sourceKey, $cleanup);
		}catch(WorldTemplateException $e){
			if(self::isUsedElsewhere($e)){
				throw new WorldTemplateException("'$extractDir' is already in use. " .
					"If a match is still playing this version of the map, load it again when it ends. If not, another server or plugin uses the same folder, and each one needs its own", 0, $e);
			}
			if(!$isCached){
				$cleanup();
				throw $e;
			}

			// The copy from the last time is damaged, but the .zip file can still be fine.
			WorldArchive::extract($sourcePath, $extractDir);
			$this->openTemplateFromDirectory($name, $extractDir, $sourceKey, $cleanup);
		}
		$this->sourcePaths[$name] = $realPath;
		if(!$hadPrevious){
			$this->sweepStaleExtractedDirectories($name, $folderName);
		}
	}

	/**
	 * @internal used by {@see ArenaWorldManager}
	 */
	public function getTemplate(string $name) : ?WorldTemplate{
		return $this->templates[$name] ?? null;
	}

	/**
	 * Closes every template when the server stops. The extracted worlds stay for the next start.
	 */
	public function closeAll() : void{
		foreach($this->templates as $template){
			$template->retire(false);
		}

		$this->templates = [];
		$this->sourcePaths = [];
	}

	/**
	 * PocketMine-MP reports a world that is already open as if it was damaged, so only the message of LevelDB tells.
	 */
	private static function isUsedElsewhere(WorldTemplateException $exception) : bool{
		return str_contains($exception->getMessage(), "/LOCK: ");
	}

	private static function findWorldRoot(string $dir) : string{
		if(is_file(Path::join($dir, "level.dat")) || is_dir(Path::join($dir, "db"))){
			return $dir;
		}

		$worlds = array_values(array_filter(
			self::getSubdirectories($dir),
			static fn(string $child) : bool => is_file(Path::join($child, "level.dat"))
		));

		return count($worlds) === 1 ? $worlds[0] : $dir;
	}

	/**
	 * It doesn't use glob(), because the path of the server can have characters that mean something to it.
	 *
	 * @return list<string> full paths
	 */
	private static function getSubdirectories(string $dir) : array{
		$paths = array_map(static fn(string $name) : string => Path::join($dir, $name), array_diff(scandir($dir) ?: [], [".", ".."]));

		return array_values(array_filter($paths, is_dir(...)));
	}

	/**
	 * @param ?Closure() : void $cleanupStorage
	 * @throws WorldTemplateException
	 */
	private function openTemplateFromDirectory(string $name, string $dir, string $sourceKey, ?Closure $cleanupStorage) : void{
		$root = self::findWorldRoot($dir);

		$providers = $this->providerManager->getMatchingProviders($root);
		if(count($providers) !== 1){
			throw new WorldTemplateException("Unknown or ambiguous world format for template '$name'");
		}

		try{
			$provider = array_values($providers)[0]->fromPath($root, $this->logger);
		}catch(CorruptedWorldException | UnsupportedWorldFormatException $e){
			throw new WorldTemplateException($e->getMessage(), 0, $e);
		}

		try{
			ArenaWorldData::copy($name, $provider->getWorldData()); // a match would fail with what is missing
		}catch(NbtException $e){
			$provider->close();
			throw new WorldTemplateException("The level.dat file of '$name' is not complete: " . $e->getMessage(), 0, $e);
		}

		$previous = $this->templates[$name] ?? null;
		$this->templates[$name] = new WorldTemplate($provider, $sourceKey, $cleanupStorage);
		$previous?->retire(true);
	}

	private function sweepStaleExtractedDirectories(string $name, string $activeFolderName) : void{
		if(!is_dir($this->directory)){
			return;
		}

		foreach(self::getSubdirectories($this->directory) as $dir){
			$folderName = basename($dir);
			// "Snow-" is also the start of the folders of a template named "Snow-2", so check that only the stamp follows.
			if(
				$folderName !== $activeFolderName && str_starts_with($folderName, "$name-") &&
				preg_match('/^[0-9a-f]{16}$/', substr($folderName, strlen($name) + 1)) === 1
			){
				Filesystem::recursiveUnlink($dir);
			}
		}
	}

	/**
	 * @throws WorldTemplateException
	 */
	public static function validateName(string $name) : void{
		if(preg_match('/^[a-zA-Z0-9_-]+$/', $name) !== 1){
			throw new WorldTemplateException("The name of a map can only have letters, numbers, '_' and '-', not '$name'");
		}
	}
}