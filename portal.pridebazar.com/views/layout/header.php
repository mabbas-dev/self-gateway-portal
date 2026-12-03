<?php
/**
 * Global Admin Layout Header
 * Minimalist White Scandinavian Design (No emojis, No neon glows)
 */
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#fbfbfb]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin Portal') ?> - Secure Gateway</title>
    
    <!-- Modern Sans Typography: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (CDN with Custom Minimalist Configuration) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        /* Custom subtle scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #ffffff;
        }
        ::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #cbd5e1;
        }

        /* Hide number input steppers (spinners) site-wide */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"] {
            -moz-appearance: textfield;
            appearance: textfield;
        }

        /* Consistent admin page content width */
        .app-main {
            flex: 1 1 0%;
            width: 100%;
            padding: 1rem;
        }
        @media (min-width: 640px) {
            .app-main { padding: 1.5rem; }
        }
        @media (min-width: 1024px) {
            .app-main { padding: 2rem; }
        }
        .app-main--list {
            max-width: 80rem;
            margin-left: auto;
            margin-right: auto;
        }
        .app-main--form {
            max-width: 64rem;
            margin-left: auto;
            margin-right: auto;
        }
        .app-main--narrow {
            max-width: 56rem;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body class="h-full text-slate-800 antialiased selection:bg-slate-900 selection:text-white">
