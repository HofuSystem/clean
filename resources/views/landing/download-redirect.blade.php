<!DOCTYPE html>
<html>
<head>
    @include('layouts.partials.gtm')
    <title>Redirecting to Store...</title>

    <meta http-equiv="refresh" content="1;url={{ $destination }}">
</head>
<body style="background:#f0f9ff; display:flex; justify-content:center; align-items:center; height:100vh; flex-direction:column; font-family:sans-serif;">
    @include('layouts.partials.gtm-noscript')
    <div style="width:50px; height:50px; border:5px solid #0ea5e9; border-top:5px solid transparent; border-radius:50%; animation:spin 1s linear infinite;"></div>
    <p style="margin-top:20px; color:#555;">جاري تحويلك للمتجر...</p>
    <style>@keyframes spin {0% {transform:rotate(0deg);} 100% {transform:rotate(360deg);}}</style>
    <script>
        setTimeout(function(){ window.location.href = "{{ $destination }}"; }, 1000);
    </script>
</body>
</html>
