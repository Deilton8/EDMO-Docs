# EDMO Docs

Sistema de **Facturas, Recibos e Notas de Entrega** em **PHP 8.1+ puro** (sem Composer, sem frameworks, sem bibliotecas),
arquitectura **MVC modular**, MySQL/MariaDB via PDO. Feito para hospedagem compartilhada (cPanel).

Baseado nos modelos HTML da EDMO Africa Trading: mantém o aspecto e as regras de cálculo originais (IVA, descontos
comercial/financeiro, recibo com IVA sobre o subtotal, bancos, rodapé), agora com base de dados, utilizadores e numeração segura.

➡ **Instalação no servidor:** veja [INSTALACAO-HOSTGATOR.md](INSTALACAO-HOSTGATOR.md).

## Funcionalidades

- **Facturas** (IVA editável, desconto comercial e financeiro, vencimento, via Original/Duplicado/Triplicado, estado de pagamento).
- **Recibos** (forma de pagamento, **valor por extenso automático**, campos adicionais, ligação a uma factura).
- **Notas de Entrega** (itens e quantidades, Nr. PO, local, assinaturas).
- Ciclo de vida: **rascunho → emitido → anulado**. Só ao emitir é atribuído o número, de forma atómica (sem falhas nem duplicados).
  Documentos emitidos são imutáveis; anulam-se (só administradores) com motivo. Pode-se duplicar para corrigir.
- Criar **recibo / nota de entrega a partir de uma factura** (pré-preenchidos).
- Impressão **A4 / PDF** pelo navegador (CSS de impressão dedicado), marca de água em rascunhos e anulados.
- **Login por nome de utilizador** (e-mail opcional), sem distinguir maiúsculas/minúsculas.
- Ao guardar em PDF, o ficheiro sugerido é **"Tipo + número"** (ex.: `Factura 113-2026.pdf`).
- Clientes (com autocompletar), painel com indicadores, utilizadores (Administrador/Operador), definições, registo de actividade.
- Instalador web guiado.

## Estrutura

```
app/
  Core/              Kernel: Application, Router, Request/Response, View, Session, Csrf, Validator, Database, Container…
  Support/           Money (inteiros), NumberToWords (extenso pt), Format, Paginator, helpers
  Shared/Views/      Layouts, parciais (campo, paginação, avisos), páginas de erro
  Modules/
    Auth/            Login, middleware (auth, guest, role), limite de tentativas, política de palavras-passe
    Users/ Clients/ Settings/ Audit/ Dashboard/ Install/
    Documents/       Domínio partilhado: ciclo de vida, numeração, repositório, controlador base, parciais de formulário/folha
    Invoices/ Receipts/ DeliveryNotes/   Regras específicas de cada tipo (Handler) + views
config/              app.php (padrões)  ·  local.php (gerado pelo instalador; credenciais)
database/schema.sql  Esquema (executado pelo instalador)
database/migrations/ Migrações SQL para bases já instaladas
public/              Único directório web: index.php, .htaccess, assets/
storage/             logs, sessions, uploads (privados)
tests/               run.php (unitários)  ·  integration.php (ponta-a-ponta)
```

Cada módulo é autónomo (`Controllers/`, `Services/`, `Repositories/`, `Views/`, `routes.php`); as rotas são descobertas
automaticamente em `app/Modules/*/routes.php`. Dependências por injecção automática (reflexão) em `Core/Container`.

### Como acrescentar um novo tipo de documento

1. Acrescente um `case` em `Documents/Enums/DocumentType`.
2. Crie `Handler` (implementa `DocumentTypeHandler`: `defaults`, `build`, `assertIssuable`, `toFormValues`), `Controller`
   (estende `DocumentController`), `routes.php` (`DocumentRoutes::register`) e as views `form.php` / `show.php`.
3. Acrescente o valor ao `ENUM doc_type` em `schema.sql`.

## Segurança

- Palavras-passe com `password_hash` (bcrypt); verificação com tempo constante também para e-mails inexistentes.
- Limite de tentativas de login (por utilizador e por IP) e sessão com cookie `HttpOnly`/`SameSite`/`Secure`, modo estrito,
  regeneração do ID, limites de inactividade (2 h) e duração (12 h), pasta de sessões privada.
- **CSRF** em todos os POST; **prepared statements** em toda a base de dados; **escape de saída** em todas as views.
- **CSP** estrita (`script-src 'self'`, sem JS/CSS inline), X-Frame-Options, nosniff, Referrer-Policy, HSTS em HTTPS.
- Lista fechada de colunas gravadas (sem *mass assignment*), validação no servidor, redirecionamentos só para caminhos internos.
- Upload de logótipo validado por conteúdo real (`getimagesize`), nome aleatório, guardado fora da pasta web.
- Valores monetários em **inteiros** (centavos) — sem erros de ponto flutuante; limites que evitam overflow.
- Erros em produção nunca expõem detalhes; tudo vai para `storage/logs`.
- Registo de actividade (login, emissão, anulação, alterações).

## Testes

```bash
php tests/run.php          # unitários (73), sem BD
# ponta-a-ponta (115 verificações) contra um sistema instalado de TESTE:
BASE_URL=http://127.0.0.1:8000 ADMIN_USER=admin ADMIN_PASS=... \
DB_DSN='mysql:host=127.0.0.1;dbname=teste' DB_USER=... DB_PASS=... php tests/integration.php
```

## Aviso fiscal

Este sistema não está certificado pela Autoridade Tributária. Confirme com a AT e o contabilista antes de emitir facturas fiscais.
