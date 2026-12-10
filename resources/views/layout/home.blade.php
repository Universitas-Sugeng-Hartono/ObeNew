<!DOCTYPE html>
<html dir="ltr" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Tell the browser to be responsive to screen width -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="icon" type="image/png" sizes="16x16" href="{{asset('dist/img/ushh.png') }}">
    <title>OBE Universitas Sugeng Hartono</title>
    <link href="{{asset('dist/css/style.min.css') }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .nav-item.dropdown > .dropdown-toggle {
            cursor: pointer;
        }
        .nav-item.dropdown > .dropdown-toggle > * {
            pointer-events: none;
        }
        .user-dd {
            z-index: 1050 !important;
        }
        #current-time {
            white-space: nowrap;
        }
        @media (min-width: 992px) {
            .topbar,
            .topbar .top-navbar {
                height: 80px;
                min-height: 80px;
            }
            .topbar .top-navbar .navbar-collapse {
                flex-wrap: nowrap;
            }
            .topbar .top-navbar .navbar-nav {
                align-items: center;
                flex-wrap: nowrap;
            }
            .topbar .top-navbar .nav-link {
                white-space: nowrap;
            }
            #languageSelect {
                min-width: 135px;
            }
        }
    </style>
    @stack('styles')
</head>

<body>
    @if(session('sync_login_info'))
    @php 
        $syncData = session('sync_login_info'); 
        $mkChanges = (int)($syncData['matkul_changes'] ?? 0);
        $mhsChanges = (int)($syncData['mhs_changes'] ?? 0);
        $totalChanges = $mkChanges + $mhsChanges;
    @endphp
    <!-- Pop-up Notifikasi Sinkronisasi SIAKAD Otomatis Khusus Akademik -->
    <div id="siakadSyncModal" class="modal fade show" tabindex="-1" role="dialog" style="display: block; background: rgba(15, 23, 42, 0.45); z-index: 99999;" aria-modal="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header border-0 pb-0 pt-4 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="p-2 rounded-circle mr-3 d-flex align-items-center justify-content-center" style="background: rgba(16, 185, 129, 0.15); width: 42px; height: 42px; min-width: 42px;">
                            <i data-feather="check-circle" class="text-success" style="width: 22px; height: 22px;"></i>
                        </div>
                        <div class="d-flex align-items-center">
                            @if($totalChanges > 0)
                                <span style="background-color: #10b981 !important; color: #ffffff !important; font-size: 13px; font-weight: 700; border-radius: 20px; padding: 5px 14px; letter-spacing: 0.5px; text-transform: uppercase; display: inline-flex; align-items: center; box-shadow: 0 2px 4px rgba(16,185,129,0.25);">Pembaruan SIAKAD Diterapkan</span>
                            @else
                                <span style="background-color: #059669 !important; color: #ffffff !important; font-size: 13px; font-weight: 700; border-radius: 20px; padding: 5px 14px; letter-spacing: 0.5px; text-transform: uppercase; display: inline-flex; align-items: center; box-shadow: 0 2px 4px rgba(5,150,105,0.25);">Data SIAKAD Sudah Mutakhir</span>
                            @endif
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light rounded-circle p-1" onclick="closeSyncModal()" style="width: 32px; height: 32px; line-height: 1;">
                        <span style="font-size: 18px; font-weight: bold; color: #64748b;">&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="text-muted small mb-3">
                        @if($totalChanges > 0)
                            Selamat datang! Sistem OBE mendeteksi dan telah menerapkan pembaruan data terbaru dari server SIAKAD:
                        @else
                            Selamat datang! Sistem telah memeriksa server SIAKAD, seluruh data di sistem OBE sudah mutakhir dan selaras:
                        @endif
                    </p>
                    <div class="row no-gutters mb-3" style="gap: 12px;">
                        <div class="col card p-3 mb-0" style="border-radius: 12px; background: #ffffff !important; border: 1.5px solid #cbd5e1 !important; box-shadow: 0 2px 4px rgba(0,0,0,0.04);">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-dark small font-weight-bold"><i data-feather="book" style="width: 15px; height: 15px; margin-right: 4px;" class="text-primary"></i> Mata Kuliah</span>
                                @if($mkChanges > 0)
                                    <span style="background-color: #1d4ed8 !important; color: #ffffff !important; font-weight: 700; font-size: 12.5px; border-radius: 6px; padding: 4px 10px; display: inline-block;">+{{ $mkChanges }} Update</span>
                                @else
                                    <span style="background-color: #475569 !important; color: #ffffff !important; font-weight: 700; font-size: 12px; border-radius: 6px; padding: 3px 8px; display: inline-block;">0 Update</span>
                                @endif
                            </div>
                            <small class="text-muted" style="font-size: 11px;">
                                @if($mkChanges > 0)
                                    {{ $syncData['matkul_created'] ?? 0 }} baru, {{ $syncData['matkul_updated'] ?? 0 }} diperbarui
                                @else
                                    Semua data mutakhir ({{ $syncData['matkul_total'] ?? 0 }} MK)
                                @endif
                            </small>
                        </div>
                        <div class="col card p-3 mb-0" style="border-radius: 12px; background: #ffffff !important; border: 1.5px solid #cbd5e1 !important; box-shadow: 0 2px 4px rgba(0,0,0,0.04);">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-dark small font-weight-bold"><i data-feather="users" style="width: 15px; height: 15px; margin-right: 4px;" class="text-info"></i> Mahasiswa</span>
                                @if($mhsChanges > 0)
                                    <span style="background-color: #0284c7 !important; color: #ffffff !important; font-weight: 700; font-size: 12.5px; border-radius: 6px; padding: 4px 10px; display: inline-block;">+{{ $mhsChanges }} Update</span>
                                @else
                                    <span style="background-color: #475569 !important; color: #ffffff !important; font-weight: 700; font-size: 12px; border-radius: 6px; padding: 3px 8px; display: inline-block;">0 Update</span>
                                @endif
                            </div>
                            <small class="text-muted" style="font-size: 11px;">
                                @if($mhsChanges > 0)
                                    {{ $syncData['mhs_created'] ?? 0 }} baru, {{ $syncData['mhs_updated'] ?? 0 }} diperbarui
                                @else
                                    Semua data mutakhir ({{ $syncData['mhs_total'] ?? 0 }} Mhs)
                                @endif
                            </small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 12px; background: #f1f5f9; padding: 9px 14px; border-radius: 8px; border: 1px solid #cbd5e1;">
                        <span class="text-dark font-weight-medium"><i data-feather="clock" style="width: 14px; height: 14px; margin-right: 4px;" class="text-secondary"></i> Waktu Pemeriksaan:</span>
                        <span class="font-weight-bold" style="color: #0f172a !important; font-size: 13px;">{{ $syncData['timestamp'] ?? now('Asia/Jakarta')->format('H:i') . ' WIB' }}</span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4 d-flex justify-content-between align-items-center">
                    <small class="text-muted" style="font-size: 11px;">
                        <i data-feather="info" style="width: 12px; height: 12px; margin-right: 2px;"></i> Dapat sinkron ulang via tombol di menu MK & Mahasiswa
                    </small>
                    <button type="button" class="btn btn-primary px-4 btn-sm font-weight-bold shadow-sm" onclick="closeSyncModal()" style="border-radius: 8px;">
                        OK, Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
        function closeSyncModal() {
            var modal = document.getElementById('siakadSyncModal');
            if (modal) {
                modal.style.transition = 'opacity 0.25s ease';
                modal.style.opacity = '0';
                setTimeout(function() {
                    modal.remove();
                }, 250);
            }
        }
        // Auto-close setelah 8 detik jika pengguna tidak menekan tombol
        setTimeout(function() {
            closeSyncModal();
        }, 8000);
    </script>
    @endif
    <div class="preloader">
        <div class="lds-ripple">
            <div class="lds-pos"></div>
            <div class="lds-pos"></div>
        </div>
    </div>
    <div id="main-wrapper" data-theme="light" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
        data-sidebar-position="fixed" data-header-position="fixed" data-boxed-layout="full">
        <header class="topbar" data-navbarbg="skin6">
            <nav class="navbar top-navbar navbar-expand-lg">
                <div class="navbar-header" data-logobg="skin6">
                    <a class="nav-toggler waves-effect waves-light d-block d-lg-none" href="javascript:void(0)"><i
                            class="ti-menu ti-close"></i></a>
                    <div class="navbar-brand">
                        <a href="">
                            <img src="{{asset('img/itsk.png') }}" alt="" class="img-fluid">
                        </a>
                    </div>
                    <a class="topbartoggler d-block d-lg-none waves-effect waves-light" href="javascript:void(0)"
                        data-toggle="collapse" data-bs-toggle="collapse" data-target="#navbarSupportedContent" data-bs-target="#navbarSupportedContent"
                        aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation"><i
                            class="ti-more"></i></a>
                </div>
                <div class="navbar-collapse collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav float-left me-auto ms-3 ps-1">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle pl-md-3 position-relative" href="javascript:void(0)"
                                id="bell" role="button" data-toggle="dropdown" data-bs-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <span><i data-feather="bell" class="svg-icon"></i></span>
                                <span class="badge text-bg-primary notify-no rounded-circle"></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-left mailbox animated bounceInDown">
                                <ul class="list-style-none">
                                    <li>
                                        <div class="message-center notifications position-relative">
                                        </div>
                                    </li>
                                    <li>
                                    </li>
                                </ul>
                            </div>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                onclick="toggleFullScreen()" title="Full Screen">
                                <i data-feather="maximize" class="svg-icon"></i>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Mode Night">
                                <i data-feather="moon" class="svg-icon"></i>
                            </a>
                        </li>
                        <li class="nav-item d-none d-md-block">
                            <a class="nav-link" href="javascript:void(0)">
                                <div class="customize-input">
                                    <span id="current-time"></span>
                                </div>
                            </a>
                        </li>
                        <li class="nav-item d-none d-md-block ms-2">
                            <a class="nav-link" href="{{ route('settings.index') }}" title="Pengaturan Tahun Akademik & Semester Aktif">
                                <div class="badge badge-info px-3 py-2 font-weight-bold shadow-sm" style="background-color: #0288d1 !important; color: #ffffff !important; font-size: 12px; border-radius: 20px; cursor: pointer;">
                                    <i class="fas fa-calendar-alt mr-1"></i> TA: {{ $aktifTahunAjaranGlobal ?? '2025/2026' }} (Sem. {{ $aktifSemesterGlobal ?? 'Ganjil' }})
                                </div>
                            </a>
                        </li>
                        <li class="nav-item d-none d-md-block">
                            <a class="nav-link" href="javascript:void(0)">
                                <div class="customize-input">
                                    <select id="languageSelect"
                                        class="custom-select form-control bg-white custom-radius custom-shadow border-0">
                                        <option value="ind" selected>🇮🇩 INDONESIA</option>
                                        <option value="eng">🇺🇸 ENGLISH</option>
                                    </select>
                                </div>
                            </a>
                        </li>
                    </ul>
                    <ul class="navbar-nav float-end">
                        <li class="nav-item d-none d-md-block">
                            <a class="nav-link" href="javascript:void(0)">
                                <form>
                                    <div class="customize-input">
                                        <input class="form-control custom-shadow custom-radius border-0 bg-white"
                                            type="search" placeholder="Search" aria-label="Search">
                                        <i class="form-control-icon" data-feather="search"></i>
                                    </div>
                                </form>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="javascript:void(0)" id="userDropdown" data-toggle="dropdown" data-bs-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <img src="{{asset('assets/images/users/1.jpg') }}" alt="user" class="rounded-circle"
                                    width="40">
                                <span class="ms-2 d-none d-lg-inline-block"><span>Hello,</span> <span
                                        class="text-dark">{{ session('siakad_user_name', 'Pengguna') }}</span> <i
                                        data-feather="chevron-down" class="svg-icon"></i></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end dropdown-menu-right user-dd animated flipInY" aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="/viewuser"><i data-feather="user"
                                        class="svg-icon me-2 ms-1"></i>
                                    My Profile</a>
                                <!--<a class="dropdown-item" href="javascript:void(0)"><i data-feather="settings"-->
                                <!--        class="svg-icon me-2 ms-1"></i>-->
                                <!--    Account Setting</a>-->
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="/logout"><i data-feather="power"
                                        class="svg-icon me-2 ms-1"></i>
                                    Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>

        <aside class="left-sidebar" data-sidebarbg="skin6">
            <!-- Sidebar scroll-->
            <div class="scroll-sidebar" data-sidebarbg="skin6">
                <!-- Sidebar navigation-->
                @include('layout.sidebar')
            </div>
            <!-- End Sidebar scroll-->
        </aside>
        <div class="page-wrapper">
            @yield('inti')
            <footer class="footer text-center text-muted">
                All Rights Reserved 2026. Designed and Developed by <a href="https://sugenghartono.ac.id/">Universitas
                    Sugeng Hartono</a>.
            </footer>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/feather-icons@4.28.0/dist/feather.min.js"></script>
    <script>
    // Initialize Feather icons
    feather.replace(); // This replaces the data-feather="maximize" with the SVG icon

    // Function to toggle full screen
    function toggleFullScreen() {
        // Check if the browser supports full screen
        if (!document.fullscreenElement && // Check if we're not in fullscreen
            !document.mozFullScreenElement && !document.webkitFullscreenElement && !document.msFullscreenElement) {

            // Request full screen for the document body
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.mozRequestFullScreen) { // Firefox
                document.documentElement.mozRequestFullScreen();
            } else if (document.documentElement.webkitRequestFullscreen) { // Chrome, Safari and Opera
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) { // IE/Edge
                document.documentElement.msRequestFullscreen();
            }
        } else {
            // Exit full screen if we're already in full screen
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.mozCancelFullScreen) { // Firefox
                document.mozCancelFullScreen();
            } else if (document.webkitExitFullscreen) { // Chrome, Safari and Opera
                document.webkitExitFullscreen();
            } else if (document.msExitFullscreen) { // IE/Edge
                document.msExitFullscreen();
            }
        }
    }
    </script>
    <!-- <script src="{{asset('assets/libs/jquery/dist/jquery.min.js') }}"></script> -->
    <script src="{{asset('assets/libs/popper.js/dist/umd/popper.min.js') }}"></script>
    <!-- apps -->
    <!-- apps -->
    <script src="{{asset('dist/js/app-style-switcher.js') }}"></script>
    <script src="{{asset('dist/js/feather.min.js') }}"></script>
    <script src="{{asset('assets/libs/perfect-scrollbar/dist/perfect-scrollbar.jquery.min.js') }}"></script>
    <script src="{{asset('dist/js/sidebarmenu.js') }}"></script>
    <!--Custom JavaScript -->
    <script src="{{asset('dist/js/custom.min.js') }}"></script>
    <script>
    function formatDateToWIB(date) {
        const options = {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour12: false
        };
        return date.toLocaleString('id-ID', options);
    }

    setInterval(function() {
        const currentTime = new Date();
        document.getElementById("current-time").textContent = formatDateToWIB(currentTime);
    }, 1000);
    </script>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const languageSelect = document.getElementById("languageSelect");

        function translatePage(language) {
            if (language === 'en') {
                const currentUrl = window.location.href;
                const googleTranslateUrl =
                    `https://translate.google.com/translate?sl=id&tl=en&u=${encodeURIComponent(currentUrl)}`;
                window.location.href = googleTranslateUrl;
            } else {
                window.location.reload();
            }
        }

        languageSelect.addEventListener("change", function() {
            const selectedLanguage = languageSelect.value;
            translatePage(selectedLanguage);
        });
    });

    // Universal Modal Close Handler (Fix for all X and Tutup/Close buttons across modals)
    $(document).on('click', '[data-dismiss="modal"], [data-bs-dismiss="modal"], .close, .btn-close', function(e) {
        e.preventDefault();
        const $modal = $(this).closest('.modal');
        if ($modal.length) {
            $modal.modal('hide');
            if (typeof bootstrap !== 'undefined' && bootstrap && bootstrap.Modal) {
                try {
                    const modalEl = $modal[0];
                    const inst = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
                    if (inst) inst.hide();
                } catch(err) {}
            }
        }
    });

    // Universal Dropdown Toggle Handler (Guarantees User Profile & Navbar Dropdowns always toggle reliably)
    $(document).on('click', '.nav-item.dropdown > .dropdown-toggle', function(e) {
        e.preventDefault();
        var $toggle = $(this);
        var $parent = $toggle.closest('.dropdown');
        var $menu = $parent.children('.dropdown-menu');
        var wasOpen = $parent.hasClass('show') || $menu.hasClass('show');

        // Check if Bootstrap handled the toggle; if not handled within 15ms, toggle manually
        setTimeout(function() {
            var isOpen = $parent.hasClass('show') || $menu.hasClass('show');
            if (isOpen === wasOpen) {
                if (wasOpen) {
                    $parent.removeClass('show');
                    $menu.removeClass('show');
                    $toggle.attr('aria-expanded', 'false');
                } else {
                    $('.nav-item.dropdown.show').removeClass('show');
                    $('.dropdown-menu.show').removeClass('show');
                    $('.dropdown-toggle[aria-expanded="true"]').attr('aria-expanded', 'false');

                    $parent.addClass('show');
                    $menu.addClass('show');
                    $toggle.attr('aria-expanded', 'true');
                }
            }
        }, 15);
    });

    // Close any open dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.nav-item.dropdown').length) {
            $('.nav-item.dropdown.show').removeClass('show');
            $('.dropdown-menu.show').removeClass('show');
            $('.nav-item.dropdown > .dropdown-toggle').attr('aria-expanded', 'false');
        }
    });
    </script>

    @stack('scripts')
</body>

</html>