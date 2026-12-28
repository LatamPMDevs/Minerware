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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\item;

use pocketmine\item\Item;
use pocketmine\nbt\tag\StringTag;

/**
 * Marks the special items of a game with NBT tags, and reads them back. Reading never changes the item.
 */
final class ItemTag{

	private function __construct(){
	}

	public static function has(Item $item, string $key) : bool{
		return $item->hasNamedTag() && $item->getNamedTag()->getTag($key) !== null;
	}

	public static function getString(Item $item, string $key) : ?string{
		if(!$item->hasNamedTag()){
			return null;
		}

		$tag = $item->getNamedTag()->getTag($key);

		return $tag instanceof StringTag ? $tag->getValue() : null;
	}

	public static function setString(Item $item, string $key, string $value) : Item{
		$item->getNamedTag()->setString($key, $value);
		return $item;
	}

	public static function remove(Item $item, string $key) : Item{
		if($item->hasNamedTag()){
			$item->getNamedTag()->removeTag($key);
		}

		return $item;
	}
}