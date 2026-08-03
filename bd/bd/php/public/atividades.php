<?php

require_once __DIR__ . '/../includes/header.php';

$mongoDb = Database::getMongoDb();
$redis = Database::getRedis();

if (isset($_GET['limpar_cache_id']) && $redis) {
    $idLimpar = $_GET['limpar_cache_id'];
    $redis->del("cache:vagas:atividade:{$idLimpar}");
    $_SESSION['mensagem_sucesso'] = "Cache da atividade {$idLimpar} limpo no Redis! O próximo acesso será um CACHE MISS.";
    header("Location: atividades.php");
    exit;
}

$filtroTipo = $_GET['tipo'] ?? 'todos';

$atividades = [];
$statusCache = []; 

if ($mongoDb) {
    $query = [];
    if ($filtroTipo !== 'todos') {
        $query['tipo'] = $filtroTipo;
    }

    try {
        $cursor = $mongoDb->atividades->find($query);
        
        foreach ($cursor as $doc) {
            $idAtividade = (string)$doc['_id'];
            $vagasMongo = $doc['vagas_disponiveis'];

            $origemDado = "MongoDB";
            $isCacheHit = false;
            $ttlRestante = 0;
            $vagasExibidas = $vagasMongo;

            if ($redis) {
                $chaveCache = "cache:vagas:atividade:{$idAtividade}";
                
                $valorCache = $redis->get($chaveCache);

                if ($valorCache !== null && $valorCache !== false) {
                    $origemDado = "Redis Cache";
                    $isCacheHit = true;
                    $vagasExibidas = (int)$valorCache;
                    $ttlRestante = $redis->ttl($chaveCache);
                } else {
                    $redis->setex($chaveCache, 60, (string)$vagasMongo);
                    $origemDado = "MongoDB (Gravado no Redis Cache por 60s)";
                    $isCacheHit = false;
                    $ttlRestante = 60;
                }
            }

            $atividades[] = [
                'doc' => $doc,
                'is_hit' => $isCacheHit,
                'origem' => $origemDado,
                'vagas' => $vagasExibidas,
                'ttl' => $ttlRestante
            ];
        }
    } catch (\Exception $e) {
        $_SESSION['mensagem_erro'] = "Erro ao conectar ao MongoDB: " . $e->getMessage();
    }
}
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.8rem; color: var(--primary);">Atividades do Congresso & Demonstração de Cache</h1>
        <p style="color: var(--text-muted); font-size: 0.95rem;">
            Exibição de Palestras, Oficinas e Cross-fires com controle de vagas utilizando <strong>Cache Redis (TTL)</strong>.
        </p>
    </div>
    
    <div style="display: flex; gap: 0.5rem;">
        <a href="atividades.php?tipo=todos" class="btn <?= $filtroTipo === 'todos' ? 'btn-primary' : 'btn-secondary' ?>">Todas</a>
        <a href="atividades.php?tipo=Cross-fire" class="btn <?= $filtroTipo === 'Cross-fire' ? 'btn-primary' : 'btn-secondary' ?>">Cross-fire</a>
        <a href="atividades.php?tipo=Oficina" class="btn <?= $filtroTipo === 'Oficina' ? 'btn-primary' : 'btn-secondary' ?>">Oficinas</a>
        <a href="atividades.php?tipo=Palestra" class="btn <?= $filtroTipo === 'Palestra' ? 'btn-primary' : 'btn-secondary' ?>">Palestras</a>
    </div>
</div>

<div class="card" style="background-color: #f0f9ff; border-color: #bae6fd;">
    <h3 style="color: #0369a1; font-size: 1.1rem; margin-bottom: 0.5rem;">📊 Entenda a Demonstração de Cache (Requisito 5.1 & Desafio PHP):</h3>
    <ul style="margin-left: 1.2rem; font-size: 0.9rem; color: #0c4a6e; line-height: 1.6;">
        <li><span class="badge-miss">⚡ CACHE MISS (Amarelo)</span>: Significa que a chave não existia no Redis. O sistema buscou no MongoDB e gravou a resposta no Redis com um <strong>TTL (tempo de expiração) de 60 segundos</strong>.</li>
        <li><span class="badge-hit">🟢 CACHE HIT (Verde)</span>: Significa que a consulta foi respondida diretamente pela memória ultrarrápida do Redis, mostrando os segundos restantes do TTL!</li>
        <li>Clique em <strong>"Limpar Cache Redis"</strong> em qualquer atividade para forçar um <em>Cache Miss</em> no próximo carregamento.</li>
    </ul>
</div>

<?php if (empty($atividades)): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <h3>Nenhuma atividade encontrada no MongoDB.</h3>
        <p style="color: var(--text-muted); margin-top: 0.5rem;">
            Execute o script <code>mongodb/01_dados.js</code> no mongosh ou acesse <a href="../config/init_data.php">config/init_data.php</a>.
        </p>
    </div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($atividades as $item): ?>
            <?php 
                $doc = $item['doc']; 
                $idAtiv = (string)$doc['_id'];
                $isHit = $item['is_hit'];
            ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <!-- Badge do Tipo + Status do Cache -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem; gap: 0.5rem;">
                        <span style="background: #e2e8f0; color: #334155; font-size: 0.75rem; font-weight: 700; padding: 0.25rem 0.5rem; border-radius: 4px; text-transform: uppercase;">
                            <?= htmlspecialchars($doc['tipo']) ?>
                        </span>

                        <?php if ($redis): ?>
                            <?php if ($isHit): ?>
                                <span class="badge-hit">
                                    🟢 CACHE HIT (Redis) <span class="badge-ttl">TTL: <?= $item['ttl'] ?>s</span>
                                </span>
                            <?php else: ?>
                                <span class="badge-miss">
                                    ⚡ CACHE MISS (Mongo -> Redis)
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <h3 style="font-size: 1.15rem; color: var(--text-dark); margin-bottom: 0.5rem; line-height: 1.4;">
                        <?= htmlspecialchars($doc['titulo']) ?>
                    </h3>

                    <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: 1rem; line-height: 1.5;">
                        <?= htmlspecialchars($doc['descricao'] ?? '') ?>
                    </p>

                    <!-- Detalhes Embutidos (Palestrante & Ferramentas) -->
                    <div style="background-color: #f8fafc; padding: 0.75rem; border-radius: 6px; font-size: 0.85rem; margin-bottom: 1rem; border: 1px dashed var(--border);">
                        <div><strong>👤 Palestrante/Dev:</strong> <?= htmlspecialchars($doc['palestrante']['nome'] ?? 'A definir') ?></div>
                        <?php if (!empty($doc['ferramentas_comparadas'])): ?>
                            <div style="margin-top: 0.3rem;">
                                <strong>🛠️ Ferramentas:</strong> 
                                <?= implode(' vs ', array_map('htmlspecialchars', (array)$doc['ferramentas_comparadas'])) ?>
                            </div>
                        <?php endif; ?>
                        <div style="margin-top: 0.3rem;">
                            <strong>📍 Local:</strong> <?= htmlspecialchars($doc['local'] ?? 'Auditório') ?>
                        </div>
                    </div>
                </div>

                <!-- Rodapé do Card (Vagas + Botão de Inscrição + Botão de Limpar Cache) -->
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 0.75rem; border-top: 1px solid var(--border); margin-bottom: 0.75rem;">
                        <div>
                            <span style="font-size: 0.85rem; color: var(--text-muted);">Vagas Disponíveis:</span><br>
                            <strong style="font-size: 1.2rem; color: <?= $item['vagas'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                                <?= $item['vagas'] ?> / <?= $doc['vagas_totais'] ?>
                            </strong>
                        </div>
                        
                        <?php if ($item['vagas'] > 0): ?>
                            <a href="inscricao.php?atividade_id=<?= $idAtiv ?>" class="btn btn-primary" style="font-size: 0.85rem;">
                                Increver Aluno
                            </a>
                        <?php else: ?>
                            <a href="inscricao.php?atividade_id=<?= $idAtiv ?>" class="btn btn-secondary" style="font-size: 0.85rem; background-color: #fee2e2; color: #991b1b;">
                                Entrar na Fila (Redis)
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($redis): ?>
                        <div style="text-align: right;">
                            <a href="atividades.php?limpar_cache_id=<?= $idAtiv ?>" style="font-size: 0.75rem; color: var(--text-muted); text-decoration: underline;">
                                🗑️ Limpar Cache Redis (Forçar Miss)
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
