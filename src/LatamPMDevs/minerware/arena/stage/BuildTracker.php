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
use LatamPMDevs\minerware\block\BlockWriter;

/**
 * Writes the stages, cages and walls of an arena, and knows whether something is still being written.
 */
final class BuildTracker {

	private int $pendingBuilds = 0;

	public function __construct(private readonly BlockWriter $blockWriter) {
	}

	public function isBuilding() : bool {
		return $this->pendingBuilds !== 0;
	}

	/**
	 * @param ?Closure(?BlockChanges) : void $onBuilt gets what undoes it, or null if the world was unloaded
	 */
	public function build(BlockChanges $changes, ?Closure $onBuilt = null) : void {
		$this->pendingBuilds++;
		$this->blockWriter->write($changes, function (?BlockChanges $undo) use ($onBuilt) : void {
			$this->pendingBuilds--;
			if ($onBuilt !== null) {
				$onBuilt($undo);
			}
		});
	}
}
