<section id="ulasan" class="mt-20 scroll-mt-24" aria-labelledby="reviews-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Kata pembaca</p>
            <h2 id="reviews-title" class="mt-1 font-serif text-2xl font-semibold tracking-tight">Ulasan</h2>
        </div>
        @if ($book->rating_count)
            <div class="flex items-center gap-3">
                <span class="font-serif text-4xl font-semibold">{{ number_format($book->rating_avg, 1, ',', '') }}</span>
                <span class="text-sm text-ink-2"><x-stars :rating="$book->rating_avg" /><span class="mt-1 block">{{ $book->rating_count }} ulasan</span></span>
            </div>
        @endif
    </div>

    <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_360px]">
        <div>
            @forelse ($reviews as $review)
                <article class="border-b border-line py-5 first:pt-0">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-medium">{{ \Illuminate\Support\Str::words($review->user->name, 2, '') }}</span>
                        <x-stars :rating="$review->rating" size="h-3.5 w-3.5" />
                        <span class="text-xs text-ink-3">{{ $review->created_at->libraryTime()->translatedFormat('d M Y') }}</span>
                    </div>
                    @if ($review->body)
                        <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed text-ink">{{ $review->body }}</p>
                    @endif
                </article>
            @empty
                <p class="text-sm text-ink-2">Belum ada ulasan untuk buku ini.</p>
            @endforelse
        </div>

        <aside class="h-fit rounded-xl border border-line bg-surface p-5">
            @auth
                @if ($canReview)
                    <h3 class="font-serif text-lg font-semibold">{{ $myReview ? 'Ulasanmu' : 'Tulis ulasan' }}</h3>
                    <form action="{{ route('review.store', $book) }}" method="POST" class="mt-4 space-y-4">@csrf
                        <fieldset>
                            <legend class="text-sm font-medium">Rating</legend>
                            <div class="mt-2 flex gap-2">
                                @for ($i = 1; $i <= 5; $i++)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="rating" value="{{ $i }}" class="peer sr-only" @checked(old('rating', $myReview?->rating) == $i) required>
                                        <span class="inline-flex h-10 min-w-10 items-center justify-center gap-1 rounded-lg border border-line px-2 text-sm peer-checked:border-forest peer-checked:bg-forest-50 peer-checked:font-semibold peer-focus-visible:ring-2 peer-focus-visible:ring-forest">
                                            {{ $i }} <x-icon name="star" class="h-3.5 w-3.5 fill-accent text-accent" />
                                        </span>
                                    </label>
                                @endfor
                            </div>
                            @error('rating')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </fieldset>
                        <div>
                            <label for="review-body" class="text-sm font-medium">Ulasan <span class="font-normal text-ink-2">(opsional)</span></label>
                            <textarea id="review-body" name="body" rows="4" maxlength="2000" class="input mt-2 h-auto py-2">{{ old('body', $myReview?->body) }}</textarea>
                            @error('body')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <button class="btn-primary w-full">{{ $myReview ? 'Perbarui ulasan' : 'Kirim ulasan' }}</button>
                    </form>
                    @if ($myReview)
                        @if ($myReview->is_hidden)
                            <p class="mt-3 text-xs text-ink-2">Ulasanmu disembunyikan pustakawan dan tidak tampil untuk pembaca lain.</p>
                        @endif
                        <form action="{{ route('review.destroy', $myReview) }}" method="POST" class="mt-3">@csrf @method('DELETE')
                            <button class="text-sm text-ink-2 underline hover:text-ink" data-confirm="Hapus ulasanmu?">Hapus ulasan</button>
                        </form>
                    @endif
                @elseif (auth()->user()->isAdmin())
                    <p class="text-sm text-ink-2">Moderasi ulasan ada di <a href="{{ route('admin.reviews') }}" class="underline">halaman admin</a>.</p>
                @else
                    <p class="text-sm text-ink-2">Kamu bisa mengulas buku ini setelah meminjam atau membacanya.</p>
                @endif
            @else
                <p class="text-sm text-ink-2"><a href="{{ route('sign-in-form') }}" class="font-medium text-ink underline">Masuk</a> untuk menulis ulasan buku yang pernah kamu pinjam atau baca.</p>
            @endauth
        </aside>
    </div>
</section>
