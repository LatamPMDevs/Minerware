<?php

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\muqsit\simplepackethandler\monitor;

use Closure;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\muqsit\simplepackethandler\utils\HandlerMap;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\muqsit\simplepackethandler\utils\Utils;
use pocketmine\event\EventPriority;
use pocketmine\event\HandlerListManager;
use pocketmine\event\RegisteredListener;
use pocketmine\event\server\DataPacketDecodeEvent;
use pocketmine\event\server\DataPacketReceiveEvent;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\ClientboundPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\Packet;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\plugin\Plugin;
use pocketmine\Server;
use function count;

final class PacketMonitorListener implements IPacketMonitor{

	/** @var RegisteredListener<DataPacketReceiveEvent>|null */
	private ?RegisteredListener $incoming_event_handler = null;

	/** @var RegisteredListener<DataPacketSendEvent>|null */
	private ?RegisteredListener $outgoing_event_handler = null;

	/** @var RegisteredListener<DataPacketDecodeEvent>|null */
	private ?RegisteredListener $decode_event_handler = null;

	/** @var HandlerMap<Closure(ServerboundPacket, NetworkSession) : void> */
	private HandlerMap $incoming_handlers;

	/** @var HandlerMap<Closure(ClientboundPacket, NetworkSession) : void> */
	private HandlerMap $outgoing_handlers;

	public function __construct(
		readonly private Plugin $register,
		readonly private PacketPool $pool,
		readonly private bool $handle_cancelled
	){
		$this->incoming_handlers = new HandlerMap();
		$this->outgoing_handlers = new HandlerMap();
	}

	/**
	 * @template TPacket of Packet
	 * @template UPacket of TPacket
	 * @param Closure(UPacket, NetworkSession) : void $handler
	 * @param class-string<TPacket> $class
	 * @return non-empty-list<non-empty-list<string>>
	 */
	private function parseTypesFromHandler(Closure $handler, string $class) : array{
		return Utils::parseClosureSignature($handler, [$class, NetworkSession::class], "void")[0];
	}

	private function onStateChange() : void{
		if(!$this->incoming_handlers->isEmpty()){
			$this->decode_event_handler ??= Server::getInstance()->getPluginManager()->registerEvent(DataPacketDecodeEvent::class, function(DataPacketDecodeEvent $event) : void{
				$packet = Utils::createPacket($this->pool, $event);
				if($packet !== null && count($this->incoming_handlers->match($packet)) > 0){
					$event->uncancel();
				}
			}, EventPriority::NORMAL, $this->register, true);
		}elseif($this->decode_event_handler !== null){
			HandlerListManager::global()->getListFor(DataPacketDecodeEvent::class)->unregister($this->decode_event_handler);
			$this->decode_event_handler = null;
		}
	}

	public function monitorIncoming(Closure $handler) : IPacketMonitor{
		$this->incoming_handlers->add($handler, $this->parseTypesFromHandler($handler, ServerboundPacket::class));
		$this->incoming_event_handler ??= Server::getInstance()->getPluginManager()->registerEvent(DataPacketReceiveEvent::class, function(DataPacketReceiveEvent $event) : void{
			/** @var DataPacket&ServerboundPacket $packet */
			$packet = $event->getPacket();
			foreach($this->incoming_handlers->match($packet) as $handler){
				$handler($packet, $event->getOrigin());
			}
		}, EventPriority::MONITOR, $this->register, $this->handle_cancelled);
		$this->onStateChange();
		return $this;
	}

	public function monitorOutgoing(Closure $handler) : IPacketMonitor{
		$this->outgoing_handlers->add($handler, $this->parseTypesFromHandler($handler, ClientboundPacket::class));
		$this->outgoing_event_handler ??= Server::getInstance()->getPluginManager()->registerEvent(DataPacketSendEvent::class, function(DataPacketSendEvent $event) : void{
			/** @var DataPacket&ClientboundPacket $packet */
			foreach($event->getPackets() as $packet){
				$handlers = $this->outgoing_handlers->match($packet);
				foreach($event->getTargets() as $target){
					foreach($handlers as $handler){
						$handler($packet, $target);
					}
				}
			}
		}, EventPriority::MONITOR, $this->register, $this->handle_cancelled);
		$this->onStateChange();
		return $this;
	}

	public function unregisterIncomingMonitor(Closure $handler) : IPacketMonitor{
		$this->incoming_handlers->remove($handler);
		if($this->incoming_handlers->isEmpty() && $this->incoming_event_handler !== null){
			HandlerListManager::global()->getListFor(DataPacketReceiveEvent::class)->unregister($this->incoming_event_handler);
			$this->incoming_event_handler = null;
		}
		$this->onStateChange();
		return $this;
	}

	public function unregisterOutgoingMonitor(Closure $handler) : IPacketMonitor{
		$this->outgoing_handlers->remove($handler);
		if($this->outgoing_handlers->isEmpty() && $this->outgoing_event_handler !== null){
			HandlerListManager::global()->getListFor(DataPacketSendEvent::class)->unregister($this->outgoing_event_handler);
			$this->outgoing_event_handler = null;
		}
		$this->onStateChange();
		return $this;
	}
}