# Play Space Horas — instalação e configuração (v0.30)

Sistema de controle de horas da Play Space: banco de horas por criança, entrada e saída pelo rosto (iDFace da Control iD), conversas com as famílias pelo WhatsApp (Evolution API), agenda e equipe com três papéis. Tudo em PHP + SQLite, sem banco MySQL, feito para rodar na hospedagem da Gama (HostGator) ou em qualquer cPanel.

## 1. O que precisa no servidor

- PHP 7.4 ou mais novo (8.x de preferência) com as extensões **pdo_sqlite**, **curl**, **zip**, **mbstring** e **gd** (todas vêm ligadas por padrão no HostGator; confira em cPanel → *Selecionar versão do PHP*).
- A pasta `playspace/` dentro de `public_html/` (ou de um subdomínio).
- O site em **HTTPS** (o navegador exige para a câmera, a PWA e o cookie de login).

Os dados ficam fora da pasta pública, em `~/playspace-dados/` (criada sozinha no primeiro acesso: o banco `playspace.sqlite`, as sessões e o log). Se o servidor não deixar criar ali, usa `playspace/api/dados/` como reserva. Para fazer backup, copie essa pasta.

## 2. Subir pela primeira vez

1. No cPanel → Gerenciador de Arquivos, envie a pasta `playspace/` inteira do repositório (index.html, manifest.json, versao.json, atualizar.php, `img/`, `api/`, `ponte/`).
2. Abra `https://seusite.com.br/playspace/`. Como ainda não há ninguém cadastrado, aparece **"Bem-vinda ao Play Space"**: crie a conta da gestora (nome, login curto, senha de 6+ caracteres). Pronto, está dentro.
3. Dali em diante, **Atualizar** no topo da tela baixa as versões novas direto do GitHub. Desde a 4.48 qualquer login vê o botão, e a tela também se atualiza sozinha.

## 2b. Teste com 10 crianças (botão no rodapé)

Para ver como a tela fica com movimento, a gestora toca em **Teste: 10 crianças**, no rodapé de qualquer tela (ou em Ajustes → Dados de exemplo). Entram 10 crianças fictícias, todas no espaço:

- **10 no espaço agora**, com nomes, responsáveis e horários de entrada diferentes: umas acabaram de entrar (com o atalho de cancelar), outras estão há mais de uma hora; quase todas estão na **recreação avulsa** (1.15: acertam na saída, e duas já somam mais de um período), dois irmãos têm **pacote de horas**; uma é **PCD** e uma entrou com **voucher**; duas têm restrição anotada e uma está sem sapateira. Há **uma família com duas crianças** (aparecem juntas na lista).
- **2 crianças com pacote de horas** (ELISA e FELIPE, irmãos) e as outras na recreação avulsa, para ver o filtro **Pacotes / Horas avulsas**.
- **3 carrinhos fora da loja**: dois fusquinhas (um no primeiro período e um que já está no segundo: desde a 1.20 o fusquinha só sai e a conta fecha na devolução) e um carrinho de bebê, para ver as linhas com o botão **Devolveu** (seção 6o).
- Vendas e registros do dia e compromissos na agenda.

Elas se comportam como crianças de verdade: o tempo corre, os períodos da recreação avulsa nascem sozinhos, dá para dar saída, cancelar e vender. Nada vai para o iDFace. Nas crianças de teste o relógio não para na hora de fechar a loja, para o teste funcionar a qualquer hora.

Para tirar, o mesmo botão vira **Tirar o teste**: saem as 10 crianças e tudo o que nasceu delas (vendas, cobranças, carrinhos fora, linhas do dia, agenda). Os cadastros de verdade ficam. Só a gestora coloca e tira o teste; a equipe vê as crianças de teste na tela enquanto elas estiverem lá.

Na prévia (sem servidor) o mesmo botão existe e faz a mesma coisa na própria tela. Até a 0.97 o teste colocava 30 crianças no espaço (e 4 fora); a loja pediu só 10.

**Quem ficou de pagar depois, no teste (1.02):** das dez crianças, a ANA CLARA e o PEDRO ficaram de pagar na saída. As outras pagaram na entrada. Os dois fusquinhas do teste (da LARA e do GAEL) acertam na devolução, como todo fusquinha desde a 1.20. Desde a 1.06 a lista não mostra mais os selos PAGO / NÃO PAGO: o que ficou para pagar aparece na ficha ("A receber") e é cobrado na saída ou na devolução. As dez nascem na **unidade** do aparelho que pediu o teste (seção 6v).

## 3. Equipe e papéis (Ajustes → Equipe)

| Papel | O que faz |
|---|---|
| **Gestor** | Tudo: regra das horas, serviços, pacotes, produtos, equipe, iDFace. Pode remover crianças; **cadastro com horas guardadas, só o Gestor remove, e confirmando** (seção 6r). **É quem desfaz e cancela o que já tem valor** (1.21, seção 6z) e, desde a 1.26, **o único com o botão Desfazer** (seção 6ze). |
| **Supervisor** | Tudo da loja (horas, cadastro, agenda) e *vê* os Ajustes, mas não os altera. **Confere as entradas canceladas**, cancela uma entrada mesmo fora do prazo e **corrige a hora de uma saída esquecida**. Desde a 1.26 não tem o botão Desfazer (seção 6ze). |
| **Operador** (até a 1.20 chamava-se Atendente) | O dia a dia da recepção: cadastro, entrada, venda, saída, devolução, receber e agenda. Não vê Ajustes, não muda preço nem cadastro, não dá desconto por conta própria (pede ao gestor: seção 6zb). Cancela uma entrada sem cobrar só dentro do prazo (9 min), escrevendo o motivo. **Não desfaz o que tem valor** (1.21, seção 6z): a venda registrada só sai pelo cancelamento do Gestor, com o motivo. Desde a 1.26 não tem o botão **Desfazer** em nada (seção 6ze). |

A gestora cadastra cada pessoa com nome, login e senha inicial. Cada um troca a própria senha no avatar (canto inferior esquerdo no computador, aba **Conta** no celular) → *Trocar a senha*. Para redefinir a senha de alguém, a gestora edita a pessoa e digita uma senha nova.

## 4. WhatsApp (desligado na 0.89)

**A partir da 0.89 o módulo do WhatsApp fica desligado**, porque a loja não vai usar essa parte por agora. Com ele desligado:

- some a aba **WhatsApp** do menu;
- somem os cartões **WhatsApp da loja** e **Avisos automáticos** dos Ajustes;
- somem os botões **WhatsApp**, **Chamar para renovar**, **Mandar mensagem** e **Divulgar no WhatsApp** (comanda, histórico, Banco de horas e agenda);
- somem do sininho os avisos que mandavam chamar o responsável (pacote acabando, quem sumiu, família esperando resposta, WhatsApp desconectado);
- o cadastro pede só **Telefone**; e **nenhuma mensagem automática sai**, mesmo que a regra antiga mandasse.

Nada foi apagado: as conversas antigas e a conexão continuam guardadas. Para religar, basta pedir: são duas chaves no código (`COM_WHATS` na tela e `MODULO_WHATS` em `api/lib.php`) e tudo volta como era. O que vem abaixo vale para quando o módulo estiver ligado.

Usa a mesma Evolution API da Sophi CRM.

1. Toque em **WhatsApp da loja**. Preencha o **endereço do servidor** (já vem `http://143.95.164.89`), o **nome da instância** (`playspace`, uma instância só para a loja) e a **chave (apikey)** da Evolution. *Salvar conexão*.
2. Toque em **Conectar pelo QR Code**. No celular da loja: WhatsApp → *Dispositivos conectados* → *Conectar dispositivo* → aponte para o código. Ele renova sozinho a cada 20 s; quando conectar, a folha fecha e o chip fica verde.
3. O **webhook** (a Evolution avisar o sistema das mensagens que chegam) é configurado sozinho na hora em que conecta. O endereço aparece na mesma folha, caso precise conferir no painel da Evolution.

**Nada sai sozinho.** A partir da 0.75 os avisos automáticos ficam desligados (Ajustes → Avisos automáticos no WhatsApp → *Nenhum*): a loja não manda aviso de chegada, de saída, de tempo acabando nem de cobrança, para o responsável não ficar de olho no relógio. As dicas do sistema também não mandam chamar ninguém por causa do tempo de quem está no espaço, e as respostas prontas não falam de tempo nem de saldo. O WhatsApp fica para a equipe falar com a família quando quiser (e para emergência). Se a gestora ligar os avisos, eles dizem só que a criança chegou ou saiu.

As respostas dos responsáveis entram na aba **WhatsApp**, organizada por dia (Hoje, Ontem, escolher a data), com quem da equipe respondeu. A conversa é ligada pela **telefone do responsável** no cadastro da criança: por isso o telefone precisa estar certo (com DDD).

## 4b. Sem o iDFace: entrada e saída na tela

Enquanto a loja não usa o iDFace, a **leitura fica desligada** (Ajustes → iDFace; a versão 0.72 já desliga sozinha) e a equipe marca tudo na tela:

- No **atendimento** de quem não tem horas, o primeiro botão é **Dar entrada · Recreação avulsa** (1.15, seção 6g): um toque e a criança entra, sem comprar nada; o valor é acertado na saída. Quem tem horas guardadas tem, no mesmo lugar, **Dar entrada com o saldo**.
- Vendendo alguma coisa junto (um pacote, um produto, o carrinho), a opção **Dar entrada agora** já vem marcada: a venda é gravada e o tempo começa a contar. Para quem está comprando para outro dia, é só desmarcar.
- **Todo cliente tem o botão Entrada** na busca da tela inicial e na ficha: quem tem horas usa as horas; quem não tem entra na recreação avulsa.
- **Depois de cada entrada pela tela abre a pergunta da sapateira (1.16, seção 6a)**: um toque no número, ou **Sem sapateira**; em seguida sai o cupom da entrada.
- Quem está no espaço tem o botão **Saída** na linha da lista e na ficha. O toque abre o **Pagamento da saída** (seção 6r): de quem é, quanto ficou e como a visita é paga: com as horas do cliente ou, na recreação avulsa, com o valor do tempo que ficou e a forma de pagamento. O segundo toque confirma. São dois toques de propósito: com 40 crianças na lista, um toque errado não tira a criança errada. A saída libera a sapateira e avisa onde está o sapato.
- Qualquer pessoa da equipe (inclusive o Operador) marca entrada e saída. **Para o Gestor**, logo depois de cada uma aparece, por alguns segundos, o botão **Desfazer** (1.08: só o botão, sem texto; seção 6c). O Desfazer é para o toque errado e só vale nos instantes seguintes (o servidor aceita até 2 minutos); depois disso, tirar uma entrada é pelo **cancelamento com motivo** (seção 6e). **Desde a 1.26 o Desfazer é só do Gestor** (seção 6ze): o Operador e o Supervisor não têm o botão; a entrada errada eles cancelam pela ficha, no prazo, com o motivo e o nome da atendente.
- Somem da tela as coisas que só fazem sentido com o aparelho: acesso autorizado/bloqueado, "falta o rosto" e os avisos de aparelho sem contato.

Para passar a usar o aparelho: Ajustes → iDFace → **Ligar o iDFace**. Os botões Entrada e Saída somem (fica só a saída de correção para Gestor e Supervisor) e o rosto volta a mandar.

## 5. iDFace (Ajustes → iDFace)

O aparelho reconhece o rosto da criança: fora → entra; dentro → sai e debita as horas da regra. Duas leituras seguidas em menos de 90 s contam uma vez só.

**Cadastro do rosto**: com o aparelho conectado, ao salvar uma criança nova o sistema abre "Rosto no iDFace": o aparelho entra no modo de cadastro e a criança só precisa olhar para a câmera. A tela acompanha (na fila → esperando o rosto → cadastrado). Dá para refazer pela ficha (*Cadastrar rosto no iDFace*). A foto pelo celular ficou opcional: ela vai no aviso de chegada do WhatsApp e, sem aparelho conectado, continua servindo para cadastrar o rosto.

**Ligar o aparelho ao site** (modo *push*: o iDFace chama o site a cada 3 s; não precisa abrir porta no roteador):

- **Jeito fácil (Windows na loja)**: em Ajustes → iDFace, preencha o IP do aparelho e o usuário (`admin`), *Salvar*, e **Baixar "Conectar o iDFace" (.bat)**. Rode o arquivo num computador da mesma rede do aparelho, digite a senha do iDFace e ele configura tudo. O arquivo já vem com o endereço e a chave do site dentro.
- **Sem computador**: no painel do iDFace (navegador, `http://IP-do-aparelho`), em *Configurações → Modo de operação → Push*, cole o endereço que aparece em **"Sem computador: colar no painel do iDFace"** e deixe o intervalo em 5 s.

A folha mostra se o aparelho está **Conectado** (falou nos últimos 2 min), **Sem contato** ou **Ainda não conectado**, e o que está na fila para mandar. *Gerar chave nova* invalida a anterior (rode o conector de novo). **Desligar leitura** pausa tudo sem perder leituras: ao religar, as que ficaram acumuladas entram (só as das últimas 6 h geram entrada/saída).

**Acesso no iDFace (a chavinha)**: cada criança tem uma chavinha no cartão e na ficha. *Autorizado*, o aparelho aceita o rosto e as horas começam a contar na leitura; *bloqueado*, o aparelho recusa o rosto (se ela estiver dentro, a saída ainda conta). Quando o pacote zera, o site bloqueia sozinho (regra "Quando o pacote zerar" em Ajustes → Horas) e vender horas libera de novo. Entrada e saída à mão existem só para gestor e supervisor, na ficha, para corrigir; o controle das horas é do rosto, não do funcionário.

**Testar sem aparelho**: *Simular um rosto na câmera* na mesma folha faz a criança entrar ou sair como se tivesse olhado para o iDFace, com aviso no WhatsApp e tudo.

## 6. Regra das horas (Ajustes → Horas)

O tempo é debitado **sempre em períodos inteiros** (o período da Recreação: 30 min). Não existe período quebrado: quem ficou 11 min debita 30, e toda visita debita pelo menos um período (a única saída sem cobrança é o cancelamento em até 9 min, seção 6e). Os serviços também são cobrados por período cheio: o carrinho fusquinha devolvido com 21 min custa os mesmos R$ 15.

- **Tolerância entre um período e outro** (9 min de fábrica): até 39:00 continua valendo um período; até 1h09, dois. Para o responsável a equipe fala em 5 minutos; os 9 só aparecem em Ajustes.
- **Passou da tolerância**, o sistema conta sozinho mais um período. Na recreação avulsa ele entra na conta da saída; quem tem pacote usa as horas dele e, se elas acabaram, o período vira cobrança **além do pacote** (seção 6g).
- **A loja fecha às** (22h de fábrica): depois dessa hora o tempo para de contar, para uma saída esquecida não virar cobrança a noite toda.
- **Marcar "acabando"** (10 min): quem entrou com pacote fica em amarelo na lista quando as horas dele estão no fim; nada é enviado ao responsável. Na recreação avulsa não há prazo.
- **Cancelar a entrada sem cobrar** (seção 6e) e **Quando o pacote zerar** continuam como antes. Uma linha no fim do cartão mostra na prática quanto cada tempo debita. Os preços ficam em **Serviços e preços** (seção 6a).

## 6a. Cadastro, cliente e histórico

**Cadastrar** (botão de mais) pede primeiro o **responsável** e depois a **criança**, nesta ordem: documento do responsável (**CPF ou RNE**, para estrangeiro: o seletor fica ao lado do rótulo), nome do responsável, telefone (WhatsApp) e um **outro telefone** opcional; depois o nome da criança, a marca **Criança PCD** (seção 6h) e as **restrições e observações**. **A sapateira não é mais escolhida no cadastro (1.16):** ela é perguntada a cada entrada (veja "Sapateiras", logo abaixo), então quem só vai comprar uma festa, por exemplo, cadastra e segue direto. **O cadastro só fecha com quatro dados** (marcados com asterisco): o documento do responsável (CPF válido, ou RNE), o nome do responsável, **um telefone com DDD** (qualquer um dos dois campos) e o nome da criança. Enquanto falta algum, a linha acima do botão diz o que falta ("Falta o CPF (ou RNE), um telefone…") e, se a pessoa tentar cadastrar assim mesmo, os campos que faltam ficam marcados em vermelho com a explicação embaixo. O servidor confere a mesma coisa. Ao **editar**, nenhum desses dados pode ser apagado; um cadastro antigo, feito antes desta regra, continua podendo ser salvo como está (para anotar uma alergia, por exemplo), mas o que for mexido precisa ficar certo. O cadastro **não vende pacote** (as horas entram depois, pelo botão **Vender**) e **não pede foto nem rosto**: quando for usar o iDFace, a foto e o rosto são feitos na ficha da criança. Se só o segundo telefone for preenchido, ele vira o principal. Mensagem que chega no WhatsApp é reconhecida por qualquer um dos dois números.

- **Telefone internacional (1.16)**: no **Outro telefone** há o botão **Internacional**. Um toque põe o **+** no campo, e a equipe escreve o código do país e o número (ex.: +1 305 555 0123); tocar de novo tira o +. Número com + **não precisa de DDD** e vale com 8 números ou mais; sem o +, a regra continua a mesma (DDD e número). Se o cliente só tem o número de fora, basta preencher o Outro telefone: ele vira o telefone principal. O + escrito à mão vale do mesmo jeito, nos dois campos, e o servidor confere a mesma coisa. Com o número incompleto, a linha de baixo diz "Falta o telefone internacional completo".
- **Data de nascimento (1.11)**: ao lado do nome da criança fica o campo **Nascimento**, que é **opcional**. A equipe escreve só os números (03102021) e as barras entram sozinhas (03/10/2021); **a idade aparece na frente, na hora** ("5 anos"; para bebê, "8 meses"), sem ninguém fazer conta. Dali em diante a idade sai sempre da data: no alto do atendimento, na ficha, no histórico e na via da loja do cupom, e **muda sozinha no aniversário**. **A data vale para qualquer idade (1.17):** escrita uma data real, a idade aparece na hora, também a de um adulto ("36 anos"); até a 1.16 só valia até 17 anos, e uma data de adulto mostrava "confira a data". Só não passa a data que não vale, e o aviso ao lado do campo diz por quê: **"não existe"** (31/02), **"no futuro"** ou **"confira o ano"** (mais de 120 anos). Ao tentar cadastrar assim, a frase completa aparece ("Confira a data de nascimento: esse dia não existe"). Sem a data o cadastro fecha do mesmo jeito. No **Editar cadastro** (Gestor) a data pode ser posta, trocada ou apagada; o campo **Idade** (em anos) só aparece enquanto não há a data, para quem souber só a idade. No servidor, o banco passa para a versão 26 (coluna `nascimento` em `criancas`); os cadastros que já existem ficam sem a data, com a idade que tinham.
- **Restrições** (alergia, se pode ou não fazer pintura no rosto, se pode ou não mexer no cabelo) ficam no campo de observações e são opcionais. Os atalhos embaixo do campo só escrevem mais rápido: tocar de novo num atalho tira o que ele escreveu (inclusive a alergia), e **Sem restrição** limpa tudo. O texto é livre e pode ser mudado depois em **Editar**. Elas aparecem em destaque na ficha e no histórico.
- **Cliente já cadastrado**: ao completar um CPF (ou RNE) que já existe, o cadastro avisa na hora: mostra quem é o responsável e as crianças dele (última vinda, horas consumidas, horas disponíveis), preenche os dados do responsável e **abre sozinho o histórico do cliente ao lado**, sem precisar tocar em nada (no celular, aparece o aviso "Este CPF já tem cadastro" com o atalho **Ver o histórico**). Se o documento for trocado, o histórico fecha. Para cadastrar um irmão, é só escrever o nome da nova criança. A mesma criança não entra duas vezes no mesmo CPF.
- **Os três primeiros números do CPF já puxam o cliente**: no cadastro, ao escrever os **três primeiros números** do CPF, aparece a lista de todos os clientes cujo CPF começa assim: o nome do responsável, as crianças dele e o CPF só com o começo e o fim ("529.•••.•••-25", porque outra pessoa pode estar olhando a tela). **Um toque escolhe**: o CPF é preenchido inteiro e o cadastro segue como "Cliente já cadastrado" (os dados do responsável, as crianças e o histórico ao lado). A cada número a mais, a lista afina; aparecem até 8 de cada vez. Vale para CPF (o RNE continua sendo escrito inteiro).
- **Copiar o CPF**: o botão dos dois quadradinhos copia o documento com um toque ("CPF copiado"), para colar onde precisar sem anotar de novo. Ele fica **dentro do campo do CPF** no cadastro, ao lado do CPF no alto da **ficha** da criança e no alto do **histórico do cliente**.
- **Os dados ficam salvos, e o cliente que volta não escreve nada de novo**: no cartão "Cliente já cadastrado", cada criança dele é um botão, com quando veio, o saldo e o aviso "tem observação". **Um toque na criança abre o atendimento dela.** Se for outra criança do mesmo responsável, basta escrever o nome dela: os dados do responsável já vêm preenchidos. Nada disso se perde nas atualizações: cadastros, vendas, visitas e saldos ficam no banco de dados da loja.
- **Histórico do cliente**: abre numa aba à direita (no celular, na tela toda) e junta tudo do responsável: quanto pagou ao todo, horas compradas, consumidas e disponíveis; cada criança com o saldo, as restrições e os botões **Vender** e **Chamar para renovar**; **todas as compras** (pacote, o que veio junto, carrinho e outros produtos, valor, quem vendeu) e **todas as visitas**. Abre pelo botão **Histórico** no cadastro, na ficha da criança ou tocando na "Última contratação" do Banco de horas. O cliente é reconhecido pelo CPF ou pelo RNE; sem documento, pelo WhatsApp.
- **Sem horas, sem entrada**: com a regra "Quando o pacote zerar → Bloquear o acesso sozinho" (o padrão), a criança recém-cadastrada começa com o acesso **bloqueado** no iDFace e é liberada sozinha na primeira venda de horas. Vender só um produto (carrinho) não libera. Desfazer uma venda que deixa o saldo em zero bloqueia de novo.

**A ficha da criança tem só o atendimento (1.00):** **Saída** (ou **Entrada**), **Vender**, **Histórico** e **Cupom**, mais a sapateira e a observação. Saíram "Saída com outra hora", "Tirar a foto" (volta sozinha se o iDFace for ligado), "Editar" e "Remover".

**O responsável é a referência principal (1.16)**, como no sistema anterior da loja: em toda lista e em toda folha o **nome do responsável vem primeiro, em destaque, e a criança vem em segundo**. Vale para a lista da tela inicial (coluna **Responsável** antes da coluna **Criança**; no celular, o responsável em cima e a criança embaixo), a comanda (o título é o responsável; a criança, com a idade, vem na primeira linha), o atendimento, a festa, a busca, "Saíram há pouco", "Falta finalizar", Hoje na recepção, o Banco de horas, o mapa das sapateiras e Ajustes → Cadastros. As listas em ordem alfabética seguem o nome do responsável. A bolinha com as letras (ou a foto) continua sendo a da criança, e o **OBS** continua ao lado do nome dela. Nas frases ("HELENA entrou", "Saída de HELENA") o nome continua sendo o da criança, que é quem entra e sai.

**A ficha mais limpa (1.02):** de cima para baixo ficam só a criança (o responsável está no título) e o telefone, a linha do que falta receber, com **Receber** (só quando há; desde a 1.06 não existe mais o selo **Pago**), o relógio ("entrou 14:10 · até 14:40", o tempo que resta e a barra; na recreação avulsa, 1.15, o tempo correndo e "Recreação avulsa · até agora 1h · R$ 160 · acerta na saída") e a fileira de botões: **Saída** (ou **Entrada**, para quem está fora), **Vender**, **Histórico**, **Reimprimir cupom**, **Sapateira** e, no prazo, **Cancelar entrada**. Saíram as frases compridas ("Entrou às… e está há… Se sair agora, debita…", "é onde está o sapato dela", "As horas não expiram…"). Para quem tem pacote e ele acabou, a linha curta "Além do pacote · R$ 80 a receber". O **OBS** de quem não tem observação é um botão na fileira; com observação, continua a caixa vermelha no alto. A conta de horas (comprou, usou, saldo) só aparece para quem tem horas guardadas ou pacote, e a lista de visitas, só quando há visita.

**Editar ou remover um cadastro é só do Gestor**, em **Ajustes → Cadastros** (o nome e o telefone a equipe corrige pela ficha desde a 1.19: seção 6x): a busca acha por responsável, criança, telefone ou CPF; um toque abre o cadastro para mudar (nome, data de nascimento, responsável, telefones, documento, criança PCD, observações) e, no pé, **Remover este cadastro**. Atendente e Supervisor não mudam cadastro, nem pela tela, nem pelo servidor. A observação e a sapateira continuam com toda a equipe.

**Sapateiras** (1 a 44): a criança tira o sapato para brincar e ele fica numa sapateira numerada.

- **A sapateira é de cada visita (1.16).** Toda vez que a criança entra pela tela (o botão **Dar entrada** do atendimento, a **Entrada** da busca ou da comanda, ou a venda com "Dar entrada agora"), abre a pergunta **Sapateira**: de quem é (o responsável e a criança), a grade de números e o botão **Sem sapateira**. **Um toque no número** marca e segue para o cupom, que já sai com a sapateira na via da loja. **Sem sapateira** segue do mesmo jeito, sem número (bebê de colo, quem não vai tirar o sapato); fechar a folha é o mesmo que seguir sem. Como ela não é mais escolhida no cadastro, a venda de uma festa (ou de um produto) não passa por sapateira nenhuma.
- As que estão **em uso aparecem hachuradas** e não podem ser escolhidas (tocar numa delas mostra com quem está e oferece **Liberar**, para o caso de uma esquecida). **A grade mostra de 1 a 24** e a seta **Mostrar todas** abre o resto (1.00); se houver alguma sapateira acima da 24 em uso, a grade já abre inteira, para nada ficar escondido. No mapa de Ajustes aparecem sempre todas. Se dois aparelhos tocarem no mesmo número, o segundo recebe o aviso ("A sapateira 7 já está com…"), a grade se atualiza e a pergunta continua na tela.
- O **Desfazer** da entrada continua valendo com a pergunta na tela (ela fecha e o cupom não sai) e depois dela (a sapateira marcada fica livre de novo).
- Para marcar depois, ou trocar: na **comanda** de quem está no espaço, o botão **Sapateira** (com o número, quando já tem). Com o iDFace ligado a entrada não passa pela tela, então a sapateira é marcada por ali.
- O número aparece na comanda, na folha da saída (coluna Sapateira) e na via da loja do cupom. Na **saída**, a sapateira **fica livre sozinha** e a linha do dia diz onde estava o sapato ("sapato na sapateira 12"). **Na visita seguinte nada vem marcado: a pergunta abre de novo.**
- **Ao atualizar para a 1.16**, o banco passa para a versão 28 e solta as sapateiras que tinham ficado presas a quem está fora do espaço (escolhidas no cadastro e nunca usadas). Quem está no espaço na hora da atualização continua com a sua.
- **Ajustes → Sapateiras** mostra o mapa (quem está com qual), libera uma esquecida e muda a quantidade (44 por padrão).

**Atendimento e serviços**: ao terminar o cadastro, o sistema abre o **atendimento** da criança: no meio, os serviços com o preço e o **total a pagar**; ao lado (em tela larga), os dados e o histórico de compras do cliente. O mesmo atendimento abre pelo botão **Vender** (ficha, Banco de horas, histórico).

- **O que o atendimento mostra, de cima para baixo**: quem é o responsável e a criança (1.16: o responsável em destaque); o **OBS** da observação (vermelho e aceso quando há; o texto só aparece com um toque, seção 6q); as **horas do cliente** em três números (**comprou**, **usou** e **saldo**, em destaque); depois o **tempo de recreação** avulso (com o voucher), os **pacotes de horas**, os **outros serviços** (carrinhos), os **produtos** e o **outro item**.
- **Dar entrada com o saldo**: quando a criança está fora do espaço e tem pelo menos um período guardado, aparece o botão "Dar entrada com o saldo (4h30)": ela entra usando as horas que já tem, sem vender nada. Se a equipe escolher algo para vender, o botão some e a entrada vai junto com a venda (a caixa "Dar entrada agora").
- Ao marcar tempo ou pacote, o atendimento diz como o saldo fica: "Entra 5h de recreação no saldo: fica com 9h30".

- Os serviços de fábrica são **Recreação** (R$ 80 a cada meia hora), **Carrinho fusquinha** (R$ 15 a cada 30 min) e **Carrinho de bebê** (R$ 30, das 10h às 22h). Em cada linha, o **+** põe mais um período (ou mais uma unidade) e o **−** tira; o valor da linha e o total aparecem na hora. Com algo escolhido, o botão do pé vira **Pagamento · R$ …**: um toque leva para a tela de pagamento (seção 6p), que grava tudo de uma vez; o aviso tem **Desfazer**. **O fusquinha é diferente (1.20):** a linha dele é **um toque só**, sem escolher o tempo e sem valor na hora ("R$ 15 a cada meia hora · acerta na devolução"); sozinho, o botão do pé vira **Registrar a saída · acerta na devolução** (seção 6o).
- O tempo de **Recreação** vendido entra no saldo de brincar da criança (meia hora conta) e libera o acesso dela; os carrinhos ficam só anotados na venda, com a duração.
- **Ajustes → Serviços e preços** muda o nome, o valor e a forma de cobrar (valor único ou a cada período de tantos minutos), cria serviços novos (uma meia, um lanche) e diz qual deles é tempo de brincar. O valor cobrado sai sempre dessa tabela.
- **Pacotes de horas**: no atendimento ficam numa linha só, **Lista de pacotes**, para a tela não ficar cheia. Um toque abre a lista (um pacote por linha: o tempo, o nome e o valor); outro toque escolhe, a lista fecha e o pacote escolhido fica à vista na própria linha. Para trocar, é abrir de novo. A tabela completa, com o valor da hora, fica no botão **Pacotes** da tela inicial (seção 6j).
- **Produtos** (Amigurumi, Maleta, Kit laço…): aparecem logo depois dos pacotes; um toque põe um na venda (seção 6l). **Outro item**, no pé do atendimento, registra algo fora da tabela.
- **Avisar quando restar** (Ajustes → Controle de horas) começa em 10 minutos, porque a recreação é vendida de 30 em 30.

## 6b. Banco de horas (aba)

A aba **Banco de horas** é a lista de todos os cadastros, em ordem alfabética do responsável (1.16), uma linha por criança:

- **o responsável e a criança** (um toque abre a ficha);
- o **saldo de horas** (**as horas não expiram**, seção 6r). Quem ainda não comprou aparece com **0h**;
- a **última compra**: o que foi, o valor e o dia (um toque abre o histórico do cliente). Para quem veio na recreação avulsa aparece "RECREAÇÃO avulsa" e o dia (1.18; o valor de cada visita está no histórico);
- o relógio (histórico) e o botão **Vender**, que vira **Continuar** quando o atendimento ficou pela metade.

**Nada corre nesta tela** (0.99): o tempo de quem está no espaço fica na tela inicial; aqui a criança só ganha o selo **No espaço**. Saíram da linha os números correndo, a barrinha, o "tempo comprado até" e o telefone (que fica na ficha, a um toque). As colunas seguem a largura da própria lista: com o painel da direita ou o histórico abertos, ou no tablet, a última compra some da linha em vez de um texto passar por cima do outro; no celular ficam o nome, o saldo e o Vender.

A busca acha por responsável, criança, telefone ou CPF. O filtro **Pacote acabou** mostra quem comprou pacote de horas e ficou sem um período guardado (a linha ganha a borda vermelha e o selo **Pacote acabou**). *Com o módulo do WhatsApp ligado (seção 4):* **"Para renovar" vale só para quem comprou pacote de horas** e ficou sem um período guardado, e só depois que saiu: quem compra a recreação avulsa não entra na lista, e ninguém é chamado enquanto a criança está no espaço. No topo, **Para renovar** lista quem zerou ou está acabando, com o aviso pronto: "As horas do Miguel acabaram. Chame a Carla (mãe) no WhatsApp para ver se quer renovar." O botão **Chamar no WhatsApp** abre a conversa com a mensagem de renovação já escrita (com os pacotes e preços de Ajustes): é conferir e enviar. Depois de chamada, o cartão mostra "Já chamada hoje às 14:20 por Beatriz", para ninguém chamar duas vezes. Quando o iDFace registra uma saída que zera o pacote, a tela avisa na hora com o mesmo botão. O selo na aba mostra quantas crianças estão para renovar. **Com muitos cadastros (1.01)**, a lista desenha os primeiros 150 clientes e avisa no pé; os outros vêm pela busca.

## 6c. Avisos do sistema (o sininho no alto da tela inicial)

O sistema continua avisando o que vale olhar agora, mas os avisos **não ocupam a tela inicial**: ficam no botão do **sininho**, no alto, com a contagem (em vermelho quando há algo importante). Um toque abre a lista, uma frase e um botão por aviso:

- **Pacote que acabou** com a criança ainda no espaço: "As horas do pacote de ALICE acabaram: 0h30 a mais. R$ 80 a receber de JULIANA na saída." A recreação avulsa correndo não é aviso (1.15): é a conta normal da visita.
- **Entradas canceladas** para a supervisão conferir.
- **iDFace sem contato**: o que impede o sistema de trabalhar sozinho (só com o iDFace ligado).
- **Agenda**: o que começa nas próximas 2 horas.
- **Cadastro**: criança sem rosto no iDFace, ou com o acesso bloqueado mas com saldo (só com o iDFace ligado em Ajustes).

Cada aviso pode ser dispensado no X (vale para o dia, naquele aparelho). Sem avisos, o sininho some.

**A faixa do pé da tela (1.08).** A faixa escura que aparecia embaixo a cada atividade saiu:

- **O que deu certo não é mais anunciado**: entrada, saída, venda, pagamento recebido, cadastro salvo, regra salva, unidade trocada… A tela já mostra o resultado (a folha fecha, a lista muda).
- **O que acontece sozinho também não**: o pacote que acaba, a entrada ou a saída dada em outro aparelho, a entrada cancelada por um operador. A lista mostra, e o sininho guarda o pacote que acabou e o cancelamento a conferir (ele fica vermelho na hora, em todas as telas).
- **Desfazer**: quando a ação tem como desfazer (entrada, saída, venda, recebimento, devolução, voucher, apagar um pacote ou um produto, a limpeza…), aparece no pé da tela **só o botão Desfazer**, sem texto, por 6 segundos. Parando o mouse nele, a dica diz o que será desfeito.
- **O que pede atenção continua aparecendo, com o texto**: um erro; o que falta para continuar ("Como recebeu R$ 80? Toque na forma de pagamento", "Escreva o motivo…"); uma recusa ("Já existe uma unidade com esse nome", "Só o gestor muda a regra"); o alerta do 2º voucher do dia da mesma criança; a entrada cancelada, para quem cancelou (com o que devolver ao cliente); o resumo da importação; e a observação pedida no OBS.
- **Copiar o CPF** mostra um ✓ no próprio botão, por um instante.

Com o módulo do WhatsApp desligado (seção 4), **não aparecem** os avisos que mandavam chamar o responsável: pacote de horas acabado, quem sumiu, família esperando resposta e WhatsApp desconectado. Eles voltam junto com o módulo.

## 6d. Bonequinhos (Ajustes → Aparência)

Os bonequinhos (o ursinho, o balão, o cavalinho, o despertador, o guindaste da tela de entrar) seguem o aparelho:

- Em **Automático**, eles se mexem normalmente. Se o aparelho estiver com as animações do sistema desligadas (no Windows: *Mostrar animações no Windows* desligado, ou o ajuste "melhor desempenho"; no iPhone: *Reduzir Movimento*), eles ficam **quietos**, cada um parado na sua pose. Nesse caso aparece a dica "Os bonequinhos estão quietos neste computador", com o botão **Animar os bonequinhos**: um toque e eles voltam a se mexer naquele aparelho. O X da dica dispensa de vez.
- **Animados**: mexem sempre, mesmo com as animações do sistema desligadas.
- **Quietos**: ficam parados sempre.

A escolha vale só para aquele aparelho (fica guardada no navegador).

**Sem o passarinho no botão de mais (1.06):** o botão de cadastrar (o **+** do trilho da esquerda, no computador, e o botão redondo do canto, no celular) é só o **+**. O passarinho que espiava por trás dele e voava saiu.

## 6e. Cancelar a entrada sem cobrar

Para quando a criança entra e desiste logo (chorou, não quis ficar, o responsável mudou de ideia) ou a entrada foi lançada errada.

- **Prazo**: até **9 minutos** depois da entrada (9 minutos cheios, contados do momento em que entrou), **o próprio operador cancela**. O prazo corre à vista: na linha da criança, na lista do espaço, aparece o atalho com um **X e o tempo que falta** (8:42), e a ficha mostra até que horas dá. Quando o prazo acaba, o atalho some sozinho.
- **Motivo obrigatório**: a folha "Cancelar a entrada" só aceita com o motivo escrito (há atalhos: "A criança chorou", "O responsável desistiu"…). Sem motivo, não cancela.
- **O que deixa de ser cobrado**: a folha lista as vendas desta visita (as de hoje, feitas depois da última saída). Já vem marcada a **Recreação desta entrada** (na recreação avulsa, 1.15, é o período que o sistema lançou: ele aparece travado, porque sai sempre junto com a entrada cancelada); carrinho e o que foi comprado mais cedo ficam desmarcados (continuam cobrados), e dá para marcar se também não forem cobrados. O que for marcado sai das vendas do dia e do saldo da criança; se o cliente já pagou, o valor é devolvido. Nenhum tempo é descontado e a sapateira fica livre.
- **Fora do prazo, ninguém cancela** (1.00): quando o prazo acaba, a opção some da ficha para todos, inclusive Gestor e Supervisor, e o servidor recusa o cancelamento. O período é cobrado, qualquer que seja o motivo. **Na ficha (1.02)** o cancelamento é só o botão **Cancelar entrada · 6:57**, com o tempo que ainda falta; quando o prazo acaba o botão some, sem deixar aviso nenhum.
- **A supervisão vê tudo**: cada cancelamento vira uma dica no alto da tela de Gestor e Supervisor ("João cancelou a entrada de Helena, R$ 80 não cobrado. Motivo: …") e o sininho fica vermelho na hora em todas as telas da supervisão (1.08: sem o aviso no pé da tela). O botão **Conferir** abre **Entradas canceladas**: quem, quando entrou, quanto ficou, o que não foi cobrado, o motivo e quem cancelou; **Marcar como visto** registra quem conferiu. A mesma lista abre em "Hoje na recepção" e em Ajustes → Regra das horas. O cancelamento também aparece na linha do dia (com a venda marcada "cancelada") e no **histórico do cliente**.
- Se os avisos automáticos estão em "Entrada e saída", o responsável recebe no WhatsApp que a entrada foi cancelada e nada foi cobrado.
- **Ajustes → Regra das horas → Cancelar a entrada sem cobrar** muda o prazo (5, 9, 10 ou 15 min) ou desliga o cancelamento (**Não cancela**).
- Com o iDFace ligado, o rosto lido nos 10 minutos seguintes ao cancelamento não vira entrada de novo (é a criança saindo).
- **Desde a 1.21 (a blindagem do operador, seção 6z):** quem não é o Gestor cancela a entrada, mas **não tira a cobrança do que já foi pago** (devolver dinheiro é do Gestor) **nem do que é coisa** (um produto, uma meia, um carrinho: saiu com o cliente): essas linhas vêm travadas na folha ("Continua cobrada: só o gestor tira esta cobrança"). O **tempo que ainda não foi pago** (a recreação avulsa da visita, o pacote ou a recreação "paga na saída") sai com a entrada, como sempre saiu: nada foi recebido, as horas saem do saldo e o cancelamento fica na lista, com o que deixou de ser cobrado. **O que continua cobrado e ainda não foi pago não some mais com a visita** (até a 1.20, a meia "paga na saída" saía da conta junto com a entrada cancelada, e nada mais a pedia): a folha avisa "Continua a receber: R$ 30 (MEIA)", a linha do dia diz "ficou a receber" e, cancelada a entrada, a tela **abre o recebimento**. Vale para todos os papéis. A lista que a supervisão confere passou a se chamar **Cancelamentos**: além da entrada cancelada, mostra a entrada desfeita na hora pelo operador, a saída do carrinho cancelada e a venda cancelada pelo gestor.

## 6f. Tela inicial: a lista

A primeira tela (aba **Espaço**) mostra **todo mundo numa lista, uma linha por cliente**, como uma planilha:

- a **situação**: bolinha verde = no tempo; amarela = acabando (faltam 10 min ou menos); vermelha = passou do tempo comprado. **Amarelo e vermelho só existem para quem entrou com pacote** (1.15): na recreação avulsa não há prazo, e a bolinha fica verde. Desde a 1.05 a linha não fica mais toda vermelha: só o relógio e o "passou 7 min" ficam em vermelho, o que já basta para ver quem passou. No que saiu da loja (carrinho, fusquinha), no lugar da bolinha fica o desenho do carrinho;
- o **responsável**, em destaque: desde a 1.16 ele é a referência principal e vem primeiro, como no sistema anterior da loja;
- a **criança**, com o **OBS** vermelho quando há observação (o texto só aparece com um toque, seção 6q). O valor a receber **não aparece na linha** (nem o da recreação avulsa, nem o do tempo além do pacote): fica na ficha e no pagamento da saída (seção 6r), para a equipe não confundir;
- o **serviço**: RECREAÇÃO, com o selo **AVULSA** ou **PACOTE**; ou o que saiu da loja (CARRINHO FUSQUINHA, CARRINHO DE BEBÊ);
- a **unidade** em que a criança está (1.06; no lugar da coluna Pagamento, que tinha os selos PAGO / NÃO PAGO): ANÁLIA FRANCO, MORUMBI… É a unidade do aparelho em que a entrada foi dada (seção 6v); no carrinho, a de onde ele saiu. Sem unidade marcada, um traço. No celular a unidade fica no alto da tela e só aparece na linha quando a lista mistura unidades;
- a hora em que **entrou**;
- o **tempo** correndo e, para quem tem pacote, **até que horas vai** ("até 13:46") ou **quanto passou** ("passou 7 min"); na recreação avulsa, só o tempo correndo;
- o botão **Saída** (ou **Devolveu**, no que saiu da loja).

**Quem tem pacote e está mais perto do fim das horas vem primeiro; depois, quem está na recreação avulsa, de quem entrou há mais tempo para quem acabou de entrar.** As linhas do mesmo responsável (irmãos, ou a criança e o carrinho dela) ficam **juntas**, com um elo ao lado do nome dele. O sistema junta quem tem o mesmo CPF (ou RNE) do responsável; em cadastros sem documento, quem tem o mesmo telefone.

**Em cima da lista:**

- os **filtros por serviço**, com a contagem de cada um: **TODAS**, **RECREAÇÃO** e um para cada coisa que sai da loja e volta (seção 6o). Um toque mostra só aquele serviço; **SAÍRAM HÁ POUCO** aparece no fim quando há alguém no prazo de reabrir a visita (seção 6m);
- a **busca** (responsável, criança, telefone ou CPF). Ela filtra a lista e também acha quem tem cadastro e não está no espaço (em ordem do nome do responsável), com os botões **Entrada** (um toque: quem tem horas usa as horas; quem não tem entra na recreação avulsa; em seguida abre a pergunta da sapateira, seção 6a) e **Atender** (vender e dar entrada).

**Tocar na linha abre a comanda** (a ficha), com tudo: responsável, telefones, documento, o OBS, o que está fora da loja (com o **Devolveu**), **sapateira**, hora da entrada, até quando vai o tempo, quanto debita se sair agora, os três números (**comprou**, **usou** e **saldo**, para quem tem horas), o **cancelar a entrada**, o que a visita soma até agora, o histórico e os botões.

**A lista se ajusta ao espaço**: no computador, todas as colunas; em tela menor (ou com o histórico do cliente aberto ao lado), a criança vai para baixo do responsável e a hora da entrada sai; no celular, a segunda linha fica "HELENA · AVULSA" (ou "MIGUEL · FUSQUINHA").

O resto da tela continua igual:

- a faixa **Falta finalizar** só aparece quando alguém ficou com o cadastro ou o atendimento pela metade (veja 6i);
- **no alto**: quantas crianças estão no espaço, quantas passaram do tempo e **quantos carrinhos há para devolver**; o **sininho** dos avisos (só quando há algum, seção 6c), e **Pacotes e produtos**. O botão "Entrada na tela" saiu na 0.98: a entrada é dada no atendimento, na ficha ou pela busca (seção 4b), e o iDFace continua em Ajustes;
- **Atividades da semana**: em tela larga (1400 px ou mais) ficam na coluna da direita, por dia, sempre à vista. Em tela menor e no celular viram **uma linha só** embaixo da lista; um toque abre os dias;
- **no pé**, dois atalhos: **Banco de horas** (quem não está no espaço) e **Hoje na recepção** (cada entrada, saída, venda, pagamento, devolução, cancelamento e mudança de estoque do dia). Os números do dia estão no alto de **Hoje na recepção**.

**O bloco do responsável (1.00):** as crianças do mesmo responsável, e os carrinhos que elas pegaram, ficam sempre juntos, dentro de um **contorno vermelho**: é um bloco só, para ver de longe que são da mesma família. Desde a 1.07, a **Saída** de qualquer criança do bloco abre a conta de todas juntas, com o **Tirar** em cada uma (seção 6r). O vínculo é pelo responsável (o CPF dele; sem documento, o telefone). O bloco entra na lista no lugar da linha mais urgente dele. No **Banco de horas** os irmãos também ficam juntos, no mesmo contorno. As três colunas por serviço, que eram opção de cada aparelho, saíram: elas separavam a criança do carrinho do mesmo responsável. O aparelho que estava em colunas volta sozinho para a lista. **A coluna Pagamento (1.02)** mostra em cada linha o selo PAGO ou NÃO PAGO (seção 6p).

## 6g. Recreação avulsa: acerto na saída (1.15), e o tempo além do pacote

**O cliente sem pacote não compra meia hora na entrada.** Ele deixa a criança, sabendo o valor (R$ 80 a cada meia hora, de fábrica), e **acerta na saída o tempo que ela ficou**. Na tela:

- **A entrada é um toque.** No atendimento de quem não tem horas, o primeiro botão é **Dar entrada · Recreação avulsa**, com o valor embaixo ("R$ 80 a cada meia hora · acerta na saída"). Não existe mais a linha de vender meia hora com − e +. O mesmo toque está no botão **Entrada** da ficha e da busca. Quem tem horas guardadas continua com **Dar entrada com o saldo**, e os pacotes continuam na lista logo abaixo.
- **O cupom de entrada** diz "Entrada 14:02 · acerto na saída" e "RECREAÇÃO avulsa · R$ 80,00 a cada 30 min" (não há mais "até 14:32").
- **Na lista**, a criança fica com o selo **AVULSA** e o tempo correndo. **Não tem "até", nem amarelo, nem "passou do tempo"**: quem está na recreação avulsa não tem prazo.
- **Na ficha**, embaixo do relógio: "Recreação avulsa · até agora 1h · R$ 160 · acerta na saída". O valor acompanha o relógio.
- **Na saída**, a conta é uma linha só: "RECREAÇÃO avulsa · 1h30 · ficou 1h12 · R$ 240". Escolhida a forma, **Recebi R$ 240 no Pix · dar saída**. O cupom da saída repete a linha, e Hoje na recepção anota "Ficou 1h12 · recreação avulsa 1h30: R$ 240 · recebido: Pix" (1.18: sem "debitados", porque na recreação avulsa o cliente não comprou período nenhum; "debitados · restam" é só de quem tem pacote).

**Como o valor é contado:** em períodos inteiros (meia hora), com a tolerância entre um e outro (9 min de fábrica; seção 6). Até 39 min, um período (R$ 80); até 1h09, dois (R$ 160); até 1h39, três (R$ 240). A criança PCD paga a metade; o voucher cobre meia hora (seção 6h). O único jeito de não cobrar é cancelar a entrada no prazo (seção 6e).

**Por baixo**, o sistema lança sozinho cada período que a visita passa a precisar (a receber), a cada poucos segundos enquanto houver tela aberta, e de novo na saída. Esses períodos **não viram linha em Hoje na recepção** nem aviso no sininho (são a conta normal da visita). Desfazer a entrada, ou cancelá-la, tira o que foi lançado.

**Os registros falam da visita, não de períodos (1.18).** Para a equipe, a recreação avulsa é uma coisa só: a criança entrou, o tempo correu e a visita foi acertada na saída. Por isso:

- **No histórico do cliente**, cada visita é **uma linha só**: durante a visita, "RECREAÇÃO avulsa · até agora 1h30 · ACERTA NA SAÍDA · R$ 240"; depois, "RECREAÇÃO avulsa · 1h30 · Pix · R$ 240" (com duas formas, "Pix R$ 100 + Dinheiro R$ 140"). Não aparece mais um "RECREAÇÃO · 0h30" para cada meia hora. O tempo **além do pacote** também vira uma linha por visita ("Além do pacote · 1h").
- **Quem não tem pacote não tem conta de horas**: no histórico, no lugar de "Horas compradas / consumidas / Saldo" fica só **Pagou ao todo** e **Visitas**; a criança não mostra "comprou / consumiu / saldo". Quem tem (ou já teve) pacote continua vendo tudo.
- **A comanda de quem está fora e não tem pacote** diz "Sem horas · recreação avulsa: acerta na saída" (antes: "0h guardado · comprou 1h30 ao todo"), e o selo é **Sem horas**. "Sem tempo" ficou só para quem tinha pacote e ele acabou.
- **No Banco de horas**, a última compra de quem veio na recreação avulsa aparece como "RECREAÇÃO avulsa" e o dia (antes: "RECREAÇÃO · 0h30 · R$ 80", que era só o último período).
- **O aviso da saída** (o que o leitor de tela diz, e o texto do Desfazer) acompanha: "BENTO saiu · recreação avulsa 1h30 · R$ 240 recebido (Pix)". Com o voucher: "0h30 do tempo que já tinha · recreação avulsa 0h30". Irmãos na recreação avulsa: "ANA e BETO saíram · recreação avulsa 1h30".
- **A folha de reabrir a visita** diz "tempo contado 1h30" no lugar de "1h30 debitados".

**A saída confere o valor.** A tela manda para o servidor o total que mostrou; se a visita ganhou mais um período com a folha aberta, o servidor não dá a saída e avisa "O valor a receber mudou para R$ 160. Confira e confirme de novo": a folha já mostra a conta nova, e o segundo toque passa. Assim ninguém sai com período sem receber. O relógio da tela segue o do servidor: todos os aparelhos mostram o mesmo tempo, mesmo com o relógio de um deles errado.

**Passar do tempo só existe para quem tem pacote.** Quem entrou com horas de pacote tem prazo (as horas dele): a linha mostra "até 15:40", fica amarela quando falta pouco e, quando as horas acabam, vermelha, com "passou 4 min". Passada a tolerância, nasce a cobrança **além do pacote** (RECREAÇÃO +0h30, R$ 80), e aí todo mundo fica sabendo: o sininho avisa ("As horas do pacote de ALICE acabaram: 0h30 a mais. R$ 80 a receber de JULIANA na saída"), entra a linha "As horas do pacote acabaram" em Hoje na recepção, a ficha mostra "Além do pacote · R$ 80 a receber" e a saída traz a linha **Além do pacote · 0h30**. O cartão **além do pacote**, no alto de Hoje na recepção, soma só isso.

- **Saída esquecida** (a criança foi embora e ninguém marcou): dê a saída normalmente. Depois, **só o Gestor** acerta a hora: na ficha da criança, **Corrigir** ao lado da visita (últimos dois dias), com o motivo. O tempo é refeito e os períodos que sobraram são desfeitos; fica anotado em Hoje na recepção.
- **A loja que usa o iDFace** continua vendendo o período no atendimento (é a venda que libera o rosto na porta); o que passar dele entra como recreação avulsa na saída.
- **Quem já estava no espaço na atualização** continua valendo: quem tinha comprado meia hora usa essa meia hora, e o que passar dela é acertado na saída, já sem a palavra "atraso".
- O responsável não é avisado de nada disso pelo WhatsApp.
- No servidor: a ação `entrada` não exige mais um período comprado; as vendas que nascem sozinhas levam `avulsa` ou `além do pacote` no detalhe; a ação `saida` aceita `total` (o valor que a tela mostrou) e responde 409 quando a conta mudou. O banco continua na versão 27.

## 6h. Criança PCD e voucher

**Criança PCD: 50% de desconto, só na recreação avulsa.**

- No cadastro (e em **Editar**), marque **Criança PCD**. A partir daí a **recreação avulsa** dela sai pela metade: R$ 40 a cada meia hora, na conta da saída (e também no tempo além do pacote). **Pacote de horas, carrinho de bebê, fusquinha e outros produtos não têm desconto.**
- O atendimento mostra o preço já com o desconto e o selo **PCD 50%**; a lista do espaço e a ficha mostram o selo **PCD**.
- Cada venda com desconto fica anotada ("Recreação · 0h30 · PCD 50% · R$ 40") em Hoje na recepção e no histórico do cliente. **Marcar ou desmarcar PCD também fica anotado no dia**, com o nome de quem fez, porque muda o preço.

**Voucher do shopping: 30 min de recreação grátis, um por visita, sem código.**

- No atendimento, abaixo dos serviços, a linha **Voucher** é só de marcar: um toque marca, outro desmarca. Não tem quantidade nem código.
- **Os primeiros 30 min saem grátis; o que passar disso volta a ser cobrado normalmente.** Sem pacote: ficou até 39 min (30 + a tolerância), não paga nada; ficou 1 h, paga 1 período (R$ 80); ficou 2 h, paga 3 períodos (R$ 240). O que passar do voucher é recreação avulsa, acertada na saída (R$ 40 por período se a criança for PCD).
- **Quem tem pacote de horas**: o voucher cobre os primeiros 30 min e o resto sai do pacote, sem cobrança. Ex.: pacote de 5 h + voucher, ficou 2 h: sobram 3h30.
- Dá para juntar na mesma venda o voucher e períodos pagos (ex.: voucher + 30 min pagos = 1 h, R$ 80).
- **Um por visita**: quem já usou o voucher na visita (ou tem um de hoje guardado, ainda sem entrar) não ganha outro; a linha aparece como "já usado nesta visita". Se a criança sair e voltar no mesmo dia com outro voucher, o sistema aceita e anota "voucher (2º de hoje)", para a supervisão ver.
- **O voucher chegou depois** (o responsável trouxe na hora de buscar): na folha da **Saída**, quando há valor a receber, aparece **Tem voucher? Usar agora**. Um toque e ele cobre um período da visita (R$ 80 a menos); aparece o botão Desfazer. Se for o **2º voucher do dia** da mesma criança, o sistema avisa no pé da tela ("Atenção: é o 2º voucher de hoje para …"). O mesmo acontece ao marcar o Voucher no atendimento de uma criança que está no espaço com cobrança a receber.
- A lista do espaço mostra um presentinho ao lado do nome de quem está com voucher; a ficha e a folha da saída dizem "Voucher usado: meia hora desta visita ficou por conta do voucher".
- A venda fica anotada ("Recreação · 0h30 · voucher · R$ 0") em Hoje na recepção e no histórico do cliente. Quando o voucher cobre uma cobrança, a linha da cobrança fica marcada "coberta pelo voucher".
- Em **Hoje na recepção** (bloco "Horas vendidas hoje"), um resumo mostra quantos vouchers e quantas vendas com desconto PCD houve nas últimas 24 h e quanto isso representou: é o número para conferir com os vouchers de papel recolhidos no dia.

## 6i. Falta finalizar: cada atendimento continua de onde parou

O atendimento tem três etapas: **cadastro**, **escolher o serviço** e **registrar a venda** (com a entrada). Se a atendente é interrompida no meio, nada se perde: ao tocar naquele cliente de novo, a tela **abre na etapa em que parou**, com o que já estava preenchido.

- **Faixa "Falta finalizar"**, no alto da tela inicial: uma linha para cada atendimento em aberto, com o responsável, a criança, em que ponto parou e a hora. Tocar continua dali.
  - *cadastro pela metade · falta um telefone e o nome da criança*: o cadastro novo foi fechado antes de salvar. Abre o cadastro com tudo o que já estava escrito (documento, responsável, telefones, nome, PCD e observações).
  - *falta escolher o serviço*: o cadastro foi feito hoje e a venda ainda não. Abre direto o atendimento.
  - *R$ 80 escolhido · falta o pagamento*: o serviço já estava escolhido. Abre o atendimento com tudo de volta: quantidades, pacote, voucher marcado, outro item com o valor e a escolha de dar entrada.
- **Tocar no cliente em qualquer lugar** (a busca da tela inicial, o Banco de horas, o histórico) faz a mesma coisa: enquanto o atendimento está em aberto, o toque abre o atendimento, não a ficha. O botão **Atender**/**Vender** vira **Continuar**. Para ver a ficha mesmo assim, o atendimento tem o atalho **Ver a ficha**.
- **Criança que já está no espaço** e ficou com uma venda pela metade (ex.: mais 30 min): ela aparece na faixa, e o toque na linha dela continua abrindo a ficha, que mostra o aviso **Atendimento em aberto** com o botão **Continuar**.
- **Fechou sem terminar?** Um aviso diz que ficou guardado e traz o botão **Continuar**. Dentro do atendimento retomado, **Começar do zero** limpa o que estava escolhido.
- **Não vai fazer agora** (o cliente desistiu): o **✕** da linha tira da faixa (para o Gestor, aparece o botão Desfazer; seção 6ze). Daí em diante o toque naquele cliente volta a abrir a ficha.
- **Registrou a venda**, sai da faixa. Se a venda for desfeita no aviso, o que estava escolhido volta.
- **Tudo vale até o fim do dia.** No dia seguinte a faixa começa vazia; o cadastro que ficou sem venda continua no Banco de horas, como qualquer cliente.

O que é de todos os aparelhos e o que é de cada um:

- **Cadastro feito e ainda sem venda** vem do servidor: aparece em todos os aparelhos, e o ✕ tira de todos.
- **O que estava escolhido** (serviços, voucher, outro item) e **o cadastro pela metade** ficam guardados **no aparelho em que foram feitos**: continuam lá se a página for recarregada ou atualizada, e não aparecem nos outros aparelhos.
- Ao **sair da conta**, os cadastros pela metade são apagados do aparelho (têm documento e telefone do responsável).
- **Sem venda em dobro**: se a venda daquela criança for registrada em outro aparelho, o que estava escolhido aqui sai da faixa sozinho. E se o atendimento estiver aberto na tela nessa hora, ao tocar em Registrar o sistema avisa *"Já foi registrada uma venda para Mari às 14:05: Recreação · 0h30 · R$ 80"* e só registra outra se a atendente tocar em **Registrar mesmo assim**.

## 6j. Pacotes de horas (a tabela, em Ajustes)

**Desde a 1.12 o botão vermelho do alto da tela inicial é o da Festa (seção 6w).** A tabela de pacotes e produtos saiu de lá e abre por **Ajustes → Pacotes de horas → Abrir a tabela de pacotes e produtos**; os pacotes e os produtos continuam sendo vendidos, como sempre, no atendimento de cada cliente. O resto desta seção vale para essa tabela.

A folha **Pacotes e produtos** é a tabela de preços, para mostrar ao cliente **e para vender**, em duas abas: **Pacotes de horas** e **Produtos** (seção 6l). As horas do pacote não têm prazo para usar.

**Vender por aqui (0.98):** cada linha da tabela tem o botão **Vender** (um toque em qualquer ponto da linha faz o mesmo). A tela pergunta **para qual cliente**: escreva os **três primeiros números do CPF** do responsável (ou o nome dele, ou o da criança) e os clientes aparecem, cada um com as crianças e o saldo de horas de cada uma. O CPF aparece só com o começo e o fim, porque outra pessoa pode estar olhando a tela. **Um toque na criança abre o atendimento com o pacote já na venda**: é conferir (a entrada vem marcada, se a criança vai entrar agora) e tocar em **Pagamento**.

- **Cliente novo:** o botão **Cliente novo: cadastrar** abre o cadastro com o CPF que foi escrito e, ao cadastrar, o atendimento abre com o pacote na venda.
- **Trocar** volta para a tabela, para escolher outro pacote. Com uma criança só na lista, **Enter** já escolhe.
- Na aba **Produtos** é igual: um toque no produto, o cliente pelo CPF, e o atendimento abre com o produto na venda.
- O caminho de sempre continua valendo: abrir o atendimento do cliente e escolher o pacote lá. As horas do pacote entram no saldo da criança escolhida.

A tabela vem **por tempo e, dentro do mesmo tempo, por valor**, com as colunas **Tempo, Valor, Hora, Meia hora** e o **nome do pacote**. O tempo aparece em horas (2h, 5h, 10h): não há coluna de minutos. O valor da hora e da meia hora o sistema calcula sozinho. Se algum pacote parcela, aparece também a coluna **Parcela**.

Pacotes que já vêm instalados (os da tela "Venda de pacotes de tempo" do sistema que a loja usava, em novembro de 2026):

| Tempo | Valor | Hora | Meia hora | Nome no sistema antigo |
|---|---|---|---|---|
| 2h | R$ 280 | R$ 140 | R$ 70 | 02 HORAS 260 |
| 3h | R$ 225 | R$ 75 | R$ 37,50 | 03 HORAS 360 |
| 4h | R$ 380 | R$ 95 | R$ 47,50 | 04 HORAS 420 |
| 5h | R$ 390 | R$ 78 | R$ 39 | 05 HORAS 360 ESPECIAL |
| 5h | R$ 420 | R$ 84 | R$ 42 | PACOTE 05 HORAS 420 |
| 5h | R$ 480 | R$ 96 | R$ 48 | 05 HORAS 450 |
| 5h | R$ 500 | R$ 100 | R$ 50 | 05 HORAS 380 |
| 10h | R$ 820 | R$ 82 | R$ 41 | 10 HORAS 840 |

- **O valor é o da coluna "Valor" do sistema antigo.** Em sete dos oito pacotes o número que está no nome não bate com esse valor (ex.: "05 HORAS 380" custa R$ 500). O nome ficou como estava, só para a equipe reconhecer o pacote; a gestora troca o nome ou o valor quando quiser.
- **Mudar a tabela**: só a gestora. Na aba Pacotes, o **lápis** no fim da linha abre o pacote e **Novo pacote** cria outro; também dá para fazer em **Ajustes → Pacotes de horas**.
- No cadastro do pacote: as **horas**, o **valor**, o **nome** (opcional; serve para separar pacotes do mesmo tempo), o **tipo** (só as horas, ou com produto: o cliente leva o produto, que já está no valor), em **quantas vezes parcela** e, no pacote com produto, **qual é o produto**. Pode haver vários pacotes do mesmo tempo.
- Quando a loja tem pacotes **com produto** e pacotes **só de horas**, a aba e o atendimento mostram cada tipo no seu bloco.
- **Vender** continua no atendimento do cliente: os pacotes estão em **Lista de pacotes** (um toque abre, outro escolhe). A venda fica anotada com o nome do pacote ("Pacote 05 HORAS 380 · 5h · R$ 500"), em Hoje na recepção e no histórico.
- **Criança PCD não tem desconto em pacote** (seção 6h). O voucher junta com o pacote: a primeira meia hora sai do voucher e o resto das horas do pacote.
- Se a gestora mudar a tabela enquanto um atendimento está aberto em outro aparelho, a venda não troca de pacote sozinha: o sistema avisa "O valor do pacote mudou" e pede para abrir o atendimento de novo.
- Histórico das versões: a 0.81 instalou três valores "com produto" de uma tabela antiga, que a 0.82 tirou; a 0.83 instala a tabela acima. Quem já tinha o pacote de 5 h por R$ 420 não fica com ele em dobro.

## 6k. Como o tempo aparece

O tempo de recreação aparece **sempre em horas**, nunca em minutos soltos:

- **0h30, 1h, 1h30, 5h**: no atendimento, nas vendas, na saída ("ficou 0h52, debita 1h"), em Hoje na recepção e no histórico.
- **0:52:03** (horas, minutos e segundos): o cronômetro de quem está no espaço, na lista e na ficha. "passou 0:03:41" é quanto já passou do tempo comprado.
- Nos preços, o período aparece por extenso: "R$ 80 a cada meia hora".
- Ficam em minutos só os prazos curtos de configuração e de cancelamento (tolerância de 9 min, cancelar em até 9 min).

## 6l. Produtos da loja (aba Produtos, atendimento e estoque)

O botão vermelho do alto da tela inicial abre a folha **Pacotes e produtos**. A aba **Produtos** mostra o que a loja vende além do tempo: o **produto**, o **valor** e o **estoque**.

Produtos que já vêm instalados (os da tela "Produtos disponíveis" do sistema que a loja usava, em novembro de 2026):

| Produto | Valor | Estoque na foto | Nome no sistema antigo |
|---|---|---|---|
| Amigurumi | R$ 320 | 8 | AMIGURUMI 230 |
| Boneca articulada | R$ 150 | 19 | BONECA ARTICULADA 150 |
| Boneca articulada | R$ 230 | 40 | BONECA ARTICULADA 150 |
| Kit bijoux | R$ 230 | 10 | KIT BIJOUX 150 |
| Kit laço | R$ 260 | 8 | KIT LAÇO 150 |
| Maleta | R$ 350 | 20 | MALETA 300 |
| Maquiagem | R$ 160 | 4 | MAQUIAGEM (o número ficou atrás do cursor na foto) |

- **O valor é o da coluna "Valor" do sistema antigo.** Lá o nome trazia um número que quase nunca bate com esse valor ("AMIGURUMI 230" custa R$ 320); aqui ficou só o nome. Há **duas "Boneca articulada"**, uma de R$ 150 e outra de R$ 230: se forem modelos diferentes, vale a gestora pôr a diferença no nome.
- **O estoque é o que aparecia na foto.** A gestora confere a contagem e acerta pelo lápis.
- **Vender**: no atendimento do cliente, os produtos aparecem depois dos pacotes. **Um toque põe um na venda**; o botão fica marcado, com o número e um **−** para tirar. Outro toque põe mais um. O total a pagar soma na hora. A venda fica anotada com o nome do produto ("Maleta · R$ 350", "Maleta · 2 unidades · R$ 700") em Hoje na recepção e no histórico do cliente.
- **Pacote com produto**: toque no pacote de horas e no produto; o sistema soma os dois (ex.: 5h por R$ 420 + Kit laço por R$ 260 = R$ 680) e registra as duas linhas.
- **Estoque**: baixa sozinho a cada venda. Volta sozinho no **Desfazer** e quando a entrada é cancelada sem cobrar o produto (seção 6e). No botão do atendimento aparece quanto há ("8 em estoque") e, com o produto na venda, quanto fica ("ficam 7").
- **O estoque não barra a venda.** Se o sistema diz que não há mais, a tela avisa ("O estoque de Maleta no sistema está zerado. Confira antes de entregar.") e deixa vender; o estoque fica negativo e aparece **em vermelho**, para a gestora acertar a contagem.
- **Mudar a lista**: só a gestora. Na aba Produtos, o **lápis** abre o produto e **Novo produto** cria outro; também dá para fazer em **Ajustes → Produtos**. No cadastro: o **nome**, o **valor** e o **estoque agora** (com − e +). Estoque em branco = o sistema não controla o estoque desse produto.
- **Fica anotado**: toda mudança de estoque ou de valor feita pela gestora aparece em **Hoje na recepção**, com quem fez ("Maleta · Estoque: 20 → 25 · por Camila").
- Se a gestora abre o produto para somar a mercadoria que chegou e, nesse meio tempo, alguém vende uma unidade, o sistema aplica a diferença (chegaram 10: soma 10), sem apagar a venda.
- **Apagar** tira o produto da lista (aparece o botão Desfazer); as vendas antigas dele continuam no histórico.
- **Criança PCD não tem desconto em produto**, como no pacote (seção 6h).
- Se a gestora mudar o valor de um produto enquanto um atendimento está aberto em outro aparelho, a venda não sai no valor antigo: o sistema avisa "O valor de Maleta mudou" e pede para abrir o atendimento de novo.
- No **teste com 10 crianças** (seção 2b), o que for vendido de produto para uma criança de teste volta para o estoque quando o teste é tirado.

## 6m. Reabrir a visita (a criança saiu e voltou logo)

Às vezes a saída já foi marcada, a criança chora e o responsável deixa ficar mais. Em vez de fazer uma entrada nova, a equipe **reabre a visita**.

- **Prazo**: até **30 minutos depois da saída** (muda em **Ajustes → Regra das horas → Reabrir a visita depois da saída**: não reabre, até 15 min, até 30 min ou até 1 hora). Passou do prazo, é uma entrada nova.
- **Onde**: na tela inicial, quando alguém saiu dentro do prazo, aparece o filtro **Saíram há pouco** (com a contagem). Tocando nele, vem a lista de quem saiu, com o botão **Reabrir**. O mesmo botão aparece na busca (quem saiu há pouco) e na ficha da criança. O filtro some sozinho quando o prazo passa.
- **O que acontece**: a saída é desfeita e **o tempo continua contando desde a entrada**, como se a criança não tivesse saído. O que foi debitado volta para o saldo e a conta é refeita na próxima saída. A sapateira que ela usava volta, se ainda estiver livre; senão o aviso oferece escolher outra.
- **O tempo fora também conta.** Antes de confirmar, a folha mostra até quando ia o tempo comprado e, se o tempo fora fez a visita precisar de mais um período, quanto de recreação entra a mais na conta ao reabrir, e o valor.
- **Fica anotado** em Hoje na recepção: a linha da saída ganha "visita reaberta às 15:06" e entra uma linha nova com a hora da saída desfeita, quanto tempo ficou fora e **quem reabriu**.
- Qualquer pessoa da equipe reabre dentro do prazo (com o iDFace ligado, só gestor e supervisor, como na saída à mão). Se depois daquela saída houve uma entrada cancelada, não reabre: aí é entrada nova.
- O botão **Desfazer** que aparece depois da saída (os primeiros segundos) continua existindo, para o toque errado (desde a 1.26, só para o Gestor: seção 6ze).

## 6n. Tudo o que é digitado fica em maiúsculas

**Tudo o que a equipe digita sai em MAIÚSCULAS**, sem a opção de sair em minúsculas: o nome da criança e o do responsável, a observação, o motivo de um cancelamento ou de uma correção de hora, o "outro item" da venda, os nomes dos serviços, dos pacotes e dos produtos, a agenda e os nomes da equipe.

- O campo já mostra em maiúsculas enquanto a pessoa escreve (no celular, o teclado abre em maiúsculas), e o sistema grava assim.
- Ficam de fora só o que não pode mudar de caixa: o **login** (sempre em minúsculas), a **senha**, e os campos técnicos do iDFace e do WhatsApp.
- Os atalhos da observação (Alergia, Pode pintura, Sem pintura…) também escrevem em maiúsculas.
- Na atualização para a 0.89, o que já estava digitado no banco foi convertido de uma vez (observações, motivos, serviços, pacotes, produtos, agenda e equipe). Os nomes das crianças e dos responsáveis já estavam assim desde a 0.85.
- O que o sistema escreve sozinho continua como texto normal ("Entrada registrada", "Ficou 0h45 · 1h debitados"), e as linhas antigas de Hoje na recepção ficam como foram escritas.
- A busca não liga para maiúsculas e minúsculas.

## 6o. O que sai da loja e volta: carrinho de bebê e fusquinha

O carrinho de bebê e o fusquinha saem da loja com o cliente e voltam. A partir da 0.89, **vendido, o carrinho entra na lista da tela inicial e fica lá até alguém tocar em Devolveu**. Assim a equipe vê, na mesma lista das crianças, o que está fora e há quanto tempo.

**O fusquinha na mesma pegada da recreação avulsa (1.20).** A equipe não escolhe mais quanto tempo o cliente quer (ninguém sabe quanto ele vai ficar): **só dá a saída do fusquinha, e a conta fecha na devolução**, pelo tempo que ficou fora.

- **No atendimento**, a linha CARRINHO FUSQUINHA é **um toque só** (sem − e +): "R$ 15 a cada meia hora · acerta na devolução". Marcada, o botão do pé vira **Registrar a saída · acerta na devolução**. Não há pagamento nessa hora. Com outra coisa a pagar na mesma venda (um carrinho de bebê, um produto), o pagamento cobra só o resto, e o fusquinha aparece como "na devolução".
- **O cupom da saída** (o responsável assina a via da loja): "CARRINHO FUSQUINHA · Saída 14:05 · R$ 15,00 a cada 30 min, na devolução". Sem "R$ 0,00" e sem total.
- **Na lista**, o relógio corre desde a saída e embaixo aparece **até agora R$ 15**, **até agora R$ 30**… Não existe mais "até que horas" nem "passou do tempo" para o fusquinha. A comanda da criança diz o mesmo.
- **A conta** é em períodos inteiros do serviço (30 min, R$ 15 cada), com **a mesma tolerância da recreação** (9 min, em Ajustes → Controle de horas): o primeiro período conta sempre; até 39:00 é um período (R$ 15); passou disso, dois (R$ 30); depois de 1h09, três (R$ 45). O relógio da conta **para na hora em que a loja fecha** (e nunca passa de 12 h), como o da visita: um fusquinha esquecido na lista não vira cobrança a noite toda.
- **Devolveu** abre o **Pagamento da devolução** com a conta pronta: "CARRINHO FUSQUINHA · 1h · ficou 0h44 fora · 2 períodos de 30 min · R$ 15 cada · R$ 30". Só fecha com a forma de pagamento (Pix, dinheiro, crédito ou débito, em até três formas). Se a conta mudar com a folha aberta (nasceu mais um período), a tela avisa e abre de novo com o valor novo.
- **No histórico e no relatório do cliente fica uma linha só**: a saída ganha o valor e o tempo cobrado ("CARRINHO FUSQUINHA · 1h · R$ 30 · Pix"). Enquanto está fora, aparece como "acerta na devolução · fora da loja". Em **Hoje na recepção**: "CARRINHO FUSQUINHA · saiu da loja · R$ 15 a cada 30 min, acerta na devolução" na saída e "CARRINHO FUSQUINHA · devolvido · ficou 0h44 · 1h: R$ 30 · por JOÃO" na devolução, mais a linha do pagamento.
- **O Desfazer** da devolução (o botão que aparece por alguns segundos) põe o fusquinha de volta na lista, sem valor e sem o pagamento.
- **Cancelar sem cobrar:** nos primeiros minutos depois da saída (o mesmo prazo de cancelar a entrada: 9 min, em Ajustes), a folha da devolução mostra **Não usou? Cancelar sem cobrar**: saiu no nome da criança errada, o cliente desistiu. Precisa do **motivo**, e o cancelamento vai para a lista **Entradas canceladas** da supervisão e para o dia ("Saída das 14:05 de CARRINHO FUSQUINHA cancelada aos 3 min · nada foi cobrado · Motivo: … · por JOÃO"). **Passou do prazo, ninguém cancela** (nem o Gestor): o período é cobrado.
- **Um fusquinha por criança de cada vez:** com um fora, a linha do atendimento diz "já está fora da loja desde as 14:05" e não deixa registrar outro (nem vender tempo por cima dele, se o serviço for trocado para "Na venda").
- **O carrinho de bebê não muda:** valor único (R$ 30, das 10h às 22h), pago na venda (ou "Paga na devolução"), sem conta de tempo.
- **Quando a conta fecha é uma escolha do serviço.** Em Ajustes → Serviços e preços, o serviço marcado como **Sai da loja e volta** e cobrado **A cada período** tem a escolha **Quando a conta fecha**: **Na devolução** (de fábrica: é o que vale para o fusquinha desde a 1.20, sem ninguém precisar mexer) ou **Na venda** (como era até a 1.19: escolhe-se o tempo com + e −, paga na hora e, se passar, o tempo a mais é cobrado na devolução). O valor e o tamanho do período saem dessa tabela, na hora da devolução. A lista de serviços diz "a conta fecha na devolução" ao lado de quem está assim. **Trocar a escolha com um fusquinha fora não muda a conta dele:** quem saiu em aberto continua fechando na devolução, e quem comprou tempo continua com o tempo comprado.
- **O que já estava fora na hora da atualização** (um fusquinha vendido por tempo na 1.19) continua na regra antiga até ser devolvido: tempo comprado e, se passou, o tempo a mais.

O que vem abaixo vale para os carrinhos em geral; onde fala em **tempo comprado**, é a regra antiga do fusquinha (até a 1.19).

- **Quais serviços entram**: os que estão marcados como **Sai da loja e volta** em Ajustes → Serviços e preços (toque no serviço). O CARRINHO FUSQUINHA e o CARRINHO DE BEBÊ já vêm marcados. Um serviço novo (um patinete, por exemplo) entra na lista e ganha um filtro só de marcar a caixinha. O tempo de brincar (RECREAÇÃO) nunca entra.
- **A linha**: o ícone do carrinho, o responsável e a criança, o nome do serviço, o relógio contando desde a venda e o botão **Devolveu**. Com mais de uma unidade, aparece "2 × CARRINHO DE BEBÊ".
- **Com tempo comprado** (o fusquinha, vendido a cada meia hora): o relógio fica amarelo quando faltam 10 min e vermelho quando passa do tempo comprado, com o "passou 7 min" embaixo, também em vermelho (desde a 1.05 a linha não fica mais toda vermelha; na ficha, a linha do carrinho também não). Parando o mouse no relógio aparece até que horas vai, ou quanto passou. **Mais um período do mesmo fusquinha soma o tempo na mesma linha.**
- **Sem hora para voltar** (o carrinho de bebê, valor único): a linha só conta o tempo.
- **De outro dia**: se ninguém marcou a devolução, a linha continua na lista, no começo, com o dia em que saiu escrito em vermelho no lugar do relógio.
- **Devolveu**: um toque, na linha ou na comanda da criança. O carrinho sai da lista e fica anotado em **Hoje na recepção**: "CARRINHO FUSQUINHA · devolvido · ficou 0h44 · tempo comprado: 0h30 (passou 14 min) · por JOÃO". Depois do toque aparece o botão **Desfazer**, por alguns segundos (desde a 1.26, só para o Gestor: seção 6ze).
- **Devolução com pagamento (1.00):** se o que foi alugado por tempo (o fusquinha) **passou do tempo comprado**, o toque em **Devolveu** abre o **Pagamento da devolução**: quanto ficou fora, quanto passou e o valor a receber (períodos inteiros, com a mesma tolerância da recreação). A devolução só fecha com a forma de pagamento (Pix, dinheiro, crédito ou débito, em até três formas). Dentro do tempo, ou no carrinho de valor único, devolve direto com um toque. O **Desfazer** do aviso põe o carrinho de volta na lista e desfaz o que foi cobrado. **1.02:** o carrinho registrado com "Paga na devolução" também abre o pagamento ao tocar em Devolveu, com o valor que ficou a pagar. **1.03:** a tela da devolução segue a mesma ordem das outras: Detalhes, a tabela com o carrinho (quando saiu, quanto ficou fora, quanto tempo foi comprado) e o **Tempo a mais**, o Total a receber e as formas de pagamento.
- Quem leva só o carrinho **não entra no espaço**: aparece na lista só a linha do carrinho. Se a criança também está na recreação, as duas linhas ficam juntas, na moldura da família.
- Se a venda for desfeita (ou deixar de ser cobrada num cancelamento de entrada), o carrinho sai da lista sozinho.
- Todos os aparelhos veem o carrinho entrar e sair da lista em poucos segundos.
- O que foi vendido antes da 0.89 não entra na lista: vale para as vendas feitas a partir da atualização.

## 6p. Pagamento: Pix, dinheiro, crédito e débito, em até três formas

Depois de escolher o serviço (horas avulsas, pacote, carrinho, produto), o atendimento **passa para a tela de pagamento**. É a mesma folha: embaixo dos itens fica **Adicionar ou trocar serviços**, que volta para a escolha sem perder nada do que estava marcado.

**As telas de pagamento na ordem do sistema anterior (1.03).** As quatro telas de pagamento (a do atendimento, a da saída, o Receber da ficha e a da devolução do carrinho) têm a mesma ordem da tela de fechamento que a equipe já conhecia:

1. **Detalhes**: o cliente (o responsável), o CPF ou RNE, os telefones e quem está atendendo, com a data. Se a criança está no espaço, ao lado do nome aparece **ENTRADA 14:10**.
2. **Itens selecionados**: uma tabela com o item, a criança, a entrada (na saída, também a sapateira) e o valor, e o **Total** embaixo. No celular ficam o item e o valor; o resto desce para uma linha pequena embaixo do item.
3. **Adicionar serviços**: no atendimento, volta para a escolha; na saída, soma o que o cliente leva no próprio pagamento da saída (seção 6r).
4. **Pagamento**: quando há horas na conta, três linhas, **Horas disponíveis**, **Horas necessárias** (ou "Horas desta compra") e **Saldo após confirmação**; depois, as formas de pagamento e o botão que confirma.

**Desconto, só para o gestor (1.04).** Como na tela anterior, o pagamento tem o campo **Desconto**; aqui, só o gestor vê. Operador e supervisor não dão desconto, e o servidor recusa o de quem não é gestor (desde a 1.23 eles veem o campo para **pedir** o desconto ao gestor: seção 6zb).

- Fica fechado, embaixo das formas de pagamento: **Desconto · só o gestor**. Um toque abre: **Por valor · R$** ou **Por percentual · %**, o **valor** e o **motivo** (obrigatório).
- O desconto vira uma linha verde na tabela dos itens ("Desconto (10%) · CLIENTE ANTIGO · − R$ 9,50"), e o total, o valor em cada forma de pagamento e o botão de baixo já mostram o valor com o desconto. Sem o motivo, ou com um valor maior que o total, a tela avisa e não registra.
- Vale no **pagamento do atendimento** (também com "Paga na saída": fica a receber o valor já descontado) e no **pagamento da saída** (sobre o que falta receber: o que ficou para pagar, a recreação avulsa e o tempo além do pacote). Com 100% de desconto não há o que receber: o botão vira **Registrar com desconto total**.
- O desconto é repartido entre os itens em proporção ao valor de cada um e fica guardado em cada venda, com o motivo e quem deu. No dia aparece a linha "Desconto · R$ 9,50 (10%) · Motivo: … · por CAMILA".
- **Onde aparece depois**: em **Hoje na recepção** ("2 descontos do gestor (R$ 39,50)"), no **Histórico do cliente** (em cada compra: "desconto de R$ 8") e no cupom de papel (linha "Desconto").
- **Desfazer**: o Desfazer da venda apaga a venda com o desconto; o Desfazer da saída devolve às vendas o desconto que foi dado nela.
- O desconto da criança PCD e o voucher continuam como eram, e não se misturam com este na conta do dia.

- **O que aparece**: os Detalhes, a tabela dos itens com o **Total a pagar** e, em Pagamento, quatro botões grandes: **Pix**, **Dinheiro**, **Crédito** e **Débito**. Quem já tem horas guardadas, ou leva um pacote, vê também as três linhas das horas (ex.: Horas disponíveis 4h30 · Horas desta compra + 1h · Saldo após confirmação 5h30).
- **Uma forma só** (o mais comum): um toque na forma e um toque em **Recebi R$ 420 no Pix · registrar**. A venda é gravada e, se a caixa "Dar entrada agora" estava marcada, a criança já entra.
- **Dividir em duas ou três formas**: toque nas formas que o cliente vai usar. Aparece uma linha para cada uma: escreva o valor das primeiras, e **a última forma tocada fica com o resto**, para a conta fechar sempre com o total. Exemplo: Pix, Dinheiro e Crédito num total de R$ 420; escreve 200 no Pix e 100 no dinheiro, e o crédito fica com R$ 120.
- Para tirar uma forma, toque nela de novo. A quarta forma não entra: são até três.
- Se os valores passam do total, a tela avisa em vermelho e o botão fica desligado até acertar. Aceita centavos ("100,50").
- **Nada a pagar** (só o voucher): não há tela de pagamento, o botão registra direto.
- **O que fica anotado**: uma linha em **Hoje na recepção** ("Pagamento · R$ 420 · Pix R$ 200 + Dinheiro R$ 100 + Crédito R$ 120"), a forma em cada compra no **Histórico do cliente**, e o total por forma no alto de **Hoje na recepção** (Pix, Dinheiro, Crédito e Débito das últimas 24 horas).
- **Desfazer** a venda (o botão que aparece logo depois dela) tira também o pagamento.
- **O servidor confere**: o pagamento tem de fechar com o total que ele mesmo calcula pela tabela. Se o valor de um serviço mudou no meio do atendimento, aparece "O pagamento não fecha com o total" e nada é vendido: é fechar e abrir o atendimento de novo.

**Pagar na entrada ou só na saída (1.02; sem os selos desde a 1.06).** Tem cliente que paga na entrada e tem cliente que só paga na saída. A escolha continua na tela de pagamento, e o que ficou para pagar é cobrado na saída ou na devolução. **Na 1.06 os selos PAGO e NÃO PAGO saíram da tela** (da lista, do celular, da ficha e da linha do carrinho): o dono vai decidir depois como isso aparece. O que ficou:

- **Na tela de pagamento do atendimento**, em Pagamento, a escolha fica sempre à vista (1.03): **Paga agora** (verde) ou **Paga na saída** (vermelho). Em "Paga agora" aparecem as formas de pagamento. Em "Paga na saída" a tela diz "R$ 80 a receber na saída" e o botão de baixo vira **Paga na saída · registrar e dar entrada**: a venda e a entrada são registradas sem pagamento, e a linha do dia diz "A receber na saída · R$ 80". A escolha só existe quando há uma hora certa para receber depois: a criança entra agora (ou já está no espaço), ou a venda tem um carrinho que sai da loja e volta (aí a opção diz **Paga na devolução**). Venda de produto ou de pacote para quem não vai entrar é paga na hora.
- **Na tela inicial** não há mais selo: a coluna Pagamento virou **Unidade** (seção 6v).
- **Na ficha**, quem ficou de pagar tem uma linha só: "A receber · R$ 80", com o botão **Receber** (com a recreação avulsa da visita junto, "A receber · R$ 30 + recreação R$ 160" e **Receber R$ 190**; para quem tem pacote e ele acabou, "Além do pacote · R$ 80 a receber"). Só a recreação avulsa correndo não gera essa linha: ela é acertada na saída. Quem está em dia não tem linha nem selo. O Receber abre as quatro formas de pagamento e recebe na hora, sem esperar a saída; o aviso tem Desfazer.
- **Na saída**, a tabela do Pagamento da saída lista cada item que ficou para pagar ("ficou para a saída") junto com a recreação avulsa (ou o tempo além do pacote), se houver, e o **Total a receber**. Sem a forma de pagamento a saída não é dada. O Desfazer da saída devolve também o que foi recebido nela.
- **Na devolução do carrinho** que ficou para pagar depois, o toque em Devolveu abre o Pagamento da devolução com o item "ficou para a devolução", R$ 15 (e o tempo a mais, se passou).
- **No cupom** da entrada sai "A pagar na saída" e "A RECEBER NA SAÍDA"; no cupom da saída, "O que ficou para pagar na saída", com a forma em que foi recebido.
- **No Histórico do cliente**, a compra aparece com **A RECEBER** enquanto não for recebida, e não entra em "Pagou ao todo".
- **Cancelar a entrada** de quem não pagou não tem nada a devolver.
- Quem entrou num dia e só saiu no outro (saída esquecida) continua com a conta aberta: o que ficou a pagar é cobrado na saída, mesmo depois da meia-noite.

**Na saída**, o toque em Saída já abre o **Pagamento da saída** (seção 6r): a visita é paga com as horas do cliente e, quando há valor a receber (a recreação avulsa, o tempo além do pacote ou o que ficou para a saída), com as mesmas quatro formas, em **Forma de pagamento**. Sem escolher a forma, a saída não é dada (o botão diz "Escolha a forma de pagamento" e a tela pergunta "Como recebeu R$ 80?"). Também dá para dividir. A linha do dia fica "… recreação avulsa: R$ 80 · recebido: Dinheiro".

**Depois de registrar**, a tela abre o **cupom** para imprimir e o responsável assinar (seção 6s).

**Cancelar a entrada de quem já pagou**: o aviso e a linha do dia dizem o que devolver e por qual forma ("devolver ao cliente: Crédito R$ 80").

**Reabrir a visita** (seção 6m): o que já foi recebido na primeira saída não volta a aparecer como "a receber"; na segunda saída a tela cobra só o que é novo.

O que ainda não tem forma anotada aparece numa frase em Hoje na recepção: é a recreação de quem ainda está no espaço (será recebida na saída) ou uma saída lida pelo iDFace. As vendas feitas antes da 0.90 não têm forma de pagamento.

## 6q. Observação: o OBS (só a equipe vê)

A observação do cliente (alergia, quem pode buscar, o que a equipe precisar lembrar) **não fica mais escrita na tela**, porque o responsável pode estar olhando. No lugar dela aparece um **OBS**:

- **OBS vermelho e aceso**: há observação. **Um toque mostra o texto; outro esconde.**
- **OBS apagado** (cinza): não há observação. Um toque abre o campo para escrever.

Onde o OBS aparece:

- **na tela inicial**, ao lado do nome da criança (só quando há observação): o toque mostra o texto no aviso do pé da tela, por alguns segundos;
- **no atendimento (a venda)** e **na comanda**, logo abaixo do nome: o toque abre o texto ali mesmo, com **Mudar**, **Esconder** e, se já houve mudança, **Ver a anterior**;
- **no histórico do cliente**, em cada criança.

**Dá para escrever ou mudar a observação em três lugares**: no cadastro (campo Restrições e observações), no atendimento e na comanda (toque no OBS → escrever → **Guardar**). Os atalhos (Alergia, Pode pintura, Não mexer no cabelo…) funcionam nos três. Qualquer pessoa da equipe pode anotar.

**A observação não some:**

- fica guardada no cadastro da criança e aparece (como OBS aceso) em todo atendimento dela, hoje e nas próximas visitas;
- quando alguém muda ou apaga, **a observação anterior continua guardada**: em **Ver a anterior** dá para ler e, com um toque em **Voltar para esta**, recuperar;
- o OBS aberto diz **quem anotou e quando**; a mudança vira uma linha em **Hoje na recepção** ("Observação alterada · por JOÃO"), sem repetir o texto.

O texto da observação não aparece em nenhuma tela sem que alguém toque no OBS, nem na dica que surge ao parar o mouse.

## 6r. Pagamento da saída, e as horas que não expiram

**O toque em Saída abre direto o Pagamento da saída**, para ninguém esquecer de receber. A tela diz sempre **como aquela visita é paga**:

- **Detalhes**: o cliente, com **ENTRADA 14:02** ao lado do nome, o CPF, os telefones e quem está atendendo;
- **Itens selecionados**: a linha da visita (RECREAÇÃO, com a criança, a sapateira, a hora da entrada, quanto ficou e quanto usa das horas do cliente), uma linha para cada coisa que ficou para pagar ("ficou para a saída") e, para quem tem pacote e ele acabou, a linha **Além do pacote · 0h30**. Na recreação avulsa (1.15, seção 6g) a visita é uma linha só, já com o valor: **RECREAÇÃO avulsa · 1h30**. Embaixo, o **Total a receber**;
- **Adicionar serviços** (1.03): o cliente quer levar um pacote, ou um produto, na saída. O atendimento abre com a lista de pacotes e o botão vira **Somar na saída · R$ 420**: o que foi escolhido entra na tabela da saída, que abre de novo sozinha, e **tudo é recebido num pagamento só**, com um cupom só. As horas do pacote já contam: a recreação que estava a receber é desfeita e a visita sai do saldo novo;
- **Pagamento**: as três linhas das horas, como na tela anterior (só para quem tem horas: na recreação avulsa elas não aparecem). Ex.: **Horas disponíveis 10h · Horas necessárias 0h30 · Saldo após confirmação 9h30**. Quando há valor a receber, a linha do meio mostra as duas coisas: "0h30 + R$ 80". Logo abaixo ficam o **Tem voucher?** (seção 6h) e a **Forma de pagamento**: Pix, Dinheiro, Crédito e Débito, em até três formas, igual à venda (seção 6p). Para o gestor, embaixo das formas fica o **Desconto** (seção 6p): o valor sai do que a saída recebe, e a linha do meio das horas já mostra o valor com o desconto.

O botão de baixo diz o que vai acontecer:

- **Usar 1h das horas · dar saída**: a visita é paga só com as horas do cliente. Um toque e a saída está dada.
- **Escolha a forma de pagamento**: há valor a receber e a forma ainda não foi escolhida. A saída não é dada sem ela.
- **Recebi R$ 80 no Pix · dar saída**: forma escolhida; o toque registra o pagamento e dá a saída. Dividindo em mais de uma forma, o botão pede o valor que falta ("Quanto no Pix?") e, com a conta fechada, vira **Recebi R$ 80 · dar saída**.

A tela acompanha o relógio: se a tolerância estourar com ela aberta, a conta e as formas de pagamento mudam na hora (e o servidor confere o total antes de dar a saída, seção 6g). **Pacote na saída (1.00, mudou na 1.03):** é o **Adicionar serviços** da lista acima; não há mais um pagamento à parte para o pacote. O mesmo vale para qualquer tempo comprado com a criança no espaço: o que o cliente comprou cobre a visita, e só fica a receber o que ainda faltar. A folha da saída não corrige mais a hora. **Quem ficou de pagar na saída (1.02):** a tabela lista o que ainda não foi pago, soma com a recreação (se houver) e só dá a saída com a forma de pagamento. O cupom da saída traz cada item pelo nome (1.03).

**Saída em conjunto (1.07): o responsável com mais de uma criança no espaço.** O toque em **Saída**, em qualquer uma delas, abre **uma conta só**, como o fechamento do sistema anterior:

- cada criança tem a linha dela (a visita, com a sapateira, a hora da entrada e quanto usa das horas) e, embaixo, o que ficou para pagar e o tempo além do pacote dela, com o nome ao lado (na recreação avulsa, a linha da criança já traz o valor). O **Total a receber** é um só, e as três linhas das horas somam as das crianças;
- em cada linha de criança há o **Tirar**. A criança que vai **pagar à parte** (é de outro pai e veio com este responsável, ou não entra na conta dele) ou que **vai sair depois** fica fora desta conta e **continua no espaço**. Ela aparece em "Fora desta conta", e um toque no nome põe de volta. Depois, a Saída dela abre a conta dela;
- o botão diz quem sai: **Usar 2h das horas · dar saída de SOFIA e HELENA**, ou **Recebi R$ 160 no Pix · dar saída de SOFIA e HELENA**;
- **um pagamento só** (em até três formas), **um desconto** do gestor para a conta toda e **um cupom só**, com as crianças que saíram, o pagamento e uma linha de assinatura. O botão **Desfazer** também é um só, e devolve todas;
- o voucher é de cada criança ("Tem voucher para SOFIA?"), e o **Adicionar serviços** soma na mesma conta;
- quem não tem irmão no espaço continua com a tela de sempre. Quem está em "Falta finalizar" não entra na conta.

No servidor cada criança continua com a saída dela: a tela reparte o pagamento por criança (na ordem das formas) e o desconto (em proporção ao que cada uma tem a receber). As horas continuam sendo de cada criança: cada uma usa as dela.

**Descontar do pacote ou pagar avulso (1.11).** O cliente tem horas guardadas, mas hoje quer pagar a visita e deixar o pacote como está. No Pagamento da saída, logo abaixo do título **Pagamento**, ficam as duas posições:

- **Descontar do pacote** (como a tela abre, sempre): a visita sai das horas do cliente, como antes;
- **Pagar avulso**: a visita **não desconta do pacote**. O tempo que sairia das horas guardadas vira a linha **RECREAÇÃO avulsa · 1h · não desconta do pacote**, pelo valor da tabela (o da recreação a cada período; a criança PCD com o desconto dela), entra no **Total a receber** e é recebido ali mesmo, em Pix, dinheiro, crédito ou débito (em até três formas). As três linhas das horas mostram a diferença: "Horas necessárias 0h + R$ 160" e o **Saldo após confirmação** igual ao que o cliente tinha.

Regras da conta:

- a escolha só aparece quando a visita usaria horas guardadas. Quem só tem o tempo comprado hoje (a recreação avulsa paga na entrada) não vê a escolha: esse tempo já foi pago e não é cobrado de novo. Se o cliente com pacote comprou meia hora na entrada e ficou uma hora, o avulso cobra só a meia hora que sairia do pacote;
- o **tempo além do pacote** continua valendo e soma na mesma conta; o **desconto do gestor** vale sobre o total;
- na **saída em conjunto**, a escolha vale para a conta: todas as crianças que usariam o pacote pagam avulso. Para uma só pagar avulso, use o **Tirar** e dê a saída dela à parte;
- o **cupom da saída** leva a linha "RECREAÇÃO avulsa · 1h", o total pago com a forma e o **número da venda**; o saldo de horas impresso é o do pacote, inteiro;
- a venda fica no histórico do cliente e no dia como "avulso na saída: não descontou do pacote", e entra no caixa na forma em que foi recebida;
- o botão **Desfazer** da saída tira a venda avulsa e o pagamento dela, e devolve a criança ao espaço. Ao abrir a saída de novo, a tela volta em "Descontar do pacote";
- ao tocar em **Adicionar serviços** e voltar, a escolha continua como estava.

No servidor: a ação `saida` aceita `avulso` e devolve a venda feita; a saída avulsa não desfaz a cobrança além do pacote (o tempo avulso não cobre o que já estava cobrado).

**As horas compradas não expiram, nunca.** Não existe prazo de validade no sistema: um pacote comprado hoje vale daqui a dez anos, inteiro. O saldo só diminui quando a criança usa (a visita) ou quando uma venda é desfeita ou cancelada.

- O Pagamento da saída, a comanda ("As horas não expiram: o saldo fica guardado até ser usado") e o alto do Banco de horas dizem isso, para a equipe responder ao cliente sem dúvida.
- **Remover um cadastro que tem horas guardadas** esconderia essas horas. Por isso: o **Supervisor não remove** cadastro com horas (a tela avisa "Só o gestor remove um cadastro com horas"); o **Gestor** vê o aviso com o saldo e precisa tocar em **Remover mesmo assim**. A remoção vira uma linha em Hoje na recepção ("Cadastro removido com 4h30 guardadas · por CAMILA").
- Mesmo removido, **nada é apagado do banco de dados**: o cadastro fica inativo, com as horas, as vendas, os pagamentos e as visitas. Ainda não há um botão para trazer um cadastro removido de volta: se precisar, peça ao suporte.
- Cadastro sem horas guardadas continua sendo removido como antes (Gestor ou Supervisor, um toque).
- Para as horas valerem por muitos anos, o que precisa durar é o banco de dados: faça de tempos em tempos a cópia da pasta `~/playspace-dados/` (seção 1).

## 6s. Cupom impresso (Bematech MP-4200 TH)

O cupom da loja é o papel da impressora térmica do balcão, que o responsável assina. Sai com a **logo do Play Space** e **sempre em duas vias**, uma depois da outra, cada uma cortada sozinha.

**Desde a 1.09 o cupom é curto.** A logo fica pequena, ao lado do nome da loja; a data vai na faixa da via; um tracejado fino separa as partes (no lugar das linhas em branco); e cada cupom leva só o que interessa a ele. Uma recreação simples, que gastava 185 mm de papel na via da loja e 145 mm na do cliente, gasta 102 mm e 76 mm. O cupom do carrinho, que gastava 180 mm e 141 mm, gasta 75 mm e 53 mm.

**Desde a 1.27 o cupom tem mais respiro** (seção 6zf): a logo voltou para o meio, grande, e as partes ganharam espaço entre elas. O que vai escrito em cada via continua o mesmo.

**VIA DA LOJA** (sai primeiro; é a que o responsável assina e fica com a loja):

- a logo, o **nome da loja**, a **unidade** e o telefone da loja; a faixa "VIA DA LOJA" com a **data e a hora**;
- o **responsável**, o **CPF** (ou RNE) e os **telefones** dele;
- **cada criança** dele que está no espaço (irmãos saem no mesmo cupom): o nome e a idade, o **número do cadastro** e a **sapateira**, a hora da **entrada** com o tempo comprado e até que horas ele vai (ou as horas do cliente, para quem tem pacote) e o **valor a cada 30 minutos**;
- **o pagamento, como um comprovante** (1.10): a tabela **Descrição / Qtd / Valor**, o subtotal e o desconto (só quando há desconto) e o **total já com a forma de pagamento** ("Total pago no Pix"; se dividiu, o total e uma linha para cada forma);
- uma linha pequena com o **número da venda** e **quem atendeu**;
- a **linha da assinatura**, com o nome e o CPF do responsável embaixo, quando há o que assinar (a entrada da criança, o carrinho que sai, a saída, a devolução);
- o **aviso** do pé ("Somente o responsável que assinar a entrada da criança poderá assinar sua saída"), seguido da **tolerância que o cliente lê: 5 minutos** (1.00). A conta do sistema continua com a tolerância da regra das horas (9 min): a diferença é a folga da loja para os dias de fila. Muda em **Ajustes → Regra das horas → No cupom, o cliente lê tolerância de** (ou "Não mostrar"). O aviso só sai quando há criança entrando.

**VIA DO CLIENTE** (a que o responsável leva): o mesmo cupom, mas **do cliente só vai o nome do responsável**. Não leva CPF, telefone, número do cadastro, idade, **sapateira** (1.09) nem assinatura: se o papel for perdido, ninguém fica com os dados do cliente. Nenhuma das duas vias leva a observação da criança (o OBS é só da equipe, seção 6q).

**O cupom do carrinho (1.09).** Quem leva só o carrinho (fusquinha, carrinho de bebê) recebe um cupom só do carrinho: o responsável, o carrinho na tabela com o valor e, embaixo dele, **a hora em que saiu**, e o total pago. **1.20:** o fusquinha não tem valor na saída: o cupom dele traz a hora em que saiu e "R$ 15,00 a cada 30 min, na devolução", sem tabela e sem total; na tela e na lista de **Reimprimir cupom** ele chama **Cupom do carrinho**. Não tem criança, número do cadastro, sapateira (mesmo que a criança do cadastro tenha uma marcada) nem nada da recreação. Com recreação e carrinho na mesma venda, o cupom traz a criança e os dois itens, com o total.

**O pacote e o comprovante de pagamento (1.10).** O pacote comprado sai na tabela com o **nome dele** e o valor; embaixo, as horas que ele dá ("2h de recreação"). Quem compra e **entra na hora** tem as horas do cliente no bloco da criança ("Entrada 16:05 · horas do cliente: 2h"). Quem compra **para usar depois** (ou leva só um produto) recebe só o **COMPROVANTE DE PAGAMENTO**, no jeito do comprovante do sistema anterior, mais enxuto: o título, a tabela, as horas guardadas embaixo do pacote ("Para EVA · horas guardadas: 2h"), o total pago com a forma, o número da venda e quem atendeu. Sem o bloco da criança, sem o número do cadastro e **sem a linha da assinatura** (não há o que assinar). Sai em duas vias; a do cliente, como sempre, sem CPF e sem telefone.

**O comprovante da festa (1.12 e 1.13).** As vendas da Festa (seção 6w) saem como **COMPROVANTE DE PAGAMENTO**, nas duas vias:

- a **festa nova**: a linha **FESTA 20 CRIANÇAS** e, embaixo, o tipo ("Festa de final de semana"), a data com o dia da semana e o horário ("Sábado, 21/11/2026 · das 10h30 às 13h30"), a duração ("3 horas · o espaço não fecha") e a cortesia dos adultos;
- o **upgrade** (1.13): a linha **UPGRADE DE FESTA** com o valor da diferença e, embaixo, "De 10 para 15 crianças", o tipo da festa e a data;
- o **adicional** (1.13): a linha **ADICIONAL DE FESTA** com a quantidade de crianças e, embaixo, "R$ 190,00 por criança";
- o total com a forma de pagamento, o número da venda e quem atendeu.

**A via da loja tem a linha da assinatura** (o responsável assina que ficou ciente das condições); a do cliente não leva CPF nem telefone. O comprovante não traz o bloco da criança, mesmo que ela esteja no espaço. No papel de 80 mm, uma festa com adicional gasta cerca de 100 mm na via da loja e 78 mm na do cliente; um upgrade, 84 mm e 62 mm; só o adicional, 80 mm e 58 mm.

**Na tela e no papel**: na tela, o cupom aparece com cara de cupom (papel amarelinho, a logo colorida, a ponta serrilhada), com as duas vias lado a lado. No papel ele sai **preto no branco**, com a logo em preto: a impressora térmica só imprime preto.

**Quando sai:**

- **cupom de entrada**: depois de cada atendimento registrado (a venda, com ou sem entrada) e depois de cada **Entrada** pelo botão (a criança que já tinha horas);
- **cupom da saída**: depois de **toda saída** (1.06: com ou sem pagamento; quem usa as horas do pacote também assina a saída). Traz "SAÍDA" e o nome da criança, a hora da entrada e da saída, quanto ficou, o tempo contado, o saldo de horas e, se houve, o que foi recebido e a forma. Em duas vias, com a linha da assinatura na via da loja;
- **cupom da devolução** (1.06): depois de **toda devolução** do que saiu da loja (carrinho de bebê, fusquinha), com ou sem valor a receber. Traz "DEVOLUÇÃO" e o item, a hora em que saiu e em que voltou, quanto ficou fora e, no fusquinha (1.20), a linha do tempo cobrado ("CARRINHO FUSQUINHA · 1h · R$ 30,00", com "2 × 30 min · R$ 15,00 cada" embaixo) e a forma de pagamento (1.09: sem a criança e sem o número do cadastro). Em duas vias, com a linha da assinatura na via da loja;
- **de novo, a qualquer hora** (1.14): na ficha de qualquer cliente, o botão **Reimprimir cupom** (ver abaixo).

**Reimprimir o cupom (1.14).** O cliente perdeu o cupom, ou a impressora travou: a equipe reimprime pela ficha do cliente.

- Um toque no cliente (na lista, na busca ou no Banco de horas) abre a ficha; nela, o botão **Reimprimir cupom**. Ele aparece para todo cliente, esteja a criança no espaço ou não.
- Abre a lista **dos últimos cupons do cliente**, do mais novo para o mais velho, com o dia, a hora, de quem é e o valor: "Cupom da saída · hoje, 18:24 · ALICE", "Cupom de entrada · hoje, 17:50 · ALICE · R$ 80 no Pix", "Comprovante da festa", "Comprovante de pagamento", "Cupom da devolução". Os cupons dos irmãos (mesmo responsável) vêm juntos.
- Um toque no cupom mostra as duas vias **iguais às que saíram** (a mesma hora, quem atendeu, os mesmos valores), com a linha **"Reimpressão · dia e hora"** no pé. **Imprimir as duas vias** manda de novo para a impressora; **Imprimir só a via do cliente** serve para quando o cliente só perdeu a via dele.
- **O que fica guardado:** todo cupom que o sistema gera (entrada, saída, devolução, comprovante), mesmo no aparelho que está em "Não imprimir". Fica guardado no servidor por **60 dias**, e qualquer aparelho da loja reimprime. Vale a partir da 1.14: o que foi impresso antes dela não está guardado.
- Para quem **já estava no espaço** quando a 1.14 chegou, a lista traz o "Cupom de entrada · como está agora", montado na hora (era o que o antigo botão Cupom fazia).
- No servidor: banco na versão 27 (tabela `papeis`; cada cupom ocupa menos de 1 KB). **Limpar os cadastros** apaga também os cupons guardados.

**O cupom sai sempre em pé (1.14).** Desde a 1.09 os cupons ficaram curtos, e a via que tinha menos de 80 mm de altura ia para a impressora como uma página "deitada" (mais larga do que alta): é isso que fazia o cupom **sair de lado**. Agora a página de impressão nunca tem menos de 82 mm de altura, para ficar sempre em pé. Na prática: as vias compridas não mudam; as curtas (a via do cliente, o cupom do carrinho) ganham alguns milímetros de papel em branco no fim.

**O que cada aparelho faz** fica guardado no próprio aparelho (não muda os outros):

- **Mostrar o cupom** (como vem): depois do atendimento a tela abre o cupom com as duas vias, e um toque em **Imprimir as duas vias** manda para a impressora;
- **Imprimir sozinho**: as duas vias vão direto para a impressora, sem abrir a tela. É o modo do computador do balcão;
- **Não imprimir**: para o celular e o tablet, que não têm a impressora. O cupom não aparece ali (nem o da saída, nem o da devolução): a saída que precisa da assinatura é dada no computador do balcão.

A escolha fica na própria folha do cupom, na linha "Neste aparelho: … · mudar", e em **Ajustes → Cupom impresso**.

**O que vai escrito** (só o Gestor muda): **Ajustes → Cupom impresso** → nome da loja, telefone e o aviso do pé. Desde a 1.06, embaixo do nome da loja sai a **unidade** (a da visita; seção 6v). No mesmo lugar, **Imprimir um cupom de teste** (saem as duas vias, com dados de exemplo).

**Imprimir direto, sem a janela de escolher a impressora (1.09; com instalador na 1.18).** Nenhum site consegue pular a janela de impressão do navegador: quem pula é o próprio navegador, quando é aberto com a impressão direta. O sistema entrega um **instalador** que deixa isso pronto: ele cria o ícone **Play Space** (com a logo) na área de trabalho, e é por esse ícone que a equipe abre o sistema. Aberto por ele, o sistema fica com cara de programa (uma janela só dele, sem abas nem barra de endereço) e o toque em **Imprimir** já manda o cupom para a impressora. No computador do balcão, uma vez:

1. A Bematech MP-4200 TH precisa estar instalada no Windows como impressora (o programa dela, do fabricante), com o papel de 80 mm. Se o sistema antigo já imprimia nesse computador, ela já está.
2. Deixe a Bematech como **impressora padrão** do Windows (Configurações → Bluetooth e dispositivos → Impressoras e scanners) e desligue **"Deixar o Windows gerenciar a minha impressora padrão"**, para ela não trocar sozinha.
3. Entre no sistema como Gestor, vá em **Ajustes → Cupom impresso** e toque em **Baixar o instalador (Windows)**. Vem o arquivo **Instalar Play Space (imprime direto).bat**. Se o navegador perguntar, escolha manter o arquivo.
4. Dê **dois cliques no arquivo baixado** (na primeira vez o Windows pode pedir para confirmar: "Mais informações" → "Executar assim mesmo"). Uma janela preta aparece por um instante. Ele cria o ícone **Play Space** na área de trabalho e abre o sistema numa **janela só do sistema**, com um perfil só dele: na primeira vez, entre com o usuário e escolha a unidade do aparelho.
5. Em Ajustes → Cupom impresso, toque em **Imprimir um cupom de teste**: as duas vias têm que sair sem perguntar nada. A mesma tela passa a dizer "Este computador abre o sistema pelo ícone da impressão direta".
6. Dali em diante, abra o sistema **sempre pelo ícone Play Space**. O arquivo baixado pode ser apagado (rodar de novo só recria o ícone).

Daí em diante, **Imprimir as duas vias** manda direto para a impressora. Para nem precisar desse toque, escolha **Imprimir sozinho** neste aparelho: o cupom sai sozinho no fim de cada atendimento.

**Se o ícone não aparecer** na área de trabalho (o Windows ou o antivírus não deixou criar), nada se perde: o sistema abre do mesmo jeito, e o próprio arquivo baixado serve de atalho, como era até a 1.17 (guarde-o na área de trabalho e abra o sistema por ele). Se o ícone aparecer com o desenho do Chrome no lugar da logo, a logo não pôde ser baixada naquela hora: rode o instalador de novo. O instalador foi conferido linha a linha, mas só o computador do balcão diz se o Windows dali deixa: se o ícone não aparecer ou o cupom não sair direto, mande uma foto da tela que eu ajusto.

**O caminho fica à vista (1.11).** Enquanto o computador não abre o sistema pelo atalho, embaixo do botão **Imprimir as duas vias** aparece a linha **"A janela de impressão aparece? Veja como imprimir direto"**: um toque leva para Ajustes → Cupom impresso, onde está o botão **Baixar o instalador**. A linha aparece para o Gestor e o Supervisor, e some no computador que já abre pelo ícone. Lembrete: pelo Chrome comum (ou pela prévia) a janela de impressão **sempre** aparece, uma vez para cada via; só a janela aberta pelo ícone Play Space imprime sem perguntar.

**O que o instalador faz** (e só isto): guarda a logo em `%LOCALAPPDATA%\PlaySpace\playspace.ico` (baixada do próprio site da loja, pelo `curl` do Windows), cria o atalho `Play Space.lnk` na área de trabalho (pelo PowerShell do Windows) e abre o sistema. O ícone abre o Chrome (ou o Edge, se não houver Chrome) com a opção `--kiosk-printing`, o endereço do sistema e um perfil separado (`%LOCALAPPDATA%\PlaySpace\Navegador`), para a impressão direta valer mesmo com outro Chrome aberto no computador. Não instala programa nenhum e não mexe no Chrome do dia a dia. Para desfazer, apague o ícone e a pasta `%LOCALAPPDATA%\PlaySpace`. Sem o ícone o sistema funciona igual, mas a janela de impressão abre uma vez para cada via (é só confirmar as duas).

**No Mac (1.18).** Não há instalador. Em Ajustes → Cupom impresso, o bloco **Este computador é um Mac** (só aparece no Mac) tem o botão **Copiar o comando do Mac**: abra o Terminal (Command + espaço, escreva Terminal), cole e aperte Enter. O sistema abre no Chrome, numa janela só dele, com a impressão direta na impressora padrão do Mac, e o comando deixa na Mesa o atalho **Play Space.command**: dali em diante, dois cliques nele abrem o sistema do mesmo jeito. Na primeira vez o Mac pode perguntar se o Terminal pode usar a pasta Mesa: aceite.

Se o cupom sair cortado no meio, com muito papel em branco no fim, ou se as duas vias saírem grudadas (sem corte entre elas), o acerto é nas preferências da impressora no Windows (tamanho do papel de 80 mm e corte no fim do documento). Mande uma foto do cupom de teste que eu ajusto a largura, o tamanho da letra e o da logo.

**Este cupom não é nota fiscal.** É o comprovante de entrada que o responsável assina (não tem CNPJ, nem chave, nem imposto). O acompanhamento de nota fiscal que existia na 0.93 (marcar "emitido" a cada pagamento) fica guardado no sistema, sem botão para ligar; se a loja passar a emitir nota fiscal pelo sistema, ele volta.

## 6t. Limpar os cadastros (começar do zero)

Para quando os testes acabam e a loja vai começar de verdade. Fica em **Ajustes → Limpar os cadastros**, e **só o Gestor** vê e faz.

**O que sai:** todos os cadastros (crianças e responsáveis, inclusive os que já tinham sido removidos, com as fotos), as horas compradas, as vendas e os pagamentos, as entradas e saídas, as entradas canceladas e o movimento do dia.

**O que fica:** a equipe e as senhas, a regra das horas, os serviços e preços, os pacotes, os produtos (o que tinha sido vendido volta para o estoque, porque a venda deixou de existir), a agenda, as sapateiras e os outros ajustes. Os números de cadastro recomeçam do 1.

**Como é:**

1. A folha mostra **quanto há para apagar** (cadastros, fotos, vendas e visitas) e avisa se há criança no espaço naquela hora.
2. O Gestor escreve **a própria senha** e toca em **Apagar todos os cadastros**. Com a senha errada, nada é apagado.
3. Antes de apagar, o servidor guarda uma **cópia de segurança do banco inteiro** (na pasta de dados, em `copias`, trancada como o banco; ficam as 3 últimas, mais a de que uma limpeza ou uma importação ainda depende para o Desfazer).
4. As outras telas abertas se atualizam sozinhas e ficam vazias. No dia fica a linha "Todos os cadastros foram apagados para começar do zero… por FULANO".

**Desfazer:** depois de apagar aparece, por alguns segundos, o botão **Desfazer**, e o cartão em Ajustes mostra a última limpeza com **Desfazer a limpeza**. Vale **enquanto não houver cadastro novo**: depois do primeiro cadastro (ou do teste do rodapé) não dá mais, para não misturar os dois. Se o sistema for atualizado para uma versão que mude o banco, a cópia antiga também deixa de servir para o Desfazer. A limpeza leva junto os cadastros que vieram de uma importação (seção 6u) e o registro dela; o Desfazer da limpeza traz os dois de volta.

**Na atualização para a 0.98:** a loja pediu para limpar os cadastros feitos nos testes. Por isso, na primeira vez que o Gestor abre o sistema depois de atualizar, a folha **Limpar os cadastros** aparece sozinha. **Nada é apagado sem ele confirmar com a senha.** "Agora não" fecha a folha e a oferta não aparece mais (a limpeza continua em Ajustes). Atendente e Supervisor não veem nada disso.

As cópias de segurança guardam os dados que foram apagados. Para sumir com elas de vez, apague os arquivos `copia-….sqlite` da pasta `playspace-dados/copias` (ao lado do `public_html`), pelo Gerenciador de arquivos do cPanel.

## 6u. Importar clientes e horas do sistema anterior

Para trazer de uma vez quem já era cliente e as horas que cada criança ainda tem. Fica em **Ajustes → Importar clientes e horas**, e **só o Gestor** vê e faz.

**A planilha:** uma linha por criança, com o nome dela. O resto entra se houver: responsável, CPF (ou RNE), telefone, outro telefone, observações e as horas. A primeira linha pode ser a dos títulos das colunas: o sistema reconhece "Criança", "Responsável", "CPF", "Telefone" ou "Celular", "Saldo", "Horas compradas", "Horas usadas", "Obs" e parecidos, e pula o cabeçalho de relatório que vier antes. Na folha há **Baixar um modelo de planilha**.

**Como entra:**

1. **Colar:** abra a planilha no Excel, selecione tudo (Ctrl+A), copie (Ctrl+C) e cole (Ctrl+V) no quadro da folha. Serve para qualquer planilha, inclusive o Excel antigo (.xls).
2. **Ou escolher o arquivo:** Excel (.xlsx), CSV (com ponto e vírgula ou vírgula) ou texto. PDF não serve: precisa ser a planilha.

**Conferir antes de importar:** a folha mostra quantos **cadastros novos** entram, o total de **horas**, quantos **já estão cadastrados** e quantas linhas ficam de fora (sem o nome da criança); os avisos (CPF que não confere, sem telefone, horas que não deu para ler, saldo negativo) e **como ficam os cinco primeiros**. A linha **Colunas** diz qual coluna virou o quê; **Conferir** abre para trocar e para dizer se os números das horas estão em **horas ou minutos**. Se faltar a coluna da criança, ou se os saldos parecerem estar em minutos, essa parte abre sozinha.

**As horas:** valem "5", "5,5", "5:30", "5h30" e "90 min". Se a planilha tem o **saldo**, é ele que vale; se tem **compradas e usadas**, o saldo é a diferença. Elas entram como um **pacote de valor zero** chamado PACOTE DO SISTEMA ANTERIOR: aparece no histórico do cliente e na última compra do Banco de horas, vale como pacote na entrada, **não expira** (seção 6r) e **não conta como venda do dia** nem gera cupom. Saldo negativo entra como zero. Mais de mil horas numa linha é tratado como coluna errada: a criança entra sem horas e a folha avisa.

**Quem já está cadastrado:** é a mesma criança (o mesmo nome) do mesmo responsável (o mesmo CPF; sem CPF, o mesmo telefone; sem os dois, o mesmo nome do responsável). O **cadastro não muda**. Se a planilha traz saldo para ela, **só as horas entram, e uma vez só**: quem já recebeu horas de uma importação não recebe de novo, então importar a mesma planilha duas vezes não dobra nada. Na folha dá para escolher **não mexer**.

**Repetidas na planilha** (a mesma criança em duas linhas): fica a primeira, ou a folha **soma as horas**, à escolha.

**O que acontece ao importar:**

- o servidor guarda uma **cópia de segurança** do banco antes da primeira linha (pasta `copias`, como na limpeza da seção 6t);
- as linhas vão em lotes de 400; uma planilha pode ter até 10 mil linhas. Se a internet cair no meio, o botão vira **Continuar a importação** e segue de onde parou, sem repetir ninguém;
- o CPF que o Excel deixou sem os zeros da frente volta inteiro; o telefone com DDD fica no formato da tela; os nomes ficam em maiúsculas (seção 6n);
- no dia fica **uma linha só**: "Importação do sistema anterior: N cadastros… por FULANO";
- o cadastro importado **não aparece em Falta finalizar**. Sem horas, ele entra como qualquer cadastro sem tempo comprado (a primeira venda libera). Sem CPF ou sem telefone ele entra assim mesmo, e o Gestor completa depois em **Ajustes → Cadastros**, onde quem veio pela planilha aparece marcado com "veio na importação".

**Desfazer a importação** (no cartão de Ajustes; vale para a **última** importação): saem os cadastros que vieram nela e **ainda não tiveram movimento** (venda, entrada, visita ou foto), com as horas que vieram junto; e as horas dadas a quem já estava cadastrado saem do saldo, se ainda estão inteiras e a criança está fora do espaço. O que já teve movimento fica. A folha mostra a conta (quantos saem, quantos ficam) antes de confirmar.

**Com muitos cadastros (1.01):** a lista do **Banco de horas** desenha os primeiros 150 clientes e pede a busca para os outros (a busca por nome, telefone ou CPF continua achando todos). O servidor passa a mandar a lista de cadastros **comprimida**: com 3 mil cadastros são uns 140 KB, em vez de 1,6 MB, a cada atualização da tela. A tela confere sozinha, ao entrar, se o servidor e o aparelho se entendem assim; se não se entenderem, tudo continua como era.

## 6v. Unidades (1.06)

A Play Space tem mais de uma unidade. O sistema já vem com **ANÁLIA FRANCO** e **MORUMBI**, e o Gestor cadastra as outras quando quiser.

- **Qual é a unidade deste aparelho:** na tela inicial, ao lado do título "No espaço agora", fica o botão com o nome da unidade (ex.: **ANÁLIA FRANCO**). Cada aparelho guarda a sua (computador do balcão, tablet, celular). Um toque abre **Unidade deste aparelho**, com as unidades para escolher. Aparelho que ainda não tem unidade mostra **Qual unidade?** em amarelo, até alguém escolher (1.08: sem o aviso ao entrar; o botão já pede).
- **Quem troca:** o Gestor e o Supervisor. O operador só escolhe quando o aparelho ainda não tem unidade nenhuma (para a entrada não ficar sem unidade); depois disso, vê o nome e não troca.
- **O cadastro:** **Ajustes → Unidades** (só o Gestor). **Nova unidade** pede só o nome (fica em maiúsculas; não pode repetir). Um toque numa unidade muda o nome ou remove. Mudou o nome, muda em tudo o que já foi registrado nela. Unidade removida sai das escolhas, mas o que foi registrado nela continua com o nome; o aviso tem Desfazer. Não dá para remover uma unidade com criança no espaço.
- **O que fica marcado com a unidade:** a entrada da criança (e a visita, quando ela sai), cada venda, o que saiu da loja (carrinho, fusquinha) e cada linha de Hoje na recepção. O período que nasce sozinho (recreação avulsa, ou além do pacote) fica com a unidade da visita. A entrada pelo iDFace fica sem unidade (o aparelho da porta não diz em qual está).
- **Na lista** da tela inicial, a coluna **Unidade** mostra onde cada criança está (seção 6f). **No cupom**, a unidade sai embaixo do nome da loja.
- **No servidor:** o banco passa para a versão 25 (tabela `unidades`, e a coluna `unidade_id` em `criancas`, `visitas`, `vendas` e `registros`). O que já existia fica sem unidade (aparece com um traço).
- **O que ainda não é separado por unidade:** todos os aparelhos veem a mesma lista, com a coluna dizendo de qual unidade é cada linha. As sapateiras, a agenda, o estoque dos produtos e o resumo do dia ainda são um só para todas as unidades. Isso entra quando a segunda unidade for começar a usar o mesmo sistema.

## 6w. Festa (1.12 e 1.13)

No alto da tela inicial, o botão vermelho é **Festa**. Tudo da festa é vendido **só por ele**: não aparece no cadastro, nem no atendimento, nem na tabela de pacotes. São três coisas, na mesma folha:

- a **festa nova**, que é **festa de semana** ou **festa de final de semana** (a de final de semana vale também para férias, emenda e feriado);
- o **upgrade de festa** (1.13): o cliente já fechou uma festa e quer uma maior. Cobra só a diferença de uma para a outra;
- o **adicional de festa** (1.13): as crianças a mais do que o pacote. R$ 190 por criança.

**O caminho:**

1. **Festa** → a tela pergunta **de qual cliente é**: os três primeiros números do CPF do responsável (ou o nome dele, ou o da criança) já mostram os clientes, com as crianças de cada um. Um toque na criança escolhe. Para quem tem a data de nascimento no cadastro, a linha mostra o aniversário ("aniversário em 09/03"). **Cliente novo: cadastrar** abre o cadastro com o CPF escrito e, ao salvar, a Festa abre para ele.
2. A folha **Festa** abre com a escolha **Festa nova | Upgrade de festa** e, embaixo, a tabela **"Nossos valores"** em botões: uma linha para cada quantidade de crianças (10, 15, 20, 25 e 30) e duas colunas, **Festa de semana** e **Festa de final de semana**.
3. Embaixo da tabela, a linha **Adicional de festa**, com o **+** e o **−**.
4. **Data da festa** (opcional): só os números, as barras entram sozinhas, e o dia da semana aparece ao lado ("sábado"). Se a data cai num sábado ou num domingo, a festa de semana fica travada e a escolha passa para a de final de semana, com a mesma quantidade de crianças. Data que não existe ou que já passou não deixa seguir. Num dia de semana que é feriado, férias ou emenda, a equipe toca na coluna da festa de final de semana.
5. **Pagamento · R$ …** → a tela de pagamento de sempre (Pix, dinheiro, crédito e débito, em até três formas; o desconto é só do Gestor). **A festa é paga na hora**: não existe "paga na saída", mesmo que a criança esteja no espaço. Embaixo das formas a tela faz a conta das parcelas: "No crédito, em até 4x sem juros: 4x de R$ 1.079,75" (do valor que vai no crédito). A parcela é passada na maquininha; o sistema registra "crédito".
6. **Comprovante da festa**: abre com as duas vias, como os outros cupons (seção 6s).

**Festa nova.** Um toque no valor escolhe as duas coisas de uma vez: a quantidade de crianças e o tipo da festa. Outro toque no mesmo valor tira a escolha.

**Upgrade de festa (1.13).** É para quando o pai fechou a festa para 10 crianças e, perto do dia, quer para 15: paga só a diferença.

- Em **Upgrade de festa**, o primeiro toque é na **festa que o cliente já tem** (ela fica verde, com "já tem"). Daí em diante as festas maiores **do mesmo tipo** mostram só a diferença ("+ R$ 450", "+ R$ 900"…) e o resto fica apagado. O segundo toque escolhe a festa nova ("passa para"). A linha de baixo confirma: "Upgrade de 10 para 15 crianças, festa de semana: cobra só a diferença, R$ 450".
- **Se a festa do cliente foi vendida pelo sistema, ela já vem marcada** como a que ele tem (vale a festa vendida no nome de um irmão, e vale o último upgrade), com a data dela. Fica um toque só: o da festa nova. A folha avisa no alto: "No sistema, este cliente já tem a festa de semana para 10 crianças, em 21/11/2026".
- Quem fechou a festa **fora do sistema** (antes dele, ou no contrato de papel) não tem a festa marcada: a folha diz "O sistema não tem a festa deste cliente: confira no contrato a festa que ele já fechou", e a equipe toca nela.
- Para trocar a festa marcada como "já tem", um toque nela desmarca.
- O upgrade é sempre para uma festa maior, do mesmo tipo. Quem já tem a de 30 crianças usa o adicional de festa.
- **O que fica para o dono conferir:** a venda diz de quanto para quanto ("UPGRADE DE FESTA · de 10 para 15 crianças · festa de semana"). Quando a festa de origem não está no sistema, a venda leva "sem festa anterior no sistema"; quando o sistema tem outra festa para o cliente, leva "no sistema: festa de semana de 25 crianças". Essas anotações aparecem no histórico e em Hoje na recepção, não no comprovante do cliente.

**Adicional de festa (1.13).** É para quando o pacote foi de 10 crianças e vieram 13: as 3 a mais entram a R$ 190 cada. O **+** põe uma criança, o **−** tira. Pode ser vendido **sozinho** (no dia da festa), **junto com a festa nova** (o pai já fecha 10 crianças e mais 2) ou **junto com o upgrade**.

**Os valores** (os da tabela da loja, para as unidades Morumbi e Anália Franco):

| Crianças | Festa de semana | Festa de final de semana (e férias, emenda, feriado) |
|---|---|---|
| 10 | R$ 2.549 | R$ 2.849 |
| 15 | R$ 2.999 | R$ 3.299 |
| 20 | R$ 3.449 | R$ 3.749 |
| 25 | R$ 3.899 | R$ 4.199 |
| 30 | R$ 4.349 | R$ 4.649 |

Adicional de festa: R$ 190 por criança. Pela tabela de hoje, cada 5 crianças a mais num upgrade são R$ 450.

**O que a festa inclui** fica na própria folha, numa linha que abre, para a equipe dizer ao cliente: a duração (3 horas; o espaço não fecha para a festa), os horários (festa de semana: durante todo o dia, dentro do horário da loja; festa de final de semana, feriado, emenda e férias: das 10h30 às 13h30), os adultos (pai e mãe como cortesia, mais 4 adultos na hora do parabéns), as atividades, a alimentação, a papelaria, a lembrancinha (cupcake ou slime, para crianças de até 11 anos), o upgrade, o adicional e o pagamento (em até 4x sem juros no crédito; orçamento válido por 5 dias).

**O que fica registrado:** cada coisa vira uma venda, com o pagamento: "FESTA DE FINAL DE SEMANA · 20 crianças · festa em 21/11/2026", "UPGRADE DE FESTA · de 10 para 15 crianças · festa de semana" e "ADICIONAL DE FESTA · 3 crianças". Aparecem no histórico do cliente e em Hoje na recepção, e entram no caixa pela forma recebida. **Nada disso mexe nas horas do cliente, dá entrada ou muda a visita de quem está no espaço.** O botão **Desfazer** tira a venda e o pagamento. O atendimento comum que estava guardado em "Falta finalizar" para o mesmo cliente continua lá.

**Trocar o cliente**, no alto da folha, volta para a escolha do cliente e mantém o que já estava escolhido. Passar de "Festa nova" para "Upgrade de festa" (e voltar) guarda o que foi marcado em cada um, mas só entra na venda o que está na posição escolhida. Fechar a folha sem vender não guarda nada: a festa não vai para "Falta finalizar".

**No servidor:** a tabela é a de fábrica (está no programa, em `lib.php`; vai para a tela junto com a regra e não fica gravada no banco). O valor cobrado sai dessa tabela, não do que a tela mandar: se a tela mostrar outro valor, a venda não é feita ("O valor da festa para 20 crianças mudou para R$ 3.749. Feche e abra a Festa de novo."), e o mesmo vale para o upgrade e para o adicional. O servidor também recusa a data passada, o sábado ou domingo com a festa de semana, a quantidade fora da tabela, o upgrade para uma festa igual ou menor, a festa nova e o upgrade na mesma venda, mais de 60 crianças de adicional, a festa "para pagar depois" e a festa sem forma de pagamento. Para mudar os valores da festa, peça ao suporte (ainda não há tela para isso).

## 6x. Corrigir o nome e o telefone pela ficha (1.19)

A equipe digitou um nome errado no cadastro e o cupom saiu com o nome errado: dá para acertar na hora, sem chamar o Gestor.

- Na ficha do cliente, **o nome do responsável** (o título), **o nome da criança** e **o telefone** têm um lápis pequeno ao lado: **um toque em cima abre "Corrigir o cadastro"**, já com o campo certo selecionado.
- A folha tem só quatro campos: **nome do responsável, nome da criança, telefone e outro telefone**. O CPF (ou RNE) e a data de nascimento continuam com o Gestor, em Ajustes → Cadastros.
- **Qualquer pessoa da equipe corrige** (operador, supervisor ou gestor). **Nada é apagado, e não existe botão de excluir**: remover um cadastro continua sendo só do Gestor, e mesmo lá o cadastro fica guardado no banco.
- **Vale para os irmãos, onde o dado estava igual:** o nome do responsável e os telefones são do cliente, então o que for corrigido muda também nas outras crianças dele (a folha avisa quais são). O nome da criança muda só nela. Duas proteções, para a correção nunca apagar o que a tela não mostrou:
  - **só o que mudou vai para os irmãos, e só no irmão em que estava igual.** Se o cadastro de um irmão tem outro telefone (o Gestor mudou só nele), esse telefone continua; a folha avisa: "O que está diferente no cadastro de PEDRO continua como está." Corrigir só o nome da criança não mexe em irmão nenhum;
  - **cadastro antigo sem CPF:** o que junta os irmãos é o telefone. Nesse caso a correção só acompanha quem tem também **o mesmo nome de responsável**: um telefone repetido em cadastros de pessoas diferentes não leva o nome de uma para a outra.
- **Fica anotado quem mudou:** uma linha em Hoje na recepção, por exemplo `Cadastro corrigido: responsável de "ANA SILVA" para "ANA SOUZA" · telefone de (11) 9 1111-1111 para (11) 9 2222-2222 · também em LUCAS · por CAMILA` (o "também em" diz em quais irmãos a correção entrou). A mesma linha aparece no relatório do cliente (seção 6y).
- **Telefone:** escrito só com os números, ele é arrumado no formato da tela, (11) 9 0000-0000. Número de fora do Brasil começa com `+`. Sem telefone completo a correção não salva. O telefone em que ninguém mexeu fica escrito como estava.
- **O cupom com o nome certo:** se a criança (ou um irmão) está no espaço e um nome mudou, a tela oferece **Imprimir o cupom**: é o cupom de entrada de novo, já com o nome corrigido. No aparelho que está em "Não imprimir" ela só confirma a correção. Os cupons que já tinham sido impressos continuam guardados como saíram; por isso, depois de uma correção, o **Reimprimir cupom** da ficha mostra no alto da lista o **Cupom de entrada · como está agora** (com o nome certo) de quem está no espaço, além do guardado.
- **Acompanhamento de nota fiscal** (o módulo da 0.93, que hoje fica guardado sem botão para ligar, seção 6s): se ele voltar a ser usado, o cupom que ainda está **a emitir** passa a mostrar o nome corrigido (o da criança e o do responsável); o que já foi marcado como emitido fica como saiu.

No servidor: ação `cadastro_corrigir` (nome, resp, tel, tel2), para qualquer usuário que entrou; não aceita mudar documento, nascimento, observação nem PCD. A resposta diz quantas coisas mudaram (`mudou`) e em quantos irmãos a correção entrou (`irmaos`).

## 6y. Relatório do cliente (1.19)

O extrato do cliente, no jeito do relatório do sistema anterior: o que ele comprou, cada visita e o saldo que ficou depois de cada movimento. Serve para conferir uma reclamação ("tiraram uma hora a mais"), para mostrar ao cliente e para guardar.

**Onde fica:** o botão **Relatório** na ficha do cliente, ao lado de Histórico, e no painel do histórico (à direita). O relatório é do **cliente**: o responsável e todas as crianças dele juntas.

**O que mostra:**

- **O período:** 30 dias, 90 dias, 12 meses (o que abre) ou Tudo; ou as datas **De** e **Até**, escolhidas à mão.
- **O resumo do período:** saldo no início, horas compradas, horas usadas e saldo no fim, e quanto o cliente pagou no período.
- **Os movimentos, do mais antigo para o mais novo.** Em cada linha: a data e a hora, o que foi, o detalhe (a criança quando há irmãos, o valor e a forma de pagamento, quem vendeu, a unidade) e, à direita, **as horas que entraram (+) ou saíram (−) e o saldo que ficou**.
  - **Compra de pacote** (e as horas que vieram do sistema anterior): soma as horas.
  - **Visita:** "entrou 14:05 · saiu 18:00 · ficou 3h55" e as horas que saíram do pacote. A visita na **recreação avulsa** não mexe no saldo: aparece com o tempo contado e o valor pago.
  - **Outras compras** (carrinho, produto, festa): aparecem com o valor, sem horas.
  - **Ocorrências:** saída corrigida, visita reaberta, entrada cancelada, desconto e cadastro corrigido entram como linha de aviso, com o texto que ficou em Hoje na recepção. É o que explica um acerto.
  - **No espaço agora:** quem está brincando aparece no fim, com a hora da entrada (e o que a recreação avulsa já soma, a acertar na saída).

**O saldo fecha sempre com o do sistema.** O saldo no fim de "hoje" é o saldo que a ficha mostra. Se os movimentos guardados não explicam esse saldo (um cadastro antigo, horas que vieram de antes), a diferença para mais aparece como **saldo no início**, e a diferença para menos vira a linha **Acerto de saldo** no fim do relatório, dizendo quanto falta explicar. Num cadastro em ordem essa linha não existe.

**Imprimir no cupom:** sai uma via na impressora do cupom (80 mm), com o alto da loja, o cliente, o período, o resumo e uma linha por movimento. Com o computador aberto pelo ícone da impressão direta (seção 6s), sai sem a janela de impressão. Cada movimento ocupa perto de 1 cm de papel: **com mais de 40 movimentos a tela avisa antes** ("São 120 movimentos: o cupom sai comprido…") e só imprime com o toque em **Imprimir assim mesmo**; um período menor ou a planilha gastam menos papel.

**Abrir em planilha:** baixa um arquivo `relatorio-nome-do-responsavel-AAAA-MM-DD.csv`, que o Excel abre com dois cliques: o resumo em cima e uma linha por movimento (data, hora, movimento, detalhe, criança, unidade, valor, pagamento, horas e saldo, estes dois em número).

No servidor: o relatório usa a ação `historico` com `tudo: 1`, que manda todas as vendas e visitas do cliente (até 5 mil de cada), a hora completa da entrada e a unidade de cada visita, a unidade de cada venda e as ocorrências (`ocorr`).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Botão K-pop com até 3 artes (5.07)

Pedido do dono: "Pode deixar as 3 opções de arte." O botão **K-pop** da conversa (seção de baixo) guarda até 3 artes. Tocar mostra as três; quem envia toca numa, confere e manda. Cada arte tem a sua mensagem e o seu **Trocar**; o lugar vazio mostra **Subir arte**. A arte já guardada na 5.06 vira a Arte 1. Os outros botões continuam com um arquivo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Conversas do WhatsApp: botões com arquivo, esconder mensagens, resolvida sai da lista e menu novo (5.06)

Pedido do dono: "quero upload programação/mês, informativo evento K-pop e botão, PDF com todas as dudinhas e botão das atividades, opção de selecionar mensagem para esconder a mensagem marcada igual no WhatsApp, botão catálogo ... o clique verde é quando finalizado a conversa e ela só volta se o cliente manda mensagem ... esse menu, organize ele bem melhor e tire esse 51."

Onde fica: Insta → WhatsApp → Conversas (também pelo app da Duda). Só o gestor.

- **Programação, K-pop, Atividades e Catálogo:** quatro botões na conversa. O primeiro toque pede o arquivo (PDF ou imagem, até 15 MB; a imagem, até 6 MB depois de reduzida) e a mensagem; depois o botão mostra o arquivo e **Mandar agora** envia pelo número da conversa. **Trocar** muda o arquivo ou a mensagem para todos os números. A programação guarda o mês e avisa em vermelho quando o mês já passou.
- **Selecionar mensagens:** embaixo da conversa (ou na lixeirinha). As marcadas somem só do sistema; no WhatsApp do cliente continuam. Ficam em Mais filtros → Mensagens excluídas, e o aviso tem **Desfazer**.
- **Check verde:** aparece em toda conversa. A resolvida sai de todas as listas, fica em Resolvidas (e na busca) e volta quando o cliente escrever. Mensagem da loja não traz de volta.
- **Menu:** Todas, Aguardando, Não lidas e Resolvidas numa linha; a conta e os outros filtros em duas caixas de escolher. Novas ficou sem número.

No servidor: `botoes-lib.php` guarda os arquivos na pasta de dados, em `botoes/` (o arquivo trocado continua na pasta), e a lista na configuração `cv_botoes`. Ações novas: `botoes`, `botao_parte`, `botao_salvar`, `zap_botao` e `msg_esconder`.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Campanha da Duda pela planilha: os 10 disparos do dia num botão só (5.05)

Pedido do dono: "quando eu te mandar uma planilha, um exemplo dos 80 clientes, você divida ela e eu só clico um botão e eu consigo fazer os 10 disparos do dia ... Ontem eu não disparei, então ele precisa ficar vermelhinho."

Onde fica: Insta → WhatsApp → **Duda** → o cartão da campanha (também pelo app da Duda). Só o gestor.

- **Subir planilha:** Excel (.xlsx) ou CSV, até 2.000 linhas. A tela acha as colunas do telefone, do responsável e da criança (dá para trocar) e mostra os 3 primeiros, quantos entram e em quantos grupos. Linhas com o mesmo telefone viram uma pessoa só; quem já recebeu a campanha e quem está sem telefone com DDD fica fora. O nome que faltar vem do cadastro com o mesmo telefone.
- **Primeiro dia dos disparos:** já vem preenchido com o primeiro dia da campanha (01/01/2027 na do colar) ou com hoje.
- **Mandar os 10 de hoje:** um toque. Abre a lista e começa sozinho depois de 5 segundos (dá para cancelar; desmarcar um nome para a contagem). Se parar no meio, o botão vira "Mandar os N que faltam hoje". Depois dos 10, só pelo "Mandar mais 10 hoje".
- **Os dias:** verde = saiu; amarelo = saiu uma parte; **vermelho = não disparou** (e o botão fica vermelho se foi ontem). O dia perdido não soma: continuam 10 por dia e a fila anda um dia.
- Sem planilha, continua a lista automática da 5.03, com os mesmos dias. Em Trocar a planilha dá para voltar para ela. A planilha trocada não é apagada do banco.

No servidor: `api/campanha-lib.php` (tabela `campanha_lista`, ajuste `camp_colar` em `config`), ações `camp_planilha` e `camp_auto` em `api/conversas.php` (só gestor). O arquivo é lido no navegador; só nomes e telefones vão para o servidor da loja. Os dias são calculados a partir de `campanha_envios`.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Aviso no WhatsApp do gestor: clientes esperando resposta há 1 hora (5.04)

Pedido do dono: "toda vez que tiver mais de 2 mensagens sem responder, eu quero uma notificação no WhatsApp do gestor ... meu e da Duda ... que tem clientes aguardando resposta a X tempo. Isso se o cliente ficar 1 hora sem responder. Aí você lista na notificação e apresenta, e quando eu clicar ele sobe só eles ... e usa o WhatsApp."

Onde fica: Insta → WhatsApp → **Avisos** → quadro **Aviso no WhatsApp do gestor**. Só o gestor (o operador não vê nada disso).

**1. Como funciona:**

- Quando **mais de 2** clientes estão esperando resposta no WhatsApp da loja há **1 hora ou mais**, sai uma mensagem pelo WhatsApp da loja para os celulares escolhidos, com a lista (nome, em qual número da loja, há quanto tempo) e um link.
- Conta só o WhatsApp (o Instagram não entra). Esperando = o cliente escreveu nos últimos 7 dias e a loja ainda não respondeu nem marcou Resolvida. A resposta dada no celular da loja também conta como respondida.
- Ficam de fora as conversas com os próprios celulares do aviso (o "ok" que o gestor responde ao aviso) e com os números da loja entre si.
- Não repete à toa: depois de um aviso, só manda outro quando entra **alguém novo** na lista (com pelo menos 20 min entre um e outro) ou, se continuarem esperando, a cada **1 hora** (dá para trocar ou desligar o lembrete).
- Só no horário escolhido (padrão das **8:00 às 22:00**; horários iguais = o dia todo).
- O aviso sai pelo número da loja escolhido (padrão: o primeiro ligado, na ordem Anália, Morumbi, Casa Tom, SDR). Se esse número estiver desconectado, tenta pelo próximo. Nunca sai do próprio celular de quem recebe.
- Se não saiu (WhatsApp desconectado, celular sem WhatsApp), o quadro mostra "No último envio deu problema" e o sistema tenta de novo depois de 10 min.

**2. Ajustar (no quadro):**

- **Quem recebe:** nome e celular com DDD (até 6). Para cada um, o link abre **o Play Space** (o Insta, no navegador) ou **o app da Duda**.
- **Quando avisar:** mais de [2] clientes esperando há [1 hora] ou mais · só entre [08:00] e [22:00] · lembrar de novo [a cada 1 hora / não].
- **O aviso sai pelo WhatsApp da loja:** escolher o número ou deixar "o primeiro ligado".
- **Salvar** e **Mandar um teste** (o teste vai na hora, com a lista de agora, mesmo fora do horário).

**3. O link do aviso:**

- `…/playspace/insta/?espera=1` abre o WhatsApp do Insta já em **Há 1 h+**: só quem espera há 1 hora ou mais, quem espera há mais tempo no alto. Tocar na conversa abre para responder.
- `…/playspace/Duda/#zap-espera` abre o app da Duda já no WhatsApp, em Há 1 h+.
- O link não leva senha. Se o celular pedir login, entrar uma vez como gestor (no Play Space ou no app da Duda) e voltar para a página do link: ela abre sozinha.
- O endereço do link é o do Play Space onde o gestor tocou em Salvar (por isso salvar pelo endereço de verdade, não por um endereço de teste).
- Na lista de Conversas também há o botão **Há 1 h+** (com o número em vermelho), e a faixa "pessoas aguardando há 1 hora ou mais → Ver quem é" abre essa lista.

**4. Por dentro:**

- Ajustes em `config` → `zap_alerta`; o último aviso em `zap_alerta_estado`. A conferência roda no máximo uma vez por minuto, depois da resposta: nas telas do Play Space (a cada 3 min), no Insta aberto e a cada mensagem que chega no WhatsApp (webhook). Uma trava (`zap-alerta.trava` na pasta de dados) impede dois avisos ao mesmo tempo.
- O envio usa a Evolution (`/message/sendText`) do número da loja, como as respostas do Insta.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. WhatsApp da Duda com QR Code e a campanha do colar: Mandar 10 leads (5.03)

Pedido do dono: "faça mais um campo lá, que é esse é o WhatsApp da Duda, mais um QR Code de WhatsApp para escanear... A gente tirou uma lista dos 80 clientes que compraram nos últimos 30 dias pacote e acabaram. E eu escolhi a arte que você fez, número 1. E eu queria já colocar um botão dentro lá do mandar 10 leads. Aí ele me mostra para quem ele está mandando e já dispara a mensagem com a foto."

Onde fica: Insta → WhatsApp (e o botão WhatsApp do app da Duda, que abre a mesma tela). Só o gestor e a Duda.

**1. O quadrinho Duda (o 5º número):**

- Ao lado de Anália, Morumbi, Casa Tom e SDR há o quadrinho **Duda**. Enquanto o número da Duda não está ligado (ou caiu), a tela mostra **Ligar o WhatsApp da Duda** com os 3 passos e o botão **Mostrar o QR Code**.
- No celular da Duda: WhatsApp → Aparelhos conectados → Conectar um aparelho → apontar para o QR Code. O QR Code se renova sozinho; quando o celular lê, aparece "WhatsApp da Duda conectado ✓" e o quadrinho fica verde. O celular continua funcionando igual.
- Por dentro é uma conta de WhatsApp como as outras (nome **Duda**, instância `playspace-insta-duda` na Evolution). Também dá para ligar pelo Insta → Conectar → + Ligar um número, com o nome Duda.

**2. A campanha Colar da Dudinha (no quadrinho Duda):**

- O cartão mostra a arte nº 1, a regra e três contas: **na fila**, **já receberam**, **não deu**.
- Regra (a mesma da lista de 27/12): a família (crianças com o mesmo CPF do responsável; sem CPF, o mesmo telefone) comprou **pacote de horas pago nos últimos 30 dias** e está com **1 hora ou menos** de saldo somando as crianças. Não contam: cortesia (valor 0), automático, voucher, produto, eventos (Mickey, Minnie, K-pop, Café da manhã, convite, evento externo e proprietário) e o "pacote do sistema anterior". Família sem telefone fica de fora.
- Primeiro quem está com as horas zeradas, depois quem comprou mais recente.
- **Mandar um teste:** manda a foto e a mensagem para um celular que a pessoa digita, com "(TESTE)" em cima e nomes de exemplo. Não conta na lista. Faça isto antes do primeiro envio.
- **Mandar 10 leads:** abre a lista dos próximos 10 (nome do responsável, criança, telefone, saldo e o dia do pacote) e a mensagem pronta de cada um ("Ver como chega"). Quem for desmarcado fica na fila para depois. **Mandar para 10** dispara a foto com a mensagem, **um de cada vez, com 6 a 10 segundos entre um e outro** (para o WhatsApp não achar que é robô). Cada linha mostra Na fila / Mandando / Enviado / Não foi. **Parar** interrompe; a janela não fecha no meio do envio.
- Cada telefone recebe **uma vez só** por campanha (mesmo que apareça em duas famílias). Quem não tem WhatsApp sai da lista ("não deu"). Se o WhatsApp da Duda cair no meio, o envio para e quem faltou continua na fila.
- A mensagem usa o primeiro nome do responsável e da criança (duas crianças: "Alice e Pedro escolhem"). Cada envio fica na conversa do WhatsApp da Duda e no histórico da criança ("Campanha Colar da Dudinha enviada no WhatsApp").

No servidor: `api/campanha-lib.php` (a regra, a mensagem e o envio), ações `camp_leads`, `camp_enviar` e `camp_teste` em `api/conversas.php` (só gestor), a tabela nova `campanha_envios` (criada sozinha; um telefone por campanha) e a arte em `insta/campanha/colar-dudinha-1.jpg` (1080×1350) com a miniatura `colar-dudinha-1-p.jpg`. A foto sai pela Evolution (`/message/sendMedia`) da conta Duda.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Convite com o dia da venda e quem vendeu, o líquido para a Duda e as Outras entradas do caixa (5.02)

Pedido do dono: "na venda do convite não vi a opção de colocar a data do dia que foi feita a venda e preciso ter como colocar no nome das meninas da Tom também a venda do convite (Rose e Duda)"; "preciso também ter como colocar o valor líquido no sistema pra Duda ver"; "e ter a entrada no controle de caixa: eventos externos, eventos proprietários, festa, bolo"; "e ver de que forma eu faço a entrada do valor devolvido de adiantamento". E depois: "não é no app da Duda: é no financeiro e tem que aparecer pra Duda. No PlaySpace Sistema, só mexe para gestor, nada do operador."

**1. Convite (PlaySpace, só o gestor):**

- Na venda do convite (botão Convite), o gestor vê o quadro **Dia da venda · só o gestor**: escolhe o dia em que o cliente pagou (de hoje até 90 dias para trás). A venda, o pagamento e a lista do evento (Dia da venda) vão para esse dia; a hora em que foi lançado fica no histórico ("Convite lançado com o dia da venda … · vendido por … · lançado pelo gestor …"). O dia só vale quando o carrinho tem só convite (sem pacote, produto ou entrada junto).
- **Quem vendeu o convite?**: para o gestor, a lista tem a equipe da loja, as vendedoras da Casa Tom e as **meninas que também vendem convite** (começa com ROSE e DUDA). A lista muda em Ajustes → Convites → **Também vendem convite** (nomes separados por vírgula). O servidor só aceita esses nomes na venda de convite feita pelo gestor.
- **O operador não vê nada novo:** sem o dia da venda e sem os nomes da Casa Tom. Se tentar pelo servidor, recebe "Só o gestor escolhe o dia da venda do convite."

**2. Outras entradas (Finanças):**

- No **Fluxo de caixa**, o botão virou **+ Entrada**, e no **Controle de caixa** há o cartão novo **Outras entradas do dia** (com o mesmo **+ Entrada**). Os dois gravam no mesmo lugar: o que se lança num aparece no outro.
- Tipos: **Festa** (pede a loja), **Bolo** (novo), **Evento proprietário**, **Evento externo** e **Devolução de adiantamento**. A saída continua só para os eventos.
- Cada entrada tem **Valor** e **Valor líquido** (opcional: o que caiu no banco depois das taxas). O líquido não pode passar do valor. O Fluxo mostra o líquido embaixo do que entrou, o total "Líquido informado" e a coluna Líquido no Excel.
- Só para o que **não foi vendido no sistema**: o que passou no caixa do sistema já entra sozinho. Essas entradas não mexem no "bateu / não bateu" com a Rede.

**3. O que a Duda vê (app da Duda, só mostra):**

- **Faturamento:** a festa entra no Play da loja escolhida; o bolo em Bolo; os eventos em Eventos Proprietário e Evento Externo (como as vendas do sistema, só depois da planilha). A devolução de adiantamento não é faturamento.
- **Recebido (líquido):** o líquido de cada entrada (sem ele, o valor), na forma de pagamento escolhida. Cada lançamento aparece com a fonte "lançado no financeiro". Não lance o mesmo dinheiro também em Lançamentos → Recebimentos, senão soma duas vezes.
- **Eventos:** na folha do evento, a linha **Lançado no financeiro** (quantas entradas e o líquido) soma no faturado.

**Devolução de adiantamento: 3 jeitos (todos aparecem no Fluxo de caixa, em Devoluções de adiantamento):**

1. Extras → Adiantamentos → **Recebi o Pix** (a pessoa devolveu a sobra de um adiantamento dado a ela).
2. Festas → **retornado** (o que voltou de um adiantamento de festa).
3. **+ Entrada** → Devolução de adiantamento (no Fluxo ou no Controle de caixa), para o que não se encaixa nos dois acima.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Ajuste do gestor no pedido: horário e valor, aberto ou finalizado (5.01)

Pedido do dono: "uma opção que um gestor, depois que finaliza o pedido, ou ele ainda não foi finalizado, ele pode ajustar tanto o horário quanto o valor que vai ser cobrado. Só o gestor tem que colocar a senha para abrir essa telinha." O caso do vídeo: a tela da saída mostrava 1h07 (R$ 160); quando a saída foi dada já era 1h09, passou da tolerância e cobrou R$ 240; o cliente pagou R$ 160.

**Onde fica (só no sistema com servidor):**

- **Na comanda de quem está no espaço:** botão **Ajustar · gestor** (ao lado de Reimprimir cupom).
- **Em Finalizados do dia:** botão **Ajustar** (cadeado) em cada saída dos últimos 2 dias. No celular fica só o cadeado.
- **Nas Visitas da ficha do cliente:** o link **Ajustar** nas visitas dos últimos 2 dias (no lugar do antigo Corrigir, que só corrigia a saída).

**A senha:** qualquer pessoa da equipe toca no botão, mas a telinha só abre com a **senha do gestor** (a senha de entrar ou o PIN), mesmo com o gestor logado. A senha vale **15 minutos naquela visita, naquele aparelho**; outra visita ou outro aparelho pedem de novo. A senha errada conta nas tentativas (8 em 15 min).

**O que dá para ajustar:**

- **Visita aberta (a criança ainda no espaço):** a **hora da entrada**. A recreação avulsa é refeita pela entrada nova: as cobranças que sobram saem; as que faltam aparecem. A criança já saiu? Salve e dê a Saída logo em seguida, porque o tempo continua contando.
- **Visita finalizada (até 2 dias):** a **entrada** e a **saída**, só para **menos tempo** (entrada mais tarde ou saída mais cedo). O tempo debitado do pacote é refeito e as cobranças de recreação que sobram saem. Para cobrar a mais, use o valor.
- **O valor (as duas):** **Conta pelo horário** (de fábrica) ou **Outro valor**, o total certo da visita (ex.: 160).
  - **Valor menor:** o que baixa sai primeiro das cobranças da recreação (a mais nova primeiro), depois das outras compras da visita. Vira desconto do gestor na compra ("AJUSTE DO GESTOR: motivo").
  - **Já tinha sido pago a mais:** a telinha obriga a escolher: **O cliente pagou só o valor certo** (corrige o que foi recebido: o pagamento fica menor, no dia em que foi pago) ou **Devolver ao cliente agora** (sai do caixa de hoje; se foi pago em outro dia, entra em "Devolvido hoje").
  - **Valor maior:** a diferença vira a compra **RECREAÇÃO · AJUSTE DO GESTOR**, a receber: na saída (visita aberta) ou pela ficha, em Receber (visita finalizada). Ela fica na linha dessa visita nos Finalizados do dia.

**A prévia:** enquanto o gestor mexe, a telinha mostra cada compra com o valor de agora riscado e o novo, o total ("R$ 240,00 → R$ 160,00") e, no horário, quanto tempo fica e quanto debita.

**Fica anotado:** precisa do **motivo** (5 letras ou mais). Em "Hoje na recepção" fica: "Ajuste do gestor · valor da visita R$ 240 → R$ 160 · o cliente pagou só o valor certo: o recebido foi corrigido (Pix R$ 80 a menos) · Motivo: … · senha de BIA · por ANA". Se a conta da visita mudou com a telinha aberta (alguém recebeu), não salva e pede para conferir de novo. Com o caixa do dia fechado, só o gestor logado salva (como as outras mudanças).

No servidor: as ações `ajuste_ver` (a prévia; a primeira vez pede `senha_gestor`) e `ajuste_salvar`. A compra a mais de uma visita finalizada leva `aj_visita` (coluna nova de `vendas`, banco 81), para ficar na linha da visita nos Finalizados e na lixeira dela.

Testado com dados inventados (36 conferências no servidor e a tela no computador e no celular): o caso do vídeo (cobrou R$ 240, ajustado para R$ 160 com o Pix corrigido; Finalizados mostra R$ 160 sem nada a receber); a entrada 16 min mais tarde numa visita aberta (3 cobranças viram 2) e depois o valor R$ 100, com a saída recebendo R$ 100 sem erro; a saída 6 min mais cedo numa visita paga em dinheiro (1h30 → 1h debitada, devolve R$ 80); o valor a mais de R$ 40 recebido pela ficha; o pago ontem no crédito e devolvido hoje (entra em Devolvido hoje); a senha errada, outra visita e outro aparelho pedindo a senha de novo; e o caixa do dia batendo (Pix, dinheiro e devolvido).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Festa do Morumbi no Fluxo de caixa e a conta dividida entre as 4 lojas (5.00)

Dois avisos da Renata (financeiro):

- **"Festa Morumbi não está subindo, só aparece do Anália"** (no Fluxo de caixa). No Morumbi o Play e a Casa Tom ficam juntos, e o que é pago no aparelho da Casa Tom é da Casa Tom Morumbi: a festa paga ali entrava como CASA TOM MORUMBI e sumia do filtro MORUMBI. Agora a festa conta sempre na unidade da própria festa; a venda de festa sem festa ligada, feita na Casa Tom, conta no Play do mesmo lugar (a festa é do Play, como no app da Duda). O devolvido das festas segue a mesma regra.
  - As **festas que vieram da planilha das festas** (estão no calendário, sem venda no sistema) também entram no Fluxo: o valor bruto (com o adicional) no dia da venda escrito na planilha (sem ele, no dia da festa), na unidade da festa, com a forma de pagamento da planilha. Têm o seu "Conferido no banco" (referência `f:<festa>`).
- **"Fui lançar o pagamento do escritório para dividir entre as quatro lojas ... lanço na Casa Tom Morumbi e ela vai para o Play também"** (Contas a pagar, Dividir entre as empresas). Cada parte trazia o segmento Play escolhido; com a empresa "Casa Tom Morumbi" e o segmento Play, a parte ia para o Play.
  - Na parte, escolher a empresa "Casa Tom Morumbi" (ou "Casa Tom Anália") troca o segmento para Casa Tom.
  - Botão novo **As 4 lojas**: Play Morumbi, Play Anália, Casa Tom Morumbi e Casa Tom Anália, em partes iguais.
  - Ao gravar, a parte da Casa Tom fica como os 8 segmentos gravam (a unidade e o segmento Casa Tom). E as contas **já lançadas** com "Casa Tom Morumbi" e segmento Play passam a contar na Casa Tom daquela unidade (nas Contas a pagar, nos Custos por empresa, no relatório e no app da Duda), sem precisar lançar de novo.

Testado com dados inventados: uma festa do Morumbi paga no aparelho da Casa Tom Morumbi e uma venda de festa sem festa ligada aparecem no MORUMBI (e não na CASA TOM MORUMBI); as festas da planilha entram e são conferidas; a conta de R$ 4.000,00 dividida pelas 4 lojas grava R$ 1.000,00 em cada uma, com a Casa Tom na Casa Tom; a conta antiga (Casa Tom Morumbi com Play) aparece como Casa Tom Morumbi. Nenhum erro na tela.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Fluxo de caixa: devoluções de adiantamento (4.99)

O dono, conferindo a 4.98: "preciso que tenha as entradas: eventos proprietários, eventos externos, festas, devoluções de adiantamento". Os três primeiros já entravam; faltavam as devoluções.

- **Devoluções de adiantamento** viraram um tipo novo no Fluxo de caixa (cor rosa), com o seu quadro, o seu filtro e as suas linhas, que entram como **entrada**:
  - o que **voltou por Pix do adiantamento das extras** (o "Recebi o Pix" em Extras → Adiantamentos), no dia em que voltou, na loja do adiantamento, com quem recebeu e de quanto era o adiantamento. Conta no Pix do quadro "Por forma de pagamento". Se o "Recebi o Pix" for desfeito, a linha sai;
  - o **retornado do adiantamento de cada festa** (a tela Festas), no dia da festa, na unidade da festa (festa cancelada não entra).
- Cada linha tem o "Conferido no banco", como as outras (referências `a:<adiantamento>` e `r:<festa>`). Também sai no Excel.
- **Cada loja no celular:** a tabela do adiantamento "Cada loja" cortava a coluna do valor no celular. Agora cada loja é um cartão (a loja; embaixo, quem recebeu e o valor), no celular e no computador.

Testado com dados inventados (um Pix de volta de R$ 120,00 e o retornado de R$ 85,00 de uma festa), no PC e no celular: as somas batem, o filtro por unidade separa cada uma e nenhum erro na tela.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Finanças: Extras, adiantamento por loja, segmentos nas Contas a pagar e Fluxo de caixa (4.98)

Da reunião do financeiro com o sistema. Só nas Finanças.

**Contas a pagar · despesas por segmento (centro de custo)**
- Na conta a pagar, o local virou 8 botões: **Play Morumbi, Play Anália, Casa Tom Morumbi, Casa Tom Anália, Festas** (com a unidade: Morumbi ou Anália), **Eventos proprietários, Eventos externos** e **Bolo**; **Outro** abre a filial e o segmento como antes (Escritório, Play Lab, Investimento…). Grava a mesma filial e o mesmo segmento de sempre, então o Painel, a planilha e o app da Duda continuam iguais.
- Na lista: filtro por segmento, o quadro **Por segmento** (quanto e quantas contas de cada um, o que falta pagar e o que já foi pago) e a coluna **Segmento** com a cor de cada um.

**Fluxo de caixa (menu Financeiro, logo depois de Contas a pagar)**
- O mês, por unidade: cada **pagamento de festa, de convite, de evento proprietário e de evento externo** que entrou no sistema (dia, hora, cliente, forma, valor) e o que foi devolvido (a venda paga e cancelada depois continua no dia em que foi paga; o devolvido sai no dia do cancelamento).
- **Conferido no banco** em cada linha (ou o dia todo de uma vez), com quem conferiu e quando; o filtro **Só o que falta conferir**; as somas por tipo e **por forma de pagamento** (para bater com o extrato).
- **+ Entrada de evento** e **+ Saída de evento**: o que entrou ou saiu de um evento proprietário ou externo (nome do evento, dia, loja, valor, forma, o que foi). Editar e tirar (tirar não apaga: fica guardado quem tirou).
- O que foi pago às **extras que trabalharam num evento** sai sozinho desse evento; as despesas dos eventos lançadas no app da Duda também aparecem. **Eventos do mês**: entrou, saiu, extras e o resultado de cada evento. Exportar Excel.
- Servidor: `financas/fluxo.php` (ações `fx_listar`, `fx_conferir`, `fx_mov_salvar`, `fx_mov_tirar`); tabelas `fin_fluxo_conf`, `fin_fluxo_hist` e `fin_eventos_mov`, criadas sozinhas. Tela: `financas/fluxo.js`.

**Extras (antes Freelancers)**
- O menu e a tela se chamam **Extras**. No cadastro: **Pessoa de fora** ou **Funcionária da Play** (escolhida da lista da equipe); dá para cadastrar quantas pessoas precisar.
- Em cada dia: **onde trabalhou** (na loja, num evento proprietário ou num evento externo, com o nome do evento) e **pago com** (o adiantamento da loja, sozinho pela data; um adiantamento escolhido; ou pago direto).
- **Adiantamentos** (antes "Fluxo de caixa" dos freelancers): o dinheiro entregue a uma pessoa para pagar as extras. **Valor enviado por loja: R$ 480,00** (dá para mudar) e **Cada loja** lança um adiantamento para cada loja de uma vez. **Discriminar quem foi paga**: marca quais extras foram pagas com aquele valor (ou pagas direto, ou não pagas), com o total e a sobra que volta por Pix.
- O PDF e o Excel do mês se chamam Extras e mostram quem recebeu cada adiantamento, quem foi paga com ele e onde cada extra trabalhou.

Testado com dados inventados (festa, convites, eventos, um convite cancelado, duas extras, os adiantamentos das lojas e despesas de cada segmento), no PC e no celular: as contas batem e nenhum erro na tela.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Gráficos: bolinhas nítidas e fundo rosa (4.97)

O dono, vendo a 4.96: "as bolinhas ficaram embaçadas, ficaram horríveis" e "muda o fundo também". Escolheu o fundo rosa do app ("vamos do 2").

- **Bolinhas nítidas:** cada bolinha agora é cheia, com a borda nítida e só um brilho fraquinho em volta (antes era quase só brilho, com um miolo pequeno). O piscar é leve (a bolinha não apaga mais).
- **Resolução da tela:** o gráfico usa a resolução total da tela (até 3 pontos por pixel, como no iPhone); antes parava em 2.
- **Sem mancha branca:** as bolinhas são desenhadas uma por cima da outra, sem somar a luz; no mês a mês, onde elas se juntam, não fica mais uma mancha branca.
- **Anel em fileiras:** as bolinhas do Anel ficam em fileiras desencontradas (como colmeia), sem uma em cima da outra.
- **Fundo rosa do app** (`#FFF7F9` → `#F6D6DF`), com as cores das bolinhas mais fortes para aparecerem bem no claro. O código guarda também os fundos preto, vinho, branco e creme (`gbFundo('preto')` etc.).

Testado com números inventados no iPhone, no PC e num celular de 320 px: sem erros e a 60 quadros por segundo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Gráficos de bolinhas vivas no app da Duda (4.96)

O dono: "no app da Duda, eu quero uma opção de gráficos. E esses gráficos, eles vão ser bolinhas, onde eu vou ter 3 opções de bolinhas, tipo círculo, linha ou sei lá. E esses gráficos, eles vão ter tipo, parece que vida, sabe? Vão ser bolinhas que praticamente com vida. E elas são um pouco fluorescentes." Depois corrigiu: "São vários mini bolinhas, entendeu? E elas formam uma unidade." E sobre o fundo: "Não gostei da cor do fundo" (escolheu o fundo preto).

- **Onde fica:** aba nova **Gráficos** no app da Duda, logo depois do Resumo (grupo "Visão geral" do menu). Ela entra uma vez na barra de baixo do celular, no lugar do 4º favorito; dá para trocar em Menu → Personalizar.
- **Como é:** cada grupo (uma unidade, um mês, um item) é feito de **muitas bolinhas pequenas** que, juntas, formam a figura. Quanto mais dinheiro, mais bolinhas (de 720 bolinhas no celular a 1.250 no PC, divididas pelo valor). As bolinhas brilham (fluorescentes no fundo preto), tremem de leve, piscam e voam para a nova forma quando se troca o estilo ou o assunto.
- **3 estilos:**
  - **Círculos:** cada grupo é um círculo de bolinhas, com o nome e o valor no meio; os círculos se acomodam sozinhos.
  - **Linha:** cada grupo é uma linha de bolinhas, do tamanho do valor. Em "Mês a mês" vira a linha do tempo, com um montinho de bolinhas em cada mês.
  - **Anel:** um anel de bolinhas dividido entre os grupos, com o total no meio. Ao tocar numa parte, o meio mostra o valor dela.
- **Assuntos:** Faturamento, Despesas e Lucro por unidade; Mês a mês (faturamento, despesas ou lucro); Itens que mais pesam; Centros de custo; Formas de pagamento. Mais de 10 grupos juntam o resto em "Outros". Lucro negativo sai em vermelho.
- Acompanha o período e as unidades escolhidos no alto do app.
- **Tocar nas bolinhas** (ou na lista embaixo) mostra o cartão com o valor exato, a porcentagem e os detalhes; tocar de novo tira. Botão de **tela cheia**; Esc ou o X voltam.
- A animação só roda com a aba Gráficos aberta na tela. Com "reduzir movimento" ligado no aparelho, as bolinhas ficam paradas no lugar depois de se acomodarem.
- O fundo é preto. O código também tem os fundos creme e rosa do app (`gbFundo('creme')` / `gbFundo('rosa')`), guardados para caso o dono queira trocar.

Testado com números inventados no iPhone, no PC e num celular de 320 px: sem erros e a 60 quadros por segundo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Notinha da Dudinha: modelo novo do cupom impresso (4.95)

O dono: "faça uma notinha do cupom fiscal com a Dudinha, no caso, interagindo com a logo PlaySpace e interagindo na assinatura do cliente". Com a prévia aprovada, entra como um modelo novo em Ajustes → Cupom impresso → Modelo do cupom, ao lado do "Especial de Natal".

- **Em cima:** a Dudinha montando o logo PLAY SPACE: ela põe o bloquinho do "Y" no lugar (64 mm, como o castelo de Natal).
- **Na linha da assinatura** (só nas vias em que o responsável assina): a Dudinha com um lápis gigante, no cantinho direito, com a ponta do lápis em cima da linha, como se ela tivesse desenhado a linha. O espaço de assinar continua livre à esquerda.
- **No fim:** um coraçãozinho com duas estrelinhas (no lugar dos flocos de neve). O "NÃO REEMBOLSÁVEL" continua por último.
- As vias sem assinatura (a do cliente, a de pagamento) levam a Dudinha de cima e o coração do fim.
- **Casa Tom:** com o modelo Dudinha, o cupom da Casa Tom sai o de sempre (a Dudinha é da Play).
- Vale o ano todo (não tem nada de Natal). Só o gestor muda o modelo, e vale para todos os aparelhos, como o de Natal.
- Os desenhos saem só em preto, já na resolução da impressora (8 pontos por mm, 1 ponto do desenho = 1 ponto da impressora), como os de Natal. No tamanho Econômico e no cupom apertado (várias crianças), os desenhos saem ou diminuem do mesmo jeito que os de Natal.

No servidor: `cupomTema` aceita `dudinha` (além de `normal` e `natal`). Na reimpressão os desenhos são guardados como `{NAT_topoDuda}`, `{NAT_peDuda}` e `{NAT_fimDuda}`.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Reabrir fora do prazo: só o gestor, com o horário de entrada ou com o horário atual (4.94)

O dono, depois de uma criança que ficou como "fechada" 8 minutos depois de entrar: "fora da tolerância ... tem que ter reabrir com ... dois botões, reabrir com horário atual e reabrir com horário de entrada. E essa opção só o gestor pode ver, só ele pode clicar. E o reabrir dentro da tolerância, o operador pode fazer. Mas tenha certeza que nenhum outro botão ele pode reabrir fora da tolerância, só dentro."

- **Dentro do prazo** (Ajustes → reabrir, 30 min de fábrica): a equipe reabre como antes, com o horário de entrada. O tempo continua desde a entrada.
- **Fora do prazo** (no mesmo dia): só o gestor vê e só o gestor clica. Na ficha aparecem dois botões:
  - **Reabrir com horário de entrada:** o tempo continua desde a entrada, como se a criança não tivesse saído. O tempo fora conta.
  - **Reabrir com horário atual:** a saída é desfeita e o tempo fora (da saída até agora) **não conta**. O que a criança brincou antes soma com o tempo a partir de agora, numa visita só. O que foi debitado volta para o saldo e a conta é feita uma vez, na saída.
- Em **Finalizados do dia**, o botão "Reabrir · gestor" abre a folha com os dois jeitos.
- A folha mostra a conta de cada jeito antes de confirmar. Fica anotado em Hoje na recepção: "COM O HORÁRIO ATUAL" ou "com o horário de entrada", "REABERTA FORA DO PRAZO", com o nome do gestor. Na saída, a linha diz quanto tempo fora não contou.
- **Nenhum outro caminho reabre fora do prazo:** o servidor recusa o horário atual para quem não é o gestor (e dentro do prazo, para todos), recusa o reabrir fora do prazo para quem não é o gestor, e o Desfazer de uma saída só vale para quem não é o gestor dentro do prazo de reabrir (hoje o Desfazer já é só do gestor).

No servidor: coluna nova `fora_seg` em `criancas` (o tempo fora que não conta, enquanto a visita corre) e em `visitas` (depois da saída). `minutosDaVisita`, `minDentro` e `corrigirSaida` tiram esse tempo; a entrada e a saída zeram o da criança; a ação `reabrir_visita` recebe `modo` (`entrada` ou `atual`). A tela recebe `fora` (segundos) na criança e em cada visita.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Fotos, vídeos e stories do Instagram dentro do sistema (4.93)

O dono, com o print de uma conversa do Insta: "no Insta e Whats por dentro do sistema não consigo ver foto que enviam". E o aviso que apareceu ao responder: "This API key has read-only permission".

- **Instagram:** o story em que o cliente marca a loja e o post compartilhado chegavam como "Mensagem que não dá para mostrar aqui". Agora aparecem como foto (ou vídeo, quando o story é vídeo). As fotos e os stories abrem sozinhos quando aparecem na tela, como no WhatsApp; o vídeo abre com um toque.
- **Pelo servidor:** o link que vem do Instagram vence em pouco tempo (o do story, em 24 h). O servidor baixa a foto, pede um link novo ao Zernio quando o velho venceu e guarda uma cópia na primeira vez que alguém abre (em `insta-midia/`, na pasta dos dados, fechada para a internet). Depois abre sempre daqui, mesmo quando o story já sumiu.
- Quando não dá mais (o story sumiu antes de alguém abrir): "Esta foto ou vídeo já saiu do Instagram (o story some em 24 h). Veja no celular da loja."
- **Reel e post compartilhados** são só um link: aparece o botão "Ver o reel no Instagram" (ou "Ver o post"), que abre no Instagram.
- A resposta a um story mostra também o story.
- **Responder pelo Insta com a chave só de leitura:** o aviso agora diz o que fazer: no zernio.com, em API Keys, criar uma chave de leitura e escrita (Read & Write) e colar em Insta → Contas.
- **WhatsApp:** sem mudança. Conferido no sistema: as 36 fotos das conversas abriram (no servidor, em cerca de 1 s cada).
- Servidor: ação nova `ig_midia` (a foto, o vídeo ou o story de uma mensagem do Instagram, como a `zap_midia` do WhatsApp).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Não respondidas e Resolvidas na lateral do WhatsApp (4.92)

O dono: "Coloque no campo wpp na lateral conversas não respondidas e finalizadas e resolvidas".

- **Na lateral do WhatsApp** (app da Duda e Insta, no computador e no iPad), entre Conversas e Conectar:
  - **Não respondidas**, com o reloginho e o número em vermelho de quem está esperando resposta. Abre as Conversas já no filtro Aguardando, quem espera há mais tempo em cima.
  - **Resolvidas**, com o check verde: as conversas finalizadas com o check, a última resolvida em cima. Cada linha mostra "Resolvida por … · hora". Tocar no check verde desfaz e a conversa volta para Não respondidas.
  - O número e o item aceso se acertam sozinhos (ao marcar o check, ao chegar mensagem nova e a cada 30 s). Tocar em **Conversas** na lateral volta para todas.
- **No celular** a barra de baixo continua com 4 botões; as Resolvidas ficam na aba nova **Resolvidas** das Conversas (ao lado de Respondidas).
- Servidor: a conversa agora diz também quando foi resolvida (`resolvidaEm`, de `resolvida_em`), para pôr a mais recente em cima.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cupom mágico na conversa do WhatsApp, o check de Resolvida e as abas Novas e Respondidas (4.91)

O dono: "Chat coloca o cupom mágico ao lado de tabela no wpp" e, com o print da conversa: "O cupom dourado aqui também já pode puxar nome e telefone". Com o print das abas das Conversas: "Aqui tem que ter novas conversas e respondidos". E com o print da aba WhatsApp: "Chat quero opção de marcar a conversa como resolvido coloca um check ao lado".

- **Cupom mágico na conversa**: o 4º botão, dourado, ao lado de Dia de Princesa, Convite e Tabelas (app da Duda e Insta, só nas conversas do WhatsApp). No celular os 4 ficam lado a lado, com o desenho em cima e o nome embaixo; no computador, numa fileira.
  - Só aparece para quem tem a chave do cupom mágico (ou o app da Duda); o servidor recusa os outros.
  - A janela já vem com o **nome** (o da criança, quando a conversa está ligada a um cadastro do Play Space; se não, o nome da conversa) e o **WhatsApp do cliente** (o número da conversa, que não precisa digitar). Escolhe o tempo de brincadeira (30 min a 4 h), por quanto tempo vale (1, 3 ou 6 meses, ou sem prazo) e o recado, se quiser.
  - **Criar e mandar** cria o cupom (igual ao do alto da Duda, com o telefone guardado para achar na recepção) e manda o bilhete dourado como foto na conversa, com o texto e o código embaixo. Se o envio falhar, a janela mostra o cupom já criado e manda o mesmo de novo, sem criar outro.
- **O check de Resolvida**: um círculo ao lado de cada conversa que está esperando resposta (na aba WhatsApp, na lista das Conversas e no Painel) e o botão **Marcar resolvida** no alto da conversa aberta.
  - Tocar no check deixa ele verde: a conversa sai do "Esperando resposta" e do Aguardando, sem precisar responder (ex.: o cliente mandou "obrigado" ou já agendou a visita). Aparece o aviso com **Desfazer**; tocar de novo no check verde também desfaz.
  - Se o cliente escrever de novo, a conversa volta sozinha para "Esperando resposta".
  - Guarda quem marcou e quando. No Painel aparece "Resolvida por …", conta à parte ("· 1 resolvida") e não entra no tempo de resposta.
- **Abas novas nas Conversas**: **Novas** (quem começou a conversar nos últimos 7 dias, a mais nova em cima, com o número em azul) e **Respondidas** (quem já teve resposta ou foi marcada como resolvida). A ordem fica: Todas, Não lidas, Aguardando, Novas, Respondidas, Excluídas.
- Corrigido: na lista das Conversas aparecia um número solto depois do nome (1, 2, 3…); era a posição da linha, não quer dizer nada, e não aparece mais.
- Servidor: em `cv_conversas`, as colunas `resolvida_em`, `resolvida_por`, `primeira_em` (quando a conversa começou; preenchida sozinha nas conversas que já existiam) e `mudou_em` (as outras telas se acertam em até 12 s). `cupom_criar` e `resolver` em `api/conversas.php`; `cvResolver()`, `cvSem()` e `cvVez()` em `api/conversas-lib.php`. O cupom usa `cmagCriar()` e sai pelo mesmo envio de foto do WhatsApp (`zap_enviar_img`).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A lixeirinha no cantinho de cada mensagem e a aba Excluídas (4.90)

O dono: "Outra coisa, chat, eu quero um botão de lixeirinha caso elas queiram excluir algum tipo de mensagem. E ele vai ficar numa aba excluídos." E depois, com o print da conversa no computador: "Eu quero uma lixeirinha no cantinho para me poder excluir a mensagem quando for preciso."

- **A lixeirinha** fica no cantinho de cada mensagem da conversa (app da Duda e Insta), do lado de fora do balão, no alto: à esquerda nas mensagens da loja e à direita nas do cliente. Fica clarinha e acende quando o mouse passa por cima; no celular, é só tocar.
- Tocar abre **"Apagar a mensagem?"** com a mensagem em cima e as opções:
  - **Apagar para todos** (só nas mensagens que a loja mandou pelo WhatsApp, nos 2 primeiros dias): some também do WhatsApp do cliente; lá aparece "Mensagem apagada", como quando se apaga no celular.
  - **Tirar só daqui**: some só do sistema; no WhatsApp continua.
  - A mensagem do cliente (e a do Instagram) só sai daqui: no WhatsApp ou no Instagram dele continua. Depois de 2 dias a da loja também só sai daqui (o WhatsApp não deixa mais apagar para o cliente), e a janela avisa.
- **Nada se perde**: a mensagem que sai vai para a aba **Excluídas** (ao lado de Aguardando, com o número em cinza). Lá aparece de quem era a conversa, a mensagem, se foi "Apagada para todos" ou "Tirada daqui", quem apagou e quando. **Trazer de volta** põe a mensagem de novo na conversa (a que foi apagada para todos volta só aqui, com o aviso "apagada para o cliente"). Tocar na linha abre a conversa.
- A conversa fica certa sozinha: o resumo na lista, o "Aguardando" e o Painel deixam de contar a mensagem que saiu (apagar a mensagem de um cliente que só mandou propaganda tira ele do Aguardando). As outras telas abertas (outro celular, o computador) se acertam na próxima olhada (até 12 s). A conferência do WhatsApp não traz de volta o que foi apagado.
- Servidor: em `cv_mensagens`, as colunas `apagada_em`, `apagada_por`, `apagada_todos` e `mudou_em` (a mensagem fica guardada, só marcada). `msg_apagar`, `msg_voltar` e `excluidas` em `api/conversas.php`; `cvMsgApagar()`, `cvMsgVoltar()`, `cvExcluidas()` e `cvExclConta()` em `api/conversas-lib.php`. Apagar para todos usa a Evolution (`DELETE /chat/deleteMessageForEveryone/{instância}`, com o número da mensagem, o número do cliente e `fromMe`); só sai quando o número da mensagem veio do WhatsApp (se não veio, a janela avisa e dá para tirar só daqui).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Tabelas na conversa do WhatsApp: todos os PDFs com o nome, toca e manda (4.89)

O dono: "Depois aqui eu também quero a parte escrito tabelas, onde vai ter todos os PDFs que a gente refez. Aí você pode anexar todos aí." "A gente fez, se não me engano, uns 3, 4 dias atrás, com preço de festa, preço de não sei o que." E antes: "Aí abre a tabela e ela clica e envia na mensagem."

- **Botão Tabelas na conversa do WhatsApp** (app da Duda e Insta), em pêssego, ao lado do Dia de Princesa e do Convite, em cima da caixa de resposta. Os 3 botões cabem lado a lado em todas as telas: no celular estreito (até 360 px) e na coluna da conversa do iPad o primeiro vira só "Princesa".
- Abre a janela **Tabelas** com os 8 PDFs, cada um com o nome, o que tem e quantas páginas: Festas · Nossos valores; Dia de Princesa; Recreação · Pacotes de horas; Pacotes de horas · a conta; Festa tematizada · Nossos temas; Cardápio Leca Teca; Tabela de medidas · fantasias; Catálogo de Natal · Casa Tom (17 páginas, 7,7 MB).
- **Tocar na tabela manda o PDF na hora** para o cliente da conversa, pelo número da conversa, com o nome do arquivo ("Play Space - Festas - Nossos valores.pdf") e uma legenda curta. O PDF aparece na conversa como documento mandado pela loja e a conversa conta como respondida. Tocar duas vezes não manda duas vezes. **Ver** abre o PDF antes de mandar.
- Os PDFs ficam em `playspace/tabelas/` e a lista (nome, descrição, nome do arquivo no WhatsApp, legenda, cor, páginas) em `playspace/tabelas/tabelas.json`. Para pôr uma tabela nova: o PDF na pasta (nome em minúsculas, sem acento, com hífen) e uma linha no `tabelas.json`. A atualização do Play Space leva os PDFs junto.
- Servidor: o mesmo da 4.87 (`tabelas` e `zap_tabela` em `api/conversas.php`; `tabelasLista()` e `zapEnviarTabela()` em `api/conversas-lib.php`, que manda pela Evolution com `sendMedia`, documento). O botão Dia de Princesa continua igual e usa o mesmo envio.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Convite no alto do app da Duda e na conversa do WhatsApp: escolhe a festa e já manda (4.88)

O dono: "Aqui faltam lá em cima o convite, a opção convite." "Aí tem que ter tanta conversa quanto aí, lá em cima, do lado do cupom mágico." "Você pode colocar do lado desse dia de princesa. O convite do K-pop, o convite, né? Aí lá ela seleciona K-pop e já manda automaticamente na conversa. Entendeu? Essa automação, essa agilidade nisso, de poder fazer as coisas direto pela conversa aí."

- **Botão Convite no alto do app da Duda**, em lilás, logo depois do Cupom (também no Menu, em "Presente"). Abre a folha **Convite**: as festas abertas (as mesmas do botão Convite do Play Space, cadastradas nas Configurações > Convites; as que ainda vão acontecer ou estão sem data), com a K-pop em primeiro e já escolhida. Embaixo: para quem é o convite, o WhatsApp do cliente (opcional), "Mostrar o valor" ou "Sem o valor" e um recado (opcional).
- **Gerar o convite** desenha a imagem (1080 × 1350, o mesmo desenho do Convite do Play Space: a K-pop no palco com os lightsticks, as outras festas em tons pastel com balões). Depois: Baixar a imagem, Baixar o PDF, Copiar a mensagem, Abrir no meu WhatsApp e **Mandar direto no WhatsApp do cliente**: escolhe o número da loja (só os ligados) e "Enviar no WhatsApp" manda a imagem com a mensagem pelo servidor, sem abrir o WhatsApp. Tocar duas vezes não manda duas vezes.
- **Botão Convite na conversa do WhatsApp** (app da Duda e Insta), ao lado do Dia de Princesa, em cima da caixa de resposta. Abre "Mandar o convite" com as festas (K-pop em primeiro); **tocar na festa manda o convite na hora** para o cliente da conversa, pelo número da conversa: a imagem com a legenda (festa, dia, horário, unidade e os valores de 1 criança e do duplo). O convite aparece na conversa como foto mandada pela loja e a conversa conta como respondida. Tocar duas vezes não manda duas vezes.
- **O alto do app da Duda com os 4 botões** (Pacotes, Cupom, Convite, Exportar) sem apertar o nome "duda.": o nome nunca corta e o subtítulo fica numa linha só. No computador os nomes inteiros; até 1000 px "Cupom" em vez de "Cupom mágico"; até 900 px "Exportar"; no tablet (521 a 820 px) o ícone com o nome pequeno embaixo; no celular só os ícones, cada um na sua cor (Pacotes branco, Cupom dourado, Convite lilás com o envelope, Exportar vermelho).
- Servidor: `festas_convite` e `zap_enviar_img` em `api/conversas.php` (só o envio da imagem aceita até 12 MB); `duda_convites`, `duda_zap_numeros` e `duda_zap_enviar` em `financas/api.php`; `convitesAbertos()` em `api/lib.php`; `cvEnviarImagem()` em `api/conversas-lib.php` confere a imagem (JPEG ou PNG, até 6 MB, imagem inteira; se chegar quebrada: "A imagem não chegou inteira. Gere de novo e tente outra vez.") e manda pela Evolution (`sendMedia`, imagem). O desenho fica em `Duda/convite.js`, o mesmo para o app da Duda e o Insta.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O WhatsApp mostra todas as mensagens, conta a resposta dada no celular e manda o Dia de Princesa (4.87)

O dono: "exemplo, o Uber mandou uma mensagem e ela não consegue visualizar lá. Ela tem que conseguir visualizar todas as mensagens, seja áudio, seja imagem, seja o telefone que respondeu." "Se eu respondo por fora do sistema, no WhatsApp, ele não conta como respondido, ele tem que contar." "Dia de princesa? Tem que ter um botãozinho lá também, dia de princesa, que aí ele vai mandar, tipo, um materialzinho do dia de princesa, que é o que tem no site. [...] ela clica em dia de princesa e já manda o PDF pro pai ter ciência do que tem no dia de princesa."

- **Mensagens de empresas** (Uber, bancos, lojas): o WhatsApp manda essas mensagens "embrulhadas" (modelo com botões, lista, cartão com link, código para copiar). Agora o servidor abre o embrulho e mostra o texto, os nomes dos botões e os links (dá para tocar). Também aparecem: contato, localização (com link do mapa), enquete, evento, pedido, produto, convite de grupo, pagamento e chamada perdida. O que mesmo assim não der para mostrar aparece como "Mensagem que não dá para mostrar aqui · veja no celular da loja", em vez de ficar em branco. Reação e mensagem apagada não viram balão.
- **As mensagens antigas que estavam em branco** são lidas de novo na próxima conferência (o servidor troca o texto vazio pelo texto certo, sem duplicar).
- **Áudio, foto, figurinha, vídeo e documento no WhatsApp da Duda**: foto e figurinha abrem sozinhas quando chegam perto da tela (no máximo 2 de cada vez); tocar na foto abre grande. Áudio e vídeo abrem e tocam ao tocar. Documento (PDF etc.) abre num link assinado que vale algumas horas (`api/zap-doc.php`); PDF, imagem e texto abrem na hora, o resto baixa como arquivo (nunca abre como página). Na aba WhatsApp do gestor o documento ganhou o link "Abrir o documento".
- **Resposta dada no celular conta como respondida**: o servidor confere no WhatsApp (Evolution) as mensagens que saíram do celular da loja e guarda como resposta da loja. Confere sozinho a cada 90 segundos enquanto alguém está com o sistema ou o Insta aberto, e na hora a conversa que está aberta. A conversa sai de "Esperando resposta" e a última mensagem vira "Loja: ...".
- **Número escondido do WhatsApp (LID)**: quando a resposta do celular chega com o endereço que esconde o telefone, ela é ligada à conversa do telefone assim que o WhatsApp mostra os dois juntos; se tinha virado uma conversa separada, as duas viram uma só (coluna `lid` em `cv_conversas`).
- **Botão Dia de Princesa** na conversa do WhatsApp (app da Duda e Insta), em cima da caixa de resposta: mostra o material (dá para ver o PDF antes) e "Mandar agora" manda o PDF "Play Space - Dia de Princesa.pdf" com a legenda "👑 Dia de Princesa no Play Space: tudo o que tem no dia e os valores." pelo número da conversa. Tocar duas vezes não manda duas vezes.
- O material fica em `playspace/tabelas/` (`dia-de-princesa.pdf` e a lista `tabelas.json`, com nome, legenda e nome do arquivo no envio). É o mesmo conteúdo e os mesmos valores do site; para trocar o material, troque o PDF com o mesmo nome.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O WhatsApp da Duda mais fácil: qual número, quem está sem resposta e trocar de número (4.86)

O dono: "Chat, eu tô achando a parte do WhatsApp um pouco confusa. Você consegue deixar mais fácil, visual, de entender qual WhatsApp eu tô, quem ficou sem resposta? Tipo, trocar de WhatsApp, trocar um número SDR pra Anália Franco."

- **Cada número tem a sua cor e a sua sigla**, sempre com o nome junto: Anália Franco (AF, roxo), Morumbi (MO, azul), Casa Tom (CT, verde-azulado), SDR (SDR, cinza-azulado) e os outros (ex.: Financeiro, FI, marrom). A sigla é um quadradinho (a bolinha redonda é sempre a pessoa que mandou mensagem).
- **No alto, fixa ao rolar, a fileira "qual WhatsApp"**: Todos e os 5 números. Cada um com a bolinha de quantos estão esperando resposta (vermelha com alguém há 1 hora ou mais, amarela com menos de 1 hora, ✓ verde quando ninguém espera). Para trocar do SDR para a Anália Franco é um toque. No celular também troca arrastando o dedo para o lado em cima da lista. O app lembra o último número escolhido enquanto estiver aberto.
- **Um número de cada vez**: em cima, grande e na cor dele, "Você está no WhatsApp Anália Franco", com o telefone e Conectado/Desconectado (desconectado aparece um aviso vermelho com "Ligar de novo"). Embaixo, primeiro **Esperando resposta** (quem espera há mais tempo em cima) e depois **Já respondidas**.
- **Todos**: um quadro por número ("2 esperando resposta", "✓ Ninguém esperando", "Desconectado"); tocar no quadro entra no número. Embaixo, todo mundo que espera resposta nos 5 números, cada conversa com a etiqueta colorida do número dela.
- **Na conversa**, a faixa de cima diz "WhatsApp Anália Franco" na cor do número e "Conversa 2 de 12", com as setas.
- A barra de baixo do WhatsApp tem o nome embaixo de cada ícone (WhatsApps, Conversas, Conectar, Avisos); o Painel saiu daqui porque a tela dos números já mostra tudo.
- "Esperando resposta" é quem mandou a última mensagem e ainda não teve resposta, até 7 dias (o mesmo critério do resto do Insta). O Hoje / 7 dias / 30 dias muda só as contas de respondidas, quem chamou e o tempo de resposta.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O WhatsApp no app da Duda: os 5 números e passar de uma conversa para outra (4.85)

O dono: "Aqui eu preciso que tenha a opção do WhatsApp também." "E ela tem que conseguir visualizar tudo, porque ela é gestora, ela é a dona, então ela tem que ver os 5 WhatsApps." "Eu preciso também, pelo painel da Duda, de uma forma fácil dela visualizar essas conversas e passar de conversas e saber que está na conversa X, na conversa Y ou na conversa Z. Porque ela vai visualizar para um iPhone 18 Pro Max."

- **Botão WhatsApp na barra do app da Duda**, ao lado do Insta, com o ícone verde (no Menu também, em "Redes"). No celular os dois ficam só com o ícone colorido, para os nomes das abas continuarem do mesmo tamanho de antes; no computador aparecem "Instagram" e "WhatsApp" no pé da barra (lado a lado nas telas baixas de notebook, para nenhuma aba ficar escondida).
- **Abre a tela Números**: os 5 WhatsApps da loja de uma vez (Anália Franco, Morumbi, Casa Tom, SDR e os outros que estiverem ligados, até 5), cada um com Conectado/Desconectado, quantos estão sem resposta, respondidas, quem chamou, o tempo médio de resposta, as últimas conversas e "Ver todas as conversas". Em cima: sem resposta, respondidas, chamaram e "4 de 5" números ligados, o período (Hoje, 7 dias, 30 dias) e "Só sem resposta". Uma fileira de botões com o nome de cada número (e a bolinha de quantos esperam) leva direto ao número no celular.
- **Dentro da conversa**, embaixo do nome do cliente: de qual número é a conversa (ex.: "Play Space Anália") e "Conversa 2 de 12", com as setas ‹ e › para ir à anterior e à próxima do mesmo número (ou da lista de onde ela veio). No celular também passa arrastando o dedo de lado em cima das mensagens.
- O Insta do app da Duda agora mostra só o Instagram, e o WhatsApp só o WhatsApp (o mesmo módulo, aberto com `#canal=ig` ou `#canal=wa`). No sistema, o módulo Insta do gestor continua com os dois.
- No servidor nada mudou: o bilhete da Duda já entrava como gestor, e a ação `zap_quadro` (a mesma da aba WhatsApp do gestor) manda os números e as conversas.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Tirar da venda aberta e de "Falta finalizar" sem a senha do gestor (4.84)

O dono (com dois vídeos da recepção): "o operador pode ficar livre nessa parte sem pedir senha".

- **Tirar o que já está na venda aberta** (o − do produto, do carrinho, do convite, do adicional da festa, "Começar do zero"), antes de cobrar: a operadora tira sem a janelinha "Senha do gestor". Trocar o carrinho na venda aberta também (o "Trocar por" não mostra mais o cadeado). Cada tirada continua em Hoje na recepção, em vermelho, com o nome de quem tirou.
- **"Falta finalizar" → "Não vai fazer agora" → Tirar da lista**: sem a senha do gestor. Continua pedindo o nome da atendente e o motivo, fica registrado como atendimento cancelado e a gestora recebe o aviso.
- **Continua só com o gestor**: cancelar a entrada fora da tolerância, trocar o carrinho depois de fechar, desfazer e cancelar a venda.
- A trava fica em `TIRA_LIVRE` (lib.php e src/playspace.html): pôr `false` volta a pedir a senha.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cancelar dentro da tolerância sem a senha do gestor (4.83)

O dono: "as operadoras podem cancelar dentro da tolerância sem precisar pedir a senha do gestor."

- **Cancelar a entrada no prazo** (Ajustes → Regra das horas → "Cancelar a entrada sem cobrar"): a operadora cancela sozinha, com o motivo e o nome da atendente, sem a janelinha "Senha do gestor". Continua indo para a lista de cancelamentos que a supervisão confere.
- **Cancelar a saída do carrinho no prazo** (fusquinha e carrinho de bebê, o mesmo prazo): também sem a senha do gestor. Passou do prazo, o carrinho não se cancela (como antes).
- **Fora da tolerância**, a entrada continua só com o gestor (fica anotada como fora da tolerância).
- **O resto da 4.81 continua igual**: trocar o carrinho, tirar o que já está na venda aberta (menos o pacote, livre desde a 4.82), tirar de "Falta finalizar", desfazer e cancelar a venda seguem só com a senha do gestor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Trocar o pacote na venda aberta sem a senha do gestor (4.82)

O dono: "tire essa parte de senha quando for trocar o pacote ... não precisa de senha para alterar o pacote."

- **Na venda ainda aberta (antes de cobrar)**, marcar e desmarcar o pacote na Lista de pacotes é livre para toda a equipe: não abre a janelinha "Senha do gestor" e não fica anotado em Hoje na recepção.
- **O resto da 4.81 continua igual**: o − do serviço e do produto, tirar o convite, o − do adicional de festa, "começar do zero", a Casa Tom e a troca do carrinho seguem só com a senha do gestor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Só o gestor cancela, tira e troca, com a senha do gestor; e a troca do carrinho antes de cobrar (4.81)

O dono: "de maneira alguma o operador pode cancelar nada, tirar nada. Tem que ser o gestor e tem que pedir senha do gestor quando for cancelar alguma coisa ... eu quero trocar às vezes carrinho fusquinha para carrinho bebê antes de eu fechar. Depois de eu fechar eu também posso reorganizar isso." Ele escolheu: tirar um item da venda aberta, só com a senha do gestor; trocar o carrinho (antes e depois de fechar), só com a senha do gestor.

- **Só o gestor**: cancelar a entrada (nos minutos de tolerância), cancelar a saída do carrinho, trocar o carrinho depois de fechar (o "Trocar o carrinho" da 4.75), tirar de "Falta finalizar" ("Não vai fazer agora"), desfazer e cancelar a venda. Quem não é gestor (operador e supervisor) faz com a **senha do gestor digitada na hora**: ao confirmar, abre por cima da folha a janelinha "Senha do gestor". Vale o PIN de autorização do gestor, se ele tiver um (Conta → PIN); sem PIN, a senha do login dele.
- **A venda ainda aberta (antes de cobrar):** pôr continua livre; tirar passa pela mesma senha: o − do serviço e do produto, desmarcar o pacote (livre desde a 4.82), tirar o convite, o − do adicional de festa, "começar do zero" (com algo escolhido) e, na Casa Tom, o − e o Limpar. Depois da senha, por 2 minutos os outros "tirar" daquele aparelho não pedem de novo. O pacote futuro não muda: ele já vai para o gestor aprovar.
- **Trocar o carrinho na venda aberta:** a linha do carrinho escolhido (fusquinha ou bebê) ganha "Trocar por CARRINHO DE BEBÊ" (ou "Trocar um por", com 2 ou mais). Um por toque; quem não é gestor vê o cadeado "senha do gestor". Depois de fechar, a troca é a da 4.75, também com a senha.
- **Tudo fica anotado** em Hoje na recepção com quem fez e o nome do gestor da senha ("… por ANA (login ana) · senha do gestor CAMILA"). Tirar da venda aberta aparece em vermelho, com "antes de cobrar"; a troca na venda aberta aparece como alteração ("TROCADO NA VENDA: CARRINHO FUSQUINHA → CARRINHO DE BEBÊ").
- **O gestor logado** faz tudo direto, sem janelinha e sem o cadeado.
- **A senha errada** fica na janelinha ("A senha (ou o PIN) não confere com a do gestor."), o campo esvazia e nada muda. Oito senhas erradas em 15 minutos param por 15 minutos, como nos outros pedidos. "Deixar como estava" fecha sem mudar nada.
- **Ajustes → Regra das horas:** "Quem desfaz ou cancela" virou um aviso travado, "Só o gestor". A escolha antiga (gestor e supervisor, toda a equipe) fica guardada, sem valer.
- **O servidor também confere** (um aparelho com a versão antiga não passa): `cancelar_entrada`, `devolver` com `cancelar`, `alug_trocar` e `pendente_tirar` respondem `senha_gestor` para quem não é gestor e só seguem com `senha_gestor` certa; a ação nova `venda_tirou` anota o que saiu da venda aberta. A trava fica em um lugar: `CANCELA_SO_GESTOR` (na tela e em `lib.php`).
- De quebra: o botão "Registrar a saída de 2 carrinhos · acerta na devolução" quebra a linha em vez de cortar o texto (celular e computador).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota fiscal só pelo gestor (4.80)

O dono: "trava a nota fiscal. Eu não quero que o operador possa emitir mais, só o gestor ... não pode parecer uma mensagem de erro quando elas forem gerarem ... a gente vai reestruturar esse processo porque o nosso imposto dobrou".

- **Só o gestor emite a nota fiscal**: a nota de serviço do Play Space (a da compra, a nota junta e a nota com outro valor) e a nota de produto da Casa Tom (NF-e). Supervisor e operador não emitem mais.
- **Para a equipe, sem cara de erro:** o botão NF continua no histórico, nos Finalizados do dia e na linha de quem está no espaço, mas neutro (sem o vermelho de "falta emitir"). Tocar nele abre a folha da nota com a compra e um aviso calmo: "**A nota fiscal agora fica com o gestor.** Pode seguir com o atendimento normalmente: o gestor cuida da nota." Sem campos, sem o botão Emitir, sem os links "Nota com outro valor" e "Juntar".
- **A nota que já foi emitida a equipe ainda vê** (verde, com o número), imprime e manda no WhatsApp, como antes.
- **O gestor não muda nada:** emite, corrige o número, desfaz e cancela como antes. O NF continua vermelho para ele quando falta emitir.
- **O servidor também recusa** (um aparelho com a versão antiga): abrir nota (`pedido_criar` do tipo `nf`), marcar o número (`nf_emitida`) e guardar a nota com outro valor (`nf_livre`) só com o login do gestor; para os outros a resposta é "A nota fiscal agora fica com o gestor. Pode seguir normalmente." O aviso de "notas que esperam o número" também só chega ao gestor.
- Para liberar de novo para a equipe, é só pedir: a trava fica em um lugar (`nfSoGestor` na tela e `NF_SO_GESTOR` no servidor).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A forma de pagamento no histórico do cliente, e o Bater caixa sem arrastar pro lado (4.79)

O dono: "no histórico do cliente tem que aparecer a forma de pagamento" e "quando eu vou bater caixa, tá muito largo, tipo, eu tenho que arrastar pro lado. Ou faça maior a caixinha ... ou coloque o valor sem eu ter que arrastar".

- **No Histórico do cliente → Compras:** cada compra tem agora a linha **Pagamento:** à parte, em destaque (antes a forma ia no fim do texto cinza, junto com a data e quem lançou). Exemplos: "Pagamento: Pix", "Pagamento: Crédito em 4x", "Pagamento: Pix R$ 200 + Dinheiro R$ 680".
- O que ainda não foi pago aparece em **vermelho**: "Pagamento: A RECEBER" (e, se foi paga uma parte, o que já entrou e o que falta). Quem está no espaço: "ACERTA NA SAÍDA".
- A linha não some: a compra sem cobrança diz "sem cobrança" (ou "voucher · sem cobrança"), a do sistema anterior diz "do sistema anterior (a forma não veio)" e a que ficou sem forma diz "nenhuma forma registrada".
- **No Bater caixa:** a caixinha da notinha ficou larga, e o valor cabe inteiro sem arrastar pro lado. No celular fica uma forma por linha (a caixinha na largura da tela); no computador e no tablet, duas por linha. O nome da forma e o valor do sistema ficam na mesma linha, e o valor do sistema não sai mais do quadro. O "Notinha: R$ 0,00" aparece inteiro.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O convite duplo (duas crianças), e o duplo de R$ 490 no K-pop (4.78)

O dono: "convite duplo e 490, coloca essa opção também no evento K-pop".

- **Nas Configurações → Convites das festas:** a festa tem agora dois valores, **Convite (1 criança)** e **Convite duplo (2 crianças)**. Sem o valor do duplo, a festa não tem convite duplo. Mudar o valor fica anotado em Hoje na recepção ("convite duplo R$ 490").
- **A FESTA K-POP já vem com o duplo a R$ 490** (a atualização põe sozinha; o gestor muda quando quiser). Se o convite de 1 criança do K-pop ainda estiver sem valor, o gestor põe nos Ajustes (no flyer, R$ 290).
- **Na venda (botão Convite → Vender convite):** embaixo do convite aparecem dois botões, **1 criança · R$ 290** e **Duplo · 2 crianças · R$ 490**. No Duplo, a tela pergunta **quem é a segunda criança**: toque no nome de uma criança da mesma família (irmã, primo) ou escreva o nome (o cadastro dela pode ser feito no dia, na entrada). Sem a segunda criança, a venda não passa ("Falta a 2ª criança do convite duplo").
- **Depois da venda:** é uma venda só (R$ 490, CONVITE DE EVENTO, à parte da Play) e **as duas crianças entram na lista da festa**, cada uma com metade do valor (R$ 245). No dia, cada uma dá a entrada pela lista, como sempre. Se a venda for cancelada, as duas saem da lista.
- O servidor confere tudo de novo: o valor do duplo, que a segunda criança é outra e que nenhuma das duas já está na lista da festa.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O produto do pacote somado na linha do pacote, e o produto que só vende com pacote (4.77)

O dono: "o produto, aquele produto que tá embaixo, que é lançado junto com o pacote, ele tem que se somar ao valor do pacote ... E ele só pode ser vendido junto com o pacote".

- **No histórico do cliente (Compras):** o produto vendido junto com o pacote (na mesma venda, a mesma regra da nota fiscal do pacote) não tem mais uma linha só dele. Ele aparece **dentro da linha do pacote**, embaixo do nome ("+ PELÚCIA · R$ 170 · vai junto com o pacote"), e o valor da direita é o **cheio dos dois** somados (R$ 820 + R$ 170 = R$ 990). O desconto, o cobrado e o pagamento também somam os dois: no exemplo da foto, uma linha só com "desconto de R$ 10 · cobrado R$ 980". A lixeira do produto fica do lado dele, para o lançado errado.
- **Produto "só com pacote":** no cadastro do produto (Configurações → Produtos), a marcação nova **"Só vende junto com um pacote de horas"**. Marcado:
  - no atendimento, o produto mostra a etiqueta verde **"só com pacote"**; ao tocar nele sem um pacote na venda, a tela avisa;
  - a venda com ele e **sem um pacote de horas** não passa: "… só é vendido junto com um pacote de horas. Ponha o pacote na mesma venda." (a tela e o servidor conferem);
  - com o pacote na mesma venda, passa normal e, no histórico, entra na linha do pacote.
  - Mudar a marcação fica anotado em Hoje na recepção (como o estoque e o valor).
- **O que fazer:** o gestor abre o produto que vai com o pacote (ex.: a pelúcia), marca "Só vende junto com um pacote de horas" e salva.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O valor cheio da compra, com o desconto à parte (4.76)

O dono (com a foto do histórico do cliente: um pacote de 10 horas por R$ 811,72 com "desconto de R$ 8,28" e uma pelúcia por R$ 168,28 com "desconto de R$ 1,72"): "eu preciso ajustar esse valor, que ele venha cheio ... ele tem que vir completo, principalmente pro financeiro".

- **O que era:** o sistema **não desconta imposto nem nota fiscal**. Aqueles centavos são um desconto dado na compra (pelo gestor, ou pedido e autorizado): R$ 10 na compra inteira, repartidos entre os itens pelo valor de cada um (R$ 8,28 + R$ 1,72). A tela mostrava o valor já com o desconto, por isso aparecia o pacote "quebrado".
- **Agora, no histórico do cliente (Compras):** o valor da direita é o **cheio** (o preço de verdade: R$ 820 e R$ 170 no exemplo). Embaixo, numa linha laranja à parte: **"desconto de R$ 8,28 (parte dos R$ 10 de desconto da compra) · motivo · cobrado R$ 811,72"**.
- **A recreação avulsa de uma visita** segue o mesmo jeito (valor cheio + a linha do desconto e do cobrado).
- **O relatório do cliente** (tela, cupom e planilha) mostra o valor cheio de cada movimento; a planilha ganhou as colunas **Valor cheio**, **Desconto** e **Valor cobrado**. O "Pago no período" continua sendo o dinheiro que entrou.
- **A venda da festa:** cada parte com o valor cheio e a linha do desconto; antes do total, a linha **Desconto − R$ X**; o total da festa continua sendo o cobrado.
- **O que não muda:** o caixa, os Finalizados do dia, o "Pagou ao todo" e as contas do financeiro seguem com o dinheiro que entrou de verdade (o cobrado). O desconto continua sendo só do gestor, ou pedido e autorizado.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Trocar o carrinho na devolução: fusquinha ↔ de bebê, com a conta certa (4.75)

O dono: "no sistema antigo ... eu podia trocar o convênio ... o cliente colocou o carrinho fusquinha, só que quando ele veio entregar, ele tinha pego de bebê ... A mesma coisa no fusquinha ... 30 foi registrado já na entrada como carrinho de bebê e os outros 15 eu cobrei depois". Agora a saída registrada com o carrinho errado troca para o certo antes da devolução, e a devolução cobra a conta do carrinho certo.

- **Onde fica:** na folha da devolução (a de pagar e a de "pago na entrada") e na conta do responsável (um link por carrinho): **"Era outro carrinho? · trocar para …"**. Abre a folha **Trocar o carrinho**, com o carrinho da saída, o certo (o que a unidade tem) e o que a devolução vai cobrar com ele. Pede o nome da atendente (como o cancelar). Depois da troca, volta para a mesma folha, já com a conta nova.
- **A conta, para cada caso:**
  - **saiu como fusquinha, era o de bebê:** cada carrinho vale o preço do dia do de bebê (R$ 30); a devolução cobra isso, em vez do tempo;
  - **saiu como de bebê sem pagar, era o fusquinha:** vira fusquinha em aberto (um por carrinho), cobrado pelo tempo fora na devolução, como se tivesse saído assim;
  - **saiu como de bebê e pagou na entrada, era o fusquinha:** o pago vira tempo comprado do fusquinha (R$ 30 com R$ 15 a cada 30 min = 1h). A devolução cobra só o tempo a mais: ficou 1h25, cobra mais R$ 15 (o exemplo do dono: R$ 30 na entrada + R$ 15 na volta = R$ 45). Dentro da 1h, a folha confirma "pago na entrada" e não cobra nada.
- **Nada é devolvido ao cliente:** a conta nova nunca fica abaixo do que já foi pago na entrada (nem do desconto que já foi dado).
- **Quando não dá:**
  - saíram 2 ou mais carrinhos de bebê **já pagos** e eram fusquinhas (a troca para o fusquinha pago é de um carrinho só): a opção aparece desligada, com o motivo;
  - a criança também está com o carrinho certo fora da loja;
  - o fusquinha vendido por tempo comprado (a regra de antes da 1.20) que teve mais tempo vendido depois.
- **Fica registrado:** a linha do dia "CARRINHO FUSQUINHA trocado para CARRINHO DE BEBÊ (saiu às HH:MM) · falta receber R$ 30 na devolução · por NOME". A venda passa a ter o nome do carrinho certo (nos relatórios, conta como ele). Errou a troca? É só trocar de volta.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cupom mágico: o sistema confirma sozinho quem veio, sem perguntar (4.74)

O dono, vendo o amarelo "Veio?" do 4.73: "Pq tá perguntando se foi, quero que você tenha certeza comparando com o sistema". Agora não tem mais pergunta nem amarelo: o sistema confere e só pinta de verde quando tem certeza.

- **Confirmado pelo sistema (verde, como usado):** o cupom que ninguém digitou (valendo ou vencido) fica usado sozinho quando, depois que ele foi criado e antes de vencer, entrou ou comprou alguém:
  - **da família do telefone do cupom:** o mesmo final de 8 números no telefone (ou no segundo telefone) do cadastro, como os irmãos; ou
  - **com o nome completo do cupom** (nome e sobrenome iguais, sem acento) na criança ou no responsável de um **cadastro feito depois do cupom**.
  - O dia que vale é o primeiro dia em que ela veio. As compras da família contam dali em diante, como no cupom digitado.
- **O que não conta mais:** só o primeiro nome e nome parecido ("THAISB" e "THAIS"). Para esses, o gestor (ou quem cria cupons) procura e marca à mão, como no 4.73.
- **Cada vinda vale para um cupom só:**
  - o dia em que a família usou outro cupom (digitado ou marcado) não confirma este;
  - dois cupons do mesmo telefone não ficam com o mesmo dia: o mais antigo escolhe primeiro;
  - se a criança estava no espaço quando o cupom foi criado (o presente para a próxima vez), a saída e o pagamento daquele dia não contam.
- **Na lista:** o cupom fica verde com a etiqueta "Usado DD/MM às HH:MM · NOME" e a linha "Confirmado pelo sistema · mesmo telefone do cupom" (ou "mesmo nome completo do cupom, cadastro novo"). Os filtros ficam Todos, Usados e Valendo.
- **No cupom aberto:** a caixa verde "Confirmado pelo sistema" diz quem veio, quando, em que unidade e por quê.
  - No que continua valendo, aparece "Ninguém com o telefone deste cupom veio depois que ele foi criado" e a busca à mão.
  - A marcação à mão e o Desmarcar continuam iguais.
- **Nada é gravado:** a confirmação é feita na hora, sempre a partir das entradas e compras. Se depois a recepção digitar o código, ele é aceito e o digitado passa a valer. A recepção não barra o cliente por uma confirmação do sistema.
- No **app da Duda**, a lista e o cupom aberto mostram o mesmo verde e o "Confirmado pelo sistema".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cupom mágico: quem veio sem digitar o código (4.73)

O dono, com a lista do Cupom mágico toda "Valendo": "Já teve cliente que veio e usou ... que comprou o pacote de horas, só que lá não tá aparecendo. Filtre pelo telefone também." O verde do 4.70 só aparece quando a recepção digita o código; quando a hora é dada sem digitar, o sistema não sabia.

- **Parece que veio (amarelo):** para cada cupom que ninguém usou no sistema (valendo ou vencido), o servidor procura quem veio depois que o cupom foi criado (e antes de vencer):
  - **pelo telefone do cupom:** o mesmo final de 8 números no telefone (ou no segundo telefone) do cadastro, como já se acham os irmãos. Vale para cliente novo ou antigo;
  - **pelo nome**, só se nenhum telefone bateu: a criança ou o responsável com o primeiro nome do cupom (sem acento; "THAISB" acha "THAIS" e o contrário), **cadastrados depois do cupom** (o cliente novo). Aparece como "Pode ter vindo".
  - "Veio" = a primeira entrada, compra ou estar no espaço entre a criação e o vencimento. As horas trazidas do sistema antigo não contam.
- Na lista, o cupom fica **amarelo** com "Parece que veio: NOME em DD/MM · mesmo telefone · comprou R$ X" e a etiqueta "Veio?". Ninguém é marcado sozinho.
- **Marcar como usado** (quem cria cupons ou o gestor): no cupom aberto, cada criança achada tem o botão. O cupom fica **verde** como o digitado, com o uso no dia em que a criança veio e as compras da família (a criança e os irmãos) dali em diante. Não cria venda nenhuma (a hora já foi dada). Se a criança certa não apareceu, tem **Procurar** por nome, telefone ou CPF.
- **Desmarcar:** só a marcação feita à mão (o cupom volta a valer). O cupom digitado na recepção continua saindo pelo Desfazer da venda.
- Depois de marcado, se alguém tentar usar o código na recepção, dá o aviso de "já foi usado" (o cupom vale uma vez só).
- **Busca e filtros na lista:** "Procurar por nome, telefone ou código" (telefone com 4 números ou mais) e os botões Todos, Parece que veio, Usados e Valendo, com a quantidade de cada.
- No **app da Duda** a lista e o cupom aberto também mostram o amarelo e quem parece que veio (só para ver; marcar é no sistema).
- Na prévia (sem servidor) não dá para marcar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O teste do cupom do pacote sai pelo WhatsApp escolhido (4.72)

O dono, no "Mandar um teste" do Ajustes → Cupom do pacote no WhatsApp: "quando eu colocar Morumbi, você tem que mandar pelo WhatsApp do Morumbi. Quando eu colocar o SDR, tem que ser pelo SDR. Se eu colocar a Anália Franco, é a Anália Franco". Antes o teste escolhia a **unidade** e só saía se a unidade já tivesse um número salvo (senão: "Escolha o WhatsApp desta unidade e salve antes do teste").

- Agora o teste tem **"Mandar pelo WhatsApp"**: a lista dos números conectados no Insta → Contas (o nome que foi dado a cada um, ex.: Morumbi, SDR, Anália Franco). O teste sai **por esse número**, mesmo que ele não esteja ligado a nenhuma unidade.
- O nome da loja no cupom e na mensagem é o da unidade que usa esse número (ou, se nenhuma usa, a unidade com o mesmo nome do número). Um número sem unidade (ex.: SDR) manda como "Play Space", sem link de avaliação.
- Número desconectado: avisa "O WhatsApp X está desconectado. Conecte de novo no Insta → Contas."
- O envio **automático** (quando ligado) não muda: cada venda de pacote sai pelo número escolhido em "Cada unidade".
- O teste ainda salva antes a tela (texto, modelo e números de cada unidade), como já fazia.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A troca de horas em vermelho no pedido de autorização (4.71)

O dono: "quando for troca de horas e peça autorização pro gestor, fique em mais evidência a questão das horas, tem que ficar o número em vermelho e tipo, troca de horas ... Por mais que troque o valor, para que fique muito visual essa informação."

**Quando é troca de horas:** o pedido de **Alterar pacote** (na venda ou na saída) em que as horas do pacote mudam (ex.: de 2h para 4h), mude o valor ou não. O pedido que muda só o valor fica como antes.

**Onde aparece:**

- **Na janela do pedido** (a que abre sozinha para o gestor e a supervisora, com o X vermelho e o ✓ verde): logo embaixo do título, o selo vermelho **TROCA DE HORAS** e as horas bem grandes, em vermelho (**~~2h~~ → 4h**), com "+2h a mais" (ou "a menos") e o valor novo. A janela fica com a borda vermelha, e as horas do "Antes" e do "Depois" também ficam vermelhas.
- **Nas Aprovações:** o cartão do pedido ganha o mesmo selo e as horas em vermelho, com a faixa vermelha do lado. A lista dos pedidos (o histórico) também mostra o selo.
- **No aviso do celular:** o título do aviso passa a ser **"TROCA DE HORAS: 2h → 4h"** (o aviso do celular não tem cor; o texto vai na frente).
- **Para quem pediu:** enquanto espera a resposta, o "Pedido enviado" também mostra a troca de horas em vermelho.

Testado com dados inventados (um pedido com troca de horas de 2h para 4h e outro só de valor): o selo e as horas vermelhas só no primeiro, no celular e no computador; o título do aviso "TROCA DE HORAS: 10h → 12h" e "1h30 → 1h", e sem título de troca quando as horas não mudam.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom mágico usado fica verde, com o que o cliente comprou depois (4.70)

O dono: "eu quero um verdinho nos clientes que usaram o cupom ... E se eles fecharam alguma compra, eu quero o valor da compra que eles fecharam nesse cupom."

**Na lista "Cupons criados"** (o Cupom mágico do Play Space e o do app da Duda):

- O cupom **usado** fica **verde** (o cartão verde claro e o selo "Usado" verde). Valendo continua dourado; vencido e cancelado, como antes.
- Embaixo do cupom usado aparece **"Comprou R$ X depois do cupom"** (com quantas compras), em verde. Se ainda não comprou nada: **"Ainda não comprou nada depois do cupom"**.
- Tocando no cupom usado, abre a lista das compras: o dia e a hora, o que foi (o pacote, o tempo a mais, o produto pelo nome) e o valor de cada uma.

**O que conta como a compra do cupom:** tudo o que **a criança que usou o cupom e os irmãos** (o mesmo cadastro da família: o mesmo documento, ou o mesmo telefone) compraram **do momento em que o cupom foi usado até hoje**: o tempo a mais da visita, pacotes, produtos e o resto que teve valor.

- Não contam: o próprio cupom (a venda de R$ 0), o que a família comprou antes de usar o cupom, as horas que vieram do sistema anterior e as vendas canceladas (a venda cancelada sai do sistema).
- Os números vêm na hora de abrir a lista (não fica nada guardado à parte): se a família comprar de novo, o valor do cupom já aparece maior na próxima vez.

Testado com dados inventados: o cupom usado com R$ 40 de tempo a mais, R$ 820 de pacote da irmã e R$ 45 de produto mostrou "Comprou R$ 905 depois do cupom · 3 compras" e deixou de fora a compra de antes do cupom, as horas do sistema anterior e a compra de outra família; o cupom usado sem compra mostrou "Ainda não comprou nada"; os não usados ficaram sem a linha. No computador, no celular e em 320 px, no Play Space e no app da Duda, e também na prévia (sem servidor).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os eventos no app da Duda: o que faturou e as despesas de cada evento (4.69)

O dono: "No site da Duda tem que aparecer eventos proprietários e eventos externos faturado. No caso, lembra aquele convite do Mickey e da Minnie? Ele vai aparecer como eventos proprietários. Eu já quero que apareça na tela dela pra gente já ver o que foi faturado. Vai ter as despesas. Eu quero que você coloque um campo para as despesas desse evento. Porém, por enquanto a gente não lançou ainda."

**A aba Eventos** (nova, no app da Duda, no grupo "Metas e eventos" do menu, com o ícone de ingresso):

- Em cima, 4 quadros: **Faturado**, **Despesas** ("ainda não lançadas" enquanto não tiver nenhuma), **Resultado** (faturado − despesas) e quantos eventos (proprietários e externos).
- **Eventos proprietários** (azul, como no Play Space) e **Eventos externos** (roxo), cada evento com o dia, a unidade, quantos convites ou vendas, as despesas e o que faturou.
- O filtro do período vale: escolhendo um mês, ficam os eventos daquele mês (pelo dia do evento). O ano é o do relatório.

**De onde vem o faturado de cada evento:**

- **O evento com convite** (a festa com a lista de convidados, como a Festa do Mickey e a Festa K-pop) é **evento proprietário**. Faturou:
  - a **planilha do evento** (o que os pais pagaram fora do sistema: a coluna do valor da planilha importada no botão do evento; a linha do total da planilha e quem o gestor tirou da lista não contam);
  - mais os **convites vendidos no sistema** (o botão Convite).
- **O evento da tabela do gestor** (Evento proprietário e Evento externo no atendimento), pelo nome dele, no ano da venda.
- O mesmo nome, do mesmo tipo e no mesmo ano é um evento só. A entrada de R$ 0 na porta não é venda.

**A folha do evento** (toque no evento):

- O resultado do evento, o que faturou (a planilha do evento, os convites, as vendas no atendimento) e, quando a planilha tem, o líquido depois das taxas.
- **Despesas do evento:** o campo **Despesa** (ex.: decoração, buffet, personagens) e o **Valor**, e o botão **Lançar a despesa** (o Enter também lança). Cada despesa aparece com o dia e quem lançou, e o total.
- **Tirar** pergunta antes ("Tirar mesmo?"). Nada é apagado: a despesa fica marcada como tirada.
- Lançar e tirar ficam anotados nos registros do Play Space (Eventos).
- Por enquanto não tem nenhuma despesa lançada: o campo está pronto para quando vocês lançarem.
- **As despesas lançadas aqui ficam só nesta aba.** O relatório (Resumo, Unidades, Despesas) continua com as despesas das Finanças, para não contar duas vezes.

**No relatório:** o convite vendido no sistema agora entra em **Eventos Proprietário** (antes ia para uma linha à parte, "Convites").

**Conferido** (servidor de teste, dados inventados, computador, iPhone 15 e celular de 320 px; 35 conferências):

- Uma festa com convite: planilha do evento de R$ 995 (5 convidados, com a linha "SOMA" e um convidado tirado que não contam) mais 2 convites vendidos no sistema (R$ 500) dão **R$ 1.495**, e o líquido da planilha é R$ 734,90.
- Um convite vendido sem a linha da lista também conta. O evento do atendimento entra pelo nome.
- Os externos: 2 vendas da mesma escola somam R$ 1.800. A venda do ano passado fica no ano dela, e a de R$ 0 não aparece.
- Despesas: sem descrição ou sem valor, o app pede. Duas despesas (R$ 350,50 e R$ 400) dão resultado de R$ 744,50. Os campos limpam, e o banco e os registros ficam certos.
- Tirar pergunta, marca como tirada e a lista e os quadros atualizam.
- Novembro mostra só o evento de novembro.
- No relatório não existe mais "Convites": Eventos Proprietário soma os convites e o evento (R$ 980).
- Sem entrar no app da Duda, o servidor não lança despesa.
- Tudo cabe na tela, sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O pacote no WhatsApp: 5 modelos de pacote de verdade (4.68)

O dono: "todo mundo que comprar um pacote na PlaySpace, a PlaySpace vai mandar uma mensagem automática e vai mandar tipo um pacote com o nome do cliente e a quantidade de horas que ele comprou ... eu quero materializar algo que é virtual ... junto com uma mensagem de carinho e ... pedindo uma avaliação também do Google", "eu quero um botão lá em configurações para ativar isso. Deixa desativado por enquanto."

O envio automático já existia desde a 4.61 (Ajustes → Cupom do pacote no WhatsApp). A 4.68 muda a imagem, a mensagem e deixa desligado.

**Os 5 modelos novos (o pacote de verdade):** Caixa de presente, Pote de bolinhas, Caixa de brinquedo (com o castelinho e o ursinho na janela), Ampulheta (de bolinhas no lugar da areia) e Baú do tesouro. A arte foi feita no Nano Banana (`img/pacote-4.webp` a `img/pacote-8.webp`, 1080 × 1350, sem nenhum texto). O sistema escreve na etiqueta em branco de cada um: "PACOTE DE BRINCADEIRA PARA", o nome da criança e as horas compradas (o número grande). No alto vai a logo do Play Space; embaixo, "Gostou da Play Space? Avalie a gente!", as 5 estrelas e a loja, a data e o número do cupom. Os 3 modelos antigos (Bilhete Dourado, Cartão VIP e Ingresso) continuam na lista. Na Casa Tom continua o cupom da etiqueta com laço (com a logo T O M).

**Em Ajustes:** os 8 modelos aparecem em miniatura (os 5 pacotes primeiro); é só tocar no escolhido. O botão "Envio automático: Ligado / Desligado" continua no alto do quadro.

**A mensagem nova** (dá para mudar em Ajustes; troca sozinho {responsavel}, {crianca}, {pacote}, {horas}, {loja} e {link}):

> Oi, {responsavel}! 💛
> O pacote de {horas} de brincadeira para {crianca} chegou! 🎁
> Obrigado pelo carinho e pela confiança na {loja}. As horas ficam guardadas no seu CPF: é só chegar e brincar no dia que quiserem.
>
> ⭐ Se puder, deixa uma avaliação pra gente no Google? Leva 1 minutinho e ajuda muito outras famílias a conhecerem a gente:
> {link}
>
> Um abraço e até a próxima brincadeira! 🧸

Sem link de avaliação na unidade, saem o pedido e a linha do link (o abraço fica). A caixa da mensagem agora fica como foi escrita (antes passava para maiúsculas).

**Desligado por enquanto:** na primeira vez que o servidor lê a configuração com a 4.68, o envio fica **desligado** (uma vez só; depois, ligar em Ajustes fica ligado). Na mesma hora, se a mensagem era a padrão antiga, ela vira a nova, e se o modelo era o padrão (Bilhete Dourado), vira a Caixa de presente. Os números e os links de avaliação de cada unidade ficam como estavam. Até essa primeira leitura, a tela já trata como desligado (`pzResumoLeve`).

**Arquivos:** `api/pacote-zap-lib.php` (modelos 1 a 8, a mensagem nova, o desligar uma vez: a marca `v468` na configuração `pctzap`), `api/api.php` (`pzResumoLeve`), `src/playspace.html` (`PZ_PACOTES` com a posição da etiqueta de cada arte, o desenho em `pzCupom`, as miniaturas em `pzMinis`, `#pz-texto` fora das maiúsculas) e `img/pacote-4.webp` a `img/pacote-8.webp`.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. WhatsApp ao vivo, mais espaço e responder por dentro (4.67)

O dono: "o sistema tem que atualizar mais rápido ... eu tô tendo que apertar na bolinha pra dar o refresh", "eu quero visualizar a conversa de uma maneira muito visual, muito fácil, muito prático, e se eu quiser responder por dentro do sistema, eu também quero essa opção" e, com o print da aba, "reposicionar um pouquinho melhor as coisas ... tá muito junto. Tem um espaço para ser usado melhor".

**A aba WhatsApp (só o gestor):**
- Usa a largura toda da tela e a altura até o pé (sem o painel da direita). Cada número virou uma coluna só: em cima o nome, o número, se está conectado e as contas (sem resposta agora em destaque, respondidos, chamaram e o tempo médio de resposta do período); embaixo as conversas. Os quadros repetidos de cima saíram.
- Cada conversa mostra a foto do contato (quando o WhatsApp tem) ou as iniciais numa bolinha colorida, o nome, a hora, o começo da última mensagem ("Você: …" quando foi a loja) e há quanto tempo espera (amarelo, vermelho com 1 hora ou mais).
- **Ao vivo:** a cada 3 segundos a aba pergunta ao servidor se chegou mensagem (uma pergunta pequena) e só então busca tudo de novo. A mensagem nova aparece sozinha em poucos segundos. A bolinha verde "Ao vivo" mostra que está ligado; sem internet, fica vermelha ("Sem conexão · tentando de novo"). O botão de atualizar saiu. Com a aba escondida (outra aba do navegador), não pergunta nada.

**A conversa:**
- Tocar numa conversa abre um painel do lado (no celular, a tela toda) com cara de WhatsApp: balões, o dia ("Hoje", "Ontem", a data), a hora e o ✓ nas mensagens da loja. Claro e escuro.
- As fotos e figurinhas abrem ali mesmo, sozinhas. Áudio e vídeo: toque em "Ouvir o áudio" / "Ver o vídeo" e toca ali (o servidor do WhatsApp manda o arquivo; o áudio vem em mp4 para tocar no iPhone). Arquivo (PDF etc.) aparece só como "Arquivo": veja no celular da loja.
- A mensagem nova do cliente entra na conversa aberta sozinha, sem parar o áudio que está tocando.
- Fecha no X, tocando fora ou com Esc. Abrir aqui não marca como lida no Insta.

**Responder por dentro:**
- Embaixo da conversa, a caixa "Escreva a resposta" e o botão verde. Sai pelo WhatsApp do número da loja daquela conversa (pelo servidor do WhatsApp). No computador, Enter envia e Shift+Enter pula linha; no celular, o botão envia.
- A mensagem aparece na hora (com o reloginho) e ganha o ✓ quando sai. A conversa sai de "sem resposta" na coluna.
- O texto sai como foi escrito (essa caixa não passa para maiúsculas). Até 4000 letras.
- O rascunho fica guardado por conversa enquanto o sistema estiver aberto.
- Se não sair, a mensagem volta para a caixa e aparece o motivo: "Este número não tem WhatsApp", "O WhatsApp de … está desconectado. Ligue de novo no Insta → Contas" ou a chave (apikey) recusada. Tentar de novo a mesma mensagem não manda duas vezes (nem se a internet cair na volta).
- Número desconectado: no lugar da caixa aparece o motivo e o caminho para ligar de novo.
- O módulo Insta também responde as conversas do WhatsApp agora ("Responder no WhatsApp…"; antes era "Só para ver").

**Nomes e fotos dos contatos:**
- O WhatsApp novo esconde o número de alguns contatos (o endereço "@lid"), e o histórico chegava com esses números no lugar do nome (o "1874…" do print). Agora nome que é só número não vale como nome: aparece o nome do contato, o telefone ou "Cliente".
- O servidor busca os contatos de cada número (o nome e a foto do perfil) no máximo a cada 10 minutos, depois da resposta, sem atrasar ninguém, e aplica nas conversas. O nome do cadastro do Play Space continua valendo.
- Os números ligados antes da 4.67 passam a avisar também quando um contato muda de nome ou de foto (o aviso é religado sozinho).

**No servidor (`api/conversas.php`, só gestor):** `zap_marca` (a pergunta de 3 s: o número da última mensagem guardada e o estado dos números; o `zap_quadro` também manda), `zap_midia` (a foto, o áudio ou o vídeo de uma mensagem, em base64, até uns 9 MB), `enviar` aceita o WhatsApp (até 4000 letras; a mesma chave não manda duas vezes) e `conversa` traz `resp` para o WhatsApp. Na Evolution: `/message/sendText`, `/chat/getBase64FromMediaMessage` e `/chat/findContacts`, e o aviso agora inclui `CONTACTS_UPSERT` e `CONTACTS_UPDATE`.

**O servidor do WhatsApp:** o script `tools/whats-servidor.sh` instala a Evolution API numa VPS Ubuntu (Docker, Postgres, Redis e HTTPS automático pelo Caddy). Ele cria a chave sozinho e, rodando de novo, mantém a chave e os números ligados. O endereço e a chave vão em Insta → Contas → WhatsApp.

**Testado** com dados inventados e uma Evolution simulada (nada falou com o WhatsApp de verdade): colunas na largura toda em 1440 e 1280 px e no celular sem rolagem para o lado; mensagem nova aparecendo sozinha; nome e foto do "@lid" vindos dos contatos; foto e áudio abrindo; resposta saindo pelo número certo, com Shift+Enter e o texto sem maiúsculas; os erros "sem WhatsApp" e "desconectado"; a mesma chave duas vezes saindo uma vez só; o rascunho; Esc e tocar fora; a atendente recusada nas ações novas; o módulo Insta respondendo o WhatsApp.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Ligar os números do WhatsApp mais fácil (4.66)

O dono pediu o passo a passo de como ligar os números. Na hora de fazer os prints apareceu um erro na janela do QR Code.

**O que muda:**
- Na aba WhatsApp do gestor, o botão **Ligar os números** (no alto, ao lado de Atualizar) abre o Insta direto em Contas. Os quadros "Ainda não ligado" também levam para lá.
- Correção no Insta: a janela do QR Code dava o erro "Cannot set properties of null" logo depois de abrir. Por causa dele, o QR Code não se renovava e a janela não fechava sozinha quando o celular conectava. Agora o QR troca sozinho a cada poucos segundos e a janela fecha com "WhatsApp conectado".

**Passo a passo para ligar um número:**
1. Play Space → aba WhatsApp (ícone verde) → **Ligar os números**.
2. No Insta → Contas, na caixa WhatsApp, toque em **Conectar um número**. (Se o botão não aparecer, falta o servidor do WhatsApp: veja "Como ligar o WhatsApp (uma vez só)" na mesma caixa.)
3. Dê o nome do número (Anália, Morumbi, Casa Tom ou SDR) e toque em **Gerar o QR Code**.
4. No celular daquele número: WhatsApp → **Aparelhos conectados** → **Conectar um aparelho** → aponte para o QR Code da tela.
5. A janela fecha sozinha e o número aparece como **Conectado**. Repita para os outros números.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Aba WhatsApp do gestor (4.65)

O dono: "uma aba que só vai aparecer para o gestor e essa aba vai ser um íconezinho de WhatsApp, onde eu vou conseguir visualizar os 4 números, Anália, Morumbi, Casatom e SDR ... as 4 conversas juntas e lá em cima vai ter as métricas, quantos clientes estão sem responder em cada unidade, clientes respondidos."

**Onde fica:** no trilho (grupo Gestão), no menu aberto (Gestão → WhatsApp) e na barra de baixo do celular, com o ícone verde do WhatsApp. Só o gestor vê. A supervisora e o operador não têm a aba, e o servidor recusa o quadro para eles.

**O que mostra:**
- Os números ligados no Insta → Contas lado a lado, sempre na ordem Anália, Morumbi, Casa Tom e SDR (pelo nome do número; "Casa Tom Morumbi" vai para a Casa Tom). Número a mais aparece depois. Número que ainda não foi ligado aparece vazio, com o caminho para ligar.
- Em cima, o total e um quadro por número: **sem resposta agora** (vermelho quando tem alguém; diz quantos esperam há mais de 1 hora), **respondidos** e **chamaram** no período (Hoje, 7 dias ou 30 dias) e o tempo médio de resposta. A bolinha verde ou vermelha diz se o número está conectado. Tocar no quadro leva à coluna dele.
- Embaixo, uma coluna por número com as conversas: quem aguarda resposta no alto (quem espera há mais tempo primeiro; o tempo em amarelo e, com 1 hora ou mais, em vermelho), depois as mais recentes (até 80 por número). "Só sem resposta" deixa só quem aguarda.
- Tocar na conversa abre as mensagens, só para ver: a resposta continua no WhatsApp da loja. Abrir aqui não marca a conversa como lida no Insta.
- A tela se atualiza sozinha a cada 30 segundos (e no botão de atualizar). No computador, a coluna da direita (Atividades da semana) sai desta tela para as 4 colunas caberem; no celular, as colunas passam de lado.

"Sem resposta" segue a regra do Painel do Insta (4.40): o cliente escreveu nos últimos 7 dias e a loja ainda não respondeu.

No servidor: a ação `zap_quadro` em `api/conversas.php` (só gestor), com `periodo` = `hoje`, `7` ou `30`. Ela usa o mesmo cálculo do Painel do Insta, agora filtrado por número (`cvPainel` e `cvAguardandoAgora` aceitam a conta).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Sem a divisão do pacote na venda (4.64)

O dono: "a parte de discriminar o pacote você pode tirar, tá? Não vai ser mais necessário."

**O que muda:**
- Sai a "Divisão do pacote" da 3.31: ao escolher um pacote, a moça não digita mais o valor do pacote e o do produto. A venda segue direto para o pagamento.
- O pacote sai inteiro, pelo preço dele, como uma venda só. Não nasce mais a venda "PRODUTO DO PACOTE".
- As vendas antigas que já tinham a divisão continuam como estavam no caixa, nas Finanças e nos relatórios.
- O "Alterar pacote" (horas e valor, com a aprovação do gestor) continua igual.
- Correção: no aviso "Pedido duplicado", o X agora fecha a tela de pagamento (antes dava erro e a tela ficava aberta).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cupom do pacote com arte de verdade (4.63)

O dono, vendo os 3 modelos do cupom da 4.61: "tá horroroso … gerar algo mais bem feito". Os fundos foram refeitos com arte pronta (geradas no ImagineArt, castelo e ursinho inventados, sem personagem de marca).

**O que muda:**
- Cada modelo tem um fundo pronto em `img/`: `cupom-1.webp` (Bilhete Dourado: moldura dourada sob o castelo), `cupom-2.webp` (Cartão VIP: cartão holográfico com o ursinho de coroa), `cupom-3.webp` (Ingresso: cartão branco com canhoto picotado, no parquinho) e `cupom-tom.webp` (Casa Tom: etiqueta de presente com laço, quebra-nozes e brinquedos de madeira).
- O sistema escreve por cima só os textos: a logo, "Pacote de brincadeira para", o nome da criança, as horas, a loja, a data, o número e o pedido de avaliação com as 5 estrelas. No Cartão VIP os dados vão inclinados em cima do cartão.
- Na Casa Tom o cupom é sempre o da etiqueta com laço (os 3 modelos são do Play Space). Os Ajustes avisam.
- Sem a imagem (ex.: a prévia fora do servidor), volta o desenho antigo.
- Nada muda no envio: o mesmo cupom, a mesma mensagem e o mesmo link de avaliação.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O gestor exclui o pacote mesmo com as horas já usadas (4.62)

O dono, na lixeira de um pacote lançado errado que dizia "As horas desta venda já foram usadas. Não dá para cancelar a venda inteira": "Tem que poder".

**O que muda** (só para o gestor, ou com a senha do gestor):
- A lixeira dos **Finalizados do dia**, a lixeira do **histórico do cliente**, o **Tirar o pacote** do histórico e a lixeira do **caixa** excluem a venda mesmo com as horas dela já usadas (no todo ou em parte).
- O que sobra no saldo sai. O que já foi usado **não é cobrado**: o saldo fica zerado (`usado_min` não passa de `pacote_min`).
- Antes de excluir, a folha avisa: "Das 20h desta venda, 20h já foram usadas. Excluindo assim mesmo, o saldo fica zerado e o tempo já usado não é cobrado." Depois, o aviso diz "o saldo ficou zerado".
- A linha do dia diz quanto já tinha sido usado (ex.: "7h já tinham sido usadas: o saldo fica zerado (saem 3h)"). Fica nos cancelamentos, com o motivo, como sempre.
- A saída e o carrinho excluídos pela lixeira dos Finalizados seguem a mesma regra (antes: "As horas compradas aqui já foram usadas em outra visita").
- A atendente continua sem cancelar o pacote já usado (o pedido de cancelamento é recusado); quem decide é o gestor.

No servidor: `cancelarVenda(..., $gestor)` e `excluirVendas(..., $gestor)`; a resposta traz `usadas` (os minutos que já tinham sido usados). Nos Finalizados, a venda sem entrada traz `min`.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom do pacote no WhatsApp, um número por loja (4.61)

Pedido do dono (14/12): "Cada loja, a Casa Tom vai ter um WhatsApp, o Morumbi vai ter outro WhatsApp, o Anália vai ter outro WhatsApp ... eles só podem ver a sua unidade ... Toda venda que as meninas fizerem de pacote, o cliente recebe uma mensagem no WhatsApp que ele comprou o pacote e o cupom ... uma foto de um cupom ... você pode me apresentar 3 modelos de cupom. E pedir avaliação para o cliente, um link de avaliação."

Como ficou:
- **Toda venda de pacote** (no atendimento, com o sistema online) manda sozinha, no WhatsApp do responsável, a **imagem do cupom** e a mensagem com o **link de avaliação** da loja. A atendente não faz nada: depois do aviso da venda aparece "Cupom do pacote enviado no WhatsApp de Carla ✓" (ou o motivo de não ter ido).
- **Um número por loja.** Cada unidade escolhe o WhatsApp dela; o cupom sai pelo número da **unidade da venda**, nunca pelo de outra. Os números são os do **Insta → Contas** ("Conectar um número", pelo QR Code no celular da loja): Morumbi, Anália e Casa Tom. As duas Casas Tom podem usar o mesmo número.
- **3 modelos de cupom** (1080 × 1350, bom no celular): **Bilhete Dourado** (o bilhete de ouro, na linha do cupom mágico), **Cartão VIP** (o cartão roxo com chip dourado) e **Ingresso** (branco com a faixa roxa, balões e confete). Na Casa Tom, o mesmo desenho com a logo T O M e as cores da loja. O cupom traz o nome da criança, as horas, a loja, o dia e o número da venda.
- **Ajustes → Instagram e WhatsApp → Cupom do pacote no WhatsApp** (só o gestor): ligar e desligar, o modelo (com a prévia), para cada unidade o WhatsApp que manda e o link de avaliação do Google, o texto da mensagem (troca sozinho {responsavel}, {crianca}, {pacote}, {horas}, {loja} e {link}; sem link, a linha do link sai) e **Mandar teste** para o seu celular.
- O mesmo pacote não manda duas vezes. Sem telefone no cadastro, sem número na unidade ou com o número desconectado, a venda segue normal e o aviso diz o motivo. Venda feita sem internet (na fila) não manda o cupom.
- Começa **desligado**: liga em Ajustes depois de conectar os números e pôr os links.

Como pegar o link de avaliação: no Google Maps (ou no Perfil da Empresa no Google), abra a loja → "Pedir avaliações" → copiar o link (algo como https://g.page/r/…/review).

Atenção: a conexão pelo QR Code não é a oficial da Meta. Mandar uma mensagem por venda é pouco, mas existe um risco pequeno de o WhatsApp bloquear o número se muita gente marcar como spam.

No servidor: `pacote-zap-lib.php` (configuração `pctzap`, tabela `pacote_zap` com cada envio); ações `pctzap_cfg`, `pctzap_salvar`, `pctzap_teste` e `pacote_zap` (primeiro com `dados: 1`, que diz o que vai no cupom; depois com a imagem, que manda pela Evolution do número da unidade). A logo do cupom: `img/logo-cupom.png`.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Dois detalhes da tela dos convites (4.60)

O dono pediu os prints de como criar a festa e vender o convite. Nos prints apareceram dois detalhes, que a 4.60 arruma:
- No quadro **Convites das festas** (Ajustes), "sem valor ainda" e "sem horário" quebravam a linha no meio do texto. Agora ficam na mesma linha, em verde.
- Na venda do convite, o alto da folha mostrava "2h de recreação no dia da festa". Agora mostra o horário: "20/12 · recreação das 14:00 às 16:00". A festa antiga sem horário continua como antes.

Quem faz o quê: **criar a festa** é só do gestor (Ajustes → Convites das festas → Criar festa: nome, data, unidade, começa às, termina às, valor). **Vender o convite** é da equipe, pelo botão **Convite** da tela inicial (Vender convite → escolher a criança → Pagamento). No dia, dentro do horário, o mesmo botão mostra a lista com **Dar entrada**.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O convite só vale no horário da festa (4.59)

O dono: "esse convite, essas horas só podem ser usadas no horário desse evento, que a gestora vai predefinir no sistema".

**O horário da festa** (Ajustes → Convites das festas, só o gestor):
- No lugar das "horas de recreação", a festa tem o **horário**: "A festa começa às" e "e termina às". Com a data, o horário é preciso (sem ele, não salva). As horas do convite passam a ser o horário (das 14:00 às 16:00 = 2h).
- O quadro mostra o horário de cada festa; a festa com data e sem horário aparece com "sem horário".
- No servidor: as colunas `hora_ini` e `hora_fim` em `convites` (migração 77); `convite_salvar` recebe `ini` e `fim` (HH:MM).

**A entrada** (o botão Convite → a lista):
- A lista mostra o horário no alto ("O convite vale só no horário da festa: das 14:00 às 16:00").
- **Antes do começo**, no lugar do Dar entrada aparece "Entrada abre às 14:00". **Depois do fim**, "A festa acabou às 16:00". Fora do dia da festa, "Entrada no dia 20/12"; a festa sem data não dá entrada. O servidor recusa do mesmo jeito (`evento_entrada`).
- Ao dar a entrada, o convite põe no saldo **o tempo até o fim da festa** (na conta dos períodos): quem entra às 15:30 numa festa até as 16:00 recebe 0h30, não 2h. O aviso diz "até as 16:00".
- Depois do fim, o convite também não é mais vendido.

**O que sobra vence, e o tempo fora do horário é cobrado** (`convAcertar()` em `lib.php`):
- **Na saída** (antes da conta), o convite fica só com o tempo que a criança brincou dentro do horário; o resto sai do saldo. A venda de R$ 0 do convite passa a ter esses minutos, e o histórico da criança diz "0h30 usadas no horário da festa · 1h30 que sobraram venceram".
- **No fim da festa** (a cada pulso, `convVencer()`): quem ainda está no espaço fica com o convite até o fim do horário; o tempo depois do fim é cobrado como sempre (sai do pacote da criança ou vira a recreação a receber na saída). Quem pôs as horas e não entrou (com o iDFace) perde as horas do convite: "não foi usado no horário da festa".
- A visita reaberta (saiu sem querer) desfaz o acerto daquela saída: o convite volta a valer até o fim da festa (`convDesacertar()`).
- Na lista, cada convite guarda o acerto: `conv_ok` (quando), `conv_m0` (os minutos postos na entrada) e `conv_m1` (os que ficaram).
- A festa sem horário (as de antes da 4.59, como a Festa do Mickey de 13/12) continua como era: as horas do convite ficam no saldo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Convites das festas: o gestor cria, a equipe vende pelo botão Convite (4.58)

O dono: "quero poder criar um [evento] igual esse [o do Mickey], só que por configurações ... quem for gestor consiga criar, e não quero que chame tipo pacote, nem fique como pacote ... no relatório, convites ... vai ficar à parte ... toda vez que for lançar, vai ter que lançar por esse botão Convite ... na tela das atendentes ... dentro de configurações, o gestor vai poder lançar essas festas, importar uma planilha de quem comprou esse evento, para que apareça no dia do evento só aquela parte dar entrada no evento".

**Ajustes → Convites das festas** (só o gestor):
- **Criar festa**: o nome, a data (pode ficar sem: aparece "data a definir"), a unidade (as da Casa Tom não entram), o valor do convite (sem valor, o convite ainda não é vendido) e as horas que o convite dá na entrada (2 h, se nada for escrito). O mesmo nome em outra unidade não é aceito.
- Tocar numa festa abre os dados para mudar e os botões **Ver a lista**, **Importar planilha** (a importação de sempre, com o nome, a unidade e as horas já presos na festa) e **Encerrar a festa** (a festa sai do botão Convite; nada é apagado).
- Já vêm duas: a **FESTA DO MICKEY** (a lista que já existia, com a data de 13/12/2026) e a **FESTA K-POP** (sem data), as duas no Anália e **sem valor**: o gestor põe o valor e a data da K-pop antes de vender.
- No servidor: a tabela `convites` (migração 76), as ações `convite_salvar` (id, nome, data, unidade, valor, min) e `convite_encerrar` (id), só gestor; o `dados` manda `convites`.

**O botão Convite** (verde-azulado, na barra do operador, no lugar do antigo botão da Festa do Mickey):
- Aparece só nos computadores da unidade da festa (o gestor sem unidade vê todas). No Morumbi não aparece enquanto não houver festa de lá; na Casa Tom, não aparece.
- Mostra as festas ativas de hoje em diante e as sem data. O número no botão é quantas crianças ainda faltam entrar na festa de hoje.
- **Antes do dia da festa:** "Vender convite" → escolher a criança → o atendimento abre com o convite no carrinho. O convite é **pago na hora** (não tem "Paga na saída"), e com só o convite no carrinho não aparecem o "Quem vai entrar?" nem o "Dar entrada agora". A criança vai para a lista da festa, marcada "convite vendido no sistema". A mesma criança duas vezes na mesma festa não é aceita.
- **No dia da festa:** só o **Dar entrada** (a lista, como no evento do Mickey). Vender no dia, só o gestor; a atendente recebe o aviso do servidor.
- A venda é o serviço `CONVITE DE EVENTO` (`SERV_CONVITE`, `atender` com `convites: [{id, v}]`): **não põe horas no saldo**. As horas entram no dia, no Dar entrada, como uma venda de R$ 0 do mesmo serviço.
- Se a venda do convite for cancelada e a criança ainda não entrou, ela sai da lista sozinha (`evTirarCancelados()`). O Desfazer entrada do gestor (4.55) mantém a criança na lista quando o convite foi vendido no sistema.

**À parte, como os eventos:** o convite não é pacote de horas nem faturamento da Play.
- Caixa: a linha **Convites** (verde-azulado), junto com os eventos. Painel do dia: "convites à parte". Finalizados: o tipo Convites (`ev_conv`).
- Finanças (e a Duda): os convites vendidos ficam separados (`evConvN`, `evConvV`), fora da Play e dos pacotes.
- No atendimento, os itens do evento próprio com o nome de uma festa de convite (MICKEY, K-POP) ficam escondidos: o convite se vende só pelo botão Convite.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O telefone de cada loja na notinha (4.57)

O dono: "na notinha do cliente, na via do cliente, tem que ter o número da loja: o do Morumbi na unidade Morumbi e o do Anália na unidade Anália".

- O cupom impresso (entrada, saída, venda, festa, caixa, as duas vias) tira o telefone da loja do **lugar da unidade**: Morumbi (11) 5182-2688 e Anália (11) 2076-0818. Já vêm assim de fábrica (`cupomTelUni` em `REGRA_PADRAO`, `lib.php`).
- O lugar é a primeira palavra do nome da unidade, sem o "CASA TOM" (`localUni()` na tela): a Casa Tom do mesmo shopping sai com o mesmo número.
- Para mudar: Ajustes → Cupom impresso. Há um campo de telefone para cada lugar e o telefone geral, que vale para a unidade sem número próprio (`cupomTel`, como antes). No servidor, `regra_salvar` aceita `cupomTelUni` (`{ "MORUMBI": "...", "ANALIA": "..." }`).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cadastro fecha sem telefone (4.56)

O dono: "não fica aparecer tipo erro no cadastro por faltar telefone" (os cadastros pela metade em "Falta finalizar", com "falta um telefone", na Festa do Mickey).

- O telefone deixou de ser obrigatório no cadastro novo. Sem telefone, o cadastro salva e ganha a observação `OBS_SEM_TEL`: "CADASTRO SEM TELEFONE: PEÇA UM TELEFONE DO RESPONSÁVEL QUANDO A CRIANÇA VOLTAR." (`obsSemTel()` em `lib.php`; a mesma conta na tela). O cadastro feito pela lista do evento, que já diz "FALTA: TELEFONE", não ganha outra.
- Na tela de cadastro, o asterisco do telefone saiu e a linha de cima do Salvar diz: "Sem telefone: salva assim mesmo, com uma OBS para pedir o telefone depois."
- O telefone escrito continua precisando do DDD (o "Telefone incompleto" continua), e o telefone que já existia não pode ser apagado (`conferirCadastro()` no servidor e `faltaNoCadastro()` na tela).
- Quando o telefone é escrito depois (Corrigir na ficha, ou o gestor no cadastro), a OBS de pedir o telefone sai sozinha (a anterior fica guardada, como em toda mudança de observação).
- Em "Falta finalizar": o cadastro pela metade guardado antes não diz mais "falta um telefone" (diz "falta salvar"), e o de uma criança que já tem cadastro (feito de outro jeito, como pela lista do evento: mesmo nome da criança e mesmo CPF, ou mesmo primeiro nome do responsável) sai da lista sozinho (`cadJaFeito()`).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Evento: o gestor desfaz a entrada pelo convite (4.55)

O dono: "só pro gestor: eu dei entrada sem querer, tem que ter uma opção de voltar. Como se não tivesse dado entrada".

- Na lista do evento, a criança que já entrou mostra, **só para o gestor**, o link **Desfazer entrada** (embaixo do "Entrou às"). Ele abre a confirmação; o gestor toca em **Desfazer a entrada**.
- Vale a qualquer hora (o Desfazer do aviso só vale nos primeiros instantes). No servidor é a ação `evento_voltar` (só gestor):
  - a criança ainda está no espaço: a entrada é cancelada sem cobrar (`cancelarEntrada()`, com o motivo "ENTRADA DADA SEM QUERER PELA LISTA DO EVENTO ...: VOLTOU PARA A LISTA"), e a venda de R$ 0 das horas do convite sai junto. Fica na lista dos cancelamentos, com o nome do gestor; a sapateira fica livre;
  - a criança ainda não tinha entrado (com o iDFace, as horas foram postas e ela entraria pelo rosto): só a venda de R$ 0 é cancelada (`cancelarVenda()`);
  - a criança já entrou e saiu: não volta (a visita aconteceu e as horas foram usadas); o aviso diz isso.
- A linha da lista volta a ficar sem entrada (`entrou_em`, `crianca_id` e `venda_id` vazios): o botão **Dar entrada** aparece de novo e o convite volta a valer. O cadastro continua (inclusive o feito sozinho na entrada, que a lista acha de novo pelo nome e CPF).
- Na linha do dia fica anotado: "Entrada pelo convite do evento ... desfeita (foi dada sem querer) ... por" o gestor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Evento: a linha da Soma da planilha não é convidado (4.54)

O dono: "na planilha tem 40, você está acusando 41 no sistema".

- Na planilha do evento, a linha do total no fim tinha "Soma" escrito **na coluna da criança** (com as fórmulas de soma nos valores). O sistema lia essa linha como uma criança chamada SOMA e contava um convidado a mais.
- Agora a importação pula a linha em que a criança é SOMA, TOTAL, TOTAIS ou SUBTOTAL **sem responsável e sem CPF** (na tela, `evTotal()`; no servidor, `evLinhaTotal()` em `lib.php`).
- Se uma lista já foi salva com a linha SOMA, ela sai da lista sozinha no próximo carregar dos dados (`evTirarTotais()`, como o Tirar do gestor: a linha fica guardada com `ativo = 0` e "SISTEMA" em quem tirou).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Evento: só "Dar entrada", e o cadastro incompleto com observação (4.53)

O dono: "tira o cadastrar, coloca só dar entrada na criança" e "coloca uma obs em todos desse cadastro que veio da festa ... para ficarmos ciente de porque está incompleto".

- **Na lista do evento, toda criança tem só "Dar entrada".** Saiu o "Cadastrar e dar entrada" de quem não tem cadastro, e o "É outra criança" (quando o CPF tem outras crianças) também só dá a entrada.
- **Quem não tem cadastro:** ao tocar em Dar entrada, o servidor (`evento_entrada` com `novo: 1`, função `evCadastroDaLista()` em `lib.php`) faz o cadastro com o que veio na planilha: nome da criança, responsável e CPF. O telefone vem do irmão do mesmo CPF, quando há. Depois a criança entra, à mão (ela ainda não tem rosto no iDFace).
- **A observação do cadastro** diz de onde ele veio e o que falta, por exemplo: "CADASTRO INCOMPLETO: FEITO SOZINHO NA ENTRADA PELA LISTA DA FESTA DO X EM 13/12/2026, SÓ COM OS DADOS DA PLANILHA. FALTA: TELEFONE E DATA DE NASCIMENTO. COMPLETE QUANDO A CRIANÇA VOLTAR." Com o CPF de números que não batem, ela também pede para conferir o CPF. O OBS vermelho aparece no espaço e na ficha, como toda observação.
- O cadastro fica no histórico do cliente ("Cadastro feito na entrada pela lista do evento ...") e **não conta nas Comissões de cadastro** (ninguém cadastrou: veio da planilha).
- Se a entrada for desfeita, o cadastro continua; o próximo toque acha a criança pelo CPF e o nome.
- O cadastro e a entrada são feitos juntos: se o convite acabou de ser usado noutro computador, o cadastro também não fica.
- **No espaço,** quando a criança do evento tem OBS, a etiqueta azul ao lado do nome fica só "2h" e o "até HH:MM" vai para baixo do relógio (com o OBS do lado, a etiqueta inteira era cortada).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O botão do evento antes da lista, e o Importar planilha só dentro dele (4.52)

O dono: "lá na tela ficou tipo importar planilha. Não, tá errado ... coloca só festa do [nome do evento]. E lá dentro uma opção importar planilha que só aparece pro gestor".

- **Saiu da barra da recepção** o botão "Importar planilha" (era da 4.49).
- **No lugar, o botão azul do evento** aparece na Anália Franco (num computador da Anália, ou para o gestor num aparelho sem unidade), mesmo antes de ter lista. O nome do evento fica em `EV_FIXO` no `src/playspace.html`. O botão escreve o nome do jeito normal ("FESTA DO X" vira "Festa do X"). Nos outros eventos, o botão continua "Evento Nome".
- **Dentro do botão, antes de importar:** a atendente vê "A lista ainda não foi importada. Peça ao gestor". O gestor vê o botão **Importar planilha**, que abre a importação com o nome do evento e a Anália já preenchidos. O título da planilha não troca o nome.
- **Depois de importar:** o botão segue o mesmo, com o número de quem ainda não entrou. Lá dentro ficam a lista (responsável com as crianças juntas, como na 4.50), **Importar planilha** (para mandar mais convidados) e **Encerrar a lista**, só para o gestor.
- **Depois de encerrar,** o botão não volta vazio. O servidor manda em `estado` os eventos que já tiveram lista (`ev_feitos`, função `evFeitos()` em `lib.php`).
- A importação também continua em Ajustes › Eventos, para outros eventos.
- **A lista de clientes não vai dentro do código.** O código fica público no GitHub e a lista tem nomes e CPFs. O gestor importa o arquivo da lista uma vez, de qualquer aparelho logado como gestor (pode ser o celular).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Evento: o centavo da divisão (4.51)

- Quando o valor da linha não divide certo entre as crianças (R$ 487,53 para duas), a primeira fica com a metade arredondada e o centavo que sobra fica com a última. Assim a soma da lista bate até o centavo com a "Soma" da planilha.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Evento: a linha de duas crianças, o responsável com as crianças juntas e as amarelas tiradas na importação (4.50)

O dono: "essa planilha às vezes tem um valor de 490 porque são duas crianças juntas ... quem tá em amarelo já foi lançado no sistema, aí eu tenho que tirar as 2 horas do sistema ... já tire as 2 horas desses clientes que estão em amarelo. E os que têm 2 crianças, coloque o responsável com 2 crianças."

- **Linha com duas crianças:** "Fulano / Ciclano" ou "Fulano e Ciclano" vira dois convites, e o valor da linha se divide entre eles (R$ 490 vira R$ 245 de cada; o líquido também). Assim a soma da lista bate com a planilha. Na prévia aparece "R$ 245 (a linha de R$ 490 é de 2 crianças)".
- **O "e" no nome:** o "e" só separa quando o valor da linha é de dois convites (1,6 vez o valor mais comum da planilha ou mais). Um sobrenome como "Santos e Silva" num convite só fica inteiro. Barra, vírgula, "+" e "&" separam sempre.
- **Valor de dois convites com um nome só:** a prévia avisa "R$ 490 é valor de 2 convites: confira na planilha se falta o nome da outra criança".
- **O responsável com as crianças juntas:** na prévia e na lista do evento, as crianças do mesmo CPF (na mesma linha ou em linhas diferentes da planilha) ficam num quadro só: o responsável e o CPF em cima ("2 crianças", "1 entrou"), e cada criança embaixo com o próprio **Dar entrada**. A lista fica em ordem do nome do responsável; quem já entrou inteiro vai para o fim.
- **Amarelas:** as 2 h saem do saldo **na hora de salvar a lista**, antes de qualquer entrada (sempre foi assim desde a 4.47), 2 h por criança: a linha amarela de duas crianças tira 4 h da família. A prévia mostra quanto sai de cada uma e quanto fica. O saldo não passa de zero.
- A linha "Soma" do fim da planilha é ignorada (não tem criança).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Importar planilha do evento (só o gestor, na Anália) e as crianças do evento destacadas no espaço (4.49)

O dono: "tem que ter uma opção lá dentro só para o gestor, importar planilha ... essa entrada é de 2 horas ... todos esses clientes têm que aparecer lá em uma opção, dar entrada ... eles têm que ficar diferentes lá no espaço ... que eles só têm 2 horas".

- **Botão Importar planilha (só o gestor):** na recepção (tela Horas), ao lado de Vender pacote, Cortesia, Pacote futuro e Festa. Aparece só para o gestor, num computador da Anália Franco ou sem unidade, e só enquanto não há evento com lista. Depois de importar, ele vira o botão azul **Evento NOME**, e o "Importar planilha" fica dentro da lista (para mandar mais convidados). Continua também em Ajustes › Eventos.
- **Escolher a planilha:** o gestor toca em **Escolher a planilha (Excel)** e pega o arquivo `.xlsx` (também lê `.csv` e `.txt`). Colar as linhas continua possível, em "Ou copie e cole as linhas da planilha…".
- **O nome do evento vem do título** da planilha (a primeira linha com um texto só): "Vendas de Convite do Evento X" vira "EVENTO X". Pode ser trocado antes de salvar.
- **Linhas amarelas:** as linhas pintadas de amarelo no Excel já vêm marcadas como "lançado no sistema" (as 2 h saem do saldo do CPF na entrada, como na 4.47). As outras cores (laranja, por exemplo) vêm sem marca; o gestor confere na prévia.
- **CPF sem o zero da frente:** o Excel apaga o zero do começo quando o CPF é número (fica com 10 dígitos). O sistema põe o zero de volta, na prévia e no servidor, e acha o cadastro.
- **No espaço:** a criança que entrou pela lista fica com a linha levemente azul e a barrinha azul à esquerda, o nome do evento na coluna SERVIÇO (em azul) e a etiqueta **2h · até HH:MM** ao lado do nome. No celular, ao lado do nome fica só **2h** (para o nome caber inteiro) e o **até HH:MM** azul vai para baixo do relógio. Na ficha da criança aparece "Evento NOME · convite de 2 h de recreação: até HH:MM".
- **No servidor:** `estado` manda `evv` (evento e minutos) em cada criança que está no espaço e entrou hoje pela lista (`eventoDasVisitas()` em `lib.php`). `evCpfDig()` completa com zero à esquerda o CPF de 9 ou 10 dígitos.
- Nada disso aparece no Morumbi.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Qualquer login atualiza: a tela confere a versão sozinha e se atualiza (4.48)

> "O operador não consegue atualizar a máquina. Tipo, tem que logar num login de gestor para atualizar."

- O servidor sempre aceitou a atualização de qualquer login (operador, "Login Anália", supervisor, gestor). O que faltava era a tela ficar sabendo: ela só perguntava ao GitHub na hora de entrar. O computador da loja fica logado dias seguidos e continuava mostrando só o número da versão no rodapé; quem entrava de novo (o gestor) via o botão vermelho "Atualizar para…".
- Agora toda tela logada, de qualquer login, confere a cada 10 minutos. Quando há versão nova, o botão vermelho **Atualizar para…** aparece no alto para todos, e qualquer um pode tocar.
- Se ninguém tocar, 5 a 7 minutos depois a tela atualiza sozinha, no primeiro momento livre (sem folha aberta, nada escrito num campo, 20 s sem mexer, como a 2.61). Os outros computadores recarregam sozinhos pela 2.61.
- O servidor guarda a resposta do GitHub por 3 minutos (arquivo `.versao-github` na pasta do site), para os computadores não perguntarem ao GitHub ao mesmo tempo. O toque no número da versão e a atualização de verdade continuam perguntando na hora. A trava de uma atualização por minuto continua.
- Se der errado (sem internet, GitHub fora), tenta de novo em 10 minutos, sem aviso; o botão vermelho continua lá.
- A primeira vez (sair da 4.45, 4.46 ou 4.47 para a 4.48) ainda é no toque: qualquer login, até o do computador da loja, toca no número da versão no rodapé (fim da tela) e depois em **Atualizar agora**.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Lista de convidados do evento (só dar a entrada) e o cupom mágico com a criança já no espaço (4.47)

O dono: "faça um botão evento ... os pais compraram o pacote de hora de 2 horas ... todos esses na lista e a opção só dar entrada lá ...
os que estão em amarelo ... debite 2 horas deles ... Isso é só para o Anália. O Morumbi ainda não tem isso".

- **Importar (só o gestor):** Ajustes › Eventos › Lista de convidados › **Importar a lista**. Copie as linhas da planilha do evento no
  Excel e cole no quadro. Escolha o nome do evento, a unidade (já vem ANÁLIA FRANCO) e as horas de cada convite (2h). **Conferir a lista**
  mostra cada convidado antes de salvar; "Lucas / Bia" vira dois convidados.
- **As linhas amarelas da planilha** (as que as meninas já lançaram por dentro do sistema): marque **lançado no sistema** em cada uma. As
  2h saem do saldo do CPF (a criança com mais horas primeiro, sem passar de zero) e ficam no histórico do cliente como "Ajuste do gestor",
  que se desfaz por lá, se precisar. A prévia mostra quanto o CPF tem e com quanto fica.
- O mesmo convidado (mesmo CPF e nome) não entra duas vezes na lista.
- **O botão azul "Evento NOME"** aparece no alto da tela No espaço agora **só nos aparelhos da unidade do evento**, com quantos ainda
  faltam entrar. No Morumbi o botão não aparece, e o servidor recusa a entrada de um convite de outra unidade.
- Na lista há a busca (criança, responsável ou CPF) e cada convidado tem só a entrada: **Dar entrada** (um cadastro no CPF), escolher qual
  criança (mais de um cadastro no CPF) ou **Cadastrar e dar entrada** (sem cadastro: o Cadastrar abre preenchido com o nome, o
  responsável e o CPF da planilha). Quem já entrou mostra "Entrou às HH:MM".
- A entrada pelo convite: as 2h entram no saldo como **evento proprietário de R$ 0** ("CONVITE DA LISTA · nome do evento"), a criança
  entra e a sapateira é perguntada, como sempre. O mesmo convite não entra duas vezes. O Desfazer (gestor) devolve o convite à lista.
- O gestor tira um convidado (Tirar) ou **encerra a lista** quando o evento acaba: o botão some e nada é apagado.
- Na prévia há um evento de exemplo inventado (FESTA DOS DINOS).

O dono: "coloca a opção do cupom mágico naquela tela do cliente ... se colocar o código, esse é do cupom mágico, colocando o código, ele
vai aparecer lá no pagamento, que foi utilizado um cupom mágico, e ele vai dar a opção de preencher mesmo que o cliente já tenha entrado
... Naquela tela onde depois que o cliente entrou, eu clico no cliente, aí vai aparecer cupom mágico, eu clico e posso colocar o código".

- Na ficha de quem está no espaço (tocar no nome do cliente) há o botão dourado **Cupom mágico**. Digite o código e toque em
  **Conferir** (conferir não gasta o cupom); válido, aparece **Usar o cupom agora**.
- **O código válido é a autorização:** não pede a senha do gestor. Código que não existe, cancelado, vencido ou já usado não libera o tempo
  (o já usado vira o alerta para o gestor, como na entrada).
- O tempo do cupom entra agora, grátis, no saldo da visita (uma venda de R$ 0 com o cupom, marcada "com a criança no espaço"). A
  recreação avulsa já lançada que ele cobre sai da conta, como quando se compra tempo durante a visita.
- **No pagamento da saída** (e na ficha) aparece "**Cupom mágico usado:** PS-XXXX-XXXX · 1h grátis nesta visita". O cupom usado na entrada
  também aparece assim (antes aparecia como "Voucher usado").
- Vale só na unidade em que a criança está. O Desfazer (gestor, até 2 minutos) tira a venda, o cupom volta a valer e a recreação avulsa
  volta para a conta.
- Na entrada, o cupom continua no atendimento e no Cadastrar, como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Sapateira: a pergunta abre só no computador que deu a entrada (4.46)

O dono: "quando eu estou dando entrada numa criança, ele está aparecendo na sapateira em todas as telas de todos os computadores. É para
aparecer só na tela que eu estou dando entrada ... Não precisa aparecer em todas".

- A pergunta da sapateira abre **só no computador (ou celular) que deu a entrada**. Os outros computadores da unidade não abrem mais a
  pergunta daquela criança.
- A causa: desde a 3.94, de 4 em 4 segundos, todo computador da unidade abria de novo a pergunta de qualquer criança da recreação que
  estivesse no espaço sem sapateira. Isso foi feito para a pergunta não sumir ao recarregar a página, mas fazia ela aparecer em todas as
  telas.
- Agora cada computador guarda as entradas que ele mesmo deu (a criança e a hora da entrada, por um dia). Se a página recarregar ou o
  app fechar antes de escolher o número, a pergunta volta **só nele**.
- Na entrada de várias crianças juntas, todas ficam marcadas no computador que deu a entrada e as perguntas vêm uma depois da outra, como
  antes. Se for preciso trocar ou pôr a sapateira em outro computador, continua pela ficha da criança (Sapateira).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Bater caixa: o gestor autoriza o fechamento quando não bate, e o valor do sistema à vista (4.45)

O dono: "no bater caixa, o gestor ... se o caixa não bater, tem que ter aí tipo essa notificação aparece toda em vermelho para o gestor,
caixa não bateu e autorizar fechamento. Então, elas podem finalizar o caixa mediante autorização do gestor ... quando elas forem bater o
caixa, elas podem visualizar o valor ... deixar o valor que tá no sistema para elas digitarem o valor que tá no caixa delas, olhando com o
que tá no sistema".

- No **Bater caixa**, cada forma (Pix, Dinheiro, Crédito, Débito, Link, A receber) mostra **o valor do sistema** em cima do campo. A
  atendente escreve o valor da notinha embaixo e vê na hora se **bateu**, se **falta** ou se **sobra** (e o total do sistema e o da
  notinha). Isto desfaz de propósito o 3.94, que escondia os valores: foi o pedido do dono.
- Se não bater, a tentativa fica registrada (como antes) e vai para o gestor o pedido **Caixa não bateu**, todo em vermelho: no cartão de
  autorizações (com o bipe), na janela de pedido em foco, no painel e em Aprovações. Mostra a unidade, quem tentou, e em cada forma a
  notinha, o sistema e a diferença. Botões: **Autorizar fechamento** e **Não autorizar**.
- **Autorizado**: aquela tentativa vira o fechamento do dia, com quem autorizou. A loja fecha (só o gestor lança, como no caixa batido) e o
  registro do dia guarda "Caixa fechado com autorização do gestor", com as diferenças. Nos Finalizados aparece "Caixa fechado com
  autorização de ..." e a diferença. A atendente recebe o aviso na tela dela.
- **Não autorizado**: a loja continua aberta; a atendente recebe o aviso e bate de novo.
- Uma tentativa por unidade espera o gestor: bater de novo troca a anterior; se bater certo, o pedido sai sozinho. Se entrou ou saiu
  dinheiro depois da tentativa, o gestor não autoriza aquela (o sistema avisa) e a atendente bate de novo. Com criança no espaço ou
  carrinho fora, também não fecha.
- O gestor que bate o caixa e não bate autoriza ali mesmo, na pendência. Continuam as 3 tentativas por dia e o "Conferi: liberar novas
  tentativas" do gestor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os tipos de venda em cada forma de pagamento do caixa (4.44)

O dono: "quando eu clicar em cada forma de pagamento, visualizar pacotes vendidos no dia, visualizar pacotes, que aí vai aparecer, eu clico
e vai listar todos os pacotes, visualizar carrinhos, aí eu clico e vai visualizar todos os carrinhos. Enfim, tudo que tiver de venda no dia,
trinchado ali pra mim poder filtrar só aquilo".

- Em Finalizados do dia, ao tocar numa forma (Crédito, Pix, Dinheiro, Débito, Link), a lista agora tem no alto os **tipos de venda** daquele
  dia: **Tudo**, **Pacotes**, **Carrinhos**, **Recreação avulsa**, **Festas**, **Produtos**, **Eventos proprietários**, **Eventos
  externos** e **Outros**. Só aparecem os que tiveram venda naquela forma; cada um mostra quantas vendas e quanto deu.
- Um toque no tipo mostra só ele: a lista, o título ("Crédito · Pacotes · R$ ...") e o total embaixo ("Total de pacotes no crédito")
  acompanham. Tocar de novo no mesmo tipo, ou em **Tudo**, volta a lista inteira.
- O tipo é o mesmo do resumo do caixa (o pacote de horas é Pacotes, o carrinho é Carrinhos...). A devolução ao cliente entra no tipo da
  venda devolvida (o total do tipo já desconta).
- Vale também para outro dia (Ontem, Outra data) e para a unidade escolhida. A lixeira do gestor continua em cada linha; depois de excluir,
  a lista volta no mesmo tipo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Insta responde as mensagens do Instagram (4.43)

O dono: "o Instagram eu não tô conseguindo responder por lá, eu tenho que conseguir responder".

- Na conversa do Instagram, embaixo, a caixa "Responder no Instagram…" com o botão **Enviar**. A resposta sai pela conta da loja
  (a mesma da conversa: pelo Zernio ou pela API oficial da Meta) e aparece na conversa na hora ("Loja · 14:05"); a conversa sai do
  "aguardando resposta".
- No computador, **Enter** envia e **Shift+Enter** pula linha. No celular, o Enter pula linha e o botão redondo envia; a caixa cresce
  com o texto e fica logo acima do teclado.
- A regra do Instagram: a loja responde à vontade até 24 h depois da última mensagem do cliente. Depois disso, até 7 dias, ainda sai
  daqui (com a marca de atendimento humano), e a tela avisa até quando ("dá para responder daqui até 16/12 às 13:49"). Passou de 7
  dias, no lugar da caixa aparece o motivo: responder pelo app do Instagram.
- Se o Instagram recusar, aparece "Não saiu: …" com o motivo e o texto volta para a caixa. Tocar em Enviar de novo não manda duas
  vezes (vai com a mesma chave de "não repetir").
- O que está sendo escrito não se perde: se chega mensagem nova na conversa aberta, a caixa continua com o texto e o cursor; e cada
  conversa guarda o seu rascunho ao trocar de uma para outra.
- A resposta volta depois pela conferência do Zernio (ou pelo webhook da Meta) com o número de lá: o Insta reconhece que é a mesma e
  não repete.
- O WhatsApp continua só para ver (a resposta continua no celular da loja).
- Pelo Zernio, o número da conversa fica guardado na conversa (na conferência); se faltar, o Insta procura na caixa de entrada do
  Zernio pelo cliente. Pela API oficial, o app da Meta precisa da permissão de mensagens (a mesma de ler); responder depois de 24 h
  precisa também da permissão de atendimento humano (Human Agent) aprovada pela Meta.
- No servidor: ação `enviar` em `api/conversas.php` (`cvEnviar` em `api/conversas-lib.php`); a conversa aberta traz `resp`
  (pode responder, por qual conta e até quando).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O app da Duda mostra em verde quantas crianças estão agora em cada unidade (4.42)

O dono: "no da Duda, eu quero visualizar, tipo, um número verde. Isso tem que ser uma informação clara embaixo ... de cada unidade.
Quantas crianças que eu tenho no Anália e quantas crianças que eu tenho no Morumbi."

- No Resumo do app da Duda, logo embaixo da escolha das unidades: "Crianças no espaço agora · ao vivo · 14:44", com um quadro para
  cada lugar (Morumbi e Anália Franco): o número grande em verde ("2 crianças agora") e, embaixo, quantas passaram hoje (cada
  criança uma vez: quem já saiu hoje e quem está lá) e quantas estão na festa. Com ninguém no espaço, o zero fica cinza.
- Em "Cada unidade", embaixo do nome do Play Morumbi e do Play Anália Franco, a linha verde "2 crianças agora · 5 hoje".
- Conta quem deu entrada hoje e ainda não saiu, pela unidade em que entrou: o Play e a Casa Tom do mesmo lugar contam juntos.
  A criança que ficou de outro dia sem saída e as crianças de exemplo não contam. Sem unidade (raro): "E mais N sem unidade".
- Escolhida uma unidade lá em cima, aparece só o quadro do lugar dela; em Todas, os dois.
- Vem do sistema (não da planilha) e se renova sozinho a cada minuto com o app aberto, e quando o app volta a aparecer.
- Só com o login do app da Duda.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O app da Duda ganha o ícone Pacotes: ver os pacotes e criar pacote novo (4.41)

O dono: "Coloca no app da Duda opção dela criar pacote e também ver os pacotes que estão criados" e "Ai coloca um ícone pacote".

- No alto do app da Duda, ao lado do botão do cupom mágico, o botão com o ícone de pacote (no celular só o ícone; no computador
  "Pacotes"). Também no Menu, na parte "Loja".
- A folha "Pacotes" mostra os pacotes de horas que as meninas vendem no atendimento (os mesmos de Ajustes → Pacotes no Play Space):
  horas, nome, se é "Só as horas" ou "Com produto", o valor, quanto sai a hora e em quantas vezes parcela.
- "Criar pacote": escolhe as horas (2, 3, 4, 5, 10, 15, 20, 30 ou digita), o valor (aceita "380,50"), o que vem no pacote
  (só as horas ou com produto, e qual produto), o nome (opcional) e a parcela. Embaixo do valor a conta pronta:
  "4 horas por R$ 380,50 · R$ 95,13 a hora · ou 3x de R$ 126,83".
- Ao salvar, o pacote entra na lista dos pacotes do Play Space (o mesmo lugar de Ajustes → Pacotes) e já aparece no atendimento das
  outras telas. Volta para a lista com o pacote novo marcado "novo". Pacote igual (mesmo tempo, valor, tipo e nome) não entra.
  Fica no histórico de alterações: "Pacote novo pelo app da Duda ... por (nome)".
- Mudar ou apagar um pacote continua no Play Space (Ajustes → Pacotes).
- Só com o login do app da Duda (gestor com a chave da Duda). Sem ele, o servidor responde "Entre de novo para continuar".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Insta traz as conversas antigas do Instagram e mostra em vermelho quem aguarda resposta (4.40)

O dono: "No módulo Instagram, eu quero que você puxe as conversas também ... que tava no Instagram, que tem no Instagram ... tem um
aguardando 1 hora. Eu quero visualizar quem que é. Eu quero que ele mostre em vermelho, que ele tá aguardando 1 hora."

- As conversas antigas (Instagram pelo Zernio): antes o Insta trazia só a primeira página da caixa de entrada (as conversas mais novas).
  Agora ele anda página por página na lista do Zernio (com o cursor), da conversa mais nova para a mais antiga, e traz as últimas
  25 mensagens de cada uma, sem aviso no celular e sem marcar como não lida. Cada vez anda no máximo uns 20 segundos e guarda onde
  parou; a próxima conferência (a cada minuto, com alguém usando o Play Space ou o Insta) continua dali, até o fim da lista ou até
  600 conversas. A conversa que já está aqui em dia não é pedida de novo. Começa sozinho nas contas já conectadas.
  Em Contas, a conta mostra "trazendo as conversas antigas (N até agora)" e, no fim, "conversas antigas trazidas".
- Quem aguarda resposta: o tempo conta da primeira mensagem do cliente depois da última resposta da loja. Com 1 hora ou mais fica
  vermelho; antes, amarelo. Vale para quem escreveu há até 7 dias (mais antigo fica só a etiqueta "sem resposta").
  - Conversas: a linha de quem aguarda fica rosada e diz "Aguardando há 1 h 20 min"; no alto, a faixa vermelha "N pessoas aguardando
    resposta há 1 hora ou mais · Ver quem é"; o botão "Sem resposta" virou "Aguardando", com o número, e lista quem espera há mais tempo
    primeiro.
  - Na conversa aberta, a faixa "Aguardando resposta há ..." embaixo do nome.
  - Painel: em cima de tudo, "Aguardando resposta agora" (quem espera há mais tempo primeiro), não importa o período escolhido.
  - Os tempos andam sozinhos na tela (a cada 30 segundos); quando a loja responde no Instagram, o vermelho some na próxima conferência.

No servidor: `zrHistorico` (conversas-lib.php) guarda o progresso na conta do Zernio (`hist_cursor`, `hist_pos`, `hist_n`, `hist_ok`);
roda no "Usar no Insta" e na conferência de tempos em tempos (`cvSincronizarDepois`) até terminar; para depois de 30 falhas seguidas.
As conversas vão para a tela com `aguarda` (desde quando o cliente espera; `cvComEspera`), e o Painel ganha `aguardando` (`cvAguardandoAgora`).
Testado com um Zernio de mentira (130 conversas inventadas em 3 páginas).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os botões do cupom mágico do sistema em dourado clarinho (4.39)

O dono: "deixa os botões do sistema mais fraquinhos também."

- No Play Space, os botões do cupom mágico ficam no mesmo dourado clarinho (champanhe) do app da Duda: o "Cupom mágico" do Espaço
  (no computador e o quadrado grande no celular), o da conta do gestor, as opções marcadas (tempo e validade) e o "Valendo" da lista.
- O bilhete continua no dourado vivo. O "Criar o cupom mágico" continua na cor principal do sistema.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. No app da Duda, o bilhete volta ao dourado vivo; o pastel fica só nos botões (4.38)

O dono: "o dourado tem que ser mais vivo. O dourado que eu tava falando tem que ser mais fraco é no botão de clicar ... o dourado tem
que ser tipo um golden ticket."

- O bilhete do cupom no app da Duda é o mesmo dourado vivo do sistema (o pastel da 4.37 saiu do desenho: `cmagPastel` não existe mais e
  `cupom.js` exporta só `composto` e `noBranco`).
- O dourado pastel (champanhe) fica nos botões do app da Duda: a varinha no alto, o "Criar o cupom mágico" e as opções marcadas.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom mágico no app da Duda, em dourado pastel (4.37)

O dono: "no site da Duda, eu preciso que você também coloque a opção de cupom mágico. Tanto a varinha, tanto cupom mágico. E mude
dourado, achei dourado muito pá. Coloca um dourado mais pastel, algo que combine com a estética dela."

- **A varinha no alto do app da Duda**, ao lado do "Exportar relatório", num dourado pastel (champanhe). No celular fica só a varinha;
  no computador, "Cupom mágico". O Menu também tem "Cupom mágico".
- **A folha do cupom** é a mesma do Play Space: para quem é, o WhatsApp do cliente, o tempo (0h30 a 4h), a validade (1, 3 ou 6 meses ou
  sem prazo) e o recado. Depois de criar: o bilhete, "Enviar no WhatsApp", "Baixar o PDF", "Baixar a imagem", "Copiar o código" e
  "Cancelar este cupom". Embaixo, a lista dos cupons criados (valendo, usado, venceu, cancelado), os do sistema e os da Duda juntos.
- **O código vale na recepção do mesmo jeito**: o cupom criado no app da Duda fica na mesma tabela (`cupons_magicos`), com o nome de
  quem criou. Uma entrada só.
- **O bilhete em pastel**: o desenho é o mesmo do sistema. O build copia o trecho marcado `@cupom-desenho` de `src/playspace.html` para
  `playspace/Duda/cupom.js` (não edite esse arquivo). No app da Duda o bilhete passa pelo `cmagPastel`: o ouro fica mais claro e mais
  suave e a fita roxa vira rosa-framboesa, a cor da Duda; as letras escuras continuam escuras. O Play Space continua com o dourado clássico.
- **No servidor**: `cmagCriar` e `cmagCancelar` (em `api/lib.php`) servem o sistema (`cmag_criar`, `cmag_cancelar`) e o app da Duda
  (`duda_cmag_lista`, `duda_cmag_criar`, `duda_cmag_cancelar`, em `financas/api.php`). O app da Duda só cria cupom com o login da Duda
  (gestor com a chave da Duda); sem ele, 401.
- O PDF do cupom usa o jsPDF do cdnjs (como no sistema) e as letras do bilhete (Great Vibes, Cinzel, Zilla Slab) vêm do Google Fonts;
  os dois só carregam quando a folha do cupom abre.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Evento proprietário em azul, no caixa com o centro de custo dele; o pacote que vira evento (4.36)

Pedido do dono: "eu quero um ícone azul e quero que esse produto fique azul, que é o evento proprietário ... ele tá com um pacote hoje do Mickey e do K-pop. Mas, na verdade, eles são eventos proprietários ... quando as meninas lançarem ele vai para eventos proprietários. Ele não vai pro caixa da Play"; e "se elas lançarem, entra no caixa, mas entra no caixa com a discriminação que é um evento proprietário, que ele vai pro centro de custo do evento proprietário em azul".

- **As cores trocaram:** evento proprietário em **azul**, evento externo em **roxo** (no atendimento, no caixa, em Ajustes e nas Finanças). O ícone da lista de eventos no atendimento fica azul.
- **Pacote → evento proprietário (só o gestor):** em Ajustes → Pacotes, dentro do pacote, o botão azul "Passar para evento proprietário". O pacote sai da lista e vira evento proprietário com as mesmas horas e o mesmo valor; o nome vai junto (sem a palavra "PACOTE") e, se o pacote tinha produto, ele entra no nome ("MICKEY · COM KIT"). Vale nas duas unidades (o gestor muda em Eventos, se quiser só numa). Pacote e evento são salvos juntos; tem Desfazer. A atendente não vê o botão e o servidor recusa.
- **No caixa:** o evento **entra no caixa** (nas formas de pagamento, no total do dia, na lista de cada forma e no Bater caixa, porque o dinheiro está na gaveta e na maquininha). Fica discriminado: a linha "Eventos proprietários" em azul (entra no caixa · centro de custo Evento proprietário, à parte do Play) e, no **Centro de custo**, a linha "Evento proprietário" de cada unidade, em azul; o Play fica sem o evento. O papel do caixa também tem as duas linhas. O evento de outro dia devolvido hoje sai da linha do evento.
- **Continua fora do faturamento da Play:** painel do gestor, meta e Finanças (faturado), como na 3.89.
- **Paga na hora:** o evento é pacote de horas (as horas vão para o saldo), então se paga na venda, como o pacote, mesmo com a entrada da criança.
- **O marcado:** o evento escolhido no atendimento agora fica com o fundo na cor dele (antes ficava claro com a letra branca).
- **As vendas já feitas** como pacote do Mickey ou do K-pop continuam como foram (no Play).

**Conferido** (servidor de teste, dados inventados, computador e celular): o gestor passa o "MICKEY TESTE" (4 h, R$ 300, com produto) para evento e ele volta do servidor como "MICKEY TESTE · COM KIT TESTE", fora dos pacotes; o "PACOTE KPOP TESTE" vira "KPOP TESTE" e o Desfazer volta tudo; a atendente não vê o botão e o servidor recusa. No atendimento, ícone e evento proprietário em azul, externo em roxo; a venda fica EVENTO PROPRIETÁRIO de 4 h no Pix, paga na hora. Com outra venda da Play no Pix: o caixa soma as duas no Pix e no total, o centro de custo mostra o Play sem o evento e "Evento proprietário" com R$ 300 em azul (a soma dá o total), a lista do Pix mostra o evento, o papel tem as linhas, e o Bater caixa com a notinha incluindo o evento bate. 37 conferências, sem erro na página nem no PHP; tudo cabe na tela do celular.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom mágico na tela Cadastrar (4.35)

O dono mandou a foto da tela **Cadastrar** e pediu: **"Nessa tela você coloque a opção digitar o cupom mágico, que é o cupom que só a Duda gera ... esse cupom só pode ser usado uma vez. Usou, expirou."**

- No **Cadastrar** (cadastro novo), embaixo do voucher, entrou a faixa dourada **"Cupom mágico. Veio com o cupom da Duda? Toque aqui e digite o código"**.
- Tocou: aparece o campo do código com o botão **Conferir**. Vale tudo o que já vale na recepção:
  - colar a mensagem inteira do WhatsApp deixa só o código;
  - o código pode ser digitado em minúsculas, com espaços ou sem o "PS".
- **Conferir** não gasta o cupom. Ele mostra:
  - **"Cupom mágico válido"**, com o tempo, para quem é e até quando vale;
  - ou o problema: "não existe", "venceu em …" ou **"Não libere a entrada"** quando já foi usado (vira o alerta para o gestor, como na recepção).
- **Cadastrar** com um código escrito confere o código antes. Se não vale, o cadastro não segue: o aviso pede para corrigir o código ou apagar o campo para cadastrar sem o cupom.
- Depois do cadastro, o **atendimento** da criança abre com o cupom já conferido e o botão **"Dar entrada com o cupom"**. Tocou, a criança entra com o tempo do cupom grátis e o cupom fica usado: **não vale mais**. É o mesmo `cmag_usar` da recepção; com o iDFace ligado, o tempo vai para o saldo e a criança entra pelo rosto.
- Com **"Salvar e cadastrar outra criança"**, o cupom fica com a criança em que foi escrito. A próxima começa sem cupom, e o atendimento da primeira abre com o cupom pronto.
- Testado num computador de teste, com cupons inventados (22 conferências):
  - o cupom válido conferido e usado pelo cadastro;
  - o mesmo cupom de novo é recusado, e o cadastro não segue;
  - o código que não existe e o vencido são recusados;
  - apagado o código, cadastra normal;
  - trocar o código apaga o "válido";
  - com duas crianças, o cupom fica com a primeira;
  - no celular cabe; sem erros na página nem no servidor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O ícone do app da Duda no computador (4.34)

O dono pediu: **"Faz o ícone para baixar o app da Duda."**

- Em **Baixar o aplicativo** (pela Conta ou por Ajustes → Aplicativo no computador), o cartão **App da Duda** ganhou o botão **"Baixar o app da Duda (Windows)"**, igual aos do Play Space e das Finanças. O cartão só aparece para o gestor que tem a chave "Abre o app da Duda".
- O arquivo baixado (`Instalar App da Duda.bat`) é o mesmo instalador das Finanças, mudando só o nome, o endereço, o ícone e o perfil:
  - cria o ícone **App da Duda** (a menina na bola) na área de trabalho;
  - abre a Duda numa janela só dela, com um perfil só dela;
  - o ícone vem de `img/duda.ico`, feito do ícone do celular da Duda (16 a 256 px).
- No celular, o cartão não mostra o botão do Windows: fica **"Abrir o app da Duda"** em destaque e a explicação de **Adicionar à Tela de Início**.
- O negrito no meio do texto dos cartões ficou do tamanho do texto, e o "Abrir o app da Duda" ficou com cara de botão (antes aparecia como link azul).
- Testado num computador de teste: o arquivo baixado tem o nome certo, abre a Duda com o ícone dela e é igual ao das Finanças fora o nome, o endereço, o ícone e o perfil. O ícone está no site, a folha cabe no celular e não há erros na página. O Windows em si não foi testado aqui: o instalador é o mesmo que já funciona nas Finanças.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Na Casa Tom, só o gestor cadastra produto (4.33)

O dono pediu: **"As meninas do Tom não podem mais registrar produto ... Apenas o gestor pode registrar produto ... pode deixar o botão, mas tem que pedir autorização para o gestor ... o gestor vai receber uma notificação onde ele vai liberar. Na Casa Tom, isso."**

- O botão vermelho **"Adicionar produto"** da venda da Casa Tom continua para todos. Para quem não é gestor, ele mostra um cadeado.
- **O gestor** cadastra direto, como antes: o produto entra no cadastro da Casa Tom e já vai para a venda.
- **A equipe** preenche o nome, o valor e a categoria e escolhe:
  - **"Adicionar com a senha do gestor"**: o gestor digita a senha (ou o PIN) ali mesmo e o produto entra na hora, já na venda;
  - **"Pedir ao gestor"**: o pedido vai para o gestor, com aviso no celular dele (o mesmo aviso dos outros pedidos). Ele vê "Cadastrar produto: NOME · R$ VALOR" e toca em **Cadastrar** ou **Negar**.
- Liberado, o produto entra no cadastro da Casa Tom e vai sozinho para a venda aberta de quem pediu, com o aviso "liberou: … está no cadastro da Casa Tom e na venda". Negado, aparece "não liberou o cadastro de …".
- No histórico fica anotado quem pediu e quem liberou ("cadastrado na venda · pedido de … · liberado por …").
- Se o produto já está no cadastro da Casa Tom, o pedido nem sai: o sistema avisa para procurar na lista. Se é um produto do Play com o mesmo nome e valor, liberar faz ele valer também na Casa Tom (sem duplicar).
- O servidor também segura: na Casa Tom, só o gestor cadastra produto direto (`produto_ct_novo` responde 403 para os outros). O pedido é o tipo novo `produto`.
- Não mudou: o **"Pacote futuro → Cadastrar produto"** do Play, que a equipe continua usando.
- Os pedidos de produto já respondidos só aparecem na faixa de cima por 15 minutos (o produto já está no cadastro), para não encherem a tela de outro aparelho.
- Testado num computador de teste, com nomes e produtos inventados: a atendente não cadastra direto; o pedido chega ao gestor e, liberado, o produto vai para a venda dela; a senha certa libera na hora e a errada não; negar funciona; o gestor cadastra direto; o pacote futuro do Play continua igual; no celular a folha cabe; sem erros na página nem no servidor (39 conferências). O modo de demonstração também foi conferido.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom mágico na recepção e o cupom recortado (4.32)

O dono pediu duas coisas.

- **"Certifique que no sistema nós temos o campo para preencher esse cupom e que esse cupom vai de fato entrar para o cliente ... não que seja negado."**
  - O campo continua no **Atendimento**, embaixo do voucher: "Tem um cupom mágico? Digite o código". Ele aparece também no atendimento que abre logo depois de um cadastro novo, e no celular.
  - **Colar a mensagem inteira** do WhatsApp (ou só a linha "Código: PS-…") agora funciona: o campo fica só com o código. Antes, o texto colado era cortado e o código era recusado.
  - O código também é aceito em minúsculas, com espaços, com ou sem traços e sem o "PS".
  - Depois de "Conferir", a tela rola até o botão "Dar entrada com o cupom", para ele não ficar escondido atrás do total.
  - Com o iDFace ligado, a atendente põe o tempo do cupom no saldo e a criança entra pelo rosto. O aviso agora diz "Agora é só entrar pelo reconhecimento facial" (antes dizia "Ela entra", também para os meninos).
  - O servidor lê o código do mesmo jeito (`cupomNorm` acha o código no meio de um texto).
  - Testado num computador de teste, com cupons iguais aos de verdade (os cupons de verdade valem uma entrada só, por isso não foram usados):
    - a mensagem do WhatsApp colada, o código digitado de vários jeitos;
    - o cupom no último dia da validade (vale) e no dia seguinte (não vale, e diz a data);
    - o cupom usado em outra unidade (o Morumbi);
    - com o iDFace ligado: o tempo vai para o saldo, o acesso no aparelho é liberado e o rosto lido vira a entrada;
    - a saída: com o cupom de 1 hora, quem fica 50 minutos não paga nada, e quem fica 1h35 paga só o tempo que passou da 1 hora;
    - no celular, o campo e o botão cabem na tela.
- **"Eu consigo mandar ele já recortado? ... Eu não quero essas bordas."**
  - A imagem do cupom agora é **só o bilhete**, sem o céu roxo em volta (1620 × 740).
  - O WhatsApp troca o fundo transparente por preto (Android e computador) ou branco (iPhone). Por isso, o lado de fora dos cantos arredondados vai **branco**, como um bilhete recortado no papel.
  - Na tela do sistema, a prévia aparece recortada, com uma sombra leve.
  - O PDF ficou do tamanho do bilhete (200 × 91 mm).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Duda igual à planilha, o Painel do Insta e o cupom mágico dourado (4.31)

O dono pediu três coisas.

- **"Tudo igual à planilha", com as festas dentro do Play.**
  - As **Festas** continuam dentro do faturamento do Play, como na planilha, e aparecem **separadas**, com a parte (em %) que elas são do faturamento do Play: no tópico de cada unidade, no Resumo ("Festas no Play: R$ X · Y%"), no cartão do faturamento e no PDF.
  - **Eventos Proprietário** fica só com o que a planilha põe ali. **Bolo** e **Play Lab** voltaram para a lista.
  - As compras do cartão **"sem data na planilha"** ficam de fora, como na planilha.
  - A divisão do Escritório em janeiro e fevereiro continua como estava.
  - Os comprovantes seguem a data de cada linha.
  - Conferido com as duas planilhas (completa e geral), em um computador de teste: o faturamento e o lucro de cada unidade em cada mês bateram com a aba "Bruto x Líquido".
- **"Quando eu conectar, aparecer quem me chamou, tempo de resposta, quantas pessoas chamaram, quantas não foram respondidas, quantas foram respondidas, e umas bolinhas vermelha, verde, amarelo."**
  - O Insta ganhou a tela **Painel**, a primeira do menu. Ela abre sozinha depois de conectar uma conta.
  - Em cima, o período: **Hoje**, **7 dias** ou **30 dias**.
  - Quatro quadros: **Chamaram** (quantas pessoas mandaram mensagem), **Respondidas**, **Sem resposta** e **Tempo de resposta** (a média; até 15 minutos é "rápido", até 1 hora "dá para melhorar", mais que isso "demorado"). Tocar em um quadro filtra a lista.
  - A lista **Quem chamou** mostra cada pessoa com uma bolinha: **verde** = respondida; **amarela** = esperando há menos de 1 hora; **vermelha** = esperando há 1 hora ou mais. Primeiro as vermelhas, depois as amarelas, depois as verdes. Tocar abre a conversa, e o voltar volta para o Painel.
  - O Painel se atualiza sozinho a cada minuto.
  - Arrumado também: a prévia da mensagem não passa mais do cartão, os filtros não ficam cortados e, no computador, a conversa ocupa a altura toda.
- **"Um cupom mais rico, mais mágico, mais dourado, com bordas arredondadas."**
  - O desenho do **cupom mágico** foi refeito: bilhete dourado com bordas arredondadas, brilho de metal, rosetas finas no fundo, moldura com pérolas e arabescos, o título "Cupom Mágico" em letra cursiva, varinha com estrela, faixa roxa com o tempo de brincadeira, e o selo dourado com o castelo no canhoto.
  - O código, o nome, o recado e a validade continuam no mesmo lugar. O PDF, a imagem e o WhatsApp usam o desenho novo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Exportar relatório, a Duda contornada e a barra no pé da tela (4.30)

O dono pediu três coisas no app da Duda.

- **"Uma opção lá em cima, em vermelho, exportar relatório. Se eu tiver só no Tom, ele exporta só do Tom; se eu tiver em todos, de todos."**
  - No alto, ao lado do **Sair**, entrou o botão vermelho **Exportar relatório** (no celular, **Exportar**; em celular bem estreito, só o desenho).
  - Ele baixa o **PDF do relatório** (4 páginas: o resultado e o risco de cada unidade, mês a mês, a folga e os números), o mesmo do cartão "Baixar em PDF" do Resumo.
  - O PDF segue **as unidades escolhidas** nos botões de cima (Todas, uma unidade, as duas Play, as duas Casa Tom...) e **o período** escolhido. O nome das unidades sai no alto do PDF e no aviso "PDF baixado ✓ · ...".
  - Enquanto gera, o botão diz "Gerando…" e não aceita outro toque.
- **"Lá em cima eu quero a Duda, igual na tela inicial ... deixa ela inteira, com aquele quadradinho vermelho, que fica melhor; não deixa só o rosto."**
  - No lugar da coroa, o alto mostra **o ícone do app** (a menina inteira, na bola, no quadrado vermelho), o mesmo da tela de início (`Duda/icone-192.png`).
- **"Essa barra de menu de baixo tem que estar lá embaixo no telefone, não um pouco pra cima, porque aí tem um espaço vazio."**
  - A barra desceu: fica a 10 px da beirada (no iPhone, logo acima do tracinho de baixo).
  - No app da tela de início, alguns aparelhos com o sistema novo da Apple deixam a página mais curta que a tela: sobra embaixo um espaço vazio do tamanho da faixa do relógio, e a barra parecia "um pouco pra cima". Agora a página mede essa sobra e estica o relatório, a barra, as folhas e o Instagram até o fim da tela. Ela só mexe quando a conta fecha certinho (o app está na tela toda e a sobra é igual à faixa do relógio); nos outros aparelhos nada muda.
  - Se ainda sobrar espaço embaixo: apague o ícone do app da Duda da tela de início e adicione de novo (Safari → Compartilhar → Adicionar à Tela de Início).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Instagram dentro do app da Duda (4.29)

O dono pediu: "coloque lá embaixo a caixinha do Instagram e puxe para esse sistema o módulo Insta… eu já vou conectar o Instagram por agora".

- **Na barra de baixo do app da Duda entrou o botão do Instagram** (rosa), antes do Menu.
  - No celular ele se chama **Insta** e é estreito, como o Menu, para os nomes das 4 escolhidas continuarem cabendo inteiros. Em celular bem estreito (até 340 px), o Insta e o Menu ficam só com o desenho.
  - No computador ele se chama **Instagram** e fica no pé da barra do lado, em "Redes". Se a barra precisar rolar (tela baixa), ele continua preso embaixo, sempre à vista. Em telas de até 900 px de altura, os botões da barra do lado ficam um pouco mais baixos para tudo caber.
  - No Menu também tem um grupo "Instagram".
- **O botão abre o Insta do Play Space por cima do relatório**, com tudo dele: as conversas, a agenda, os avisos e as Contas. Em cima fica o botão **Relatório**, que volta para os números. A tecla Esc e o voltar do celular também fecham.
- **Como conectar o Instagram:**
  1. Toque em **Instagram** e depois em **Contas**.
  2. Cole a chave do Zernio (começa com `sk_`) no lugar dela e toque em guardar. A chave só é colada nessa tela, nunca no chat nem num arquivo.
  3. Toque em **Conectar o Instagram** e entre com a conta do Instagram.
  4. No fim, o app da Duda abre de novo, já no Instagram, com o aviso de que a conta foi conectada.
- O Zernio é um serviço pago à parte, com a conta do próprio dono.
- A conta conectada aqui é a mesma do Insta do Play Space: conectar por um lado vale para os dois.

**Como funciona por dentro (segurança):**
- O login da Duda é das Finanças (cookie PSFINANCAS) e não chega na pasta `/api`. Por isso, ao tocar em Instagram, o app pede um **bilhete** às Finanças (ação `duda_insta`). O bilhete vale 2 minutos e uma vez só, e só sai para a Duda logada.
- O Insta abre em `../insta/?duda=1` e troca o bilhete (ação `duda_bilhete` do `conversas.php`) por um login do Play Space **só para o Insta** (`so_insta`).
  - Esse login abre só o Insta e os avisos do celular dele.
  - Qualquer outra tela do Play Space pede o login de novo.
  - Se já houver um gestor logado no Play Space nesse navegador, ele continua como está.
- O login do Insta é o mesmo usuário gestor da Duda. Se ele deixar de abrir o app da Duda, o bilhete é recusado.
- Ao conectar pelo app da Duda, a volta do Zernio (`insta-zernio.php`) ou da Meta (`insta-retorno.php`) vai para `../Duda/#insta&contas=…`, que reabre o Instagram dentro do app.
  - Essa volta passa por uma página pequena do próprio site, que leva ao app. O login do app da Duda é SameSite=Strict, e numa volta direta de outro site o Safari pode não mandar esse login.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os ícones dos cartões em bloco preto e o alto mais limpo, na Duda (4.28)

O dono pediu ícones mais modernos ("não acho que tá conversando"). Escolheu a opção 3 de três e pediu: "o despesas você pode deixar em vermelhinho".

- **Saíram os ícones 3D** (cofrinho, caixa registradora, notinha e boia) dos 4 cartões do Resumo.
- **Entraram ícones de traço**, desenhados no próprio código (sem imagem):
  - Líquido: uma linha que sobe.
  - Faturamento: uma nota de dinheiro.
  - Despesas: uma notinha.
  - Folga antes do vermelho: um marcador (velocímetro).
- **O quadradinho é preto, com o traço claro.** Combina com os botões pretos (Relatório e a unidade escolhida).
- **Despesas fica num quadradinho vermelho** (o mesmo vermelho do botão de anexar a planilha).
- **No cartão verde do Líquido**, o quadradinho é branco e o traço é verde. Se der prejuízo, o cartão fica vermelho e o traço também.
- A coroa do alto não mudou. Os arquivos ic-*.webp antigos continuam na pasta, sem uso nos cartões.

- **Saíram do alto do app** (o dono mandou o print riscado: "tira esses dois aí"):
  - o botão vermelho "Anexar a planilha", ao lado do Sair;
  - o menu "Relatório | Da planilha". O app fica sempre no Relatório.
- **Para anexar ou trocar a planilha**, o botão vermelho continua no fim do Resumo, no cartão "De onde vêm os números". Ele também aparece no aviso "Falta o faturamento de…".
- Os lucros da planilha continuam sendo guardados quando ela é anexada, só não aparecem mais numa tela própria.
- **Saiu a frase embaixo dos botões das unidades** ("Mostrando só … Sem o investimento. Toque em qualquer número…"). O dono: "pode tirar, não precisa".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. As unidades no alto do Resumo da Duda (4.27)

O dono pediu: "Lá em cima, a Play deu lucro, não precisa. Você vai deixar Anália Franco Play, Morumbi Play, Casa Tom Morumbi, Casa Tom Anália. Eu posso selecionar e ele vai me apresentar só o custo dessa unidade, só o lucro dessa unidade. Se eu colocar todos, é tudo junto."

- **Saiu a frase** "A Play Space deu lucro de janeiro a dezembro" do alto do Resumo.
- **No lugar, cinco botões:** Todas, Play Morumbi, Play Anália Franco, Casa Tom Morumbi e Casa Tom Anália Franco.
  - Tocar numa unidade mostra só ela: o faturamento, as despesas, o líquido (lucro ou prejuízo) e a folga dela.
  - Todas mostra tudo junto (todas as unidades, também os Eventos; o investimento fica à parte).
  - O botão escolhido fica preto e é guardado para a próxima vez.
- **No computador e no tablet**, os cinco ficam numa linha. **No celular**, Todas fica em cima e as quatro unidades em duas colunas (Play em cima, Casa Tom embaixo).
- O filtro "Todas as unidades" lá de cima continua. Ele serve para escolher mais de uma (por exemplo, os dois Play juntos) e vale para as outras abas.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O botão vermelho de anexar a planilha na Duda (4.26)

O dono pediu: "Onde eu anexo essa planilha coloca um botão vermelho."

- **No alto, ao lado do Sair:** um botão vermelho que abre a escolha da planilha, em qualquer tela do app.
  - No computador e no tablet: "Anexar a planilha".
  - No celular: "Planilha".
  - Nos celulares bem estreitos (menos de 360 px): só o ícone.
- **Os outros botões de anexar** também ficaram vermelhos, com o mesmo tom (#C62F3D). São os do aviso do faturamento que falta, de "De onde vêm os números" (era claro), de "Da planilha" e das telas vazias.
- Antes, a planilha "excel completa" foi testada só no computador de teste: entraram 4.309 linhas de faturamento, de janeiro a 22 de novembro. A soma de cada mês bateu com a planilha.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Duda com o faturamento da planilha como histórico e os lucros em "Da planilha" (4.25)

O dono pediu:

- "Importe os lucros também. E as informações que temos lá, da planilha. Isso tem que estar em um menu em cima."
- "Por que não entrou o que faturou na planilha? A gente já tem uma planilha com o que faturou. Subiu as despesas, mas não subiu o que faturou para já dar o abatimento."
- "Lá tem o faturamento desde janeiro. Esse sistema da Duda atualiza diariamente igual o sistema da Play. Só que tem que colocar a planilha também, que é o histórico."

**Por que o faturamento não aparecia:**

- Sem a planilha anexada no app da Duda, as despesas vinham das Finanças, e o faturamento das lojas (Play, Casa Tom e Festas) vinha só das vendas do sistema. Os meses de antes do sistema ficavam com despesa e sem faturamento.
- Testada aqui com a planilha geral de verdade (só no computador de teste, nada saiu de lá), a leitura do "Anexar a planilha" traz o faturamento de janeiro a novembro. A planilha precisa ser anexada no app da Duda uma vez. Não dá para colocá-la no sistema por fora.

**O que mudou:**

- **O histórico das Finanças:** se a planilha do financeiro foi importada nas Finanças, o faturamento das lojas que veio dela entra na Duda até o último dia dela. Depois desse dia, entram as vendas do sistema. As vendas do sistema de antes desse dia não entram, para não contar duas vezes. A planilha anexada na Duda continua valendo primeiro.
- **O aviso do faturamento que falta:** quando há meses com despesas e sem faturamento, aparece no alto do Resumo o aviso "Falta o faturamento de janeiro a setembro", com o botão **Anexar a planilha**.
- **"De onde vêm os números"** diz até quando o faturamento é o da planilha das Finanças.
- **O leitor da aba "Faturamento (Receita)"** para no próximo cabeçalho. A aba da planilha geral tem outro quadro embaixo, que não é faturamento.

**"Da planilha", no menu de cima ("Relatório | Da planilha"):**

- Ao anexar, o app lê também as abas **"Bruto x Líquido - rec x dep"** e **"Margem de Faturamento"**. Os números ficam como estão na planilha.
- Seções:
  - **Lucros:** o lucro bruto e o líquido, com a margem, o faturamento bruto e as despesas. Mostra cada unidade e o mês a mês. A aba tem dois lucros, e o botão escolhe qual ver:
    - **Pelo fluxo de caixa:** o líquido é o caixa líquido menos as despesas.
    - **Pelo faturamento:** o líquido é o faturamento líquido menos as despesas.
  - **Faturamento**, **Fluxo de caixa** e **Despesas:** o bruto e o líquido de cada unidade. As despesas mostram o investimento à parte.
  - **Metas e margem:** as metas de lucro (50%, 20% e 10%), as despesas previstas e as despesas fixas e variáveis de cada mês. Mostra também a conta da planilha: faturamento = despesas ÷ (1 − margem).
- O filtro de unidades, o ano e o mês de cima valem aqui também. Tocar num mês da tabela mostra só ele.
- O menu de baixo volta ao Relatório. As setas do teclado só trocam de aba no Relatório.
- Quem já anexou a planilha antes da 4.25 precisa anexar a mesma planilha de novo para os lucros entrarem. O cartão "De onde vêm os números" avisa.

No servidor:

- `duda_importar_fim` guarda as contas da planilha (`resumo`, limpas e com tamanho máximo) junto com a planilha. Uma planilha sem essas abas apaga as contas antigas.
- `duda_planilha` devolve essas contas.
- `dudaFinFim()` dá o último dia do faturamento das lojas que veio da importação da planilha nas Finanças.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Duda com um tópico por unidade, o menu por grupos (embaixo no celular, na lateral no computador) e a entrada vermelha no computador (4.24)

O dono pediu:

- "Cadê o Anália Franco? Cadê o Casa Tom Anália? Cadê o Casa Tom Morumbi? Cadê o Morumbi? E cadê também o total… despesas, lucro, líquido, tudo destrinchado."
- "Me dê 3 opções de menus… coloque também lá embaixo o menu para passar, igual o da Play Space. Quando for pro computador, ele vai pra lateral." Depois: "Gostei do dois, muda esses ícones, ainda não tá batendo" (escolheu o traço da Play Space) e "crie uma lógica de menu, porque tá espalhado, e com ícones; lá embaixo personalizamos".
- Sobre a tela de entrar: "Gostei da maneira antiga no telefone e no computador gostei tudo vermelho no fundo."
- No tablet, o texto "FATURAMENTO" saía do quadro.

**O Resumo, em tópicos:**

- **Total:** em cima, com as unidades escolhidas e o período. Os quatro quadros são o **Líquido** (lucro ou prejuízo, com a margem), o **Faturamento**, as **Despesas** e a **Folga antes do vermelho**.
- **Cada unidade:** um tópico para cada uma, nesta ordem: Play Morumbi, Play Anália Franco, Casa Tom Morumbi, Casa Tom Anália Franco e, depois, Eventos Proprietário e Evento Externo. A soma de todas é o Total.
- Cada tópico tem três linhas, e cada linha abre o detalhe:
  - **Faturamento:** abre por tipo de venda (pacote, recreação avulsa, produto…), por mês, por semana e cada venda.
  - **Despesas:** abre as fixas e as variáveis, para onde foi o dinheiro, por mês e cada conta.
  - **Líquido:** abre o que entrou menos o que saiu, por mês e por semana.
- O nome da unidade (em cima do tópico) abre tudo dela. O selo de risco aparece ao lado do nome.
- Embaixo ficam "O que mais vendeu" e "Para onde foi o dinheiro", lado a lado no computador.
- Com uma unidade só escolhida no filtro, os tópicos não aparecem, porque o Total já é ela.

**O menu de baixo (no computador, na lateral):**

- Foram feitos 3 jeitos de menu (só os ícones, ícone e nome, e pílulas). O dono escolheu o **ícone e nome**: o nome fica embaixo de cada ícone.
- **A lógica do menu** (o dono: "crie uma lógica de menu, porque tá espalhado, e com ícones; lá embaixo personalizamos"): as abas ficam na ordem do assunto, em 4 grupos:
  - **Visão geral:** Resumo e Unidades.
  - **Dinheiro:** Faturamento, Recebimentos e Despesas.
  - **Por período:** Mês a mês e Semanas.
  - **Metas e festas:** Metas e Festas.
- Passar o dedo de lado também segue essa ordem.
- **No celular e no tablet em pé:** o menu fica embaixo, flutuando, como o da Play Space, sem precisar rolar. Ele mostra **as 4 abas escolhidas** (no começo: Resumo, Unidades, Faturamento e Despesas) e o botão **Menu**.
  - O **Menu** abre todas as abas, por grupo, com os ícones. Tocar numa vai para ela.
  - **Personalizar o menu de baixo** (no fim do Menu): marque até 4 abas para ficar lá embaixo. Para pôr outra, tire uma antes. O app lembra a escolha.
  - Se a aba aberta não está entre as 4, o botão Menu fica preto, para mostrar onde você está.
- **No computador e no celular deitado:** o menu vai para a lateral esquerda, como o da Play Space, com todas as abas. Os grupos ficam separados por um traço e, no computador, com o nome do grupo em cima.
- **Os ícones são os de traço da Play Space:** painel (Resumo), o pino (Unidades), o caixa (Faturamento), a moeda (Recebimentos), a notinha (Despesas), a agenda (Mês a mês), a agenda com a semana marcada (Semanas), a meta batida (Metas) e o chapéu de festa (Festas). O Menu tem os quatro quadradinhos.
- As abas de cima saem, porque o nome já está no menu, e sobra mais tela.
- **Os nomes cabem inteiros, sem "…":** embaixo, o botão Menu é mais estreito e as letras ficam um pouco mais juntas. Se um nome ainda não cabe (por exemplo "Recebimentos" num celular estreito), as letras dos 5 botões diminuem juntas, até 9 px, para ficarem do mesmo tamanho. Na lateral do computador, cada botão tem 92 px de largura (a lateral tem 108 px); no celular deitado, 86 px.
- No computador, as setas ← e → do teclado continuam passando as abas.

**A tela de entrar:**

- **No computador:** a tela inteira fica no vermelho em que a menina foi feita (#BF2837), sem o quadrado em volta dela. O cartão de entrar continua claro, com o botão preto.
- **No celular (e no tablet em pé):** a tela de entrar fica como era (o branco pastel com a menina no quadrado vermelho).

**Os quadros de cima no tablet:**

- Até 999 px de largura, os quatro quadros ficam em duas colunas (2 em cima, 2 embaixo). O "FATURAMENTO" e os valores grandes (até milhões) cabem dentro do quadro, sem quebrar o "R$" numa linha separada.
- No Android de 360 px, o desenho do quadro fica um pouco menor, para o "FATURAMENTO" não encostar na setinha. Abaixo de 360 px, o valor grande diminui com a tela, para "R$ 1.044.404,00" caber.
- Do computador para cima (1000 px ou mais), continuam os quatro lado a lado.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Duda com abas, filtro de unidades, tudo destrinchável e a planilha inteira (4.23)

O dono pediu: "eu quero abas separadas… eu quero poder passar as coisas", "tira esse rosa de cima também, coloca na mesma cor da intro", "se eu clicar no lucro, eu tenho que ver o que foi vendido em pacote… se eu clicar em despesa, eu quero ver o que foi de despesa", "separe… Casa Tom Morumbi e Casa Tom Anália… Play Space Morumbi e Play Space Anália… se eu quiser selecionar dois, eu seleciono", "deixa ela no primeiro mesmo… só faz os recortes" e "sempre fazer uma boa experiência para o computador também".

**O topo e as abas:**

- O topo tem a cor da tela de entrar (#FFF9F0), sem o rosa.
- As abas ficam em cima: Resumo, Mês a mês, Unidades, Faturamento, Despesas, Recebimentos, Semanas, Metas e Festas.
- No celular, passe o dedo para o lado para ir de uma aba para outra. No computador, toque na aba ou use as setas ← e → do teclado.
- O app lembra a última aba aberta.

**Os filtros (logo abaixo das abas):**

- **Período:** o ano todo ou um mês.
- **Unidades:** uma, duas ou todas. Há os grupos Play (Morumbi e Anália Franco), Casa Tom (Morumbi e Anália Franco) e Eventos. "Marcar os dois" marca o grupo inteiro.
- Tudo muda junto: os números, os gráficos, as abas e o PDF (o PDF sai só com as unidades escolhidas).

**Tudo destrinchável:**

- Todo número com a setinha (›) abre uma folha com o que tem dentro. No celular, a folha sobe de baixo; no computador, ela abre do lado direito.
- Exemplo: Lucro → o que entrou (pacote, recreação avulsa, produto…) e o que saiu → Pacote → por unidade e por mês → "Ver cada venda" (cada lançamento, com a data).
- Despesas → cada centro de custo (aluguel, folha…) → por unidade e por mês → cada conta.
- O "‹" (ou o Voltar do celular) volta uma folha. O "×" (ou a tecla Esc) fecha.

**As abas novas:**

- **Recebimentos:** o bruto (o que foi vendido), o líquido (o que entrou de verdade) e a diferença. Por forma de pagamento (Pix, crédito, débito, dinheiro, link), mês a mês, o que entrou no caixa e os repasses da Rede.
- **Semanas:** cada mês em 3 partes, como na planilha: do dia 1 ao 7, do 8 ao 15 e do 16 ao fim.
- **Metas:** quanto cada unidade precisa faturar por mês para empatar, ter 10%, 20% ou 50% de lucro. A conta é a da planilha: a despesa média dos últimos 3 meses ÷ (1 − o lucro desejado).
- **Festas:** as festas do sistema. Fica vazia até chegar a planilha das festas.

**A planilha inteira:**

- "Anexar a planilha" agora lê também as abas "Recebimentos LÍQUIDOS" e "Rede".
- Quem já anexou antes precisa anexar a mesma planilha de novo ("Trocar a planilha") para os recebimentos aparecerem.
- Bolo e Play Lab ficam de fora (faturam pouco). As festas aparecem em "Eventos Proprietário", e o Escritório é dividido meio a meio entre o Play Morumbi e o Play Anália Franco.
- Na conferência com a própria planilha, o faturamento total, a Casa Tom e as despesas bateram no centavo. O Play Morumbi e o Play Anália Franco aparecem um pouco menores porque as festas deles estão em "Eventos Proprietário".
- Uma célula com "***" ou "-" na planilha conta como vazia.

**A menina:** voltou a ser a da primeira renderização, sem tratar a cor, numa caixa do mesmo vermelho em que ela foi feita (#BF2837).

**No computador:**

- Os cartões ficam em duas colunas.
- Nos monitores grandes (1440 pontos ou mais), a tela fica mais larga.
- O gráfico tem sempre a mesma altura, em qualquer largura de janela.
- Passar o mouse realça o que dá para clicar, e o teclado mostra um contorno no botão em foco.

**Para conferir:**

1. Abra playspace2.com.br/Duda e entre.
2. Passe o dedo para o lado (ou use as setas do teclado): as abas devem mudar.
3. Toque no lucro, depois em "Pacote" e em "Ver cada venda": deve aparecer cada venda do pacote.
4. Em "Unidades", escolha só "Casa Tom": os números devem mudar para os dois Casa Tom.
5. Anexe a planilha de novo: a aba Recebimentos deve mostrar Pix, crédito, débito e a Rede.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A cara nova da Duda: branco, rosa e botão preto, ícones novos e gráficos fáceis de ler (4.22)

O app da Duda (playspace2.com.br/Duda) ganhou uma cara nova, mais leve, com as cores pastel da Play Space.

**As cores (a regra 70/20/10):**

- 70% branco pastel (#FFF9F0): o fundo de todas as telas.
- 20% rosa-claro (#F6D6DF): o topo do relatório, a caixa da menina e os botões claros.
- 10% preto (#1F1F1F): o botão de entrar, o mês escolhido e o botão do PDF.
- O ponto do "duda." é coral (#E25B3F).
- Verde e vermelho só aparecem para lucro e prejuízo, e sempre com ▲ ou ▼, para ninguém confundir.

**A tela de entrar:**

- Em cima: "Relatório da Play Space" e o nome "duda." grande.
- A menina na bola fica numa caixa rosa. Ela não tem mais a borda vermelha em volta (as folhas da animação foram limpas).
- No computador, a menina fica à esquerda e o cartão de entrar à direita, com uma frase curta embaixo da data.

**O relatório:**

- O topo é rosa, com "duda." e "Relatório da Play Space · nome da gestora".
- O cartão do lucro é verde (vermelho se der prejuízo). Os outros cartões são brancos.
- Ícones novos em tons pastel, sem dourado: cofrinho (lucro), caixa registradora (faturamento), nota fiscal (despesas) e boia (folga antes do vermelho). A coroa e o calendário também são novos.

**Os gráficos:**

- No celular, o lucro de cada mês vira uma lista: uma linha por mês, com a barra e o valor escrito ("▲ R$ 6,1 mil").
- No computador, são colunas: verde para cima é lucro, vermelho para baixo é prejuízo. O valor fica em cima (ou embaixo) de cada coluna e o mês fica numa faixa separada, sem encostar.
- Tocar num mês mostra os detalhes daquele mês logo abaixo.
- Em "Cada unidade", cada unidade tem uma barra que sai do zero: para a direita é lucro, para a esquerda é prejuízo.

**Para conferir:** abra playspace2.com.br/Duda no celular e no computador. A tela de entrar deve estar branca com a caixa rosa da menina e o botão preto. Depois de entrar, o gráfico do celular deve ser uma lista de meses.

**Atenção no iPhone:** a barra de cima (relógio e bateria) agora fica escura sobre o fundo claro. Se o app já estava na tela de início e o relógio sumir, apague o atalho e adicione de novo pelo Safari ("Compartilhar" e depois "Adicionar à Tela de Início"). O ícone do app na tela de início não mudou.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A tela de entrar da Duda de uma cor só, a menina mais fluida e os ícones em 3D (4.21)

O dono pediu: "a transição da cor da animação tem que estar mais fluida", "tira aquela tarja ali embaixo", "coloca tudo da mesma cor no computador também", "coloca a animação mais fluida, tá travada" e, no relatório, "um ícone também de despesas, e depois total, as datas. E renderiza aquela coroa".

**A tela de entrar tem uma cor só.**
- Saíram as manchas de cor e o degradê. A tela toda é do vermelho do fundo da animação (`#BF2837`), no celular e no computador.
- No iPhone, as manchas não apareciam atrás da menina, e ela ficava dentro de um quadrado de outra cor. Com uma cor só, isso não acontece.
- O fundo da página atrás da tela de entrar também ficou desse vermelho. Se o iPhone deixar uma faixa embaixo (ou em cima) sem a tela por cima, ela fica da mesma cor e some. Antes era um vermelho escuro, e aparecia a "tarja".

**A menina anda com 30 quadros por segundo (antes, 15).**
- Os quadros estão em 6 folhas (`Duda/menina-q1.webp` a `menina-q6.webp`, cerca de 2,9 MB no total). As folhas 1 a 3 têm os quadros pares e as 4 a 6, os ímpares.
- Com as 3 primeiras, ela já anda (15 por segundo). Quando chegam as outras 3, ela fica a 30.
- Cada folha é aberta uma vez só e fica pronta na memória, para não dar soluço na troca de folha. Ao entrar no relatório, essa memória é solta.

**O relatório ganhou ícones em 3D, no jeito da menina.**
- No alto, a coroa em 3D (`Duda/ic-coroa.webp`), num quadradinho claro.
- Nas datas, um calendário (`ic-datas.webp`) antes do ano e dos meses.
- Em cada número: moedas no lucro ou prejuízo (o total, `ic-total.webp`), um saco de dinheiro no faturamento (`ic-faturamento.webp`), uma carteira nas despesas (`ic-despesas.webp`) e um escudo na folga antes do vermelho (`ic-folga.webp`).
- Os ícones foram feitos na AivanaLabs, com desenho original e sem texto.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A tela de entrar da Duda nos formatos do ponto, e a menina que não para (4.20)

O dono pediu: "a animação tá parada" (no iPhone dele a menina não andava) e "coloca a estética mais igual à do ponto do login. Só os formatos. Mas pode manter a paleta".

**A menina agora é desenhada pelo próprio app.**
- Antes ela era uma imagem animada (`menina-anda.webp`). O iPhone pode parar imagens animadas (Ajustes → Acessibilidade → Movimento) e vídeos (economia de bateria).
- Agora o app desenha a menina quadro a quadro num `<canvas>`, 15 quadros por segundo. Isso o aparelho não para, nem com "Reduzir movimento" ligado.
- Os quadros estão em 3 folhas (`Duda/menina-q1.webp`, `menina-q2.webp`, `menina-q3.webp`, cerca de 1,4 MB no total), com 48 quadros cada, sem o fundo vermelho.
- Enquanto as folhas chegam, aparece o primeiro quadro parado (`Duda/menina-0.webp`). Sem internet, ela fica parada.
- `menina-anda.webp` e `menina.webp` saíram da pasta. No servidor, os arquivos velhos podem ficar lá, mas ninguém usa mais.

**A tela de entrar tem os formatos do ponto, nas cores da Duda.**
- No fundo vermelho, manchas de cor suaves.
- No alto, a marca: o ícone do app (a menina) e o nome "duda." com o ponto dourado.
- A menina, e embaixo dela o dia de hoje (por exemplo, "quinta, 10 de dezembro").
- Um cartão creme bem arredondado com os campos em pílula ("Seu login", "Sua senha", com o olho) e o botão vermelho em pílula "Entrar e ver o relatório" com uma seta.
- Embaixo do cartão, com um escudo: "Só entra quem tem a chave do app da Duda", e o botão da versão.
- A tela continua parada e do tamanho da tela em todos os iPhones, no iPad e no PC. Com o celular deitado, a marca, a menina e o dia ficam do lado do cartão.
- Os campos e botões do relatório (depois de entrar) não mudaram.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A versão nova aparece na hora para atualizar (4.19)

Pedido do dono: "no site mesmo eu não consegui atualizar ainda".

- **O que acontecia:** logo depois de uma versão nova ir para o GitHub, o "Atualizar" do site dizia "Você já está na versão mais nova". O endereço que o servidor lia (raw.githubusercontent.com/.../main/...) guarda uma cópia por **até 5 minutos**, então nesse tempo o servidor via a versão velha.
- **Agora:** o atualizar.php pergunta ao GitHub o número do **último envio** do ramo (o `info/refs` do git, sem essa espera) e lê o `versao.json` **daquele envio**. A versão nova aparece na hora.
- Se essa pergunta falhar, ele usa o jeito de antes (a cópia do ramo).
- O pacote baixado para atualizar já vinha sempre do último envio (codeload); isso não mudou.
- **Esta vez:** o servidor ainda tem o atualizar.php velho. Se aparecer "Você já está na versão mais nova", espere uns 5 minutos e tente de novo; depois da 4.19 instalada, não precisa mais esperar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O número da versão do app da Duda atualiza sem login (4.18)

Pedido do dono: "ele tá pedindo pra entrar com o login pra atualizar a versão, então eu preciso que você tire isso".

- O botão **"Play Space · 4.18"** do app da Duda (na tela de entrar e no pé do relatório) atualiza **sem entrar com o login**: um toque confere no GitHub e, se há versão nova, o servidor atualiza e o app abre a versão nova sozinho.
- Continua valendo:
  - só baixa do repositório fixo do Play Space no GitHub;
  - só instala uma versão **mais nova** que a do servidor (com tudo em dia, só avisa "O app já está na versão mais nova");
  - só aceita o pedido de dentro da própria página;
  - no máximo **uma atualização por minuto**.
- O **Play Space** continua pedindo o login para atualizar ("Atualizar agora").
- O registro das atualizações (atualizacoes.log, na pasta de dados) marca "pelo app da Duda, sem login".
- Com o login, o app ainda manda o bilhete da 4.15, para funcionar também com um servidor mais antigo.
- **A primeira vez:** esta versão (4.18) ainda precisa ser instalada pelo "Atualizar agora" do Play Space (ou entrando no app da Duda antes de tocar no número). Depois dela, o número atualiza sem login.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O app da Duda: a chave para 2 pessoas e as telas paradas (4.17)

Pedidos do dono: "o login do José e da Duda abre o perfil da Duda. Apenas os dois", "as telas têm que travar no telefone ... no PC também não pode mexer. Tem que ocupar toda a tela", "compatibilidade para todos os iPhones" e "a animação dela tem que estar acontecendo".

**A chave "Abre o app da Duda" (Ajustes → Equipe → a pessoa):**
- Vai para **2 pessoas no máximo**. A 3ª não entra ("O app da Duda abre só para 2 pessoas...").
- **Enquanto não tem as 2**, qualquer gestor liga a chave em alguém. Antes só a 1ª pessoa podia ser ligada por quem não tinha a chave, e a 2ª travava.
- **Tirar a chave de alguém**, só quem já tem a chave. Para trocar uma das 2 pessoas, quem tem a chave tira a de alguém e liga na outra.
- Na Equipe, o texto embaixo da chave diz quem tem a chave e quantas vagas faltam.
- As 2 pessoas precisam ser **Gestor**. A senha é a do Play Space (a mesma da Equipe); para mudar, use "Redefinir a senha" na Equipe.
- No app da Duda, um gestor sem a chave vê o que fazer: "Este login ainda não abre o app da Duda. No Play Space, em Ajustes → Equipe...".
- **Para deixar pronto:** na Equipe, abra cada uma das 2 pessoas, deixe o papel **Gestor**, ligue **Abre o app da Duda** e toque em Salvar.

**As telas do app da Duda paradas:**
- **A tela de entrar** fica parada e do tamanho exato da tela: não rola, não quica, não anda para o lado e não dá zoom. A menina cresce ou diminui para tudo caber, do iPhone SE ao Pro Max, no iPhone Air, no dobrável, no iPad e no PC. Com o celular deitado, a menina fica ao lado do cartão.
- **O relatório** rola só para baixo (ele é comprido), sem quicar, sem zoom e sem andar para o lado.
- **A tela toda:** no app instalado no iPhone, o vermelho vai até em cima, atrás do relógio e da bateria (barra "black-translucent"). A cor da barra do navegador acompanha a tela (vermelho da menina na entrada, vermelho do topo no relatório).
- **O teclado do iPhone** empurra a tela para mostrar a senha; quando fecha, a tela volta para o lugar.
- **A menina anda sempre**, também com "Reduzir movimento" ligado no aparelho (antes, nesse caso, ela ficava parada).
- No iPhone, a barra de cima só muda depois de apagar o atalho e pôr de novo na tela de início (o mesmo da troca do ícone, 4.16).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O ícone do app da Duda é a menina na bola (4.16)

Pedido do dono: "coloca esse personagem na cara do app".

- O ícone do app da Duda no celular (e o cartão "App da Duda" no menu do gestor) agora é **a menina se equilibrando na bola**, a mesma da tela de entrar, num fundo vermelho que escurece nas bordas.
- Os arquivos: `Duda/icone-180.png` (iPhone), `Duda/icone-192.png` e `Duda/icone-512.png` (cantos arredondados) e `Duda/icone-maskable-512.png` (Android: a menina inteira cabe no círculo do meio, que o Android não corta).
- Os links levam **?v=menina** (no lugar de ?v=fada), e o `manifest.json` também, para o celular não mostrar o ícone antigo guardado.
- **No iPhone** o ícone da tela de início só troca se apagar o atalho e pôr de novo (Safari → Compartilhar → "Adicionar à Tela de Início").
- **No Android** o Chrome troca sozinho em até um dia; para trocar na hora, desinstale o app e instale de novo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O app da Duda se atualiza sozinho: toque no número da versão (4.15)

Pedido do dono: "eu quero uma opção de atualizar quando eu baixar no telefone: atualizar o da Duda pelo da Duda. Se eu clicar no número da versão no da Duda, ele já atualiza".

- **Onde:** o número da versão virou um botão (**"Play Space · 4.15"**, com as setinhas de atualizar), na tela de entrar e no pé do relatório (também quando ainda não tem números).
- **Um toque:**
  1. confere no GitHub se há versão nova;
  2. se há, o servidor atualiza ali mesmo (o mesmo atualizar.php do Play Space), aparece "Atualizando para a versão…" e o app abre a versão nova sozinho, sem pedir a senha de novo;
  3. se o servidor já foi atualizado pelo Play Space e só o app estava velho, ele só abre a versão nova;
  4. se já está tudo em dia, avisa "O app já está na versão mais nova".
- **Quem pode:** só quem entrou no app da Duda (o gestor com a chave "Abre o app da Duda"). Na tela de entrar, sem login, o toque pede para entrar antes.
- **Como o servidor sabe que é a Duda:** o login do app da Duda fica na sessão das Finanças (só na pasta /financas), que não chega no atualizar.php. Então o app pede às Finanças um **bilhete** (ação `duda_atualizar`, só para o gestor com a chave) e manda no cabeçalho `X-Bilhete`. O bilhete vale **2 minutos** e **uma vez só**: é apagado no primeiro uso, certo ou errado. O servidor guarda só o resumo dele (sha256), na pasta de dados (fechada para a internet).
- O Play Space continua atualizando como antes (o login normal).
- **A primeira vez:** esta versão (4.15) ainda precisa ser instalada pelo Play Space ("Atualizar agora"). Depois dela, o app da Duda já atualiza sozinho.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A menina da Duda vira imagem animada: anda sozinha, sem botão de play e com a cor da tela (4.14)

Pedido do dono: "a animação tá travada e a cor da animação tá diferente da cor do fundo. E não pode aparecer pra mim dar play: tem uma animação, então tem que ser automático".

- **O que era (4.13):** a menina era um vídeo. O iPhone não deixa vídeo tocar sozinho em economia de bateria (e às vezes em outros casos): ele mostra o botão de play e a menina fica parada. O iPhone também pinta o vídeo com uma cor um pouco diferente da tela, e aparecia um quadrado.
- **Agora:** a menina é uma **imagem animada** (`Duda/menina-anda.webp`, WebP animado, 540 × 540, 24 quadros por segundo, 9,4 s, cerca de 1,4 MB). Imagem animada anda sozinha sempre, em qualquer celular e computador, e nunca mostra botão de play. A cor é igual à da tela (#BF2837), porque a imagem e a tela usam as mesmas cores.
- **Enquanto carrega:** aparece a primeira imagem parada (`Duda/menina.webp`), e a animação começa assim que chega.
- **Menos movimento:** quem ligou "reduzir movimento" no aparelho vê a menina parada, e a animação nem é baixada.
- O vídeo (`Duda/menina.mp4`) saiu da pasta. No servidor, o arquivo velho pode ficar lá, mas ninguém usa mais.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A menina se equilibrando na bola na tela de entrar do app da Duda (4.13)

Pedido do dono (com a foto de uma ilustração antiga de uma menina numa bola de equilíbrio): "faz na tela de login ela se equilibrando, deixa ela bem atualizada, pode usar a Aivana, uma animação de uns 10s que não pareça loop".

- **A menina:** feita na AivanaLabs (Nano Banana 3), num desenho novo e moderno em 3D: o cabelo castanho com franja, o vestido amarelo com laço, o sapato azul e a bola laranja com o anel amarelo. É um desenho original, sem marca nem texto na bola. O dono escolheu a opção 1 de 3.
- **O vídeo:** feito na AivanaLabs (Wan 3.0, imagem para vídeo, 720p, 10 s, mudo; desde a 4.14 vai para a tela como imagem animada), começando e terminando na mesma pose. Ela se equilibra: a bola inclina, ela balança os braços, pisca e sorri.
- **Sem cara de loop:** o fim do vídeo se funde no começo (0,6 s), então a volta não tem pulo. O vídeo final tem 9,4 s, 540 × 540, cerca de 280 KB (`Duda/menina.mp4`), com a foto parada `Duda/menina.webp` (o pôster) enquanto carrega.
- **Na tela:** a menina fica no lugar da fada (4.10), em cima do cartão de entrar. A parte de cima da tela tem a mesma cor do fundo do vídeo (#BF2736), e a borda do vídeo some num degradê, então não aparece quadrado.
- **Menos movimento:** quem ligou "reduzir movimento" no aparelho vê a menina parada (só a foto). No iPhone em economia de bateria, o próprio iPhone pode não tocar o vídeo, e aparece a foto.
- A fada (`Duda/fada.webp`) saiu da pasta. Os ícones do app continuam os mesmos.
- O vídeo vai para o servidor com o "Atualizar agora", como os outros arquivos.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O botão vermelho "Trocar para CASA TOM MORUMBI" volta (4.12)

Pedido do dono: "o Play Morumbi pode ver o Casa Tom Morumbi ... o Play Anália não pode ver o Tom Anália. Então tem que voltar o botão. E coloca um botãozinho vermelhinho, mais chamativo: Trocar para Tom Morumbi".

- **Antes (3.92):** a atendente e a supervisora ficavam presas na unidade em que entraram, também onde o Play e a Casa Tom são juntos. O botão "Ir para a Casa Tom" sumia para elas, e o servidor também não deixava trocar.
- **Agora:** onde o Play e a Casa Tom são **juntos** (Ajustes → Computadores da loja; de fábrica, o Morumbi), todos veem o botão **vermelho cheio**:
  - na tela do espaço do Play: **"Trocar para CASA TOM MORUMBI"**;
  - nas telas da Casa Tom: **"Trocar para PLAY MORUMBI"**.
  - Um toque troca o aparelho entre os dois; recarregando a página, continua onde estava. No celular, o texto quebra em duas linhas para caber.
- **Onde é separado** (de fábrica, a Anália), nada muda: não tem o botão, e a tela e o servidor seguram a pessoa na unidade dela.
- Ninguém além do gestor vai para outro lugar (o Morumbi não vai para a Anália).
- No servidor: `api/lib.php` (unidadeDoPedido aceita a unidade do par, quando é junto) e a tela. Não muda o banco.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O pacote de horas zerado na saída avisa, não abre a venda (4.11)

Pedido do dono: "quando aparecer pacote de horas zerado, eu não quero que redirecione direto para o pacote para comprar. Eu quero que você coloque pacote de horas desse cliente zerado ... quando for colocar descontado [e] o pacote não tiver horas, tem que dar essa informação".

- **Antes (2.17):** na saída de quem não tem horas, tocar em **"Descontar do pacote"** (ou em **"Pacote"**, ao lado do nome, na conta em conjunto) abria direto a venda de um pacote.
- **Agora:** a saída mostra a faixa amarela **"Pacote de horas desse cliente zerado. Não tem horas para descontar: a visita é paga no avulso."**
  - Tocar em "Descontar do pacote" não abre mais a venda: aparece o aviso **"Pacote de horas de NOME zerado: não tem horas para descontar. A visita é paga no avulso."** (fica 6 segundos) e a faixa pisca. "Pagar avulso" continua marcado.
  - Na conta em conjunto, o botão ao lado do nome mostra **"Pacote zerado"**; o toque dá o mesmo aviso, com o nome da criança.
- **Vender um pacote na saída continua possível,** mas só quando a atendente escolhe: **"Adicionar serviços · pacote ou produto"**, na conta.
- A nota da troca de cobrança do gestor (PACOTE) para quem não tem horas também diz que o pacote está zerado.
- No servidor: só a tela (`index.html`). Não muda o banco.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A fada da tela de entrar do app da Duda (4.10)

Pedido do dono (com a foto da tela de entrar): "tá ruim, melhore na Aivana".

- **Antes:** a princesa desenhada à mão em SVG (coroa, vestido vermelho e varinha).
- **Agora:** uma fada feita na AivanaLabs, no mesmo estilo do ícone do app (as asas rosa e a varinha dourada com a estrela): da cintura para cima, atrás do cartão de entrar, com um brilho claro atrás e flutuando devagar (parada para quem pede menos movimento no celular).
- Foram feitas 3 opções (a fada inteira voando, a fada bonequinha e a fada da cintura para cima); ficou a da cintura para cima. O fundo foi recortado na própria AivanaLabs.
- O arquivo: `Duda/fada.webp` (560 de largura, uns 85 KB). Desenho próprio, sem parecer personagem de filme ou marca.
- No servidor: só a pasta `Duda/`. Não muda o banco.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O endereço /duda com letra minúscula (4.09)

Pedido do dono: "o /duda não está no ar".

- **A causa:** o servidor diferencia maiúscula de minúscula. O app da Duda mora em `Duda/` (D maiúsculo). Quem digitava `/duda` (tudo minúsculo, o normal no celular) caía na página "não encontrada". O `/Duda/` sempre esteve no ar.
- **O conserto:** a pasta nova `duda/` (minúscula) tem só uma página que leva na hora para `Duda/`. Assim `/duda`, `/duda/`, `/Duda` e `/Duda/` abrem o app.
- **Atenção:** no repositório existem as duas pastas, `Duda/` e `duda/`. Isso funciona no servidor (Linux) e aqui. Num computador Windows ou Mac, que não diferencia, um clone do repositório juntaria as duas; ninguém clona lá (o servidor baixa o pacote do GitHub pelo `atualizar.php`).
- **O servidor só muda quando alguém atualiza:** o gestor toca no número da versão no rodapé e em "Atualizar agora". Antes disso, o servidor segue na versão antiga (o app da Duda ainda pede o login das Finanças, até a 4.07).
- No servidor: só a pasta `duda/`. Não muda o banco.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O app da Duda só para o gestor com a chave, e o cartão para instalar (4.08)

Pedido do dono: "só o gestor pode ter acesso a esse aplicativo ... são os 2 usuários liberados para ter acesso a esse PlaySpace /Duda", e o app da Duda na opção de baixar o aplicativo.

- **A chave "Abre o app da Duda"** fica na **Equipe** (Ajustes → Equipe → a pessoa), logo abaixo de "Cria o cupom mágico". Ela só aparece para o papel **gestor**.
  - **Quem já tem a chave dá e tira** a chave dos outros. Quem não tem vê a chave travada.
  - **A primeira vez** (ninguém tem a chave ainda), qualquer gestor liga. Depois disso, só quem tem a chave muda.
  - Deixar de ser gestor tira a chave. Cada mudança fica no histórico ("... agora abre o app da Duda · por ...").
- **O app da Duda entra com o login de gestor do Play Space** que tem a chave (o mesmo login e a mesma senha do sistema).
  - O login das Finanças **não abre mais** o app da Duda, e o login do app da Duda não abre as Finanças.
  - A cada pedido o app confere de novo: se a chave foi tirada, a pessoa deixou de ser gestor, saiu da equipe ou trocou a senha, o app pede o login de novo.
  - O item "Relatório Duda" saiu do menu das Finanças.
- **Baixar o aplicativo** (Ajustes → Aplicativo no computador → Baixar o aplicativo): para quem tem a chave aparece o cartão **App da Duda (celular)**, com o ícone das asas, o botão **Abrir o app da Duda** e **Copiar o endereço**. No celular: abra o endereço e toque em **Adicionar à Tela de Início** (iPhone: no Safari, Compartilhar; Android: no Chrome, o menu ⋮).
- **Para deixar pronto:** na Equipe, ligue "Abre o app da Duda" nas duas pessoas liberadas (as duas precisam ser gestor).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O ícone novo do app da Duda: as asas de fada e a varinha (4.07)

Pedido do dono: trocar o ícone que fica no telefone (a entrada do app continua igual). Das 4 opções, a escolhida foi **as asas de fada e a varinha** com a estrela, no fundo vermelho.

- Os arquivos são os mesmos de antes, com o desenho novo: icone-512.png, icone-192.png, icone-180.png (iPhone) e icone-maskable-512.png (Android, com margem para o recorte redondo).
- Os links levam **?v=fada** para o navegador não mostrar o ícone antigo guardado.
- **Quem já instalou o app:** no iPhone, o ícone só muda tirando o app da tela de início e adicionando de novo (Safari → Compartilhar → Adicionar à Tela de Início). No Android, o Chrome troca sozinho em até alguns dias; para trocar na hora, desinstale e instale de novo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A sapateira com mais de um computador na unidade (4.06)

O vídeo da Anália: "toda hora tá voltando para a tela da sapateira".

- **A regra continua (desde a 3.94):** na recreação a sapateira é obrigatória. De 4 em 4 segundos, cada computador da unidade confere se tem criança da recreação no espaço **sem sapateira**. Se tem, a pergunta abre de novo e só fecha com um número (o X, o Esc e clicar fora não fecham). Para parar: toque no número onde está o sapato ("Mostrar todas" para os números acima do 24).
- **O erro consertado:** a pergunta abre em **todos** os computadores da unidade, e com ela aberta o computador não se atualiza. Quando o número era escolhido num computador, nos outros a pergunta continuava travada; e se alguém tocava num número lá, o sistema **trocava o número certo** pelo novo.
- **Agora:**
  - de 2 em 2 segundos, a pergunta aberta confere no servidor. Se o número já foi escolhido em outro computador, ela **fecha sozinha** e avisa "A sapateira N foi escolhida em outro computador". O cupom da entrada (no computador que deu a entrada) sai com o número certo;
  - se a criança saiu ou a entrada foi desfeita em outro computador, a pergunta também fecha (sem cupom);
  - a resposta da pergunta que chega **depois** de outro computador já ter escolhido **não troca o número**: o computador fecha a pergunta e avisa qual ficou;
  - trocar a sapateira de propósito, pela ficha da criança, continua valendo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzz. O app da Duda com os números dele: a planilha só lá e o resto sozinho, todo dia (4.05)

Pedido do dono: a planilha do financeiro (o histórico do custo e do lucro) **não entra nas Finanças**. Ela fica **só no app da Duda**, e o app se atualiza sozinho, todo dia.

- **Anexar a planilha:** no app da Duda (playspace2.com.br/Duda), toque em **Anexar a planilha** e escolha o arquivo do financeiro (.xlsx).
  - O app lê a planilha no próprio aparelho, com o mesmo leitor das Finanças (as abas "Faturamento (Receita)" e "Despesas").
  - Antes de gravar, mostra o período, quantas linhas e o total do faturamento e das despesas. Toque em **Anexar**.
  - A planilha nova troca a anterior (**Trocar a planilha**). A anterior não se apaga: fica marcada como tirada.
- **Depois do último dia da planilha**, os números vêm sozinhos do sistema:
  - o **faturamento** das lojas (Play e Casa Tom de cada unidade) vem das **vendas do sistema**: recreação, pacote, produto, festa e carrinho. A festa vai para Eventos Proprietário, como no relatório. Os eventos vendidos no sistema entram em Evento Externo e Eventos Proprietário;
  - o **custo** vem das **contas das Finanças** (as despesas e as contas a pagar, pagas ou não);
  - o faturamento de fora das lojas (bolo, convites...) vem dos lançamentos das Finanças. O faturamento do Play e da Casa Tom lançado nas Finanças não conta (ele já vem das vendas).
- **Com o app aberto**, os números se renovam a cada 3 minutos e quando o app volta para a tela. Embaixo aparece **Atualizado às ...**
- O cartão **De onde vêm os números** mostra a planilha (o período, quantas linhas, quem anexou e quando) e a partir de que dia o app segue sozinho. Os PDFs dizem o mesmo na página "Os números".
- Sem planilha anexada, os números vêm todos do sistema.
- No servidor: a tabela `duda_lanc` (criada sozinha) e a chave `duda_base` em `config`; as ações `duda_importar` e `duda_importar_fim`. A página das Finanças aberta com `?leitor=1` só carrega o leitor da planilha, sem abrir a tela.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzz. Gerar as contas do mês (4.04)

Nas Finanças, em **Contas a pagar**, o botão **Gerar as contas do mês** lança de uma vez as contas que se repetem todo mês (aluguel, luz, internet, contador...).

- **Escolha o mês:** o mês passado, este mês ou os dois próximos.
- **Quais contas entram:** as contas do mês anterior que
  - também vieram no mês antes dele (grupo **Custo Fixo**), ou
  - vieram uma vez em cada um dos três meses antes (grupo **Custo variável**), ou
  - já entraram como **Conta do mês** (por este botão ou pelo Excel das contas a pagar).
- **Como entram:** **a pagar**, no mesmo dia do mês anterior, com o mesmo fornecedor, empresa, segmento, centro de custo e forma de pagamento.
  - O valor é o do mês anterior. Na prévia dá para mudar o valor de cada boleto e desmarcar o que não vai ter.
  - O mês na descrição avança sozinho: "Aluguel 11/2026" vira "Aluguel 12/2026", "novembro" vira "dezembro".
  - A conta dividida entre as empresas continua dividida.
- **Ficam de fora:** as parcelas (2/6...), o investimento e o que não é de todo mês (festa, Uber, acerto, reembolso, rescisão, férias, 13º).
- **Não repete:** a conta que já está no mês escolhido (a mesma descrição, a mesma empresa e o mesmo segmento) aparece em **Já estão** e não entra de novo.
- **Desfazer:** logo depois de lançar, a barra embaixo tem o **Desfazer** (15 segundos). Ele tira só as contas que ainda estão a pagar e que ninguém mudou.
- No servidor: o arquivo `financas/contasmes.php`; as ações `ap_mes_previa`, `ap_mes_gerar` e `ap_mes_desfazer`. As contas geradas ficam com a origem `contas_mes` e um lote. Não muda o banco.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzz. O Relatório Duda: o app da dona, com os PDFs do relatório (4.03)

Um app só para a dona ver os números do negócio, no endereço **playspace2.com.br/Duda** (com o **D maiúsculo**). Usa o mesmo banco e os mesmos lançamentos das Finanças.

- **Entrar:** a tela tem uma princesa com uma varinha. Use um login das **Finanças** (não o login do Play Space).
  - Para criar o acesso da dona: quem tem a conta principal das Finanças entra em **Conta → Quem vê as Finanças → + Criar acesso**.
  - O navegador oferece guardar a senha.
- **O que aparece:**
  - Escolha o **ano** e o **mês** (ou o ano todo).
  - A frase do alto diz se a Play Space deu **lucro ou prejuízo** no período.
  - **Lucro ou prejuízo**, **Faturamento**, **Despesas** e **Folga** (quanto o faturamento pode cair antes de dar prejuízo).
  - O **gráfico** de lucro e prejuízo mês a mês: verde é lucro, vermelho é prejuízo. Tocar numa barra mostra o mês.
  - **Cada unidade**, com o risco (Baixo, Médio, Alto ou Pouco movimento) e **O que mais vendeu**.
- **Os dois PDFs** (do ano todo ou só do mês escolhido):
  - **PDF do relatório:** as 4 páginas do relatório (resultado e risco, mês a mês, o risco de cada unidade e os números).
  - **PDF destrinchado:** o relatório e mais o gráfico grande de lucro e prejuízo, o que foi vendido, **cada produto vendido** no sistema da loja, para onde foi o dinheiro (os centros de custo) e cada unidade mês a mês.
- **As regras do relatório:**
  - As **festas** saem da Play e vão para **Eventos Proprietário**.
  - O **Escritório** é dividido meio a meio entre a Play Morumbi e a Play Anália Franco.
  - O **investimento** fica de fora (aparece à parte).
  - **Custo fixo** é o grupo Custo Fixo; o resto é variável.
- **Nas Finanças:** no menu tem o **Relatório Duda** em vermelho, com uma coroa. Ele abre o app da dona numa aba nova.
- **No celular:** dá para pôr o app na tela de início (o ícone vermelho com a coroa).
- **Atualização:** o app vem junto com o Play Space. O **Atualizar** pelo GitHub já traz a pasta `Duda`, e o app se renova sozinho quando sai uma versão nova.
- No servidor: a pasta `Duda/` (só a página) e o arquivo `financas/duda.php`; as ações `duda_dados` e `duda_pdf` na `financas/api.php`. Não muda o banco.
- **Conserto no caixa das Finanças:** da 3.93 à 4.02, anexar o PDF da Rede gravava **zero** no dinheiro e no link de pagamento lançados à mão, e a conferência mostrava dinheiro, link e a receber como se fossem da Rede.
  - Agora a conferência com a Rede volta a ter só crédito, débito e Pix.
  - Na primeira vez que o caixa abre, o valor lançado à mão volta sozinho (o último que não veio do PDF). Cada volta fica no histórico como **Conserto automático (4.03)**.
  - No servidor: o nome da lista das Finanças virou `CXF_FORMAS` (o Play Space tem a sua `CX_FORMAS`).

## 6zzzzzzzzzzzzzzzzzzzzzzzzz. O cupom mágico: o bilhete dourado com código único (4.02)

Um cupom de presente para o cliente: um bilhete dourado com o castelo, o tempo de brincadeira grátis e um código único. Vale **uma entrada só**.

- **Quem cria:** só quem tem a chave **Cria o cupom mágico** ligada.
  - O gestor liga em **Ajustes → Equipe**: toque na pessoa e ligue a chave.
  - Quem tem a chave não sai sozinho do sistema (nem gestor no computador) e o navegador oferece guardar a senha.
- **Onde fica o botão:** o **Cupom mágico** dourado aparece
  - no menu do lado (o ícone da varinha) e no menu aberto, em **Vender**;
  - na tela inicial, ao lado de Festa;
  - na **Conta** (no celular).
- **Criar:** escreva para quem é, o WhatsApp do cliente (opcional), o tempo (de 30 minutos a 4 horas), a validade (1 mês, 3 meses, 6 meses ou sem prazo) e um recado (opcional). Toque em **Criar o cupom mágico**.
  - O código é assim: **PS-7KQ4-X9TP**. Não usa letras que confundem (O, I, L, 0, 1).
- **Mandar ao cliente:**
  - **Enviar no WhatsApp:** no celular, a imagem do cupom vai junto. No computador, a conversa abre com a mensagem e a imagem fica copiada: na conversa, aperte **Ctrl+V** e envie.
  - **Baixar o PDF** e **Baixar a imagem**, e **Copiar o código**.
  - A lista **Cupons criados** mostra cada cupom: Valendo, Usado (quando e qual criança), Venceu ou Cancelado. Tocar num cupom mostra o bilhete de novo. Dá para cancelar um cupom que ainda não foi usado.
- **Na recepção:** no atendimento da criança, embaixo do voucher, toque em **Tem um cupom mágico? Digite o código**.
  - Digite o código (com ou sem traço, maiúsculo ou minúsculo) e toque em **Conferir**.
  - Válido: aparece o cupom e o botão **Dar entrada com o cupom**. A criança entra com o tempo do cupom, grátis (como o voucher).
  - Com o reconhecimento facial ligado, a atendente põe o tempo no saldo e a criança entra pelo rosto.
- **Usado de novo:** aparece em vermelho **Não libere a entrada**, com quando e em quem o cupom já foi usado. O sistema não deixa entrar.
  - O gestor e quem cria os cupons recebem o **alerta**: no alto da tela inicial e do Painel (com o botão **Visto**), no celular (com os avisos ligados) e no histórico da criança.
  - Dois aparelhos com o mesmo código ao mesmo tempo: só um entra.
- **Desfazer:** se a entrada com o cupom for desfeita (ou a venda do cupom cancelada), o cupom volta a valer.
- No servidor: tabelas `cupons_magicos` e `cupom_alertas` e a coluna `usuarios.cupom` (banco versão 72); ações `cmag_criar`, `cmag_lista`, `cmag_cancelar`, `cmag_conferir`, `cmag_usar` e `cmag_alerta_visto`. A venda do cupom fica com `voucher = 'cupom'` e aparece na aba Vouchers.

## 6zzzzzzzzzzzzzzzzzzzzzzzz. Baixar o aplicativo: o ícone do Play Space e o das Finanças no Windows (4.01)

Dentro do Play Space agora tem o **Baixar o aplicativo**, com os dois ícones para a área de trabalho do Windows.

- **Onde fica:**
  - Na **Conta** (o selo com as iniciais, embaixo do menu), só no computador.
  - Em **Ajustes**, no primeiro grupo, **Aplicativo** → **Aplicativo no computador**.
- **Play Space:** é o instalador de sempre. Cria o ícone Play Space com a logo do castelo e abre o sistema numa janela só dele. Por ele, o cupom sai direto na impressora padrão.
- **Play Space Finanças:** só o gestor vê.
  - Cria o ícone **Play Space Finanças**, com a logo do gráfico, e abre as Finanças numa janela só delas.
  - Não liga a impressão direta e usa um perfil do navegador só das Finanças.
  - Entra com o login das Finanças.
- **Como instalar:** toque em Baixar e abra o arquivo baixado. Se o Windows avisar, toque em "Mais informações" e "Executar assim mesmo". Precisa do Chrome ou do Edge.
- No celular, a folha avisa para abrir no computador.
- **Arquivo novo:** `img/financas.ico`, a logo das Finanças para o ícone do Windows.

## 6zzzzzzzzzzzzzzzzzzzzzzz. Finanças: a logo do castelo nos PDFs (4.00)

Os PDFs das Finanças agora mostram a mesma logo do aplicativo (o castelo no quadrado coral), no lugar da logo antiga de blocos coloridos.

- Vale para todos os PDFs das Finanças: Relatório financeiro, Festas, Festas do ano, Relatório do caixa, Vendas por cliente, Comissões, Freelancers e o Resumo.
- O castelo é desenhado direto no PDF (formas, não foto), então fica nítido em qualquer tamanho e na impressão.
- Aparece na capa de cada PDF e, pequeno, no topo das páginas seguintes.
- Nada muda nos números nem no jeito de gerar os PDFs.

## 6zzzzzzzzzzzzzzzzzzzzzz. Finanças: o resultado de cada local, mês a mês, no verde ou no vermelho (3.99)

Pedido do dono: "um gráfico mês a mês do que a gente teve por unidade de saldo positivo com as despesas e de saldo negativo com as despesas ... o vermelho, tá no vermelho, ... o verde ficou no verde".

- **Onde:** Finanças → **Relatório financeiro**, logo depois de "Cada local": o cartão **Resultado de cada local, mês a mês**. Usa os lançamentos das Finanças (o que foi importado da planilha do financeiro e o lançado no sistema), do ano escolhido.
- **A conta:** para cada local (o mesmo da tabela "Cada local": Play Morumbi, Play Anália Franco, Casa Tom Morumbi, Casa Tom Anália Franco e cada segmento, como Eventos, Bolo, Escritório), em cada mês: **receita bruta − despesas** (custo fixo + custo variável). O **investimento fica fora**, como no resto do relatório. A soma de todos os locais é o "Resultado" do ano.
- **O desenho:** um gráfico pequeno para cada local, todos na **mesma escala** (dá para comparar). A barra **sobe verde** no mês que ficou no positivo e **desce vermelha** no mês que ficou no negativo. No alto de cada um, o total do ano com ▲ verde ou ▼ vermelho, e a borda de cima na mesma cor. Acima, quantos locais fecharam no verde e no vermelho. Tocar (ou passar o mouse) num mês mostra a receita, as despesas e o resultado. Com um mês escolhido nos filtros, cada local mostra aquele mês (e o ano embaixo) e o mês fica em destaque.
- **Os números:** "Ver os números de cada mês" abre a tabela (local × mês, com o ano e a linha "Todos os locais"), verde no positivo e vermelho no negativo.
- **PDF** (Exportar PDF): a mesma parte, uma linha por local, com o valor de cada mês em cima (verde) ou embaixo (vermelho) da barra. **Excel** (Exportar Excel): a aba nova **Resultado de cada local**, com a letra verde no positivo e vermelha no negativo.
- Também: passar o mouse num gráfico do relatório não faz mais as barras "crescerem" de novo (o destaque do mês refazia a animação).

**Conferido** (servidor de teste, números inventados de 2026 com 7 locais): a soma dos locais bate com o resultado do ano; o investimento fica fora; local só com despesa fica todo vermelho; a dica de cada mês; a tabela com as cores; o mês escolhido; no computador (2 gráficos por linha) e no celular (1 por linha), sem rolar para o lado e sem erro no console; o PDF (ano e mês) e o Excel (aberto no LibreOffice, com as cores).

## 6zzzzzzzzzzzzzzzzzzzzz. Entrar com Face ID, a digital ou a biometria do computador (3.98)

Pedido do dono: "Eu quero a opção de logar com o Face ID ou com a biometria no sistema e pelo computador com a biometria do PC".

- **Como liga:** cada pessoa liga **no próprio aparelho**. Depois de entrar com a senha aparece, uma vez, o convite "Entrar com Face ID?" (Ligar / Agora não). A qualquer hora: tocar no selo com as iniciais (embaixo do menu) → chave **Entrar com Face ID neste aparelho**. O nome muda com o aparelho: Face ID (iPhone e iPad), Touch ID (Mac), a digital (Android), a biometria do PC (Windows Hello: digital, rosto ou PIN do Windows).
- **Como entra:** na tela de entrar aparece **Entrar com Face ID** com o nome da pessoa (um botão para cada pessoa ligada naquele aparelho, até 4). O aparelho confere o rosto/dedo/PIN e o sistema entra, sem digitar a senha. Login e senha continuam valendo sempre.
- **Segurança:** a biometria nunca sai do aparelho. O aparelho cria uma chave que só é usada depois do rosto, do dedo ou do PIN; o servidor guarda só a chave pública e confere a assinatura de cada entrada, com um desafio novo (vale uma vez, por até 3 minutos), o endereço do site e a marca de que o aparelho conferiu a pessoa. Resposta copiada, mexida ou de outro site é recusada; 20 recusas em 15 minutos travam a biometria daquele aparelho por 15 minutos. Só funciona no endereço com o cadeado (https).
- **O computador da loja** (o que entra pela unidade) não liga a biometria e não mostra o convite. Ligue só no **seu** aparelho: quem souber o PIN do aparelho também entra.
- **O gestor** vê em Ajustes → Equipe → Editar pessoa os aparelhos de cada um ("Computador · ligada em ... · última entrada ...") e **desliga** um aparelho perdido ou trocado. A lista da equipe mostra "biometria ligada". Quem é removido da equipe não entra mais, nem com a biometria. Ligar e desligar ficam no histórico.
- **No servidor:** tabela `bio_chaves` (versão do banco 71; desligar = `ativo = 0`, com quem desligou); ações `bio_desafio`, `bio_cadastrar`, `bio_entrar`, `bio_lista`, `bio_tirar`. Chaves ES256 (iPhone, Android, Mac) e RS256 (Windows Hello). Entrar com a biometria abre a sessão igual ao entrar com a senha (a operadora continua presa na unidade dela).
- Na prévia (sem servidor) não aparece. As Finanças têm o login delas e ficam como estão.

**Conferido** (servidor de teste, com o autenticador virtual do Chromium no papel do Face ID / Windows Hello): convite depois da senha, ligar, sair e entrar só com a biometria; assinatura mexida, resposta repetida e chave inexistente recusadas; "Agora não" não volta; ligar pela conta; dois botões no mesmo aparelho (gestora e operadora), cada um entra na pessoa certa; a operadora não vê a biometria dos outros; a gestora desliga o aparelho da operadora em Equipe e o botão guardado em outro aparelho deixa de entrar (e some sozinho); chave RS256 (a do Windows Hello) ligada e conferida; desligar pela conta; no iPhone, "Entrar com Face ID", sem rolagem para o lado e sem erro na página.

## 6zzzzzzzzzzzzzzzzzzzz. O menu do lado (fechado) reorganizado em grupos (3.97)

Pedido do dono: "por mais que o menu esteja fechado, reorganize ele, tá espalhado, as coisas têm que estar bem divididas, tem espaço faltando".

- **Em grupos, com um traço entre eles:** Gestão (Painel, Aprovar, Comissões) · Recepção (Espaço, Banco, Agenda) · Festas (Festas do mês, Vouchers) · o **+** sozinho · embaixo, **Ajustes** e o selo da conta. Cada pessoa vê só os grupos do papel dela (a operadora: Espaço, Banco, Agenda, o + e a conta). Na Casa Tom, a Loja (Vender, Vendidos do dia, Sinais, Produtos) vem primeiro.
- **Cabe inteiro:** no notebook de 768 px o selo da conta ficava cortado; agora os itens são um pouco menores nessas telas e tudo aparece sem rolar (conferido também em 600 e 560 px de altura).
- **Sem o buraco no meio:** o vidro do menu fica do tamanho do que tem, em vez de ir até o pé da tela com um vão grande antes do +.
- **Aberto (tocando na logo):** o traço vira o nome do grupo (GESTÃO, RECEPÇÃO, FESTAS, AJUSTES E CONTA); os itens ficam na mesma altura de fechado.
- **No celular**, a barra de baixo segue a mesma ordem.

**Conferido** (servidor de teste): gestor, operadora e Casa Tom em 1366×768, 1920×1080, 1024×768, 1280×600 e 900×560: o selo da conta inteiro, sem rolar (acima de 600 px), o quadrado escuro em cima do item aberto depois de fechar o menu, tocar num item abre a tela; no celular, sem rolagem para o lado e sem erro.

## 6zzzzzzzzzzzzzzzzzzz. Chave "Login expira em 2 minutos sem atividade" no cadastro do gestor (3.96)

Pedido do dono: "no perfil [de uma gestora] ... uma ativação igual a caixinha do iPhone ... Login expira em 2 minutos sem atividade. Porque o dela, ela trabalha home office, então não faz tanto sentido igual para nós que trabalha na loja."

- **Onde:** Ajustes → Equipe → tocar na pessoa → "Editar pessoa". Logo abaixo de "Aparece em Quem está vendendo" aparece a chave (igual à do iPhone) **Login expira em 2 minutos sem atividade**.
- **Ligada (de fábrica):** como na 3.92, no computador o gestor sai sozinho com 2 minutos sem uso.
- **Desligada:** o login desse gestor fica aberto, mesmo parado (para quem trabalha em casa). Ao abrir o sistema de novo, também não pede a senha por causa do tempo parado.
- **Só para o gestor:** no cadastro do supervisor e do operador a chave não aparece (eles não saem sozinhos). Se a pessoa deixa de ser gestor, a chave volta para ligada.
- **Só o gestor muda** (a Equipe é do gestor). Na lista da Equipe, o gestor com a chave desligada mostra "· login não expira". A mudança fica no histórico ("Login de ...: não expira mais com 2 minutos sem uso · por ...").
- **No servidor:** coluna `usuarios.sem_expirar` (versão do banco 70); `usuario_salvar` recebe `expira: 'sim' | 'nao'`; `dados` devolve `sem_expirar` no `eu` e na `equipe`.

**Conferido** (servidor de teste, gestora de teste "Bruna Teste"): a chave aparece ligada, um toque desliga, salvar grava; a lista mostra "login não expira"; no cadastro da operadora a chave não aparece e aparece ao trocar o papel para gestor; com as duas paradas 2 min e 10 s, a gestora com a chave ligada saiu sozinha e a com a chave desligada continuou logada. No computador e no celular (390 px), sem rolagem para o lado e sem erro na página.

## 6zzzzzzzzzzzzzzzzzz. O gestor escolhe a unidade de cada venda (3.95)

Pedido do dono: "quando o gestor for fazer um lançamento, ele tem que escolher para qual unidade ele está lançando. Se é para Anália, Morumbi, se ele estiver na Play"; "Esse campo precisa aparecer só para o gestor, porque o operador já fica fixo numa unidade"; "eu tenho que ter essa opção para ir para o centro de custo correto, porque o gestor fica em todos".

- **Na venda do gestor**, no atendimento e no Pagamento, aparece "Para qual unidade é este lançamento?" com as unidades do Play (Anália, Morumbi) ou, com o aparelho na Casa Tom, as da Casa Tom. Nada vem marcado: sem escolher, a venda não é registrada. A escolha vale só para essa venda; na próxima, escolhe de novo.
- **A atendente e a supervisora** não veem o campo: continuam presas na unidade delas.
- **A festa** continua com a "Unidade da festa" dela.
- **No servidor:** a ação `atender` recebe `uni_l`; com o gestor, essa unidade vale para tudo da venda (a venda, a linha do dia, o pagamento e a entrada junto), no lugar da regra da 2.62 (a unidade do cliente). Unidade apagada é recusada.

**Conferido** (servidor de teste, gestor com o aparelho na Anália): a venda com Morumbi escolhido ficou no Morumbi; com Anália escolhida, na Anália (antes ia para a unidade da última compra do cliente); unidade inexistente recusada.

## 6zzzzzzzzzzzzzzzzz. As 13 falhas da regressão corrigidas: caixa, Bater caixa, sem internet, sapateira e PIN de autorização (3.94)

Pedido do dono (depois do PDF da regressão de 09/12): "pode ajustar tudo isso pro sistema, eu não quero nenhuma dessas falhas".

- **Trocar pagamento e Ajustar as vezes (C1, C2, S4):** o pagamento só se mexe na unidade dele (antes, a atendente de outra unidade trocava pelo número). Quem não é o gestor só mexe no pagamento de hoje e com o caixa da unidade aberto; o de outro dia, ou com o caixa batido, só o gestor. Ajustar as vezes também fica travado com a loja fechada. O aviso da troca leva a unidade do pagamento (era a de quem trocou). Função nova pagamentoMexivel (lib.php).
- **Bater caixa sem o valor do sistema (C3):** para a atendente, a pendência diz só as formas que não bateram ("Pix · não bateu com o sistema"), sem o valor do sistema nem a diferença, e os fechamentos que ela recebe vêm sem a notinha e sem o sistema (só as formas, em ruins). São 3 tentativas que não batem por dia ("Restam 2 tentativas hoje"); na quarta, o servidor recusa e pede o gestor. O gestor continua vendo tudo (notinha e sistema de cada tentativa) e tem **Conferi: liberar novas tentativas** nos Finalizados (ação cx_liberar; as tentativas ficam guardadas, marcadas como liberadas). O Caixa do dia continua mostrando as formas para a equipe trabalhar.
- **Hora sem internet em qualquer fuso (C4):** cada registro feito sem internet leva também a hora da loja como texto (emt, o relógio que a tela mostra, o do servidor). O servidor usa essa hora. Antes, um computador com o fuso diferente de Brasília mandava a entrada horas antes e a saída cobrava esse tempo. O "Sem internet desde" também usa o relógio da loja.
- **Sapateira (I1):** a cada 4 s, sem folha aberta, a criança da recreação desta unidade que está no espaço sem sapateira faz a pergunta voltar (depois de recarregar a página, noutro computador, ou se o app fechou).
- **Bater caixa com carrinho fora (I2):** não fecha; diz quais carrinhos ainda não voltaram.
- **Sem internet depois do fechamento (I3):** o que foi feito mesmo sem internet (a hora conferida) e chega depois do caixa batido entra assim mesmo (o dinheiro foi recebido) e fica a linha "Chegou depois do caixa batido... confira o caixa" para o gestor.
- **PIN de autorização (I4):** na Conta (gestor e supervisor), o PIN de 4 a 8 números, confirmado com a senha do login. Com PIN, no balcão só o PIN libera (desconto, lixeira, PCD, cortesia, alterar pacote); a senha do login deixa de liberar. Sem PIN, tudo como antes. Guardado em config (pin_ID), ação pin_salvar.
- **Simples (I5, S1, S2, S3):** o relatório da festa (nomes e telefones) só na unidade da festa; o cadastro feito sem internet mostra "Cadastro provisório · sem internet" (era um número negativo); unidade com o mesmo nome com e sem acento é recusada; a chavinha do iDFace só para criança desta unidade.

**Conferido** (servidor de teste com 3 unidades, operadoras de unidades diferentes, gestor, navegador automático): a troca de outra unidade e a de ontem são recusadas, a de hoje na própria unidade passa e o gestor troca a de ontem; a pendência sem valores, "Resta 1 tentativa", a quarta recusada e o gestor libera; carrinho fora não fecha; a entrada sem internet num computador em outro fuso grava a hora certa; a sapateira volta depois de recarregar; o PIN liga e a senha do login deixa de liberar; cadastro, venda, entrada, sapateira e saída normais sem erro na página.

## 6zzzzzzzzzzzzzzzz. Bater caixa nos Finalizados do dia: a loja fecha e só o gestor lança (3.93)

Pedidos do dono: "no finalizados do dia, eu preciso de um botão em vermelho, bater caixa. Embaixo do exemplo Pix, dinheiro, crédito, débito, link, a receber, eu preciso que tenha um campo embaixo para elas colocarem o valor que foi de fato ali faturado, que elas têm aqui em notinha. E quando elas colocarem finalizar, dá uma pendência caso os valores não estejam batendo e elas não conseguirem finalizar ... quando eu clicar em finalizar, eu já encerro tudo do dia ... é para fechar a loja"; "só o gestor pode fazer lançamento caso necessário". Escolhas do dono: com criança no espaço a loja não fecha; fechada, o dia fica bloqueado para a atendente.

- **Bater caixa:** nos Finalizados do dia (Hoje), embaixo das formas (Pix, Dinheiro, Crédito, Débito, Link, A receber), o botão vermelho **Bater caixa** da unidade. A folha tem um campo para cada forma, para o valor da notinha (em branco vale R$ 0), e o botão **Finalizar e fechar a loja**. O gestor bate o caixa da unidade escolhida no caixa (com "todas", escolhe uma).
- **Com criança no espaço:** não fecha. A folha mostra quem ainda está no espaço e pede para dar a saída de todas antes.
- **Não bateu:** a pendência mostra cada forma que não bate (notinha, sistema e quanto falta ou sobra), o campo fica vermelho e a loja não fecha. A tentativa fica guardada: nos Finalizados aparece "1 tentativa de bater o caixa que não bateu hoje", com a hora, quem e as formas, e no histórico.
- **Bateu:** a loja fecha no dia, na unidade. Nos Finalizados fica "Loja fechada às 22:05 · caixa batido por ANA: tudo bateu (R$ 80,00)" e, no topo do espaço, o aviso "Loja fechada às 22:05". A atendente (e a supervisora) não abre atendimento nem saída, e o servidor recusa entrada, venda, saída, recebimento, devolução, cortesia, desfazer e as trocas do caixa ("Só o gestor faz lançamento"). O que foi feito sem internet antes do fechamento ainda entra. O gestor continua lançando; se o caixa mudar depois do fechamento, aparece "era R$ X, agora R$ Y". O gestor tem **Reabrir a loja** (a atendente volta a lançar no dia; fica no histórico). No dia seguinte tudo abre normal.
- **Servidor:** tabela nova caixa_fechado (banco na versão 69): o dia, a unidade, a hora, quem, o que estava na notinha e no sistema, fechado ou pendente, e quem reabriu (nada é apagado). Ações caixa_bater (confere no servidor, com o caixa do dia da unidade, o devolvido já tirado) e caixa_reabrir (só o gestor). Os fechamentos vêm nos dados (caixa_fechado) e no caixa de outro dia (fechados).

**Conferido** (servidor de teste, computador e celular de 390 px com toques, e a prévia): com o Lucas no espaço o caixa não fecha; ele sai pagando R$ 80 no Pix; a notinha com Pix R$ 70 dá a pendência "falta R$ 10" e a loja continua aberta; com R$ 80 a loja fecha; bater de novo é recusado; a atendente não dá entrada (o servidor recusa e a tela avisa), o gestor dá; a atendente não reabre; o gestor reabre e a atendente volta a dar entrada; o caixa de outro dia traz os fechamentos. Sem rolar de lado e sem erro na página.

## 6zzzzzzzzzzzzzzz. Voucher do responsável e VOUCHER por criança na entrada, tempo parado no pagamento da saída, a atendente presa na unidade e o gestor sai com 2 min (3.92)

Pedidos do dono: "na entrada, eu tenho que colocar a opção de voucher por criança ... o gestor, só o gestor, ao lado de recado, eu quero uma opção voucher, onde eu consiga colocar e selecionar o tempo de voucher que eu estou concedendo para esse pai ... o voucher ele vai ficar no pai"; "quando eu estiver no pagamento da saída, ele para o tempo por 2 minutos ... se eu fechar essa tela e não finalizar esse cliente, o tempo volta com o acréscimo que ficou parado"; "o gestor pode ficar 2 minutos sem utilizar o sistema ... pode deslogar automaticamente"; e a atendente fica na unidade em que entrou (só o gestor troca).

- **Voucher do responsável (só o gestor):** na ficha, ao lado de Recado, o botão **Voucher**. A folha mostra os vouchers que o responsável tem (cada um com "Tirar"), o tempo de cada voucher (0h30, 1h, 1h30, 2h, 3h ou 4h), quantos (1 a 20) e uma observação opcional. O voucher fica com o responsável (a família: mesmo CPF, ou o telefone quando um não tem documento) e vale na entrada, **um por criança**. Todos veem na ficha a linha "Voucher do responsável: 2 de 1h · usa na entrada". Fica no histórico com quem deu.
- **VOUCHER na entrada:** em "Quem vai entrar?", ao lado do PCD, cada criança tem o botão **VOUCHER**. Marcar o de outra criança também a marca para entrar; o da criança do atendimento é o mesmo cartão de voucher de cima. Cada uma diz "voucher 1h do responsável" (ou "voucher 0h30 shopping" quando o responsável não tem) e o botão de entrada diz quantos vouchers. O voucher do responsável é usado primeiro, na ordem em que entram; sem ele, vale o voucher do shopping (meia hora). Entrar com voucher precisa da internet.
- **Servidor:** tabela nova vouchers_resp (banco na versão 68), ações voucher_resp_dar e voucher_resp_tirar (só o gestor; tirar não apaga, marca quem tirou e quando) e `voucher: true` na ação entrada. A venda do voucher do responsável sai com o tempo dele (voucher "resp"), e a aba Vouchers mostra "DO RESPONSÁVEL · 1h · DADO POR ... EM ...". O Desfazer da entrada (ou apagar a venda do voucher) devolve o voucher ao responsável.
- **Tempo parado no pagamento da saída:** ao abrir o pagamento da saída (de uma criança ou do grupo), a conta fica parada na hora em que abriu, por até 2 minutos, com a linha "Tempo parado às 21:51: 1:57 para finalizar". A saída dada nesse prazo é feita naquela hora (o servidor guarda a hora na ação saida_trava e confere na saída com `parada: 1`). Fechou sem finalizar, ou passou dos 2 minutos: o tempo nunca parou de contar e a conta volta a ser a de agora ("O tempo voltou a contar"). O Desfazer da saída com o tempo parado continua valendo.
- **A atendente presa na unidade:** a atendente e a supervisora ficam na unidade em que entraram (a da Equipe, ou a do aparelho no login), também com o Play e a Casa Tom juntos. Para elas o nome da unidade no topo só mostra onde estão (não abre a troca), não há "Ir para a Casa Tom" e a folha da unidade diz "Só o gestor troca a unidade". A Casa Tom usa o login da Casa Tom. O servidor também não aceita outra unidade no pedido. "Juntos" em Computadores da loja agora quer dizer que a atendente vê as crianças e o caixa dos dois.
- **Gestor:** o login de gestor sai sozinho com 2 minutos sem uso (antes eram 5), com o aviso 30 segundos antes.

**Conferido** (servidor de teste, computador e celular de 390 px com toques): a gestora dá 2 vouchers de 1h com observação; a ficha mostra "2 de 1h" e a folha lista os 2 com "Tirar"; só a gestora dá e tira. A atendente marca o VOUCHER do Lucas e da Bia: os 2 entram com 1h cada e os 2 vouchers do responsável acabam; o Desfazer da gestora devolve. A saída com o pagamento aberto antes da virada do período cobra R$ 80 e a sem trava R$ 160; depois de 2 minutos a trava não vale mais (R$ 160). A atendente da Anália manda o pedido como Casa Tom Anália (juntos ou separados) e a entrada fica na Anália; a gestora troca. O gestor parado recebe o aviso e sai sozinho com 2 minutos. Sem rolar de lado e sem erro na página.

## 6zzzzzzzzzzzzzz. Festa com "De onde veio o cliente" e a aba Vouchers com quem usou (3.91)

Pedidos do dono: "na festa eu preciso que você coloque o seguinte: de onde veio esse lead? Tipo, quando eu estiver finalizando, eu colocar de onde veio, tráfego pago, cliente antigo, dessas opções"; e, nos vouchers, "que já puxa os vouchers que foram utilizados esse mês ... e quem utilizou".

- **Festa nova → "De onde veio esse cliente?":** na folha da Festa, antes do total, 7 opções: Tráfego pago, Instagram, Google, Indicação, Cliente antigo, Passou na loja e Outro (no Outro aparece "Qual?", opcional, até 40 letras). É obrigatório na festa nova: sem a escolha, o botão de baixo diz "Escolha de onde veio o cliente" e o pagamento não abre. No upgrade e no adicional a escolha não aparece.
- **Servidor:** coluna nova festas.lead (banco na versão 67). A festa nova grava a origem; o servidor só aceita uma das 7 opções (ou "OUTRO: texto"). Vazio fica como "não informado" (as festas antigas e as da planilha).
- **Folha da festa marcada:** a linha "De onde veio o cliente". O gestor troca pela lista (ação festa_lead, só o gestor; fica no histórico com quem mudou). A atendente só vê.
- **Festas do mês (gestor):** cada festa mostra "veio de ..." numa linha própria e, embaixo da lista, o quadro "De onde vieram as festas" (quantas festas de cada origem, a parte de cada uma e o vendido). As festas sem a origem entram como "Não informado" ou "Da planilha (sem a origem)".
- **Finanças → Festas:** "veio de ..." na coluna da venda, o mesmo quadro "De onde vieram as festas" (origem, festas, %, valor bruto), a busca acha pela origem e a planilha do Excel ganhou a coluna "De onde veio".
- **Aba Vouchers:** continua abrindo em "Este mês". A coluna do cliente agora se chama "Quem usou" e há um quarto número, "Clientes que usaram" (crianças diferentes). Em "Quem colocou", os vouchers antigos (sem a atendente marcada) mostram quem abriu a entrada: a vendedora da venda do voucher, a da visita em que o voucher entrou (entrada até 2 min depois do voucher e saída até 2 min antes) ou, com a criança ainda no espaço, quem abriu a entrada dela; aparece "abriu a entrada" embaixo do nome. Sem nada disso, continua o login com "pelo login".

**Conferido** (servidor de teste, computador e celular de 393 px com toques): a atendente do Morumbi abre a Festa, escreve a data e toca no valor: as 7 opções aparecem, o botão pede a origem e o pagamento não abre; no upgrade a escolha some e volta na festa nova; o Outro abre o "Qual?"; com a origem o botão leva ao pagamento e a festa é gravada com "OUTRO: ESCOLA DO BAIRRO" (computador) e "TRÁFEGO PAGO" (celular). A atendente vê a origem na folha da festa, sem a lista, e o servidor recusa a troca para ela. A gestora troca para Cliente antigo pela lista: o servidor grava e o histórico registra; uma origem que não existe é recusada. Festas do mês com o "veio de" e o quadro; Finanças → Festas com o "veio de", o quadro e a planilha. Vouchers de 01/11 a 30/11: "Quem usou", os 4 números e os antigos com a vendedora da visita e "abriu a entrada"; Este mês abre sem erro. Sem rolar de lado e sem erro na página.

## 6zzzzzzzzzzzzz. Painel com a escolha dos dias, horas vendidas x consumidas, aba Vouchers (só o gestor) e o cupom de Natal com o "NÃO REEMBOLSÁVEL" no fim (3.90)

Pedidos do dono: "eu quero conseguir escolher os dias daquela primeira tela do faturamento"; "no painel do gestor ele consiga visualizar fácil ... comparação ... entre horas consumidas e pacotes vendidos ... horas vendidas em verde e horas consumidas em vermelho"; "um campo e uma observação de quem colocou voucher e para que cliente que foi e quem foi que colocou. Crie mais um ícone de voucherzinho lá no cantinho do lado do calendário. Só o gestor pode ver"; e, no cupom de Natal do cliente, o "NÃO REEMBOLSÁVEL" depois do desenho.

- **Painel → período:** embaixo de "Para aprovar", os botões Hoje, Ontem, 7 dias, Este mês e Escolher datas (De / até, no máximo 366 dias, nunca depois de hoje). Hoje continua ao vivo. Nos outros períodos o servidor manda o painel daquele período (ação painel_periodo, só o gestor): entradas e saídas, faturado, caixa, descontos e cancelamentos, eventos à parte, notas, o gráfico de entradas por hora, o caixa por forma, os últimos movimentos e cancelamentos. Os títulos dizem o período (ex.: "Faturado · 09/11 a 11/11"). Com mais de um dia aparece o quadro "Faturado por dia". Se o período inclui hoje, ele se renova a cada minuto.
- **Horas vendidas x consumidas:** quadro novo no painel (hoje ou no período), com "Vendidas" em verde e "Consumidas" em vermelho, duas barras na mesma escala e a frase com a diferença. Vendidas = as horas dos pacotes vendidos (sem voucher, sem importação do sistema antigo, sem eventos, sem cortesia, sem carrinho). Consumidas = as horas do pacote usadas nas saídas do período (a mesma conta dos Finalizados: o que a visita debitou do pacote, menos a recreação avulsa paga na visita). A tabela "Cada unidade" ganhou as colunas Vendidas e Consumidas.
- **Aba Vouchers (só o gestor):** ícone de ticket depois da Agenda (menu lateral, menu e barra do celular). Abre em "Este mês", com os mesmos botões de período e o filtro por unidade quando há mais de uma. Três números (quantos vouchers, o valor não cobrado e quantos têm observação) e a lista: quando, o cliente (toque abre o histórico), a unidade, quem colocou (a atendente escolhida em "Quem está atendendo?"; nos vouchers antigos, o login, com "pelo login") e a observação. O lápis abre a observação para o gestor escrever ou corrigir (ação voucher_obs, só o gestor). A atendente não vê a aba e o servidor recusa as duas ações para ela.
- **Observação do voucher no atendimento:** ao marcar o voucher aparece o campo "Observação do voucher · opcional" (até 120 letras, em maiúsculas). Desmarcou, o campo some e limpa. A venda do voucher guarda quem colocou e a observação (colunas novas voucher_por e voucher_obs; banco na versão 66).
- **Cupom de Natal:** o "NÃO REEMBOLSÁVEL" sai depois do desenho e da neve, na última linha das duas vias (Play e Casa Tom).

**Conferido** (servidor de teste, computador e celular de 393 px com toques): a atendente do Morumbi não vê a aba e o servidor recusa vouchers, voucher_obs e painel_periodo; ela marca o voucher, o campo aparece, desmarca (some e limpa), marca de novo, escreve a observação e dá a entrada: a venda fica com valor 0, a observação e o nome de quem atendeu. A gestora: os 5 botões com Hoje marcado; o quadro verde e vermelho; Escolher datas 09/11 a 11/11 com faturado de R$ 93.025, 742 h vendidas e 136h20 consumidas (igual ao que o servidor devolve; as vendidas nunca passam de todo o tempo vendido no período), títulos com o período e o Faturado por dia; Ontem, 7 dias e Este mês sem erro; Hoje volta ao vivo. A aba Vouchers depois da Agenda mostra o voucher de hoje com o cliente, quem colocou e a observação; o lápis abre com a observação, salva a correção no servidor e a lista se acerta; o cliente abre o histórico; 10 e 11/11 mostram os 137 vouchers antigos, todos "pelo login". Sem rolar de lado; a barra do celular cabe na tela. O cupom de Natal (Play e Casa Tom, as duas vias) termina em "NÃO REEMBOLSÁVEL" depois do desenho. O teste da 3.89 (eventos) continua passando.

## 6zzzzzzzzzzzz. Eventos externos (azul) e proprietários (roxo), fora do faturamento da Play; "NÃO REEMBOLSÁVEL" no cupom (3.89)

Pedido do dono: "eventos externos com a cor azul e eventos proprietários com a cor roxa. Quero no painel de configuração uma etapa para ... o gestor ... configurar a quantidade de horas, sobre o que se trata esse evento, valor ... Esse pacote não pode ser alterado pelas meninas, só na opção de desconto ... é só pacote, não tem produto incluso ... para o Anália e para o Morumbi, ou para ambas"; depois: "esses eventos, eles têm que estar separados do faturamento da loja ... não podem entrar como faturamento do Play ... com a cor ... roxo e azul ... quando eu clicar em cima, eu quero ver o que foi vendido e para quem"; e: "No comprovante, coloca pra mim, tipo, não reembolsável ... lá embaixo".

- **Ajustes → Eventos (só o gestor):** criar, mudar e apagar. Cada evento tem o tipo (externo em azul, proprietário em roxo), sobre o que é, as horas, o valor e onde é vendido (Anália, Morumbi ou nas duas). A atendente não vê esse quadro e o servidor recusa a mudança de quem não é o gestor. Fica no registro de alterações.
- **No atendimento:** a lista "Eventos · à parte do faturamento da Play", embaixo dos pacotes, só com os eventos da unidade do aparelho (e os das duas). É só pacote de horas: as horas entram no saldo do CPF, sem produto, sem a divisão do pacote e sem "Alterar pacote". O desconto vale como em qualquer venda (pedido ao gestor ou a senha dele). O servidor confere o evento com a tabela do gestor.
- **Na venda:** o serviço fica "EVENTO EXTERNO" ou "EVENTO PROPRIETÁRIO", com o que é (ex.: FESTA DA EMPRESA) e as horas.
- **Fora do faturamento da Play:** o evento não entra no Caixa do dia (total, formas, centro de custo, caixa por forma), no painel do gestor (faturado, recebido, gráfico), na meta, no "Hoje na recepção", nos Finalizados do dia (total) nem nas Finanças (faturado, recebido, por dia, atendentes, vendedoras, produto a produto) nem no PDF.
- **À parte, com a cor:** no Caixa do dia, embaixo dos Produtos, a linha "Eventos externos" (azul) e "Eventos proprietários" (roxo), com o valor e as formas; um toque abre a lista: a hora, o cliente (toque abre o histórico), o que foi vendido, as horas e como pagou. No painel, "eventos à parte R$ X" embaixo do faturado. Nas Finanças (Geral), o número "Eventos (à parte)" e o quadro com cada evento (quando, qual, responsável e criança, quem vendeu, valor). No PDF, as linhas dos eventos no resumo de cada unidade e uma página "Eventos (à parte)" com cada venda. No e-mail do resumo, a linha dos eventos.
- **Conferência da Rede:** o evento continua no "Sistema" do Controle de caixa das Finanças, porque o dinheiro passa pela mesma maquininha.
- **"NÃO REEMBOLSÁVEL":** a última linha de todo cupom impresso (Play e Casa Tom, todas as vias), do cupom da nota fiscal e da reimpressão.

**Conferido** (servidor de teste, computador e celular de 393 px com toques): a gestora cria 3 eventos (externo do Anália, proprietário do Morumbi, externo das duas) e eles voltam do servidor; a atendente do Morumbi vê só 2, não muda a tabela, vende o proprietário de R$ 900 no Pix (venda EVENTO PROPRIETÁRIO, 3 h no saldo) e o externo de R$ 300 com desconto de R$ 50 pela senha do gestor (R$ 250); sem divisão e sem "Alterar pacote"; o Caixa do dia fica em R$ 0,00 com as duas linhas coloridas e a lista mostra o cliente; Finalizados com "eventos à parte R$ 1.150"; o painel da gestora com faturado R$ 0 e "eventos à parte R$ 1.150"; as Finanças com o número e o quadro, faturado e recebido em R$ 0; o PDF com a página dos eventos; o cupom de teste (as duas vias), o da Casa Tom e o da nota terminam em "NÃO REEMBOLSÁVEL".

## 6zzzzzzzzzzz. Divisão do pacote: a atendente pode pôr uma soma maior que o preço do pacote (3.88)

Pedido do dono: "é R$500 o valor do pacote. Eu quero a opção de colocar R$400 para o produto e R$200 para o pacote. Ou, sei lá, R$400 para o pacote e R$200 para o produto. Dando um valor superior ao que eu tenho lançado no sistema. Não tem problema, o operador tem essa liberdade."

- **O que travava:** desde a 3.78 a soma podia passar do preço, mas só escrevendo por cima. No jeito normal de digitar, a atendente escrevia o produto R$ 400 e o pacote se completava sozinho com R$ 100; ao apagar esse R$ 100 para escrever R$ 200, o produto também se apagava, e ao escrever R$ 200 o produto voltava a se completar com R$ 300 (a soma voltava a R$ 500).
- **Agora:** apagar um campo não apaga o outro que foi digitado. Produto R$ 400 + pacote R$ 200 = **R$ 600** (ou pacote R$ 400 + produto R$ 200), sem pedir nada ao gestor. A conta mostra "R$ 100,00 a mais que o pacote" e o total e o pagamento já vêm com R$ 600.
- **Continua:** a soma nunca fica abaixo do preço do pacote (aviso em vermelho e não segue); o produto pode ser R$ 0 (só as horas); se a atendente apagar o valor que ela mesma digitou e o outro só tinha se completado, os dois ficam vazios (3.69).
- **Os avisos:** antes de digitar, a caixa diz "a soma pode passar de R$ 500,00"; com um dos campos vazio, diz qual falta ("Digite o valor do pacote" ou "do produto") e não segue para o pagamento.
- **Na venda:** o pacote entra com o valor dele (ex.: R$ 200) e o produto como "PRODUTO DO PACOTE" (ex.: R$ 400), como na 3.32/3.78.

**Conferido** (servidor de teste, login de atendente, pacote de R$ 500): 19 conferências no computador e 19 no celular (393 px, com toques): produto 400 e depois pacote 200; pacote 400 e depois produto 200; apagar o próprio campo (os dois vazios); abaixo do preço (erro); produto 0; campo vazio não segue; e a venda inteira no Pix: no servidor ficaram o pacote R$ 200 e o produto do pacote R$ 400, e os pagamentos somam R$ 600. A mesma conferência na 3.87 mostra o defeito (a venda ia como R$ 200 + R$ 300).

## 6zzzzzzzzzz. Insta: a Agenda (a mesma do CRM da Sophi) na barra (3.87)

Pedido do dono: "Queria que copiasse a agenda do crm da Sophia e colocasse nesse barra insta".

- **Onde fica:** no Insta (só o gestor), botão **Agenda** no menu do computador e na barra de baixo do celular (entre Conversas e Contas).
- **Meu dia:** a semana com os dias para tocar, a barra de "X de Y feitos", o campo para escrever rápido (ex.: "15h Reunião com a equipe" ou "amanhã 9:30 dentista": o horário e o dia saem do texto) e os atalhos de um toque (Responder o direct, Gravar conteúdo, Postar stories, Reunião, Ligar para clientes). Cada compromisso tem o check redondo; o feito fica riscado e desce para o fim.
- **Compromisso:** tocar nele abre o editor como no app de rotina: nome grande, 7 cores pastel, 12 ícones, dia, horário (ou "a qualquer momento"), repetir (todo dia, dias úteis, toda semana, todo mês), lembrete (na hora, 15 min ou 1 h antes) e anotação. O que repete pode ser apagado só de um dia ou de todos.
- **Dois calendários:** **Compromissos** (o que fazer em cada dia) e **Postagens** (o que gravar e quando postar). Nas Postagens: os números da semana (nesta semana, para gravar, atrasadas, postadas no mês), a etapa de cada postagem (Ideia, Roteiro pronto, Gravado, Editado, Agendado, Postado) com a cor dela, formato (Reels, Carrossel, Stories, Foto, Live, Vídeo longo), onde (Instagram, TikTok, YouTube, Facebook), legenda e as **Ideias sem data**. A postagem do dia também aparece no Meu dia, com o check que marca "Postado".
- **Guardada no servidor do Play Space** (tabela `ag_itens`, criada sozinha): todos os gestores veem a mesma agenda, e a tela aberta em outro aparelho se acerta sozinha em até 12 segundos. Apagar só esconde (fica guardado no banco).
- **Lembretes:** com o Insta aberto, o lembrete aparece na tela e como aviso do aparelho (o navegador pede a permissão na primeira vez que um lembrete é salvo).
- **No celular:** o Meu dia em cima e o calendário embaixo, na mesma rolagem; o calendário mostra bolinhas coloridas no lugar dos nomes, e tocar no dia mostra a lista daquele dia.

**Conferido** (servidor de teste, login de teste): 29 conferências no servidor (criar, mudar, check, desfazer, tirar um dia, apagar, campos com lixo limpos, ids errados recusados, operador e sem login recusados) e 59 na tela (computador e celular: escrever, atalhos, check, editor, repetir, navegar no mês, postagens e etapas, ideia sem data, apagar, dois aparelhos ao mesmo tempo, as outras abas do Insta) sem nenhum erro na página. Nada passa da borda em 7 larguras de computador/tablet (1920 a 761) e 8 de celular (320, Fold 344, Galaxy 360, iPhone SE 375, iPhone 15 393, Pro Max 440, iPad mini 744 e o iPhone deitado).

## 6zzzzzzzzz. No celular, o sistema se comporta como um app: sem zoom e com a tela travada (3.86)

Pedido do dono: "ele não pode dar aquela opção de dar zoom na tela, que você fica meio que perdido, parecendo um site ... ele tem que entrar no telefone e travar a tela ... se comportar como se fosse um app".

- **Vale para:** o Play Space, as Finanças e o Insta, em todo celular e tablet (iPhone, Samsung, dobráveis, iPad). O Notas é um sistema à parte e não mudou.
- **Sem zoom:** os dois dedos (pinça) não aumentam a tela, os dois toques seguidos também não, e tocar num campo para digitar não dá mais aquele zoom do iPhone. No iPhone, o gesto de zoom do Safari é cancelado pelo próprio sistema (o Safari ignora o "sem zoom" da página).
- **Tela travada:** a página não anda para o lado e não "estica" (o elástico) quando chega no começo ou no fim. A lista que é maior que a tela rola só dentro dela.
- **Toque de app:** segurar o dedo num botão não seleciona o texto e não abre o menu de copiar; segurar numa foto não abre o menu de salvar. Campos de digitar continuam normais (copiar e colar funcionam).
- **No computador nada muda** (o Ctrl + e o Ctrl − continuam funcionando).
- **Duas telas que passavam da borda no celular** (consertadas): Finanças → **Painel** (as "Contas que vencem" empurravam a tela para o lado; agora, no celular, cada conta vira um cartãozinho: em cima o selo e o valor, embaixo o nome e o botão **Pagar**) e Finanças → **Comissões** (a tabela das regras deixava a página com quase o dobro da largura e a barra de baixo sumia para o lado; agora a tabela rola de lado só dentro dela e a barra fica no lugar).
- **Dica:** no iPhone, para abrir sem a barra do Safari, toque em Compartilhar → **"Adicionar à Tela de Início"**. No Android, no Chrome: menu ⋮ → **"Adicionar à tela inicial"** / "Instalar app".

**Conferido** (servidor de teste, com logins de teste): todas as telas do gestor e do operador, a folha do "+" e todas as abas das Finanças em 14 tamanhos (320, Galaxy Z Fold fechado 344, Galaxy S24 360, iPhone SE 375, iPhone 14 390, iPhone 15 393, iPhone 17/18 402, Galaxy 412, iPhone Air 420, iPhone 15 Pro Max 430, iPhone 17/18 Pro Max 440, Fold aberto 673, iPad mini 744 e o iPhone deitado 852): nenhuma passa da borda, medido também sem a trava extra (overflow-x: clip) para ver o conserto de verdade. Antes: Comissões passava em todos os 14 e o Painel nos 6 menores (até o iPhone 15). A trava do zoom (viewport, touch-action, overscroll e o gesto do Safari cancelado) conferida nas três telas.

## 6zzzzzzzz. Zerar as contas a pagar em qualquer acesso das Finanças (3.85)

Pedido do dono: "no sistema da Renata, ela não tá com opção de ... zerar", "tem que aparecer no perfil dela".

- O botão **Zerar** de Contas a pagar (3.64) era só da conta principal. Agora aparece para **qualquer acesso das Finanças**, como o da Renata.
- Continua igual: pede a **senha de quem está zerando**, guarda uma cópia do banco antes, deixa **Desfazer** por 15 segundos e registra quem zerou e quando.

## 6zzzzzzz. Excluir conta a pagar pela lixeira da linha (3.84)

Pedido do dono: "no sistema da Renata, ela não tá com opção de excluir".

- Nas Finanças, em **Contas a pagar**, cada conta agora tem uma **lixeira (🗑)** no fim da linha, ao lado do **Pagar** (e também nas pagas). Antes o excluir existia, mas ficava escondido: tocar na linha e, no pé da folha, "Tirar este lançamento".
- A lixeira abre a folha **Excluir conta** com o fornecedor, a descrição, o vencimento e o valor. Se a conta é recorrente, dá para marcar **excluir também as próximas** que ainda estão a pagar; se é dividida entre as empresas, **excluir também as outras partes**.
- Vale para qualquer acesso das Finanças (não precisa de gestor), como já era o "Tirar". Fica registrado quem excluiu.

## 6zzzzzz. Volume do som dos avisos (3.83)

Pedido do dono: "Coloca uma opção de aumentar o volume da notificação por dentro do sistema".

- O bipe que toca quando chega um pedido de autorização ou o aviso de saldo excluído agora tem volume de **0 (mudo) a 10**, guardado **em cada aparelho**. Fica em três lugares: na tela **Aprovações** (embaixo dos pedidos), na folha da **Conta** (toque no seu nome, vale para todos os perfis) e em **Ajustes → Cupom, impressão e som → Som dos avisos**.
- **Testar o som** toca o bipe na hora; soltar o controle também toca, para ouvir o volume escolhido.
- O **3** é o bipe de antes (baixinho). O padrão passou a ser **6**. Acima do 3 o som fica mais forte de verdade (mais ganho, um timbre mais cheio e um compressor para não distorcer); no **9 e no 10** ele toca duas vezes. O limite final continua sendo o volume do computador.
- No 0 não toca som (o celular ainda vibra).

## 6zzzzz. O PCD ao lado do nome, na entrada (3.82)

Pedido do dono: "lá no nome, coloca um PCD e um PCD aceso quando o atendente marcar PCD ... dando entrada na loja, ele pode marcar esse botãozinho, vai ficar brilhante e a criança está identificada como PCD. Aí fica azulzinho brilhante".

- No Atendimento, com a criança fora do espaço, aparece um botãozinho **PCD** ao lado do nome: em cada criança do "Quem vai entrar?" e, quando só há uma criança, ao lado do nome dela no alto.
- Tocou, ele fica **azul brilhante** e a criança passa a ser PCD, o mesmo PCD do cadastro: o desconto na recreação avulsa (o botão "Dar entrada" já mostra o preço com o desconto) e o selo em toda parte. Tocou de novo, desmarca.
- A atendente marca sem a senha do gestor, porque é o início do atendimento (a regra da 2.56). Com a criança já no espaço, continua só pelo botão PCD da ficha, com o gestor.
- Fica no histórico do cliente: "Marcada como criança PCD · na entrada · por (nome)".

## 6zzzz. Divisão do pacote em reais (3.81)

Pedido do dono: "coloque a opção sempre tipo em reais, sabe? Tipo 1.250, 200, não 0,200, para ficar bem travado em dinheiro".

- Os campos Pacote e Produto da Divisão do pacote têm o "R$" na frente e só aceitam dinheiro: números, o milhar com ponto (1.250) e a vírgula com no máximo 2 casas (nunca "0,200").
- Ao sair do campo, e no campo que se completa sozinho, o valor fica no formato 1.250,00 / 200,00.

## 6zzz. O número da sapateira na via da loja, na entrada e na saída (3.80)

Pedido do dono: "Na via de entrada tem que ser a sapateira e na via de saída."

**Como ficou.** Na via da loja do cupom de entrada, o número sai numa linha própria, em negrito: **SAPATEIRA 12**, logo abaixo do cadastro (antes ia pequeno, na mesma linha do cadastro). Na via de saída, a mesma linha aparece embaixo do nome de cada criança que saiu (na saída em conjunto, cada uma com a sua). A via do cliente continua sem a sapateira.

## 6zz. Sapateira obrigatória na entrada da recreação (3.79)

Pedido do dono: "A gente não pode dar a opção de prosseguir sem escolher a sapateira. Se for para recreação, para o play, tem que escolher a sapateira para poder prosseguir."

**Como ficou.** Quando a criança entra na recreação, a pergunta da sapateira não tem mais o botão "Sem sapateira" nem o X, e não fecha pelo fundo, pelo Esc nem arrastando para baixo: só sai escolhendo o número (aparece o aviso "Escolha a sapateira para continuar"). Se outra tela abrir por cima, quando ela fechar a pergunta volta. O Desfazer da entrada continua valendo. Na entrada da **festa** continua dando para seguir sem sapateira, como antes. Trocar ou tirar a sapateira depois, pela ficha, não mudou.

## 6z. Blindagem do operador (1.21)

Pedido do dono: um usuário do tipo operador, com acesso só ao que ele precisa, e que **não consiga desfazer a venda que ele mesmo gerou**. A preocupação é o desvio: vender, receber e apagar a venda.

**O papel.** O "Atendente" passou a se chamar **Operador** (em Ajustes → Equipe; quem já era atendente virou operador sozinho, sem mexer em nada). Ele faz o dia a dia da recepção: cadastro, entrada, venda, saída, devolução, receber, agenda. Não entra em Ajustes, não muda preço, pacote, produto, equipe nem cadastro, não dá desconto, não corrige a hora de uma saída. No cupom, "Atendente FULANO" continua sendo quem atendeu.

**Quem estorna.** "Estornar" é desfazer ou cancelar o que já tem valor: a venda registrada, o pagamento recebido, a saída e a devolução que receberam. De fábrica, **só o Gestor**. Em **Ajustes → Regra das horas → Quem desfaz ou cancela o que já tem valor** dá para escolher **Só o gestor**, **Gestor e supervisor** ou **Toda a equipe** (como era até a 1.20). Só o Gestor muda.

**O que muda para quem não estorna (o operador e, de fábrica, o supervisor):**

**Desde a 1.26 o botão Desfazer é só do Gestor (seção 6ze):** onde a tabela diz "aparece", vale para o Gestor; o operador e o supervisor não têm o botão em nenhuma das linhas.

| O que ele fez | O botão Desfazer | Se precisar mesmo voltar atrás |
|---|---|---|
| Venda com valor (paga ou a receber) | **não aparece** | o Gestor cancela a venda no histórico do cliente, com o motivo |
| Voucher (sem valor) | aparece, como antes | — |
| Entrada | aparece, mas **fica registrada**: a entrada sai, a linha "Entrada registrada" continua no dia e nasce a linha "Entrada das 14:30 desfeita na hora … por JOÃO"; vai para a lista de conferência | depois de 2 min, "Cancelar entrada" com o motivo (no prazo de 9 min) |
| Saída do fusquinha (acerta na devolução) | aparece, e também **fica registrada** | no prazo, "Cancelar a saída" na folha da devolução, com o motivo |
| Saída que recebeu pagamento | **não aparece** | se a criança voltou, **Reabrir visita** (o que foi pago continua pago); senão, o Gestor |
| Saída sem nada a receber (usou as horas) | aparece, como antes | — |
| Devolução que recebeu (o fusquinha, o tempo a mais) | **não aparece** | o Gestor |
| Devolução sem nada a receber (carrinho de bebê já pago) | aparece, como antes | — |
| Recebimento ("Receber") | **não aparece** | o Gestor |

Não é só a tela: **o servidor recusa** cada um desses pedidos de quem não estorna (resposta 403, "Só o gestor desfaz…"), mesmo que venham de uma tela antiga ou de fora da tela. E mais três fechaduras do lado do servidor:

- **Venda a receber só com hora certa de receber.** Quem não estorna só deixa uma venda sem pagamento quando a criança está no espaço (ou entra agora: a saída recebe) ou quando tudo o que tem valor sai da loja (a devolução recebe). Senão: "Escolha a forma de pagamento. Sem a criança no espaço, só o gestor deixa uma venda a receber." Na tela, **"Paga na devolução" só aparece quando tudo o que tem valor sai da loja**, para todos os papéis: um pacote vendido junto com o carrinho não era recebido na devolução.
- **A saída dele sempre fecha a conta.** Sem o total que a tela mostrou, vale como "nada a receber" e é conferido igual: se há o que receber, a saída não é dada.
- **A ação antiga `vender`** (das primeiras versões, com minutos e valor livres; a tela não usa mais) ficou só para o Gestor. E o Desfazer de uma venda só apaga as linhas do dia daquela venda (da mesma criança, de agora há pouco): não serve para apagar outra linha.
- **Cancelar a entrada** (no prazo, com o motivo) continua com o operador, mas ele não tira a cobrança do que já foi pago nem do que é coisa (produto, meia, carrinho); o tempo ainda não pago sai com a entrada. O que continua cobrado e não foi pago fica a receber, e a tela abre o recebimento (seção 6e).

**Cancelar uma venda (quem estorna).** No **histórico do cliente** (o painel da direita), cada compra feita pela equipe nos últimos **7 dias** ganha o link **Cancelar esta venda**. A folha mostra a venda, **o que devolver ao cliente** (por forma: "Pix R$ 30"), se saem horas do saldo e se o produto volta para o estoque, e pede o **motivo** (há atalhos). Confirmado: a venda sai da conta com o pagamento dela, as horas saem do saldo, o produto volta para o estoque, a linha do dia fica marcada "cancelada" e nasce a linha "Venda das 14:05 cancelada: MEIA (R$ 30) · devolver ao cliente: Pix R$ 30 · Motivo: … · por CAMILA". O Gestor faz isso de qualquer aparelho, inclusive do celular, sem precisar estar na loja. Não cancela: a recreação que a visita somou sozinha (é acertada na saída), as horas que vieram do sistema anterior, venda com mais de 7 dias e pacote cujas horas já foram usadas ("sobram 1h de 2h"). Pacote cancelado com a criança no espaço: a visita passa a dever a recreação avulsa. Para o operador, na venda da última meia hora, o histórico diz "Lançou errado? Só o gestor cancela esta venda."

**A lista de conferência (Cancelamentos).** Tudo o que foi cancelado ou desfeito sem cobrar fica numa lista só, com o motivo e o nome de quem fez, para Gestor e Supervisor conferirem e marcarem como visto (o sininho avisa na hora): a **entrada cancelada** no prazo, a **entrada desfeita na hora** por quem não estorna, a **saída do carrinho** cancelada ou desfeita e a **venda cancelada**. O operador não vê a lista.

**O que a 1.21 consertou da 1.20.** Cancelar a saída do fusquinha (1.20) fechava a "visita" da criança como se a entrada tivesse sido cancelada: o que ela tinha ficado de pagar na saída (uma meia "paga na saída") saía da conta, e a saída não cobrava mais. Agora cada cancelamento tem o seu tipo, e **só o cancelamento da entrada fecha a visita**; a conta do que há para receber só fecha na saída.

**O que o sistema não alcança.** Entrada que não é registrada, dinheiro recebido e lançado como Pix, voucher ou marca de PCD dados a quem pagou cheio: isso se pega com conferência (o fechamento por forma de pagamento contra o extrato do banco e da maquininha, a contagem dos vouchers de papel, a lista de Cancelamentos), não com trava de tela.

No servidor: `regra.estorno` (`gestor`, `supervisor` ou `todos`); `podeEstornar()` decide em `desfazer_venda`, `desfazer_entrada`, `desfazer_saida`, `devolver` (voltar), `receber` (voltar), `cancelar_entrada` e `atender`; a ação nova `venda_cancelar` (`venda`, `motivo`); o banco passa para a versão **29**: `cancelamentos.tipo` ('' = a entrada, `desfeita`, `aluguel`, `venda`) e `visitas.pag_de` (a saída que recebeu pagamento). A atualização faz isso sozinha, e os cancelamentos de fusquinha da 1.20 ficam com o tipo certo.

## 6za. Mais de uma criança, carrinhos com quantidade e o número do cadastro (1.22)

**O responsável veio com mais de uma criança.** No cadastro, embaixo dos dados da criança, há o botão **Salvar e cadastrar outra criança**: ele guarda esta e abre o cadastro de novo com o documento, o nome e o telefone do responsável já escritos, pedindo só a outra criança (o cartão "Cliente já cadastrado" mostra as que já foram salvas). Dá para repetir quantas vezes precisar. No fim, **Cadastrar** abre o atendimento da primeira; registrado o dela (a entrada ou a venda, depois da sapateira e do cupom), **o atendimento da próxima abre em seguida**, na ordem em que foram cadastradas. Quem ficar para depois continua em **Falta finalizar**, como qualquer cadastro do dia sem atendimento. Tocou em "cadastrar outra" e não há outra? No cadastro que abriu, **Não há outra criança: ir para o atendimento** leva ao atendimento de quem já foi salvo. A fila é só dessas crianças cadastradas juntas: um cadastro novo (de outro cliente) abre o atendimento dele, e o atendimento de outro cliente não puxa a fila; depois de 20 min parada, ela deixa de valer. Para quem já é cliente, o **histórico** ganhou o atalho **Outra criança** (na seção das crianças): abre o cadastro com os dados do responsável.

**Carrinhos com quantidade, de 1 a 4.** O carrinho de bebê e o fusquinha têm o **número com − e +**; cada toque (no nome ou no +) põe mais um, e o + para no 4.
- **Fusquinha (acerta na devolução):** com 2 ou mais, a linha diz "2 carrinhos · na devolução", o botão vira **Registrar a saída de 2 carrinhos**, a linha do dia e o cupom dizem "2 × CARRINHO FUSQUINHA … R$ 15 a cada 30 min, cada um", e a lista mostra **2 × CARRINHO FUSQUINHA** com a conta dos dois até agora. No **Devolveu**, a folha pergunta **Quantos voltaram agora** (− e +): a conta é períodos × valor × os que voltaram, e os outros continuam fora, com o relógio correndo ("1 de 2 × CARRINHO FUSQUINHA" na linha do dia e no cupom). Cada carrinho aparece no histórico do cliente com o tempo e o valor dele. Cancelar a saída no prazo cancela a saída inteira, dizendo quantos eram. Com fusquinha ainda fora, outra saída para a mesma criança continua barrada (devolva antes).
- **Carrinho de bebê (valor único):** a linha mostra o total e "2 × R$ 30"; continua uma venda só ("2 unidades"), e o Devolveu marca todos de uma vez.
- O serviço vendido por tempo comprado (o jeito antigo, pela opção do serviço em Ajustes) não muda: lá o número continua sendo o tempo.

**O número do cadastro.** Cada cadastro tem o seu número, único (é o mesmo que já saía no cupom, "Cadastro 123"). Agora ele aparece na **ficha** e no **histórico do cliente** ("Cadastro nº 123"), e **a busca acha por ele**: "123", "#123", "nº 123" ou "cadastro 123", na tela inicial e em Ajustes → Cadastros.

No servidor: em `atender`, o fusquinha em aberto cria uma venda por carrinho (todas com a mesma linha do dia); `alugueis()` devolve `q` = quantos ainda estão fora; `devolver` aceita `quantos` (os que voltam agora) e responde `ficam`; `aluguelExtra` devolve `q`, `de` e o valor já multiplicado. O que sai da loja com valor único para em 4 por venda (`ALUG_MAX`). O banco não muda de versão.

## 6zb. Pedidos de autorização e nota fiscal (1.23)

O que só o gestor faz (dar desconto, autorizar a nota fiscal) e o que só quem estorna faz (cancelar uma venda), o operador **pede**. Há dois jeitos de autorizar, e os dois ficam guardados:

- **Um toque na tela de quem autoriza.** O pedido aparece sozinho, em poucos segundos, num **cartão** por cima de qualquer tela (no computador, embaixo à direita; no celular, no alto), com um bipe e o número na aba do navegador: quem pede, o que pede, o cliente e o motivo. **Liberar** (ou **Negar**) é um toque. O cartão chega mesmo com uma folha aberta; dá para recolher. A tela precisa estar aberta e com o gestor logado (no celular dele, por exemplo): não há aviso com o sistema fechado.
- **A senha de quem autoriza, no aparelho de quem pediu.** O gestor está ao lado: digita a senha dele ali e vale na hora. O campo esconde o que é digitado e não é tratado como senha pelo navegador (ele não oferece para guardar). Oito senhas erradas seguidas param os pedidos com senha daquele usuário por 15 minutos.

**Desconto.** Na tela de pagamento (do atendimento e da saída), o operador vê **Desconto · o gestor autoriza**: escreve o valor (em R$ ou %) e o motivo e toca em **Pedir ao gestor**, ou o gestor digita a senha em **Liberar com a senha**. Enquanto espera, o total continua cheio. Liberado, a tela que estava aberta muda sozinha: "Desconto de R$ 10 liberado por CAMILA", e o total cai. O desconto liberado vale **até o valor liberado, para aquele cliente (ou os irmãos), por 30 minutos e uma vez** (a saída em conjunto reparte entre os irmãos). A linha do dia diz quem deu e quem autorizou, e o desconto fica no nome de quem autorizou. Para o gestor nada muda: ele dá o desconto direto.

**Cancelar uma venda.** No histórico do cliente, o operador tem **Pedir o cancelamento** (com o motivo). Quem estorna recebe o pedido e, ao **Liberar o cancelamento**, a venda é cancelada na hora, no nome dele, com o motivo de quem pediu; os dois são avisados do que devolver ao cliente. Com a senha de quem estorna, a venda é cancelada ali mesmo. Vale o mesmo que a seção 6z (vendas da equipe dos últimos 7 dias, horas não usadas).

**Nota fiscal (NF).** No histórico do cliente, cada compra com valor tem o **NF**. A folha traz em nome de quem a nota sai (o responsável e o CPF do cadastro; dá para trocar por outro nome, um CNPJ, e pôr um e-mail). **Só o gestor autoriza**: com a senha ali, ou pela tela dele (**Pedir ao gestor**); logado, ele autoriza com um toque. Autorizada, a folha mostra os **dados para emitir** (com **Copiar os dados**) e o campo **Número da nota emitida**: quem emitir marca o número, e a compra passa a mostrar "NF nº 123". O gestor corrige o número ou desfaz a marcação. **O sistema guarda o pedido, a autorização e o número; ele não emite a nota** (a emissão continua sendo feita no emissor da loja ou da prefeitura). Se uma venda com nota emitida for cancelada, a linha do dia avisa: "TEM NOTA FISCAL EMITIDA (Nº 123): CANCELAR A NOTA TAMBÉM". A recreação avulsa que a visita soma sozinha ainda não tem o NF.

**Conferência.** Em **Hoje na recepção → Autorizações**: os pedidos que esperam, as **notas fiscais a emitir** e os últimos pedidos, cada um com quem pediu, quem liberou e **como** (toque ou senha). Gestor e supervisor veem todos; o operador, os dele.

No servidor: tabela `pedidos` (banco **30**), com o tipo (`desconto`, `cancelar_venda`, `nf`), o estado (`pendente`, `liberado`, `usado`, `negado`, `cancelado`), quem pediu, quem decidiu, quando e como. Ações `pedido_criar` (com `senha`, vale na hora), `pedido_decidir`, `pedido_cancelar`, `nf_emitida` e `pedidos_lista`. O desconto de quem não é gestor vai com `autorizacao` (o pedido liberado) e o servidor confere tudo de novo. O `pulso` leva os pedidos de cada tela (`ped`), e a tela continua perguntando por eles mesmo com uma folha aberta. Uma venda apagada (cancelada, desfeita) solta os pedidos dela por um gatilho: o número de uma venda apagada pode voltar numa venda nova, e ela não herda nada.

## 6zc. A lista da tela inicial (1.24)

- **Sem o "saiu às".** O carrinho (de bebê) não mostra mais "saiu às 16:47" ao lado do relógio: a hora em que saiu já está na coluna **Entrou**. O carrinho que saiu em outro dia diz **de outro dia** (o relógio mostra a data). O fusquinha continua com "até agora R$ 30", e a recreação com "até 18:35" ou "passou 3 min".
- **Colunas redistribuídas.** A linha pequena (até quando, passou, até agora) fica **embaixo do relógio**, na coluna Tempo; o espaço que ela ocupava foi para **Serviço** e **Unidade**, que não cortam mais o RECREAÇÃO com o AVULSA/PACOTE nem o nome da unidade. Sem nada embaixo, o relógio fica no meio da linha.
- **Tela mais estreita** (ou com o histórico aberto ao lado): as colunas ficam alinhadas de uma linha para a outra; com menos espaço ainda, a coluna **Unidade** sai (a unidade deste aparelho está no alto da tela). Quando a lista mistura unidades, a criança que está na **outra** unidade mostra o nome dela na própria linha ("HELENA · MORUMBI"), inteiro; as da mesma unidade não repetem. No celular, nessa linha a unidade fica no lugar do serviço.

## 6zd. A conta do responsável, o nome de quem cancela, o painel da gestora e os finalizados do dia (1.25)

**A conta do responsável.** Quando o mesmo responsável tem mais de um serviço aberto (as crianças no espaço e o que saiu da loja: o carrinho de bebê, o fusquinha), ele paga tudo **numa conta só**. Tocar em **Saída** de qualquer criança dele, ou em **Devolveu** de qualquer carrinho dele, abre a soma de tudo ("Pagamento da saída e da devolução"), cada item numa linha, com o total e uma forma de pagamento. Cada linha tem o **Tirar**: o item tirado fica em "Fora desta conta" (com o **+** para pôr de volta) e é cobrado à parte, depois; a conta nunca fica vazia. O botão diz o que vai acontecer: "Recebi R$ 110 no Pix · saída de SOFIA · devolver CARRINHO FUSQUINHA". Um cupom só (com a saída e a devolução) e um **Desfazer** só (para quem estorna).

- O carrinho entra com o que ele tem a pagar se voltar agora: o tempo do fusquinha (períodos × valor × quantos), o tempo a mais do que foi vendido por tempo, e o que ficou para pagar na devolução. O carrinho que ficou para pagar **na saída** da criança dona dele já está na conta dela: ele aparece como "cobrado na saída de …" e **não é cobrado duas vezes**. Se a criança for tirada da conta, o carrinho passa a cobrar o que é dele.
- O fusquinha que saiu com mais de um carrinho e voltou **só em parte**, ou que **não foi usado** (cancelar no prazo), tem o link "**abrir só este**", que abre a folha da devolução dele, como antes.
- O desconto do gestor vale sobre as saídas (a devolução continua sem desconto). O carrinho que sai em **Adicionar serviços**, na própria saída, fica fora da conta (o cliente leva).
- No servidor, primeiro as saídas (cada criança com a parte dela do pagamento), depois as devoluções (cada carrinho com a dele). Se a conta mudou com a folha aberta e algo não foi feito, a tela diz o que foi feito e o que faltou.

**O nome de quem cancela.** O aparelho da recepção fica no usuário do operador, e quem está no balcão muda ao longo do dia: por isso **todo cancelamento pede o nome da atendente** (obrigatório): cancelar a entrada, cancelar a saída do carrinho, cancelar uma venda (ou pedir o cancelamento), o **"não vai fazer agora"** de "Falta finalizar" e o **Desfazer** que fica registrado (o da entrada e o da saída do fusquinha, de quem não estorna). Os nomes já usados no aparelho aparecem embaixo do campo, para escolher com um toque. O gestor não escreve: é ele mesmo. O nome vai no cancelamento e na linha do dia ("por MARIA (login João)"). O cancelamento de uma venda pedido pela atendente e liberado pela gestora fica "CAMILA, a pedido de MARIA (login João)". Um aparelho que ainda estiver com a tela antiga aberta (de antes da 1.25) cancela no nome do login; recarregando a página, passa a pedir o nome.

- **"Não vai fazer agora"** (o cliente desistiu do atendimento aberto, ou do cadastro pela metade) agora fica registrado como **atendimento cancelado**, com o que estava escolhido e o motivo (se quiser: "O cliente desistiu", "Volta outro dia"…). O Desfazer tira o registro.

**O aviso da gestora.** Cada cancelamento feito pela equipe **chega na tela da gestora, na hora** (em poucos segundos, mesmo com uma folha aberta), com o nome da atendente, o que foi cancelado, o cliente, o motivo e a unidade. Fora do painel, ele aparece no **cartão** dos pedidos (com o bipe); no painel, na parte "Para aprovar". **Visto** tira o aviso (e marca o cancelamento como conferido na lista de Cancelamentos). Os que já estavam lá quando a tela abriu ficam no painel e no sininho, sem pular no cartão. A tela precisa estar aberta com a gestora logada.

**O painel da gestora.** Quem é **gestor** abre o sistema no **Painel** (a primeira aba), numa tela só:
- **Para aprovar:** os pedidos de autorização (desconto, cancelamento de venda, nota fiscal), com **Liberar** e **Negar**, e os cancelamentos que ela ainda não viu, com **Visto**; e os atalhos para Autorizações e Cancelamentos. O número na aba do Painel diz quantos esperam.
- **Hoje em cada unidade** (desde a meia-noite): quantas **crianças estão no espaço agora** (quantas passaram do tempo, quantos carrinhos estão fora), o **faturado hoje** (o que foi vendido, já com o desconto, e quantas vendas), o **recebido hoje** por forma (Pix, dinheiro, crédito, débito), os descontos e os cancelamentos. Com mais de uma unidade, um total das duas no alto. A unidade é a da venda (o aparelho que vendeu; a recreação avulsa fica com a unidade da entrada); o que não tem unidade (o iDFace, o que é de antes da 1.06) aparece à parte.
- **Lista do espaço** e **Hoje na recepção**, para seguir.

A lista continua na aba **Espaço**. Num aparelho em que a gestora prefere abrir na lista, em **Ajustes → Aparência → Ao abrir, neste aparelho: Lista do espaço**. Ao recarregar a página numa aba (o endereço termina em #horas, por exemplo), a tela continua nela. O operador e o supervisor não têm o painel.

**Finalizados do dia.** No filtro da lista (ao lado de RECREAÇÃO, CARRINHO FUSQUINHA, CARRINHO DE BEBÊ), o botão **Finalizados do dia** mostra todo mundo que saiu hoje, do mais novo para o mais velho: a hora em que entrou e saiu, quanto ficou, o que a visita vendeu e o valor (com o que ainda falta receber, se houver); e o que **voltou para a loja hoje** (o carrinho, o fusquinha), com a hora em que saiu e voltou e o valor. Tocar no nome abre a ficha do cliente (o histórico, os cupons). Quem ainda está no prazo de reabrir tem o **Reabrir** ali também. O "Saíram há pouco" continua.

No servidor: banco **31**, com o nome da atendente e a unidade em `cancelamentos` (colunas `atendente` e `unidade_id`) e o tipo novo `atendimento` (o "não vai fazer agora"), e os índices das contas do dia. As ações de cancelar recebem `atendente` (obrigatório para quem não é gestor): `cancelar_entrada`, `desfazer_entrada` e `desfazer_venda` (quando ficam registrados), `devolver` com `cancelar`, `venda_cancelar`, `pedido_criar` (cancelar venda: o nome vai no pedido) e `pendente_tirar` (que agora registra o atendimento cancelado; `voltar` com `cancelamento` tira). `dados` leva `avisos` (só para o gestor), `painel` (só para o gestor) e `finalizados`; o `pulso` leva `av` (os avisos), como leva os pedidos. Os itens a receber de cada criança (`pendi`) levam o número da venda (`id`).

## 6ze. O Desfazer só na conta do gestor (1.26)

O botão **Desfazer** (o que aparece embaixo por alguns segundos depois de cada ação) agora é **só do gestor**. O operador e o supervisor não veem o Desfazer em nada: a entrada, a saída, a devolução do carrinho, a venda, o recebimento, o voucher, a troca de sapateira, o "não vai fazer agora" e o "Desfazer esta marcação" do cupom fiscal. Para eles, a ação é feita e a tela mostra o resultado, sem o botão embaixo (os avisos de erro e os botões como **Ver o histórico** continuam).

Quem não é gestor e errou: a entrada errada ainda se cancela nos primeiros minutos, pela ficha, com o motivo e o nome da atendente (a gestora recebe o aviso), enquanto **Cancelar a entrada sem cobrar** não estiver em "Não cancela". A saída dada por engano volta pelo **Reabrir**, no prazo (seção 6m: sem o iDFace, qualquer pessoa da equipe reabre). A venda com valor sai pelo pedido de cancelamento (a gestora libera com um toque). O pagamento recebido por engano, a gestora cancela no histórico do cliente, com o motivo.

O Desfazer do gestor vale para o que ele mesmo fez, no aparelho dele e nos segundos seguintes: não alcança o que foi feito no aparelho do operador. A devolução marcada no carrinho errado não tem como voltar para a lista (nem pela gestora): confira o carrinho antes de tocar em **Devolveu**.

No servidor, as ações de desfazer (`desfazer_entrada`, `desfazer_saida`, `desfazer_venda`, `devolver` e `receber` com `voltar`, `pendente_tirar` com `voltar` e `cupom_voltar`) recusam quem não é gestor ("Só o gestor desfaz"), inclusive quando o pedido vem de uma tela antiga que ficou aberta num aparelho. A regra aceita `desfazer: "todos"` (o jeito da 1.25), que não aparece em Ajustes e nenhuma ação grava: existe para os testes dos roteiros antigos (tabela `config`, chave `regra`).

## 6zf. O comprovante mais bonito (1.27)

Pedido do dono: o comprovante não precisa só economizar papel; tem de ser bonito, com o castelo no meio e espaço entre as coisas. O que mudou foi **só o desenho**: o texto de cada via, a ordem das linhas e o que vai na via da loja e na do cliente continuam como na seção 6s.

- **O alto centralizado:** o castelo no meio, grande (22 mm), com o **nome da loja** embaixo, em letras espaçadas, a **unidade** e o telefone.
- **Respiro entre as partes:** a faixa da via (VIA DA LOJA / VIA DO CLIENTE, com a data), o responsável (o nome em destaque), cada criança, a tabela do pagamento, o total, quem atendeu, a assinatura e o aviso ficam separados por espaço e por um tracejado fino.
- **O total em destaque** (letra maior, com um traço cheio em cima), como num comprovante de pagamento.
- **A assinatura com mais lugar para a caneta** (10 mm em branco, linha cheia), com o nome e o CPF do responsável centralizados embaixo.
- **O pé centralizado** (quem atendeu, o número da venda, o aviso), e a via do cliente termina com um traço curto no meio.

**Quanto papel:** uma via comum passa de uns 8,5 cm para uns 12,5 cm (a entrada: de 84 para 121 mm na via da loja e de 58 para 96 mm na do cliente; a saída: de 86 para 128 mm e de 64 para 107 mm; o comprovante do pacote: de 66 para 104 mm). O relatório do cliente no cupom ganhou só o alto novo e um pouco de espaço (uns 5 cm a mais num relatório de 9 movimentos).

Vale para todos os comprovantes (entrada, saída, conta do responsável, venda e pacote, devolução do carrinho, festa, relatório do cliente e o cupom de teste) e também para os **cupons guardados antes** da 1.27: na reimpressão eles saem com o desenho novo. Na tela, a folha do cupom (o papel amarelinho) mostra o mesmo desenho. Nada muda em Ajustes → Cupom impresso nem na impressão direta.

## 6zg. As telas da gestora: Aprovações, o painel e a unidade (1.27)

**Aprovações.** O gestor ganhou uma aba só para responder: **Aprovar** (no computador, na barra da esquerda; no celular, na barra de baixo), com o número do que está esperando. Nela aparece só o que espera a resposta dele, em cartões grandes: os **pedidos** (desconto, cancelamento de venda, nota fiscal), com **Liberar** e **Negar**, e os **cancelamentos da equipe** que ele ainda não viu, com **Visto**. Um toque resolve; quando não há nada, a tela diz "Tudo em dia". As Aprovações são sempre de **todas as unidades** (cada cartão diz de qual é): nenhum pedido fica escondido. O cartão que pula no canto da tela continua nas outras abas, e as regras de antes não mudaram (quem pede, quem decide, a senha do gestor no aparelho de quem pediu).

**No celular.** Pelo telefone, o gestor entra e, **havendo pedido esperando, já cai nas Aprovações**; sem nada esperando, abre no Painel. Em **Ajustes → Aparência → Ao abrir, neste aparelho** dá para fixar: **Painel**, **Aprovações** (abre sempre nelas) ou **Lista do espaço**. No celular, o "Para aprovar" do painel vira um botão só (**Abrir Aprovações**), para o painel não ficar comprido.

**O painel.** A aba **Painel** virou o resumo do dia da operação (desde a meia-noite):

- os números: **no espaço agora** (e quantos passaram do tempo), **entradas de hoje** (e quantos já saíram), **carrinhos fora da loja**, **faturado hoje** (e quantas vendas), **caixa do dia** (o recebido) e **descontos** (com os cancelamentos do dia);
- **Entradas por hora**: um gráfico de colunas, com a hora de agora marcada e o pico do dia; passando o mouse (ou tocando) numa coluna aparece o número; "Ver em tabela" mostra os mesmos números;
- **Caixa do dia**: o recebido por forma de pagamento (Pix, dinheiro, crédito, débito), em barras;
- **Faturado por serviço**: o que foi vendido hoje, em barras: a recreação e cada carrinho pelo nome; os **pacotes de horas**, os **produtos** da loja e as **festas**, cada um num grupo só (o pacote é a venda de horas sem nome de serviço ou com o nome começando por PACOTE; cada venda fica com o nome que o serviço tinha na hora dela);
- **Últimas entradas e saídas** (o toque abre o histórico do cliente) e **Últimos cancelamentos** (quem cancelou, o quê e o motivo; o toque abre a lista de conferência);
- no alto, **Para aprovar**, com os pedidos ali mesmo (no computador) e o atalho **Abrir Aprovações**.

**A unidade.** Com mais de uma unidade, o painel tem no alto um seletor grande: **ANÁLIA FRANCO | MORUMBI | TODAS** (cada botão já diz quantas crianças estão lá). Tocar em uma troca **a tela inteira**: todos os números, os gráficos e as listas passam a ser daquela unidade. Em **TODAS** os números são a soma, e aparece a tabela **Cada unidade hoje**, para comparar (tocar no nome leva para a unidade). O seletor é só o que o painel **mostra** e fica guardado no aparelho (começa na unidade dele); ele **não muda a unidade em que o aparelho registra** as entradas e as vendas, que continua no botão ao lado do título da lista. O que não tem unidade (o iDFace, o que é de antes da 1.06) entra em TODAS e, quando existe no dia, ganha o botão **SEM UNIDADE**.

No servidor: `dados.painel.unidades[]` ganhou `servicos` (`[{ n, q, v }]`: o nome, quantas vendas com valor e o total de hoje, do maior para o menor). O resto do painel sai do que a tela já recebia (quem está no espaço, os finalizados do dia, os cancelamentos). Sem mudança no banco. Neste aparelho: `ps-painel-uni` (a unidade do painel; 0 = todas) e `ps-inicio-gestor` (`painel`, `aprovar` ou `horas`).

## 6zh. O menu lateral aberto (1.28)

Pedido do dono: um menu parecido com o do sistema antigo, que a equipe conhece. Das três maquetes ele escolheu o **formato 1: o menu lateral aberto**, com tudo escrito, em grupos, e os filtros da lista (que eram a faixa horizontal) como itens de um grupo.

**Onde aparece.** No computador com a janela larga, de **1280 px para cima** (o computador do balcão). No lugar do trilho de ícones fica o menu aberto, com:

- no alto, a **marca** (tocar leva para a lista de quem está no espaço) e o **cartão de quem está usando**: Usuário, Unidade (a do aparelho) e Perfil. Tocar no cartão abre a conta (trocar de usuário, sair), como o selo de antes;
- **Clientes**: *Consultar cliente* (abre o Banco de horas com todos os clientes e o cursor já na busca: nome, telefone, CPF ou nº do cadastro), ***+ Cadastrar cliente*** (o botão de mais de sempre, agora escrito) e *Banco de horas*;
- **Comandas abertas**: os **filtros da lista**, com o número de cada um: *Todas*, a recreação, cada carrinho, *Saíram há pouco* e *Finalizados do dia* (os dois últimos aparecem quando há alguém, como antes). Tocar em um leva para a lista já filtrada, de qualquer tela. São os mesmos botões de antes (as mesmas ações e os mesmos números): só mudaram de lugar, e por isso a faixa de filtros **não aparece mais no meio** quando o menu está aberto;
- **Vender**: *Vender horas* (os pacotes: escolhe o pacote e depois o cliente) e *Festa*;
- **Agenda**.

O que cada um vê a mais continua como nas versões anteriores: o **gestor** tem o grupo **Gestão** (*Painel* e *Aprovações*, com o número do que espera a resposta) e **Ajustes**; a **supervisora** tem **Ajustes**; o **operador** não tem o Painel nem as Aprovações. Com o WhatsApp ligado, ele aparece em Clientes.

**Os grupos abrem e fecham** tocando no nome (a setinha). O que a pessoa fechou fica guardado no aparelho (`ps-menu-fechados`), e só isso. Com o grupo Gestão fechado, o número das aprovações aparece no nome do grupo.

**Onde nada muda.** Abaixo de 1280 px fica tudo como estava: o **trilho de ícones** no tablet e nas janelas menores, e a **barra de baixo** com a faixa de filtros horizontal no celular (a gestora no celular continua com as Aprovações e o Painel da 1.27). A unidade continua sendo trocada no botão ao lado do título da lista (e em Ajustes).

**Acertos da revisão.** Os números de Comandas abertas acompanham os outros aparelhos mesmo com o cursor na busca do Banco de horas, e fora da lista não seguem a busca que ficou escrita nela (tocar num item abre a lista sem a busca). Com o grupo fechado e a lista filtrada, o item escolhido continua à vista debaixo do nome do grupo. De 1280 a 1365 px, quando ninguém no espaço é de outra unidade, a coluna Unidade sai (ela já está no cartão do menu), para os nomes caberem; havendo alguém de outra unidade no espaço, a coluna continua, mesmo que a busca ou o filtro deixe à vista só uma parte da lista. Com o cursor na busca do Banco de horas, a novidade que vem de outro aparelho troca só o menu e as linhas: o campo de busca não é refeito (o que está selecionado, o acento que está sendo digitado e a rolagem da página ficam como estão), e o resto da tela se acerta quando o cursor sai da busca.

**Detalhes.** Com o **histórico do cliente** aberto ao lado, o menu só fica aberto de 1560 px para cima; antes disso ele encolhe para o trilho enquanto o histórico está aberto, para a lista não ficar espremida. A coluna da direita (as atividades da semana) aparece, com o menu aberto, a partir de 1620 px; até lá a semana fica na linha do pé da lista. Em tela baixa (notebook de 768 px de altura) o menu fica mais junto, e rola se ainda assim não couber.

## 6zi. A festa marcada: o calendário das unidades, o tema, a entrada na festa e o relatório (1.29)

Pedido da dona: marcar a data da festa num calendário que mostre as festas das duas unidades; pôr o tema da festa (para não ter, sem saber, Harry Potter no Morumbi e no Anália no mesmo dia, com material para comprar em dobro); na entrada, identificar quem é o aniversariante (não paga) e quem é convidado; avisar quando passar do combinado, para cobrar o adicional (o upgrade só antes do dia da festa); e um relatório com as crianças que vieram e o contato, para mandar ao pai quando ele pedir.

**A venda da festa.** O botão Festa continua o mesmo, agora com três escolhas no alto: **Festa nova**, **Upgrade** e **Adicional**.
- Na **festa nova**, a **data é obrigatória** e vem antes da tabela de valores. O botão **Calendário** mostra as festas já marcadas das unidades, cada uma com a cor da unidade e o tema. No computador (e no tablet deitado) o calendário **abre sozinho ao lado da folha**; no celular abre dentro da folha. Um toque no dia marca a festa; dia que já passou não se escolhe; sábado e domingo viram festa de final de semana.
- Depois da tabela: a **unidade** da festa (vem a do aparelho), o **aniversariante** (quando o cliente tem mais de uma criança), o **tema** (com os temas já usados para escolher) e o **horário** da festa de semana (a de final de semana é das 10h30 às 13h30). O horário aceita 15:30, 9:30 ou só os números (1530, 930).
- **Tema repetido:** com o dia e o tema escritos, se já houver outra festa com o mesmo tema nesse dia (em qualquer unidade), a folha avisa na hora, com a unidade e a festa. No calendário, o dia com tema repetido fica com um **!** vermelho.
- O comprovante da festa sai com o tema, o aniversariante e a unidade.
- O **Upgrade** parte da festa marcada do cliente e só existe **antes do dia da festa**. No dia (ou depois), ele fica travado e manda para o Adicional.
- O **Adicional** vai para a festa marcada do cliente e soma no combinado (crianças da festa + adicional). Depois do dia da festa (até 30 dias), ele continua indo para ela.
- Quando a família tem **mais de uma festa** marcada, o Upgrade e o Adicional mostram as festas para escolher (vem marcada a da criança escolhida).
- **Trocar o cliente** leva a festa escolhida (o valor, a data, o tema), mas não o aniversariante: ele passa a ser a criança do novo cliente.

**A tela Festas.** No menu (o item **Festas**, e o botão **Festas** na Agenda): o calendário do mês com as festas das unidades (a sigla da unidade e o tema em cada dia, o **!** do tema repetido), as festas do dia escolhido e as próximas festas. Cada festa abre a folha dela.

**O dia da festa.**
- Na lista do espaço aparece a faixa **Festa hoje** (a da unidade do aparelho): o tema, o aniversariante, quantos convidados vieram e o combinado.
- A criança entra pela festa no **atendimento** (depois do cadastro, ou pela busca): em cima aparece **Entrar na festa · convidado**; para a criança da festa, **Entrar na festa · aniversariante**. A faixa Festa hoje tem também **Dar entrada na festa**, que abre a busca do cliente. Com o iDFace ligado, toda a equipe dá a entrada na festa pela tela (o aparelho não sabe que a criança veio para a festa).
- **Fora do horário da festa** (de 1h30 antes de começar até 1h depois de acabar), a festa aparece no atendimento sem o destaque, com **Entrar mesmo assim**.
- **Quem já entrou hoje como recreação** (pelo rosto no iDFace, ou por engano) aparece com **Passar para a festa**: a visita passa a ser da festa e as cobranças ainda não pagas dessa visita saem. Cancelar a entrada na festa (ou desfazer) tira a criança da festa; reabrir a visita da festa volta para a festa.
- Quem entra pela festa **não paga e não gasta horas**: na lista aparece **FESTA** com **CONVIDADO** ou **ANIVERSARIANTE**, e a saída sai **sem cobrança** (o que a criança comprar na visita continua sendo cobrado). Quem sai e volta no mesmo dia não conta de novo. O aniversariante não conta no combinado.
- **Passou do combinado:** quando o convidado que entra passa do combinado, a recepção vê na hora "Passou do combinado: 21ª criança numa festa de 20. Cobre o adicional…", com o botão **Cobrar o adicional**. A gestora vê a festa em **Aprovações** (e no Painel), em "Festas com criança a mais", com **Cobrar o adicional** (abre a venda já no Adicional, com quantas crianças passaram), **Ver a festa** e **Não cobrar**. Depois do adicional pago, o aviso some.

**A folha da festa e o relatório.** Tocando na festa (na faixa, na tela Festas ou nas Aprovações): o combinado, quantos convidados vieram, quem está no espaço, o adicional a cobrar e **Quem veio**, com cada criança, a idade, o responsável e o telefone, na ordem em que entraram (o aniversariante primeiro). Quem passou do combinado é marcado pela conta de agora: com o adicional pago, ninguém fica marcado. Para mandar ao responsável do aniversariante: **Copiar a lista** (texto pronto para colar no WhatsApp), **Planilha** (abre no Excel) ou **Imprimir** (no papel do cupom). A lista tem o telefone de outras famílias: é só para o responsável do aniversariante. Na mesma folha dá para **mudar o tema, o horário, o dia ou a unidade** (o dia só antes de a festa começar, e só para o mesmo tipo de festa); fica anotado em Hoje na recepção, com quem mudou.

**As festas de antes.** Ao atualizar, as festas já vendidas com a data escrita (de hoje em diante) entram sozinhas no calendário, sem tema: é só abrir a festa e pôr o tema. O adicional vendido junto com a festa, e o upgrade com a data dela, ficam ligados à festa (contam no combinado).

## 6zj. O caixa do dia e o cupom só com a via da loja (1.30)

Pedido da dona: um caixa para as meninas do atendimento, no **Finalizados do dia**, com o ícone de caixa: o que foi pago no dia, as formas de pagamento, tudo destrinchado, e os carrinhos à parte (não entram no faturamento da recreação). E no cupom: identificar a via de entrada e a via de saída, o cliente assina as duas, a via da saída sem o saldo de horas do cliente (só o tempo descontado de cada criança), e sem a via do cliente.

**O caixa do dia.** O item **Finalizados do dia** (no menu, em Comandas abertas, e na faixa de filtros da lista) agora tem o ícone de caixa e fica sempre à vista. Tocando nele, a lista abre com o **Caixa do dia** em cima e, embaixo, quem saiu hoje (como antes). O caixa é o que foi **recebido hoje**, desde a meia-noite, na unidade deste aparelho:
- o total recebido e quanto entrou em **Pix, dinheiro, crédito e débito**;
- o que foi pago, separado: **Recreação avulsa** (o tempo de quem não usa pacote), **Pacotes de horas**, **Festas** (festa, upgrade e adicional), e, quando houver, **Produtos da loja** e **Outros** — cada um com o total, as formas e quantas vendas;
- **Total sem os carrinhos**;
- **Carrinhos**, à parte (o fusquinha e o carrinho de bebê, cada um com o seu valor);
- **Total do dia**.
O botão **Imprimir** (no celular, só o ícone) tira o caixa no papel do cupom (para o fechamento). A venda antiga de carrinho (de antes da 1.20) também conta nos carrinhos. A gestora escolhe a unidade (ou todas) no próprio caixa.

**O cupom.** Sai **só a via da loja** (a via do cliente saiu, e a opção de imprimi-la também). Cada cupom diz qual é: **VIA DE ENTRADA**, **VIA DE SAÍDA**, **VIA DE DEVOLUÇÃO** (o carrinho que voltou), **VIA DE SAÍDA DO CARRINHO**, **VIA DA FESTA** ou **VIA DE PAGAMENTO** (venda sem entrada). A via de entrada e a via de saída têm sempre a linha para o responsável **assinar**. Na via de saída, cada criança mostra só o tempo: **Tempo descontado** (quando o tempo saiu todo das horas do cliente) ou **Tempo contado** (quando a saída cobrou tempo: recreação avulsa, além do pacote, ou pago avulso); o saldo de horas do cliente não sai mais. Na festa, "Festa · sem desconto de horas". Os cupons guardados antes, ao reimprimir, saem só com a via da loja.

## 6zk. O caixa conferido (1.31)

Pedido da dona: conferir todas as contas, somas e porcentagens do caixa ("é dinheiro: tenha certeza que está tudo certo").

**Como foi conferido.** Um livro-caixa feito à parte, operação por operação (pacote, recreação na entrada e acertada na saída, desconto em %, criança PCD, festa, adicional, upgrade, produto, carrinho de bebê, fusquinha na devolução, venda cancelada, Desfazer, as duas unidades), comparado com o caixa e com o painel da gestora depois de cada passo; e mais três sorteios de 40 operações cada, com pagamentos divididos em até três formas e centavos quebrados. Em todos: o total é a soma das formas e a soma dos tipos; "sem os carrinhos" é o total menos os carrinhos; o painel mostra o mesmo número do caixa.

**O que mudou.**
- **A venda paga em outro dia e cancelada hoje** (o dinheiro volta ao cliente hoje): sai do caixa de hoje, na linha **Devolvido hoje**, pela forma em que tinha entrado. Antes ela sumia do caixa do dia em que foi paga e o caixa de hoje ficava com o dinheiro a mais. A venda paga e cancelada no mesmo dia continua simplesmente saindo do caixa.
- **O dinheiro conta na unidade em que entrou** (o aparelho que recebeu). Antes contava na unidade da venda: a recreação avulsa de quem entrou pelo rosto (o iDFace não diz a unidade) ficaria fora do caixa da unidade.
- **As parcelas da festa no crédito** com a conta exata: quando não divide em centavos iguais, a diferença vai na 1ª parcela ("4x: 1x de R$ 877,29 + 3x de R$ 877,27"). Antes, "4x de R$ 877,28" somava R$ 3.509,12 para R$ 3.509,10.
- **As porcentagens do painel** ("x% do recebido", "x% do faturado") somam sempre 100%.
- **A saída pelo rosto (iDFace)** não passa pelo pagamento: o que a visita cobrou e ficou sem pagar continua **a receber** na ficha (Receber). Antes não havia onde receber.
- **O Desfazer de um recebimento** tira só os pagamentos daquela operação (antes podia levar junto um pagamento que outro aparelho tinha acabado de receber da mesma criança).
- **O pacote com "FESTA" no nome** (ex.: "FESTA DO PIJAMA") conta nos pacotes, no caixa e no painel.
- **O preço da criança PCD** é calculado em centavos inteiros, igual na tela e no servidor (com preço de centavos quebrados, a venda podia ser recusada por 1 centavo).
- **"1.500" digitado num valor** é mil e quinhentos (antes virava R$ 1,50).

Uma segunda leitura do código, independente, conferiu também: a divisão do desconto entre as vendas (fecha sempre os centavos e nunca passa do que cada venda deve), o desconto em % (vale o valor em reais mostrado na tela), o PCD de 50%, os valores da festa (upgrade = a diferença da tabela, adicional = crianças × valor), os totais dos cupons e o recebido por forma.

## 6zl. Os pedidos de autorização como notificação no celular (1.32)

Pedido da dona: os pedidos que esperam a aprovação do gestor subirem como notificação no celular, com uma caixinha para ele só ativar.

**Ligar (uma vez em cada aparelho).** Em **Aprovações**, a caixinha **Receber os pedidos como notificação** tem o botão **Ativar avisos neste celular**. Um toque: o navegador pergunta se o Play Space pode mandar notificações; toque em **Permitir**. Pronto: a caixinha vira "Avisos ligados neste aparelho", com **Testar** (manda um aviso de teste na hora) e **Desligar**.

**Como funciona.** A cada pedido novo (desconto, cancelar uma venda, nota fiscal), o servidor manda o aviso para o celular de quem decide aquele pedido (o gestor; o cancelamento de venda também para quem estorna), menos para quem pediu. O aviso diz o pedido, quem pediu e a unidade ("Pedido de desconto · JOÃO · ANÁLIA FRANCO: …"). Chega mesmo com o Play Space fechado; tocar abre as Aprovações. A tela de quem pediu não espera o aviso sair.

**Cada celular.**
- **Android (Chrome)** e **computador (Chrome, Edge, Firefox)**: liga direto, pelo navegador ou pelo app instalado.
- **iPhone**: só com o Play Space na **Tela de Início** (Safari → Compartilhar → "Adicionar à Tela de Início"), aberto pelo ícone, com iOS 16.4 ou mais novo. Fora da Tela de Início, a caixinha explica esse passo.
- Se a permissão foi negada, a caixinha mostra como liberar (o cadeado ao lado do endereço, ou Ajustes do celular → Notificações) e o botão **Já liberei**.

**Por dentro.** É o aviso padrão dos navegadores (Web Push): a chave da loja é criada sozinha no servidor na primeira vez e fica guardada nele; cada aviso vai cifrado só para aquele aparelho. O servidor só manda avisos para os serviços dos navegadores (Google, Apple, Mozilla, Microsoft). O aparelho que o serviço diz que não existe mais sai da lista sozinho. O arquivo `sw.js` (na pasta do Play Space) é o que recebe o aviso no aparelho; ele não guarda nada e não mexe no carregamento da tela.

## 6zm. Alterar valor, com a aprovação da supervisora (1.33)

Pedido da dona: além do desconto, um campo para **alterar o valor** de um pacote ou de um produto (por exemplo, vender um brinquedo junto com o pacote, sem o brinquedo estar cadastrado), que a supervisora aprova.

**Na tela de pagamento do atendimento**, embaixo do Desconto, o bloco **Alterar valor** (toca e abre):
1. escolha o pacote ou o produto (com um item só, ele já vem escolhido);
2. o campo do valor já vem com o valor de agora: escreva o valor novo, e o motivo (o que muda: "COM O BRINQUEDO …");
3. toque em **Pedir aprovação**. O pedido aparece para a supervisora e para o gestor (nas Aprovações, no cartão por cima da tela e como notificação no celular de quem ligou os avisos). A supervisora também pode digitar a senha ali mesmo (**Aprovar com a senha**).

Enquanto espera, a conta continua com o valor da tabela. Aprovado, o item passa a valer o valor novo na tabela do pagamento, no total, nas formas de pagamento e no cupom; a linha do item diz "Valor alterado · na tabela, R$ …". A aprovação vale por 30 minutos. **Tirar** volta ao valor da tabela; **Cancelar o pedido** desiste. A supervisora e o gestor alteram direto (o botão é **Alterar o valor**).

Fica registrado: a linha do dia "Valor alterado · PACOTE …: R$ 225 → R$ 260 · Motivo: … · por … · aprovado por …", o pedido nas Autorizações (quem pediu, quem aprovou e como) e a venda com o valor novo (o caixa do dia soma o valor novo). O servidor confere de novo: o pedido aprovado é de quem está vendendo, do mesmo cliente, do mesmo item e do mesmo valor de tabela.

**A supervisora tem a aba Aprovações** (com o aviso no celular, seção 6zl) para responder aos pedidos de alterar valor. O desconto continua sendo só do gestor.

**No cupom**, discreta, embaixo do total, a resposta do que foi pedido naquela conta (só quando alguém pediu): "Desconto: aprovado por …", "Desconto: não aprovado" ou "Desconto: pendente de aprovação" (a conta foi fechada antes da resposta, com o valor sem desconto). O mesmo para a alteração de valor.

## 6zn. O menu simples de volta (1.34)

Pedido do dono: o menu aberto da 1.28 (grupos com tudo escrito, os filtros da lista dentro do menu, o cartão do usuário) ficou poluído, com muita informação. Volta o menu simples de antes: no computador, o trilho de ícones à esquerda (Painel, Aprovações, Espaço, Banco, Agenda, Ajustes), os filtros da lista em botões em cima dela (Todas, Recreação, Carrinho fusquinha, Carrinho de bebê, Saíram há pouco, Finalizados do dia) e as Atividades da semana na coluna da direita; no celular, a barra de baixo, como sempre. Nada mais muda: as telas, os filtros e os botões são os mesmos.

## 6zo. O voucher só na entrada (1.35)

Pedido do dono: o voucher é apresentado na entrada, obrigatoriamente; na saída ele nunca é dado.

- **Na saída** não aparece mais o "Tem voucher? Usar agora".
- **No atendimento**, o **Voucher** só aparece para quem está entrando (a criança fora do espaço). Marcado o voucher, a entrada vai junto: a caixa **Dar entrada agora** fica marcada e travada ("O voucher é dado na entrada").
- Para a criança que já está no espaço, o voucher não aparece (se ela já usou um nesta visita, continua a linha "Voucher · já usado nesta visita").
- O servidor confere de novo: voucher para quem já está no espaço é recusado ("O voucher só vale na entrada"), e voucher sem a entrada junto também ("marque Dar entrada agora").

## 6zp. Alterar valor: o pacote que não existe na tabela (1.36)

Pedido do dono: às vezes a equipe quer lançar um pacote que não existe (sem cadastrar um pacote novo). No bloco **Alterar valor** (embaixo do Desconto, na tela de pagamento), o pacote ganhou o campo **Horas do pacote**, ao lado do **Valor novo (R$)**: escolha o pacote mais perto, mude as horas e o valor, escreva o motivo e toque em **Pedir aprovação**. O gestor (ou a supervisora) autoriza, como no desconto (um toque nas Aprovações, ou a senha ali mesmo).

Aprovado, a venda sai como "PACOTE 4H" (as horas novas), com o valor novo; o saldo do cliente recebe as horas novas; a tabela do pagamento diz "Alterado · na tabela, 3h por R$ 225"; as horas desta compra e o cupom acompanham; a linha do dia fica "Valor alterado · PACOTE 03 HORAS 360 (3h): R$ 225 → 4h por R$ 300 · Motivo: … · por … · aprovado por …". Para o produto continua só o valor.

## 6zq. A cobrança sempre na saída; "Alterar pacote" (1.37)

Pedido do dono: tirar o "Paga agora" da entrada, porque fica confuso saber o que foi pago e o que não foi. Quando a criança entra (ou já está no espaço), a tela de pagamento do atendimento não oferece mais a forma de pagamento: tudo o que foi escolhido (pacote, produto, recreação) fica **a receber na saída**, e o botão é **Cobrar na saída · registrar e dar entrada**. O carrinho que sai da loja (sem a criança entrar) fica a receber na devolução. Na saída, a folha cobra tudo de uma vez, com o Desconto ali também.

Sem uma saída para receber (a compra de um pacote para guardar, sem entrar; só um produto; a festa), continua cobrando na hora.

O bloco embaixo do **Desconto** se chama **Alterar pacote** quando há um pacote na conta (as horas e o valor; o gestor libera, como no desconto; seção 6zp). Com só produto, continua **Alterar valor**.

## 6zr. A festa vendida em partes (1.38)

Pedido do dono: a festa vendida no dia 10 entra no caixa do dia 10; o upgrade dela, vendido no dia 15, entra no caixa do dia 15. Mas tudo tem de aparecer como uma venda só, com as datas, para saber por que a festa foi faturada em dias diferentes.

- **Cada pagamento entra no caixa do dia em que foi feito** (como já era): a festa no dia em que foi paga; o upgrade e o adicional, no dia em que foram pagos.
- **A folha da festa** (toque na festa, em Festas ou na faixa da festa de hoje) ganhou **A venda da festa**: a festa, o upgrade e o adicional, cada um com o dia e a hora em que foi vendido, quem vendeu, o que foi pago (em que dia e em que forma) e o que falta receber, e o **Total da festa**. Vendida em partes, em dias diferentes, a folha avisa: "cada parte entra no caixa do dia em que foi paga".
- **No caixa do dia**, embaixo de **Festas**, o que entrou hoje e de qual festa: "UPGRADE DE FESTA · festa de ALICE (20/11) · a festa foi vendida em 10/11". No caixa impresso também.

## 6zs. "Alterar pacote" também na saída (1.39)

Pedido do dono: como a cobrança agora é sempre na saída (1.37), o **Alterar pacote** tem de estar na tela de pagamento da saída, embaixo do **Desconto**. Antes ele só aparecia na tela de pagamento da entrada.

- Na **tela de pagamento da saída** (e na conta em conjunto do responsável), embaixo do Desconto: **Alterar pacote**. Ela escolhe o pacote ou o produto desta visita que ficou para pagar na saída, escreve **o que muda**, as **horas do pacote** e o **valor novo**, e toca em **Pedir aprovação**.
- A supervisora ou o gestor aprova com um toque (em Aprovações, com o aviso no celular), ou digita a senha ali mesmo (**Aprovar com a senha**). A supervisora e o gestor alteram direto (**Alterar o valor**).
- Aprovado, **a venda muda na hora**: o valor e, no pacote, as horas (o saldo do cliente acompanha). A conta da saída já mostra o valor novo, e o dia ganha a linha "Valor alterado na saída", com quem pediu e quem aprovou. No comprovante, discreto: "Valor alterado: aprovado por ...".
- Sem pacote ou produto na conta, o bloco explica e leva direto para **Adicionar serviços**: o pacote entra para pagar nesta saída e, depois, é só alterar ali.
- Não vale para a recreação, o carrinho, a festa, o voucher, nem para o que já foi pago (ou já teve desconto).

## 6zt. Sem internet, o Play Space continua (1.40)

Pedido do dono: se a internet cair, a recepção não pode parar. Com internet, tudo funciona como sempre (e a versão nova chega para todos); sem internet, o Play Space continua no computador e manda tudo sozinho quando a internet volta.

- **O ícone na tela do computador**: em **Ajustes → Cupom impresso**, no bloco **Imprimir direto**, toque em **Baixar o instalador (Windows)** e dê dois cliques no arquivo baixado: ele cria o ícone **Play Space** na área de trabalho, com a logo (o mesmo da impressão direta). Abra o Play Space por ele uma vez com internet: daí em diante ele abre mesmo sem internet.
- **Sem internet**, aparece em cima a faixa **Sem internet desde 15:20 · o Play Space continua funcionando**. A lista continua (quem está no espaço, o relógio, a conta de cada um), e continuam funcionando: **cadastro**, **entrada** (recreação, pacote, produto), **sapateira** e **saída com o pagamento** (inclusive a conta do responsável). Cada coisa feita fica guardada no computador (a faixa diz quantas: "3 guardados para enviar"). O cupom sai normalmente.
- **A internet voltou**: o que ficou guardado vai sozinho para o servidor, na ordem, com a hora em que foi feito (a entrada das 15:20 fica às 15:20, e a saída é cobrada pela hora em que a criança saiu). No dia, cada linha diz "feito sem internet". O que já tinha chegado não é feito duas vezes.
- **Esperam a internet** (avisa na hora): carrinho e fusquinha (saída e devolução), voucher, festa, pedidos de aprovação (desconto da atendente, alterar pacote), cancelar e desfazer. O desconto do gestor continua.
- Se o servidor não aceitar algo (outro aparelho já tinha feito, ou a conta mudou), a faixa mostra **Envios para conferir · Ver**: o que era, quando foi feito e o motivo. Confira com o cliente e toque em **Conferido**.
- O que fica guardado no computador é a lista da última vez e o que espera para ser enviado. Ao tocar em **Sair**, a lista guardada é apagada (com algo ainda esperando para ser enviado, o Play Space pede para esperar a internet voltar antes de sair).

## 6zu. Alterar pacote: horas, valor do pacote e valor do produto (1.41)

Pedido do dono: o **Alterar pacote** é para quando a loja quer um pacote de horas com o valor que ela define, igual ao desconto: o gestor aprova.

- Embaixo do **Desconto** (no pagamento da entrada e no da saída): **Alterar pacote**, com três campos: **Valor do pacote**, **Horas** e **Valor do produto** (o produto é opcional: sem produto, deixe vazio). Embaixo, o **Total**.
- Toque em **Pedir aprovação**: o gestor (ou a supervisora) aprova com um toque no celular, ou digita a senha ali mesmo (**Aprovar com a senha**). O gestor e a supervisora alteram direto (**Alterar o pacote**).
- É sempre um pacote: sem pacote na conta, o bloco pede para escolher um da lista (qualquer um); as horas e os valores são definidos ali.
- O gestor vê a conta: "PACOTE 03 HORAS 360 (3h, R$ 225) para 4h: pacote R$ 300 + produto R$ 60 = R$ 360". A linha do dia também.
- **No cupom sai um valor só**: o pacote com as horas novas e o total (R$ 360), sem separar o pacote e o produto.

## 6zv. Cortesia na saída (1.42)

Pedido do dono: um botão de **Cortesia** na tela de pagamento da saída, com o tempo, que deixa a saída sem cobrar nada, e que só vale dentro da regra dos 9 minutos.

- Na tela de pagamento da saída (de uma criança), embaixo da conta: **Cortesia · sai sem cobrar nada**, com quanto a criança ficou, até que horas vale e o tempo que falta (a mesma regra de **cancelar a entrada sem cobrar**, em Ajustes: 9 min de fábrica).
- Um toque: a criança sai e nada é cobrado (a recreação da visita não é cobrada e o tempo não é descontado do pacote); a sapateira fica livre.
- Fica registrado como a entrada cancelada no prazo, com o motivo **CORTESIA** e o nome de quem fez: a gestora vê, como todo cancelamento.
- Passou do prazo, o botão fica apagado ("só até 9 min da entrada"). Com compra para pagar na saída (pacote, produto), o botão não aparece.

## 6zw. Cupom de entrada em duas vias (1.43)

Pedido do dono: na entrada, duas cópias do comprovante, uma para a loja e uma para o cliente (para ele ter a hora em que deixou a criança). Na saída, uma via só, que o cliente assina.

- Na **entrada** saem duas vias, cada uma cortada: a **VIA DE ENTRADA** (da loja, completa, com a linha da assinatura) e a **VIA DO CLIENTE** (a hora da entrada, o que foi pago e a tolerância; sem os documentos e sem a assinatura).
- A tela do cupom avisa: "Saem duas vias: a da loja (o responsável assina) e a do cliente". O botão diz **Imprimir o cupom · 2 vias**.
- **Saída**, devolução, festa, carrinho e comprovante de pagamento: uma via só, como já era. Se o cliente pedir, **Reimprimir cupom** na ficha (sai uma via).

## 6zx. O Play Space da loja num domínio próprio, separado do teste (1.44)

O Play Space de verdade fica no domínio da loja (**playspace2.com.br**); a instalação na hospedagem da Gama era só de teste.

- O pacote do domínio da loja (o .zip para extrair na pasta do domínio) já vem com a pasta `api/dados`. Desde a 1.44, a instalação que tem essa pasta guarda **os dados só ali** (o banco, as sessões, as cópias de segurança), e nunca na `~/playspace-dados`, que a instalação de teste na mesma hospedagem pode estar usando. Assim o Play Space de verdade nasce **zerado** ("Bem-vinda ao Play Space") e nunca se mistura com o teste.
- A pasta `api/dados` é fechada para a internet (`.htaccess` que nega tudo) e o banco tem nome sorteado. Para o backup, copie essa pasta.
- As instalações de antes (sem a pasta `api/dados`) continuam usando a `~/playspace-dados`, como sempre.
- O **Atualizar** nunca apaga a pasta `api/dados` (ele só troca os arquivos do sistema).

## 6zy. Auditoria das contas (1.45)

Pedido do dono: auditar todas as somas e valores (caixa, liberações, porcentagens, horas de pacote e avulso); as contas têm de bater, e trocar de opção ou de tela não pode dar valor diferente.

Três auditorias, cada uma num servidor de teste isolado, com testes que se podem repetir:

- **Tempo e horas:** a conta dos períodos, da tolerância, do PCD, do voucher, do pacote ("descontar do pacote" ou "pagar avulso"), da saída em conjunto e do horário de fechar bateu **até o segundo** entre a tela da saída, o servidor, o cupom e o saldo (ficha, Banco de horas, histórico, relatório), inclusive com a folha aberta virando o período e com o computador em outro fuso.
- **Dinheiro e caixa:** em **1.250 operações sorteadas** (vendas, pagamentos em até três formas, descontos em R$ e em %, PCD, produtos, carrinhos, festas, cancelamentos, devoluções, desfazer) nas duas unidades, o dinheiro gravado bateu **centavo a centavo** com um livro-caixa feito à parte; o Caixa do dia (por unidade e TODAS), o painel e o extrato do cliente também.
- **Liberações e integridade:** quem libera o quê, a senha, o pedido usado uma vez só, e o servidor recusando valores adulterados (total menor, desconto maior, outro item, outra criança).

O que foi corrigido:

- **Dois aparelhos ao mesmo tempo** (a mesma saída em dois computadores, o mesmo "Liberar" no celular da gestora e no da supervisora, o mesmo desconto, a cobrança do período que nasce no pulso de várias telas): o servidor faz o que muda os dados **um pedido de cada vez** — nunca cobra, soma horas ou usa um desconto duas vezes.
- O **cadastro** não vende mais horas (um caminho antigo, mandado à mão, vendia horas com qualquer valor).
- O **desconto liberado em %** vale a % da conta de agora (se a conta mudou depois do pedido, nunca passa daquela %); o pedido de desconto da saída que ninguém respondeu fecha quando a criança sai; pedido de mais de 12 h não é mais liberado; a % do gestor que não bate com o valor não vai para a linha do dia.
- O **serviço com o preço mudado** no meio do atendimento avisa (como o pacote e o produto).
- A **saída feita sem internet** com a hora de antes da entrada de agora não entra (e não deixa cobrança para trás).
- A **cortesia**, o **cancelar a entrada** e o **passar para a festa** tiram o voucher da visita (antes ficava como 30 min guardados).
- **Corrigir a hora da saída** de uma visita paga: a linha do dia diz "devolver ao cliente: …" e o que foi pago em outro dia entra em "Devolvido hoje".
- O **"ficou"** perto do limite do período (de 39:01 a 39:59) mostra o minuto que começou (0h40), nunca 0h39 com dois períodos cobrados; o relatório do cliente mostra o mesmo "ficou" da saída.
- **Caixa do dia:** a linha "Devolvido hoje" não leva mais o carrinho devolvido (ele sai da linha Carrinhos; as linhas somam o total, na tela e no papel); o dinheiro recebido num aparelho sem unidade aparece no botão **SEM UNIDADE**; o valor negativo se lê "− R$ 60,00".
- **"Hoje na recepção":** os números são do dia (desde a meia-noite), e o recebido é o mesmo do Caixa do dia.
- **Ficha e relatório do cliente:** a cobrança da saída pelo rosto ainda não recebida não conta como paga.
- **Painel:** "x% do recebido" nunca passa de 100%.

Fica como está (regra da loja, para o dono confirmar): o valor do produto no "Alterar pacote" entra em Pacotes de horas; o faturado conta na unidade da venda e o recebido na unidade do aparelho que recebeu; um resto de saldo menor que um período (ex.: 10 min de uma importação) não é usado sozinho; duas vendas iguais feitas sem internet em dois computadores valem as duas (o dinheiro foi recebido nos dois).

## 6zz. A coluna Tempo sem o "até" (1.46)

Pedido do dono: na tela inicial, a coluna **Tempo** não mostra mais o "até 13:46" (a hora em que acaba o tempo comprado). O cliente se perde no tempo, e quanto cobrar aparece na saída.

- Fica o relógio de quanto tempo a criança está dentro e, embaixo, o **"passou X min"** de quem passou do tempo comprado (é o que vai ser cobrado).
- Vale também para o carrinho com tempo comprado.
- A ficha do cliente e a tela da saída continuam mostrando o tempo do pacote, para quem precisar conferir.

## 6zza. O carrinho sempre cobrado na devolução (1.47)

Pedido do dono: tirar o "já pago" do carrinho e deixar sempre para cobrar na saída (ou na devolução). Não existe a opção de marcar o carrinho como pago na hora.

- O carrinho sozinho, ou com a criança entrando ou já no espaço, já era **Cobrar na devolução** / **Cobrar na saída** (desde a 1.37).
- Faltava um caso: o carrinho vendido **junto com o que é pago na hora** (um pacote, um produto), sem a criança no espaço. Antes, tudo era pago na hora e, na devolução, o carrinho aparecia "já pago". Agora o pagamento de agora é **só do resto**; na tabela o carrinho diz "na devolução", o aviso embaixo diz quanto fica a receber, e o cupom também ("R$ 30,00 a receber na devolução"). O desconto do gestor, nesse caso, vale só para o que é pago agora.
- Na devolução, o carrinho é cobrado normalmente. A conta da devolução não diz mais "já pago".
- Se o cliente já tinha pago, quem decide é o gestor (ex.: desconto ou cortesia na devolução).

Junto: o serviço do aparelho (o que guarda o Play Space para abrir sem internet) só cuida do que é do Play Space. O **/notas** (o emissor de notas, no mesmo site) ficava debaixo dele: a versão nova do Notas demorava a aparecer e, sem internet, o Play Space podia abrir a tela do Notas. O guardado de antes é apagado sozinho na atualização.

## 6zzb. O ícone na área de trabalho, no Mac e no Windows (1.47)

Pedido do dono: um botão nos Ajustes para criar o ícone do Play Space na área de trabalho, no Mac e no Windows, para o **Imprimir** já mandar o cupom para a impressora (no site, o navegador sempre mostra a janela de impressão).

Em **Ajustes → Cupom impresso → Ícone na área de trabalho · Mac e Windows**:

- **Windows: Baixar o instalador (Windows).** Dois cliques no arquivo baixado: ele cria o ícone **Play Space** (com a logo) na área de trabalho e abre o sistema.
- **Mac: Copiar o comando (Mac).** Abra o **Terminal** (Command + espaço, escreva Terminal), cole (Command + V) e aperte Enter: aparece na Mesa o app **Play Space**, com a logo, e o sistema abre. Precisa do Google Chrome.
  - Por que um comando: nenhum site consegue pôr um arquivo na Mesa do Mac, e um programa baixado da internet a Apple barra ("desenvolvedor não identificado"). Feito pelo Terminal, no próprio Mac, o app abre sem aviso.
  - O app é uma pasta "Play Space.app" com o script que abre o Chrome numa janela só dele, com a impressão direta (`--kiosk-printing`) e um perfil só dele, a ficha do app e a logo (`img/playspace.icns`, baixada do próprio site). O comando de antes (que deixava um "Play Space.command" na Mesa, abrindo o Terminal junto) é trocado pelo app.
- Nos dois: deixe a impressora do cupom como **impressora padrão** do computador, e abra o sistema **sempre pelo ícone**. O cupom de teste tem que sair sem perguntar nada.

## 6zzc. Play Space Finanças: playspace2.com.br/financas (1.48)

Pedido do dono: um **/financas** com login próprio (como no Notas) e a mesma cara do Notas, com o que é crítico e delicado do negócio.

**Chega pelo Atualizar** (a pasta `playspace/financas` vai junto do Play Space). Não precisa de banco novo: os números saem do próprio banco do Play Space, **só lendo** (nada nas Finanças muda uma venda, um pagamento ou um cadastro).

**O acesso:**

- É só das Finanças: a equipe do Play Space **não entra** com o login de lá.
- **Primeira vez:** "Criar o acesso". Para provar que é o dono, entra-se uma vez com um usuário de **gestor do Play Space**; depois cria-se o login das Finanças (nome, login, senha). Ex.: José → login **jose**, senha 123456. Só dá para criar o primeiro acesso uma vez.
- **Entrar:** login ("José" e "jose" são o mesmo) e senha. 8 tentativas erradas em 15 min bloqueiam um pouco.
- **Esqueci a senha:** com o usuário de gestor do Play Space, escolhe-se a senha nova.
- **Conta → Quem vê as Finanças** (só a conta principal): criar acesso, nova senha, tirar acesso (quem estiver com a tela aberta sai na hora).

**O que mostra** (escolhe-se o período: hoje, ontem, 7 dias, 30 dias, este mês, mês passado, este ano ou as datas; e a unidade: todas, Anália Franco, Morumbi):

- **Visão geral:** faturado (já com os descontos; o ticket médio), recebido (os pagamentos, já sem o devolvido), em aberto (vendido e ainda não pago), crianças (visitas, crianças diferentes, no espaço agora), cancelamentos, descontos, pacotes vendidos e festas; **cada unidade** lado a lado; o faturado por dia (ou por mês, em períodos longos) com as unidades; o que foi vendido por tipo; as formas de pagamento.
- **Vendas e pacotes:** cada pacote vendido (quantos em cada unidade) e as vendas por atendente.
- **Cancelamentos:** quantos, quanto deixou de ser cobrado, os fora do prazo; **por atendente** (o nome que a atendente escreveu; sem ele, quem estava no aparelho); cada cancelamento com a hora, a unidade, a criança, o que foi cancelado e o motivo. Baixa em planilha.
- **Descontos:** os descontos do gestor (cada um, mesmo repartido em mais de uma venda), o valor e a % da conta, quem liberou e a atendente; o desconto PCD e os vouchers à parte. Baixa em planilha.

Os números de "hoje" batem com o painel da gestora no Play Space (o faturado, o recebido e os cancelados de cada unidade). A unidade é a do aparelho em que a coisa aconteceu. A cobrança da recreação de quem está no espaço nasce no Play Space (no pulso das telas abertas): as Finanças mostram o que já nasceu.

## 6zzd. A versão final: auditoria de segurança e das Finanças (1.49)

Pedido do dono: "audite tudo, veja se não tem nenhum erro; o banco de informação está seguro?"; o operador com o básico; só o gestor agenda.

**Segurança do Play Space** (verificado numa cópia, corrigido):

- Um link de outro site (aberto pela gestora logada) fazia ações com a sessão dela, até desfazer a importação do banco de horas: agora **todo pedido** precisa do cabeçalho do app.
- A hora "sem internet" deixava dar saída com a hora que se quisesse: se o aparelho estava falando com o servidor naquela hora, vale a hora de agora (o gestor, que já corrige horas, fica de fora). Entrar de novo não escapa: para a hora de antes de entrar, a conferência é pelo usuário (o servidor guarda, de 30 em 30 s e por 2 dias, quem estava falando com ele). Toda saída feita sem internet fica marcada no histórico ("feito sem internet, chegou às ..."), e a hora recusada também ("mandado como feito sem internet às ..., mas o aparelho estava com internet").
- Site novo e vazio: o primeiro gestor só nasce nas 2 primeiras horas (depois, com o arquivo `liberar-primeiro-acesso` na pasta de dados).
- O **Atualizar** só funciona com alguém logado; o registro das atualizações fica na pasta de dados (trancada); `api/.htaccess` tranca os registros de erro do PHP.
- A chave da ponte do iDFace só vai para o gestor. A trava do login é por login + aparelho (ninguém de fora trava a gestora).
- **A agenda:** marcar, mudar ou apagar é só do gestor (todos veem e marcam "feito"); a festa continua sendo marcada no atendimento.

**O banco de dados:** fica na pasta de dados (`api/dados`, ou fora do site), trancada para o navegador (`.htaccess` + `index.html`), com nome sorteado e permissão só do servidor; as sessões ficam lá dentro; nenhuma ação baixa o banco.

**Regras da loja que ficam como estão (para o dono confirmar):** o operador marca PCD no cadastro novo (50% na recreação) e dá o voucher do shopping na entrada sem pedir liberação; as Finanças mostram os dois à parte (Descontos → PCD e vouchers).

**Finanças** (corrigido): a venda paga num dia e cancelada em outro não sai duas vezes do Recebido; cada desconto dado conta uma vez (mesmo repartido); a entrada desfeita na hora não conta como cancelamento (como no painel); os resumos por atendente e por quem liberou são feitos com todos os registros; datas impossíveis recusadas; a planilha não leva fórmulas; o "Esqueci a senha" das Finanças só vale com o mesmo usuário de gestor que criou o acesso (a gestora não troca a senha do dono).

## 6zze. Nota fiscal pelo Play Space Notas (1.50)

Pedido do dono: o botão NF com a mesma pegada da Gama, abrindo o Notas já preenchido, e o Notas pré-configurado como a nota que a Play Space já emite no site do governo (DANFSe nº 29).

- Na compra, **NF** → pedir ou autorizar (como antes). Com a nota autorizada aparece **Emitir no Play Space Notas**: o `/notas` abre em outra aba com o cliente, o CPF/CNPJ, o e-mail, o serviço, a descrição ("Recreação infantil: pacote de 3 horas", por exemplo) e o valor. Os dados vão pelo próprio navegador (o Play Space e o Notas ficam no mesmo site); nada vai no endereço.
- Emitida em **produção**, o número volta sozinho para o campo **Número da nota emitida** da compra; é só tocar em **Marcar como emitida**. Em Teste ou Simulação o número não é anotado.
- O Notas (arquivo separado, não fica neste repositório) já vem com: CNPJ 02.687.087/0001-42, inscrição municipal 2.717.568-0, São Paulo/SP, Simples Nacional (ME/EPP, tributos pelo Simples), serviço **12.17.01 / 001** (recreação e animação), ISS não retido, tributos aproximados da Lei 12.741 como na nota (13,45% federais, 0% estaduais, 4,29% municipais). O que já estiver preenchido em Conta não muda.
- A série da DPS do app é a 1 (a 70000 é a do emissor do site do governo); o número da NFS-e continua na sequência (quem numera é o governo).
- A nota nº 29 tem **R$ 4,29 de contribuição previdenciária retida** de uma pessoa física (o valor líquido ficou R$ 685,61): parece engano (é o mesmo número do % municipal). O app não retém nada; confirmar com o contador.
- Emitir de verdade só depois de anexar o certificado A1 no Notas (Emissor Nacional → Teste → Produção).

## 6zzf. Cópia de segurança da semana (1.51)

Pedido do dono: a cópia automática, a cada 7 dias.

- A cada 7 dias o sistema faz sozinho uma cópia inteira do banco (clientes, horas, vendas, tudo). Quem dispara é a primeira tela aberta depois do prazo; leva 1 ou 2 segundos e ninguém percebe. Ficam as **8 mais novas** (uns 2 meses) na pasta de cópias, dentro da pasta de dados, trancada para o navegador. As cópias que a importação e a limpeza usam para desfazer continuam à parte.
- **Ajustes → Cópia de segurança** (só o gestor): a lista, **Baixar** cada uma e **Fazer uma cópia agora**. Fica guardado quem baixou e quando.
- Enquanto a cópia nova não for baixada, o gestor vê a dica **"A cópia de segurança da semana está pronta"** com o botão **Baixar a cópia**.
- **Guarde o arquivo baixado fora do site** (Google Drive, o computador). A cópia no servidor protege de um erro no sistema; só a de fora protege se o site ou a conta da hospedagem sumir. O arquivo tem os dados dos clientes: guarde em lugar com senha.
- **Para voltar uma cópia** (só em último caso): no cPanel, Gerenciador de Arquivos, pasta de dados (`api/dados` ou `playspace-dados`). Renomeie o banco atual (`playspace-….sqlite`) para guardar, apague os arquivos `-wal` e `-shm` dele, e suba a cópia com **o mesmo nome** do banco. Abra o Play Space e confira.

## 6zzg. A lista sem o "até agora R$" (1.52)

Pedido do dono (com a foto da lista): o fusquinha que está fora mostra, na coluna **Tempo**, só o relógio de quanto tempo está fora, sem o "até agora R$ 360" embaixo. Quanto cobrar aparece na **devolução**, e a comanda do cliente (a ficha) continua dizendo o que soma até agora, para quem precisar conferir. O "passou X min" do carrinho com tempo comprado continua.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Divisão do pacote: pode passar do preço, nunca ficar abaixo (3.78)

Pedido do dono: "se eu for ajustar o valor do pacote para mais do que tá, eu posso. Então, se eu quiser colocar 1.250 e R$200 num produto, para ficar tudo 1.400, eu posso. Eu não posso colocar menos".

- Na Divisão do pacote do Atendimento, pacote + produto pode dar **mais** que o preço do pacote (ex.: pacote de R$ 1.250 dividido em pacote R$ 1.200 + produto R$ 200 = R$ 1.400). O cliente paga a soma; o Total a pagar acompanha.
- **Abaixo do preço do pacote, nunca**: a conta fica vermelha e a venda não segue. O pacote continua tendo que ser maior que R$ 0.
- O campo digitado manda: o outro só se completa sozinho enquanto ninguém digitou nele. Digitar só o pacote (ex.: R$ 1.300) com produto R$ 0 também vale.
- O servidor confere a mesma regra.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Recado do cliente, em laranja, também fora do espaço (3.77)

Pedido do dono, com a foto da comanda de um cliente que não estava no espaço: "coloque uma opção recado ... em vermelhinho ou laranjinha, ó, recado". O botão "Recado do responsável" da comanda passou a se chamar **Recado**, em laranja. O recado continua do responsável (vale para todas as crianças do CPF) e agora aparece com a etiqueta laranja **RECADO** seguida do texto em vermelho ao lado do nome, em todas as telas: comanda, busca, Banco de horas, atendimento, esteja o cliente no espaço ou não. Para mudar ou apagar, toque no recado (ou em "Mudar" na comanda).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Saída de parte das crianças: as horas disponíveis são as da família (3.76)

Pedido do dono (urgente): saída só de João e Celina, com a Carolina ainda no espaço e o pacote de 15h da família nas horas da Carolina. A tela mostrava **Horas disponíveis 3h · Saldo após confirmação 0h**: contava só as horas que vinham da Carolina para esta saída.

**Agora**, com as horas do CPF, as horas disponíveis são as da família toda (também as de quem fica no espaço ou não veio): **15h · 3h · 12h**. Embaixo aparece "CAROLINA continua no espaço: o tempo dela sai dessas horas na saída dela". O que é gravado não mudou (já estava certo).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Saldo de horas certo com várias crianças do mesmo CPF (3.75)

Pedido do dono (crítico): três crianças do mesmo responsável, cada uma ficou 1h30, a família comprou um pacote de 15 horas, e a saída mostrava **Saldo após confirmação 13h30** (o certo é 10h30). A comanda também mostrava "comprou 18h · usou 4h30 · saldo 13h30".

**O que estava errado (só na tela).** As horas que um irmão dá para o outro na mesma conta (o "Pacote da família") não saíam do saldo depois: a tela tirava só a 1h30 da criança dona das horas. E a cobrança avulsa que o sistema lança na entrada de quem chega sem horas (e que é desfeita na saída, quando o pacote da família cobre) era contada como hora comprada: daí os 18h e o saldo do CPF de 13h30 na comanda, no Banco de horas, no Vender pacote e no Histórico.

**O que o servidor gravava estava certo:** na saída, ele passa as horas do irmão e desfaz a cobrança avulsa; no caso acima, a família fica com 10h30.

**Agora:** o saldo do CPF é um caixa só: o que as crianças têm guardado (sem a cobrança avulsa da entrada) menos o que as visitas de agora vão usar. A saída em conjunto mostra Horas disponíveis 15h · Horas necessárias 4h30 · Saldo após confirmação 10h30, e a nota "Pacote da família" de cada criança não repete mais "a família tem 13h30 / 12h guardadas" (que mudava de criança para criança). O lápis "Alterar o que comprou" e o "Corrigir as horas" também deixam de contar a cobrança avulsa da entrada como hora comprada (antes, corrigir o comprou para 15h com as crianças no espaço tiraria 3h de verdade).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Produto vendido com o pacote: só o NF do pacote (3.74)

Pedido do dono (com a foto do PACOTE 15 HORAS e do TRENZINHO DO NATAL, vendidos juntos): "Quando eu tirar a nota fiscal de pacote e tiver o produto embutido, não pode dar opção para mim tirar a opção de nota fiscal de produto se eu tirei no pacote de horas ... Você tem que juntar o valor do produto e do pacote, e só dá a opção de tirar a nota fiscal de pacote".

- Vale para todo produto vendido junto com um pacote (a mesma venda, a mesma hora, o mesmo cliente), escolhido na lista de produtos ou pela divisão do pacote (3.72 valia só para a divisão).
- O produto **não tem mais o botão NF**, nem antes nem depois da nota do pacote. O NF do pacote abre a nota com o valor dos dois somado e a descrição só do pacote.
- Na nota junta e na lista "qual compra?", o produto não aparece: o pacote mostra o valor somado.
- O servidor também recusa a nota só do produto, e o NF dos Finalizados do dia não fica vermelho por causa dele.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A comanda mostra só o saldo do CPF (3.73)

Pedido do dono (com a foto da comanda no Banco de horas): tirar o "comprou" e o "usou", que estavam confundindo, e deixar só o **saldo do CPF** (ou **saldo**, quando o responsável tem uma criança só).

- A comanda (a janela do cliente) mostra uma caixa só, larga, com o saldo.
- O lápis do ajuste do gestor (o "comprou", 2.77) passou para a própria caixa do saldo: tocar nela abre o mesmo ajuste.
- O **Histórico** continua mostrando comprou, consumiu e saldo, para quem precisar conferir.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote com produto: uma nota de serviço só (3.72)

Pedido do dono: "por mais que eu discrimine pacote de produto lá dentro do sistema, quando eu colocar um pacote e tiver um produto dentro, ele tem que fazer só uma nota de serviço com as observações do pacote. Não precisa anexar as informações do produto, mas o valor do produto tem que estar anexado à nota".

- O produto da divisão do pacote (3.31/3.32: a venda "no pacote", que nasce junto do pacote) vai **sempre** na nota do pacote: uma NFS-e só, com a descrição do pacote ("Recreação infantil: pacote de X horas") e o **valor dos dois** somado. O nome do produto não sai na nota.
- Tocar no NF do pacote ou no NF do produto (no histórico, nos Finalizados do dia ou na lista de compras) abre a mesma nota junta, já com os dois marcados.
- Na nota junta, o produto do pacote fica marcado junto com o pacote ("vai na nota do pacote, só o valor"): desmarcar o pacote tira os dois.
- Na lista "qual compra?", o produto do pacote some e o pacote mostra o valor somado.
- O pacote que já teve a nota emitida sozinho antes desta versão: o produto continua com a nota dele.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O login de gestor sai sozinho com 5 minutos sem uso no computador (3.71)

Pedido do dono: "toda vez que eu logar em um computador, eu quero que ele deslogue com 5 minutos de inatividade do meu perfil ... de todo gestor".

- **Quem sai:** todo login com o perfil **Gestor**, em qualquer computador (o da loja ou outro). O **operador**, o **supervisor** e o login da **unidade** continuam logados o dia inteiro (a tela do atendente fica aberta, como pediu a 2.07). No **celular** e no **tablet**, o gestor continua logado (os pedidos de autorização chegam lá).
- **Sem uso** = ninguém mexeu no mouse, no teclado ou na tela. Nos últimos 30 segundos aparece o aviso "Por segurança, o login de gestor sai sozinho em X s", com o botão **"Continuar aqui"** (mexer no mouse também segura).
- Saiu: volta para a tela de entrar (no computador da loja, para as unidades), com o aviso "Por segurança, o login de gestor saiu sozinho depois de 5 minutos sem uso. Entre de novo." O servidor também encerra o login.
- **Fechar a janela não escapa:** o último toque fica guardado no computador. Se o gestor fechar a janela (ou desligar o computador) e alguém abrir o sistema depois dos 5 minutos, ele sai antes de mostrar a tela do gestor.
- Como na 2.02: não sai no meio da emissão de uma nota, nem sem internet, nem com registro feito sem internet esperando para ir ao servidor (sai assim que a internet voltar e os registros forem enviados).
- As Finanças têm o login delas e não mudaram.

**Conferido** (servidor de teste, com logins de teste): o gestor no computador (aviso aos 4 min 40 s, mouse e "Continuar aqui" seguram, aos 5 min sai e o servidor encerra); fechar e abrir de novo depois de 6 min (sai sem mostrar a tela do gestor nem por um instante); abrir de novo com 1 min (continua, o relógio segue do último toque); o operador parado 10 min (continua, também ao abrir de novo); o gestor no celular (continua); sem erros na página e no servidor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Trocar a impressora do cupom em Ajustes (3.70)

Pedido do dono: a Bematech MP-4200 TH não imprimia (era a conexão), os cupons foram para uma impressora comum e, depois do conserto, o sistema continuou mandando tudo para a impressora comum, "não tá dando opção de trocar". Ele quer "dentro do sistema ... ter a opção de trocar a impressora", em Configurações.

**Por que ficava preso.** O ícone Play Space abre o Chrome (ou o Edge) com a impressão direta (`--kiosk-printing`), sem janela. Sem janela, o Chrome manda o cupom para **a última impressora escolhida naquele perfil** (a pasta `%LOCALAPPDATA%\PlaySpace\Navegador`), e não segue a impressora padrão do Windows. Mudar a padrão do Windows não adianta: é preciso escolher a impressora uma vez na janela do Chrome, com o mesmo perfil.

**Onde fica.** Ajustes → Cupom impresso → botão **"Impressora do cupom · trocar a impressora"** (também dentro da folha do Cupom impresso, logo abaixo dos testes). O bloco explica o motivo e mostra os 3 passos:
1. Tocar em **"Trocar a impressora (Windows)"**: baixa o arquivo `Trocar a impressora do Play Space.bat`. No Mac, **"Copiar o comando (Mac)"** e colar no Terminal.
2. Fechar a janela do Play Space e abrir o arquivo. Se a janela ainda estiver aberta, o arquivo espera ("O Play Space ainda está aberto. Feche a janela ... e depois aperte uma tecla aqui"). Depois ele abre o Play Space no mesmo perfil, **sem** a impressão direta, já na folha **"Trocar a impressora do cupom"**.
3. Na folha, **"Imprimir o cupom de teste"** (uma via só). Na janela do Chrome, em **Destino**, escolher a **MP-4200 TH** (em "Ver mais", se não aparecer; Margens: Nenhuma) e Imprimir. Saiu certo: fechar e abrir de novo pelo ícone. Daí em diante, todo cupom vai para a impressora nova.

Para voltar à outra impressora, é o mesmo caminho. No computador que não abre pelo ícone (sem a impressão direta), o bloco só lembra: na hora de imprimir, escolha a impressora em Destino; o Chrome guarda a última.

O "Ajuste da impressão" (3.46, `?ajuste=1`) continua igual e agora também espera a janela do Play Space fechar antes de abrir.

**Conferido:**
- prévia (1366 e 390): o botão em Ajustes, o bloco com os passos e os botões, a folha rolando até ele, o texto do ícone, sem rolar para o lado no celular;
- o arquivo `.bat` baixado do servidor de teste: endereço com `?impressora=1`, a espera pela janela, sem `--kiosk-printing`, só letras sem acento;
- o comando do Mac (fecha o Play Space e abre na troca, sem a impressão direta);
- aberto com `?impressora=1`: a folha "Trocar a impressora do cupom" abre sozinha e o endereço fica limpo; o cupom de teste manda uma via;
- sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cupom legível com 2+ crianças, lixeirinha da criança, PCD pelo pedido ao gestor e divisão do pacote obrigatória (3.69)

**1. O cupom com 2 crianças ou mais sai com a letra do tamanho normal.** Pedido do dono: "quando tem duas crianças, ela sai muito pequena, quase ilegível ... aumenta o tamanho da notinha, mas não diminui o tamanho da letra". O Chrome encolhe a página inteira quando ela é mais alta que o papel. Agora a letra nunca muda:
- até 190 mm a página sai inteira (1 criança no Natal: 189 mm, como antes);
- com 2 ou 3 crianças, primeiro os enfeites ficam menores (a logo do Natal menor, o enfeite do rodapé sai, espaços mais curtos): 2 crianças 186 mm, 3 crianças 182 mm;
- com 4 crianças ou mais (ou um relatório do cliente comprido), o cupom sai em **2 partes** (ou mais), do mesmo tamanho, cada uma com a letra normal. A divisão é sempre entre uma criança e outra (ou entre partes do cupom), nunca no meio de uma linha. A impressora pode cortar entre as partes.

**2. A lixeirinha da criança (histórico do cliente).** Pedido do dono: "eu preciso que o operador consiga excluir a criança, porque como as horas ficam pelo CPF, não faz diferença ... uma lixeirinha do lado do 100 horas".
- No **Histórico do cliente → Crianças**, ao lado da etiqueta de cada criança, a lixeirinha vermelha. Tocando, abre **"Apagar a criança"**, que explica o que acontece; o botão vermelho "Apagar NOME" confirma.
- **As horas guardadas passam para a outra criança do mesmo CPF**: o saldo do responsável não muda. A folha mostra "As Xh guardadas passam para NOME".
- **O operador** apaga quando o responsável tem outra criança. A única criança do responsável, só o gestor apaga (o operador não vê a lixeirinha); com horas, elas continuam no banco, como antes.
- Não apaga com a criança no espaço, com um carrinho que não voltou ou com um atendimento aberto (aparece o aviso).
- Nada sai do banco: as compras, as visitas e o histórico ficam guardados. Fica no histórico "Cadastro apagado (cadastro nº N) · as Xh guardadas passaram para NOME · por QUEM" e, na outra criança, "Horas do cadastro apagado de NOME: +Xh no saldo".
- Um pedido de PCD que esperava para a criança apagada é cancelado junto.

**3. PCD: a atendente pede ao gestor.** Pedido do dono: "Quando a criança for PCD, eu tenho a opção de solicitar ao gestor mudança. E o gestor recebe a notificação de PCD."
- Na folha do PCD (o cadeado na ficha), além do "Marcar PCD com a senha" (a senha do gestor, como na 2.56), o botão **"Pedir ao gestor"**.
- O gestor recebe o aviso no celular ("Pedido de criança PCD") e o pedido aparece na tela dele, com "Marcar PCD" (ou "Desmarcar PCD") e "Negar".
- Liberado, a criança fica marcada na hora (a recreação desta visita, ainda não paga, já ganha o desconto). Fica no histórico "Marcada como criança PCD · por GESTOR · pedido de ATENDENTE".
- Na tela da atendente, o pedido fica no alto (aguardando, liberado ou negado), e a folha do PCD mostra "Pedido enviado ao gestor às HH:MM" enquanto espera.

**4. A divisão do pacote é obrigatória.** Pedido do dono: "eu preciso que obrigatoriamente elas coloquem um valor, mesmo que seja 0 produto ... ela sempre colocar 0".
- Ao escolher o pacote, os dois campos (Pacote e Produto) vêm **vazios**, com o aviso "Digite o valor do produto, mesmo que seja R$ 0".
- Sem digitar, não vai para o pagamento: aparece "Digite a divisão do pacote: o valor do produto (mesmo que seja 0) e o do pacote" e a caixa fica vermelha.
- Digitando 0 no produto, o pacote se completa sozinho com o valor inteiro ("Só as horas"), e segue. Apagando um valor, os dois ficam vazios de novo.

**Conferido** (t478, com nomes inventados):
- cupom de entrada de 1 a 6 crianças, Natal e normal, tamanho normal e compacto, e o PDF como o Chrome manda para a impressora: a letra igual em todos; 4 e 6 crianças em 2 partes iguais;
- servidor: a atendente apaga a criança e as horas vão para a irmã (o saldo do CPF igual: 720 min antes e depois); as travas (no espaço, única criança, já apagada); o pedido de PCD (pedir, trocar o pedido, a gestora liberar e negar, a atendente não libera o próprio pedido); a senha do gestor continua valendo;
- tela no servidor (1366 e 390): a lixeirinha, a folha "Apagar a criança", as horas para a criança do mesmo CPF (não para a que só tem o mesmo telefone); o "Pedir ao gestor", o pedido em foco na tela da gestora com "Marcar PCD", a atendente vendo a criança virar PCD sozinha; a divisão vazia trava, o 0 completa e segue;
- prévia (modo de demonstração): a lixeirinha e o pedido de PCD;
- sem erros na página e no servidor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A troca Pacote / Avulsa muda a cobrança, aparece nas Finanças e no histórico como Alteração (3.68)

Pedido do dono (06/12): "tudo que for tipo trocado, você mude no financeiro, né? Mude tipo tudo e coloque tipo no histórico alteração". Na pergunta, escolheu **"Mudar a cobrança também"**.

**Na saída.** A troca que o gestor faz na etiqueta da lista (com a senha) agora vale na cobrança:
- **Trocou para AVULSA** (a criança tinha pacote): a saída já abre em **"Pagar avulso"**. Paga a recreação avulsa e as horas do pacote ficam guardadas.
- **Trocou para PACOTE**: a saída já abre em **"Descontar do pacote"**. Usa as horas da criança ou, pelo CPF, as do responsável. Sem horas em lugar nenhum, o aviso manda tocar em "Descontar do pacote", que vende um pacote ali mesmo.
- A folha mostra o aviso **"O gestor trocou para AVULSA: paga a recreação avulsa; as horas do pacote ficam guardadas"** (ou PACOTE). A atendente ainda pode tocar no outro lado; aí o aviso diz que está diferente da troca.
- Na saída em conjunto (irmãos), cada criança abre no lado da troca ("Pacote | Avulso" ao lado do nome).
- A criança PCD continua sempre na avulsa (2.93).
- A folha da troca agora explica: "Muda a cobrança: na saída, paga a recreação avulsa e as horas do pacote ficam guardadas. Fica no registro como alteração."

**No dinheiro e nas Finanças.** O que é pago na saída é uma venda como as outras: entra no Caixa do dia e nas Finanças (a avulsa em "Recreação avulsa"). Em **Finanças → Controle de caixa → Destrinchar o dia**, há uma parte nova, **"Alterações · pacote, avulsa ou convidado"**: cada troca do gestor no dia e na unidade, com a hora, a criança, o responsável, o que mudou e quem autorizou.

**No histórico.** O registro de toda troca começa com **"Alteração:"**, por exemplo "Alteração: gestor trocou a recreação para AVULSA (era PACOTE) · na saída paga a recreação avulsa e não usa as horas do pacote · por CAMILA". Também as trocas de festa da 3.67 ("Alteração: gestor passou para a festa de ..."). No histórico do cliente (Relatório do cliente), essas linhas aparecem com o título **"Alteração: pacote, avulsa ou convidado"** (antes era "Valor alterado"). As trocas antigas também ganham esse título.

**Conferido** (t477, com nomes inventados):
- servidor: o registro "Alteração: ..."; a criança com pacote trocada para AVULSA saiu pagando R$ 240 (1h30 de recreação avulsa) no Pix e as 2h do pacote ficaram iguais; a criança avulsa trocada para PACOTE saiu usando 1h do pacote do irmão, sem pagar nada; a criança sem troca continua como antes;
- tela no telefone (390) e no computador (1366): a saída abre no lado certo, com o aviso; tocar no outro lado muda o aviso e a conta; sem horas, o aviso de vender um pacote; a conta em conjunto com a irmã; "Hoje na recepção" e o histórico do cliente com "Alteração";
- Finanças (1440 e 390): o Destrinchar o dia com as 4 alterações e a recreação avulsa no caixa;
- prévia (modo de demonstração): a troca, o registro e a saída em "Pagar avulso";
- sem erros na página e no servidor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote, Avulsa ou Convidado: trocar entre os três (3.67)

Pedido do dono (06/12): "colocar uma criança como convidado e ela não deveria estar como convidado. Aí o convidado, você pode colocar naquela segunda telinha que ele é convidado e uma opção de desmarcar o convidado para caso eu queira selecionar tanto no pacote quanto no avulso" e "quando aparecer aquela opção, pacote avulso convidado ... eu poder trocar entre os três".

**Como funciona.** Na lista de quem está no espaço, a etiqueta **PACOTE**, **AVULSA** ou **CONVIDADO** é um botão para todos (antes, quem estava na festa não tinha o botão). O toque abre a folha **Pacote, avulsa ou convidado**, com as três opções e a de agora marcada como "agora". Sempre com a senha de um gestor (qualquer gestor), e tudo fica no registro da criança.

- **Estava como CONVIDADO por engano → PACOTE ou AVULSA:** a criança sai da festa. A presença dela na festa sai (não conta mais no combinado nem no relatório da festa) e a visita vira recreação **desde a hora em que entrou**, cobrada na saída como as outras. A folha avisa: "Sai da festa de … A visita vira recreação desde as 14:05 (quando entrou) e é cobrada na saída".
- **PACOTE ou AVULSA → CONVIDADO:** passa para a festa de hoje desta unidade, como o "Passar para a festa" da ficha: o tempo desta visita não é cobrado e não gasta horas (as cobranças ainda não pagas desta visita saem). Se a festa passar do combinado, aparece o aviso para cobrar o adicional.
- **Mais de uma festa hoje na unidade:** ao tocar em CONVIDADO aparece "Qual festa?", com a festa que está no horário já escolhida.
- **Sem festa hoje na unidade:** a opção CONVIDADO aparece apagada ("não há festa hoje nesta unidade").
- **Aniversariante:** a folha mostra "está como ANIVERSARIANTE"; dá para passar a CONVIDADO (na mesma festa) ou sair da festa (PACOTE ou AVULSA).
- **PACOTE ↔ AVULSA** continua como antes: muda só os dados da visita, a cobrança da saída não muda.

O registro diz o que mudou e quem autorizou, por exemplo: "Gestor tirou da festa de ALICE: agora AVULSA (era CONVIDADO) · a visita é cobrada desde as 14:05 · por CAMILA" ou "Gestor passou para a festa de ALICE como CONVIDADO (era PACOTE) · o tempo desta visita não é cobrado · por CAMILA".

**Conferido** (t476, com nomes inventados e três festas de hoje, duas no Morumbi e uma em outra unidade):
- servidor: sem a senha ou com a senha errada nada muda; CONVIDADO → AVULSA tira da festa, a festa deixa de contar a criança e a recreação é cobrada desde a entrada (70 min = R$ 240); PACOTE → CONVIDADO passa para a festa e a saída não debita nada; ANIVERSARIANTE → CONVIDADO na mesma festa; de uma festa para a outra; festa que não existe ou de outra unidade dá erro; PACOTE ↔ AVULSA como antes;
- tela no telefone (390 e 320) e no computador (1366): a etiqueta é um botão também na festa, as três opções, o "Qual festa?", os textos de cada escolha, a senha errada, e a lista depois da troca;
- prévia (o modo de demonstração): CONVIDADO e a volta para PACOTE, com a presença e o registro;
- sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O relógio da lista no lugar certo no iPhone e no iPad (3.66)

Pedido do dono (06/12, com a foto do telefone): "ainda tá bugando ... as horas. Quero que você conserte isso no meu telefone, não pode ficar bugado. E nos telefones revise se isso não tá bugado também."

**O que acontecia.** Na lista de quem está no espaço, no Safari (iPhone e iPad), o relógio saía da coluna dele: ficava embaixo do botão **Saída**, na altura do "passou X min", e aparecia cortado. No Chrome e no computador estava certo. O Safari errava a posição do relógio quando ele era alinhado sozinho no fim da coluna (a conta do tamanho saía zero).

**O conserto.** O relógio e o "passou X min" agora ficam juntos numa caixinha só, que ocupa a coluna inteira. Dentro dela, os dois ficam à direita e no meio da linha (sem nada embaixo, o relógio fica no meio). O que for maior que a coluna avança para a esquerda, nunca para baixo do botão. Vale para a lista, para a tela por serviço (colunas) e para a linha dos carrinhos.

**Também:** o carrinho que acabou de sair (com o "Cancelar" e a contagem) mostra os dois botões só com o ícone na lista, para caberem. Antes, nos primeiros minutos, eles passavam por cima do relógio. Quando o prazo de cancelar acaba, o "Devolveu" volta a ter o nome.

**Conferido** (t475, com 9 crianças, uma família, uma que passou 1 min, uma com 10 horas e um carrinho de bebê):
- 40 larguras, de 320 a 1366 (telefones em pé e deitados, dobráveis e tablets): o relógio inteiro, dentro da caixinha, longe do Saída, e o "passou" sem encostar em nada;
- 8 aparelhos em pé e deitados (iPhone SE, 12, 14 Pro Max, 15 Pro Max, Pixel 7, Galaxy S9+, iPad Mini e iPad);
- a tela por serviço (colunas) em 6 larguras;
- a linha do carrinho com o Cancelar;
- sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Insta: conectar o Instagram pelo Zernio, o jeito fácil (3.65)

Pedido do dono (05/12): "de uma maneira simples ... eu consiga conectar o Instagram, que apareça as conversas no Instagram" (no Insta do Play Space).

**Como liga (uma vez só).** Insta → **Contas** → caixa do Instagram → "Conectar em 2 passos":
1. **Abrir o Zernio** (zernio.com → API Keys) e criar uma chave. Ela começa com `sk_`.
2. Colar a chave no campo e tocar em **Salvar**. O Insta confere a chave com o Zernio na hora. A chave errada é recusada, com o aviso, e nada é guardado.

**Depois:**
- Aparecem as **contas do Instagram que já estão no Zernio**, cada uma com o botão **Usar no Insta**. Um toque: a conta entra, o Insta vai para Conversas e as conversas chegam (as antigas não ficam marcadas como não lidas).
- **Conectar outro Instagram** (ou "Conectar o Instagram", quando o Zernio não tem nenhum): abre a página do Zernio e do Instagram para entrar e liberar. Na volta, o Insta abre em Contas com "@conta conectada ✓".
- Cada conta conectada tem **Conferir agora** e **Desconectar**. Desconectar só tira a conta do Insta: ela continua no Zernio, e as conversas guardadas continuam no Insta.
- **Trocar a chave**: mostra o campo de novo.

**Como as mensagens chegam.** Pela caixa de entrada do Zernio, na mesma conferência de tempos em tempos do Instagram:
- no máximo a cada minuto, com o Insta aberto;
- a cada 3 minutos, com o Play Space em uso;
- só as conversas que mudaram são lidas de novo.

Mensagem nova conta como não lida, e o aviso no celular funciona como antes (conversa nova, ou cliente que volta a falar depois de um dia). A foto vem com o endereço. A menção no story vira "Marcou a loja no story". A mensagem apagada fica de fora.

**Segurança.**
- Só o gestor vê e mexe.
- A chave fica no banco do Play Space; a tela só vê o fim dela.
- A volta do Zernio confere o mesmo gestor e o pedido feito há até 30 minutos.
- A conta precisa estar no Zernio da chave guardada.

**Custo.** O Zernio é pago à parte, no site dele: cada Instagram ligado lá conta no plano do Zernio.

**O jeito antigo** (o app da Meta, sem o Zernio) continua igual, fechado em "Outro jeito: o app da Meta".

**Também:** abrir o Insta direto em Contas (ou tocar em "Conferir agora") não mostra mais o aviso falso "Não deu para conectar".

**Conferido:**
- **t474** (servidor, 23 conferências, com um Zernio de mentira):
  - a chave fora do formato e a recusada;
  - a atendente não mexe;
  - a lista só com o Instagram;
  - a chave nunca vai inteira para a tela;
  - "Usar no Insta" traz as conversas, com nome, @, foto, story e a apagada de fora;
  - "Conferir agora" traz a mensagem nova e a conversa nova como não lidas, sem repetir;
  - a conferência por trás;
  - "Conectar o Instagram" e a volta: certa, repetida, com outro código, sem login, e sem o número da conta;
  - Desconectar;
  - a chave cancelada e a chave nova;
  - sem erros no PHP.
- **t474ui** (tela, 13 conferências):
  - os 2 passos;
  - Salvar;
  - "Usar no Insta" leva às Conversas;
  - a conversa aberta;
  - a conta conectada;
  - "Trocar a chave";
  - no celular a tela cabe;
  - sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Zerar as contas a pagar (3.64)

Pedido do dono (05/12): "coloque a opção lá, zerar, o contas a pagar, o botão zerar, para mim zerar tudo" (para lançar tudo de novo).

**Onde.** Finanças → Contas a pagar → botão **Zerar** (em vermelho, no alto). Só a **conta principal** das Finanças vê o botão; as outras contas não veem e, mesmo forçando, o servidor recusa ("Só a conta principal zera as contas a pagar").

**Como funciona.**
- A folha mostra quantas contas saem e o total, em duas escolhas:
  - **Todas as contas** (já marcada): as a pagar e as pagas, tudo o que aparece em Contas a pagar → Todas;
  - **Só as a pagar**: as pagas ficam.
- Pede a **senha** da conta principal de novo. A senha errada é recusada ("A senha não confere. Nada foi tirado.") e a pessoa continua na sessão.
- Antes de zerar, o sistema guarda a **cópia do banco inteiro** (Ajustes do Play Space → Cópias).
- As contas **saem** como as outras tiradas (fica registrado quem tirou e quando; nada é apagado de vez).
- Depois, a barra "N contas tiradas ✓" com o **Desfazer** (15 segundos): todas voltam como estavam.
- A folha mostra quando foi zerada por último e por quem.
- **Não mudam**: as receitas, as despesas pagas sem vencimento (o histórico das Finanças), as contas tiradas antes, os fornecedores e o resto das Finanças.

**Lançar de novo.** O mesmo Excel anexado de novo entra como contas novas (nada fica preso como "tirada"), com ou sem os códigos PS- de uma planilha baixada antes de zerar. A planilha do sistema anterior (Importar dados) também entra de novo.

**Também:** no "Começar as Finanças do zero" (Conta), a senha errada não tira mais a pessoa da sessão.

**Conferido:**
- **t473** (servidor, 15 conferências; tela, 12): a prévia conta certo; outra conta das Finanças é recusada; a senha errada é recusada sem tirar da sessão; "Só as a pagar" e "Todas"; o Desfazer devolve tudo com a mesma chave; desfazer de novo é recusado; a conta tirada antes não muda; a cópia do banco é feita; a planilha com os códigos PS- e a mesma planilha sem os códigos entram de novo sem duplicar; o botão só na conta principal; no celular a folha cabe; sem erros na página nem no PHP.
- **t471** (o Excel das contas a pagar, 3.62) continua passando.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O site da loja nunca abre a prévia: sem o "ver a tela como" Gestor / Operador (3.63)

Pedido do dono (04/12, com dois vídeos do computador da loja): "o operador tá conseguindo trocar o usuário. Isso é gravíssimo".

**O que era.**
- O vídeo mostra a **prévia** (a página de demonstração, sem o servidor): os clientes de exemplo e, na conta, "Na prévia, ver a tela como Gestor / Supervisor / Operador". Na prévia não há login: qualquer um troca o papel.
- O site da loja caía na prévia quando o servidor não respondia na abertura (sem internet, ou a hospedagem com a página de erro em vez da resposta) e o computador não tinha a lista guardada (ex.: depois de "Sair da conta").
- Os dados de verdade não eram mexidos (a prévia não fala com o servidor), mas o que se fizesse nela não era gravado.

**O que mudou.**
- O build põe a marca `ps-loja` na cópia do site da loja (`playspace/index.html`). Com ela, a prévia nunca abre:
  - servidor fora na abertura (e sem a lista guardada): a tela **"Sem ligação com o servidor"**, com "Tentar de novo". Ela tenta sozinha a cada 10 segundos e, quando o servidor responde, abre a tela de entrar;
  - a cópia aberta como arquivo (baixada): "Este arquivo é uma cópia do sistema. Abra o Play Space pelo ícone da loja ou pelo endereço do site";
  - o "ver a tela como" não aparece na conta e, mesmo forçado, não troca o papel.
- Quem já entrou no computador continua abrindo a lista guardada quando a internet cai (como na 1.40).
- A prévia do claude.ai (a página sem a marca) continua igual.

**Conferido:**
- **t472** (tela, com uma ponte que derruba o servidor; 11 conferências): servidor fora na abertura mostra "Sem ligação com o servidor", sem clientes de exemplo, sem menu e sem a conta; tenta de novo a cada 10 s; o servidor volta e a tela entra sozinha; a gestora entra e a conta não tem o "ver a tela como"; o toque forçado não troca o papel; com a lista guardada, o servidor fora abre a lista (nunca a prévia); a cópia baixada manda abrir pelo endereço; a prévia do claude.ai continua com o "ver a tela como"; sem erros na página nem no PHP. Na 3.62 o teste falha (a abertura sem servidor cai na prévia).
- **t469** (a festa e o cupom de entrada) continua passando.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Excel das contas a pagar: substituir a planilha anterior, todas pagas e pagar a importação (3.62)

Pedidos do dono (04/12): "dessa importação coloque todas contas como pagas" e "a planilha que eu mandar tem que substituir essa".

**O que era.**
- O "Anexar Excel" (3.61) só somava e atualizava: as contas da planilha anterior que não estavam na nova continuavam no sistema, a pagar.
- As contas entravam com a situação de cada linha. Para uma planilha de contas já pagas era preciso pagar uma a uma.
- Uma importação que já tinha entrado (o Excel da 3.61 ou a planilha do sistema anterior, 4.9) não tinha como ser paga de uma vez.

**O que mudou.**
- **Duas chaves na prévia do Excel** (a escolha fica guardada no aparelho):
  - **Substituir a planilha anterior** (já vem ligada): as contas que vieram de um Excel anterior e não estão no novo saem do sistema. A prévia mostra quantas saem e quais ("Saem do sistema"). Só saem contas que vieram do Excel: as lançadas à mão e as divididas entre as empresas ficam. Elas saem como "tirada" (com quem e quando), não são apagadas de vez. A mesma planilha anexada de novo não muda nada.
  - **Todas estão pagas**: todas as contas da planilha entram pagas (as novas e as que mudam), no dia do vencimento (a que vence depois de hoje, paga hoje). A prévia se refaz e mostra "entram pagas". Na conta dividida, as outras partes ficam pagas junto.
- **✓ Pagar importação** (no alto das Contas a pagar, só aparece quando uma importação ainda tem conta a pagar):
  - lista as importações (o Excel das contas a pagar e a planilha do sistema anterior), com quantas contas a pagar, o valor e as datas;
  - o dia do pagamento: **o vencimento de cada conta** (a que vence depois de hoje fica paga hoje) ou **hoje**;
  - "Marcar as 3 como pagas" paga todas de uma vez; a barra embaixo tem **Desfazer**, que volta a deixar a pagar só as que este toque pagou.

**Conferido:**
- **t471srv** (servidor, 18 conferências): a lista das importações; importação e origem erradas recusadas; pagar pelo vencimento e por hoje, e o Desfazer; a prévia de substituir não grava; substituir tira só as do Excel anterior (as manuais e as divididas ficam) e de novo não muda nada; a planilha anterior anexada de volta volta a valer; com a chave desligada nada sai; "Todas estão pagas", com as partes da conta dividida; a importação da planilha do sistema anterior; sem erros no PHP. Na 3.61 o teste nem roda (não existe pagar a importação).
- **t471ui** (tela, 12 conferências, no computador e no celular): a prévia com as duas chaves e as contas que saem; ligar "Todas estão pagas" refaz a prévia; a escolha guardada; "Atualizar" com 3 novas e 3 que saem; "✓ Pagar importação", a folha e o Desfazer; no celular cabe sem rolar para o lado; sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Contas a pagar: anexar o Excel, dividir entre as empresas, o comprovante fácil, o filtro por data e os custos por empresa (3.61)

Pedidos do dono (04/12): "no contas a pagar eu preciso que tenha uma opção de anexar Excel e atualizar os dados", "quero opção de dividir uma conta entre as empresas", "botão fácil anexar comprovante", "custo individual de cada empresa e seus sub segmentos", "no Finanças contas a pagar coloque uma opção de escolher o mês e a data, opção só o mês e só o dia se quiser" e "puxar todos os pagamentos, puxar só contas a pagar por data".

**O que era.**
- As contas a pagar entravam uma a uma. A importação da planilha (4.9) só trazia o histórico do sistema anterior; não havia como mandar o Excel das contas e atualizar o que já estava lançado.
- Uma conta paga por duas empresas (ex.: o aluguel meio Morumbi, meio Anália) tinha que ser lançada duas vezes, à mão, e o comprovante anexado nas duas.
- Para anexar o comprovante era preciso abrir a conta e achar o campo lá embaixo.
- As contas a pagar mostravam só as abertas (de todos os meses) ou as pagas de um mês. Não dava para ver um dia só, nem todas juntas.
- Não havia uma tela com o custo de cada empresa e dos seus segmentos.

**O que mudou.**
- **Filtro das contas a pagar.** Em cima da lista:
  - **A pagar / Pagas / Todas**: só as abertas, só as pagas (todos os pagamentos) ou as duas juntas (as abertas primeiro).
  - **Todas as datas / Por mês / Por dia**: sem data, um mês (com as setas) ou um dia só (o calendário).
  - "A pagar" e "Todas" filtram pelo vencimento; "Pagas" filtra pelo dia em que foi paga. A frase ao lado diz qual ("pelo vencimento" ou "pelo dia do pagamento").
  - O total embaixo segue o filtro ("Total devido no dia 24/12/2026", "Total pago em dezembro de 2026").
- **📎 Anexar Excel.** No alto das Contas a pagar:
  - aceita a planilha com as colunas de sempre (fornecedor, descrição, valor, vencimento, forma, grupo, empresa, segmento, centro de custo, situação, pago em; os nomes podem variar um pouco);
  - mostra antes uma **prévia**: quantas contas novas, quantas mudam (com o que muda: "valor R$ 120,50 → R$ 135,00"), quantas foram pagas, quantas estão iguais, e os avisos e erros por linha. Só grava ao tocar em "Atualizar";
  - acha a conta que já existe pelo código (coluna "Código", ex. PS-123), depois pelo fornecedor + descrição + mês, depois por uma parecida;
  - a mesma planilha anexada de novo não duplica nada;
  - nunca apaga e nunca "despaga" uma conta (se a planilha diz "aberta" e a conta já foi paga, ela continua paga e aparece o aviso);
  - fornecedor novo é cadastrado sozinho; grupo e empresa precisam ser os que já existem no sistema.
- **Baixar em Excel.** Baixa a lista do filtro de agora, com a coluna "Código". É só mexer na planilha e anexar de volta: o código faz atualizar a conta certa.
- **Dividir entre as empresas.** Na conta a pagar, a chave "Dividir entre as empresas":
  - já vem com Morumbi e Anália Franco, metade cada; dá para pôr outra empresa (até 12), escolher o segmento e dividir por valor ou por %;
  - mostra se as partes somam o valor da conta ("✓ As partes somam R$ 900,00"); se não somam, não deixa lançar;
  - vira uma conta para cada empresa, ligadas entre si ("Dividida · parte 1 de 2 · total R$ 900,00"). Na recorrente, cada mês vem dividido;
  - "Pagar as 2 partes juntas": paga todas de uma vez, com o valor pago repartido na mesma proporção;
  - um comprovante só vale para todas as partes, conferido com o valor da conta inteira;
  - "Tirar" pergunta se tira só esta parte ou todas.
- **📎 Anexar comprovante** direto na linha da conta (sem abrir nada): toca, escolhe a foto ou o PDF e pronto. O comprovante também aparece na folha "Pagar conta".
- **Custos por empresa** (aba nova, no menu das Finanças, para quem vê o financeiro):
  - o custo total do mês (ou do ano), a empresa que mais gasta e o investimento à parte;
  - uma barra por empresa e, em cada empresa, os segmentos (Play, Casa Tom...) com o valor e a %; tocando no segmento, abrem os centros de custo;
  - a tabela empresa × segmento, para comparar, e "Exportar Excel".
  - Conta as despesas do período, pagas e a pagar; a conta dividida conta cada parte na sua empresa.

**Conferido:**
- **t470srv** (servidor, 21 conferências): as partes que não somam são recusadas; a conta dividida vira uma por empresa, também na recorrente e ao editar; pagar as partes juntas reparte o valor (R$ 1.000,10 → R$ 600,06 + R$ 400,04); o comprovante vale para as duas partes; "Tirar" todas; a prévia do Excel não grava; a planilha de novo não duplica; a planilha mexida atualiza o valor, paga a conta e não despaga; os custos por empresa e segmento; os filtros por dia, por mês, pagas e todas; sem erros no PHP. Na 3.60 o teste nem roda (não existe a conta dividida).
- **t470ui** (tela, 18 conferências, no computador e no celular): os filtros A pagar / Pagas / Todas e Por mês / Por dia; o botão "Anexar comprovante" na linha; a prévia e o "Atualizar" do Excel; o Baixar em Excel com o código, mexido e anexado de volta; dividir entre as empresas (soma, % e valor); pagar as partes juntas; a aba Custos por empresa; sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A entrada na festa: o cupom sai e a festa da planilha não tem "a mais" (3.60)

Pedidos do dono (03/12): "Cupom de festa não está imprimindo na entrada. Preciso reimprimir para sair a notinha." e "as crianças que estão entrando estão aparecendo como adicional da festa".

**O que era.**
- Desde a 1.29, a entrada na festa pedia a sapateira e parava ali: o cupom de entrada não saía. Era preciso ir na ficha e tocar em Reimprimir.
- A festa trazida da planilha (3.37) não tem o número de crianças combinado (fica 0). O servidor já não marcava ninguém como "a mais", mas a tela contava todo convidado como "a mais": a gestora via "Festas com criança a mais · 3 crianças a mais do que o combinado (0) · Cobrar o adicional", e o relatório da festa marcava todos.

**O que mudou.**
- **O cupom da festa.** Depois da sapateira, sai o cupom de entrada (as duas vias, como na entrada normal). Com "imprimir direto", vai para a impressora sozinho. Fica guardado para Reimprimir.
  - No cupom: "Entrada 14:05 · festa de ALICE · convidado" (ou "aniversariante"), sem o preço da recreação avulsa (a festa não cobra o tempo).
  - Na festa da planilha (sem o cliente cadastrado): "festa PIRATAS · convidado" (o tema), sem "CLIENTE DA PLANILHA".
  - "Passar para a festa" (quem já estava no espaço) continua sem cupom novo.
- **A festa da planilha sem "a mais".** Sem o número combinado, nenhum convidado é "a mais":
  - a gestora não vê mais "Festas com criança a mais" para essa festa;
  - a faixa da festa e o atendimento mostram "3 convidados · sem número combinado (festa da planilha)", em vez de "3 de 0 convidados";
  - a folha da festa mostra Combinado "—" (festa da planilha: sem o número), e o relatório não marca ninguém;
  - a entrada não mostra o aviso "Passou do combinado".
  - O botão "Adicional de festa" continua na folha da festa, para quando a equipe precisar cobrar.
- As festas vendidas no sistema (com o número combinado) continuam iguais.

**Conferido:**
- **t468** (prévia): a entrada na festa pede a sapateira e depois mostra o cupom (2 vias, "festa de ... · convidado", a sapateira, sem preço); fica guardado para reimprimir; com "imprimir direto" vai para a impressora; a entrada normal continua com o cupom de sempre. Na 3.59, falham 4 dessas conferências.
- **t469srv + t469ui** (servidor e tela): uma festa da planilha de hoje e 4 crianças inventadas. 3 convidados entram sem "a mais" no servidor e no relatório; a gestora não vê "a mais"; a faixa e o atendimento dizem "sem número combinado"; o 4º convidado entra sem "Passou do combinado"; depois da sapateira sai o cupom (2 vias, "festa PIRATAS TESTE · convidado"); a folha da festa mostra Combinado "—" e ninguém "a mais"; sem erros na página nem no PHP. Na 3.59, falham 7 dessas conferências.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O link de pagamento no Controle de caixa das Finanças (3.59)

Pedido do dono (03/12): "no financeiro coloca também a opção de link de pagamento."

**O que era.** Desde a 2.51, o link de pagamento é uma forma de pagar no Play Space. Nas Finanças → Controle de caixa, ele só aparecia escrito no alto do cartão ("link de pagamento R$ X"), sem lugar para conferir.

**O que mudou.**
- No cartão de cada unidade, embaixo do **Dinheiro**, a linha **Link de pagamento**:
  - **No sistema:** as vendas pagas no link no dia.
  - **Recebido no link:** o valor que entrou, digitado à mão (do app ou do extrato do link). Salva sozinho, com quem lançou e quando. Cada mudança fica no histórico do caixa.
  - **Conferência:** "Falta lançar", "Sem link no dia", "Bateu" ou "Não bateu · Recebido R$ X a menos/a mais".
- Como o dinheiro, o link **só entra na situação do dia depois de lançado**. Os dias antigos não mudam de cor. Lançado e diferente, o dia fica "não bateu" nos últimos 14 dias.
- Nas **despesas** (contas a pagar), a forma de pagamento agora também tem **Link de pagamento**.

**Conferido:**
- **t467srv** (servidor): uma venda de pacote no link aparece em "No sistema"; sem lançar, a situação do dia não muda; lançado certo, "Bateu", com quem lançou; R$ 10 a menos (digitado com vírgula), "Não bateu" e o dia "não bateu"; o histórico guarda as duas mudanças; apagado, volta ao que era; outra forma qualquer é recusada; o PDF do caixa do dia continua saindo; a despesa paga no link guarda a forma; sem erros no PHP.
- **t467fin** (tela das Finanças): a linha embaixo do dinheiro com o valor do sistema; "Falta lançar"; digitado o valor certo, "Bateu" e "salvo ✓"; R$ 10 a menos, "Não bateu · Recebido R$ 10,00 a menos" e o cartão diz que 1 forma não bateu; aberta de novo, o valor continua; no celular cabe na largura; sem erros na página.
- Regressão: t465srv, t423srv (com a tela) e t461srv.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Quem vai sair?" na saída com mais de uma criança (3.58)

Pedido do dono (03/12): "Quando eu tô selecionando tem 2 crianças para dar saída, aí eu selecionei uma pacote e ela tá pedindo forma de pagamento. E eu quero dar saída só em uma."

**O que era.** Desde a 1.07, a Saída de uma criança abria a conta com todos os irmãos que estavam no espaço. Para dar saída em uma só, era preciso achar o "Tirar" na linha do irmão. Sem isso, o irmão (na avulsa) entrava na conta e a forma de pagamento aparecia.

**O que mudou.**
- No alto da conta, **"Quem vai sair?"**: um botão com check para cada criança do responsável que está no espaço, como o "Quem vai entrar?" da entrada.
  - Tocada a **Saída** de uma criança, **só ela vem marcada**. O irmão aparece desmarcado ("fica no espaço"). Um toque marca, e há o **Marcar todas**.
  - No **Devolveu** do carrinho, as crianças vêm **desmarcadas**: volta só o carrinho, a não ser que a atendente marque quem também vai sair. O dono já tinha reclamado antes que a devolução do carrinho "dava baixa na criança automático".
  - A última marcada não sai: "Marque pelo menos uma criança. Para não dar saída agora, feche esta tela."
- O **"Tirar"** na linha da criança sai quando há o "Quem vai sair?". O check faz isso. O "Tirar" continua na linha do carrinho.
- A conta, o total, a forma de pagamento e o botão ("Usar 1h das horas · dar saída de ...") seguem só as crianças marcadas.
- Fechada e aberta de novo em até 15 min (por exemplo, voltando de um pedido ao gestor), a conta volta com as mesmas marcadas.

**Conferido:**
- **t466** (prévia):
  - duas crianças do mesmo responsável no espaço. Na Saída da que tem pacote, só ela marcada; o irmão "fica no espaço"; sem o "Tirar"; sem forma de pagamento; o botão "Usar 1h das horas · dar saída de ...";
  - marcado o irmão, os dois entram (as horas do CPF cobrem os dois); desmarcado, volta a uma; a última não desmarca;
  - confirmada, só a primeira sai, e o irmão continua no espaço; a saída dele sozinho abre a saída simples;
  - no celular, sem rolar para o lado; sem erros na página.
- **t452** (prévia, carrinho):
  - no Devolveu do carrinho, as crianças vêm desmarcadas ("fica no espaço"), e só o carrinho volta;
  - na Saída da criança com o carrinho fora, o carrinho vem junto com o "Tirar", e só a criança sai.
  - (O passo A1, que procurava o "Tirar" na linha da criança, agora acha o check.)
- **t318** (servidor, três irmãos com "Pacote | Avulso"): com o "Marcar todas", os três entram na conta como antes. As outras falhas do t318 já aconteciam na 3.57; o teste é anterior às horas do CPF (2.11).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Outros do caixa que é produto vai para Produtos (3.57)

Pedido do dono (03/12), com a foto do Caixa do dia ("Outros · Pix R$ 100,00 · Crédito R$ 160,00 · 1 venda · R$ 260,00" circulado): "Junte esse outros no produto ... se for do produto".

**O que mudou.**
- No Caixa do dia (e na troca/lixeira por forma, nas devoluções e no PDF do dia), a venda que não é tempo, pacote, carrinho nem festa agora entra em **Produtos**, e não mais em **Outros**. Isso vale para:
  - o **"Outro item"** escrito à mão no atendimento (nome e valor digitados);
  - o **pacote futuro só com produtos** (sem horas);
  - a venda sem nome.
- Fica em **Outros** só um **serviço cadastrado em Ajustes** (Serviços) que não é tempo, carrinho nem festa.
- A regra é a mesma no servidor (`grupoDoCaixa` em lib.php) e na prévia (`grupoCxPrevia`). As vendas antigas também mudam de lugar, porque o caixa é montado na hora a partir das vendas.

**Conferido:**
- **t465srv** (servidor): um atendimento com "Outro item" de R$ 260 (Pix 100 + crédito 160) entra em Produtos (R$ 260, Pix 100, crédito 160, 1 venda) e Outros não muda; a linha do crédito na troca de forma diz Produtos; `grupoDoCaixa` direto: item escrito, sem nome e pacote futuro sem horas → produtos; pacote futuro com horas → pacotes; produto e produto do pacote → produtos; carrinhos, festa e tempo como antes; serviços de Ajustes → outros; sem erros no PHP.
- **t465** (prévia): versão 3.57 e as mesmas regras em `grupoCxPrevia`; sem erros na página.
- Regressão: t418srv (pacote futuro / fiado e caixa) e t461srv.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Cortesia para o operador, o Histórico de cortesias e a lixeira (3.56)

Pedido do dono (02/12): "o cortesia, ele pode aparecer para o operador, tá? Só que ele só pode ser liberado com a senha do gestor ou autorização do gestor. Cria um botão do histórico de quem eu dei cortesia e uma opção de excluir essa cortesia ... tem lá a opção histórico de cortesia e uma lixeirinha para mim tirar a cortesia."

**O que mudou.**
- O botão **Cortesia** da tela inicial aparece **para todos**. O operador escolhe o cliente, as horas e o motivo, e então:
  - **Pedir ao gestor**: o pedido vai para a tela do gestor (e o aviso no celular). Quando o gestor libera, as horas entram no saldo.
  - **Liberar com a senha**: com a senha do gestor, as horas entram na hora.
  - Sem a senha certa, nada entra. A cortesia direta (sem pedido) continua só do gestor.
- No alto da folha da Cortesia, o botão **Histórico de cortesias**: quem ganhou (o responsável e a criança), as horas, o motivo, o dia, quem deu (e "pedida por ... · liberada por ..." quando veio de um pedido). Um toque no cliente abre o histórico dele. O operador vê o histórico da unidade dele; o gestor vê todas.
- A **lixeira** (só o gestor) tira a cortesia, com o motivo: as horas saem do saldo, a cortesia sai do caixa (linha Cortesias) e fica no histórico do cliente ("Cortesia de 5h tirada (dada em 02/12 às 17:04) · saem 5h do saldo · Motivo: ... · por CAMILA") e nos Cancelamentos.
  - Se as horas já foram usadas (no todo ou em parte), a linha mostra "USADA" no lugar da lixeira e o servidor recusa.
  - Embaixo, em vermelho, a lista **Cortesias tiradas** (quem tirou, o motivo, o dia em que tinha sido dada).
- Servidor: as ações novas `cortesias` (a lista) e `cortesia_tirar` (a lixeira, só o gestor; usa o mesmo cancelamento de venda, sem o prazo de 7 dias).

**Conferido:**
- **t464srv** (servidor): a atendente não dá a cortesia direto (403); o pedido fica esperando sem horas; com a senha errada nada entra; com a senha do gestor as 5h entram; o gestor libera o pedido (2h) e dá 1h direto; o histórico traz as 3 (com "pedida por ANA" na que veio do pedido); a atendente vê o histórico mas não tira (403); sem motivo não tira; o gestor tira (as 5h saem, a venda sai, o registro "Cortesia de 5h tirada ... por CAMILA", a lista de tiradas); tirar de novo dá 404; com as horas usadas, "não dá para tirar" (409); uma venda paga não sai pela lixeira da cortesia; sem erros no PHP.
- **t464** (prévia): o botão para o gestor e para a atendente; o Histórico de cortesias no alto; o gestor dá 2h, vê na lista com a lixeira, tira com o motivo (o saldo volta e aparece em "Cortesias tiradas"); a atendente vê "Pedir ao gestor" e "Liberar com a senha"; o pedido fica esperando; a senha errada não libera; a senha do gestor libera 3h; a atendente vê o histórico sem a lixeira; no celular sem rolar para o lado; sem erros na página.
- Regressão: t460srv, t461srv e t445srv.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O comprovante sem o nome da atendente (3.55)

Pedido do dono (01/12): "no comprovante que sai tanto para o cliente, tanto para a loja, tá saindo o nome da atendente. Eu não quero que saia mais."

**O que mudou.**
- O rodapé do comprovante (via da loja e via do cliente) **não traz mais "Atendente NOME"**. Fica só o **número da venda** (ex.: "Venda nº 4321") e, quando a venda foi corrigida, "valor corrigido".
- Vale para todos os comprovantes do sistema (todos usam o mesmo rodapé), da Play e da Casa Tom.
- A **reimpressão** de um cupom guardado antes da 3.55 também sai **sem** a atendente.
- Nada muda no sistema: quem atendeu continua registrado nas vendas, nas comissões e nos relatórios internos. Só não vai mais para o papel.

**Conferido:**
- **t462** (prévia): o comprovante de venda sem a atendente (rodapé "Venda nº 4321"; com a correção, "Venda nº 4321 · valor corrigido"); o cupom de entrada com as duas vias sem a atendente; a prévia na tela; a reimpressão de um cupom antigo ("Venda nº 77 · Atendente ANA") sai só com "Venda nº 77"; sem erros na página.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A lixeira no caixa por forma (3.54)

Pedido do dono (30/11), com a foto da lista "Crédito · R$ 3.900,00" do caixa: "coloca tipo uma lixeirazinha aí e que quando algum gestor exclui, todos recebem a mensagem, tipo, igual uma notificação. Saldo excluído, Samara, tanto, por José. E isso fica também no histórico, tipo, em vermelhinho mais destacado." E depois: "Além de poder só o gestor que exclui forma de pagamento, pedir a senha também."

**Onde fica.** Na lista do caixa por forma (Pix, Crédito, Débito, Dinheiro...), cada linha ganhou uma **lixeira vermelha** do lado.
- Só o **gestor** vê a lixeira. A equipe vê a lista como antes.
- Pede sempre o **motivo** e a **senha do gestor**, mesmo para o gestor que já está logado.

**O que acontece.**
- Uma venda (pacote, carrinho, produto): a venda **sai** e o que foi pago **sai do caixa**. A tela diz o que devolver ao cliente.
- Uma linha de **recreação**: sai a recreação **da visita toda**.
  - Se a criança ainda está no espaço, fica **sem cobrança até a saída** (como na 3.53).
  - Se a visita já acabou, a recreação e o pagamento saem e o **saldo de horas não muda**.
- **Festa** não sai por aqui: cancele pela própria festa.
- **Todas as telas** recebem o aviso vermelho **"Saldo excluído"**: "RESPONSÁVEL (CRIANÇA) · R$ X · forma · por NOME · Motivo: ...". O aviso fica até tocar em **OK** e não volta ao recarregar. Os celulares com as notificações ligadas recebem também.
- No **histórico do cliente**, o cancelamento fica **em vermelho**, com a etiqueta "🗑 Saldo excluído do caixa · R$ X · por NOME".
- Fica nos cancelamentos, com o motivo e quem excluiu.

**Conferido:**
- **t461srv** (no servidor): a atendente não exclui (nem com a senha); o gestor sem a senha, com a senha errada ou sem motivo não exclui; com a senha a venda e o pagamento saem do caixa; o aviso "Saldo excluído · SAMARA ... · R$ 420 · por CAMILA" chega no pulso; o histórico marcado; a recreação de quem está no espaço e a de uma visita que já saiu (o saldo de horas não muda); a mesma linha não sai duas vezes; sem erros no PHP.
- **t461** (a tela): a lixeira só para o gestor, a folha com o motivo e a senha (sempre), a linha some da lista, o aviso vermelho na tela da atendente, o OK fecha e não volta, o histórico em vermelho e o aviso cabe no celular.
- t460srv, t458srv e t445srv.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Excluir a recreação da visita (3.53)

Pedido do dono (30/11), com a foto do histórico de uma criança no espaço ("RECREAÇÃO avulsa · até agora 1h · Crédito · R$ 160"): "coloca um botão aí para mim poder excluir essa recreação e quando eu excluir ela sai do caixa". Na pergunta sobre o tempo que a criança continua no espaço, ele escolheu **"Não cobra mais nada"**.

**Onde fica.** No histórico do cliente, a linha "RECREAÇÃO avulsa · até agora ..." da criança que **está no espaço** ganhou a **lixeira vermelha**. O tempo além do pacote também conta.
- O **gestor** exclui direto.
- A **equipe** exclui com a **senha do gestor**, que fica no nome dele.

**O que acontece.**
- Pede o **motivo**.
- A recreação desta visita **sai**. O que foi pago **sai do caixa**, e a tela diz quanto e em que forma devolver ao cliente (ex.: "devolver ao cliente: Crédito R$ 160").
- Fica nos **cancelamentos** e na linha do dia, com o motivo.
- A criança **continua no espaço sem cobrança até a saída**: o tempo não vira cobrança nova. Na lista aparece "Recreação avulsa · sem cobrança nesta visita".
- A folha da saída mostra **"RECREAÇÃO · sem cobrança"** e total R$ 0. A saída **não tira horas** do saldo.
- A próxima visita volta a cobrar normal.
- A saída que **já foi feita** não tem esta lixeira: ela se exclui nos Finalizados do dia, como antes.

**Conferido:**
- **t460srv** (no servidor): a recreação de 1 h paga no crédito; a atendente sem a senha e com a senha errada não exclui; sem motivo não exclui; com a senha do gestor sai a recreação e o pagamento, fica no cancelamento e na linha do dia; mais 1h30 no espaço sem cobrança nova; a saída sem debitar e sem cobrar; depois da saída a lixeira não vale; a visita seguinte cobra normal; sem erros no PHP.
- **t460** (a tela, na prévia): a lixeira na linha, a folha (motivo e senha), a exclusão (devolver no crédito, cancelamento, a linha some), sem cobrança nova e a folha da saída "sem cobrança" com R$ 0.
- t445, t448, t458srv, t459 e t457.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A trava do pedido duplicado (3.52)

Pedido do dono (30/11): "coloca uma trava no sistema para mim, que é a seguinte. Eu não posso gerar dois pedidos para a mesma pessoa com o mesmo valor e mesma quantidade de horas, sem pedir ao gestor. Aí tem que avisar para o gestor. Pedido duplicado, entendeu? Em vermelho."

**Quando trava.** Na hora de registrar a venda de um **pacote de horas** (no atendimento, no "Vender pacote" ou na saída), o sistema confere se o **mesmo cliente** já comprou **hoje** um pacote com as **mesmas horas** e o **mesmo valor**.
- "Mesmo cliente" é o mesmo CPF do responsável: vale para a criança e para os irmãos.
- O valor que conta é o valor cheio do pacote. Se a venda de antes teve desconto, ou se o pacote foi dividido em horas + produto, o desconto e a parte do produto voltam para a conta.
- A venda de ontem não conta. Outro valor (por exemplo, 5h por R$ 420 e depois 5h por R$ 480) ou outras horas também não. Festa, recreação avulsa, produto e carrinho ficam de fora: só pacote de horas.

**A atendente.** A venda não sai. Aparece no pagamento a caixa vermelha **PEDIDO DUPLICADO**, que mostra a venda de antes (o pacote, as horas, o valor, a hora e quem vendeu). Ela tem três caminhos:
- **"Pedir ao gestor":** o pedido vai para o gestor, com o aviso no celular. A caixa mostra "Pedido enviado ao gestor" e a venda fica travada até ele responder.
- **A senha do gestor** digitada ali: libera na hora.
- **"Não vender":** fecha a caixa sem registrar.

Liberado, a caixa fica verde ("Liberado por ...") e **"Registrar a venda"** registra. A liberação vale **uma vez**, por 30 minutos. Negado, a venda não sai.

**O gestor.**
- O pedido chega **em vermelho**: o cartão em foco tem o título "Pedido duplicado" em vermelho, e nas Aprovações o cartão é vermelho, com a etiqueta **PEDIDO DUPLICADO** e o botão "Liberar a venda repetida".
- Quando é o próprio gestor que vende de novo, a caixa vermelha aparece para ele também, com **"Vender de novo mesmo assim"** e "Não vender".

**No servidor** quem confere é o servidor (a tela não tem todas as vendas do dia): a resposta da venda traz os dados da venda de antes e a tela mostra a caixa. Na prévia, a tela confere sozinha.

**Conferido:**
- **t458srv** (no servidor): o gestor trava e confirma; outro valor e outras horas passam; a atendente trava, inclusive no irmão (mesmo CPF); o pedido fica pendente e a venda continua travada; liberado, a venda passa e o pedido fica usado; a mesma liberação não vale de novo; negado não passa; a senha do gestor libera na hora; o pacote dividido conta pelo valor cheio; a venda de ontem não trava; sem erros no PHP.
- **t458** (a tela com o servidor): a caixa vermelha da atendente, o pedido em vermelho no foco e nas Aprovações do gestor, a caixa verde depois de liberar, as vendas gravadas, a caixa do gestor, o celular e o "Não vender".
- **t459** (a prévia), t445, t448 e t457.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os Ajustes em grupos com o minimizar, e o "Tirar pacote" (3.51)

Pedidos do dono (30/11):
- "eu quero um botão no pacote, depois que o pacote tem que estar selecionado na venda, que pode mandar uma tirar e manda uma solicitação para o gestor tirar para ele aprovar". Na pergunta, ele escolheu o caso do **pacote já pago (cancelar)**.
- "eu quero um botão de minimizar no menu da PlaySpace lá nas configurações e também quero que você reorganize o menu, tá muito bagunçado, tem muito espaço livre à toa".

**O "Tirar pacote".**
- **No histórico do cliente**, em cada pacote de horas comprado: o botão **"Tirar pacote"** (gestor) ou **"Pedir para tirar o pacote"** (equipe). Ele usa o cancelamento da venda que já existia: a folha mostra o pacote, quanto **devolver ao cliente** (pela forma que ele pagou) e quantas **horas saem do saldo**. Ela pede o motivo (o primeiro atalho é **"Pacote lançado errado"**) e o nome da atendente.
- **A equipe** manda o pedido: ele aparece nas Aprovações do gestor, com o motivo e o nome. Aprovado, a venda sai e as horas saem do saldo. Também dá para tirar na hora com a senha do gestor.
- **O gestor** tira na hora. A venda sai da conta e fica na lista de conferência (cancelamentos), com o motivo e quem tirou.
- **Na tela de saída** (sozinha ou em conjunto), quem tem horas ganha o link **"Tirar um pacote já pago"**, embaixo do "Adicionar serviços". Ele abre o histórico do cliente, onde fica o botão.
- **O pacote lançado na própria saída** (o que ainda vai ser pago ali) ganha o botão **"Tirar pacote"** ao lado do valor. Um toque pergunta no aviso de baixo e manda o pedido ao gestor (o gestor tira na hora). Enquanto espera, a linha mostra "esperando o gestor", com "cancelar o pedido".

**Os Ajustes.**
- Os quadros ficam em **assuntos com título**: A loja e a equipe · Horas, serviços e pacotes · Metas e relatórios · Cupom e impressão · Clientes · Festas · Instagram e WhatsApp · Dados e segurança. Um quadro novo, que ainda não tem assunto, vai para "Outros".
- **Cada quadro abre e minimiza** tocando no título ou na setinha. Minimizado, ele mostra só o título e uma linha do que tem dentro (ex.: "Regra das horas: tolerância, cancelamento e horas do pacote").
- **Começa tudo minimizado.** Em cima ficam **"Minimizar tudo"** e **"Abrir tudo"**. Cada aparelho lembra o que deixou aberto, mesmo depois de mexer numa regra (a tela se refaz).
- **Sem espaço livre à toa:** os quadros não esticam mais até a altura do vizinho. No computador, a tela de Ajustes minimizada caiu de cerca de 6.800 px para cerca de 1.300 px de altura.
- **Os atalhos** que levam a um quadro ("Unidades", a meta) já abrem o quadro. A meta e o e-mail, que se refazem sozinhos, continuam com o minimizar.

**Conferido:** t457 (no computador, no iPad e no celular: os grupos, tudo minimizado com o resumo, nenhum quadro alto, a altura da tela, abrir e minimizar, lembrar, "Abrir tudo" e "Minimizar tudo", o atalho das unidades, a meta e o e-mail refeitos; o botão e a folha para o gestor e para a atendente; o gestor tirando de verdade: as 5h saem do saldo; o link na saída abrindo o histórico), t445 e t448.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A aba Festas do mês redistribuída (3.50)

Pedido do dono (29/11), com a foto da aba no iPad: "essa parte aí você precisa consertar, tá? No site, os campos estão mal distribuídos".

**Como ficou.**
- **No alto:** o mês com as setas à esquerda e as unidades à direita (Todas · Anália Franco · Morumbi), cada nome numa linha só (antes "ANÁLIA FRANCO" quebrava em 2 linhas).
- **4 números do mesmo tamanho:** Festas (e quantas estão sem os custos), Vendido (e os upgrades, ou a média por festa), **Custos** (novo) e **Lucro real** em verde, com a **margem** em %. No celular, 2 a 2.
- **A lista em colunas**, com o nome de cada coluna no alto: **Data · Festa · Vendido · Custos · Lucro**. Os valores ficam um embaixo do outro, alinhados. O lucro de cada festa vem com a margem em %; sem os custos, "falta lançar".
- **A festa da planilha** (que não tem o nome do aniversariante) mostra a **unidade** no título, com a etiqueta "planilha", e embaixo quem vendeu (antes era "Festa da planilha" + "planilha" repetido). A festa vendida no sistema mostra o aniversariante e, embaixo, a unidade, quem vendeu, o tema e a hora; os upgrades continuam em vermelho embaixo.
- **"Importar a planilha das festas"** desceu para o pé da aba.
- **No celular:** a festa em cima e os 3 valores embaixo dela, cada um com o seu nome.

**Conferido:** t455 (no iPad, no computador e no celular: as unidades sem quebrar nem encostar, os 4 números, as 9 festas sem valor cortado e sem rolar para o lado, as colunas alinhadas, a festa da planilha e a do sistema, o botão de importar) e t445.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A hora da faixa na letra do valor, sem círculo (3.49)

Pedidos do dono (29/11), olhando a 3.48: "diminui um pouquinho ... uns 2 graus aí da fonte. A hora.", "faz na mesma fonte do valor" e "tira o círculo também".

**Como ficou (só a Play).** Na faixa da via, a hora fica à direita **sem o círculo**, com a **mesma letra do valor do total** ("Total pago no Pix R$ 80,00"): 15 px, negrito, Arial. No Compacto e no Econômico, 13 px, como o valor do total neles. O nome da via continua em cima e a data pequena embaixo dele. A Casa Tom fica como na 3.46.

**Conferido:** t454 (a hora com a mesma letra do valor do total, sem borda; cabe nos 72 mm nos 3 tamanhos; a entrada com 2 vias; a nota no cupom), t448 e t445.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A hora circulada no cupom da Play e a nota fiscal no cupom (3.48)

Pedidos do dono (29/11): "deixa a hora em mais evidência, deixa ela circulada ... um pouco maior ... na casa tom não precisa, só no play" e "eu quero que saia o QR Code da nota fiscal, as informações da nota fiscal no cupom fiscal, se eu quiser imprimir o cupom fiscal em vez da nota fiscal quando eu colocar para imprimir".

**A hora circulada (só a Play).** Na faixa da via (VIA DE ENTRADA, VIA DO CLIENTE, VIA DE SAÍDA, DEVOLUÇÃO...), a hora vai grande (24 px) dentro de um círculo, à direita; o nome da via fica em cima e a data pequena embaixo dele. No Compacto e no Econômico, o círculo com 19 px. O cupom da **Casa Tom** continua como na 3.46 (a data e a hora em negrito, sem círculo). As horas das linhas (Entrada **14:00**, Saiu, voltou) continuam em negrito, maiores.

**A nota fiscal no cupom.** Na nota emitida (a folha da nota) e na nota da compra, os botões agora são **Imprimir a nota** (o PDF de sempre) e **Imprimir no cupom** (também na tela da nota do governo). O "Imprimir no cupom" manda para a impressora do cupom (80 mm) o resumo da NFS-e:
- quem prestou: nome, CNPJ, inscrição municipal, município (com a logo);
- "NOTA FISCAL DE SERVIÇO ELETRÔNICA · NFS-e", o número, a data e a hora;
- o tomador (nome e CPF/CNPJ), o serviço (com o código) e a descrição;
- o valor do serviço, o ISS e o total;
- o **QR Code** da consulta no site do governo (o mesmo do PDF), na resolução da impressora, e a **chave de acesso**;
- os avisos: nota cancelada (sem QR), exemplo ou ambiente de teste.
A nota oficial continua sendo a do governo; o cupom é o resumo dela, com o QR para o cliente conferir.

**Conferido:** t453 (o círculo nas 2 vias da Play e não na Casa Tom; cabe nos 72 mm nos 3 tamanhos; a entrada continua com 2 vias; os botões da nota; "Imprimir no cupom" manda 1 cupom com o QR pronto e todos os dados; o QR do cupom impresso a 203 pontos por polegada foi lido de volta e abre a consulta da nota), t448, t445 e t452 (a baixa separada: ver abaixo).

**Conferido também (pergunta do dono: "quando eu dou baixa num carrinho, tá dando baixa na criança automático"):** no Devolveu do carrinho, quando o responsável tem criança no espaço, abre a conta do responsável com tudo junto (as crianças dele e os carrinhos). Cada linha tem o **Tirar**: tirando as crianças, só o carrinho é devolvido e elas continuam no espaço. Do mesmo jeito, na Saída da criança, o **Tirar** no carrinho deixa o carrinho fora. t452 conferiu os dois casos (com 2 irmãs no espaço e um fusquinha fora).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Pacotão: a comemoração do pacote de 30 horas (3.47)

Pedido do dono (29/11): "faça uma animação quando vender mais de 30 horas, um efeito especial. Algo muito ... O de 10 é foguetinho. Me dê sugestões pro de 30. Mas já pode fazer."

**Quando.** A venda com pacote de **30 horas ou mais** (somando os pacotes da mesma venda). De 10 a 29 horas continuam os foguetinhos de sempre; abaixo de 10, nada.

**Como é (uns 7 segundos).**
- a tela escurece e dois holofotes varrem de um lado para o outro;
- o **foguete gigante** cruza a tela, do canto de baixo até o meio, e explode: clarão, a tela treme e voa ouro para todo lado;
- aparece a **coroa de ouro** balançando, com raios girando atrás, o **"PACOTÃO!"** letra por letra e o recado "Pacote de 30 horas vendido!" com o nome do cliente;
- os dois cantos de baixo disparam **canhões de confete** (duas rajadas), caem **estrelas e moedas de ouro** e estouram **fogos**.

Como os foguetinhos, não segura nada: a tela continua por baixo e dá para tocar nela. No celular, menos confete. Com os bonequinhos quietos (Ajustes → Aparência → Bonequinhos neste aparelho: Quietos, ou o Automático num computador com as animações do Windows desligadas), só a coroa e o recado, parados, por uns 4 segundos.

**Para ver sem vender:** Ajustes → Aparência → **Comemoração da venda de pacote**: "Ver a de 10 horas" e "Ver a de 30 horas (Pacotão)".

**Conferido:** t450 (qual comemoração em cada venda: 9h, 10h, 29h, 30h, 20h + 10h e 50h; o foguete, a explosão, a coroa, o recado com o nome, os confetes, a chuva e os fogos; não segura a tela; some sozinho; quieto; o botão dos Ajustes; o celular), t449 e t445.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A hora em destaque e o jeito de tirar a data, o site e a margem branca (3.46)

Pedidos do dono (29/11), com a foto do cupom da Casa Tom impresso: "você tá vendo essa margem branca? Eu quero tirar ela ... Como é que eu faço para tirar esse site ... Se você já quiser subir a configuração também para o sistema" e "no comprovante é importante aumentar a fonte do horário. Tipo, deixa ele mais destacado."

**A hora em destaque.** Em todo cupom (entrada, as 2 vias, saída, devolução, carrinhos), a hora vai maior e em negrito forte:
- na faixa da via, ao lado da data: **28/11/2026 14:00** (a hora com 17 px, a data continua com 11,5 px);
- nas linhas: "Entrada **14:00**", "Entrada **12:30** · saída **14:00**", "Saiu **13:20** · voltou **14:00**", "Saída **13:00** · devolver até **13:30**" (a hora 1,35 vez maior que o texto).
No Compacto e no Econômico, a hora da faixa com 14 px. Tudo cabe nos 72 mm do papel.

**A data, o site e a margem branca.** Vêm do Chrome, não do Play Space: nenhum site consegue desligar sozinho os cabeçalhos e rodapés do Chrome. Em **Ajustes → Cupom impresso → "Tirar a data, o site e a margem branca do cupom"**, uma vez em cada computador que imprime:

1. **A data e o site (Windows):** o botão **Tirar a data e o site** baixa o arquivo `Play Space - tirar data e site do cupom.reg`. Abrir o arquivo e responder **Sim** (o Windows pode pedir a senha de administrador). Ele liga a regra `PrintHeaderFooter` desligada do Chrome e do Edge (no Registro, em `HKEY_LOCAL_MACHINE\SOFTWARE\Policies\Google\Chrome` e `...\Microsoft\Edge`). Depois, fechar e abrir o Play Space pelo ícone: o Chrome e o Edge desse computador não imprimem mais a data, o título, o site nem o "1/1", com ou sem a impressão direta. O Chrome passa a mostrar "Gerenciado pela sua organização": é por causa dessa regra.
2. **A margem branca:** fechar o Play Space e abrir o **Ajuste da impressão** (o arquivo que abre o Play Space sem a impressão direta). Imprimir um cupom de teste e, em **Mais configurações**: **Margens: Nenhuma** e **Escala: Padrão** (no Mac, desmarcar também **Cabeçalhos e rodapés**). O Chrome guarda essa escolha para a impressão direta.

Para a data e o site voltarem: o link **baixar o arquivo que desfaz o passo 1** (`Play Space - voltar data e site do cupom.reg`, que apaga a regra).

Se ainda sobrar papel em branco no fim do cupom depois dos 2 passos, é a configuração da impressora no Windows (Impressoras → a impressora do cupom → Preferências de impressão: o tamanho do papel e a densidade).

**Conferido:** t449 (a hora em destaque nos 5 cupons, o tamanho no Normal, Compacto e Econômico, nada passa dos 72 mm, a faixa numa linha só, o cupom de teste impresso, os 2 arquivos .reg no formato do Editor do Registro), t448 (o cupom de Natal) e t445.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os desenhos do cupom de Natal mais escuros (3.45)

Pedido do dono (29/11), com a foto do cupom de Natal impresso na Bematech: "tem como deixar o ursinho e o play space ali mais escuro, fazer com que ... fique mais detalhado nessa impressora de cupom?"

**A causa.** Na 3.42 cada desenho ia com o dobro de pontos da impressora. Na hora de imprimir, o Chrome reduzia pela metade e o traço fino virava **cinza**; a impressora térmica não imprime cinza, então pontilha e o desenho sai claro e apagado.

**Como ficou.**
- Cada desenho já vai na **resolução exata da impressora** (8 pontos por mm): o de cima com 64 mm (512 pontos), o da assinatura com 28 mm (a rena) e 30 mm (o soldadinho), os flocos com 22 mm. 1 ponto do desenho = 1 ponto da impressora.
- Só **preto puro ou branco**, nada de cinza, e o corte do preto mais generoso: o sombreado leve também sai preto, e o traço fica mais firme.
- Na impressão, o desenho vai sem suavizar (cada ponto preto ou branco).
- O desenho de cima ficou um pouco maior (64 mm, antes 60 mm). No Compacto, 48 mm.

**Se ainda sair claro:** no Windows, Impressoras → Bematech MP-4200 TH → Preferências de impressão, aumentar a **densidade** (ou "intensidade") da impressão. Isso escurece tudo o que a impressora imprime.

**A data e o endereço do site no cupom** (na foto, em cima e embaixo): é o Chrome. Ajustes → Cupom impresso → "A data, o endereço do site e o papel em branco no cupom" → Ajuste da impressão: Margens **Nenhuma** e **desmarcar** "Cabeçalhos e rodapés".

**Conferido:** t448 (o t446 com os tamanhos novos: Ajustes, amostra, teste da Play e da Casa Tom com as 2 vias, altura da página, Compacto, Econômico, entrada de verdade, reimpressão, celular), t445 e o PDF que vai para a impressora: cada desenho dentro dele com 203 pontos por polegada (a resolução da impressora), sem suavizar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O GitHub novo do Play Space: playsp223/playspace (3.44)

Pedido do dono (29/11): "eu preciso trocar de GitHub".

**Por quê.** O repositório antigo (simplificandoeduca/simplificando-site, que também guarda o site do Simplificando) ficou **privado** em 29/11, por volta de 01h32. O servidor da loja busca as versões novas no GitHub sem senha, então só enxerga repositório **público**: parou na 3.41 e não via a 3.42 nem a 3.43.

**Como ficou.** O Play Space tem agora um repositório só dele, **público**: **https://github.com/playsp223/playspace** (conta playsp223). Nele vão só as partes do Play Space: a pasta `playspace/` (o que vai para o servidor), `src/playspace.html` (a tela), `tools/build_playspace.py`, o site "Play Space no Palco" (`palco/` e `tools/build_palco.py`) e este documento. Nada do Simplificando, nenhuma senha, nenhum dado de cliente. Da 3.44 em diante, o botão de atualizar (e a atualização sozinha dos outros computadores) busca as versões no ramo `main` de **playsp223/playspace**.

**A primeira vez (só uma).** O servidor que está na 3.41 ainda procura no repositório antigo, que ficou privado (e a 3.44 não está lá: o acesso a ele foi perdido na troca). Então, no painel da hospedagem (cPanel → Gerenciador de Arquivos), abrir `atualizar.php` da pasta do Play Space e trocar a linha `const REPO = 'simplificandoeduca/simplificando-site';` por `const REPO = 'playsp223/playspace';` e a linha `const RAMOS = ['main', 'claude/determined-tesla-vn2e2k'];` por `const RAMOS = ['main'];`. Salvar e tocar no número da versão → "Atualizar agora".

Daí em diante, tudo atualiza pelo GitHub novo.

**Conferido:** a 3.44 montada e conferida (sintaxe da tela e do atualizar.php); no repositório novo, o "ver" do atualizar.php enxerga a v3.44 e o pacote do GitHub traz a pasta playspace/ inteira.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A lista que não rolava (3.43)

Pedido do dono (29/11), com a foto do Caixa → Crédito do dia 28/11 na Anália Franco (58 pagamentos): "não tá rolando".

**A causa.** As folhas (as janelas que abrem por cima da tela) rolam por inteiro. A lista de dentro (o quadro branco com as linhas) encolhia até caber na folha e o resto ficava escondido, sem barra e sem rolar: no Crédito com 58 pagamentos só apareciam uns 10, com o total embaixo.

**Como ficou.** A lista fica do tamanho dela e a folha rola (roda do mouse, barra ou o dedo no celular) até o último pagamento e o total. Vale para todas as folhas com lista: as formas de pagamento do Caixa, os cupons, as reimpressões e as outras.

**Conferido:** t447 (a folha do Crédito com 58 pagamentos no notebook 1366×768, na tela 1920×1080 e no celular: a lista inteira, rolando até o 58º e o total) e as regressões t446 e t445.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom de Natal: o modelo "Especial de Natal" no cupom impresso (3.42)

Pedido do dono (29/11): "sobe essa especial de Natal pro sistema pra mim fazer um teste de impressora. Vamos ver se a impressora vai imprimir tudo bonitinho. Deixa ela como trocar a opção lá no cupom ... dentro de configuração pra mim tentar emitir assim."

**Onde escolher.** Ajustes → **Cupom impresso** → **Modelo do cupom**: **Normal** (o de sempre) ou **Especial de Natal**. Só o gestor muda; vale para todos os computadores (fica guardado no servidor). A amostra logo abaixo já mostra o cupom no modelo escolhido.

**Como fica o cupom de Natal.**

- **No alto**, no lugar da logo: na Play Space, o castelo de blocos com neve, a guirlanda na porta e o ursinho de gorro de Papai Noel pendurando o pisca-pisca entre as torres; na Casa Tom, os blocos **T O M** embrulhados como presentes, com o soldadinho amarrando o laço. Embaixo do desenho, a faixa **"Feliz Natal"**. O nome da loja e a unidade continuam escritos embaixo, como sempre.
- **Na linha da assinatura** (a via da loja): no cantinho direito, a rena de cachecol puxando o trenó com o presente (na Casa Tom, o soldadinho marchando com a bengala doce: "Um, dois... Feliz Natal!"). O espaço de assinar fica livre à esquerda, com a altura do desenho.
- **Na via que não tem assinatura** (a do cliente, o comprovante de pagamento): o mesmo desenho no fim.
- **No fim de todas as vias:** três flocos de neve.
- Todo o resto do cupom (os dados, a tabela, o total, o aviso) é igual ao Normal.

**Para a impressora.** Os desenhos vão só em preto (a impressora térmica não imprime cinza nem cor), em 2 pontos para cada ponto da impressora, para sair nítido no papel de 80 mm. A impressão espera os desenhos ficarem prontos antes de medir o tamanho da página e imprimir. No tamanho **Compacto** o desenho de cima fica menor; no **Econômico** os desenhos não saem (gasta menos papel).

**Para testar.** Em Ajustes → Cupom impresso: **Imprimir um cupom de teste** (o da Play Space) e o botão novo **Teste da Casa Tom** (o mesmo cupom com o desenho da Casa Tom). Os dois saem com as duas vias.

**Reimpressão.** O cupom guardado leva só a marca do desenho (não a imagem inteira); ao reimprimir, os desenhos voltam.

**Conferido:** t446 (o Modelo do cupom nos Ajustes; a amostra com o castelo, a rena na linha da assinatura e os flocos; o espaço de assinar livre; o cupom de teste e o da Casa Tom com as 2 vias e os desenhos prontos na hora de imprimir; a página com a altura certa; Compacto e Econômico; o modelo guardado no servidor; a entrada de verdade; o cupom guardado só com a marca do desenho; a reimpressão com os desenhos; a volta ao Normal; o celular) e a regressão t445. O cupom foi conferido também como a impressora recebe, em 203 pontos por polegada e só preto.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom que não sai: o aviso com "Imprimir agora" (3.41)

Pedido do dono (29/11): "o cupom do Anália Franco não tá imprimindo quando eu dou entrada ... e nem quando eu dou saída, só o reimprimir. No Morumbi funciona, no Anália não" · "é em uma máquina específica. Eu não sei se a impressora está com erro, mas tem que aparecer uma mensagem de erro que não imprimiu. Mas nem dá a opção de imprimir?"

**A causa mais provável.** Cada computador guarda o seu jeito de imprimir (Ajustes → Cupom impresso: **Mostrar o cupom**, **Imprimir sozinho** ou **Não imprimir**). No "Não imprimir", a entrada, a saída e a devolução não mostravam nada: nem o cupom, nem um aviso. O **Reimprimir** não olha esse ajuste, por isso só ele funcionava. O ícone da área de trabalho (impressão direta) abre o sistema com um perfil só dele, então o ajuste do ícone pode ser diferente do ajuste do Chrome comum no mesmo computador.

**Como ficou.**

- No computador em **"Não imprimir"**, depois da entrada, da saída e da devolução aparece na faixa de baixo: **"O cupom não foi impresso: este computador está em 'Não imprimir' (Ajustes → Cupom impresso)."**, com o botão **Imprimir agora** (abre o cupom, com as duas vias quando há duas). O **Desfazer** do gestor continua na faixa, ao lado.
- Escolher **"Não imprimir"** nos Ajustes avisa na hora o que vai acontecer.
- Quando a pergunta da **sapateira** é trocada por outra tela antes da resposta, o cupom de entrada ficava guardado sem aviso (no "Mostrar o cupom"). Agora aparece **"O cupom de entrada de FULANO não saiu: outra tela abriu por cima da sapateira."**, com **Imprimir agora**.
- Se o cupom não consegue ser montado (um erro), aparece **"O cupom não saiu (o erro). Imprima pelo Reimprimir, na ficha do cliente."** (antes: nada).
- Se o navegador não deixa imprimir: **"O cupom não foi impresso: este navegador não deixou imprimir. Use o Chrome no computador do balcão."**
- **A fila da impressão.** Um cupom que chegava enquanto o anterior ainda imprimia era **jogado fora** (por até 45 segundos). Agora ele entra na fila e sai em seguida. Na impressão direta, quando o navegador não avisa que terminou, a via seguinte vai em 8 segundos (eram 45).
- No celular, o aviso aparece inteiro (o texto quebra em linhas e os botões ficam embaixo).

**O que o sistema não consegue saber.** Nenhum site fica sabendo se a impressora está **sem papel, desligada, com a tampa aberta ou com outra impressora como padrão do Windows**: o navegador entrega o cupom ao Windows e não recebe resposta. Nesses casos o aviso do sistema não aparece; a fila da impressora fica no Windows (Configurações → Impressoras → a impressora → Abrir fila).

**Conferido:** t445 (o computador em "Não imprimir": a entrada de verdade com "Sem sapateira" e a saída de verdade mostram o aviso com "Imprimir agora" e o Desfazer; "Imprimir agora" abre as 2 vias e o botão da folha imprime as 2; "Mostrar o cupom" abre a folha como antes; dois cupons seguidos no "Imprimir sozinho" saem os dois, com e sem o aviso do navegador; o erro do cupom e o navegador que não deixa imprimir aparecem; a sapateira trocada por outra tela; o aviso no celular), e as regressões t443, t436, t438, t440, t441, t442, t391, t394, t395 e t396 (t398 para no mesmo ponto na 3.40: o teste é de antes da nota junta).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota fiscal junta: as compras do cliente numa nota só (3.40)

Pedido do dono (28/11), com as fotos de duas clientes (uma com 6 recreações avulsas de R$ 80, outra com MINI BAG R$ 170 + PACOTE 05 HORAS R$ 420), em que a folha "Nota fiscal · qual compra?" obrigava escolher uma compra: "A primeira foto você pode juntar todas em uma cobrança só. Porque, por mais que seja recreação avulsa, o cliente é uma nota só" · "por mais que a gente discrimine pacote de produto, é tudo numa nota só de serviço. Então, pode colocar sempre junto o valor da nota do produto com o serviço, tá? A não ser que seja, tipo, produtos play. Aí, beleza."

**Como ficou.**

- Quando o cliente tem **duas compras ou mais sem nota** (as de hoje, ou as da linha dos Finalizados do dia), o botão NF abre a folha **Nota fiscal · uma nota só**: todas as compras marcadas, o **total da nota** e o serviço que sai na nota.
- Dá para **desmarcar** uma compra (por exemplo, um produto que vai sair em outra nota): o total acompanha na hora. **"Uma nota para cada compra"** volta para a lista de antes, para tirar a nota de uma compra só.
- O **produto** entra no **valor** da nota de serviço; na descrição fica só o serviço (ex.: pacote + MINI BAG = uma nota de R$ 590 com "Recreação infantil: pacote de 5 horas"). Na lista ele aparece com o aviso "produto: entra no valor do serviço".
- A descrição junta tudo: a festa, cada pacote ("pacote de 5 horas") e a recreação avulsa somada (ex.: 6 × 0h30 = "Recreação infantil avulsa: 3h (6 períodos)").
- Na folha de **uma** compra, quando o cliente tem outras compras de hoje sem nota, aparece **"Juntar com as outras N compras de hoje numa nota só"**.
- Com **uma compra só**, nada muda: a folha de sempre.

**Por dentro.** A nota fica na **compra principal** (a festa, o pacote, a recreação, o resto e o produto, nesta ordem; a mais nova entre iguais), com o **valor de todas** (`dados.junta` = as outras compras, `dados.total`, `dados.desc`). Cada uma das outras compras fica com a nota marcada com o **mesmo número**, **sem valor** e com `dados.dentro` = a nota principal: o botão NF dela fica verde e a folha dela diz "Esta compra está numa nota junta". No **faturamento em notas** (o painel do gestor, o relatório do dia e as Finanças) a nota conta **uma vez**, com o valor inteiro. **Corrigir o número, desfazer a marcação e cancelar** valem para a nota inteira, abrindo por qualquer uma das compras (cancelar a nota cancela todas; desfazer devolve cada compra ao "sem nota"). O servidor só aceita na nota junta compras do mesmo cliente (a criança ou os irmãos), com valor, fora da Anália Franco e sem outra nota.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. As horas em duas caixinhas, horas : minutos (3.39)

Pedido do dono (28/11): "quando eu tô adicionando horas... eu quero que seja o mais simples possível. Pra mim, adicionar horas é tipo 1 hora, é um pontinho. Tem que ter aqueles 2 pontinhos. Se eu quero adicionar 30 minutos, eu coloco 30 minutos. Porque senão buga demais." · "0,1 tá dando 0,6 horas, nada a ver. Coloca certinho."

**O defeito.** O campo de horas era um texto só e o leitor (`lerHorasTxt`) entendia a vírgula e o ponto como **fração de hora**: "0,1" virava 0,1 hora (6 minutos, o "0h06") e "1,30" virava 1,3 hora (1h18). Quem escrevia pensando em minutos via um número sem sentido.

**Como ficou.** Todo lugar em que se escreve um tempo tem agora **duas caixinhas com os dois pontinhos no meio**: `horas : minutos`, cada uma com o seu nome embaixo.

- 1 hora: escreva **1** na primeira caixinha. Só 30 minutos: escreva **30** na segunda. 1 hora e meia: **1** e **30**.
- Só entram números. Não existe mais fração de hora em lugar nenhum.
- Quem escreve "1:30" (ou "1,30", "1.30", "1h30") de uma vez na primeira caixinha: o 1 fica nas horas e o 30 pula sozinho para os minutos. Colar também funciona.
- Mais de 59 minutos se arruma ao sair do campo: 90 minutos viram 1 : 30.
- "0,1" fica **0 : 01** à vista (1 minuto): o que está escrito nas caixinhas é o que vale, sem conta escondida.
- O "O saldo fica" ao lado continua mostrando o resultado antes de salvar.

**Onde mudou** (são os cinco lugares em que se escreve tempo):

1. **Corrigir as horas** (gestor): "Quanto tempo", com Somar horas ou Tirar horas.
2. **Cortesia de horas** (gestor): as fichas 1h, 2h, 3h, 5h e 10h enchem as caixinhas; o "Ou escreva" aceita qualquer tempo (ex.: 1 : 30).
3. **Pedir cortesia** (atendente, na venda): igual.
4. **Comprou** (acertar as horas compradas do cliente): já vem preenchido com o que está no cadastro.
5. **Horas certas** (corrigir as horas de uma compra): já vem preenchido com as horas da compra.

As horas **do pacote** (Ajustes → Pacotes e o "Alterar pacote") continuam em horas inteiras, como sempre: pacote não tem minuto.

**Por dentro.** `campoHM(id, min, rotulo)` desenha as duas caixinhas e guarda o tempo como "h:mm" num campo escondido com o **mesmo id de antes** (`hc-h`, `cort-h`, `cortp-h`, `ce-h`, `vh-h`); as contas e os salvamentos continuam lendo esse id, então o servidor não mudou (ele sempre recebeu minutos inteiros). `hmAcerta` junta as caixinhas, acerta os minutos acima de 59 ao sair e marca a ficha igual ao tempo escrito; `hmPor` enche as caixinhas (as fichas). `lerHorasTxt` perdeu a fração: depois da vírgula, do ponto ou dos dois pontos vêm sempre os minutos.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A planilha das festas também pelos Ajustes do Play Space (3.38)

Pedido do dono (28/11), com o print da aba "Festas do mês" vazia: "Esse importar planilha pode ficar no configurações" · "ele tem que criar a planilha no formato que eu te mandei".

- **Ajustes (Configurações) → "Festas: a planilha" → "Importar planilha das festas"** (só o gestor). Também há o atalho "Importar planilha" na aba **Festas do mês** (e no mês sem festas).
- Aceita a planilha **no mesmo formato da "Planilha detalhada de festas"**: uma aba de festas para cada unidade ("Anália Festa", "Morumbi Festa", a unidade sai do nome da aba) e, se tiver, as abas "Extra". O cabeçalho é achado pelos nomes das colunas.
- Antes de gravar, a prévia: quantas festas de cada unidade, o valor, de que data a que data, quantas são novas e quantas já tinham vindo.
- É a **mesma importação** das Finanças → Festas (3.37): as festas entram no calendário, na aba Festas do mês e nas Finanças, com os custos, o lucro e os upgrades; o caixa não muda; importar de novo (por aqui ou pelas Finanças) não duplica.
- Depois de importar, a tela vai sozinha para a aba **Festas do mês**.
- A atendente e a supervisora não veem o cartão e não conseguem importar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A planilha das festas, o relatório só de festas, os upgrades e a aba "Festas do mês" (3.37)

Pedido do dono (28/11), com a "Planilha detalhada de festas": "eu quero que você importe ela com as datas, já destrinche, já coloque no financeiro, já crie uma aba para o financeiro só para festas e também já crie um relatório junto do total, mas um só para festa também" · "Aí você já lança elas no calendário, já deixa ela como festa lá, aparecer no sistema" · "pode colocar uma aba lá embaixo só para o gestor ver. As festas do mês, todas as festas. Que aí você coloca um chapéuzinho" · "no relatório tem que ter uma opção upgrades e a data do upgrade ... No caso, da planilha".

**Importar a planilha (Finanças → Festas → "Importar planilha")**
- Escolha o arquivo Excel. A tela lê as abas de festa de cada unidade (a unidade sai do nome da aba: "Anália Festa", "Morumbi Festa") e as abas "Extra". Antes de gravar, mostra a prévia: quantas festas de cada unidade, o valor e de que data a que data.
- Cada festa entra **no calendário do Play Space** (como "Festa da planilha") e **nas Finanças → Festas**, com a data da venda, quem vendeu, o valor, a forma de pagamento, o bruto e o líquido, o adicional, buffet doces, buffet salgados, papelaria, o adiantamento e a devolução.
- **O caixa não muda:** a festa da planilha não vira venda (o dinheiro dela já entrou antes).
- A festa que **já estava no sistema** (vendida aqui, na mesma unidade e no mesmo dia) não é criada de novo: a planilha só traz os custos que faltam.
- **Importar de novo** a mesma planilha não duplica: atualiza o que mudou. A festa da planilha cancelada pelo gestor no calendário não volta.
- O lucro da festa da planilha é o mesmo da planilha: o recebido (o líquido mais o adicional líquido) menos buffet, salgados, papelaria e o gasto do adiantamento.
- Os extras de festa (as abas "Extra") aparecem num quadro no fim do mês e saem do lucro do mês.

**O relatório só de festas (Finanças → Festas → "PDF do ano")**
- O total do ano: as festas, o vendido, os custos e os extras, e o lucro real.
- Cada unidade, mês a mês (com o gráfico), os upgrades do ano e o vendido pelo mês da venda (como o "Apontamento gráfico" da planilha: a festa de janeiro vendida em dezembro conta em dezembro).

**Os upgrades, com a data**
- Na festa vendida aqui, o upgrade e o adicional vendidos no sistema já vêm com a data da venda.
- Na festa da planilha, o upgrade é o "Adicional" da planilha. A planilha não tem a data: no quadro **"Upgrades do mês"** (Finanças → Festas, embaixo da tabela) tem o botão para escolher a data de cada upgrade e o valor, que dá para acertar. "+ Lançar upgrade numa festa da planilha" põe um upgrade numa festa que não tinha.
- Os upgrades aparecem com a data no PDF do mês, no PDF do ano, no Excel e na aba "Festas do mês". O que ainda está sem data aparece como "sem data".

**A aba "Festas do mês" (só o gestor, com o chapéu de festa)**
- Na barra de baixo do celular, no trilho do computador e no menu aberto. A atendente e a supervisora não veem.
- Todas as festas do mês das unidades (as vendidas aqui e as da planilha), com o valor, o lucro e os upgrades; as setas trocam o mês e dá para ver uma unidade só. Tocar na festa abre a folha dela.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota fiscal liberada antes da baixa, com o NF na lista (3.36)

Pedido do dono (28/11): "o carrinho de bebê, ele pode emitir a nota fiscal ... antes de dar baixa no sistema ... ele é pago na entrada ... A recreação avulsa tem que ser a mesma coisa ... emitir a NF da recreação avulsa sem dar baixa no caixa. O pacote também ... Deixa tudo liberado para os operadores fazerem NF, coloca um íconezinho lá NF, mesmo que não tenha dado baixa".

- A nota fiscal sai **a qualquer hora**, com o cliente ainda no espaço ou com o carrinho fora (antes, só depois de finalizar: 2.58 e 2.60). Vale para a atendente, a supervisora e o gestor.
- Na lista do espaço, **cada criança e cada carrinho fora têm o botão NF** (uma etiqueta vermelhinha ao lado do nome do responsável, que não tampa as outras colunas). Ele abre a nota da compra; com mais de uma compra hoje, a atendente escolhe qual. A nota já emitida abre para ver, imprimir ou mandar no WhatsApp.
- **Recreação avulsa:** a nota sai com o tempo que já foi somado até aquela hora. O tempo que passar depois vira outra compra, com a nota dela, na saída.
- **Carrinho de bebê:** pago na entrada, a nota sai antes da devolução.
- Os Finalizados do dia continuam com o NF de cada linha, agora sem o cadeado de "cliente em atendimento".
- **Na Anália continua sem o NF** (a nota de lá não sai pelo Play Space: é outro CNPJ, regra da 2.85).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cada unidade vê só o que é dela (3.35)

Pedido do dono (28/11): "Anália Franco só pode ver coisa da Anália Franco e Morumbi só pode ver coisa do Morumbi"; "As festas pode ver"; "o operador não pode ver nada que não seja dele ... seja atividade ... O cliente ele pode ver, mas aí sem o histórico, se não for da equipe dele. Tipo, só aparece horas compradas"; "o faltam finalizar tem que ter o faltam finalizar do Morumbi, do Anália, e o gestor poder ver tudo"; "a sapateira do Morumbi tá mostrando no Anália ... Tem que separar as sapateiras". Nas perguntas: na ficha, nada da outra unidade (só as horas compradas); a supervisora presa na unidade.

Quem não é o gestor (atendente, supervisora, os logins das lojas) vê só a unidade do aparelho (e a Casa Tom do mesmo lugar, quando o Play e a Casa Tom são juntos). O gestor continua vendo tudo. **O servidor manda só isso** (não é só a tela que esconde).

- **Separado por unidade:** "Hoje na recepção" (entradas, saídas e vendas; vendido hoje, horas usadas, descontos), **Atividades da semana e Agenda**, **"Falta finalizar"** (pela unidade do cadastro), lembretes do pacote futuro, autorizações e cancelamentos da supervisora (e os avisos no celular dela), caixa e recebido por forma, carrinhos fora, meta, reimprimir cupom.
- **As festas** continuam aparecendo das duas unidades.
- **O cliente** continua sendo de todos (busca, cadastro, saldo de horas do CPF). Na ficha e no Histórico, da outra unidade aparece só **"Horas compradas em outra unidade · 2h"**, sem valor, forma de pagamento ou quem vendeu; as visitas de lá não aparecem. No Relatório (extrato) as horas usadas lá entram só com as horas, para o saldo fechar.
- A criança que está agora no espaço da outra unidade aparece como **"Em outra unidade"**, sem a Saída, a conta e a sapateira. A saída é dada lá (o servidor não deixa dar aqui), e reabrir também.
- **Sapateiras separadas:** a 5 da Anália e a 5 do Morumbi são sapateiras diferentes.
- **Agenda:** ao marcar uma oficina ou compromisso, o gestor escolhe **Onde** (Todas, Anália, Morumbi). Vem marcada a unidade do aparelho. O que já estava marcado antes vale para todas; os lembretes do pacote futuro ficam com a unidade do pedido.
- **A supervisora** fica na unidade em que entrou, como a atendente. Só o gestor troca de unidade.
- Furo fechado: se o aparelho perder a unidade escolhida, quem não é o gestor continua na unidade em que entrou (ou não vê nada), em vez de ver todas.
- Ficam de todos: as anotações do cliente e o recado do responsável.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A divisão do pacote não trava: sem mexer, é "Sem produto" (3.34)

Pedido do dono (28/11), com a foto da divisão vazia e o aviso "Escreva a divisão do pacote": "mesmo que eu possa lançar um pacote sem produto ... mesmo que seja zerado o valor do produto, eu posso lançar" e "se eu quiser, eu posso deixar ele zerado".

- Os campos da divisão já vêm preenchidos: **Pacote** com o valor inteiro e **Produto** com 0. Embaixo do título: "Sem produto · pacote R$ 790,00".
- Sem mexer, a venda segue (o pacote inteiro, sem produto). Com produto, a atendente troca um dos valores e o outro se acerta sozinho.
- Só trava a divisão errada (o produto maior que o pacote).
- A caixa ficou mais fina em qualquer tela (uns 68 pixels): à esquerda o título e a conta; à direita os dois campos juntos, com o nome pequeno em cima. O aviso "na notinha do cliente sai só o pacote" aparece passando o mouse em cima.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Quem está atendendo?" mais fino (3.33)

Pedido do dono (28/11), com a foto do atendimento: "deixa mais fino isso de quem está atendendo".

- A caixa "Quem está atendendo?" / "Quem está vendendo?" ficou mais fina (de 130 para uns 75 pixels de altura): a borda, o espaço de dentro e os botões dos nomes menores, os quatro nomes numa linha só.
- O texto de cima ficou só "toque no seu nome". O aviso "a comissão é de quem abre o pedido" aparece passando o mouse em cima.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A divisão do pacote só com os valores e "Quem vendeu" no relatório (3.32)

Pedidos do dono (28/11), com as fotos da caixa da divisão: "ela não precisa selecionar o produto, ela coloca ambos os valores" e "ajuste o campo e deixe um pouco mais fino, ocupando pouco espaço". E: "no relatório eu também quero isso bem discriminado: quem vendeu, a quantidade de produto que vendeu, a quantidade de pacote que vendeu, o nome das meninas. E quero mais organizado tudo, mais esteticamente bonito".

**A divisão do pacote (no Atendimento), agora fina:**
- Uma caixa de duas linhas: "Divisão do pacote 4h · R$ 380,00" com os campos **Pacote** e **Produto** ao lado; embaixo, a conta.
- Não precisa escolher o produto: a atendente escreve os dois valores. Um completa o outro (a soma é sempre o preço do pacote). Sem produto: produto 0 (o pacote fica com o valor inteiro).
- Sem os valores, ou com a soma errada, não vai para o pagamento.
- A parte do produto vira a venda **PRODUTO DO PACOTE** (não mexe no estoque). O Caixa do dia, as Finanças e o relatório contam essa parte em **Produtos**. Na notinha do cliente sai só o pacote, com o valor inteiro.

**"Quem vendeu" no relatório (o PDF do dia, das Finanças e do e-mail):**
- Uma página nova, **Quem vendeu**, com um cartão por atendente, do que mais vendeu para o que menos vendeu: a posição, o nome, a unidade, o **total vendido**, uma barrinha colorida (pacotes na cor da unidade, produtos em mostarda, o resto em bege) e, embaixo, **Pacotes** (quantos · valor), **Produtos** (quantos · valor) e **Outros** (recreação, festa, carrinho).
- O nome é o marcado em "Quem está vendendo" (sem ele, quem lançou). O que o sistema lança sozinho e o que não tem valor (cortesia, voucher) não entram.
- No detalhe de cada unidade do Play, **Produtos vendidos** ao lado de **Pacotes vendidos**.
- No e-mail do resumo, a lista **Quem vendeu** (pacotes, produtos e total de cada uma).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O pacote dividido (horas e produto) e pago na hora (3.31)

Pedido do dono (28/11): "obrigatoriamente, quando você seleciona um pacote, você tem que discriminar o que é hora de pacote e o que é produto. E elas podem fazer sem autorização do gestor, porém o valor tem que bater com o valor que está no pacote ... pacote, produto, valor pacote, valor produto". E: "toda vez que for lançado um pacote, já quero que entre como venda feita, e se cancelar, que tire ... a criança tá na recreação, mas eu lancei o pacote, ele já tem que ir pro caixa como pacote". E: "se precisar trocar, elas conseguem o valor do produto e o valor do pacote antes de finalizar" e "na notinha do cliente não pode sair essa informação, só sai horas de pacote: é só interna nossa, sai no relatório".

**A divisão do pacote (no Atendimento):**
- Ao escolher o pacote, aparece a caixa **Divisão do pacote** (obrigatória, sem o gestor).
- A atendente toca no **produto** que vai no pacote (a lista de produtos da loja) ou em **Sem produto** (só as horas).
- Com produto, aparecem **Valor do pacote (horas)** e **Valor do produto**. O valor da lista do produto vem sugerido; dá para trocar qualquer um dos dois: o outro se acerta sozinho, e a soma é sempre o preço do pacote (ex.: pacote R$ 180 + produto R$ 100 = R$ 280).
- Sem a divisão (ou com o produto maior que o pacote), não vai para o pagamento.
- O produto vira a venda dele ("no pacote"), com o valor da divisão, e sai do estoque. O pacote fica com o resto.
- **Na notinha do cliente sai só o pacote**, com o valor inteiro. A divisão aparece só para a loja: no pagamento, no Caixa do dia (Pacotes e Produtos separados) e nas Finanças.
- Os produtos da lista no atendimento agora se chamam **Produtos** (vendidos à parte, pelo preço da lista). O produto do pacote é escolhido na divisão.

**O pacote pago na hora:**
- Todo pacote lançado é pago na hora, mesmo com a criança entrando ou já na recreação. No pagamento aparece "O pacote é pago agora e já entra no caixa" (sem o "Cobrar na saída"). A recreação avulsa e os carrinhos continuam sendo cobrados na saída.
- Assim o pacote já entra no Caixa do dia na hora em que é lançado.
- **Cancelar:** quando o gestor cancela a entrada com o pacote (ou exclui na lixeira dos Finalizados), o pacote e o produto dele saem juntos, o pagamento sai do caixa e o produto volta ao estoque. A atendente cancela só a entrada: a venda que já foi paga só o gestor tira (a regra de sempre).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O pedido de cortesia no atendimento e a cortesia nas Finanças (3.30)

Pedido do dono (28/11): "coloca também no Finanças. Outra coisa: uma opção, quando estiver abrindo o pedido, de colocar essa cortesia, porém pedindo a solicitação do gestor para liberar. Poder dar a entrada, continuar o processo normal. Ele fica amarelinho, todo o nome, só para mostrar que teve uma cortesia. E elas têm que ter a opção de colocar a quantidade de horas da cortesia". Depois: "esse campo onde ficou o 2, coloca na estética do sistema".

**No Atendimento** (a tela de abrir o pedido), embaixo do "Outro item", tem **Cortesia de horas**:
- A atendente escolhe as horas (1h, 2h, 3h, 5h, ou escreve: 4, 1:30, 2h30) e o motivo (ou toca num dos atalhos: Presente da dona, Aniversário, Compensação, Parceria).
- **Pedir ao gestor:** o pedido vai para a tela do gestor (e o aviso no celular). O atendimento segue normal: dá a entrada, vende, tudo igual. Enquanto espera, aparece "Cortesia de 2h pedida: esperando o gestor", com "Cancelar o pedido".
- **Liberar com a senha:** o gestor digita a senha no aparelho da atendente e as horas entram na hora.
- **O gestor** vê "Dar a cortesia" e as horas entram direto.
- Liberada, as horas entram no saldo do cliente (o pacote de R$ 0, como o botão Cortesia da 3.26). A linha do dia diz quem pediu e quem liberou. O gestor também pode negar.

**Na lista:** o nome do responsável fica **amarelo** no dia, com a etiqueta **"CORTESIA 2H · PEDIDA"** (enquanto espera o gestor) ou **"CORTESIA 2H"** (já liberada).

**Nas Finanças:**
- **Visão geral:** o quadro **Cortesias** (as horas e quantas), sem valor.
- **Cada unidade:** a linha **Cortesias (horas)**.
- **Descontos:** o quadro Cortesias e a tabela **Cada cortesia** (quando, unidade, criança e responsável, motivo, quem deu, as horas).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Caixa do dia com as quantidades (3.29)

Pedido do dono (28/11), com a foto do Caixa do dia do Morumbi: "em casa estão produtos, não tem por que aparecer aí. Tem que ser só o da Play quando eu colocar o Morumbi. Se for produtos que estão dentro do pacote, você deixa só produto" e "Anália: quantidade de criança, Recreação, quantidade de Pacote, Valor pacote, quantidade produto, valor Produto. Morumbi: o mesmo, mais quantidade carrinho, valor carrinho, quantidade fusquinha, valor fusquinha".

O Caixa do dia (Finalizados do dia → o caixa) de cada unidade agora tem:
- **Crianças que passaram pelo espaço** (como antes).
- **Recreação avulsa:** o valor.
- **Pacotes de horas:** a quantidade (o "qtd" na bolinha) e o valor.
- **Produtos:** a quantidade e o valor. No Play o nome é só **Produtos** (o produto que foi junto com o pacote é do Play). O nome **Casa Tom (produtos)** fica só na unidade Casa Tom.
- **No Morumbi:** cada carrinho na linha dele, com a quantidade e o valor (ex.: "Carrinho de bebê · qtd 2 · R$ 40" e "Fusquinha · qtd 1 · R$ 35"), depois do "Total sem os carrinhos". Embaixo, a soma dos carrinhos e as formas de pagamento.
- **Na Anália:** sem as linhas dos carrinhos (a Anália não tem carrinho) e sem o "Total sem os carrinhos".
- **Na Casa Tom:** só a linha "Casa Tom (produtos)" com a quantidade e o valor.
- **Festas** e **Outros** só aparecem quando tiveram valor no dia. A ordem é: Recreação, Pacotes, Produtos, Festas, Outros.
- O produto vendido em duas formas de pagamento conta uma vez só (2 bonecas pagas metade no Pix e metade no dinheiro = qtd 2).
- O papel do caixa (**Imprimir**) traz as mesmas linhas, com "· qtd".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. As cortesias no PDF do dia (3.28)

Pedido do dono (28/11): "coloca a cortesia também no PDF do dia".

O resumo do dia em PDF (o botão **PDF do dia** / **PDF da semana** do Caixa do dia, o mesmo das Finanças e do e-mail do fim do dia) agora mostra as cortesias de horas:
- **Na página de cada unidade do Play:** a linha **Cortesias (sem valor)**, com quantas e quantas horas (ex.: "2 · 6h30").
- **Na página "Descontos, cancelamentos e cortesias":** um cartão rosa para cada cortesia: a hora, a unidade, as horas de presente, o cliente (responsável e criança), o motivo e quem deu. No alto de cada lugar, a conta: "2 cortesias (6h30)".
- **No e-mail do resumo:** a linha "Cortesias (sem valor)" quando houver.
- As cortesias não entram no faturado nem nos "Pacotes vendidos" (são de R$ 0).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O botão Finalizados do dia inteiro na tela (3.27)

Pedido do dono (28/11, com a foto da tela): "tá bugado o botão Finalizados".

A fileira dos filtros da lista (Todas, Recreação, Carrinho fusquinha, Carrinho de bebê, Vendas futuras, Saíram há pouco, Finalizados do dia) rolava de lado com a barra escondida: com tantos botões, o **Finalizados do dia** ficava cortado na beira da tela. No computador os filtros agora descem para uma segunda linha quando não cabem, e nada fica escondido. No celular continuam rolando de lado (arraste com o dedo).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cortesia de horas, só o gestor (3.26)

Pedido do dono (28/11): "crie um botão ao lado do Vender pacote, que é o Cortesia, que só o gestor vê. Às vezes a dona dá 5 horas de cortesia para algum cliente. Ela tem que jogar essas horas e tem que aparecer no caixa como cortesia."

- **Onde:** na tela "No espaço agora", o botão rosa **Cortesia**, logo depois do **Vender pacote**. A atendente não vê o botão (e o servidor também não deixa quem não é gestor dar cortesia).
- **Como:** toque em Cortesia, busque o cliente (CPF, nome, telefone) e toque em **Dar**. Na folha **Cortesia de horas**: escolha as horas (1h, 2h, 3h, 5h, 10h, ou escreva, ex.: 4 ou 1:30), o motivo (com os atalhos "Presente da dona", "Aniversário", "Compensação", "Parceria") e toque em **Dar a cortesia**. A folha mostra como o saldo fica.
- **As horas** entram no saldo do CPF (como o Vender pacote: qualquer criança do responsável usa), como um pacote de R$ 0 chamado "PACOTE CORTESIA". Aparecem no Histórico do cliente e na linha do dia ("Cortesia · 5h de presente · Motivo · por quem").
- **No Caixa do dia:** abaixo do Total do dia, a linha **Cortesias hoje**, com as horas, quem ganhou e o motivo. Não tem valor e não entra no total.
- **Errou?** O botão Desfazer do aviso (logo depois de dar) tira a cortesia, se as horas ainda não foram usadas. Depois, o gestor corrige pelo "Corrigir as horas" do Histórico.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Cancelar o carrinho nos minutos de tolerância (3.25)

Pedido do dono (28/11): "quero uma opção de cancelar nos 9 minutos de tolerância o carrinho fusquinha e o carrinho de bebê, que hoje não tem."

O cancelar do carrinho já existia, mas ficava escondido no fim da folha da devolução ("Não usou? Cancelar…", fechado). Agora fica à vista, como o "Cancelar entrada" da criança:
- **Na lista:** o carrinho que saiu há menos de 9 minutos (o prazo de Ajustes) tem o botão vermelho **Cancelar · 8:42**, ao lado do **Devolveu**, com o tempo correndo. No celular, os dois botões ficam só com o ícone (✕ 8:42 e ✓), para o nome caber.
- **Na comanda** (tocando no nome): **Cancelar saída · 8:42**.
- O botão abre a folha **Cancelar a saída do carrinho**: o carrinho, até que horas dá para cancelar, o motivo (com os atalhos "O cliente desistiu", "A criança não quis", "Saída lançada errada") e o nome da atendente.
- **Fusquinha:** cancela sem cobrar nada. **Carrinho de bebê pago na entrada:** o botão diz "Cancelar a saída e devolver R$ 30"; o valor sai do caixa e o cancelamento mostra como devolver (ex.: Pix R$ 30).
- Passou o prazo, o botão some sozinho (e o servidor também não deixa). Todo cancelamento aparece para a gestora em Cancelamentos, com o motivo e quem fez.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Histórico do cliente com só o saldo do CPF (3.24)

Pedido do dono (28/11): "sim, pode mostrar só o saldo do CPF" (sobre a parte "Crianças" do Histórico, que mostrava comprou, consumiu e saldo de cada criança).

- No Histórico do cliente, a parte **Crianças** tem agora uma linha só, logo embaixo do título: **comprou**, **consumiu** e **saldo do CPF** (todas as crianças do responsável somadas, como na ficha e no Corrigir as horas).
- As crianças continuam na lista (nome, idade, última visita, OBS, Vender), mas sem o saldo de cada uma.
- Se a loja desligar as horas por CPF (Ajustes), volta a aparecer o saldo de cada criança, como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O desconto na devolução do fusquinha e do carrinho (3.23)

Pedido do dono (28/11): "na opção do carrinho Fusquinha, ele não está dando a opção do desconto. Preciso que você dê a opção do desconto."

- **Pagamento da devolução:** embaixo da tabela aparece o **Desconto**, igual ao da saída da criança. O gestor escolhe **Por valor (R$)** ou **Por percentual (%)**, escreve o motivo e o valor. A linha "Desconto" entra na tabela e o **Total a receber** cai na hora.
- **Desconto de 100%:** as formas de pagamento somem e o botão vira **Devolver com desconto total** (não há o que receber).
- **Atendente:** escreve o desconto e toca em **Pedir ao gestor** (ou o gestor digita a senha ali mesmo, em **Liberar com a senha**). Enquanto o gestor não libera, o botão de devolver fica travado. O pedido aparece para o gestor como "Desconto de R$ X · na devolução".
- **Conta do responsável** (a criança saindo e o fusquinha voltando juntos): o desconto agora vale sobre a conta toda (antes, só sobre a parte das crianças). O sistema reparte o desconto entre a criança e o carrinho, em proporção.
- Fica registrado no dia ("Desconto · R$ X · Motivo · por quem"), no cupom da devolução e nos descontos do dia. O **Desfazer** do gestor devolve o desconto junto. A atendente não desfaz.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Produtos do pacote" na Play (3.22)

Pedido do dono (28/11): "lá na Play aparece Produtos; pode colocar Produtos do pacote, que a gente sabe que são os produtos de dentro do pacote".
- Na Play, a lista que se chamava só "Produtos" agora se chama **Produtos do pacote**: na venda (com a explicação "os que vão dentro do pacote; um toque põe na venda"), na aba da folha Pacotes e produtos, no Pacote futuro e em Ajustes.
- Na Casa Tom continua "Produtos" (lá o produto é vendido solto). Nada mudou nas contas: é só o nome.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O comprovante da nota com o ursinho e os modelos de Natal (3.21)

Pedidos do dono (28/11): "eu quero o comprovante da nota fiscal da Play mais fofo, com um ursinho; me dê 3 formatos"; depois, "pode subir o ursinho espiando; o cupom deixa na opção de trocar"; "amei a nota da Casa Tom, pode colocar lá, para poder selecionar ela"; "gostei da nota do Play".

O comprovante é o PDF que o sistema faz na hora da nota (os dados, a chave de acesso e o QR da consulta no site do governo). O "Abrir a nota do governo" continua igual.
- **Modelos:** Ursinho espiando (o padrão), Cupom fofinho (estreito, bom no celular e no WhatsApp), Ursinho no alto, **Natal da Casa Tom** (a logo T O M, o soldadinho segurando a bandeira com o valor, o outro apontando o QR, o carimbo da nota, o trenzinho e os losangos do vidro da loja), **Natal da Play** (os campos escuros, o valor no meio, o Papai Noel segurando o QR, a rena embaixo e PLAY SPACE em cima) e Simples (o de antes).
- **Onde escolher:** Ajustes → Cupom impresso → **Comprovante da nota fiscal**. Abre um exemplo de cada modelo (com dados inventados). O gestor toca em **Usar este modelo sempre**; vale para todos os aparelhos.
- **Só daquela vez:** na folha da nota, embaixo do aviso do comprovante, ficam os botões dos modelos. A atendente troca o modelo daquela nota (por exemplo, o Cupom fofinho para mandar no WhatsApp) sem mudar o que sai sempre.
- **No Natal da Play,** o QR e o botão **Abrir a nota no governo** são links dentro do PDF: no celular, o cliente toca e a nota do governo abre (quem recebe pelo WhatsApp não consegue apontar a câmera para a própria tela). A nota chama o cliente pelo primeiro nome ("Feliz Natal, Maria!").
- Nota cancelada: aparece "CANCELADA" (e, no Natal da Casa Tom, o carimbo fica vermelho). Nota de teste: o aviso continua no pé.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Quem pagou em cada forma, no Caixa do dia (3.20)

Pedido do dono (foto do Caixa do dia, 28/11): "quando eu clique em Pix, ou dinheiro, ou cartão, ele me apareça quem foi as vendas que eu fiz".
- Em Finalizados do dia → Caixa do dia, os quadros **Pix, Dinheiro, Crédito, Débito e Link** viraram botões. O toque abre a lista dos pagamentos daquela forma, no mesmo dia e na mesma unidade da tela: a hora, o responsável e a criança, o que foi (o pacote, a recreação, o carrinho, o produto, a festa), quem vendeu e o valor. O total da lista é o mesmo número do quadro.
- O que foi devolvido ao cliente no dia (de uma venda de outro dia) aparece em vermelho, a menos.
- Um toque no cliente abre o histórico dele.
- Vale para hoje, ontem e outro dia escolhido. Quem não é o gestor vê só a unidade dele (como no caixa). O "A receber" continua abrindo os pacotes futuros a receber.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O X do gestor na faixa do pedido e o Pagamento da saída em duas colunas (3.19)

Pedidos do dono (fotos, 28/11): "coloca um x nessa mensagem para poder o gestor tirar da tela" e "otimiza mais essa tela também, tá muito apertado tudo".
- **A faixa do pedido no alto** (vermelha esperando o gestor, verde aprovada, "toque para finalizar"): para o gestor, ganhou um **X** à direita. O X tira a faixa da tela deste computador; o pedido continua valendo (o desconto aprovado ainda pode ser usado no atendimento). A atendente continua sem o X (a faixa sai quando ela finaliza).
- **O Pagamento da saída** no computador ficou largo e em duas colunas: à esquerda os detalhes do cliente e os itens (com o "Pacote | Avulso" de cada criança embaixo do nome); à direita, do "Pagamento" para baixo (descontar do pacote ou pagar avulso, as horas, as formas de pagamento, o desconto, alterar pacote e o botão). Vale para a saída de uma criança, para a saída em conjunto e para a devolução dos carrinhos. No celular, como antes.
- Medido (prévia, 1536×730): a saída com pacote e a saída em conjunto rolavam 193 e 422 pontos; agora cabem sem rolar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A janela do recado do responsável (3.18)

Pedido do dono (foto, 28/11): "botão bugado".
- A janela "Recado do responsável" (o recado em vermelho ao lado do nome) não tinha espaço entre as partes: o título "Recado" ficava colado no texto de cima e os botões Guardar e Cancelar encostavam na caixa do recado, por cima da borda vermelha dela.
- Agora as partes têm espaço entre si e os botões ficam um pouco maiores. Guardar, Apagar o recado e Cancelar funcionam como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Corrigir as horas pelo CPF (3.17)

Pedido do dono (foto do "Corrigir as horas", 28/11): "as horas não precisa ficar [n]a criança, sempre ao CPF" e "pode tirar aí saldo também 0h".
- Com as horas do CPF (o padrão) e mais de uma criança no CPF, o "Corrigir as horas" do gestor mostra só o **saldo do CPF** e as crianças dele. Saiu o "Nas horas de quem" (com o "saldo 0h" de cada criança).
- **Somar horas:** entram no CPF (guardadas na mesma criança que o Vender pacote usa).
- **Tirar horas:** saem do CPF, das crianças que têm horas (a que tem mais primeiro), tudo de uma vez no servidor; não deixa tirar mais do que o CPF tem. Cada criança mexida ganha a linha do ajuste, com o motivo e o nome do gestor, e cada linha continua podendo ser desfeita no Histórico.
- "O saldo fica" mostra o saldo do CPF ("Saldo do CPF: 4h (+3h)").
- Cliente com uma criança só, ou com as horas por criança (Ajustes): como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Atendimento em duas colunas no computador (3.16)

Pedido do dono (foto do Atendimento no computador, 28/11): "tô achando apertada essa tela, conseguir visualizar tudo de uma vez só seria melhor".
- No computador (quando a tela tem espaço, mesmo com o Histórico do cliente aberto ao lado), o Atendimento fica largo e em **duas colunas**:
  - **à esquerda, o que vender:** a entrada na festa de hoje, o voucher, a recreação, a lista de pacotes, os carrinhos, os produtos e o outro item;
  - **à direita, o cliente e o fechamento:** o responsável e as crianças, o OBS, o saldo, quem vai entrar, quem está atendendo, "Dar entrada agora", o total e o botão de Pagamento (sempre à vista).
- Os produtos e os serviços ficaram um pouco mais baixos nessa tela, para caber mais.
- No celular e no tablet em pé, a tela continua como antes (uma coluna). A única mudança ali: o quadro "Entrar na festa" (dia de festa) aparece logo antes da recreação e dos pacotes.
- Medido: num notebook 1536×730 com o Histórico aberto, a tela antes rolava 778 pontos e agora rola só o fim da lista de produtos (o lado direito, com o Pagamento, fica inteiro à vista); numa tela 1920×950 cabe tudo, sem rolar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Banco de horas por CPF (3.15)

Pedido do dono (fotos do Banco de horas e do Vender pacote com o SALDO DO CPF, 28/11): "aí precisa ser a mesma lógica das horas por CPF".
- Com as horas do CPF (Ajustes → Regra das horas, o padrão desde a 2.11), o Banco de horas tem **uma linha por CPF**: o responsável, as crianças dele juntas ("KIKO, LULU e MIMI") e o **saldo do CPF** (as horas de todas somadas: o mesmo número do "Saldo do CPF" do Vender pacote). Com mais de uma criança, a linha diz "3 crianças · saldo do CPF".
- Buscar qualquer criança, o responsável, o telefone ou o CPF mostra a linha do CPF inteira.
- O alto da tela conta os clientes (CPF) e as crianças: "15.009 clientes (CPF) · 15.020 crianças · ... em saldo". Os botões **Todas** e **Com tempo guardado** contam clientes (CPF); "Com tempo guardado" é o CPF com pelo menos um período somando as crianças.
- Na linha: "No espaço: LULU" quando uma criança do CPF está no espaço; a última compra do CPF (com o nome da criança); **Vender** vende para o CPF (a mesma criança que o Vender pacote escolhe); o lápis do gestor abre o "Corrigir as horas", que já mostra as crianças juntas e deixa escolher em qual mexer.
- Com as horas por criança (Ajustes → Regra das horas), a lista continua como antes (uma linha por criança).
- Velocidade conferida com 15 mil clientes: igual à 3.14.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Quantos carrinhos de cada um no caixa (3.14)

Pedido do dono (foto do caixa, 28/11): "no Finalizados do dia, carrinho de bebê tem que aparecer a quantidade, e carrinhos fusquinhas, de cada um".
- A linha **Carrinhos** do Caixa do dia mostra quantos saíram de cada um, na frente do nome: "12 × CARRINHO DE BEBÊ R$ 540,00 · 3 × CARRINHO FUSQUINHA R$ 120,00". O caixa impresso também.
- A conta: cada venda de carrinho guarda quantos carrinhos saíram (o carrinho de bebê: a quantidade escolhida, de 1 a 4; o fusquinha: uma venda por carrinho). A venda paga em duas formas conta uma vez só. O "tempo a mais" cobrado na devolução do fusquinha é cobrança, não é mais um carrinho.
- Em "Todas", soma as unidades.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Caixa do dia no celular e no tablet (3.13)

Pedido do dono (foto do celular, 28/11): "tela bugada".
- Em Finalizados do dia → Caixa do dia, o gestor tem 4 botões (Ajustar caixa, Imprimir, PDF do dia, PDF da semana). Em telas médias (celular grande deitado, tablet, de ~430 a ~1100 de largura) eles ficavam ao lado do título e do total, que viravam uma coluna fina com uma palavra por linha; em algumas larguras um botão passava da borda.
- Conserto: quando os botões não cabem ao lado, eles descem para uma linha própria (alinhados à direita). O título e o total ficam sempre com espaço (mínimo de 220 de largura).
- Junto: as unidades do caixa (Anália, Morumbi, Casa Tom Anália, Casa Tom Morumbi, Todas): quando não cabem numa linha, os botões preenchem as linhas por igual (antes o "TODAS" ficava sozinho num canto).

Conferido em 11 larguras (de 360 a 1366), como gestor e como atendente, com as 4 unidades; e as telas principais no iPhone, num Android de 360, num celular grande (430), em 703, num iPad mini e em 820.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O celular na tela inicial "por serviço" (3.12)

Achado na regressão da 3.11 (um teste antigo do celular, da 0.90, que passou a falhar na 3.09):
- No celular, com a tela inicial "por serviço" (Ajustes → Aparência), o botão novo **Vendas futuras** (3.09) deixava a fileira dos filtros mais larga que a tela. O navegador do celular então encolhia a página inteira para caber, e no atendimento o botão de Pagamento ficava por baixo da lista de serviços (o toque não pegava).
- Conserto: a fileira dos filtros nunca passa da largura da tela; quando não cabe, ela rola de lado, como nas outras telas.
- Junto: em Ajustes → Unidades, no celular pequeno, o botão "Criar CASA TOM ..." (só aparece para o gestor quando falta a Casa Tom) agora quebra a linha em vez de passar da tela.

Conferido: 80 telas no celular (iPhone 13 e um Android de 360 de largura; atendente e gestor; tela inicial em lista e por serviço; todas as abas da barra de baixo; atendimento, cadastro, Vendas futuras e Hoje na recepção): nenhuma passa da largura. Na 3.11 eram 18.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Regressão completa e os consertos para o sistema não cair (3.11)

Pedido do dono (28/11): "faça uma regressão completa de todas as atualizações ... tenho certeza que ele está o mais otimizado possível e bem seguro para não cair ... se tiver falha crítica, você já conserta."

O que foi conferido:
- Todos os testes guardados (da 0.30 à 3.10): a prévia (sem servidor), os testes com servidor próprio e os da porta 8089. Os servidores de teste rodaram com o relógio às 16h (a regressão foi de madrugada e "uma hora atrás" caía no dia anterior).
- Cada falha foi explicada: ou é uma regra que o dono mudou depois (exemplos: a Anália sem nota fiscal na 2.85; a senha do gestor nas regras de Ajustes na 3.02; a PCD sempre avulsa na 2.93; a nota pela página do governo na 2.81 a 2.83; o PDF novo do resumo na 3.06; o nome no Ajustar caixa na 3.10), ou já falhava na 2.66 do mesmo jeito, ou é teste que depende do tempo (passa numa vez e falha na outra). Os testes antigos que mudam as regras rodaram de novo mandando a senha do gestor, e passaram.
- Carga: 15 mil clientes; 10 telas abertas com gravações por 60 s; 6 caixas vendendo ao mesmo tempo por 90 s com 10 telas abertas (617 vendas, nenhum erro, nenhum "banco travado", o pago no banco igual ao vendido, centavo por centavo); as telas principais abertas com o banco grande, sem erro. A 3.10 ficou tão rápida quanto a 2.66 (a lista que a tela usa em ~230 ms; o pulso em 2 ms).
- Uma revisão de segurança e de "não cair" de tudo que mudou no servidor desde a 2.66.

O que foi consertado:
1. **Trabalho depois da resposta sem segurar as telas.** O servidor atende um pedido de cada vez (a trava dos pedidos). O aviso no celular do gestor, o e-mail do resumo do dia (que monta o PDF) e a cópia de segurança da semana rodam depois da resposta, mas seguravam essa trava até terminar: se a internet do aviso ou do e-mail estivesse lenta, todas as telas esperavam juntas (medido: 4,4 s de espera numa tela durante um trabalho de 5 s). Agora a trava sai antes desse trabalho (medido: 5 ms). A cópia da semana também passou para depois da resposta.
2. **WhatsApp do Insta.** Achar o cliente pelo telefone lia o cadastro inteiro (com as fotos) a cada contato novo; com o histórico do WhatsApp chegando, isso podia pesar a hospedagem. Agora monta uma lista só com nome e telefones, uma vez por pedido. A conferência do Instagram roda uma de cada vez.
3. **Histórico do cliente.** Um índice novo nos registros (por cliente): o Histórico não varre mais a tabela inteira (ela cresce todo dia).
4. **"Pagou ao todo" no Histórico.** O pacote futuro (fiado) que ainda não foi pago entrava como pago; agora aparece como a pagar até o cliente pagar.
5. **Pacote futuro: as horas da tabela.** O servidor confere as horas de cada pacote com a tabela de pacotes (um pedido montado à mão não passa mais com horas a mais), e o pedido mostra ao gestor quantas horas vão para o cliente ("5h para o cliente").
6. **Cada lugar só vê o seu.** Sem saber a unidade, a equipe não vê nenhuma venda futura (antes, via todas). Receber o fiado só na unidade da venda (a Anália não recebe o do Morumbi; o gestor recebe qualquer um).
7. Detalhes: o nome de quem ajusta o caixa só aceita texto; a regra da nota da Anália usa a unidade do computador (que o servidor sabe), não a que a tela manda.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Ajustar caixa: o nome de quem ajusta no fim; a "Quebra de caixa" em vermelho no Financeiro (3.10)

Pedido do dono (28/11): "quando alguém fizer o ajuste de caixa, no final, colocar o nome do atendente e ... salvar. ... Toda vez que tiver quebra de caixa, eu quero que o financeiro seja avisado ... no do dia lá, naquela primeira parte de bater ... coloca em vermelhinho, quebra de caixa. Aí mostra o que foi feito, quem fez."

- **Finalizados do dia → Ajustar caixa**: depois de escolher a forma certa, aparece **"Quem está ajustando?"** com os nomes da unidade (o gestor também pode pôr o dele). Sem o nome, não salva. Escolhido o nome, ele fica marcado para os próximos ajustes da mesma folha (dá para trocar).
- O servidor também confere: um ajuste do caixa sem o nome não passa. O nome fica guardado junto com o ajuste, na linha do dia ("ajuste de caixa feito por ...") e no aviso do gestor ("Quebra de caixa").
- **Financeiro → Controle de caixa** (a primeira tela, onde se bate com a Rede): no cartão da unidade, o selo vermelho **"Quebra de caixa"** e, logo em cima da conferência, o quadro vermelho com cada ajuste: **o que foi feito** (ex.: Débito R$ 225,00 → Pix R$ 205,00 + Dinheiro R$ 20,00), de quem era o pagamento, a hora do pagamento, e **quem fez** (o nome escolhido, a hora e o login).
- A quebra aparece no **dia do pagamento** (se ajustaram o caixa de ontem, aparece no dia de ontem) e na unidade dele. Nos "Últimos 14 dias", o dia com quebra fica marcado com "quebra".
- Também entra como quebra a troca da forma feita pelo histórico do cliente mais de 10 minutos depois do pagamento (assim nada passa sem o Financeiro ver). A troca feita na hora, ao cobrar, não é quebra.
- O total do dia não muda numa quebra: muda a forma de pagamento, e é isso que muda a conferência com a Rede.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Vendas futuras" ao lado do carrinho de bebê, com os dados do cliente e o dia do pagamento; cada lugar só vê o seu (3.09)

Pedido do dono (28/11): "Do lado do carrinho de bebê, coloque visualizar vendas futuras, que ... destrinche todos os dados do cliente ... e o dia do pagamento. E Morumbi só pode ver Morumbi, Anália só pode ver Anália."

- Na fileira de cima da lista (Todas, Recreação, Fusquinha, Carrinho de bebê ...), o botão **Vendas futuras** com o número das que estão para receber.
- Ele abre a folha **Vendas futuras**: cada venda num cartão, com o **dia do pagamento** em destaque ("em 2 dias", "pagar hoje", "venceu há 3 dias", em vermelho quando venceu), o responsável e o lugar, as crianças (com a idade), os telefones, o CPF, o que comprou, o valor e quanto falta, a vendedora, quem pediu e quem aprovou (com o dia e a hora), e as observações.
- Em cima: **Para receber / Pagas / Todas** e a busca (nome, telefone ou CPF). Em cada cartão: **Receber** (quando é fiado e falta pagar) e **Ver o cliente**.
- **Cada lugar só vê o seu**: quem está no Morumbi (ou na Casa Tom Morumbi) só vê as do Morumbi; quem está na Anália (ou na Casa Tom Anália) só vê as da Anália. Quem decide é o servidor: ele só manda as vendas futuras (e os fiados) do lugar de quem está no aparelho. O gestor vê todas, com o filtro por lugar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Festa: o campo "Data do faturamento" à vista, e "Alterar dia do faturamento" com a senha do gestor (3.08)

Pedido do dono (28/11, com a foto da folha da Festa): "quero que tenha um campo, data do faturamento da festa, e no upgrade também, data do faturamento do upgrade. A opção do dia já está marcada, mas uma opção alterar dia do faturamento da festa para pedir a senha do gestor ... se colocar a senha do gestor, pode alterar a data de faturamento da festa."

- Na folha da Festa, logo abaixo da data da festa, o campo **Data do faturamento da festa** (no Upgrade: **do upgrade**; no Adicional: **do adicional**), já com o dia de hoje e travado. Embaixo: "Entra no caixa de hoje."
- O botão **"Alterar dia do faturamento"** (no Upgrade: "Alterar dia do faturamento ou valor") pede a **senha de um gestor**. Senha errada (ou de quem não é gestor): não libera. Certa: a data fica liberada ("Liberado por ..."), e no Upgrade aparece também o **valor do upgrade**.
- Escolhida outra data, aparece "Vai entrar no caixa de dd/mm/aaaa". A venda e o pagamento entram no caixa desse dia (de hoje para trás, até um ano), como na 3.04. Na hora de registrar, o servidor confere a senha de novo.
- O antigo bloco "Gestor: data do lançamento no caixa", que ficava fechado lá embaixo, saiu: virou este campo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Resumo do dia: as colunas no lugar das barrinhas e as cores novas (3.07)

Pedido do dono (28/11): "Essas barrinhas ... gosto da ideia da barrinha, mas não gostei do formato. Quero mais moderno". Das 3 opções (barra única dividida, colunas, cartõezinhos): "achei o B mais fácil de visualizar".

- **Como pagaram** (na página 1 e no cartão de cada unidade): uma **coluna** para cada forma de pagamento, com o alto arredondado, o valor em cima e o nome e o % embaixo.
- **Dia a dia** (relatório da semana e Finanças): colunas empilhadas por unidade, com um fio branco entre as partes, o alto arredondado e o total em cima.
- Cores novas, conferidas para quem enxerga pouca diferença de cor: Pix verde, Dinheiro roxo, Crédito coral, Débito amarelo-escuro, Link azul. As unidades: Anália vermelho (Play) e laranja (Casa Tom); Morumbi verde-escuro (Play) e verde (Casa Tom).
- O título "O que ... vendeu" vai sempre junto com a tabela (nunca fica sozinho no fim da página).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Resumo do dia novo (o modelo escolhido) e o relatório da semana do gestor (3.06)

Pedidos do dono (27/11): "tá muita informação jogada ... Anália, Morumbi, Casatom separado ... Casatom Morumbi e Morumbi Play pode deixar junto e Casatom Anália e Anália ... 2 blocos, mas quero o faturamento das 4 separado, faturamento total"; "desconto e cancelamento pode deixar em outro campo"; "não quero o campo cortando"; depois de ver 4 modelos: "um modelo 2 e um modelo 3, mas ... as informações mais claras"; "uma opção, só para o gestor ... do caixa relatório semanal. Na mesma pegada"; "o relatório do financeiro pode usar a mesma pegada".

- O PDF do resumo (o mesmo no Play Space, nas Finanças e no e-mail do dia) mudou:
  - **Página 1**: a faixa escura com o que as unidades faturaram juntas (já recebeu, falta receber, vendas, crianças); os 2 blocos (**Anália** e **Morumbi**), cada um com o total do lugar e, lado a lado, o **Play** e a **Casa Tom** (faturou, já recebeu, falta receber); e "Como pagaram".
  - **Uma página para cada lugar**: o Play e a Casa Tom lado a lado (os números e como pagaram, com barrinhas) e a lista do que cada um vendeu, com o total.
  - **Descontos e cancelamentos** numa página só deles, por lugar, cada um num cartão com o **motivo inteiro**.
  - Nada é cortado: o texto comprido quebra a linha; a tabela que não cabe continua na página seguinte, com o cabeçalho.
- **Relatório da semana** (só o gestor): Finalizados do dia → Caixa → **"PDF da semana"**: os 7 dias até o dia escolhido no caixa, no mesmo formato, com o **Dia a dia** (as barras de cada dia, uma cor por unidade, e a tabela com o faturado de cada unidade e o recebido no caixa). O "PDF do dia" continua ao lado.
- Nas Finanças, o PDF de qualquer período sai no mesmo formato (com o Dia a dia até 62 dias).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote futuro vira fiado: a venda do dia, as horas para o cliente, o "A receber" no caixa e o aviso (3.05)

Pedidos do dono (27/11): "a venda futura, ela entra no caixa do dia"; "Já ajuste as vendas futuras de hoje"; "As horas também entra para o cliente. É tipo um fiado, só que se ele não paga, gera um alerta"; "o a receber pode ter um campo lá no caixa, a receber, que vai somar ao todo ... do lado do links ... quando ele paga eu coloco" (pago depois: no caixa do dia da venda).

- O **Pacote futuro**, lançado pelo gestor (ou aprovado por ele), vira a **venda do dia** (PACOTE FUTURO): entra no faturamento de hoje, com a vendedora, e **as horas já vão para o saldo do cliente**. O valor fica **a receber** até o dia combinado (fiado).
- Não é cobrado na saída da criança nem no "Receber" da ficha.
- **Caixa do dia** (Finalizados): ao lado do Link, a caixinha **"A receber"**, que soma no total do dia. Tocar nela abre o Receber.
- **Receber**: pelo "A receber" do caixa, pelo aviso da tela inicial ou em Festas → Vendas futuras. Escolha a forma (ou divida). O valor sai do "A receber" e vai para a forma, **no caixa do dia da venda** (o total daquele dia não muda). Sai o cupom; os lembretes do calendário ficam feitos.
- **Aviso**: na tela inicial, o pacote futuro que vence hoje ("pagar hoje") ou que já venceu sem pagar ("não pagou · venceu dd/mm"), com o Receber.
- Vendas futuras: "fiado · a receber", "fiado · vence hoje", "fiado · não pagou", "paga" ou "venda cancelada".
- Os pacotes futuros lançados/aprovados de 27/11 em diante, antes da 3.05, foram acertados uma vez só, ao atualizar: viraram a venda do dia em que foram aprovados, com as horas e o valor a receber. Ficaram de fora os já marcados como pagos e o cliente que já tinha comprado o pacote no balcão.
- O aviso verde do pedido aprovado diz "Aprovado por ..." (antes dizia "Nota autorizada").

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Festa: escolher a festa do upgrade; data do lançamento no caixa e valor do upgrade com a senha do gestor (3.04)

Pedidos do dono (27/11): "no upgrade de festa ... eu tenho que ter a opção de selecionar a festa para mim fazer o upgrade"; "na festa você coloque uma opção para o gestor, para ele colocar a senha, data do lançamento do caixa da festa ... e data do lançamento do upgrade"; "coloca uma opção também, valor do upgrade".

- Festa → Upgrade (e Adicional): embaixo da festa marcada, o botão **"Escolher a festa"** (ou "Escolher outra festa"). Ele abre a lista das festas marcadas daqui para a frente (no Adicional, também as dos últimos 30 dias), com a busca pelo nome, tema, responsável ou dia. Um toque escolhe: a festa fica marcada, com o "já tem" na tabela. Vale também para a festa de outro cliente (o upgrade fica com a festa escolhida).
- Na folha da Festa, o bloco **"Gestor: data do lançamento no caixa e valor do upgrade"** (com cadeado). Só vale com a **senha de um gestor**:
  - **Data do lançamento no caixa**: a venda (festa nova, upgrade ou adicional) e o pagamento entram no caixa do dia escolhido, de hoje para trás (até um ano). Aparece "Vai entrar no caixa de dd/mm/aaaa". As Finanças, as comissões e o caixa daquele dia passam a ter essa venda; o de hoje, não.
  - **Valor do upgrade** (só no Upgrade): o gestor põe outro valor no lugar da diferença da tabela; o total acompanha. No cupom e nas Finanças sai "valor do gestor (tabela R$ ...)".
  - Sem a senha (ou com a senha de quem não é gestor), não registra. Fica anotado em Hoje na recepção: "Festa lançada no caixa de ..." e "Upgrade de festa com o valor do gestor ...", com de quem foi a senha.
- A nota fiscal continua com a data em que é emitida (a data no caixa não muda a nota).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O calendário: o dia de hoje do tamanho certo (3.03)

Pedido do dono (27/11, com a foto do Pacote futuro): "Data bugada".

- No calendário de escolher a data, o dia de hoje usava o mesmo nome de estilo da coluna da direita do sistema. No computador de tela larga, o dia de hoje virava uma faixa comprida que esticava o calendário; em tela menor, o dia de hoje sumia e não dava para escolher hoje.
- Agora o dia de hoje aparece como os outros (com o contorno coral) e dá para escolher. Vale para todos os calendários do Play Space (Pacote futuro, festas, agenda...) e, por garantia, das Finanças.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A trava das regras em Ajustes (senha do gestor), o "Vende em" do produto e os botões do relatório por e-mail (3.02)

Pedidos do dono (28/11), com fotos de Ajustes: "coloca uma trava nesses botões também, tipo, pedir a senha do gestor e você tem certeza que você vai alterar isso?", "Bug" (Editar produto) e "esse botão verde aí também pode ajustar".

- Ajustes → Regra das horas (tolerância, tolerância no cupom, cancelar a entrada, horas do CPF, quem desfaz, reabrir a visita, a loja fecha às, "acabando", quando o pacote zerar) e a mensagem automática: tocar numa opção abre **"Alterar a regra?"**, com o que muda (ex.: "9 min → 10 min"), **"Tem certeza que vai alterar isso?"** e a **senha do gestor** (qualquer gestor). "Sim, alterar" muda; "Cancelar" não muda nada.
- O servidor confere a senha (sem ela, nada muda) e anota em Hoje na recepção: a regra, de quanto para quanto, de quem foi a senha e quem estava no sistema. Senha errada 8 vezes seguidas para por 15 minutos.
- O tema (claro/escuro), as animações e a tela de início continuam sem senha (são de cada aparelho). O resto de Ajustes (unidades, serviços, produtos, cupom) continua como era.
- Editar produto → "Vende em": os quadradinhos voltaram ao tamanho normal e "Play Space" e "Casa Tom" aparecem inteiros.
- Relatório do dia por e-mail: "Mandar agora o de hoje" (verde) e "Salvar os e-mails" do mesmo tamanho, lado a lado; em tela estreita o texto quebra dentro do botão.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote futuro: só produtos da Play, botões ajustados e "Ajustar valor" no lugar do desconto (3.01)

Pedidos do dono (28/11), com as fotos do Pacote futuro: "ajuste os botões", "tire produtos da Casa Tom, não pode vender com pacote", "coloque uma opção de ajustar o valor do pacote, que aí eu posso ajustar tanto para cima, tanto para mais, tanto produto quanto pacote" e "troca por esse botão desconto".

- Só os produtos da Play: saíram o "Produtos Casa Tom" e os produtos da Casa Tom da busca. As categorias aparecem só quando a Play tem mais de uma. O "Cadastrar produto" continua (cadastra na Play).
- Os botões: a busca e o "Cadastrar produto" com a mesma altura, na mesma linha. No cadastro, "Cancelar" com borda e do mesmo tamanho do "Cadastrar e pôr junto".
- O Desconto saiu. No lugar dele, o botão **Ajustar valor** ("Valor · para mais ou para menos"). Escolhido o pacote (ou o produto), um toque abre, na conta, o valor de cada pacote e de cada produto (o do produto é o de cada um). É só escrever o valor novo, para mais ou para menos: o total combinado acompanha na hora e aparece "Pela tabela R$ ...". O botão vira "Pronto"; cada item ajustado mostra "ajustado · na tabela R$ ...".
- O ajuste vai no pedido ao gestor: "valor ajustado: PACOTE ... DE R$ X PARA R$ Y + ...". Lançado pelo gestor, já vale, e o lembrete de COBRAR sai com o valor ajustado.
- Um valor apagado (ou zero) não deixa pedir: "Escreva o valor de cada item".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote futuro: "Produtos Play" e "Produtos Casa Tom" no filtro (3.00)

Pedido do dono (28/11): "coloque também produtos Casa Tom e produtos Play."

- Na Lista de produtos do Pacote futuro, embaixo da busca, três botões: **Todos | Produtos Play | Produtos Casa Tom**.
- "Produtos Play": aparecem os produtos da Play. "Produtos Casa Tom": aparecem os da Casa Tom (até 24 de cada vez; escreva parte do nome para achar).
- Embaixo, as categorias da loja escolhida ("Todas" e as categorias). A busca pelo nome vale junto com o filtro.
- Em "Todos", sem buscar e sem categoria, continua sem mostrar a lista (só o que já está junto).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote futuro: os produtos da Play e da Casa Tom pela busca, com o filtro e o Cadastrar produto (2.99)

Pedido do dono (28/11): "tem que dar a opção de cadastrar produto ou buscar mais produtos, tipo os produtos na Casa Tom. Mas aí, tipo, só uma opção aí abre, tem a opção de filtro, que aí ele busca, não aparecer todos." e "não colocou os produtos da Tom, o filtro do produto da Tom, com os produtos da Tom."

- No Pacote futuro, os produtos ficam numa linha só, "Lista de produtos" (como a Lista de pacotes). Um toque abre.
- Aberta: a busca pelo nome (o cursor já fica nela) e o filtro igual ao da Casa Tom: Todos, Play Space, Casa Tom e as categorias. Vale todo o cadastro: os produtos da Play e os da Casa Tom.
- Sem buscar e sem filtro, não aparece nenhum produto (só os que já estão junto). Buscando ou tocando num filtro, aparecem até 24 de cada vez ("Mostrando 24 de N").
- Cada produto mostra de onde é (a categoria, ou Play Space / Casa Tom). Um toque põe junto; o − tira. Com um produto só na busca, Enter põe junto.
- "Cadastrar produto": nome (vem o que foi buscado), valor e categoria (opcional). O produto entra no cadastro da Play e já vai junto no pacote futuro. Qualquer pessoa da equipe pode, como na Casa Tom; fica nos registros: "Produto novo da Play ... cadastrado no pacote futuro por ...".
- O mesmo nome com o mesmo valor não duplica (o produto passa a valer também na Play). O mesmo nome com outro valor é recusado ("Já existe ...").
- Na Casa Tom nada muda. Na venda do atendimento (a normal) os produtos continuam como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Sem o botão "Teste: 10 crianças" (2.98)

Pedido do dono (28/11): "tira o testar 10 crianças."

- O botão amarelo "Teste: 10 crianças" saiu do rodapé (no sistema e na prévia).
- Se as crianças de teste estiverem na tela (de antes), aparece só o "Tirar o teste", para limpar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote futuro com produtos e desconto (2.97)

Pedido do dono (28/11): "na venda futura eu não tenho opção de dar desconto e não tenho opção de lançar produto junto. Eu tenho que ter essa opção e coloco os pacotes no mesmo formato que tá o outro."

- Os pacotes aparecem na mesma "Lista de pacotes" do atendimento (Com produto / Só as horas). Dá para escolher um ou mais; escolhido, a lista fecha e o pacote fica à vista.
- Logo abaixo, os produtos da loja, como na venda: um toque põe, o − tira.
- Desconto (opcional): em R$ ou em % (os dois botões ao lado do campo).
- O total é calculado sozinho: "Pacotes e produtos", "Desconto" e "Total combinado". Não se digita mais o valor à mão.
- O pedido vai ao gestor com tudo: "Pacote futuro: PACOTE 10H + 2X AMIGURUMI · R$ 828 · desconto R$ 92 · pagamento em …". O lembrete de COBRAR no calendário leva o total com o desconto.
- O servidor confere a conta (pacotes e produtos menos o desconto tem que dar o total).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Quem está vendendo?" recolhe depois de escolher (2.96)

Pedido do dono (28/11): "quando ela selecionar o nome dela, de quem está vendendo, eu quero que ela selecione e suma, porque senão fica poluindo a tela. E aí fica só uma opção, tipo, para clicar."

- Ao tocar no nome em "Quem está vendendo?" (e em "Quem está atendendo?", "Quem está cadastrando?", no Pacote futuro e na Venda futura), a grade com todos os nomes some. Fica uma linha só: "Quem está vendendo? ✓ ALINE trocar".
- Tocar no nome (trocar) abre a grade de novo; escolhido outro nome, ela recolhe outra vez.
- Quando a venda já vem com o nome (o pedido aberto por alguém, ou o que estava escolhido antes), a linha já aparece recolhida.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os botões mais quadradinhos (2.95)

Pedido do dono (28/11): "deixa o botão qual unidade na mesma estética, mais quadradinha ... os botões que são arredondados mais quadradinhos, tipo no todos, recreação, crianças, 2 para devolver."

- Saíram as pílulas (cantos totalmente redondos). Ficam com os cantos de leve, como Vender pacote / Pacote futuro / Festa: o botão da unidade ("Qual unidade?" / ANÁLIA FRANCO), os filtros da lista (Todas, Recreação, Carrinhos, Saíram há pouco, Finalizados do dia), as etiquetas dos números (crianças, passou do tempo, para devolver), os botões pequenos do alto (o sino), as etiquetas PACOTE / AVULSA e o OBS da lista.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Vender pacote e Pacote futuro pelo responsável (2.94)

Pedido do dono (28/11, com a foto do "Pacote futuro" que mostrava cada criança com o saldo dela): "somar a hora de todas as crianças e colocar para o responsável, porque aí o responsável coloca para qualquer criança ... sem ter que lançar para uma criança, porque faz mais sentido assim."

- Com as horas do CPF ligadas (o normal), o "Vender pacote" e o "Pacote futuro" mostram cada cliente pelo responsável: o nome, o CPF, quantas crianças, o SALDO DO CPF (a soma das horas de todas as crianças) e um botão só: "Pacote futuro para JERFESON… · Lançar" ou "Vender pacote para … · Vender".
- Não se escolhe criança: as horas ficam no CPF e qualquer criança do responsável usa. A folha da venda diz "horas do CPF · 4 crianças: …" e, no Vender pacote, "As horas ficam no CPF: qualquer criança dele usa".
- Por dentro, a venda fica guardada numa das crianças (a que já tem mais horas, sem ser a PCD); como as horas são do CPF, não faz diferença.
- Com as horas por criança (Ajustes → "De cada criança"), continua como antes: uma criança por vez. A Festa e a entrada continuam escolhendo a criança.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A criança PCD é sempre da recreação avulsa, com o desconto (2.93)

Pedido do dono (28/11): "quando eu entro com a criança PCD, ele não tá dando desconto de PCD. Eu tô tendo que autorizar manualmente ... o PCD tem que ficar na criança ... quando eu marcar PCD é só o avulso ... e se tiver mais uma criança selecionada, dá na entrada pacote, aí tipo coloca o nome fulano de tal no avulso, R$40."

- A causa: com as horas do CPF, a criança PCD que entrava levava as horas do pacote da família, e o tempo dela saía das horas, sem o desconto.
- Agora a criança PCD (marcada na ficha ou no cadastro) é sempre da recreação avulsa, com o desconto dela (50%: R$ 40 a cada 30 min, quando a recreação é R$ 80). Ela não leva as horas do CPF na entrada; as horas ficam para os irmãos.
- "Quem vai entrar?": a criança PCD aparece com "avulsa PCD · R$ 40"; quem tem horas, com "pacote · saldo 3h". O botão diz quem entra e como: "Dar entrada · 2 crianças — MARIA (avulsa PCD · R$ 40) · JOÃO (pacote · saldo 3h)".
- Na lista, a PCD fica AVULSA; na saída, a conta dela já abre em "Avulso", com o PCD à vista. Se precisar, ainda dá para tocar em "Pacote" na saída.
- O PCD continua na criança (cada criança tem o seu); marcar ou tirar o PCD de quem já está cadastrado continua com a senha do gestor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A barra de "No espaço agora" em duas linhas (2.92)

Pedido do dono (27/11, com a foto da barra): "me dê 3 versões dessa barra pra gente melhorar esteticamente. Não sei se tá bem distribuído as coisas." Das três (duas linhas; números em destaque; uma linha só), escolheu a Versão 1.

- Linha de cima: o castelo, "No espaço agora" com a unidade ao lado (o botão de trocar a unidade continua o mesmo), a meta do dia (quando há), o relógio com a hora e a data lado a lado, e o sino dos avisos (e os cupons, quando há).
- Linha de baixo, numa faixa clara: os números em etiquetas: "4 crianças", "1 passou do tempo" (em vermelho, só quando alguém passou) e "3 para devolver" (só quando há carrinho fora). Sem ninguém: "Ninguém por enquanto".
- À direita da linha de baixo, os botões do mesmo tamanho: Vender pacote (coral), Pacote futuro (verde) e Festa (contorno coral). Cada um abre o mesmo que antes.
- No celular: o relógio e o sino ficam juntos numa linha; os números quebram em duas linhas se precisar; os três botões ficam lado a lado (ícone em cima, nome embaixo).
- Só a tela "No espaço agora" mudou; as outras telas continuam com a barra de antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A janela do pedido de autorização organizada (2.91)

Pedido do dono (27/11, com a foto da janela "Alterar o pacote: PACOTE DA BLACK (5h, R$ 430) para 5h por R$ 450"): "deixe mais organizadas as informações."

- No alto, "Pedido de autorização" (e "1 de 3" quando há mais de um). Logo abaixo, o título curto do pedido: "Alterar o pacote", "Desconto", "Nota fiscal", "Cancelar a venda", "Venda futura"...
- Alterar o pacote ou o valor: o nome do pacote e duas caixas lado a lado, ANTES (valor grande e as horas embaixo) → DEPOIS (em verde). Embaixo, a diferença ("+ R$ 20 a mais", "− R$ 30 a menos") e "na saída" quando é na saída. Com pacote + produto, o DEPOIS mostra as duas partes.
- Os outros pedidos: o que é, linha por linha (no desconto: o valor e a %, "sobre R$ 500", "na saída"; na nota: o que é, o valor, em nome de quem, o CPF).
- Depois, uma tabela de três linhas: CLIENTE (o responsável e, embaixo, a criança), MOTIVO e QUEM PEDE (o nome e, embaixo, a hora e a unidade).
- Os botões Negar (X vermelho) e Aprovar (✓ verde) e o "Ver depois" continuam iguais.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Trocar PACOTE / AVULSA pede a senha de um gestor (2.90)

Pedido do dono (27/11): "peça a senha para trocar o pacote. Tipo, mesmo que seja na telinha. Peça a senha do gestor, de qualquer gestor."

- A etiqueta PACOTE / AVULSA da lista é um botão para todos (no celular, o "· PACOTE" ao lado do nome).
- O toque abre a folha "Pacote ou avulsa": a de agora vem marcada com "agora" e a outra já vem escolhida. Embaixo, o campo "Senha do gestor · qualquer gestor" e o botão "Trocar para AVULSA" (ou PACOTE).
- Sem a senha, ou com a senha errada, nada muda (o campo esvazia). A senha vale de qualquer gestor; a do supervisor e a da atendente não valem. Até com o login do gestor a senha é pedida.
- O registro leva o nome do gestor que deu a senha: "Gestor trocou a recreação para AVULSA (era PACOTE) · só nos dados · por NOME".
- Continua só o dado: a cobrança, o relógio e a saída não mudam.
- Servidor: a ação plano_trocar pede a senha (autorizadorPelaSenha, tipo 'plano': só gestor), com o mesmo limite de tentativas das outras senhas.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O gestor troca PACOTE / AVULSA na lista (2.89)

Pedido do dono (27/11): "às vezes as meninas lançam errada. O gestor, quando ele clicar em cima do avulso ou pacote, ele tem a opção de mudar para pacote ou para o avulso. Para que no sistema fique certo." E depois: "é só para questão de dados ... só o gestor pode fazer."

- Em "No espaço agora", com o login do gestor, a etiqueta PACOTE / AVULSA ao lado de RECREAÇÃO é um botão (no celular, o "· PACOTE" ao lado do nome da criança).
- O toque abre a folha "Pacote ou avulsa": PACOTE ou AVULSA (a de agora vem marcada). Um toque troca e a folha fecha.
- Muda só o dado desta visita: a etiqueta da lista, as colunas Horas avulsas / Pacotes e o registro ("Gestor trocou a recreação para AVULSA (era PACOTE) · só nos dados · por NOME").
- A cobrança não muda: o relógio, as horas do pacote e a saída continuam iguais. Na saída, a escolha Pacote | Avulso continua lá, como sempre.
- A etiqueta trocada pelo gestor fica com um contorno tracejado. Voltar para o que o sistema já dizia tira a marca.
- A marca vale só para aquela visita: na próxima entrada a criança volta ao normal.
- A atendente vê a etiqueta como antes, sem o botão. O servidor recusa a troca de quem não é gestor.
- Servidor: colunas novas criancas.plano_pref e plano_pref_em (versão 58 do banco, criadas sozinhas); ação plano_trocar (só o gestor).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A última compra de horas no Histórico (2.88)

Pedido do dono (27/11): "no Horas Compradas, eu quero que sempre apareça a última hora que o cliente comprou ... fica mais fácil pra gente visualizar."

- No Histórico do cliente, o quadro "Horas compradas" mostra, em grande, as horas da última compra de horas (o último pacote, ou as horas que vieram do sistema anterior).
- Embaixo, pequeno: "última compra · 27 de nov" (ou "do sistema anterior") e "ao todo 13h" (o total que o cliente já comprou).
- Com o login do gestor, o lápis continua no quadro (alterar as horas do pacote, como antes).
- Sem nenhuma compra de horas (só ajustes), o quadro mostra o total, com "ao todo".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O menu da esquerda inteiro no iPad (2.87)

Pedido do dono (27/11, no iPad): "quando eu rolo pra baixo, o menu também tá ficando preso. Ele tem que rolar junto ... tem que ficar sempre lá embaixo."

- O menu da esquerda tinha a altura da tela inteira, sem contar a barra de endereço do Safari. No iPad, o fim dele (o botão "+" e quem está no login) ficava escondido embaixo da barra.
- Agora a altura do menu é a que o Safari mostra de verdade (muda junto quando a barra do Safari aparece ou some ao rolar). O "+" fica sempre à vista, embaixo, rolando ou não.
- O mesmo para a coluna "Hoje" da direita (nas telas bem largas).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O relógio da lista no iPad (2.86)

Pedido do dono (27/11, com a foto do iPad): o relógio de cada criança na lista aparecia cortado, embaixo do botão "Saída".

- A causa: o Safari do iPad (e do iPhone) aumenta sozinho alguns textos da página (o ajuste automático de texto). O relógio ficava maior que a coluna dele e passava por baixo do botão.
- Agora a página pede ao Safari para não aumentar os textos sozinho: cada texto fica no tamanho em que foi feito.
- A coluna do relógio ficou um pouco mais larga na tela menor (104 em vez de 92), e o relógio nunca passa da coluna dele.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Anália Franco sem a nota fiscal (2.85)

Pedido do dono (27/11): "no Anália não pode estar liberada a opção de nota fiscal das meninas, porque o CNPJ delas é outro. Eu tinha esquecido disso. Então pode tirar da unidade Anália Franco a parte de nota fiscal."

- A compra feita na Anália Franco (e na Casa Tom Anália) não tem mais a nota fiscal no Play Space, para ninguém:
  - sem o botão NF nos Finalizados do dia;
  - sem o NF da compra no Histórico do cliente (a folha da nota não abre);
  - sem a "Nota com outro valor" no computador da Anália (ou para o cliente da Anália).
- O servidor também recusa: o pedido de nota de uma compra da Anália e a nota com outro valor da Anália voltam com "Na Anália Franco a nota fiscal não sai pelo Play Space (é outro CNPJ)".
- O Morumbi continua igual: a nota sai pelo Emitir, como antes.
- A unidade é conhecida pelo nome (tem "Anália"). Se um dia a Anália passar a tirar a nota por aqui, é uma troca simples.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O saldo de horas no alto do Histórico (2.84)

Pedido do dono (27/11, com a foto do vídeo da Rose no Histórico do cliente): "em vez de horas compradas, precisa ser saldo de horas" (na pergunta: o saldo no lugar das compradas).

- No alto do Histórico do cliente, ao lado de "Pagou ao todo", agora fica o "Saldo de horas" (o quadro verde).
- Embaixo: "Horas compradas" (com o lápis do gestor, como antes) e "Horas consumidas".
- Os números não mudaram; só o lugar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota do governo pela página do QR (2.83)

Pedido do dono (27/11, com a foto do "O governo ainda não liberou a nota nº 85"): "não carrega a nota".

- O PDF do governo pedido pelo sistema (o Notas pedindo ao Emissor Nacional) não chega na loja, nem esperando 1 minuto e meio. Pelo QR da nota abre: é a Consulta Pública do governo.
- Agora, logo depois de emitir, a folha mostra "A nota nº X no governo" com:
  - "Abrir a nota do governo": abre a Consulta Pública (a mesma página do QR, com a chave da nota) numa aba nova. Lá dá para imprimir ou baixar o PDF do governo.
  - "Ver o comprovante": o comprovante feito aqui, com Imprimir, Enviar no WhatsApp e Salvar a nota (e o link "Abrir a nota do governo").
  - A chave de acesso, com "Copiar" (se a página do governo pedir a chave).
- O sistema não pede mais o PDF ao governo daqui. Assim a folha não fica esperando, e o Notas daquele computador fica livre para a nota seguinte.
- A nota de outro valor (a nota livre) mostra o comprovante na hora, com o link "Abrir a nota do governo".
- No teste: do Emitir até "Abrir a nota do governo" na tela, 5 s (o governo de mentira leva 4 s para emitir).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota do governo de novo (2.82)

Pedido do dono (27/11): "ao invés de deixar a minha nota bonita, eles querem a nota feia. Dá para trocar então para puxar a nota do governo?"

- Depois de emitir, a folha mostra a nota oficial do governo (o PDF do Emissor Nacional), com Imprimir, Enviar no WhatsApp e Salvar a nota. O comprovante feito aqui não aparece mais antes.
- Enquanto o governo libera a nota, a folha mostra "Buscando a nota nº X no governo…" com o relógio. O sistema pergunta de 3 em 3 segundos, até 1 minuto e meio, e só com a folha da nota aberta.
- O que fica da 2.80: a nota sai mais rápido (a lista do Notas é buscada quando a folha abre, e o "emitida" aparece assim que o governo responde).
- Se o governo não liberar nesse tempo: "O governo ainda não liberou a nota nº X. Toque em Tentar de novo." Ao lado, "Ver o comprovante", para quando o cliente não pode esperar. O comprovante tem o botão "Buscar a nota do governo".
- A nota de outro valor (a nota livre) também volta a buscar a nota do governo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota na hora, sem buscar o PDF do governo (2.81)

Pedido do dono (27/11, com a foto do "Ainda buscando o PDF oficial no governo 2:49"): "esse tempo também, buscando o PDF do governo, pode tirar. Porque quando eu escaneio, eu já consigo abrir o PDF do governo. Então, não há necessidade."

- A nota emitida aparece na hora, montada aqui: a chave de acesso e o QR (que abre a nota no site do governo). Imprimir, Enviar no WhatsApp e Salvar a nota, como antes.
- O sistema não busca mais o PDF oficial no governo: sem o relógio "Ainda buscando o PDF oficial" e sem o "Buscar o PDF oficial de novo".
- Vale também para a nota de outro valor (a nota livre).
- No teste (governo de mentira de 4 s para emitir), do Emitir até a nota na tela: 5 s.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota fiscal mais rápida (2.80)

Pedido do dono (27/11): "demorou uns 40 segundos para emitir a nota fiscal. A gente consegue fazer de maneira mais rápida, tipo com uns 20 segundos, 15 segundos, 10 segundos?"

Para onde ia o tempo:
- Antes de mandar ao governo, o sistema baixava do Notas a lista inteira (todas as notas e clientes), às vezes duas vezes, e recarregava o histórico do cliente.
- Depois da nota emitida, para mostrar o PDF, baixava a lista inteira do Notas mais duas vezes.
- O PDF oficial: o governo às vezes demora para liberar. O sistema esperava por ele até 45 segundos antes de mostrar o comprovante.

O que mudou:
- A lista do Notas é buscada quando a folha da nota abre, enquanto a pessoa confere os dados, e fica guardada 5 minutos. O Emitir não espera por ela.
- Sem recarregar o histórico antes e depois de emitir: a folha mostra "Nota fiscal nº X emitida" assim que o governo responde. O histórico atualiza por trás.
- O PDF da nota que acabou de sair não busca a lista do Notas: usa a nota que o governo devolveu.
- O PDF oficial tem 4 segundos. Se o governo ainda não liberou, aparece o comprovante da nota (com a chave de acesso e o QR da consulta), já para imprimir ou enviar. Quando o oficial chega, ele entra no lugar sozinho ("Chegou o PDF oficial da nota").
- A busca do PDF oficial por trás para quando a folha da nota fecha (o Notas atende um pedido por vez em cada computador: assim ela não atrasa a nota seguinte).

No teste (governo de mentira levando 4 s para emitir e 15 s para liberar o PDF, 3000 notas antigas no Notas, internet de 200 ms): antes, a nota aparecia emitida em 6 s e o PDF em 22 s; agora, emitida em 5 s e o PDF (comprovante) em 9 s, com o oficial chegando aos 20 s. Na loja, o tempo do governo para emitir é o que sobra.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A folha da nota só com os dados e o Emitir (2.79)

Pedido do dono (27/11, com a foto da folha da nota): "esse número da nota pode tirar, porque elas não têm acesso ao sistema de nota, então não faz diferença. E pode tirar também esse botão abrir o play space nota".

- Com a nota aberta (falta emitir), a folha não tem mais o "Abrir no Play Space Notas", o campo "Número da nota emitida lá" e o "Marcar como emitida" (que só valia com o número).
- Fica: a compra, em nome de quem a nota sai, e o botão "Emitir a nota fiscal". A nota sai e carrega ali mesmo.
- O gestor ainda tem "Copiar os dados" e "Tirar a nota (não vai ser emitida)".
- Com a nota já emitida, nada muda: o gestor ainda corrige o número, desfaz a marcação ou cancela a nota.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Desfazer um ajuste de horas, e a nota fiscal sem login (2.78)

### Desfazer um ajuste de horas

Pedido do dono (27/11, com a foto do "Corrigir as horas"): "eu tenho que apagar um lançamento que foi feito, um ajuste que foi feito" (um gestor colocou horas, depois outro gestor colocou as horas certas).

- No Histórico do cliente, a parte "Ajustes de horas" lista cada ajuste do gestor (o "Corrigir as horas" e o lápis do "comprou"): quantas horas, quando, o motivo e quem fez.
- A lixeira vermelha de cada ajuste abre "Desfazer este ajuste": mostra como o saldo fica; escreva o motivo e toque em "Desfazer o ajuste".
- As horas do ajuste voltam: um ajuste de +5h desfeito tira 5h do comprou; um de −1h desfeito devolve 1h. O saldo acompanha.
- Não é venda: o caixa não muda. O ajuste fica riscado, marcado "desfeito", sem lixeira. O desfazer vai para o registro do cliente: "Ajuste desfeito: +5h (de 27/11) · motivo · por quem".
- Se as horas do ajuste já foram usadas (o saldo ficaria negativo), não desfaz: corrija a visita primeiro, ou use o lápis do "comprou".
- Com o login do gestor, desfaz direto. Nos computadores da loja, pede a senha do gestor.

### A nota fiscal sem login

Pedido do dono (27/11): "a nota fiscal eu não quero que peça login mais ... pode deixar liberado pro operador fazer sem precisar de login, desde que o pedido esteja finalizado" e "não precisa nem mostrar login e senha. Só emitir nota e ela carrega".

- A folha da nota não mostra mais login e senha do Notas, para ninguém. O Play Space entra sozinho no sistema de notas (a ponte da 2.49): é só tocar em "Emitir a nota fiscal"; a nota sai e carrega ali mesmo.
- A nota continua saindo só com o cliente finalizado (nos Finalizados do dia).
- A entrada automática agora tenta duas vezes, e de novo se a sessão nova não pegar.
- Se mesmo assim não der, a folha mostra o motivo e o botão "Tentar de novo" (ou "Tentar de novo e emitir"). Os motivos:
  - "O sistema de notas do site está numa versão antiga": o Notas do site é anterior ao 191. Envie o Play Space Notas 192 (o arquivo playspace-notas-192.zip) para a pasta notas do site.
  - "travou as entradas por 15 minutos": muitas senhas erradas no Notas, no mesmo lugar. Espere e toque em "Tentar de novo".
  - Outro motivo: o texto que o sistema de notas respondeu.
- "Abrir no Play Space Notas" também entra sozinho antes de abrir a aba.
- Nenhuma senha do Notas fica guardada no Play Space nem no código.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O lápis no "comprou" da comanda (2.77)

Pedido do dono (27/11, com a foto da comanda): "uma opção de poder alterar o comprou ... um lapisinho para mim colocar a informação ali. E essa informação que eu colocar, ela vai ficar."

- Na comanda do cliente, o quadro "comprou" (ao lado de "usou" e "saldo") tem um lápis vermelho.
- Tocar abre "Alterar o que comprou": o comprou de agora já vem escrito; escreva o certo (ex.: 10 ou 8h30), o motivo e toque em Salvar. A tela mostra como o saldo fica antes de salvar.
- O número fica gravado (no servidor, para todos os computadores) e o saldo acompanha: saldo = comprou − usou.
- Não é venda: não entra no caixa. Fica no registro do cliente: "Ajuste do gestor: +2h nas horas · comprou passa a 12h · motivo · por quem".
- Não deixa o comprou ficar menor do que o que já foi usado.
- Com o login do gestor, salva direto. Nos computadores da loja, pede a senha do gestor.
- Com as horas do CPF (irmãos juntos), o comprou é o das crianças juntas; somar vai para a criança da comanda, e tirar sai de quem tem saldo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Histórico do cliente: a lixeira em todo computador e "lançado por" (2.76)

Pedido do dono (27/11): "Quando eu entrar no histórico do cliente, eu quero ter uma opção como gestor de apagar um lançamento que foi errado. Eu quero ver quem lançou ... a lixeirinha do lado ... para não contar no caixa, para não dar divergência no caixa."

- Em Compras, cada lançamento mostra "lançado por" (a atendente escolhida na venda; sem ela, o login) e a lixeira do lado.
- A lixeira aparece em todo computador. Com o login do gestor, exclui direto. Nos computadores da loja (login da unidade ou da atendente), a folha pede a senha do gestor; senha errada não exclui.
- Excluir pede o motivo. O lançamento sai, o que foi pago sai do caixa (aparece quanto devolver ao cliente), as horas dele saem do saldo, e fica nos Cancelamentos e no registro do dia, no nome do gestor, com o motivo.
- Acima das compras, a dica: "Lançou errado? Toque na lixeira da compra".
- A recreação avulsa da visita (cobrada na saída) continua saindo pela lixeira dos Finalizados do dia (a saída inteira).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O recado sempre junto do nome do responsável (2.75)

Pedido do dono (27/11, com a foto da busca "Com cadastro, fora do espaço"): "Tem que aparecer sempre no nome do responsável essas observações."

- O recado do responsável, em vermelho, vem junto do nome do responsável em todas as telas que mostram o nome em destaque: a busca da tela inicial (no espaço e "Com cadastro, fora do espaço"), o título da comanda (ex.: CARLA, mãe 4H30), o Banco de horas, o "Falta finalizar", o "Saíram há pouco", o atendimento, a sapateira, a venda futura, o pacote futuro, a nota fiscal e as outras folhas do cliente.
- No atendimento, o quadro vermelho separado saiu (o recado já está no nome). Na comanda o quadro continua, com quem escreveu, quando e o "Mudar".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O recado do responsável também no Pagamento e no Histórico do cliente (2.74)

Pedido do dono (27/11): "Observação do responsável também tem que aparecer nessa tela aqui."

- Pagamento (na venda, na saída e na saída em conjunto): em "Detalhes", logo abaixo do Cliente, a linha "Recado" com o recado do responsável em vermelho.
- Histórico do cliente (o painel ao lado): o quadro vermelho com o recado, quem escreveu e quando, logo abaixo do nome do responsável (só para ler; para mudar, pela comanda ou pela lista).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Alterar produto" no pagamento do Play (2.73)

Pedido do dono (27/11): "Embaixo de desconto, alterar pacote, alterar produto. Que aí eu preciso mandar para o gestor para mim alterar o valor do produto, seja para mais ou para menos ... no pacote ele altera só o pacote, no Play ele não tem opção de alterar o produto."

Como fica:
- No pagamento (na venda e na saída), embaixo do "Desconto" e do "Alterar pacote", aparece o "Alterar produto" quando há um produto na conta.
- A atendente escolhe o produto (se houver mais de um), escreve o valor novo (para mais ou para menos) e o motivo, e toca em "Pedir aprovação". O pedido vai para o supervisor ou o gestor, com o aviso no celular, igual ao "Alterar pacote". Ou quem aprova digita a senha ali mesmo ("Aprovar com a senha").
- Enquanto espera, o pagamento não fecha ("Esperando a aprovação do valor do produto"). Aprovado, o produto fica com o valor novo na conta ("Valor alterado · na tabela, R$ ...") e no cupom. Não aprovado: "Cobrar sem alterar".
- O gestor (e o supervisor) altera direto, sem pedir.
- O pedido do produto é separado do pedido do pacote: dá para alterar o pacote e o produto na mesma conta.
- Fica no registro do cliente: "Valor alterado · produto: R$ de → R$ para · Motivo · por quem · aprovado por quem".
- Na saída, o produto que ficou para pagar muda na hora em que é aprovado, e a conta da saída acompanha.
- No Play, o produto para mais também precisa de aprovação. Na Casa Tom nada muda: continua o "Alterar valor" só para mais, que vale na hora.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O recado do responsável, em vermelho ao lado do nome (2.72)

Pedido do dono (27/11): "do lado do OBS é responsável. Ele tem que ficar no responsável e a mensagem tem que ficar visível em vez de OBS. Que aí fica em vermelhinho essa mensagem ... às vezes as meninas querem colocar 3 horas, 10 horas, qualquer tipo de informação atrelado ao responsável, não à criança".

Como fica:
- Na lista de quem está no espaço, na coluna RESPONSÁVEL, o recado aparece em vermelho logo depois do nome (ex.: JULIANA 3 HORAS). Não fica escondido atrás de um botão: está sempre à vista. Quando a coluna está estreita, o recado desce para baixo do nome (nunca some).
- O recado é do responsável, não da criança: aparece em todas as crianças dele (o mesmo CPF ou telefone), na lista, nos carrinhos, no "Saíram há pouco" e nos Finalizados do dia.
- Escrever: no computador, passe o mouse na linha e toque em "+ recado", ao lado do nome do responsável; ou abra a comanda e toque em "Recado do responsável". Escreva (até 80 letras) e toque em Guardar (ou Enter).
- Mudar ou apagar: toque no recado vermelho na lista, ou em "Mudar" na comanda. "Apagar o recado" tira de todas as crianças do responsável.
- A comanda mostra o recado num quadro vermelho no alto, com quem escreveu e quando. O atendimento (a venda) também mostra o recado, só para ler.
- Toda a equipe escreve. Cada mudança fica no registro do cliente (quem e quando).
- O OBS da criança (alergia, restrição) continua como era: é da criança e só aparece com um toque.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Saíram há pouco" só da unidade (2.71)

Pedido do dono (27/11): "No Saíram há pouco, ele está mostrando as 2 unidades. Um exemplo, criança que estava no Morumbi e saiu há pouco no Anália, está mostrando no Morumbi ... Só pode mostrar o Saíram há pouco da sua unidade. O gestor pode ver tudo."

Como fica:
- O botão "Saíram há pouco" (o número) e a lista mostram só as crianças que saíram na unidade do computador: no Morumbi, só quem saiu no Morumbi; na Anália, só quem saiu na Anália. É a mesma regra da lista de quem está no espaço (a unidade e a Casa Tom do mesmo lugar, quando estão juntas).
- O gestor vê as saídas das duas unidades.
- A unidade da saída é a da visita (onde a criança estava). O servidor passa a mandar a unidade de cada visita para a tela.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Insta: as conversas do Instagram e do WhatsApp num lugar só, para o gestor ver (2.70)

Pedido do dono (27/11): "um módulo tipo notas, que eu coloque Insta ... a mesma estética ... fazer um traqueamento com o Instagram, de maneira com que eu conecte a minha conta e eu consiga visualizar as mensagens e receba notificação do histórico de conversas ... como se fosse um CRM ... e também já a parte de conectar o WhatsApp para que a gente visualize também o WhatsApp". Respostas dele: o WhatsApp pelo QR Code (como o WhatsApp Web) e o aviso só quando um cliente começa uma conversa.

Onde fica: o endereço /insta do site (ex.: playspace2.com.br/insta), com o login de gestor do Play Space (a equipe não entra). Nos Ajustes do Play Space, o gestor tem o cartão "Insta" com "Abrir o Insta". Dá para pôr na Tela de Início do celular (vira um app).

As telas (a mesma cara do Play Space Notas):
- Conversas: Instagram e WhatsApp juntos, a mais nova em cima, com a foto (ou as iniciais), o símbolo do Instagram ou do WhatsApp, a última mensagem ("Loja:" quando foi a loja que respondeu), a hora, o número de não lidas, e as marcas "cliente" (cliente do Play Space, achado pelo telefone do cadastro) e "sem resposta" (o cliente falou por último). Busca pelo nome, @ ou telefone; filtros Todas, Instagram, WhatsApp, Não lidas e Sem resposta; e por conta, quando há mais de uma.
- A conversa: as mensagens do cliente à esquerda e as da loja à direita, por dia, com a hora; foto, vídeo, áudio e arquivo aparecem marcados. O cliente do Play Space mostra o nome do responsável e da criança. "Ver perfil" (Instagram) e "Copiar número" (WhatsApp). Abrir marca como lida; dá para marcar como não lida. Daqui não se responde: a equipe continua respondendo no celular da loja.
- Ao vivo: a tela pergunta a cada 12 segundos o que mudou; a mensagem nova aparece sozinha na lista e na conversa aberta.
- Contas: ligar o Instagram e o WhatsApp (os passos estão na própria tela, com os endereços para copiar).
- Avisos: ligar e desligar o aviso e ligar os avisos no aparelho (os mesmos avisos dos pedidos de autorização; quem já recebe aqueles, recebe estes).

O aviso no celular: quando um cliente começa uma conversa (a primeira mensagem dele, ou a primeira depois de um dia sem falar), no Instagram ou no WhatsApp, chega "Instagram · @conta · conversa nova" (ou "voltou a falar") com o nome e a mensagem. O toque abre a conversa no Insta. Não apita a cada mensagem.

Como ligar o Instagram (uma vez):
1. A conta do Instagram da loja precisa ser profissional (Empresa ou Criador).
2. Em developers.facebook.com/apps, criar um app do tipo Empresa e adicionar o produto Instagram → "Configuração da API com login do Instagram".
3. Copiar o ID do app do Instagram e a chave secreta para o Insta (Contas) e salvar.
4. No app da Meta: o endereço de retorno (OAuth) e o webhook (o endereço e o token de verificação), que o Insta mostra para copiar; ligar o campo "messages".
5. Adicionar a conta da loja como "Testador do Instagram" no app e aceitar o convite no Instagram da loja.
6. No Insta, "Conectar uma conta do Instagram": o Instagram pergunta se libera. As conversas recentes vêm na hora (sem contar como não lidas). Pode ligar mais de uma conta (ex.: Play Space e Casa Tom).
Depois disso, as mensagens chegam pelo webhook, na hora, e o Insta ainda confere a lista de conversas a cada 3 minutos (depois das respostas do Play Space, sem atrasar ninguém) e a cada minuto com o Insta aberto. O acesso da conta dura 60 dias e é renovado sozinho.

Como ligar o WhatsApp (uma vez):
1. Um servidor pequeno ligado o tempo todo com a Evolution API (gratuita), contratado à parte (a hospedagem do site não roda esse programa).
2. No Insta (Contas), o endereço do servidor e a chave (apikey); "Salvar e conferir" testa a ligação.
3. "Conectar um número", com um nome (ex.: Morumbi): aparece o QR Code; no celular da loja, WhatsApp → Aparelhos conectados → Conectar um aparelho. Conectado, as conversas antigas (as 60 mais recentes, até 40 mensagens cada) chegam sozinhas, sem contar como não lidas. Grupos ficam de fora. Dá para conectar vários números (um por loja).
4. O celular da loja continua funcionando igual. Como é pelo QR Code (não é a conexão oficial da Meta), existe um risco pequeno de o WhatsApp bloquear o número; o Insta só lê (nunca manda mensagem), o que deixa o risco baixo.

Segurança: só o gestor do Play Space entra. O webhook do Instagram só aceita mensagens assinadas pela Meta (com a chave secreta do app) e o de cada número do WhatsApp só aceita o endereço com o token dele. A chave secreta do app, o acesso das contas e a chave da Evolution ficam no banco do Play Space (fora do site); a tela só mostra o final deles.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota de produto (NF-e) da Casa Tom Morumbi, direto na SEFAZ-SP (2.69 + Notas 192)

Pedido do dono (27/11): "No Morumbi, por enquanto, eu quero também colocar a opção de nota de produto. Aí, para emitir nota de produto, por enquanto, é só pelo site de nota fiscal ... Você consegue copiar esse mesmo modelo e fazer o traqueamento na Sefaz?" Respostas dele: série 2 só do sistema (a série 1 continua no site), impostos iguais aos da nota nº 10 e só clientes de São Paulo.

Como ficou:
- Casa Tom Morumbi → Vendidos do dia: cada venda tem o botão "Nota de produto". Ele abre a folha com os produtos da venda (nome, quantidade, valor e o NCM), a forma de pagamento e os campos do cliente: CPF, celular (para o WhatsApp), nome, CEP, rua, número, bairro, complemento e e-mail (opcional).
- O CEP preenche sozinho a rua, o bairro e a cidade (e o código da cidade que a nota precisa). CEP de fora de São Paulo: a folha avisa e não deixa emitir.
- O CPF de um cliente que já recebeu nota de produto traz o endereço da última nota; o CPF de um cliente cadastrado no Play Space traz o nome e o celular.
- "Emitir a nota de produto": a nota vai para a SEFAZ-SP pelo Play Space Notas, com o relógio contando. A SEFAZ recusou: "A nota não saiu" com o motivo explicado (NCM, inscrição estadual, CPF…). A resposta não veio: o sistema confere lá pela chave da nota por até 2 minutos e meio (nunca sai duas); "Conferir de novo na SEFAZ" se ainda não apareceu.
- Autorizada: a folha mostra "NF-e nº X · série 2 autorizada" com o protocolo, e o PDF (o DANFE, no mesmo desenho da nota nº 10 do site) abre ali, com Imprimir, Enviar no WhatsApp e Salvar. Na lista, a venda fica com "NF-e X" em verde.
- Impostos como a nota nº 10: Simples Nacional (CSOSN 102), venda dentro de São Paulo (CFOP 5102), NCM 9503.00.99 (brinquedos), sem frete. O gestor muda o NCM de um produto na própria folha; o NCM fica guardado para as próximas notas daquele produto.
- Cancelar: só o gestor, na folha da nota ("Cancelar esta nota") ou no Notas, com o motivo. A SEFAZ aceita até 24 horas depois da nota.
- A equipe também recebe os produtos das vendas do dia (antes só o gestor recebia, para o lápis e a lixeira), para a atendente poder emitir a nota.

No Play Space Notas (versão 192, para enviar ao site separado):
- Conta → "Nota de produto (NF-e) · SEFAZ-SP": Simulação, Teste (homologação, sem valor fiscal) ou Produção; os dados da loja que vão na nota (já vêm os da nota nº 10: razão social, inscrição estadual, endereço, CEP, inscrição municipal), telefone e e-mail da loja (a SEFAZ pode pedir), série 2, primeiro número, NCM padrão e informações complementares; "Testar conexão com a SEFAZ-SP"; e a lista das notas de produto, cada uma com o PDF, o XML, "Conferir na SEFAZ" e Cancelar (gestor).
- Começa em Teste (homologação): a nota passa por todas as conferências da SEFAZ, mas não vale como nota fiscal (o PDF sai com SEM VALOR FISCAL e o nome do cliente vai como pede a SEFAZ no teste). Depois de testar, o gestor muda para Produção.
- A numeração: a nota recusada não gasta o número (a próxima usa o mesmo); se o número já tiver sido usado por outra nota, a próxima pula sozinha.
- Usa o mesmo certificado A1 da nota de serviço. A nota de serviço (NFS-e) continua igual.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota fiscal espera o governo, com o relógio, e aparece sozinha (2.68)

Pedido do dono (27/11): "quando eu solicitar a nota por dentro do sistema, eu preciso que a nota já carregue, ela não está carregando. Mesmo a nota sendo emitida lá no governo, ele está dando que a nota ainda não foi emitida. Eu preciso que ela já abra, tipo, fique um tempo de 20 segundos ... o tempo que precisar, e contando esse tempo, e assim que ela carregar no outro sistema, ele já puxar para esse."

O que acontecia: o Play Space pedia a nota ao Play Space Notas, que pedia ao governo (o Emissor Nacional) uma vez só. Se o governo demorava ou a resposta se perdia no caminho (o tempo esgotou, o servidor do site cortou a espera), a folha dizia "A nota não saiu", mesmo quando o governo já tinha emitido. E o PDF da nota era tentado só 3 vezes em uns 5 segundos.

Agora (na folha da compra e na "Nota com outro valor"):
- Enquanto a nota vai e volta do governo, a folha mostra o relógio (0:01, 0:02…), e o botão fica "Emitindo a nota…" (não dá para tocar duas vezes).
- O governo recusou (os dados, o CPF, o certificado): "A nota não saiu", com o motivo, na hora.
- A resposta não veio ou veio cortada (o governo pode ter emitido): em vez de dizer que não saiu, o sistema confere lá por até 2 minutos e meio, com o relógio correndo: a lista do Play Space Notas e as notas da empresa no governo (o mesmo "Trazer do governo" do Notas). Achou a nota (o mesmo CPF/CNPJ, o mesmo valor, emitida agora e que não é a nota de outra compra): marca a compra com o número do governo e carrega a nota. Não achou: "A nota ainda não apareceu", com o botão "Conferir de novo no governo".
- Tocar em Emitir de novo depois de uma resposta perdida: antes de emitir, o sistema confere se a nota da outra vez saiu. Nunca sai nota em dobro.
- A nota emitida: a folha busca o PDF oficial de 4 em 4 segundos, por até 45 segundos, com o relógio e o aviso "O governo costuma levar de alguns segundos a 1 minuto. Pode continuar atendendo: a nota aparece aqui sozinha". Chegou, aparece sozinho (com Imprimir, WhatsApp e Salvar).
- Sem o PDF oficial em 45 segundos: aparece o comprovante da nota (o da 2.59, com a chave e o QR) e a busca continua por trás, de 15 em 15 segundos, por até 5 minutos; quando o oficial chega, ele troca sozinho e avisa.
- A nota antiga (marcada há mais de 10 minutos) não fica esperando: busca uma vez e mostra.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A aba Comissões: cada atendente por unidade, os pedidos, trocar ou excluir (2.67)

Pedido do dono (27/11): "entre o painel e o de baixo, eu quero que você coloque uma aba escrita comissões, onde vai aparecer o nome de todos os atendentes por unidade ... trocar Anália, Casatom Anália, Casatom Morumbi, para ver os atendentes de cada unidade e ver quanto que dá ... clicando neles, eu consigo destrinchar e ver proveniente de qual pedido essas comissões. Ter a opção de trocar de atendente aquela comissão ou excluir."

Só o gestor: para a supervisora, a atendente e o computador da loja a aba não aparece, a tela não abre (nem pelo endereço) e o servidor recusa. A aba fica na barra do lado (e na de baixo, no celular), logo abaixo do Painel; no menu aberto, no grupo Gestão; e no Painel, o atalho "Comissões". Ela substitui os "Ajustes de comissão" da 2.53.

- No alto: a unidade (cada unidade ativa, e Todas) e o período (Este mês, Mês passado, Hoje, Ontem ou Outro dia). Abre na unidade do aparelho, no mês.
- O total da comissão da unidade no período, quantas vendas têm atendente e quanto elas venderam.
- Cada atendente da unidade (as pessoas com usuário que vendem nela, em Ajustes → Equipe) com as vendas, o vendido, os cadastros e o total da comissão, pelas mesmas regras das Finanças → Comissões.
- Tocar no nome abre os pedidos de onde vem a comissão: cada pedido (o que foi vendido junto no mesmo atendimento) com o dia, a hora, o cliente, cada item com o valor e a comissão (e a regra), e a comissão do pedido.
- Trocar: passa o pedido inteiro (e a comissão) para outra atendente.
- Excluir: pergunta antes; a comissão sai e o pedido fica "Sem atendente". A venda e o caixa não mudam. Para devolver, o card "Sem atendente" mostra essas vendas, com "Escolher quem fez". No cadastro novo, Excluir tira a comissão do cadastro (o cliente continua cadastrado).
- Tudo fica no registro do cliente: "Comissão ajustada" ou "Comissão excluída", de quem, para quem e por quem. As Finanças acompanham.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A revisão geral depois da queda: o servidor não refaz a mesma conta para cada tela (2.66)

Pedido do dono (27/11): "Esse sistema ele não pode cair igual mais cedo, que caiu ... Pode fazer uma regressão completa de todos os sistemas e já solucionar as falhas que você identificar como críticas".

O que a revisão achou: cada tela aberta (os computadores das lojas, o celular do gestor) pergunta ao servidor a cada 1 segundo se mudou alguma coisa (o pulso), e as Finanças a cada 3 segundos. Cada pergunta somava tabelas inteiras do banco e, além disso, a cobrança por atraso e a baixa automática liam todos os cadastros (não havia índice de "quem está no espaço"). Com um banco de 15 mil clientes, cada pulso custava cerca de 60 ms de processamento; com 8 telas abertas, a resposta subia para cerca de 300 ms (pico de 600 ms), só com as telas paradas; num movimento de loja cheia (10 telas e uma gravação a cada 3 s), o pulso passava de 1 segundo e a lista levava 2,4 s para chegar. Em hospedagem compartilhada, isso ocupa a maior parte do processador da conta, e qualquer movimento a mais deixa tudo lento ou fora do ar.

O que mudou (só no servidor; para a equipe, nada muda na tela):
- O índice de quem está no espaço: a cobrança por atraso e a baixa automática procuram só as crianças que estão lá.
- O pulso é calculado uma vez e serve a todas as telas por 1,5 s (o das Finanças, por 2,5 s).
- Quando alguém grava (uma entrada, uma venda), todas as telas recarregam a lista de clientes ao mesmo tempo. Agora a lista é montada uma vez (até 2 s) e as telas que chegam juntas esperam essa uma ficar pronta, em vez de cada uma montar a sua.
- A "marca do banco": todo pedido que grava muda a marca (antes de a resposta sair), e o que estava guardado deixa de valer na hora. A tela seguinte já vê a novidade, sem esperar.
- A cobrança por atraso roda uma vez por segundo para todas as telas juntas (antes, a cada pulso de cada tela).
- Medido com 15 mil clientes, na mesma máquina, 2.65 contra 2.66:
  - 8 telas paradas: o pulso caiu de 296 ms (pico 592 ms) para 28 ms (pico 68 ms).
  - Um "dia de loja" acelerado (10 telas e uma gravação a cada 3 s, por 1 minuto): o pulso caiu de 1,3 s (pico 4 s) para 0,28 s, e a lista recarregada de 2,4 s para 0,6 s. Nenhum erro nas duas.
- Folga de memória: a lista inteira com 15 mil clientes usa perto de 130 MB no PHP; o servidor sobe o limite para 512 MB quando a hospedagem deixa (muitas vêm com 128 MB).

Onde ver o que aconteceu numa queda: os erros do servidor vão para o registro de erros do PHP da hospedagem (cPanel → Métricas → Erros, ou o arquivo error_log na pasta playspace/api). Em hospedagem compartilhada, o cPanel também mostra em Métricas → Uso de recursos se a conta bateu no limite de processador ou de pedidos ao mesmo tempo (o erro 508 "Resource Limit Is Reached"). Quando o servidor fica fora do ar, os computadores da loja continuam funcionando sem internet e mandam tudo quando ele volta.

A revisão (27/11, de madrugada, com a loja fechada): a fila inteira do servidor (179 roteiros), a prévia inteira (128) e os 27 roteiros com servidor próprio rodaram na 2.66. Nenhuma falha nova; os que falham são os mesmos de antes (roteiros antigos que esperam regras que mudaram depois, como o "Link" nas formas de pagamento e a reimpressão liberada para a equipe na 2.57). Nenhum erro do PHP do sistema no registro de erros durante a fila inteira.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O nome do cliente em destaque no cupom dos carrinhos (2.65)

Pedido do dono (27/11): "no cupom desses que eu selecionar mais de um, no caso só carrinho, ele pode imprimir todos juntos, com o nome do cliente, né?"

- O cupom dos carrinhos marcados (Imprimir cupom e o da Dar baixa) sai com todos juntos, num cupom só.
- Quando os carrinhos são de clientes diferentes, cada carrinho começa pelo nome do cliente (o responsável), em negrito; embaixo, o carrinho e a criança, o telefone e a hora em que saiu (e voltou). Na tabela do pagamento, cada linha diz o carrinho e o cliente.
- Quando são todos do mesmo cliente, o nome dele vai uma vez só no alto (com o telefone) e ele assina embaixo.
- O carrinho de bebê e o fusquinha só existem no Morumbi (Ajustes → o serviço → "Tem nas unidades", desde a 1.99). A prévia, com dados de exemplo, mostra carrinhos no aparelho de exemplo (Anália) só para teste.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Marcar os carrinhos, dar baixa em todos e imprimir um cupom só (2.64)

Pedido do dono (27/11): "uma opção de selecionar os carrinhos e dar baixa nos carrinhos que eu selecionar todos de uma vez. E uma opção, quando eu selecionar os carrinhos, imprimir cupom fiscal de todos os carrinhos lá embaixo. Todos os carrinhos que eu selecionei. Aí só deixa selecionar os que for da mesma forma de pagamento. Se não for, ele aparece uma mensagem na tela, carrinho com forma de pagamento diferente da dos selecionados".

- Cada carrinho da lista da tela inicial tem um círculo no começo da linha. Tocar marca o carrinho (o círculo fica verde com o check e a linha fica verdinha); tocar de novo desmarca.
- Só entram juntos os carrinhos com a mesma forma de pagamento (a que foi paga na entrada: Pix, débito, crédito, dinheiro, Link, ou as mesmas formas, se dividiu). Tocar num carrinho com outra forma mostra a mensagem "Carrinho com forma de pagamento diferente da dos selecionados" e ele não é marcado.
- O carrinho que ainda tem valor a receber na devolução (o fusquinha, que é cobrado na volta, ou o que ficou para pagar depois) não entra no lote: a mensagem diz para dar a baixa nele sozinho, pelo Devolveu, onde se recebe o pagamento.
- Com algum carrinho marcado, aparece embaixo da lista a barra com quantos estão marcados, a forma de pagamento e o total, e os botões Desmarcar, Imprimir cupom e Dar baixa.
- Imprimir cupom: um cupom só (a via da loja), com cada carrinho (o nome da criança, o responsável e o telefone, a hora em que saiu) e o total pago na entrada naquela forma. Os carrinhos continuam marcados (dá para dar a baixa depois).
- Dar baixa: todos os marcados voltam para a loja de uma vez (cada um com a sua linha de devolução, como no Devolveu) e sai o cupom da devolução dos carrinhos, um só, com a hora em que voltaram. O Desfazer do aviso põe todos de volta na lista.
- O cupom fica na reimpressão de cada cliente (Reimprimir cupom, na ficha).
- Com carrinhos marcados, a tela não se atualiza sozinha para a versão nova (espera desmarcar ou dar a baixa).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os campos de data com a cara do sistema (2.63)

Pedido do dono (27/11): "melhore o campo de todas as datas. Não tá conversando com o sistema. A data, ela tem que ser na mesma dinâmica. Tipo, bonitinho, meio abaulado" (com a foto do "Outro dia" do Caixa do dia, com o calendário quadrado do navegador).

- Todo campo de data do Play Space e das Finanças (Caixa do dia, Finalizados, festa, venda futura, agenda, relatórios, freelancers, adiantamento, comissões, contas a pagar...) virou um botão arredondado, nas letras e cores do sistema, com o ícone do calendário e a data em dd/mm/aaaa ("Escolher a data" quando está vazio).
- Ao tocar, abre o calendário do próprio sistema: o mês em cima com as setas, os dias da semana, os dias redondos (hoje com o anel coral, o escolhido pintado de coral) e, embaixo, "Hoje" e "Limpar". Os dias fora do permitido (por exemplo, depois de ontem no "Outro dia") ficam apagados e não dão para escolher.
- Solto na tela (o "Outro dia"), o botão é abaulado como os outros botões; dentro de um formulário, ocupa a largura do campo e tem o mesmo canto dos outros campos.
- Dá para usar no teclado: Enter abre, as setas andam pelos dias, Page Up/Page Down trocam o mês, Esc fecha.
- Por trás, o campo de data continua o mesmo (o valor e o aviso de mudança), então o que já acontecia ao escolher a data continua igual. A tela não se atualiza sozinha com o calendário aberto.
- O mesmo arquivo (datas.js) é usado nas Finanças.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O que o gestor faz fica na unidade do cliente, e a lixeira no histórico (2.62)

Pedido do dono (27/11): "quando um gestor fizer algum tipo de alteração, se o cliente está no Anália, a alteração tem que ir para o Anália. Se o cliente está no Morumbi, a alteração tem que ir para o Morumbi. O gestor ele não pode ter esse poder de trocar a unidade ... ele só edita e visualiza. Ele não troca unidade, senão a gente vai mexer num centro de custo".

- O aparelho do gestor pode estar em qualquer unidade (ele vê todas). O que o gestor faz num cliente fica na unidade do cliente, não na do aparelho: a venda, o pagamento, a troca de forma de pagamento, o pedido (nota, alteração), o cancelamento, a devolução, o cupom e a linha do dia.
- A unidade do cliente: a da visita de agora (dele ou de alguém da família no espaço); fora do espaço, a da última visita (ou da última compra) da família. Mexer numa venda ou num pagamento que já existe: a unidade dela. Só um cliente novo, sem visita nem compra, fica na unidade do aparelho.
- A entrada dada pelo gestor num aparelho (Login do gestor no computador da loja) é daquela unidade, e o que é vendido junto com ela também.
- A festa marcada não troca de unidade (saiu a escolha da unidade em "Mudar o tema, o horário ou o dia"); para outra unidade, cancela e marca de novo.
- Para a equipe nada muda: vale a unidade do aparelho dela.
- A lixeira do gestor no histórico do cliente (o dono: "aqui no histórico, eu também quero uma lixeirazinha para o gestor poder excluir se caso necessário"): em cada compra, só para o gestor. É a mesma dos Finalizados do dia: pede o motivo, a compra sai (o que foi pago sai do caixa, para devolver ao cliente; as horas dela saem do saldo) e fica nos cancelamentos e na linha do dia.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Os outros computadores se atualizam sozinhos (2.61)

Pedido do dono (27/11): "dá para atualizar todos os computadores de maneira automática, sem eu precisar ficar clicando em atualizar, eu atualizar só um computador e os outros atualizarem automaticamente?"

- Atualizar um computador (versão no rodapé → Atualizar agora) põe a versão nova no site. As outras telas abertas conferem a versão do site a cada 2 minutos (antes, só ao abrir) e se atualizam sozinhas.
- Elas esperam o momento livre: nenhuma folha aberta (cadastro, pagamento, cupom, nota), nada escrito num campo, nenhuma nota sendo emitida, sem a fila de quando cai a internet, e 20 segundos sem ninguém mexer. Antes de recarregar, o aviso "Atualizando o Play Space para a v…". A pessoa continua dentro.
- Uma vez só por versão: se a tela nova não vier, não fica recarregando.
- Só vale a partir da 2.61: os computadores numa versão anterior precisam ser atualizados uma última vez (ou fechar e abrir o Play Space, que ao abrir já pega a versão do site).
- As Finanças já se renovavam sozinhas (1.64).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Mais rápido, a senha trocada tira dos outros computadores e a NF nos Finalizados do dia (2.60)

Pedido do dono (27/11): "o sistema tá muito lento ... tá lento para trocar as abas", "quando eu trocar senha, eu quero que deslogue de todos os computadores", "quando a NF não estiver emitida, coloca ela vermelhinha, e quando a NF estiver emitida, coloca ela verde. Aí você só pode emitir NF depois de finalizar o cliente. Pode tirar aquela opção de onde está" e "a atendente me falou que marcou PCD e não contou PCD".

Mais rápido (medido com 15 mil clientes, num computador 4 vezes mais lento):
- A lista leve: o servidor manda cada cadastro só com o que não é o de sempre (a lista caiu de 7 MB para 2,3 MB) e uma assinatura. Sem nada novo, a resposta é curta ("igual") e a tela não refaz nada: a atualização de cada 30 s caiu de 1,4 s para 0,3 s.
- A tela acha cada cadastro e cada família por um índice: a ficha abre em 3 ms (eram 0,2 s) e a família sai na hora (eram 0,1 s por busca).
- O Banco de horas desenha os primeiros 60 clientes (eram 150; a busca acha todos) e guarda a ordem alfabética: a aba abre em 0,2 s.
- A tela de antes (sem atualizar) continua recebendo a lista inteira, como antes.

A senha trocada:
- Trocar a senha (a própria, a de alguém na Equipe ou a de uma unidade) tira essa pessoa de todos os outros computadores na hora: eles voltam para a tela de entrar com o aviso "A senha foi trocada. Entre de novo com a senha nova." Quem trocou a própria senha continua dentro. Nas Finanças, o mesmo.

A NF:
- A nota fiscal sai só depois de finalizar o cliente (saiu do espaço e devolveu os carrinhos), para todos, o gestor também.
- O botão NF saiu da ficha. Nos Finalizados do dia, cada linha com compra tem o botão NF: vermelho sem a nota, verde com a nota emitida. Tocar abre a nota da compra (com mais de uma compra, escolhe qual). Com alguém da família ainda no espaço, o botão mostra o cadeado.
- No histórico do cliente, a NF sem emitir é vermelha e a emitida é verde.

O PCD:
- Conferido: a criança marcada PCD no cadastro pela atendente paga a metade da recreação avulsa na saída (65 min: R$ 80, contra R$ 160 sem PCD), com "PCD 50%" no item. Os computadores da loja nas versões antigas (2.51, 2.54) não mostram a linha do desconto: precisam atualizar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O comprovante da nota quando o governo não entrega o PDF (2.59)

Pedido do dono (27/11): "a nota já foi emitida, tá lá no sistema, só que ela não carregou aqui" (o governo não entregou o PDF oficial, o DANFSe; o Notas mostrava a página de reserva "PDF oficial da NFS-e").

- Quando o governo não entrega o PDF oficial, a folha da nota mostra o comprovante da nota feito no Play Space, igual ao do Play Space Notas: número, data, prestador (CNPJ e inscrição municipal), tomador, serviço, valores, a chave de acesso e o QR da consulta pública (quem recebe aponta a câmera e abre a nota oficial no site do governo).
- O aviso na folha diz que é o comprovante; "Buscar o PDF oficial de novo" tenta o do governo outra vez.
- Imprimir, Enviar no WhatsApp e Salvar usam o comprovante. Vale também na "nota com outro valor".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota fiscal do cliente em atendimento, só o gestor (2.58)

Pedido do dono (27/11): "só o gestor pode tirar a nota fiscal ... elas só podem tirar do finalizado. Do em atendimento, elas não podem tirar NF. Só o gestor."

- Cliente em atendimento = alguém da família (mesmo responsável/CPF) no espaço, ou um carrinho fora da loja.
- Em atendimento: o botão NF da ficha mostra o cadeado para a equipe; tocando, aparece "Cliente em atendimento: a nota fiscal sai depois da saída (nos Finalizados do dia). Antes disso, só o gestor tira a nota." A folha da compra (pelo histórico) e a "nota com outro valor" também não abrem para a equipe. O servidor recusa o pedido da nota.
- Finalizado (saiu, devolveu o carrinho): a equipe tira a nota normalmente (pela ficha, pelos Finalizados do dia ou pelo histórico).
- O gestor tira a nota a qualquer hora. A nota já emitida a equipe vê (Imprimir, WhatsApp, Salvar) a qualquer hora.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A reimpressão pela equipe a qualquer hora (2.57)

Pedido do dono (27/11): "a reimpressão pode ser feita pelos operadores do cupom, tá?".

- Ficha → Reimprimir cupom: toda a equipe reimprime qualquer cupom guardado, a qualquer hora (antes, a atendente só nos 2 minutos depois do cupom). O cupom reimpresso continua com a faixa "REIMPRESSÃO" e a data.
- Lembrete do PCD (confirmado pelo dono): o desconto é só na recreação avulsa, 50% do valor de cada 30 minutos (R$ 80 → R$ 40). Pacote de horas não tem desconto.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O botão "PCD" com cadeado na ficha (2.56)

Pedido do dono (27/11): "uma opção que fique bloqueada, escrito PCD, que só o gestor pode marcar caso não seja marcado no início do atendimento".

- Na ficha do cliente, o botão "PCD" com o cadeado. Marcada, ele fica verde: "PCD 50%".
- O gestor marca ou desmarca direto. A atendente toca, e a folha pede a senha do gestor (o gestor digita ali). Sem a senha, ou com a senha errada, não marca.
- Com a criança no espaço, vale já nesta visita: a recreação lançada até agora (e ainda não paga) cai para o valor com o desconto; a saída e o cupom saem com "Desconto PCD 50%". Desmarcada, volta ao valor cheio (o que já foi pago não muda).
- Fica no histórico: "Marcada como criança PCD ... durante a visita ... por JOÃO (senha do gestor CAMILA)".
- O "Editar cadastro" do gestor (Ajustes → Cadastros) também acerta a recreação da visita quando muda a marca PCD.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. NF para todo mundo e o desconto PCD no cupom (2.55)

Pedido do dono (27/11): "NF eu tenho que poder emitir pra todo mundo, viu? Tipo, que seja pacote de horas que comprou" e "no cupom tem que sair o desconto do PCD".

- A recreação avulsa (a conta que a visita soma) também tem nota fiscal, depois da saída.
- "Nota com outro valor": para o cliente sem compra com valor aqui (as horas que vieram do sistema anterior entram com valor zero; um pacote pago antes). Escreve o valor e o que sai na nota (já vem "Recreação infantil: pacote de horas"), e a nota sai na hora pelo Play Space Notas, pelo CNPJ da unidade (com a troca Morumbi/Anália).
  - O botão NF da ficha abre a nota com outro valor quando o cliente não tem compra com valor; na escolha da compra e na folha da nota há o link "Nota com outro valor".
  - Em produção a nota fica guardada: entra nas notas do dia, no faturamento em notas das Finanças e no histórico do cliente ("Nota fiscal nº ... emitida com outro valor"). Imprimir, Enviar no WhatsApp e Salvar, como a nota da compra. Só o gestor cancela.
- Cupom da criança PCD: a recreação sai pelo valor cheio, com o subtotal, a linha "Desconto PCD 50%" e o total pago (na venda, na saída e no que ficou para pagar na saída).
- Na tela da saída, a linha da recreação da criança PCD mostra "PCD 50%".
- Lembrete: o desconto PCD vale só na recreação avulsa e no tempo além do pacote. Pacote de horas, carrinhos e produtos não têm desconto. A marca PCD fica no cadastro (só o gestor muda depois de cadastrado: Ajustes → Cadastros → Editar cadastro); a ficha mostra "Criança PCD" embaixo do nome.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O botão "NF" na ficha do cliente (2.54)

Pedido do dono (27/11): "pode fazer um botão NF, ele aí ... do que eu ter que entrar no histórico do cliente, muito trabalho".

- Na ficha do cliente, ao lado do Vender, o botão "NF". Com uma compra hoje, abre direto a nota dela (emitir, ou ver a nota emitida com Imprimir, WhatsApp e Salvar).
- Com mais de uma compra hoje, pergunta "qual compra?" (as compras de hoje). Sem compra hoje, mostra as últimas compras (a mais recente em cima) para escolher.
- O histórico do cliente abre junto, do lado, como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Ajustes de comissão": as comissões do dia e trocar quem fez a venda (2.53, só o gestor)

Pedido do dono (27/11): "às vezes as meninas lançam errado. Quem colocou a comissão, o gestor tem que poder ajustar ... uma aba só para isso, que é ajustes de comissão ... a comissão de todas as meninas, tipo Anália, Morumbi, e as comissões do dia e uma opção de ajustar quem que foi que fez essa comissão".

- A tela "Ajustes de comissão" (só o gestor) abre pelo Painel (no cartão "Para aprovar", ao lado de Histórico) e pelo menu do computador (Gestão).
- Escolha o dia (Hoje, Ontem ou outro) e a unidade (Todas, Anália, Morumbi, as Casa Tom). Em cima, cada vendedora com as vendas, o valor vendido, os cadastros e a comissão (pelas regras das Finanças). Embaixo, cada venda e cada cadastro novo do dia, com quem fez.
- "Trocar": escolha quem fez de verdade. A venda inteira (o que foi vendido junto no mesmo atendimento) passa para ela, com a comissão; no cadastro novo, a família cadastrada junto. Fica no registro do cliente (de quem, para quem e quem trocou), e as Comissões das Finanças já mostram o nome novo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Casa Tom: "Sinal de 50%" no pagamento e a aba "Sinais" (2.52)

Pedido do dono (27/11): "às vezes as meninas vendem um vestido e o cliente só dá o sinal de 50%, aí pode colocar sinal 50% já automaticamente do valor e deixar esse cliente nesse filtro ... para cobrar os outros 50% na saída".

- No pagamento da Casa Tom há o botão "Sinal de 50%". Tocado, o sistema calcula sozinho a metade (o sinal) e o que fica para a retirada, e pede o nome e o telefone (WhatsApp) do cliente. A forma de pagamento é a do sinal (pode dividir, como sempre).
- A venda sai inteira (o estoque baixa, a comissão é de quem vendeu); no caixa entra só o sinal. O cupom diz o total, o sinal pago e "FALTA R$ X NA RETIRADA", com o nome do cliente.
- A aba "Sinais" da Casa Tom (com o número no menu) mostra quem deu o sinal e ainda vai buscar: o cliente, o telefone (com o atalho do WhatsApp), o produto, quando foi, quem vendeu e quanto falta. Quando o cliente vier, "Receber o restante": a forma de pagamento (a soma tem que dar o que falta) e sai o cupom do restante. O cliente vai para "Já buscaram" (últimos 7 dias).
- Se a venda do sinal for excluída, o sinal fecha sozinho como cancelado. Cada Casa Tom vê os sinais dela; o gestor vê todos.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A forma de pagamento "Link" (link de pagamento) em todos os pagamentos e nas Finanças (2.51)

Pedido do dono (27/11): "no forma de pagamento, coloca o link também. E no financeiro também traga essa opção, porque às vezes elas geram um link por fora e só dão entrada no pacote ... pacote, produto, pode colocar em todas, casa tom".

- Em todo pagamento (pacote, recreação, produto, festa, carrinhos e a Casa Tom) há a forma "Link", ao lado de Pix, Dinheiro, Crédito e Débito. Pode dividir com as outras, como sempre.
- O caixa do dia mostra o Link à parte (cinco formas). O "Ajustar caixa" e a troca da forma de pagamento também passam o valor para o Link (ou do Link para outra forma).
- Finanças: o Link de pagamento aparece nas formas de pagamento (painel, resumo do dia e o PDF) e no Controle de caixa, à parte, como o dinheiro (não entra na conferência com a Rede).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Finalizados do dia → "Ajustar caixa": passar o valor de uma forma de pagamento para outra (2.50)

Pedido do dono (26/11): "às vezes o caixa alguém colocou no débito e era no crédito. Elas não podem alterar o valor, elas só podem jogar o valor para outra classificação ... ele pode ser desmembrado, ele não pode ficar faltando e não pode passar".

- No caixa do dia (Finalizados do dia), ao lado do Imprimir, o botão "Ajustar caixa". Ele abre os pagamentos do caixa (o dia e a unidade que estão na tela), separados por forma: Pix, Dinheiro, Crédito e Débito.
- Toque no pagamento que está na forma errada e diga em que forma foi: "Tudo no Pix / Dinheiro / Crédito / Débito", ou escreva quanto foi em cada forma (dividido). A soma tem que dar o valor pago: o aviso diz "Falta R$ X" ou "Passou R$ X", e só salva com "A soma bate".
- O valor nunca muda (só a forma). O caixa, as Finanças e o cupom fiscal acompanham. Fica no registro (quem ajustou) e o gestor recebe o aviso, como na troca da forma de pagamento.
- Qualquer pessoa da equipe ajusta; quem não é o gestor vê só o caixa da unidade dele. Vale também para o caixa de ontem ou de outro dia escolhido.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O sistema de notas sem pedir login: entra sozinho pelo Play Space e pelas Finanças (2.49, com o Notas 191)

Pedido do dono (27/11): "não precisa pedir login do sistema de nota. Pode deixar logado direto."

- Quem está dentro do Play Space (ou das Finanças) neste navegador entra no sistema de notas sem digitar nada: na folha "Nota fiscal" da compra (emitir, ver o PDF), no Notas aberto em /notas e no Notas dentro das Finanças (Emitir nota), e no "Trazer das notas fiscais" dos Fornecedores.
- Como funciona: o Play Space dá um bilhete assinado, que vale 2 minutos; o Notas confere a assinatura com o segredo da ponte (o arquivo notas/api/ponte-segredo.php, feito sozinho pelo Play Space na primeira vez, só o servidor lê) e abre a sessão.
- No Notas, quem entra assim aparece como "Play Space" (a equipe: emite a nota) ou "Play Space (gestor)" (o gestor do Play Space e a conta principal das Finanças: também cancela). Em Conta → Usuários os dois aparecem com "entra sozinho pelo Play Space". A conta principal do Notas continua a mesma.
- Para entrar com outro login no Notas (por exemplo a conta principal, para trocar o certificado): Conta → Sair. Depois de Sair, o Notas fica na tela de entrar (com o login e a senha) e tem o botão "Entrar pelo Play Space (sem senha)".
- Num navegador onde ninguém entrou no Play Space nem nas Finanças, o Notas continua pedindo o login (protegido).
- Precisa do Notas 191 no site (playspace-notas-191.zip, no lugar do 190). Sem ele, a folha da nota pede o login do Notas, como antes, e avisa para enviar o Notas novo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota emitida carrega na folha da compra: Imprimir, Enviar no WhatsApp e Salvar (2.48, com o Notas 190)

Pedido do dono (26/11): "eu quero que a nota já carregue aqui, tem a opção de eu imprimir, ou a opção de eu enviar no WhatsApp do cliente, ou a opção de eu salvar a nota".

- Com a nota emitida, a folha "Nota fiscal" da compra busca sozinha, no Play Space Notas, o PDF oficial da nota (o DANFSe) e mostra ali mesmo, com três botões: Imprimir, Enviar no WhatsApp e Salvar a nota.
- A nota é achada pela nota da compra (a do botão Emitir), pelo número marcado, ou pelo CPF, o valor e o dia (a nota feita no site do governo e marcada aqui com outro número aparece com "no governo, nº X"). Sem achar, o sistema busca no governo as notas da empresa e procura de novo; se ainda não achar, avisa, com "Tentar de novo".
- Enviar no WhatsApp: abre a conversa do cliente (o celular do cadastro) com a mensagem pronta (número da nota, valor, chave de acesso e o endereço da consulta pública) e salva o PDF, para anexar na conversa (clipe → Documento). No celular, o compartilhar já leva o arquivo.
- Salvar a nota: baixa o PDF ("NFS-e nº - cliente.pdf"). Imprimir: a janela de impressão do PDF.
- O gestor que corrige o número da nota na folha vê a nota certa carregar de novo.
- Notas 190: o PDF da nota aceita a empresa pelo endereço, para o Play Space abrir a nota da empresa da compra sem trocar a empresa aberta no Notas (com o Notas 189, o Play Space troca e volta).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Casa Tom: o "Alterar valor" só para mais (2.47)

Pedido do dono (26/11): "aqui só pode alterar o valor para mais, tá?".

- No pagamento da Casa Tom, o "Alterar valor" só sobe o valor do produto, para todos (também o gestor). O título diz "só para mais (para menos, é o Desconto)".
- Valor menor que o da tabela é recusado ("Aqui o valor só sobe. Para menos é desconto: use o Desconto, só o gestor"). O servidor também recusa.
- O motivo é opcional (sem motivo, fica "AJUSTE PARA MAIS").

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Finalizados do dia: a venda de pacote junto com a Play, a Casa Tom à parte (2.46)

Pedido do dono (26/11): "por que esse da Gisele tá junto com os da Casa Tom? Ele deveria estar junto com os de cima, do Play ... foi uma venda de pacote, não uma venda de produto".

- Nos Finalizados do dia, a venda sem entrada da Play (o pacote vendido pelo "Vender pacote", sem a criança entrar) aparece logo abaixo das saídas, em "Vendas sem entrada (pacote vendido, produto)".
- As vendas da Casa Tom (da unidade Casa Tom ou do cliente da loja) ficam numa parte só delas, no fim: "Casa Tom hoje (produtos)".
- No alto, a contagem separa: "X vendas sem entrada · Y vendas da Casa Tom".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Casa Tom: o lápis e a lixeira do gestor nos Vendidos do dia (2.45)

Pedido do dono (26/11): "o da Casa Tom, eu quero um lapisinho e uma lixeirinha, igual a gente fez no outro, pra mim poder o gestor alterar o valor caso o valor seja lançado errado".

- Em Casa Tom → Vendidos do dia, cada venda tem, só para o gestor, o lápis e a lixeira, ao lado do Reimprimir. A equipe continua só reimprimindo.
- O lápis abre "Corrigir o valor da venda": o valor certo de cada item e como o cliente pagou de verdade (Pix, dinheiro, crédito, débito; a soma tem que dar o total), com o motivo. Se a venda foi paga numa forma só, a forma acompanha o total sozinha.
- A correção muda a venda, o pagamento (no mesmo horário: o caixa do dia é o mesmo), as Finanças, as comissões e o cupom fiscal. O cupom guardado é trocado pelo corrigido ("valor corrigido"), e a linha da lista mostra "valor corrigido pelo gestor". Fica na linha do dia, com o que mudou e o motivo.
- A lixeira abre "Excluir a venda": sai a venda inteira; o que foi pago sai do caixa (a folha mostra quanto devolver ao cliente); os produtos voltam ao estoque. Fica nos cancelamentos (venda cancelada, com o motivo) e na linha do dia; a venda some dos Vendidos do dia.
- Por dentro: o cupom guardado agora sabe de quais vendas ele é (papeis.vendas, migração 54). Os cupons de antes da 2.45 acham as vendas pela hora (as da loja entre o cupom anterior e ele).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O pacote vendido e as horas usadas na mesma linha (2.44)

Pedido do dono (26/11): "usou o pacote 2 horas e meia, mas elas venderam o pacote. Além dele ter usado as horas, ela ainda vendeu o pacote ... tem que colocar as duas coisas".

- Nos Finalizados do dia, a linha da saída mostra o valor do que foi vendido (o pacote) e, embaixo, as horas do pacote que a criança usou ("e usou 2h30 do pacote").
- O pacote vendido depois da saída, no mesmo dia (a família compra na hora de ir embora, pelo "Vender pacote"), vai para a última saída da família antes da venda. Antes ficava separado, em "Vendas sem entrada".
- A venda nunca fica escondida: sem uma saída da família para ela, aparece em "Vendas sem entrada" até a saída acontecer.
- As horas "do pacote" não contam a recreação avulsa nem o além do pacote (que são cobrados na própria saída).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A lixeira do gestor nos Finalizados do dia (2.43)

Pedido do dono (26/11): "eu quero uma lixeirazinha vermelha pra mim quando eu quiser excluir um pedido que às vezes lançou errado ... só pro gestor".

- Nos Finalizados do dia, cada linha (a saída, o carrinho devolvido, a venda sem entrada) tem, só para o gestor, a lixeira vermelha.
- Excluir pede o motivo. A saída sai com o que foi vendido nela para a criança: as horas usadas voltam ao saldo, as horas compradas nela saem e o que foi pago sai do caixa (o aviso diz quanto devolver ao cliente). O carrinho devolvido sai com o valor. A venda sem entrada é cancelada.
- Se as horas compradas naquela visita já foram usadas em outra, a exclusão é recusada (exclua a outra primeiro, ou acerte no Banco de horas).
- Fica nos cancelamentos ("saída excluída pelo gestor") e na linha do dia, com o motivo e o nome do gestor.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Casa Tom: subir o valor sem pedir; carrinho: cancelar na tolerância (2.42)

Pedidos do dono (26/11).

- "No Casatom eu quero poder ajustar o valor para mais do produto sem pedir autorização, só se for desconto": no pagamento da Casa Tom, "Alterar valor" aparece para toda a equipe. Subir o valor do produto vale na hora (o motivo é opcional). Baixar é desconto: só o gestor; a equipe usa o "Dar desconto", que pede ao gestor.
- "No carrinho também tem que ter a opção de cancelar com a tolerância": o cancelar no prazo (o mesmo de cancelar a entrada, em Ajustes) vale para todo carrinho. O carrinho pago na saída (o de bebê) cancela devolvendo o valor ao cliente: o pagamento sai do caixa, e o cancelamento fica com o valor, a forma, o motivo e o nome da atendente.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O pacote vendido sem entrada conta na lista do dia (2.41)

Pedido do dono (26/11): "quando eu clico no botão vender pacote, ele tá entrando como sem valor pro caixa ... vendi um pacote para Gisele e ele não tá somando".

- O Caixa do dia (os valores por forma e o total) já somava o pagamento do pacote. Quem mostrava "sem valor" era a lista dos Finalizados: cada saída somava só as compras da própria criança.
- Agora a venda do dia que não caiu em nenhuma saída vai para a saída de alguém da mesma família no mesmo dia (as horas são do CPF). Se ninguém da família saiu (nem está no espaço), ela aparece em "Vendas sem entrada", com o valor e o "a receber".
- A saída que só usou as horas do pacote mostra "usou o pacote" e quantas horas, em vez de "sem valor".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Qual produto foi no pacote (2.40, Finanças 5.5)

Pedido do dono (26/11): "no produto ... tem que escrever qual produto que é. Se é um carrinho, se é uma casinha ... para que a gente veja o que tem mais saída".

- Em "Alterar pacote" (na venda e na saída), ao lado do valor do produto, o campo "Qual produto" (ex.: CARRINHO, CASINHA). Com valor de produto, é obrigatório.
- Quem aprova vê o nome no pedido; o registro do dia também ("pacote R$ 300 + produto CARRINHO R$ 60 = R$ 360").
- A venda guarda o nome e o valor do produto. Nas Finanças, em Vendas e pacotes, o cartão "Produtos dentro do pacote" mostra do que mais sai para o que menos sai (quantos e quanto, por unidade). No Destrinchar do dia, o pacote aparece "com CARRINHO".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Ajustar as vezes no crédito de uma compra já feita (2.39)

Pedido do dono (26/11): "às vezes as meninas podem colocar só uma vez e foi mais de uma ... entrar na venda que elas fizeram e alterar a quantidade de vezes".

- Na ficha do cliente, em Compras, cada compra paga no crédito tem "Ajustar as vezes" (com as vezes de agora, por exemplo "Crédito 1x · Ajustar as vezes").
- A folha mostra 1x a 12x. Até 4x qualquer pessoa salva; de 5x a 12x só o gestor, ou a senha do gestor digitada ali.
- Vale para o pagamento inteiro (as compras do mesmo responsável pagas no crédito na mesma hora). As Finanças passam a contar as vezes novas.
- Fica nos registros: "Crédito ajustado: 1x → 3x", com o valor, a hora do pagamento e quem ajustou.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Fica na Casa Tom, as sapateiras das crianças cadastradas juntas e o valor alterado na Casa Tom (2.38)

Pedidos do dono (26/11).

- "Ele tá voltando pro Play Space sem eu clicar": cada vez que os dados chegavam, a pessoa com a unidade marcada voltava para a unidade dela, e a tela da Casa Tom (Vendidos do dia, Produtos) voltava para Vender. Agora fica na Casa Tom do mesmo lugar e na tela em que estava.
- "Quando eu anexo 2 ou 3 crianças, tem que dar a opção de escolher 3 sapateiras": as crianças cadastradas juntas já vêm marcadas em "Quem vai entrar?"; a entrada de todas pergunta a sapateira de cada uma, uma depois da outra.
- "No Casatom ... editar valor do pedido para o gestor": no pagamento da Casa Tom, "Alterar valor · só o gestor" (o produto, o valor novo e o motivo). Vale na hora, o cupom sai com o valor novo e fica nos registros (o pedido de valor, aprovado pelo próprio gestor).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Anália: Play e Casa Tom separados (2.37)

Pedido do dono (26/11): "No Anália, pode deixar sem esse botão ir para a casa Tom. Lá o play é separado da casa Tom".

- Em cada lugar, "Play e Casa Tom" fica juntos (troca por dentro, como o Morumbi) ou separados (como a Anália, de fábrica).
- Separados: não aparece "Ir para a Casa Tom" nem "Ir para a Play Space"; quem entra numa das duas fica nela (a tela e o servidor não deixam trocar). A tela de entrar continua com as duas unidades de lá (cada computador entra na sua).
- O gestor muda em Ajustes → Computadores da loja → "Play e Casa Tom em cada lugar" (Juntos | Separados). Fica nos registros.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O lugar do computador escolhido na tela de entrar e "Ir para a Casa Tom" (2.36)

Pedido do dono (26/11): "eu poder trocar por dentro do sistema e eu selecionar uma vez onde está essa máquina, na tela de login. E daí não tem como trocar, só se eu colocar em configurações para trocar".

- Computador da loja ainda sem lugar: a tela de entrar pergunta "Onde fica este computador?" (Anália | Morumbi) e pede a confirmação. Escolhido, a pergunta some e a tela mostra só as unidades de lá (ex.: Login Morumbi e Login Casatom Morumbi).
- Trocar o lugar: só o gestor, em Ajustes → Computadores da loja (a lista dos computadores, com o lugar de cada um). O servidor só aceita a escolha pela tela de entrar quando o computador ainda não tem lugar.
- Dentro do sistema: na Play, o botão "↔ Ir para a Casa Tom" (a Casa Tom do mesmo lugar); na Casa Tom, "↔ Ir para a Play Space". Só entre as duas do lugar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Unidade por lugar, carrinho de bebê, Vendidos do dia da Casa Tom e o voucher do shopping (2.35)

Pedidos do dono (26/11).

- "O caixa só pode visualizar a sua unidade ... Morumbi só visualiza Casatom Morumbi e Morumbi. E Anália só visualiza Anália e Casatom Anália":
  - O computador da loja fica preso a um lugar (Anália ou Morumbi): a tela de entrar mostra só os dois botões de lá. O gestor escolhe o lugar ao liberar o computador e pode trocar em Ajustes → Computadores da loja. O computador que já estava liberado aprende o lugar sozinho na primeira entrada pela unidade.
  - O servidor recusa a entrada numa unidade de outro lugar.
  - Quem tem a unidade marcada (o login da unidade ou a pessoa na Equipe) fica na unidade e na Casa Tom do mesmo lugar. Quem não é gestor vê só o movimento do lugar do aparelho.
- "No Anália Franco ... tirar ... carrinho bebê, carrinho fusquinha": o que sai da loja e volta é tirado da Anália de novo (Ajustes → o serviço → "Tem nas unidades"), uma vez.
- Carrinho de bebê (preço do dia), vendido sem a criança entrar: "Paga agora" (marcado) ou "Cobrar na devolução". Pago na entrada, a devolução mostra a forma já marcada. Na devolução (ou saída) só de carrinho de bebê, um cupom só: o da loja. Junto com o fusquinha, continua como antes (os dois na devolução).
- Casa Tom: a aba "Vendidos do dia" mostra as vendas de hoje da unidade (hora, o que foi vendido, total e forma). Um toque abre o cupom para reimprimir. Na Casa Tom, a equipe reimprime as vendas do dia; no resto, continua a regra de 2 minutos.
- "Voucher 30 minutos shopping": no cadastro da criança, embaixo do PCD. Marcado, o atendimento abre com o voucher marcado (um por visita). No atendimento, o voucher passa a ter esse nome.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Finanças: o pacote e a recreação destrinchados (2.34, Finanças 5.4)

Pedido do dono (26/11): "no Finanças eu preciso, dentro do pacote, visualizar o que foi pacote e o que foi produto dentro do pacote ... quantos PCD ... se teve recreação avulsa, PCD, também destrinchar isso".

- "Destrinchar o dia" (Controle de caixa): o tipo "Pacotes" abre em "Horas do pacote" e "Produto dentro do pacote" (o produto vendido no mesmo atendimento de um pacote), cada um com quantas vendas e o valor. O produto vendido sem pacote fica em "Produtos (sem pacote)"; na unidade Casa Tom, "Casa Tom (produtos)".
- "Recreação avulsa" abre em "Sem PCD" e "PCD", com quantas vendas, o valor e o desconto PCD dado.
- Venda a venda: "produto do pacote" e "PCD" ao lado do tipo.
- Crianças no dia (no Controle de caixa e no Destrinchar): quantas eram PCD.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Finanças: sempre os arquivos novos (2.33)

O dono (26/11): o Controle de caixa do Finanças não mostrava o que veio no 5.3 (crianças do dia, dinheiro contado, "Destrinchar o dia").

- Causa: o navegador da loja guardava o caixa.js antigo. O endereço dele (caixa.js?v=4.9) não mudou no 5.3, então o navegador não buscou o novo.
- Agora o build (tools/build_playspace.py) põe a versão do Play Space no endereço de cada arquivo .js das Finanças (?v=2.33 etc.). Cada versão nova obriga o navegador a buscar todos os arquivos de novo.
- Na hora, sem esperar: na página do Finanças, Ctrl + Shift + R (ou Ctrl + F5) recarrega tudo sem o guardado.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Casa Tom: "Dar desconto" à vista (2.32)

Pedido do dono (26/11): "no Casatom eu quero aquela opção de dar desconto igual tem no sistema da Play".

- O desconto da Casa Tom é o mesmo da Play (por valor ou por %, com motivo): o gestor dá direto; a atendente pede ao gestor (ou usa a senha dele). Ele já existia na folha de pagamento, mas fechado no fim, depois das formas de pagamento.
- Agora o painel "Venda" da Casa Tom tem o botão "Dar desconto", logo abaixo do Total: abre o pagamento com o Desconto aberto e o cursor no valor.
- Na folha de pagamento da Casa Tom, o Desconto fica antes da forma de pagamento.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Finanças: as crianças do dia, o dinheiro contado e o dia destrinchado (2.31, Finanças 5.3)

Pedido do dono (26/11): "no financeiro eu preciso visualizar por unidade quantas crianças entraram no dia ... junto com o controle de caixa ... crianças válidas e crianças canceladas. ... coloque a forma de pagamento lá, não tem dinheiro. Pode colocar pra gente colocar manualmente o dinheiro que a maquininha não vai puxar. E também ... um botão, destrinchar histórico do dia".

- Controle de caixa, em cada unidade: "Crianças no dia: N válidas · M canceladas" (as que entraram no dia, uma vez cada; as entradas canceladas no dia).
- O dinheiro: a linha "Dinheiro", com o do sistema e o campo "Contado na gaveta" (digitado à mão), com a conferência (bateu / não bateu, quanto a mais ou a menos) e quem lançou. Fica guardado como as formas da Rede (fin_caixa, forma dinheiro); só entra na situação do dia depois de lançado.
- "Destrinchar o dia": o dia da unidade por tipo (recreação avulsa, pacotes, festas, Casa Tom, carrinhos, outros), com o total, as formas e quantas vendas; depois, venda a venda (hora, o que foi, o cliente, a forma, o valor), o devolvido no dia e as entradas canceladas (com o motivo e quem cancelou).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O carrinho de bebê: a forma de pagamento já marcada na devolução (2.30)

Pedido do dono (26/11): "no carrinho bebê é o único que é dessa maneira. A gente cobra na entrada e na saída ele tem que aparecer a forma de pagamento, mas já aparecer selecionada".

- No "Devolveu" do carrinho de bebê pago na entrada, abre a folha "Devolução" com o carrinho, "pago na entrada" e a forma de pagamento já marcada (a da entrada, com o valor); um toque em "Devolver · pago no Pix na entrada" fecha, sem receber de novo.
- Na saída em conjunto, a linha do carrinho de bebê diz "pago na entrada: Pix R$ 30,00". O cupom da devolução diz "Pago na entrada: Pix R$ 30,00".
- Servidor: cada carrinho fora da loja leva "pagos" (o que já foi pago, por forma).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O histórico de autorizações (2.29)

Pedido do dono (26/11): "no gestor eu quero que você coloque também o histórico de autorização para que a gente consiga ver quem autorizou e o que autorizou".

- "Histórico de autorizações" (gestor e supervisor): no Painel (Para aprovar → Histórico), em Aprovações (embaixo) e no alto da folha Autorizações.
- Período: Hoje, Ontem, 7 dias, 30 dias ou de ... até ... (até 400 dias). Tipo: descontos, alterar valor/pacote, cancelamentos (inclui "Tirar o pacote"), crédito em 5x a 12x, notas fiscais, venda/pacote futuro. Situação: liberados, negados, esperando. Busca por cliente, quem pediu ou quem autorizou.
- Cada linha: a situação, o que foi pedido, o cliente, o motivo, quem pediu (a atendente e o login), quem autorizou ou negou, como (na tela dele, com a senha no balcão, ou ele mesmo) e quando, e o resultado. "Ver cliente" abre o histórico do cliente. No alto, o resumo do período (pedidos, liberados, negados, esperando e o total dos descontos liberados).
- Servidor: pedidos_historico { de, ate }, pelo dia em que foi pedido.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Banco de horas só com "Todas | Com tempo guardado" (2.28)

Pedido do dono (26/11): "tira também o pacote acabou. Deixa só com o tempo guardado e todos". Quem tinha outro filtro guardado vê todas.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O Banco de horas sem o filtro "No espaço" (2.27)

Pedido do dono (26/11): "tira essa opção de no espaço". O Banco de horas fica com "Todas | Pacote acabou | Com tempo guardado". Quem está no espaço continua com a etiqueta "No espaço" na linha, e a lista de quem está no espaço continua na tela inicial.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O caixa de ontem ou de outro dia, em Finalizados do dia (2.26)

Pedido do dono (26/11): "na opção finalizados do dia, eu tenho que ter uma opção de visualizar caixa de ontem, ou selecionar uma data para visualizar o caixa".

- No caixa (no alto de Finalizados do dia e na Venda do dia da Casa Tom): "Hoje | Ontem | Outro dia" (com a data). Escolhido outro dia, o caixa e a lista dos finalizados mostram aquele dia inteiro, da meia-noite à meia-noite: o recebido por forma e pelo que foi pago, os carrinhos, o devolvido, as crianças que passaram e quem saiu. "Imprimir" imprime o caixa daquele dia.
- Quem não é o gestor vê só a unidade dele, como no caixa de hoje. Ao sair de Finalizados, o caixa volta para hoje.
- Servidor: caixa_dia { dia } devolve o caixa e os finalizados do dia.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Toda busca pelo CPF, nome, telefone ou nome da criança (2.25)

Pedido do dono (26/11): "todas as buscas sejam feitas pelo CPF, por nome ou pelo telefone ... Ou pelo nome da criança".

- Uma regra só para toda busca de cliente: o CPF (com ou sem pontos), o nome do responsável, o telefone (com ou sem DDD, traço e parênteses) ou o nome da criança. Sem acento conta igual ("joao" acha "JOÃO"). O nº do cadastro e o RNE continuam valendo.
- Vale na lista do espaço, no Banco de horas, em "Todas as crianças", nos Cadastros (Ajustes), na escolha do cliente (Vender pacote, Pacote futuro, Festa, Venda futura, entrada na festa, vender produto) e no relatório por cliente das Finanças (que passa a achar também pelo CPF).
- Na escolha do cliente, o CPF vale pelo começo (três números já bastam) e o telefone com quatro números ou mais.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Tirar o pacote lançado errado, na saída (2.24)

Pedido do dono (26/11): "eu quero uma opção tirar pacote. Tipo, às vezes lançou errado, só que aí o gestor tem que aprovar tirar o pacote."

- Na saída, no bloco "Alterar pacote", o botão "Tirar o pacote". Para quem não é gestor: "Pedir para tirar o pacote" (vai para o gestor, na tela e no celular dele) e "Tirar com a senha" (a senha do gestor digitada ali vale na hora).
- É o cancelamento da venda do pacote lançado, com o motivo escrito no bloco (vazio: "PACOTE LANÇADO ERRADO") e o nome de quem atende. Liberado, o pacote sai da conta e das horas do cliente, e a saída se refaz sozinha (aparece o "Pagar avulso" se não sobrarem horas).
- Esperando o gestor, o bloco diz "Pedido para tirar o pacote enviado às hh:mm", com "Cancelar o pedido". Negado, avisa.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Conserto: "no such column: vende" (2.23)

Na loja, a 2.22 abriu com "SQLSTATE[HY000]: General error: 1 no such column: vende" e o sistema não ligava.

- Causa: a coluna nova da 2.22 (usuarios.vende, "Aparece em 'Quem está vendendo'") foi posta no passo 47 do banco, que só roda em banco antigo. O banco da loja já estava no passo 50: a coluna nunca foi criada.
- Conserto: o passo 51 cria a coluna em qualquer banco.
- Para não ficar preso de novo: se o servidor responde com erro ao abrir o sistema (ou logo depois de entrar), a tela mostra o erro com o botão "Atualizar o sistema" e "Tentar de novo" (antes ficava a tela vazia).
- Como a loja presa na 2.22 pega a 2.23 (uma vez só): entrar com o login do gestor; na tela do erro, F12 → Console → escrever `allow pasting` (se o Chrome pedir) → colar `fetch('atualizar.php?acao=atualizar',{method:'POST',headers:{'X-Pedido':'playspace'}}).then(r=>r.json()).then(j=>{alert(j.ok?'Atualizado!':j.erro);location.reload()})` → Enter.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O cupom com a atendente marcada e quem aparece como vendedor (2.22)

Pedido do dono (27/11): "no nome do comprovante tem que aparecer o nome da atendente que foi marcado, não o nome de quem tá o login ... Não precisa aparecer o nome do José e nem o nome da Renata ... como vendedores da equipe".

- O cupom diz "Atendente" com quem foi marcada, e não com o login (o login da unidade, "Login Anália", não aparece mais):
  - na venda, quem está vendendo;
  - na entrada e na saída, quem abriu o pedido ("Quem está atendendo?");
  - na devolução do carrinho, quem vendeu o carrinho;
  - sem ninguém marcado, a última atendente marcada naquele computador; o login só aparece se for de uma pessoa.
- Ajustes → Equipe → a pessoa → "Aparece em 'Quem está vendendo'": Sim | Não. De fábrica, o gestor não aparece (o dono, o financeiro) e os outros aparecem. Quem não for gestor e não vender, o gestor marca "Não".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A tela de entrar da loja sem a senha da unidade (2.21)

Pedido do dono (27/11): "esses logins pode deixar sem senha provisoriamente".

- No computador liberado pelo gestor, a tela de entrar não pede mais a senha da unidade: um toque em "Login Anália" (ou Morumbi, Casatom Anália, Casatom Morumbi) e entra. O gestor continua com o login e a senha dele.
- Provisório: em Ajustes → Computadores da loja, "Pedir a senha da unidade na tela de entrar: Não (provisório) | Sim". De fábrica, "Não". Só o gestor muda (fica nos registros). As senhas de cada unidade continuam guardadas e podem ser trocadas, para quando voltar a pedir.
- O celular e o computador de casa (sem a liberação) continuam com login e senha.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Carrinho sem sapateira e os nomes da tela de entrar (2.20)

Pedidos do dono (27/11).

- "pode tirar a opção de sapateira no carrinho fusquinha, no carrinho de bebê ... a criança não vai dar entrada ... na recreação": na venda só de carrinho (fusquinha ou de bebê), o atendimento não mostra a caixa "Dar entrada agora" nem o "Quem vai entrar?". O carrinho sai da loja, a criança não entra na recreação e a sapateira não é perguntada. Com recreação junto (um pacote, por exemplo), a entrada e a sapateira continuam como antes.
- "ajustar na tela de login. Escrito login gestor, login Anália, login Morumbi e login Casatom Anália e Casatom Morumbi": no computador da loja, os botões da tela de entrar dizem "Login Anália", "Login Morumbi", "Login Casatom Anália", "Login Casatom Morumbi" e "Login gestor" (o nome completo da unidade aparece ao parar o mouse em cima e na tela da senha).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A forma de pagamento com o pacote lançado (2.19)

Pedido do dono (27/11): "se o cliente tem horas e eu estou selecionando descontar do pacote, eu não tenho que selecionar a forma de pagamento ... A não ser que tenha um pacote lançado, aí sim eu preciso cobrar, mas descontar as horas do pacote e cobrar o valor do pacote".

- Já era assim (1.66, 2.10): a criança que entrou na avulsa pode descontar do pacote na saída; com as horas cobrindo o tempo, a forma de pagamento some e o botão diz "Usar 1h30 das horas · dar saída".
- Com o pacote lançado (vendido para pagar na saída), a saída cobra só o valor do pacote (sem avulsa) e o tempo sai das horas dele.
- O que mudou: nesse caso, a forma de pagamento diz "Forma de pagamento do pacote lançado · R$ 390" (antes: "do que o pacote não cobre"), e a nota explica que o tempo sai das horas do pacote e que o que se recebe agora é o valor do pacote.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Carrinho de bebê sem tempo em nenhum lugar (2.18)

Pedido do dono (27/11): "o carrinho de bebê não precisa rodar horas pois ele é fixo e só tem no Morumbi".

- A lista já dizia "DIA TODO" (2.15). Agora o carrinho de preço único (o de bebê) não mostra quanto tempo ficou fora em lugar nenhum:
  - na folha da devolução e na conta do responsável: "saiu às 10:00 · preço do dia";
  - nos comprovantes da devolução (as duas vias) e da conta do responsável: "Saiu 10:00 · voltou 11:10 · preço do dia";
  - no aviso da devolução, sem o "ficou".
- O fusquinha continua com o tempo (ele é cobrado por período).
- Só no Morumbi: o carrinho de bebê e o fusquinha já estão fora da Anália desde a 1.99. Para conferir: Ajustes → Serviços → o carrinho → "Tem nas unidades" (só o Morumbi marcado).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Pacote ou Avulso sempre à vista na saída (2.17)

Pedido do dono (27/11): "no final eu tenho que ter a opção de cobrar ou no avulso ou no pacote", e o pai com 3 crianças sai com as 3 de uma vez, descontando de um pacote só, ou uma no avulso e o resto no pacote.

- A saída em conjunto já fazia isso quando o responsável tem horas (2.13 e 2.14): "Pacote | Avulso" ao lado de cada nome e as horas do CPF para todas.
- Agora o par aparece ao lado de toda criança da conta, mesmo sem horas. Sem horas para ela, "Avulso" vem marcado e "Pacote" abre a venda do pacote ali mesmo (a lista dos pacotes já aberta). Vendido, o pacote entra na conta da saída ("Somar na saída") e o tempo das crianças sai dele: um pacote só para todas. Quem ficar no "Avulso" paga o avulso.
- Na saída de uma criança só e no "Descontar do pacote | Pagar avulso" de cima, é igual: sem horas, "Pagar avulso" vem marcado e "Descontar do pacote" abre a venda do pacote.
- A folha da venda diz por que abriu: "NOME está sem horas no pacote. Escolha o pacote e toque em Somar na saída".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Vender pacote, Pacote futuro e Corrigir as horas (2.16)

Pedido do dono (26/11), parte 2.

- No alto da tela inicial, dois botões novos:
  - "Vender pacote": escolhe o cliente e o atendimento abre sem a entrada (a caixa "Dar entrada agora" vem desmarcada e a lista dos pacotes aberta). Para a venda fechada por telefone. O comprovante sai como sempre.
  - "Pacote futuro" (verde): o cliente, o pacote da tabela (o valor vem sozinho), a data do pagamento e quem vende. A atendente pede e o gestor aprova (o gestor lança direto). Aprovado, entra no calendário o lembrete de COBRAR no dia. A lista fica em Festas → Vendas futuras.
- No Histórico do cliente, "Corrigir as horas" (só o gestor), para quando a equipe lançou errado:
  - somar ou tirar horas do saldo de uma criança, com o motivo. Não é venda (não entra no caixa) e fica nos registros com o nome do gestor;
  - a compra de horas lançada errada (Alterar as horas daquela compra);
  - entrou sem pacote: "Vender o pacote agora" (abre a venda sem a entrada; na saída, o tempo sai do pacote).
- O número do saldo no Banco de horas (para o gestor) abre o mesmo "Corrigir as horas".

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Carrinho de bebê sem relógio, duas vias nos carrinhos, caixa por unidade (2.15)

Pedido do dono (26/11).

- Carrinho de bebê: é um preço só o dia todo. Na lista, no lugar do relógio, aparece "DIA TODO". O fusquinha, que é cobrado pelo tempo, continua com o relógio.
- Carrinhos: todo cupom de carrinho sai em duas vias, a da loja (com a assinatura) e a do cliente: a saída do carrinho, a devolução e a conta do responsável com carrinho.
- Cupom: não sai a quantidade de horas do pacote (sem o "3h de recreação" embaixo do pacote e sem as horas depois do nome do pacote na saída).
- O botão "Descontar do pacote / Pagar avulso" e o "Pacote | Avulso" de cada criança ficaram no jeito do iPhone: o trilho cinza e o escolhido em branco, com sombra (verde no pacote, vermelho no avulso).
- Caixa do dia e Finalizados do dia: cada unidade vê só a dela (a Anália só a Anália, a Casa Tom só a Casa Tom). O gestor vê todas.
- No Caixa do dia (na tela e no papel): quantas crianças passaram pelo espaço hoje (quem saiu hoje e quem ainda está, uma vez cada).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. "Pacote | Avulso" ao lado do nome, com prioridade no pacote (2.14)

Pedido do dono (26/11): "tem que ter uma opção também de eu, tipo, cobrar no avulso. Às vezes uma opção do lado do nome da criança ... prioridade máxima no pacote".

- Na saída em conjunto, na lista dos itens, ao lado do nome de cada criança que pode usar as horas: "Pacote | Avulso". O verde (Pacote) desconta das horas do responsável; o vermelho (Avulso) cobra a visita dela. É o mesmo que o check de baixo (os dois andam juntos). No celular, o par fica embaixo do item.
- Tudo começa no Pacote (com as horas do CPF, em Ajustes → Regra das horas). Avulso só quando a atendente escolhe.
- Prioridade no pacote: a criança que paga avulso não segura as horas dela; elas ficam para os irmãos da mesma conta. Ex.: MANO com 3h paga avulso → as 3h dele cobrem as duas irmãs (1h30 cada). Para isso, na hora de confirmar, quem paga avulso sai primeiro.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O check de cada criança na saída em conjunto (2.13)

Pedido do dono (25/11): "eu preciso de uma opção pra mim, tipo, descontar as horas do pacote desse responsável. Se eu quiser selecionar todas as crianças pra descontar a hora, eu seleciono".

- Na conta do responsável com mais de uma criança (a saída em conjunto), embaixo de "Descontar do pacote / Pagar avulso", aparece "Descontar das horas do responsável", com um check verde por criança (como o da entrada).
- Marcada (verde): o tempo dela sai das horas do responsável (as dela e, faltando, as dos irmãos), e o check diz quanto ("desconta 1h30"). Sem marcar: ela paga avulso.
- "Marcar todas" marca todas de uma vez. "Pagar avulso" desmarca todas; "Descontar do pacote" marca de novo.
- Se as horas acabarem, a criança que sobra aparece apagada ("sem horas no pacote") e paga o tempo dela. Desmarcando outra, as horas passam para ela.
- A escolha continua igual depois de "Adicionar serviços" (por exemplo, vender um pacote na saída e voltar para a conta).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. As anotações do cliente, com a visualização rápida (2.12)

Pedido do dono (25/11): "uma opção de visualização rápida, de passar o mouse em cima e visualizar, às vezes, alguma informação que as atendentes coloquem. Cliente, entrada em contato tal dia, algum tipo de observação assim que as meninas consigam visualizar no cadastro do cliente sem precisar abrir outra tela".

- No Histórico do cliente (o painel da direita), "Anotações": escreva (ex.: "cliente entrou em contato dia 25/11 pedindo…") e toque em "Salvar a anotação". Cada uma fica com a data e o nome de quem escreveu; no computador da loja, toque antes em quem está escrevendo. Quem escreveu (no mesmo login) ou o gestor apaga.
- A anotação é da família (o mesmo responsável). Quem tem anotação ganha um balãozinho com o número ao lado do nome do responsável: na lista de quem está no espaço, na busca e em Cadastros. Passando o mouse em cima, aparecem as últimas anotações, sem abrir outra tela; no celular, toque no balãozinho para ver e toque de novo para fechar.
- As observações de cada criança (alergias, pintura no rosto…) continuam no OBS, como antes.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. As horas do CPF e a senha das unidades (2.11)

Pedidos do dono (25/11).

As horas do CPF: "as horas tem que estar vinculado ao CPF. Quantas crianças ele colocar, tem que dar a opção de abater do pacote ... Esse tá sendo meu maior problema".

- As horas do pacote são do CPF (Ajustes → Regra das horas → "As horas do pacote são: Do CPF (todas as crianças)", de fábrica). Qualquer criança do responsável entra com o saldo: o atendimento mostra "Dar entrada com o saldo (Xh do CPF)" e a conta "comprou / usou / saldo do CPF" somando as crianças.
- Na entrada, as horas guardadas dos irmãos que estão fora vão com a criança que entra (ela fica no pacote, com o tempo correndo como sempre). Com irmão no espaço, a criança que entra sem horas fica com uma parte igual das horas que sobram a ele (em períodos inteiros): duas crianças com 3h30 no CPF entram com 2h e 1h30.
- Na saída, o que faltar sai das horas do CPF sem precisar tocar ("Descontar do pacote" já vem marcado); "Pagar avulso" continua para quem quiser pagar. Vale para a saída sozinha e para a conta em conjunto, com quantas crianças forem.
- Os registros das crianças dizem "Horas do CPF: … passaram para a entrada de …". A conta da família (o relatório do cliente) não muda: as horas só passam de uma criança para outra do mesmo CPF.
- "De cada criança" volta ao jeito antigo (cada criança com as horas dela; na saída, as horas da família só com o toque).

A senha das unidades e o login do gestor: "pede pra colocar uma senha ... essa senha pode colocar de 1 a 6 todos e depois a opção de eu trocar lá dentro ... o login do gestor precisa ter uma opção ... essas outras opções de login são todos de operador ... Tem que ter o Casatom Morumbi".

- No computador da loja, a equipe toca na unidade e escreve a senha dela: de fábrica, 123456 em todas. O gestor troca a senha de cada unidade em Ajustes → Computadores da loja → "Senha de cada unidade".
- As unidades entram como operador. Embaixo delas, o botão "Login do gestor" abre o login com usuário e senha.
- Se faltar a Casa Tom de algum lugar (ex.: Casa Tom Morumbi), a folha dos Computadores da loja avisa e cria com um toque ("Criar agora"); daí ela aparece na tela de entrar.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O computador da loja, as horas da família, várias crianças de uma vez e o produto da Casa Tom (2.10)

Pedidos do dono (25/11).

O computador da loja: "a tela de login eu só vou querer 4: Anália, Casa Tom Anália, Casa Tom Morumbi e Morumbi ... não precisa pedir senha ... mas deixa a parte do usuário pra gente ir cadastrando as meninas que vai aparecer lá no centro de comissão".

- O gestor libera cada computador do balcão uma vez: entre com o login do gestor nesse computador → Ajustes → Computadores da loja → escreva um nome (ex.: BALCÃO ANÁLIA) → "Liberar este computador". Ao sair, a tela de entrar desse computador mostra só as unidades; a equipe toca na unidade e entra, sem senha, travada nela.
- Quem entra é a "loja" da unidade (aparece como ANÁLIA, MORUMBI, CASATOM ANÁLIA…): não aparece na Equipe nem entre os vendedores. Quem vende, cadastra e atende continua tocando no nome (as comissões continuam por pessoa); no computador da loja, o cadastro novo só fecha com "Quem está cadastrando?" tocado.
- Os usuários da Equipe continuam (para as comissões e para o gestor). "Entrar com usuário e senha" fica embaixo dos botões. O celular e o computador de casa (sem a liberação) continuam com usuário e senha, para ninguém de fora entrar pelo site.
- Em Ajustes → Computadores da loja aparecem os computadores liberados, com a última entrada; "Tirar acesso" faz o computador voltar a pedir senha (a sessão aberta nele cai na hora).

As horas da família: "quando eu entro alguém no avulso, eu tenho que, mesmo assim, ter a opção de descontar do pacote no final ... Se a pessoa tiver horas no pacote".

- As horas são da família (o mesmo responsável). A criança sem horas no nome dela (as do sistema antigo ficaram num irmão) entra na recreação avulsa, e a saída dela mostra "Descontar do pacote" ao lado de "Pagar avulso" (vem marcado "Pagar avulso", porque ela entrou na avulsa; a folha avisa "dá para descontar Xh das horas de …"). Com um toque em "Descontar do pacote", o tempo sai das horas guardadas do irmão ("Pacote da família: desconta 1h30 das horas de …"), e a cobrança avulsa sai da conta. Passa só o que tira cobrança (o que não fecha um período continua avulso). Vale na saída sozinha e na conta em conjunto. O registro das duas crianças diz "Horas da família"; o Desfazer da saída devolve as horas.
- O atendimento da criança sem horas já avisa: "a família tem Xh no pacote: na saída, dá para descontar".

Várias crianças de uma vez: "um checkzinho nas crianças ... quando eu quiser entrar uma criança só ou 2 crianças ... Aí ela fica toda marcada, verdinha".

- No atendimento do responsável com mais de uma criança fora do espaço: "Quem vai entrar?", com cada criança num botão; marcada, fica verde com o ✓ (a do atendimento já vem marcada). "Dar entrada · 2 crianças" entra todas as marcadas de uma vez (cada uma com o saldo dela ou na recreação avulsa): uma mensagem, um Desfazer, a sapateira de cada uma em seguida e um cupom de entrada só, com as duas.

O produto da Casa Tom: "no Casatom eu quero um botão vermelho escrito adicionar produto, para que os próprios operadores adicionem o valor e o produto".

- Casa Tom → Venda de produtos → o botão vermelho "Adicionar produto" (para toda a equipe): o nome (já vem o que foi buscado), o valor e, se quiser, a categoria; o produto entra no cadastro da Casa Tom e já vai para a venda. O registro diz quem cadastrou. Nome repetido não entra: com o mesmo valor, usa o que já existe; com outro valor, pede para procurar na lista (o preço de um produto só muda pelo gestor, em Produtos).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O tamanho do cupom e o ajuste da impressão do Chrome (2.09)

Pedido do dono (25/11, com a foto de uma notinha de entrada): "a notinha tá saindo muito grande. Eu consigo diminuir ela ou colocar uma opção dentro do sistema para mim fazer um ajuste da notinha?"

- Ajustes → Cupom impresso → "Tamanho do cupom": Normal (como sempre), Compacto (a logo pequena ao lado do nome da loja, menos espaço entre as partes, a letra um pouco menor) e Econômico (sem a logo, a letra menor, o mínimo de espaço). Só o gestor muda; vale na hora para todos os aparelhos e para todos os cupons (entrada, saída, devolução, pacote, festa, reimpressão e relatório do cliente). A folha mostra o cupom de teste do jeito que ele sai e quanto papel ele gasta (o de teste, uma entrada: uns 15,6 cm no Normal, 10,4 cm no Compacto e 9,4 cm no Econômico).
- O que não é do cupom: a data e "Play Space Horas" em cima, o endereço do site e o "1/1" embaixo e o papel em branco (as margens) vêm da configuração de impressão do Chrome, que a impressão direta repete. Na mesma folha, "A data, o endereço do site e o papel em branco no cupom" explica e entrega o "Ajuste da impressão" (Windows: um arquivo para abrir; Mac: um comando para colar no Terminal). Ele abre o Play Space no mesmo perfil do ícone, mas sem a impressão direta, já nesta folha. Aí: "Imprimir um cupom de teste" → Mais configurações → Margens: Nenhuma, Escala: Padrão, desmarcar "Cabeçalhos e rodapés" → Imprimir. Feche e abra de novo pelo ícone Play Space: o Chrome guarda essa escolha, e a impressão direta passa a sair sem a data, sem o site e sem o papel em branco.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Venda futura e os cadastros nas comissões (2.08, Finanças 5.2)

Pedidos do dono (25/11).

Venda futura: "no lado de festas eu quero um botãozinho verde escrito venda futura ... Elas selecionam a data que o cliente falou que ia fechar o pacote e seleciona a data de pagamento e tem que aparecer um lembrete para as meninas no calendário referente a esse pagamento desse cliente ... Obrigatoriamente tem que pedir autorização do gestor."

- Festas → o botão verde "Venda futura": escolha o cliente (a mesma busca da Festa; cliente novo: cadastre e ela abre), escreva o que ele vai fechar e o valor combinado, a data em que ele disse que fecha, a data do pagamento, toque em quem está vendendo (e, se quiser, uma observação) e "Pedir a aprovação do gestor".
- O pedido vai para o gestor como as outras liberações: aparece na tela dele (com o aviso no celular), com "Aprovar a venda futura" e "Negar"; a senha do gestor no aparelho também vale. O pedido não some da tela do gestor enquanto ele não responder. Lançada pelo gestor, vale na hora.
- Aprovada, entram no calendário (e em "Atividades da semana") dois lembretes, às 10h: FECHAR (no dia em que o cliente disse que fecha) e COBRAR (no dia do pagamento), com o cliente, o que, o valor, a vendedora e quem aprovou.
- Nas Festas, o quadro "Vendas futuras" mostra cada uma: esperando o gestor, no calendário, cobrar hoje, cobrar · atrasada, paga ou negada. "Pago" marca o COBRAR como feito; a equipe pode marcar esse lembrete (os outros da agenda continuam só do gestor). A venda em si (a festa, o pacote) continua sendo feita como sempre, quando o cliente fechar.

Cadastros nas comissões: "o nome dos cadastros tem que contar lá nas comissões ... quando eu cadastrar alguém, eles têm que puxar pra comissão".

- O cadastro novo pergunta "Quem está cadastrando?" (os vendedores da unidade); já vem marcado quem está logado, e é só tocar em outro nome se for outra pessoa. Sem nome tocado (a tela antiga), fica quem está logado.
- Finanças → Comissões: cada cadastro novo conta para quem cadastrou (uma família por cadastro: os irmãos cadastrados juntos, no mesmo dia, contam um). Na lista aparece "Cadastro novo" com o nome do responsável e das crianças. O bônus vem da regra "Cadastro novo" (Regras de comissão → + Nova regra → "Cadastro novo" → o valor fixo por cadastro); sem essa regra, o cadastro conta, mas não paga bônus.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Vendedores por unidade, as vias dos cupons e o sistema sempre aberto (2.07, Finanças 5.1)

Pedidos do dono (25/11).

- "Tira a questão dos 5 minutos do sistema, não precisa, ele tem que ficar logado, aberto na tela do atendente": a saída sozinha depois de 5 minutos parado (2.02) está desligada. O sistema fica aberto até alguém tocar em Sair.
- "Na opção de reimpressão eu tenho que reimprimir as 2 vias quando tiver a opção de 2 vias": a reimpressão volta com as duas vias (a da loja e a do cliente), as duas marcadas REIMPRESSÃO, quando o cupom tem duas (a entrada e a saída do carrinho de bebê).
- "No carrinho de bebê, ele tem que sair 2 vias também": o cupom da saída do carrinho de bebê sai em duas vias: a da loja (o responsável assina) e a VIA DO CLIENTE. O fusquinha continua com uma.
- "Tira de todos os comprovantes a quantidade de horas do pacote que o cliente tem": o cupom não diz mais as horas guardadas do cliente. Na entrada com pacote sai "Entrada 14:05 · pacote de horas"; o pacote comprado sem entrar sai com "Para (nome da criança)". O tamanho do pacote comprado ("5h de recreação") continua.
- "Os vendedores do Anália são vendedores do Anália, os da Casa Tom são da Casa Tom ... todo mundo que tiver usuário, você já pode colocar como vendedor": os vendedores de cada unidade são as pessoas com usuário daquela unidade (Ajustes → Equipe → a unidade da pessoa); quem não tem unidade escolhida aparece em todas. Na venda ("Quem está vendendo?", "Quem está atendendo?" e a venda da Casa Tom), cada unidade mostra só os seus, em ordem alfabética, e o servidor recusa o nome de outra unidade. Os nomes da lista antiga das Finanças continuam aceitos, para a tela ainda não atualizada não perder a venda.
- Finanças → Comissões: o quadro "Vendedores" mostra quem vende em cada unidade (não há mais a lista de nomes para editar ali: para pôr ou tirar alguém, Ajustes → Equipe no Play Space).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Casa Tom sem nada cortado no notebook (2.06)

Pedido do dono, com a foto da tela Vender da Casa Tom num MacBook: "O casa tom está cortando".

- O botão do quadro da venda ("Escolha os produtos", "Receber R$ ...") fica inteiro dentro do quadro (antes passava da borda direita e era cortado).
- As categorias quebram em linhas: todas ficam à vista, nenhuma cortada no fim da linha.
- A coluna "Atividades da semana" (da Play Space; o menu da Casa Tom não tem Agenda) não aparece nas telas da Casa Tom, e a tela da Casa Tom usa até 1400 px de largura: num MacBook os produtos ficam em 5 colunas (eram 3). Ao voltar para a Play Space, a coluna volta.
- Em notebook de tela baixa, a logo T O M fica inteira no alto do menu vermelho (antes ficava por baixo do primeiro botão).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O compilado novo do banco de horas: o aviso de perfil duplicado em quem já está cadastrado (2.05)

Pedido do dono: "faça um compilado mais atualizado possível de todas as horas, cancele todos os CPFs duplicados, igual a gente fez, e coloque uma observação nesses que são CPF duplicados no cadastro deles, para que a gente consiga visualizar."

- O compilado (feito fora do sistema, a partir do sistema antigo, só leitura) junta os cadastros repetidos do mesmo CPF num só, com as crianças juntas e as horas somadas, e põe nas observações de cada criança desse CPF o aviso "PERFIL DUPLICADO NO SISTEMA ANTIGO (N CADASTROS JUNTADOS)". O arquivo vai direto para o dono (tem dados de clientes: nunca fica no repositório nem em página publicada).
- Ajustes → Importar clientes e horas: até a 2.04 o aviso só entrava nos cadastros novos. Agora ele entra também em quem já está cadastrado (feito à mão ou de uma importação anterior): vai na frente da observação que já havia, e a anterior fica guardada, como em toda mudança de observação. Uma vez só: quem já tem o aviso não recebe de novo. A folha conta antes ("N que já estão cadastrados recebem nas observações o aviso PERFIL DUPLICADO") e o aviso final diz em quantos entrou.
- As horas do sistema anterior entram uma vez só por família (o CPF do responsável). O compilado mais novo pode pôr as horas da família em outra criança (a que mais usou o pacote no último ano); se uma criança desse CPF já recebeu horas numa importação anterior, a outra entra sem horas, e a folha avisa ("N de família que já recebeu as horas ... entra sem horas"). Na mesma importação nada muda: irmãos com horas próprias na planilha recebem cada um as suas.
- A importação que só põe avisos (nenhum cadastro, nenhuma hora) aparece em "Hoje na recepção" e não toma o lugar da anterior no Desfazer. O Desfazer tira os cadastros e as horas da importação; o aviso que entrou em quem já estava cadastrado fica.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A nota pelo CNPJ da unidade: Morumbi ou Anália Franco (2.04, com o Notas 187)

Pedido do dono: "o que a gente colocou é do Morumbi. Agora eu preciso colocar o certificado do Anália ... quero um botão para trocar entre Morumbi e Anália para mim saber se eu estou emitindo nota fiscal no Morumbi ou na Anália Franco".

- O Play Space Notas 187 (o pacote playspace-notas-187.zip, subido em /notas pelo cPanel, como os outros) tem duas empresas no mesmo site: cada uma com o CNPJ, o certificado, a emissão (simulação, teste, produção), a numeração, os clientes, os serviços e as notas dela.
- A conta principal acrescenta a outra em Conta → Empresas (CNPJ) → "Acrescentar outra empresa": o nome no botão (Anália Franco), o nome da atual no botão (Morumbi), a razão social, o CNPJ e a inscrição municipal. Ela nasce com os serviços (e os códigos) da atual, em simulação. Depois, com ela em uso: Conta → Certificado digital (o da Anália) e Emissor Nacional → Produção.
- O botão de troca fica no alto do Início ("Emitindo por [Morumbi] [Anália Franco]", com o CNPJ), no menu do computador e na tela de emitir ("Emitindo por ANÁLIA FRANCO · CNPJ ..."). Cada pessoa volta na empresa que usou por último. Os usuários valem para as duas.
- No Play Space (2.04), a nota em um clique sai pelo CNPJ da unidade da compra (Anália ou Casa Tom Anália → Anália; Morumbi ou Casa Tom Morumbi → Morumbi), pelo nome no botão do Notas. A folha da nota mostra "A nota sai pelo CNPJ de [Morumbi] [Anália Franco]" já escolhido, com o CNPJ, e dá para trocar ali. O Notas recebe a empresa em cada pedido, sem mudar a que está aberta na tela dele. Com uma empresa só, nada muda.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A importação traz as contas a pagar e mais fornecedores (2.03, Finanças 5.0)

Pedido do dono, com a planilha do financeiro: "essa é a planilha com fornecedor, contas a pagar, esse campo que colocamos tem que puxar tudo isso".

- A planilha só tem o que já foi pago (a última despesa é de novembro). As compras parceladas ("parc 2/10") dizem o que ainda falta: cada série (o mesmo total de parcelas, o mesmo valor e a mesma filial) continua mês a mês a partir da última parcela lançada.
- As parcelas que vencem depois do último dia da planilha entram em **Contas a pagar** (a pagar, com o vencimento), com o fornecedor, o grupo e o centro de custo da última. A que venceria antes do último dia não entra (foi paga e lançada de outro jeito).
- A conferência da importação mostra as contas a pagar achadas: quantas, quanto, de quando a quando, e a lista. O aviso do fim diz quantas foram para Contas a pagar.
- Mais fornecedores reconhecidos nas despesas (os nomes de empresa da planilha que faltavam): Muvile Confecções, Witec, Dorel, Officina do Acrílico, Vitrine Cartoon, Festíssima, Benvollf Machado, Universo Sublimático, GS1, Exata (nos honorários), Young, os laudos, Marcas e Patentes, Uber, o eletricista. Folha, extras, vales, impostos e aluguel continuam sem fornecedor.
- Conferido com a planilha do financeiro: 45 contas a pagar (R$ 33.311,23, de 25/11/2026 a 17/07/2027) e 57 fornecedores ligados a 827 despesas (eram 44 e 704). Importar de novo não repete nada; a conta paga no sistema continua paga.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A relação de produtos, a unidade de cada pessoa, uma janela só, o login com espaço, a nota em um clique, a saída sozinha e a importação na tela inicial das Finanças (2.02, Finanças 4.9)

Pedidos do dono no fim do dia da virada.

**Importar relação** ("faz um botão importar relação no produto que eu não consegui")

- O botão "Importar relação" está em Ajustes → Produtos e na aba de pacotes e produtos (só o gestor), além da tela Produtos da Casa Tom.
- A folha pergunta onde os produtos vão ser vendidos: Casa Tom, Play Space ou as duas. O que já existe com o mesmo nome fica com o preço de lá e passa a valer também onde foi escolhido.
- A Play Space mostra só os produtos dela. Os que são só da Casa Tom ficam na Casa Tom; em Ajustes, uma linha diz quantos são.

**A unidade de cada pessoa** ("quem eu selecionar a unidade não pode trocar a unidade, a não ser o gestor, que pode ver tudo de todas as unidades")

- Ajustes → Equipe → a pessoa → Unidade: "Qualquer uma (escolhe no aparelho)" ou uma unidade. Com a unidade escolhida, a pessoa só usa essa unidade: o aparelho fica nela e não troca, e o servidor guarda tudo o que ela faz nessa unidade, venha o pedido de que aparelho vier.
- Quem tem a unidade escolhida vê só o movimento dela: quem está no espaço, os carrinhos fora, as festas e os pedidos ao gestor dessa unidade (o caixa do dia já era o da unidade do aparelho). Os clientes (o cadastro) continuam à vista de todos.
- O gestor troca sempre e vê todas as unidades. Quem não tem unidade escolhida fica como antes.

**Uma janela só por computador** ("eu não quero que o sistema abra mais de uma tela no mesmo computador ... se tiver uma aberta ele dá informativo: já tem um sistema aberto")

- A segunda janela (ou aba) do Play Space no mesmo computador não liga o sistema: mostra "Já tem um Play Space aberto neste computador", com "Usar esta janela" (a outra para, com o aviso, e esta abre) e "Fechar esta". Fechada a janela, a vez fica livre.
- Vale para as janelas do mesmo navegador (o ícone Play Space abre sempre o mesmo). Um navegador diferente no mesmo computador não enxerga o outro.
- Para teste ou suporte, a opção do aparelho ps-varias-janelas (no armazenamento do navegador) deixa abrir várias.

**O login com espaço** ("tentei criar um usuário tipo Julia Alves, ele não deixou ... quero com o espaço")

- Na Equipe (e no primeiro gestor) e nas Finanças, o login pode ter espaço: "Julia Alves" fica "julia alves". Fica em minúsculas, com um espaço só entre as palavras, e o acento vira a letra sem acento.
- Antes, a Play Space tirava o espaço ("juliaalves") e as Finanças trocavam por ponto ("julia.alves").
- Para entrar, vale digitar com maiúscula, acento ou espaço a mais. Nas Finanças, quem já tinha o login com ponto entra também com o espaço. Login repetido continua recusado.

**A nota fiscal em um clique** ("com um clique, igual da Gama, já fazer todo aquele processo de emissão, só aparecer a confirmação dos dados e emitir. E pronto")

- O botão NF da compra abre a confirmação: em nome de quem, CPF ou CNPJ, e-mail, a compra e o valor. "Emitir a nota fiscal" emite na hora pelo Play Space Notas, sem abrir outra aba. Emitida, o número marca a compra sozinho.
- Por trás: o Play Space fala com o Notas do mesmo site. O cliente é achado no Notas pelo CPF/CNPJ (ou cadastrado ali, com o nome conferido), o serviço é o da compra (festa, pacote de horas ou recreação), a alíquota é a da empresa no Notas.
- O computador precisa estar com o Notas entrado (uma vez; o login do Notas dura 30 dias). Se não estiver, a própria folha pede o login e a senha do Notas.
- Cada compra tem um código de nota fixo: tocar de novo não emite outra; se a nota já tinha saído, o número é só marcado. A recusa do governo aparece na folha e a compra não é marcada.
- Com o Notas em teste ou simulação, a folha avisa antes, a nota sai no Notas e a compra não é marcada (como na 1.55). "Abrir no Play Space Notas", "Copiar os dados" e o número escrito à mão continuam para corrigir algo lá.

**Sai sozinho depois de 5 minutos** ("o computador tem que deslogar a cada 5 minutos do sistema, só por questão de segurança")

- No computador, 5 minutos sem ninguém mexer (mouse, teclado, toque) e o sistema sai sozinho, de volta ao login, com o aviso "O sistema saiu sozinho depois de 5 minutos sem uso". Nos últimos 30 segundos aparece "Por segurança, o sistema sai sozinho em X s", com "Continuar aqui".
- Não sai sem internet (não daria para entrar de novo), com registro feito sem internet esperando, nem no meio da emissão de uma nota. No celular e no tablet não sai (o gestor recebe os pedidos lá). As Finanças ficam como estavam.
- Para teste ou suporte, a opção do aparelho ps-sem-sair-sozinho (no armazenamento do navegador) desliga.

**Finanças 4.9: importar dados do sistema anterior na tela inicial** ("coloque importar dados do sistema anterior ... a opção para anexar o Excel ... na tela inicial ... ele lê todos os dados e já destrincha e já preenche tudo")

- A tela inicial das Finanças (Controle de caixa) tem o cartão "Importar dados do sistema anterior", com "Anexar o Excel". O botão abre o importador da 2.01 e já pede o arquivo.
- O importador lê as quatro abas com dados (Faturamento, Despesas com os fornecedores e os custos, Recebimentos líquidos e Rede), todos os meses. A conferência mostra, em cada aba, as linhas, a soma e os meses achados, e diz quais abas são só gráficos, comparativos e resumos (o sistema refaz com o Painel e o Relatório financeiro).
- Depois de importar, o cartão fica numa linha: quando foi, quem importou e quantas linhas, com "Importar de novo" (a planilha atualizada não repete nada). Em Lançamentos o botão virou "Importar do sistema anterior".
- Conferido com a planilha do financeiro (23 abas): 10.499 linhas, as receitas com o total da planilha e 44 fornecedores ligados às despesas.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A planilha do financeiro inteira, a equipe e o ícone do computador (2.01, Finanças 4.8)

Pedidos do dono no dia da virada.

**A planilha do financeiro** ("todas as informações que constem aí vão constar dentro do nosso sistema; fornecedor ... tudo que tiver de cadastro pode puxar")

- Finanças → Lançamentos → Importar a planilha lê também o que a planilha de verdade tem de diferente: a data escrita como texto; o ano que destoa da linha de cima no mesmo mês (2024 ou 1016 no meio de 2026: vira o ano da linha de cima); a despesa com o valor e a obs trocados de coluna; a despesa do cartão sem data (entra no dia escrito na obs ou no dia da linha de cima). Os quadros e totais do fim ficam fora.
- Tudo o que o sistema acertou na leitura aparece na prévia ("acertos na leitura"), com a aba e a linha, e fica escrito na obs do lançamento.
- O fornecedor sai da descrição da despesa (Vivo, Enel, Contabilidade Exata, Costureira Silvana...) e entra no cadastro de Fornecedores, ligado às despesas.
- Importar de novo a mesma planilha (atualizada) não duplica: o que já está fica como está, o que foi corrigido no sistema continua corrigido, o que foi tirado continua tirado. Vale também para o que foi importado antes desta versão (as linhas iguais são reconhecidas).

**Os produtos da Casa Tom**: na planilha de produtos, o que já existe com o mesmo nome fica com o preço de lá e passa a valer também na Casa Tom (o cadastro serve as duas lojas).

**A equipe**: quem sai da equipe continua guardado (com o que fez), mas solta o login. Dá para criar alguém novo com o mesmo login, inclusive de quem saiu antes desta versão.

**O ícone do computador** ("está abrindo só metade"): o instalador (Ajustes → Ícone na área de trabalho) abre a janela maximizada. Aberto pelo ícone (ou instalado como app), o sistema ocupa a tela inteira na primeira vez de cada abertura. Quem já tem o ícone baixa o instalador de novo e roda uma vez: o ícone é refeito.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Casa Tom (2.00)

O dono: "agora a gente está fazendo um sistema para a Casa Tom, lojas adjacentes ... quando eu mudar para a Casa Tom, ele tem que mudar o sistema, por dentro do sistema mesmo". Escolheu o visual mais limpo, com o menu vermelho.

**O sistema da Casa Tom**

- Com o aparelho numa unidade Casa Tom (CASA TOM ANÁLIA, CASA TOM MORUMBI), o sistema troca de cara: o menu vermelho com a logo T O M e as telas dela. Vender (busca, categorias, a lista da venda, quem está vendendo e o Receber), Vendas (o caixa do dia da Casa Tom) e Produtos (o cadastro). Aprovar e Ajustes continuam lá para o gestor.
- "Ir para a Play Space" (no alto) volta para a unidade da Play Space do mesmo lugar, no sistema de sempre.
- O Receber abre o mesmo pagamento de sempre: as formas, as parcelas, o desconto do gestor. A venda vai para o cupom ("Cupom da venda", com a logo e o nome da Casa Tom), para as comissões (quem está vendendo) e para as Finanças, pela unidade do aparelho.
- A venda vai em nome do "cliente da loja": um cadastro só, que nasce quando um aparelho entra na Casa Tom pela primeira vez. Ele não aparece nas listas e não entra no espaço.

**Os produtos por loja**

- Cada produto diz em que loja é vendido: Play Space, Casa Tom ou as duas ("Vende em", no cadastro do produto), e pode ter uma categoria.
- A Casa Tom mostra só os produtos dela; "Ver todo o cadastro" mostra todos. O atendimento da Play Space não mostra os que são só da Casa Tom.
- Produtos → Importar planilha (só o gestor): colunas PRODUTO, PREÇO e, se tiver, CATEGORIA. Os novos entram na Casa Tom; o que já existe com o mesmo nome fica como está. Linha sem preço não entra.
- A planilha dos produtos da Casa Tom (do Bling, sem repetidos, com o último preço cheio e as categorias) foi entregue ao dono para importar. Ela não fica no repositório.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O telefone com o tracinho e os serviços por unidade (1.99)

Pedidos do dono no dia da implantação.

**O telefone com o tracinho** ("separa o DDD, o 9 e o número")

- Na tela, no cupom e ao digitar no cadastro: o celular fica (11) 9-1234-5678 e o fixo (11) 1234-5678. O internacional (com o +) fica como veio.
- O que já estava guardado não muda: a tela mostra sempre com o tracinho.

**Os serviços por unidade** ("tira o carrinho de bebê da Anália e o fusquinha, não tem aqui")

- Ajustes → o serviço → "Tem nas unidades": desmarcada, a unidade não vende o serviço; ele some do atendimento, dos filtros da lista e do menu de lá, e o servidor também recusa.
- Na primeira vez desta versão, o que sai e volta (carrinho de bebê, fusquinha) já vem desmarcado na Anália (e na Casa Tom Anália). O gestor pode marcar de novo.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A planilha inteira de uma vez na importação (1.98)

Pedido do dono, na implantação: "coloque tudo em um só arquivo então para colocar só uma vez".

- Ajustes → Importar clientes e horas aceita a planilha inteira de uma vez: até 60 mil linhas (antes, 10 mil). Acima disso, o aviso "Importe em partes de até 60.000".
- A tela manda ao servidor em lotes de 400 linhas; o botão mostra "Importando… X de Y · não feche esta tela". Se a internet cair no meio, o botão vira "Continuar a importação" e segue de onde parou.
- É uma importação só: o Desfazer tira tudo de uma vez.
- Importar o mesmo arquivo de novo não repete nada: quem já está cadastrado não muda e as horas do sistema anterior entram uma vez só (a tela mostra "Nada para importar").

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. Começar as Finanças do zero e a data de nascimento na importação (1.97 · Finanças 4.7)

Pedido do dono, na véspera da implantação: "zere todo o financeiro" e "importe também o perfil do cliente".

**Começar as Finanças do zero** (Finanças → Conta, só a conta principal)

- O cartão mostra o que há hoje nas Finanças (lançamentos, conferências do caixa, festas lançadas, dias de freelancer, planilhas, adiantamento; quantos fornecedores e freelancers cadastrados).
- "Zerar as Finanças…" abre a folha: o que vai ser apagado, duas marcações (também os fornecedores; também os freelancers cadastrados) e a senha de quem está entrando, para confirmar. Senha errada não apaga nada.
- Ficam os acessos, as regras das comissões, as metas, os valores e os e-mails. O Notas não é mexido. Antes de apagar, o sistema guarda uma cópia do banco (como no Começar do zero do Play Space).
- Depois, o cartão diz quando e quem zerou por último.

**A data de nascimento na importação** (Ajustes → Importar clientes e horas)

- A planilha pode ter a coluna NASCIMENTO (dd/mm/aaaa, d/m/aa ou aaaa-mm-dd): a data vai para o cadastro e a idade sai dela. Data que não existe ou no futuro: o cadastro entra sem a data.
- Os arquivos preparados do sistema antigo já trazem essa coluna (e, nas observações, o aviso "PERFIL DUPLICADO NO SISTEMA ANTIGO" de quem tinha mais de um cadastro com o mesmo CPF).

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzzz. O PDF das Festas nos blocos coloridos (1.96 · Finanças 4.6)

Pedido do dono (com a foto do PDF das Festas): "me dá 3 opções mais modernas esteticamente". Foram feitas três (branco e limpo; faixa escura; blocos coloridos) e o dono escolheu a 3.

- A página fica creme. No alto: a logo, "Festas", o mês e a unidade, e o ursinho com o recado no balão.
- O **lucro real do mês** num bloco coral grande, com a barra da margem, o lucro por festa e o ticket médio. Se os custos passarem o valor das festas, o bloco fica vermelho.
- Ao lado, o **valor bruto** (amarelo) e os **custos** (verde, com quantas festas ainda estão sem os custos). Embaixo, festas, crianças e a receber em blocos brancos.
- **Para onde vai o dinheiro das festas**: a frase ("Dos R$ X das festas, R$ Y ficam de lucro real."), uma barra colorida e as etiquetas de buffet, salgados, papelaria, gasto do adiantamento e lucro real.
- **Cada festa** num cartão: a data num círculo colorido, o aniversariante com o tema, a unidade, as crianças e o pagamento; bruto, custos ("falta lançar" quando ainda não foram lançados) e lucro. No fim, a linha do total.
- Na segunda página, o lucro de cada festa e como foram pagas, em cartões brancos. O texto ao lado das barras do crédito (como "liberado pelo gestor") não fica mais em cima da barra.
- Os outros PDFs das Finanças (Freelancers, Caixa, Comissões, Vendas por cliente) continuam como estavam.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzzz. A Agenda abre uma vez só (1.95)

Pedido do dono: "na aba Agenda, quando abre, está dando um pequeno bug e abrindo 2 vezes".

- A parte do dia da Agenda ("Hoje, 23 de novembro" e "Também nesta semana") tinha a sua animação de subir e, desde a 1.74, também a entrada das telas. Quando a entrada terminava, a animação antiga começava de novo: a parte do dia subia duas vezes.
- Agora ela sobe uma vez só ao abrir a Agenda (no computador e no celular, para todos). Ao tocar em outro dia do calendário, a parte do dia continua subindo uma vez, como antes.
- As outras telas do Play Space e das Finanças foram conferidas: nenhuma tinha o mesmo problema.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzzz. O ✓ da senha do gestor e o menu do lado de vidro (1.94 · Finanças 4.5)

Pedido do dono, com dois vídeos de modelo ("Glassy OTP" e "Glassy Sidebar"): "coloque essas 2 animações". O primeiro vai na senha do gestor; o segundo, no menu do lado do Play Space e das Finanças, no computador.

**O ✓ da senha do gestor**

- Quando a senha do gestor libera um pedido na hora (desconto, crédito em mais vezes, alterar valor, alterar pacote, nota fiscal) e quando o gestor toca em **Liberar** (no pedido em destaque ou na lista de Aprovações), aparece no meio da tela um cartão de vidro: quatro quadradinhos ligados por linhas se juntam no meio e viram um quadrado verde com o ✓ e "Liberado por" o nome de quem liberou.
- Leva uns 2 segundos, some sozinho e não segura nada: o atendimento continua por baixo, os toques passam.
- Senha errada, só pedir (sem a senha) e **Negar** não mostram o ✓.
- Com "reduzir movimento" (no aparelho ou em Ajustes), o ✓ aparece parado, sem os quadradinhos.

**O menu do lado de vidro (computador)**

- Play Space: tocar na **logo** do alto do trilho abre o trilho num painel de vidro, por cima da tela (a tela não anda), com o nome de cada item entrando um depois do outro. Uma luz clara desliza atrás do item que está sob o mouse.
- Finanças: tocar na **logo** (o ícone amarelo do alto) abre a barra escura do mesmo jeito, com os nomes, os grupos e o nome de quem entrou; o círculo do item aberto vira uma pílula.
- Escolher uma tela, tocar fora, apertar **Esc** ou tocar na logo de novo fecha. Numa janela estreita (celular, tablet em pé) nada muda.
- O trilho de ícones continua como era: o menu aberto fixo segue desligado, como o dono pediu na 1.34.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzzz. A barra de baixo das Finanças no celular com o + no meio (1.93 · Finanças 4.4)

Pedido do dono (com a foto de um modelo "Center FAB"): "no Finanças, no telefone, eu quero assim". Antes, a barra de baixo tinha as vinte telas numa fila que rolava para o lado.

- A barra agora tem cinco lugares: **Caixa**, **Visão**, o **+** redondo no meio, **Painel** e **Menu**. O + fica maior, acima da barra, encaixado num recorte dela. A aba aberta fica escura, com um tracinho coral em cima.
- O **+** abre "O que você quer lançar?": **Despesa** e **Receita** abrem os lançamentos já com o formulário novo aberto; **Adiantamento** e **Freelancer** abrem as telas deles. Tocar de novo no + (que vira um ×) ou fora fecha.
- O **Menu** abre todas as telas, nos mesmos grupos do menu do computador (Caixa e equipe; Loja · caixa do sistema; Financeiro; Conta). Quando a tela aberta não está na barra, o Menu fica aceso.
- No computador nada muda: continua o menu escuro do lado.

## 6zzzzzzzzzzzzzzzzzzzzzzzzzz. O PCD volta para a atendente (1.92)

Pedido do dono, sobre a 1.91: "pode deixar para a atendente, para o operador mudar para PCD, não tem problema". A senha do gestor que a 1.91 passou a pedir para marcar "Criança PCD" no cadastro novo saiu: a atendente marca direto, como antes. A linha do dia continua dizendo quem marcou ("Cadastrada como criança PCD · por ...").

As horas de pacote, como sempre: o pacote vendido entra no faturamento no dia da venda (com o pagamento); quando a criança usa as horas, o sistema desconta do saldo dela, sem cobrar de novo. Nada disso mudou na 1.91.

## 6zzzzzzzzzzzzzzzzzzzzzzzzz. A abertura animada, o "Começar do zero" com as Finanças e a auditoria (1.91)

**A abertura animada.** Pedido do dono (com um vídeo de exemplo): "a abertura com uma animação assim, mas sem demorar para abrir a tela". Ao tocar em Entrar (o servidor confirma a senha), o cartão do login escorrega e some desfocando; o sistema se monta em sequência: o trilho e os ícones da esquerda, o cabeçalho, os blocos do meio e a coluna da direita (no celular, a barra de baixo sobe). A tela principal aparece em menos de 1 s depois do toque; tudo fica pronto em menos de 1,5 s. Acontece uma vez por abertura (trocar de tela não repete). Com "reduzir movimento" no aparelho, ou no modo leve, entra direto, sem animação.

**"Começar do zero" (Ajustes, só o gestor, com a senha).** Pedido do dono: "tirando o sistema de nota, pode zerar todo o sistema"; escolha dele: as Finanças também (o movimento), ficando as regras e os cadastros.

- **Sai:** os cadastros (crianças e responsáveis, com as fotos), as horas compradas, as vendas e os pagamentos, as entradas e saídas, o movimento do dia, os estornos e as trocas de forma de pagamento, e o **movimento das Finanças**: os lançamentos, o controle de caixa (e os relatórios da Rede), os custos das festas, os dias dos freelancers e o fluxo de caixa deles, as planilhas importadas, os comprovantes e o Adiantamento. As marcas das metas batidas também saem (para comemorar de novo).
- **Fica:** a equipe e as senhas, a regra das horas, os serviços e preços, os pacotes, os produtos, as unidades, a agenda e os ajustes; nas Finanças, os logins, os fornecedores, os freelancers (o cadastro), as regras das comissões e as metas. O **Notas** não é tocado (é outro banco).
- A prévia mostra quantos lançamentos das Finanças vão sair. O **Desfazer** traz tudo de volta (também as Finanças) enquanto não houver cadastro novo nem lançamento novo nas Finanças.
- Como fazer no sistema da loja: entrar como gestor → Ajustes → **Começar do zero** → conferir o que sai e o que fica → senha do gestor.

**A auditoria (1.91).** Pedido do dono: "faça uma auditoria completa de todos os processos de pedidos, procura dos bugs e falhas que o operador possa explorar; auditoria em todas as contas feitas pelo sistema, descontos etc". Três revisões separadas (o que a atendente consegue fazer, as contas da venda e as Finanças); cada falha foi reproduzida numa cópia antes de corrigir. Corrigido:

- **O "a receber" não some à meia-noite.** A venda "paga na saída" de uma visita cuja entrada foi cancelada (um produto, por exemplo) ficava a receber só até a meia-noite: no dia seguinte sumia da ficha e da saída. Agora continua a receber desde a última saída da criança (olhando os últimos 60 dias), até ser recebida.
- **PCD no cadastro novo:** a atendente marcava "Criança PCD" (50% na recreação) sozinha. Agora aparece o campo "Senha do gestor"; sem a senha (ou sem internet) não cadastra como PCD. O gestor e o supervisor marcam direto. A linha do dia diz quem liberou.
- **A saída "feita sem internet" com a hora inventada:** a hora mandada só vale se nenhum aparelho da mesma unidade falou com o servidor naquela hora (antes valia só o próprio login; com outro login, ou o relógio do computador mudado, passava).
- **A unidade da venda:** a atendente fica na unidade em que entrou (e na Casa Tom do mesmo lugar), também no servidor. O gestor e o supervisor trocam.
- **A cópia de segurança:** quem baixa a cópia da semana e não é o dono das Finanças recebe a cópia sem os dados das Finanças.
- **O estorno de outra unidade:** a venda de outro dia cancelada no aparelho de outra unidade tirava o dinheiro do dia da unidade errada. O estorno guarda a unidade em que o dinheiro entrou.
- **Casa Tom:** a unidade guarda o dia em que virou Casa Tom; apagar ou renomear não muda mais o passado.
- **Comissão:** a venda de valor zero (desconto de 100%) não paga mais o bônus fixo.
- **Contas:** a divisão do desconto da conta do responsável entre as crianças errava 1 centavo em contas exatas (18,42 + 18,39 + 18,39 em vez de 18,40 para cada); os valores digitados (o "outro" da venda, os preços dos pacotes e dos serviços) ficam com 2 casas; na meta do mês, os dias fixados não passam da meta; as datas do Adiantamento e dos freelancers vão de 2000 até um ano para frente.

Conferido e **mantido como está** (era a escolha feita antes): a supervisora libera o "Alterar valor" que ela mesma pediu (1.33); todos veem o mês de cada unidade nas metas (1.87); a diária do freelancer paga a menos conta como paga, com a diferença anotada (1.65); mudar uma regra de comissão vale na hora, para corrigir (para mudar a partir de um dia, a regra tem o "desde" e o "até"). Ficaram de fora, com o motivo: as falhas do leitor de rosto (iDFace), que não está em uso; o convidado de festa que entra fora do horário da festa (anotado para uma próxima versão); o dia só com estorno nas Finanças contra a Rede (raro, conferido à mão).

## 6zzzzzzzzzzzzzzzzzzzzzzzz. A baixa automática e o Adiantamento por unidade (1.90 · Finanças 4.3)

**A baixa automática ("o relógio interno").** Pedido do dono: uma criança ficou marcada no espaço de um dia para o outro (ninguém deu a saída) e a tela mostrava 48 h. A conta da visita já parava na hora em que a loja fecha (Ajustes → "A loja fecha às", no dia da entrada; nunca mais de 12 h), mas o relógio da lista, o "passou" e o saldo de horas da tela continuavam contando.

- O relógio, o "passou" e o saldo da tela param na mesma hora da conta. A linha diz "sem saída · contou até 22:00 de 20/11"; a folha da saída explica que nada além disso é cobrado.
- Virado o dia (e passada a hora em que a loja fecha), a visita **sai sozinha**, contada só até lá, quando não há nada a receber (o pacote cobre o tempo e nada vendido ficou para a saída). Fica na linha do dia: "saída automática: ninguém deu a saída; o tempo contou até 22:00 de 20/11".
- Com algo a receber (recreação avulsa, tempo além do pacote, produto para pagar na saída), a criança **continua na lista** com o relógio parado, para a equipe dar a saída e receber. A conta é a mesma: só até a loja fechar. O gestor pode corrigir a hora da saída, como antes.
- Dois aparelhos ao mesmo tempo não dão a baixa duas vezes.

**Finanças → Adiantamento** (logo abaixo de Freelancers). Pedido do dono: "uma aba adiantamento por unidade. No Anália eu coloco 700 e no Morumbi 1500; vou discriminando do que foram esses valores e ele me dá o quanto sobrou".

- Um cartão por unidade: **Sobrou** (grande; em vermelho, "Gastou a mais"), o que veio do mês anterior, o colocado e o gasto no mês.
- **Colocar valor** (o dinheiro deixado na unidade) e **Lançar gasto** (no que foi usado: a descrição é obrigatória). O que sobra continua para o mês seguinte.
- Tocar num lançamento muda (fica "mudado", com quem e o que era); "Tirar" é para o lançado por engano (fica guardado quem tirou).
- Fica à parte: não entra no Painel, nos Lançamentos, no Relatório financeiro nem no Controle de caixa.

## 6zzzzzzzzzzzzzzzzzzzzzzz. O crédito em quantas vezes em todo pagamento (1.89)

Pedido do dono: "quando clica no crédito, tem que aparecer a opção de 1 a 4 vezes; as outras, até 12, só com o gestor liberando; de 1 a 4, liberado por operador". Até a 1.88 isso era só na venda da festa.

- **Onde**: em toda tela de pagamento: a venda (pacote, produto, recreação), a saída (e a saída em conjunto do responsável), a devolução do carrinho e o "Receber" da ficha. Ao tocar em **Crédito**, aparece "Em quantas vezes no crédito?" com **1x a 4x** (qualquer um escolhe) e o "**Mais vezes no crédito (5x a 12x)**".
- **5x a 12x**: o gestor escolhe direto. A atendente toca em "Pedir ao gestor" (aparece na tela dele, como os outros pedidos) ou "Liberar com a senha" do gestor ali mesmo; o botão de confirmar fica travado ("Peça ao gestor o crédito em 8x") até liberar. A liberação vale uma vez, para aquele cliente (na saída em conjunto, para os irmãos da mesma conta). O pedido diz de onde é ("· venda", "· saída", "· devolução", "· a receber", "· festa").
- Escolher as vezes não é obrigatório (sem escolher, fica como antes). O limite livre é o mesmo do "em até 4x" da festa.
- O servidor confere antes de registrar (na saída, antes de dar a saída) e guarda as vezes nas vendas pagas no crédito; o PDF do caixa das Finanças ("em quantas vezes no crédito") passa a contar todas as vendas, não só as festas.

## 6zzzzzzzzzzzzzzzzzzzzzz. As Festas das Finanças arrumadas (1.89 · Finanças 4.2)

Pedido do dono (com a foto da tela): "achando meio jogado as informações; alinhar mais, deixar mais intuitivo, aproveitar mais o espaço".

- A tabela das **Finanças → Festas** passou de 12 para 9 colunas e cabe na tela (antes a última ficava cortada): **Festa** (o nome, o dia e a hora, o selo "falta lançar", a unidade e o tema), **Venda** (quando e quem vendeu, as crianças, a forma de pagamento, sem repetir o valor), **Valor bruto**, os 5 campos de **Você lança** (Buffet, Salgados, Papelaria, Adiantamento, Retornado; todos do mesmo tamanho, num bloco com fundo próprio) e **Lucro real** (com a margem e o gasto do adiantamento embaixo).
- O "por criança" do buffet fica embaixo do campo sem empurrar a linha. Tudo continua igual no uso: Enter desce para a festa de baixo, o valor é salvo ao sair do campo. No celular, a tabela rola dentro do cartão.

## 6zzzzzzzzzzzzzzzzzzzzz. A Casa Tom de cada lugar como unidade (1.88 · Finanças 4.1)

Pedido do dono: "quem está no Morumbi pode trocar entre a unidade Morumbi e a Casa Tom Morumbi; quem está na Anália, entre a Anália e a Casa Tom Anália". Escolhas dele: vale a unidade do aparelho (o que é vendido com o aparelho na Casa Tom é da Casa Tom; no Play, do Play, até produto); o gestor e o supervisor trocam para qualquer unidade.

- **Ajustes → Unidades → "Criar CASA TOM ANÁLIA e CASA TOM MORUMBI"** (só o gestor; o botão aparece enquanto faltar a Casa Tom de algum lugar). O lugar de uma unidade é o nome sem o "Casa Tom" (ANÁLIA FRANCO e CASA TOM ANÁLIA são da Anália).
- **Trocar a unidade do aparelho** (o botão com o nome da unidade, no alto da tela inicial): a atendente troca só entre o Play e a Casa Tom do lugar do aparelho (MORUMBI ↔ CASA TOM MORUMBI); as outras ficam apagadas. O gestor e o supervisor trocam para qualquer uma.
- **O que é da Casa Tom**: o que for vendido com o aparelho na unidade Casa Tom. Com o aparelho no Play, tudo é do Play, até produto. Isso vale **a partir do dia seguinte** ao que a Casa Tom do lugar foi criada; antes (e nos lugares sem a unidade Casa Tom), a Casa Tom continua sendo os produtos que o Play vende, como era, para o que já passou não mudar.
- O **Caixa do dia** mostra o centro de custo por lugar ("Play Morumbi · vendido no Play", "Casa Tom Morumbi · vendido na Casa Tom"); as **Finanças → Visão geral → Play e Casa Tom**, uma linha por lugar.
- **Metas**: cada Casa Tom tem a sua meta do mês em Ajustes → Metas (como as outras unidades). A equipe de um lugar comemora as metas das duas unidades dele (o Play e a Casa Tom).

## 6zzzzzzzzzzzzzzzzzzzz. As metas do mês, por unidade (1.87 · Finanças 4.0)

Pedido do dono: "pego o faturamento do mês do ano passado, jogo 15, 20, 30%, e dá a meta do mês (por exemplo, Anália Franco 410 mil). Divido pelos dias: no fim de semana o movimento é maior, então a meta é mais alta; durante a semana eu equilibro. Se num dia não bateram, o que fizeram a mais no outro dia cobre: o que importa é entregar o mês cheio." Escolhas dele: cada unidade com a sua meta; o sistema sugere a meta de cada dia e ele ajusta; a tela mostra a meta do dia e o saldo do mês, com fogos maiores ao bater a do mês.

- **Ajustes → Metas** (só o gestor): escolha a unidade e o mês (as setas ‹ ›). Escreva o **mesmo mês do ano passado** e a **% a mais** (a meta do mês sai sozinha) ou a **meta do mês** direto. **Sábado, domingo e feriado valem** 2× um dia de semana (dá para mudar, de 1 a 5). O calendário mostra a meta de cada dia, em valores redondos, somando a do mês. Para **fixar** um dia (um feriado forte, um dia fraco), mude o valor dele: os outros dias se ajustam sozinhos; apague o valor e o dia volta a ser automático. Os feriados nacionais e os de São Paulo já vêm marcados (Carnaval, Sexta-feira Santa e Corpus Christi também). Os dois **alertas** ("quando faltar R$ X") valem para a meta do dia de cada unidade. **Salvar**.
- **No alto de toda tela**, ao lado do relógio: a meta de hoje da unidade daquele aparelho (quanto já foi, em %), e o **saldo do mês** até ontem: "na frente R$ X" ou "atrás R$ X". Um toque abre o mês: hoje, o mês, quanto falta em quantos dias, o que precisa hoje para ficar em dia, e o calendário (verde: bateu a meta do dia; vermelho: não bateu). O aparelho sem unidade escolhida mostra a meta se só uma unidade tiver.
- **Comemoração**: quando a unidade bate a meta do dia, comemoram as telas dela, as do gestor e as Finanças ("Meta do dia batida!", com o nome da unidade); o aviso vai para o celular dos gestores ("ANÁLIA FRANCO: meta de R$ 16.000 batida às 17:42…"). Quando bate a **meta do mês**, a festa é maior ("Meta do mês batida!") e vai outro aviso para o celular ("Meta do mês batida! 🏆"). Cada tela comemora uma vez.
- As vendas contam para a unidade em que foram feitas (a do aparelho). O painel do gestor mostra no "Faturado hoje" quanto da meta já foi (a unidade escolhida, ou todas as que têm meta).
- A meta do dia de antes (um valor só, somando as unidades) saiu: no lugar dela, a meta do mês de cada unidade.

## 6zzzzzzzzzzzzzzzzzzz. Os ícones novos do celular (1.86 · Finanças 3.9)

O dono escolheu, entre 3 sugestões para cada app: o **Play Space** com o castelo creme sobre o **coral** e as **Finanças** com o cartão do gráfico (barras e a seta subindo) sobre o **amarelo**.

- Play Space: o desenho novo nos mesmos arquivos de sempre (`img/icone-180.png`, `icone-192.png`, `icone-512.png`, `icone-maskable-512.png`, o `playspace.ico` do Windows e o `playspace.icns` do Mac). Vale para o ícone do celular, o do computador e o dos avisos.
- Finanças: antes usava o ícone do Play Space; agora tem o seu (`img/financas-*.png`) e o manifesto próprio (`financas/manifest.json`). No celular, "Adicionar à tela de início" nas Finanças cria um app à parte, chamado **Finanças**.
- Quem já tem o ícone na tela do celular: no **iPhone**, apague o ícone e adicione de novo (o iPhone não troca o ícone sozinho). No **Android**, ele se troca sozinho em até um dia (ou apague e adicione de novo). No computador, o atalho da área de trabalho muda ao tocar de novo em **Ajustes → Ícone na área de trabalho**.

## 6zzzzzzzzzzzzzzzzzz. As Finanças ao vivo: a tela aberta se acerta sozinha (1.85 · Finanças 3.8)

Pedido do dono: "o sistema também está comunicando com o sistema de finanças rapidamente, né? Tudo atualizando automaticamente, rapidamente".

- As Finanças sempre leram o mesmo banco do sistema (os dados são os mesmos na hora). Agora a **tela aberta** também se acerta sozinha: a cada **3 segundos** ela pergunta ao servidor se mudou alguma coisa (uma venda, um pagamento, um cancelamento, uma nota, um lançamento, o caixa, uma festa, um freelancer…). Mudou, a aba aberta busca os números de novo e se redesenha no lugar: sem recarregar a página, sem voltar para o alto e sem repetir a animação de entrada; os números que mudaram correm até o valor novo. No teste, a venda feita no sistema apareceu nas Finanças em ~3 segundos.
- **Não mexe** enquanto alguém está escrevendo num campo da tela, com uma janela aberta (um lançamento, uma ficha), com regras de comissão ainda não salvas, nas páginas a mais da lista de lançamentos, nem nas abas **Emitir nota**, **Planilhas** e **Conta**. Fechou a janela, se acerta.
- Página escondida (outra aba na frente) não fica perguntando. De minuto em minuto, a tela busca de novo de qualquer jeito.

## 6zzzzzzzzzzzzzzzzz. Os fornecedores das notas fiscais, cadastrados de uma vez (1.84 · Finanças 3.7)

Pedido do dono: "consegue ler as notas que já tem da Play Space e já deixar cadastrados todos os fornecedores que tem lá?".

- **Onde:** Finanças → **Fornecedores** → **Trazer das notas fiscais**.
- O botão pergunta ao **sistema de notas** (no mesmo navegador, com o login do Notas: o do menu **Emitir nota**) quais fornecedores mandaram nota para a Play Space. São as **notas de fornecedores** que o Notas traz do governo com **Conferir no governo → Trazer o histórico**.
- Aparece a lista: cada fornecedor com o CNPJ, quantas notas, o total e a última nota; quem já está no cadastro aparece como "já no cadastro". Todos vêm marcados; **Cadastrar os marcados** cadastra de uma vez.
- Cada fornecedor novo entra com o **nome, o CNPJ, o telefone e o e-mail** (quando a nota tem) e, nas observações, o nome fantasia, as notas (quantas, de quando a quando, o total) e a cidade. Quem já estava no cadastro (pelo CNPJ ou pelo nome) **não duplica**: só ganha o que faltava; nada do que já estava escrito muda.
- Precisa do pacote do Notas **playspace-notas-184.zip** (ou mais novo) no site.
- Vêm só as **notas de serviço** (NFS-e) do Emissor Nacional. Notas de produto (NF-e, por exemplo de mercadoria) não passam por esse sistema e não aparecem.

## 6zzzzzzzzzzzzzzzz. As telas se acertam a cada 1 segundo (1.83)

Pedido do dono: "quero que o site e o aplicativo atualizem a cada um segundo, o mínimo possível: tudo que aparecer num computador tem que aparecer imediatamente em todos os outros".

- Cada tela aberta pergunta ao servidor **uma vez por segundo** se algo mudou (eram 2 segundos). Quando muda, puxa tudo de novo: o que um computador faz aparece nos outros em **1 a 2 segundos** (no teste, em média 0,4 s).
- A pergunta é leve (uns 6 milésimos de segundo no servidor), então vários computadores ao mesmo tempo não pesam para a hospedagem.
- Quem está **no meio de uma venda, de um pagamento ou digitando** só vê a novidade quando fecha a janela, para a tela não mudar debaixo da mão. Os **pedidos de autorização** chegam na hora mesmo assim.
- Tela **escondida** (outra aba na frente, celular bloqueado) não fica perguntando; ao voltar, se acerta no mesmo segundo. A tela do gestor continua olhando os pedidos de autorização.
- As **Finanças** continuam se atualizando ao trocar de tela.

## 6zzzzzzzzzzzzzzz. O Notas sempre na versão nova, nas Finanças e no botão do sistema (1.82 · Finanças 3.6)

O dono atualizou o Notas no site, mas dentro das Finanças (Emitir nota) continuava o antigo: o navegador do computador tinha guardado a página do Notas e abria a cópia velha (o Ctrl+F5, ou Cmd+Shift+R no Mac, nem sempre limpa a página de dentro da moldura).

- A moldura **Emitir nota** das Finanças, o **Abrir em outra aba** e o botão do sistema que abre o Notas (**Emitir no Play Space Notas**) agora pedem a página do Notas com um endereço novo a cada vez (`/notas/?a=…`). Não existe cópia guardada para esse endereço, então o navegador sempre traz a versão que está no site.
- Para o computador que ainda mostra o Notas antigo: atualizar o sistema (versão no rodapé → Atualizar agora) já resolve. Se a página das Finanças ainda estiver aberta de antes, recarregue-a uma vez.
- O pacote do Notas (playspace-notas-183.zip) traz também um `.htaccess` na pasta **notas** que pede ao navegador para sempre conferir a página com o servidor (para quem abre o /notas direto pelo endereço).

## 6zzzzzzzzzzzzzz. Os dois alertas da meta ("Falta pouco para a meta!") e a meta batida no celular dos gestores (1.81 · Finanças 3.5)

Pedidos do dono: "coloque também a opção lá na configuração de eu colocar um alerta, tipo, falta tanto para minha meta. 2 alertas" e "também mandar uma notificação no telefone dos gestores, meta batida".

- **Onde:** Ajustes → **Meta do dia**, ao lado do valor da meta: **1º alerta: quando faltar** e **2º alerta: quando faltar** (por exemplo R$ 500 e R$ 200). Deixe vazio o que não quiser. **Salvar** guarda a meta e os alertas juntos.
- O alerta tem que ser **menor que a meta** (é quanto falta para chegar nela); se não for, o sistema não salva e diz por quê.
- **Quando o dia chega a um alerta**, todas as telas ligadas (a recepção, o gestor e as Finanças) mostram no alto **"Falta pouco para a meta!"** e quanto falta naquela hora (por exemplo "Faltam R$ 450 para a meta do dia"), com uns confetes, por uns 6 segundos. **Uma vez por dia em cada tela**, cada alerta. Espera o cupom fechar e não trava nada (um toque ou o Esc fecha).
- Se uma venda grande passa dos dois alertas de uma vez, aparece um aviso só; se já bateu a meta, aparece só a comemoração.
- O cartão mostra cada alerta com a hora em que chegou (**✓ 15:10**). **Ver o alerta** mostra como fica, só naquela tela. **Desligar a meta** tira a meta e os alertas.
- **No celular dos gestores:** quando a meta é batida, chega a notificação **"Meta do dia batida! 🎉"** ("Meta de R$ 3.000 batida às 15:42 · faturado hoje R$ 3.120. Parabéns, equipe!"); tocar nela abre o Painel. Chega em cada celular de gestor que ligou os **avisos no celular** (os mesmos dos pedidos), **uma vez por meta**, mesmo com o app fechado. Os alertas de "falta pouco" não vão para o celular, só para as telas.

## 6zzzzzzzzzzzzz. A meta do dia: "Meta do dia batida!" com fogos (1.80 · Finanças 3.4)

Pedido do dono: "na conta do gestor, numa configuração, ele coloca a meta do dia; quando bater a meta, todos os computadores que estiverem com o sistema ligado, inclusive o financeiro: meta do dia batida e vários foguinhos. Um campo para eu colocar o valor".

- **Onde:** Ajustes → **Meta do dia** (só o gestor vê). Escreva o valor (por exemplo 3.000,00) e toque em **Salvar** (ou Enter). O cartão mostra quanto já foi feito hoje e quanto falta, com uma barrinha. **Desligar a meta** tira; **Ver a comemoração** mostra como fica, só naquela tela.
- **Quando conta como batida:** quando o **faturado do dia** (o mesmo "Faturado hoje" do painel: o vendido desde a meia-noite, já com o desconto, as unidades juntas) chega ao valor da meta.
- **O que acontece:** cada tela ligada (a recepção, o computador e o celular do gestor, e as **Finanças** abertas) mostra **"Meta do dia batida!"**, com a meta e a hora, e os fogos por uns 7 segundos. **Uma vez por dia em cada tela.** Se o cupom (ou outra janela) estiver aberto, espera fechar.
- **Não trava nada:** dá para continuar trabalhando por cima; um toque em qualquer lugar (ou o Esc) fecha. Com "Animações: leves" (ou "reduzir movimento" no aparelho), aparece só o recado, sem os fogos.
- **No painel do gestor** (todas as unidades), o "Faturado hoje" diz quanto da meta já foi (por exemplo "72% da meta") ou "meta batida ✓".
- A equipe vê a comemoração, mas **não vê o valor** da meta nem o faturado, e não muda a meta (o servidor recusa).
- Mudar o valor da meta no meio do dia vale como meta nova: se o dia ainda não chegou nela, volta a contar.

## 6zzzzzzzzzzzz. O pedido de autorização em foco: o X vermelho e o ✓ verde (1.79)

Pedido do dono: "quando o gestor tocar na notificação do pedido e abrir o aplicativo, o pedido tem que ser a primeira coisa: aprovar ou negar, dois botões, um vermelho e um verde, só um certo e um X; ele não tem que procurar".

- Tocou no aviso do celular (com o app fechado ou aberto), o pedido **aparece sozinho, por cima de tudo**: quem pede, o que é (desconto, alterar valor, nota, cancelamento, parcelas), o cliente e o motivo.
- Dois botões grandes: o **X vermelho** (negar) e o **✓ verde** (autorizar). Respondeu, vem o próximo ("1 de 3"); sem mais nenhum, fecha.
- Também aparece ao **abrir o app** (ou voltar para ele) com pedido esperando, e, no celular, quando chega um pedido novo com o app aberto.
- **Ver depois** fecha: os pedidos de agora não voltam sozinhos (voltam no próximo aviso tocado ou quando chega outro pedido).
- Quem pede (a atendente) não vê esse cartão: continua vendo o pedido no alto da tela dela, vermelho esperando e verde quando é aprovado.

## 6zzzzzzzzzzz. O sistema de notas dentro das Finanças (1.78 · Finanças 3.3)

Pedido do dono: "no sistema de finanças, integre o sistema de notas: que ele vá para dentro das Finanças, para eu não ter que abrir outra aba; só clicar e ele já abre".

- No menu das Finanças, logo abaixo de "Notas fiscais", o item **Emitir nota** (no celular, **Emitir NF** na barra de baixo). Ele abre o **Play Space Notas aqui dentro**, numa moldura que ocupa a tela: emitir, consultar, conferir no governo, tudo sem abrir outra aba.
- É o mesmo sistema de **/notas** (as mesmas notas e o mesmo certificado). O login é o do Notas: entra uma vez e ele fica guardado no navegador.
- **Abrir em outra aba** continua, no alto, para quem preferir.
- Na aba **Notas fiscais** (o relatório notas x caixa), o botão **Emitir nota** leva direto para o sistema de notas aqui dentro.

## 6zzzzzzzzzz. Os foguetes do pacote grande e o lembrete de pedir a avaliação (1.77)

Pedido do dono: "quando lançar um pacote com mais de 10 horas, lançar uns foguetinhos" e "no final de tudo do cliente, uma mensagem na tela para lembrar de pedir a avaliação".

- **Foguetes:** a venda com pacote de **10 horas ou mais** (somando os pacotes da venda) solta foguetes que sobem e estouram em fogos coloridos, com o recado "Pacote de 20 horas vendido!" e o nome do responsável. Não segura nada: o cupom e o resto seguem por baixo, e tudo some sozinho em uns 4 segundos. Com "Animações: leves", aparece só o recado.
- **Lembrete da avaliação:** no fim de tudo do cliente (quando sai a última criança da família e não tem carrinho fora, ou quando volta o último carrinho), depois que a folha do cupom fecha, aparece o cartão **"Peça a avaliação!"**: "Antes de MARIANA ir embora, pergunte como foi o dia e peça para avaliar a Play Space no Google". Não trava a tela: some no **Pedi**, num toque fora ou em 25 segundos.
- Não aparece na saída da festa, na saída corrigida pela supervisão nem na cortesia.

## 6zzzzzzzzz. Só o gestor mexe no calendário (1.76)

Pedido do dono: "o operador não pode mexer no calendário, tipo marcar festa ou alguma coisa assim; ele só pode agendar; quem pode colocar compromissos é só o gestor".

- **O operador agenda a festa do cliente pela venda** (Vender festa → escolhe o dia no calendário → recebe), como antes. Também continua com o upgrade, o adicional e a entrada na festa.
- **Mudar a festa marcada** (o tema, o horário, o dia ou a unidade) agora é **só do gestor**. Para o operador, a folha da festa diz "fale com o gestor".
- **Compromissos da Agenda** (oficina, reunião, postagem, festa marcada à mão): criar, mudar, apagar e **marcar como feito** são só do gestor. O operador vê a agenda e o que está feito, mas não mexe.
- O servidor também recusa (não adianta tentar por fora da tela).

## 6zzzzzzzz. A barra de baixo do celular como a do Instagram (1.75)

Pedido do dono: "quando o sistema da Play Space for aberto no telefone, os ícones iguais aos do Instagram, lá de baixo".

- No celular, a barra de baixo virou uma **cápsula de vidro que flutua** um pouco acima da borda da tela, com os cantos bem redondos.
- **Só os ícones**, maiores e sem os nomes embaixo (o nome continua no botão para o leitor de tela).
- O item aberto fica numa **pílula clara**, com o ícone mais forte; ao tocar em outro item, a pílula desliza até ele.
- O número dos pedidos para aprovar aparece numa **bolinha vermelha** em cima do ícone.
- O botão **+** (cadastrar criança) fica logo acima da barra, sem encostar.
- No tema escuro a cápsula fica escura. Com "Animações: leves" ou "reduzir movimento", a pílula pula direto para o item, sem deslizar.
- No computador nada muda (o trilho de ícones do lado).

## 6zzzzzzz. As animações das Finanças também no sistema da Play Space (1.74)

Pedido do dono: "gostei muito das animações que você colocou no financeiro: coloque no sistema da Play Space".

- **Ao trocar de tela** (ou o filtro da lista do espaço), os blocos da tela entram um depois do outro, desfocados e ficando nítidos.
- **Os números correm até o valor**: os quadros do painel da gestora (no espaço, entradas, carrinhos, faturado, caixa, descontos) e os valores do Caixa do dia (Finalizados do dia). Ao abrir a tela, do zero; depois, só quando o número muda.
- **O gráfico "Entradas por hora"** cresce de baixo para cima (ao abrir o painel e quando chega entrada nova); as barrinhas das linhas enchem.
- **No menu de ícones** (no computador), o quadrado escuro do item aberto desliza até o item novo.
- **Ao passar o mouse**, o quadro do número sobe um pouco.
- A atualização automática (de cada minuto e a sincronia) **não mexe em nada**: a tela não pisca e os números não voltam do zero.
- Com **Ajustes → Animações: leves**, ou "reduzir movimento" no aparelho, nada disso acontece: os números já aparecem prontos e o menu fica como antes.
- No celular, a barra de baixo continua igual (só a tela e os números se mexem).

## 6zzzzzz. O menu da barra escura nas Finanças e o Casa Tom no Caixa do dia (1.73 · Finanças 3.2)

Pedido do dono: "esse menu" (o menu do vídeo de painel que o dono mandou) e "o Casa Tom Anália, o Casa Tom Morumbi: no Casa Tom só se vende produto; o centro de custo Casa Tom lá no sistema de atendimento também, só naquela aba de financeiro".

**O menu das Finanças (no computador):**
- Uma barra escura e arredondada do lado esquerdo, só com os ícones: o logo em cima, as iniciais de quem entrou embaixo. Os grupos (a loja e o financeiro) ficam separados por um traço.
- Ao abrir as Finanças, a barra cresce e os ícones aparecem um depois do outro.
- O item aberto fica num círculo claro, que desliza até o item novo quando a aba muda. A tela nova entra desfocada e fica nítida.
- Ao passar o mouse (ou com o Tab do teclado), o nome aparece numa etiqueta escura ao lado do ícone. O número dos cancelamentos fica numa bolinha no ícone.
- Em telas mais baixas (o notebook), os ícones ficam menores para o menu inteiro caber; se ainda assim não couber, a ponta da barra esmaece e dá para rolar.
- No celular continua a barra de baixo. Com "reduzir movimento" no aparelho, a barra já aparece pronta e nada desliza.

**O Casa Tom no sistema de atendimento (o Caixa do dia, em Finalizados do dia):**
- A linha dos produtos agora se chama **Casa Tom (produtos)**.
- No fim do Caixa do dia, o **Centro de custo**: o **Play** de cada unidade (horas, recreação, festas, carrinhos) e o **Casa Tom** de cada unidade (só os produtos): Play Anália, Casa Tom Anália, Play Morumbi, Casa Tom Morumbi. Escolhendo uma unidade, só as duas linhas dela. O devolvido hoje sai do centro de custo dele.
- O caixa impresso também traz o centro de custo.
- Nas Finanças o Casa Tom já estava: os produtos são o "Casa Tom (produtos)", a Visão geral tem o quadro "Play e Casa Tom" de cada unidade e os lançamentos têm as filiais Casa Tom Anália e Casa Tom Morumbi.

**Um acerto:** no painel da gestora, o gráfico "Entradas por hora" se refaz sempre que a largura do quadro muda (o histórico abre ou fecha). Com "reduzir movimento" no aparelho, ele ficava na largura antiga.

## 6zzzzz. As Finanças com animações (1.72 · Finanças 3.1)

Pedido do dono: "quero o financeiro com essas animações" (um vídeo de painel moderno: os cartões que aparecem um a um, os números que correm, os gráficos que crescem).

- **Ao abrir uma aba**, os cartões (os números de cima e os quadros) sobem e aparecem um depois do outro.
- **Os números dos cartões correm** do zero até o valor (e, quando o período ou a unidade muda, do valor de antes até o novo). Quando a tela só se atualiza sozinha com o mesmo número, nada se mexe.
- **Os gráficos:** as barras crescem de baixo para cima; no Relatório financeiro, a linha do resultado se desenha e as bolinhas aparecem. As barrinhas das listas (por forma de pagamento, por produto) enchem da esquerda para a direita.
- **Ao passar o mouse** em cima de um cartão de número, ele sobe um pouco.
- As cores, os textos e os números continuam os mesmos (a cara da Play Space). Quem ligou "reduzir movimento" no computador ou no celular vê tudo parado, já pronto.

## 6zzzz. A atendente troca (e divide) a forma de pagamento a qualquer hora (1.71)

Pedido do dono: "as meninas podem trocar a forma de pagamento; não precisa deixar os 2 minutos. Depois, se elas precisarem, elas conseguem editar a forma de pagamento para bater o caixa"; "e às vezes até escolher duas formas de pagamento: desmembrar, quando o cliente desmembrou".

- **Na folha do cupom:** "Trocar a forma de pagamento" fica sempre, sem o relógio de 2 minutos.
- **Depois, para bater o caixa:** no histórico do cliente, cada compra paga tem **"Trocar pagamento"**, para a atendente também, a qualquer hora. Toque na forma certa: o pagamento inteiro muda de forma, e o caixa do dia, as Finanças e o cupom fiscal acompanham.
- **Dividir em mais de uma forma** (quando o cliente pagou parte numa forma e parte em outra): embaixo de cada forma, "Dividir em mais de uma forma" abre um campo para cada forma (Pix, Dinheiro, Crédito, Débito). Escreva quanto foi em cada uma; a tela mostra "Falta R$ …" até a soma bater com o valor pago. "Salvar a divisão" reparte o pagamento (o caixa, as Finanças e o cupom fiscal acompanham). O valor mostrado é o do pagamento inteiro: as compras pagas juntas (o pacote e o produto, por exemplo) entram juntas.
- **Continua igual:** cada troca fica registrada (quem trocou, de qual forma para qual, o valor) e o gestor recebe o aviso da troca feita pela atendente. A reimpressão do cupom pela atendente continua só nos 2 minutos (depois, só o gestor).

## 6zzz. No comprovante do cliente, só o pacote (1.70)

Pedido do dono: "por mais que eu discrimine, montando um pacote, o valor do produto e o valor do pacote, no comprovante do cliente só pode sair o valor do pacote. As meninas dão o brinde: é como um presente, incluso dentro do pacote. O cliente só pode saber que tem o pacote".

A 1.66 já fazia isso no cupom da venda paga na hora. Agora vale em todo papel que o cliente recebe:

- **O cupom da saída:** o pacote (e o produto) vendido durante a visita e pago só na saída sai numa linha só: o pacote, com o valor do produto somado. O nome e o valor do produto não aparecem. O total é o mesmo.
- **O nome do pacote no papel:** sem o produto que vem com ele ("PACOTE 05 HORAS 400 · 5h", e não "… com BONECA"). O pacote sem nome sai como "Pacote de 5h".
- **A reimpressão:** os cupons guardados a partir desta versão já saem assim.
- **O cupom fiscal** (quando o módulo está ligado em Ajustes): a lista do que emitir na máquina traz o pacote com o valor do produto dentro, numa linha só.
- **O Relatório do cliente** (na tela, no papel e na planilha): o produto vendido no mesmo atendimento do pacote entra na linha do pacote.
- **O que continua discriminado:** o que é só da loja. O Histórico do cliente na tela, as Finanças (o relatório por cliente, o produto a produto, as comissões) e o estoque continuam separando o pacote do produto. O produto vendido sozinho (sem pacote) continua saindo como produto.

## 6zzy. O pedido ao gestor no alto, a tela sem barra de rolagem, o relatório por cliente, a diária 90/120 e o comprovante das despesas (1.69 · Finanças 3.0)

Pedido do dono: "quando um pedido ficar aguardando a aprovação do gestor, elas podem fechar, porém ele fica destacado lá em cima: o nome do cliente, vermelhinho, aguardando a aprovação do gestor; quando o gestor aprovar, fica verdinho, e só sai de lá quando elas clicarem e finalizarem"; "o sistema se adapta à tela, sem aquela barra de rolagem (com uma segunda tela aberta, eram duas barras)"; "no financeiro, um relatório com o nome do cliente, o pacote e o produto, tudo discriminado"; "o freelancer é 120 no fim de semana e 90 durante a semana, com a opção de trocar na tela de finanças"; "anexar o comprovante no controle de despesas: o financeiro adiciona, e o valor do comprovante tem que bater com o que está escrito".

- **O pedido ao gestor no alto (tela da atendente):** cada pedido que ela mandou (desconto, alterar valor ou pacote, parcelas, cancelamento, NF…) fica numa faixa no alto da tela, com o nome do cliente:
  - **vermelho, "Aguardando a aprovação do gestor"** (com uma bolinha piscando), mesmo com o atendimento fechado;
  - **verde, "Aprovado por … · toque para finalizar"** quando o gestor libera. Tocar abre o atendimento (ou a saída, ou as parcelas) para terminar. Fechar sem terminar: o pedido continua no alto. **Sai quando a venda é finalizada** (o desconto, o valor ou as parcelas usados);
  - **"Não aprovado por … · toque para ver"** quando o gestor nega; o cancelamento feito e a nota autorizada também aparecem. Esses saem com um toque;
  - fica só na tela de quem pediu, na unidade dela, e some sozinho depois de 12 horas.
- **A tela sem a barra de rolagem:** a página não mostra mais a barra do lado (a roda do mouse e o dedo continuam rolando). As caixinhas (atendimento, cadastro, aprovações) rolam por dentro, com uma barra fina, sem arrastar a tela de trás: com a caixinha aberta, fica só uma rolagem. Vale também nas Finanças.
- **Relatório por cliente (Finanças → Vendas e pacotes, no alto):** cada venda de pacote ou de produto no período e na unidade escolhidos, as mais recentes primeiro: quando, o cliente (responsável, criança e telefone), cada pacote (com as horas), cada produto (com a quantidade), o total (e o desconto), como foi pago (e o que falta receber) e quem vendeu. Em cima, os totais (vendido, pacotes, produtos, descontos). Tem a busca (cliente, pacote ou produto), o **PDF** e o **Excel** (uma linha por item, para filtrar).
- **A diária do freelancer (Finanças → Freelancers):** já vem **R$ 90 de segunda a sexta e R$ 120 no sábado e no domingo**. A barra "Diária do freelancer: semana … · fim de semana …" tem o **Mudar** (fica guardado quem mudou). No **Lançar dias** vêm os dois valores (semana e fim de semana), que dá para trocar só naquele lançamento; o freelancer com **diária fixa** no cadastro usa a dele.
- **O comprovante da despesa (Finanças → Lançamentos → Despesas, e Contas a pagar):** na despesa, **📎 Anexar o comprovante** (foto ou PDF, até 8 MB; na despesa nova vai junto quando lançar).
  - Escreva o **valor que está no comprovante** e toque **Conferir**: ✓ **confere** (o mesmo valor da despesa) ou ✗ **não bate** (mostra a diferença). O PDF que tem o texto (o comprovante do Pix do banco) é lido sozinho e confere na hora.
  - Na lista, cada despesa mostra: sem comprovante, falta conferir, ✓ confere ou ✗ não bate. Se o valor da despesa mudar, a conferência é refeita.
  - **Baixar** e **Trocar** (o comprovante antigo fica guardado). Os arquivos ficam na pasta de dados, fechada para a internet.
- **A janela de impressão que pisca:** o Chrome (e o aplicativo instalado) não tem um jeito de esconder de vez essa janelinha. Só um programa de impressão instalado no computador do balcão (que recebe o cupom e manda direto para a impressora) tira ela. Fica para uma próxima versão, se o dono quiser.

## 6zzx. A comissão de quem abre o pedido, o Fluxo de caixa dos freelancers e o freelancer à parte (1.68 · Finanças 2.9)

Pedido do dono: "a comissão sempre é de quem dá início no pedido do cliente, não de quem dá saída: ela oferta o pacote no início; às vezes o cliente fecha no final, mas a comissão é de quem abre o pedido"; "na aba Freelancers, um fluxo de caixa: o valor que ela passa para o gerente; conforme os freelancers são colocados como pagos, o valor vai sendo debitado, e fica o que ela precisa receber de Pix de volta"; "o freelancer fica à parte: não entra no resto".

- **Quem abre o pedido:** dar a entrada é abrir o pedido do cliente.
  - O **"Dar entrada"** (no atendimento, com o saldo ou na recreação avulsa) e a entrada rápida da lista perguntam antes **"Quem está atendendo?"**, com os nomes grandes: um toque no nome e a criança entra.
  - A venda com **"Dar entrada agora"** marcado também pede quem está atendendo (o mesmo quadro da 1.67).
- **A venda durante a visita e na saída:** com a criança no espaço, o pacote ou o produto vendido (também o comprado na saída) é de **quem abriu o pedido**. O quadro mostra **"Comissão de …"** (quem abriu e a hora da entrada) e não pede o nome de novo. O servidor confere: mesmo que a tela mande outro nome, vale quem abriu.
  - Sem quem abriu (a entrada pelo iDFace, a da festa ou as de antes da 1.68), a venda pede o nome como na 1.67.
  - A visita guarda quem abriu o pedido (também depois da saída).
- **Fluxo de caixa (Finanças → Freelancers → Fluxo de caixa):**
  - **+ Fluxo de caixa:** o valor entregue ao gerente, para quem, os dias (do dia / até o dia; vem com o próximo fim de semana) e a unidade (ou todas).
  - Na aba **Freelancers**, cada diária ou VT marcado como **pago** nesses dias (na unidade do fluxo) **sai do valor entregue**. O cartão do fluxo mostra o entregue, o pago aos freelancers (com a lista de quem foi pago), a barra do quanto já foi usado e **o que falta voltar por Pix**. Se o gerente pagou mais do que recebeu, mostra quanto ele pagou a mais.
  - **Recebi o Pix:** quanto voltou e quando (vem com o valor que falta). O fluxo fica acertado; dá para desfazer.
  - **Editar** e **Tirar** (o tirado fica guardado, com quem tirou). Dois fluxos da mesma unidade (ou um de todas) não podem ter dias em comum: cada pagamento sai de um só.
  - Na aba Freelancers aparece o aviso do fluxo aberto ("falta voltar …"); o PDF do mês dos freelancers traz o fluxo de caixa.
- **O freelancer à parte:** os freelancers e o fluxo de caixa ficam só na aba Freelancers. Não entram no faturamento e no resumo do dia, no Painel financeiro, nos Lançamentos, no Relatório financeiro nem no Controle de caixa (o teste confere que esses números não mudam).

## 6zzw. Quem está vendendo e as Comissões (1.67 · Finanças 2.8)

Pedido do dono: "toda vez que forem vender um pacote, selecionar o nome de quem está vendendo (Aline, Edjane, Karol e Maria Vitória), de forma destacada; a cada pacote, limpa, para marcar de novo; nas comissões vai constar o nome; as regras pré-configuradas e uma opção para o financeiro editar, caso mude e passe a ser 5%, 1%".

- **Quem está vendendo? (no atendimento do Play Space):** quando a venda tem um **pacote** ou um **produto**, aparece em destaque, logo acima do total, o quadro **"Quem está vendendo?"** com os nomes grandes. Enquanto ninguém toca no nome, o botão fica travado ("Escolha quem está vendendo"). Tocou no nome, ele fica marcado e a venda segue; no pagamento aparece "Vendido por …". **Cada venda começa sem ninguém marcado:** a próxima venda pede o nome de novo. A festa não pede (ela tem a tela dela).
- **Comissões (Finanças → Comissões, logo abaixo dos Freelancers):** o **trimestre** (ou o mês), com o bônus de cada vendedora (cartões com o total e o bônus de cada mês), a lista das vendas (dia, vendedora, o que foi, cliente, valor de tabela, pago, a regra que valeu e o bônus) e o **PDF das comissões**. Tocar no cartão de uma vendedora mostra só as vendas dela. A venda cancelada não aparece. A venda de pacote ou de produto sem o nome (as de antes da 1.67) aparece à parte ("Sem vendedora") e não entra no bônus.
- **As regras (pré-configuradas, a partir de 15/05/2026):** produto de R$ 190,00 → 7%; produto de R$ 350,00 → R$ 30,00 fixo; pacote de 5 h de R$ 400,00 → 2,5%; pacote de 10 h de R$ 800,00 → 2,5%; pacote sem produto de R$ 450,00 a R$ 580,00 → 3%.
  - Cada linha da venda (o pacote, o produto) passa pelas regras na ordem: **a primeira que serve é a que conta** (a seta ↑ muda a ordem).
  - O valor que a regra olha é o **de tabela** (antes do desconto). O bônus em **%** é sobre o que foi **pago** (já com o desconto); o bônus **fixo** é por unidade do produto.
  - **Pacote sem produto:** o pacote vendido sem nenhum produto no mesmo atendimento.
  - **Editar:** mude o número (por exemplo, 7 para 5), o valor, as horas, o % ou R$ fixo e toque em **Salvar as regras**; vale na hora para a conta. **+ Nova regra** cria outra.
  - **Regra não se apaga:** para parar de valer, escreva a data **"até"** (ou toque em **Encerrar**, que põe a data de hoje). Para mudar o % a partir de um dia, encerre a regra antiga no dia anterior e crie a nova "Vale de" a partir do dia.
  - Cada mudança fica guardada em **Mudanças** (quem mudou e quando).
- **Os nomes das vendedoras:** em Comissões → **Vendedoras** (Pôr na lista, × para tirar, **Salvar os nomes**). Os nomes aparecem no atendimento do Play Space na hora. Tirar um nome não mexe nas vendas que ela já fez.

## 6zzv. Cancelados com os clientes, nome e motivo sempre, o pacote na saída, o Casa Tom e o cupom só com o pacote (1.66 · Finanças 2.7)

Pedido do dono: "no Cancelados, clicar no 1 e ver quem foi o cliente cancelado; obrigatoriamente o nome da atendente e o motivo do cancelamento; na saída, quando seleciono o pacote, a forma de pagamento é o pacote; o Casa Tom (Anália e Morumbi), que só vende produto; e de forma alguma no comprovante pode sair valor de produto: para o cliente é só pacote de horas".

- **Cancelados (Finanças → Cancelamentos):** em "Por atendente", **toque no número** (ou na linha) da atendente: abre a lista dos cancelamentos dela, com o **cliente** (criança e responsável), quando, o que foi cancelado, o **motivo** e o valor.
- **Nome da atendente e motivo, sempre:** todo cancelamento pede o nome da atendente, **também no login do gestor** (às vezes é a atendente usando o login dele). No "Não vai fazer agora", o **motivo** passou a ser obrigatório (antes era "se quiser"). Cancelar a entrada, a venda e a saída do carrinho já pediam o motivo.
- **A saída com o pacote:** com "Descontar do pacote", as horas saem do pacote: a forma de pagamento delas é o pacote. Quando a conta tem mais alguma coisa (o carrinho, um produto ou horas além do pacote), a tela diz **"Forma de pagamento do que o pacote não cobre · R$ X"** e explica que Pix, crédito ou débito são só para esse resto. Sem nada além das horas, não pede forma nenhuma.
- **Casa Tom:** nas Finanças, os produtos que cada unidade vende são do **Casa Tom** daquela unidade: "Casa Tom (produtos)" e, na Visão geral, o cartão **Play e Casa Tom** (em cada unidade, o Play e o Casa Tom). Nos lançamentos, as filiais **Casa Tom Anália** e **Casa Tom Morumbi**. Isso é só no financeiro: o sistema da Play Space continua igual.
- **O cupom impresso:** para o cliente é só **pacote de horas**. O produto vendido junto com um pacote não sai em linha própria: o valor dele entra na linha do pacote (o total do cupom é o mesmo), e o nome do produto que vem com o pacote não aparece. Produto vendido sozinho (sem pacote) continua saindo como produto.

## 6zzu. Freelancers, relatórios bonitos em PDF, crédito em mais vezes com o gestor e Upgrade/Adicional na festa (1.65 · Finanças 2.6)

Pedido do dono: "um campo para os freelancers: a data que trabalhou, se eu paguei ou não, o valor que paguei, o valor que combinei, se paguei o vale-transporte, o nome e o pagamento total (às vezes trabalha o mês inteiro). As meninas conseguirem fazer o upgrade e o adicional de festa. O crédito é até 4 vezes; pode ir até 12, só com a liberação do gestor. E um PDF bonito da festa, do freelancer e do caixa, com dashboards, informações do crédito, na estética da Play Space, com o urso e a logo".

**Freelancers** (Finanças, logo abaixo de Festas):
- **+ Freelancer**: o nome, o telefone, a chave Pix, a função, a **diária combinada** e o **vale-transporte por dia** (vêm preenchidos ao lançar os dias).
- **Lançar dias**: escolha o freelancer e **toque nos dias** no calendário do mês (atalhos: seg a sex, sáb e dom, todos). A unidade, o combinado e o VT valem para os dias tocados. O dia que já está lançado não entra de novo.
- Cada freelancer tem um cartão com os dias do mês. Em cada dia: o combinado e o VT (dá para mudar), **Diária paga** (toque quando pagar) e o **valor pago** (se pagou diferente do combinado, escreva: aparece "R$ 30,00 a menos"), **VT pago**, o **total pago** e o que **falta**.
- **Pagar o que falta**: paga o mês de uma vez (as diárias pelo combinado e, se quiser, o VT), com a data do pagamento.
- Tirar um dia lançado por engano (o ×) não apaga: fica guardado quem tirou. Toda mudança fica no histórico.
- Em cima: o total do mês, o pago, o que falta pagar e quantos freelancers trabalharam. **Exportar Excel** (resumo e os dias) e **PDF do mês**.

**Os relatórios bonitos em PDF** (com a logo, o ursinho da Play Space e gráficos):
- **Controle de caixa**: **PDF do dia** e **PDF do mês**. O total do caixa, cada forma (crédito, débito, Pix, dinheiro) num gráfico de rosca, o dia a dia em barras, cada unidade, **o crédito em detalhe** (a taxa da Rede, a taxa média, o líquido, as vendas, o ticket médio e em quantas vezes as festas foram parceladas), o sistema x a Rede forma a forma, a conferência de cada dia (bateu, não bateu, falta a Rede), os consertos e o que cai na conta nos próximos dias.
- **Festas**: **PDF do mês**. O valor bruto, os custos e o lucro real, para onde vai o dinheiro (buffet, salgados, papelaria, adiantamento, lucro), o lucro de cada festa, como foram pagas (e em quantas vezes no crédito) e cada festa numa linha.
- **Freelancers**: **PDF do mês**. O total, o pago e o que falta, quanto custou cada dia, cada freelancer e os dias dele.
- O ursinho dá o recado mais importante no balãozinho (ex.: "Falta pagar R$ 460,00 a 2 freelancers").

**O crédito da festa em mais vezes** (Play Space, no pagamento da festa):
- Até **4x** (a regra da festa, a mesma do "em até 4x sem juros"): como sempre, qualquer um escolhe.
- **Mais vezes no crédito (5x a 12x)**: o **gestor** escolhe direto. A atendente escolhe as vezes e pede a **liberação do gestor**: **Pedir ao gestor** (aparece nas Aprovações e no celular dele) ou **Liberar com a senha** do gestor, ali mesmo. Enquanto espera, o botão de registrar fica travado. Negado, ou mudou de ideia: escolher até 4x desiste do pedido.
- O servidor confere: sem a liberação, a venda em 5x a 12x não passa. A liberação vale 30 minutos, para aquele cliente, para até as vezes liberadas, e uma vez só.

**Upgrade e Adicional na festa**: na folha da festa marcada (Festas → a festa), toda a equipe tem os botões **Upgrade de festa** (antes do dia da festa) e **Adicional de festa**. Eles abrem a venda já com a festa escolhida, sem chamar o gestor.

## 6zzt. Finanças 2.5: a página das Finanças se renova sozinha (1.64)

Pedido do dono: "ele não subiu a alteração para o gestão". O servidor da loja já estava na 1.63 (o Atualizar trocou os arquivos), mas a página das Finanças que estava aberta no aparelho (a aba aberta, o app do celular ou o cache do navegador) continuava a antiga.

- Agora a página das Finanças sabe de que versão ela é e pergunta ao servidor qual está instalada. Se o servidor já tem uma mais nova:
  - **ao abrir** as Finanças, ela recarrega sozinha antes de desenhar a tela;
  - **ao voltar para a aba ou para o app** (com a página já aberta), ela recarrega sozinha;
  - se houver um **lançamento no meio** (uma caixinha aberta ou alguém digitando), ela não recarrega: aparece embaixo "Chegou a versão … do sistema" com o botão **Recarregar**, para ninguém perder o que digitou.
- Recarrega uma vez só para cada versão (nunca fica num laço).
- Para quem ainda está com a página antiga aberta (de antes da 1.64): recarregar as Finanças uma vez à mão (no computador, F5; no celular, puxar a tela para baixo ou fechar e abrir de novo). Daí em diante é sozinho.
- Técnico: o `estado` das Finanças devolve `ps` (a versão do `versao.json`); a página tem `PS_PAGINA`, que o `tools/build_playspace.py` carimba com a versão do Play Space a cada build.

## 6zzs. Finanças 2.4: o PDF da Rede, Consertar caixa e o Caixa líquido (1.63)

Pedido do dono: "ela não vai mais lançar a Rede à mão: anexa o PDF e o sistema destrincha e preenche (cada bandeira tem uma taxa, e só a Rede sabe que cartão foi passado); uma opção Consertar caixa, com valor positivo ou negativo e uma observação do porquê; e o Pix cai no mesmo dia, o débito em um dia útil e o crédito em dois: isso fica no caixa líquido".

- **Anexar PDF da Rede** (em cada unidade, no Controle de caixa): escolha o PDF do **Relatório de vendas** da Rede, **consolidado por modalidade** (o que a Rede gera em "Vendas"). O sistema lê e preenche, em cada dia do relatório, o crédito, o débito e o Pix: o **bruto** (vai para "Na Rede"), a **taxa** da Rede, o **líquido** e a **quantidade de vendas**. Aparece um resumo do que foi lido.
  - O PDF da Rede não tem texto (as letras são desenhadas). O sistema reconhece cada letra pela forma; quando não tem certeza de uma, não chuta: não preenche aquele valor e avisa.
  - As contas do relatório são conferidas: bruto − taxa = líquido; a soma das modalidades = o total do dia; a quantidade de vendas. Se algo não fechar, aparece o aviso.
  - **Estabelecimentos:** se o PDF juntar mais de um estabelecimento da Rede, o sistema avisa. Para a conferência bater, tire na Rede o relatório **só do estabelecimento daquela loja**. Ele também avisa quando os estabelecimentos são outros que os do PDF anterior da mesma unidade.
  - O PDF fica guardado (na pasta de dados, fora do site): **baixar o PDF** no cartão da unidade.
  - Ainda dá para digitar o valor da Rede à mão (por exemplo, se o PDF não estiver à mão); a taxa que veio do PDF continua.
- **Consertar caixa** (em cada unidade): a forma (crédito, débito ou Pix), **+ Somar ao sistema** ou **− Tirar do sistema**, o valor e a **observação obrigatória** (o porquê). A forma que não bate já vem escolhida, e **Usar a diferença** põe o valor que falta. O conserto entra na conta do sistema ("sistema R$ 70,00 − conserto R$ 10,00") e a conferência muda na hora. Embaixo do cartão, **Consertos do dia** (com o porquê, quem e quando); **tirar** desfaz (fica guardado quem tirou).
- **Caixa líquido · o que cai na conta** (a outra aba do Controle de caixa): o que cai na conta no dia escolhido, por unidade:
  - **Pix no mesmo dia**, **débito em 1 dia útil**, **crédito em 2 dias úteis** (sábado, domingo e feriados nacionais não contam: Ano-Novo, Carnaval, Sexta-feira Santa, Tiradentes, Dia do Trabalho, Corpus Christi, Independência, Nossa Senhora Aparecida, Finados, Proclamação da República, Consciência Negra e Natal).
  - Cada linha: a forma, o dia da venda, o bruto, a **taxa da Rede** e o **líquido**. Com o PDF da Rede do dia da venda, o líquido é o da Rede; sem ele, aparece **sem a taxa** (o valor do sistema).
  - **Os próximos dias:** o que ainda vai cair na conta, dia a dia, pelas vendas que já aconteceram (o fim de semana e o feriado aparecem como "não é útil"). Tocar num dia mostra de onde vem.

## 6zzr. Finanças 2.3: as Festas, com o lucro real (1.62)

Pedido do dono: "embaixo do caixa, um Festas: do sistema, a data, quem fez a venda, o valor bruto da festa, a data da festa, a forma de pagamento e em quantas vezes foi. E os campos que eu lanço à mão (as meninas não lançam): buffet (varia com a quantidade de crianças), salgados e papelaria; o adiantamento da festa (R$ 500, para balão e outras despesas) e o valor retornado (nem sempre gastam tudo). No fim, o lucro real. Tudo para digitar, tipo um Excel, mas com a cara do sistema".

- **Festas** fica logo abaixo do **Controle de caixa** no menu (no celular, **Festas** na barra de baixo).
- **O mês** (‹ ›, pela data da festa), a **unidade** e a **busca** pelo aniversariante, pelo tema ou por quem vendeu.
- **Cada festa é uma linha**, como numa planilha:
  - **Do sistema:** a festa (aniversariante, dia, horário, unidade e tema), a **venda** (o dia e quem vendeu), as **crianças** (as do pacote, os adicionais e quantas vieram), o **valor bruto** (a festa, o upgrade e o adicional) e o **pagamento** (cada forma com o valor; no crédito, em quantas vezes).
  - **Você lança:** **Buffet** (embaixo aparece quanto deu por criança), **Salgados**, **Papelaria**, **Adiantamento** e **Retornado**. Enter desce para a festa de baixo, na mesma coluna; Tab vai para o lado. O valor fica salvo ao sair do campo, e cada mudança fica no histórico.
  - **Resultado:** o **gasto do adiantamento** (adiantamento − retornado) e o **lucro real** = valor bruto − buffet − salgados − papelaria − gasto do adiantamento. Lucro negativo fica em vermelho.
- **O retornado nunca passa do adiantamento** (o sistema avisa e não deixa).
- **Em cima:** quantas festas tem no mês (e quantas ainda sem os custos, com o selo **falta lançar**), o valor bruto, os custos e o **lucro real** do mês, com a margem. **Embaixo:** a linha do total.
- **Exportar Excel:** a planilha das festas do mês, com tudo e o total.
- **Em quantas vezes no crédito:** na venda da festa (no Play Space da loja), quando o crédito está no pagamento, aparece **"Em quantas vezes no crédito?"** (1x a 4x). A atendente toca na que o cliente escolheu na maquininha, e isso aparece nas Festas. Nas vendas de antes (ou se ninguém tocou), você escolhe as vezes na própria linha.
- A festa cancelada (sem venda) não aparece.

## 6zzq. Finanças 2.2: o Controle de caixa (1.61)

Pedido do dono: "uma tela de controle de caixa diário: escolher a data e ver o que passou no caixa naquele dia, no crédito, no débito e no Pix; um campo em branco onde eu lanço os valores da Rede; ele compara e dá um positivo ou um negativo (não quero ninguém olhando se bateu 1.225); um filtro para o caixa de hoje, o de ontem ou a data que eu escolher; e que seja o ícone inicial do financeiro".

- **É a primeira tela das Finanças:** o primeiro ícone do menu (no celular, **Caixa**). As Finanças abrem nela, no dia de hoje.
- **O dia:** **Hoje**, **Ontem**, **Escolher a data** (o calendário) e as setas ‹ › para ir um dia para trás ou para a frente.
- **Cada unidade num cartão** (cada loja tem a sua maquininha da Rede). Em cada um: **Crédito**, **Débito** e **Pix**, com o que passou no caixa do sistema e, ao lado, o campo **Na Rede** para digitar o valor da Rede (aceita 1225, 1.225,50, 1225,5…).
- **A conferência sai na hora, enquanto se digita:** ✓ verde **Bateu** (ao centavo) ou ✗ vermelho **Não bateu**, com a diferença ("Rede R$ 10,00 a menos" ou "a mais"). Sem valor da Rede: **Falta lançar**; sem nada no dia: **Sem movimento**. A linha **Total** soma tudo, e o selo do cartão diz o resultado da unidade (**Tudo bateu**, **1 forma não bateu**, **Falta lançar a Rede**).
- **O valor fica salvo** ao sair do campo (ou com Enter, que já vai para o próximo campo), com quem lançou e quando. Apagar o campo tira o valor. Toda mudança fica guardada no histórico.
- **O dinheiro** aparece embaixo, à parte (não passa pela Rede).
- **Os números do sistema** são os mesmos do "Recebido" da Visão geral: os pagamentos do dia, menos o que foi devolvido no dia; a venda cancelada em outro dia continua no dia em que foi paga (como na Rede).
- **Últimos 14 dias:** um quadradinho por dia com ✓ (bateu), ✗ (não bateu), ! (falta lançar) ou – (sem movimento). Tocar num dia abre o caixa dele.

## 6zzp. Finanças 2.1: mais clareza, fornecedores, contas a pagar e planilhas (1.60)

Pedido do dono: "dar mais usabilidade ao financeiro, as informações mais claras, como num sistema de gestão financeira; registrar fornecedor; e uma aba de planilhas: importo uma planilha modelo, o sistema lê, copia o que foi escrito e as próximas linhas são lançadas direto no sistema, no mesmo visual".

- **O menu em dois grupos:** **Loja · caixa do sistema** (Visão geral, Vendas e pacotes, Cancelamentos, Descontos, Notas fiscais: os números que saem do caixa do Play Space) e **Financeiro** (Painel financeiro, Lançamentos, Contas a pagar, Fornecedores, Planilhas, Relatório financeiro: o que o financeiro lança e controla). O número vermelho em **Contas a pagar** é o que venceu ou vence hoje.
- **Painel financeiro:** o mês num olhar: receitas, despesas (o investimento à parte), resultado e margem, comparados com o mês passado; o total a pagar (e quanto já venceu); as contas que vencem nos próximos 7 dias, com o botão **Pagar**; entradas e saídas dia a dia (gráfico); os maiores fornecedores; para onde foi o dinheiro (centros de custo); os últimos lançamentos e quem fez.
- **A despesa** agora tem: o **fornecedor** (um nome novo é cadastrado sozinho; o centro de custo e o grupo de costume do fornecedor vêm preenchidos), a situação **Paga** ou **A pagar**, o **vencimento**, a **forma de pagamento** (Pix, boleto, transferência, dinheiro, cartão, débito automático) e **repetir todo mês** (aluguel, salários: as próximas contas a pagar no mesmo dia de cada mês). A despesa a pagar entra no mês do vencimento.
- **Recorrente** (o botão na despesa nova): repete todo mês, quantas vezes você escolher (12, por exemplo). A primeira pode já estar paga; as próximas entram como contas a pagar, no mesmo dia de cada mês. Cada uma mostra o selo **"3/12 · Recorrente mensal"**. Ao corrigir uma delas, **"Mudar também as próximas"** muda as que ainda estão a pagar (o aluguel subiu); ao tirar, tira também as próximas.
- **Contas a pagar:** os cartões **Em atraso** (vermelho), **A pagar hoje**, **Próximos 7 dias** e **Total devido**; a lista separada em Em atraso, Vencem hoje, Próximos 7 dias e Depois, com a coluna **Devido** e o total devido no fim. **Pagar** (ou a chave **Pago?** da linha) marca o dia, a forma e o valor pago (mude se teve juros ou desconto). Em **Pagas**, as contas pagas no mês; tocar duas vezes na chave **Pago?** desfaz um pagamento marcado sem querer (a conta volta a ser devida).
- **Nas despesas (Lançamentos):** os cartões do mês (despesas, pagas, **ainda devido**, **em atraso**) e, em cada linha, o **Devido** (o que falta pagar, ou R$ 0,00) e a chave **Pago?**.
- **Fornecedores:** o cadastro (nome, CNPJ ou CPF, contato, telefone, e-mail, chave Pix, banco, centro de custo e grupo de costume, observações), a lista (quantas despesas, o pago no ano, o a pagar, a última) e a ficha de cada um (as despesas e o total por ano). Tirar um fornecedor tira da lista; as despesas continuam com o nome.
- **Lançamentos:** as linhas separadas por dia (com a soma do dia); nas despesas, os cartões do mês (total, pagas, a pagar) e a situação de cada uma (paga, a pagar, vencida). A busca acha também pelo nome do fornecedor. O Excel das despesas tem o fornecedor, a situação, o vencimento, o pagamento e a forma.
- **Planilhas:** **Importar planilha** (.xlsx ou .csv). O sistema acha, em cada aba, a linha do cabeçalho (mesmo com título em cima), as colunas e o tipo de cada uma (data, valor em R$, número, lista de opções, texto), copia as linhas (as vazias e as de total ficam fora) e mostra antes como vai ficar (dá para mudar o nome e o tipo). Cada aba vira uma planilha dentro do sistema ("Planilha 1, 2, 3…"), no visual do sistema:
  - busca, filtro por mês (quando tem data), ordenar pela coluna, o total das colunas de valor;
  - **+ Nova linha** abre os campos certos de cada coluna (data, valor, número, lista, texto); tocar numa linha corrige ou tira (fica quem lançou e quem corrigiu);
  - **Colunas:** renomear, mudar o tipo, esconder, mudar a ordem, pôr uma coluna nova; **Importar mais linhas** (as colunas casadas pelo nome); **Exportar Excel**.
  - O arquivo importado não fica guardado: o que fica é a planilha dentro do sistema. A planilha do financeiro (Faturamento, Despesas, Recebimentos, Rede) continua entrando por **Lançamentos → Importar a planilha**, para virar lançamentos com o relatório.

## 6zzo. Finanças 2.0: o financeiro dentro do sistema, no lugar da planilha (1.59)

No **/financas**, duas abas novas:

- **Lançamentos:** o que o financeiro preenchia na planilha, com os mesmos campos:
  - **Receitas** (o faturamento): data, sub item, filial, segmento, quantidade de vendas, de crianças, valor bruto e observações;
  - **Despesas:** data, descrição, filial, segmento, grupo (Custo Fixo, Custo variável, Investimento), centro de custo, valor e obs;
  - **Recebimentos** (o líquido): data, forma (Pix, dinheiro, crédito, débito, link), local (filial e segmento), valor, obs e a data após o fechamento;
  - **Rede** (a maquininha): o que a Rede pagou no dia, por unidade. Fica à parte (não soma no líquido).
  - Escolha o mês nas setas e filtre por filial, segmento ou busca. Toque numa linha para corrigir ou tirar (fica quem lançou, quem corrigiu e quem tirou). "Lançar e mais um" guarda e já abre o próximo, com a mesma data, filial e segmento.
  - As listas (filiais, segmentos, sub itens, centros de custo) vêm da planilha; um nome novo entra na lista sozinho.
- **Importar a planilha:** escolha o arquivo .xlsx do financeiro. O sistema lê as abas Faturamento (Receita), Despesas, Recebimentos LÍQUIDOS e Rede, mostra quantas linhas e a soma de cada uma e importa. Importar de novo troca o que veio da planilha antes; o que foi lançado no sistema continua.
- **Relatório financeiro:** o ano mês a mês (ou um mês): receita bruta, receita líquida, despesas, investimento, resultado e margem; o gráfico de receitas x despesas; cada local (Play e Casa Tom de cada unidade, eventos, bolos); o que mais vendeu; os centros de custo; custo fixo e variável de cada local; a semana a semana (dias 1–7, 8–15, 16–fim); os recebimentos por forma.
  - As contas, como na planilha: **Despesas** = custo fixo + variável; o **Investimento** fica à parte (grupo, filial ou segmento "Investimento"). **Resultado** = receita bruta − despesas. **Líquido** = a soma dos recebimentos.
- **Exportar:** **Excel** (.xlsx: o resumo mês a mês, cada local e as abas de lançamentos) e **PDF** (com a logo, os números grandes, os gráficos e as tabelas, para o dono).

## 6zzn. Caixinha que não fecha sozinha, abrir rápido e reabrir (1.58)

- **Caixinhas (folhas):** arrastar o mouse para selecionar um texto e soltar fora da caixinha não fecha mais. Ela fecha no X, no Esc ou num clique simples no fundo escuro. O mesmo nas Finanças.
- **Abrir rápido:** o aplicativo abre com a tela guardada no aparelho e mostra na hora a lista da última vez; a lista de agora chega em seguida (uma faixa fina no alto mostra que está buscando; até ela chegar, os botões esperam). Quando sai uma versão nova, a tela recarrega sozinha com ela, logo na abertura.
- **Reabrir:** o tempo nunca zera nem para: continua contando da entrada (o tempo que a criança ficou fora entra na conta). Vale para o reabrir no prazo e para o do gestor, fora do prazo.
- **Impressão direta:** a janelinha que pisca ao imprimir é do próprio Chrome (é o jeito dele de imprimir direto); o site não consegue esconder.

## 6zzm. Festas na Agenda, trocar a forma de pagamento e reabrir fora do prazo (1.57)

- **Agenda:** as festas vendidas aparecem no calendário (o pontinho no dia), no dia escolhido e na semana, com o horário e o tema. Tocar abre a festa.
- **Trocar a forma de pagamento** ("o cliente disse crédito e pagou no Pix"):
  - **na folha do cupom**, logo depois de pagar: "Trocar a forma de pagamento", com o relógio de 2 minutos. Toque na forma certa e o cupom sai com ela (com o cupom fiscal ligado, fica na folha do cupom fiscal, enquanto ele está a emitir);
  - **no histórico do cliente**, em cada compra: "Trocar pagamento". A equipe só nos 2 minutos depois de pagar; o **gestor, sempre**.
  - A troca vale para o pagamento inteiro; o caixa, as Finanças e o cupom fiscal acompanham. Fica o registro (e no extrato). A troca feita pela equipe **avisa o gestor** na tela (com o "Visto") e no celular.
- **Reimprimir o cupom:** a equipe só nos 2 minutos depois do cupom; depois, só o gestor.
- **Reabrir a visita:** dentro do prazo (Ajustes → Reabrir a visita: agora também "Até 10 min"), qualquer um reabre. Depois do prazo, **só o gestor**, no mesmo dia: o botão diz "Reabrir · gestor" e a folha avisa em vermelho que ele está reabrindo fora do prazo; fica anotado.

## 6zzl. Telefone na notinha, reimpressão, cancelar fora da tolerância, cortesia, alterar as horas pelo número e o e-mail do dia (1.56)

- **Notinha (cupom):** o telefone do cliente sai nas **duas vias** (da loja e do cliente), para ligar para ele pela notinha. Na reimpressão, sai **REIMPRESSÃO** com a data e a hora em cima (e embaixo).
- **Cancelar a entrada fora da tolerância:** passou dos 9 min, **só o gestor** cancela. A ficha mostra "Cancelar entrada · fora da tolerância" e a folha avisa; fica anotado como cancelamento fora do prazo.
- **Cortesia:** no pagamento da saída, o botão **Cortesia** com o relógio correndo (o tempo que a criança está no espaço, até 9:00). Também na saída em conjunto (irmãos), um botão para cada criança que entrou há pouco. Passou dos 9 min, o botão apaga para a equipe; o gestor ainda dá, com o aviso e um segundo toque para confirmar.
- **Alterar as horas pelo número (gestor):** no **Banco de horas**, toque no saldo do cliente; no **histórico**, toque em "Horas compradas". Abre a correção das horas (com uma compra só, direto; com mais, escolha qual). A alteração aparece no **Relatório do cliente (extrato)** como "Horas alteradas pelo gestor", com o motivo e quem mudou.
- **Ajustes → Relatório do dia por e-mail (gestor):** até 4 e-mails (do gestor, do financeiro e mais dois) e "Mandar sozinho todo dia" (sai meia hora depois de fechar, com o PDF). "Mandar agora o de hoje" para testar. É o mesmo de Finanças → Conta.

## 6zzk. Notas fiscais do dia, a nota sem esperar o gestor e a correção das horas (1.55)

Pedido do dono: o relatório das notas emitidas no dia na tela do gestor e no financeiro (faturamento em notas e em caixa); todos emitem a nota, só o gestor cancela; o gestor corrige as horas do pacote quando a equipe lança errado.

- **Nota fiscal** (botão **NF** na compra, no histórico do cliente): qualquer pessoa da equipe preenche em nome de quem a nota sai e toca em **Emitir no Play Space Notas**. Não precisa mais da autorização do gestor. Emitida (produção), o número volta sozinho e a nota fica marcada na compra.
- **Só o gestor** desfaz a marcação, corrige o número, tira uma nota aberta que não vai sair e **cancela a nota** (com o motivo). A nota cancelada sai do faturamento em notas e fica no relatório como cancelada. No **Play Space Notas**, só quem é gestor cancela: a conta principal e quem ela marcar em Conta → Usuários.
- **Painel do gestor → Notas fiscais hoje**: em notas, no caixa, sem nota, a porcentagem do caixa com nota e cada nota (número, em nome de, compra, valor, quem emitiu). A nota de uma venda que foi cancelada aparece com o aviso para cancelar a nota também. Em **Cada unidade hoje**, a coluna **Em notas**.
- **Finanças → Notas fiscais**: o mesmo para qualquer período e unidade, dia a dia, cada unidade, cada nota e a planilha. Também na Visão geral, no PDF do dia e no e-mail.
- **Alterar as horas** (gestor, no histórico do cliente, em cada compra de horas e nas horas que vieram do sistema anterior): escreva as horas certas (ex.: 5 ou 11h30) e o motivo. Muda só as horas daquela compra (o valor fica), o saldo acompanha a diferença e não dá para tirar horas que já foram usadas. Fica no registro do cliente, com o motivo e o nome do gestor.

## 6zzj. O cupom só sai com a autorização; o motivo no alterar pacote; a festa pelo gestor (1.54)

Pedido do dono: sem a permissão do gestor, a atendente não segue; o motivo no desconto e no alterar pacote; o gestor cancela a festa e muda a data.

- **Pediu desconto** (ou escreveu o desconto e ainda não pediu), ou **pediu para alterar o pacote**: o botão de registrar (o que imprime o cupom) fica **riscado e não clica**, com o porquê escrito nele, até quem autoriza responder. Vale na venda e na saída (sozinha ou em conjunto).
- **Negado**: o botão continua travado. A atendente pede de novo, ou toca em **Cobrar sem o desconto** (ou **Cobrar sem alterar**) e segue com o valor de antes.
- **Alterar pacote** tem o campo **Motivo** (obrigatório), como o desconto. Quem aprova vê o motivo em destaque nas Aprovações e no aviso do celular.
- **Festa** (abrir a festa na agenda ou em Festas), só para o gestor:
  - **Cancelar a festa** (com o motivo): a venda da festa, o upgrade e o adicional são cancelados (mesmo vendidos há mais de 7 dias), a festa sai da agenda e aparece o que devolver ao cliente. Festa que já começou (criança já entrou) não cancela.
  - **Mudar o dia** para qualquer dia: se passar de semana para final de semana (ou o contrário), o tipo da festa muda junto; o valor da venda não muda (acerte a diferença à parte, se tiver).
  - **Editar o cadastro do cliente**, direto da festa.

## 6zzi. Resumo do dia em PDF e por e-mail (1.54)

Pedido do dono: um resumo do dia em PDF para os gestores, com o "exportar PDF do dia" lá em cima, e o e-mail cadastrado para receber o faturamento do dia.

- **Finanças → Exportar PDF do dia** (no alto, ao lado do "atualizar"): o PDF do dia escolhido (ou do período), da unidade escolhida e de todos os produtos: faturado, recebido, em aberto, crianças, pacotes, descontos, cancelamentos, festas, cada unidade, as formas de pagamento, o que foi vendido por tipo, o produto a produto, cada desconto (com o motivo e quem liberou) e cada cancelamento.
- **Finanças → Conta → Resumo do dia por e-mail**: os e-mails (até 10) e o **Mandar sozinho todo dia, quando a loja fecha** (sai meia hora depois da hora de fechar dos Ajustes, das duas lojas, com o PDF anexado). **Mandar agora o de hoje** e **Mandar o de ontem** mandam na hora. Se nenhuma tela estiver aberta na hora de fechar, o e-mail sai na manhã seguinte, com o resumo do dia anterior.
- O e-mail sai do próprio servidor da loja (remetente nao-responda@ o endereço da loja). Se a hospedagem não deixar o PHP mandar e-mail, a tela avisa.
- **Play Space → Caixa do dia → PDF do dia**: o gestor baixa o mesmo PDF pelo Play Space.

## 6zzh. Finanças: filtro por produto e o produto a produto (1.53)

Pedido do dono: no financeiro, filtro por data, por unidade e por produto (todos, festa, só pacote, só recreação avulsa, só produto), tudo destrinchado e já na tela.

- Em cima, três linhas de filtro: o **período** (hoje, ontem, 7 e 30 dias, este mês, mês passado, este ano, ou escolher as datas), a **unidade** e, agora, o **produto**: Todos os produtos · Pacotes · Recreação avulsa · Festas · Produtos da loja · Carrinhos, ou **um produto só** (a lista traz todos: os da loja, os pacotes, os serviços e as festas, mesmo os que não venderam no período).
- Com o filtro de produto, faturado, recebido (já sem o devolvido), em aberto, vendas, pacotes, o gráfico, as formas de pagamento e as vendas por atendente são só daquilo. Crianças, cancelamentos, descontos e festas marcadas continuam de tudo (um aviso diz isso).
- Na Visão geral, sempre aberta: **Produto a produto**, com cada coisa vendida (quantidade, valor e % do total), por tipo, e os que não venderam em zero. Tocar num produto ou no tipo filtra por ele. **Baixar planilha** leva a tabela para o Excel.

## 7. Atualizar

Botão **Atualizar** ao lado da versão. Ele baixa a versão nova do GitHub (ramo principal ou de trabalho, a mais nova), confere a versão dentro do arquivo e troca os arquivos de forma atômica. Não mexe em `~/playspace-dados/`. Se o GitHub demorar a refletir (cache de ~5 min), espere e toque de novo.

## 8. Se der errado

- **"Sem ligação com o servidor"** na tela de entrada: `api/api.php` não respondeu. Veja se a pasta `api/` subiu e se o PHP tem `pdo_sqlite`.
- **A importação parou no meio** (seção 6u): o que já entrou continua. Toque em **Continuar a importação**; se a folha foi fechada, importe a mesma planilha de novo: quem já entrou aparece como "já cadastrado" e não é repetido, nem recebe as horas duas vezes.
- **A planilha não é lida, ou as colunas saem trocadas:** copie as células no Excel e cole no quadro (é o caminho que sempre funciona), e confira a linha **Colunas** antes de importar. Arquivo .xls (Excel antigo) e PDF não abrem direto.
- **A Evolution recusou a chave**: a apikey está errada ou é de outra instância. Confira em Ajustes → WhatsApp.
- **iDFace "Sem contato"**: aparelho desligado, sem internet, ou o endereço push ficou errado no aparelho. Rode o conector de novo.
- **Mensagem do responsável não aparece**: o telefone no cadastro não bate com o número de onde veio (precisa dos últimos 8 dígitos iguais). Ajuste o telefone na ficha.
- **Os bonequinhos estão parados num computador**: as animações do sistema estão desligadas nele. Toque em **Animar os bonequinhos** na dica, ou escolha **Animados** em Ajustes → Aparência (seção 6d).
- **Avisos no celular: "O servidor da loja ainda não consegue mandar avisos"** (seção 6zl): a hospedagem precisa do PHP 7.3 ou mais novo, com openssl e curl (cPanel → *Selecionar versão do PHP*), e o site em `https://`. Se o aviso de teste não chega, toque em **Desligar** e em **Ativar avisos neste celular** de novo.
- Erros do servidor vão para o log de erros do PHP (cPanel → *Erros*) com o prefixo `[playspace]`.
