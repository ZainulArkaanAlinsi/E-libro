<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Syles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])



    <!-- toastify-js-->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">

    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title')</title>
</head>

<body>
    @include('layout.navbar')
    @yield('content')




    <!-- Scripts toastify js -->
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    @if (session('error'))
        <script>
            Toastify({
                text: @json(session('error')),
                duration: 4000,
                close: true,
                gravity: "top",
                position: "right",
                style: { background: "linear-gradient(to right, #EF4444, #F59E0B)", borderRadius: "12px" },
            }).showToast();
        </script>
    @endif
    @yield('js')

</body>


</html>
