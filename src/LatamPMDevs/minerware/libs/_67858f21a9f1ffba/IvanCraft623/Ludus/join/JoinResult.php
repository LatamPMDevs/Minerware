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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join;

/**
 * How it went when someone tried to join and nothing stopped them. Why they couldn't is a {@see JoinRefusal}.
 */
enum JoinResult{

	case JOINED;
	/**
	 * They are watching a match.
	 */
	case SPECTATING;
	/**
	 * They are on their way to another server.
	 */
	case TRANSFERRED;
	/**
	 * The answer is not known yet. Another result will follow.
	 */
	case SEARCHING;
	/**
	 * They are already in the best match for them.
	 */
	case ALREADY_IN_ARENA;

	/**
	 * The same as {@see JoinRefusal::getId()}, so other plugins can read both without knowing which one it is.
	 */
	public function getId() : string{
		return $this->name;
	}
}