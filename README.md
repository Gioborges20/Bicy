# Bicyclo

Sistema de planejamento e controle da produção (PCP) da **Vai de Bicy**, fábrica fictícia de bicicletas.

Trabalho da disciplina de Análise e Projeto de Sistemas, curso de Ciência da Computação da UNISC, com o prof. Rafael Peiter.

**Grupo:** Anna Luiza Schmitt, Érika Silveira Watte, Geórgia Gonçalves da Rosa, Giovana Borges, Natália Maria Keller e Vinícios Alex de Azeredo.

Este documento é o estudo de caso da primeira entrega (10/11/2026). Ao longo do semestre ele vai ganhar as instruções de instalação, a estrutura de pastas e os arquivos JSON do sistema.

---

## A empresa

A Vai de Bicy é uma indústria de médio porte em Santa Cruz do Sul (RS), com cerca de 80 funcionários. Ela vende para lojas de bicicleta, redes de varejo e distribuidores do Rio Grande do Sul e de Santa Catarina.

Os quadros são feitos dentro da fábrica, a partir de tubos de alumínio. O resto (pneus, freios, correntes, selins etc.) é comprado de fornecedores e montado na linha.

### Produtos

| Produto | Para quem |
|---|---|
| Urbana aro 700 | Quem usa a bicicleta para ir ao trabalho ou à faculdade |
| Mountain bike aro 29 | Trilha e estrada de chão |
| Infantil aro 16 | Crianças de 4 a 7 anos |
| Kit de rodas aro 29 | Vendido separado, para reposição |

### Materiais

- **Matéria-prima:** tubo de alumínio e tinta em pó.
- **Componentes comprados:** guidão, selim, pneu, câmara, corrente, freio, aro e cubo.
- **Embalagem:** caixa de papelão e espuma de proteção.

Vários componentes são usados em mais de um modelo. O pneu aro 29, por exemplo, vai tanto na mountain bike quanto no kit de rodas. Quando os dois têm pedido na mesma semana, um acaba tirando material do outro.

### Processo de fabricação

```mermaid
flowchart LR
    A["Corte dos tubos"] --> B["Solda do quadro"] --> C["Pintura eletrostática"] --> D["Montagem e embalagem"]
```

A pintura é o gargalo: a estufa de cura comporta poucos quadros por vez, então qualquer atraso ali empurra a montagem inteira. Quando uma máquina para por manutenção, as ordens precisam ser reprogramadas.

## O problema

Hoje pedidos, estoque e produção ficam em planilhas separadas, cada uma mantida por um setor. Na prática isso gera três situações recorrentes:

1. A falta de pneu ou de freio só aparece quando a bicicleta já está na montagem.
2. O encarregado reorganiza a fila de produção à mão, sem saber direito o impacto nos prazos.
3. O atraso de um pedido só é percebido quando o cliente liga cobrando.

Ninguém consegue responder rápido o que, quanto e quando produzir, nem se um pedido vai sair no prazo.

## O que o Bicyclo vai fazer

O Bicyclo junta essas informações em um só lugar. Ele parte dos pedidos pendentes, calcula o material necessário pela estrutura de cada produto, confere com o estoque e ajuda a programar e acompanhar as ordens de produção.

```mermaid
flowchart LR
    P["Pedidos pendentes"] --> E["Estrutura do produto"] --> N["Cálculo de necessidades"] --> V{"Estoque cobre?"}
    V -->|sim| O["Ordem de produção"] --> S["Programação e acompanhamento"]
    V -->|não| F["Alerta de falta"]
```

Funcionalidades previstas, de acordo com a especificação:

- consulta de pedidos pendentes (cliente, produto, quantidade e prazo);
- estrutura de cada produto, com materiais e quantidades;
- cálculo de necessidades de material para a produção planejada;
- verificação de estoque, apontando faltas;
- ordens de produção com produto, quantidade, prazo e recurso;
- programação das ordens (datas, prioridade e recurso), com sequência ajustável;
- acompanhamento da situação de cada ordem: planejada, em andamento, concluída ou atrasada;
- progresso da produção (planejado, produzido, restante e percentual);
- controle de prazos, destacando ordens que vão terminar depois da data do pedido;
- uma tela de visão geral do PCP com pendências e atrasos.

Os dados de partida vêm de sete arquivos JSON criados pelo grupo (produtos, materiais, estrutura, estoque, pedidos, recursos e ordens de produção), seguindo o layout fornecido pelo professor. Eles são importados para o banco na carga inicial e não ficam fixos no código. Vamos incluir pelo menos um pedido que pode ser atendido e um que esbarra em falta de estoque.

Se sobrar tempo, vamos implementar o controle por linha de produção, que vale ponto extra.

## Ferramentas e tecnologias

| | |
|---|---|
| Backend | PHP com Laravel |
| Frontend | Vue 3 |
| Banco de dados | MySQL |
| Contêineres | Docker |
| IDE | VS Code |
| Versionamento | Git |
| Repositório | GitHub |
| Gestão das entregas | Jira |

O Laravel expõe uma API REST e o Vue 3 consome essa API como uma aplicação separada. Backend, frontend e MySQL rodam em contêineres Docker, para que o projeto suba igual na máquina de qualquer integrante e na do professor. A importação dos JSONs vai ser um comando Artisan.

As versões exatas de cada ferramenta entram aqui quando o ambiente estiver montado.

## Como organizamos o trabalho

Usamos o Jira com um quadro Kanban, sem sprints. Como as entregas da disciplina já marcam o ritmo (10/11, 17/11 e 01/12), preferimos um fluxo contínuo com limite de tarefas em andamento.

Colunas do quadro: Backlog → A fazer → Em andamento → Em revisão → Em teste → Concluído.

Combinados do grupo:

- cada pessoa fica com no máximo duas tarefas entre "Em andamento" e "Em revisão";
- o topo do backlog é sempre o próximo a entrar;
- uma tarefa só vai para "Concluído" depois de revisada em pull request no GitHub;
- documentação e protótipos também viram cartões no quadro, não só código;
- os cartões são atualizados durante o trabalho, não no fim.

Riscos que estamos acompanhando:

- **Prazo curto entre as entregas.** Fechar o escopo cedo e deixar o ponto extra por último.
- **JSONs inconsistentes entre si** (um pedido de produto que não existe, por exemplo). Revisar as referências antes de importar.
- **Ambiente que só funciona em uma máquina.** Por isso o Docker, e o passo a passo será testado num computador limpo.
- **Alterações de programação perdidas ao reiniciar.** Elas ficam gravadas no MySQL e a carga dos JSONs não sobrescreve.

Projeto no Jira: <https://analiseprojsistemas.atlassian.net/jira/software/projects/KAN/list>

## Uso de IA

**Ferramentas:** Claude (Anthropic), incluindo o Claude Code com o modelo Claude Opus 5.5, e ChatGPT (OpenAI).

**Para que usamos:**

- discutir opções de stack e de metodologia de gestão;
- sugerir nomes e organizar a estrutura deste documento e do cronograma;
- revisar a redação do README.

**Como revisamos:** todo texto gerado foi comparado com a especificação da disciplina e ajustado pelo grupo. Um exemplo: no começo a IA tratou o projeto como um sistema de pedidos e vendas. Ao comparar com a especificação, corrigimos o enfoque para PCP, já que os pedidos servem só como ponto de partida para a produção.

## Entregas

| Data | Entrega |
|---|---|
| 10/11/2026 | Estudo de caso (este documento) |
| 17/11/2026 | Protótipos de pelo menos 3 telas |
| 01/12/2026 | Sistema funcionando, código no GitHub, JSONs e link do Jira |

Critérios de avaliação: organização e uso das ferramentas de gestão (2,0), protótipo e interface (2,0), funcionalidade (3,0), apresentação e entrega conforme os requisitos (3,0) e controle por linha de produção como extra (1,0).

## Próximas seções

Para a entrega final este README ainda vai receber:

- pré-requisitos, com as versões usadas;
- passo a passo para clonar, instalar, configurar as variáveis de ambiente e carregar os JSONs;
- estrutura de pastas, com uma linha sobre cada pasta principal.
