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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\GameAnnouncement;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\ServerStatus;

/**
 * What is known of a server of the network.
 *
 * @internal used by {@see GameDirectory}
 */
final class ServerRecord{

	private ?GameAnnouncement $announcement = null;
	private float $announcementExpiresAt = 0.0;
	private ?ServerStatus $status = null;
	private float $statusExpiresAt = 0.0;
	private bool $down = false;

	public function setAnnouncement(GameAnnouncement $announcement, float $expiresAt) : void{
		$this->announcement = $announcement;
		$this->announcementExpiresAt = $expiresAt;
	}

	public function setStatus(ServerStatus $status, float $expiresAt) : void{
		$this->status = $status;
		$this->statusExpiresAt = $expiresAt;
		$this->down = false;
	}

	public function getAnnouncement() : ?GameAnnouncement{
		return $this->announcement;
	}

	public function getStatus() : ?ServerStatus{
		return $this->status;
	}

	/**
	 * Whether it stopped sending its status. A lobby can receive only the announcements.
	 */
	public function isDown() : bool{
		return $this->down;
	}

	/**
	 * Whether there is nothing left to know about it.
	 */
	public function isEmpty() : bool{
		return $this->announcement === null && $this->status === null;
	}

	/**
	 * Forgets what is too old. Returns whether there was something.
	 */
	public function expire(float $now) : bool{
		$changed = false;

		if($this->announcement !== null && $now >= $this->announcementExpiresAt){
			$this->announcement = null;
			$changed = true;
		}
		if($this->status !== null && $now >= $this->statusExpiresAt){
			$this->status = null;
			$this->down = true;
			$changed = true;
		}

		return $changed;
	}
}