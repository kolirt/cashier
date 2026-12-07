<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\ValueObjects;

use DomainException;

/**
 * Per-shop SMTP credentials for outbound client mail. Persisted encrypted; the
 * password is write-only at the API level and never returned in a response.
 */
final readonly class SmtpConfig
{
    public function __construct(
        private string $host,
        private int $port,
        private ?string $username,
        private ?string $password,
        private ?string $encryption,
        private string $fromAddress,
        private ?string $fromName,
    ) {
        if (empty($host)) {
            throw new DomainException('SMTP host не може бути порожнім.');
        }

        if ($port < 1 || $port > 65535) {
            throw new DomainException('SMTP порт має бути в межах 1..65535.');
        }

        if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('SMTP адреса відправника не є коректною.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            host: (string) ($data['host'] ?? ''),
            port: (int) ($data['port'] ?? 0),
            username: isset($data['username']) ? (string) $data['username'] : null,
            password: isset($data['password']) ? (string) $data['password'] : null,
            encryption: isset($data['encryption']) ? (string) $data['encryption'] : null,
            fromAddress: (string) ($data['from_address'] ?? ''),
            fromName: isset($data['from_name']) ? (string) $data['from_name'] : null,
        );
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function getEncryption(): ?string
    {
        return $this->encryption;
    }

    public function getFromAddress(): string
    {
        return $this->fromAddress;
    }

    public function getFromName(): ?string
    {
        return $this->fromName;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'password' => $this->password,
            'encryption' => $this->encryption,
            'from_address' => $this->fromAddress,
            'from_name' => $this->fromName,
        ];
    }

    /**
     * Public projection without the secret.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->username,
            'encryption' => $this->encryption,
            'from_address' => $this->fromAddress,
            'from_name' => $this->fromName,
        ];
    }
}
