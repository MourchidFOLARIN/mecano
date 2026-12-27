<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Vehicle;
use App\Models\VehicleImage;
use App\Services\VehicleMediaService;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

final class VehiclePhotos extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $vehicleId;

    /** @var array<int, mixed> */
    public array $photos = [];

    public function mount(int $vehicleId): void
    {
        $vehicle = Vehicle::query()->findOrFail($vehicleId);
        $this->authorize('update', $vehicle);
        $this->vehicleId = $vehicleId;
    }

    public function savePhotos(VehicleMediaService $media, ActivityLogger $activity): void
    {
        $vehicle = Vehicle::query()->with('brand')->findOrFail($this->vehicleId);
        $this->authorize('update', $vehicle);

        $this->validate([
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['file', 'max:'.(int) config('media.max_kilobytes')],
        ]);

        foreach ($this->photos as $photo) {
            $media->store($vehicle, $photo);
        }

        $activity->log('vehicle.images_uploaded', auth()->user(), $vehicle, ['count' => count($this->photos)]);
        $this->photos = [];
        session()->flash('status', 'Photos ajoutées.');
    }

    public function makeMain(int $imageId, VehicleMediaService $media, ActivityLogger $activity): void
    {
        $vehicle = Vehicle::query()->findOrFail($this->vehicleId);
        $this->authorize('update', $vehicle);
        $image = $vehicle->images()->whereKey($imageId)->firstOrFail();
        $media->setMain($vehicle, $image);
        $activity->log('vehicle.image_main', auth()->user(), $vehicle, ['image_id' => $imageId]);
    }

    public function move(int $imageId, string $direction, VehicleMediaService $media): void
    {
        $vehicle = Vehicle::query()->findOrFail($this->vehicleId);
        $this->authorize('update', $vehicle);
        $ids = $vehicle->images()->orderBy('position')->pluck('id')->all();
        $index = array_search($imageId, $ids, true);
        if ($index === false) {
            return;
        }
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($ids[$swap])) {
            return;
        }
        [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        $media->reorder($vehicle, $ids);
    }

    public function deletePhoto(int $imageId, VehicleMediaService $media, ActivityLogger $activity): void
    {
        $vehicle = Vehicle::query()->findOrFail($this->vehicleId);
        $this->authorize('update', $vehicle);
        $image = VehicleImage::query()->where('vehicle_id', $vehicle->id)->whereKey($imageId)->firstOrFail();
        $media->delete($image);
        $activity->log('vehicle.image_deleted', auth()->user(), $vehicle, ['image_id' => $imageId]);
    }

    public function render(): View
    {
        return view('livewire.admin.vehicle-photos', [
            'images' => VehicleImage::query()->where('vehicle_id', $this->vehicleId)->orderBy('position')->get(),
        ]);
    }
}
