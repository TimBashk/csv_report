<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Отчёты')</title>
    <style>
        :root {
            --border: #d8dde3;
            --muted: #6b7280;
            --error-bg: #fdecec;
            --error-text: #b3261e;
        }

        body {
            margin: 0;
            padding: 32px 24px;
            font-family: system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
            font-size: 14px;
            color: #1f2328;
            background: #f6f7f9;
        }

        main {
            max-width: 1100px;
            margin: 0 auto;
        }

        h1 {
            font-size: 22px;
            margin: 0 0 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border: 1px solid var(--border);
        }

        th,
        td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        th {
            background: #eef1f4;
            font-weight: 600;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tr.process-failed td {
            background: var(--error-bg);
            color: var(--error-text);
        }

        td.empty {
            text-align: center;
            color: var(--muted);
            padding: 24px;
        }

        .muted {
            color: var(--muted);
        }

        .pagination {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 16px;
        }

        .pagination-link {
            padding: 6px 12px;
            border: 1px solid var(--border);
            border-radius: 4px;
            background: #fff;
            color: #1f2328;
            text-decoration: none;
        }

        .pagination-link:hover {
            background: #eef1f4;
        }

        .pagination-link.is-disabled {
            color: var(--muted);
            background: #f2f4f6;
        }

        .pagination-status {
            color: #1f2328;
        }
    </style>
</head>
<body>
<main>
    @yield('content')
</main>
</body>
</html>
