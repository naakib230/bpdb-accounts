<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>সেশনের মেয়াদ শেষ | বিউবো অ্যাকাউন্টস পোর্টাল</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfeff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .expired-card {
            max-width: 460px;
            width: 100%;
            border-radius: 16px;
            border: none;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.1);
        }
    </style>
</head>
<body class="p-3">
    <div class="card expired-card bg-white p-4 text-center">
        <div class="mb-3">
            <img src="{{ asset('images/bpdb-logo.png') }}" alt="BPDB" style="width: 64px; height: 64px; object-fit: contain;">
        </div>
        <div class="mb-2">
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill">
                <i class="fa-solid fa-clock-rotate-left me-1"></i>সেশন মেয়াদোত্তীর্ণ (Session Expired)
            </span>
        </div>
        <h4 class="fw-bold text-dark mt-2 mb-2">আপনার সেশনের মেয়াদ শেষ হয়েছে</h4>
        <p class="text-muted small mb-4">
            দীর্ঘক্ষণ নিষ্ক্রিয় থাকার কারণে নিরাপত্তার স্বার্থে পেজটির সেশন মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে পুনরায় লগইন করুন অথবা পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।
        </p>
        <div class="d-grid gap-2">
            <a href="{{ route('login') }}" class="btn btn-success rounded-pill py-2 fw-semibold shadow-sm">
                <i class="fa-solid fa-right-to-bracket me-2"></i>লগইন পেজে ফিরে যান (Go to Login)
            </a>
            <button type="button" onclick="window.location.reload()" class="btn btn-outline-secondary rounded-pill py-2">
                <i class="fa-solid fa-rotate-right me-2"></i>পেজ রিফ্রেশ করুন (Refresh)
            </button>
        </div>
    </div>
</body>
</html>
