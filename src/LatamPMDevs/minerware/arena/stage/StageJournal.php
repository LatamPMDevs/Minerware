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

use Closure;
use LatamPMDevs\minerware\block\BlockChanges;
use pocketmine\block\Block;
use pocketmine\world\BlockTransaction;
use pocketmine\world\World;

/**
 * Everything a microgame changes in the world, its cages and walls included, to undo it all at once when it ends. Pieces
 * undone one by one could restore each other.
 */
final class StageJournal {

	/** What each block was before its first change. */
	private readonly BlockChanges $originalBlocks;

	private int $pendingBuilds = 0;

	private bool $hasEnded = false;

	public function __construct(
		World $world,
		private readonly BuildTracker $builds
	) {
		$this->originalBlocks = new BlockChanges($world);
	}

	/**
	 * @param ?Closure() : void $onBuilt
	 */
	public function build(BlockChanges $changes, ?Closure $onBuilt = null) : void {
		$this->pendingBuilds++;
		$this->builds->build($changes, function (?BlockChanges $undo) use ($onBuilt) : void {
			$this->pendingBuilds--;
			if ($undo !== null) {
				$this->originalBlocks->addMissing($undo);
			}

			if ($this->hasEnded) {
				$this->restoreWhenBuilt();
			} elseif ($onBuilt !== null) {
				$onBuilt();
			}
		});
	}

	/**
	 * Remembers a block that a player is about to change.
	 */
	public function record(Block $block) : void {
		$original = new BlockChanges($this->originalBlocks->getWorld());

		$original->addBlock($block->getPosition(), $block);
		$this->originalBlocks->addMissing($original);
	}

	/**
	 * Remembers what is where a player is about to place blocks.
	 */
	public function recordTransaction(BlockTransaction $transaction) : void {
		foreach ($transaction->getBlocks() as [$x, $y, $z, $_]) {
			$this->record($this->originalBlocks->getWorld()->getBlockAt($x, $y, $z));
		}
	}

	/**
	 * Undoes everything, once nothing is being built.
	 */
	public function restore() : void {
		$this->hasEnded = true;
		$this->restoreWhenBuilt();
	}

	private function restoreWhenBuilt() : void {
		if ($this->pendingBuilds === 0) {
			$this->builds->build($this->originalBlocks);
		}
	}
}
