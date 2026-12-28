<?php

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\muqsit\simplepackethandler\utils;

use Closure;
use InvalidArgumentException;
use pocketmine\event\server\DataPacketDecodeEvent;
use pocketmine\network\mcpe\protocol\Packet;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\utils\Utils as PocketMineUtils;
use ReflectionFunction;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use function count;
use function implode;
use function is_a;
use function method_exists;

final class Utils{

	/**
	 * Parses a closure and validates it against $params and $return_type. Returns a type group list for
	 * each parameter.
	 * fn(A1, B1&B2) : bool, [ABase::class, BBase::class], "bool" = [[[A1]], [[B1, B2]]]
	 *
	 * @param Closure $closure
	 * @param list<string> $params
	 * @param string $return_type
	 * @return list<non-empty-list<non-empty-list<string>>>
	 */
	public static function parseClosureSignature(Closure $closure, array $params, string $return_type) : array{
		/** @noinspection PhpUnhandledExceptionInspection */
		$method = new ReflectionFunction($closure);
		$type = $method->getReturnType();
		if(!($type instanceof ReflectionNamedType) || $type->allowsNull() || $type->getName() !== $return_type){
			throw new InvalidArgumentException("Return value of " . PocketMineUtils::getNiceClosureName($closure) . " must be {$return_type}");
		}

		$parsed_params = [];
		$parameters = $method->getParameters();
		count($parameters) === count($params) || throw new InvalidArgumentException("Method " . PocketMineUtils::getNiceClosureName($closure) . " must accept exactly " . count($params) . " parameters");

		$parameter_index = 0;
		foreach($parameters as $index => $parameter){
			$parameter_type = $parameter->getType();
			$parameter_compare = $params[$parameter_index++];
			$parameter_type !== null || throw new InvalidArgumentException("Argument " . ($index + 1) . " of " . PocketMineUtils::getNiceClosureName($closure) . " must accept a value of type {$parameter_compare}");
			!$parameter_type->allowsNull() || throw new InvalidArgumentException("Argument " . ($index + 1) . " of " . PocketMineUtils::getNiceClosureName($closure) . " must not be nullable");
			$names = self::groupTypes($parameter_type);
			foreach($names as $group){
				foreach($group as $name){
					is_a($name, $parameter_compare, true) || throw new InvalidArgumentException("Parameter {$name} in " . PocketMineUtils::getNiceClosureName($closure) . " does not satisfy type {$parameter_compare}");
				}
			}
			$parsed_params[] = $names;
		}

		count($parsed_params) === count($params) || throw new InvalidArgumentException(PocketMineUtils::getNiceClosureName($closure) . " must satisfy signature (" . implode(", ", $params) . ") : {$return_type}");
		return $parsed_params;
	}

	/**
	 * Whether a packet is one of the kinds a handler asked for. Packet ids are not enough on a multi-version server: a
	 * packet of an older protocol can have the id that another packet has in the current one.
	 *
	 * @param non-empty-list<non-empty-list<string>> $groups
	 */
	public static function matches(object $packet, array $groups) : bool{
		foreach($groups as $group){
			foreach($group as $class){
				if(!($packet instanceof $class)){
					continue 2;
				}
			}
			return true;
		}
		return false;
	}

	/**
	 * Groups composite type names based on the kind of join.
	 * A = [[A]]
	 * A|B = [[A], [B]]
	 * (A*C)|(B*C)|D = [[A, C], [B, C], [D]]
	 *
	 * @param ReflectionType $type
	 * @return non-empty-list<non-empty-list<string>>
	 */
	public static function groupTypes(ReflectionType $type) : array{
		$result = [];
		$stack = [[$type, 0]];
		$offset = 0;
		while(isset($stack[$offset])){
			[$type, $index] = $stack[$offset++];
			if($type instanceof ReflectionNamedType){ // perform the frequent case first
				$result[$index][] = $type->getName();
			}elseif($type instanceof ReflectionUnionType){
				foreach($type->getTypes() as $child){
					$index = count($result);
					$result[$index] = [];
					$stack[] = [$child, $index];
				}
			}elseif($type instanceof ReflectionIntersectionType){
				$result[$index] = [];
				foreach($type->getTypes() as $child){
					$stack[] = [$child, $index];
				}
			}else{
				throw new InvalidArgumentException("Don't know how to resolve " . $type . "(" . $type::class . ")");
			}
		}
		/** @var non-empty-list<non-empty-list<string>> $result */
		return $result;
	}

	/**
	 * Returns an empty packet of the kind that is about to be decoded. A multi-version server numbers packets by the
	 * protocol of the client, so there the client's protocol is asked rather than the packet pool.
	 */
	public static function createPacket(PacketPool $pool, DataPacketDecodeEvent $event) : ?Packet{
		$origin = $event->getOrigin();
		return method_exists($origin, "getProtocol") ?
			$origin->getProtocol()->getPacket($event->getPacketBuffer()) :
			$pool->getPacket($event->getPacketBuffer());
	}
}