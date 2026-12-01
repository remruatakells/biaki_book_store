@php($coverTone = ['teal', 'indigo', 'clay'][((int) $book->id) % 3])
<div class="book-cover-stage {{ ($compact ?? false) ? 'book-cover-stage--compact' : '' }} {{ ($large ?? false) ? 'book-cover-stage--detail' : '' }} {{ ($openable ?? false) ? 'book-cover-stage--interactive' : '' }}">
    <span class="absolute left-2 top-2 z-10 rounded-lg border border-slate-200/80 bg-white/95 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-600 shadow-sm">{{ $book->isPhysical() ? 'Physical book' : 'Digital PDF' }}</span>
    <div class="book-cover-position">
        @if($openable ?? false)
        <div class="book-open-scene" data-book-open-scene>
            <div class="book-open-summary" aria-hidden="true"><p class="text-[10px] font-bold uppercase tracking-[.16em] text-teal-700">About this book</p><p data-summary-content class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ $book->description ?: 'The publisher has not added a summary yet.' }}</p><div data-summary-navigation class="mt-auto hidden items-center justify-between gap-3 border-t border-slate-200 pt-2"><button type="button" data-summary-previous class="rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 disabled:opacity-40" aria-label="Previous summary page">← Back</button><span data-summary-page-count class="text-xs font-semibold text-slate-500" aria-live="polite"></span><button type="button" data-summary-next class="rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 disabled:opacity-40" aria-label="Next summary page">Next →</button></div></div>
            <button type="button" class="book-open-trigger" data-book-open-trigger aria-expanded="false" aria-label="Open book to read its summary">
        @endif
        <div class="book-cover-sleeve {{ $book->cover_path ? 'book-cover-sleeve--image' : '' }}">
            @if($book->cover_path)<img data-book-cover-image class="book-cover-image" src="{{ Storage::url($book->cover_path) }}" alt="Cover of {{ $book->title }}" loading="{{ ($large ?? false) ? 'eager' : 'lazy' }}" decoding="async">@endif
            <div data-book-cover-fallback class="book-cover-fallback book-cover-fallback--{{ $coverTone }}" @if($book->cover_path) hidden @endif aria-hidden="true">
                <span class="book-cover-imprint"><span>M</span>Biaki Book Store</span>
                <div class="book-cover-lettering"><span class="book-cover-rule"></span><p class="book-cover-name">{{ $book->title }}</p><p class="book-cover-author">{{ $book->author ?: 'Independent author' }}</p></div>
                <span class="book-cover-edition">{{ $book->isPhysical() ? 'Physical edition' : 'Digital edition' }}</span>
            </div>
        </div>
        @if($openable ?? false)
            <div class="book-cover-back" aria-hidden="true">
                @if($book->cover_path)
                    <img class="book-cover-back-image" src="{{ Storage::url($book->cover_path) }}" alt="">
                @else
                    <div class="book-cover-back-fallback book-cover-fallback--{{ $coverTone }}"><span class="book-cover-imprint"><span>M</span>Biaki Book Store</span><div class="book-cover-lettering"><span class="book-cover-rule"></span><p class="book-cover-name">{{ $book->title }}</p><p class="book-cover-author">{{ $book->author ?: 'Independent author' }}</p></div><span class="book-cover-edition">{{ $book->isPhysical() ? 'Physical edition' : 'Digital edition' }}</span></div>
                @endif
            </div>
            </button>
            <span class="book-open-hint" data-book-open-hint>Tap the cover to open</span>
        </div>
        @endif
    </div>
</div>
