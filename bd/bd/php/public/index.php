<?php

require_once __DIR__ . '/../includes/header.php';

$mongoDb = Database::getMongoDb();
$redis = Database::getRedis();

$mongoStatus = $mongoDb !== null;
$redisStatus = $redis !== null;


$totalAtividades = 0;
$totalParticipantes = 0;
$totalInscricoes = 0;

if ($mongoStatus) {
    try {
        $totalAtividades = $mongoDb->atividades->countDocuments();
        $totalParticipantes = $mongoDb->participantes->countDocuments();
        $totalInscricoes = $mongoDb->inscricoes->countDocuments();
    } catch (\Exception $e) {
    }
}
?>

<div class="card" style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); color: white; border: none;">
    <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;">
        Congresso de Análise e Desenvolvimento de Sistemas
    </h1>
    <p style="font-size: 1.1rem; opacity: 0.9; max-width: 800px; line-height: 1.6;">
        Sistema integrado de gestão de eventos acadêmicos utilizando <strong>MongoDB</strong> (dados permanentes e agregações) e <strong>Redis</strong> (cache de alta velocidade, TTL, filas FIFO e ranking de popularidade).
    </p>
</div>


<div class="grid-2">
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>🍃 MongoDB (Documentos)</h3>
            <?php if ($mongoStatus): ?>
                <span class="badge-hit">Conectado (<?= MONGO_DB_NAME ?>)</span>
            <?php else: ?>
                <span class="badge-miss" style="background: #fee2e2; color: #b91c1c;">Desconectado</span>
            <?php endif; ?>
        </div>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.5rem;">
            Responsável por coleções permanentes: <code>eventos</code>, <code>participantes</code>, <code>atividades</code> (Cross-fires, Oficinas, Palestras) e <code>inscricoes</code>.
        </p>
        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border); display: flex; gap: 1.5rem;">
            <div><strong>Atividades:</strong> <?= $totalAtividades ?></div>
            <div><strong>Participantes:</strong> <?= $totalParticipantes ?></div>
            <div><strong>Inscrições:</strong> <?= $totalInscricoes ?></div>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>⚡ Redis (In-Memory Data)</h3>
            <?php if ($redisStatus): ?>
                <span class="badge-hit">Conectado (<?= REDIS_HOST ?>:<?= REDIS_PORT ?>)</span>
            <?php else: ?>
                <span class="badge-miss" style="background: #fee2e2; color: #b91c1c;">Desconectado</span>
            <?php endif; ?>
        </div>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 0.5rem;">
            Responsável por dados temporários: Cache de vagas com TTL (String), Resumo rápido (Hash), Ranking de Popularidade (Sorted Set) e Filas de Espera (List).
        </p>
        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border);">
            <a href="ranking.php" class="btn btn-secondary" style="font-size: 0.85rem;">Ver Ranking & Filas Redis →</a>
        </div>
    </div>
</div>

<h2 style="margin: 1.5rem 0 1rem 0; font-size: 1.3rem;">🚀 Funcionalidades do Protótipo Web</h2>

<div class="grid-3">
    <div class="card">
        <h4 style="color: var(--primary-light); margin-bottom: 0.5rem;">1. Cache Miss vs Cache Hit</h4>
        <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem;">
            Demonstração prática da consulta de vagas de atividades no Redis com expiração automática (TTL).
        </p>
        <a href="atividades.php" class="btn btn-primary">Testar Cache com TTL</a>
    </div>

    <div class="card">
        <h4 style="color: var(--primary-light); margin-bottom: 0.5rem;">2. Cadastro de Aluno</h4>
        <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem;">
            Inserção de novo documento no MongoDB com dados de contato e endereço embutidos.
        </p>
        <a href="participante_cadastrar.php" class="btn btn-primary">Cadastrar Participante</a>
    </div>

    <div class="card">
        <h4 style="color: var(--primary-light); margin-bottom: 0.5rem;">3. Ranking & Fila de Espera</h4>
        <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem;">
            Acompanhe o ranking em tempo real com Redis Sorted Set e alunos em fila de espera FIFO (List).
        </p>
        <a href="ranking.php" class="btn btn-primary">Ver Recursos Redis</a>
    </div>
</div>

<?php if (!$mongoStatus || !$redisStatus): ?>
    <div class="card" style="background-color: #fffbeb; border-color: #fcd34d;">
        <h4 style="color: #b45309;">💡 Nota para Execução Local</h4>
        <p style="font-size: 0.9rem; color: #92400e; margin-top: 0.3rem;">
            Certifique-se de que o <strong>MongoDB</strong> (porta 27017) e o <strong>Redis</strong> (porta 6379) estejam em execução na sua máquina. Você pode popular os dados iniciais via navegador acessando <a href="../config/init_data.php" target="_blank" style="color: #b45309; font-weight: bold;">config/init_data.php</a>.
        </p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
