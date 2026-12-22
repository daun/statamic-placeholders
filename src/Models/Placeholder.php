<?php

namespace Daun\StatamicPlaceholders\Models;

use Daun\StatamicPlaceholders\Contracts\PlaceholderProvider;
use Daun\StatamicPlaceholders\Facades\Placeholders;
use Daun\StatamicPlaceholders\Services\ImageService;
use Daun\StatamicPlaceholders\Support\Intervention;
use Illuminate\Support\Facades\Cache;

/**
 * Abstract placeholder class.
 * Manages placeholder generation and storage.
 */
abstract class Placeholder
{
    protected static array $types = [
        AssetPlaceholder::class,
        UrlPlaceholder::class,
        BlobPlaceholder::class,
    ];

    protected ?string $provider = null;

    protected ?string $hash = null;

    /** @var array<string, ?string> Decoded data uris by cache key */
    protected array $uris = [];

    /**
     * Create a new placeholder instance from an asset, url or blob.
     */
    public static function make(mixed $input): self
    {
        $class = collect(static::$types)->first(
            fn ($type) => $type::accepts($input),
            EmptyPlaceholder::class
        );

        return new $class($input);
    }

    /**
     * Set the placeholder provider to use. Keeps the current provider if empty.
     */
    public function usingProvider(?string $provider = null): self
    {
        $this->provider = $provider ?: $this->provider;
        $this->hash = null;

        return $this;
    }

    /**
     * Get the placeholder provider instance to use.
     */
    public function provider(): PlaceholderProvider
    {
        return Placeholders::providers()->findOrFail($this->provider);
    }

    /**
     * Get the placeholder type, i.e. the placeholder provider's handle.
     */
    public function type(): string
    {
        return $this->provider()::$handle;
    }

    /**
     * Whether this placeholder accepts the given input as a valid source.
     */
    abstract public static function accepts(mixed $input): bool;

    /**
     * Whether this placeholder should generate missing placeholders.
     */
    public function generates(): bool
    {
        return Placeholders::enabled();
    }

    /**
     * Get a data uri for this placeholder.
     */
    public function uri(?string $format = null): string
    {
        if ($hash = $this->hash()) {
            if ($uri = $this->decode($hash, $format)) {
                return $uri;
            }
        }

        return $this->fallback();
    }

    /**
     * Get the placeholder hash. Generates and saves if not found.
     */
    public function hash(): ?string
    {
        return $this->hash ??= $this->load() ?: $this->generate() ?: null;
    }

    /**
     * Get the fallback uri to use if no placeholder exists.
     */
    public function fallback(): string
    {
        return (string) config('placeholders.fallback_uri', '');
    }

    /**
     * Check if a placeholder exists.
     */
    public function exists(): bool
    {
        return (bool) $this->load();
    }

    /**
     * Generate and return the placeholder hash.
     */
    public function generate(bool $force = false): ?string
    {
        $shouldGenerate = $this->generates() && (! $this->exists() || $force);
        if (! $shouldGenerate) {
            return $this->load();
        }

        if ($contents = $this->contents()) {
            $hash = $this->encode($contents);
            $this->save($hash);
            $this->hash = $hash;
        }

        return $hash ?? null;
    }

    /**
     * Get the blob contents of this placeholder.
     */
    abstract protected function contents(): ?string;

    /**
     * Load the hash from cache or storage.
     */
    protected function load(): ?string
    {
        /* not implemented */
        return null;
    }

    /**
     * Save the hash to cache or storage.
     */
    protected function save(?string $hash): void
    {
        /* not implemented */
    }

    /**
     * Delete the hash from cache or storage.
     */
    public function delete(): void
    {
        /* not implemented */
    }

    /**
     * Convert the blob contents to a placeholder hash.
     */
    protected function encode(string $contents): ?string
    {
        return $this->provider()->encode($contents);
    }

    /**
     * Convert the placeholder hash to a data uri.
     */
    protected function decode(string $hash, ?string $format = null): ?string
    {
        $format = $this->resolveFormat($format);

        $key = "placeholder-uri--{$this->type()}--{$format}--{$hash}";

        $this->uris[$key] ??= Cache::rememberForever($key, function () use ($hash, $format) {
            $png = $this->provider()->decode($hash, $this->width(), $this->height());

            return $png ? $this->compress($png, $format) : null;
        });

        return $this->uris[$key] ?: null;
    }

    /**
     * Resolve the data uri format, expanding 'auto' to the smallest well-supported
     * format the current image driver can encode (WebP, falling back to PNG).
     */
    protected function resolveFormat(?string $format): string
    {
        $format = $format ?? config('placeholders.format', 'auto');

        if ($format === 'auto') {
            $format = app(ImageService::class)->supports('webp') ? 'webp' : 'png';
        }

        return $format;
    }

    /**
     * Compress and resize a data uri.
     */
    protected function compress(string $contents, ?string $format = null): string
    {
        $service = app(ImageService::class);

        if ($format && ! $service->supports($format)) {
            $format = 'png';
        }

        try {
            $image = app(ImageService::class)->make($contents);
        } catch (\Throwable $th) {
            // not a valid image? return uncompressed
            return $contents;
        }

        $compressed = match ($format) {
            'webp' => Intervention::encodeByExtension($image->scaleDown(32), 'webp'),
            'avif' => Intervention::encodeByExtension($image->scaleDown(32), 'avif'),
            default => Intervention::encodeByExtension($image->scaleDown(16), 'png'),
        };

        return Intervention::toDataUri($compressed);
    }

    /**
     * Width of the original image.
     */
    protected function width(): int
    {
        return 0;
    }

    /**
     * Height of the original image.
     */
    protected function height(): int
    {
        return 0;
    }
}
