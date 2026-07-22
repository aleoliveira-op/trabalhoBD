<?php
declare(strict_types=1);

// ============================================================================
// 1. SIMULAÇÃO DE BANCO DE DADOS (MongoDB + Redis)
// Em um cenário real, você substituiria isso por $redis->get(), $mongo->find(), etc.
// ============================================================================

session_start();

// Inicializa a "Base de Dados" na sessão apenas para o protótipo funcionar
if (!isset($_SESSION['oficinas'])) {
    $_SESSION['oficinas'] = [
        1 => ['id' => 1, 'titulo' => 'Planejamento Virtual Ortognático', 'palestrante' => 'Dr. Carlos Mendes', 'vagas' => 2, 'inscritos' => 145],
        2 => ['id' => 2, 'titulo' => 'Reconstrução de ATM', 'palestrante' => 'Dra. Juliana Costa', 'vagas' => 0, 'inscritos' => 210],
        3 => ['id' => 3, 'titulo' => 'Fixação Interna Rígida Avançada', 'palestrante' => 'Dr. Roberto Alves', 'vagas' => 5, 'inscritos' => 80],
        4 => ['id' => 4, 'titulo' => 'Trauma Facial de Alta Energia', 'palestrante' => 'Dra. Fernanda Lima', 'vagas' => 1, 'inscritos' => 190]
    ];
    $_SESSION['fila_espera'] = [
        ['nome' => 'Dr. Marcos Silva', 'atividade' => 'Reconstrução de ATM'],
        ['nome' => 'Dra. Aline Souza', 'atividade' => 'Reconstrução de ATM']
    ];
}

// ============================================================================
// 2. PROCESSAMENTO DE REQUISIÇÕES (POST)
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao_tipo'] ?? '';
    $id = (int) ($_POST['atividade_id'] ?? 0);
    $nome = trim($_POST['participante_nome'] ?? 'Participante Anônimo');

    if (isset($_SESSION['oficinas'][$id])) {
        $oficina = &$_SESSION['oficinas'][$id];

        if ($acao === 'inscrever' && $oficina['vagas'] > 0) {
            // Lógica real: db.inscricoes.insertOne(...) e $redis->zincrby(...)
            $oficina['vagas'] -= 1;
            $oficina['inscritos'] += 1;
            $status = 'sucesso_inscricao';
        } 
        elseif ($acao === 'fila') {
            // Lógica real: $redis->lpush('fila:espera:'.$id, $nome) e $redis->zincrby(...)
            $_SESSION['fila_espera'][] = ['nome' => $nome, 'atividade' => $oficina['titulo']];
            $oficina['inscritos'] += 1;
            $status = 'sucesso_fila';
        } else {
            $status = 'erro';
        }
    } else {
        $status = 'erro_oficina';
    }

    // Padrão POST/Redirect/GET para evitar reenvio de formulário
    header("Location: index.php?status={$status}");
    exit;
}

// ============================================================================
// 3. PREPARAÇÃO DE DADOS PARA A VIEW (GET)
// ============================================================================

$status_msg = $_GET['status'] ?? '';
$mensagens = [
    'sucesso_inscricao' => '✅ Inscrição confirmada! (Cache e Banco atualizados)',
    'sucesso_fila'      => '⏳ Adicionado à Fila de Espera com sucesso! (Redis List)',
    'erro'              => '❌ Erro ao processar a solicitação. Vagas esgotadas?',
    'erro_oficina'      => '❌ Oficina não encontrada.'
];
$mensagem_exibir = $mensagens[$status_msg] ?? '';

// Preparando o Ranking (Simula o ZREVRANGE do Redis)
$ranking = $_SESSION['oficinas'];
usort($ranking, function($a, $b) {
    return $b['inscritos'] <=> $a['inscritos'];
});

$oficinas = $_SESSION['oficinas'];
$fila_espera = $_SESSION['fila_espera'];
$hora_cache = date('H:i:s');

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>I Congresso de Cirurgia Bucomaxilofacial - UFMG</title>
    <style>
        :root {
            --primary-color: #ba0c2f;
            --secondary-color: #0f172a;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --success: #10b981;
            --warning: #f59e0b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--bg-light); color: var(--text-dark); }
        
        header {
            background-color: var(--secondary-color); color: white; padding: 1rem 5%;
            display: flex; justify-content: space-between; align-items: center;
            position: sticky; top: 0; z-index: 100; border-bottom: 4px solid var(--primary-color);
        }
        header h1 { font-size: 1.5rem; display: flex; align-items: center; gap: 10px; }
        
        .hero {
            background: linear-gradient(rgba(15, 23, 42, 0.8), rgba(15, 23, 42, 0.9)), url('https://images.unsplash.com/photo-1551076805-e1869043e560?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80') center/cover;
            color: white; padding: 4rem 5%; text-align: center;
        }
        .hero h2 { font-size: 2.5rem; margin-bottom: 10px; color: #f1f5f9; }
        .hero p { font-size: 1.2rem; margin-bottom: 20px; color: #cbd5e1; }
        
        .container { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; padding: 3rem 5%; }
        @media (max-width: 768px) { .container { grid-template-columns: 1fr; } }
        
        .section-title {
            font-size: 1.5rem; margin-bottom: 1.5rem; color: var(--secondary-color);
            border-bottom: 2px solid var(--primary-color); padding-bottom: 5px; display: inline-block;
        }
        
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 8px; font-weight: bold; text-align: center; }
        .alert-info { background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        
        .grid-oficinas { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; }
        .card {
            background: white; border-radius: 8px; padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border-top: 4px solid var(--secondary-color);
        }
        .card h3 { margin-bottom: 10px; color: var(--primary-color); }
        .palestrante { font-size: 0.9rem; color: #64748b; margin-bottom: 15px; font-weight: bold; }
        
        .badge-cache {
            background-color: #e0f2fe; color: #0369a1; padding: 4px 8px;
            border-radius: 4px; font-size: 0.8rem; display: inline-block; margin-bottom: 15px; font-weight: bold;
        }
        
        .vagas-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; font-size: 0.95rem; }
        
        .btn { width: 100%; padding: 10px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; color: white; margin-top: 10px;}
        .btn-inscrever { background-color: var(--success); }
        .btn-fila { background-color: var(--warning); }
        
        .sidebar .card { margin-bottom: 2rem; border-top: 4px solid var(--primary-color); }
        .ranking-list, .fila-list { list-style: none; }
        .ranking-list li, .fila-list li { padding: 10px 0; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .ranking-list li:last-child, .fila-list li:last-child { border-bottom: none; }
        .ranking-score { background: var(--secondary-color); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; }
        .tag-fila { font-size: 0.8rem; color: var(--primary-color); background: #fee2e2; padding: 2px 6px; border-radius: 4px; }
        
        /* Modal PHP (Formulário) */
        .modal {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000;
        }
        .modal:target { display: flex; } /* Ativa via âncora do CSS */
        .modal-content { background: white; padding: 2rem; border-radius: 8px; width: 90%; max-width: 400px; position: relative;}
        .modal input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; }
        .close-btn { position: absolute; top: 15px; right: 20px; text-decoration: none; color: #333; font-weight: bold; font-size: 1.2rem;}
    </style>
</head>
<body>

    <header>
        <h1>🔬 CCTBMF - UFMG</h1>
        <nav>
            <span id="user-session">Acesso PHP Backend</span>
        </nav>
    </header>

    <section class="hero">
        <h2>I Congresso de Cirurgia e Traumatologia Bucomaxilofacial</h2>
        <p>Universidade Federal de Minas Gerais - Inovação e Tecnologia em Saúde</p>
        <p><em>Sistemas otimizados por MongoDB e Redis</em></p>
    </section>

    <div class="container">
        <!-- Coluna Principal -->
        <main>
            <?php if ($mensagem_exibir !== ''): ?>
                <div class="alert alert-info">
                    <?= htmlspecialchars($mensagem_exibir) ?>
                </div>
            <?php endif; ?>

            <h2 class="section-title">Oficinas e Workshops Oficiais</h2>
            <div class="grid-oficinas">
                
                <?php foreach ($oficinas as $oficina): ?>
                    <?php $isEsgotado = ($oficina['vagas'] <= 0); ?>
                    <div class="card">
                        <h3><?= htmlspecialchars($oficina['titulo']) ?></h3>
                        <p class="palestrante">👨‍⚕️ <?= htmlspecialchars($oficina['palestrante']) ?></p>
                        <span class="badge-cache">⚡ Cache Lido: <?= $hora_cache ?></span>
                        
                        <div class="vagas-info">
                            <span style="color: <?= $isEsgotado ? 'var(--primary-color)' : 'var(--text-dark)' ?>">
                                <strong>Vagas:</strong> <?= $isEsgotado ? 'Esgotado' : $oficina['vagas'] ?>
                            </span>
                            <span><strong>Inscritos:</strong> <?= $oficina['inscritos'] ?></span>
                        </div>

                        <!-- Botão que abre o modal correspondente -->
                        <a href="#modal-<?= $oficina['id'] ?>" style="text-decoration: none;">
                            <?php if (!$isEsgotado): ?>
                                <button class="btn btn-inscrever">Garantir Vaga</button>
                            <?php else: ?>
                                <button class="btn btn-fila">Entrar na Fila de Espera</button>
                            <?php endif; ?>
                        </a>
                    </div>

                    <!-- Modal Específico para esta Oficina -->
                    <div class="modal" id="modal-<?= $oficina['id'] ?>">
                        <div class="modal-content">
                            <a href="#" class="close-btn">&times;</a>
                            <h3><?= !$isEsgotado ? 'Confirmar Vaga' : 'Fila de Espera' ?></h3>
                            <p style="font-size: 0.9rem; margin-top: 10px; color: #666;">
                                Atividade: <strong><?= htmlspecialchars($oficina['titulo']) ?></strong>
                            </p>
                            
                            <form method="POST" action="index.php">
                                <input type="text" name="participante_nome" placeholder="Dr(a). Seu Nome" required>
                                <input type="hidden" name="atividade_id" value="<?= $oficina['id'] ?>">
                                <input type="hidden" name="acao_tipo" value="<?= !$isEsgotado ? 'inscrever' : 'fila' ?>">
                                
                                <button type="submit" class="btn <?= !$isEsgotado ? 'btn-inscrever' : 'btn-fila' ?>">
                                    Confirmar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </main>

        <!-- Coluna Lateral -->
        <aside class="sidebar">
            <div class="card">
                <h3 style="color: var(--secondary-color)">🔥 Top Atividades (Ranking)</h3>
                <p style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">Simula Redis Sorted Set</p>
                <ul class="ranking-list">
                    <?php $pos = 1; foreach ($ranking as $item): ?>
                        <li>
                            <span><strong><?= $pos++ ?>º</strong> <?= htmlspecialchars($item['titulo']) ?></span>
                            <span class="ranking-score"><?= $item['inscritos'] ?> pts</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="card">
                <h3 style="color: var(--primary-color)">⏳ Fila de Espera Atual</h3>
                <p style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">Simula Redis List</p>
                <ul class="fila-list">
                    <?php if (empty($fila_espera)): ?>
                        <li><span style="color: #999; font-size: 0.9rem;">Ninguém na fila de espera.</span></li>
                    <?php else: ?>
                        <?php foreach ($fila_espera as $fila): ?>
                            <li>
                                <span><?= htmlspecialchars($fila['nome']) ?></span>
                                <span class="tag-fila"><?= htmlspecialchars($fila['atividade']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </aside>
    </div>
</body>
</html>