<?php declare(strict_types = 1);

namespace Tests\Cases\DI;

use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Doctrine\Persistence\ManagerRegistry;
use Nette\DI\Compiler;
use Nettrine\DBAL\DI\DbalExtension;
use Nettrine\ORM\DI\OrmExtension;
use Nettrine\ORM\Exception\LogicalException;
use Tester\Assert;
use Tests\Mocks\DummyIdentity;
use Tests\Mocks\Entity\DummyEntity;
use Tests\Mocks\Invoice\Customer;
use Tests\Mocks\Invoice\InvoiceSubject;
use Tests\Toolkit\Tests;

require_once __DIR__ . '/../../bootstrap.php';

// Multiple managers with resolveTargetEntities
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('nettrine.dbal', new DbalExtension());
			$compiler->addExtension('nettrine.orm', new OrmExtension());
			$compiler->addConfig([
				'parameters' => [
					'tempDir' => Tests::TEMP_PATH,
					'fixturesDir' => Tests::FIXTURES_PATH,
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
							resolveTargetEntities:
								Tests\Mocks\DummyIdentity: Tests\Mocks\Entity\DummyEntity
							mapping:
								App:
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
						second:
							connection: second
							resolveTargetEntities:
								Tests\Mocks\DummyIdentity: Tests\Mocks\Entity\DummyEntity
							mapping:
								App:
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
				NEON
			));
		})
		->build();

	/** @var ManagerRegistry $registry */
	$registry = $container->getByType(ManagerRegistry::class);

	Assert::same(DummyEntity::class, $registry->getManager('default')->getClassMetadata(DummyIdentity::class)->getName());
	Assert::same(DummyEntity::class, $registry->getManager('second')->getClassMetadata(DummyIdentity::class)->getName());
});

// Multiple managers with different resolveTargetEntities
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('nettrine.dbal', new DbalExtension());
			$compiler->addExtension('nettrine.orm', new OrmExtension());
			$compiler->addConfig([
				'parameters' => [
					'tempDir' => Tests::TEMP_PATH,
					'fixturesDir' => Tests::FIXTURES_PATH,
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
							resolveTargetEntities:
								Tests\Mocks\DummyIdentity: Tests\Mocks\Entity\DummyEntity
							mapping:
								App:
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
						second:
							connection: second
							resolveTargetEntities:
								Tests\Mocks\Invoice\InvoiceSubject: Tests\Mocks\Invoice\Customer
							mapping:
								App:
									directories: [%fixturesDir%/Invoice]
									namespace: Tests\Mocks\Invoice
				NEON
			));
		})
		->build();

	/** @var ManagerRegistry $registry */
	$registry = $container->getByType(ManagerRegistry::class);

	Assert::same(DummyEntity::class, $registry->getManager('default')->getClassMetadata(DummyIdentity::class)->getName());
	Assert::same(Customer::class, $registry->getManager('second')->getClassMetadata(InvoiceSubject::class)->getName());
});

// Conflicting resolveTargetEntities
Toolkit::test(function (): void {
	Assert::exception(function (): void {
		ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler): void {
				$compiler->addExtension('nettrine.dbal', new DbalExtension());
				$compiler->addExtension('nettrine.orm', new OrmExtension());
				$compiler->addConfig([
					'parameters' => [
						'tempDir' => Tests::TEMP_PATH,
						'fixturesDir' => Tests::FIXTURES_PATH,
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
								resolveTargetEntities:
									Tests\Mocks\DummyIdentity: Tests\Mocks\Entity\DummyEntity
							second:
								connection: second
								resolveTargetEntities:
									Tests\Mocks\DummyIdentity: Tests\Mocks\OtherEntity
					NEON
				));
			})
			->build();
	}, LogicalException::class, 'Target entity "Tests\Mocks\DummyIdentity" is already resolved to "Tests\Mocks\Entity\DummyEntity" by another manager.');
});

// Repeated compilation with the same extension
Toolkit::test(function (): void {
	$extension = new OrmExtension();

	foreach ([DummyEntity::class, Customer::class] as $implementation) {
		$container = ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler) use ($extension, $implementation): void {
				$compiler->addExtension('nettrine.dbal', new DbalExtension());
				$compiler->addExtension('nettrine.orm', $extension);
				$compiler->addConfig([
					'parameters' => [
						'tempDir' => Tests::TEMP_PATH,
						'fixturesDir' => Tests::FIXTURES_PATH,
						'implementation' => $implementation,
					],
				]);
				$compiler->addConfig(Neonkit::load(
					<<<'NEON'
					nettrine.dbal:
						connections:
							default:
								driver: pdo_sqlite
								path: ":memory:"
					nettrine.orm:
						managers:
							default:
								connection: default
								resolveTargetEntities:
									Tests\Mocks\DummyIdentity: %implementation%
								mapping:
									App:
										directories: [%fixturesDir%/Entity]
										namespace: Tests\Mocks\Entity
									Invoice:
										directories: [%fixturesDir%/Invoice]
										namespace: Tests\Mocks\Invoice
					NEON
				));
			})
			->build();

		/** @var ManagerRegistry $registry */
		$registry = $container->getByType(ManagerRegistry::class);

		Assert::same($implementation, $registry->getManager()->getClassMetadata(DummyIdentity::class)->getName());
	}
});
