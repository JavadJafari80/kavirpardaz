@if (session()->has('success'))
    <div class="kp-flash-item success mb-4" role="status">{{ session('success') }}</div>
@endif
@if (session()->has('error'))
    <div class="kp-flash-item error mb-4" role="alert">{{ session('error') }}</div>
@endif
