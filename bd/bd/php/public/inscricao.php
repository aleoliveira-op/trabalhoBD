<?php

require_once __DIR__ . '/../includes/header.php';

$mongoDb = Database::getMongoDb();
$redis = Database::getRedis();

$idAtividade = $_GET['atividade_id'] ?? $_POST['atividade_id'] ?? null;

if (!$idAtividade) {
    $_SESSION['mensagem_erro'] = "Selecione uma atividade válida para realizar a inscrição.";
    header("Location: atividades.php");
    exit;
}


$atividadeDoc = null;
if ($mongoDb) {
    try {
        $atividadeDoc = $mongoDb->atividades->findOne(['_id' => $idAtividade]);
    } catch (\Exception $e) {}
}

if (!$atividadeDoc) {
    $_SESSION['mensagem_erro'] = "Atividade '{$idAtividade}' não encontrada no MongoDB.";
    header("Location: atividades.php");
    exit;
}

$participantes = [];
if ($mongoDb) {
    try {
        $cursor = $mongoDb->participantes->find(['ativo' => true]);
        $participantes = iterator_to_array($cursor);
    } catch (\Exception $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idParticipante = $_POST['participante_id'] ?? '';
    
    if (empty($idParticipante)) {
        $_SESSION['mensagem_erro'] = "Selecione um participante para continuar.";
    } else {
        try {
            $vagasLivres = (int)$atividadeDoc['vagas_disponiveis'];
            $tituloAtiv = $atividadeDoc['titulo'];

            if ($vagasLivres > 0) {
                
                $idInscricao = 'insc_' . sprintf('%03d', rand(100, 999));
                $mongoDb->inscricoes->insertOne([
                    '_id' => $idInscricao,
                    'participante_id' => $idParticipante,
                    'atividade_id' => $idAtividade,
                    'data_inscricao' => new \MongoDB\BSON\UTCDateTime(),
                    'status' => 'confirmada',
                    'presenca_confirmada' => false
                ]);

                $mongoDb->atividades->updateOne(
                    ['_id' => $idAtividade],
                    ['$inc' => ['vagas_disponiveis' => -1]]
                );

                if ($redis) {
                    $redis->del("cache:vagas:atividade:{$idAtividade}");

                    $redis->zincrby("ranking:atividades:populares", 1, "{$idAtividade} - {$tituloAtiv}");
                }

                $_SESSION['mensagem_sucesso'] = "✅ Inscrição confirmada no MongoDB! O cache Redis foi invalidado e o Ranking de popularidade foi atualizado.";
            } else {
              
                if ($redis) {
                    $partDoc = $mongoDb->participantes->findOne(['_id' => $idParticipante]);
                    $nomePart = $partDoc['nome'] ?? $idParticipante;

                    $redis->rpush("fila:espera:atividade:{$idAtividade}", "{$idParticipante} - {$nomePart}");
                    

                    $redis->zincrby("ranking:atividades:populares", 2, "{$idAtividade} - {$tituloAtiv}");

                    $_SESSION['mensagem_sucesso'] = "⚠️ Atividade esgotada! O participante '{$nomePart}' foi adicionado na FILA DE ESPERA (Redis List: fila:espera:atividade:{$idAtividade}).";
                } else {
                    $_SESSION['mensagem_erro'] = "Atividade esgotada e o servidor Redis não está conectado para gerenciar a fila de espera.";
                }
            }

            header("Location: atividades.php");
            exit;
        } catch (\Exception $e) {
            $_SESSION['mensagem_erro'] = "Erro ao processar inscrição: " . $e->getMessage();
        }
    }
}
?>

<div class="card" style="max-width: 650px; margin: 2rem auto;">
    <h2 style="font-size: 1.5rem; color: var(--primary); margin-bottom: 0.5rem;">
        🎟️ Confirmar Inscrição na Atividade
    </h2>
    <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.5rem;">
        Esta ação integra o <strong>MongoDB</strong> (armazenamento permanente da inscrição) com o <strong>Redis</strong> (invalidação de cache, ranking e fila de espera).
    </p>


    <div style="background-color: #f1f5f9; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border-left: 4px solid var(--primary-light);">
        <h3 style="font-size: 1.1rem;"><?= htmlspecialchars($atividadeDoc['titulo']) ?></h3>
        <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.3rem;">
            <strong>Tipo:</strong> <?= htmlspecialchars($atividadeDoc['tipo']) ?> | 
            <strong>Palestrante:</strong> <?= htmlspecialchars($atividadeDoc['palestrante']['nome'] ?? 'N/A') ?>
        </div>
        <div style="font-size: 0.9rem; font-weight: 700; margin-top: 0.5rem; color: <?= $atividadeDoc['vagas_disponiveis'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
            Status: <?= $atividadeDoc['vagas_disponiveis'] > 0 ? "Vagas Disponíveis ({$atividadeDoc['vagas_disponiveis']})" : "ESGOTADA! (Irá entrar na Fila de Espera Redis)" ?>
        </div>
    </div>


    <form action="inscricao.php" method="POST">
        <input type="hidden" name="atividade_id" value="<?= htmlspecialchars($idAtividade) ?>">

        <div class="form-group">
            <label for="participante_id">Selecione o Participante *</label>
            <select name="participante_id" id="participante_id" class="form-control" required>
                <option value="">-- Selecione um aluno cadastrado no MongoDB --</option>
                <?php foreach ($participantes as $p): ?>
                    <option value="<?= htmlspecialchars((string)$p['_id']) ?>">
                        <?= htmlspecialchars($p['nome']) ?> (<?= htmlspecialchars($p['tipo']) ?> - <?= htmlspecialchars((string)$p['_id']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" style="flex: 1;">
                Confirmar Operação 🚀
            </button>
            <a href="atividades.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
