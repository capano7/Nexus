<?php
require_once __DIR__ . '/includes/seguranca.php';
$titulo_pagina = 'Termos de Uso e Responsabilidade';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
<article class="documento">
    <h1>Termos de Uso e Responsabilidade</h1>
    <p class="vigencia">Versão <?= e(TERMOS_VERSAO) ?> · em vigor desde 25/11/2026</p>
    <div class="destaque">Este documento foi elaborado especificamente para o Nexus, projeto acadêmico (Trabalho de Conclusão de Curso). Antes de qualquer uso comercial, recomenda-se a revisão por um advogado.</div>

    <h2>1. O que é o Nexus</h2>
    <p>O Nexus é uma plataforma on-line de <b>intermediação</b> que aproxima pessoas que oferecem serviços (<b>Prestadores</b>) de pessoas que procuram esses serviços (<b>Clientes</b>). O Nexus <b>não presta</b> os serviços anunciados, não é empregador, sócio, representante ou fiador de nenhum Usuário e <b>não é parte</b> do contrato firmado entre Prestador e Cliente.</p>

    <h2>2. Aceite destes Termos</h2>
    <p>Ao criar uma conta ou entrar no Nexus, o Usuário declara que leu e concorda com estes Termos e com a <a class="link-simples" href="privacidade.php">Política de Privacidade</a>. Registramos a versão aceita, a data e o endereço IP do aceite, para fins de segurança e de comprovação do consentimento (LGPD, art. 7º, I e IX). Quando estes Termos mudarem, será pedido um novo aceite no próximo acesso.</p>

    <h2>3. Quem pode usar</h2>
    <ul>
        <li>Pessoas físicas com <b>18 anos ou mais</b> e plena capacidade civil.</li>
        <li>Uma única conta por pessoa, com <b>CPF e dados próprios e verdadeiros</b>, mantidos atualizados.</li>
        <li>É proibido usar documentos, fotos, nome ou dados de outra pessoa.</li>
    </ul>

    <h2>4. Conta e segurança de acesso</h2>
    <p>A senha é pessoal e intransferível; o Usuário responde por tudo o que for feito com a sua conta e deve avisar imediatamente em caso de uso indevido. O Nexus <b>nunca</b> pede a sua senha por mensagem, e-mail ou telefone. Para <b>anunciar serviços</b> e <b>reservar horários</b> é necessário ter o e-mail confirmado.</p>

    <h2>5. Verificação de perfil e selos</h2>
    <ul>
        <li><b>E-mail confirmado:</b> o Usuário clicou no link enviado ao e-mail cadastrado.</li>
        <li><b>Identidade verificada:</b> a equipe do Nexus conferiu, manualmente, um documento oficial com foto e uma selfie do Usuário. Os arquivos são <b>apagados logo após a análise</b>.</li>
        <li>Os selos indicam apenas que essas conferências foram feitas. <b>Eles não garantem</b> a qualidade do serviço, a idoneidade, a ausência de antecedentes nem o resultado do trabalho. O Nexus pode pedir nova verificação a qualquer momento.</li>
    </ul>

    <h2>6. Obrigações do Prestador</h2>
    <ul>
        <li>Publicar anúncios <b>verdadeiros</b> (descrição, preço, local, fotos próprias ou autorizadas).</li>
        <li>Possuir as habilitações, registros e licenças exigidos para a atividade e cumprir a legislação aplicável, incluindo o Código de Defesa do Consumidor e as obrigações fiscais e trabalhistas próprias.</li>
        <li>Honrar os horários aceitos; se precisar cancelar, avisar o Cliente o quanto antes pela plataforma.</li>
        <li>Não anunciar serviços ilegais, perigosos ou que não possa executar.</li>
    </ul>

    <h2>7. Obrigações do Cliente</h2>
    <ul>
        <li>Informar corretamente o endereço e os detalhes do serviço e estar disponível no horário reservado.</li>
        <li>Cancelar com antecedência quando não puder comparecer e pagar o valor combinado.</li>
        <li>Tratar o Prestador com respeito e não solicitar serviços ilegais.</li>
    </ul>

    <h2>8. Reservas e confirmação do serviço</h2>
    <ol>
        <li>O Cliente escolhe um horário livre na agenda do Prestador e envia a solicitação. O horário fica reservado enquanto aguarda resposta.</li>
        <li>O Prestador <b>aceita ou recusa</b>. Recusado ou cancelado, o horário volta a ficar livre.</li>
        <li>Depois do dia do serviço, <b>os dois lados confirmam</b> na plataforma que ele foi realizado. Só quando <b>ambos</b> confirmam o serviço fica <b>concluído</b>.</li>
        <li>Se houver divergência (por exemplo, um lado afirma que o serviço não aconteceu), qualquer das partes pode usar <b>"Relatar problema"</b> e a equipe analisará o caso.</li>
    </ol>

    <h2>9. Avaliações</h2>
    <ul>
        <li>Só podem avaliar os Clientes cujo serviço foi <b>concluído e confirmado pelos dois lados</b>.</li>
        <li>A avaliação deve ser verdadeira, baseada na experiência real, sem ofensas, discriminação ou dados pessoais de terceiros.</li>
        <li>É proibido comprar, trocar, forjar ou combinar avaliações. O Nexus pode remover conteúdos que violem estes Termos.</li>
    </ul>

    <h2>10. Pagamentos e regras de segurança</h2>
    <p>O Nexus <b>não processa pagamentos</b> e não garante valores, prazos ou reembolsos: o pagamento é combinado diretamente entre Prestador e Cliente. Para a sua segurança:</p>
    <ul>
        <li>Desconfie de pedidos de <b>pagamento antecipado integral</b>, de Pix para terceiros ou de links externos.</li>
        <li>Mantenha a conversa e a negociação dentro do chat do Nexus; mensagens ficam registradas para eventual análise.</li>
        <li>Nunca compartilhe senhas, códigos de verificação ou dados bancários. Confira o selo de verificação e as avaliações antes de contratar.</li>
        <li>Em caso de suspeita, use o botão <b>Denunciar</b> no anúncio ou no perfil.</li>
    </ul>

    <h2>11. Condutas proibidas</h2>
    <ul>
        <li>Aplicar golpes ou fraudes; criar <b>perfis falsos</b>; se passar por outra pessoa ou empresa.</li>
        <li>Publicar anúncios enganosos ou de serviços ilegais; burlar as verificações da plataforma.</li>
        <li>Assediar, discriminar, ameaçar ou ofender outros Usuários.</li>
        <li>Coletar dados de Usuários (raspagem), enviar spam, tentar acessar áreas restritas ou inserir código malicioso.</li>
        <li>Manipular avaliações ou compartilhar dados pessoais de terceiros sem autorização.</li>
    </ul>

    <h2>12. Denúncias e moderação</h2>
    <p>Qualquer Usuário pode denunciar anúncios, perfis e serviços. A equipe analisa as denúncias e pode, conforme a gravidade: advertir, remover anúncios, <b>suspender ou excluir contas</b> e, havendo indício de crime, colaborar com as autoridades. Sempre que possível informaremos o motivo; o Usuário pode contestar pelo contato indicado ao final.</p>

    <h2>13. Conteúdo publicado pelo Usuário</h2>
    <p>O Usuário continua titular dos textos e fotos que publica e declara ter os direitos sobre eles. Ao publicá-los, concede ao Nexus licença não exclusiva e gratuita para exibi-los na plataforma enquanto o anúncio estiver ativo.</p>

    <h2>14. Propriedade intelectual do Nexus</h2>
    <p>A marca, a logo, o layout e o código do Nexus pertencem ao Grupo Nexus e não podem ser copiados sem autorização.</p>

    <h2>15. Limitação de responsabilidade</h2>
    <p>O Nexus não responde pela qualidade, segurança, legalidade, pontualidade ou resultado dos serviços, nem por danos decorrentes da relação entre Prestador e Cliente, <b>exceto nos casos em que a lei imponha responsabilidade</b>. Empenhamo-nos em manter a plataforma segura e disponível, mas podem ocorrer instabilidades. Nada aqui afasta direitos do consumidor previstos em lei.</p>

    <h2>16. Privacidade e proteção de dados (LGPD)</h2>
    <p>O tratamento dos dados pessoais segue a <a class="link-simples" href="privacidade.php">Política de Privacidade</a>, que explica quais dados coletamos, por quê, por quanto tempo e como exercer os seus direitos.</p>

    <h2>17. Suspensão, encerramento e exclusão da conta</h2>
    <p>O Usuário pode excluir a conta a qualquer momento em <b>Meus dados e privacidade</b>. Ao excluir: os anúncios são removidos, as reservas abertas são canceladas (com aviso à outra parte) e os dados pessoais são eliminados ou anonimizados, conforme a Política de Privacidade. O Nexus pode suspender ou encerrar contas que violem estes Termos.</p>

    <h2>18. Alterações destes Termos</h2>
    <p>Podemos atualizar estes Termos. A versão vigente e a data ficam indicadas no topo da página e, havendo mudança relevante, será pedido um novo aceite.</p>

    <h2>19. Lei aplicável e foro</h2>
    <p>Estes Termos são regidos pelas leis da República Federativa do Brasil. Fica eleito o foro do domicílio do Usuário, quando consumidor, para resolver controvérsias.</p>

    <h2>20. Contato</h2>
    <p>Dúvidas, denúncias ou contestações: <b><?= e(EMAIL_REMETENTE) ?></b>.</p>
</article>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
