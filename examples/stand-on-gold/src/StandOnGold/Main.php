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

namespace StandOnGold;

use LatamPMDevs\minerware\language\TranslationRegistry;
use LatamPMDevs\minerware\microgame\MicrogameRegistry;
use pocketmine\plugin\PluginBase;

final class Main extends PluginBase {

	private const TRANSLATIONS = [
		"en_US" => [
			StandOnGold::NAME_KEY => "Stand on Gold",
			StandOnGold::WON_KEY => "<ok>You stood on the gold!",
			StandOnGold::LOST_KEY => "<err>You were not on the gold."
		],
		"es_MX" => [
			StandOnGold::NAME_KEY => "Párate en el oro",
			StandOnGold::WON_KEY => "<ok>¡Te paraste en el oro!",
			StandOnGold::LOST_KEY => "<err>No estabas en el oro."
		]
	];

	protected function onEnable() : void {
		TranslationRegistry::getInstance()->registerTranslations(self::TRANSLATIONS);
		MicrogameRegistry::getInstance()->register(StandOnGold::class);
	}
}
