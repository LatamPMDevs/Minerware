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
use function explode;
use function file_get_contents;
use function preg_match_all;
use function str_starts_with;
use function strpos;
use function substr;
use const PREG_SET_ORDER;

final class DocsTest extends TestCase {

	private const ROOT = __DIR__ . "/../..";
	private const NEW_NETWORK_CLASS = "src/LatamPMDevs/minerware/join/MinerwareNetwork.php"; //the only file of the page that doesn't exist

	public function testTheMicrogameOfTheGuideIsTheExample() : void {
		$example = self::read(self::ROOT . "/examples/stand-on-gold/src/StandOnGold/StandOnGold.php");
		$classPosition = strpos($example, "final class");
		self::assertNotFalse($classPosition);

		self::assertStringContainsString("```php\n" . substr($example, $classPosition) . "```", self::read(self::ROOT . "/docs/new-microgames.md"));
	}

	public function testTheLinesToChangeForANetworkExist() : void {
		preg_match_all('/\*\*`(src[^`]+)`\*\*|```diff\n(.*?)```/s', self::read(self::ROOT . "/docs/network.md"), $matches, PREG_SET_ORDER);
		$code = "";
		$lineCount = 0;

		foreach ($matches as $match) {
			$file = $match[1] ?? "";
			if ($file !== "") {
				$code = $file === self::NEW_NETWORK_CLASS ? "" : self::read(self::ROOT . "/" . $file);
				continue;
			}

			foreach (explode("\n", $match[2] ?? "") as $line) {
				if (str_starts_with($line, "-") || str_starts_with($line, " ")) {
					self::assertStringContainsString(substr($line, 1) . "\n", $code);
					$lineCount++;
				}
			}
		}

		self::assertGreaterThan(0, $lineCount);
	}

	private static function read(string $file) : string {
		$text = file_get_contents($file);
		self::assertIsString($text);
		return $text;
	}
}
