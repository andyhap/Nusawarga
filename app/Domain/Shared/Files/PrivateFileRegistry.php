<?php

namespace App\Domain\Shared\Files;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Pendaftaran resolver file privat per modul (lampiran, nota, pengumuman, pengaduan, dokumentasi).
 */
final class PrivateFileRegistry
{
    /** @var array<string, PrivateFileResolver|class-string<PrivateFileResolver>> */
    private array $resolvers = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @param  PrivateFileResolver|class-string<PrivateFileResolver>  $resolver
     */
    public function register(string $module, PrivateFileResolver|string $resolver): void
    {
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $module)) {
            throw new InvalidArgumentException('Nama modul file privat tidak valid.');
        }

        $this->resolvers[$module] = $resolver;
    }

    public function resolve(string $module, string $publicId): ?PrivateFileDescriptor
    {
        $entry = $this->resolvers[$module] ?? null;

        if ($entry === null) {
            return null;
        }

        $resolver = is_string($entry)
            ? $this->container->make($entry)
            : $entry;

        if (! $resolver instanceof PrivateFileResolver) {
            return null;
        }

        return $resolver->resolve($publicId);
    }

    public function forget(string $module): void
    {
        unset($this->resolvers[$module]);
    }
}
