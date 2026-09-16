<nav class="sidebar-nav">
    <ul id="sidebarnav">
        <li class="sidebar-item"> <a class="sidebar-link sidebar-link" href="/home" aria-expanded="false"><i
                    data-feather="home" class="feather-icon"></i><span class="hide-menu">Dashboard</span></a></li>
        <li class="list-divider"></li>
        <li class="nav-small-cap"><span class="hide-menu">Paper</span></li>
        <li class="sidebar-item"> <a class="sidebar-link has-arrow" href="javascript:void(0)" aria-expanded="false"><i
                    data-feather="file-text" class="feather-icon"></i><span class="hide-menu">OBE</span></a>
            @php $menuNum = 1; @endphp
            <ul aria-expanded="false" class="collapse first-level base-level-line">
                <li class="sidebar-item"><a href="/pl" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. PL</span></a>
                </li>
                <li class="sidebar-item"><a href="/cpl" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. CPL</span></a>
                </li>
                <li class="sidebar-item"><a href="/cplpl" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. CPL PL Matrix</span></a>
                </li>
                @if(session('siakad_user_role') != 5)
                <li class="sidebar-item"><a href="/mkcpl" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. MK–CPL Matrix</span></a>
                </li>
                @endif
                <li class="sidebar-item"><a href="/cpmk" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. CPMK</span></a>
                </li>
                @if(session('siakad_user_role') != 5)
                <li class="sidebar-item"><a href="/cpmkcpl" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. CPL CPMK Matrix</span></a>
                </li>
                @endif

                <li class="sidebar-item"><a href="/matkul?mode=obe" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. {{ session('siakad_user_role') == 5 ? 'Mata Kuliah diampu' : 'Setting Parameter OBE Mata Kuliah' }}</span></a>
                </li>
                <li class="sidebar-item"><a href="/mkcpmk" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Setting CPMK Sub-CPMK</span></a>
                </li>
                @if(session('siakad_user_role') != 5)
                <li class="sidebar-item"><a href="/subcpmk" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Sub CPMK</span></a>
                </li>
                @endif
                <li class="sidebar-item"><a href="/nilai_assesment" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Nilai & Portofolio Mahasiswa</span></a>
                </li>
                <li class="sidebar-item"><a href="/nilai" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Nilai Akhir Kuliah</span></a>
                </li>
                <li class="sidebar-item"><a href="/statisik" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Analisis & Statistik</span></a>
                </li>
                @if(session('siakad_user_role') != 5)
                <li class="sidebar-item"><a href="/evaluasi-cpl" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Evaluasi CPL</span></a>
                </li>
                @endif
                @if(session('siakad_user_role') != 5)
                <li class="sidebar-item"><a href="/settings" class="sidebar-link"><span class="hide-menu">
                            {{ $menuNum++ }}. Setting OBE</span></a>
                </li>
                @endif
            </ul>
        </li>
        @if(session('siakad_user_role') != 5)
        <li class="nav-small-cap"><span class="hide-menu">Fakultas</span></li>
        <li class="sidebar-item"> <a class="sidebar-link has-arrow" href="javascript:void(0)" aria-expanded="false"><i
                    data-feather="user-check" class="feather-icon"></i><span class="hide-menu">Fakultas </span></a>
            <ul aria-expanded="false" class="collapse first-level base-level-line">
                <li class="sidebar-item"><a href="/prodi" class="sidebar-link"><span class="hide-menu">
                            Prodi</span></a>
                </li>
                <li class="sidebar-item"><a href="/kurikulum" class="sidebar-link"><span class="hide-menu">
                            Kurikulum</span></a>
                </li>
                <li class="sidebar-item"><a href="/kurikulum-matkul" class="sidebar-link"><span class="hide-menu">
                            Pengelompokan MK Kurikulum</span></a>
                </li>
                <li class="sidebar-item"><a href="/matkul" class="sidebar-link"><span class="hide-menu">
                            Mata Kuliah</span></a>
                </li>
                <li class="sidebar-item"><a href="/skala-nilai" class="sidebar-link"><span class="hide-menu">
                            Skala Nilai</span></a>
                </li>
            </ul>
        </li>
        <li class="nav-small-cap"><span class="hide-menu">Dosen</span></li>
        <li class="sidebar-item"> <a class="sidebar-link has-arrow" href="javascript:void(0)" aria-expanded="false"><i
                    data-feather="user-check" class="feather-icon"></i><span class="hide-menu">Dosen </span></a>
            <ul aria-expanded="false" class="collapse first-level base-level-line">
                <li class="sidebar-item"><a href="/dosen" class="sidebar-link"><span class="hide-menu">
                            Data Dosen</span></a>
                </li>
                <li class="sidebar-item"><a href="/dosenmatkul" class="sidebar-link"><span class="hide-menu">
                            Data Dosen Mata Kuliah</span></a>
                </li>
            </ul>
        </li>
        <li class="nav-small-cap"><span class="hide-menu">Mahasiswa</span></li>
        <li class="sidebar-item"><a class="sidebar-link sidebar-link" href="/mahasiswa" aria-expanded="false"><i
                    data-feather="user-check" class="feather-icon"></i><span class="hide-menu">
                    Data Mahasiswa</span></a>
        </li>
        @endif
    </ul>
</nav>