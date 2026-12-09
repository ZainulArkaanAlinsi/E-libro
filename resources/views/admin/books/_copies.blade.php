@php
    $copies = $book->copies()->orderBy('id')->get();
    $loans = \App\Models\Borrow::with('user:id,name')->where('book_id', $book->id)
        ->whereIn('status', ['pending', 'borrowed'])->whereNotNull('book_copy_id')->get()->keyBy('book_copy_id');
    $holds = \App\Models\Reservation::with('user:id,name')->where('book_id', $book->id)
        ->where('status', 'ready')->whereNotNull('book_copy_id')->get()->keyBy('book_copy_id');
@endphp
<section class="card mt-8 p-5" aria-labelledby="copies-title">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 id="copies-title" class="font-serif text-lg font-semibold">Eksemplar</h2>
            <p class="text-sm text-ink-2">{{ $book->availableCopiesCount() }} dari {{ $book->circulatingCopiesCount() }} eksemplar beredar tersedia untuk dipinjam.</p>
        </div>
        <form action="{{ route('admin.copies.store', $book) }}" method="POST" class="flex items-end gap-2">@csrf
            <div>
                <label for="copy-qty" class="text-sm font-medium">Tambah</label>
                <input id="copy-qty" type="number" name="quantity" min="1" max="50" value="1" class="input mt-1 h-10 min-h-0 w-20">
            </div>
            <button class="btn-secondary h-10 min-h-0"><x-icon name="plus" class="h-4 w-4" /> Eksemplar</button>
        </form>
    </div>
    @error('quantity')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror

    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-xs uppercase tracking-wide text-ink-2">
                <tr><th scope="col" class="py-2 pr-4">Kode</th><th scope="col" class="py-2 pr-4">Status</th><th scope="col" class="py-2"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($copies as $copy)
                    <tr>
                        <td class="py-2 pr-4 font-mono">{{ $copy->code }}</td>
                        <td class="py-2 pr-4">
                            @if ($copy->condition === 'lost')
                                <span class="text-red-700">Hilang</span>
                            @elseif ($copy->condition === 'withdrawn')
                                <span class="text-ink-2">Ditarik</span>
                            @elseif ($loan = $loans[$copy->id] ?? null)
                                {{ $loan->status === 'pending' ? 'Diajukan' : 'Dipinjam' }} · {{ $loan->user?->name }}
                            @elseif ($hold = $holds[$copy->id] ?? null)
                                Disimpan untuk {{ $hold->user?->name }}
                            @else
                                <span class="text-forest">Di rak</span>
                            @endif
                        </td>
                        <td class="py-2 text-right">
                            <form action="{{ route('admin.copies.update', $copy) }}" method="POST">@csrf @method('PATCH')
                                @if ($copy->isCirculating())
                                    @unless (isset($loans[$copy->id]) || isset($holds[$copy->id]))
                                        <input type="hidden" name="condition" value="withdrawn">
                                        <button class="text-xs text-ink-2 underline hover:text-ink" data-confirm="Tarik eksemplar {{ $copy->code }} dari sirkulasi?">Tarik</button>
                                    @endunless
                                @else
                                    <input type="hidden" name="condition" value="circulating">
                                    <button class="text-xs text-ink-2 underline hover:text-ink">{{ $copy->condition === 'lost' ? 'Ditemukan, kembalikan ke rak' : 'Kembalikan ke rak' }}</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
