<?php declare(strict_types = 1);

namespace Tests\Cases\DI;

use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\Persistence\ManagerRegistry;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nettrine\DBAL\DI\DbalExtension;
use Nettrine\ORM\DI\OrmExtension;
use Tester\Assert;
use Tests\Mocks\DummyOnClearSubscriber;
use Tests\Mocks\Subscriber\AbstractOnClearSubscriber;
use Tests\Mocks\Subscriber\ConstructorEventsSubscriber;
use Tests\Mocks\Subscriber\EmptyEventsSubscriber;
use Tests\Mocks\Subscriber\NoEventsSubscriber;
use Tests\Mocks\Subscriber\SubscriberFactory;
use Tests\Toolkit\Tests;

require_once __DIR__ . '/../../bootstrap.php';

$createContainer = static fn (string $subscriber): Container => ContainerBuilder::of()
	->withCompiler(function (Compiler $compiler) use ($subscriber): void {
		$compiler->addExtension('nettrine.dbal', new DbalExtension());
		$compiler->addExtension('nettrine.orm', new OrmExtension());
		$compiler->addConfig([
			'parameters' => [
				'tempDir' => Tests::TEMP_PATH,
				'fixturesDir' => Tests::FIXTURES_PATH,
			],
			'services' => [
				'subscriber' => $subscriber,
			],
		]);
		$compiler->addConfig(Neonkit::load(
			<<<'NEON'
			nettrine.dbal:
				connections:
					default:
						driver: pdo_sqlite
						path: ":memory:"
					second:
						driver: pdo_sqlite
						path: ":memory:"
			nettrine.orm:
				managers:
					default:
						connection: default
						mapping:
							App:
								directories: [%fixturesDir%/Entity]
								namespace: Tests\Mocks\Entity
					second:
						connection: second
						mapping:
							App:
								directories: [%fixturesDir%/Entity]
								namespace: Tests\Mocks\Entity
			NEON
		));
	})
	->build();

// Event is delivered to subscriber exactly once
$subscribers = [
	// Events known at compile time
	DummyOnClearSubscriber::class => DummyOnClearSubscriber::class,
	// Events set in constructor
	ConstructorEventsSubscriber::class => ConstructorEventsSubscriber::class,
	// Events empty before constructor
	EmptyEventsSubscriber::class => EmptyEventsSubscriber::class,
	// Service registered by interface
	SubscriberFactory::class . '::create' => DummyOnClearSubscriber::class,
	// Service registered by abstract class
	SubscriberFactory::class . '::createAbstract' => ConstructorEventsSubscriber::class,
];

foreach ($subscribers as $factory => $class) {
	Toolkit::test(function () use ($createContainer, $factory, $class): void {
		$container = $createContainer($factory);

		/** @var ManagerRegistry $registry */
		$registry = $container->getByType(ManagerRegistry::class);
		/** @var EntityManagerInterface $defaultManager */
		$defaultManager = $registry->getManager('default');
		/** @var EntityManagerInterface $secondManager */
		$secondManager = $registry->getManager('second');

		Assert::count(1, $defaultManager->getEventManager()->getListeners(Events::onClear));

		/** @var DummyOnClearSubscriber|AbstractOnClearSubscriber $subscriber */
		$subscriber = $container->getService('subscriber');
		Assert::type($class, $subscriber);
		Assert::count(0, $subscriber->events);

		$defaultManager->clear();
		Assert::count(1, $subscriber->events);

		$secondManager->clear();
		Assert::count(2, $subscriber->events);
	});
}

// Subscriber with events known at compile time is created lazily
Toolkit::test(function () use ($createContainer): void {
	$container = $createContainer(DummyOnClearSubscriber::class);

	/** @var EntityManagerInterface $entityManager */
	$entityManager = $container->getByType(EntityManagerInterface::class);

	Assert::true($entityManager->getEventManager()->hasListeners(Events::onClear));
	Assert::false($container->isCreated('subscriber'));

	$entityManager->clear();
	Assert::true($container->isCreated('subscriber'));
});

// Subscriber without events
Toolkit::test(function () use ($createContainer): void {
	$container = $createContainer(NoEventsSubscriber::class);

	/** @var EntityManagerInterface $entityManager */
	$entityManager = $container->getByType(EntityManagerInterface::class);
	$entityManager->clear();

	/** @var NoEventsSubscriber $subscriber */
	$subscriber = $container->getService('subscriber');

	Assert::same([], $entityManager->getEventManager()->getAllListeners());
	Assert::count(0, $subscriber->events);
});
