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

namespace LatamPMDevs\minerware\item;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\languages\Language;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\item\ItemTag;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\item\PotionType;
use pocketmine\item\VanillaItems;

/**
 * The items given to players. Those that do something when used carry a tag.
 */
final class SpecialItems {

	public const TAG_LEAVE_GAME = "minerware:leave_game";
	public const TAG_PLAY_AGAIN = "minerware:play_again";
	public const TAG_COLOR_MISSILE = "minerware:color_missile";
	public const TAG_ADMIN_PANEL = "minerware:admin_panel";

	private function __construct() {
		// Static collection
	}

	public static function LEAVE_GAME_BED(Language $language) : Item {
		return self::create(VanillaBlocks::BED()->setColor(DyeColor::RED)->asItem(), self::TAG_LEAVE_GAME, $language, TranslationKeys::ITEM_LEAVE);
	}

	public static function PLAY_AGAIN(Language $language) : Item {
		return self::create(VanillaItems::PAPER(), self::TAG_PLAY_AGAIN, $language, TranslationKeys::ITEM_PLAY_AGAIN);
	}

	public static function ADMIN_PANEL(Language $language) : Item {
		return self::create(VanillaItems::COMPASS(), self::TAG_ADMIN_PANEL, $language, TranslationKeys::ITEM_ADMIN);
	}

	public static function POWER_STICK(Language $language, int $knockbackLevel) : Item {
		return self::create(VanillaItems::STICK(), null, $language, TranslationKeys::ITEM_POWER_STICK)
			->addEnchantment(new EnchantmentInstance(VanillaEnchantments::KNOCKBACK(), $knockbackLevel));
	}

	public static function COLORIZER_HOE(Language $language) : Item {
		return self::create(VanillaItems::DIAMOND_HOE(), null, $language, TranslationKeys::ITEM_COLORIZER);
	}

	public static function COLOR_MISSILE(Language $language, int $count) : Item {
		$potion = VanillaItems::SPLASH_POTION()->setType(PotionType::LEAPING);

		return self::create($potion, self::TAG_COLOR_MISSILE, $language, TranslationKeys::ITEM_COLOR_MISSILE)->setCount($count);
	}

	public static function COLOR_CLAY(Language $language, DyeColor $color) : Item {
		return self::create(VanillaBlocks::STAINED_CLAY()->setColor($color)->asItem(), null, $language, TranslationKeys::ITEM_YOUR_COLOR);
	}

	public static function GOD_PICKAXE(Language $language, int $efficiencyLevel) : Item {
		return self::create(VanillaItems::DIAMOND_PICKAXE(), null, $language, TranslationKeys::ITEM_PICKAXE)
			->addEnchantment(new EnchantmentInstance(VanillaEnchantments::EFFICIENCY(), $efficiencyLevel));
	}

	public static function ETERNITY_SWORD(Language $language, int $sharpnessLevel) : Item {
		return self::create(VanillaItems::DIAMOND_SWORD(), null, $language, TranslationKeys::ITEM_SWORD)
			->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), $sharpnessLevel));
	}

	private static function create(Item $item, ?string $tag, Language $language, string $nameKey) : Item {
		$item->setCustomName(Style::getInstance()->itemName($language->getTranslation($nameKey) ?? $nameKey));

		if ($tag !== null) {
			return ItemTag::setString($item, $tag, "1");
		}

		return $item;
	}
}