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

/**
 * Writes and reads one type of message.
 *
 * @template TMessage of Message
 */
interface MessageSerializer{

	/**
	 * Tells this type of message from the others. The other side must use the same.
	 */
	public function getTypeId() : string;

	/**
	 * @return class-string<TMessage>
	 */
	public function getMessageClass() : string;

	/**
	 * @param TMessage $message
	 */
	public function write(MessageWriter $writer, Message $message) : void;

	/**
	 * @return TMessage
	 * @throws MessageDecodeException
	 */
	public function read(MessageReader $reader) : Message;
}