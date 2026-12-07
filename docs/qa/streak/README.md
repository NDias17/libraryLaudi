# Streak, medalhas e celebração — evidência de QA

Capturas da implementação da #108, com a conta local de leitor e os dados de QA.

| Ficheiro | Ecrã |
| --- | --- |
| `01-biblioteca-mobile.png` | Biblioteca com cartão «O meu ritmo» em mobile |
| `02-biblioteca-desktop.png` | Biblioteca com cartão «O meu ritmo» em desktop |
| `03-dashboard-mobile.png` | Dashboard com resumo do ritmo em mobile |
| `04-dashboard-desktop.png` | Dashboard com resumo do ritmo em desktop |
| `05-medalhas-mobile.png` | Estante de medalhas em mobile |
| `06-medalhas-desktop.png` | Estante de medalhas em desktop |
| `07-leitor-streak-mobile.png` | Chip de sequência no leitor |
| `08-leitor-streak-desktop.png` | Chip de sequência no leitor em desktop |
| `09-celebracao-mobile.png` | Folha de celebração em mobile |
| `10-celebracao-desktop.png` | Folha de celebração em desktop |

## Notas

- Mobile: viewport de 390 px; desktop: 1280 px.
- O cartão mostra 7 dias, maior sequência 23, 6 de 5 páginas lidas hoje e folga disponível.
- A estante mostra as 10 medalhas do catálogo, com conquistadas, próxima e bloqueadas.
- A celebração foi capturada com uma medalha de exemplo no componente; o fluxo real recebe `new_medals` na resposta do registo de página.
- As animações de entrada e os papelinhos respeitam `prefers-reduced-motion`; sem movimento, a folha e o selo aparecem estáticos.
