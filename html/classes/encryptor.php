<?php

class Encryptor {
    private $method;
    private $key;
    private $iv;

    public function __construct($key) {
        $this->method = 'aes-256-cbc';
        $this->key = hash('sha256', $key);
        $this->iv = substr(hash('sha256', 'iv'), 0, 16);
    }

    public function encrypt($data) {
        $encrypted = openssl_encrypt($data, $this->method, $this->key, 0, $this->iv);
        return strtr(base64_encode($encrypted), '+/=', '-_,');
    }

    public function decrypt($data) {
        $decoded = base64_decode(strtr($data, '-_,', '+/='));
        return openssl_decrypt($decoded, $this->method, $this->key, 0, $this->iv);
    }
}


class Encryptor2 {
    private $method;
    private $key;
    private $iv;

    public function __construct($key) {
        $this->method = 'aes-256-cbc';
        $this->key = hash('sha256', $key);
        $this->iv = substr(hash('sha256', 'iv'), 0, 16);
    }

    public function encrypt($data) {
        $encrypted = openssl_encrypt($data, $this->method, $this->key, 0, $this->iv);
        // Use base64 encoding and then replace URL-unsafe characters
        return strtr(base64_encode($encrypted), '+/=', '-_,');
    }

    public function decrypt($data) {
        // Reverse the character replacement before decoding
        $decoded = base64_decode(strtr($data, '-_,', '+/='));
        return openssl_decrypt($decoded, $this->method, $this->key, 0, $this->iv);
    }
}


?>