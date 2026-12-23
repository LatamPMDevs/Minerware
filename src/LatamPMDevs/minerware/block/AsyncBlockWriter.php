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

namespace LatamPMDevs\minerware\block;

use Closure;
use pocketmine\scheduler\AsyncPool;
use function array_shift;
use function count;

/**
 * Writes the blocks in a copy of the chunks, on a worker. In each world one write waits for the one before, or its copy
 * would not have those blocks.
 */
final class AsyncBlockWriter implements BlockWriter {

	/** @var array<int, non-empty-list<PendingWrite>> world ID => the first one is being written, the others wait */
	private array $pendingWrites = [];

	public function __construct(private readonly AsyncPool $asyncPool) {
	}

	public function write(BlockChanges $changes, Closure $onWritten) : void {
		if ($changes->isEmpty()) {
			$onWritten($changes);
			return;
		}

		$worldId = $changes->getWorld()->getId();

		$this->pendingWrites[$worldId][] = new PendingWrite($changes, $onWritten);
		if (count($this->pendingWrites[$worldId]) === 1) {
			$this->submitFirst($worldId);
		}
	}

	private function submitFirst(int $worldId) : void {
		$changes = $this->pendingWrites[$worldId][0]->changes;
		if ($changes->getWorld()->isLoaded()) {
			$this->asyncPool->submitTask(new AsyncWriteTask($changes, function (?BlockChanges $undo) use ($worldId) : void {
				$this->finishFirst($worldId, $undo);
			}));
		} else {
			$this->finishFirst($worldId, null);
		}
	}

	private function finishFirst(int $worldId, ?BlockChanges $undo) : void {
		$pendingWrites = $this->pendingWrites[$worldId];
		$finished = array_shift($pendingWrites);

		if (count($pendingWrites) === 0) {
			unset($this->pendingWrites[$worldId]);
		} else {
			$this->pendingWrites[$worldId] = $pendingWrites;
			$this->submitFirst($worldId);
		}

		($finished->onWritten)($undo); // last, because it can ask for more
	}
}
