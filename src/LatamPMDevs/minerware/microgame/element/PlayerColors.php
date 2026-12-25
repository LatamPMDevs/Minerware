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

namespace LatamPMDevs\minerware\microgame\element;

use pocketmine\block\utils\DyeColor;
use pocketmine\player\Player;
use pocketmine\utils\AssumptionFailedError;
use function array_pop;
use function shuffle;

/**
 * Gives each player a color that nobody else has.
 */
final class PlayerColors {

	/** @var array<int, DyeColor> player entity ID => their color */
	private array $colors = [];

	/**
	 * @param list<DyeColor> $freeColors at least one for each player
	 */
	public function __construct(private array $freeColors) {
		shuffle($this->freeColors);
	}

	public function assignColor(Player $player) : DyeColor {
		$color = array_pop($this->freeColors) ?? throw new AssumptionFailedError("There are more players than colors");

		$this->colors[$player->getId()] = $color;

		return $color;
	}

	/**
	 * Returns null if the player has none.
	 */
	public function getColor(Player $player) : ?DyeColor {
		return $this->colors[$player->getId()] ?? null;
	}

	public function removePlayer(Player $player) : void {
		unset($this->colors[$player->getId()]);
	}
}
