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

use PHPUnit\Framework\TestCase;
use pocketmine\entity\Skin;
use function base64_encode;
use function str_repeat;
use function substr;

final class SkinSerializerTest extends TestCase {

	public function testASkinComesBackTheSameUnlessItIsDamaged() : void {
		$serializer = new SkinSerializer();
		$skin = new Skin("skin", str_repeat("\x00\x11\xfe\xff", 128 * 128), str_repeat("\x07", 8192), "geometry.test", '{"format_version":"1.12.0"}');
		$data = $serializer->serialize($skin);

		self::assertEquals($skin, $serializer->deserialize($data));
		foreach (["", "not base64!", base64_encode("not compressed"), substr($data, 0, 40)] as $damaged) {
			self::assertNull($serializer->deserialize($damaged));
		}
	}
}
