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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\CortexPE\Commando\args\StringEnumArgument;
use LatamPMDevs\minerware\statistics\Statistic;
use pocketmine\command\CommandSender;
use pocketmine\utils\AssumptionFailedError;
use function array_column;

final class StatisticArgument extends StringEnumArgument {

	/**
	 * @return list<string>
	 */
	public function getEnumValues() : array {
		return array_column(Statistic::cases(), "value");
	}

	public function parse(string $argument, CommandSender $sender) : Statistic {
		return Statistic::parse($argument) ?? throw new AssumptionFailedError("canParse() lets only statistics in");
	}

	public function getTypeName() : string {
		return "statistic";
	}
}