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

use EnderGames\EnderStyle\StyleLinter;
use EnderGames\EnderStyle\Tag;
use IvanCraft623\languages\Language;
use PhpToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use function array_map;
use function basename;
use function file_get_contents;
use function glob;
use function parse_ini_file;
use function str_ends_with;
use function strval;
use const INI_SCANNER_RAW;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_ENCAPSED_AND_WHITESPACE;

/**
 * Language files hold tags, never color codes.
 */
final class StyleTest extends TestCase {

	private const LANGUAGES = __DIR__ . "/../../resources/languages/";

	/**
	 * @return iterable<string, array{string, array<string, string>}>
	 */
	public static function languages() : iterable {
		foreach (glob(self::LANGUAGES . "*.ini") ?: [] as $file) {
			$texts = parse_ini_file($file, false, INI_SCANNER_RAW);
			self::assertNotFalse($texts);
			yield basename($file, ".ini") => [basename($file, ".ini"), array_map(strval(...), $texts)];
		}
	}

	/**
	 * @param array<string, string> $texts
	 */
	#[DataProvider("languages")]
	public function testLanguageFilesHoldTagsAndNoColorCodes(string $locale, array $texts) : void {
		foreach ($texts as $key => $text) {
			self::assertFalse(StyleLinter::containsRawCodes($text), "$locale.$key has a color code, use a tag");
			self::assertSame([], StyleLinter::findUnknownTags($text), "$locale.$key has unknown tags");
		}
	}

	/**
	 * The colors are in the language files, with the texts. The tags that the code does need come from {@see Tag}.
	 */
	public function testSourceHasNoTagsOrColorCodes() : void {
		$checked = 0;
		foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . "/../../src")) as $file) {
			if (!$file instanceof SplFileInfo || !str_ends_with($file->getPathname(), ".php")) {
				continue;
			}
			$code = (string) file_get_contents($file->getPathname());
			self::assertFalse(StyleLinter::containsRawCodes($code), $file->getPathname() . " has a color code, use a tag");
			foreach (PhpToken::tokenize($code) as $token) {
				if (!$token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])) {
					continue;
				}
				++$checked;
				self::assertDoesNotMatchRegularExpression(
					StyleLinter::TAG_PATTERN,
					$token->text,
					$file->getPathname() . ":" . $token->line . " has a tag, put the text in the language files"
				);
			}
		}
		self::assertGreaterThan(0, $checked);
	}
}
