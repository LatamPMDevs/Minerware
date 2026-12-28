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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\GameAnnouncement;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\Message;

/**
 * @implements MessageSerializer<GameAnnouncement>
 */
final class GameAnnouncementSerializer implements MessageSerializer{

	public function getTypeId() : string{
		return MessageTypeIds::GAME_ANNOUNCEMENT;
	}

	public function getMessageClass() : string{
		return GameAnnouncement::class;
	}

	public function write(MessageWriter $writer, Message $message) : void{
		$writer->writeString(MessageFields::GAME_ID, $message->gameId);
		CommonTypes::writeServer($writer, $message->server);
		CommonTypes::writeOptions($writer, $message->options);
		$writer->writeInt(MessageFields::MAX_GROUP_SIZE, $message->maxGroupSize);
	}

	public function read(MessageReader $reader) : GameAnnouncement{
		return new GameAnnouncement(
			$reader->readString(MessageFields::GAME_ID),
			CommonTypes::readServer($reader),
			CommonTypes::readOptions($reader),
			$reader->hasField(MessageFields::MAX_GROUP_SIZE) ? $reader->readInt(MessageFields::MAX_GROUP_SIZE) : GameAnnouncement::NO_LIMIT
		);
	}
}