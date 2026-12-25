@php
    /** @var int $rating */
    $rating = max(0, min(5, (int) $rating));
@endphp

<span class="laudi-stars" aria-label="{{ $rating }} de 5 estrelas">
    @for ($star = 1; $star <= 5; $star++)
        <span class="{{ $star <= $rating ? 'laudi-star-filled' : 'laudi-star-empty' }}" aria-hidden="true">{{ $star <= $rating ? '★' : '☆' }}</span>
    @endfor
</span>
