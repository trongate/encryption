<?php
/**
 * Encryption Module for Trongate v2
 * 
 * Provides AES-128-GCM authenticated encryption for sensitive data.
 * Requires configuration in config/encryption.php
 */
class Encryption extends Trongate {

    /**
     * @var string The encryption key loaded from config
     */
    private string $key = '';

    /**
     * @var string The cipher algorithm to use
     */
    private string $cipher = 'aes-128-gcm';

    /**
     * @var int OpenSSL options (bitwise flags for OPENSSL_RAW_DATA and OPENSSL_ZERO_PADDING)
     */
    private int $options = 0;

    /**
     * Constructor - loads encryption key from config file.
     * 
     * @param string|null $module_name The module name (passed by Trongate)
     */
    public function __construct(?string $module_name = null) {
        parent::__construct($module_name);
        require_once APPPATH . 'config/encryption.php';
        
        if (defined('ENCRYPTION_KEY') && ENCRYPTION_KEY !== '') {
            $this->key = ENCRYPTION_KEY;
        }
    }

    /**
     * Generate a cryptographically secure key for use with this module.
     * Only accessible in development environment.
     * 
     * Usage: Visit /encryption/make_key in your browser (dev mode only)
     * 
     * @return void
     */
    public function make_key(): void {
        if (ENV !== 'dev') {
            http_response_code(403);
            echo 'Forbidden';
            return;
        }

        $key = base64_encode(openssl_random_pseudo_bytes(64));
        
        echo '<h3>Your New Encryption Key</h3>';
        echo '<p>Copy this key and paste it into <code>config/encryption.php</code>:</p>';
        echo '<pre style="background:#f4f4f4; padding:1em; border-radius:4px;">' . $key . '</pre>';
        echo '<p><strong>Warning:</strong> Keep this key secret and secure. If you lose it, any data encrypted with it cannot be recovered.</p>';
    }

    /**
     * Ensure the encryption key has been configured.
     * 
     * @throws \Error If the encryption key is not configured
     * @return void
     */
    private function ensure_key_configured(): void {
        if ($this->key === '') {
            trigger_error('Encryption key not configured. See config/encryption.php', E_USER_ERROR);
        }
    }

    /**
     * Encrypt a plaintext string using AES-128-GCM.
     * 
     * The output format is: [IV (24 hex chars)][Auth Tag (32 hex chars)][Ciphertext (base64)]
     * 
     * @param string $plaintext The string to encrypt
     * @return string The encrypted string (hex-encoded IV + tag + ciphertext)
     */
    public function encrypt(string $plaintext): string {
        block_url('encryption/encrypt');
        $this->ensure_key_configured();
        
        $iv_length = openssl_cipher_iv_length($this->cipher);
        $iv = openssl_random_pseudo_bytes($iv_length);
        $tag = '';
        
        $ciphertext = openssl_encrypt(
            $plaintext,
            $this->cipher,
            $this->key,
            $this->options,
            $iv,
            $tag
        );
        
        $encrypted_string = bin2hex($iv) . bin2hex($tag) . $ciphertext;
        return $encrypted_string;
    }

    /**
     * Decrypt an encrypted string using AES-128-GCM.
     * 
     * Returns false if decryption fails (e.g., data was tampered with,
     * wrong key used, or malformed input).
     * 
     * @param string $encrypted_string The encrypted string to decrypt
     * @return string|false The decrypted plaintext, or false on failure
     */
    public function decrypt(string $encrypted_string): string|false {
        block_url('encryption/decrypt');
        $this->ensure_key_configured();
        
        $iv = substr($encrypted_string, 0, 24);
        $tag = substr($encrypted_string, 24, 32);
        $ciphertext = substr($encrypted_string, 56);
        
        $result = openssl_decrypt(
            $ciphertext,
            $this->cipher,
            $this->key,
            $this->options,
            hex2bin($iv),
            hex2bin($tag)
        );
        
        return $result;
    }

}