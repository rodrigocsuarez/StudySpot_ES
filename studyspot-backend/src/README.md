# StudySpot
Projeto  WEB 

> **Proposta de Valor:** Plataforma web colaborativa focada na localização, partilha e avaliação de espaços de estudo (cafés, bibliotecas e espaços de cowork), otimizada para as necessidades de estudantes e trabalhadores remotos.

---

##  O Problema
Atualmente, os estudantes usam ferramentas generalistas (Google Maps/TripAdvisor) que focam no valor comercial. O **StudySpot** resolve a falta de informação sobre métricas cruciais: qualidade do Wi-Fi, tomadas, ruído e lotação.

##  A Solução
Um mapa interativo onde os utilizadores podem:
* Partilhar novos "spots".
* Avaliar locais existentes com critérios técnicos.
* Filtrar por necessidades específicas (ex: "preciso de tomadas agora").

##  Requisitos Funcionais 
* **RF01 - Gestão de Perfis:** Registo e login de utilizadores.
* **RF02 - Mapa Interativo:** Visualização de locais via geolocalização.
* **RF03 - CRUD de Spots:** Adicionar e visualizar detalhes de locais.
* **RF04 - Sistema de Avaliações:** Ratings quantitativos (Ruído, Wi-Fi, Tomadas, Lotação).
* **RF05 - Motor de Recomendação:** Ranking baseado em preferências.
* **RF06 - Backoffice Administrativo:** Gestão de conteúdos e estatísticas.

##  Stack Tecnológica
* **Frontend:** HTML, CSS, JavaScript.
* **Backend:** PHP.
* **Base de Dados:** MySQL.

## Logo
<img width="1024" height="1024" alt="logo" src="https://github.com/user-attachments/assets/a011984c-c082-4d5c-a08e-2ac1450803e7" />



## MockUps

Login
<img width="1115" height="723" alt="Captura de ecrã 2026-05-29, às 13 52 01" src="https://github.com/user-attachments/assets/70b42814-84e2-4ac4-a8f4-554c8897ead8" />

Homepage
<img width="1121" height="719" alt="Captura de ecrã 2026-05-29, às 13 52 44" src="https://github.com/user-attachments/assets/074b1ddd-7de2-4a84-902e-5a67e82393e5" />

Spot
<img width="961" height="616" alt="Captura de ecrã 2026-05-29, às 13 53 17" src="https://github.com/user-attachments/assets/4bbcc39f-1cf8-4ca8-af25-80384f166b5f" />

Review
<img width="1111" height="717" alt="Captura de ecrã 2026-05-29, às 13 53 53" src="https://github.com/user-attachments/assets/ef38038b-5bed-42b9-8711-222495b485ad" />

Criar Spot
<img width="1047" height="679" alt="Captura de ecrã 2026-05-29, às 13 54 32" src="https://github.com/user-attachments/assets/277ea594-bd21-46ad-9ed1-44585f39bbee" />

Spot Pendente
<img width="1120" height="795" alt="Captura de ecrã 2026-05-29, às 13 54 59" src="https://github.com/user-attachments/assets/bf4b6a70-96d9-4449-92e1-c039006d67f8" />




## Funcionalidades Implementadas
* **Mapa Interativo**
* **Cálculo das Médias**
* **Reviews (Avaliações)**
* **Criar Spot**
* **Listagem de Spots**
* **Ecrã de Perfil**
* **Upload e Visualização de Fotografia**
* **Painel Administrativo (Adm)**

## Mid-fidelity Wireframe 
<img width="942" height="639" alt="Captura_de_ecra_2026-04-27_005221" src="https://github.com/user-attachments/assets/f1e56082-5b4f-464f-b54b-c9fc2b837f76" />


## 4. Implementação Técnico-Prática e Documentação da API REST

O ambiente de desenvolvimento local foi estabelecido utilizando o MAMP (Apache/MySQL) e o controlo de versões via GitHub para colaboração do grupo. A principal conquista técnica iniciou-se com a implementação da base de dados (em MySQL via PDO) e do CRUD de Spots. A comunicação entre o *Frontend* (Cliente) e o *Backend* (Servidor) é feita de forma assíncrona (Fetch API), utilizando exclusivamente o formato **JSON** (`application/json`) para respostas estruturadas e objetos `FormData` para o envio de dados. 

A segurança, o controlo de acessos e a gestão de estado são assegurados inteiramente *Server-Side* através de sessões em PHP (`$_SESSION`), mitigando a exposição de dados sensíveis no lado do cliente.

### 4.1. Autenticação e Sessões

**Login / Registo**
* **Endpoint:** `/api/auth.php`
* **Método:** `POST`
* **Parâmetros (Body):** `email`, `senha`, `nome` (apenas no registo), `acao` ('login' ou 'registar').
* **Descrição:** Valida e sanitiza os inputs. As passwords nunca são gravadas em texto limpo, utilizando a função `password_hash()` (Bcrypt). Inicia a sessão no servidor, guardando o ID e as permissões (`role`) do utilizador para autorização em endpoints fechados.

**Logout**
* **Endpoint:** `/api/logout.php`
* **Método:** `GET` / `POST`
* **Descrição:** Invoca `session_destroy()` para eliminar o rastreio do utilizador no servidor e redireciona a interface de volta para a visão pública do mapa.

### 4.2. Endpoints Públicos e de Utilizador (CRUD)

**Obter Locais (Motor de Recomendação)**
* **Endpoint:** `/api/get_spots.php`
* **Método:** `GET`
* **Autenticação:** Opcional (o comportamento muda se logado).
* **Descrição:** Retorna a lista de espaços aprovados (`status = 1`). Se existir uma sessão ativa, o servidor cruza as médias globais de cada local com as preferências estritas do utilizador através do algoritmo da **Distância de Manhattan**. O servidor injeta a chave `match_score` no JSON e devolve o *array* nativamente ordenado por taxa de compatibilidade.

**Submeter Novo Local**
* **Endpoint:** `/api/create_spot.php`
* **Método:** `POST`
* **Content-Type:** `multipart/form-data`
* **Autenticação:** Obrigatória.
* **Parâmetros:** `nome`, `tipo`, `descricao`, `lat`, `lng`, `imagem` (Ficheiro).
* **Descrição:** Grava as coordenadas geográficas capturadas no Leaflet. O local é guardado com estado oculto por defeito (`status = 0`) para posterior moderação. Efetua o upload físico e validação da extensão da imagem no servidor.

**Avaliar um Local (Review)**
* **Endpoint:** `/api/submit_review.php`
* **Método:** `POST`
* **Autenticação:** Obrigatória.
* **Parâmetros:** `spot_id`, `ruido`, `lotacao`, `tomadas`, `wifi`, `comentario`.
* **Descrição:** Regista a avaliação quantitativa (escala 1-5) e qualitativa do espaço. Implementa mecanismos de bloqueio (*Anti-Spam*) com base em queries prévias para impedir avaliações duplicadas do mesmo utilizador no mesmo spot.

### 4.3. Endpoints de Administração (Backoffice)
> **Nota:** Estes endpoints exigem a verificação da flag `$_SESSION['is_admin'] == 1`. Tentativas de injeção direta de URL por utilizadores sem privilégios resultam num bloqueio de execução (HTTP 403 / Redirecionamento).

**Listar Fila de Aprovação**
* **Endpoint:** `/api/admin_get_pending.php`
* **Método:** `GET`
* **Descrição:** Executa um `SELECT` rigoroso para filtrar apenas locais cuja coluna de estado indique pendência (`status = 0`), alimentando o painel de moderação.

**Atualizar Status do Local**
* **Endpoint:** `/api/admin_update_status.php`
* **Método:** `POST`
* **Parâmetros:** `id` (ID numérico do Spot), `status` (1 = Aprovar, 2 = Rejeitar).
* **Descrição:** Executa a operação de `UPDATE` na base de dados, utilizando *Prepared Statements* (PDO) para definir se o local passa a constar no mapa público ou se é descartado.

### 4.4. Códigos de Estado (HTTP Status Codes) Implementados

A API foi programada para respeitar o protocolo HTTP, devolvendo os códigos adequados à infraestrutura do Frontend:
* **200 OK:** Sucesso nas consultas transacionais (ex: leitura e processamento de locais).
* **201 Created:** Sucesso na inserção de uma nova entidade na Base de Dados.
* **401 Unauthorized:** Interceção de um utilizador anónimo a tentar realizar um método protegido (ex: submeter avaliação).
* **403 Forbidden:** Tentativa de um utilizador nível 'User' a aceder a ficheiros da diretoria de administração.
* **500 Internal Error:** Exceções do lado do servidor capturadas pelas estruturas `try-catch` do PDO em caso de falha de conexão MySQL.

## 5. Objetivos da Fase 3 Concluídos com Sucesso
O grupo orgulha-se de ter implementado todas as funcionalidades propostas no roteiro estipulado como "Próximos Passos" na Fase 2:

### 5.1. Refinamento do Algoritmo de Recomendação (RF05)
Transformámos os dados da nossa base de dados num motor de recomendação inteligente que cruza as avaliações médias (já suportadas pelo modelo de dados) com o perfil dinâmico de cada utilizador.
* O nosso backend (PHP) calcula a compatibilidade (*Match Score*) em tempo real calculando a **Distância Absoluta** entre as preferências do utilizador (definidas de 1 a 5) e as médias reais de cada local.
* Através da ordenação com o *Spaceship Operator* do PHP, os "Spots" com maior percentagem de compatibilidade são empurrados dinamicamente para o topo da listagem e do mapa.

### 5.2. Backoffice e Dashboard Administrativo (RF06)
Criámos a área administrativa para gestão dos spots e visualização de métricas, garantindo um fluxo de moderação seguro para o projeto.
* Implementámos um painel de administração (`admin.php`) protegido pela verificação de Variáveis de Sessão globais (`$_SESSION`).
* Apenas os utilizadores com permissões de administrador conseguem aceder a esta área, onde são listados os locais submetidos por outros utilizadores que aguardam aprovação. O administrador pode então aprová-los (passando a aparecer no mapa) ou eliminá-los do sistema.

### 5.3. Testes de Usabilidade e Adaptação
A interface foi alvo de testes finais e foi otimizada para garantir a melhor navegação possível em diversos tamanhos de ecrã, fechando o ciclo de desenvolvimento com uma aplicação estável e de rápida resposta.

## 6. Segurança e Otimização
Além das funcionalidades visuais, o código backend sofreu rigorosas revisões de segurança e otimização:
* **Proteção contra SQL Injection:** Adotou-se como regra estrutural a utilização de *Prepared Statements* (via biblioteca PDO) em todos os formulários e pontos de contacto que recebam *input* do utilizador. A estrutura da *query* é separada dos dados introduzidos, impossibilitando injeções maliciosas.
* **Gestão de Ficheiros:** Para otimizar a velocidade da base de dados relacional, as fotografias reais dos locais submetidas pelos utilizadores não são guardadas na base de dados (evitando a sobrecarga de BLOBs), mas sim fisicamente na pasta `/uploads` do servidor, guardando-se apenas o respetivo URL/caminho no MySQL.
* **Comunicação Assíncrona:** Integrámos chamadas *Fetch API* (JavaScript) para submissão de avaliações, melhorando a fluidez da Experiência de Utilizador (UX) sem necessidade de recarregar a página visualmente.
