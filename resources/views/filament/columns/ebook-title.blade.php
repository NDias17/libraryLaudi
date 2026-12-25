@php
    /** @var \App\Models\Ebook $ebook */
    $cover = filled($ebook->cover_path)
        ? \Illuminate\Support\Facades\Storage::disk(\App\Models\Ebook::COVER_DISK)->url($ebook->cover_path)
        : null;
@endphp

<span class="laudi-ebook-cell">
    @if ($cover !== null)
        <img src="{{ $cover }}" alt="" class="laudi-ebook-cell-cover" />
    @else
        <span class="laudi-ebook-cell-cover laudi-ebook-cell-cover-placeholder" aria-hidden="true"></span>
    @endif
    <span class="laudi-ebook-cell-title">{{ $ebook->title }}</span>
</span>
