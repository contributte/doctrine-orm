<?php declare(strict_types = 1);

namespace Tests\Cases\DI;

use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Mapping\Driver\SimplifiedXmlDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriverChain;
use Nette\DI\Compiler;
use Nette\DI\CompilerExtension;
use Nettrine\DBAL\DI\DbalExtension;
use Nettrine\ORM\DI\Helpers\MappingHelper;
use Nettrine\ORM\DI\OrmExtension;
use Tester\Assert;
use Tests\Mocks\Entity\DummyEntity;
use Tests\Toolkit\Tests;

require_once __DIR__ . '/../../bootstrap.php';

// Directories of the same namespace are merged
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
							mapping:
								App:
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
								Module:
									directories: [%fixturesDir%/../Toolkit]
									namespace: Tests\Mocks\Entity
				NEON
			));
		})
		->build();

	/** @var MappingDriverChain $driver */
	$driver = $container->getService('nettrine.orm.managers.default.mappingDriver');
	Assert::count(1, $driver->getDrivers());

	/** @var AttributeDriver $attributeDriver */
	$attributeDriver = current($driver->getDrivers());
	Assert::count(2, $attributeDriver->getPaths());
	Assert::equal([DummyEntity::class], $driver->getAllClassNames());
});

// Attribute path from extension is merged with configured mapping
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('nettrine.dbal', new DbalExtension());
			$compiler->addExtension('nettrine.orm', new OrmExtension());
			$compiler->addExtension('custom', new class extends CompilerExtension {

				public function beforeCompile(): void
				{
					MappingHelper::of($this)->addAttribute('default', 'Tests\Mocks\Entity', Tests::FIXTURES_PATH . '/../Toolkit');
				}

			});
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
							mapping:
								App:
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
				NEON
			));
		})
		->build();

	/** @var MappingDriverChain $driver */
	$driver = $container->getService('nettrine.orm.managers.default.mappingDriver');
	Assert::count(1, $driver->getDrivers());

	/** @var AttributeDriver $attributeDriver */
	$attributeDriver = current($driver->getDrivers());
	Assert::count(2, $attributeDriver->getPaths());
	Assert::equal([DummyEntity::class], $driver->getAllClassNames());
});

// XML path from extension is merged with configured mapping
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('nettrine.dbal', new DbalExtension());
			$compiler->addExtension('nettrine.orm', new OrmExtension());
			$compiler->addExtension('custom', new class extends CompilerExtension {

				public function beforeCompile(): void
				{
					MappingHelper::of($this)->addXml('default', 'Tests\Mocks\Entity', Tests::FIXTURES_PATH . '/../Toolkit');
				}

			});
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
							mapping:
								App:
									type: xml
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
				NEON
			));
		})
		->build();

	/** @var MappingDriverChain $driver */
	$driver = $container->getService('nettrine.orm.managers.default.mappingDriver');
	Assert::count(1, $driver->getDrivers());

	/** @var SimplifiedXmlDriver $xmlDriver */
	$xmlDriver = current($driver->getDrivers());
	Assert::count(2, $xmlDriver->getLocator()->getPaths());
});

// XML directories of the same namespace and options are merged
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
				nettrine.orm:
					managers:
						default:
							connection: default
							mapping:
								App:
									type: xml
									directories: [%fixturesDir%/Entity]
									namespace: Tests\Mocks\Entity
									options:
										fileExtension: .xml
								Module:
									type: xml
									directories: [%fixturesDir%/Entity, %fixturesDir%/Subscriber]
									namespace: Tests\Mocks\Entity
									options:
										fileExtension: .xml
								Invoice:
									type: xml
									directories: [%fixturesDir%/Invoice]
									namespace: Tests\Mocks\Invoice
				NEON
			));
		})
		->build();

	/** @var MappingDriverChain $driver */
	$driver = $container->getService('nettrine.orm.managers.default.mappingDriver');
	/** @var array<string, SimplifiedXmlDriver> $drivers */
	$drivers = $driver->getDrivers();

	Assert::same(['Tests\Mocks\Entity', 'Tests\Mocks\Invoice'], array_keys($drivers));
	Assert::same([Tests::FIXTURES_PATH . '/Entity', Tests::FIXTURES_PATH . '/Subscriber'], $drivers['Tests\Mocks\Entity']->getLocator()->getPaths());
	Assert::same('.xml', $drivers['Tests\Mocks\Entity']->getLocator()->getFileExtension());
	Assert::same([Tests::FIXTURES_PATH . '/Invoice'], $drivers['Tests\Mocks\Invoice']->getLocator()->getPaths());
	Assert::same('.orm.xml', $drivers['Tests\Mocks\Invoice']->getLocator()->getFileExtension());
});
