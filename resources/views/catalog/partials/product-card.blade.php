{{-- Kartu produk publik (design system: card-interactive).
     Parameter: $product (App\Models\Product), $showFeaturedBadge (bool, opsional). --}}
<a href="{{ route('catalog.show', $product->slug) }}"
   class="group bg-light-surface-container-low border border-light-outline-variant rounded-lg overflow-hidden shadow-sm hover:shadow-md transition-shadow duration-state-change flex flex-col h-full">

    <div class="aspect-[4/3] w-full bg-light-surface-container overflow-hidden">
        @if($product->image)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-surface-enter">
        @else
            <div class="w-full h-full flex items-center justify-center text-light-on-surface-variant">
                <span class="material-symbols-outlined text-headline-lg" aria-hidden="true">image</span>
            </div>
        @endif
    </div>

    <div class="p-5 flex flex-col gap-2.5 flex-1">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
                {{ $product->category->name ?? 'Kategori' }}
            </span>
            @if(!empty($showFeaturedBadge) && $product->featured)
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-accent-container text-on-accent-container font-label text-label-sm">
                    Unggulan
                </span>
            @endif
        </div>

        <h3 class="font-headline text-title-lg text-light-on-surface group-hover:text-light-primary transition-colors duration-state-change">
            {{ $product->name }}
        </h3>

        <p class="font-body text-body-md text-light-on-surface-variant">
            {{ $product->businessGroup->name ?? 'Kelompok Usaha Desa' }}
        </p>

        <div class="mt-auto pt-2">
            @if((float) $product->price === 0.0)
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">
                    Gratis
                </span>
            @else
                <p class="font-body text-title-md text-light-primary tabular-nums">
                    Rp{{ number_format($product->price, 0, ',', '.') }}
                </p>
            @endif
        </div>
    </div>
</a>
