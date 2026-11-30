<?php
require_once __DIR__ . '/includes/seguranca.php';
$titulo_pagina = 'Sobre nós';
$pagina_ativa  = 'sobre';
require __DIR__ . '/includes/cabecalho.php';
?>
<div class="container">
<div class="titulo-pagina">
        <h1>Sobre Nós — Nexus</h1>
        <p>Conheça a nossa empresa, nossa proposta e o objetivo do nosso projeto.</p>
    </div>

<main class="conteudo-sobre">

        <!-- QUEM SOMOS -->
        <section class="bloco-sobre">
            <h3>Quem somos</h3>
            <p>
                A Nexus é uma empresa criada como parte do nosso Trabalho de
                Conclusão de Curso (TCC), com o objetivo de desenvolver uma
                plataforma que facilite a conexão entre prestadores de serviços
                e pessoas que precisam contratar esses serviços.
            </p>
            <p>
                A ideia surgiu a partir da necessidade de criar uma forma mais
                simples e organizada de encontrar profissionais e divulgar
                serviços. Por meio da plataforma, um trabalhador pode anunciar
                o que oferece, enquanto um cliente pode pesquisar diferentes
                opções e entrar em contato com o profissional de acordo com
                sua necessidade.
            </p>
        </section>

        <!-- OBJETIVO -->
        <section class="bloco-sobre">
            <h3>Nosso objetivo</h3>
            <p>
                Nosso principal objetivo é atuar como um intermediador de
                anúncios de serviços, aproximando quem oferece um serviço de
                quem está procurando por ele.
            </p>
            <p>
                A Nexus busca tornar esse processo mais simples, permitindo
                que os usuários encontrem diferentes profissionais e serviços
                em um único lugar.
            </p>
        </section>

        <!-- COMO FUNCIONA -->
        <section class="bloco-sobre">
            <h3>Como funciona</h3>
            <p>
                A plataforma funciona de maneira simples:
            </p>
            <div class="passo">
                Prestador de serviço
                <span>→</span>
                Anuncia seu serviço
                <span>→</span>
                Cliente encontra o anúncio
                <span>→</span>
                Cliente entra em contato
                <span>→</span>
                Serviço é contratado
            </div>
            <p>
                Os profissionais podem divulgar informações sobre seus
                serviços, enquanto os clientes podem pesquisar anúncios e
                encontrar opções que atendam às suas necessidades.
            </p>
        </section>

        <!-- PARA QUEM É -->
        <section class="bloco-sobre">
            <h3>Para quem é a Nexus?</h3>
            <p>
                A plataforma foi desenvolvida pensando principalmente em
                dois tipos de usuários:
            </p>
            <div class="usuarios">
                <div class="card-usuario">
                    <h3>Prestadores de serviços</h3>
                    <p>
                        Profissionais que desejam divulgar seu trabalho,
                        apresentar seus serviços e alcançar possíveis
                        novos clientes.
                    </p>
                </div>
                <div class="card-usuario">
                    <h3>Clientes</h3>
                    <p>
                        Pessoas que estão procurando profissionais ou
                        serviços específicos e desejam encontrar diferentes
                        opções de forma prática.
                    </p>
                </div>
            </div>
        </section>

        <!-- NOSSA PROPOSTA -->
        <section class="bloco-sobre">
            <h3>Nossa proposta</h3>
            <p>
                A proposta da Nexus é facilitar a comunicação entre
                profissionais e clientes, oferecendo um espaço organizado
                para divulgação e busca de serviços.
            </p>
            <p>
                Nosso projeto busca utilizar a tecnologia para solucionar
                uma necessidade do dia a dia: encontrar um profissional ou
                divulgar um serviço de maneira mais prática.
            </p>
        </section>

        <!-- SOBRE O PROJETO -->
        <section class="bloco-sobre">
            <h3>Sobre o projeto</h3>
            <p>
                Este projeto representa nossa visão de mercado, unindo tecnologia 
                e usabilidade para transformar a contratação de serviços autônomos.
            </p>
        </section>

        <!-- BOTÃO PARA OUTRA PÁGINA -->
        <div class="area-botao">
            <a href="massante.php" class="btn-navegacao">Voltar para o Início</a>
        </div>

    </main>
</div>
<?php require __DIR__ . '/includes/rodape.php'; ?>
