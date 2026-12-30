
<?php
require_once 'auth.php';
require_once 'config.php';

restringirAdmin();

// ==========================================
// 1. CARDS DE RESUMO
// ==========================================
$resumo_query = $conn->query("
    SELECT
        SUM(CASE
            WHEN StatusPedido = 'Confirmado'
            THEN ValorTotal ELSE 0
        END) AS total_confirmado,

        SUM(CASE
            WHEN StatusPedido = 'Em Processamento'
            THEN ValorTotal ELSE 0
        END) AS total_processamento,

        COUNT(DISTINCT codigoVenda) AS total_pedidos

    FROM pedido
");

$resumo = $resumo_query
    ? $resumo_query->fetch_assoc()
    : [];

$total_confirmado = (float)($resumo['total_confirmado'] ?? 0);
$total_processamento = (float)($resumo['total_processamento'] ?? 0);
$total_pedidos = (int)($resumo['total_pedidos'] ?? 0);


// ==========================================
// 2. FATURAMENTO MENSAL
// ==========================================
$labels_mes = [];
$valores_mes = [];

$mensal_query = $conn->query("
    SELECT
        DATE_FORMAT(dataPedido, '%m/%Y') AS mes,
        SUM(ValorTotal) AS total
    FROM pedido
    WHERE StatusPedido != 'Cancelado'
    GROUP BY mes
    ORDER BY MIN(dataPedido) ASC
    LIMIT 6
");

if ($mensal_query) {
    while ($row = $mensal_query->fetch_assoc()) {
        $labels_mes[] = $row['mes'];
        $valores_mes[] = (float)$row['total'];
    }
}


// ==========================================
// 3. TOP CLIENTES
// ==========================================
$labels_cli = [];
$valores_cli = [];

$clientes_query = $conn->query("
    SELECT
        c.Pnome AS cliente,
        SUM(p.ValorTotal) AS total
    FROM pedido p
    INNER JOIN cliente c
        ON c.idCliente = p.idCliente
    WHERE p.StatusPedido != 'Cancelado'
    GROUP BY c.idCliente, c.Pnome
    ORDER BY total DESC
    LIMIT 5
");

if ($clientes_query) {
    while ($row = $clientes_query->fetch_assoc()) {
        $labels_cli[] = $row['cliente'];
        $valores_cli[] = (float)$row['total'];
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestão de Vendas</title>

    <link rel="icon" href="favicon.svg">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            width: 100%;
            min-width: 320px;
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: 100%;
        }

        body {
            width: 100%;
            min-width: 320px;
            margin: 0;
            padding: 0;
            background: #f1f5f9;
            color: #1e293b;
            font-family: 'Inter', sans-serif;
            font-size: 16px;
        }

        .page {
            width: 100%;
            max-width: 1500px;
            margin: 0 auto;
            padding: 32px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
        }

        .header p {
            margin: 7px 0 0;
            color: #64748b;
            font-size: 14px;
        }

        .history-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 46px;
            padding: 12px 20px;
            border-radius: 10px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: background .2s;
        }

        .history-button:hover {
            background: #1d4ed8;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
            margin-bottom: 28px;
        }

        .summary-card {
            min-width: 0;
            padding: 25px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .05);
            border: 1px solid #e2e8f0;
        }

        .summary-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .summary-label {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
        }

        .summary-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            flex-shrink: 0;
            border-radius: 12px;
            font-size: 19px;
        }

        .icon-green {
            background: #dcfce7;
            color: #16a34a;
        }

        .icon-yellow {
            background: #fef3c7;
            color: #d97706;
        }

        .icon-blue {
            background: #dbeafe;
            color: #2563eb;
        }

        .summary-value {
            margin-top: 17px;
            color: #0f172a;
            font-size: 27px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .summary-description {
            margin-top: 7px;
            color: #94a3b8;
            font-size: 12px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .chart-card {
            min-width: 0;
            padding: 24px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .05);
        }

        .chart-title {
            margin: 0 0 20px;
            color: #0f172a;
            font-size: 17px;
            font-weight: 700;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 310px;
        }

        .empty-chart {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #94a3b8;
            font-size: 14px;
            text-align: center;
        }

        @media (max-width: 900px) {
            .page {
                padding: 24px;
            }

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            body {
                font-size: 16px;
            }

            .page {
                width: 100%;
                max-width: none;
                padding: 20px 15px 30px;
            }

            .header {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
                margin-bottom: 23px;
            }

            .header h1 {
                font-size: 25px;
                line-height: 1.3;
            }

            .header p {
                font-size: 14px;
                line-height: 1.5;
            }

            .history-button {
                width: 100%;
                min-height: 49px;
                font-size: 15px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 14px;
                margin-bottom: 20px;
            }

            .summary-card {
                padding: 21px;
                border-radius: 14px;
            }

            .summary-label {
                font-size: 14px;
            }

            .summary-icon {
                width: 44px;
                height: 44px;
            }

            .summary-value {
                margin-top: 13px;
                font-size: 26px;
            }

            .summary-description {
                font-size: 12px;
            }

            .charts-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .chart-card {
                width: 100%;
                padding: 19px 15px;
                border-radius: 14px;
            }

            .chart-title {
                font-size: 16px;
                margin-bottom: 15px;
            }

            .chart-container {
                height: 270px;
            }
        }

        @media (max-width: 360px) {
            .page {
                padding-left: 12px;
                padding-right: 12px;
            }

            .summary-value {
                font-size: 23px;
            }

            .chart-container {
                height: 245px;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <header class="header">
        <div>
            <h1>Gestão de Vendas</h1>
            <p>Acompanhe o desempenho e os resultados das suas vendas.</p>
        </div>

        <a href="pedidos.php" class="history-button">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Histórico de vendas
        </a>
    </header>


    <!-- CARDS DE RESUMO -->
    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-label">Vendas confirmadas</span>

                <div class="summary-icon icon-green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="summary-value">
                R$ <?= number_format($total_confirmado, 2, ',', '.') ?>
            </div>

            <div class="summary-description">
                Total em pedidos confirmados
            </div>
        </div>


        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-label">Em processamento</span>

                <div class="summary-icon icon-yellow">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
            </div>

            <div class="summary-value">
                R$ <?= number_format($total_processamento, 2, ',', '.') ?>
            </div>

            <div class="summary-description">
                Valor de pedidos em processamento
            </div>
        </div>


        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-label">Total de pedidos</span>

                <div class="summary-icon icon-blue">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
            </div>

            <div class="summary-value">
                <?= number_format($total_pedidos, 0, ',', '.') ?>
            </div>

            <div class="summary-description">
                Pedidos registrados no sistema
            </div>
        </div>

    </section>


    <!-- GRÁFICOS -->
    <section class="charts-grid">

        <div class="chart-card">
            <h2 class="chart-title">
                <i class="fa-solid fa-chart-line" style="color:#2563eb;"></i>
                Faturamento mensal
            </h2>

            <div class="chart-container">
                <?php if (count($labels_mes) > 0): ?>
                    <canvas id="chartMensal"></canvas>
                <?php else: ?>
                    <div class="empty-chart">
                        Nenhum dado de faturamento disponível.
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <div class="chart-card">
            <h2 class="chart-title">
                <i class="fa-solid fa-chart-pie" style="color:#7c3aed;"></i>
                Principais clientes
            </h2>

            <div class="chart-container">
                <?php if (count($labels_cli) > 0): ?>
                    <canvas id="chartCliente"></canvas>
                <?php else: ?>
                    <div class="empty-chart">
                        Nenhum dado de clientes disponível.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </section>

</div>


<script>
const labelsMes = <?= json_encode($labels_mes, JSON_UNESCAPED_UNICODE) ?>;
const valoresMes = <?= json_encode($valores_mes) ?>;

const labelsCli = <?= json_encode($labels_cli, JSON_UNESCAPED_UNICODE) ?>;
const valoresCli = <?= json_encode($valores_cli) ?>;


// GRÁFICO DE FATURAMENTO MENSAL
const mensalCanvas = document.getElementById('chartMensal');

if (mensalCanvas) {
    new Chart(mensalCanvas, {
        type: 'line',

        data: {
            labels: labelsMes,

            datasets: [{
                label: 'Faturamento',
                data: valoresMes,

                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.12)',

                borderWidth: 3,
                fill: true,
                tension: 0.4,

                pointBackgroundColor: '#2563eb',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' R$ ' +
                                Number(context.raw).toLocaleString('pt-BR', {
                                    minimumFractionDigits: 2
                                });
                        }
                    }
                }
            },

            scales: {
                y: {
                    beginAtZero: true,

                    ticks: {
                        callback: function(value) {
                            return 'R$ ' +
                                Number(value).toLocaleString('pt-BR');
                        }
                    },

                    grid: {
                        color: '#f1f5f9'
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}


// GRÁFICO DOS PRINCIPAIS CLIENTES
const clienteCanvas = document.getElementById('chartCliente');

if (clienteCanvas) {
    new Chart(clienteCanvas, {
        type: 'doughnut',

        data: {
            labels: labelsCli,

            datasets: [{
                data: valoresCli,

                backgroundColor: [
                    '#2563eb',
                    '#7c3aed',
                    '#06b6d4',
                    '#f59e0b',
                    '#10b981'
                ],

                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom',

                    labels: {
                        padding: 18,
                        usePointStyle: true,
                        font: {
                            family: 'Inter',
                            size: 12
                        }
                    }
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': R$ ' +
                                Number(context.raw).toLocaleString('pt-BR', {
                                    minimumFractionDigits: 2
                                });
                        }
                    }
                }
            },

            cutout: '62%'
        }
    });
}
</script>

</body>
</html>
