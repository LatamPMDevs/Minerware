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

namespace LatamPMDevs\minerware\arena\stage;

use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\PlayableArea;
use LatamPMDevs\minerware\map\MinerwareMap;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\player\Player;

/**
 * Where players wait for the end of a microgame once they have won or lost.
 */
final class Cages {

	public readonly Cage $winners;

	public readonly Cage $losers;

	public function __construct(Arena $arena, MinerwareMap $map) {
		$this->winners = new Cage($arena, $map->getWinnersCage(), VanillaBlocks::STAINED_GLASS()->setColor(DyeColor::LIME));
		$this->losers = new Cage($arena, $map->getLosersCage(), VanillaBlocks::STAINED_GLASS()->setColor(DyeColor::RED));
	}

	public function isRaised() : bool {
		return $this->winners->isRaised() || $this->losers->isRaised();
	}

	public function getArea() : PlayableArea {
		return $this->winners->getArea()->include($this->losers->getArea());
	}

	public function contains(Player $player) : bool {
		return $this->winners->contains($player) || $this->losers->contains($player);
	}

	public function removePlayer(Player $player) : void {
		$this->winners->removePlayer($player);
		$this->losers->removePlayer($player);
	}

	/**
	 * They are there until this journal is restored. Then they have to be reset.
	 *
	 * @param ?float $y the height of their floors, or null for the one the map has
	 */
	public function raise(StageJournal $journal, ?float $y = null) : void {
		$this->winners->raise($journal, $y);
		$this->losers->raise($journal, $y);
	}

	/**
	 * Forgets who was inside, for the next microgame.
	 */
	public function reset() : void {
		$this->winners->reset();
		$this->losers->reset();
	}
}
