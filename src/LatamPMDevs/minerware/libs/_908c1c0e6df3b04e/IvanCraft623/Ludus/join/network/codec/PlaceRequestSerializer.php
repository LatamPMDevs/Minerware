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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join\network\codec;

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join\network\message\Message;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join\network\message\PlaceRequest;

/**
 * @implements MessageSerializer<PlaceRequest>
 */
final class PlaceRequestSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::PLACE_REQUEST;
	}

	public function getMessageClass() : string{
		return PlaceRequest::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		CommonTypes::writeUuid($writer, MessageFields::REQUEST_ID, $message->requestId);
		$writer->writeString(MessageFields::GAME_ID, $message->gameId);
		CommonTypes::writePlayerIds($writer, $message->playerIds);
		CommonTypes::writePreferences($writer, $message->preferences);
		CommonTypes::writeUuid($writer, MessageFields::ARENA_ID, $message->arenaId);
		$writer->writeBool(MessageFields::PRIVATE, $message->private);
		$writer->writeStringMap(MessageFields::DATA, $message->data);
	}

	public function read(MessageReader $reader) : PlaceRequest{
		return new PlaceRequest(
			CommonTypes::readUuid($reader, MessageFields::REQUEST_ID),
			$reader->readString(MessageFields::GAME_ID),
			CommonTypes::readPlayerIds($reader),
			CommonTypes::readPreferences($reader),
			CommonTypes::readOptionalUuid($reader, MessageFields::ARENA_ID),
			CommonTypes::readOptionalBool($reader, MessageFields::PRIVATE),
			$reader->hasField(MessageFields::DATA) ? $reader->readStringMap(MessageFields::DATA) : []
		);
	}
}