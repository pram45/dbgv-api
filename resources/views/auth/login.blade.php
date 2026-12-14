
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grid Voice | Login</title>

    <style>
        :root {
            --deep: #C2410C;
            --deeper: #9A3412;
            --orange: #FD7E14;
            --peach: #FFB070;
            --slate: #5B6B7F;
            --page: #F3F4F6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 92% 4%, rgba(253, 126, 20, 0.12), transparent 38%),
                radial-gradient(circle at 4% 96%, rgba(91, 107, 127, 0.13), transparent 38%),
                var(--page);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .bg {
            position: fixed;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }

        .bg svg {
            position: absolute;
            width: calc(var(--s) * 1px);
            height: calc(var(--s) * 1px);
            transform: rotate(var(--r));
            color: var(--deep);
            opacity: 0.18;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.6;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .bg svg.soft  { color: var(--orange); opacity: 0.26; }
        .bg svg.slate { color: var(--slate); opacity: 0.22; }
        .bg svg.stone { color: #94A3B8; opacity: 0.38; }

        .bg svg.plat { opacity: 0.12; }
        .bg svg.plat.soft { opacity: 0.18; }

        .bg svg.solid {
            fill: currentColor;
            fill-opacity: 0.14;
        }

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 450px;
            padding: 25px;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo img {
            width: 250px;
            max-width: 85%;
        }

        .login-box {
            background: #fff;
            padding: 30px 25px;
            border-radius: 14px;
            border-top: 4px solid var(--orange);
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .login-box h2 {
            text-align: center;
            font-size: 20px;
            font-weight: normal;
            color: #4b5563;
            margin-bottom: 30px;
        }

        .form-group {
            position: relative;
            margin-bottom: 20px;
        }

        .form-group > svg {
            position: absolute;
            top: 50%;
            left: 15px;
            width: 20px;
            height: 20px;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .form-group:focus-within > svg {
            color: var(--deep);
        }

        .form-group input {
            width: 100%;
            height: 49px;
            padding: 12px 16px 12px 46px;
            border: 1px solid #d9dee5;
            border-radius: 8px;
            font-size: 17px;
            outline: none;
        }

        .form-group input:focus {
            border-color: var(--orange);
            box-shadow: 0 0 0 3px rgba(253, 126, 20, 0.15);
        }

        /* Tombol mata password */
        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
            z-index: 2;
        }

        .toggle-password:hover {
            color: var(--deep);
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
        }

        .form-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 5px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #4b5563;
            font-size: 16px;
        }

        .remember input {
            width: 20px;
            height: 20px;
            accent-color: var(--deep);
        }

        .login-btn {
            background: var(--deep);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 13px 38px;
            font-size: 17px;
            cursor: pointer;
        }

        .login-btn:hover {
            background: var(--deeper);
        }

        .links {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .links a {
            color: var(--deep);
            font-size: 17px;
            text-decoration: underline;
        }

        .links a:hover {
            color: var(--deeper);
        }

        .error {
            color: #b91c1c;
            background: #fef2f2;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
        }

        .success {
            color: #166534;
            background: #f0fdf4;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .login-box {
                padding: 25px 20px;
            }

            .form-bottom {
                gap: 12px;
            }

            .login-btn {
                padding: 12px 25px;
            }

            .bg svg {
                width: calc(var(--s) * 0.6px);
                height: calc(var(--s) * 0.6px);
            }

            .bg svg.extra {
                display: none;
            }
        }
    </style>
</head>

<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <symbol id="i-instagram" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2586.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.0692-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.2453-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3614 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077"/></symbol>

        <symbol id="i-tiktok" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></symbol>

        <symbol id="i-youtube" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></symbol>

        <symbol id="i-threads" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M18.263 11.097c-.03-3.486-1.92-5.586-5.111-5.586-2.13 0-3.922.963-4.863 2.499l2.062 1.438c.535-.843 1.272-1.543 2.628-1.543 1.528 0 2.318.85 2.544 2.431a15 15 0 0 0-2.236-.173c-4.125 0-6.068 1.867-6.068 4.336s1.943 3.99 4.804 3.99c3.139 0 5.013-2.115 5.781-4.735.798.361 1.348 1.204 1.348 2.47 0 3.387-3.907 5.232-7.22 5.232-4.885 0-8.077-3.207-8.077-8.424 0-6.392 4.223-10.487 9.9-10.487 3.808 0 5.69 1.671 6.97 3.914l2.108-1.475C21.44 2.078 18.331 0 13.663 0 6.227 0 1.168 5.277 1.168 12.934c0 7 4.953 11.066 10.856 11.066 4.878 0 9.809-2.846 9.809-7.716 0-2.545-1.46-4.231-3.569-5.187m-6.33 4.855c-1.077 0-2.026-.512-2.026-1.453 0-1.483 1.822-1.934 3.606-1.934.678 0 1.34.045 1.927.173-.422 1.927-1.671 3.215-3.508 3.214Z"/></symbol>

        <symbol id="i-x" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z"/></symbol>

        <symbol id="i-chart" viewBox="0 0 24 24">
            <path d="M6 20V11M12 20V5M18 20v-6M3 20h18" vector-effect="non-scaling-stroke"/>
        </symbol>

        <symbol id="i-heart" viewBox="0 0 24 24">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" vector-effect="non-scaling-stroke"/>
        </symbol>

        <symbol id="i-comment" viewBox="0 0 24 24">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" vector-effect="non-scaling-stroke"/>
        </symbol>

        <symbol id="i-verified" viewBox="0 0 24 24">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" vector-effect="non-scaling-stroke"/>
            <path d="M22 4L12 14.01l-3-3" vector-effect="non-scaling-stroke"/>
        </symbol>

        <symbol id="i-send" viewBox="0 0 24 24">
            <path d="M22 2L11 13" vector-effect="non-scaling-stroke"/>
            <path d="M22 2l-7 20-4-9-9-4 20-7z" vector-effect="non-scaling-stroke"/>
        </symbol>
    </defs>
</svg>

<div class="bg" aria-hidden="true">

    <svg class="plat" style="top:6%; left:5%; --s:96; --r:-12deg"><use href="#i-instagram"/></svg>
    <svg class="plat" style="top:9%; right:7%; --s:80; --r:14deg"><use href="#i-tiktok"/></svg>
    <svg class="plat soft" style="top:42%; left:2%; --s:116; --r:8deg"><use href="#i-youtube"/></svg>
    <svg class="plat" style="top:54%; right:4%; --s:86; --r:-10deg"><use href="#i-threads"/></svg>
    <svg class="plat" style="bottom:8%; left:10%; --s:74; --r:12deg"><use href="#i-x"/></svg>
    <svg class="plat soft" style="bottom:6%; right:9%; --s:100; --r:10deg"><use href="#i-instagram"/></svg>

    <svg class="slate extra" style="top:25%; left:15%; --s:48; --r:-8deg"><use href="#i-chart"/></svg>
    <svg class="plat soft extra" style="top:27%; right:3%; --s:60; --r:-8deg"><use href="#i-x"/></svg>
    <svg class="stone solid extra" style="top:37%; right:14%; --s:54; --r:10deg"><use href="#i-comment"/></svg>
    <svg class="extra" style="top:63%; left:13%; --s:56; --r:-6deg"><use href="#i-verified"/></svg>
    <svg class="slate extra" style="bottom:24%; right:19%; --s:50; --r:8deg"><use href="#i-send"/></svg>
    <svg class="plat soft extra" style="bottom:27%; left:4%; --s:64; --r:-14deg"><use href="#i-tiktok"/></svg>
</div>

<div class="login-container">

    <div class="logo">
        <img src="{{ asset('assets/gridvoice/gridvoice-logo.png') }}" alt="Grid Voice Logo">
    </div>

    <div class="login-box">

        <h2>Sign in to start your session</h2>

        {{-- Pesan sukses registrasi --}}
        @if (session('success'))
            <div class="success">
                {{ session('success') }}
            </div>
        @endif

        {{-- Pesan error login --}}
        @if (session('error'))
            <div class="error" style="margin-bottom: 20px;">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div class="form-group">
                <input
                    type="text"
                    name="username"
                    placeholder="Username"
                    value="{{ old('username') }}"
                    autocomplete="username"
                    required
                >

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>
                </svg>
            </div>

            <div class="form-group">
                <input
                    type="password"
                    name="password"
                    id="loginPassword"
                    placeholder="Password"
                    autocomplete="current-password"
                    required
                >

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="11" width="16" height="9" rx="2"/>
                    <path d="M8 11V8a4 4 0 0 1 8 0v3"/>
                </svg>

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('loginPassword', this)"
                    aria-label="Tampilkan password"
                >
                    <svg id="eyeIcon" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>

            <div class="form-bottom">

                <label class="remember">
                    <input type="checkbox" name="remember" value="1">
                    Remember Me
                </label>

                <button type="submit" class="login-btn">
                    Sign In
                </button>

            </div>
        </form>

        <div class="links">

</div>

    </div>
</div>

<script>
    function togglePassword(inputId, button) {
        const input = document.getElementById(inputId);
        const isHidden = input.type === 'password';

        input.type = isHidden ? 'text' : 'password';

        button.setAttribute(
            'aria-label',
            isHidden ? 'Sembunyikan password' : 'Tampilkan password'
        );

        button.innerHTML = isHidden
            ? `<svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5
                c6.5 0 10 7 10 7a16.5 16.5 0 0 1-4 4.7"/>
                <path d="M6.2 6.2A16.5 16.5 0 0 0 2 12
                s3.5 7 10 7c1 0 2-.2 2.9-.5"/>
            </svg>`
            : `<svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>`;
    }
</script>

</body>
</html>
