{{-- Shared by create and edit. Expects $motorcycle, $types, $action, $method, $submit. --}}
@php($canSetRate = ! $motorcycle->exists || auth()->user()->can('updateRate', $motorcycle))
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]" novalidate>
    @csrf
    @method($method)

    <div class="space-y-6">
        <x-card title="Motorcycle">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field.input name="plate_number" label="Plate number" :value="$motorcycle->plate_number" required class="num uppercase" hint="As printed on the plate, e.g. NAB 1234." />
                <x-field.select name="type" label="Type" :options="$types" :value="$motorcycle->type" placeholder="Choose a type" required />
                <x-field.input name="brand" label="Brand" :value="$motorcycle->brand" required placeholder="Honda" />
                <x-field.input name="model" label="Model" :value="$motorcycle->model" required placeholder="Click 125i" />
                <x-field.input name="year" type="number" label="Model year" :value="$motorcycle->year" required min="1990" :max="now()->year + 1" class="num" />
                <x-field.input name="engine_cc" type="number" label="Engine (cc)" :value="$motorcycle->engine_cc" required min="50" max="2500" class="num" />
                <x-field.input name="color" label="Colour" :value="$motorcycle->color" required placeholder="Matte Black" />
            </div>
        </x-card>

        <x-card title="Notes" description="Anything staff should know before handing over the keys.">
            <x-field.textarea name="notes" :value="$motorcycle->notes" rows="3" aria-label="Notes" />
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card title="Daily rate">
            @if ($canSetRate)
                <x-field.input name="daily_rate" type="number" label="Rate per day" prefix="₱" :value="$motorcycle->daily_rate" required min="1" step="0.01" class="num" hint="Existing reservations keep the rate they were booked at." />
            @else
                <p class="font-display text-3xl font-bold"><x-money :amount="$motorcycle->daily_rate" /></p>
                <p class="mt-2 flex items-center gap-1.5 text-sm text-muted">
                    @svg('heroicon-m-lock-closed', 'size-4')
                    Only admins can change the daily rate.
                </p>
            @endif
        </x-card>

        <x-card title="Photo">
            <div x-data="{ preview: null, remove: false }" class="space-y-4">
                <div class="aspect-[4/3] w-full">
                    <template x-if="preview">
                        <img :src="preview" alt="Selected photo" class="size-full rounded-md border border-line object-cover">
                    </template>
                    <div x-show="!preview" class="size-full" :class="remove && 'opacity-40'">
                        <x-bike-photo :motorcycle="$motorcycle->exists ? $motorcycle : new \App\Models\Motorcycle(['model' => 'New motorcycle'])" class="size-full" />
                    </div>
                </div>

                <x-field.wrapper id="photo" :error="$errors->first('photo')" hint="JPG, PNG or WebP, up to 4 MB. Landscape works best.">
                    <label for="photo" class="flex h-10 cursor-pointer items-center justify-center gap-2 rounded-md border border-line bg-surface-2 px-4 text-sm font-medium transition-colors hover:border-muted/50">
                        @svg('heroicon-o-photo', 'size-4.5')
                        <span x-text="preview ? 'Choose a different photo' : '{{ $motorcycle->photo_path ? 'Replace photo' : 'Choose a photo' }}'">Choose a photo</span>
                    </label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           aria-describedby="photo-hint{{ $errors->has('photo') ? ' photo-error' : '' }}"
                           @change="const f = $event.target.files[0]; preview = f ? URL.createObjectURL(f) : null; if (f) remove = false">
                </x-field.wrapper>

                @if ($motorcycle->photo_path)
                    <label class="flex items-center gap-2.5 text-sm text-muted" x-show="!preview">
                        <input type="checkbox" name="remove_photo" value="1" x-model="remove" class="size-4 accent-red">
                        Remove the current photo
                    </label>
                @endif
            </div>
        </x-card>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-line pt-6 sm:flex-row sm:justify-end lg:col-span-2">
        <x-button :href="$motorcycle->exists ? route('motorcycles.show', $motorcycle) : route('motorcycles.index')" variant="ghost">Cancel</x-button>
        <x-button>{{ $submit }}</x-button>
    </div>
</form>
