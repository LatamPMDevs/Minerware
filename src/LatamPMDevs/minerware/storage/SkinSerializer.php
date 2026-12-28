<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\storage;

use InvalidArgumentException;
use JsonException;
use pocketmine\entity\Skin;
use pocketmine\nbt\BigEndianNbtSerializer;
use pocketmine\nbt\NbtException;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\utils\AssumptionFailedError;
use function base64_decode;
use function base64_encode;
use function zlib_decode;
use function zlib_encode;
use const ZLIB_ENCODING_DEFLATE;

/**
 * Turns a skin into a text for the database, and back.
 */
final class SkinSerializer {

	private const TAG_SKIN_ID = "SkinId"; //TAG_String
	private const TAG_SKIN_DATA = "SkinData"; //TAG_ByteArray
	private const TAG_CAPE_DATA = "CapeData"; //TAG_ByteArray
	private const TAG_GEOMETRY_NAME = "GeometryName"; //TAG_String
	private const TAG_GEOMETRY_DATA = "GeometryData"; //TAG_ByteArray

	private readonly BigEndianNbtSerializer $nbtSerializer;

	public function __construct() {
		$this->nbtSerializer = new BigEndianNbtSerializer();
	}

	public function serialize(Skin $skin) : string {
		$nbt = $this->nbtSerializer->write(new TreeRoot(CompoundTag::create()
			->setString(self::TAG_SKIN_ID, $skin->getSkinId())
			->setByteArray(self::TAG_SKIN_DATA, $skin->getSkinData())
			->setByteArray(self::TAG_CAPE_DATA, $skin->getCapeData())
			->setString(self::TAG_GEOMETRY_NAME, $skin->getGeometryName())
			->setByteArray(self::TAG_GEOMETRY_DATA, $skin->getGeometryData())));
		$compressed = zlib_encode($nbt, ZLIB_ENCODING_DEFLATE);
		if ($compressed === false) {
			throw new AssumptionFailedError("A string can always be compressed");
		}

		return base64_encode($compressed); // the queries only take text
	}

	/**
	 * @return ?Skin null if it is damaged
	 */
	public function deserialize(string $data) : ?Skin {
		$compressed = base64_decode($data, true);
		$nbt = $compressed === false ? false : @zlib_decode($compressed); // it warns if it is damaged
		if ($nbt === false) {
			return null;
		}

		try {
			$tag = $this->nbtSerializer->read($nbt)->mustGetCompoundTag();

			return new Skin(
				$tag->getString(self::TAG_SKIN_ID),
				$tag->getByteArray(self::TAG_SKIN_DATA),
				$tag->getByteArray(self::TAG_CAPE_DATA),
				$tag->getString(self::TAG_GEOMETRY_NAME),
				$tag->getByteArray(self::TAG_GEOMETRY_DATA)
			);
		} catch (NbtException | InvalidArgumentException | JsonException) {
			return null;
		}
	}
}
