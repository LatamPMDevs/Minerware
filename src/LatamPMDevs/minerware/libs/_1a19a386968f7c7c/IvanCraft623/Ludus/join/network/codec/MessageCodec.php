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

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\network\message\Message;
use pocketmine\utils\AssumptionFailedError;

/**
 * Turns messages into text and back. Each type of message has its {@see MessageSerializer}, so you can add your own.
 */
final class MessageCodec{

	/** Raise it only if servers of the previous version would not understand the messages. A new field with a default value does not need it. */
	public const VERSION = 1;
	/** The oldest one that is still understood, so servers can be updated one by one. */
	public const MIN_VERSION = 1;

	/** @var array<string, MessageSerializer<covariant Message>> type ID => serializer */
	private array $serializers = [];

	/** @var array<class-string<Message>, Closure(MessageWriter, Message) : void> */
	private array $writers = [];

	public function __construct(){
		$this->registerSerializer(new GameAnnouncementSerializer());
		$this->registerSerializer(new ServerStatusSerializer());
		$this->registerSerializer(new MatchSearchSerializer());
		$this->registerSerializer(new SearchCancellationSerializer());
		$this->registerSerializer(new SearchResultSerializer());
		$this->registerSerializer(new PlaceRequestSerializer());
		$this->registerSerializer(new PlaceResponseSerializer());
		$this->registerSerializer(new PlaceReleaseSerializer());
	}

	/**
	 * @template TMessage of Message
	 *
	 * @param MessageSerializer<TMessage> $serializer
	 */
	public function registerSerializer(MessageSerializer $serializer) : void{
		$class = $serializer->getMessageClass();
		$this->serializers[$serializer->getTypeId()] = $serializer;
		$this->writers[$class] = static function(MessageWriter $writer, Message $message) use ($class, $serializer) : void{
			if(!$message instanceof $class){
				throw new AssumptionFailedError("Messages are written by the serializer of their class");
			}
			$writer->writeInt(MessageFields::VERSION, self::VERSION);
			$writer->writeString(MessageFields::MESSAGE, $serializer->getTypeId());
			$serializer->write($writer, $message);
		};
	}

	public function encode(Message $message) : string{
		$write = $this->writers[$message::class] ?? throw new InvalidArgumentException("No serializer is registered for " . $message::class);
		$writer = new MessageWriter();
		$write($writer, $message);

		return $writer->toJson();
	}

	/**
	 * @throws MessageDecodeException
	 */
	public function decode(string $contents) : Message{
		$reader = MessageReader::fromJson($contents);
		$version = $reader->readInt(MessageFields::VERSION);
		if($version < self::MIN_VERSION || $version > self::VERSION){
			throw new MessageDecodeException("Version $version is not supported");
		}

		$typeId = $reader->readString(MessageFields::MESSAGE);
		$serializer = $this->serializers[$typeId] ?? throw new MessageDecodeException("Unknown message \"$typeId\"");
		try{
			return $serializer->read($reader);
		}catch(MessageDecodeException $e){
			throw new MessageDecodeException("$typeId: " . $e->getMessage(), previous: $e);
		}
	}
}