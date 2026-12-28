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

namespace LatamPMDevs\minerware\arena\handler;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\item\ItemTag;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\item\SpecialItems;
use pocketmine\event\player\PlayerItemUseEvent;

/**
 * What is the same in every phase. {@see \IvanCraft623\Ludus\arena\ArenaListener} calls it.
 */
final class CommonEventHandler extends ArenaEventHandler {

	public function __construct(private readonly Arena $arena) {
	}

	public function onPlayerItemUse(PlayerItemUseEvent $event) : void {
		if (ItemTag::has($event->getItem(), SpecialItems::TAG_LEAVE_GAME)) {
			$event->cancel();
			$this->arena->removePlayer($event->getPlayer());
		}
	}
}