<?php

namespace SlimBootstrap\Authentication\Jwt;

use Lcobucci;

/**
 * Checks that the token was signed with the configured algorithm and key.
 *
 * Works like Lcobucci\JWT\Validation\Constraint\SignedWith, but also accepts HMAC secrets shorter than the
 * minimum length Lcobucci enforces, so existing secrets keep working.
 */
class SignedWith implements Lcobucci\JWT\Validation\SignedWith
{
    /**
     * @var Lcobucci\JWT\Signer
     */
    private $signer;

    /**
     * @var string
     */
    private $key;

    /**
     * @param Lcobucci\JWT\Signer $signer
     * @param string              $key
     */
    public function __construct(Lcobucci\JWT\Signer $signer, string $key)
    {
        $this->signer = $signer;
        $this->key    = $key;
    }

    /**
     * @param Lcobucci\JWT\Token $token
     *
     * @throws Lcobucci\JWT\Validation\ConstraintViolation When the signature is missing or wrong.
     */
    public function assert(Lcobucci\JWT\Token $token): void
    {
        if (false === $token instanceof Lcobucci\JWT\UnencryptedToken) {
            throw Lcobucci\JWT\Validation\ConstraintViolation::error('You should pass a plain token', $this);
        }

        if ('' === $this->key) {
            throw Lcobucci\JWT\Validation\ConstraintViolation::error('No key configured to verify the token', $this);
        }

        if ($token->headers()->get('alg') !== $this->signer->algorithmId()) {
            throw Lcobucci\JWT\Validation\ConstraintViolation::error('Token signer mismatch', $this);
        }

        if (false === $this->verify($token->signature()->hash(), $token->payload())) {
            throw Lcobucci\JWT\Validation\ConstraintViolation::error('Token signature mismatch', $this);
        }
    }

    /**
     * @param string $signature
     * @param string $payload
     *
     * @return bool
     */
    private function verify(string $signature, string $payload): bool
    {
        if ($this->signer instanceof Lcobucci\JWT\Signer\Hmac) {
            return \hash_equals(
                \hash_hmac($this->signer->algorithm(), $payload, $this->key, true),
                $signature
            );
        }

        return $this->signer->verify(
            $signature,
            $payload,
            Lcobucci\JWT\Signer\Key\InMemory::plainText($this->key)
        );
    }
}
