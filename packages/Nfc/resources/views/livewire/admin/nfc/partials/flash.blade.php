@if (session()->has('success'))
    <div class="kp-flash-item success mb-4" role="status">{{ session('success') }}</div>
@endif
@if (session()->has('error'))
    <div class="kp-flash-item error mb-4" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="kp-flash-item error mb-4" role="alert">
        <strong>لطفاً این موارد را اصلاح کنید:</strong>
        <ul class="mb-0 mt-1" style="padding-inline-start:1.1rem">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
