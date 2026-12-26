<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ setting()->name ?? 'وصلة دم' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Cairo', system-ui, sans-serif;
            background: #f8f9fa;
            color: #1f2933;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .card {
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(31, 41, 51, 0.08);
            max-width: 520px;
            width: 100%;
            padding: 40px 32px;
            text-align: center;
            border-top: 5px solid #c62828;
        }

        h1 {
            font-size: 28px;
            font-weight: 800;
            color: #c62828;
            margin-bottom: 10px;
        }

        p {
            color: #6b7280;
            margin-bottom: 24px;
            line-height: 1.7;
        }

        a.btn {
            display: inline-block;
            background: #c62828;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            padding: 12px 28px;
            border-radius: 12px;
        }

        a.btn:hover {
            background: #8e1b1b;
        }
    </style>
</head>

<body>
    <div class="card">
        <h1>{{ setting()->name ?? 'وصلة دم' }}</h1>
        <p>المشروع يعمل بنجاح على Laravel 13 مع قاعدة بيانات MySQL.</p>
        <a href="{{ route('login') }}" class="btn">الدخول إلى لوحة تحكم الأدمن</a>
    </div>
</body>

</html>