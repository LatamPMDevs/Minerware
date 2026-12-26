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

use LatamPMDevs\minerware\map\MinerwareMap;
use pocketmine\block\Block;
use pocketmine\block\StainedHardenedClay;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;

/**
 * A white floor of clay, as big as the platform, that players paint. It knows how many blocks there are of each color.
 */
final class PaintedFloor {

	/** @var array<string, int> color name => blocks of that color */
	private array $blockCounts = [];

	private int $paintedBlockCount = 0;

	/**
	 * Does nothing if the block is not of the floor.
	 */
	public function paint(Block $block, DyeColor $color) : void {
		if (!$block instanceof StainedHardenedClay || $block->getColor() === $color) {
			return;
		}

		$oldColor = $block->getColor();
		if ($oldColor === DyeColor::WHITE) {
			$this->paintedBlockCount++;
		} else {
			$this->blockCounts[$oldColor->name] = $this->getBlockCount($oldColor) - 1;
		}
		$this->blockCounts[$color->name] = $this->getBlockCount($color) + 1;

		$block->getPosition()->getWorld()->setBlock($block->getPosition(), VanillaBlocks::STAINED_CLAY()->setColor($color), false);
	}

	public function getBlockCount(DyeColor $color) : int {
		return $this->blockCounts[$color->name] ?? 0;
	}

	/**
	 * Whether there is nothing white left.
	 */
	public function isFull() : bool {
		return $this->paintedBlockCount >= MinerwareMap::PLATFORM_SIZE ** 2;
	}

	/**
	 * Whether the block or one beside it has this color.
	 */
	public static function isNextToColor(Block $block, DyeColor $color) : bool {
		foreach ([$block, ...$block->getHorizontalSides()] as $side) {
			if ($side instanceof StainedHardenedClay && $side->getColor() === $color) {
				return true;
			}
		}

		return false;
	}
}
