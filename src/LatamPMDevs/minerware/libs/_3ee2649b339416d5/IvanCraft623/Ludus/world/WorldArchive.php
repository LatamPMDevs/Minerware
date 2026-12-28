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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\world;

use ErrorException;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\world\template\WorldTemplateException;
use pocketmine\errorhandler\ErrorToExceptionHandler;
use pocketmine\utils\Filesystem;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Filesystem\Path;
use UnexpectedValueException;
use ZipArchive;
use function dirname;
use function is_dir;
use function is_file;
use function mkdir;
use function realpath;
use function rename;
use function str_contains;
use function str_starts_with;
use function unlink;

/**
 * Packs a world as a `.zip` file and extracts it. If something fails halfway, no unfinished file or folder is left in its place.
 */
final class WorldArchive{

	/** @var array<string, true> files that only matter while a world is open */
	private const SKIPPED_FILENAMES = [
		"LOCK" => true,
		"LOG" => true,
		"LOG.old" => true,
	];

	private function __construct(){
	}

	/**
	 * Packs the files of a folder, replacing the `.zip` file if there is one.
	 *
	 * @throws WorldTemplateException
	 */
	public static function pack(string $sourceDirectory, string $zipPath) : void{
		$basePath = realpath($sourceDirectory);
		if($basePath === false || !is_dir($basePath)){
			throw new WorldTemplateException("Source world directory '$sourceDirectory' does not exist");
		}

		self::createDirectory(dirname($zipPath));

		$tmpZipPath = $zipPath . ".tmp";
		self::removeFileIfExists($tmpZipPath);

		try{
			self::writeArchive($basePath, $tmpZipPath);
			ErrorToExceptionHandler::trapAndRemoveFalse(static fn() : bool => rename($tmpZipPath, $zipPath));
		}catch(ErrorException | UnexpectedValueException $e){
			throw new WorldTemplateException("Could not pack '$sourceDirectory' into '$zipPath': " . $e->getMessage(), 0, $e);
		}finally{
			self::removeFileIfExists($tmpZipPath);
		}
	}

	/**
	 * @throws WorldTemplateException
	 * @throws ErrorException
	 * @throws UnexpectedValueException if a folder can't be read
	 */
	private static function writeArchive(string $basePath, string $zipPath) : void{
		$zip = new ZipArchive();
		if($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true){
			throw new WorldTemplateException("Could not open temporary archive '$zipPath' for writing");
		}

		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($basePath),
			RecursiveIteratorIterator::LEAVES_ONLY
		);

		foreach($files as $file){
			if(!$file instanceof SplFileInfo || !$file->isFile() || isset(self::SKIPPED_FILENAMES[$file->getFilename()])){
				continue;
			}

			$filePath = $file->getRealPath();
			if($filePath === false || !$zip->addFile($filePath, Path::makeRelative($filePath, $basePath))){
				throw new WorldTemplateException("Could not add '{$file->getPathname()}' to archive '$zipPath'");
			}
		}

		ErrorToExceptionHandler::trapAndRemoveFalse($zip->close(...));
	}

	/**
	 * Extracts a `.zip` file, unless one of its files would end up outside the folder.
	 *
	 * @throws WorldTemplateException
	 */
	public static function extract(string $zipPath, string $targetDirectory) : void{
		if(!is_file($zipPath)){
			throw new WorldTemplateException("Missing world archive '$zipPath'");
		}

		$zip = new ZipArchive();
		if($zip->open($zipPath) !== true){
			throw new WorldTemplateException("Could not open world archive '$zipPath'");
		}

		if($zip->numFiles === 0){
			$zip->close();
			throw new WorldTemplateException("World archive '$zipPath' is empty");
		}

		/** @var list<string> $names */
		$names = [];

		for($i = 0; $i < $zip->numFiles; $i++){
			$name = $zip->getNameIndex($i);
			if($name === false){
				$zip->close();
				throw new WorldTemplateException("Could not read entry #$i from archive '$zipPath'");
			}
			if(str_starts_with($name, "/") || str_starts_with($name, "\\") || str_contains($name, "..") || str_contains($name, ":")){
				$zip->close();
				throw new WorldTemplateException("World archive '$zipPath' contains unsafe entry '$name'");
			}
			$names[] = $name;
		}

		$tmpDir = $targetDirectory . ".tmp";
		self::removeDirectoryIfExists($tmpDir);
		self::createDirectory($tmpDir);

		try{
			ErrorToExceptionHandler::trapAndRemoveFalse(static fn() : bool => $zip->extractTo($tmpDir, $names));
			self::removeDirectoryIfExists($targetDirectory);
			ErrorToExceptionHandler::trapAndRemoveFalse(static fn() : bool => rename($tmpDir, $targetDirectory));
		}catch(ErrorException $e){
			throw new WorldTemplateException("Could not extract world archive '$zipPath' into '$targetDirectory': " . $e->getMessage(), 0, $e);
		}finally{
			$zip->close();
			self::removeDirectoryIfExists($tmpDir);
		}
	}

	/**
	 * @throws WorldTemplateException
	 */
	private static function createDirectory(string $path) : void{
		if(is_dir($path)){
			return;
		}

		try{
			ErrorToExceptionHandler::trapAndRemoveFalse(static fn() : bool => mkdir($path, 0777, true));
		}catch(ErrorException $e){
			throw new WorldTemplateException("Could not create folder '$path': " . $e->getMessage(), 0, $e);
		}
	}

	private static function removeDirectoryIfExists(string $path) : void{
		if(is_dir($path)){
			Filesystem::recursiveUnlink($path);
		}
	}

	private static function removeFileIfExists(string $path) : void{
		if(!is_file($path)){
			return;
		}

		try{
			ErrorToExceptionHandler::trapAndRemoveFalse(static fn() : bool => unlink($path));
		}catch(ErrorException){
			// Ignore cleanup failure when already handling an error.
		}
	}
}