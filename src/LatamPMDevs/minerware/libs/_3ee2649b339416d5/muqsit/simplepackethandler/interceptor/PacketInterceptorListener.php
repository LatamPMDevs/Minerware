<?php

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\muqsit\simplepackethandler\interceptor;

use Closure;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\muqsit\simplepackethandler\utils\HandlerMap;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\muqsit\simplepackethandler\utils\Utils;
use pocketmine\event\EventPriority;
use pocketmine\event\HandlerListManager;
use pocketmine\event\RegisteredListener;
use pocketmine\event\server\DataPacketDecodeEvent;
use pocketmine\event\server\DataPacketReceiveEvent;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\ClientboundPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\Packet;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\plugin\Plugin;
use pocketmine\Server;
use function count;

final class PacketInterceptorListener implements IPacketInterceptor{

	/** @var RegisteredListener<DataPacketReceiveEvent>|null */
	private ?RegisteredListener $incoming_event_handler = null;

	/** @var RegisteredListener<DataPacketSendEvent>|null */
	private ?RegisteredListener $outgoing_event_handler = null;

	/** @var RegisteredListener<DataPacketDecodeEvent>|null */
	private ?RegisteredListener $decode_event_handler = null;


	/** @var HandlerMap<Closure(ServerboundPacket, NetworkSession) : bool> */
	private HandlerMap $incoming_handlers;

	/** @var HandlerMap<Closure(ClientboundPacket, NetworkSession) : bool> */
	private HandlerMap $outgoing_handlers;

	public function __construct(
		readonly private Plugin $register,
		readonly private PacketPool $pool,
		readonly private int $priority,
		readonly private bool $handle_cancelled
	){
		$this->incoming_handlers = new HandlerMap();
		$this->outgoing_handlers = new HandlerMap();
	}

	/**
	 * @template TPacket of Packet
	 * @template UPacket of TPacket
	 * @param Closure(UPacket, NetworkSession) : bool $handler
	 * @param class-string<TPacket> $class
	 * @return non-empty-list<non-empty-list<string>>
	 */
	private function parseTypesFromHandler(Closure $handler, string $class) : array{
		return Utils::parseClosureSignature($handler, [$class, NetworkSession::class], "bool")[0];
	}

	private function onStateChange() : void{
		if(!$this->incoming_handlers->isEmpty()){
			$this->decode_event_handler ??= Server::getInstance()->getPluginManager()->registerEvent(DataPacketDecodeEvent::class, function(DataPacketDecodeEvent $event) : void{
				if(!$event->isCancelled()){
					return;
				}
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

	public function interceptIncoming(Closure $handler) : IPacketInterceptor{
		$this->incoming_handlers->add($handler, $this->parseTypesFromHandler($handler, ServerboundPacket::class));
		$this->incoming_event_handler ??= Server::getInstance()->getPluginManager()->registerEvent(DataPacketReceiveEvent::class, function(DataPacketReceiveEvent $event) : void{
			/** @var DataPacket&ServerboundPacket $packet */
			$packet = $event->getPacket();
			foreach($this->incoming_handlers->match($packet) as $handler){
				if(!$handler($packet, $event->getOrigin())){
					$event->cancel();
					break;
				}
			}
		}, $this->priority, $this->register, $this->handle_cancelled);
		$this->onStateChange();
		return $this;
	}

	public function interceptOutgoing(Closure $handler) : IPacketInterceptor{
		$this->outgoing_handlers->add($handler, $this->parseTypesFromHandler($handler, ClientboundPacket::class));
		$this->outgoing_event_handler ??= Server::getInstance()->getPluginManager()->registerEvent(DataPacketSendEvent::class, function(DataPacketSendEvent $event) : void{
			$original_targets = $event->getTargets();
			$packets = $event->getPackets();

			/** @var DataPacket&ClientboundPacket $packet */
			foreach($packets as $packet){
				$handlers = $this->outgoing_handlers->match($packet);
				if(count($handlers) > 0){
					$remaining_targets = $original_targets;

					foreach($remaining_targets as $i => $target){
						foreach($handlers as $handler){
							if(!$handler($packet, $target)){
								unset($remaining_targets[$i]);
								break;
							}
						}
					}

					$remaining_targets_c = count($remaining_targets);
					if($remaining_targets_c !== count($original_targets)){
						$event->cancel();
						if($remaining_targets_c > 0){
							$new_target_players = [];
							foreach($remaining_targets as $new_target){
								$new_target_player = $new_target->getPlayer();
								if($new_target_player !== null){
									$new_target_players[] = $new_target_player;
								}
							}

							NetworkBroadcastUtils::broadcastPackets($new_target_players, $packets);
						}
						break;
					}
				}
			}
		}, $this->priority, $this->register, $this->handle_cancelled);
		$this->onStateChange();
		return $this;
	}

	public function unregisterIncomingInterceptor(Closure $handler) : IPacketInterceptor{
		$this->incoming_handlers->remove($handler);
		if($this->incoming_handlers->isEmpty() && $this->incoming_event_handler !== null){
			HandlerListManager::global()->getListFor(DataPacketReceiveEvent::class)->unregister($this->incoming_event_handler);
			$this->incoming_event_handler = null;
		}
		$this->onStateChange();
		return $this;
	}

	public function unregisterOutgoingInterceptor(Closure $handler) : IPacketInterceptor{
		$this->outgoing_handlers->remove($handler);
		if($this->outgoing_handlers->isEmpty() && $this->outgoing_event_handler !== null){
			HandlerListManager::global()->getListFor(DataPacketSendEvent::class)->unregister($this->outgoing_event_handler);
			$this->outgoing_event_handler = null;
		}
		$this->onStateChange();
		return $this;
	}
}