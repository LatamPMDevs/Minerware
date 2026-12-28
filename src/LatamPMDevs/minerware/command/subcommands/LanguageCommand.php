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

namespace LatamPMDevs\minerware\command\subcommands;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\languages\Language;
use LatamPMDevs\minerware\command\args\LanguageArgument;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use LatamPMDevs\minerware\storage\PlayerStorage;
use pocketmine\player\Player;
use function ucfirst;

/**
 * @extends PlayerSubCommand<array{language?: Language}>
 */
final class LanguageCommand extends PlayerSubCommand {

	private const ARGUMENT_LANGUAGE = "language";

	public function __construct(Messenger $messenger, private readonly PlayerStorage $storage) {
		parent::__construct($messenger, "language", TranslationKeys::COMMAND_LANGUAGE_DESCRIPTION, Permissions::COMMAND_LANGUAGE);
	}

	protected function prepare() : void {
		parent::prepare();
		$this->registerArgument(0, new LanguageArgument(self::ARGUMENT_LANGUAGE, $this->translator, true));
	}

	protected function run(Player $player, array $args) : void {
		$language = $args[self::ARGUMENT_LANGUAGE] ?? null;
		if ($language === null) {
			$this->sendLanguages($player);
			return;
		}

		$this->translator->setPlayerLanguage($player, $language);
		$this->storage->setPlayerLanguage($player->getUniqueId(), $language->getLocale());
		$this->messenger->send($player, TranslationKeys::COMMAND_LANGUAGE_CHANGED, [Placeholders::LANGUAGE => $language->getName()]);
	}

	private function sendLanguages(Player $player) : void {
		$list = "";

		foreach ($this->translator->getLanguages() as $language) {
			$list .= $this->translator->translate($player, TranslationKeys::COMMAND_LANGUAGE_LINE, [
				Placeholders::LOCALE => $language->getLocale(),
				Placeholders::LANGUAGE => ucfirst($language->getName())
			]) . "\n";
		}

		$this->messenger->send($player, TranslationKeys::COMMAND_LANGUAGE_LIST, [Placeholders::LIST => $list]);
	}
}