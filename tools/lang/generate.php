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

/**
 * Generates TranslationKeys.php and Placeholders.php in src/LatamPMDevs/minerware/language/ from
 * resources/languages/en_US.ini, so code never writes a translation key or a placeholder as a string.
 *
 * Usage: composer generate-translation-keys
 */

require dirname(__DIR__) . "/constants.php";

const SOURCE = "resources/languages/en_US.ini";
const COMMAND = "generate-translation-keys";

$texts = parse_ini_file(dirname(__DIR__, 2) . "/" . SOURCE, false, INI_SCANNER_RAW);
if ($texts === false) {
	fwrite(STDERR, "Cannot read " . SOURCE . "\n");
	exit(1);
}

unset($texts["name"]); // the language's own name, read by the language menu, not a message

preg_match_all('/\{%[A-Za-z0-9_]+\}/', implode("\n", $texts), $matches);
$placeholders = array_values(array_unique($matches[0]));
sort($placeholders);

writeConstantsClass("LatamPMDevs\\minerware\\language\\TranslationKeys", SOURCE, COMMAND, array_map(strval(...), array_keys($texts)));
writeConstantsClass("LatamPMDevs\\minerware\\language\\Placeholders", SOURCE, COMMAND, $placeholders);
