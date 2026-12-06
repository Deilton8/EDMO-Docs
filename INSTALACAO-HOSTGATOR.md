# Instalação na HostGator Brasil (cPanel) — passo a passo

Tempo estimado: 20 a 30 minutos. Não precisa de SSH, Composer nem de conhecimentos de programação.

> Os nomes dos menus do cPanel podem variar ligeiramente conforme o plano e a versão do painel.
> Onde houver dúvida, use a caixa de pesquisa do cPanel (topo da página).

## O que precisa

- Um plano de hospedagem compartilhada da HostGator com **cPanel** (qualquer plano serve).
- Um domínio ou subdomínio para o sistema (recomendado, por exemplo: `docs.seudominio.com.br`).
- O ficheiro `edmo-docs.zip`.

---

## Passo 1 — Criar a base de dados MySQL

1. No cPanel, abra **Bancos de Dados MySQL** (ou **Assistente de Bancos de Dados MySQL**).
2. Em **Criar novo banco de dados**, escreva um nome (ex.: `edmo`) e clique em **Criar banco de dados**.
   O cPanel acrescenta o prefixo da sua conta, por exemplo `conta123_edmo`.
3. Mais abaixo, em **Adicionar novo usuário**, crie um utilizador (ex.: `edmo`) com uma **palavra-passe forte**
   (use o gerador do cPanel). Ficará `conta123_edmo` também.
4. Em **Adicionar usuário ao banco de dados**, escolha o utilizador e a base e marque **TODOS OS PRIVILÉGIOS**.
5. **Anote** os três dados com o prefixo: nome da base, utilizador e palavra-passe. Vai precisar deles no Passo 7.

## Passo 2 — Escolher a versão do PHP

1. No cPanel, abra **MultiPHP Manager** (ou **Selecionar versão do PHP**).
2. Marque o domínio/subdomínio do sistema e escolha **PHP 8.1 ou superior** (recomendado 8.2 ou 8.3). Aplique.
3. Se o seu painel tiver **Selecionar versão do PHP → Extensões**, confirme que estas estão ligadas:
   `pdo_mysql` (ou `nd_pdo_mysql`), `mbstring`, `json`, `ctype`. Normalmente já estão.

## Passo 3 — Enviar os ficheiros

Há duas formas. **Use a A sempre que possível** (é a mais segura).

### Opção A (recomendada): código fora de `public_html`

1. Abra o **Gerenciador de Arquivos** e entre na sua pasta pessoal (`/home/seuusuario`, **não** em `public_html`).
2. Clique em **Carregar** e envie `edmo-docs.zip`. Depois clique com o botão direito no zip → **Extrair**.
   Ficará `/home/seuusuario/edmo-docs/` (com as pastas `app`, `config`, `public`, `storage`…).
3. Crie o subdomínio: cPanel → **Domínios** → **Criar um novo domínio** (ou **Subdomínios**).
   - Domínio: `docs.seudominio.com.br`
   - Desmarque **Compartilhar a raiz do documento** (se existir).
   - Em **Raiz do documento**, escreva: `edmo-docs/public`  ← **a pasta `public`**, não a `edmo-docs`.
4. Se quiser usar o domínio principal em vez de um subdomínio, só o faça se ele não tiver outro site:
   **Domínios → Gerenciar** e altere a raiz do documento para `edmo-docs/public`.

> Se o seu cPanel **não deixar** escolher uma pasta fora de `public_html`, use a Opção B.

### Opção B (plano B): tudo dentro de `public_html`

1. Em `public_html`, crie uma pasta, por exemplo `sistema`, e extraia o zip lá dentro
   (o conteúdo de `edmo-docs/` deve ficar directamente em `public_html/sistema/`).
2. O sistema ficará em `https://seudominio.com.br/sistema/`.
3. Os ficheiros `.htaccess` incluídos bloqueiam o acesso à pasta `app`, `config`, `storage`, etc.
   **Confirme no fim** que estes endereços dão erro (403 ou 404) e **não** mostram código:
   `https://seudominio.com.br/sistema/config/app.php` e `https://seudominio.com.br/sistema/storage/`.
4. No Gerenciador de Arquivos, em **Configurações → Mostrar ficheiros ocultos**, confirme que os `.htaccess`
   foram extraídos (os ficheiros que começam por ponto ficam escondidos por defeito).

## Passo 4 — Certificado SSL (HTTPS)

1. cPanel → **SSL/TLS Status** → marque o domínio/subdomínio → **Executar AutoSSL**.
   (O certificado é gratuito e pode demorar alguns minutos.)
2. Abra `https://docs.seudominio.com.br/` e confirme o cadeado.
3. **Depois de o HTTPS funcionar**, no Gerenciador de Arquivos edite `public/.htaccess` e retire o `#` das
   três linhas `RewriteCond`/`RewriteRule` da secção "Força HTTPS". Assim todos os acessos passam a ser seguros.

## Passo 5 — Permissões das pastas

No Gerenciador de Arquivos, botão direito → **Permissões**:

| O quê | Permissão |
|---|---|
| Pastas em geral | `755` |
| Ficheiros em geral | `644` |
| `config/` e `storage/` (com as suas subpastas `logs`, `sessions`, `uploads`, `cache`) | `755` (se o instalador reclamar, use `775`) |

**Nunca use `777`.**

## Passo 6 — Executar o instalador

1. Abra `https://docs.seudominio.com.br/instalar` (na Opção B: `https://seudominio.com.br/sistema/instalar`).
2. **Requisitos**: todas as linhas devem ficar a verde. Se alguma estiver a vermelho, siga a dica escrita por baixo dela.
3. **Base de dados**: preencha
   - Anfitrião: `localhost`
   - Porta: `3306`
   - Nome da base, utilizador e palavra-passe: os do Passo 1 (**com prefixo**).
4. **Administrador**: o seu nome, um **nome de utilizador** para entrar (ex.: `admin`; letras minúsculas, números, ponto, hífen ou sublinhado), o e-mail (opcional) e uma palavra-passe forte (mín. 8 caracteres, com letras e números).
5. Clique em **Instalar sistema**. Será levado ao ecrã de login.

> **Faça o instalador logo após enviar os ficheiros.** Depois de concluído ele desliga-se sozinho (passa a dar "404").

## Passo 7 — Configuração inicial (5 minutos)

Entre com o administrador e abra **o seu nome (canto superior direito) → Definições**:

1. Confirme os **dados da empresa**. Verifique o telefone `+277 3577 6411`, que veio dos modelos originais e parece ter um erro de digitação.
2. Carregue o **logótipo** (PNG/JPEG até 1 MB) se quiser trocar o actual.
3. Confira os **dados bancários** (BCI e FNB vieram dos modelos originais).
4. **Numeração:** se já emitiu facturas/recibos noutro sistema (ex.: PHC), defina o **próximo número** de cada tipo.
5. Em **Utilizadores**, crie contas para a equipa (cada pessoa entra com o seu **nome de utilizador** e palavra-passe; o e-mail é opcional). **Operador** cria e emite documentos; só o **Administrador** anula documentos e gere o sistema.

## Passo 8 — Cópias de segurança (importante)

- **Base de dados** (contém tudo): cPanel → **phpMyAdmin** → seleccione a base → **Exportar** → **Executar**. Guarde o `.sql`.
  Faça isto semanalmente, ou use cPanel → **Backup** → **Download de um backup de banco de dados MySQL**.
- **Ficheiros a guardar uma vez**: `config/local.php` (credenciais) e a pasta `storage/uploads` (logótipo).
- A HostGator também faz backups automáticos, mas não dependa só deles.

## Imprimir e guardar em PDF

Na página de cada documento, clique em **Imprimir / PDF** e, na janela de impressão do navegador, escolha **Guardar como PDF**.
O ficheiro sugerido já vem com o **nome e o número do documento**, por exemplo `Factura 113-2026.pdf`,
`Recibo EDMOREC00001.pdf` ou `Nota de Entrega EDMOENT00001.pdf` (a barra "/" é trocada por "-", porque não é permitida em nomes de ficheiro).

## Actualizar para uma versão nova

1. Faça backup da base de dados.
2. Envie a nova versão e substitua as pastas `app`, `public` e `database`.
3. **Não apague nem substitua** `config/local.php` nem a pasta `storage`.
4. Se a base já estava instalada **antes** do login por nome de utilizador, execute **uma vez** no phpMyAdmin (separador SQL) o ficheiro
   `database/migrations/2026-12-06-login-por-utilizador.sql`. Cada utilizador fica com o nome de utilizador igual à parte do e-mail antes do `@`
   (ex.: `maria@empresa.co.mz` → `maria`); pode alterá-lo em **Utilizadores → Editar**.

---

## Resolução de problemas

| Sintoma | O que fazer |
|---|---|
| **Erro 500** | 1) Confirme PHP ≥ 8.1 (Passo 2). 2) Veja o ficheiro `storage/logs/app-AAAA-MM.log` e o **Registo de erros** do cPanel. 3) Confirme que o `.htaccess` foi enviado. |
| Página sem estilo (texto "solto") | A raiz do documento está errada: tem de apontar para a pasta **`public`** (Opção A). |
| "Não foi possível ligar à base de dados" | Confirme o **prefixo** no nome da base e do utilizador, e que o utilizador foi **adicionado à base** com todos os privilégios (Passo 1.4). |
| Instalador diz que `config/` ou `storage/` não são graváveis | Defina a permissão `755` (ou `775`) nessas pastas e subpastas. |
| "Sessão expirada" ao guardar, em ciclo | A pasta `storage/sessions` não tem permissão de escrita. |
| Usa Cloudflare e o bloqueio de login apanha todos os utilizadores | Em `config/local.php` acrescente `'app' => ['trust_proxy_headers' => true],`. |
| Esqueci a palavra-passe (ou o nome de utilizador) do administrador | O mais simples: outro administrador redefine-a em **Utilizadores → Editar**. Se for o único: crie temporariamente o ficheiro `public/hash.php` com o conteúdo `<?php echo password_hash('NovaSenha123', PASSWORD_DEFAULT);`, abra-o no navegador, copie o texto que aparece, cole-o no campo `password_hash` da tabela `users` (phpMyAdmin), **e apague o `hash.php` de imediato**. Depois entre e mude a palavra-passe. |
| Preciso de reinstalar do zero | Apague `config/local.php` e `storage/installed.lock`, esvazie a base de dados (todas as tabelas) e abra `/instalar`. **Apaga todos os dados.** |

## Aviso fiscal (leia)

Os modelos originais mencionam *"Documento Processado por Computador"* e o software PHC. Em Moçambique, programas de facturação
são sujeitos à autorização da Autoridade Tributária (AT). Este sistema **não está certificado/aprovado pela AT**. Antes de o usar
para emitir facturas fiscais, confirme com a AT e com o seu contabilista se este software pode ser usado e qual o texto exacto que deve constar
no rodapé (configurável em **Definições → Rodapé legal**).
