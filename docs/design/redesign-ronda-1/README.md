# Laudi Maison — redesign, ronda 1 — entire project

This project’s pages, files, and uploads as this browser tab had them at export.
Anything left out is listed below.

## Contents

### Aviso de pré-visualização

> **Não é código da aplicação e não deve ser copiado para produção.** Os
> ficheiros `.dc.html` são artefactos de pré-visualização do designer. Abrir um
> artboard num navegador executa JavaScript local e pode carregar dependências
> externas (Google Fonts e, através do runtime, `cdn.jsdelivr.net`). Não abrir os
> artboards com dados reais nem copiar `_runtime/`, HTML ou `canvas.json` para
> `resources/`, `public/` ou para o build da aplicação.

O runtime em `_runtime/` serve apenas para pré-visualizar os artboards:

- `react.js` e `react-dom.js` — builds de produção de **React 18.3.1**
  (`react.production.min.js` e `react-dom.production.min.js`), Copyright (c)
  Facebook, Inc. and its affiliates, licença **MIT**; os cabeçalhos originais
  mantêm-se nos ficheiros e o texto da licença está em
  [`_runtime/LICENSE-React.txt`](_runtime/LICENSE-React.txt). `react-dom.js`
  inclui ainda código **Modernizr 3.0.0pre (Custom Build)**, também indicado
  como MIT no respectivo cabeçalho.
- `support.js` — runtime de design `dc-runtime`, gerado a partir de
  `dc-runtime/src/*.ts` (cabeçalho: `bun build.ts`, ver README do pacote de
  origem). O export não declara versão nem licença do `dc-runtime`; fica
  registado apenas como runtime de pré-visualização do arquivo de design, sem
  uso em produção. Qualquer reutilização fora deste arquivo exige confirmar a
  versão e a licença com o fornecedor. Usa `eval`/`new Function` para avaliar
  as templates e pode carregar via `cdn.jsdelivr.net` React 18.3.1 UMD,
  ReactDOM 18.3.1 UMD e `@babel/standalone` 7.29.0. Os `.dc.html` carregam
  Google Fonts (`fonts.googleapis.com`).

### Landing

- `Landing.dc.html` — PC: a paleta (toca nos tons)
- `LandingTel.dc.html` — Telemóvel: a paleta
- `Lp_notas.dc.html` — Telemóvel: Notas
- `Lp_streak.dc.html` — Telemóvel: Streak
- `Lp_medalhas.dc.html` — Telemóvel: Medalhas
- `Lp_amostra.dc.html` — Telemóvel: Amostra
- `Lp_cupoes.dc.html` — Telemóvel: Cupões
- `LpPC_notas.dc.html` — PC: Notas
- `LpPC_streak.dc.html` — PC: Streak
- `LpPC_medalhas.dc.html` — PC: Medalhas
- `LpPC_amostra.dc.html` — PC: Amostra
- `Admin.dc.html`
- `LandingSemLivros.dc.html` — PC: estante sem livros
- `LandingSemLivrosTel.dc.html` — Telemóvel: estante sem livros

### Administração

- `Adm_inicio.dc.html` — PC: Painel
- `Adm_inicioDev.dc.html` — PC: Painel (developer)
- `Adm_notificacoes.dc.html` — PC: Notificações
- `Adm_entrar.dc.html` — PC: Entrar no painel
- `Adm_ebooks.dc.html` — PC: Ebooks
- `Adm_ebooksVazio.dc.html` — PC: Ebooks vazio
- `Adm_publicar.dc.html` — PC: Publicar (confirmação)
- `Adm_despublicar.dc.html` — PC: Despublicar (confirmação)
- `Adm_ebookCriar.dc.html` — PC: Criar Ebook
- `Adm_ebookEditar.dc.html` — PC: Editar Ebook
- `Adm_ebookProcessar.dc.html` — PC: Ebook a processar
- `Adm_ebookErro.dc.html` — PC: Ebook com falha
- `Adm_ebookVer.dc.html` — PC: Visualizar Ebook
- `Adm_avaliacoes.dc.html` — PC: Avaliações
- `Adm_ocultar.dc.html` — PC: Ocultar avaliação
- `Adm_compras.dc.html` — PC: Compras
- `Adm_comprasVazio.dc.html` — PC: Compras vazio
- `Adm_compraValidar.dc.html` — PC: Compra em validação
- `Adm_compraAguarda.dc.html` — PC: Compra sem comprovativo
- `Adm_compraAprovada.dc.html` — PC: Compra aprovada
- `Adm_compraRejeitada.dc.html` — PC: Compra rejeitada
- `Adm_aprovar.dc.html` — PC: Aprovar (confirmação)
- `Adm_rejeitar.dc.html` — PC: Rejeitar
- `Adm_regrasContagem.dc.html` — PC: Regras: contagem
- `Adm_regrasSeq.dc.html` — PC: Regras: sequência
- `Adm_regrasVol.dc.html` — PC: Regras: volume
- `Adm_cupoes.dc.html` — PC: Regras de cupões
- `Adm_conteudo.dc.html` — PC: Conteúdo: Marca e SEO
- `Adm_contHero.dc.html` — PC: Conteúdo: Hero
- `Adm_contPassos.dc.html` — PC: Conteúdo: Como funciona
- `Adm_contLivros.dc.html` — PC: Conteúdo: Livros em destaque
- `Adm_contAmostra.dc.html` — PC: Conteúdo: Amostra do leitor
- `Adm_contFaq.dc.html` — PC: Conteúdo: Perguntas frequentes
- `Adm_contConcierge.dc.html` — PC: Conteúdo: Concierge
- `Adm_contFinal.dc.html` — PC: Conteúdo: CTA final e footer
- `Adm_guardado.dc.html` — PC: Conteúdo guardado
- `Adm_leitura.dc.html` — PC: Só leitura (developer)
- `AdmTel_inicio.dc.html` — Telemóvel: Painel
- `AdmTel_menu.dc.html` — Telemóvel: Menu
- `AdmTel_ebooks.dc.html` — Telemóvel: Ebooks
- `AdmTel_ebookEditar.dc.html` — Telemóvel: Editar Ebook
- `AdmTel_compras.dc.html` — Telemóvel: Compras
- `AdmTel_compraValidar.dc.html` — Telemóvel: Compra em validação
- `AdmTel_rejeitar.dc.html` — Telemóvel: Rejeitar
- `AdmTel_regrasContagem.dc.html` — Telemóvel: Regras: contagem
- `AdmTel_conteudo.dc.html` — Telemóvel: Conteúdo: Marca e SEO
- `AdmTel_avaliacoes.dc.html` — Telemóvel: Avaliações
- `AdmTel_entrar.dc.html` — Telemóvel: Entrar no painel

### Emails e ícones

- `Email.dc.html` — Email: Confirmar email
- `Emailredefinir.dc.html` — Email: Redefinir palavra-passe
- `Emailaprovada.dc.html` — Email: Compra aprovada
- `Emailrejeitada.dc.html` — Email: Compra rejeitada
- `Emailcupao.dc.html` — Email: Cupão
- `Icones.dc.html` — Ícones
- `Emailcriada.dc.html` — Email: Compra criada
- `Emailcomprovativo.dc.html` — Email: Comprovativo para revisão (equipa)

### Catálogo, erros e detalhes

- `Catalogo.dc.html` — PC: Catálogo
- `CatalogoTel.dc.html` — Telemóvel: Catálogo
- `CatalogoVazio.dc.html` — Telemóvel: Catálogo vazio
- `Legal.dc.html` — PC: Termos
- `LegalTel.dc.html` — Telemóvel: Privacidade
- `Erro.dc.html` — PC: 404
- `ErronaoEncontrada.dc.html` — Telemóvel: 404
- `ErrosemAcesso.dc.html` — Telemóvel: 403
- `ErrosemLivro.dc.html` — Telemóvel: Sem o livro
- `Dialogos.dc.html` — PC: Nova palavra-passe
- `Dlgconfirmar.dc.html` — Telemóvel: Confirmar palavra-passe
- `Dlgeliminar.dc.html` — Telemóvel: Eliminar conta
- `DlgeditarNota.dc.html` — Telemóvel: Editar nota
- `DlgapagarNota.dc.html` — Telemóvel: Apagar nota

### Entrada e conta

- `Entrada.dc.html` — PC: Entrar
- `EntradaReg.dc.html` — PC: Criar conta
- `Tel_login.dc.html` — Telemóvel: Entrar
- `Tel_registo.dc.html` — Telemóvel: Criar conta
- `Tel_recuperar.dc.html` — Telemóvel: Recuperar
- `Tel_verificar.dc.html` — Telemóvel: Verificar email
- `Notas.dc.html` — PC: Notas
- `NotasTel.dc.html` — Telemóvel: Notas
- `Cupoes.dc.html` — PC: Cupões
- `CupoesTel.dc.html` — Telemóvel: Cupões
- `Medalhas.dc.html` — PC: Medalhas
- `MedalhasTel.dc.html` — Telemóvel: Medalhas
- `Perfil.dc.html` — PC: Perfil
- `PerfilTel.dc.html` — Telemóvel: Perfil
- `CupoesVazio.dc.html` — Telemóvel: Cupões vazio
- `CupoesErro.dc.html` — Telemóvel: Cupões com erro
- `CupoesEstados.dc.html` — PC: Cupões, todos os estados

### Leitor

- `Leitor.dc.html` — PC: Leitura, página a página
- `LeitorSel.dc.html` — PC: Selecção de texto
- `LeitorNota.dc.html` — PC: Editor de nota ao lado
- `LeitorCtrl.dc.html` — PC: Controlos
- `LeitorFim.dc.html` — PC: Fim do livro
- `TelLer.dc.html` — Telemóvel: Leitura
- `TelCont.dc.html` — Telemóvel: Contínua
- `TelCtrl.dc.html` — Telemóvel: Controlos
- `TelSel.dc.html` — Telemóvel: Selecção
- `TelNota.dc.html` — Telemóvel: Nova nota
- `TelNotas.dc.html` — Telemóvel: Notas do livro
- `TelLoad.dc.html` — Telemóvel: A carregar
- `TelDegu.dc.html` — Telemóvel: Fim da degustação
- `TelFim.dc.html` — Telemóvel: Fim do livro
- `TelErro.dc.html` — Telemóvel: Erro de ligação
- `TelMedalha.dc.html` — Telemóvel: Medalha
- `LeitorVer.dc.html` — PC: Nota guardada
- `TelVer.dc.html` — Telemóvel: Nota guardada

### Ronda 2: cor, PC e telemóvel

- `Marca.dc.html` — Marca: escolhe o caminho
- `Inicio.dc.html` — Início (PC)
- `InicioTel.dc.html` — Início (telemóvel)
- `Biblioteca.dc.html` — Biblioteca: Os meus livros (PC)
- `BibliotecaTel.dc.html` — Biblioteca: Os meus livros (telemóvel)
- `Livro2.dc.html` — Detalhe do Ebook (PC)
- `LivroTel.dc.html` — Detalhe do Ebook (telemóvel)
- `Compra2.dc.html` — Compra (PC)
- `CompraTel.dc.html` — Compra (telemóvel)

### Other files

- `canvas.json` — the canvas: its pages, where each artboard sits, its notes and shapes
- `_runtime/` — runtime de pré-visualização dos artboards (ver «Aviso de pré-visualização»); não faz parte da aplicação

## Viewing

To view a page, start a local web server in this folder (for example `python3 -I -m http.server`), then open an artboard’s `.dc.html` file through it. Opening the file directly may not work, because some browsers block its scripts.

## Left out of this export

The export never includes hidden files (files whose names start with a dot) or
files the editor keeps for its own use.
