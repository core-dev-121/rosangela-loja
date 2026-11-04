# Integração da loja virtual com o sistema da loja

Rosangela Óptica e Relojoaria · Briefing técnico para o técnico de TI e para a Amazônia Sistemas

## Objetivo

Manter **estoque e preço iguais** no sistema da loja (Amazônia Sistemas: **Partner**) e na loja virtual, e **levar os pedidos do site para o sistema**:

- vendeu no balcão → o estoque baixa no site;
- vendeu no site → o estoque baixa no sistema e o pedido aparece no sistema para emitir a nota fiscal.

## A loja virtual

- Plataforma: **WordPress + WooCommerce**, hospedada na Hostinger, com HTTPS.
- Cada produto é identificado pelo **código (SKU)**, que será o **mesmo código do sistema**. Produtos com cor ou tamanho têm um código por variação.
- **API REST do WooCommerce (v3)**: consultar e atualizar produtos, preço e estoque por código, com chave de acesso (Consumer Key/Secret).
- **Webhooks**: avisam uma URL do sistema, em JSON, quando um pedido é criado, pago ou cancelado.

## Dois jeitos de fazer (vale o que o sistema permitir)

| | Opção A: o sistema avisa a loja | Opção B: a loja consulta o sistema |
| --- | --- | --- |
| Estoque e preço | O sistema envia as alterações para a API da loja (por código) | A loja consulta a API do sistema a cada 10–15 minutos |
| Pedidos do site | A loja envia o pedido para uma URL do sistema (webhook) | A loja cria o pedido/venda pela API do sistema |
| Precisa do sistema | Poder chamar uma API externa e receber webhooks | Uma API com consulta de estoque e criação de pedidos |
| Atualização | Quase imediata | A cada 10–15 minutos |

Se o sistema não tiver API, a alternativa é **exportar uma planilha** (Excel ou CSV) de produtos, preço e estoque e importar na loja. Essa importação já está pronta, mas a atualização não é automática. Nesse caso, é útil saber se o Partner consegue gerar essa exportação **todo dia, sozinho**.

## Perguntas para a Amazônia Sistemas

1. Qual é a **versão** do Partner que a loja usa (e é instalado no computador ou na nuvem)?
2. O sistema tem **API** (REST/webservice)? Qual a URL base, como é a autenticação (token, OAuth) e onde está a documentação?
3. Existe **ambiente de testes** (homologação) ou uma chave de teste?
4. A API permite listar produtos com **código, preço e estoque**? De qual depósito ou loja vem o estoque?
5. Dá para consultar o estoque de **um código** específico?
6. Dá para **criar um pedido ou venda** pela API, de forma que o estoque baixe?
7. Dá para cadastrar ou localizar o **cliente** (nome, CPF, endereço)?
8. O sistema consegue **avisar** quando o estoque muda (webhook) ou é preciso consultar de tempos em tempos? Existe limite de requisições?
9. O **código do produto é único por cor e tamanho**? Como ficam as variações no sistema?
10. Como o pedido do site deve entrar: como **venda, pedido ou orçamento**? A **nota fiscal** é emitida pelo sistema a partir dele?
11. Há **custo** para usar a API ou para a integração?
12. Quem é o **contato técnico** para dúvidas?

## O que precisamos receber

- Documentação da API e uma chave de acesso de **teste**;
- 2 ou 3 **códigos de produto** para testar (com estoque conhecido);
- Resposta às perguntas acima.

## Segurança e LGPD

- Toda a comunicação por **HTTPS**, com chaves que podem ser trocadas a qualquer momento.
- O pedido leva dados pessoais do cliente (nome, CPF, endereço, telefone) apenas para emitir a nota e entregar o produto, como descrito na Política de Privacidade da loja.
- As chaves de acesso devem ser enviadas em mensagem privada, nunca em grupos.
