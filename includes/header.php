<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kasir Pro</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Reset CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --sidebar-width: 250px;
            --header-height: 60px;
            --primary-color: #28a745;
            --dark-color: #1e1e2d;
            --light-bg: #f5f8fa;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--light-bg);
            color: #333;
            overflow-x: hidden;
        }

        /* --- LOADING ANIMATION STYLE --- */
        #preloader {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-color: #ffffff;
            z-index: 99999; /* Paling atas */
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            transition: opacity 0.5s ease, visibility 0.5s ease;
        }

        .loader-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-bottom: 15px;
        }

        .loader-text {
            font-size: 14px;
            color: #666;
            font-weight: 600;
            letter-spacing: 1px;
            animation: pulse 1.5s infinite;
        }

        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        @keyframes pulse { 0% { opacity: 0.6; } 50% { opacity: 1; } 100% { opacity: 0.6; } }

        /* Hide Scrollbar saat loading */
        body.loading { overflow: hidden; }


        /* --- SIDEBAR STYLE (FIXED LEFT) --- */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--dark-color);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            background: rgba(0,0,0,0.1);
        }

        .sidebar-menu {
            flex: 1;
            overflow-y: auto;
            padding: 10px 0;
        }

        .menu-label {
            padding: 15px 25px 5px;
            font-size: 11px;
            text-transform: uppercase;
            color: #6c757d;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: #a4a6b3;
            text-decoration: none;
            transition: 0.3s;
            border-left: 3px solid transparent;
            font-size: 14px;
        }

        .sidebar a:hover, .sidebar a.active {
            color: #fff;
            background: rgba(255,255,255,0.05);
            border-left-color: var(--primary-color);
        }

        .sidebar a i {
            width: 25px;
            margin-right: 10px;
            font-size: 16px;
            text-align: center;
        }

        /* --- MAIN CONTENT --- */
        .main-content {
            margin-left: var(--sidebar-width); 
            padding: 30px;
            min-height: 100vh;
            transition: all 0.3s ease;
            width: calc(100% - var(--sidebar-width));
        }

        /* --- MOBILE HEADER & RESPONSIVE --- */
        .mobile-header {
            display: none;
            background: white;
            padding: 15px 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 900;
        }

        .overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(3px);
            z-index: 999;
            display: none;
            opacity: 0;
            transition: 0.3s;
        }
        .overlay.active { display: block; opacity: 1; }

        @media (max-width: 768px) {
            .sidebar { left: -100%; }
            .sidebar.active { left: 0; }
            .main-content { margin-left: 0; width: 100%; padding: 15px; }
            .mobile-header { display: flex; }
        }
    </style>
</head>
<body class="loading">

<div id="preloader">
    <div class="loader-spinner"></div>
    <div class="loader-text">MEMUAT DATA...</div>
</div>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="mobile-header">
    <div style="display: flex; align-items: center; gap: 15px;">
        <button onclick="toggleSidebar()" style="background:none; border:none; font-size:24px; color:#333; cursor:pointer;">
            <i class="fas fa-bars"></i>
        </button>
        <span style="font-weight:bold; font-size:18px;">Kasir Pro</span>
    </div>
    <img src="https://ui-avatars.com/api/?name=Admin&background=random" style="width:35px; height:35px; border-radius:50%;">
</div>