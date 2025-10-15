<?php
session_start();
include 'config.php'; // Assuming you have a config.php for database connection

$login_error = '';
$register_error = '';
$register_success = '';

// Login logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $login_error = "Please fill in both fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) {
        $login_error = "Only Gmail addresses are allowed.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $login_error = "Password must contain at least one capital letter.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $email;
                $_SESSION['fullname'] = $user['fullname'] ?? '';
                $_SESSION['role'] = $user['role'] ?? 'user';

                if ($_SESSION['role'] === 'admin') {
                    header("Location: Dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $login_error = "Wrong password!";
            }
        } else {
            $login_error = "Email not found!";
        }
        $stmt->close();
    }
}

// Registration logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!preg_match("/^[a-zA-Z\s]+$/", $fullname)) {
        $register_error = "Full name must contain only letters and spaces.";
    } elseif (!preg_match("/^[\w\.\-]+@(gmail\.com|email\.com)$/", $email)) {
        $register_error = "Email must be either @gmail.com or @email.com.";
    } elseif (!preg_match("/^(?=.*[A-Z]).{8,}$/", $password)) {
        $register_error = "Password must be at least 8 characters and have a capital letter.";
    } elseif ($password !== $confirm) {
        $register_error = "Passwords do not match!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, fullname, email) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $hashed_password, $fullname, $email);

        if ($stmt->execute()) {
            $register_success = "Registration successful! You can now login.";
        } else {
            $register_error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cafe Emmanuel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Akaya+Telivigala&family=Archivo+Black&family=Archivo+Narrow:wght@400;700&family=Birthstone+Bounce:wght@500&family=Inknut+Antiqua:wght@600&family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* --- Global Styles & Variables --- */
        :root {
            /* Colors */
            --primary-color: #B95A4B;
            --secondary-color: #3C2A21;
            --text-color: #333;
            --heading-color: #1F1F1F;
            --light-gray: #F6F6F6;
            --white: #FFFFFF;
            --border-color: #EAEAEA;
            --footer-bg-color: #1a120b;
            --footer-text-color: #ccc;
            --footer-link-hover: #FFC94A;

            /* Custom Fonts */
            --font-logo-cafe: 'Archivo Black', sans-serif;
            --font-logo-emmanuel: 'Birthstone Bounce', cursive;
            --font-nav: 'Inknut Antiqua', serif;
            --font-hero-heading: 'Akaya Telivigala', cursive;
            --font-hero-body: 'Archivo Narrow', sans-serif;

            /* Fallback Fonts */
            --font-section-heading: 'Playfair Display', serif;
            --font-body-default: 'Lato', sans-serif;
            
            --nav-height: 90px;
        }

        /* --- Base & Reset --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html {
            scroll-behavior: smooth;
            scroll-padding-top: var(--nav-height);
        }
        body {
            font-family: var(--font-body-default);
            color: var(--text-color);
            background-color: var(--white);
            line-height: 1.7;
        }
        .container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .section-title {
            font-family: var(--font-section-heading);
            text-align: center;
            font-size: 2.8rem;
            color: var(--heading-color);
            margin-bottom: 1rem;
        }
        .section-subtitle {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 3.5rem auto;
            color: #666;
            font-size: 1.1rem;
        }
        section {
            padding: 6rem 0;
        }

        /* --- Header & Navigation --- */
        .header {
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            height: var(--nav-height);
            background: transparent;
            transition: background-color 0.4s ease, backdrop-filter 0.4s ease;
        }
        .header.scrolled {
            background: rgba(26, 18, 11, 0.85);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        /* Style for headers on inner pages like Menu */
        .header-page {
            background: rgba(26, 18, 11, 0.85);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 100%;
        }
        .nav-logo {
            text-decoration: none;
            color: var(--white);
            display: flex;
            align-items: center;
        }
        .logo-cafe {
            font-family: var(--font-logo-cafe);
            font-size: 40px;
        }
        .logo-emmanuel {
            font-family: var(--font-logo-emmanuel);
            font-size: 40px;
            font-weight: 500;
            margin-left: 10px;
        }
        .first-letter {
            color: #932432; /* Maroon Red */
        }
        .nav-menu {
            display: flex;
            list-style: none;
            gap: 3rem;
        }
        .nav-link {
            font-family: var(--font-nav);
            font-size: 16px;
            font-weight: 600;
            color: #E0E0E0;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            color: var(--footer-link-hover);
        }
        .nav-button {
            background-color: var(--footer-link-hover);
            color: var(--secondary-color);
            padding: 10px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }
        .nav-button:hover {
            background-color: #e6b33a;
        }
        .hamburger { display: none; }
        .bar { display: block; width: 25px; height: 3px; margin: 5px auto; transition: all 0.3s ease-in-out; background-color: var(--white); }

        /* --- Hero Section --- */
        .hero-section {
            height: 100vh;
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('Cover-Photo.jpg') no-repeat center center/cover;
            display: flex;
            justify-content: flex-start;
            align-items: center;
            color: var(--white);
            padding: 0 5%;
        }
        .hero-content {
            max-width: 800px;
            text-align: left;
        }
        .hero-content h1 {
            font-family: var(--font-hero-heading);
            font-size: 60px;
            font-weight: 400;
            color: var(--white);
            line-height: 1.4;
            margin-bottom: 1.5rem;
            letter-spacing: 1px;
        }
        .hero-content .highlight-text {
            color: #E84545;
        }
        .hero-content p {
            font-family: var(--font-hero-body);
            font-size: 20px;
            line-height: 1.7;
            max-width: 650px;
            margin: 0 0 2.5rem 0;
        }
        .hero-buttons .btn {
            text-decoration: none;
            padding: 14px 32px;
            border-radius: 8px;
            font-family: var(--font-hero-body);
            font-weight: 700;
            font-size: 16px;
            margin-right: 10px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .btn.btn-primary {
            background-color: var(--primary-color);
            color: var(--white);
        }
        .btn.btn-primary:hover { background-color: #a14436; }
        .btn.btn-secondary {
            background-color: transparent;
            color: var(--white);
            border-color: var(--white);
        }
        .btn.btn-secondary:hover {
            background-color: var(--white);
            color: var(--secondary-color);
        }

        /* --- Menu Section (Homepage) --- */
        #menu {
            background-color: var(--white);
        }
        .menu-tabs {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 3.5rem;
        }
        .tab-link {
            font-family: var(--font-body-default);
            background-color: #f0f0f0;
            color: #555;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .tab-link:hover {
            background-color: #ddd;
        }
        .tab-link.active {
            background-color: var(--primary-color);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(185, 90, 75, 0.3);
        }
        .menu-content {
            display: none; /* Hidden by default, JS will make it active */
            grid-template-columns: repeat(2, 1fr);
            gap: 2.5rem;
            animation: fadeIn 0.5s ease-in-out;
        }
        .menu-content.active {
            display: grid; /* Displayed when active */
        }
        .menu-item {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .menu-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 12px;
        }
        .item-details {
            flex-grow: 1; /* Allows details to take available space */
        }
        .item-details h3 {
            font-family: var(--font-section-heading);
            font-size: 1.2rem;
            color: var(--heading-color);
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
        }
        .item-details p {
            color: #666;
            font-size: 0.9rem;
        }
        .item-price {
            font-family: var(--font-section-heading);
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--secondary-color);
        }
        .popular-tag {
            font-family: var(--font-body-default);
            background-color: var(--primary-color);
            color: var(--white);
            font-size: 0.65rem;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 5px;
            margin-left: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* --- Styles for Menu Page --- */
        .menu-page-section {
            padding-top: calc(var(--nav-height) + 4rem);
            padding-bottom: 6rem;
            background-color: var(--white);
        }
        .menu-filters {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 3rem;
        }
        .filter-btn {
            font-family: var(--font-body-default);
            background-color: #f0f0f0;
            color: #555;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .filter-btn:hover {
            background-color: #ddd;
        }
        .filter-btn.active {
            background-color: var(--primary-color);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(185, 90, 75, 0.3);
        }
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        .menu-item-card {
            background-color: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 400px;
        }
        .menu-item-card:hover {
            transform: translateY(-8px);
        }
        .card-img-wrapper {
            width: 100%;
            height: 70%;
            overflow: hidden;
            position: relative;
            background-color: #f0f0f0;
        }
        .card-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        .menu-item-card:hover .card-img-wrapper img {
            transform: scale(1.05);
        }
        .card-info-overlay {
            background-color: #2b3542;
            color: var(--white);
            padding: 1rem 1.5rem;
            height: 30%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        .card-info-overlay h3 {
            font-family: var(--font-section-heading);
            color: var(--white);
            font-size: 1.4rem;
            margin-bottom: 0.5rem;
            line-height: 1.2;
            padding-right: 50px; /* Prevents text overlap with cart icon */
        }
        .card-info-overlay p {
            font-size: 0.85rem;
            color: #bbb;
            line-height: 1.4;
            padding-right: 50px; /* Prevents text overlap with cart icon */
        }
        .cart-btn {
            position: absolute;
            bottom: 1rem;
            right: 1.5rem;
            background-color: var(--primary-color);
            color: var(--white);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 1rem;
            transition: background-color 0.3s ease, transform 0.3s ease;
            z-index: 3;
        }
        .cart-btn:hover {
            background-color: #a14436;
            transform: scale(1.1);
        }

        /* --- About Section (Homepage) --- */
        #about { background-color: #FCFBF8; }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            margin-bottom: 5rem;
        }
        .feature-card {
            background: var(--white);
            padding: 2.5rem;
            text-align: center;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }
        .feature-card i {
            font-size: 2.8rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
        }
        .feature-card h3 {
            font-family: var(--font-section-heading);
            margin-bottom: 0.75rem;
            font-size: 1.4rem;
        }
        .story-section {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        .story-content h3 {
            font-family: var(--font-section-heading);
            font-size: 2.2rem;
            margin-bottom: 1.5rem;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        .stat-box {
            background: var(--light-gray);
            padding: 2rem;
            text-align: center;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }
        .stat-box strong {
            display: block;
            font-size: 2.5rem;
            color: var(--primary-color);
            font-family: var(--font-section-heading);
        }

        /* --- Contact Section (Homepage) --- */
        #contact {
            padding-bottom: 0;
        }
        .contact-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }
        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .info-item i {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-top: 8px;
            width: 25px;
            text-align: center;
        }
        .info-item strong {
            display: block;
            font-size: 0.9rem;
            color: #999;
            letter-spacing: 1px;
            margin-bottom: 0.25rem;
        }
        .hours-box {
            background: var(--white);
            padding: 2rem;
            border-radius: 12px;
            margin-top: 2rem;
            border: 1px solid var(--border-color);
        }
        .hours-box h4 {
            font-family: var(--font-section-heading);
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }
        .hours-box h4 i { margin-right: 0.75rem; }
        .hours-box ul { list-style: none; }
        .hours-box li {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        .hours-box li:last-child { border-bottom: none; }
        .contact-buttons {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
        }
        .contact-buttons .btn {
            text-decoration: none;
            padding: 14px 22px;
            border-radius: 8px;
            text-align: center;
            flex: 1;
            font-weight: bold;
            transition: all 0.3s ease;
            border: 2px solid;
        }
        .btn.btn-dark {
            background-color: var(--heading-color);
            color: var(--white);
            border-color: var(--heading-color);
        }
        .btn.btn-dark:hover { background-color: #000; }
        .btn.btn-outline {
            background-color: transparent;
            color: var(--heading-color);
            border-color: var(--heading-color);
        }
        .btn.btn-outline:hover {
            background-color: var(--heading-color);
            color: var(--white);
        }
        .contact-map {
            background: var(--light-gray);
            border-radius: 12px;
            overflow: hidden;
        }
        .contact-map iframe {
            width: 100%;
            height: 100%;
            min-height: 500px;
            border: 0;
        }

        /* --- Newsletter Section --- */
        .newsletter-section {
            background-color: var(--white);
            padding: 4rem 0;
        }
        .newsletter-content {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 3rem;
            text-align: center;
            max-width: 700px;
            margin: 0 auto;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .newsletter-content h3 {
            font-family: var(--font-section-heading);
            font-size: 2rem;
            color: var(--heading-color);
            margin-bottom: 0.75rem;
        }
        .newsletter-content p {
            font-size: 1rem;
            color: #666;
            margin-bottom: 2rem;
        }
        .newsletter-form {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }
        .newsletter-form input[type="email"] {
            flex-grow: 1;
            max-width: 400px;
            padding: 14px 20px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            color: var(--text-color);
        }
        .newsletter-form input[type="email"]::placeholder {
            color: #aaa;
        }
        .newsletter-form button {
            background-color: var(--primary-color);
            color: var(--white);
            padding: 14px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .newsletter-form button:hover {
            background-color: #a14436;
        }

        /* --- Footer --- */
        .new-footer {
            background-color: var(--footer-bg-color);
            color: var(--footer-text-color);
            padding: 4rem 0 1rem;
            font-size: 0.95rem;
        }
        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .footer-about .footer-logo {
            font-family: var(--font-section-heading);
            font-size: 1.8rem;
            color: var(--white);
            margin-bottom: 1rem;
        }
        .footer-about p {
            color: #a0a0a0;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 1rem;
        }
        .social-links a {
            color: var(--footer-text-color);
            font-size: 1.3rem;
            transition: color 0.3s ease;
        }
        .social-links a:hover {
            color: var(--footer-link-hover);
        }
        .footer-links h4, .footer-contact h4 {
            font-family: var(--font-body-default);
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--white);
            margin-bottom: 1.2rem;
        }
        .footer-links ul {
            list-style: none;
        }
        .footer-links ul li {
            margin-bottom: 0.8rem;
        }
        .footer-links a {
            color: var(--footer-text-color);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .footer-links a:hover {
            color: var(--footer-link-hover);
        }
        .footer-contact p {
            margin-bottom: 0.8rem;
            color: var(--footer-text-color);
        }
        .footer-bottom {
            text-align: center;
            padding-top: 1rem;
            font-size: 0.85rem;
            color: #888;
        }

        /* --- Responsive Design --- */
        @media (max-width: 992px) {
            .features-grid, .story-section, .contact-wrapper { grid-template-columns: 1fr; }
            .story-section { text-align: center; gap: 2rem; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); margin-top: 2rem; }
            .hero-content { text-align: center; } 
            .hero-content p { margin: 0 auto 2.5rem auto; }
            .hero-buttons .btn { margin: 5px; }
            .footer-grid {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .footer-about .social-links { justify-content: center; }
        }
        @media (max-width: 768px) {
            .nav-menu {
                position: fixed;
                left: -100%;
                top: var(--nav-height);
                flex-direction: column;
                background-color: var(--secondary-color);
                width: 100%;
                text-align: center;
                transition: 0.3s;
            }
            .nav-menu.active { left: 0; }
            .nav-item { margin: 1.5rem 0; }
            .hamburger { display: block; cursor: pointer; }
            .hamburger.active .bar:nth-child(2) { opacity: 0; }
            .hamburger.active .bar:nth-child(1) { transform: translateY(8px) rotate(45deg); }
            .hamburger.active .bar:nth-child(3) { transform: translateY(-8px) rotate(-45deg); }
            .nav-button { display: none; }
            .hero-content h1 { font-size: 2.8rem; }
            .section-title { font-size: 2.2rem; }
            .stats-grid { grid-template-columns: 1fr; }
            .menu-filters { display: flex; width: 100%; }
            .filter-btn { flex: 1; padding: 10px 5px; }
            .hero-section { padding: 0 20px; }
            .newsletter-form {
                flex-direction: column;
                gap: 15px;
            }
            .newsletter-form input, .newsletter-form button {
                width: 100%;
                max-width: none;
            }
            .menu-grid {
                grid-template-columns: 1fr;
            }
            .menu-item-card {
                height: 350px;
            }
            /* Responsive adjustment for the homepage menu */
            .menu-content {
                grid-template-columns: 1fr;
            }
        }

        /* --- Styles for About Page --- */
        .about-hero-section {
            background: linear-gradient(rgba(26, 18, 11, 0.7), rgba(26, 18, 11, 0.7)), url('keycm/cafe-v5/cafe-v5-b9da3d4842c2952863efc6c7798cd571760b3fa3/CafeGallery/Cover-Photo.jpg') no-repeat center center/cover;
            padding: 10rem 0;
            color: var(--white);
            margin-top: var(--nav-height);
        }

        .about-hero-content {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            align-items: center;
            gap: 4rem;
        }

        .about-logo img {
            max-width: 100%;
            height: auto;
            border-radius: 50%;
            border: 5px solid rgba(255, 255, 255, 0.1);
        }

        .about-text-content h1 {
            font-family: var(--font-hero-heading);
            font-size: 4rem;
            font-weight: 400;
            margin-bottom: 1.5rem;
        }

        .about-text-content h1 .highlight {
            color: var(--primary-color);
        }

        .about-text-content p {
            font-family: var(--font-body-default);
            font-size: 1.2rem;
            line-height: 1.8;
            margin-bottom: 2.5rem;
            max-width: 600px;
            color: #e0e0e0;
        }

        .btn-about {
            background-color: var(--footer-link-hover);
            color: var(--secondary-color);
            padding: 14px 32px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1rem;
            transition: background-color 0.3s ease, transform 0.3s ease;
            display: inline-block;
        }

        .btn-about:hover {
            background-color: #e6b33a;
            transform: translateY(-3px);
        }

        /* Make About section responsive */
        @media (max-width: 768px) {
            .about-hero-section {
                padding: 6rem 0;
            }
            .about-hero-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .about-logo {
                margin-bottom: 2rem;
                max-width: 250px;
                justify-self: center;
            }
            .about-text-content p {
                margin-left: auto;
                margin-right: auto;
            }
            .about-text-content h1 {
                font-size: 3rem;
            }
        }

        /* --- Styles for Contact Page --- */
        .contact-page-section {
            padding-top: calc(var(--nav-height) + 6rem);
            padding-bottom: 6rem;
            background-color: var(--white);
        }

        .contact-page-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .contact-page-header h1 {
            font-family: var(--font-section-heading);
            font-size: 2.8rem;
            color: var(--heading-color);
            margin-bottom: 1rem;
        }

        .contact-page-header p {
            max-width: 600px;
            margin: 0 auto;
            color: #666;
            font-size: 1.1rem;
        }

        .contact-page-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 3rem;
            align-items: flex-start;
        }

        .contact-info-block {
            display: flex;
            gap: 1.5rem;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .contact-info-block:last-child {
            border-bottom: none;
        }

        .contact-info-block i {
            font-size: 1.5rem;
            color: var(--primary-color);
            margin-top: 5px;
        }

        .info-text h3 {
            font-family: var(--font-section-heading);
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--heading-color);
        }

        .info-text p {
            color: #666;
            line-height: 1.6;
            margin: 0;
        }

        .contact-form-wrapper {
            background-color: #fcfcfc;
            padding: 2.5rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .contact-form-wrapper h2 {
            font-family: var(--font-section-heading);
            margin-bottom: 2rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: #555;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-family: var(--font-body-default);
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(185, 90, 75, 0.1);
        }

        .btn-form-submit {
            width: 100%;
            padding: 15px;
            background-color: var(--secondary-color);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn-form-submit:hover {
            background-color: #2a1e17;
        }
        
        .modal {
          display: none; 
          position: fixed; 
          z-index: 1001; 
          left: 0;
          top: 0;
          width: 100%;
          height: 100%;
          overflow: auto;
          background-color: rgba(0,0,0,0.6);
          padding-top: 60px;
        }

        .modal-content {
          background-color: #fefefe;
          margin: 5% auto;
          padding: 30px;
          border: 1px solid #888;
          width: 90%;
          max-width: 380px;
          border-radius: 12px;
          box-shadow: 0 5px 15px rgba(0,0,0,0.3);
          text-align: center;
          position: relative;
          animation: fadeIn 0.5s;
        }

        @keyframes fadeIn {
          from {opacity: 0;}
          to {opacity: 1;}
        }

        .close-btn {
          color: #aaa;
          position: absolute;
          top: 10px;
          right: 20px;
          font-size: 28px;
          font-weight: bold;
        }

        .close-btn:hover,
        .close-btn:focus {
          color: black;
          text-decoration: none;
          cursor: pointer;
        }

        .modal-content input[type="email"],
        .modal-content input[type="password"],
        .modal-content input[type="text"] {
          width: 100%;
          padding: 10px;
          margin: 8px 0;
          display: inline-block;
          border: 1px solid #ccc;
          border-radius: 6px;
          box-sizing: border-box;
        }

        .modal-content button {
          background-color: #111;
          color: white;
          padding: 12px 20px;
          margin: 15px 0;
          border: none;
          border-radius: 6px;
          cursor: pointer;
          width: 100%;
          font-size: 16px;
          transition: background-color 0.3s;
        }

        .modal-content button:hover {
          background-color: #333;
        }
        .modal-content .options {
          display: flex;
          justify-content: space-between;
          align-items: center;
          font-size: 14px;
          margin-top: 10px;
          margin-bottom: 15px;
        }
        .modal-content .register {
          margin-top: 20px;
          font-size: 14px;
        }
        .modal-content .register a {
            color: #E03A3E;
            font-weight: bold;
        }


        /* Make Contact page responsive */
        @media (max-width: 992px) {
            .contact-page-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="navbar container">
            <a href="#home" class="nav-logo">
                <span class="logo-cafe"><span class="first-letter">C</span>afe</span>
                <span class="logo-emmanuel"><span class="first-letter">E</span>mmanuel</span>
            </a>
            <ul class="nav-menu">
                <li class="nav-item"><a href="index.php" class="nav-link active">Home</a></li>
                <li class="nav-item"><a href="product.php" class="nav-link">Menu</a></li>
                <li class="nav-item"><a href="about.php" class="nav-link">About</a></li>
                <li class="nav-item"><a href="contact.php" class="nav-link">Contact</a></li>
            </ul>
      <?php if (isset($_SESSION['user_id']) && isset($_SESSION['fullname'])): ?>
        <div class="profile-dropdown">
            <div class="profile-info">
                <i class="fa fa-user-circle"></i>
                <span><?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <i class="fa fa-caret-down"></i>
            </div>
            <div class="dropdown-content">
                <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Log Out</a>
            </div>
        </div>
      <?php else: ?>
        <button id="loginModalBtn" class="nav-button">Sign In / Sign Up</button>
      <?php endif; ?>
            <div class="hamburger">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
        </nav>
    </header>

    <main>
        <section id="home" class="hero-section">
            <div class="hero-content">
                <h1>Welcome to <span class="highlight-text">Cafe</span>Emmanuel</h1>
                <p>Where every cup tells a story and every meal brings people together. Experience the perfect blend of artisanal coffee, fresh food, and warm atmosphere.</p>
                <div class="hero-buttons">
                    <a href="product.php" class="btn btn-primary">View Menu</a>
                    <a href="#" class="btn btn-secondary">Make Reservation</a>
                </div>
            </div>
        </section>

        <section id="menu" class="menu-section">
            <div class="container">
                <h2 class="section-title">Our Menu</h2>
                <p class="section-subtitle">Discover our carefully curated selection of artisanal coffee, fresh food, and delicious treats.</p>
                
                <div class="menu-tabs">
                    <button class="tab-link active" data-tab="coffee">Coffee & Drinks</button>
                    <button class="tab-link" data-tab="food">Food</button>
                    <button class="tab-link" data-tab="desserts">Desserts</button>
                </div>

                <div id="coffee" class="menu-content active">
                    <div class="menu-item">
                        <img src="logo.png" alt="Iced Americano">
                        <div class="item-details">
                            <h3>Iced Americano <span class="popular-tag">Popular</span></h3>
                            <p>Lorem ipsum dolor sit amet consectetur adipiscing elit.</p>
                        </div>
                        <p class="item-price">$5.50</p>
                    </div>
                    <div class="menu-item">
                        <img src="logo.png" alt="Banana Smoothie">
                        <div class="item-details">
                            <h3>Banana Smoothie</h3>
                            <p>Lorem ipsum dolor sit amet consectetur adipiscing elit.</p>
                        </div>
                        <p class="item-price">$3.50</p>
                    </div>
                    <div class="menu-item">
                        <img src="logo.png" alt="Hot Tsokolateng Batirol">
                        <div class="item-details">
                            <h3>Hot Tsokolateng Batirol</h3>
                            <p>Lorem ipsum dolor sit amet consectetur adipiscing elit.</p>
                        </div>
                        <p class="item-price">$4.75</p>
                    </div>
                    <div class="menu-item">
                        <img src="logo.png" alt="Hibiscus Iced Tea">
                        <div class="item-details">
                            <h3>Hibiscus Iced Tea</h3>
                            <p>Lorem ipsum dolor sit amet consectetur adipiscing elit.</p>
                        </div>
                        <p class="item-price">$4.25</p>
                    </div>
                </div>

                <div id="food" class="menu-content">
                     <div class="menu-item">
                        <img src="logo.png" alt="Pizza">
                        <div class="item-details"><h3>Margherita Pizza</h3><p>Classic pizza with fresh mozzarella and basil.</p></div>
                        <p class="item-price">$12.50</p>
                    </div>
                </div>

                <div id="desserts" class="menu-content">
                     <div class="menu-item">
                        <img src="logo.png" alt="Cheesecake">
                        <div class="item-details"><h3>New York Cheesecake</h3><p>Creamy cheesecake with a graham cracker crust.</p></div>
                        <p class="item-price">$7.00</p>
                    </div>
                </div>
            </div>
        </section>
        
        <section id="about" class="about-section">
            <div class="container">
                <h2 class="section-title">About Cafe Emmanuel</h2>
                <p class="section-subtitle">Founded in 2018, we believe in creating a warm, welcoming space where great coffee meets genuine hospitality.</p>
                
                <div class="features-grid">
                    <div class="feature-card">
                        <i class="fas fa-coffee"></i>
                        <h3>Artisanal Coffee</h3>
                        <p>We source our beans directly from small farms and roast them in-house to ensure the perfect cup every time.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-heart"></i>
                        <h3>Made with Love</h3>
                        <p>Every dish and drink is prepared with care and attention to detail, using only the freshest ingredients.</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-users"></i>
                        <h3>Community Hub</h3>
                        <p>More than just a cafe, we're a gathering place where neighbors become friends and ideas come to life.</p>
                    </div>
                </div>

                <div class="story-section">
                    <div class="story-content">
                        <h3>Our Story</h3>
                        <p>What started as a simple dream to serve exceptional coffee has grown into a community cornerstone. We wanted to create a space that felt like an extension of your living room—comfortable, welcoming, and filled with the aroma of freshly roasted coffee.</p>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-box"><strong>500+</strong><span>Cups per day</span></div>
                        <div class="stat-box"><strong>6</strong><span>Years serving</span></div>
                        <div class="stat-box"><strong>7</strong><span>Days a week</span></div>
                        <div class="stat-box"><strong>1</strong><span>Amazing team</span></div>
                    </div>
                </div>
            </div>
        </section>
        
        <section id="contact" class="contact-section">
            <div class="container">
                <h2 class="section-title">Visit Us</h2>
                <p class="section-subtitle">Come experience our cozy atmosphere and exceptional coffee. We'd love to welcome you to our cafe family.</p>
                
                <div class="contact-wrapper">
                    <div class="contact-info">
                        <div class="info-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <strong>ADDRESS</strong>
                                <p>123 Coffee Street, Downtown District, City 12345</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <div>
                                <strong>PHONE</strong>
                                <p>(555) 123-CAFE</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>EMAIL</strong>
                                <p>hello@Cafeemmanuel.com</p>
                            </div>
                        </div>

                        <div class="hours-box">
                            <h4><i class="fas fa-clock"></i> Hours of Operation</h4>
                            <ul>
                                <li><span>Monday - Friday</span> <span>6:00 AM - 8:00 PM</span></li>
                                <li><span>Saturday</span> <span>7:00 AM - 9:00 PM</span></li>
                                <li><span>Sunday</span> <span>7:00 AM - 7:00 PM</span></li>
                            </ul>
                        </div>
                        <div class="contact-buttons">
                            <a href="#" class="btn btn-dark">Get Directions</a>
                            <a href="#" class="btn btn-outline">Call Now</a>
                        </div>
                    </div>
                    <div class="contact-map">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.521260322283!2d106.81956135078893!3d-6.194741395501449!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f42871d37759%3A0x2424b962327429c8!2sNational%20Monument!5e0!3m2!1sen!2sid!4v1629273809620!5m2!1sen!2sid" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                    </div>
                </div>
            </div>
        </section>

        <section class="newsletter-section">
            <div class="container">
                <div class="newsletter-content">
                    <h3>Stay Connected</h3>
                    <p>Subscribe to our newsletter for special offers, new menu items, and cafe updates.</p>
                    <form class="newsletter-form">
                        <input type="email" placeholder="Enter your email" required>
                        <button type="submit">Subscribe</button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <footer class="new-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h4 class="footer-logo">Cafe Emmanuel</h4>
                    <p>Your neighborhood destination for exceptional coffee, delicious food, and warm hospitality. Where every cup tells a story.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#home">Home</a></li>
                        <li><a href="product.php">Menu</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact Info</h4>
                    <p>123 Coffee Street</p>
                    <p>Downtown District, City 12345</p>
                    <p>(555) 123-CAFE</p>
                    <p>hello@CafeEmmanuel.com</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>© 2025 Cafe Emmanuel. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <div id="loginModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" id="closeLoginModal">×</span>
      <h2>Login to Cafe Emmanuel</h2>
      <?php if ($login_error): ?><p style="color:red;"><?php echo $login_error; ?></p><?php endif; ?>
      <form id="loginFormModal" method="POST" action="index.php">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <div class="options">
          <label><input type="checkbox" name="remember"> Remember me</label>
          <a href="#">Forgot Password?</a>
        </div>
        <button type="submit" name="login">Login</button>
        <p class="register">Don't you have an account? <a href="#" id="showRegisterModal">Register</a></p>
      </form>
    </div>
  </div>

  <div id="registerModal" class="modal">
      <div class="modal-content">
          <span class="close-btn" id="closeRegisterModal">×</span>
          <h2>Register to CafeEmmanuel</h2>
          <?php if ($register_error): ?><p style="color:red;"><?php echo $register_error; ?></p><?php endif; ?>
          <?php if ($register_success): ?><p style="color:green;"><?php echo $register_success; ?></p><?php endif; ?>
          <form method="POST" action="index.php">
              <input type="text" name="fullname" placeholder="Full Name" required minlength="8">
              <input type="text" name="username" placeholder="Username" required minlength="4">
              <input type="email" name="email" placeholder="Email" required>
              <input type="password" name="password" placeholder="Password" required minlength="8" pattern="^(?=.*[A-Z]).{8,}$" title="Password must be at least 8 characters and contain one capital letter">
              <input type="password" name="confirm_password" placeholder="Confirm Password" required>
              <button type="submit" name="register">Register</button>
              <p class="login">Have an account? <a href="#" id="showLoginModal">Login</a></p>
          </form>
      </div>
  </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            // --- 1. General Setup ---
            const header = document.querySelector('.header');
            const hamburger = document.querySelector('.hamburger');
            const navMenu = document.querySelector('.nav-menu');
            const navLinks = document.querySelectorAll('.nav-link');
            const sections = document.querySelectorAll('section[id]');
            const tabLinks = document.querySelectorAll('.tab-link');
            const menuContents = document.querySelectorAll('.menu-content');

            // --- 2. Header and Navigation Logic ---
            if (header) {
                const handleScroll = () => {
                    if (window.scrollY > 50) {
                        header.classList.add('scrolled');
                    } else {
                        header.classList.remove('scrolled');
                    }
                };
                window.addEventListener('scroll', handleScroll);
            }

            if (hamburger) {
                hamburger.addEventListener('click', () => {
                    hamburger.classList.toggle('active');
                    navMenu.classList.toggle('active');
                });
            }

            navLinks.forEach(link => link.addEventListener('click', () => {
                if (hamburger) {
                    hamburger.classList.remove('active');
                    navMenu.classList.remove('active');
                }
            }));

            // --- 3. Homepage Menu Tabs Logic ---
            tabLinks.forEach(tab => {
                tab.addEventListener('click', () => {
                    tabLinks.forEach(item => item.classList.remove('active'));
                    menuContents.forEach(item => item.classList.remove('active'));

                    const target = document.querySelector(`#${tab.dataset.tab}`);
                    tab.classList.add('active');
                    if (target) {
                        target.classList.add('active');
                    }
                });
            });

            // --- 4. Menu Page Filtering Logic ---
            const filterContainer = document.querySelector('.menu-filters');
            if (filterContainer) {
                const filterButtons = filterContainer.querySelectorAll('.filter-btn');
                const menuItems = document.querySelectorAll('.menu-item-card');

                filterButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        filterButtons.forEach(btn => btn.classList.remove('active'));
                        button.classList.add('active');

                        const filterValue = button.getAttribute('data-filter');

                        menuItems.forEach(item => {
                            if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
                                item.style.display = 'flex';
                            } else {
                                item.style.display = 'none';
                            }
                        });
                    });
                });
            }

            // --- 5. Add to Cart Logic ---
            const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
            addToCartButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const id = button.dataset.id;
                    const name = button.dataset.name;
                    const price = parseFloat(button.dataset.price);
                    const image = button.closest('.menu-item-card').querySelector('img').src;

                    let cart = JSON.parse(localStorage.getItem('cart')) || [];
                    let itemInCart = cart.find(item => item.id === id);

                    if (itemInCart) {
                        itemInCart.quantity++;
                    } else {
                        cart.push({ id, name, price, image, quantity: 1 });
                    }

                    localStorage.setItem('cart', JSON.stringify(cart));
                    alert(`${name} has been added to your order!`);
                });
            });

        });

        function goToProduct() {
          window.location.href = "product.php";
        }

        document.addEventListener("DOMContentLoaded", function() {
            const loginModal = document.getElementById("loginModal");
            const registerModal = document.getElementById("registerModal");
            const loginBtn = document.getElementById("loginModalBtn");
            const closeLoginModal = document.getElementById("closeLoginModal");
            const closeRegisterModal = document.getElementById("closeRegisterModal");
            const showRegisterModal = document.getElementById("showRegisterModal");
            const showLoginModal = document.getElementById("showLoginModal");

            // --- FIXED: Check for login action from URL to auto-open modal ---
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('action') === 'login') {
                if (loginModal) {
                    loginModal.style.display = "block";
                }
            }

            // --- MODAL CONTROLS ---
            if(loginBtn) loginBtn.onclick = () => { loginModal.style.display = "block"; }
            if(closeLoginModal) closeLoginModal.onclick = () => { loginModal.style.display = "none"; }
            if(closeRegisterModal) closeRegisterModal.onclick = () => { registerModal.style.display = "none"; }
            
            window.onclick = (event) => {
                if (event.target == loginModal) loginModal.style.display = "none";
                if (event.target == registerModal) registerModal.style.display = "none";
            }

            if(showRegisterModal) showRegisterModal.onclick = (e) => { e.preventDefault(); loginModal.style.display = "none"; registerModal.style.display = "block"; }
            if(showLoginModal) showLoginModal.onclick = (e) => { e.preventDefault(); registerModal.style.display = "none"; loginModal.style.display = "block"; }

            // --- SEARCH ---
            const searchIcon = document.getElementById('search-icon');
            const searchOverlay = document.getElementById('search-overlay');
            const closeSearchBtn = document.getElementById('close-search');
            const searchInput = document.getElementById('search-input');

            if(searchIcon) {
              searchIcon.addEventListener('click', (e) => { e.preventDefault(); searchOverlay.style.display = 'flex'; searchInput.focus(); });
            }
            if(closeSearchBtn) {
              closeSearchBtn.addEventListener('click', () => { searchOverlay.style.display = 'none'; });
            }
            if(searchInput) {
              searchInput.addEventListener('input', () => {
                  const searchTerm = searchInput.value.toLowerCase();
                  document.querySelectorAll('.product-grid-container .product-card').forEach(card => {
                      const productName = card.dataset.name;
                      card.style.display = productName.includes(searchTerm) ? 'flex' : 'none';
                  });
              });
            }

            // --- PROFILE DROPDOWN ---
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (profileDropdown) {
                profileDropdown.addEventListener('click', function(event) {
                    event.stopPropagation();
                    this.classList.toggle('active');
                });
                window.addEventListener('click', function() {
                    if(profileDropdown.classList.contains('active')) {
                        profileDropdown.classList.remove('active');
                    }
                });
            }
        });
    </script>
</body>
</html>