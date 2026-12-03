<?php

namespace Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Trinavo\LivewirePageBuilder\Contracts\StoresUploadedImages;
use Trinavo\LivewirePageBuilder\Support\Concerns\DispatchesBlockPropertyUpdate;
use Trinavo\LivewirePageBuilder\Support\Concerns\HasLoadingPlaceholder;

class ImageProperty extends Component
{
    use DispatchesBlockPropertyUpdate;
    use HasLoadingPlaceholder;
    use WithFileUploads;

    public $propertyName;

    public $currentValue;

    public $propertyLabel;

    public $rowId;

    public $blockId;

    public $uploadedImage;

    public function render()
    {
        return view('page-builder::livewire.builder.block-properties.image-property');
    }

    /**
     * Automatically called when uploadedImage property is updated
     */
    public function updatedUploadedImage()
    {
        $this->uploadImage();
    }

    public function uploadImage()
    {
        // Validate that uploadedImage exists before processing
        if (! $this->uploadedImage) {
            Log::warning('ImageProperty::uploadImage - uploadedImage is null, returning early');

            return;
        }

        try {
            $this->validate([
                'uploadedImage' => 'image|mimes:jpg,jpeg,png,gif,webp|max:10240', // raster images only, max 10MB
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('ImageProperty::uploadImage - Validation failed', [
                'errors' => $e->errors(),
                'message' => $e->getMessage(),
            ]);
            throw $e;
        } catch (\Exception $e) {
            Log::error('ImageProperty::uploadImage - Unexpected error during validation', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        // The host application decides how an upload is stored (it may cap or
        // re-encode it); the package only supplies the destination.
        $path = app(StoresUploadedImages::class)->store($this->uploadedImage, 'page-builder', 'public');

        if ($path === null) {
            Log::warning('ImageProperty::uploadImage - the image store rejected the file');
            $this->addError('uploadedImage', __('Failed to upload image. Please try again.'));

            return;
        }

        // Ask the disk rather than concatenating the configured base URL by hand: the
        // tenant prefix lives in the base URL under the local driver and in the disk
        // root under S3, and only the adapter knows how to combine the two.
        $url = Storage::disk('public')->url(ltrim($path, '/'));

        $this->currentValue = $url;
        $this->dispatchBlockPropertyUpdate($this->propertyName, $url);

        // Reset uploadedImage after processing
        $this->reset('uploadedImage');
    }

    public function updateImageUrl()
    {
        $this->dispatchBlockPropertyUpdate($this->propertyName, $this->currentValue);
    }

    public function removeImage()
    {
        $this->currentValue = null;
        $this->dispatchBlockPropertyUpdate($this->propertyName, null);
    }
}
