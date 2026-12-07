# Área administrativa de contratos

Módulo PHP para o site existente em `https://rodriguezchurrasqueiro.com.br/adm/`.

## Fluxo

1. O contratado cria um convite individual com validade de 1 a 90 dias.
2. O cliente recebe `/adm/formulario.php?t=...` e preenche seus dados e os do evento.
3. O formulário é de uso único. O painel recebe a ficha para revisão.
4. O contratado revisa todos os campos, preenche valores, reserva, pagamento e deslocamento.
5. “Salvar e gerar contrato em PDF” baixa o contrato com as cláusulas e o timbre do modelo anexado. O PDF tem espaço para as assinaturas e pode ser enviado a uma plataforma de assinatura; o módulo não realiza assinatura eletrônica nem envio automático.

## Instalação

- PHP 8.1 ou superior, extensões `pdo_sqlite`, `mbstring`, `iconv`, `session`, `openssl` e `zlib`.
- Copiar a pasta `adm` para a raiz pública do site. A página inicial não é alterada.
- O processo PHP precisa poder criar um diretório privado `.rodriguez-contracts` no diretório acima da raiz pública. Alternativamente, definir `RC_DATA_DIR` para um caminho privado e gravável fora da raiz pública. Dados pessoais nunca devem ficar em `public_html`.
- Ativar a conta somente pelo link privado de implantação. Apenas o SHA-256 da chave de ativação está no repositório. A chave original não é versionada. Não há senha padrão nem cadastro público de administrador.
- Na ativação, definir e-mail, senha (mínimo de 12 caracteres), CPF/CNPJ e chave PIX/banco do contratado. Os dados fixos são mantidos no armazenamento privado. Para pacote privado de implantação, um `lib/provider.local.php` opcional pode pré-preencher os dados do modelo; esse arquivo não é versionado.
- Caso seja necessário emitir uma nova chave de ativação antes do primeiro uso, gerar 32 bytes aleatórios e trocar somente o SHA-256 em `lib/setup-hash.php`. A chave só funciona antes de a conta existir.
- Publicar com HTTPS. A hospedagem deve respeitar `lib/.htaccess` e impedir listagem de diretórios.

## Persistência e segurança

SQLite com prepared statements, transações, WAL e controle de versão da ficha evitam duplicidade e sobrescrita silenciosa entre duas janelas. Dados e contas permanecem ao atualizar o código. Fazer backup do diretório privado junto ao backup da hospedagem, usando a API de backup do SQLite ou incluindo também os arquivos WAL/SHM quando o banco estiver em uso.

A conta usa hash de senha, sessão de duas horas de inatividade, renovação de sessão no login, cookie HttpOnly e SameSite, CSRF em alterações e limitação de oito tentativas de acesso por IP em 15 minutos. Os links têm 256 bits aleatórios, expiram, podem ser revogados e permitem um único envio. O link não permite consultar dados pessoais após o envio. PDFs exigem acesso administrativo. Não há dependência de serviços pagos, IA ou CDN.

As cláusulas do contrato foram transcritas do modelo fornecido sem revisão jurídica. Valores, percentuais, saldo, escolhas, data de emissão e identificação da assinatura são substituídos pelos dados atuais; não são reutilizados os exemplos pessoais do documento original. O PDF utiliza Helvetica em Windows-1252 e preserva acentos em português; caracteres fora dessa codificação são transliterados.

## Validação

`php tests/business.php` testa regras de horário (incluindo virada de dia/ano), reserva, saldo, frete, validação e proteção de campos financeiros. O ensaio HTTP de implantação também cobre ativação, login, CSRF, convite, envio único, revisão, persistência, conflitos de versão, revogação, expiração e PDF com dados fictícios. Esse ensaio deve usar uma base temporária via `RC_DATA_DIR`; nunca executar testes destrutivos na base de produção.

FPDF 1.9, de Olivier Plathey / Setasign, incluído em `lib/fpdf`, com a licença original. Fontes e geração de PDF são locais. As imagens de cabeçalho e rodapé vieram do arquivo fornecido pelo usuário.
