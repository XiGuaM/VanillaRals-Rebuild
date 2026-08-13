<?php

declare(strict_types=1);

/*
 *
 *  _____            _               _____
 * / ____|          (_)             |  __ \
 *| |  __  ___ _ __  _ ___ _   _ ___| |__) | __ ___
 *| | |_ |/ _ \ '_ \| / __| | | / __|  ___/ '__/ _ \
 *| |__| |  __/ | | | \__ \ |_| \__ \ |   | | | (_) |
 * \_____|\___|_| |_|_|___/\__, |___/_|   |_|  \___/
 *                         __/ |
 *                        |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author GenisysPro
 * @link https://github.com/GenisysPro/GenisysPro
 *
 *
*/

namespace pocketmine\network\mcpe\protocol;

use function base64_decode;
use function chr;
use function explode;
use function extension_loaded;
use function in_array;
use function json_decode;
use function openssl_verify;
use function ord;
use function str_repeat;
use function strtr;
use function substr;
use function time;
use function wordwrap;
use const OPENSSL_ALGO_SHA384;

#include <rules/DataPacket.h>

class LoginPacket extends DataPacket {
	const NETWORK_ID = ProtocolInfo::LOGIN_PACKET;

	const MOJANG_PUBKEY = "MHYwEAYHKoZIzj0CAQYFK4EEACIDYgAE8ELkixyLcwlZryUQcu1TvPOmI2B7vX83ndnWRUaXm74wFfa5f/lwQNTfrLVHa2PmenpGI6JhIMUJaWZrjmMj90NoKNFSNBuKdm8rYiXsfaz3K36x/1U26HpG0ZxK/V1V";

	const EDITION_POCKET = 0;

	public $username;
	public $protocol;
	public $gameEdition;
	public $clientUUID;
	public $clientId;
	public $identityPublicKey;
	public $serverAddress;

	public $skinId = null;
	public $skin = null;

	public $clientData = [];

	public $deviceModel;
	public $deviceOS;

	public function decode(){
		$this->protocol = $this->getInt();
		if(!in_array($this->protocol, ProtocolInfo::ACCEPTED_PROTOCOLS, true)){
			$this->buffer = null;
			return;
		}

		$this->gameEdition = $this->getByte();

		$this->setBuffer($this->getString(), 0);

		$time = time();

		$chainJson = json_decode($this->get($this->getLInt()), true);
		$chainData = isset($chainJson["chain"]) && is_array($chainJson["chain"]) ? $chainJson["chain"] : [];
		// Start with the trusted one
		$chainKey = self::MOJANG_PUBKEY;
		$chainVerified = true;
		// Each token must be visited at most once. The previous nested loop could
		// spin forever on an untrusted/offline chain and stall the server thread.
		foreach($chainData as $chain){
			try{
				list($verified, $webtoken) = $this->decodeToken($chain, $chainKey);
			}catch(\Throwable $e){
				$verified = false;
				$webtoken = [];
			}
			if(is_array($webtoken)){
				if(isset($webtoken["extraData"])){
					if(isset($webtoken["extraData"]["displayName"])){
						$this->username = $webtoken["extraData"]["displayName"];
					}
					if(isset($webtoken["extraData"]["identity"])){
						$this->clientUUID = $webtoken["extraData"]["identity"];
					}
				}
			}
			if($verified){
				$verified = isset($webtoken["nbf"]) && $webtoken["nbf"] <= $time && isset($webtoken["exp"]) && $webtoken["exp"] > $time;
			}
			if($verified && isset($webtoken["identityPublicKey"])){
				if($webtoken["identityPublicKey"] !== self::MOJANG_PUBKEY){
					$chainKey = $webtoken["identityPublicKey"];
				}
			}else{
				$chainVerified = false;
				$chainKey = null;
			}
		}

		try{
			list($verified, $this->clientData) = $this->decodeToken($this->get($this->getLInt()), $chainKey);
		}catch(\Throwable $e){
			$verified = false;
			$this->clientData = [];
		}
		if(!is_array($this->clientData)){
			$this->clientData = [];
		}

		$this->clientId = $this->clientData["ClientRandomId"] ?? null;
		$this->serverAddress = $this->clientData["ServerAddress"] ?? null;
		$this->skinId = $this->clientData["SkinId"] ?? null;

		if(isset($this->clientData["SkinData"])){
			$this->skin = base64_decode($this->clientData["SkinData"], true);
		}

		if(isset($this->clientData["DeviceModel"])){
			$this->deviceModel = $this->clientData["DeviceModel"];
		}

		if(isset($this->clientData["DeviceOS"])){
			$this->deviceOS = $this->clientData["DeviceOS"];
		}

		if($verified && $chainVerified){
			$this->identityPublicKey = $chainKey;
		}
	}

	public function encode(){

	}

	/**
	 * @return array
	 */
	public function decodeToken($token, $key){
		$tokens = explode(".", $token);
		if(count($tokens) !== 3){
			return [false, []];
		}
		list($headB64, $payloadB64, $sigB64) = $tokens;

		if($key !== null && extension_loaded("openssl")){
			$sig = base64_decode(strtr($sigB64, '-_', '+/'), true);
			$rawLen = 48; // ES384
			if($sig === false || strlen($sig) !== $rawLen * 2){
				$payload = base64_decode(strtr($payloadB64, '-_', '+/'), true);
				return [false, $payload === false ? [] : json_decode($payload, true)];
			}
			for($i = $rawLen; $i > 0 && $sig[$rawLen - $i] == chr(0); $i--){
			}
			$j = $i + (ord($sig[$rawLen - $i]) >= 128 ? 1 : 0);
			for($k = $rawLen; $k > 0 && $sig[2 * $rawLen - $k] == chr(0); $k--){
			}
			$l = $k + (ord($sig[2 * $rawLen - $k]) >= 128 ? 1 : 0);
			$len = 2 + $j + 2 + $l;
			$derSig = chr(48);
			if($len > 255){
				throw new \RuntimeException("Invalid signature format");
			}elseif($len >= 128){
				$derSig .= chr(81);
			}
			$derSig .= chr($len) . chr(2) . chr($j);
			$derSig .= str_repeat(chr(0), $j - $i) . substr($sig, $rawLen - $i, $i);
			$derSig .= chr(2) . chr($l);
			$derSig .= str_repeat(chr(0), $l - $k) . substr($sig, 2 * $rawLen - $k, $k);

			$verified = openssl_verify($headB64 . "." . $payloadB64, $derSig, "-----BEGIN PUBLIC KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END PUBLIC KEY-----\n", OPENSSL_ALGO_SHA384) === 1;
		}else{
			$verified = false;
		}

		$payload = base64_decode(strtr($payloadB64, '-_', '+/'), true);
		return [$verified, $payload === false ? [] : json_decode($payload, true)];
	}

}
