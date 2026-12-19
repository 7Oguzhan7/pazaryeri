<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\MediaLibrary\Conversions\FileManipulator;

class ProcessProductMediaJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $productId,
    ) {}

    public function handle(FileManipulator $fileManipulator): void
    {
        $product = Product::query()->with('media')->find($this->productId);

        if (! $product) {
            return;
        }

        foreach ($product->getMedia('products') as $media) {
            if (file_exists($media->getPath())) {
                $fileManipulator->createDerivedFiles($media, ['thumb', 'preview'], true);
            }
        }
    }
}
