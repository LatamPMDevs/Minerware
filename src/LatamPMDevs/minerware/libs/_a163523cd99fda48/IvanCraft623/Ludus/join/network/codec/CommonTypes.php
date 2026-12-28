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

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\AnnouncedOption;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\ServerAddress;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\UnknownRefusal;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\StandardRefusal;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\option\JoinOption;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\option\JoinPreferences;
use Ramsey\Uuid\Exception\InvalidUuidStringException;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use function array_map;
use function array_values;
use function count;

/**
 * Fields that several messages have.
 */
final class CommonTypes{

	private function __construct(){
	}

	public static function writeUuid(MessageWriter $writer, string $name, ?UuidInterface $uuid) : void{
		$writer->writeString($name, $uuid?->toString() ?? "");
	}

	public static function readUuid(MessageReader $reader, string $name) : UuidInterface{
		return self::parseUuid($name, $reader->readString($name));
	}

	public static function readOptionalUuid(MessageReader $reader, string $name) : ?UuidInterface{
		$uuid = self::readOptionalString($reader, $name);

		return $uuid === null ? null : self::parseUuid($name, $uuid);
	}

	/**
	 * Returns null if it is empty or it was not written.
	 */
	public static function readOptionalString(MessageReader $reader, string $name) : ?string{
		$value = $reader->hasField($name) ? $reader->readString($name) : "";

		return $value === "" ? null : $value;
	}

	/**
	 * Returns false if it was not written.
	 */
	public static function readOptionalBool(MessageReader $reader, string $name) : bool{
		return $reader->hasField($name) && $reader->readBool($name);
	}

	/**
	 * @param non-empty-list<UuidInterface> $playerIds
	 */
	public static function writePlayerIds(MessageWriter $writer, array $playerIds) : void{
		self::writeUuids($writer, MessageFields::PLAYER_IDS, $playerIds);
	}

	/**
	 * @return non-empty-list<UuidInterface>
	 */
	public static function readPlayerIds(MessageReader $reader) : array{
		$playerIds = self::readUuids($reader, MessageFields::PLAYER_IDS);

		return count($playerIds) !== 0 ? $playerIds : throw new MessageDecodeException(MessageFields::PLAYER_IDS . " is empty");
	}

	/**
	 * @param list<UuidInterface> $uuids
	 */
	public static function writeUuids(MessageWriter $writer, string $name, array $uuids) : void{
		$writer->writeStringList($name, array_map(static fn(UuidInterface $uuid) : string => $uuid->toString(), $uuids));
	}

	/**
	 * @return list<UuidInterface>
	 */
	public static function readOptionalUuids(MessageReader $reader, string $name) : array{
		return $reader->hasField($name) ? self::readUuids($reader, $name) : [];
	}

	/**
	 * @return list<UuidInterface>
	 */
	private static function readUuids(MessageReader $reader, string $name) : array{
		return array_map(static fn(string $uuid) : UuidInterface => self::parseUuid($name, $uuid), $reader->readStringList($name));
	}

	public static function writeServer(MessageWriter $writer, ?ServerAddress $server) : void{
		$writer->writeString(MessageFields::ADDRESS, $server->address ?? "");
		$writer->writeInt(MessageFields::PORT, $server->port ?? 0);
	}

	public static function readServer(MessageReader $reader) : ServerAddress{
		return self::readOptionalServer($reader) ?? throw new MessageDecodeException(MessageFields::ADDRESS . " is empty");
	}

	public static function readOptionalServer(MessageReader $reader) : ?ServerAddress{
		$address = self::readOptionalString($reader, MessageFields::ADDRESS);
		if($address === null){
			return null;
		}

		try{
			return new ServerAddress($address, $reader->readInt(MessageFields::PORT));
		}catch(InvalidArgumentException $e){
			throw new MessageDecodeException($e->getMessage(), previous: $e);
		}
	}

	/**
	 * @param list<JoinOption> $options
	 */
	public static function writeOptions(MessageWriter $writer, array $options) : void{
		$writer->writeList(MessageFields::OPTIONS, $options, static function(MessageWriter $writer, JoinOption $option) : void{
			$writer->writeString(MessageFields::TYPE, $option->getTypeId());
			$writer->writeString(MessageFields::NAME, $option->getName());
		});
	}

	/**
	 * @return list<JoinOption>
	 */
	public static function readOptions(MessageReader $reader) : array{
		return $reader->readList(MessageFields::OPTIONS, static fn(MessageReader $reader) : JoinOption => new AnnouncedOption(
			$reader->readString(MessageFields::TYPE),
			$reader->readString(MessageFields::NAME)
		));
	}

	public static function writePreferences(MessageWriter $writer, JoinPreferences $preferences) : void{
		self::writeAlternatives($writer, MessageFields::REQUIRED, $preferences->getAllRequired());
		self::writeAlternatives($writer, MessageFields::PREFERRED, $preferences->getAllPreferred());
	}

	public static function readPreferences(MessageReader $reader) : JoinPreferences{
		$preferences = new JoinPreferences();

		foreach(self::readAlternatives($reader, MessageFields::REQUIRED) as $options){
			$preferences = $preferences->withRequired(...$options);
		}
		foreach(self::readAlternatives($reader, MessageFields::PREFERRED) as $options){
			$preferences = $preferences->withPreferred(...$options);
		}

		return $preferences;
	}

	/**
	 * @param array<string, non-empty-list<JoinOption>> $alternatives
	 */
	private static function writeAlternatives(MessageWriter $writer, string $name, array $alternatives) : void{
		$writer->writeList($name, array_values($alternatives), static function(MessageWriter $writer, array $options) : void{
			$writer->writeString(MessageFields::TYPE, $options[0]->getTypeId());
			$writer->writeStringList(MessageFields::NAMES, array_map(static fn(JoinOption $option) : string => $option->getName(), $options));
		});
	}

	/**
	 * @return list<non-empty-list<JoinOption>>
	 */
	private static function readAlternatives(MessageReader $reader, string $name) : array{
		if(!$reader->hasField($name)){
			return [];
		}

		return $reader->readList($name, static function(MessageReader $reader) : array{
			$typeId = $reader->readString(MessageFields::TYPE);
			$options = array_map(
				static fn(string $name) : JoinOption => new AnnouncedOption($typeId, $name),
				$reader->readStringList(MessageFields::NAMES)
			);

			return count($options) !== 0 ? $options : throw new MessageDecodeException(MessageFields::NAMES . " is empty");
		});
	}

	public static function writeRefusal(MessageWriter $writer, ?JoinRefusal $refusal) : void{
		$writer->writeString(MessageFields::REFUSAL, $refusal?->getId() ?? "");
	}

	public static function readOptionalRefusal(MessageReader $reader) : ?JoinRefusal{
		$id = self::readOptionalString($reader, MessageFields::REFUSAL);
		if($id === null){
			return null;
		}

		foreach(StandardRefusal::cases() as $refusal){
			if($refusal->getId() === $id){
				return $refusal;
			}
		}

		return new UnknownRefusal($id);
	}

	private static function parseUuid(string $name, string $uuid) : UuidInterface{
		try{
			return Uuid::fromString($uuid);
		}catch(InvalidUuidStringException $e){
			throw new MessageDecodeException("$name has an invalid UUID", previous: $e);
		}
	}
}