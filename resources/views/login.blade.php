<!DOCTYPE html>
<html dir="ltr" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Tell the browser to be responsive to screen width -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" type="image/png" sizes="16x16" href="{{asset('dist/img/ushh.png') }}">
    <title>OBE Universitas Sugeng Hartono</title>
    <link href="{{asset('dist/css/style.min.css') }}" rel="stylesheet">
    <style>
        .auth-box {
            background-color: #fff;
            box-shadow: 0px 8px 20px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            overflow: hidden;
        }

        .form-control {
            border: 1px solid #ddd;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #17365D;
            box-shadow: 0 0 5px rgba(23, 54, 93, 0.5);
        }

        .btn-primary {
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #145391;
            box-shadow: 0 4px 10px rgba(20, 83, 145, 0.4);
        }

        .auth-wrapper {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .text-primary {
            color: #17365D !important;
            text-decoration: none;
        }

        .text-primary:hover {
            text-decoration: underline;
            color: #145391 !important;
        }
    </style>
    <style>
        .modal.fade.show {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1050 !important;
            /* Pastikan modal di atas konten lain */
        }

        .modal-backdrop {
            z-index: 1040 !important;
            /* Agar backdrop tidak menutupi modal */
        }
    </style>
</head>

<body>
    <div class="main-wrapper">
        <div class="preloader">
            <div class="lds-ripple">
                <div class="lds-pos"></div>
                <div class="lds-pos"></div>
            </div>
        </div>
        @if(session('error'))
        <div class="position-fixed p-3" style="top: 10%; left: 50%; transform: translateX(-50%); z-index: 1050;">
            <div id="errorToast" class="toast align-items-center text-white bg-danger border-0 show" role="alert"
                aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <strong>Error!</strong> {{ session('error') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                        aria-label="Close"></button>
                </div>
            </div>
        </div>
        @endif
        <!-- Modal -->
        <!-- <div class="modal fade" id="infoModal" tabindex="-1" aria-labelledby="infoModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="infoModalLabel">Informasi Akun</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <ul>
                            <li><strong>NIM:</strong> 62XXXXXX (dimulai dengan 62, tanpa angka 0 di awal)</li>
                            <li><strong>Password:</strong> Menggunakan nama depan dalam format
                                <strong>UPPERCASE</strong>.</li><br>
                            <p style="color:blue; font-size:15px;">Jika tidak bisa menggunakan huruf besar, gunakan
                                kalimat dengan huruf kapital di awal dan huruf kecil di sisa kata.</p>
                        </ul>
                    </div>
                </div>
            </div>
        </div> -->
        <div class="auth-wrapper d-flex no-block justify-content-center align-items-center position-relative"
            style="background:url(../assets/images/big/auth-bg.jpg) no-repeat center center; background-size: cover;">
            <div class="auth-box row text-center shadow-lg"
                style="border-radius: 15px; overflow: hidden; width: 400px;">
                <div class="col-lg-12 col-md-7 bg-white p-4">
                    <div class="p-3">
                        <img src="{{asset('img/itsk.png') }}" alt="wrapkit" style="width: 80%; margin-bottom: 20px;">
                        <h2 class="mt-3 text-center" style="font-weight: 700; color: #17365D;">MATRIX OBE USH</h2>
                        <p style="font-size: 1rem; color: #555;">SSO Account (SIAKAD)</p>
                        <form action="/login" method="POST" class="mt-4">
                            @csrf
                            <div class="form-group mb-3">
                                <input type="text" name="email" class="form-control text-primary"
                                    placeholder="Email/Username" required
                                    style="border-radius: 30px; height: 45px; font-size: 14px;">
                            </div>
                            <div class="form-group mb-3">
                                <input type="password" name="password" class="form-control text-primary"
                                    placeholder="Password" required
                                    style="border-radius: 30px; height: 45px; font-size: 14px;">
                            </div>
                            @if ($errors->has('email'))
                            <div class="text-danger text-left" style="font-size: 14px;">{{ $errors->first('email') }}
                            </div>
                            @endif
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <a href="#" class="text-primary" style="font-size: 14px;" data-bs-toggle="modal"
                                    data-bs-target="#infoModal">Informasi Akun?</a>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block mt-3"
                                style="border-radius: 30px; height: 45px; background-color: #17365D; font-size: 16px;">
                                Login
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        $(".preloader ").fadeOut();
    </script>
    <script src="{{asset('assets/libs/jquery/dist/jquery.min.js') }}"></script>
    <script src="{{asset('assets/libs/popper.js/dist/umd/popper.min.js') }}"></script>
    <script src="{{asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <!-- apps -->
    <!-- apps -->
    <script src="{{asset('dist/js/app-style-switcher.js') }}"></script>
    <script src="{{asset('dist/js/feather.min.js') }}"></script>
    <script src="{{asset('assets/libs/perfect-scrollbar/dist/perfect-scrollbar.jquery.min.js') }}"></script>
    <script src="{{asset('dist/js/sidebarmenu.js') }}"></script>
    <!--Custom JavaScript -->
    <script src="{{asset('dist/js/custom.min.js') }}"></script>
    <!-- Bootstrap JS (termasuk Popper.js) -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script>
        document.getElementById("togglePassword").addEventListener("click", function() {
            let passwordField = document.getElementById("password");
            let icon = this;

            if (passwordField.type === "password") {
                passwordField.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var toastEl = document.getElementById("errorToast");
            if (toastEl) {
                var toast = new bootstrap.Toast(toastEl);
                toast.show();
            }
        });
    </script>
</body>

</html>