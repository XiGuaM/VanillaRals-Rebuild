<?php

declare(strict_types=1);

namespace pocketmine\nbt;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\NamedTag;
use function is_numeric;
use function str_contains;
use function strlen;
use function strtolower;
use function substr;
use function trim;

class JsonNBTParser{

	/**
	 * Parses JSON-formatted NBT into a CompoundTag and returns it. Used for parsing tags supplied with the /give command.
	 *
	 * @return CompoundTag|null
	 *
	 * @throws \Exception
	 */
	public static function parseJSON(string $data, int &$offset = 0){
		$len = strlen($data);
		for(; $offset < $len; ++$offset){
			$c = $data[$offset];
			if($c === "{"){
				++$offset;
				$data = self::parseCompound($data, $offset);

				return new CompoundTag("", $data);
			}elseif($c !== " " && $c !== "\r" && $c !== "\n" && $c !== "\t"){
				throw new \Exception("Syntax error: unexpected '$c' at offset $offset");
			}
		}

		return null;
	}

	/**#
	 * @param string $str
	 * @param int    &$offset
	 *
	 * @return NamedTag[]
	 */
	private static function parseList(string $str, int &$offset = 0) : array{
		$len = strlen($str);

		$key = 0;
		$value = null;

		$data = [];

		for(; $offset < $len; ++$offset){
			if($str[$offset - 1] === "]"){
				break;
			}elseif($str[$offset] === "]"){
				++$offset;
				break;
			}

			$value = self::readValue($str, $offset, $type);

			$tag = NBT::createTag($type);
			if($tag instanceof NamedTag){
				$tag->setValue($value);
				$data[$key] = $tag;
			}

			$key++;
		}

		return $data;
	}

	/**
	 * @return NamedTag[]
	 */
	private static function parseCompound(string $str, int &$offset = 0) : array{
		$len = strlen($str);

		$data = [];

		for(; $offset < $len; ++$offset){
			if($str[$offset - 1] === "}"){
				break;
			}elseif($str[$offset] === "}"){
				++$offset;
				break;
			}

			$key = self::readKey($str, $offset);
			$value = self::readValue($str, $offset, $type);

			$tag = NBT::createTag($type);
			if($tag instanceof NamedTag){
				$tag->setName($key);
				$tag->setValue($value);
				$data[$key] = $tag;
			}
		}

		return $data;
	}

	/**
	 * @param int|null $type
	 *
	 * @return mixed
	 * @throws \Exception
	 */
	private static function readValue(string $data, int &$offset, &$type = null){
		$value = "";
		$type = null;
		$inQuotes = false;

		$len = strlen($data);
		for(; $offset < $len; ++$offset){
			$c = $data[$offset];

			if(!$inQuotes && ($c === " " || $c === "\r" || $c === "\n" || $c === "\t" || $c === "," || $c === "}" || $c === "]")){
				if($c === "," || $c === "}" || $c === "]"){
					break;
				}
			}elseif($c === '"'){
				$inQuotes = !$inQuotes;
				if($type === null){
					$type = NBT::TAG_String;
				}elseif($inQuotes){
					throw new \Exception("Syntax error: invalid quote at offset $offset");
				}
			}elseif($c === "\\"){
				$value .= $data[$offset + 1] ?? "";
				++$offset;
			}elseif($c === "{" && !$inQuotes){
				if($value !== ""){
					throw new \Exception("Syntax error: invalid compound start at offset $offset");
				}
				++$offset;
				$value = self::parseCompound($data, $offset);
				$type = NBT::TAG_Compound;
				break;
			}elseif($c === "[" && !$inQuotes){
				if($value !== ""){
					throw new \Exception("Syntax error: invalid list start at offset $offset");
				}
				++$offset;
				$value = self::parseList($data, $offset);
				$type = NBT::TAG_List;
				break;
			}else{
				$value .= $c;
			}
		}

		if($value === ""){
			throw new \Exception("Syntax error: invalid empty value at offset $offset");
		}

		if($type === null && strlen($value) > 0){
			$value = trim($value);
			$last = strtolower(substr($value, -1));
			$part = substr($value, 0, -1);

			if($last !== "b" && $last !== "s" && $last !== "l" && $last !== "f" && $last !== "d"){
				$part = $value;
				$last = null;
			}

			if($last !== "f" && $last !== "d" && ((string) ((int) $part)) === $part){
				if($last === "b"){
					$type = NBT::TAG_Byte;
				}elseif($last === "s"){
					$type = NBT::TAG_Short;
				}elseif($last === "l"){
					$type = NBT::TAG_Long;
				}else{
					$type = NBT::TAG_Int;
				}
				$value = (int) $part;
			}elseif(is_numeric($part)){
				if($last === "f" || $last === "d" || str_contains($part, ".")){
					if($last === "f"){
						$type = NBT::TAG_Float;
					}elseif($last === "d"){
						$type = NBT::TAG_Double;
					}else{
						$type = NBT::TAG_Float;
					}
					$value = (float) $part;
				}else{
					if($last === "l"){
						$type = NBT::TAG_Long;
					}else{
						$type = NBT::TAG_Int;
					}

					$value = $part;
				}
			}else{
				$type = NBT::TAG_String;
			}
		}

		return $value;
	}

	/**
	 * @throws \Exception
	 */
	private static function readKey(string $data, int &$offset) : string{
		$key = "";

		$len = strlen($data);
		for(; $offset < $len; ++$offset){
			$c = $data[$offset];

			if($c === ":"){
				++$offset;
				break;
			}elseif($c !== " " && $c !== "\r" && $c !== "\n" && $c !== "\t" && $c !== "\""){
				$key .= $c;
			}
		}

		if($key === ""){
			throw new \Exception("Syntax error: invalid empty key at offset $offset");
		}

		return $key;
	}
}
