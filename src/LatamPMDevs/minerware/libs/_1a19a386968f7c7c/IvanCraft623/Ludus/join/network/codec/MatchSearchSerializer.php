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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\network\codec;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\network\message\MatchSearch;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\network\message\Message;

/**
 * @implements MessageSerializer<MatchSearch>
 */
final class MatchSearchSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::MATCH_SEARCH;
	}

	public function getMessageClass() : string{
		return MatchSearch::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		CommonTypes::writeUuid($writer, MessageFields::SEARCH_ID, $message->searchId);
		$writer->writeString(MessageFields::GAME_ID, $message->gameId);
		CommonTypes::writePlayerIds($writer, $message->playerIds);
		CommonTypes::writePreferences($writer, $message->preferences);
		$writer->writeString(MessageFields::CODE, $message->code ?? "");
		$writer->writeBool(MessageFields::PRIVATE, $message->private);
	}

	public function read(MessageReader $reader) : MatchSearch{
		return new MatchSearch(
			CommonTypes::readUuid($reader, MessageFields::SEARCH_ID),
			$reader->readString(MessageFields::GAME_ID),
			CommonTypes::readPlayerIds($reader),
			CommonTypes::readPreferences($reader),
			CommonTypes::readOptionalString($reader, MessageFields::CODE),
			CommonTypes::readOptionalBool($reader, MessageFields::PRIVATE)
		);
	}
}