<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content>
    <meta name="keywords" content>

    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/logo/favicon.png') }}">

    <!-- Main CSS -->
    <link rel="stylesheet" href="{{ asset('admin/css/main.css') }}">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{ asset('admin/css/bootstrap.min.css') }}">
    <!-- Fontawesome CSS -->
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fontawesome-all.min.css') }}">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('admin/style.css') }}">

    <link rel="stylesheet" href="{{ asset('persian-date-picker/css/persian-datepicker.css') }}">
    <style>
        select {
            direction: rtl;
            text-align: right;

            padding: 0.5rem 2.5rem 0.5rem 0.75rem;

            -webkit-appearance: menulist;
            appearance: menulist;
        }
    </style>
    <livewire:styles/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title')</title>
</head>
<body class="home-2" dir="rtl">

<!-- Preloader Start Here -->
{{--<div id="preloader"></div>--}}
<!-- Preloader End Here -->

<!-- Sidebar Area End Here -->
<div class="dashboard-content-one m-5">
    @if (isset($slot) && trim($slot->toHtml()) !== '')
        {{ $slot }}
    @else
        @yield('content')
    @endif
</div>
</div>
<!-- Page Area End Here -->
</div>


<!-- Plugins js -->
@stack('scripts')
<!-- Bootstrap js -->
<script src="{{ asset('admin/js/bootstrap.min.js') }}"></script>
<!-- Custom Js -->
<script src="{{ asset('admin/js/main.js') }}"></script>
<!-- Modernize js -->
<script src="{{ asset('admin/js/modernizr-3.6.0.min.js') }}"></script>
<!-- jquery-->
<script src="{{ asset('admin/js/jquery-3.6.0.min.js') }}"></script>

<script src="{{ asset('persian-date-picker/js/persian-datepicker.min.js') }}"></script>
<!-- CKEditor -->
<script src="{{ asset('ckeditor/js/ckeditor.js') }}"></script>
<script src="{{ asset('ckeditor/js/fa.js') }}"></script>
<!-- Font Awesome برای آیکون‌ها -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<livewire:scripts/>

</body>
</html>
