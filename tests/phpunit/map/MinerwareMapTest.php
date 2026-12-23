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

namespace LatamPMDevs\minerware\map;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\utils\Filesystem;
use pocketmine\utils\Utils;
use ZipArchive;
use function basename;
use function glob;
use function json_decode;
use function str_replace;
use const JSON_THROW_ON_ERROR;

final class MinerwareMapTest extends TestCase {

	private const MAPS_FOLDER = __DIR__ . "/../../../resources/maps/";

	/**
	 * @return array<string, mixed>
	 */
	private static function validData() : array {
		return [
			"name" => "Test",
			"platform" => [
				"corner1" => ["x" => 10, "y" => 64, "z" => 10],
				"corner2" => ["x" => 33, "y" => 64, "z" => 33]
			],
			"spawns" => [["x" => 20.5, "y" => 66, "z" => 20.5]],
			"cages" => [
				"winners" => ["x" => 0, "y" => 90, "z" => 0],
				"losers" => ["x" => 50, "y" => 90, "z" => 50]
			]
		];
	}

	public function testRoundTrip() : void {
		$data = self::validData();
		$data["spawns"] = [["x" => 20.5, "y" => 66, "z" => 20.5], ["x" => 25.5, "y" => 66, "z" => 25.5]];
		$map = MinerwareMap::fromArray($data);

		self::assertSame("Test", $map->getName());
		self::assertCount(2, $map->getSpawns());
		self::assertEquals($data, $map->toArray());
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function bundledMaps() : iterable {
		foreach (Utils::assumeNotFalse(glob(self::MAPS_FOLDER . "*.json")) as $file) {
			yield basename($file, ".json") => [$file];
		}
	}

	#[DataProvider("bundledMaps")]
	public function testEveryBundledMapCanBeLoaded(string $file) : void {
		/** @var array<string, mixed> $data */
		$data = json_decode(Filesystem::fileGetContents($file), true, flags: JSON_THROW_ON_ERROR);
		$world = new ZipArchive();

		self::assertSame(basename($file, ".json"), MinerwareMap::fromArray($data)->getName());
		self::assertTrue($world->open(str_replace(".json", ".zip", $file), ZipArchive::CHECKCONS));
		self::assertNotFalse($world->locateName("level.dat", ZipArchive::FL_NODIR));
	}

	/**
	 * @return iterable<string, array{string, array<mixed>}>
	 */
	public static function invalidKeys() : iterable {
		yield "no spawns" => ["spawns", []];
		yield "wrong size" => ["platform", ["corner1" => ["x" => 0, "y" => 64, "z" => 0], "corner2" => ["x" => 9, "y" => 64, "z" => 23]]];
		yield "corners at different heights" => ["platform", ["corner1" => ["x" => 10, "y" => 64, "z" => 10], "corner2" => ["x" => 33, "y" => 65, "z" => 33]]];
	}

	/**
	 * @param array<mixed> $value
	 */
	#[DataProvider("invalidKeys")]
	public function testInvalidData(string $key, array $value) : void {
		$data = self::validData();
		$data[$key] = $value;

		$this->expectException(InvalidArgumentException::class);
		MinerwareMap::fromArray($data);
	}
}
