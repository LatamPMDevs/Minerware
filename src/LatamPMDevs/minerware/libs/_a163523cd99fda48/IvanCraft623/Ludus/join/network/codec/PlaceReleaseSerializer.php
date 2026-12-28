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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\codec;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\message\Message;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\message\PlaceRelease;

/**
 * @implements MessageSerializer<PlaceRelease>
 */
final class PlaceReleaseSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::PLACE_RELEASE;
	}

	public function getMessageClass() : string{
		return PlaceRelease::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		CommonTypes::writeUuid($writer, MessageFields::REQUEST_ID, $message->requestId);
	}

	public function read(MessageReader $reader) : PlaceRelease{
		return new PlaceRelease(CommonTypes::readUuid($reader, MessageFields::REQUEST_ID));
	}
}