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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\fakeblocks\FakeBlock;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\fakeblocks\FakeBlockManager;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\block\BlockChanges;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\Position;

/**
 * The glass tank players fill. Its water is fake: each player only sees their own.
 */
final class Tank {

	public const DEPTH = 2; //buckets

	private const WATER_HEIGHT = 3; //blocks above its base

	/** @var list<FakeBlock> from the bottom up */
	private array $water = [];

	/** How many buckets each player poured. */
	private readonly PlayerScores $buckets;

	/**
	 * @param Position $position its base, which players click
	 */
	public function __construct(
		private readonly Position $position,
		private readonly FakeBlockManager $fakeBlocks
	) {
		$this->buckets = new PlayerScores();
		for ($i = 0; $i < self::DEPTH; $i++) {
			$waterPosition = Position::fromObject($position->up(self::WATER_HEIGHT + $i), $position->getWorld());
			$this->water[] = $fakeBlocks->create(VanillaBlocks::WATER(), $waterPosition);
		}
	}

	public function addTo(BlockChanges $stage) : void {
		$stage->addBlock($this->position, VanillaBlocks::FURNACE());
		$stage->addFill($this->position->up(), $this->position->up(self::WATER_HEIGHT - 1), VanillaBlocks::COBBLESTONE_WALL());
		foreach (Facing::HORIZONTAL as $side) {
			$glass = $this->position->up(self::WATER_HEIGHT)->getSide($side);
			$stage->addFill($glass, $glass->up(self::DEPTH - 1), VanillaBlocks::GLASS());
		}
	}

	public function isAt(Vector3 $position) : bool {
		return $position->equals($this->position);
	}

	/**
	 * Pours a bucket, if there is room for it.
	 *
	 * @return int how many the player has poured
	 */
	public function fill(Player $player) : int {
		$buckets = $this->buckets->getScore($player);
		if ($buckets < self::DEPTH) {
			$this->water[$buckets]->addViewer($player);
			$this->buckets->addScore($player);
		}

		return $this->buckets->getScore($player);
	}

	public function destroy() : void {
		foreach ($this->water as $block) {
			$this->fakeBlocks->destroy($block);
		}
	}
}