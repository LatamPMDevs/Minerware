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

namespace LatamPMDevs\minerware\language;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use function array_keys;
use function array_unique;
use function array_values;
use function dirname;
use function implode;
use function parse_ini_file;
use function preg_match_all;
use function sort;

final class TranslationKeysTest extends TestCase {

	public function testTheConstantsAreGeneratedFromEnglish() : void {
		$messages = parse_ini_file(dirname(__DIR__, 3) . "/resources/languages/en_US.ini", false, INI_SCANNER_RAW);
		self::assertIsArray($messages);
		unset($messages["name"]);
		preg_match_all('/\{%[A-Za-z0-9_]+\}/', implode("\n", $messages), $matches);

		self::assertConstants(array_keys($messages), TranslationKeys::class);
		self::assertConstants(array_unique($matches[0]), Placeholders::class);
	}

	/**
	 * @param array<int|string> $expected
	 * @param class-string $class
	 */
	private static function assertConstants(array $expected, string $class) : void {
		$constants = array_values((new ReflectionClass($class))->getConstants());
		sort($expected);
		sort($constants);
		self::assertSame($expected, $constants, "Run composer generate-translation-keys");
	}
}
