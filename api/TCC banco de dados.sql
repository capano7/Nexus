create database criar_conta;
use criar_conta;

CREATE TABLE usuarios (
  id int(11) NOT NULL AUTO_INCREMENT  ,
  usuario varchar(255) NOT NULL,
  data_nascimento date NOT NULL,
  email varchar(255) NOT NULL,
  cpf varchar(255) NOT NULL,
  cep varchar(255) NOT NULL,
  senha varchar(255) NOT NULL,
  perfil varchar(255) NOT NULL,
  PRIMARY KEY (id)
);

CREATE TABLE anuncios (
  id int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titulo varchar(255) NOT NULL,
  preco decimal(10,2) NOT NULL,
  localizacao varchar(255) NOT NULL,
  data_postagem timestamp NOT NULL DEFAULT current_timestamp(),
  imagem varchar(255) DEFAULT NULL
);

ALTER TABLE anuncios 
ADD usuario_id INT,
ADD CONSTRAINT fk_anuncios_usuarios 
    FOREIGN KEY (usuario_id) 
    REFERENCES usuarios(id);
    
    select * from usuarios;
    
    INSERT INTO usuarios (id, usuario) VALUES ('1', 'adm1');
    INSERT INTO usuarios (id, usuario) VALUES ('2', 'adm2');
    INSERT INTO usuarios (id, usuario) VALUES ('3', 'adm3');
    INSERT INTO usuarios (id, usuario) VALUES ('4', 'adm4');
    INSERT INTO usuarios (id, usuario) VALUES ('5', 'adm5');
    INSERT INTO usuarios (id, usuario) VALUES ('6', 'adm6');

INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) 
VALUES ('Mecânico', 300, 'São Paulo - SP', 'mecanico.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Eletricista ', 110, 'Rio de Janeiro - RJ', 'eletricista.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Pintor ', 115, 'Belo Horizonte - MG', 'pintor.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Encanador ', 120, 'Curitiba - PR', 'encanador.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Pedreiro ', 125, 'Porto Alegre - RS', 'pedreiro2.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Marceneiro ', 130, 'Salvador - BA', 'marceneiro.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Serralheiro ', 135, 'Brasília - DF', 'serralheiro.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Jardineiro ', 140, 'Fortaleza - CE', 'jardineiro.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Diarista ', 145, 'Recife - PE', 'diarista.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Babá ', 150, 'Manaus - AM', 'baba.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Mecânico ', 155, 'São Paulo - SP', 'mecanico2.jpg', '1'); 
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Eletricista', 160, 'Rio de Janeiro - RJ', 'eletricista2.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Pintor', 165, 'Belo Horizonte - MG', 'pintor2.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Encanador', 170, 'Curitiba - PR', 'encanador2.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Pedreiro', 175, 'Porto Alegre - RS', 'pedreiro3.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Marceneiro ', 180, 'Salvador - BA', 'marceneiro2.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Serralheiro', 185, 'Brasília - DF', 'serralheiro2.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Jardineiro', 190, 'Fortaleza - CE', 'jardineiro2.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Desenvolvedor Front-end', 450, 'São Paulo - SP', 'frontend.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Fotógrafo de Eventos', 600, 'Rio de Janeiro - RJ', 'fotografo.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Designer Gráfico Freelancer', 250, 'Belo Horizonte - MG', 'designer.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Consultor Financeiro', 350, 'Curitiba - PR', 'consultor_financeiro.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Redator de Conteúdo SEO', 180, 'Porto Alegre - RS', 'redator.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Social Media Manager', 400, 'Salvador - BA', 'social_media.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Professor Particular de Inglês', 90, 'Brasília - DF', 'professor_ingles.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Personal Trainer', 120, 'Fortaleza - CE', 'personal_trainer.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Nutricionista Clínico', 220, 'Recife - PE', 'nutricionista.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Psicóloga Online', 150, 'Manaus - AM', 'psicologa.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Montador de Móveis', 130, 'Goiânia - GO', 'montador_moveis.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Técnico de Informática e Redes', 160, 'Belém - PA', 'tecnico_informatica.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Instalador de Ar Condicionado', 280, 'Campinas - SP', 'instalador_ar.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Adestrador de Cães', 140, 'Florianópolis - SC', 'adestrador.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Cuidador de Idosos', 200, 'Vitória - ES', 'cuidador.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Maquiadora Profissional', 190, 'Natal - RN', 'maquiadora.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Manicure e Pedicure a Domicílio', 75, 'São Luís - MA', 'manicure.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Barbeiro Visagista', 85, 'Maceió - AL', 'barbeiro.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Confeiteira de Bolos Festivos', 320, 'Teresina - PI', 'confeiteira.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Chaveiro 24 Horas', 110, 'João Pessoa - PB', 'chaveiro.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Dedetizador Residencial', 340, 'Aracaju - SE', 'dedetizador.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Limpador de Estofados e Sofás', 210, 'Cuiabá - MT', 'limpeza_sofa.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Vidraceiro e Box de Banheiro', 420, 'Campo Grande - MS', 'vidraceiro.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Instalador de Papel de Parede', 170, 'Porto Velho - RO', 'papel_parede.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Técnico de Máquina de Lavar', 150, 'Macapá - AP', 'tecnico_lavadora.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Animador de Festa Infantil', 500, 'Boa Vista - RR', 'animador_festa.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('DJ para Casamentos e Eventos', 800, 'Rio Branco - AC', 'dj_eventos.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Cozinheiro para Eventos Privados', 650, 'Palmas - TO', 'cozinheiro.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Segurança Particular', 300, 'Guarulhos - SP', 'seguranca.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Marido de Aluguel (Reparos)', 140, 'São Gonçalo - RJ', 'marido_aluguel.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Gesseiro Sanca e Forro', 380, 'Duque de Caxias - RJ', 'gesseiro.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Técnico em Portão Eletrônico', 195, 'São Bernardo do Campo - SP', 'portao_eletronico.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Especialista em Drywall', 410, 'Nova Iguaçu - RJ', 'drywall.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Tutor de Programação (Python)', 130, 'Santo André - SP', 'tutor_python.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Revisora de TCC e Textos', 95, 'Osasco - SP', 'revisora_tcc.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Editor de Vídeos para YouTube', 280, 'São José dos Campos - SP', 'editor_video.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Consultor de Marketing Digital', 550, 'Ribeirão Preto - SP', 'marketing_digital.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Gestor de Tráfego Pago', 700, 'Sorocaba - SP', 'gestor_trafego.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Massoterapeuta Relaxante', 160, 'Uberlândia - MG', 'massoterapeuta.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Depiladora Profissional', 110, 'Juiz de Fora - MG', 'depiladora.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Designer de Sobrancelhas', 80, 'Londrina - PR', 'designer_sobrancelhas.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Esteticista Facial', 210, 'Maringá - PR', 'esteticista.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Podóloga Especialista', 145, 'Joinville - SC', 'podologa.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Fisioterapeuta Home Care', 180, 'Caxias do Sul - RS', 'fisioterapeuta.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Aulas de Violão e Guitarra', 85, 'Pelotas - RS', 'professor_violao.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Aulas de Piano Clássico', 140, 'Santa Maria - RS', 'professor_piano.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Tradutor de Espanhol Jurídico', 240, 'Niterói - RJ', 'tradutor_espanhol.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Contador para MEI e Simples', 150, 'Campos dos Goytacazes - RJ', 'contador_mei.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Advogado Trabalhista (Parecer)', 400, 'Belford Roxo - RJ', 'advogado.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Arquiteto Projetos 3D', 950, 'Anápolis - GO', 'arquiteto_3d.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Engenheiro Civil (Laudos)', 1200, 'Aparecida de Goiânia - GO', 'engenheiro_laudo.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Topógrafo de Terrenos', 850, 'Feira de Santana - BA', 'topografo.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Mestre de Obras Comercial', 500, 'Vitória da Conquista - BA', 'mestre_obras.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Azulejista e Pastilheiro', 260, 'Caucaia - CE', 'azulejista.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Instalador de Calhas e Rufos', 310, 'Juazeiro do Norte - CE', 'instalador_calhas.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Limpeza de Terrenos e Roçagem', 450, 'Caruaru - PE', 'limpeza_terreno.jpg', '1');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Piscineiro Tratamento Químico', 130, 'Petrolina - PE', 'piscineiro.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Técnico de Câmeras Alarme CFTV', 220, 'Campina Grande - PB', 'tecnico_cftv.jpg', '5');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Especialista em Cerca Elétrica', 190, 'Mossoró - RN', 'cerca_eletrica.jpg', '3');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Fretados e Mudanças Pequenas', 350, 'Imperatriz - MA', 'mudancas.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Tapeceiro Reforma de Cadeiras', 175, 'Arapiraca - AL', 'tapeceiro.jpg', '4');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Instalador de Película Solar', 120, 'Nossa Senhora do Socorro - SE', 'insulfilm.jpg', '2');
INSERT INTO anuncios (titulo, preco, localizacao, imagem, usuario_id) VALUES ('Técnico de Fogão a Gás', 95, 'Várzea Grande - MT', 'tecnico_fogao.jpg', '5');


-- 1. TABELA DE COMPRAS / CONTRATAÇÕES DE SERVIÇO
CREATE TABLE IF NOT EXISTS compras_servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anuncio_id INT NOT NULL,
    comprador_id INT NOT NULL,  -- Quem contratou
    vendedor_id INT NOT NULL,   -- Quem está prestando o serviço
    preco_fechado DECIMAL(10,2) NOT NULL,
    data_compra TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pendente', 'em_andamento', 'concluido') DEFAULT 'pendente',
    FOREIGN KEY (anuncio_id) REFERENCES anuncios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TABELA UNIFICADA DE NOTIFICAÇÕES (Conecta com o Sino do Header)
CREATE TABLE IF NOT EXISTS notificacoes_nexus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,     -- Quem vai receber o alerta na tela
    tipo ENUM('mensagem', 'comppe_venda', 'suporte') NOT NULL, 
    texto_alerta VARCHAR(255) NOT NULL, -- Ex: "Você recebeu uma proposta no serviço..."
    lida TINYINT(1) DEFAULT 0,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 1. Cria a tabela que controla as salas de conversa
CREATE TABLE IF NOT EXISTS chat_conversas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('usuario', 'suporte') DEFAULT 'usuario',
    remetente_id INT NOT NULL,
    destinatario_id INT NULL,
    anuncio_id INT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (remetente_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Cria a tabela que guarda as mensagens de texto de cada sala
CREATE TABLE IF NOT EXISTS chat_mensagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversa_id INT NOT NULL,
    emissor_id INT NOT NULL,
    mensagem TEXT NOT NULL,
    data_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lida TINYINT(1) DEFAULT 0,
    FOREIGN KEY (conversa_id) REFERENCES chat_conversas(id) ON DELETE CASCADE,
    FOREIGN KEY (emissor_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


ALTER TABLE usuarios ADD COLUMN nivel_acesso VARCHAR(20) NOT NULL DEFAULT 'usuario';

UPDATE usuarios SET nivel_acesso = 'admin' WHERE id = 7;


select * from usuarios;

ALTER TABLE chat_conversas
ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'aberta';

ALTER TABLE chat_conversas
ADD COLUMN finalizado_por INT NULL;

ALTER TABLE chat_conversas
ADD COLUMN data_finalizacao DATETIME NULL;

ALTER TABLE usuarios
ADD COLUMN foto_perfil VARCHAR(255) NULL;


UPDATE usuarios SET foto_perfil = 'perfil.jpg' WHERE id = 1;

ALTER TABLE anuncios
ADD COLUMN categoria INT NOT NULL;

ALTER TABLE anuncios MODIFY COLUMN categoria VARCHAR(100);


UPDATE anuncios
SET categoria = CASE

    WHEN titulo LIKE '%Mecânico%'
        THEN 'Automotivo'

    WHEN titulo LIKE '%Eletricista%'
      OR titulo LIKE '%Portão Eletrônico%'
      OR titulo LIKE '%Cerca Elétrica%'
      OR titulo LIKE '%CFTV%'
      OR titulo LIKE '%Câmeras%'
      OR titulo LIKE '%Ar Condicionado%'
      OR titulo LIKE '%Fogão a Gás%'
        THEN 'Elétrica'

    WHEN titulo LIKE '%Encanador%'
      OR titulo LIKE '%Piscineiro%'
        THEN 'Hidráulica'

    WHEN titulo LIKE '%Jardineiro%'
      OR titulo LIKE '%Roçagem%'
      OR titulo LIKE '%Limpeza de Terrenos%'
        THEN 'Jardinagem'

    WHEN titulo LIKE '%Diarista%'
      OR titulo LIKE '%Limpador de Estofados%'
      OR titulo LIKE '%Dedetizador%'
        THEN 'Limpeza'

    WHEN titulo LIKE '%Pintor%'
      OR titulo LIKE '%Pedreiro%'
      OR titulo LIKE '%Marceneiro%'
      OR titulo LIKE '%Serralheiro%'
      OR titulo LIKE '%Montador de Móveis%'
      OR titulo LIKE '%Vidraceiro%'
      OR titulo LIKE '%Papel de Parede%'
      OR titulo LIKE '%Marido de Aluguel%'
      OR titulo LIKE '%Gesseiro%'
      OR titulo LIKE '%Drywall%'
      OR titulo LIKE '%Arquiteto%'
      OR titulo LIKE '%Engenheiro Civil%'
      OR titulo LIKE '%Topógrafo%'
      OR titulo LIKE '%Mestre de Obras%'
      OR titulo LIKE '%Azulejista%'
      OR titulo LIKE '%Calhas%'
        THEN 'Construção e Reforma'

    WHEN titulo LIKE '%Desenvolvedor%'
      OR titulo LIKE '%Técnico de Informática%'
        THEN 'Tecnologia'

    WHEN titulo LIKE '%Professor%'
      OR titulo LIKE '%Tutor%'
      OR titulo LIKE '%Aulas%'
      OR titulo LIKE '%Tradutor%'
      OR titulo LIKE '%Revisora%'
        THEN 'Aulas e Cursos'

    WHEN titulo LIKE '%Maquiadora%'
      OR titulo LIKE '%Manicure%'
      OR titulo LIKE '%Barbeiro%'
      OR titulo LIKE '%Depiladora%'
      OR titulo LIKE '%Sobrancelhas%'
      OR titulo LIKE '%Esteticista%'
      OR titulo LIKE '%Podóloga%'
        THEN 'Beleza e Estética'

    WHEN titulo LIKE '%Nutricionista%'
      OR titulo LIKE '%Psicóloga%'
      OR titulo LIKE '%Fisioterapeuta%'
      OR titulo LIKE '%Personal Trainer%'
      OR titulo LIKE '%Massoterapeuta%'
        THEN 'Saúde e Bem-estar'

    WHEN titulo LIKE '%Babá%'
      OR titulo LIKE '%Cuidador de Idosos%'
        THEN 'Cuidados Pessoais'

    WHEN titulo LIKE '%Adestrador%'
        THEN 'Cuidados com Animais'

    WHEN titulo LIKE '%Fretados%'
      OR titulo LIKE '%Mudanças%'
        THEN 'Transporte e Mudanças'

    WHEN titulo LIKE '%Fotógrafo%'
      OR titulo LIKE '%Animador de Festa%'
      OR titulo LIKE '%DJ%'
        THEN 'Eventos'

    WHEN titulo LIKE '%Cozinheiro%'
      OR titulo LIKE '%Confeiteira%'
        THEN 'Alimentação'

    WHEN titulo LIKE '%Designer Gráfico%'
      OR titulo LIKE '%Social Media%'
      OR titulo LIKE '%Marketing Digital%'
      OR titulo LIKE '%Tráfego Pago%'
      OR titulo LIKE '%Redator%'
      OR titulo LIKE '%Editor de Vídeos%'
        THEN 'Comunicação e Marketing'

    WHEN titulo LIKE '%Consultor Financeiro%'
      OR titulo LIKE '%Contador%'
      OR titulo LIKE '%Advogado%'
        THEN 'Serviços Profissionais'

    WHEN titulo LIKE '%Segurança Particular%'
        THEN 'Segurança'

    WHEN titulo LIKE '%Chaveiro%'
      OR titulo LIKE '%Tapeceiro%'
      OR titulo LIKE '%Instalador de Película%'
        THEN 'Casa e Manutenção'

    ELSE 'Outros'

END
WHERE id BETWEEN 1 AND 1000;

UPDATE notificacoes_nexus
SET tipo = 'sistema'
WHERE id > 0
  AND (tipo IS NULL OR tipo = '');
  
  
  
  
  
  
  
  
  
  -- =====================================================================
-- NEXUS - Ajustes do banco (rode no phpMyAdmin, aba SQL, com o banco criar_conta selecionado)
-- Feito para XAMPP/MariaDB. Antes de rodar, FAÇA UM BACKUP (Exportar).
-- Compare também com o seu banco real:  SHOW CREATE TABLE anuncios;
-- =====================================================================
USE criar_conta;

-- 1) O código usa essas colunas em anuncios, mas elas não estão no script original
ALTER TABLE anuncios ADD COLUMN IF NOT EXISTS categoria VARCHAR(100) NOT NULL DEFAULT 'Outros';
ALTER TABLE anuncios ADD COLUMN IF NOT EXISTS descricao TEXT NULL;

-- 2) O código grava tipo 'privado' em chat_conversas e 'sistema' em notificacoes_nexus,
--    mas os ENUMs originais não aceitam esses valores
ALTER TABLE chat_conversas
  MODIFY tipo ENUM('usuario','suporte','privado') NOT NULL DEFAULT 'usuario';
ALTER TABLE notificacoes_nexus
  MODIFY tipo ENUM('mensagem','compra_venda','suporte','sistema') NOT NULL DEFAULT 'sistema';

-- 3) Índices para as buscas e filtros da página inicial ficarem rápidos
CREATE INDEX IF NOT EXISTS idx_anuncios_categoria ON anuncios (categoria);
CREATE INDEX IF NOT EXISTS idx_anuncios_usuario   ON anuncios (usuario_id);
CREATE INDEX IF NOT EXISTS idx_notif_usuario_lida ON notificacoes_nexus (usuario_id, lida);
CREATE INDEX IF NOT EXISTS idx_msg_conversa       ON chat_mensagens (conversa_id, data_envio);

-- 4) Impede e-mail, usuário e CPF repetidos (o Cadastrar.php já espera esse erro).
--    Só rode se não houver duplicados hoje; se der erro, é porque já existem repetidos.
-- ALTER TABLE usuarios ADD UNIQUE uq_usuarios_email (email);
-- ALTER TABLE usuarios ADD UNIQUE uq_usuarios_usuario (usuario);
-- ALTER TABLE usuarios ADD UNIQUE uq_usuarios_cpf (cpf);


USE criar_conta;

CREATE TABLE IF NOT EXISTS favoritos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  anuncio_id INT NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_favorito (usuario_id, anuncio_id),
  KEY idx_favorito_anuncio (anuncio_id)
);

USE criar_conta;

CREATE TABLE IF NOT EXISTS favoritos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  anuncio_id INT NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_favorito (usuario_id, anuncio_id),
  KEY idx_favorito_anuncio (anuncio_id)
);

CREATE TABLE IF NOT EXISTS avaliacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  anuncio_id INT NOT NULL,
  avaliador_id INT NOT NULL,
  nota TINYINT NOT NULL,
  comentario VARCHAR(500) NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_avaliacao (anuncio_id, avaliador_id),
  KEY idx_aval_anuncio (anuncio_id)
);



USE criar_conta;

CREATE TABLE IF NOT EXISTS disponibilidades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  dia_semana TINYINT NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fim TIME NOT NULL,
  duracao_min SMALLINT NOT NULL DEFAULT 60,
  KEY idx_disp_usuario (usuario_id, dia_semana)
);

CREATE TABLE IF NOT EXISTS bloqueios_agenda (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  data_bloqueio DATE NOT NULL,
  motivo VARCHAR(120) NULL,
  UNIQUE KEY uq_bloqueio (usuario_id, data_bloqueio)
);

CREATE TABLE IF NOT EXISTS reservas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  anuncio_id INT NOT NULL,
  prestador_id INT NOT NULL,
  cliente_id INT NOT NULL,
  data_servico DATE NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fim TIME NOT NULL,
  status ENUM('pendente','aceita','recusada','cancelada','concluida') NOT NULL DEFAULT 'pendente',
  observacao VARCHAR(500) NULL,
  resposta VARCHAR(300) NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_res_prestador (prestador_id, data_servico),
  KEY idx_res_cliente (cliente_id, data_servico),
  KEY idx_res_anuncio (anuncio_id)
);





-- NEXUS - Segurança, verificação, termos/LGPD e confirmação dos dois lados.
USE criar_conta;

-- Situação de segurança de cada conta (e-mail confirmado, identidade verificada, suspensão, termos aceitos)
CREATE TABLE IF NOT EXISTS usuarios_seguranca (
  usuario_id INT NOT NULL PRIMARY KEY,
  email_verificado TINYINT(1) NOT NULL DEFAULT 0,
  email_token CHAR(64) NULL,
  email_token_expira DATETIME NULL,
  doc_verificado TINYINT(1) NOT NULL DEFAULT 0,
  status_conta ENUM('ativa','suspensa','excluida') NOT NULL DEFAULT 'ativa',
  motivo_status VARCHAR(200) NULL,
  termos_versao VARCHAR(10) NULL,
  termos_aceito_em DATETIME NULL,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_token (email_token)
);

-- Registro de cada aceite dos Termos de Uso / Política de Privacidade (prova de consentimento - LGPD)
CREATE TABLE IF NOT EXISTS aceites_termos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  versao VARCHAR(10) NOT NULL,
  ip VARCHAR(45) NULL,
  aceito_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_aceite_usuario (usuario_id)
);

-- Confirmação do serviço pelos DOIS lados (o serviço só vira "concluído" quando ambos confirmam)
CREATE TABLE IF NOT EXISTS confirmacoes_servico (
  reserva_id INT NOT NULL PRIMARY KEY,
  prestador_em DATETIME NULL,
  cliente_em DATETIME NULL
);

-- Pedidos de verificação de identidade (os arquivos são apagados após a análise)
CREATE TABLE IF NOT EXISTS verificacoes_documento (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  arquivo_documento VARCHAR(80) NULL,
  arquivo_selfie VARCHAR(80) NULL,
  status ENUM('pendente','aprovada','recusada') NOT NULL DEFAULT 'pendente',
  motivo VARCHAR(200) NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  analisado_em DATETIME NULL,
  analisado_por INT NULL,
  KEY idx_verif_usuario (usuario_id, status)
);

-- Denúncias de anúncios, perfis e serviços
CREATE TABLE IF NOT EXISTS denuncias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  denunciante_id INT NOT NULL,
  tipo ENUM('anuncio','usuario','reserva') NOT NULL,
  alvo_id INT NOT NULL,
  motivo VARCHAR(40) NOT NULL,
  detalhes VARCHAR(500) NULL,
  status ENUM('aberta','resolvida','arquivada') NOT NULL DEFAULT 'aberta',
  resolucao VARCHAR(300) NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  resolvido_em DATETIME NULL,
  resolvido_por INT NULL,
  KEY idx_den_status (status, criado_em)
);

-- (Opcional) Para tornar alguém administrador do painel de moderação:
-- UPDATE usuarios SET nivel_acesso = 'admin' WHERE id = 1;
-- (Opcional) Para não obrigar as contas que já existem a confirmar o e-mail de novo:
-- INSERT INTO usuarios_seguranca (usuario_id, email_verificado) SELECT id, 1 FROM usuarios
--   ON DUPLICATE KEY UPDATE email_verificado = 1;


select * from verificacoes_documento;