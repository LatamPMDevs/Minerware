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

namespace LatamPMDevs\minerware;

use PHPUnit\Framework\TestCase;
use pocketmine\utils\Config;
use ReflectionClass;
use function array_keys;
use function array_values;
use function class_exists;
use function dirname;

final class PluginManifestTest extends TestCase {

	private const OP_ONLY_PERMISSIONS = [
		Permissions::COMMAND_ARENA,
		Permissions::COMMAND_MAP,
		Permissions::COMMAND_NPC,
		Permissions::COMMAND_DEFAULTLANGUAGE,
		Permissions::SIGN_CREATE,
		Permissions::SIGN_REMOVE,
	];

	public function testPluginYaml() : void {
		$manifest = (new Config(dirname(__DIR__, 2) . "/plugin.yml", Config::YAML))->getAll();
		$main = $manifest["main"] ?? null;
		self::assertIsString($main);
		self::assertTrue(class_exists($main), "Main class $main does not exist");

		$permissions = $manifest["permissions"] ?? null;
		self::assertIsArray($permissions);
		foreach (self::OP_ONLY_PERMISSIONS as $perm) {
			$entry = $permissions[$perm] ?? null;
			self::assertIsArray($entry, "Missing permission $perm");
			self::assertSame("op", $entry["default"] ?? null, "Admin permission $perm must default to op");
		}
		self::assertEqualsCanonicalizing(array_keys($permissions), array_values((new ReflectionClass(Permissions::class))->getConstants()), "Run composer generate-permissions");
	}
}
