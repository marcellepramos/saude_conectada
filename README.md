

# Saúde Conectada

> Protótipo criado para o **1º Hackathon Tech Girls** (tema: Saúde Pública).
> **Todos os dados são fictícios.** Este sistema **não substitui** a avaliação de um profissional de saúde. Em emergência, ligue **192 (SAMU)**.

🔗 **Projeto no ar:** https://pluviatech.com.br/saude-conectada/

🔐 **Acesso da equipe (login):** usuário `enfermagem`. A senha de demonstração é enviada junto com a entrega e não fica no código público.

## O problema

Em emergências e atendimentos de urgência (UPAs, SAMU, hospitais), a equipe muitas vezes recebe o paciente **sem acesso ao histórico**: alergias, doenças e medicamentos em uso. Se a pessoa está inconsciente, confusa ou sozinha, essas informações podem não estar disponíveis. O desafio não é só a fila: é reunir informação útil **no momento certo**, sem criar barreiras ao atendimento.

## A solução

Uma plataforma de pré-triagem e informação clínica de emergência:

| Para quem | O que faz |
|---|---|
| **Paciente** | Escaneia o QR Code da unidade, envia a pré-triagem (com CPF fictício e nome da mãe) e acompanha a **própria** posição na fila (sem ver dados de outras pessoas). Pode gerar um cartão de emergência com QR, opcional. |
| **Todos (saúde pública)** | Na tela de pré-triagem e na fila, um carrossel com **3 informativos** do Ministério da Saúde (mpox, dengue e covid-19) com sintomas, sinais de alarme e prevenção, para informar quem espera. Funciona sem JavaScript e respeita a opção de menos movimento. |
| **Enfermagem** | Vê a fila, registra sinais vitais, **escolhe** a classificação de risco e chama o paciente para o consultório. |
| **Profissional (emergência)** | **Identifica o paciente sem cartão do SUS e sem celular** (veja abaixo) e abre o **resumo clínico** (alergias, condições, medicamentos, contato de emergência) informando o motivo; o acesso fica na **auditoria**. |

**O que o sistema não faz:** não diagnostica, não recomenda medicamentos, não define condutas e não decide a classificação de risco (isso é sempre do profissional).

## Como o paciente é identificado (inclusive inconsciente)

Uma pessoa, já cadastrada, desmaiada não consegue mostrar um cartão do SUS nem desbloquear o celular. Por isso o sistema não depende de QR para identificar:

1. **CPF (caminho principal):** é único por pessoa. Vem do documento encontrado com o paciente ou é informado por um acompanhante.
2. **Sem documento:** **nome + data de nascimento + nome da mãe**. O nome da mãe separa homônimos com a mesma data de nascimento (a busca ignora acentos e maiúsculas).
3. **QR do cartão ou da pulseira (opcional):** atalho para quem tiver.

O CPF não é guardado em texto: o banco guarda só um **hash com chave secreta (HMAC-SHA256)** e os 2 últimos dígitos, para conferência visual (`***.***.***-03`). O mesmo CPF em visitas diferentes reaproveita o mesmo cadastro.

**Regra do hackathon:** como só podem ser usados dados fictícios, o formulário **recusa CPFs com dígitos verificadores válidos** (todo CPF real é válido). Números inventados passam. Os CPFs de demonstração são `000.000.001-01`, `000.000.002-02` e `000.000.003-03` (inválidos de propósito, não pertencem a ninguém).

## Fluxo de demonstração

1. **Paciente** abre `triagem.php` (ou o QR da página inicial) e envia a pré-triagem → recebe um código e vê "Sua posição: 1º de N".
2. **Profissional** entra em `login.php` → no **Painel**, abre o paciente, registra os sinais vitais, escolhe o risco e clica em **Chamar paciente**.
3. A tela do paciente muda para **"Você foi chamado(a)! Consultório X"**.
4. No painel, em **Identificação de emergência**, busque por **CPF** (`000.000.001-01`), por **nome + nascimento + nome da mãe** (ex.: `maria`, `14/03/1958`, `joana`) ou pelo código `SC-1001` → informe o motivo → o resumo abre e o acesso aparece na **auditoria**.

## Tecnologias

- **PHP 8** (sem framework) + **SQLite** (via PDO) · HTML e CSS · hospedagem **HostGator** (cPanel)
- Código simples e comentado em português, para ser fácil de auditar.

### Por que PHP e SQLite?

A escolha veio das **restrições reais da hospedagem**, que era um requisito do hackathon: o plano da HostGator disponível não oferecia aplicações Python/Node nem MySQL, mas roda **PHP 8** com **SQLite**. Em vez de forçar uma stack que não rodaria, usei o que a hospedagem suporta e mantive o código organizado em camadas (`app/` para regras e segurança, páginas só para a interface), o que facilita trocar o banco ou migrar para outra linguagem em uma fase futura.

## Arquitetura

```
Interface (HTML/CSS)  →  Servidor (PHP: regras e segurança)  →  Banco (SQLite, 5 tabelas)
```

```
app/        configuração, banco, regras (fila, login, auditoria), segurança e layout
assets/     CSS e QR Code
dados/      banco SQLite (criado pelo instalador; não vai para o GitHub)
tests/      testes automáticos das regras principais
*.php       telas: index, triagem, fila, login, painel, resumo, sobre
```

Tabelas: `pacientes` (com `cpf_hash`, `cpf_final`, `nome_mae`), `atendimentos`, `profissionais`, `auditoria`, `tentativas` (controle do limite de login). Bancos de versões anteriores são atualizados automaticamente (migração).

## Segurança e privacidade (por projeto)

- Dados **100% fictícios**, com aviso e confirmação obrigatória no formulário.
- Senhas guardadas apenas como **hash** (`password_hash`); a senha de demonstração é **gerada aleatoriamente** na instalação (nada de senha no código público).
- **Limite de tentativas de login:** 5 erros seguidos bloqueiam o acesso por 15 minutos; mensagem de erro genérica (não revela se o usuário existe).
- Proteção contra **SQL Injection** (consultas preparadas), **XSS** (escape de toda saída) e **CSRF** (token em todos os formulários).
- Sessão com cookie `HttpOnly`/`SameSite`, renovação de ID no login e expiração por inatividade (30 min).
- Cabeçalhos de segurança (CSP, X-Frame-Options, etc.).
- **CPF protegido:** só o hash (HMAC com chave aleatória fora do GitHub) e os 2 últimos dígitos ficam no banco; a chave é gerada na instalação e protegida por `.htaccess`.
- **Minimização:** o QR Code contém só o endereço do sistema ou um código de identificação, nunca dados médicos; o resumo mostra origem e data de cada informação.
- Pastas internas e o banco ficam bloqueados para acesso direto pelo navegador (`.htaccess`).

## Como instalar (hospedagem com cPanel)

1. Envie os arquivos para a pasta do site (`public_html`).
2. Acesse `/instalar.php` e clique em **Instalar agora**: o banco é criado e uma **senha aleatória** é exibida **uma única vez**.
3. **Apague** o arquivo `instalar.php` do servidor.

Para rodar no computador: `php -S localhost:8000` na pasta do projeto (precisa de PHP 8 com `pdo_sqlite`).

## Testes

```
php tests/run.php
```

35 testes automáticos verificam: ordem da fila (risco e chegada), limite de tentativas de login (bloqueio e desbloqueio), mensagem genérica para usuário inexistente, senha sem texto puro, registro de auditoria, validação e hash de CPF, reaproveitamento do cadastro pelo mesmo CPF, busca por nome + nascimento + mãe (sem acento) e separação de homônimos. A migração de um banco antigo também foi testada. Além disso, o fluxo completo foi testado de ponta a ponta (paciente → enfermagem → chamada → resumo) e as proteções (CSRF, acesso sem login, XSS) foram verificadas.

## Roadmap (do protótipo à escala)

| Fase | Escopo |
|---|---|
| **1 – Protótipo (este)** | Cadastro, QR, pré-triagem, fila, resumo de emergência e auditoria |
| **2 – Piloto local** | Uma UPA, ambiente controlado, testes com usuários |
| **3 – Integração** | Sistemas locais, hospital e regulação; notificação de chamada no celular |
| **4 – Expansão** | Novas unidades e possível integração com a **RNDS** (HL7 FHIR R4), conforme requisitos e parcerias |

Indicadores previstos para o piloto: tempo de cadastro, completude dos dados, acessos bem-sucedidos ao histórico, satisfação de pacientes e profissionais e incidentes de segurança. Integrações com RNDS, SAMU, Bombeiros e hospitais dependem de credenciamento, validação técnica, governança e acordos institucionais; **não** estão implementadas nem aprovadas.


https://github.com/user-attachments/assets/db539e34-3884-452f-b0c5-8b7e3c542617


## Como usei IA

Usei o **Claude (Anthropic)** como parceiro de desenvolvimento, em um fluxo de **engenharia de prompt**: eu definia o problema, as restrições e os critérios, a IA propunha e escrevia código, e eu validava, testava e corrigia.

**Onde a IA ajudou:** análise de viabilidade em 4 dias, proposta de arquitetura, escrita do código PHP, testes automáticos, revisão de segurança e orientação passo a passo na hospedagem.

**O que foi decisão minha:**
- **Cortar o escopo** da proposta conceitual para um MVP da Fase 1 e **preferir fila de espera a chamada ativa** (mais simples e demonstrável).
- Exigir **limite de tentativas de login** e outras proteções desde o início.
- Usar **somente dados fictícios**, com aviso e confirmação no formulário.
- **Identificação única sem cartão**: percebi, ao testar, que o código `SC-1001` sozinho não identificava ninguém e que uma pessoa inconsciente não acessa o celular. Defini que a identificação deveria usar CPF e, sem documento, informações além de nome e data de nascimento por causa de homônimos, o que levou ao nome da mãe.
- Montar o **portfólio** na raiz do domínio, com o projeto em uma aba de projetos.

**Como validei o resultado:** rodei os testes automáticos, testei o fluxo completo em celular e computador no site publicado (QR, fila, chamada, resumo, auditoria, bloqueio de login), encontrei e pedi a correção de um erro de formatação no celular (checkbox) e conferi o certificado HTTPS. A IA não decide condutas clínicas: o sistema só organiza informações, e a classificação de risco é sempre do profissional.

Os principais pedidos feitos à IA estão resumidos em [`docs/PROMPTS.md`](docs/PROMPTS.md).

## Referências

- Rede Nacional de Dados em Saúde (RNDS) e Guia de Implementação HL7 FHIR R4 – Ministério da Saúde
- SAMU 192 – Ministério da Saúde
- Lei nº 13.709/2018 (LGPD)

_Saúde Conectada é uma proposta conceitual. Não representa serviço oficial do SUS nem integração aprovada com RNDS, SAMU, Bombeiros ou hospitais._
