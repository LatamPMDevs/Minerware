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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\codec;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\ArenaStatus;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\Message;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\ServerStatus;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\option\JoinProperties;
use function array_values;

/**
 * @implements MessageSerializer<ServerStatus>
 */
final class ServerStatusSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::SERVER_STATUS;
	}

	public function getMessageClass() : string{
		return ServerStatus::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		$writer->writeString(MessageFields::GAME_ID, $message->gameId);
		CommonTypes::writeServer($writer, $message->server);
		$writer->writeBool(MessageFields::CAN_CREATE_ARENA, $message->canCreateArena);
		$writer->writeList(MessageFields::ARENAS, $message->arenas, static function(MessageWriter $writer, ArenaStatus $arena) : void{
			CommonTypes::writeUuid($writer, MessageFields::ARENA_ID, $arena->arenaId);
			$writer->writeInt(MessageFields::PLAYERS, $arena->playerCount);
			$writer->writeInt(MessageFields::REMAINING_SLOTS, $arena->remainingSlots);
			$writer->writeBool(MessageFields::JOINABLE, $arena->joinable);
			CommonTypes::writeOptions($writer, array_values($arena->properties->getOptions()));
			$writer->writeString(MessageFields::CODE, $arena->code ?? "");
			$writer->writeBool(MessageFields::PRIVATE, $arena->private);
			CommonTypes::writeUuids($writer, MessageFields::RETURNING_PLAYER_IDS, $arena->returningPlayerIds);
		});
	}

	public function read(MessageReader $reader) : ServerStatus{
		return new ServerStatus(
			$reader->readString(MessageFields::GAME_ID),
			CommonTypes::readServer($reader),
			$reader->readBool(MessageFields::CAN_CREATE_ARENA),
			$reader->readList(MessageFields::ARENAS, self::readArena(...))
		);
	}

	private static function readArena(MessageReader $reader) : ArenaStatus{
		$arenaId = CommonTypes::readUuid($reader, MessageFields::ARENA_ID);
		$players = $reader->readInt(MessageFields::PLAYERS);
		$remainingSlots = $reader->readInt(MessageFields::REMAINING_SLOTS);
		$joinable = $reader->readBool(MessageFields::JOINABLE);
		$properties = new JoinProperties();
		foreach(CommonTypes::readOptions($reader) as $option){
			$properties->setOption($option);
		}

		return new ArenaStatus(
			$arenaId,
			$players,
			$remainingSlots,
			$joinable,
			$properties,
			CommonTypes::readOptionalString($reader, MessageFields::CODE),
			CommonTypes::readOptionalBool($reader, MessageFields::PRIVATE),
			CommonTypes::readOptionalUuids($reader, MessageFields::RETURNING_PLAYER_IDS)
		);
	}
}