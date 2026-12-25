@php
    /** @var \App\Models\Ebook $ebook */
    $message = $ebook->publicationStatusMessage();
    $isPublished = $ebook->isPublished();
@endphp

<p class="laudi-publication-message {{ $isPublished ? 'laudi-publication-message-success' : '' }}">{{ $message }}</p>
