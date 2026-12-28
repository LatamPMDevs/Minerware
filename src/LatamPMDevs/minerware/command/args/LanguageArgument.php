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

namespace LatamPMDevs\minerware\command\args;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\CortexPE\Commando\args\StringEnumArgument;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\languages\Language;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\languages\Translator;
use pocketmine\command\CommandSender;
use pocketmine\utils\AssumptionFailedError;
use function array_map;
use function array_values;
use function strcasecmp;

final class LanguageArgument extends StringEnumArgument {

	public function __construct(string $name, private readonly Translator $translator, bool $optional = false) {
		parent::__construct($name, $optional);
	}

	/**
	 * @return list<string>
	 */
	public function getEnumValues() : array {
		return array_map(static fn (Language $language) : string => $language->getLocale(), array_values($this->translator->getLanguages()));
	}

	public function parse(string $argument, CommandSender $sender) : Language {
		foreach ($this->translator->getLanguages() as $language) {
			if (strcasecmp($language->getLocale(), $argument) === 0) {
				return $language;
			}
		}

		throw new AssumptionFailedError("canParse() lets only locales in");
	}

	public function getTypeName() : string {
		return "language";
	}
}