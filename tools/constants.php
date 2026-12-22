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
 * @param list<string> $names
 * @param string $prefix what every name starts with and no constant needs
 * @return array<string, string> constant => name
 */
function createConstants(array $names, string $prefix) : array {
	$constants = [];
	foreach ($names as $name) {
		$shortName = str_starts_with($name, $prefix) ? substr($name, strlen($prefix)) : $name;
		$words = (string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', "_", $shortName); // noPermission -> no_Permission
		$constant = strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', "_", $words), "_"));
		if (isset($constants[$constant])) {
			fwrite(STDERR, "\"{$constants[$constant]}\" and \"$name\" both become $constant\n");
			exit(1);
		}
		$constants[$constant] = $name;
	}

	return $constants;
}

/**
 * Writes a class of constants with the names of a file, so code never writes them as strings.
 *
 * @param string $class with its namespace
 * @param string $source the file the names come from
 * @param string $command the Composer script that generates it
 * @param list<string> $names
 */
function writeConstantsClass(string $class, string $source, string $command, array $names, string $prefix = "") : void {
	$file = dirname(__DIR__) . "/src/" . str_replace("\\", "/", $class) . ".php";
	$namespace = substr($class, 0, (int) strrpos($class, "\\"));
	$className = basename($file, ".php");
	$body = "";
	foreach (createConstants($names, $prefix) as $constant => $name) {
		$body .= "\tpublic const $constant = \"$name\";\n";
	}

	file_put_contents($file, <<<PHP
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

namespace $namespace;

/**
 * Auto-generated from $source, do not edit by hand.
 *
 * Regenerate with: composer $command
 */
final class $className {

$body}

PHP);
	echo "Wrote " . count($names) . " constants to $className\n";
}
