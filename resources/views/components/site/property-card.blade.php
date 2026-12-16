@props([
    'property',
    'href' => null,
])

@php
    $fallbacks = config('site.images.fallbacks');
    $image = $property->images->first()?->url
        ?? $fallbacks[$property->id % count($fallbacks)];

    $features = $property->propertyFeatures;

    // Without a link the card renders as a plain article.
    $tag = $href ? 'a' : 'article';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'group relative block aspect-[4/5] overflow-hidden rounded-4xl bg-surface-alt']) }}
>
    <img
        src="{{ $image }}"
        alt="{{ $property->title }}"
        class="absolute inset-0 size-full object-cover transition duration-700 ease-out {{ $href ? 'group-hover:scale-[1.04]' : '' }}"
        loading="lazy"
    >

    {{-- Stronger scrim: the photo underneath can be very light. --}}
    <div class="absolute inset-0 bg-linear-to-t from-ink/90 from-15% via-ink/45 via-45% to-ink/0"></div>

    <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-5 sm:p-6">
        <div class="min-w-0">
            <p class="text-[11px] font-medium tracking-[0.18em] text-white/85 uppercase">
                {{ $property->propertyType?->name }}
                @if ($property->operationType)
                    <span class="mx-1 text-white/50">·</span>{{ $property->operationType->name }}
                @endif
            </p>

            <h3 class="mt-1.5 truncate text-lg font-medium text-white drop-shadow-[0_1px_2px_rgba(0,0,0,0.45)]">
                {{ $property->title }}
            </h3>

            <p class="mt-1 text-sm text-white/90">{{ $property->formattedPrice() }}</p>

            @if ($features->isNotEmpty())
                <ul class="mt-3 flex flex-wrap items-end gap-x-4 gap-y-2">
                    @foreach ($features as $feature)
                        <li class="flex items-center gap-1.5 text-white/90">
                            <x-site.feature-icon
                                :icon="$feature->icon_code"
                                class="size-4 drop-shadow-[0_1px_2px_rgba(0,0,0,0.45)]"
                            />
                            <span class="text-xs leading-none font-medium">
                                {{ $feature->pivot->value }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($href)
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-surface text-ink transition duration-300 group-hover:bg-white" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="size-4">
                    <path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
        @endif
    </div>
</{{ $tag }}>
