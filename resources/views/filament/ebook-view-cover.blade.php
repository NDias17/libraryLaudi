@php
    /** @var \App\Models\Ebook $ebook */
    $cover = filled($ebook->cover_path)
        ? \Illuminate\Support\Facades\Storage::disk(\App\Models\Ebook::COVER_DISK)->url($ebook->cover_path)
        : null;
@endphp

<div class="laudi-ebook-view-cover">
    @if ($cover !== null)
        <img src="{{ $cover }}" alt="Capa de {{ $ebook->title }}" />
    @else
        <span class="laudi-ebook-view-cover-placeholder" aria-hidden="true"></span>
    @endif
</div>
