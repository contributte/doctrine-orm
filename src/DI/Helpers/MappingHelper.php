<?php declare(strict_types = 1);

namespace Nettrine\ORM\DI\Helpers;

use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Mapping\Driver\SimplifiedXmlDriver;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\DI\Definitions\Statement;
use Nettrine\ORM\DI\OrmExtension;
use Nettrine\ORM\Exception\LogicalException;

class MappingHelper
{

	private CompilerExtension $extension;

	private function __construct(CompilerExtension $extension)
	{
		$this->extension = $extension;
	}

	public static function of(CompilerExtension $extension): self
	{
		return new self($extension);
	}

	/**
	 * Chain driver holds only one driver per namespace, so paths of the same namespace are merged into one driver.
	 *
	 * @internal
	 * @param class-string $driver
	 * @param array<int|string, string> $paths
	 * @param array<int, mixed> $options
	 */
	public static function addDriver(ServiceDefinition $chainDriver, string $driver, array $paths, string $namespace, array $options = []): void
	{
		foreach ($chainDriver->getSetup() as $setup) {
			$statement = $setup->arguments[0] ?? null;

			if (
				$statement instanceof Statement
				&& $statement->getEntity() === $driver
				&& ($setup->arguments[1] ?? null) === $namespace
				&& array_slice($statement->arguments, 1) === $options
			) {
				/** @var array<int|string, string> $current */
				$current = $statement->arguments[0];
				$statement->arguments[0] = array_is_list($paths) ? array_values(array_unique([...$current, ...$paths])) : $current + $paths;

				return;
			}
		}

		$chainDriver->addSetup('addDriver', [new Statement($driver, [$paths, ...$options]), $namespace]);
	}

	public function addAttribute(string $connection, string $namespace, string $path): self
	{
		if (!is_dir($path)) {
			throw new LogicalException(sprintf('Given mapping path "%s" does not exist', $path));
		}

		self::addDriver($this->getChainDriver($connection), AttributeDriver::class, [$path], $namespace);

		return $this;
	}

	public function addXml(string $connection, string $namespace, string $path): self
	{
		if (!is_dir($path)) {
			throw new LogicalException(sprintf('Given mapping path "%s" does not exist', $path));
		}

		self::addDriver($this->getChainDriver($connection), SimplifiedXmlDriver::class, [$path => $namespace], $namespace, ['.orm.xml', true]);

		return $this;
	}

	private function getChainDriver(string $connection): ServiceDefinition
	{
		$builder = $this->extension->getContainerBuilder();

		/** @var array<string, array{name: string}> $services */
		$services = $builder->findByTag(OrmExtension::MAPPING_DRIVER_TAG);

		if ($services === []) {
			throw new LogicalException('No mapping driver found');
		}

		foreach ($services as $serviceName => $tagValue) {
			if ($tagValue['name'] === $connection) {
				$serviceDef = $builder->getDefinition($serviceName);
				assert($serviceDef instanceof ServiceDefinition);

				return $serviceDef;
			}
		}

		throw new LogicalException(sprintf('No mapping driver found for connection "%s"', $connection));
	}

}
