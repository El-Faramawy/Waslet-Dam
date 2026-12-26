<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - ليس لديك صلاحيات</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Cairo', Tahoma, Arial, sans-serif;
            background: #f4f7f6;
            color: #1f2937;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            max-width: 480px;
            width: 100%;
            padding: 40px 32px;
            text-align: center;
            border-top: 5px solid #dc3545;
        }
        .code {
            font-size: 64px;
            font-weight: 800;
            color: #dc3545;
            line-height: 1;
            margin-bottom: 12px;
        }
        h1 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 12px;
            color: #111827;
        }
        p {
            font-size: 15px;
            color: #6b7280;
            line-height: 1.7;
            margin-bottom: 28px;
        }
        .actions {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 10px 22px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: opacity 0.2s ease;
        }
        .btn:hover { opacity: 0.9; }
        .btn-primary {
            background: #2E5A1C;
            color: #ffffff;
        }
        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">403</div>
        <h1>ليس لديك صلاحيات</h1>
        <p>{{ $exception->getMessage() ?: 'عذراً، ليس لديك صلاحيات كافية للوصول إلى هذه الصفحة أو تنفيذ هذا الإجراء.' }}</p>
        <div class="actions">
            @if(admin()->check())
                <a href="{{ route('admin.home') }}" class="btn btn-primary">العودة للرئيسية</a>
            @endif
            <button type="button" onclick="history.back()" class="btn btn-secondary">رجوع</button>
        </div>
    </div>
</body>
</html>
