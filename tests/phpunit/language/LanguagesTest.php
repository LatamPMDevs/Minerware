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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_diff;
use function array_keys;
use function array_unique;
use function array_values;
use function basename;
use function glob;
use function parse_ini_file;
use function preg_match_all;
use function sort;
use function strval;
use const INI_SCANNER_RAW;

final class LanguagesTest extends TestCase {

	private const DIR = __DIR__ . "/../../../resources/languages/";

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function languages() : iterable {
		foreach (glob(self::DIR . "*.ini") ?: [] as $file) {
			yield basename($file, ".ini") => [$file];
		}
	}

	#[DataProvider("languages")]
	public function testSameKeysAndPlaceholdersAsEnglish(string $file) : void {
		$english = parse_ini_file(self::DIR . "en_US.ini", false, INI_SCANNER_RAW);
		$locale = parse_ini_file($file, false, INI_SCANNER_RAW);
		self::assertIsArray($english);
		self::assertIsArray($locale);

		$englishKeys = array_keys($english);
		$localeKeys = array_keys($locale);
		self::assertSame([], array_diff($englishKeys, $localeKeys), "Missing keys");
		self::assertSame([], array_diff($localeKeys, $englishKeys), "Unknown keys");

		foreach ($english as $key => $text) {
			self::assertSame(
				self::extractPlaceholders(strval($text)),
				self::extractPlaceholders(strval($locale[$key])),
				"Placeholder mismatch for key '$key' in " . basename($file)
			);
		}
	}

	/**
	 * @return list<string>
	 */
	private static function extractPlaceholders(string $text) : array {
		preg_match_all('/\{%[A-Za-z0-9_]+\}/', $text, $matches);
		$placeholders = array_values(array_unique($matches[0]));
		sort($placeholders);
		return $placeholders;
	}
}
