<?php declare(strict_types = 1);

namespace Nettrine\ORM\DI\Pass;

use Doctrine\Common\EventSubscriber;
use Error;
use Nette\DI\Definitions\ServiceDefinition;
use Nettrine\ORM\Events\ContainerEventManager;
use ReflectionClass;

class EventPass extends AbstractPass
{

	public function loadPassConfiguration(): void
	{
		$builder = $this->getContainerBuilder();

		// Event manager
		$builder->addDefinition($this->prefix('eventManager'))
			->setFactory(ContainerEventManager::class);
	}

	public function beforePassCompile(): void
	{
		$builder = $this->getContainerBuilder();

		$eventManagerDef = $builder->getDefinition($this->prefix('eventManager'));
		assert($eventManagerDef instanceof ServiceDefinition);

		foreach ($builder->findByType(EventSubscriber::class) as $serviceName => $serviceDef) {
			/** @var class-string<EventSubscriber> $serviceClass */
			$serviceClass = (string) $serviceDef->getType();
			$rc = new ReflectionClass($serviceClass);

			try {
				/** @var EventSubscriber $subscriber */
				$subscriber = $rc->newInstanceWithoutConstructor();
				$events = $subscriber->getSubscribedEvents();
			} catch (Error) {
				$events = [];
			}

			if ($events === []) {
				// Events are not known without the real service (interface, abstract class, events set in constructor)
				$eventManagerDef->addSetup('addEventSubscriber', ['@' . $serviceName]);

				continue;
			}

			$eventManagerDef->addSetup('?->addEventListener(?, ?)', ['@self', $events, $serviceName]);
		}
	}

}
