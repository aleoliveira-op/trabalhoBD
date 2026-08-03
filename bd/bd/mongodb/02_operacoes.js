use congresso_ads;

print("\n======================================================================");
print("1. OPERAÇÕES CRUD BÁSICAS (INSERÇÃO, CONSULTA, ATUALIZAÇÃO, DESATIVAÇÃO)");
print("======================================================================");

print("\n--- [1.1 Inserção] Novo participante cadastrado no sistema ---");
db.participantes.insertOne({
  _id: "part_009",
  nome: "Gabriel Matos",
  matricula: "20240999",
  tipo: "Estudante ADS",
  instituicao: "IFMG Campus Ouro Preto",
  contato: {
    email: "gabriel.matos@aluno.ifmg.edu.br",
    telefone: "(31) 98888-9999"
  },
  endereco: {
    cidade: "Ouro Preto",
    estado: "MG"
  },
  data_cadastro: new Date(),
  ativo: true
});
print("Novo participante registrado com _id 'part_009'.");

print("\n--- [1.2 Consulta] Buscar dados do participante recém inserido ---");
var partBuscado = db.participantes.findOne({ _id: "part_009" });
printjson(partBuscado);

print("\n--- [1.3 Atualização] Reduzir 1 vaga disponível da oficina de Redis ---");
db.atividades.updateOne(
  { _id: "ativ_103" },
  { $inc: { vagas_disponiveis: -1 } }
);
print("Vagas da atividade 'ativ_103' decrementadas via $inc.");

print("\n--- [1.4 Desativação Lógica] Cancelar inscrição insc_006 (Boas Práticas: Desativação Lógica) ---");
db.inscricoes.updateOne(
  { _id: "insc_006" },
  { 
    $set: { 
      status: "cancelada", 
      data_cancelamento: new Date() 
    } 
  }
);
print("Inscrição 'insc_006' marcada como 'cancelada'.");


print("\n======================================================================");
print("2. CONSULTAS COM FILTROS E OPERADORES VARIADOS (PELO MENOS 4 CONSULTAS)");
print("======================================================================");


print("\n--- [Consulta 1 - Operador $gte] Atividades com 15 ou mais vagas disponíveis ---");
var consulta1 = db.atividades.find({
  vagas_disponiveis: { $gte: 15 }
}, { titulo: 1, tipo: 1, vagas_disponiveis: 1, local: 1 }).toArray();
printjson(consulta1);

print("\n--- [Consulta 2 - Operador $in] Atividades do tipo 'Cross-fire' ou 'Oficina' ---");
var consulta2 = db.atividades.find({
  tipo: { $in: ["Cross-fire", "Oficina"] }
}, { titulo: 1, tipo: 1, palestrante: 1 }).toArray();
printjson(consulta2);

print("\n--- [Consulta 3 - Operador $regex] Participantes com e-mail do IFMG ---");
var consulta3 = db.participantes.find({
  "contato.email": { $regex: /@.*ifmg\.edu\.br$/, $options: "i" }
}, { nome: 1, tipo: 1, "contato.email": 1 }).toArray();
printjson(consulta3);

print("\n--- [Consulta 4 - Filtro em Array Embutido] Cross-fires que envolvem 'Docker' ---");
var consulta4 = db.atividades.find({
  tipo: "Cross-fire",
  ferramentas_comparadas: "Docker"
}, { titulo: 1, ferramentas_comparadas: 1, palestrante: 1 }).toArray();
printjson(consulta4);


print("\n======================================================================");
print("3. AGGREGATION PIPELINE (COM 3 ESTÁGIOS COERENTES COM O CENÁRIO)");
print("======================================================================");

print("\n--- Pipeline de Agregação: Estatísticas de Vagas por Tipo de Atividade ---");
var pipelineEstatisticas = [
  // Estágio 1: $match - Filtrar atividades ativas
  { 
    $match: { 
      status: { $ne: "cancelada" } 
    } 
  },
  // Estágio 2: $group - Agrupar por tipo de atividade e calcular métricas
  { 
    $group: { 
      _id: "$tipo",
      total_atividades: { $sum: 1 },
      total_vagas_oferecidas: { $sum: "$vagas_totais" },
      total_vagas_livres: { $sum: "$vagas_disponiveis" }
    } 
  },
  // Estágio 3: $sort - Ordenar pelo total de vagas oferecidas (maior para o menor)
  { 
    $sort: { 
      total_vagas_oferecidas: -1 
    } 
  }
];

var resultadoAgregacao = db.atividades.aggregate(pipelineEstatisticas).toArray();
printjson(resultadoAgregacao);


print("\n======================================================================");
print("4. CRIAÇÃO E JUSTIFICATIVA DE ÍNDICES NO MONGODB");
print("======================================================================");


print("\n--- Criando índice composto na coleção 'atividades' ---");
db.atividades.createIndex(
  { tipo: 1, vagas_disponiveis: -1 },
  { name: "idx_tipo_vagas" }
);
print("Índice 'idx_tipo_vagas' criado com sucesso!");

print("\n--- Verificando os índices existentes na coleção 'atividades' ---");
var indicesExistentes = db.atividades.getIndexes();
printjson(indicesExistentes);

print("\n======================================================================");
print("FIM DO SCRIPT DE OPERAÇÕES MONGODB");
print("======================================================================\n");
