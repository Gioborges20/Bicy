# Bicyclo

Sistema de planejamento e controle da produção (PCP) da **Vai de Bicy**, fábrica fictícia de bicicletas.

Trabalho da disciplina de Análise e Projeto de Sistemas, curso de Ciência da Computação da UNISC, com o prof. Rafael Peiter.

**Grupo:** Anna Luiza Schmitt, Érika Silveira Watte, Geórgia Gonçalves da Rosa, Giovana Borges, Natália Maria Keller e Vinícios Alex de Azeredo.

Este documento começou como o estudo de caso da primeira entrega (10/11/2026) e vai crescendo junto com o projeto. Para rodar o sistema na sua máquina, vá direto para [Como rodar o projeto](#como-rodar-o-projeto).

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

## O que o Bicyclo faz

O Bicyclo junta essas informações em um só lugar. Ele parte dos pedidos pendentes, calcula o material necessário pela estrutura de cada produto, confere com o estoque e ajuda a programar e acompanhar as ordens de produção.

```mermaid
flowchart LR
    P["Pedidos pendentes"] --> E["Estrutura do produto"] --> N["Cálculo de necessidades"] --> V{"Estoque cobre?"}
    V -->|sim| O["Ordem de produção"] --> S["Programação e acompanhamento"]
    V -->|não| F["Alerta de falta"]
```

Funcionalidades, de acordo com a especificação:

- consulta de pedidos pendentes (cliente, produto, quantidade e prazo);
- estrutura de cada produto, com materiais e quantidades;
- cálculo de necessidades de material para a produção planejada;
- verificação de estoque, apontando faltas;
- ordens de produção com produto, quantidade, prazo e recurso;
- programação das ordens (datas, prioridade e recurso), com sequência ajustável;
- acompanhamento da situação de cada ordem: planejada, em andamento, concluída ou atrasada;
- progresso da produção (planejado, produzido, restante e percentual);
- controle de prazos, destacando ordens que vão terminar depois da data do pedido;
- uma tela de visão geral do PCP com pendências e atrasos;
- controle por linha de produção, com fila, andamento, atrasos, recursos e sequenciamento de cada linha.

Os dados de partida vêm de sete arquivos JSON criados pelo grupo (produtos, materiais, estrutura, estoque, pedidos, recursos e ordens de produção), seguindo o layout fornecido pelo professor. Eles são importados para o banco na carga inicial e não ficam fixos no código. Entre eles há um pedido que pode ser atendido (PED-0005) e um que esbarra em falta de estoque (PED-0006, por falta de pneu aro 29).

### Premissas da geração dos dados

Todos os dados são fictícios, inclusive os nomes dos clientes, e seguem o layout fornecido pelo professor.

**Datas**

- A data de referência é 01/12/2026, que é também a posição do estoque.
- As datas vão de 19/10/2026 a 18/12/2026, dentro do limite de três meses.

**Produtos, materiais e roteiros**

- São quatro produtos e 19 materiais. A estrutura é simplificada e não lista todas as peças de uma bicicleta real.
- Há materiais usados em mais de um produto. O pneu, a câmara e o aro 29, por exemplo, vão na mountain bike e no kit de rodas.
- A perda é de 5% no tubo de alumínio (medido em metros) e de 10% na tinta em pó (em gramas). Nos demais materiais não é informada e conta como zero.
- O lote mínimo é de 10 unidades na bicicleta infantil e de 5 nos outros produtos.
- Os tempos do roteiro são em minutos por unidade. As bicicletas passam por corte, solda, pintura e montagem; o kit de rodas, pela bancada de rodas e pela montagem.
- A capacidade é de 8 horas por dia na pintura e na bancada de rodas, e de 16 horas nos outros recursos. A bancada de rodas (R05) está em manutenção.
- O prazo de reposição vai de 7 a 30 dias. No cubo de roda e na caixa do kit de rodas, ele não é informado.

**Estoque**

- A quantidade reservada corresponde ao saldo a produzir das ordens liberadas e em produção, já com a perda. No tubo de alumínio, 269,85 m foram arredondados para 270 m.
- Dois materiais estão abaixo do estoque mínimo: o pneu aro 29 e a caixa do kit de rodas.

**Pedidos e ordens de produção**

- Cada pedido tem um só produto. São nove pedidos e oito ordens, com todas as situações previstas no layout.
- Uma ordem pode não ter pedido: a OP-0008 é para estoque.
- A quantidade produzida pode diferir da planejada. A OP-0002 planejou 32 unidades para um pedido de 30 e concluiu 31, porque uma foi refugada na solda.

**Situações criadas para demonstração**

| Situação | Exemplo |
|---|---|
| Pedido que o saldo livre atende | PED-0005 |
| Pedido com falta de material | PED-0006 precisa de 120 pneus aro 29 e o saldo livre é 50 |
| Ordem com término previsto depois da entrega | OP-0003 termina em 04/12, e o PED-0003 vence em 02/12 |
| Ordem aberta com término vencido | OP-0004, prevista para 27/11 |
| Ordem cancelada junto com o pedido | OP-0005 e PED-0008 |
| Ordem que depende de recurso em manutenção | OP-0007, que usa a bancada de rodas |

### Linhas de produção

O controle por linha de produção é o requisito opcional, que vale ponto extra. São duas linhas:

| Linha | Produtos |
|---|---|
| L01 · Linha de bicicletas | Urbana aro 700, mountain bike aro 29 e infantil aro 16 |
| L02 · Linha de rodas | Kit de rodas aro 29 |

Cada produto pertence a uma linha, e a ordem de produção segue a linha do produto. A tela **Linhas** mostra, para cada uma, as ordens por situação, a previsão de atraso, o progresso, os recursos e a fila com os avisos. Na tela **Programação** dá para filtrar por linha e mudar a sequência de uma sem mexer na posição das ordens da outra. A montagem e embalagem é usada pelas duas linhas e aparece como recurso compartilhado.

O layout dos JSONs não prevê linhas. Por isso elas ficam em um arquivo à parte, `linhas_producao.json`, e os sete arquivos do layout não mudaram.

## Ferramentas e tecnologias

| | | Versão |
|---|---|---|
| Backend | PHP com Laravel | PHP 8.4, Laravel 13 |
| Frontend | Vue 3 com Vite, Vue Router e Pinia | Vue 3.5, Vite 8, Node 22 |
| Banco de dados | MySQL | 8.4 |
| Contêineres | Docker e Docker Compose | Docker Desktop atual |
| IDE | VS Code | |
| Versionamento | Git | |
| Repositório | GitHub | |
| Gestão das entregas | Jira | |

O Laravel expõe uma API REST e o Vue 3 consome essa API como uma aplicação separada. Backend, frontend e MySQL rodam em contêineres Docker, para que o projeto suba igual na máquina de qualquer integrante e na do professor. A carga inicial é feita pelo comando `php artisan db:seed`, que executa o seeder `PlanningDemoSeeder` e lê os arquivos de `backend/database/data/`.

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

**Como trabalhamos:** discutimos a ideia em grupo e escrevemos um documento prévio. A IA foi usada depois, para organizar esse documento em um formato mais claro.

**Ferramentas:** Claude (Anthropic), modelo Claude Opus 5.5, e ChatGPT (OpenAI).

**Para que usamos:** organizar o texto do README, sugerir nomes e configurar o Docker.

**Como revisamos:** conferimos tudo com a especificação e corrigimos o que não batia.

## Entregas

| Data | Entrega |
|---|---|
| 10/11/2026 | Estudo de caso (este documento) |
| 17/11/2026 | Protótipos de pelo menos 3 telas |
| 01/12/2026 | Sistema funcionando, código no GitHub, JSONs e link do Jira |

Critérios de avaliação: organização e uso das ferramentas de gestão (2,0), protótipo e interface (2,0), funcionalidade (3,0), apresentação e entrega conforme os requisitos (3,0) e controle por linha de produção como extra (1,0).

## Como rodar o projeto

Você só precisa instalar **Docker** e **Git**. PHP, Composer, Node e MySQL rodam dentro dos contêineres, então não é preciso instalar nenhum deles na sua máquina.

Na primeira vez leva uns 30 minutos, quase tudo esperando download. Depois disso, subir o projeto leva poucos segundos.

O passo a passo abaixo é para **Windows**, que é o que a maior parte do grupo usa. No Mac ou no Linux, pule o passo 1 e siga o resto igual.

### Pré-requisitos e versões

| Instalado na sua máquina | Versão utilizada |
|---|---|
| Git | 2.53.0 |
| Docker Engine (Docker Desktop) | 29.8.1 |
| Docker Compose | 5.5.1 |

| Dentro dos contêineres | Versão utilizada |
|---|---|
| PHP | 8.4.28 |
| Laravel | 13.40.0 |
| Composer (gerenciador de pacotes do PHP) | 2.11.3 |
| Node.js | 22.23.3 |
| npm (gerenciador de pacotes do JavaScript) | 10.9.9 |
| MySQL | 8.4.13 |

### Início rápido com Docker

Com Git, Docker Desktop aberto e acesso ao repositório, rode estes comandos na raiz do projeto. No Windows, o passo a passo abaixo orienta a usar o terminal do Ubuntu via WSL.

```bash
git clone --branch main git@github.com:Gioborges20/Bicy.git
cd Bicy
[ -f backend/.env ] || cp backend/.env.example backend/.env
docker compose run --rm --no-deps backend composer install
docker compose run --rm --no-deps backend php artisan key:generate
docker compose up -d
docker compose exec backend php artisan migrate
docker compose exec backend php artisan db:seed
```

Gere a chave apenas na primeira configuração de um novo `.env`. A última linha carrega os dados dos arquivos JSON; sem ela, o sistema abre vazio. O arquivo `.env` da raiz só é necessário para personalizar portas ou credenciais do Compose.

Abra <http://localhost:5173> e confira a tela **Programação**. Se a data de hoje estiver vazia, selecione no calendário um dia com ordens. Para verificar o backend, abra <http://localhost:8000/up> e <http://localhost:8000/api/planning>. Para uma cópia que você já tem, use `git switch main` e `git pull --ff-only`, e siga a linha de atualização em [No dia a dia](#no-dia-a-dia).


### Passo 1 · Instalar o WSL

O WSL é um Linux que roda dentro do Windows. É nele que o Docker e o projeto vão rodar.

1. Abra o menu Iniciar, procure por **PowerShell**, clique com o botão direito e escolha **Executar como administrador**.
2. Rode:

   ```powershell
   wsl --install
   ```

3. Reinicie o computador quando terminar.
4. Depois de reiniciar, uma janela do **Ubuntu** abre sozinha e pede um nome de usuário e uma senha. Pode ser qualquer um, só não esqueça a senha. Enquanto você digita a senha, nada aparece na tela. Isso é normal.

Daqui para frente, **todos os comandos são rodados no terminal do Ubuntu**. Para abrir, procure por "Ubuntu" no menu Iniciar.

> [!TIP]
> Se você já tinha o WSL, confira se é a versão 2 com `wsl -l -v` no PowerShell. A coluna VERSION precisa mostrar `2`.

### Passo 2 · Instalar o Docker Desktop

1. Baixe em <https://www.docker.com/products/docker-desktop/> e instale.
2. Na instalação, deixe marcada a opção **Use WSL 2 instead of Hyper-V**.
3. Abra o Docker Desktop e aceite os termos. Criar conta é opcional, pode pular.
4. Vá em **Settings** (engrenagem no canto superior) → **Resources** → **WSL Integration**, ligue a chave do **Ubuntu** e clique em **Apply & restart**.
5. No terminal do Ubuntu, confira:

   ```bash
   docker compose version
   ```

   Se aparecer `Docker Compose version` seguido de um número a partir de v2, está pronto.

> [!IMPORTANT]
> O Docker Desktop precisa estar **aberto** sempre que você for rodar o projeto. Ele pode ficar minimizado na bandeja do Windows.

### Passo 3 · Configurar o Git e o acesso ao GitHub

O repositório é privado. Antes de tudo, peça no grupo para ser adicionado como colaborador e aceite o convite que chega no seu e-mail.

No terminal do Ubuntu, diga ao Git quem você é (use o mesmo e-mail da sua conta do GitHub):

```bash
git config --global user.name "Seu Nome"
```

```bash
git config --global user.email "seu-email@exemplo.com"
```

Crie uma chave SSH. Ela é o que deixa seu computador conversar com o GitHub sem pedir senha. Aperte **Enter** em todas as perguntas:

```bash
ssh-keygen -t ed25519 -C "seu-email@exemplo.com"
```

Mostre a chave pública e copie a linha inteira, que começa com `ssh-ed25519`:

```bash
cat ~/.ssh/id_ed25519.pub
```

No GitHub, vá em **Settings** → **SSH and GPG keys** → **New SSH key**, cole a chave e salve.

Teste a conexão. Na primeira vez ele pergunta se você confia no GitHub, digite `yes`:

```bash
ssh -T git@github.com
```

A resposta deve ser `Hi seu-usuario! You've successfully authenticated...`.

### Passo 4 · Baixar o projeto

```bash
mkdir -p ~/projetos && cd ~/projetos
```

```bash
git clone git@github.com:Gioborges20/Bicy.git
```

```bash
cd Bicy
```

> [!WARNING]
> Deixe o projeto dentro do Linux (`~/projetos`), e não em uma pasta do Windows como `/mnt/c/Users/...`. Fora do Linux o projeto fica muito lento e dá erro de permissão.
>
> Para abrir no VS Code, rode `code .` dentro da pasta. Na primeira vez ele instala sozinho a extensão do WSL.

### Passo 5 · Preparar o backend (só na primeira vez)

Crie o arquivo de configuração do Laravel a partir do modelo:

```bash
cp backend/.env.example backend/.env
```

Instale as dependências do PHP. Na primeira vez o Docker também monta a imagem do backend, então demora alguns minutos:

```bash
docker compose run --rm --no-deps backend composer install
```

Gere a chave da aplicação:

```bash
docker compose run --rm --no-deps backend php artisan key:generate
```

### Passo 6 · Subir o projeto

```bash
docker compose up -d
```

Crie as tabelas no banco:

```bash
docker compose exec backend php artisan migrate
```

Confira se os três contêineres estão rodando:

```bash
docker compose ps
```

Devem aparecer `mysql`, `backend` e `frontend` com status **Up**.

### Passo 7 · Carregar os dados dos JSONs

```bash
docker compose exec backend php artisan db:seed
```

A carga lê os sete JSONs do layout e o `linhas_producao.json`, em `backend/database/data/`, com datas fixas (estoque na posição de 01/12/2026). Pode ser executada de novo sem perder alterações: registros já cadastrados não são atualizados, mesmo que um JSON mude. A única exceção é o produto que ainda está sem linha, que recebe a linha do arquivo.

Para recarregar do zero (**apaga os dados do banco**):

```bash
docker compose exec backend php artisan migrate:fresh
docker compose exec backend php artisan db:seed
```

### Passo 8 · Abrir no navegador

| Endereço | O que é |
|---|---|
| <http://localhost:5173> | **Bicyclo**, a tela do sistema (Vue) |
| <http://localhost:8000> | API do backend (Laravel) |

Na primeira vez, o frontend instala as dependências antes de abrir, o que leva 1 ou 2 minutos. Se a página não carregar de primeira, espere um pouco e atualize.

Pronto, o projeto está rodando.

### Sobre a carga e a API

Todos os registros e campos dos JSONs são importados, inclusive o roteiro dos produtos. Como o layout não define um recurso por ordem, cada ordem carregada recebe como recurso principal a primeira etapa do roteiro. Quem já tinha o banco com os exemplos antigos deve recriá-lo com `migrate:fresh` antes da carga, para não misturar os dados. A API pode ser consultada em `http://localhost:8000/api/planning` e a disponibilidade do Laravel em `http://localhost:8000/up`.

### Regras de cálculo

- **Necessidade de material:** quantidade a produzir × consumo por unidade × (1 + perda / 100). Soma as ordens planejadas e o saldo dos pedidos pendentes ou em produção que ainda não tem ordem aberta, inclusive ordens para estoque.
- **Saldo livre:** disponível − reservado. A falta é o que a necessidade passa do saldo livre.
- **Reserva e consumo:** liberar uma ordem reserva o material; apontar produção consome o estoque e a reserva; concluir ou cancelar devolve a reserva que sobrou. Sem material suficiente, a ordem não é liberada nem recebe apontamento. Reduzir a quantidade produzida devolve o material. No estoque inicial, a reserva corresponde ao saldo das ordens liberadas e em produção.
- **Atendimento do pedido:** cada pedido é avaliado isoladamente contra o saldo livre.
- **Capacidade:** as horas do roteiro para o saldo de cada ordem aberta são divididas igualmente entre os dias corridos até o término previsto e somadas por recurso. O cálculo não considera turnos, fins de semana nem a ordem das etapas, e ignora ordens com término vencido.

### Backend sem Docker

Para rodar somente o Laravel fora do Docker, use os comandos abaixo no PowerShell. Execute a cópia somente se ainda não tiver um `.env`. Configure `DB_HOST=127.0.0.1` e as credenciais do seu MySQL no arquivo antes de migrar.

```powershell
cd backend
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

### Testes

Os testes de backend usam SQLite em memória. Com as dependências instaladas:

```bash
docker compose run --rm --no-deps backend php artisan test
```

Para conferir os JSONs de `backend/database/data/` contra as regras do layout sem subir o backend, rode o `validar_dados.py` na raiz do projeto. Ele também lista os pedidos pendentes em ordem de prazo e diz quais podem ser atendidos com o saldo livre do estoque e quais têm falta de material:

```bash
docker run --rm -v "$PWD":/app -w /app python:3-alpine python validar_dados.py
```

Se você tiver Python 3 instalado, `python3 validar_dados.py` faz o mesmo.


### Frontend sem Docker

Com o Laravel rodando na porta 8000, abra outro terminal e use Node 22.18 ou posterior da série 22:

```powershell
cd frontend
npm ci
npm run dev
```

Abra `http://localhost:5173`. O Vite encaminha `/api` para `http://127.0.0.1:8000`. Se o Laravel estiver em outro endereço, defina `BACKEND_URL` no ambiente antes de iniciar o Vite.

### No dia a dia

| Quero... | Comando |
|---|---|
| Subir o projeto | `docker compose up -d` |
| Parar o projeto | `docker compose down` |
| Ver os logs | `docker compose logs -f` (Ctrl + C para sair) |
| Rodar um comando do Laravel | `docker compose exec backend php artisan ...` |
| Atualizar depois de um `git pull` | `docker compose run --rm --no-deps backend composer install` depois `docker compose up -d` e `docker compose exec backend php artisan migrate` |
| Ativar as linhas em um banco já carregado | Depois da atualização acima, `docker compose exec backend php artisan db:seed` |

> [!CAUTION]
> `docker compose down -v` (com `-v`) **apaga o banco de dados**. Use só se quiser começar do zero.

### Deu problema?

**`The command 'docker' could not be found in this WSL 2 distro`**
A integração com o WSL está desligada. Refaça o item 4 do [passo 2](#passo-2--instalar-o-docker-desktop) e confira se o Docker Desktop está aberto.

**`Permission denied (publickey)` ao clonar**
A chave SSH não foi cadastrada no GitHub, ou você ainda não aceitou o convite do repositório. Refaça o [passo 3](#passo-3--configurar-o-git-e-o-acesso-ao-github).

**`port is already allocated` ao subir**
Outro programa já está usando uma das portas. O mais comum é um MySQL ou XAMPP instalado no Windows usando a 3306. Feche esse programa, ou troque a porta do projeto:

```bash
cp .env.example .env
```

Abra o `.env` que acabou de ser criado na raiz e mude a porta que deu conflito (por exemplo, `DB_PORT=3307`). Depois rode `docker compose up -d` de novo.

**`Permission denied` em `backend/storage` ou ao salvar arquivos**
Seu usuário do Ubuntu tem um número diferente de 1000. Veja qual é com `id -u` e `id -g`, copie o modelo com `cp .env.example .env` e adicione no fim do `.env`:

```
UID=o-número-do-id-u
GID=o-número-do-id-g
```

Depois rode `docker compose up -d` de novo.

**A página em localhost:5173 não abre**
O frontend ainda está instalando as dependências. Acompanhe com `docker compose logs -f frontend` e espere aparecer `Local: http://localhost:5173/`.

## Telas do sistema

As capturas abaixo foram feitas com os dados da carga inicial, na data de referência de 01/12/2026. As imagens ficam em `docs/telas/`.

### Visão geral

Reúne o que pede atenção: 4 pedidos pendentes, 1 ordem atrasada, 1 ordem com término previsto depois da entrega, 1 material com falta, 2 abaixo do estoque mínimo e 1 recurso parado. Abaixo, o andamento da produção por situação (16 de 80 unidades produzidas nas ordens em aberto) e a programação das ordens em aberto.

![Tela Visão geral](docs/telas/visao-geral.png)

### Pedidos

Lista os pedidos com cliente, produto, quantidade, saldo, entrega, prioridade e situação. A coluna **Atendimento** diz se o estoque cobre o pedido: o PED-0006 aparece com falta de pneu aro 29, e o PED-0005 e o PED-0007 aparecem como atendíveis. Ao escolher um pedido, a tela mostra a estrutura do produto dele.

![Tela Pedidos](docs/telas/pedidos.png)

### Produtos

Mostra a estrutura e o roteiro de cada produto: os materiais, o tipo, a quantidade por unidade e a perda, além da unidade e do lote mínimo.

![Tela Produtos](docs/telas/produtos.png)

### Necessidades e estoque

Compara a necessidade de cada material com o estoque: disponível, reservado, saldo livre, mínimo e falta. Dos 19 materiais, 1 tem falta e 2 estão abaixo do mínimo. O botão **Gerar lista de compras** monta, pronta para copiar, a lista dos materiais em falta com as quantidades.

![Tela Necessidades e estoque](docs/telas/necessidades.png)

### Ordens de produção

Lista as ordens com produto e etapas do roteiro, quantidade, prioridade, período previsto, entrega do pedido, progresso e situação. Os avisos aparecem na própria linha: a OP-0003 termina depois da entrega do pedido e a OP-0004 está atrasada. O botão **Nova ordem** cria uma ordem a partir de um pedido ou para estoque.

![Tela Ordens de produção](docs/telas/ordens.png)

### Programação

Organiza as ordens no tempo. O calendário mostra quantas ordens estão programadas em cada dia do mês, e o botão **Lista** esconde o calendário para mostrar só as ordens do dia. Dá para escolher a data, voltar para hoje e filtrar por linha de produção. Na lista do dia escolhido, a coluna **Sequência** permite subir ou descer uma ordem na fila.

![Tela Programação](docs/telas/programacao.png)

### Linhas

Mostra cada linha separadamente, que é o requisito extra. Na L01 · Linha de bicicletas aparecem a contagem de ordens por situação, a previsão após a entrega, os recursos da linha (a montagem e embalagem é compartilhada com a linha de rodas) e o progresso: 16 de 60 unidades, ou 26%. Abaixo fica a fila da linha, com a sequência e os avisos de cada ordem. O link **Programar linha** abre a Programação já filtrada por essa linha.

![Tela Linhas de produção](docs/telas/linhas.png)

## Estrutura de pastas

| Pasta | Conteúdo |
|---|---|
| `backend/` | API REST em Laravel |
| `backend/app/` | Código da aplicação: controllers, validações e respostas da API (`Http/`), modelos (`Models/`) e regras do PCP (`Services/`) |
| `backend/bootstrap/` | Inicialização do Laravel |
| `backend/config/` | Arquivos de configuração do Laravel |
| `backend/database/` | Migrações, seeders e factories do banco |
| `backend/database/data/` | Os arquivos JSON da carga inicial: os sete do layout e o de linhas de produção |
| `backend/routes/` | Definição das rotas; as da API ficam em `api.php` |
| `backend/tests/` | Testes automatizados do backend e de consistência dos JSONs |
| `frontend/` | Interface em Vue 3 |
| `frontend/src/views/` | As telas do sistema |
| `frontend/src/components/` | Componentes reutilizados entre as telas |
| `frontend/src/layouts/` | Estrutura comum das páginas, com o menu de navegação |
| `frontend/src/router/` | Rotas das telas |
| `frontend/src/stores/` | Estado compartilhado (Pinia) |
| `frontend/src/services/` | Chamadas à API |
| `docker/` | Dockerfile da imagem do backend |
| `validar_dados.py` | Script que confere os JSONs contra o layout e lista as faltas dos pedidos pendentes |
