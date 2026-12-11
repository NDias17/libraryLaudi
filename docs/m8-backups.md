# M8 — Backups e ensaio de restauro

> Issue: [#152](https://github.com/NDias17/libraryLaudi/issues/152) · Estado: ensaio local concluído; destino realmente offsite e RPO/RTO de produção ainda por validar.

## Objectivos e limites

- **RPO pretendido:** até 24 horas (backup diário).
- **RTO pretendido:** até 4 horas para repor aplicação, base e ficheiros. É um
  objectivo operacional, ainda não medido num host de produção.
- Inclui a base de dados completa e todo `storage/app/private` (páginas/PDFs e
  comprovativos), com manifesto de contagens, hashes SHA-256 e data UTC.
- O artefacto é cifrado com GPG/OpenPGP AES-256; a passphrase vem apenas do
  ambiente do host e nunca é guardada no repositório nem dentro do artefacto.
- **Retenção dos comprovativos:** 6 meses, conforme confirmação da Laura.
- Backups cifrados são mantidos por 6 meses de calendário; os artefactos próprios
  mais antigos são removidos depois de uma nova cópia local e da réplica
  configurada terem sido criadas com sucesso.
- Esta tarefa não apaga os comprovativos do storage activo. A eliminação dos
  comprovativos da aplicação exige uma política/lifecycle própria; até existir,
  os ficheiros activos não são removidos por este mecanismo.

Os RPO/RTO são metas, não uma garantia: o tempo de cifragem, transferência,
restauro, migrações e validação terá de ser medido novamente no servidor
escolhido. A recomendação documentada no PR #157 é Hetzner + Ploi; não foi
contratada nem validada num host de produção.

## Configuração no PC/host

Adicionar ao `.env` local (não versionar):

```dotenv
BACKUP_LOCAL_PATH=/caminho/privado/laudi-backups
BACKUP_OFFSITE_PATH=/caminho/para/destino-separado
BACKUP_ENCRYPTION_PASSPHRASE=uma-frase-longa-com-pelo-menos-16-caracteres
BACKUP_ALERT_EMAIL=operador@example.invalid
BACKUP_RETENTION_MONTHS=6
```

Use uma passphrase aleatória com pelo menos 16 caracteres; guarde-a num gestor
de segredos separado dos backups. Em produção, `BACKUP_OFFSITE_PATH` deve ser
um mount remoto ou destino remoto independente (por exemplo, o Object Storage
da Hetzner), com credenciais disponíveis apenas no host. Não use uma pasta do
mesmo disco como offsite real. Neste ensaio o destino é outra pasta local e
serve apenas para validar a cópia e a cifragem; perda/roubo do PC destruiria as
duas cópias.

Dependências de sistema: `gpg` e `tar`; para MySQL, `mysqldump` e `mysql` no
host. O backup MySQL usa `--single-transaction` e lê a configuração activa do
Laravel; não põe a password na linha de comandos. Para SQLite, cria uma
fotografia consistente com `VACUUM INTO` e requer uma base persistente em
ficheiro (não `:memory:`).

## Execução e alertas

```sh
php artisan backup:create
php artisan backup:restore /caminho/backup.tar.gz.gpg /tmp/laudi-restore-ensaio
```

O scheduler cria um backup diário às 02:00 (`php artisan schedule:work` ou o
cron do scheduler Laravel, uma vez por minuto). A tarefa não se sobrepõe. O
comando termina com erro e regista a falha; quando `BACKUP_ALERT_EMAIL` está
configurado, tenta também enviar alerta pelo mailer configurado. Confirmar que
o mailer de produção entrega alertas e que falhas do próprio mailer são
monitorizadas. Em `APP_ENV=production`, `BACKUP_ALERT_EMAIL` é obrigatório.

`BACKUP_OFFSITE_PATH` é obrigatório: o comando falha em vez de declarar sucesso
se não conseguir criar a cópia local e a réplica cifrada. A retenção aplica-se
somente a nomes `librarylaudi-*.tar.gz.gpg` nestes dois destinos; não remove
outros ficheiros.

O restauro exige um destino novo, verifica a autenticação GPG, os caminhos do
arquivo, o hash da base e os hashes/lista de ficheiros antes de instalar os
dados nesse directório. Nunca substitui a base activa. Para MySQL, o artefacto
contém `database/database.sql`; importar esse dump apenas numa base limpa e
isolada, seguindo os comandos do motor, nunca na base de produção por engano.

## Ensaio local reproduzível

O ensaio automatizado usa uma SQLite temporária sintética e ficheiros
sintéticos em `storage/app/private` temporário; não lê o `.env` real nem toca
nos containers MySQL em execução. Executar os testes focados:

```sh
php artisan test --filter=BackupRestoreTest
```

O teste cria o artefacto cifrado, compara os destinos local e simulado, restaura
num directório novo, verifica contagens da base, hash lógico de credencial
(sem revelar password) e integridade de uma página e de um comprovativo. Os
arquivos produzidos pelo teste são apagados no teardown.

## Registo do ensaio

| Verificação                                      | Resultado                                                                                                                   |
| ------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------- |
| Backup cifrado local + cópia de destino separado | PASS — comando Artisan, 2026-12-11 11:05 UTC                                                                                |
| Restauro para directório limpo                   | PASS — comando Artisan e teste automatizado                                                                                 |
| Contagens da base e integridade da cópia da base | PASS — 26 tabelas no ensaio CLI; fixture SQLite verificada no teste                                                         |
| Páginas/PDFs e comprovativos                     | PASS — fixtures sintéticas de página e comprovativo verificadas por hash no teste                                           |
| Credenciais/login                                | PASS — teste valida credencial sintética com o provider Laravel contra a base restaurada; login HTTP no host final pendente |
| Rotação após 6 meses                             | PASS — teste garante que só artefactos próprios expirados são removidos                                                     |
| Cópia realmente offsite                          | Não realizada — PC simulado; réplicas em `/tmp/opencode/laudi-backup-rehearsal/{local,offsite}`                             |
| RPO/RTO medidos                                  | Não; alvos de 24 h/4 h por medir num servidor de produção                                                                   |
| Retenção de comprovativos                        | Definida em 6 meses com a Laura; o storage activo não é apagado por este comando                                            |

O ensaio manual local usou uma base SQLite isolada, migrada do zero, com 26
tabelas; o comando produziu e restaurou o artefacto cifrado sem erros. Os dois
ficheiros cifrados tiveram SHA-256 idêntico
(`df453626b748f904e8b41a4162b6b9c309d027af568fc3740eb7013c102a6cdf`), modo
`0600`; a listagem restaurada continha a base e o `.gitignore` privado. A
validação das páginas, comprovativos e credencial foi feita pelo teste
automatizado com dados sintéticos, não por dados pessoais. Os caminhos estão
fora do repositório e podem ser removidos depois de inspeccionados.

Para registar uma execução manual futura: acrescentar data UTC, host/commit,
tipo e tamanho da base, número de tabelas/linhas, número de ficheiros, hashes,
duração do backup/restauro, login de teste realizado e resultado de acesso às
páginas e comprovativos. Não incluir emails, passwords, conteúdo de
comprovativos ou a passphrase no registo.
