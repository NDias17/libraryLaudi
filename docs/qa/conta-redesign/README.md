# Autenticação e área de conta — evidência do redesign (#191)

Capturas com build de produção e dados fictícios (SQLite local), em Chromium headless: 390×844 e 1280×900.

| Ficheiros | Ecrã |
| --- | --- |
| `01`, `02` | Entrar (com erro) e criar conta |
| `03` | A minha conta (leitora) |
| `04`, `05` | A minha biblioteca e medalhas |
| `06`, `10` | As minhas notas e edição de nota |
| `07` | Os meus cupões |
| `08`, `09` | Perfil e confirmação de eliminação |
| `11` | Menu lateral no telemóvel |
| `12` | A minha conta (admin) |
| `13`–`15` | Estados vazios |

## Verificado

- axe-core (WCAG 2.0/2.1 A e AA) sem violações em autenticação, conta, estados vazios, menu e diálogos.
- Sem overflow horizontal a 320, 390 e 1280 px.
- Com `prefers-reduced-motion`, nenhuma animação activa nas páginas da conta.
- Teclado: a primeira paragem é «Saltar para o conteúdo»; o menu fecha com Escape e devolve o foco ao botão.
- Editar, filtrar e apagar notas em telemóvel e desktop.

As capturas de página inteira mostram a barra lateral fixa só na altura do ecrã.
