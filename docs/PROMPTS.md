# Engenharia de prompt: como conduzi o projeto

Resumo dos principais pedidos feitos à IA (Claude) e do que cada um produziu. São versões resumidas, não transcrições literais.

| # | O que pedi (resumo) | Por que assim | Resultado / o que validei |
|---|---|---|---|
| 1 | Enviei a proposta conceitual em PDF e as regras do hackathon, e perguntei se era possível concluir em 4 dias e como. | Dar **contexto completo** (documento + regras + prazo) antes de pedir uma solução. | Análise de viabilidade e proposta de **cortar o escopo** para uma Fase 1. Decidi seguir com o corte. |
| 2 | Perguntei se uma **fila de espera** seria mais simples que um **chamado** ao paciente. | Comparar alternativas antes de construir. | Fila com posição e atualização automática; a "chamada" ficou simulada. |
| 3 | Pedi uma **arquitetura** simples e perguntei como seria o teste, já que a hospedagem não tinha MySQL nem Python. | Informar as **restrições reais** do ambiente. | Troca para **PHP + SQLite**; plano de testes automáticos e manuais. |
| 4 | Pedi o projeto completo, com requisitos de segurança: limite de tentativas de login, proteção contra os ataques mais comuns, auditoria e dados fictícios. | Colocar **segurança como requisito**, não como complemento. | Código com hash de senha, bloqueio de login, CSRF, escape de saída, auditoria e avisos. Rodei os testes e conferi cada proteção. |
| 5 | Pedi o passo a passo da hospedagem (cPanel, domínio, instalação) e enviei capturas de tela dos erros. | **Mostrar o erro real** (print) em vez de descrever. | Diagnóstico de cada erro (SSL, domínio, plano) e correção. |
| 6 | Testei no celular e relatei o que estava errado: checkbox desformatado e QR apontando para o endereço errado. | Testar em **dispositivo real** e reportar com precisão. | Correção do layout e novo QR. |
| 7 | Questionei: o código SC-1001 sozinho não identifica o paciente. A pessoa desmaiada não acessa o celular, e podem existir homônimos com a mesma data de nascimento. | Aplicar **conhecimento do domínio** e raciocínio sobre o caso real. | Identificação por **CPF (hash)**, busca por **nome + nascimento + nome da mãe**, recusa de CPF válido (regra do hackathon) e migração do banco. |
| 8 | Pedi que o portfólio na raiz do domínio tivesse uma linguagem mais ampla (negócios, tecnologia e IA), e não só de contabilidade. | **Direção de conteúdo**: ajustar o texto à minha trajetória. | Reescrita dos textos do portfólio e do currículo. |

## Princípios que segui

- **Contexto antes do pedido:** documento, regras, prazo e limites do ambiente.
- **Requisitos explícitos:** segurança, privacidade e dados fictícios desde o início.
- **Iterar com evidência:** capturas de tela e testes reais, não suposições.
- **A IA propõe, eu decido e valido:** nada foi publicado sem teste.
