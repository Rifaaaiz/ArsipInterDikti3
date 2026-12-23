<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - User</title>
    <script nonce="{{ app('csp.nonce') }}" src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="flex min-h-screen w-full bg-[#f4f4f5] font-sans lg:h-screen lg:overflow-hidden">

    <!-- Sisi Kiri: Form Login & Logo -->
    <div class="relative z-10 flex w-full flex-col justify-center bg-[#f4f4f5] px-8 py-12 sm:px-14 lg:w-[32%] lg:px-10 lg:py-0">
        
        <!-- Kotak Form Login -->
        <div class="w-full max-w-sm rounded-xl border border-gray-200 bg-white p-8 shadow-md lg:translate-x-10">
            <div class="mb-6 flex justify-center">
                <img src="{{ asset('images/SIMARSIP Corporate Logo with Arch A.png') }}" alt="SIMARSIP - Sistem Informasi Manajemen Arsip" class="h-auto w-52 object-contain">
            </div>
            <form action="{{ route('login') }}" method="POST">
                @csrf
                
                <!-- Input Username -->
                <div class="mb-5">
                    <label class="block text-sm font-bold text-gray-800 mb-2">Username</label>
                    <input type="text" name="username" placeholder="Username" required 
                        class="w-full border border-gray-400 bg-transparent rounded-lg px-4 py-3 text-sm text-gray-800 focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600 transition">
                </div>

                <!-- Input Password -->
                <div>
                    <label class="block text-sm font-bold text-gray-800 mb-2">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" placeholder="Masukan Password" required
                            class="w-full border border-gray-400 bg-transparent rounded-lg px-4 py-3 pr-12 text-sm text-gray-800 focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600 transition">
                        <button id="password-toggle" type="button" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-gray-500 transition hover:text-blue-600 focus:outline-none" aria-label="Tampilkan password" aria-pressed="false">
                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        Username atau password salah.
                    </div>
                @endif

                <!-- Tombol Masuk -->
                <button type="submit"
                    class="{{ $errors->any() ? 'mt-5' : 'mt-8' }} h-[47px] w-full rounded-lg bg-[#1d4ed8] text-sm font-semibold text-white transition hover:bg-blue-800">
                    Masuk
                </button>
            </form>
        </div>
    </div>

    <!-- Sisi Kanan: Background Gambar Kota dan Carousel Informasi -->
    <div class="relative hidden min-h-screen overflow-hidden bg-[#4d8193] lg:block lg:w-[68%]">
        <div class="absolute inset-0 bg-cover bg-bottom bg-no-repeat" 
             style="background-image: url('{{ asset('images/bg-login-dikti.webp') }}');">
        </div>
        <div class="absolute inset-0 bg-slate-950/30"></div>
        <section class="relative z-10 flex min-h-screen items-center justify-center px-8 py-20 xl:px-16" aria-label="Informasi SIMARSIP">
            <div class="relative min-h-[560px] w-full max-w-[700px]">
                <article data-carousel-slide aria-hidden="false" class="absolute inset-0 flex flex-col items-center justify-center text-center text-white opacity-100 transition-opacity duration-500 ease-in-out">
                    <h1 class="text-xl font-semibold sm:text-2xl">Selamat Datang di Aplikasi SIMARSIP</h1>
                    <p class="mt-4 text-2xl font-bold leading-snug sm:text-3xl">Sistem Informasi Manajemen Arsip</p>
                    <p class="mt-2 text-lg font-semibold leading-snug sm:text-xl">Lembaga Layanan Pendidikan Tinggi Wilayah III Jakarta</p>
                </article>

                <article data-carousel-slide aria-hidden="true" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center text-white opacity-0 transition-opacity duration-500 ease-in-out">
                    <h2 class="text-2xl font-bold sm:text-3xl">Ajukan Peminjaman dengan Mudah</h2>
                    <p class="mt-4 max-w-[620px] text-base font-semibold leading-relaxed sm:text-lg">Ajukan peminjaman arsip secara digital, pantau status pengajuan, dan ketahui perkembangan proses peminjaman tanpa harus melakukan pencatatan secara manual.</p>
                    <h3 class="mt-6 text-lg font-bold">Fitur Peminjaman</h3>
                    <div class="mt-3 flex w-full max-w-[460px] items-center gap-4 rounded-xl border border-white/60 bg-white/35 p-4 text-left shadow-sm backdrop-blur-sm">
                        <img src="{{ asset('images/CLogin1.png') }}" alt="" class="h-14 w-14 shrink-0 object-contain">
                        <div>
                            <h4 class="text-sm font-bold sm:text-base">Peminjaman Arsip</h4>
                            <p class="mt-1 text-xs leading-relaxed sm:text-sm">Fitur untuk mengajukan peminjaman arsip dan memantau status pengajuan secara digital.</p>
                        </div>
                    </div>
                </article>

                <article data-carousel-slide aria-hidden="true" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center text-white opacity-0 transition-opacity duration-500 ease-in-out">
                    <h2 class="text-2xl font-bold sm:text-3xl">Riwayat dan Monitoring</h2>
                    <p class="mt-4 max-w-[620px] text-base font-semibold leading-relaxed sm:text-lg">Lihat riwayat peminjaman, status pengajuan, dan informasi aktivitas arsip Anda dalam satu tempat agar setiap proses lebih mudah dipantau.</p>
                    <h3 class="mt-6 text-lg font-bold">Fitur Monitoring</h3>
                    <div class="mt-3 flex w-full max-w-[460px] items-center gap-4 rounded-xl border border-white/60 bg-white/35 p-4 text-left shadow-sm backdrop-blur-sm">
                        <img src="{{ asset('images/Clogin2.png') }}" alt="" class="h-14 w-14 shrink-0 object-contain">
                        <div>
                            <h4 class="text-sm font-bold sm:text-base">Monitoring dan Laporan</h4>
                            <p class="mt-1 text-xs leading-relaxed sm:text-sm">Fitur untuk melihat riwayat aktivitas, status peminjaman, dan informasi pengelolaan arsip.</p>
                        </div>
                    </div>
                </article>

                <article data-carousel-slide aria-hidden="true" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center text-white opacity-0 transition-opacity duration-500 ease-in-out">
                    <h2 class="text-2xl font-bold sm:text-3xl">Tim Pengembang SIMARSIP</h2>
                    <p class="mt-4 max-w-[620px] text-base font-semibold leading-relaxed sm:text-lg">SIMARSIP dikembangkan sebagai sistem informasi untuk mendukung pengelolaan arsip secara digital di lingkungan LLDikti Wilayah III Jakarta.</p>
                    <h3 class="mt-6 text-lg font-bold">Dikembangkan oleh Tim Kami</h3>
                    <a href="{{ route('teamdev') }}" aria-label="Buka halaman Tim Pengembang" class="group mt-3 block w-full max-w-[460px] rounded-xl text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <div class="flex items-center gap-4 rounded-xl border border-white/60 bg-white/35 p-4 shadow-sm backdrop-blur-sm transition group-hover:bg-white/45 group-focus-visible:bg-white/45">
                            <img src="{{ asset('images/Clogin3.png') }}" alt="" class="h-14 w-14 shrink-0 object-contain">
                            <div>
                                <h4 class="text-sm font-bold sm:text-base">Tim Pengembang</h4>
                                <p class="mt-1 text-xs leading-relaxed sm:text-sm">Sistem ini merupakan hasil pengembangan sebagai bagian dari upaya mendukung digitalisasi pengelolaan arsip.</p>
                            </div>
                        </div>
                    </a>
                </article>
            </div>
        </section>
        <nav class="absolute bottom-8 left-1/2 z-20 flex -translate-x-1/2 items-center gap-3" aria-label="Navigasi slide">
            <button type="button" data-carousel-indicator aria-label="Tampilkan slide 1: Pengenalan SIMARSIP" aria-pressed="true" class="h-3 w-8 rounded-full bg-white transition-all duration-300"></button>
            <button type="button" data-carousel-indicator aria-label="Tampilkan slide 2: Peminjaman Arsip" aria-pressed="false" class="h-3 w-3 rounded-full bg-white/60 transition-all duration-300 hover:bg-white/80"></button>
            <button type="button" data-carousel-indicator aria-label="Tampilkan slide 3: Monitoring dan Laporan" aria-pressed="false" class="h-3 w-3 rounded-full bg-white/60 transition-all duration-300 hover:bg-white/80"></button>
            <button type="button" data-carousel-indicator aria-label="Tampilkan slide 4: Tim Pengembang" aria-pressed="false" class="h-3 w-3 rounded-full bg-white/60 transition-all duration-300 hover:bg-white/80"></button>
        </nav>
    </div>

</body>
<script nonce="{{ app('csp.nonce') }}">
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('password-toggle');
    passwordToggle?.addEventListener('click', () => {
        const isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        passwordToggle.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        passwordToggle.setAttribute('aria-pressed', String(isHidden));
        passwordToggle.querySelector('i').className = isHidden ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });

    const carouselSlides = Array.from(document.querySelectorAll('[data-carousel-slide]'));
    const carouselIndicators = Array.from(document.querySelectorAll('[data-carousel-indicator]'));
    let activeSlide = 0;

    const showSlide = (index) => {
        activeSlide = index;
        carouselSlides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === activeSlide;
            slide.classList.toggle('opacity-100', isActive);
            slide.classList.toggle('opacity-0', !isActive);
            slide.classList.toggle('pointer-events-none', !isActive);
            slide.setAttribute('aria-hidden', String(!isActive));
        });
        carouselIndicators.forEach((indicator, indicatorIndex) => {
            const isActive = indicatorIndex === activeSlide;
            indicator.setAttribute('aria-pressed', String(isActive));
            indicator.classList.toggle('w-8', isActive);
            indicator.classList.toggle('w-3', !isActive);
            indicator.classList.toggle('bg-white', isActive);
            indicator.classList.toggle('bg-white/60', !isActive);
            indicator.classList.toggle('hover:bg-white/80', !isActive);
        });
    };

    carouselIndicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => showSlide(index));
    });

    if (carouselSlides.length > 1) {
        window.setInterval(() => showSlide((activeSlide + 1) % carouselSlides.length), 5000);
    }
</script>
</html>