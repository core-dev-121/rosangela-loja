# Manual da loja — Rosangela Óptica e Relojoaria

Versão de 03/11/2026 · Preparado por Santiago Grego

Este guia mostra o dia a dia da loja: entrar no painel, acompanhar pedidos, mudar preço e estoque, cadastrar produtos e cuidar do e-mail. Em caso de dúvida, é só me chamar.

## 1. Entrar no painel

1. Acesse **https://rosangelaotica.com.br/wp-admin**
2. Digite seu usuário e senha. Na entrega final eu crio um acesso só seu, com a sua senha.
3. Para sair com segurança, use **Olá, (seu nome) > Sair** no canto superior direito.

Nunca compartilhe a senha por mensagem. Se precisar me passar um acesso, use um link que se apaga depois de aberto (como o onetimesecret.com).

## 2. Acompanhar os pedidos

Menu **WooCommerce > Pedidos**.

| Status | O que significa | O que fazer |
| --- | --- | --- |
| Pagamento pendente | O cliente ainda não pagou (Pix gerado ou boleto) | Aguardar. O Pix vence em pouco tempo e o boleto em alguns dias |
| Processando | **Pago.** Pronto para separar e enviar ou entregar | Separar o produto e, depois de enviar, mudar para "Concluído" |
| Aguardando | Esperando a confirmação do pagamento | Aguardar |
| Concluído | Pedido entregue ou retirado | Nada |
| Cancelado ou malsucedido | Pagamento recusado ou desistência | Nada (o estoque volta sozinho) |
| Reembolsado | Dinheiro devolvido | Nada |

Cada pedido novo gera um e-mail "Novo pedido" para a loja e um e-mail de confirmação para o cliente, enviados automaticamente por atendimento@rosangelaotica.com.br. No Pix, o aviso de "Novo pedido" pode chegar duas vezes (uma ao gerar o código e outra ao pagar). É normal.

Para dar baixa em um pedido, abra-o, troque o **Status** para "Concluído" e clique em **Atualizar**. O cliente recebe o aviso.

## 3. Receber o dinheiro

O dinheiro das vendas cai na conta do **Mercado Pago** da Ótica, e não direto no banco. Veja o saldo e transfira para a conta bancária em mercadopago.com.br. As taxas e os prazos de cada forma de pagamento aparecem lá.

## 4. Devolver o dinheiro (reembolso)

1. Em mercadopago.com.br, vá em **Seu negócio > Detalhe de vendas**.
2. Abra o pagamento, escolha **Devolver dinheiro** e confirme (total ou parcial).
3. Volte ao pedido na loja. O status deve mudar para "Reembolsado" sozinho. Se não mudar, troque você mesmo e clique em **Atualizar**.

## 5. Mudar preço e estoque

1. Menu **Produtos > Todos os produtos** e abra o produto.
2. Em **Dados do produto**, aba **Geral**: altere o **Preço normal**. Para fazer uma promoção, preencha o **Preço promocional**.
3. Aba **Inventário**: marque **Gerenciar estoque** e informe a **Quantidade**. Quando chegar a zero, o produto aparece como "Esgotado".
4. Clique em **Atualizar**.

Produtos com mais de uma opção (por exemplo, cor) têm uma aba **Variações**, com preço e estoque de cada opção.

Para tirar um produto do ar sem apagar, mude **Visibilidade** ou o status para **Rascunho**.

## 6. Cadastrar produtos

**Muitos de uma vez (recomendado):** preencha a planilha modelo e envie junto com as fotos, que devem se chamar pelo código do produto (ex.: 82184-1.jpg, 82184-2.jpg). Eu importo tudo no site de uma vez.

**Um produto avulso:** **Produtos > Adicionar novo**.

1. Nome do produto e descrição.
2. Em **Dados do produto**: preço, o **Código (SKU)** na aba Inventário e o estoque.
3. Na lateral direita, escolha a **Categoria** (por exemplo, Óculos Solares > Femininos) e coloque a **Imagem do produto**. Use fundo branco e fotos quadradas, com pelo menos 1000 × 1000 pixels.
4. Para as outras fotos, use a **Galeria do produto**.
5. Clique em **Publicar**.

## 7. Textos e regras de venda do site

Menu **Aparência > Personalizar > Dados da loja**. Ali você altera sem precisar de mim:

- a faixa de avisos do topo;
- WhatsApp, e-mail, endereço e horário de funcionamento;
- o **número máximo de parcelas sem juros**, o valor mínimo da parcela e o **desconto no Pix** (coloque 0 para não mostrar desconto).

Depois de alterar, clique em **Publicar**. As parcelas e o desconto precisam combinar com o que está configurado no Mercado Pago.

## 8. E-mail da loja

- Endereço: **atendimento@rosangelaotica.com.br**. É por ele que saem os e-mails de pedido, e as respostas dos clientes chegam nele.
- Para ler e responder: **https://mail.hostinger.com**, com o endereço e a senha da caixa. O celular também pode receber esse e-mail em um aplicativo de e-mail.
- **Troque a senha** da caixa de e-mail na entrega final (hPanel > E-mails). Se trocar depois, avise-me, porque a loja usa essa senha para enviar os e-mails de pedido e eu preciso atualizá-la lá.

## 9. Hospedagem e domínio

- A hospedagem é a **Hostinger**. Ela faz backup diário, e o site tem o cadeado de segurança (https).
- O domínio **rosangelaotica.com.br** fica no **Registro.br**. A renovação é anual, e o aviso chega por e-mail. Mantenha o e-mail de contato do Registro.br atualizado.
- ⚠️ **O e-mail da loja é grátis por 12 meses, só até outubro de 2027.** Depois disso, a Hostinger passa a cobrar a renovação automaticamente. Antes dessa data, decida se continua e, se não quiser pagar, desative a renovação automática no hPanel (Cobrança / Assinaturas).
- **Não mexa nos registros DNS** do Registro.br sem falar comigo. Se um registro for apagado, o site ou o e-mail saem do ar.

## 10. Cuidados e segurança

- Use uma senha forte e única no painel, no Mercado Pago, na Hostinger e no Registro.br.
- Não instale plugins nem temas sem falar comigo.
- As atualizações de segurança do WordPress são automáticas na Hostinger. Mudanças grandes ficam por minha conta.
- Se achar algo estranho (pedido que você não reconhece, site lento ou fora do ar), me avise na hora.

## 11. Quando falar comigo

- Mudar o visual do site ou criar uma página nova.
- Configurar frete, parcelamento ou novas formas de pagamento.
- Importar uma planilha de produtos.
- Qualquer erro ou dúvida.
