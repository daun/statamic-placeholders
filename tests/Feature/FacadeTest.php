<?php

use Daun\StatamicPlaceholders\Facades\Placeholders;
use Daun\StatamicPlaceholders\Services\PlaceholderProviders;
use Daun\StatamicPlaceholders\Services\PlaceholderService;
use Statamic\Facades\Asset;

test('creates correct facade instance', function () {
    expect(Placeholders::getFacadeRoot())->toBeInstanceOf(PlaceholderService::class);
});

test('returns providers from facade', function () {
    expect(Placeholders::providers())->toBeInstanceOf(PlaceholderProviders::class);
});

test('uses the placeholder type of the field by default', function () {
    $this->addPlaceholderFieldToAssetBlueprint(['placeholder_type' => 'average']);
    $asset = Asset::find($this->uploadTestFileToTestContainer('test.jpg')->id());
    $placeholder = Placeholders::make($asset);

    expect(Placeholders::exists($asset))->toBeTrue();
    expect(Placeholders::hash($asset))->toStartWith('#')->toBe($placeholder->hash());
    expect(Placeholders::uri($asset))->toBe($placeholder->uri());
    expect($asset->get('placeholder'))->toHaveKeys(['average'])->not->toHaveKey('thumbhash');
});

test('overrides the placeholder type of the field', function () {
    $this->addPlaceholderFieldToAssetBlueprint(['placeholder_type' => 'average']);
    $asset = Asset::find($this->uploadTestFileToTestContainer('test.jpg')->id());

    expect(Placeholders::exists($asset, 'thumbhash'))->toBeFalse();
    expect(Placeholders::hash($asset, 'thumbhash'))->toBeString()->not->toStartWith('#');
});
