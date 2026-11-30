<?php
require_once __DIR__ . '/includes/seguranca.php';
$titulo_pagina = 'Política de Privacidade';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
<article class="documento">
    <h1>Política de Privacidade</h1>
    <p class="vigencia">Em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018 — LGPD) · Versão <?= e(TERMOS_VERSAO) ?> · em vigor desde 25/11/2026</p>
    <div class="destaque">Texto elaborado para o projeto acadêmico Nexus. Antes de uso comercial, recomenda-se revisão jurídica e a indicação formal do Encarregado (DPO).</div>

    <h2>1. Quem é o responsável pelos seus dados</h2>
    <p><b>Controlador:</b> Grupo Nexus (projeto de TCC). <b>Contato e Encarregado pelo tratamento de dados (DPO):</b> <?= e(EMAIL_REMETENTE) ?>.</p>

    <h2>2. Quais dados coletamos</h2>
    <table>
        <tr><th>Categoria</th><th>Dados</th></tr>
        <tr><td>Cadastro</td><td>Nome de usuário, e-mail, data de nascimento, CPF, CEP, tipo de conta e senha (guardada apenas de forma criptografada).</td></tr>
        <tr><td>Perfil</td><td>Foto de perfil (opcional).</td></tr>
        <tr><td>Anúncios e agenda</td><td>Título, descrição, preço, categoria, cidade/UF, fotos, dias e horários de atendimento.</td></tr>
        <tr><td>Uso da plataforma</td><td>Reservas, confirmações de serviço, mensagens do chat, avaliações, favoritos, notificações e denúncias.</td></tr>
        <tr><td>Verificação de identidade (opcional)</td><td>Foto de documento oficial e selfie. <b>São apagadas logo após a análise</b>; guardamos só o resultado (aprovada/recusada) e a data.</td></tr>
        <tr><td>Segurança</td><td>Versão dos Termos aceita, data/hora e IP do aceite, situação da confirmação de e-mail, registros de acesso.</td></tr>
        <tr><td>Técnicos</td><td>Cookie de sessão (essencial para manter você conectado) e a preferência de tema, guardada no próprio navegador.</td></tr>
    </table>

    <h2>3. Para que usamos e em qual base legal</h2>
    <table>
        <tr><th>Finalidade</th><th>Base legal (LGPD)</th></tr>
        <tr><td>Criar e manter a conta; exibir anúncios; agenda, reservas, chat e notificações</td><td>Execução de contrato (art. 7º, V)</td></tr>
        <tr><td>Prevenir golpes, perfis falsos e fraudes; moderar denúncias; segurança da plataforma</td><td>Legítimo interesse (art. 7º, IX) e prevenção à fraude (art. 11, II, g)</td></tr>
        <tr><td>Verificar identidade (documento e selfie)</td><td>Consentimento específico e destacado (art. 7º, I e art. 11, I)</td></tr>
        <tr><td>Guardar prova do aceite e registros de acesso</td><td>Obrigação legal (art. 7º, II — Marco Civil da Internet, art. 15) e exercício regular de direitos (art. 7º, VI)</td></tr>
    </table>
    <p>Não vendemos dados pessoais, não fazemos publicidade direcionada e <b>não tomamos decisões exclusivamente automatizadas</b>: a moderação e a verificação de identidade são feitas por pessoas.</p>

    <h2>4. Com quem compartilhamos</h2>
    <ul>
        <li><b>Outros usuários</b> veem: nome de usuário, foto, selos de verificação, anúncios, avaliações e, quando você reserva ou conversa, as informações necessárias ao serviço. <b>E-mail, CPF, CEP e data de nascimento não são exibidos publicamente.</b></li>
        <li><b>Mensagens do chat</b> só são visíveis aos participantes da conversa (e à equipe, em caso de denúncia).</li>
        <li><b>Prestadores de tecnologia</b> (hospedagem e banco de dados) atuam como operadores, sob nossas instruções.</li>
        <li><b>Google Fonts:</b> ao carregar as fontes, o endereço IP do seu navegador é enviado à Google.</li>
        <li><b>Autoridades</b>, quando houver ordem judicial ou obrigação legal.</li>
    </ul>

    <h2>5. Por quanto tempo guardamos</h2>
    <ul>
        <li>Dados da conta: enquanto ela existir.</li>
        <li>Documento e selfie: apagados logo após a análise.</li>
        <li>Após a exclusão da conta: eliminamos ou anonimizamos os dados pessoais e mantemos apenas o mínimo necessário para cumprir obrigações legais e exercer direitos (registros de reservas já anonimizados; registros de acesso e de aceite pelo prazo legal — 6 meses para logs de acesso, conforme o Marco Civil).</li>
    </ul>

    <h2>6. Seus direitos (LGPD, art. 18)</h2>
    <p>Você pode, a qualquer momento: confirmar que tratamos seus dados; <b>acessar</b> e <b>baixar uma cópia</b>; <b>corrigir</b> dados; solicitar <b>anonimização, bloqueio ou eliminação</b>; pedir <b>portabilidade</b>; saber com quem compartilhamos; ser informado sobre a possibilidade de não consentir e suas consequências; <b>revogar o consentimento</b> e se opor a tratamentos irregulares.</p>
    <p><b>Como exercer:</b> na página <a class="link-simples" href="meus-dados.php">Meus dados e privacidade</a> você baixa uma cópia (arquivo JSON) e exclui a conta; os dados do cadastro podem ser corrigidos em <a class="link-simples" href="editar.php">Editar dados</a>. Para qualquer outro pedido, escreva para <?= e(EMAIL_REMETENTE) ?>. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>

    <h2>7. Como protegemos seus dados</h2>
    <ul>
        <li>Senhas armazenadas com criptografia (hash), proteção contra ataques CSRF e consultas parametrizadas ao banco de dados.</li>
        <li>Documentos de verificação em pasta privada, acessíveis apenas a administradores, e apagados após a análise.</li>
        <li>Confirmação de e-mail e limite de tentativas de login.</li>
        <li>Em caso de incidente de segurança relevante, avisaremos os titulares e a ANPD (LGPD, art. 48).</li>
    </ul>

    <h2>8. Crianças e adolescentes</h2>
    <p>O Nexus é destinado a maiores de 18 anos. Se identificarmos conta de menor de idade, ela será excluída.</p>

    <h2>9. Cookies e armazenamento local</h2>
    <p>Usamos somente o cookie de sessão (essencial ao funcionamento) e o armazenamento local do navegador para lembrar o tema claro/escuro. Não usamos cookies de publicidade ou de rastreamento.</p>

    <h2>10. Atualizações desta política</h2>
    <p>Esta política pode mudar. A versão e a data ficam no topo e, havendo mudança relevante, pediremos novo aceite no próximo acesso.</p>

    <h2>11. Contato</h2>
    <p>Encarregado (DPO) e canal de privacidade: <b><?= e(EMAIL_REMETENTE) ?></b>.</p>
</article>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
