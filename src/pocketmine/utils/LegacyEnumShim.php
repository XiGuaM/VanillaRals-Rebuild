<?php

declare(strict_types=1);

namespace pocketmine\utils;

use function array_values;
use function get_called_class;
use function is_int;
use function is_string;

abstract class LegacyEnumShim implements \Stringable {
	/** @var array Class name => [enum name => value] */
	private static $constants = [];

	/** @var array Class name => [value => enum name] */
	private static $values = [];

	/** @var array Class name => [enum name => instance] */
	private static $instances = [];

	/** @var string */
	protected $name;

	/**
	 * @param int|string $value
	 */
	protected function __construct(protected $value, string $name) {
		$this->name = $name;
	}

	/**
	 * Get the enum value
	 *
	 * @return int|string
	 */
	public function getValue() {
		return $this->value;
	}

	/**
	 * Get the enum name
	 */
	public function getName() : string {
		return $this->name;
	}

	/**
	 * Get all enum instances for this class
	 *
	 * @return static[]
	 */
	public static function getAll() : array {
		$class = get_called_class();

		if (!isset(self::$instances[$class])) {
			self::initClass($class);
		}

		return self::$instances[$class];
	}

	/**
	 * Get enum by value
	 *
	 * @param int|string $value
	 * @return static|null
	 */
	public static function get($value) {
		$class = get_called_class();

		if (!isset(self::$values[$class])) {
			self::initClass($class);
		}

		$name = self::$values[$class][$value] ?? null;
		if ($name === null) {
			return null;
		}

		return self::$instances[$class][$name] ?? null;
	}

	/**
	 * Get enum by name
	 *
	 * @return static|null
	 */
	public static function getByName(string $name) {
		$class = get_called_class();

		if (!isset(self::$instances[$class])) {
			self::initClass($class);
		}

		return self::$instances[$class][$name] ?? null;
	}

	/**
	 * Magic static method call for enum access
	 * Example: Rotation::CLOCKWISE_90()
	 *
	 * @return static
	 */
	public static function __callStatic(string $name, array $arguments) {
		$class = get_called_class();

		if (!isset(self::$instances[$class])) {
			self::initClass($class);
		}

		if (!isset(self::$instances[$class][$name])) {
			throw new \InvalidArgumentException("Unknown enum constant: $class::$name");
		}

		return self::$instances[$class][$name];
	}

	/**
	 * Initialize class constants
	 */
	protected static function initClass(string $class) {
		$reflection = new \ReflectionClass($class);
		$constants = $reflection->getConstants();

		self::$constants[$class] = [];
		self::$values[$class] = [];
		self::$instances[$class] = [];

		foreach ($constants as $name => $value) {
			// Only include integer and string constants
			if (is_int($value) || is_string($value)) {
				self::$constants[$class][$name] = $value;
				self::$values[$class][$value] = $name;
				self::$instances[$class][$name] = new $class($value, $name);
			}
		}
	}

	/**
	 * Check if two enums are equal
	 */
	public function equals(self $other) : bool {
		return $this->value === $other->value && static::class === $other::class;
	}

	/**
	 * Convert to string (returns the name)
	 */
	public function __toString() : string {
		return $this->name;
	}

	/**
	 * Get the enum value as integer
	 *
	 * @throws \RuntimeException if value is not an integer
	 */
	public function toInt() : int {
		if (!is_int($this->value)) {
			throw new \RuntimeException("Enum value is not an integer");
		}
		return $this->value;
	}

	/**
	 * Get the enum value as string
	 *
	 * @throws \RuntimeException if value is not a string
	 */
	public function toString() : string {
		if (!is_string($this->value)) {
			throw new \RuntimeException("Enum value is not a string");
		}
		return $this->value;
	}

	/**
	 * Get the ordinal (index) of this enum
	 */
	public function ordinal() : int {
		$all = array_values(self::getAll());
		foreach ($all as $index => $enum) {
			if ($enum->equals($this)) {
				return $index;
			}
		}
		return -1;
	}

	/**
	 * Check if this enum is in a list of values
	 */
	public function in(array $values) : bool {
		foreach ($values as $value) {
			if ($value instanceof self) {
				if ($this->equals($value)) {
					return true;
				}
			} elseif ($this->value === $value) {
				return true;
			}
		}
		return false;
	}
}
