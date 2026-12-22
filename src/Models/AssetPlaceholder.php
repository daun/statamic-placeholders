<?php

namespace Daun\StatamicPlaceholders\Models;

use Daun\StatamicPlaceholders\Support\PlaceholderData;
use Daun\StatamicPlaceholders\Support\PlaceholderField;
use Daun\StatamicPlaceholders\Support\VideoThumbnail;
use Statamic\Assets\Asset;
use Statamic\Fields\Field;

/**
 * A placeholder for an image or video asset.
 * Reads and writes the placeholder hash to the asset's metadata.
 */
class AssetPlaceholder extends Placeholder
{
    protected Field $field;

    public function __construct(protected Asset $asset)
    {
        $this->field = PlaceholderField::getFromBlueprintOrFail($asset);
        $this->provider = $this->field->fieldtype()->provider();
    }

    public static function accepts(mixed $input): bool
    {
        return ($input instanceof Asset)
            && PlaceholderField::supportsAssetType($input);
    }

    protected function load(): ?string
    {
        return PlaceholderData::getHash($this->asset, $this->provider()::$handle, $this->field);
    }

    protected function save(?string $hash): void
    {
        PlaceholderData::addHash($this->asset, $hash, $this->provider()::$handle);
    }

    public function delete(): void
    {
        PlaceholderData::clear($this->asset);
        $this->hash = null;
    }

    public function contents(): ?string
    {
        return $this->asset->isVideo()
            ? VideoThumbnail::contents($this->asset)
            : $this->asset->contents();
    }

    protected function width(): int
    {
        return (int) $this->asset->width();
    }

    protected function height(): int
    {
        return (int) $this->asset->height();
    }
}
