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

use IvanCraft623\languages\Language;
use IvanCraft623\languages\Translator;
use PHPUnit\Framework\TestCase;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Filesystem;
use Symfony\Component\Filesystem\Path;
use function copy;
use function mkdir;
use function sys_get_temp_dir;
use function uniqid;

/**
 * The languages that a server adds, which can lack texts.
 */
final class CustomLanguageTest extends TestCase {

	private const NEW_KEY = "standOnGold.name";

	private string $folder;

	protected function setUp() : void {
		$this->folder = Path::join(sys_get_temp_dir(), "minerware_languages_" . uniqid());
		mkdir($this->folder);
		copy(__DIR__ . "/../../../resources/languages/en_US.ini", Path::join($this->folder, "en_US.ini"));
	}

	protected function tearDown() : void {
		Filesystem::recursiveUnlink($this->folder);
	}

	private function readLanguage(string $locale, ?string $content = null) : Language {
		$file = Path::join($this->folder, "$locale.ini");
		if ($content !== null) {
			Filesystem::safeFilePutContents($file, $content);
		}

		return LanguageStore::readLanguage($file);
	}

	public function testTheTextsALanguageLacksAreInEnglish() : void {
		$english = $this->readLanguage("en_US");
		$french = $this->readLanguage("fr_FR", "name=\"Français\"\nitem.leave=\"Quitter\"");

		self::assertSame("Français", $french->getName());
		self::assertSame("Quitter", $french->getTranslation(TranslationKeys::ITEM_LEAVE));
		self::assertSame($english->getTranslation(TranslationKeys::ITEM_PLAY_AGAIN), $french->getTranslation(TranslationKeys::ITEM_PLAY_AGAIN));
		self::assertSame($english->getTranslation(TranslationKeys::GAME_NAME), $french->getTranslation(TranslationKeys::GAME_NAME));
	}

	public function testAServerCanTranslateTheTextsOfAnotherPlugin() : void {
		$translator = $this->createTranslator($this->readLanguage("fr_FR", "name=\"Français\"\n" . self::NEW_KEY . "=\"Sur l'or\""));

		(new TranslationRegistry($translator))->registerTranslations(["en_US" => [self::NEW_KEY => "Stand on Gold"], "fr_FR" => [self::NEW_KEY => "Or"]]);

		self::assertSame("Sur l'or", $translator->getLanguage("fr_FR")?->getTranslation(self::NEW_KEY));
		self::assertSame("Stand on Gold", $translator->getLanguage("en_US")?->getTranslation(self::NEW_KEY));
	}

	private function createTranslator(Language $custom) : Translator {
		$english = $this->readLanguage("en_US");
		$translator = new Translator(self::createStub(PluginBase::class));

		$translator->registerLanguage($english);
		$translator->registerLanguage($custom);
		$translator->setDefaultLanguage($english);

		return $translator;
	}
}
