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

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\languages\Language;
use LatamPMDevs\minerware\command\args\LanguageArgument;
use LatamPMDevs\minerware\command\MinerwareSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use pocketmine\command\CommandSender;

final class DefaultLanguageCommand extends MinerwareSubCommand {

	private const ARGUMENT_LANGUAGE = "language";

	public function __construct(Messenger $messenger) {
		parent::__construct($messenger, "defaultlanguage", TranslationKeys::COMMAND_DEFAULT_LANGUAGE_DESCRIPTION, Permissions::COMMAND_DEFAULTLANGUAGE);
	}

	protected function prepare() : void {
		$this->registerArgument(0, new LanguageArgument(self::ARGUMENT_LANGUAGE, $this->translator));
	}

	/**
	 * @param array{language: Language} $args
	 */
	public function onRun(CommandSender $sender, string $aliasUsed, array $args) : void {
		$language = $args[self::ARGUMENT_LANGUAGE];

		$this->translator->setDefaultLanguage($language);
		$this->messenger->send($sender, TranslationKeys::COMMAND_LANGUAGE_CHANGED, [Placeholders::LANGUAGE => $language->getName()]);
	}
}