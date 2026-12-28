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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\editor;

/**
 * Why {@see MapEditorManager::openSession()} did not open an editor.
 */
enum MapEditorRefusal{

	/**
	 * It can't be unloaded, so closing the editor would disconnect everyone in it.
	 */
	case DEFAULT_WORLD;

	case ALREADY_EDITED;

	/**
	 * The spawn of the world is in a chunk that does not exist.
	 */
	case SPAWN_NOT_GENERATED;

	/**
	 * Another plugin does not let the player go to that world.
	 */
	case TELEPORT_CANCELLED;
}