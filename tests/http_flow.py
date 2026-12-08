"""Ensaio completo em servidor LOCAL e base descartável; não aceita host remoto."""
import argparse
import http.cookiejar
import json
from pathlib import Path
import re
import sqlite3
import urllib.parse
import urllib.request

parser=argparse.ArgumentParser()
parser.add_argument('--base-url',default='http://127.0.0.1:8090')
parser.add_argument('--setup-key-file',required=True)
parser.add_argument('--data-dir',required=True)
parser.add_argument('--output',required=True)
args=parser.parse_args()
if urllib.parse.urlparse(args.base_url).hostname not in ('127.0.0.1','localhost'):
    raise SystemExit('Este ensaio só pode usar um servidor local.')
out=Path(args.output);out.mkdir(parents=True,exist_ok=True)
dbpath=Path(args.data_dir)/'contracts.sqlite'
checks=[]
def check(condition,label):
    if not condition: raise AssertionError(label)
    checks.append(label)
def session():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
admin=session();customer=session();stranger=session()
def request(s,path,data=None):
    req=urllib.request.Request(args.base_url+path,data=None if data is None else urllib.parse.urlencode(data,doseq=True).encode())
    with s.open(req) as r:return r.read(),r.geturl(),dict(r.headers)
def text(s,path,data=None):
    raw,url,headers=request(s,path,data);return raw.decode(),url,headers
def csrf(html):return re.search(r'name="csrf" value="([a-f0-9]+)"',html).group(1)
def sql(q,p=()):
    with sqlite3.connect(dbpath) as db:
        db.row_factory=sqlite3.Row
        cursor=db.execute(q,p);db.commit();return cursor.fetchall()

html,_,_=text(admin,'/adm/')
check('Painel aguardando ativação' in html,'Conta não pode ser criada sem chave privada')
html,_,_=text(admin,'/adm/?setup='+Path(args.setup_key_file).read_text().strip())
check('Ative seu painel' in html,'Ativação por chave privada')
html,_,_=text(admin,'/adm/',{'csrf':csrf(html),'action':'setup','email':'admin@example.com','password':'Somente-Teste-2026!','confirm':'Somente-Teste-2026!','provider_document':'000.000.000-00','provider_pix':'CHAVE FICTÍCIA – Banco de testes'})
check('Formulários e contratos' in html,'Conta ativada e sessão autenticada')
check(sql("SELECT value FROM settings WHERE key='password_hash'")[0][0]!='Somente-Teste-2026!','Senha salva como hash')

bad,_,_=text(admin,'/adm/',{'csrf':'invalido','action':'create','label':'Não deve existir','days':'30'})
check('sessão expirou' in bad and not sql('SELECT * FROM invites'),'CSRF bloqueia alterações')
html,_,_=text(admin,'/adm/',{'csrf':csrf(html),'action':'create','label':'Evento fictício de Ano Novo','days':'30'})
row=sql('SELECT * FROM invites')[0];token=row['token'];ident=row['id']
check('Link do cliente pronto' in html and len(token)==64,'Convite individual criado e persistido')
form,_,headers=text(customer,'/adm/formulario.php?t='+token)
check('name="service_value"' not in form and 'name="deposit_pct"' not in form,'Cliente não recebe campos de preço')
check(headers.get('X-Frame-Options')=='DENY' and 'no-store' in headers.get('Cache-Control',''),'Respostas privadas e proteção contra iframe')
client={'csrf':csrf(form),'name':'Cliente Exemplo Ltda.','document':'12345678000195','phone':'11999990000','email':'evento@example.com','address':'Rua Exemplo, 100, Centro, Suzano/SP, CEP 08600-000','event_address':'Salão Exemplo, Avenida Teste, 200, Mogi das Cruzes/SP','event_date':'2026-12-31','start':'23:00','end':'03:30','duration':'4.5','guests':'45','standard':'1','assistant':'1','assistant_qty':'2','waiter':'1','waiter_qty':'3','meats[]':['Bovino','Suíno','Frango'],'meats_other':'Costela e picanha','starters[]':['Pão de alho','Queijo coalho','Linguiça'],'sides[]':['Farofa','Vinagrete'],'sides_other':'Legumes grelhados','supplies':'contratante','service_value':'0.01'}
sent,_,_=text(customer,'/adm/formulario.php?t='+token,client)
check('Dados já recebidos' in sent,'Envio do cliente concluído')
record=sql('SELECT * FROM contracts WHERE id=?',(ident,))[0]
check(record['commercial'] is None and 'service_value' not in json.loads(record['client']),'Tentativa de preço pelo cliente não é persistida')
sent,_,_=text(customer,'/adm/formulario.php?t='+token,client)
check(len(sql('SELECT * FROM contracts'))==1,'Link de uso único impede duplicação')
check('evento@example.com' not in sent and 'Salão Exemplo' not in sent,'Link não revela dados pessoais após envio')
protected,url,_=text(stranger,'/adm/contrato.php?id='+ident)
check(url.endswith('/adm/') and 'Cliente Exemplo' not in protected,'Revisão protegida por login')
protected,url,_=text(stranger,'/adm/pdf.php?id='+ident)
check(url.endswith('/adm/'),'PDF protegido por login')

review,_,_=text(admin,'/adm/contrato.php?id='+ident)
version=re.search(r'name="version" value="(\d+)"',review).group(1)
post=dict(client,csrf=csrf(review),version=version,action='generate',service_value='1200.00',extra_hour='150.00',travel_value='100.00',travel_mode='separate',deposit_pct='30',deposit_date='2026-12-20')
post['payment[]']=['PIX','Dinheiro']
pdf,_,headers=request(admin,'/adm/contrato.php?id='+ident,post)
check(pdf.startswith(b'%PDF-') and headers.get('Content-Type')=='application/pdf','Revisão salva e PDF real baixado')
(out/'Contrato_Exemplo_Ano_Novo.pdf').write_bytes(pdf)
record=sql('SELECT * FROM contracts WHERE id=?',(ident,))[0];commercial=json.loads(record['commercial'])
check(commercial['total']==130000 and commercial['deposit']==39000 and commercial['balance']==91000,'Total R$ 1.300; sinal R$ 390; saldo R$ 910 persistidos')
check(record['generated_at'] and record['version']==2,'Revisão e emissão registradas')
conflict,_,_=text(admin,'/adm/contrato.php?id='+ident,dict(post,action='save'))
check('outra janela' in conflict and sql('SELECT version FROM contracts WHERE id=?',(ident,))[0][0]==2,'Conflito de edição é bloqueado')
review,_,_=text(admin,'/adm/contrato.php?id='+ident)
post.update(csrf=csrf(review),version='2',action='save',name='<script>alert("x")</script> Cliente')
saved,_,_=text(admin,'/adm/contrato.php?id='+ident,post)
check('&lt;script&gt;' in saved and '<script>alert' not in saved,'HTML de cliente escapa conteúdo malicioso')
# Volta ao nome fictício para o exemplar gerado e salva os dados finais.
review,_,_=text(admin,'/adm/contrato.php?id='+ident)
post.update(csrf=csrf(review),version='3',action='generate',name='Cliente Exemplo Ltda.')
pdf,_,_=request(admin,'/adm/contrato.php?id='+ident,post);(out/'Contrato_Exemplo_Ano_Novo.pdf').write_bytes(pdf)
html,_,_=text(admin,'/adm/')
html,_,_=text(admin,'/adm/',{'csrf':csrf(html),'action':'create','label':'Convite a revogar','days':'30'})
revoked=sql("SELECT * FROM invites WHERE label='Convite a revogar'")[0]
text(admin,'/adm/',{'csrf':csrf(html),'action':'revoke','id':revoked['id']})
try:request(customer,'/adm/formulario.php?t='+revoked['token'])
except urllib.error.HTTPError as ex:check(ex.code==410,'Revogação invalida o link')
html,_,_=text(admin,'/adm/')
text(admin,'/adm/',{'csrf':csrf(html),'action':'create','label':'Convite expirado','days':'1'})
expired=sql("SELECT * FROM invites WHERE label='Convite expirado'")[0]
sql('UPDATE invites SET expires_at=? WHERE id=?',('2020-01-01T00:00:00-03:00',expired['id']))
try:request(customer,'/adm/formulario.php?t='+expired['token'])
except urllib.error.HTTPError as ex:check(ex.code==410,'Expiração invalida o link')
html,_,_=text(admin,'/adm/')
text(admin,'/adm/',{'csrf':csrf(html),'action':'logout'})
html,_,_=text(admin,'/adm/')
html,_,_=text(admin,'/adm/',{'csrf':csrf(html),'action':'login','email':'admin@example.com','password':'Somente-Teste-2026!'})
check('Cliente Exemplo Ltda.' in html,'Dados permanecem após sair e entrar')

# Exclusão de links fictícios: exige acesso e não pode remover uma ficha já recebida.
login,_,_=text(stranger,'/adm/')
text(stranger,'/adm/',{'csrf':csrf(login),'action':'delete_invite','id':revoked['id']})
check(bool(sql('SELECT * FROM invites WHERE id=?',(revoked['id'],))),'Visitante não pode excluir links')
html,_,_=text(admin,'/adm/')
removed,_,_=text(admin,'/adm/',{'csrf':csrf(html),'action':'delete_invite','id':revoked['id']})
check('Link excluído com sucesso.' in removed and not sql('SELECT * FROM invites WHERE id=?',(revoked['id'],)),'Link revogado excluído e removido da lista')
try:request(customer,'/adm/formulario.php?t='+revoked['token'])
except urllib.error.HTTPError as ex:check(ex.code==410,'Link excluído permanece inacessível ao cliente')
html,_,_=text(admin,'/adm/')
blocked,_,_=text(admin,'/adm/',{'csrf':csrf(html),'action':'delete_invite','id':ident})
check('possui dados de um cliente recebidos' in blocked and bool(sql('SELECT * FROM contracts WHERE id=?',(ident,))),'Exclusão não remove ficha recebida nem contrato')
html,_,_=text(admin,'/adm/')
text(admin,'/adm/',{'csrf':csrf(html),'action':'create','label':'Convite aberto para excluir','days':'30'})
opened=sql("SELECT * FROM invites WHERE label='Convite aberto para excluir'")[0]
html,_,_=text(admin,'/adm/')
text(admin,'/adm/',{'csrf':csrf(html),'action':'delete_invite','id':opened['id']})
check(not sql('SELECT * FROM invites WHERE id=?',(opened['id'],)),'Link aberto pode ser excluído sem revogar antes')

summary={'passed':len(checks),'checks':checks,'result':'ok','environment':'PHP local, SQLite temporário, dados fictícios'}
(out/'http-results.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2))
print(json.dumps(summary,ensure_ascii=False,indent=2))
