
<?php
require_once 'auth.php';
require_once 'config.php';

restringirAdmin();

// CONSULTA 1: RESUMO COMERCIAL
$resumo_query = $conn->query("
    SELECT
        SUM(CASE WHEN StatusPedido = 'Confirmado' THEN ValorTotal ELSE 0 END) AS total_confirmado,
        SUM(CASE WHEN StatusPedido = 'Em processamento' THEN ValorTotal ELSE 0 END) AS total_processamento,
        COUNT(DISTINCT codigoVenda) AS total_vendas
    FROM pedido
");

$resumo = $resumo_query ? $resumo_query->fetch_assoc() : [];

// CONSULTA 2: FATURAMENTO MENSAL
$vendas_mes = $conn->query("
    SELECT
        DATE_FORMAT(dataPedido, '%m/%Y') AS mes,
        SUM(ValorTotal) AS total
    FROM pedido
    WHERE StatusPedido != 'Cancelado'
    GROUP BY mes
    ORDER BY MIN(dataPedido) ASC
    LIMIT 6
");

$labels_mes = [];
$valores_mes = [];

if ($vendas_mes) {
    while ($row = $vendas_mes->fetch_assoc()) {
        $labels_mes[] = $row['mes'];
        $valores_mes[] = (float) $row['total'];
    }
}

// CONSULTA 3: PRINCIPAIS CLIENTES
$clientes_rank = $conn->query("
    SELECT
        c.Pnome AS nome,
        SUM(p.ValorTotal) AS total
    FROM pedido p
    JOIN cliente c ON p.idCliente = c.idCliente
    WHERE p.StatusPedido != 'Cancelado'
    GROUP BY c.idCliente, c.Pnome
    ORDER BY total DESC
    LIMIT 5
");

$labels_cli = [];
$valores_cli = [];

if ($clientes_rank) {
    while ($row = $clientes_rank->fetch_assoc()) {
        $labels_cli[] = $row['nome'];
        $valores_cli[] = (float) $row['total'];
    }
}

// DADOS DOS GRÁFICOS
$labels_mes_json = json_encode($labels_mes, JSON_UNESCAPED_UNICODE);
$valores_mes_json = json_encode($valores_mes);

$labels_cli_json = json_encode($labels_cli, JSON_UNESCAPED_UNICODE);
$valores_cli_json = json_encode($valores_cli);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard de Vendas | AWT Sales Manager</title>

    <link rel="icon" type="image/svg+xml" href="favicon.svg">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            width: 100%;
            min-width: 320px;
            overflow-x: hidden;
            -webkit-text-size-adjust: 100%;
        }

        body {
            width: 100%;
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
        }

        main {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 300px;
            min-width: 0;
        }

        canvas {
            max-width: 100%;
        }

        article {
            min-width: 0;
        }

        @media (max-width: 640px) {
            html,
            body {
                width: 100%;
                min-width: 320px;
            }

            main {
                width: 100%;
                padding: 12px !important;
            }

            header {
                padding: 16px !important;
                gap: 16px !important;
                margin-bottom: 24px !important;
            }

            header h1 {
                font-size: 23px !important;
                line-height: 1.3;
            }

            header p {
                overflow-wrap: break-word;
            }

            header a {
                width: 100%;
                min-height: 46px;
                padding: 12px !important;
                font-size: 13px;
            }

            section {
                width: 100%;
                margin-bottom: 24px;
            }

            section h2 {
                font-size: 17px;
            }

            .grid {
                width: 100%;
            }

            article {
                width: 100%;
                padding: 16px !important;
            }

            article p.text-2xl {
                font-size: 23px !important;
                overflow-wrap: anywhere;
            }

            .chart-container {
                height: 260px;
            }

            footer {
                padding: 18px 8px !important;
            }
        }

        @media (max-width: 380px) {
            main {
                padding: 9px !important;
            }

            header h1 {
                font-size: 21px !important;
            }

            article {
                padding: 13px !important;
            }

            .chart-container {
                height: 235px;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-slate-100 text-slate-800">

    <main class="mx-auto w-full max-w-7xl p-4 sm:p-6 lg:p-8">

        <!-- CABEÇALHO -->
        <header class="mb-8 flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">

            <div>
                <div class="mb-2 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-lg font-black text-white">
                        AW
                    </span>

                    <span class="text-sm font-extrabold tracking-wide text-slate-700">
                        AWT Sales Manager
                    </span>
                </div>

                <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-600">
                    Indicadores e desempenho
                </p>

                <h1 class="mt-1 text-2xl font-black text-slate-900 sm:text-3xl">
                    Dashboard de Vendas
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Acompanhe os resultados e o desempenho comercial.
                </p>
            </div>

            <a href="pedidos.php"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-700">

                <i class="fas fa-arrow-left"></i>
                Histórico de vendas
            </a>

        </header>

        <!-- RESUMO COMERCIAL -->
        <section class="mb-8">

            <div class="mb-4">
                <h2 class="text-lg font-extrabold text-slate-900">
                    Resumo comercial
                </h2>

                <p class="text-sm text-slate-500">
                    Visão geral dos pedidos registrados.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

                <!-- PEDIDOS CONFIRMADOS -->
                <article class="rounded-2xl border border-slate-200 border-l-4 border-l-blue-600 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-4 flex items-center justify-between gap-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                            Pedidos confirmados
                        </p>

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <i class="fas fa-check-circle"></i>
                        </span>
                    </div>

                    <p class="text-2xl font-black text-slate-900 sm:text-3xl">
                        R$ <?= number_format((float)($resumo['total_confirmado'] ?? 0), 2, ',', '.') ?>
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Valor total dos pedidos confirmados
                    </p>

                </article>

                <!-- EM PROCESSAMENTO -->
                <article class="rounded-2xl border border-slate-200 border-l-4 border-l-violet-500 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-4 flex items-center justify-between gap-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                            Em processamento
                        </p>

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                            <i class="fas fa-clock"></i>
                        </span>
                    </div>

                    <p class="text-2xl font-black text-slate-900 sm:text-3xl">
                        R$ <?= number_format((float)($resumo['total_processamento'] ?? 0), 2, ',', '.') ?>
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Valor total em processamento
                    </p>

                </article>

                <!-- TOTAL DE VENDAS -->
                <article class="rounded-2xl border border-slate-200 border-l-4 border-l-slate-700 bg-white p-5 shadow-sm sm:col-span-2 sm:p-6 xl:col-span-1">

                    <div class="mb-4 flex items-center justify-between gap-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                            Total de vendas
                        </p>

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                            <i class="fas fa-shopping-cart"></i>
                        </span>
                    </div>

                    <p class="text-2xl font-black text-slate-900 sm:text-3xl">
                        <?= (int)($resumo['total_vendas'] ?? 0) ?>
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Quantidade de vendas registradas
                    </p>

                </article>

            </div>
        </section>

        <!-- ANÁLISE DE DESEMPENHO -->
        <section>

            <div class="mb-4">
                <h2 class="text-lg font-extrabold text-slate-900">
                    Análise de desempenho
                </h2>

                <p class="text-sm text-slate-500">
                    Evolução do faturamento e principais clientes.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

                <!-- GRÁFICO MENSAL -->
                <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-5 flex items-center gap-3">

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                            <i class="fas fa-chart-line"></i>
                        </span>

                        <div>
                            <h3 class="font-extrabold text-slate-900">
                                Desempenho de vendas
                            </h3>

                            <p class="text-xs text-slate-500">
                                Faturamento mensal
                            </p>
                        </div>

                    </div>

                    <div class="chart-container">
                        <canvas id="chartMensal"></canvas>
                    </div>

                </article>

                <!-- GRÁFICO DE CLIENTES -->
                <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

                    <div class="mb-5 flex items-center gap-3">

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                            <i class="fas fa-users"></i>
                        </span>

                        <div>
                            <h3 class="font-extrabold text-slate-900">
                                Principais clientes
                            </h3>

                            <p class="text-xs text-slate-500">
                                Ranking por valor de compras
                            </p>
                        </div>

                    </div>

                    <div class="chart-container">
                        <canvas id="chartCliente"></canvas>
                    </div>

                </article>

            </div>
        </section>

        <!-- RODAPÉ -->
        <footer class="mt-8 border-t border-slate-200 py-5 text-center text-xs text-slate-400">
            AWT Sales Manager · Painel de indicadores comerciais
        </footer>

    </main>

    <!-- GRÁFICOS -->
    <script>
        const labelsMes = <?= $labels_mes_json ?: '[]' ?>;
        const valoresMes = <?= $valores_mes_json ?: '[]' ?>;

        const labelsClientes = <?= $labels_cli_json ?: '[]' ?>;
        const valoresClientes = <?= $valores_cli_json ?: '[]' ?>;

        // GRÁFICO DE FATURAMENTO MENSAL
        new Chart(document.getElementById('chartMensal'), {
            type: 'line',

            data: {
                labels: labelsMes,

                datasets: [{
                    label: 'Faturamento R$',
                    data: valoresMes,

                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',

                    tension: 0.4,
                    fill: true,

                    pointRadius: 5,
                    pointBackgroundColor: '#2563eb'
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    x: {
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true
                        }
                    }
                }
            }
        });

        // GRÁFICO DOS PRINCIPAIS CLIENTES
        new Chart(document.getElementById('chartCliente'), {
            type: 'doughnut',

            data: {
                labels: labelsClientes,

                datasets: [{
                    data: valoresClientes,

                    backgroundColor: [
                        '#2563eb',
                        '#8b5cf6',
                        '#ec4899',
                        '#f59e0b',
                        '#64748b'
                    ],

                    borderWidth: 0,
                    hoverOffset: 12
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                cutout: '70%',

                plugins: {
                    legend: {
                        position: 'bottom',

                        labels: {
                            usePointStyle: true,
                            padding: 16,
                            boxWidth: 10
                        }
                    }
                }
            }
        });
    </script>

</body>
</html>
