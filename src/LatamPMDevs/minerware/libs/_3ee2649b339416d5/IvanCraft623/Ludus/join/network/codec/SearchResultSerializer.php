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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\codec;

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\Message;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\SearchResult;

/**
 * @implements MessageSerializer<SearchResult>
 */
final class SearchResultSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::SEARCH_RESULT;
	}

	public function getMessageClass() : string{
		return SearchResult::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		CommonTypes::writeUuid($writer, MessageFields::SEARCH_ID, $message->searchId);
		CommonTypes::writeServer($writer, $message->server);
		CommonTypes::writeUuid($writer, MessageFields::ARENA_ID, $message->arenaId);
		CommonTypes::writeRefusal($writer, $message->refusal);
	}

	public function read(MessageReader $reader) : SearchResult{
		$searchId = CommonTypes::readUuid($reader, MessageFields::SEARCH_ID);
		$server = CommonTypes::readOptionalServer($reader);
		$arenaId = CommonTypes::readOptionalUuid($reader, MessageFields::ARENA_ID);
		if($server !== null && $arenaId !== null){
			return SearchResult::found($searchId, $server, $arenaId);
		}

		$refusal = CommonTypes::readOptionalRefusal($reader)
			?? throw new MessageDecodeException("It has neither a match nor a " . MessageFields::REFUSAL);

		return SearchResult::refused($searchId, $refusal);
	}
}