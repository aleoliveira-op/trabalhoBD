<?php
/**
 * ==============================================================================
 * TRABALHO PRÁTICO - BANCO DE DADOS 2 (IFMG CAMPUS OURO PRETO)
 * CURSO: Análise e Desenvolvimento de Sistemas (ADS)
 * CENÁRIO: Congresso Acadêmico de ADS (CONADS 2026)
 * ARQUIVO: php/public/ranking.php
 * OBJETIVO: Exibir Recursos do Redis (Sorted Sets, Lists, Hashes e Strings com TTL)
 * ==============================================================================
 */

require_once __DIR__ . '/../includes/header.php';

$redis = Database::getRedis();

$rankingPopulares = [];
$filasEspera = [];
$resumosHashes = [];

if ($redis) {
    try {

        if (method_exists($redis, 'zrevrange')) {
            $rawRanking = $redis->zrevrange('ranking:atividades:populares', 0, -1, ['WITHSCORES' => true]);
            if (is_array($rawRanking)) {
                $rankingPopulares = $rawRanking;
            }
        }

        $chavesFilas = ['104', '103', '101'];
        foreach ($chavesFilas as $idAtiv) {
            $chaveFila = "fila:espera:atividade:{$idAtiv}";
            $alunosFila = $redis->lrange($chaveFila, 0, -1);
            if (!empty($alunosFila)) {
                $filasEspera[$idAtiv] = $alunosFila;
            }
        }


        $chavesHashes = ['101', '103', '104'];
        foreach ($chavesHashes as $idAtiv) {
            $chaveHash = "resumo:atividade:{$idAtiv}";
            $resumo = $redis->hgetall($chaveHash);
            if (!empty($resumo)) {
                $resumosHashes[$idAtiv] = $resumo;
            }
        }
    } catch (\Exception $e) {
        $_SESSION['mensagem_erro'] = "Erro ao ler estruturas do Redis: " . $e->getMessage();
    }
}
?>

<div style="margin-bottom: 1.5rem;">
    <h1 style="font-size: 1.8rem; color: var(--primary);">Estruturas de Dados no Redis</h1>
    <p style="color: var(--text-muted); font-size: 0.95rem;">
        Visualização prática de <strong>Sorted Sets</strong> (Ranking), <strong>Lists</strong> (Filas FIFO) e <strong>Hashes</strong> (Resumos em Memória).
    </p>
</div>

<?php if (!$redis): ?>
    <div class="card" style="background-color: #fee2e2; border-color: #fca5a5; text-align: center; padding: 2rem;">
        <h3 style="color: #991b1b;">⚠️ Servidor Redis Desconectado</h3>
        <p style="color: #7f1d1d; margin-top: 0.5rem;">
            Inicie o serviço do Redis na porta 6379 ou popule os dados de teste em <a href="../config/init_data.php" style="color: #991b1b; font-weight: bold;">config/init_data.php</a>.
        </p>
    </div>
<?php else: ?>

<div class="grid-2">
   
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h2 style="font-size: 1.25rem; color: var(--primary);">
                🏆 Ranking de Popularidade (Sorted Set)
            </h2>
            <span style="font-size: 0.75rem; background: #e0f2fe; color: #0369a1; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: bold;">
                ZSET Redis
            </span>
        </div>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
            Ordenado automaticamente pelo Redis com base na pontuação (Score = acessos / inscrições).
        </p>

        <?php if (empty($rankingPopulares)): ?>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Nenhuma atividade no ranking do Redis ainda.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Posição</th>
                        <th>Atividade / Item</th>
                        <th style="text-align: right;">Score (Pontos)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $posicao = 1; 
                        foreach ($rankingPopulares as $item => $score): 
                    ?>
                        <tr>
                            <td>
                                <strong>#<?= $posicao ?></strong>
                                <?php if ($posicao == 1): ?> 🥇 <?php elseif ($posicao == 2): ?> 🥈 <?php elseif ($posicao == 3): ?> 🥉 <?php endif; ?>
                            </td>
                            <td style="font-size: 0.9rem;">
                                <?= htmlspecialchars($item) ?>
                            </td>
                            <td style="text-align: right; font-weight: 800; color: var(--primary-light);">
                                <?= (int)$score ?>
                            </td>
                        </tr>
                    <?php 
                        $posicao++;
                        endforeach; 
                    ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

 
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h2 style="font-size: 1.25rem; color: var(--primary);">
                ⏳ Filas de Espera (Lists FIFO)
            </h2>
            <span style="font-size: 0.75rem; background: #fef3c7; color: #92400e; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: bold;">
                LIST Redis
            </span>
        </div>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
            Alunos aguardando liberação de vagas em oficinas esgotadas (Ordem de chegada FIFO).
        </p>

        <?php if (empty($filasEspera)): ?>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Nenhuma fila de espera ativa no momento.</p>
        <?php else: ?>
            <?php foreach ($filasEspera as $idAtiv => $alunos): ?>
                <div style="background-color: #f8fafc; border: 1px solid var(--border); padding: 0.85rem; border-radius: 8px; margin-bottom: 1rem;">
                    <strong style="color: var(--text-dark); font-size: 0.9rem;">
                        📍 Fila da Atividade <?= htmlspecialchars($idAtiv) ?> (<code>fila:espera:atividade:<?= htmlspecialchars($idAtiv) ?></code>)
                    </strong>
                    <ol style="margin-left: 1.2rem; margin-top: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                        <?php foreach ($alunos as $aluno): ?>
                            <li><?= htmlspecialchars($aluno) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h2 style="font-size: 1.25rem; color: var(--primary);">
            🗂️ Resumos Rápidos de Atividades (Hashes Redis)
        </h2>
        <span style="font-size: 0.75rem; background: #dcfce7; color: #166534; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: bold;">
            HASH Redis
        </span>
    </div>

    <?php if (empty($resumosHashes)): ?>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Nenhum resumo hash carregado no Redis.</p>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($resumosHashes as $idAtiv => $hash): ?>
                <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px dashed var(--border);">
                    <div style="font-size: 0.8rem; font-weight: bold; color: var(--primary-light);">
                        🔑 resumo:atividade:<?= htmlspecialchars($idAtiv) ?>
                    </div>
                    <h4 style="font-size: 1rem; margin: 0.4rem 0;"><?= htmlspecialchars($hash['titulo'] ?? 'Atividade') ?></h4>
                    <div style="font-size: 0.82rem; color: var(--text-muted);">
                        <strong>Tipo:</strong> <?= htmlspecialchars($hash['tipo'] ?? 'N/A') ?><br>
                        <strong>Palestrante:</strong> <?= htmlspecialchars($hash['palestrante'] ?? 'N/A') ?><br>
                        <strong>Local:</strong> <?= htmlspecialchars($hash['local'] ?? 'N/A') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
