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
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join\network\message\PlaceResponse;

/**
 * @implements MessageSerializer<PlaceResponse>
 */
final class PlaceResponseSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::PLACE_RESPONSE;
	}

	public function getMessageClass() : string{
		return PlaceResponse::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		CommonTypes::writeUuid($writer, MessageFields::REQUEST_ID, $message->requestId);
		CommonTypes::writeUuid($writer, MessageFields::ARENA_ID, $message->arenaId);
		CommonTypes::writeRefusal($writer, $message->refusal);
	}

	public function read(MessageReader $reader) : PlaceResponse{
		$requestId = CommonTypes::readUuid($reader, MessageFields::REQUEST_ID);
		$arenaId = CommonTypes::readOptionalUuid($reader, MessageFields::ARENA_ID);
		if($arenaId !== null){
			return PlaceResponse::held($requestId, $arenaId);
		}

		$refusal = CommonTypes::readOptionalRefusal($reader)
			?? throw new MessageDecodeException("It has neither an arena nor a " . MessageFields::REFUSAL);

		return PlaceResponse::refused($requestId, $refusal);
	}
}