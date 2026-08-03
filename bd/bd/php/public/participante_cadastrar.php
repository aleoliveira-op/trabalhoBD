<?php

require_once __DIR__ . '/../includes/header.php';

$mongoDb = Database::getMongoDb();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $matricula = trim($_POST['matricula'] ?? '');
    $tipo = trim($_POST['tipo'] ?? 'Estudante ADS');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $cidade = trim($_POST['cidade'] ?? 'Ouro Preto');

    if (empty($nome) || empty($email) || empty($matricula)) {
        $_SESSION['mensagem_erro'] = "Preencha todos os campos obrigatórios!";
    } elseif (!$mongoDb) {
        $_SESSION['mensagem_erro'] = "Não foi possível conectar ao MongoDB para gravar o cadastro.";
    } else {
        try {
            $idNovo = 'part_' . sprintf('%03d', rand(100, 999));

            $resultado = $mongoDb->participantes->insertOne([
                '_id' => $idNovo,
                'nome' => $nome,
                'matricula' => $matricula,
                'tipo' => $tipo,
                'instituicao' => 'IFMG Campus Ouro Preto',
                'contato' => [
                    'email' => $email,
                    'telefone' => $telefone
                ],
                'endereco' => [
                    'cidade' => $cidade,
                    'estado' => 'MG'
                ],
                'data_cadastro' => new \MongoDB\BSON\UTCDateTime(),
                'ativo' => true
            ]);

            $_SESSION['mensagem_sucesso'] = "Participante '{$nome}' cadastrado com sucesso no MongoDB com o ID: {$idNovo}!";
            header("Location: participante_cadastrar.php");
            exit;
        } catch (\Exception $e) {
            $_SESSION['mensagem_erro'] = "Erro ao inserir no MongoDB: " . $e->getMessage();
        }
    }
}


$participantesCadastrados = [];
if ($mongoDb) {
    try {
        $cursor = $mongoDb->participantes->find([], ['limit' => 10, 'sort' => ['_id' => -1]]);
        $participantesCadastrados = iterator_to_array($cursor);
    } catch (\Exception $e) {}
}
?>

<div class="grid-2">
   
    <div class="card">
        <h2 style="font-size: 1.4rem; color: var(--primary); margin-bottom: 1rem;">
            📝 Cadastrar Novo Participante
        </h2>
        <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.5rem;">
            Inserção direta na coleção <code>participantes</code> do <strong>MongoDB</strong> com documento embutido para contato e endereço.
        </p>

        <form action="participante_cadastrar.php" method="POST">
            <div class="form-group">
                <label for="nome">Nome Completo *</label>
                <input type="text" id="nome" name="nome" class="form-control" placeholder="Ex: João da Silva" required>
            </div>

            <div class="form-group">
                <label for="matricula">Matrícula / Documento *</label>
                <input type="text" id="matricula" name="matricula" class="form-control" placeholder="Ex: 202600123" required>
            </div>

            <div class="form-group">
                <label for="tipo">Tipo de Participante *</label>
                <select id="tipo" name="tipo" class="form-control">
                    <option value="Estudante ADS">Estudante ADS</option>
                    <option value="Estudante Ciência da Computação">Estudante Ciência da Computação</option>
                    <option value="Professor / Pesquisador">Professor / Pesquisador</option>
                    <option value="Desenvolvedor de Software">Desenvolvedor de Software</option>
                </select>
            </div>

            <div class="form-group">
                <label for="email">E-mail de Contato (Embutido) *</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="joao@aluno.ifmg.edu.br" required>
            </div>

            <div class="form-group">
                <label for="telefone">Telefone</label>
                <input type="text" id="telefone" name="telefone" class="form-control" placeholder="(31) 99999-8888">
            </div>

            <div class="form-group">
                <label for="cidade">Cidade</label>
                <input type="text" id="cidade" name="cidade" class="form-control" value="Ouro Preto">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 1rem;">
                Salvar no MongoDB 💾
            </button>
        </form>
    </div>


    <div class="card">
        <h2 style="font-size: 1.4rem; color: var(--primary); margin-bottom: 1rem;">
            👥 Participantes Registrados (MongoDB)
        </h2>
        <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem;">
            Consulta em tempo real na coleção <code>participantes</code>.
        </p>

        <?php if (empty($participantesCadastrados)): ?>
            <p style="color: var(--text-muted);">Nenhum participante encontrado.</p>
        <?php else: ?>
            <div style="max-height: 480px; overflow-y: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID / Nome</th>
                            <th>Tipo</th>
                            <th>Contato (Embutido)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($participantesCadastrados as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($p['nome']) ?></strong><br>
                                    <small style="color: var(--text-muted);"><?= htmlspecialchars((string)$p['_id']) ?></small>
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem; background: #e0f2fe; color: #0369a1; padding: 0.2rem 0.4rem; border-radius: 4px;">
                                        <?= htmlspecialchars($p['tipo'] ?? 'Aluno') ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($p['contato']['email'] ?? 'Sem email') ?></small><br>
                                    <small style="color: var(--text-muted);"><?= htmlspecialchars($p['endereco']['cidade'] ?? '') ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
