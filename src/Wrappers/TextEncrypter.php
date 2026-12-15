<?php
namespace Apie\Common\Wrappers;

use Defuse\Crypto\Crypto;
use SensitiveParameter;

final class TextEncrypter
{
    public function __construct(#[SensitiveParameter] private readonly string $encryptionKey)
    {
    }

    public function encrypt(string $text): string
    {
        return Crypto::encryptWithPassword($text, $this->encryptionKey);
    }

    public function decrypt(string $encryptedText): string
    {
        return Crypto::decryptWithPassword($encryptedText, $this->encryptionKey);
    }

    /**
     * Creates a HMAC-SHA256 signature with a key derived from the encryption key, so the key itself is never used directly for signing.
     */
    public function sign(string $text): string
    {
        return hash_hmac('sha256', $text, hash_hmac('sha256', 'apie-signature', $this->encryptionKey, true), true);
    }
}
