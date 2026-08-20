<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - E-Kebele Service Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        .about-page {
            font-family: 'Inter', 'Noto Sans Ethiopic', sans-serif;
            font-size: 1rem;
            line-height: 1.7;
        }

        .about-page main h2 {
            font-size: 2.25rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .about-page main h3 {
            font-size: 1.5rem;
            font-weight: 600;
            line-height: 1.35;
        }

        .about-page main p,
        .about-page main li {
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .about-page main h4 {
            line-height: 1.4;
        }

        @media (max-width: 640px) {
            .about-page main h2 {
                font-size: 1.9rem;
            }

            .about-page main h3 {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body class="about-page bg-slate-50 text-slate-800 antialiased">
    <nav class="bg-blue-950 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-xl font-bold tracking-tight">E-Kebele Service Portal</h1>
            <div class="space-x-6 text-sm font-medium hidden md:flex">
                <a href="index.php" class="hover:text-blue-300 transition">Home</a>
                <a href="about.php" class="text-blue-400 font-semibold">About</a>
                <a href="contact.php" class="hover:text-blue-300 transition">Contact</a>
                <a href="login.php" class="bg-blue-600 px-4 py-2 rounded-lg hover:bg-blue-700 transition shadow-sm">Login</a>
            </div>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-6 py-12">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-extrabold text-blue-950 tracking-tight mb-4">About Ethiopia Digital ID System</h2>
            <p class="text-lg text-slate-600 max-w-2xl mx-auto leading-relaxed">
                Modernizing and streamlining civil registration and national ID issuance processes at the grassroots Kebele level.
            </p>
        </div>

        <div class="bg-white shadow-sm rounded-2xl p-8 mb-8 border border-slate-100 hover:shadow-md transition">
            <h3 class="text-xl font-bold text-blue-900 mb-3 flex items-center gap-2">
                <span class="text-blue-600">🏛️</span> Overview & Mission
            </h3>
            <p class="text-slate-600 leading-relaxed text-base">
                The Ethiopia Digital ID System is a comprehensive web-based platform designed to transition traditional paper-based administrative procedures into a secure, fast, and transparent digital service for citizens.
            </p>
        </div>

        <div class="bg-white shadow-sm rounded-2xl p-8 mb-8 border border-slate-100 hover:shadow-md transition">
            <h3 class="text-xl font-bold text-blue-900 mb-3 flex items-center gap-2">
                <span class="text-blue-600">📌</span> Project Objective
            </h3>
            <p class="text-slate-600 leading-relaxed text-base">
                This system transforms the traditional paper-based process of issuing identity cards and registering vital events such as birth, marriage, divorce, and death into an efficient online service. It helps citizens save time and effort while enabling government offices to manage requests more accurately and transparently.
            </p>
        </div>

        <div class="bg-white shadow-sm rounded-2xl p-8 mb-8 border border-slate-100 hover:shadow-md transition">
            <h3 class="text-xl font-bold text-blue-900 mb-6 flex items-center gap-2">
                <span class="text-blue-600">🚀</span> Key Services Provided
            </h3>
            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                    <h4 class="font-semibold text-blue-950 text-base mb-1">New ID Application</h4>
                    <p class="text-sm text-slate-600 leading-relaxed">Citizens can easily submit requests for a new identification card online from anywhere.</p>
                </div>
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                    <h4 class="font-semibold text-blue-950 text-base mb-1">ID Card Renewal</h4>
                    <p class="text-sm text-slate-600 leading-relaxed">Existing identification cards can be renewed through a simple digital application process.</p>
                </div>
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                    <h4 class="font-semibold text-blue-950 text-base mb-1">Vital Events Registration</h4>
                    <p class="text-sm text-slate-600 leading-relaxed">Secure registration and status tracking for Birth, Marriage, Divorce, and Death records.</p>
                </div>
                <div class="bg-slate-50 p-5 rounded-xl border border-slate-100">
                    <h4 class="font-semibold text-blue-950 text-base mb-1">Real-time Tracking</h4>
                    <p class="text-sm text-slate-600 leading-relaxed">Applicants can monitor the progress of their requests in real time (Pending, Approved).</p>
                </div>
            </div>
        </div>

        <div class="bg-white shadow-sm rounded-2xl p-8 mb-8 border border-slate-100 hover:shadow-md transition">
            <h3 class="text-xl font-bold text-blue-900 mb-6 flex items-center gap-2">
                <span class="text-blue-600">👥</span> Role-Based Access & Responsibilities
            </h3>
            <div class="grid md:grid-cols-2 gap-6">
                <div class="border-l-4 border-emerald-500 pl-4 py-1">
                    <h4 class="font-bold text-slate-900 text-sm">1. Citizen / User</h4>
                    <p class="text-sm text-slate-600 mt-1">Submits applications, renews IDs, registers vital events, tracks status, and provides feedback.</p>
                </div>
                <div class="border-l-4 border-blue-500 pl-4 py-1">
                    <h4 class="font-bold text-slate-900 text-sm">2. Officer / Verifier</h4>
                    <p class="text-sm text-slate-600 mt-1">Reviews records, approves or rejects applications, and provides necessary admin feedback.</p>
                </div>
                <div class="border-l-4 border-amber-500 pl-4 py-1">
                    <h4 class="font-bold text-slate-900 text-sm">3. Finance Officer</h4>
                    <p class="text-sm text-slate-600 mt-1">Manages payment verifications, tracks pending dues, and generates financial reports.</p>
                </div>
                <div class="border-l-4 border-rose-500 pl-4 py-1">
                    <h4 class="font-bold text-slate-900 text-sm">4. Administrator</h4>
                    <p class="text-sm text-slate-600 mt-1">Oversees system activities, manages staff accounts, adjusts fees, and monitors reports.</p>
                </div>
            </div>
        </div>

        <div class="bg-white shadow-sm rounded-2xl p-8 border border-slate-100 hover:shadow-md transition">
            <h3 class="text-xl font-bold text-blue-900 mb-3 flex items-center gap-2">
                <span class="text-blue-600">💻</span> Technology Stack
            </h3>
            <p class="text-slate-600 leading-relaxed text-base">
                Engineered using modern, robust web technologies: <strong class="text-slate-700">HTML5, CSS3, and JavaScript</strong> for an interactive user interface, <strong class="text-slate-700">PHP</strong> for secure server-side processing, and <strong class="text-slate-700">MySQL / phpMyAdmin</strong> for reliable relational database management hosted on the <strong class="text-slate-700">XAMPP</strong> platform.
            </p>
        </div>
    </main>

    <footer class="bg-slate-900 text-slate-400 text-center py-6 mt-16 text-sm">
        <p>&copy; 2026 Ethiopia Digital ID System. All Rights Reserved.</p>
    </footer>
</body>
</html>
