@extends('layouts.site')

@section('title', $property->title)
@section('description', \Illuminate\Support\Str::limit($property->description, 150))

@php
    $features = $property->propertyFeatures;

    $images = $property->images;
    $fallbacks = config('site.images.fallbacks');
    $mainImage = $images->first()?->url ?? $fallbacks[$property->id % count($fallbacks)];
@endphp

@section('content')
    {{-- Header --}}
    <section class="site-container pt-6 lg:pt-10">
        <a href="{{ route('site.properties.index') }}" class="inline-flex items-center gap-2 text-sm text-ink-muted transition-colors hover:text-ink">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="size-4" aria-hidden="true">
                <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Volver a propiedades
        </a>

        <div class="mt-6 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between lg:gap-16">
            <div class="min-w-0">
                <p class="eyebrow">
                    {{ $property->propertyType?->name }}
                    @if ($property->operationType)
                        <span class="mx-1 text-ink/30">·</span>{{ $property->operationType->name }}
                    @endif
                </p>

                <h1 class="mt-3 max-w-3xl text-[clamp(2.25rem,5vw,3.75rem)] leading-[0.98] font-semibold tracking-[-0.04em]">
                    {{ $property->title }}
                </h1>
            </div>

            <div class="shrink-0">
                @if ($property->operationType)
                    <p class="text-[11px] tracking-[0.18em] text-ink-muted uppercase">
                        {{ $property->operationType->name }}
                    </p>
                @endif
                <p class="mt-1 text-2xl font-medium tracking-[-0.02em]">
                    {{ $property->formattedPrice() }}
                </p>
            </div>
        </div>
    </section>

    {{-- Gallery --}}
    <section class="site-container mt-8 lg:mt-10" data-gallery>
        <div class="overflow-hidden rounded-4xl bg-surface-alt">
            <img
                data-gallery-main
                src="{{ $mainImage }}"
                alt="{{ $property->title }}"
                class="aspect-[16/10] w-full object-cover lg:aspect-[21/9]"
            >
        </div>

        @if ($images->count() > 1)
            <div class="mt-3 flex gap-3 overflow-x-auto pb-1">
                @foreach ($images as $image)
                    <button
                        type="button"
                        data-gallery-thumb
                        data-src="{{ $image->url }}"
                        class="size-20 shrink-0 overflow-hidden rounded-2xl border-2 transition-colors {{ $loop->first ? 'border-ink' : 'border-transparent' }}"
                    >
                        <img src="{{ $image->url }}" alt="{{ $image->alt ?: $property->title }}" class="size-full object-cover" loading="lazy">
                    </button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Content --}}
    <section class="site-container mt-12 grid gap-12 lg:mt-16 lg:grid-cols-[1.6fr_1fr] lg:gap-16">
        <div class="min-w-0">
            @if ($features->isNotEmpty())
                <h2 class="text-2xl font-semibold tracking-[-0.02em]">Características</h2>

                <ul class="mt-6 grid grid-cols-2 gap-6 sm:grid-cols-3">
                    @foreach ($features as $feature)
                        <li class="flex items-center gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-surface-alt">
                                <x-site.feature-icon :icon="$feature->icon_code" class="size-5" />
                            </span>

                            <div class="min-w-0">
                                <p class="truncate text-lg leading-none font-medium">{{ $feature->pivot->value }}</p>
                                <p class="mt-1 text-xs text-ink-muted">{{ $feature->name }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 class="mt-12 text-2xl font-semibold tracking-[-0.02em]">Descripción</h2>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed whitespace-pre-line text-ink-muted sm:text-base">
                {{ $property->description }}
            </p>
        </div>

        <aside class="lg:sticky lg:top-28 lg:self-start">
            <div class="rounded-4xl border border-line bg-white p-6">
                <p class="eyebrow">Asesoramiento</p>

                <p class="mt-3 text-lg leading-snug font-medium">¿Te interesa esta propiedad?</p>

                <p class="mt-2 text-sm text-ink-muted">
                    Coordinamos una visita y respondemos todas tus dudas.
                </p>

                <a
                    href="https://wa.me/{{ config('site.contact.whatsapp') }}?text={{ urlencode('Hola, me interesa la propiedad "'.$property->title.'".') }}"
                    target="_blank"
                    rel="noopener"
                    class="btn mt-5 w-full justify-center"
                >
                    Consultar por WhatsApp
                </a>

                <a
                    href="mailto:{{ config('site.contact.email') }}?subject={{ urlencode($property->title) }}"
                    class="mt-3 inline-flex w-full justify-center rounded-full border border-ink/20 px-5 py-2.5 text-sm font-medium transition-colors hover:border-ink/50 hover:bg-ink/5"
                >
                    Enviar un mail
                </a>
            </div>

            <dl class="mt-6 space-y-3 text-sm">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <dt class="text-ink-muted">Tipo</dt>
                    <dd>{{ $property->propertyType?->name }}</dd>
                </div>

                @if ($property->operationType)
                    <div class="flex items-center justify-between border-b border-line pb-3">
                        <dt class="text-ink-muted">Operación</dt>
                        <dd>{{ $property->operationType->name }}</dd>
                    </div>
                @endif

                <div class="flex items-center justify-between border-b border-line pb-3">
                    <dt class="text-ink-muted">Dirección</dt>
                    <dd class="text-right">{{ $property->address }}</dd>
                </div>
            </dl>
        </aside>
    </section>
@endsection
