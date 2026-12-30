@extends('layouts.app')

@section('content')
    <style>
    </style>
    <div class="min-vh-100 d-flex align-items-center position-relative overflow-hidden"
        style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);">

        <div class="position-absolute top-0 start-0 w-100 h-100" style="z-index: 1; opacity: 0.85;">
            <svg width="100%" height="100%" viewBox="0 0 1440 320" preserveAspectRatio="none"
                style="position: absolute; bottom: 0;">

                <!-- Riskon Amber Wave Layer 1 -->
                <path fill="#F59E0B" fill-opacity="0.75"
                    d="M0,192L48,197.3C96,203,192,213,288,213.3C384,213,480,203,576,186.7C672,171,768,149,864,154.7C960,160,1056,192,1152,197.3C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z">
                </path>

                <!-- Riskon Amber Wave Layer 2 (deeper amber shade) -->
                <path fill="#D97706" fill-opacity="0.65"
                    d="M0,256L48,240C96,224,192,192,288,186.7C384,181,480,203,576,213.3C672,224,768,224,864,202.7C960,181,1056,139,1152,122.7C1248,107,1344,117,1392,122.7L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z">
                </path>
            </svg>
        </div>

        <div class="container position-relative" style="z-index: 2;">
            <div class="row justify-content-center">
                <div class="col-12 d-flex justify-content-center">
                    <div class="card login-card border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="card-body p-4 p-sm-4 p-md-4 py-md-4">

                            <!-- Header -->
                            <div class="text-center">
                                <img src="{{ (config('app.public_path') ? '/' . trim(config('app.public_path'), '/') : '') . '/logo/riskon_logo.png' }}"
                                    alt="Riskon Insurance" class="mb-2 mb-md-3 logo-img" style="height: 105px; width: 105px; object-fit: contain;"
                                    onerror="this.onerror=null; this.style.display='none';">
                                <p class="text-muted mb-0 small-desc">Welcome to Riskon Insurance CRM. Manage clients,
                                    policies, and renewals with ease.</p>
                            </div>

                            <div class="my-2 my-md-2">
                                <div class="d-flex align-items-center gap-2">
                                    <hr class="flex-grow-1 border-1 border-secondary">
                                    <span class="login-title px-1" style="color: #D97706">Login</span>
                                    <hr class="flex-grow-1 border-1 border-secondary">
                                </div>
                            </div>

                            <form id="loginForm" novalidate method="POST" action="{{ route('login.post') }}">
                                @csrf
                                <div id="loginAlert" class="alert alert-danger d-none" role="alert"></div>

                                <!-- Email or Mobile Number -->
                                <div class="mb-3 mb-md-3">
                                    <label for="email" class="form-label fw-medium ps-2">Email or Mobile Number</label>
                                    <input id="email" type="text" class="form-control form-control-lg" name="email"
                                        placeholder="Enter email or mobile number" required autofocus>
                                </div>

                                <!-- Password -->
                                <div class="mb-3 mb-md-3">
                                    <label for="password" class="form-label fw-medium ps-2">Password</label>
                                    <div class="position-relative">
                                        <input id="password" type="password" class="form-control form-control-lg pe-5"
                                            name="password" placeholder="Enter password" required>
                                        <button
                                            class="btn border-0 position-absolute end-0 top-50 translate-middle-y text-muted"
                                            type="button" id="togglePassword" style="background: transparent;">
                                            <svg id="icon-eye-slash" xmlns="http://www.w3.org/2000/svg" width="20"
                                                height="20" fill="currentColor" class="bi bi-eye-slash d-none"
                                                viewBox="0 0 16 16">
                                                <path
                                                    d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z" />
                                                <path
                                                    d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829" />
                                                <path
                                                    d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z" />
                                            </svg>
                                            <svg id="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20"
                                                height="20" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16">
                                                <path
                                                    d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z" />
                                                <path
                                                    d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Login Button -->
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-lg fw-semibold text-white"
                                        style="background: linear-gradient(135deg, #F59E0B, #D97706); border: none; box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35);">
                                        Sign In
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .card {
            border-radius: 20px !important;
        }

        .login-card {
            width: 100%;
            max-width: 450px;
            background: #ffffff !important;
            color: #1e293b !important;
        }

        .login-card .form-control {
            background-color: #ffffff !important;
            color: #1e293b !important;
            border: 2px solid #e2e8f0 !important;
        }

        .login-card .form-label {
            color: #1e293b !important;
        }

        .login-card .small-desc,
        .login-card .text-muted {
            color: #64748b !important;
        }

        .login-card .login-title {
            color: #D97706 !important;
        }

        .form-control {
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            padding: 10px 14px;
        }

        @media (min-width: 768px) {
            .form-control {
                padding: 10px 18px;
            }
        }

        .form-control:focus {
            border-color: #F59E0B;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2);
        }

        .logo-img {
            max-height: 115px;
            height: 105px;
            width: auto;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(245, 158, 11, 0.2);
        }

        .small-desc {
            font-size: 0.85rem;
            line-height: 1.4;
        }

        .login-title {
            font-size: 1.25rem;
            font-weight: 500;
        }

        .login-footer {
            font-size: 0.75rem;
        }

        @media (min-width: 768px) {
            .logo-img {
                height: 110px;
                max-height: 120px;
            }

            .small-desc {
                font-size: 0.95rem;
            }

            .login-title {
                font-size: 1.75rem;
            }

            .login-footer {
                font-size: 0.875rem;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script
        src="{{ (config('app.public_path') ? '/' . trim(config('app.public_path'), '/') . '/assets/js/login.js' : '/assets/js/login.js') }}?v={{ filemtime(public_path('assets/js/login.js')) }}">
    </script>
    @if(session('subscription_expired_msg'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Plan Expired!',
                    text: @json(session('subscription_expired_msg')),
                    confirmButtonText: 'Contact Administrator',
                    confirmButtonColor: '#F59E0B'
                });
            }
        });
    </script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const iconEye = document.getElementById('icon-eye');
            const iconEyeSlash = document.getElementById('icon-eye-slash');

            if (togglePassword) {
                togglePassword.addEventListener('click', function(e) {
                    const password = document.getElementById('password');
                    if (password.getAttribute('type') === 'password') {
                        password.setAttribute('type', 'text');
                        iconEye.classList.add('d-none');
                        iconEyeSlash.classList.remove('d-none');
                    } else {
                        password.setAttribute('type', 'password');
                        iconEyeSlash.classList.add('d-none');
                        iconEye.classList.remove('d-none');
                    }
                });
            }
        });
    </script>
@endsection
