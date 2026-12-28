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

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\languages\Language;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\languages\Translator;
use pocketmine\utils\SingletonTrait;
use function array_intersect_key;
use function array_key_first;
use function count;

/**
 * The texts of the game, where other plugins add the ones of their microgames.
 */
final class TranslationRegistry {
	use SingletonTrait;

	public function __construct(private readonly Translator $translator) {
	}

	/**
	 * Adds texts to the languages the server has. Those a language lacks are shown in English. Call it in `onEnable()`:
	 * whoever is already playing does not get them.
	 *
	 * @param array<string, array<string, string>> $translations locale => key => text. en_US is required
	 * @throws InvalidArgumentException if there is no English or a key is already used
	 */
	public function registerTranslations(array $translations) : void {
		$english = $translations[LanguageStore::FALLBACK_LOCALE]
			?? throw new InvalidArgumentException("The " . LanguageStore::FALLBACK_LOCALE . " texts are missing");
		$usedTexts = $this->translator->getLanguage(LanguageStore::FALLBACK_LOCALE)?->getTranslations() ?? [];
		$repeated = array_intersect_key($english, $usedTexts); // another language may have them, if the server translated them
		if (count($repeated) !== 0) {
			throw new InvalidArgumentException("The text " . array_key_first($repeated) . " is already registered");
		}

		$defaultLocale = $this->translator->getDefaultLanguage()->getLocale();

		foreach ($this->translator->getLanguages() as $language) {
			$locale = $language->getLocale();
			$extended = new Language($locale, $language->getTranslations() + ($translations[$locale] ?? []) + $english);

			$this->translator->registerLanguage($extended, true);
			if ($locale === $defaultLocale) {
				$this->translator->setDefaultLanguage($extended);
			}
		}
	}
}