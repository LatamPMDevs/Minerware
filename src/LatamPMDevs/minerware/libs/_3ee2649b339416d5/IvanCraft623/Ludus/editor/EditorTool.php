<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\editor;

use Closure;
use InvalidArgumentException;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Item;

/**
 * A hotbar tool item bound to a {@see MapEditorSession}.
 */
final readonly class EditorTool{

	/**
	 * @param non-empty-string                    $id
	 * @param ?Closure(PlayerItemUseEvent) : void $onUse
	 * @param ?Closure(BlockBreakEvent) : void    $onBlockBreak
	 */
	public function __construct(
		public string $id,
		public int $hotbarSlot,
		public Item $item,
		private ?Closure $onUse = null,
		private ?Closure $onBlockBreak = null
	){
		if($id === ""){
			throw new InvalidArgumentException("EditorTool ID must not be empty");
		}
		if($hotbarSlot < 0 || $hotbarSlot > 8){
			throw new InvalidArgumentException("EditorTool hotbar slot must be between 0 and 8, got $hotbarSlot");
		}
	}

	public function handleUse(PlayerItemUseEvent $event) : void{
		if($this->onUse !== null){
			($this->onUse)($event);
		}
	}

	public function handleBlockBreak(BlockBreakEvent $event) : void{
		if($this->onBlockBreak !== null){
			($this->onBlockBreak)($event);
		}
	}
}