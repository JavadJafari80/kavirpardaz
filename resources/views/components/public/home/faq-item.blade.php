@props(['question', 'answer'])

<div class="kph-faq">
    <button type="button" class="kph-faq-q" aria-expanded="false">
        <span class="q-text"><span class="dot"></span>{{ $question }}</span>
        <i class="fas fa-chevron-down q-icon"></i>
    </button>
    <div class="kph-faq-a">
        <p class="kph-faq-a-inner">{{ $answer }}</p>
    </div>
</div>
