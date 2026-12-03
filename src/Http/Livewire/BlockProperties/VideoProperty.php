<?php

namespace Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Trinavo\LivewirePageBuilder\Support\Concerns\DispatchesBlockPropertyUpdate;
use Trinavo\LivewirePageBuilder\Support\Concerns\HasLoadingPlaceholder;

class VideoProperty extends Component
{
    use DispatchesBlockPropertyUpdate;
    use HasLoadingPlaceholder;
    use WithFileUploads;

    public $propertyName;

    public $currentValue;

    public $propertyLabel;

    public $rowId;

    public $blockId;

    public $uploadedVideo;

    public function render()
    {
        return view('page-builder::livewire.builder.block-properties.video-property');
    }

    /**
     * Automatically called when uploadedVideo property is updated
     */
    public function updatedUploadedVideo()
    {
        $this->uploadVideo();
    }

    public function uploadVideo()
    {
        // Validate that uploadedVideo exists before processing
        if (! $this->uploadedVideo) {
            Log::warning('VideoProperty::uploadVideo - uploadedVideo is null, returning early');

            return;
        }

        $this->validate([
            'uploadedVideo' => 'required|file|mimetypes:video/mp4,video/webm,video/ogg|max:51200', // max 50MB
        ]);

        $path = $this->uploadedVideo->store(path: 'page-builder', options: 'public');
        // Ask the disk rather than concatenating the configured base URL by hand: the
        // tenant prefix lives in the base URL under the local driver and in the disk
        // root under S3, and only the adapter knows how to combine the two.
        $url = Storage::disk('public')->url(ltrim($path, '/'));

        $this->currentValue = $url;
        $this->dispatchBlockPropertyUpdate($this->propertyName, $url);

        // Reset uploadedVideo after processing
        $this->reset('uploadedVideo');
    }

    public function updateVideoUrl()
    {
        $this->dispatchBlockPropertyUpdate($this->propertyName, $this->currentValue);
    }

    public function removeVideo()
    {
        $this->currentValue = null;
        $this->dispatchBlockPropertyUpdate($this->propertyName, null);
    }
}
