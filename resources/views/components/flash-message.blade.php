@props([
    'duration' => 3000, 
])

<div x-data="{ show: true }"
     x-init="setTimeout(() => show = false, {{ $duration }})"
     x-show="show"
     x-transition
     class="fixed top-5 right-5 z-50 space-y-2">

    @if (session()->has('success'))
        <div class="alert alert-success shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger shadow-sm">
            {{ session('error') }}
        </div>
    @endif

    @if (session()->has('warning'))
        <div class="alert alert-warning shadow-sm">
            {{ session('warning') }}
        </div>
    @endif

    @if (session()->has('info'))
        <div class="alert alert-info shadow-sm">
            {{ session('info') }}
        </div>
    @endif
</div>
