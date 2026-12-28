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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\EnderGames\EnderStyle\Style;
use ErrorException;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\languages\Language;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\languages\Translator;
use pocketmine\errorhandler\ErrorToExceptionHandler;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Utils;
use Symfony\Component\Filesystem\Path;
use function array_keys;
use function array_values;
use function basename;
use function is_string;
use function parse_ini_file;
use function scandir;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function stripcslashes;
use const INI_SCANNER_RAW;

/**
 * The language files in the data folder.
 */
final class LanguageStore {

	private const FOLDER = "languages";
	private const EXTENSION = ".ini";
	private const KEY_NAME = "name"; //of the language itself

	public const FALLBACK_LOCALE = "en_US"; //always comes with the plugin

	public function __construct(private readonly PluginBase $plugin) {
	}

	/**
	 * Creates a translator with every language file.
	 */
	public function createTranslator(string $defaultLocale) : Translator {
		$translator = new Translator($this->plugin);

		$this->saveDefaults();
		$this->registerLanguages($translator);

		$language = $translator->getLanguage($defaultLocale);
		if ($language === null) {
			$this->plugin->getLogger()->warning("Language $defaultLocale not found, using " . self::FALLBACK_LOCALE);
			$language = $translator->getLanguage(self::FALLBACK_LOCALE)
				?? throw new AssumptionFailedError("The " . self::FALLBACK_LOCALE . " language is missing");
		}
		$translator->setDefaultLanguage($language);

		return $translator;
	}

	/**
	 * Copies the language files that come with the plugin, replacing the ones already there.
	 */
	private function saveDefaults() : void {
		foreach ($this->plugin->getResources() as $path => $_) {
			if (str_starts_with($path, self::FOLDER . "/") && str_ends_with($path, self::EXTENSION)) {
				$this->plugin->saveResource($path, true);
			}
		}
	}

	private function registerLanguages(Translator $translator) : void {
		$folder = Path::join($this->plugin->getDataFolder(), self::FOLDER);

		foreach (Utils::assumeNotFalse(scandir($folder)) as $fileName) {
			if (!str_ends_with($fileName, self::EXTENSION)) {
				continue;
			}

			try {
				$translator->registerLanguage(self::readLanguage(Path::join($folder, $fileName)));
			} catch (ErrorException | InvalidArgumentException $e) {
				$this->plugin->getLogger()->error("Ignoring the language file $fileName: " . $e->getMessage());
			}
		}
	}

	/**
	 * Reads a language, with the texts it lacks in English.
	 *
	 * @internal public for the tests
	 *
	 * @throws ErrorException if it is not a valid INI file
	 * @throws InvalidArgumentException if it lacks the name of the language or a text is not one
	 */
	public static function readLanguage(string $file) : Language {
		$english = self::readTexts(Path::join(Path::getDirectory($file), self::FALLBACK_LOCALE . self::EXTENSION));
		unset($english[self::KEY_NAME]);

		$texts = self::readTexts($file) + $english;
		$gameName = $texts[TranslationKeys::GAME_NAME] ?? "";
		$replacements = [
			Placeholders::GAME => $gameName,
			Placeholders::GAME_NAME => Style::getInstance()->plain($gameName)
		];
		foreach ($texts as $key => $text) {
			$texts[$key] = stripcslashes(str_replace(array_keys($replacements), array_values($replacements), $text));
		}

		return new Language(basename($file, self::EXTENSION), $texts);
	}

	/**
	 * @return array<string, string> key => text
	 * @throws ErrorException if it is not a valid INI file
	 * @throws InvalidArgumentException if a text is not one
	 */
	private static function readTexts(string $file) : array {
		$entries = ErrorToExceptionHandler::trapAndRemoveFalse(static fn () : array|false => parse_ini_file($file, false, INI_SCANNER_RAW));
		$texts = [];

		foreach ($entries as $key => $text) {
			if (!is_string($text)) {
				throw new InvalidArgumentException("$key is not a text");
			}
			$texts[(string) $key] = $text;
		}

		return $texts;
	}
}